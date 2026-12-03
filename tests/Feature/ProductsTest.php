<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(InventoryAccessSeeder::class);
    $this->admin = User::factory()->create([
        'role_id' => DB::table('roles')->where('name', 'Admin')->value('id'),
    ]);
    $this->categoryId = DB::table('categories')->insertGetId(['name' => 'ATK tes']);
    $this->payload = [
        'sku' => 'SKU-001', 'name' => 'Pulpen biru',
        'category_id' => $this->categoryId, 'supplier_id' => null,
        'price' => '2500.50', 'stock' => 10, 'minimum_stock' => 5,
        'description' => 'Barang uji',
    ];
});

test('product list searches sku and name with pagination', function () {
    foreach (range(1, 11) as $number) {
        DB::table('products')->insert(array_replace($this->payload, [
            'sku' => sprintf('SKU-%03d', $number), 'name' => sprintf('Barang %02d', $number),
        ]));
    }
    DB::table('products')->insert(array_replace($this->payload, ['sku' => 'OTHER-002', 'name' => 'Kertas putih']));

    $this->actingAs($this->admin)->get(route('products.index', ['q' => 'SKU-001']))
        ->assertOk()->assertSeeText('Barang 01')->assertDontSeeText('Kertas putih');
    $this->get(route('products.index', ['q' => 'Kertas']))
        ->assertOk()->assertSeeText('Kertas putih')->assertDontSeeText('Pulpen biru');
    $this->get(route('products.index', ['q' => "' OR 1=1 --"]))
        ->assertOk()->assertSeeText('Tidak ada hasil sesuai filter. Coba ubah atau reset filter.');
    $this->get(route('products.index', ['q' => ['invalid']]))
        ->assertSessionHasErrors('q');
});

test('product list requires authentication and view permission', function () {
    $this->get(route('products.index'))->assertRedirect(route('login'));
    $permission = DB::table('permissions')->where('key', 'products.view')->value('id');
    DB::table('role_permissions')->where('role_id', $this->admin->role_id)
        ->where('permission_id', $permission)->delete();
    $this->actingAs($this->admin)->get(route('products.index'))->assertForbidden();
});

test('admin creates and updates product including nullable supplier', function () {
    $this->actingAs($this->admin)->get(route('products.create'))->assertOk()->assertSeeText('ATK tes');
    $this->post(route('products.store'), $this->payload)->assertRedirect(route('products.index'));
    $this->assertDatabaseHas('products', ['sku' => 'SKU-001', 'supplier_id' => null, 'stock' => 10]);
    $id = DB::table('products')->where('sku', 'SKU-001')->value('id');
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Supplier tes']);
    $this->get(route('products.edit', $id))->assertOk()->assertSee('SKU-001');
    $this->put(route('products.update', $id), array_replace($this->payload, [
        'stock' => 0, 'price' => '0.00', 'minimum_stock' => 0, 'supplier_id' => $supplier,
    ]))->assertRedirect(route('products.index'));
    $this->assertDatabaseHas('products', ['id' => $id, 'stock' => 0, 'supplier_id' => $supplier]);
});

test('product validates fields on create and update without writing invalid data', function (string $field, mixed $value) {
    $id = DB::table('products')->insertGetId($this->payload);
    $invalid = array_replace($this->payload, [$field => $value]);
    $this->actingAs($this->admin)->post(route('products.store'), $invalid)
        ->assertSessionHasErrors($field);
    $this->put(route('products.update', $id), $invalid)->assertSessionHasErrors($field);
    $this->assertDatabaseCount('products', 1);
    $this->assertDatabaseHas('products', ['id' => $id, 'sku' => 'SKU-001', 'stock' => 10]);
})->with([
    ['sku', ''], ['sku', str_repeat('x', 51)], ['name', ''], ['name', str_repeat('x', 151)],
    ['category_id', null], ['category_id', 999999], ['supplier_id', 999999],
    ['price', -1], ['price', '1.001'], ['price', '1000000000000.00'],
    ['stock', -1], ['stock', 1.5], ['stock', '4294967296'],
    ['minimum_stock', -1], ['minimum_stock', 1.5], ['description', ['invalid']],
]);

test('sku uniqueness permits current record but rejects another record', function () {
    $id = DB::table('products')->insertGetId($this->payload);
    DB::table('products')->insert(array_replace($this->payload, ['sku' => 'SKU-002']));
    $this->actingAs($this->admin)->post(route('products.store'), $this->payload)
        ->assertSessionHasErrors('sku');
    $this->put(route('products.update', $id), $this->payload)->assertSessionHasNoErrors();
    $this->put(route('products.update', $id), array_replace($this->payload, ['sku' => 'SKU-002']))
        ->assertSessionHasErrors('sku');
});

test('missing product edit and update return not found', function () {
    $this->actingAs($this->admin)->get(route('products.edit', 999999))->assertNotFound();
    $this->put(route('products.update', 999999), $this->payload)->assertNotFound();
});

test('default role permissions protect every product endpoint', function (string $role, bool $canWrite, bool $canDelete) {
    $id = DB::table('products')->insertGetId($this->payload);
    $user = User::factory()->create(['role_id' => DB::table('roles')->where('name', $role)->value('id')]);
    $this->actingAs($user)->get(route('products.index'))->assertOk();
    $this->get(route('products.create'))->assertStatus($canWrite ? 200 : 403);
    $this->get(route('products.edit', $id))->assertStatus($canWrite ? 200 : 403);
    $this->post(route('products.store'), array_replace($this->payload, ['sku' => 'NEW-001']))
        ->assertStatus($canWrite ? 302 : 403);
    $this->put(route('products.update', $id), array_replace($this->payload, ['stock' => 3]))
        ->assertStatus($canWrite ? 302 : 403);
    $this->delete(route('products.destroy', $id))->assertStatus($canDelete ? 302 : 403);
    if ($canDelete) {
        $this->assertDatabaseMissing('products', ['id' => $id]);
    } else {
        $this->assertDatabaseHas('products', ['id' => $id, 'stock' => $canWrite ? 3 : 10]);
    }
})->with([['Admin', true, true], ['Staff', true, false], ['Manager', false, false]]);

test('product write endpoints redirect guests without changing data', function () {
    $id = DB::table('products')->insertGetId($this->payload);
    $this->get(route('products.create'))->assertRedirect(route('login'));
    $this->get(route('products.edit', $id))->assertRedirect(route('login'));
    $this->post(route('products.store'), $this->payload)->assertRedirect(route('login'));
    $this->put(route('products.update', $id), $this->payload)->assertRedirect(route('login'));
    $this->delete(route('products.destroy', $id))->assertRedirect(route('login'));
    $this->assertDatabaseCount('products', 1);
    $this->assertDatabaseHas('products', ['id' => $id, 'stock' => 10]);
});

test('product delete rejects missing records', function () {
    $this->actingAs($this->admin)->delete(route('products.destroy', 999999))->assertNotFound();
});

test('product action permissions remain independent of view permission', function () {
    $id = DB::table('products')->insertGetId($this->payload);
    $permission = DB::table('permissions')->where('key', 'products.view')->value('id');
    DB::table('role_permissions')->where('role_id', $this->admin->role_id)->where('permission_id', $permission)->delete();
    $this->actingAs($this->admin)->post(route('products.store'), array_replace($this->payload, ['sku' => 'ACTION-001']))
        ->assertRedirect(route('products.create'));
    $this->put(route('products.update', $id), $this->payload)->assertRedirect(route('products.edit', $id));
    $this->delete(route('products.destroy', $id))->assertNoContent();
    $this->get(route('products.index'))->assertForbidden();
});
