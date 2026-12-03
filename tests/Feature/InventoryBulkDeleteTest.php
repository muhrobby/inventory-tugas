<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

test('bulk delete endpoints are unavailable and cannot remove data', function (string $module) {
    $this->seed(InventoryAccessSeeder::class);
    $admin = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);
    $category = DB::table('categories')->insertGetId(['name' => 'Keep']);

    expect(Route::has($module.'.bulk-destroy'))->toBeFalse();
    $this->actingAs($admin)->deleteJson('/'.$module.'/bulk', ['ids' => [$category]])->assertNotFound();
    $this->assertDatabaseHas('categories', ['id' => $category]);
})->with(['products', 'categories', 'suppliers', 'users']);
