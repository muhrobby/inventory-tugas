<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(InventoryAccessSeeder::class);
    $this->admin = User::factory()->create([
        'role_id' => DB::table('roles')->where('name', 'Admin')->value('id'),
    ]);
    $this->payload = ['name' => 'Supplier uji', 'phone' => '+62 0812-3456', 'address' => 'Jl. Uji 1'];
});

test('admin creates updates and deletes unused supplier', function () {
    $this->actingAs($this->admin)->post(route('suppliers.store'), $this->payload)
        ->assertRedirect(route('suppliers.index'))->assertSessionHas('status');
    $id = DB::table('suppliers')->where('name', 'Supplier uji')->value('id');
    $this->assertDatabaseHas('suppliers', $this->payload);
    $this->put(route('suppliers.update', $id), ['name' => 'Supplier baru', 'phone' => '', 'address' => ''])
        ->assertRedirect(route('suppliers.index'));
    $this->assertDatabaseHas('suppliers', ['id' => $id, 'name' => 'Supplier baru', 'phone' => null, 'address' => null]);
    $this->delete(route('suppliers.destroy', $id))->assertRedirect(route('suppliers.index'));
    $this->assertDatabaseMissing('suppliers', ['id' => $id]);
});

test('supplier names may repeat and contacts may be omitted', function () {
    $this->actingAs($this->admin)->post(route('suppliers.store'), ['name' => 'Nama sama'])->assertSessionHasNoErrors();
    $this->post(route('suppliers.store'), ['name' => 'Nama sama'])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('suppliers', 2);
    $this->assertDatabaseHas('suppliers', ['name' => 'Nama sama', 'phone' => null, 'address' => null]);
});

test('supplier validates create and update without writing invalid input', function (string $field, mixed $value) {
    $id = DB::table('suppliers')->insertGetId($this->payload);
    $invalid = array_replace($this->payload, [$field => $value]);
    $this->actingAs($this->admin)->post(route('suppliers.store'), $invalid)->assertSessionHasErrors($field);
    $this->put(route('suppliers.update', $id), $invalid)->assertSessionHasErrors($field);
    $this->assertDatabaseCount('suppliers', 1);
    $this->assertDatabaseHas('suppliers', array_merge(['id' => $id], $this->payload));
})->with([
    ['name', ''], ['name', '   '], ['name', str_repeat('x', 151)], ['name', ['invalid']],
    ['phone', str_repeat('1', 31)], ['phone', ['invalid']],
    ['address', str_repeat('x', 10001)], ['address', ['invalid']],
]);

test('supplier accepts field length boundaries and ignores extra input', function () {
    $input = ['name' => str_repeat('n', 150), 'phone' => str_repeat('0', 30), 'address' => str_repeat('a', 10000)];
    $this->actingAs($this->admin)->post(route('suppliers.store'), $input + ['id' => 999999])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('suppliers', $input);
    $this->assertDatabaseMissing('suppliers', ['id' => 999999]);
});

test('supplier pages render escaped values and empty list', function () {
    $this->actingAs($this->admin)->get(route('suppliers.index'))->assertOk()->assertSeeText('Belum ada data.');
    $id = DB::table('suppliers')->insertGetId(['name' => '<b>Supplier</b>', 'phone' => '+62 0812-3456', 'address' => '<script>alert(1)</script>']);
    $this->get(route('suppliers.index'))->assertOk()->assertSee(e('<b>Supplier</b>'), false)
        ->assertDontSee('<b>Supplier</b>', false)->assertSee(e('<script>alert(1)</script>'), false)
        ->assertDontSee('<script>alert(1)</script>', false)->assertSeeText('+62 0812-3456');
    $this->get(route('suppliers.create'))->assertOk()->assertSeeText('Tambah Supplier');
    $this->get(route('suppliers.edit', $id))->assertOk()->assertSee(e('<b>Supplier</b>'), false);
});

test('suppliers paginate and preserve old input after validation', function () {
    foreach (range(1, 16) as $number) {
        DB::table('suppliers')->insert(['name' => sprintf('Supplier %02d', $number)]);
    }
    $this->actingAs($this->admin)->get(route('suppliers.index'))->assertOk()
        ->assertViewHas('suppliers', fn ($rows): bool => $rows->count() === 10 && $rows->total() === 16);
    $this->get(route('suppliers.index', ['page' => 2]))->assertOk()->assertSeeText('Supplier 16')->assertDontSeeText('Supplier 01');
    $this->from(route('suppliers.create'))->post(route('suppliers.store'), ['name' => '', 'phone' => '081234', 'address' => 'Tetap ada'])
        ->assertRedirect(route('suppliers.create'))->assertSessionHasErrors('name')
        ->assertSessionHasInput('phone', '081234')->assertSessionHasInput('address', 'Tetap ada');
});

test('used supplier cannot be deleted and references remain unchanged', function () {
    $id = DB::table('suppliers')->insertGetId($this->payload);
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    DB::table('products')->insert(['sku' => 'SUP-001', 'name' => 'Barang', 'category_id' => $category,
        'supplier_id' => $id, 'price' => 0, 'stock' => 0, 'minimum_stock' => 0]);

    $this->actingAs($this->admin)->followingRedirects()->delete(route('suppliers.destroy', $id))
        ->assertOk()->assertSeeText('Supplier masih digunakan oleh barang dan tidak dapat dihapus.');

    $this->assertDatabaseHas('suppliers', ['id' => $id]);
    $this->assertDatabaseHas('products', ['sku' => 'SUP-001', 'supplier_id' => $id]);
});

test('missing supplier endpoints return not found', function () {
    $this->actingAs($this->admin)->get(route('suppliers.edit', 999999))->assertNotFound();
    $this->put(route('suppliers.update', 999999), $this->payload)->assertNotFound();
    $this->delete(route('suppliers.destroy', 999999))->assertNotFound();
});

test('supplier endpoints require authentication without changing data', function () {
    $id = DB::table('suppliers')->insertGetId($this->payload);

    $this->get(route('suppliers.index'))->assertRedirect(route('login'));
    $this->get(route('suppliers.create'))->assertRedirect(route('login'));
    $this->get(route('suppliers.edit', $id))->assertRedirect(route('login'));
    $this->post(route('suppliers.store'), $this->payload)->assertRedirect(route('login'));
    $this->put(route('suppliers.update', $id), ['name' => 'Changed'])->assertRedirect(route('login'));
    $this->delete(route('suppliers.destroy', $id))->assertRedirect(route('login'));

    $this->assertDatabaseCount('suppliers', 1);
    $this->assertDatabaseHas('suppliers', array_merge(['id' => $id], $this->payload));
});

test('default roles enforce all supplier permissions', function (string $role, bool $write) {
    $id = DB::table('suppliers')->insertGetId($this->payload);
    $user = User::factory()->create(['role_id' => DB::table('roles')->where('name', $role)->value('id')]);

    $this->actingAs($user)->get(route('suppliers.index'))->assertOk();
    $this->get(route('suppliers.create'))->assertStatus($write ? 200 : 403);
    $this->get(route('suppliers.edit', $id))->assertStatus($write ? 200 : 403);
    $this->post(route('suppliers.store'), ['name' => 'Baru'])->assertStatus($write ? 302 : 403);
    $this->put(route('suppliers.update', $id), ['name' => 'Diubah'])->assertStatus($write ? 302 : 403);
    $this->delete(route('suppliers.destroy', $id))->assertStatus($write ? 302 : 403);

    if (! $write) {
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertDatabaseHas('suppliers', array_merge(['id' => $id], $this->payload));
        $this->get(route('suppliers.index'))->assertDontSeeText('Tambah Supplier')->assertDontSeeText('Hapus')->assertDontSeeText('Edit');
    }
})->with([['Admin', true], ['Staff', false], ['Manager', false]]);

test('supplier action permissions are independent and revocation takes effect', function () {
    $id = DB::table('suppliers')->insertGetId($this->payload);
    $view = DB::table('permissions')->where('key', 'suppliers.view')->value('id');
    DB::table('role_permissions')->where('role_id', $this->admin->role_id)->where('permission_id', $view)->delete();

    $this->actingAs($this->admin)->get(route('suppliers.index'))->assertForbidden();
    $this->post(route('suppliers.store'), ['name' => 'Baru'])->assertRedirect(route('suppliers.create'));
    $this->put(route('suppliers.update', $id), $this->payload)->assertRedirect(route('suppliers.edit', $id));

    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    DB::table('products')->insert(['sku' => 'USED', 'name' => 'Barang', 'category_id' => $category,
        'supplier_id' => $id, 'price' => 0, 'stock' => 0, 'minimum_stock' => 0]);
    $this->delete(route('suppliers.destroy', $id))->assertStatus(422)
        ->assertJson(['message' => 'Supplier masih digunakan oleh barang dan tidak dapat dihapus.']);

    DB::table('products')->where('sku', 'USED')->update(['supplier_id' => null]);
    $this->delete(route('suppliers.destroy', $id))->assertNoContent();
    $create = DB::table('permissions')->where('key', 'suppliers.create')->value('id');
    DB::table('role_permissions')->where('role_id', $this->admin->role_id)->where('permission_id', $create)->delete();
    $this->get(route('suppliers.create'))->assertForbidden();
    $this->post(route('suppliers.store'), ['name' => 'Dilarang'])->assertForbidden();
    $this->assertDatabaseMissing('suppliers', ['name' => 'Dilarang']);
});

test('new supplier appears in product forms and dashboard totals', function () {
    $this->actingAs($this->admin)->post(route('suppliers.store'), ['name' => 'Supplier integrasi'])->assertSessionHasNoErrors();
    $id = DB::table('suppliers')->where('name', 'Supplier integrasi')->value('id');
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    $product = DB::table('products')->insertGetId(['sku' => 'INTEGRATION', 'name' => 'Barang', 'category_id' => $category,
        'supplier_id' => $id, 'price' => 0, 'stock' => 0, 'minimum_stock' => 0]);

    $this->get(route('products.create'))->assertOk()->assertSeeText('Supplier integrasi');
    $this->get(route('products.edit', $product))->assertOk()->assertSeeText('Supplier integrasi');
    $this->get(route('products.index'))->assertOk()->assertSeeText('Supplier integrasi');
    $this->get(route('dashboard'))->assertOk()->assertViewHas('totalSuppliers', 1);
});
