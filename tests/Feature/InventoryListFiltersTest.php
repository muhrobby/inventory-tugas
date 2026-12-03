<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(InventoryAccessSeeder::class);
    $this->admin = User::factory()->create([
        'role_id' => DB::table('roles')->where('name', 'Admin')->value('id'),
    ]);
});

test('product stock filters are exclusive at zero and minimum boundaries', function (string $status, array $expected) {
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    foreach (['Out' => [0, 2], 'Low' => [2, 2], 'Safe' => [3, 2]] as $name => [$stock, $minimum]) {
        DB::table('products')->insert([
            'sku' => $name, 'name' => $name, 'category_id' => $category,
            'price' => 0, 'stock' => $stock, 'minimum_stock' => $minimum,
        ]);
    }

    $this->actingAs($this->admin)->get(route('products.index', ['status' => $status]))
        ->assertOk()->assertViewHas('products', fn ($rows): bool => $rows->pluck('name')->all() === $expected);
})->with([['out', ['Out']], ['low', ['Low']], ['safe', ['Safe']]]);

test('invalid list query returns validation errors without redirect loop', function () {
    $this->actingAs($this->admin)->getJson(route('products.index', ['per_page' => 999]))
        ->assertUnprocessable()->assertJsonValidationErrors('per_page');
    $this->get(route('products.index', ['per_page' => 999]))
        ->assertRedirect(route('products.index'))->assertSessionHasErrors('per_page');
    $this->get(route('products.index'))->assertOk();
});

test('all lists reject malformed search and unknown sorting', function (string $module) {
    $this->actingAs($this->admin)->getJson(route($module.'.index', ['q' => ['bad']]))
        ->assertUnprocessable()->assertJsonValidationErrors('q');
    $this->getJson(route($module.'.index', ['sort' => 'name desc; DROP TABLE users']))
        ->assertUnprocessable()->assertJsonValidationErrors('sort');
    $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
})->with(['products', 'categories', 'suppliers', 'users', 'roles']);

test('paginated lists reject invalid page and page size', function (string $module, string $key, mixed $value) {
    $this->actingAs($this->admin)->getJson(route($module.'.index', [$key => $value]))
        ->assertUnprocessable()->assertJsonValidationErrors($key);
})->with(['products', 'categories', 'suppliers', 'users'])->with([
    ['page', 0], ['page', ['bad']], ['per_page', 0], ['per_page', 15], ['per_page', 51], ['per_page', ['bad']],
]);

test('product list page size is configurable and preserves validated filters', function (int $size) {
    $category = DB::table('categories')->insertGetId(['name' => 'Tools']);
    foreach (range(1, 51) as $number) {
        DB::table('products')->insert([
            'sku' => 'T'.$number, 'name' => sprintf('Tool %03d', $number), 'category_id' => $category,
            'price' => 0, 'stock' => 1, 'minimum_stock' => 0,
        ]);
    }

    $this->actingAs($this->admin)->get(route('products.index', ['per_page' => $size, 'q' => 'Tool', 'status' => 'safe']))
        ->assertOk()->assertViewHas('products', fn ($rows): bool => $rows->count() === $size
            && $rows->total() === 51 && str_contains($rows->url(2), 'status=safe'));
})->with([5, 10, 20, 50]);

test('product filters combine search category and supplier without leaking OR matches', function () {
    $matchingCategory = DB::table('categories')->insertGetId(['name' => 'Matching']);
    $otherCategory = DB::table('categories')->insertGetId(['name' => 'Other']);
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Supplier']);
    $match = DB::table('products')->insertGetId([
        'sku' => 'TARGET-1', 'name' => 'Shared name', 'category_id' => $matchingCategory,
        'supplier_id' => null, 'price' => 0, 'stock' => 2, 'minimum_stock' => 2,
    ]);
    DB::table('products')->insert([
        'sku' => 'OTHER-1', 'name' => 'Shared name', 'category_id' => $otherCategory,
        'supplier_id' => $supplier, 'price' => 0, 'stock' => 2, 'minimum_stock' => 2,
    ]);

    $this->actingAs($this->admin)->get(route('products.index', [
        'q' => 'Shared', 'category_id' => $matchingCategory, 'supplier_id' => 'none', 'status' => 'low',
    ]))->assertOk()->assertViewHas('products', fn ($rows): bool => $rows->pluck('id')->all() === [$match]);
});

test('category filters distinguish used records and blank descriptions', function () {
    $used = DB::table('categories')->insertGetId(['name' => 'Used', 'description' => 'Deskripsi']);
    $unused = DB::table('categories')->insertGetId(['name' => 'Unused', 'description' => '   ']);
    DB::table('products')->insert(['sku' => 'U', 'name' => 'Used item', 'category_id' => $used, 'price' => 0, 'stock' => 1, 'minimum_stock' => 0]);
    $this->actingAs($this->admin)->get(route('categories.index', ['usage' => 'unused', 'description_state' => 'empty']))
        ->assertOk()->assertViewHas('categories', fn ($rows): bool => $rows->pluck('id')->all() === [$unused]);
    $this->get(route('categories.index', ['usage' => 'used']))
        ->assertViewHas('categories', fn ($rows): bool => (int) $rows->first()->products_count === 1);
});

test('supplier contact filters combine independently', function () {
    DB::table('suppliers')->insert(['name' => 'Complete', 'phone' => '123', 'address' => 'Road']);
    $id = DB::table('suppliers')->insertGetId(['name' => 'Missing', 'phone' => null, 'address' => '  ']);
    $this->actingAs($this->admin)->get(route('suppliers.index', ['phone_state' => 'empty', 'address_state' => 'empty', 'usage' => 'unused']))
        ->assertOk()->assertViewHas('suppliers', fn ($rows): bool => $rows->pluck('id')->all() === [$id]);
});

test('user account filter returns only current account', function () {
    User::factory()->create();

    $this->actingAs($this->admin)->get(route('users.index', ['account' => 'mine']))
        ->assertOk()->assertViewHas('users', fn ($rows): bool => $rows->pluck('id')->all() === [$this->admin->id]);
});

test('role filter reads changed permission pivot instead of defaults', function () {
    $staff = DB::table('roles')->where('name', 'Staff')->value('id');
    $permission = DB::table('permissions')->where('key', 'dashboard.view')->value('id');
    DB::table('role_permissions')->where('role_id', $staff)->where('permission_id', $permission)->delete();

    $this->actingAs($this->admin)->get(route('roles.index', ['permission_id' => $permission]))
        ->assertOk()->assertViewHas('roles', fn ($rows): bool => ! $rows->contains('id', $staff));
});

test('user and role filters validate input and protect user credentials', function () {
    $this->actingAs($this->admin)->getJson(route('users.index', ['role_id' => 999999]))
        ->assertUnprocessable()->assertJsonValidationErrors('role_id');
    $this->get(route('users.index', ['account' => 'unknown']))->assertRedirect(route('users.index'))->assertSessionHasErrors('account');
    $this->getJson(route('roles.index', ['permission_id' => 999999]))
        ->assertUnprocessable()->assertJsonValidationErrors('permission_id');
    $this->get(route('roles.index', ['sort' => 'password']))->assertRedirect(route('roles.index'))->assertSessionHasErrors('sort');

    User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Staff')->value('id')]);
    $this->get(route('users.index', ['role_id' => $this->admin->role_id, 'account' => 'mine']))
        ->assertOk()->assertViewHas('users', fn ($rows): bool => $rows->pluck('id')->all() === [$this->admin->id])
        ->assertDontSee($this->admin->password, false)->assertDontSee($this->admin->remember_token ?? 'never-match-token', false);
});
