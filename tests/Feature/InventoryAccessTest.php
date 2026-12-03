<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

test('users always have an existing inventory role', function () {
    $user = User::factory()->create();

    $this->assertDatabaseHas('roles', ['id' => $user->role_id, 'name' => 'Manager']);
});

test('catalog supports optional suppliers and exact stock boundaries', function () {
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    $id = DB::table('products')->insertGetId([
        'sku' => 'BRG-001', 'name' => 'Kertas', 'category_id' => $category,
        'supplier_id' => null, 'price' => '0.00', 'stock' => 0, 'minimum_stock' => 0,
    ]);

    $this->assertDatabaseHas('products', [
        'id' => $id, 'supplier_id' => null, 'stock' => 0, 'minimum_stock' => 0,
    ]);
});

test('legacy users receive Manager without automatic admin access', function () {
    $path = glob(database_path('migrations/*_add_inventory_role_to_users_table.php'))[0];
    $migration = require $path;
    $migration->down();
    $id = DB::table('users')->insertGetId([
        'name' => 'Akun Lama', 'email' => 'legacy@inventory.test',
        'password' => Hash::make('test-only-password'),
    ]);

    $migration->up();

    $this->assertDatabaseHas('users', [
        'id' => $id, 'role_id' => DB::table('roles')->where('name', 'Manager')->value('id'),
    ]);
});

test('permission revocation applies on the next check and is not reset by seeding', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create();
    expect(Gate::forUser($user)->allows('dashboard.view'))->toBeTrue();
    $permission = DB::table('permissions')->where('key', 'dashboard.view')->value('id');
    DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission_id', $permission)->delete();

    $this->seed(InventoryAccessSeeder::class);

    expect(Gate::forUser($user)->allows('dashboard.view'))->toBeFalse();
});

test('default role matrix grants only specified permissions', function (string $role, array $allowed) {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create(['role_id' => DB::table('roles')->where('name', $role)->value('id')]);

    $actual = collect(array_keys(config('inventory.permissions')))
        ->filter(fn (string $key): bool => $user->hasPermission($key))->values()->all();

    expect($actual)->toBe($allowed);
})->with([
    'Manager' => ['Manager', ['dashboard.view', 'products.view', 'categories.view', 'suppliers.view']],
    'Staff' => ['Staff', ['dashboard.view', 'products.view', 'products.create', 'products.update', 'categories.view', 'suppliers.view']],
    'Admin' => ['Admin', [
        'dashboard.view', 'products.view', 'products.create', 'products.update', 'products.delete',
        'categories.view', 'categories.create', 'categories.update', 'categories.delete',
        'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete',
        'users.view', 'users.create', 'users.update', 'users.delete', 'roles.view', 'roles.update',
    ]],
]);
