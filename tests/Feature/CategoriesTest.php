<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(InventoryAccessSeeder::class);
    $this->admin = User::factory()->create([
        'role_id' => DB::table('roles')->where('name', 'Admin')->value('id'),
    ]);
    $this->payload = ['name' => 'Kategori uji', 'description' => 'Deskripsi uji'];
});

test('admin creates updates and deletes unused category', function () {
    $this->actingAs($this->admin)->post(route('categories.store'), $this->payload)
        ->assertRedirect(route('categories.index'))->assertSessionHas('status');
    $id = DB::table('categories')->where('name', 'Kategori uji')->value('id');
    $this->assertDatabaseHas('categories', $this->payload);
    $this->put(route('categories.update', $id), ['name' => 'Kategori baru', 'description' => null])
        ->assertRedirect(route('categories.index'));
    $this->assertDatabaseHas('categories', ['id' => $id, 'name' => 'Kategori baru', 'description' => null]);
    $this->delete(route('categories.destroy', $id))->assertRedirect(route('categories.index'));
    $this->assertDatabaseMissing('categories', ['id' => $id]);
});

test('category validates create and update without changing stored data', function (string $field, mixed $value) {
    $id = DB::table('categories')->insertGetId($this->payload);
    $invalid = array_replace($this->payload, [$field => $value]);
    $this->actingAs($this->admin)->post(route('categories.store'), $invalid)->assertSessionHasErrors($field);
    $this->put(route('categories.update', $id), $invalid)->assertSessionHasErrors($field);
    $this->assertDatabaseCount('categories', 1);
    $this->assertDatabaseHas('categories', array_merge(['id' => $id], $this->payload));
})->with([
    ['name', ''], ['name', '   '], ['name', str_repeat('x', 101)],
    ['name', ['invalid']], ['description', ['invalid']], ['description', str_repeat('x', 10001)],
]);

test('unique name allows own record but not duplicate category', function () {
    $id = DB::table('categories')->insertGetId($this->payload);
    DB::table('categories')->insert(['name' => 'Lain']);
    $this->actingAs($this->admin)->post(route('categories.store'), $this->payload)->assertSessionHasErrors('name');
    $this->put(route('categories.update', $id), $this->payload)->assertSessionHasNoErrors();
    $this->put(route('categories.update', $id), ['name' => 'Lain'])->assertSessionHasErrors('name');
});

test('category pages render database values and escape content', function () {
    $id = DB::table('categories')->insertGetId(['name' => '<b>ATK</b>', 'description' => '<script>alert(1)</script>']);

    $this->actingAs($this->admin)->get(route('categories.index'))->assertOk()
        ->assertSee(e('<b>ATK</b>'), false)->assertDontSee('<b>ATK</b>', false)
        ->assertSee(e('<script>alert(1)</script>'), false)->assertDontSee('<script>alert(1)</script>', false);
    $this->get(route('categories.create'))->assertOk()->assertSeeText('Tambah Kategori');
    $this->get(route('categories.edit', $id))->assertOk()->assertSee(e('<b>ATK</b>'), false);
});

test('empty category list and pagination render correctly', function () {
    $this->actingAs($this->admin)->get(route('categories.index'))->assertOk()->assertSeeText('Belum ada data.');

    foreach (range(1, 16) as $number) {
        DB::table('categories')->insert(['name' => sprintf('Kategori %02d', $number)]);
    }

    $this->get(route('categories.index'))->assertViewHas('categories', fn ($rows): bool => $rows->count() === 10 && $rows->total() === 16);
    $this->get(route('categories.index', ['page' => 2]))->assertOk()->assertSeeText('Kategori 16')->assertDontSeeText('Kategori 01');
});

test('used category cannot be deleted and product stays intact', function () {
    $id = DB::table('categories')->insertGetId($this->payload);
    DB::table('products')->insert(['sku' => 'CAT-001', 'name' => 'Barang uji', 'category_id' => $id, 'price' => 0, 'stock' => 0, 'minimum_stock' => 0]);

    $this->actingAs($this->admin)->followingRedirects()->delete(route('categories.destroy', $id))
        ->assertOk()->assertSeeText('Kategori masih digunakan oleh barang dan tidak dapat dihapus.');
    $this->assertDatabaseHas('categories', ['id' => $id]);
    $this->assertDatabaseHas('products', ['sku' => 'CAT-001', 'category_id' => $id]);
});

test('missing category endpoints return not found', function () {
    $this->actingAs($this->admin)->get(route('categories.edit', 999999))->assertNotFound();
    $this->put(route('categories.update', 999999), $this->payload)->assertNotFound();
    $this->delete(route('categories.destroy', 999999))->assertNotFound();
});

test('all category endpoints require authentication', function () {
    $id = DB::table('categories')->insertGetId($this->payload);

    $this->get(route('categories.index'))->assertRedirect(route('login'));
    $this->get(route('categories.create'))->assertRedirect(route('login'));
    $this->get(route('categories.edit', $id))->assertRedirect(route('login'));
    $this->post(route('categories.store'), ['name' => 'New'])->assertRedirect(route('login'));
    $this->put(route('categories.update', $id), ['name' => 'Changed'])->assertRedirect(route('login'));
    $this->delete(route('categories.destroy', $id))->assertRedirect(route('login'));
    $this->assertDatabaseHas('categories', array_merge(['id' => $id], $this->payload));
    $this->assertDatabaseCount('categories', 1);
});

test('default roles enforce category permissions', function (string $role, bool $write) {
    $id = DB::table('categories')->insertGetId($this->payload);
    $user = User::factory()->create(['role_id' => DB::table('roles')->where('name', $role)->value('id')]);

    $this->actingAs($user)->get(route('categories.index'))->assertOk();
    $this->get(route('categories.create'))->assertStatus($write ? 200 : 403);
    $this->get(route('categories.edit', $id))->assertStatus($write ? 200 : 403);
    $this->post(route('categories.store'), ['name' => 'Baru'])->assertStatus($write ? 302 : 403);
    $this->put(route('categories.update', $id), ['name' => 'Diubah'])->assertStatus($write ? 302 : 403);
    $this->delete(route('categories.destroy', $id))->assertStatus($write ? 302 : 403);
    if (! $write) {
        $this->assertDatabaseHas('categories', array_merge(['id' => $id], $this->payload));
        $this->assertDatabaseCount('categories', 1);
        $this->get(route('categories.index'))->assertDontSeeText('Tambah Kategori')->assertDontSeeText('Hapus');
    }
})->with([['Admin', true], ['Staff', false], ['Manager', false]]);

test('category permissions are independent and revocation takes effect immediately', function () {
    $id = DB::table('categories')->insertGetId($this->payload);
    $permissionId = DB::table('permissions')->where('key', 'categories.view')->value('id');
    DB::table('role_permissions')->where('role_id', $this->admin->role_id)->where('permission_id', $permissionId)->delete();

    $this->actingAs($this->admin)->get(route('categories.index'))->assertForbidden();
    $this->post(route('categories.store'), ['name' => 'Baru'])->assertRedirect(route('categories.create'));
    $this->put(route('categories.update', $id), $this->payload)->assertRedirect(route('categories.edit', $id));
    DB::table('products')->insert(['sku' => 'USED', 'name' => 'Barang', 'category_id' => $id, 'price' => 0, 'stock' => 0, 'minimum_stock' => 0]);
    $this->delete(route('categories.destroy', $id))->assertStatus(422)->assertJson(['message' => 'Kategori masih digunakan oleh barang dan tidak dapat dihapus.']);
    DB::table('products')->where('sku', 'USED')->delete();
    $this->delete(route('categories.destroy', $id))->assertNoContent();

    $permissionId = DB::table('permissions')->where('key', 'categories.create')->value('id');
    DB::table('role_permissions')->where('role_id', $this->admin->role_id)->where('permission_id', $permissionId)->delete();
    $this->post(route('categories.store'), ['name' => 'Dilarang'])->assertForbidden();
    $this->assertDatabaseMissing('categories', ['name' => 'Dilarang']);
});

test('new category appears in product form and dashboard totals', function () {
    $this->actingAs($this->admin)->post(route('categories.store'), ['name' => 'Kategori integrasi'])->assertSessionHasNoErrors();
    $this->get(route('products.create'))->assertOk()->assertSeeText('Kategori integrasi');
    $this->get(route('dashboard'))->assertOk()->assertViewHas('totalCategories', 1);
    $this->from(route('categories.create'))->post(route('categories.store'), ['name' => 'Kategori integrasi', 'description' => 'Tetap ada'])
        ->assertSessionHasErrors('name')->assertSessionHasInput('description', 'Tetap ada');
});
