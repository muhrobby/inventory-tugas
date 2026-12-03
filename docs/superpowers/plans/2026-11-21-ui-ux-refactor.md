# Refactor UI/UX Inventra Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task, or superpowers:subagent-driven-development only when pengguna memilih delegasi. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menerapkan PRD v1.2: Google Fonts Inter, pill buttons, shadow/border, filter profesional seluruh daftar, pagination 5/10/20/50, SweetAlert2, loading, dan bulk delete atomik tanpa regresi RBAC.

**Architecture:** Pertahankan Laravel monolith, Query Builder, Gate dan Blade inheritance/includes existing. Query filter tetap di controller masing-masing; dua partial bersama untuk toolbar/pagination, bukan generic CRUD/service/repository. Satu modul JS menangani submit/confirm/loading/selection, memakai SweetAlert2 lokal melalui Vite.

**Tech Stack:** PHP 8.5, Laravel terverifikasi 13.43.0, Blade, Tailwind 4, Vite Plus existing, MySQL; Pest dengan SQLite in-memory. Dependency baru hanya `sweetalert2`.

**Spec:** `docs/PRD.md` versi 1.2, khususnya §3.1–3.3, §6 dan acceptance criteria 13–18; `docs/superpowers/specs/2026-11-21-ui-ux-refactor-design.md` (desain disetujui pengguna).

**Status:** Rencana implementasi disetujui pengguna pada 2026-11-21; belum dieksekusi. Metode eksekusi menunggu pilihan pengguna. F01–F08 sebelumnya sudah tersedia dan diuji pengguna; requirement baru belum dikerjakan.

## Global Constraints

- Bahasa aplikasi: Indonesia. Stack Laravel monolith + Blade biasa + Tailwind + vanilla JavaScript. Tanpa Bootstrap, Flux, Blade component, SPA, DataTables, jQuery atau dependency ikon.
- Gunakan `@extends`, `@section`, `@yield`, dan `@include`. Partial hanya markup bersama; jangan membuat abstraksi setiap input/tombol/kartu.
- Inter melalui Google Fonts, weights 400/500/600/700, `display=swap`, fallback system font. Tidak memuat Inter lokal. Google menerima request font; SweetAlert2/JS/CSS aplikasi tetap dibundle lokal.
- Semua tombol aksi pill; icon-only lingkaran, nama aksesibel, target minimum 44px. Edit anchor bergaya tombol, Hapus submit button. Shadow ringan dan border tabel terlihat.
- Pagination CRUD 5/10/20/50, default 10. Role maksimum tiga tanpa pagination/bulk delete; tabel perhatian dashboard maksimum lima.
- Semua daftar memiliki filter relevan, sort whitelist stabil, Terapkan/Reset, indikator aktif dan jumlah hasil. Tidak membuat status aktif/nonaktif atau kolom baru.
- Hapus massal atomik: satu item gagal membatalkan seluruh pilihan. Pilihan hanya halaman aktif, maksimum 50 ID, permission `*.delete`, CSRF, proteksi akun sendiri dan FK RESTRICT dipertahankan.
- Jangan mengubah password/role/login flow, invariant Admin `roles.view`/`roles.update`, seed, migration, data MySQL pengguna, atau dependencies lain.
- Jangan menghapus tes. Update assertion pagination lama yang memang berubah, jangan menurunkan cakupan. Enam known legacy settings errors `Route [profile.edit] not defined.` bukan scope refactor.
- Sebelum edit: baca memory, `.ai/rules/index.md`, aturan frontend; grep keyword `filter|pagination|delete|frontend|plan` pada `.ai/rules`. Aktifkan skills domain Laravel, testing, security, frontend/Tailwind saat eksekusi.
- Versi dependency diperiksa ulang sebelum memakai API. Tidak ada commit/init Git otomatis: direktori terakhir bukan Git repository. Bila repo ternyata tersedia, commit hanya sesuai instruksi pengguna.
- Checkpoint memory setelah task meaningful. Tidak menjalankan test pada database aplikasi; konfirmasi SQLite `:memory:` di phpunit.xml/Pest sebelum test.

## Audit awal dan file map

Terverifikasi saat menulis rencana: ProductController hanya `q` dan paginate(15); Category/User index juga paginate(15). `app.js` memakai listener `window.confirm`; `app.css` memiliki empat `@font-face` lokal, tombol native sudah radius pill tetapi anchor aksi belum konsisten. Head bersama sudah dipakai layout; alerts memakai session status. Reuse seluruh fondasi itu.

| Path | Tanggung jawab |
|---|---|
| `resources/views/partials/head.blade.php` | Google Fonts link/preconnect |
| `resources/css/app.css` | Font stack, tombol, panel/tabel, spinner dan Swal |
| `resources/views/auth/login.blade.php` | Audit tombol/login/status |
| `resources/views/layouts/app.blade.php` | Indikator navigasi dan panel existing |
| `resources/views/partials/header.blade.php`, `resources/views/partials/sidebar.blade.php` | Semua aksi pill, logout/loading/sidebar tetap bekerja |
| `resources/views/partials/alerts.blade.php` | Sukses fallback aman, error tetap inline |
| `resources/views/partials/list-toolbar.blade.php` (new) | GET form field/filter/sort/per_page, chip dan total |
| `resources/views/partials/pagination.blade.php` (new) | Pagination Blade biasa tanpa `<x-...>` |
| `resources/views/products/index.blade.php`, `resources/views/categories/index.blade.php`, `resources/views/suppliers/index.blade.php`, `resources/views/users/index.blade.php`, `resources/views/roles/index.blade.php` | Toolbar, table borders/actions, master counts; bulk hanya empat CRUD |
| `resources/views/products/form.blade.php`, `resources/views/categories/form.blade.php`, `resources/views/suppliers/form.blade.php`, `resources/views/users/form.blade.php`, `resources/views/roles/edit.blade.php`, `resources/views/dashboard.blade.php` | Panel/buttons/status links, tidak mengubah business forms |
| `app/Http/Controllers/ProductController.php`, `CategoryController.php`, `SupplierController.php`, `UserController.php`, `RoleController.php` di direktori sama | Query filter/sort; empat CRUD juga bulkDestroy |
| `routes/web.php` | Empat DELETE statis bulk |
| `resources/js/interactions.js` (new), `resources/js/app.js` | Satu lifecycle confirm/selection/loading, sidebar existing dipertahankan |
| `package.json`, `package-lock.json` | SweetAlert2 saja |
| `tests/Feature/InventoryListFiltersTest.php`, `InventoryBulkDeleteTest.php`, `InventoryUiTest.php` (new) | Perilaku query, atomisitas, markup UI |
| `tests/Feature/ProductsTest.php`, `CategoriesTest.php`, `SuppliersTest.php`, `UsersTest.php` | Update expected default pagination 15 menjadi 10 |
| `docs/memory.md` | Hasil/checkpoint; tidak membuat dokumentasi lain tanpa permintaan |

File font Inter lama tidak perlu dihapus agar requirement terpenuhi: hapus referensi dan rebuild saja. Penghapusan file fisik opsional hanya setelah audit dan izin; jangan menyapu folder font atau output build secara manual.

## Kontrak lintas task

- Query keys umum: `q`, `sort`, `per_page`, `page`. Barang: `status` (`safe|low|out`), `category_id`, `supplier_id` (ID atau `none`). Kategori: `usage` (`used|unused`), `description_state` (`filled|empty`). Supplier: `usage`, `phone_state`, `address_state`. Pengguna: `role_id`, `account` (`mine|others`). Role: `role_id`, `permission_id`; key ID kosong berarti Semua.
- Sort keys: `name_asc|name_desc` semua daftar; `newest|oldest` empat CRUD; `stock_asc|stock_desc` Barang; `products_desc|products_asc` Kategori/Supplier. Default `name_asc`, tie-break `<table>.id ASC`.
- Setiap index menyiapkan `$filters` (validated nonempty query), `$fields` (`key => ['label'=>string,'options'=>array<string|int,string>]`), `$sortOptions`, `$total` (jumlah semua data yang boleh dilihat), paginator existing (`$products/$categories/$suppliers/$users`), atau `$roles` Collection. Partial menerima `$count`, `$route`, `$paginated` boolean. Query kosong dibuang sebelum appends, termasuk page; pakai hanya validated query, bukan withQueryString sembarang.
- Filter error GET: JSON request 422; HTML redirect **ke index bersih yang bernama** dengan errors, bukan kembali ke URL invalid (hindari redirect loop). Implementasi index gunakan `Validator::make`; jika gagal `return redirect()->route('<module>.index')->withErrors($validator)`. Signature index menjadi `View|RedirectResponse`, semua parameter `Request $request`. Tidak melakukan query filter sebelum validasi berhasil.
- Bulk: DELETE `/products/bulk`, `/categories/bulk`, `/suppliers/bulk`, `/users/bulk`, names `<module>.bulk-destroy`, methods `bulkDestroy(Request $request): RedirectResponse|Response`. Auth + can delete; view tidak menjadi syarat delete tambahan. Body `ids[]` 1–50 integer unik. Missing record saat transaksi = validation error; tidak delete sebagian.
- UI hooks: `form[data-confirm]`, `form[data-bulk]`, checkbox `[data-row-select]` dengan `form="bulk-delete"`, `[data-select-all]`, `[data-selection-count]`, `[data-bulk-submit]`, `[data-flash-success]`, `[data-navigation]`. Delete submit disabled dari HTML sampai JS handler siap. Selector halaman/reset/sort tidak membawa selection.

## Task 1: Fondasi visual Google Inter, pill, shadow dan border

**Files:** head/app.css/layout/header/sidebar/login/dashboard, empat form CRUD dan roles/edit; test InventoryUiTest.

**Interfaces:** Produces CSS `.btn`, `.btn-primary`, `.btn-danger`, `.btn-secondary`, `.panel`, `.table-shell`, `.data-table`, `.spinner`; tidak mengubah aksi/route/form field.

- [x] **Step 1: Baseline dan scaffold test**

```bash
git status --short
php artisan route:list --except-vendor --no-interaction
composer show laravel/framework --no-interaction
php artisan make:test --pest InventoryUiTest --no-interaction
php artisan test --compact tests/Feature/InventoryNavigationTest.php tests/Feature/RolePermissionsTest.php
```

Jika Git gagal, catat bukan repo dan lanjut tanpa Git. Baca package.json dan phpunit.xml, test siblings. Jangan install apa pun di task ini.

- [x] **Step 2: Write RED Google Fonts test**

```php
<?php

test('login loads Google Inter with fallback font strategy', function () {
    $this->get(route('login'))->assertOk()
        ->assertSee('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap', false)
        ->assertSee('https://fonts.gstatic.com', false);
});
```

Run `php artisan test --compact tests/Feature/InventoryUiTest.php`; expected missing font URL.

- [x] **Step 3: Edit head dan CSS**

Tambahkan sebelum @vite, gunakan URL Blade escaped agar test konsisten:

```blade
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="{{ 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap' }}" rel="stylesheet">
```

Hapus empat blok @font-face, pertahankan --font-sans. Ganti --color-line menjadi `#cbd5e1`, --shadow-panel menjadi `0 4px 14px rgb(25 39 72 / 8%)`. Tambah:

```css
@layer components {
    .btn { @apply inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-transparent px-5 py-2 text-sm font-semibold; }
    .btn-primary { @apply bg-brand text-white hover:bg-indigo-700; }
    .btn-secondary { @apply border-line bg-white text-ink hover:bg-slate-50; }
    .btn-danger { @apply bg-red-700 text-white hover:bg-red-800; }
    .panel { @apply rounded-xl border border-line bg-white p-5 shadow-panel; }
    .table-shell { @apply overflow-x-auto rounded-xl border border-line bg-white shadow-panel; }
    .data-table { @apply w-full border-collapse text-left text-sm; }
    .data-table th, .data-table td { @apply border border-line p-4; }
    .data-table thead { @apply bg-slate-100; }
    .data-table tbody tr:hover { @apply bg-slate-50; }
    .spinner { display:inline-block; width:1rem; height:1rem; border:2px solid currentColor; border-right-color:transparent; border-radius:50%; animation:spin .7s linear infinite; }
}
button:disabled, .btn[aria-disabled="true"] { opacity:.55; cursor:not-allowed; }
@keyframes spin { to { transform:rotate(360deg); } }
@media (prefers-reduced-motion:reduce) { .spinner { animation:none; } }
```

Tambahkan `.btn`/varian ke aksi yang relevan, jangan menimpa active sidebar link menjadi tombol primer. Tombol toggle/sidebar icon memakai `min-w-11 rounded-full`; tautan navigasi sidebar bukan tombol aksi dan tetap desain existing. Terapkan panel/shadow pada kartu dashboard dan panel form; table-shell/data-table pada tabel dashboard juga. Jangan mengubah field/permission checks atau menghapus error partial.

- [x] Automated checks: `InventoryUiTest` + `InventoryNavigationTest` passed (12/12); build passed; view cache/clear passed. Browser visual checklist pending; Task 1 belum fully complete.

```bash
php artisan test --compact tests/Feature/InventoryUiTest.php tests/Feature/InventoryNavigationTest.php
npm run build
```

Browser check visual setelah build: Inter Network dari Google, fallback jika block font; pill termasuk logout/login/toggle; shadow dan border nyata. Pure visual tidak memerlukan tes CSS declaration yang rapuh. Catat checkpoint memory, jangan klaim browser lulus tanpa membuka UI.

## Task 2: Filter dan pagination Barang

**Files:** ProductController@index, InventoryListFiltersTest baru, ProductsTest existing.

**Interfaces:** Produces validated query Barang, `$fields/$sortOptions/$filters/$total`, default paginator 10; consumes tabel existing, auth can products.view.

- [ ] **Step 1: Scaffold dan RED filter stok**

```bash
php artisan make:test --pest InventoryListFiltersTest --no-interaction
```

```php
<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(InventoryAccessSeeder::class);
    $this->admin = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);
});

test('product stock filters are exclusive at zero and minimum boundaries', function (string $status, array $expected) {
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    foreach (['Out' => [0, 0], 'Low' => [2, 2], 'Safe' => [3, 2]] as $name => [$stock, $minimum]) {
        DB::table('products')->insert(['sku' => $name, 'name' => $name, 'category_id' => $category, 'price' => 0, 'stock' => $stock, 'minimum_stock' => $minimum]);
    }
    $this->actingAs($this->admin)->get(route('products.index', ['status' => $status]))
        ->assertOk()->assertViewHas('products', fn ($rows): bool => $rows->pluck('name')->all() === $expected);
})->with([['out', ['Out']], ['low', ['Low']], ['safe', ['Safe']]]);

test('invalid list query returns validation errors without redirect loop', function () {
    $this->actingAs($this->admin)->getJson(route('products.index', ['per_page' => 999]))->assertUnprocessable()->assertJsonValidationErrors('per_page');
    $this->get(route('products.index', ['per_page' => 999]))->assertRedirect(route('products.index'))->assertSessionHasErrors('per_page');
    $this->get(route('products.index'))->assertOk();
});
```

Run `php artisan test --compact tests/Feature/InventoryListFiltersTest.php`; expected filters ignored/default invalid accepted.

- [ ] **Step 2: Validate and query index**

Import `Request`, `RedirectResponse`, `Validator`, `Rule`, `Builder` as used; retain controller CRUD unchanged. Validation skeleton below used within this index (not new helper class):

```php
$sortOptions = ['name_asc' => 'Nama A–Z', 'name_desc' => 'Nama Z–A', 'stock_asc' => 'Stok terendah', 'stock_desc' => 'Stok tertinggi', 'newest' => 'Terbaru', 'oldest' => 'Terlama'];
$validator = Validator::make($request->query(), [
    'q' => ['nullable', 'string', 'max:150'], 'per_page' => ['sometimes', 'integer', Rule::in([5, 10, 20, 50])],
    'page' => ['sometimes', 'integer', 'min:1'], 'sort' => ['nullable', Rule::in(array_keys($sortOptions))],
    'status' => ['nullable', Rule::in(['safe', 'low', 'out'])],
    'category_id' => ['nullable', 'integer', 'exists:categories,id'],
    'supplier_id' => ['nullable', function (string $attribute, mixed $value, \Closure $fail): void {
        if ($value === 'none') { return; }
        if (! is_scalar($value) || ! ctype_digit((string) $value) || ! DB::table('suppliers')->where('id', $value)->exists()) {
            $fail('Supplier tidak valid.');
        }
    }],
], ['in' => 'Pilihan :attribute tidak valid.', 'integer' => ':attribute harus berupa bilangan bulat.', 'exists' => 'Pilihan :attribute tidak tersedia.']);
if ($validator->fails()) {
    if ($request->expectsJson()) { throw new \Illuminate\Validation\ValidationException($validator); }
    return redirect()->route('products.index')->withErrors($validator);
}
$filters = array_filter($validator->validated(), fn ($value, $key): bool => $key !== 'page' && $value !== null && $value !== '', ARRAY_FILTER_USE_BOTH);
$filters['q'] = trim($filters['q'] ?? '');
$filters['sort'] = $filters['sort'] ?? 'name_asc';
$filters['per_page'] = (int) ($filters['per_page'] ?? 10);
$search = $filters['q'];
$query = DB::table('products')->join('categories', 'categories.id', '=', 'products.category_id')
    ->leftJoin('suppliers', 'suppliers.id', '=', 'products.supplier_id')
    ->select('products.*', 'categories.name as category_name', 'suppliers.name as supplier_name');
$total = DB::table('products')->count();
if ($search !== '') {
    $query->where(function (Builder $query) use ($search): void {
        $query->where('products.sku', 'like', '%'.$search.'%')->orWhere('products.name', 'like', '%'.$search.'%');
    });
}
if (isset($filters['category_id'])) { $query->where('products.category_id', $filters['category_id']); }
if (isset($filters['supplier_id'])) {
    $filters['supplier_id'] === 'none' ? $query->whereNull('products.supplier_id') : $query->where('products.supplier_id', $filters['supplier_id']);
}
match ($filters['status'] ?? '') {
    'safe' => $query->whereColumn('products.stock', '>', 'products.minimum_stock'),
    'low' => $query->where('products.stock', '>', 0)->whereColumn('products.stock', '<=', 'products.minimum_stock'),
    'out' => $query->where('products.stock', 0), default => null,
};
[$column, $direction] = [
    'name_asc' => ['products.name', 'asc'], 'name_desc' => ['products.name', 'desc'],
    'stock_asc' => ['products.stock', 'asc'], 'stock_desc' => ['products.stock', 'desc'],
    'newest' => ['products.created_at', 'desc'], 'oldest' => ['products.created_at', 'asc'],
][$filters['sort']];
$products = $query->orderBy($column, $direction)->orderBy('products.id')->paginate($filters['per_page'])->appends($filters);
$fields = [
    'status' => ['label' => 'Status', 'options' => ['safe' => 'Aman', 'low' => 'Menipis', 'out' => 'Habis']],
    'category_id' => ['label' => 'Kategori', 'options' => DB::table('categories')->orderBy('name')->pluck('name', 'id')->all()],
    'supplier_id' => ['label' => 'Supplier', 'options' => ['none' => 'Tanpa supplier'] + DB::table('suppliers')->orderBy('name')->pluck('name', 'id')->all()],
];
return view('products.index', compact('products', 'search', 'filters', 'fields', 'sortOptions', 'total'));
```

`Rule::in` enum fields tambahkan `string` untuk status/sort pada hasil akhir agar scalar bukan string invalid ditolak tanpa cast. Empty query di-normalisasi middleware; whitelist page/per_page jangan menerima array.

- [ ] **Step 3: Tambahkan kombinasi/per_page tests dan GREEN**

```php
test('list page size is configurable and preserves validated filters', function (int $size) {
    $category = DB::table('categories')->insertGetId(['name' => 'Tools']);
    foreach (range(1, 51) as $number) {
        DB::table('products')->insert(['sku' => 'T'.$number, 'name' => sprintf('Tool %03d', $number), 'category_id' => $category, 'price' => 0, 'stock' => 1, 'minimum_stock' => 0]);
    }
    $this->actingAs($this->admin)->get(route('products.index', ['per_page' => $size, 'q' => 'Tool', 'status' => 'safe']))
        ->assertViewHas('products', fn ($rows): bool => $rows->count() === $size && $rows->total() === 51 && str_contains($rows->url(2), 'status=safe'));
})->with([5, 10, 20, 50]);
```

Update ProductsTest default15 assertions to10 dan page2 expected data sesuai nama; jangan menghapus pagination test. Run `php artisan test --compact tests/Feature/InventoryListFiltersTest.php tests/Feature/ProductsTest.php`. Tambahkan kombinasi category+supplier none+q yang berpotensi OR leak, memakai product dua kategori dengan nama/SKU sama sebagian; assertion IDs target saja. Gunakan stok 0/minimum>0 juga untuk out, bukan hanya 0/0.

## Task 3: Filter Kategori dan Supplier, count relasi tanpa N+1

**Files:** CategoryController@index, SupplierController@index, InventoryListFiltersTest, CategoriesTest/SuppliersTest.

**Interfaces:** Query keys dan metadata sama kontrak; produces `products_count` per master serta total, page-size/sort; consumes products.category_id/supplier_id.

- [x] **Step 1: RED master completeness regression**

Tambahkan ke InventoryListFiltersTest:

```php
test('category filters distinguish used records and blank descriptions', function () {
    $used = DB::table('categories')->insertGetId(['name' => 'Used', 'description' => 'Deskripsi']);
    $unused = DB::table('categories')->insertGetId(['name' => 'Unused', 'description' => '   ']);
    DB::table('products')->insert(['sku' => 'U', 'name' => 'Used item', 'category_id' => $used, 'price' => 0, 'stock' => 1, 'minimum_stock' => 0]);
    $this->actingAs($this->admin)->get(route('categories.index', ['usage' => 'unused', 'description_state' => 'empty']))
        ->assertOk()->assertViewHas('categories', fn ($rows): bool => $rows->pluck('id')->all() === [$unused]);
    $this->get(route('categories.index', ['usage' => 'used']))
        ->assertViewHas('categories', fn ($rows): bool => $rows->first()->products_count === 1);
});

test('supplier contact filters combine independently', function () {
    DB::table('suppliers')->insert(['name' => 'Complete', 'phone' => '123', 'address' => 'Road']);
    $id = DB::table('suppliers')->insertGetId(['name' => 'Missing', 'phone' => null, 'address' => '  ']);
    $this->actingAs($this->admin)->get(route('suppliers.index', ['phone_state' => 'empty', 'address_state' => 'empty', 'usage' => 'unused']))
        ->assertOk()->assertViewHas('suppliers', fn ($rows): bool => $rows->pluck('id')->all() === [$id]);
});
```

Run filter test file; expected ignored query/missing count.

- [x] **Step 2: Index query replacements**

Gunakan validation lifecycle Task2 secara lokal pada masing-masing index, exact module route. Common rules: q nullable/string/max150; page sometimes/integer/min1; per_page sometimes/integer/in5,10,20,50; sort nullable/string/in array_keys; usage nullable/string/in used,unused. Category adds description_state nullable/string/in filled,empty; Supplier adds phone_state/address_state rules sama.

Category query core:

```php
$query = DB::table('categories')->select('categories.*')->selectSub(
    DB::table('products')->selectRaw('COUNT(*)')->whereColumn('products.category_id', 'categories.id'), 'products_count'
);
$total = DB::table('categories')->count();
if (($filters['q'] ?? '') !== '') {
    $needle = '%'.$filters['q'].'%';
    $query->where(function (\Illuminate\Database\Query\Builder $query) use ($needle): void {
        $query->where('categories.name', 'like', $needle)->orWhere('categories.description', 'like', $needle);
    });
}
if (isset($filters['usage'])) {
    $query->whereExists(function (\Illuminate\Database\Query\Builder $query): void {
        $query->selectRaw('1')->from('products')->whereColumn('products.category_id', 'categories.id');
    }, 'and', $filters['usage'] === 'unused');
}
if (isset($filters['description_state'])) {
    $query->whereRaw("TRIM(COALESCE(categories.description, '')) ".($filters['description_state'] === 'empty' ? '=' : '<>')." ''");
}
```

Supplier query core:

```php
$query = DB::table('suppliers')->select('suppliers.*')->selectSub(
    DB::table('products')->selectRaw('COUNT(*)')->whereColumn('products.supplier_id', 'suppliers.id'), 'products_count'
);
$total = DB::table('suppliers')->count();
if (($filters['q'] ?? '') !== '') {
    $needle = '%'.$filters['q'].'%';
    $query->where(function (\Illuminate\Database\Query\Builder $query) use ($needle): void {
        $query->where('suppliers.name', 'like', $needle)->orWhere('suppliers.phone', 'like', $needle)->orWhere('suppliers.address', 'like', $needle);
    });
}
if (isset($filters['usage'])) {
    $query->whereExists(function (\Illuminate\Database\Query\Builder $query): void {
        $query->selectRaw('1')->from('products')->whereColumn('products.supplier_id', 'suppliers.id');
    }, 'and', $filters['usage'] === 'unused');
}
foreach (['phone', 'address'] as $column) {
    if (isset($filters[$column.'_state'])) {
        $query->whereRaw("TRIM(COALESCE(suppliers.$column, '')) ".($filters[$column.'_state'] === 'empty' ? '=' : '<>')." ''");
    }
}
```

Raw SQL di sini hanya kolom literal whitelist loop, operator dipilih internal, tanpa raw input. Tidak join produk langsung yang menggandakan master. SQLite count dapat dikembalikan string tergantung driver; test count cast integer jika dibutuhkan.

Sort map per table: name_asc=>name/asc, name_desc=>name/desc, newest=>created_at/desc, oldest=>created_at/asc, products_desc=>products_count/desc, products_asc=>products_count/asc. Kolom name/created_at diberi prefix table; alias count tidak diberi prefix. `orderBy($column,$direction)->orderBy('<table>.id')->paginate($filters['per_page'])->appends($filters)`. Metadata labels Penggunaan/Deskripsi/Telepon/Alamat, options used=>Digunakan barang, unused=>Belum digunakan; filled=>Terisi, empty=>Belum diisi. Return view existing plus compact metadata.

- [x] **Step 3: GREEN regression dan page sizes**

Update default pagination assertions15=>10 pada CategoriesTest/SuppliersTest, page2 expected mulai item11 bukan16. Run `php artisan test --compact tests/Feature/InventoryListFiltersTest.php tests/Feature/CategoriesTest.php tests/Feature/SuppliersTest.php`. Uji description/phone/address null, '', spasi, terisi dan kombinasi usage+q, master tanpa produk, sort products_count tie-break. Tidak mengubah aturan single-delete existing.

## Task 4: Filter Pengguna/Role dan tautan status dashboard

**Files:** UserController@index, RoleController@index, dashboard view, InventoryListFiltersTest, UsersTest, DashboardTest.

**Interfaces:** Produces user role/account filters, Role permission-pivot filter dan koleksi tanpa pagination. Dashboard status href uses products.index status safe/low/out; counts existing tidak diubah.

- [x] **Step 1: RED role pivot/account tests**

```php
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
```

Run InventoryListFiltersTest; expected ignored account/pivot filters.

- [x] **Step 2: Query users and roles**

Validation lifecycle Task2 local routes users.index/roles.index. Users common rules plus role_id nullable/integer/exists:roles,id, account nullable/string/in mine,others. Roles q nullable/string/max150, role_id nullable/integer/exists:roles,id, permission_id nullable/integer/exists:permissions,id, sort nullable/string/in name_asc,name_desc; **no per_page/page** (drop unknown params).

```php
// UserController@index: retain explicit safe projection, never select users.*.
$query = DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')
    ->select('users.id', 'users.name', 'users.email', 'users.role_id', 'roles.name as role_name');
$total = DB::table('users')->count();
if (($filters['q'] ?? '') !== '') {
    $needle = '%'.$filters['q'].'%';
    $query->where(function (\Illuminate\Database\Query\Builder $query) use ($needle): void {
        $query->where('users.name', 'like', $needle)->orWhere('users.email', 'like', $needle);
    });
}
if (isset($filters['role_id'])) { $query->where('users.role_id', $filters['role_id']); }
if (isset($filters['account'])) { $query->where('users.id', $filters['account'] === 'mine' ? '=' : '<>', $request->user()->id); }
$map = ['name_asc' => ['users.name', 'asc'], 'name_desc' => ['users.name', 'desc'], 'newest' => ['users.created_at', 'desc'], 'oldest' => ['users.created_at', 'asc']];
[$column, $direction] = $map[$filters['sort']];
$users = $query->orderBy($column, $direction)->orderBy('users.id')->paginate($filters['per_page'])->appends($filters);
$fields = ['role_id' => ['label' => 'Role', 'options' => DB::table('roles')->orderBy('name')->pluck('name', 'id')->all()],
    'account' => ['label' => 'Akun', 'options' => ['mine' => 'Akun saya', 'others' => 'Akun lainnya']]];
```

```php
// RoleController@index: update/edit protection unchanged.
$query = DB::table('roles')->whereIn('name', ['Admin', 'Staff', 'Manager']);
$total = (clone $query)->count();
if (($filters['q'] ?? '') !== '') { $query->where('name', 'like', '%'.$filters['q'].'%'); }
if (isset($filters['role_id'])) { $query->where('roles.id', $filters['role_id']); }
if (isset($filters['permission_id'])) {
    $permission = $filters['permission_id'];
    $query->whereExists(function (\Illuminate\Database\Query\Builder $query) use ($permission): void {
        $query->selectRaw('1')->from('role_permissions')->whereColumn('role_permissions.role_id', 'roles.id')->where('permission_id', $permission);
    });
}
$roles = $query->orderBy('name', $filters['sort'] === 'name_desc' ? 'desc' : 'asc')->orderBy('id')->get(['id', 'name']);
$fields = ['role_id' => ['label' => 'Role', 'options' => DB::table('roles')->whereIn('name', ['Admin', 'Staff', 'Manager'])->orderBy('name')->pluck('name', 'id')->all()],
    'permission_id' => ['label' => 'Memiliki permission', 'options' => DB::table('permissions')->whereIn('key', array_keys(config('inventory.permissions')))->orderBy('label')->pluck('label', 'id')->all()]];
```

SortOptions users four keys, roles two; q trimmed; return metadata as contract. Permission_id validation scope config keys too using Rule::exists(...)->whereIn('key',array_keys(...)); don't offer unknown DB permission.

Dashboard wrapping **existing** Aman/Menipis/Habis labels/counts:

```blade
@can('products.view')
    <a href="{{ route('products.index', ['status' => 'safe']) }}" data-navigation class="btn btn-secondary">Lihat Barang Aman</a>
    <a href="{{ route('products.index', ['status' => 'low']) }}" data-navigation class="btn btn-secondary">Lihat Stok Menipis</a>
    <a href="{{ route('products.index', ['status' => 'out']) }}" data-navigation class="btn btn-secondary">Lihat Stok Habis</a>
@endcan
```

Integrasikan pada ringkasan existing, jangan menambah kartu berulang. User tanpa products.view tetap melihat statistik berizin tetapi tanpa link Barang.

- [x] **Step 3: GREEN security regresi**

Automated verification passed: targeted regression 69 passed, 1 skipped, 366 assertions; Pint passed; Vite build and Blade cache/clear passed; `products.index` route confirmed. MySQL application DB untouched; dashboard browser check remains part of final acceptance Task 8.

Update UsersTest default15=>10/page2 expected data. Run `php artisan test --compact tests/Feature/InventoryListFiltersTest.php tests/Feature/UsersTest.php tests/Feature/RolePermissionsTest.php tests/Feature/DashboardTest.php`. Tambahkan invalid role/permission/account/sort, kombinasi role+q+mine dan assertion tidak ada password/remember_token dalam view users. Gate/RBAC tests tetap hijau.

## Task 5: Toolbar, pagination, empty state, tombol aksi seluruh daftar

**Files:** new list-toolbar/pagination partials, lima index views, InventoryUiTest.

**Interfaces:** Consumes metadata Tasks2–4, produces GET yang tidak mengirim page/selection, valid escaped chip text, `.data-table`, `.btn` actions. Empat CRUD `$rows` paginator, Role count collection.

- [x] **Step 1: RED toolbar markup test**

```php
test('all module lists expose relevant labeled filters', function (string $module, array $keys) {
    $this->seed(\Database\Seeders\InventoryAccessSeeder::class);
    $actor = \App\Models\User::factory()->create(['role_id' => \Illuminate\Support\Facades\DB::table('roles')->where('name', 'Admin')->value('id')]);
    $response = $this->actingAs($actor)->get(route($module.'.index'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    foreach ($keys as $key) { expect($xpath->query('//select[@name="'.$key.'"]')->length)->toBe(1); }
})->with([
    ['products', ['status', 'category_id', 'supplier_id', 'sort', 'per_page']],
    ['categories', ['usage', 'description_state', 'sort', 'per_page']],
    ['suppliers', ['usage', 'phone_state', 'address_state', 'sort', 'per_page']],
    ['users', ['role_id', 'account', 'sort', 'per_page']],
    ['roles', ['role_id', 'permission_id', 'sort']],
]);
```

Run InventoryUiTest; expected missing select fields.

- [x] **Step 2: Create toolbar partial**

```blade
<form method="GET" action="{{ route($route) }}" class="panel mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div><label for="q" class="mb-1 block font-medium">Cari</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150" class="min-h-11 w-full rounded-lg border border-line px-3"></div>
    @foreach ($fields as $key => $field)
        <div><label for="filter-{{ $key }}" class="mb-1 block font-medium">{{ $field['label'] }}</label>
            <select id="filter-{{ $key }}" name="{{ $key }}" class="min-h-11 w-full rounded-lg border border-line bg-white px-3">
                <option value="">Semua</option>
                @foreach ($field['options'] as $value => $label)<option value="{{ $value }}" @selected((string) ($filters[$key] ?? '') === (string) $value)>{{ $label }}</option>@endforeach
            </select>
        </div>
    @endforeach
    <div><label for="sort" class="mb-1 block font-medium">Urutkan</label><select id="sort" name="sort" class="min-h-11 w-full rounded-lg border border-line bg-white px-3">@foreach ($sortOptions as $value => $label)<option value="{{ $value }}" @selected(($filters['sort'] ?? 'name_asc') === $value)>{{ $label }}</option>@endforeach</select></div>
    @if ($paginated)
        <div><label for="per-page" class="mb-1 block font-medium">Tampilkan</label><select id="per-page" name="per_page" class="min-h-11 w-full rounded-lg border border-line bg-white px-3">@foreach ([5,10,20,50] as $size)<option value="{{ $size }}" @selected(($filters['per_page'] ?? 10) === $size)>{{ $size }} baris</option>@endforeach</select></div>
    @endif
    <div class="flex flex-wrap items-end gap-2"><button class="btn btn-primary">Terapkan</button><a class="btn btn-secondary" data-navigation href="{{ route($route, $paginated ? ['per_page' => $filters['per_page'] ?? 10] : []) }}">Reset</a></div>
</form>
<div class="mb-4 flex flex-wrap items-center gap-2" aria-label="Filter aktif">
    <span>{{ $count }} hasil dari {{ $total }} data</span>
    @if (($filters['q'] ?? '') !== '')<span class="rounded-full bg-indigo-50 px-3 py-1">Cari: {{ $filters['q'] }}</span>@endif
    @foreach ($fields as $key => $field)
        @if (isset($filters[$key]))<span class="rounded-full bg-indigo-50 px-3 py-1">{{ $field['label'] }}: {{ $field['options'][$filters[$key]] ?? '' }}</span>@endif
    @endforeach
    @if (($filters['sort'] ?? 'name_asc') !== 'name_asc')<span class="rounded-full bg-indigo-50 px-3 py-1">Urutkan: {{ $sortOptions[$filters['sort']] }}</span>@endif
</div>
```

- [x] **Step 3: Create pagination view**

```blade
@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <p>Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</p>
        <div class="flex flex-wrap gap-2">
            @if ($paginator->onFirstPage())<span class="btn btn-secondary" aria-disabled="true">Sebelumnya</span>@else<a data-navigation class="btn btn-secondary" rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
            @foreach ($elements as $element)
                @if (is_string($element))<span class="px-2 py-3">{{ $element }}</span>@else
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())<span aria-current="page" class="btn btn-primary">{{ $page }}</span>@else<a data-navigation class="btn btn-secondary" aria-label="Halaman {{ $page }}" href="{{ $url }}">{{ $page }}</a>@endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())<a data-navigation class="btn btn-secondary" rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@else<span class="btn btn-secondary" aria-disabled="true">Berikutnya</span>@endif
        </div>
    </nav>
@else
    <p class="mt-5">Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</p>
@endif
```

Panggil `$products->onEachSide(1)->links('partials.pagination')` dan masing-masing variable paginator. Jangan default pagination Laravel yang memakai Blade components.

- [x] **Step 4: Integrate exact five list views**

Mapping include: products=>products.index/$products->total()/true; categories=>categories.index/$categories->total()/true; suppliers=>suppliers.index/$suppliers->total()/true; users=>users.index/$users->total()/true; roles=>roles.index/$roles->count()/false. Contoh literal Barang:

```blade
@include('partials.list-toolbar', ['route' => 'products.index', 'count' => $products->total(), 'paginated' => true])
```

Hapus form search Barang lama (hindari duplicate q); ganti wrappers/tables menjadi table-shell/data-table. Tambah kolom Jumlah Barang Kategori/Supplier memakai `$category->products_count`/`$supplier->products_count`. Naikkan colspan empty sesuai jumlah kolom aktual, termasuk checkbox Task6. Empty: `$total === 0 ? 'Belum ada data.' : 'Tidak ada hasil sesuai filter. Coba ubah atau reset filter.'`; sesuaikan tes copy yang berubah, jangan menghapus tes kosong. Role tetap daftar `<ul>` panel, berikan empty state jika filter nol hasil.

Semua anchor Edit `.btn .btn-secondary`, button Hapus `.btn .btn-danger`, label nama item escaped. Pertahankan `@can` dan data-confirm existing. GREEN: `php artisan test --compact tests/Feature/InventoryUiTest.php tests/Feature/InventoryListFiltersTest.php tests/Feature/InventoryNavigationTest.php`, `npm run build`, `php artisan view:cache`, `php artisan view:clear`.

Automated verification passed: UI/filter/navigation 31 tests, 129 assertions; CRUD/RBAC regression 105 tests, 704 assertions; Vite build, Blade cache/clear, Pint passed. Existing copy assertions updated to distinguish empty database from zero filter matches. No MySQL writes; browser verification deferred to Task 8.

## Task 6: Empat endpoint bulk delete atomik

**Files:** routes/web.php, empat controller CRUD; InventoryBulkDeleteTest baru; empat index selection markup (perilaku JS Task7).

**Interfaces:** consumes body ids dan delete permission; produces `bulkDestroy(Request $request): RedirectResponse|Response`. Errors validation HTML redirect safe atau JSON422; success route index page1 status count, no-view success204. Tidak pernah menerima table/column dari body.

- [x] **Step 1: RED atomic regression tests**

```bash
php artisan make:test --pest InventoryBulkDeleteTest --no-interaction
```

```php
<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(InventoryAccessSeeder::class);
    $this->admin = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);
});

test('mixed used category selection deletes nothing', function () {
    $free = DB::table('categories')->insertGetId(['name' => 'Free']);
    $used = DB::table('categories')->insertGetId(['name' => 'Used']);
    DB::table('products')->insert(['sku' => 'Atomic', 'name' => 'Atomic', 'category_id' => $used, 'price' => 0, 'stock' => 0, 'minimum_stock' => 0]);
    $this->actingAs($this->admin)->deleteJson(route('categories.bulk-destroy'), ['ids' => [$free, $used]])->assertUnprocessable();
    $this->assertDatabaseHas('categories', ['id' => $free]);
    $this->assertDatabaseHas('categories', ['id' => $used]);
    $this->assertDatabaseCount('products', 1);
});

test('self account in bulk request protects every selected user', function () {
    $other = User::factory()->create();
    $this->actingAs($this->admin)->deleteJson(route('users.bulk-destroy'), ['ids' => [$other->id, $this->admin->id]])->assertUnprocessable();
    $this->assertDatabaseHas('users', ['id' => $other->id]);
    $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
});

test('missing duplicate malformed and excessive selections never delete data', function (array $body) {
    $id = DB::table('categories')->insertGetId(['id' => 100, 'name' => 'Keep']);
    $this->actingAs($this->admin)->deleteJson(route('categories.bulk-destroy'), $body)->assertUnprocessable();
    $this->assertDatabaseHas('categories', ['id' => $id]);
})->with([[[]], [['ids' => [100, 999999]]], [['ids' => [100,100]]], [['ids' => ['bad']]], [['ids' => range(1,51)]], [['ids' => '100']]]);
```

Run file; expected missing named routes. Dataset outer wrapping intentional: each test receives one body array.

- [x] **Step 2: Static routes before wildcard**

```php
Route::delete('/products/bulk', [ProductController::class, 'bulkDestroy'])->middleware('can:products.delete')->name('products.bulk-destroy');
Route::delete('/categories/bulk', [CategoryController::class, 'bulkDestroy'])->middleware('can:categories.delete')->name('categories.bulk-destroy');
Route::delete('/suppliers/bulk', [SupplierController::class, 'bulkDestroy'])->middleware('can:suppliers.delete')->name('suppliers.bulk-destroy');
Route::delete('/users/bulk', [UserController::class, 'bulkDestroy'])->middleware('can:users.delete')->name('users.bulk-destroy');
```

Di dalam auth group, sebelum empat DELETE wildcard. Pertahankan whereNumber existing.

- [x] **Step 3: Implement local bulk method, no runtime generic service**

Berikut **body penuh CategoryController::bulkDestroy**; imports Request/Validator/ValidationException/QueryException/DB ditambahkan jika belum ada. Signature union RedirectResponse|Response. Gunakan Validator agar HTML error target aman, tidak `back()` ke endpoint DELETE.

```php
$validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
    'ids' => ['required', 'array', 'list', 'min:1', 'max:50'],
    'ids.*' => ['required', 'integer', 'distinct'],
], ['ids.required' => 'Pilih minimal satu data.', 'ids.array' => 'Pilihan data tidak valid.', 'ids.max' => 'Maksimal 50 data per penghapusan.', 'ids.*.integer' => 'ID data tidak valid.', 'ids.*.distinct' => 'Pilihan data tidak boleh berulang.']);
if ($validator->fails()) {
    if ($request->expectsJson()) { throw new ValidationException($validator); }
    abort_unless($request->user()->can('categories.view'), 422, 'Pilihan data tidak valid.');
    return redirect()->route('categories.index')->withErrors($validator);
}
$ids = array_map('intval', $validator->validated()['ids']);
sort($ids);
try {
    DB::transaction(function () use ($ids): void {
        $records = DB::table('categories')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id', 'name']);
        if ($records->count() !== count($ids)) { throw ValidationException::withMessages(['ids' => 'Sebagian data sudah tidak tersedia. Tidak ada data dihapus.']); }
        $usedIds = DB::table('products')->whereIn('category_id', $ids)->distinct()->pluck('category_id')->all();
        $names = $records->whereIn('id', $usedIds)->pluck('name')->implode(', ');
        if ($usedIds !== []) { throw ValidationException::withMessages(['ids' => 'Kategori masih digunakan: '.$names.'. Tidak ada data dihapus.']); }
        DB::table('categories')->whereIn('id', $ids)->delete();
    });
} catch (QueryException $exception) {
    $driver = DB::connection()->getDriverName();
    $code = (int) ($exception->errorInfo[1] ?? 0);
    $conflict = ($driver === 'mysql' && $code === 1451) || ($driver === 'sqlite' && $code === 19 && str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed'));
    if (! $conflict) { throw $exception; }
    $error = ValidationException::withMessages(['ids' => 'Referensi barang berubah saat penghapusan. Tidak ada data dihapus.']);
    if ($request->expectsJson()) { throw $error; }
    abort_unless($request->user()->can('categories.view'), 422, 'Tidak ada data dihapus.');
    return redirect()->route('categories.index')->withErrors($error->errors());
} catch (ValidationException $exception) {
    if ($request->expectsJson()) { throw $exception; }
    abort_unless($request->user()->can('categories.view'), 422, 'Tidak ada data dihapus.');
    return redirect()->route('categories.index')->withErrors($exception->errors());
}
return $request->user()->can('categories.view')
    ? redirect()->route('categories.index')->with('status', count($ids).' kategori berhasil dihapus.')
    : response('', 204);
```

Untuk method lokal Supplier copy body dengan substitusi literal ini: categories=>suppliers, category_id=>supplier_id, Kategori=>Supplier, kategori=>supplier. Nama table/field tetap source literal, **tidak** parameter pengguna. Ini aturan mekanis untuk file kedua, bukan helper generic.

Product method memakai lifecycle validation/transaction/catch ValidationException yang sama, table products, route products.index, permission products.view, suffix barang; records select id/name; setelah existence check langsung delete (tidak query usedIds). Tidak catch QueryException untuk produk karena tidak ada larangan master-used pada produk; unexpected errors propagate/rollback.

User method lifecycle sama table users, projection id/name, route users.index, suffix pengguna. Setelah existence check sebelum delete:

```php
if (in_array((int) $request->user()->id, $ids, true)) {
    throw ValidationException::withMessages(['ids' => 'Akun yang sedang digunakan tidak dapat dihapus. Tidak ada data dihapus.']);
}
```

Closure User harus `use ($ids, $request)`. Tidak menambah aturan larangan hapus Admin lain di luar scope; behavior existing tetap. Semua operasi delete tanpa join/order/limit agar kompatibel MySQL13 grammar. Lock SELECT urut ID bukan DELETE query berorder. SQLite tidak membuktikan lock concurrency; FK RESTRICT native menjaga race master.

- [x] **Step 4: Selection markup empat daftar**

Di luar tabel dan semua single-delete forms, hanya di @can module.delete:

```blade
<form id="bulk-delete" method="POST" action="{{ route('products.bulk-destroy') }}" data-bulk data-confirm="Hapus pilihan secara permanen? Satu item bermasalah membatalkan seluruh penghapusan." class="mb-4 flex flex-wrap items-center gap-3">
    @csrf @method('DELETE')
    <span data-selection-count aria-live="polite">0 dipilih</span>
    <button type="submit" disabled data-bulk-submit class="btn btn-danger">Hapus Pilihan</button>
</form>
<noscript><p>JavaScript diperlukan untuk konfirmasi hapus. Data tidak dihapus tanpa konfirmasi.</p></noscript>
```

Header checkbox `data-select-all aria-label="Pilih semua pada halaman ini"`. Row checkbox `type="checkbox" name="ids[]" value="{{ $product->id }}" form="bulk-delete" data-row-select aria-label="Pilih {{ $product->name }}"`. Ganti route/model variable literal untuk category/supplier/account mengikuti view actual (`$user` atau `$account` diperiksa). User sendiri disabled dan tanpa data-row-select sehingga select-all mengabaikannya. Perbarui colspan; semua single-delete button awal `disabled data-delete-submit`, tetap `data-confirm` pada form. Empat index hanya satu id bulk-delete per halaman, bukan per row.

- [x] **Step 5: GREEN tambahan success/authorization**

Task 6 verified: bulk routes, atomic transactions, max-50/unique/existing IDs, category/supplier FK conflicts, self-delete guard, delete-only 204/422, permission matrix, and four list selection hooks. Regression: 140 passed, 848 assertions; Pint, `route:list`, Blade cache/clear passed. UI deletion buttons stay disabled pending Task 7 confirmation/loading JS; app MySQL untouched.

```php
test('bulk success removes selected unused masters only', function (string $module) {
    $one = DB::table($module)->insertGetId(['name' => 'One']);
    $two = DB::table($module)->insertGetId(['name' => 'Two']);
    $keep = DB::table($module)->insertGetId(['name' => 'Keep']);
    $this->actingAs($this->admin)->delete(route($module.'.bulk-destroy'), ['ids' => [$one, $two]])->assertRedirect(route($module.'.index'))->assertSessionHas('status');
    $this->assertDatabaseMissing($module, ['id' => $one]);
    $this->assertDatabaseMissing($module, ['id' => $two]);
    $this->assertDatabaseHas($module, ['id' => $keep]);
})->with(['categories', 'suppliers']);

test('bulk endpoints reject guests and staff lacking delete permission', function (string $module) {
    $this->delete(route($module.'.bulk-destroy'), ['ids' => [1]])->assertRedirect(route('login'));
    $staff = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Staff')->value('id')]);
    $this->actingAs($staff)->delete(route($module.'.bulk-destroy'), ['ids' => [1]])->assertForbidden();
})->with(['products', 'categories', 'suppliers', 'users']);
```

Tambahkan product success fixture satu kategori/3 produk, user success3 factory users selain actor; pastikan non-target tetap. Supplier mixed-used regression seperti category dengan product.supplier_id. Validasi missingID/malformed duplicate/max50 diterapkan empat routes lewat dataset, bukan hanya kategori. Delete-only user tanpa view mendapat204 pada sukses dan422 pada error; tidak redirect forbidden page. Run `php artisan test --compact tests/Feature/InventoryBulkDeleteTest.php tests/Feature/ProductsTest.php tests/Feature/CategoriesTest.php tests/Feature/SuppliersTest.php tests/Feature/UsersTest.php`.

## Task 7: SweetAlert2, spinner dan lifecycle submit tunggal

**Files:** package files, new interactions.js, app.js, alerts partial, app layout; InventoryUiTest.

**Interfaces:** consumes hooks Task6, session status, native forms; produces `initInteractions(): void`. Tidak memakai AJAX, tidak menyimpan kredensial/session token dalam JS. Seluruh request tetap Laravel normal.

- [x] **Step 1: Dependency versi dan RED markup checks**

```bash
npm view sweetalert2 version
npm install sweetalert2
```

Hanya pada tahap eksekusi yang diizinkan. Catat exact installed version di memory, jangan upgrade paket lain. Docs resmi via Context7 `/sweetalert2/sweetalert2`: Swal.fire text/icon/customClass/buttonsStyling/focusCancel/returnFocus, result.isConfirmed. Import `sweetalert2/dist/sweetalert2.js` (JS-only) dan CSS explicit `sweetalert2/dist/sweetalert2.css` supaya tidak menggandakan auto-injected CSS. Konfirmasi exports paket terpasang; bila path tidak tersedia, gunakan documented package entry dan jangan import CSS dua kali.

Tambahkan tes status login flash: `$this->withSession(['status'=>'Berhasil <b>aman</b>'])->get(route('login'))->assertSee('data-flash-success',false)->assertSee(e('Berhasil <b>aman</b>'),false)->assertDontSee('<b>aman</b>',false);`. Existing login includes alerts? Audit login; tambahkan include bila belum ada dan hindari duplicate rendering.

- [x] **Step 2: Hook alerts/layout**

Status paragraph existing tambah `data-flash-success`. Errors tetap inline; tidak semua error login dibuat popup. Tambahkan ke layout app dan login dekat main:

```blade
<p id="navigation-loading" role="status" hidden class="fixed right-4 bottom-4 z-50 rounded-full border border-line bg-white px-5 py-3 shadow-panel"><span class="spinner" aria-hidden="true"></span> Memproses…</p>
```

- [x] **Step 3: JS full lifecycle**

Create interactions.js:

```js
import Swal from 'sweetalert2/dist/sweetalert2.js';
import 'sweetalert2/dist/sweetalert2.css';

export function initInteractions() {
    const popup = Swal.mixin({
        buttonsStyling: false,
        customClass: { confirmButton: 'btn btn-primary', cancelButton: 'btn btn-secondary', actions: 'gap-3' },
        confirmButtonText: 'OK', returnFocus: true,
    });
    const busyForms = new Set();
    const approved = new WeakSet();
    const confirming = new WeakSet();
    const indicator = document.getElementById('navigation-loading');
    const rows = () => [...document.querySelectorAll('[data-row-select]:not(:disabled)')];
    const selected = () => rows().filter((input) => input.checked);
    const syncSelection = () => {
        const all = rows();
        const count = selected().length;
        document.querySelectorAll('[data-selection-count]').forEach((node) => { node.textContent = `${count} dipilih`; });
        document.querySelectorAll('[data-select-all]').forEach((input) => {
            input.checked = all.length > 0 && count === all.length;
            input.indeterminate = count > 0 && count < all.length;
            input.disabled = all.length === 0;
        });
        document.querySelectorAll('[data-bulk-submit]').forEach((button) => { button.disabled = count === 0; });
    };
    const resetBusy = () => {
        busyForms.forEach((form) => {
            form.removeAttribute('aria-busy');
            form.querySelector('[data-submit-progress]')?.remove();
            form.querySelectorAll('[data-busy-submitter]').forEach((button) => { button.removeAttribute('aria-disabled'); button.removeAttribute('data-busy-submitter'); });
        });
        busyForms.clear();
        if (indicator) indicator.hidden = true;
        syncSelection();
    };
    const markBusy = (form) => {
        busyForms.add(form);
        form.setAttribute('aria-busy', 'true');
        const progress = document.createElement('span');
        progress.dataset.submitProgress = '';
        progress.setAttribute('role', 'status');
        const spinner = document.createElement('span');
        spinner.className = 'spinner';
        spinner.setAttribute('aria-hidden', 'true');
        progress.append(spinner, ' Memproses…');
        form.append(progress);
        form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((button) => {
            if (!button.disabled) { button.dataset.busySubmitter = ''; button.setAttribute('aria-disabled', 'true'); }
        });
    };
    document.querySelectorAll('[data-delete-submit]').forEach((button) => { button.disabled = false; });
    document.querySelectorAll('[data-select-all]').forEach((input) => input.addEventListener('change', () => {
        rows().forEach((row) => { row.checked = input.checked; }); syncSelection();
    }));
    rows().forEach((row) => row.addEventListener('change', syncSelection));
    rows().forEach((row) => { row.checked = false; });
    syncSelection();
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (busyForms.has(form) || confirming.has(form)) { event.preventDefault(); return; }
        if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
        if (form.hasAttribute('data-bulk') && selected().length === 0) { event.preventDefault(); return; }
        if (form.dataset.confirm && !approved.has(form)) {
            event.preventDefault();
            confirming.add(form);
            const submitter = event.submitter;
            try {
                const count = form.hasAttribute('data-bulk') ? `${selected().length} data dipilih. ` : '';
                const result = await popup.fire({
                    title: 'Konfirmasi penghapusan', text: count + form.dataset.confirm,
                    icon: 'warning', showCancelButton: true, focusCancel: true,
                    confirmButtonText: 'Hapus', cancelButtonText: 'Batal',
                    customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-secondary', actions: 'gap-3' },
                });
                if (result.isConfirmed) {
                    approved.add(form);
                    confirming.delete(form);
                    if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) form.requestSubmit(submitter);
                    else form.requestSubmit();
                    approved.delete(form);
                }
            } catch (error) {
                console.error('Konfirmasi gagal; penghapusan dibatalkan.', error);
            } finally { confirming.delete(form); }
            return;
        }
        approved.delete(form);
        markBusy(form);
    });
    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[data-navigation]') : null;
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target === '_blank' || link.hasAttribute('download')) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search && url.hash)) return;
        if (indicator) indicator.hidden = false;
    });
    window.addEventListener('pageshow', () => {
        resetBusy(); rows().forEach((row) => { row.checked = false; }); syncSelection();
    });
    const flash = document.querySelector('[data-flash-success]');
    if (flash) {
        const message = flash.textContent.trim();
        const success = popup.fire({ title: 'Berhasil', text: message, icon: 'success', didOpen: () => { flash.hidden = true; } });
        success.catch(() => { flash.hidden = false; });
    }
}
```

app.js import/init sekali, hapus **hanya** listener window.confirm lines34–39; sidebar lines1–32 tetap. Gunakan `import { initInteractions } from './interactions'; initInteractions();`. Jangan init ulang saat pageshow; reset state saja.

Submitter memakai aria-disabled, bukan disabled saat serialisasi; busyForms mencegah submit ulang dari klik/Enter. Ini menjaga name/value submitter jika ada. Fields `ids[]`, CSRF, method, login/password tidak pernah disabled. Spinner ini status di dalam form, bukan mengganti semua konten tombol. Tambahkan CSS `button[aria-disabled="true"] { opacity:.55; cursor:wait; }` untuk status visual.

- [ ] **Step 4: Build + browser behavioral checks** — otomatis lulus, browser behavioral checks pending.

```bash
npm run build
php artisan test --compact tests/Feature/InventoryUiTest.php tests/Feature/InventoryBulkDeleteTest.php tests/Feature/Auth/AuthenticationTest.php
```

Wajib browser sebelum completed: cancelled delete zero request, confirm tepat satu DELETE, rapid double click, selection count/indeterminate/empty, login/save loading, invalid form tanpa spinner, back-forward reset, modified click/new tab tanpa overlay, JS blocked delete disabled, Swal keyboard/focusCancel/returnFocus, success one popup/no duplicate inline, popup text escaping, reduced motion. PHP tests tidak membuktikan JS; jangan klaim demikian. Tidak memasang browser test framework baru.

## Task 8: Kelengkapan tes filter, regresi akhir dan browser acceptance

**Files:** tiga test files baru, test siblings assertion pagination, semua file berubah untuk defects terbukti, memory dan checklist plan.

**Interfaces:** Produces verifikasi AC13–18; completed hanya dengan bukti. Tidak menandai hosting/deliverable UAS selesai dari hasil UI refactor.

- [ ] **Step 1: Lengkapi boundary/security matrix sebelum final run**

Tambahkan test executable berikut untuk invalid arrays/sort backend semua daftar:

```php
test('all list endpoints reject malformed search and unknown sorting safely', function (string $module) {
    $this->actingAs($this->admin)->getJson(route($module.'.index', ['q' => ['bad']]))->assertUnprocessable()->assertJsonValidationErrors('q');
    $this->getJson(route($module.'.index', ['sort' => 'name desc; DROP TABLE users']))->assertUnprocessable()->assertJsonValidationErrors('sort');
    $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
})->with(['products', 'categories', 'suppliers', 'users', 'roles']);
```

Per-module data checks yang belum ada harus diselesaikan, bukan dianggap cukup oleh DOM: sorting tiap whitelist, stable tie ID, q OR tidak bypass AND, count/total, reset page1 preserve size, role permission mutable, usage independent of stock; nullable supplier none vs specific, user account+role intersection; per_page valid semua empat CRUD/default10 dan invalid0/15/51/array, page0/array. Existing siblings data fixtures dapat direuse lokal sesuai konvensi, tidak membuat model/factory baru untuk plan ini.

- [ ] **Step 2: Formatting/build/cache/routes/target tests**

```bash
vendor/bin/pint --dirty --format agent
```

Bila non-Git menghalangi --dirty, gunakan file pasti:

```bash
vendor/bin/pint app/Http/Controllers/ProductController.php app/Http/Controllers/CategoryController.php app/Http/Controllers/SupplierController.php app/Http/Controllers/UserController.php app/Http/Controllers/RoleController.php routes/web.php tests/Feature/InventoryListFiltersTest.php tests/Feature/InventoryBulkDeleteTest.php tests/Feature/InventoryUiTest.php tests/Feature/ProductsTest.php tests/Feature/CategoriesTest.php tests/Feature/SuppliersTest.php tests/Feature/UsersTest.php --format agent
npm run build
php artisan view:cache
php artisan view:clear
php artisan route:list --name=bulk-destroy --no-interaction
php artisan test --compact tests/Feature/InventoryListFiltersTest.php tests/Feature/InventoryBulkDeleteTest.php tests/Feature/InventoryUiTest.php tests/Feature/InventoryAccessTest.php tests/Feature/InventoryNavigationTest.php tests/Feature/RolePermissionsTest.php tests/Feature/ProductsTest.php tests/Feature/CategoriesTest.php tests/Feature/SuppliersTest.php tests/Feature/UsersTest.php tests/Feature/DashboardTest.php tests/Feature/Auth/AuthenticationTest.php
php artisan test --compact
```

Expected empat bulk routes, target tests/build/cache/Pint pass. Full-suite legacy failures dicatat exact actual count/messages; tidak menganggap enam historis sebagai hasil baru. Jangan mengedit starter settings di luar scope untuk membuat suite hijau.

- [ ] **Step 3: Browser dan data safety checklist**

Ambil URL via Boost get-absolute-url sebelum dibagikan. Browser writes hanya pada data uji yang pengguna izinkan; tidak menghapus data bisnis/RBAC demo untuk validasi. Jika browser unavailable, minta pengguna verifikasi dan tandai partial.

1. Login/dashboard/lima modul/form: Google Inter, offline fallback, pill semua aksi, focus terlihat, shadow/border, layar375/768/1440, zoom200%; horizontal overflow tabel saja.
2. Filter Barang tiap status boundary, category+supplier+q, Tanpa supplier; Kategori usage/deskripsi; Supplier usage/telepon/alamat; Pengguna role/mine/others; Role permission aktual. Total/chip/reset/sort sesuai data, URL bisa dibookmark; tanpa JS filter GET tetap jalan.
3. Page sizes5/10/20/50, filter bertahan page2, Terapkan kembali page1, Reset preserve size, selection reset saat page/filter/Back.
4. Hapus single batal/confirm, bulk count/select-all/indeterminate; campuran kategori terpakai+free membatalkan semua dan pesan item jelas. Akun sendiri disabled; backend forged request diuji SQLite, bukan merusak akun demo.
5. Sukses tambah/edit/hapus/permission satu Swal dan fallback status; error inline; invalid HTML form tanpa loading, submit valid spinner/double-submit guard, Back pulih; JS gagal delete disabled dan penjelasan tersedia.
6. Sidebar native dialog/logout tetap berfungsi; Admin invariant, Staff/Manager menus/403 tidak regresi. Tidak mengubah permissions untuk uji kecuali izin eksplisit dan restore persis konfigurasi awal.

- [ ] **Step 4: Checkpoint dan handoff**

Update memory hasil nyata/failed checks, files, versi SweetAlert2 dan blocker browser, task tersisa. PRD v1.2 completed hanya saat acceptance baru lulus, bukan karena plan checked. Tidak membuat laporan tambahan yang tidak diminta.

## Self-review cakupan

| Requirement | Task |
|---|---|
| Google Fonts Inter, tanpa local loading | 1 |
| Semua tombol aksi pill, edit/hapus button/icon | 1,5,6,7 |
| Shadow panel/card/table, border terlihat | 1,5 |
| Pagination5/10/20/50 default10, page/query validation | 2,3,4,5,8 |
| Filter seluruh daftar, counts/chips/sort/reset | 2,3,4,5,8 |
| Dashboard status links dan five-item scope | 4,8 |
| Bulk checklist halaman aktif, max50 | 6,7 |
| Atomic rollback, used masters/self-delete/existence/RBAC | 6,8 |
| SweetAlert2 confirm/success local dependency | 7 |
| Spinner, double-submit, no spinner cancel, pageshow/reduced-motion | 1,7,8 |
| Fallback/security/keyboard/mobile | Semua; acceptance browser8 |

Review hasil penulisan: metadata names dan hook konsisten; Role bukan paginator; Query Builder users tidak memuat password; sort/raw SQL tidak menerima identifier pengguna; no partial deletes; data MySQL tidak berubah selama perencanaan. Snippet kode adalah instruksi eksekusi, belum diuji sebagai aplikasi. Rencana delapan task, tanpa delegasi/instalasi/kode aplikasi pada sesi perencanaan.

Validasi dokumen saat disusun: delapan task terdeteksi, code fences seimbang, tidak ada marker placeholder; 17 blok PHP lolos `php -l` melalui stdin. Ini hanya pemeriksaan struktur/sintaks, bukan hasil tes perilaku aplikasi atau browser.
