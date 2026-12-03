<?php

use App\Models\User;
use Database\Seeders\InventoryDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('demo seed fills inventory without resetting existing passwords or stock', function () {
    config(['inventory.demo_password' => 'test-only-not-a-demo-credential']);
    $this->seed(InventoryDemoSeeder::class);
    $admin = User::where('email', 'admin@inventory.test')->firstOrFail();
    $hash = $admin->password;
    DB::table('products')->where('sku', 'BRG-001')->update(['stock' => 99]);

    config(['inventory.demo_password' => 'changed-test-input']);
    $this->seed(InventoryDemoSeeder::class);

    $this->assertDatabaseCount('users', 3);
    $this->assertDatabaseCount('categories', 5);
    $this->assertDatabaseCount('suppliers', 5);
    $this->assertDatabaseCount('products', 15);
    expect($admin->fresh()->password)->toBe($hash);
    expect(Hash::check('test-only-not-a-demo-credential', $hash))->toBeTrue();
    $this->assertDatabaseHas('products', ['sku' => 'BRG-001', 'stock' => 99]);
});

test('missing demo password leaves database unchanged', function () {
    config(['inventory.demo_password' => null]);

    expect(fn () => $this->seed(InventoryDemoSeeder::class))->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('products', 0);
});

test('demo seed is blocked in production', function () {
    app()->instance('env', 'production');
    config(['inventory.demo_password' => 'test-only-not-a-demo-credential']);

    expect(fn () => (new InventoryDemoSeeder)->run())->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('products', 0);
});
