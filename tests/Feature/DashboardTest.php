<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('dashboard counts records and separates empty thin and safe stock', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create();
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    DB::table('suppliers')->insert(['name' => 'Supplier']);

    foreach ([['A', 0, 0], ['B', 5, 5], ['C', 100, 5]] as [$sku, $stock, $minimum]) {
        DB::table('products')->insert([
            'sku' => $sku, 'name' => 'Barang '.$sku, 'category_id' => $category,
            'price' => 0, 'stock' => $stock, 'minimum_stock' => $minimum,
        ]);
    }

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertViewHasAll([
        'totalProducts' => 3, 'totalCategories' => 1, 'totalSuppliers' => 1,
        'safeStockCount' => 1, 'thinStockCount' => 1, 'emptyStockCount' => 1,
    ])->assertSeeText('Habis')->assertSeeText('Menipis');
});

test('dashboard reflects database changes on the next request', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create();
    $category = DB::table('categories')->insertGetId(['name' => 'Kategori dinamis']);
    $product = DB::table('products')->insertGetId([
        'sku' => 'DYNAMIC-001', 'name' => 'Barang dinamis',
        'category_id' => $category, 'price' => 0,
        'stock' => 100, 'minimum_stock' => 5,
    ]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()->assertViewHasAll(['totalProducts' => 1, 'thinStockCount' => 0, 'emptyStockCount' => 0])
        ->assertViewHas('attentionProducts', fn ($rows): bool => $rows->isEmpty())
        ->assertDontSee('Barang dinamis');

    DB::table('products')->where('id', $product)->update(['stock' => 5]);
    DB::table('categories')->insert(['name' => 'Kategori kedua']);
    DB::table('suppliers')->insert(['name' => 'Supplier baru']);

    $this->get(route('dashboard'))->assertOk()->assertViewHasAll([
        'totalProducts' => 1, 'totalCategories' => 2,
        'totalSuppliers' => 1, 'thinStockCount' => 1, 'emptyStockCount' => 0,
    ])->assertSeeText('Barang dinamis');
});

test('all default roles can view the dashboard', function (string $role) {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create([
        'role_id' => DB::table('roles')->where('name', $role)->value('id'),
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
})->with(['Admin', 'Staff', 'Manager']);

test('dashboard shows safe fallback while product listing is unavailable', function () {
    if (Route::has('products.index')) {
        $this->markTestSkipped('F03 sudah menyediakan daftar Barang; lanjutkan Task 4.');
    }

    $this->seed(InventoryAccessSeeder::class);

    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()->assertSeeText('Daftar barang segera tersedia')
        ->assertDontSeeText('Lihat Semua Barang');
});

test('dashboard product link follows products view permission', function (bool $allowed) {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create([
        'role_id' => DB::table('roles')->where('name', 'Admin')->value('id'),
    ]);

    if (! $allowed) {
        $permission = DB::table('permissions')->where('key', 'products.view')->value('id');
        DB::table('role_permissions')->where('role_id', $user->role_id)
            ->where('permission_id', $permission)->delete();
    }

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

    if ($allowed) {
        $response->assertSeeText('Lihat Semua Barang')
            ->assertSee('href="'.route('products.index').'"', false);
    } else {
        $response->assertDontSeeText('Lihat Semua Barang')
            ->assertDontSeeText('Daftar barang segera tersedia');
    }
})->with([true, false]);

test('dashboard leads to real product listing and protects direct access', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create([
        'role_id' => DB::table('roles')->where('name', 'Admin')->value('id'),
    ]);
    $category = DB::table('categories')->insertGetId(['name' => 'Integrasi F02']);
    DB::table('products')->insert([
        'sku' => 'F02-LINK-001', 'name' => 'Barang integrasi F02',
        'category_id' => $category, 'price' => 0,
        'stock' => 2, 'minimum_stock' => 5,
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSeeText('Lihat Semua Barang')
        ->assertSee('href="'.route('products.index').'"', false);
    $this->get(route('products.index'))->assertOk()->assertSeeText('F02-LINK-001');

    $permission = DB::table('permissions')->where('key', 'products.view')->value('id');
    DB::table('role_permissions')->where('role_id', $user->role_id)
        ->where('permission_id', $permission)->delete();

    $this->get(route('dashboard'))->assertOk()->assertDontSeeText('Lihat Semua Barang');
    $this->get(route('products.index'))->assertForbidden();
});

test('dashboard stock summary links target matching product status only with view permission', function (bool $allowed) {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);
    if (! $allowed) {
        $permission = DB::table('permissions')->where('key', 'products.view')->value('id');
        DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission_id', $permission)->delete();
    }

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
    foreach (['safe', 'low', 'out'] as $status) {
        if ($allowed) {
            $response->assertSee('href="'.route('products.index', ['status' => $status]).'"', false);
        } else {
            $response->assertDontSee('href="'.route('products.index', ['status' => $status]).'"', false);
        }
    }
})->with([true, false]);

test('attention table returns five rows in stable stock then sku order', function () {
    $this->seed(InventoryAccessSeeder::class);
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);

    foreach (['G', 'F', 'E', 'D', 'C', 'B', 'A'] as $sku) {
        DB::table('products')->insert([
            'sku' => $sku, 'name' => 'Barang '.$sku, 'category_id' => $category,
            'price' => 0, 'stock' => $sku === 'G' ? 0 : 2, 'minimum_stock' => 5,
        ]);
    }

    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()->assertViewHas('attentionProducts', fn ($rows): bool => $rows->pluck('sku')->all() === ['G', 'A', 'B', 'C', 'D']);
});

test('empty inventory renders zero counts without invalid progress values', function () {
    $this->seed(InventoryAccessSeeder::class);

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertViewHasAll([
        'totalProducts' => 0, 'totalCategories' => 0, 'totalSuppliers' => 0,
        'safeStockCount' => 0, 'thinStockCount' => 0, 'emptyStockCount' => 0,
    ])->assertSeeText('Belum ada barang yang perlu perhatian.')
        ->assertDontSee('NaN')->assertDontSee('INF');
});

test('dashboard denies missing permission even when user knows URL', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create();
    $permission = DB::table('permissions')->where('key', 'dashboard.view')->value('id');
    DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission_id', $permission)->delete();

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

test('dashboard escapes user-controlled names', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create(['name' => '<img src=x onerror=alert(1)>']);
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    DB::table('products')->insert([
        'sku' => 'XSS-001', 'name' => '<script>alert(1)</script>', 'category_id' => $category,
        'price' => 0, 'stock' => 0, 'minimum_stock' => 0,
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSee(e($user->name), false)->assertDontSee($user->name, false)
        ->assertSee(e('<script>alert(1)</script>'), false)->assertDontSee('<script>alert(1)</script>', false);
});
