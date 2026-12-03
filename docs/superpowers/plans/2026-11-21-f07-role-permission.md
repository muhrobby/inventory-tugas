# F07 — Role & Permission Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Delegasi hanya setelah pengguna memilih subagent.

**Goal:** Mengelola permission tiga role bawaan lewat UI dengan proteksi akses Admin dan perubahan efektif pada request berikutnya.

**Status:** Disetujui pengguna pada 2026-11-21; belum dieksekusi. Metode eksekusi menunggu pilihan pengguna.

**Architecture:** Satu RoleController, satu RolePermissionRequest, dua Blade views; Query Builder dan Gate existing tetap dipakai. Simpan penggantian pivot dalam transaksi dengan lock row role agar submit bersamaan tidak mencampur permission. Tidak menambah model, migration, package RBAC, cache atau API.

**Tech Stack:** PHP 8.5, Laravel 13 (terakhir 13.43.0), Blade, Tailwind 4/Vite, MySQL; Pest SQLite in-memory.

**Spec:** `docs/PRD.md` F07, §2.1–2.2, §5, F08, acceptance criteria 6/7/11. Rencana disetujui; eksekusi menunggu instruksi pengguna.

## Global Constraints

- Bahasa aplikasi: Indonesia.
- Daftar 3 role bawaan: Admin, Staff, Manager.
- Halaman detail setiap role menampilkan checkbox permission, dikelompokkan menurut modul.
- Role bawaan tidak dapat ditambah/dihapus pada MVP agar tetap sederhana.
- Hak akses berubah pada request berikutnya (setelah simpan), tidak perlu mekanisme sinkronisasi atau cache khusus.
- Permission `roles.view`/`roles.update` role Admin dipertahankan agar tidak terkunci dari sistem.
- Pemeriksaan izin wajib dilakukan di backend (middleware/policy), bukan hanya menyembunyikan tombol.
- Gunakan Blade template biasa dengan Tailwind CSS, tanpa Bootstrap, Flux, SPA, atau frontend framework tambahan.
- Layout menggunakan `@extends`, `@section`, dan `@yield`; potongan tampilan bersama menggunakan `@include`.
- Tidak menggunakan Blade component: tag `<x-...>`, `@component`, dan class component tidak digunakan.
- Gunakan DB, Gate, seeder dan layout existing. Tidak reseed permission yang sudah disesuaikan, mengubah dependency/migration, atau memakai `migrate:fresh` pada DB pengguna.
- Jangan menghapus tes atau memperbaiki legacy settings di luar scope. Folder terakhir bukan Git repo; jangan init/commit tanpa permintaan.

---

## Kondisi awal dan keputusan review

- `config/inventory.php` mendefinisikan 19 permission dan matriks awal. User::hasPermission membaca pivot DB; AppServiceProvider mendefinisikan Gate. Tidak perlu mengganti mekanisme ini atau menambah cache invalidation.
- Sidebar administrasi sudah mengaktifkan Pengguna; Role & Permission masih placeholder.
- F06 automated verification terakhir menurut memory: 126 passed, 1 skipped, 783 assertions; browser belum dikonfirmasi. Jangan menandai F06 selesai lewat rencana F07.
- Detail dibuka dengan `roles.view`; checkbox read-only dan tanpa tombol Simpan jika tidak punya `roles.update`. PUT hanya membutuhkan `roles.update`, bukan `roles.view` tambahan, mengikuti permission per aksi existing.
- Staff/Manager dapat menyimpan daftar kosong; tidak ada dependensi otomatis antara view/create/update/delete. Peringatan menjelaskan bahwa role tanpa dashboard.view akan menerima 403 di dashboard, bukan redirect loop.
- Usulan interpretasi Admin: permission lain boleh diubah, tetapi dua permission pengelolaan RBAC selalu dipaksa masuk saat save, termasuk request manipulatif. Checkbox keduanya checked/disabled dengan penjelasan. Ini mengikuti PRD yang hanya mengunci dua permission; tidak mengunci seluruh Admin tanpa kebutuhan.
- Form submit mengirim `permissions[]` berisi ID DB yang termasuk 19 key config existing. Tidak menerima key arbitrer, perubahan role name, atau permission baru. Field hilang berarti kosong (checkbox HTML); `null`, scalar, nested array, duplikat, ID tak ada/tak dikenal ditolak.
- Perubahan role lain tidak memengaruhi pivot role non-target. Transaksi menghapus pivot target lalu memasukkan set final; lock role menserialisasi save per role. Last successful save wins; tidak membuat konflik versi/optimistic locking khusus.
- PUT tanpa izin view mengembalikan 204; request berikutnya ke halaman role tetap 403. Jika pengguna mencabut roles.view dari role sendiri, redirect tidak menuju endpoint terlarang.
- Tidak ada create/delete/rename role, editor daftar permission, bulk toggle, audit trail, atau pengaturan enterprise.

## File map dan kontrak

| File | Aksi/tanggung jawab |
|---|---|
| `app/Http/Controllers/RoleController.php` | Create: index/edit/update, transaksi pivot dan proteksi Admin |
| `app/Http/Requests/RolePermissionRequest.php` | Create: validasi array ID dan izin update |
| `resources/views/roles/index.blade.php` | Create: tiga role dan link detail |
| `resources/views/roles/edit.blade.php` | Create: fieldset modul, checkbox, simpan/status |
| `routes/web.php` | Modify: tiga route saja |
| `resources/views/partials/sidebar.blade.php` | Modify: link roles.index dan active state |
| `tests/Feature/RolePermissionsTest.php` | Create: array validation, pivot, Admin invariants, RBAC/integrasi |
| `tests/Feature/InventoryNavigationTest.php` | Modify: menu roles nyata dan izin |
| `docs/memory.md` | Modify: checkpoint dan hasil validasi |

Routes: GET `/roles` → `roles.index` (`auth`, `can:roles.view`); GET `/roles/{role}/edit` → `roles.edit` (sama); PUT `/roles/{role}` → `roles.update` (`auth`, `can:roles.update`). Parameter angka, role di luar tiga nama bawaan 404. Tidak ada route create/store/destroy.

Controller signatures: `index(): View`, `edit(int $role): View`, `update(RolePermissionRequest $request, int $role): RedirectResponse|Response`.

Index: `$roles` Collection id/name. Edit: `$role` stdClass, `$groups` Collection dikelompokkan prefix key, `$selected` array integer ID, `$protected` array integer ID hanya untuk Admin. Body: `permissions` array opsional integer ID, maksimum 19, distinct. Mapping judul modul berada di view: dashboard/Barang/Kategori/Supplier/Pengguna/Role & Permission.

## Task 1: Backend atomik dan validasi

**Files:** Controller/request/routes/tests baru. Tests write tidak mengikuti redirect sebelum views Task 2.

**Interfaces:** Produces tiga route dan kontrak pivot final; consumes tabel roles/permissions/role_permissions dan config keys existing.

- [x] **Step 1: Audit, docs dan scaffold**

```bash
git status --short
composer show laravel/framework
php artisan route:list --except-vendor --no-interaction
php artisan test --compact tests/Feature/InventoryAccessTest.php tests/Feature/InventoryNavigationTest.php
php artisan make:controller RoleController --no-interaction
php artisan make:request RolePermissionRequest --no-interaction
php artisan make:test --pest RolePermissionsTest --no-interaction
```

Baca memory, index/rules frontend dan grep `role|permission|transaction|plan` di `.ai/rules`. Aktifkan skills Laravel/security/testing/frontend/Tailwind sebelum coding dan baca test rules endpoint/data/isolation/security/review. Periksa phpunit.xml/Pest: SQLite :memory: + RefreshDatabase; jangan test pada MySQL pengguna. Boost schema tiga tabel access, search-docs transaksi/lock/array validation/can. Konfirmasi package.json dan versi paket. Jangan init Git.

- [x] **Step 2: Tulis write tests dan jalankan RED**

```php
<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(InventoryAccessSeeder::class);
    $this->adminRole = (int) DB::table('roles')->where('name', 'Admin')->value('id');
    $this->staffRole = (int) DB::table('roles')->where('name', 'Staff')->value('id');
    $this->admin = User::factory()->create(['role_id' => $this->adminRole]);
});

test('role permissions are replaced exactly and other roles stay unchanged', function () {
    $ids = DB::table('permissions')->whereIn('key', ['dashboard.view', 'products.view'])->pluck('id')->map(fn ($id): int => (int) $id)->all();
    $before = DB::table('role_permissions')->where('role_id', $this->adminRole)->pluck('permission_id')->all();
    $this->actingAs($this->admin)->put(route('roles.update', $this->staffRole), ['permissions' => $ids])->assertRedirect(route('roles.edit', $this->staffRole));
    $actual = DB::table('role_permissions')->where('role_id', $this->staffRole)->orderBy('permission_id')->pluck('permission_id')->map(fn ($id): int => (int) $id)->all();
    sort($ids);
    expect($actual)->toBe($ids);
    expect(DB::table('role_permissions')->where('role_id', $this->adminRole)->pluck('permission_id')->all())->toBe($before);
    $this->put(route('roles.update', $this->staffRole), [])->assertSessionHasNoErrors();
    expect(DB::table('role_permissions')->where('role_id', $this->staffRole)->count())->toBe(0);
});

test('admin access cannot be removed even by an empty forged request', function () {
    $this->actingAs($this->admin)->put(route('roles.update', $this->adminRole), [])->assertSessionHasNoErrors();
    $keys = DB::table('role_permissions')->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
        ->where('role_id', $this->adminRole)->orderBy('permissions.key')->pluck('permissions.key')->all();
    expect($keys)->toBe(['roles.update', 'roles.view']);
});

test('invalid permission input leaves pivot unchanged', function (mixed $input) {
    $before = DB::table('role_permissions')->where('role_id', $this->staffRole)->pluck('permission_id')->all();
    $this->actingAs($this->admin)->put(route('roles.update', $this->staffRole), ['permissions' => $input])->assertSessionHasErrors();
    expect(DB::table('role_permissions')->where('role_id', $this->staffRole)->pluck('permission_id')->all())->toBe($before);
})->with([null, 'dashboard.view', [[1]], [999999], [1, 1]]);
```

```bash
php artisan test --compact tests/Feature/RolePermissionsTest.php
```

Expected missing route. Tests Task 1 hanya memanggil endpoint write; tidak merender views sebelum Task 2.

- [x] **Step 3: Isi Form Request**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('roles.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['permissions' => ['sometimes', 'array', 'max:19'],
            'permissions.*' => ['required', 'integer', 'distinct',
                Rule::exists('permissions', 'id')->whereIn('key', array_keys(config('inventory.permissions')))]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['permissions.array' => 'Daftar permission harus berupa pilihan yang valid.',
            'permissions.max' => 'Maksimal 19 permission.', 'permissions.*.required' => 'Permission tidak valid.',
            'permissions.*.integer' => 'Permission tidak valid.', 'permissions.*.distinct' => 'Permission tidak boleh berulang.',
            'permissions.*.exists' => 'Permission tidak tersedia.'];
    }
}
```

- [x] **Step 4: Routes dan controller**

Import RoleController di routes, tambah dalam grup auth existing:

```php
Route::get('/roles', [RoleController::class, 'index'])->middleware('can:roles.view')->name('roles.index');
Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->whereNumber('role')->middleware('can:roles.view')->name('roles.edit');
Route::put('/roles/{role}', [RoleController::class, 'update'])->whereNumber('role')->middleware('can:roles.update')->name('roles.update');
```

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\RolePermissionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('roles.index', ['roles' => DB::table('roles')->whereIn('name', ['Admin', 'Staff', 'Manager'])->orderBy('id')->get(['id', 'name'])]);
    }

    public function edit(int $role): View
    {
        $record = DB::table('roles')->where('id', $role)->whereIn('name', ['Admin', 'Staff', 'Manager'])->first();
        abort_if($record === null, 404);
        $permissions = DB::table('permissions')->whereIn('key', array_keys(config('inventory.permissions')))->orderBy('id')->get();
        $selected = DB::table('role_permissions')->where('role_id', $role)->pluck('permission_id')->map(fn ($id): int => (int) $id)->all();
        $protected = $record->name === 'Admin' ? $permissions->whereIn('key', ['roles.view', 'roles.update'])->pluck('id')->map(fn ($id): int => (int) $id)->all() : [];

        return view('roles.edit', ['role' => $record, 'groups' => $permissions->groupBy(fn ($permission): string => explode('.', $permission->key)[0]), 'selected' => $selected, 'protected' => $protected]);
    }

    public function update(RolePermissionRequest $request, int $role): RedirectResponse|Response
    {
        $ids = array_map('intval', $request->validated('permissions', []));
        DB::transaction(function () use ($role, $ids): void {
            $record = DB::table('roles')->where('id', $role)->whereIn('name', ['Admin', 'Staff', 'Manager'])->lockForUpdate()->first();
            abort_if($record === null, 404);
            if ($record->name === 'Admin') {
                $protected = DB::table('permissions')->whereIn('key', ['roles.view', 'roles.update'])->pluck('id')->all();
                abort_unless(count($protected) === 2, 503, 'Konfigurasi permission Admin belum lengkap.');
                $ids = array_values(array_unique(array_merge($ids, array_map('intval', $protected))));
            }
            DB::table('role_permissions')->where('role_id', $role)->delete();
            if ($ids !== []) {
                DB::table('role_permissions')->insert(array_map(fn (int $id): array => ['role_id' => $role, 'permission_id' => $id], $ids));
            }
        });

        return $request->user()->can('roles.view')
            ? redirect()->route('roles.edit', $role)->with('status', 'Permission role berhasil diperbarui.')
            : response('', 204);
    }
}
```

Protected IDs berasal dari DB, bukan hidden field. Jangan memakai Gate::before Admin-bypass: permission lain Admin memang bisa berubah sesuai keputusan rencana. Jika insert gagal, transaksi rollback; jangan catch exception lalu redirect sukses.

- [x] **Step 5: GREEN backend**

```bash
php artisan test --compact tests/Feature/RolePermissionsTest.php
```

Expected PASS. Task 2 menambahkan coverage halaman setelah view tersedia.

## Task 2: UI detail per modul dan navigasi

**Files:** Dua views, sidebar, RolePermissionsTest/InventoryNavigationTest.

**Interfaces:** Consumes grouped DB permissions dan protected IDs; produces UI baca/edit tanpa endpoint role create/delete.

- [x] **Step 1: Tambahkan tests UI**

```php
test('role detail groups all permissions and supports read only access', function () {
    $this->actingAs($this->admin)->get(route('roles.index'))->assertOk()->assertSeeText('Admin')->assertSeeText('Staff')->assertSeeText('Manager');
    $response = $this->get(route('roles.edit', $this->staffRole))->assertOk()->assertSeeText('Barang')->assertSeeText('Pengguna');
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    expect((new DOMXPath($document))->query('//input[@name="permissions[]"]')->length)->toBe(19);
    $permission = DB::table('permissions')->where('key', 'roles.update')->value('id');
    DB::table('role_permissions')->where('role_id', $this->adminRole)->where('permission_id', $permission)->delete();
    $this->get(route('roles.edit', $this->staffRole))->assertOk()->assertDontSeeText('Simpan Permission');
    $this->put(route('roles.update', $this->staffRole), [])->assertForbidden();
});
```

- [x] **Step 2: Buat daftar dan detail**

`resources/views/roles/index.blade.php`:

```blade
@extends('layouts.app')
@section('title', 'Role & Permission')
@section('content')
    <h1 class="text-2xl font-bold">Role & Permission</h1>
    <p class="mt-1 mb-6 text-sm text-muted">Pilih role untuk melihat atau mengatur hak akses. Role bawaan tidak dapat ditambah atau dihapus.</p>
    <ul class="space-y-3">@foreach ($roles as $role)<li class="rounded-xl border border-line bg-white p-5"><a href="{{ route('roles.edit', $role->id) }}" class="font-semibold text-brand">{{ $role->name }} — Lihat Permission</a></li>@endforeach</ul>
@endsection
```

`resources/views/roles/edit.blade.php`:

```blade
@extends('layouts.app')
@section('title', 'Permission Role')
@section('content')
    <h1 class="text-2xl font-bold">Permission: {{ $role->name }}</h1>
    <p class="mt-1 mb-5 text-sm text-muted">Perubahan berlaku pada request berikutnya. Tanpa Lihat Dashboard, role tidak dapat membuka dashboard.</p>
    @if ($role->name === 'Admin')<p class="mb-5 rounded-lg bg-blue-50 p-4 text-sm text-blue-900">Lihat dan Atur Role & Permission Admin selalu dipertahankan.</p>@endif
    @php($chosen = array_map('intval', old('permissions', session()->hasOldInput() ? [] : $selected)))
    <form method="POST" action="{{ route('roles.update', $role->id) }}" class="space-y-5">
        @csrf @method('PUT')
        @foreach ($groups as $module => $permissions)
            <fieldset class="rounded-xl border border-line bg-white p-5">
                <legend class="px-2 font-semibold">{{ ['dashboard' => 'Dashboard', 'products' => 'Barang', 'categories' => 'Kategori', 'suppliers' => 'Supplier', 'users' => 'Pengguna', 'roles' => 'Role & Permission'][$module] }}</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <label class="flex min-h-11 items-center gap-3" for="permission-{{ $permission->id }}">
                            <input type="checkbox" id="permission-{{ $permission->id }}" name="permissions[]" value="{{ $permission->id }}" @checked(in_array((int) $permission->id, $chosen, true) || in_array((int) $permission->id, $protected, true)) @disabled(! auth()->user()->can('roles.update') || in_array((int) $permission->id, $protected, true)) class="size-5 accent-indigo-600">
                            <span>{{ $permission->label }}@if(in_array((int) $permission->id, $protected, true)) <small>(dikunci)</small>@endif</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <div class="flex flex-wrap gap-3">@can('roles.update')<button class="min-h-11 bg-brand px-6 font-semibold text-white">Simpan Permission</button>@endcan<a href="{{ route('roles.index') }}" class="border border-line bg-white px-5 py-3 text-sm">Kembali ke Role</a></div>
    </form>
@endsection
```

Sebelum GREEN, harden old input rendering terhadap array payload invalid: `old('permissions')` dapat berupa scalar/nested array. Ganti baris `$chosen` di atas dengan kode ini (bukan cast scalar yang menyembunyikan validasi):

```blade
@php
    $oldSelection = old('permissions', session()->hasOldInput() ? [] : $selected);
    $chosen = is_array($oldSelection) ? array_map('intval', array_filter($oldSelection, fn ($value) => is_int($value) || is_string($value))) : [];
@endphp
```

Tidak perlu hidden field protected permission; backend memaksanya. Alerts existing menampilkan validation errors untuk field dan children.

- [x] **Step 3: Ubah placeholder sidebar Role**

Pada cabang else administrasi yang masih placeholder:

```blade
<a href="{{ route('roles.index') }}" @if(request()->routeIs('roles.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-lg px-3 py-3 {{ request()->routeIs('roles.*') ? 'border-l-[3px] border-indigo-300 bg-[#334b82] font-semibold' : 'text-slate-200 hover:bg-white/10' }}">{{ $label }}</a>
```

`@can($permission)` surrounding existing tetap dipertahankan. Jangan mengubah menu Pengguna atau inventory yang sudah benar.

- [x] **Step 4: Run GREEN seluruh suite role**

```bash
php artisan test --compact tests/Feature/RolePermissionsTest.php tests/Feature/InventoryNavigationTest.php
```

Expected PASS termasuk akses Admin setelah forged empty PUT. Tes lama yang mengharapkan placeholder administrasi harus diganti dengan assertion link nyata, tidak dihapus.

## Task 3: Security dan perubahan efektif request berikutnya

**Files:** RolePermissionsTest + InventoryNavigationTest bila butuh assertion menu; app hanya jika cacat terbukti.

**Interfaces:** Produces acceptance perubahan izin melalui endpoint nyata, bukan manipulasi pivot test saja.

- [x] **Step 1: Tambah integration tests**

```php
test('saving permissions changes real endpoint and sidebar access on next request', function () {
    $staff = User::factory()->create(['role_id' => $this->staffRole]);
    $dashboard = (int) DB::table('permissions')->where('key', 'dashboard.view')->value('id');
    $products = (int) DB::table('permissions')->where('key', 'products.view')->value('id');
    $this->actingAs($staff)->get(route('products.index'))->assertOk();
    $this->actingAs($this->admin)->put(route('roles.update', $this->staffRole), ['permissions' => [$dashboard]])->assertSessionHasNoErrors();
    $this->actingAs($staff)->get(route('products.index'))->assertForbidden();
    $this->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('products.index').'"', false);
    $this->actingAs($this->admin)->put(route('roles.update', $this->staffRole), ['permissions' => [$dashboard, $products]])->assertSessionHasNoErrors();
    $this->actingAs($staff)->get(route('products.index'))->assertOk();
});

test('role endpoints require permissions and no create or delete routes exist', function (string $roleName) {
    $actor = User::factory()->create(['role_id' => DB::table('roles')->where('name', $roleName)->value('id')]);
    $before = DB::table('role_permissions')->where('role_id', $this->staffRole)->pluck('permission_id')->all();
    $this->actingAs($actor)->get(route('roles.index'))->assertForbidden();
    $this->get(route('roles.edit', $this->staffRole))->assertForbidden();
    $this->put(route('roles.update', $this->staffRole), [])->assertForbidden();
    expect(DB::table('role_permissions')->where('role_id', $this->staffRole)->pluck('permission_id')->all())->toBe($before);
})->with(['Staff', 'Manager']);

test('guests and missing roles are handled safely', function () {
    $this->get(route('roles.index'))->assertRedirect(route('login'));
    $this->get(route('roles.edit', $this->staffRole))->assertRedirect(route('login'));
    $this->put(route('roles.update', $this->staffRole), [])->assertRedirect(route('login'));
    $this->actingAs($this->admin)->get(route('roles.edit', 999999))->assertNotFound();
    $this->put(route('roles.update', 999999), [])->assertNotFound();
    $this->post('/roles', ['name' => 'New'])->assertStatus(405);
    $this->delete('/roles/'.$this->staffRole)->assertStatus(405);
    $this->assertDatabaseCount('roles', 3);
});

test('update permission is independent from view and self revocation returns no content', function () {
    $update = (int) DB::table('permissions')->where('key', 'roles.update')->value('id');
    DB::table('role_permissions')->insert(['role_id' => $this->staffRole, 'permission_id' => $update]);
    $staff = User::factory()->create(['role_id' => $this->staffRole]);
    $this->actingAs($staff)->put(route('roles.update', $this->staffRole), [])->assertNoContent();
    $this->put(route('roles.update', $this->staffRole), [])->assertForbidden();
    $this->get(route('roles.index'))->assertForbidden();
});

test('validation errors re-render safely for malformed selection', function () {
    $this->actingAs($this->admin)->from(route('roles.edit', $this->staffRole))
        ->followingRedirects()->put(route('roles.update', $this->staffRole), ['permissions' => 'invalid'])
        ->assertOk()->assertSeeText('Daftar permission harus berupa pilihan yang valid.');
});
```

Unknown route status 405 dipastikan lewat `route:list` karena PUT pada URI sama memang tersedia. Jangan membuat route palsu untuk meluluskan test. Nama test role endpoints di atas hanya menguji permission; no-create/delete assertions berada pada test guests/missing roles.

- [x] **Step 2: Tambah tes Admin checkbox/navigasi DOM**

```php
test('admin protected controls and role navigation are correctly rendered', function () {
    $response = $this->actingAs($this->admin)->get(route('roles.edit', $this->adminRole))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $ids = DB::table('permissions')->whereIn('key', ['roles.view', 'roles.update'])->pluck('id');
    foreach ($ids as $id) {
        expect($xpath->query('//input[@id="permission-'.$id.'" and @checked and @disabled]')->length)->toBe(1);
    }
    expect($xpath->query('//a[@href="'.route('roles.index').'" and @aria-current="page"]')->length)->toBeGreaterThan(0);
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('roles.index').'"', false);
});
```

- [x] **Step 3: Run regressions**

```bash
php artisan test --compact tests/Feature/RolePermissionsTest.php tests/Feature/InventoryAccessTest.php tests/Feature/InventoryNavigationTest.php tests/Feature/UsersTest.php
```

Expected PASS. SQLite tests tidak membuktikan MySQL concurrent locks; jangan mengklaim race teruji. Transaction/role lock melindungi satu update set; source review memastikan semua write dalam transaksi. Bila DB exception terjadi, biarkan rollback dan error reporting standar, tanpa sukses palsu.

## Task 4: Verifikasi akhir/browser/checkpoint

**Files:** Plan/memory; app hanya atas defect terverifikasi.

**Interfaces:** Produces bukti F07 selesai atau partial.

- [x] **Step 1: Format/build/test akhir**

```bash
vendor/bin/pint --dirty --format agent
```

Fallback hanya jika Git tidak tersedia:

```bash
vendor/bin/pint app/Http/Controllers/RoleController.php app/Http/Requests/RolePermissionRequest.php routes/web.php tests/Feature/RolePermissionsTest.php tests/Feature/InventoryNavigationTest.php --format agent
npm run build
php artisan view:cache
php artisan view:clear
php artisan route:list --name=roles --no-interaction
php artisan test --compact tests/Feature/RolePermissionsTest.php tests/Feature/InventoryAccessTest.php tests/Feature/InventoryNavigationTest.php tests/Feature/UsersTest.php tests/Feature/Auth/AuthenticationTest.php tests/Feature/ProductsTest.php tests/Feature/CategoriesTest.php tests/Feature/SuppliersTest.php tests/Feature/DashboardTest.php
php artisan test --compact
```

Expected tiga role routes saja, target/build/view lulus. Enam error settings lama dilaporkan terpisah jika masih ada; jangan menghapus test untuk hijau.

- [ ] **Step 2: Browser checklist dengan izin perubahan RBAC eksplisit** — partial: izin diberikan; permission awal Staff/Manager dibaca via Boost; browser tidak tersedia pada sesi ini, belum ada perubahan DB.

Ambil URL via Boost `get-absolute-url`. Sebelum mengubah permission MySQL, minta izin pengguna dan catat set ID/key awal Staff/Manager melalui read-only query, tanpa secret. Pulihkan persis set awal melalui UI setelah pengujian; jangan seed default yang bisa menimpa konfigurasi pengguna. Jangan menyimpan daftar kosong Admin pada DB demo hanya untuk menguji invariant; test forged request sudah SQLite.

1. Admin membuka tiga role; detail berisi 19 checkbox dalam enam modul, pilihan tersimpan sesuai DB; simpan lalu buka ulang tetap sama.
2. Cabut `products.view` Staff lewat UI, cek session Staff terpisah pada request berikutnya: menu hilang dan URL Barang 403. Beri kembali, cek akses pulih tanpa login ulang. Ulangi satu perubahan Manager jika diizinkan, lalu restore set awal.
3. Admin melihat dua kontrol RBAC checked/disabled dengan alasan. Tidak ada tombol tambah/hapus/rename role. Staff/Manager default tidak punya menu/akses editor.
4. Checkbox kosong sah untuk role non-Admin; uji hanya bila izin eksplisit diberikan dan restore bisa dilakukan dari session Admin. Warning dashboard 403 jelas. Jangan mengubah akun/role pengguna di luar scope.
5. Ukuran 375/768/1440px, zoom 200%, Tab/Space/keyboard focus, label/legend, area klik checkbox, sidebar mobile dan active nav, pesan sukses/error; teks Indonesia tidak terpotong.

Browser atau izin perubahan RBAC tidak ada: tandai partial, jangan mengklaim acceptance UI selesai. Tidak menggunakan Tinker/SQL write untuk mengubah role demo. Browser logs terbaru bila ada error.

- [x] **Step 3: Review coverage dan memory** — review source/test coverage selesai; acceptance browser masih pending.

Review backend invariant Admin, whitelist 19 IDs, no role create/delete, auth+can tiga endpoints, transaction scope, escaping label/key/name, CSRF, read-only controls, old input malformed, request berikutnya Gate DB. Catat hasil nyata tests/Pint/build/browser dan restore permission demo, blocker serta legacy failures. F07 completed hanya setelah relevan tervalidasi; F06 browser pending tetap terpisah. Seluruh MVP belum otomatis selesai: hosting/UAS di luar scope.

## Self-review coverage

| Kebutuhan | Task/bukti |
|---|---|
| Tiga role tetap/tidak create/delete | Index whitelist + Task 3 405/count tests |
| Checkbox grouped menurut modul | Task 2 view/19 controls/read-only |
| Save Staff/Manager set tepat termasuk kosong | Task 1 replace/empty; Task 3 real endpoint integration |
| Admin RBAC tidak bisa dicabut | Server union protected + forged empty request + DOM disabled checked |
| Berlaku request berikutnya | Task 3 revoke/grant UI endpoint + browser dua session |
| Backend permissions/no URL bypass | Guest/403/view-only/update-only/self-revocation tests |
| DB atomic/no cache baru | Transaction role lock, unique pivot existing, source review |
| Navigasi/responsif/Indonesia | Task 2 sidebar + Task 4 browser |

Self-review: nama route/input/contract konsisten; keputusan perubahan Admin selain dua permission eksplisit; tidak mengubah seluruh RBAC atau seed ulang. Kode dalam dokumen belum dijalankan. Review draft dan pilih eksekusi sebelum implementasi.
