<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

test('login loads Google Inter with fallback font strategy', function () {
    $this->get(route('login'))->assertOk()
        ->assertSee('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap', false)
        ->assertSee('https://fonts.gstatic.com', false);
});

test('login success status is rendered as escaped flash text', function () {
    $this->withSession(['status' => 'Berhasil <b>aman</b>'])->get(route('login'))->assertOk()
        ->assertSee('data-flash-success', false)
        ->assertSee(e('Berhasil <b>aman</b>'), false)
        ->assertDontSee('<b>aman</b>', false);
});

test('authenticated layout exposes navigation loading status', function () {
    $this->seed(InventoryAccessSeeder::class);
    $admin = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()
        ->assertSee('id="navigation-loading"', false);
});

test('all module lists expose relevant labeled filters', function (string $module, array $keys) {
    $this->seed(InventoryAccessSeeder::class);
    $actor = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);
    $response = $this->actingAs($actor)->get(route($module.'.index'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    foreach ($keys as $key) {
        expect($xpath->query('//select[@name="'.$key.'"]')->length)->toBe(1);
    }
})->with([
    ['products', ['status', 'category_id', 'supplier_id', 'sort', 'per_page']],
    ['categories', ['usage', 'description_state', 'sort', 'per_page']],
    ['suppliers', ['usage', 'phone_state', 'address_state', 'sort', 'per_page']],
    ['users', ['role_id', 'account', 'sort', 'per_page']],
    ['roles', ['role_id', 'permission_id', 'sort']],
]);

test('lists retain single delete without bulk selection', function (string $module) {
    $this->seed(InventoryAccessSeeder::class);
    $admin = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);
    DB::table('categories')->insert(['name' => 'Example']);

    $this->actingAs($admin)->get(route($module.'.index'))->assertOk()
        ->assertDontSee('data-select-all', false)
        ->assertDontSee('data-row-select', false)
        ->assertDontSee('data-bulk-submit', false);
})->with(['products', 'categories', 'suppliers', 'users']);
