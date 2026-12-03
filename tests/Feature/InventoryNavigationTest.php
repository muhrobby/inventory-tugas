<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

test('manager sees inventory menus but no administration menus', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create(['name' => 'Manajer Gudang']);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSeeText('Manajer Gudang')->assertSeeText('Manager')
        ->assertSee('href="'.route('categories.index').'"', false)->assertSee('href="'.route('suppliers.index').'"', false)
        ->assertDontSee('aria-label="Administrasi"', false)->assertDontSeeText('Role & Permission');
});

test('admin sees administration and revocation affects the next request', function () {
    $this->seed(InventoryAccessSeeder::class);
    $roleId = DB::table('roles')->where('name', 'Admin')->value('id');
    $user = User::factory()->create(['role_id' => $roleId]);
    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('aria-label="Administrasi"', false);
    DB::table('role_permissions')->where('role_id', $roleId)->whereIn('permission_id',
        DB::table('permissions')->whereIn('key', ['users.view', 'roles.view'])->select('id')
    )->delete();

    $this->get(route('dashboard'))->assertOk()->assertDontSee('aria-label="Administrasi"', false);
});

test('all default roles can visit the dashboard', function (string $role) {
    $this->seed(InventoryAccessSeeder::class);
    $roleId = DB::table('roles')->where('name', $role)->value('id');

    $this->actingAs(User::factory()->create(['role_id' => $roleId]))->get(route('dashboard'))->assertOk();
})->with(['Admin', 'Staff', 'Manager']);

test('revoking product access hides its dashboard notice', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create();
    $permissionId = DB::table('permissions')->where('key', 'products.view')->value('id');
    DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission_id', $permissionId)->delete();

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSeeText('Daftar barang segera tersedia');
});

test('active pages contain no starter UI, component tags, or fake links', function () {
    $this->get(route('login'))->assertOk()->assertDontSee('<flux:', false)->assertDontSee('<x-', false);
    $this->seed(InventoryAccessSeeder::class);

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
        ->assertDontSee('<flux:', false)->assertDontSee('<x-', false)
        ->assertDontSee('href="#"', false)->assertDontSee('wire:navigate', false)
        ->assertDontSeeText('UI PREVIEW')->assertDontSeeText('DATA CONTOH');
});

test('category navigation is active only on category pages and respects permission', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('categories.index'))->assertOk()
        ->assertSee('href="'.route('categories.index').'"', false)
        ->assertSee('aria-current="page"', false)
        ->assertDontSee('aria-current="page" class="flex items-center gap-3 rounded-lg px-3 py-3 border-l-[3px]', false);

    $permissionId = DB::table('permissions')->where('key', 'categories.view')->value('id');
    DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission_id', $permissionId)->delete();

    $this->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('categories.index').'"', false);
    $this->get(route('categories.index'))->assertForbidden();
});

test('supplier navigation activates real route and respects permission', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create();
    $response = $this->actingAs($user)->get(route('suppliers.index'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $active = $xpath->query('//a[@href="'.route('suppliers.index').'" and @aria-current="page"]');
    expect($active->length)->toBeGreaterThan(0);
    expect($xpath->query('//a[@href="'.route('dashboard').'" and @aria-current="page"]')->length)->toBe(0);

    $permissionId = DB::table('permissions')->where('key', 'suppliers.view')->value('id');
    DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission_id', $permissionId)->delete();
    $this->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('suppliers.index').'"', false);
    $this->get(route('suppliers.index'))->assertForbidden();
});

test('user management link follows permissions and active page', function () {
    $this->seed(InventoryAccessSeeder::class);
    $actor = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);
    $response = $this->actingAs($actor)->get(route('users.index'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    expect($xpath->query('//a[@href="'.route('users.index').'" and @aria-current="page"]')->length)->toBeGreaterThan(0);
    $permission = DB::table('permissions')->where('key', 'users.view')->value('id');
    DB::table('role_permissions')->where('role_id', $actor->role_id)->where('permission_id', $permission)->delete();
    $this->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('users.index').'"', false);
    $this->get(route('users.index'))->assertForbidden();
});

test('role management navigation links to its active page and respects permission', function () {
    $this->seed(InventoryAccessSeeder::class);
    $actor = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);

    $response = $this->actingAs($actor)->get(route('roles.index'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    expect($xpath->query('//a[@href="'.route('roles.index').'" and @aria-current="page"]')->length)->toBeGreaterThan(0);

    $permission = DB::table('permissions')->where('key', 'roles.view')->value('id');
    DB::table('role_permissions')->where('role_id', $actor->role_id)->where('permission_id', $permission)->delete();

    $this->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('roles.index').'"', false);
    $this->get(route('roles.index'))->assertForbidden();
});
