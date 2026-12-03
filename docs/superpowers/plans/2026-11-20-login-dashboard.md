# Login–Dashboard Inventra Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `subagent-driven-development` (recommended) or `executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Jangan menjalankan plan sebelum pengguna memilih eksekusi. Subagent hanya setelah pengguna memilih delegasi.

**Goal:** Membuat login–dashboard–logout nyata dengan UI Inventra, Blade template biasa, Tailwind, data MySQL, dan permission backend.

**Architecture:** Pertahankan Fortify untuk autentikasi session. Gunakan Blade inheritance/partial, satu controller dashboard dengan Query Builder, dan Gate Laravel yang membaca permission DB tanpa cache khusus. Migrations serta seeder minimum menyediakan data untuk dashboard; tidak membuat API, service/repository layer, atau CRUD di tahap ini.

**Tech Stack:** PHP 8.5, Laravel 13.43.0, Fortify 1.43.0, Tailwind CSS 4, Vite yang sudah terpasang, MySQL, Pest 5.3.7. Konfirmasi ulang versi saat eksekusi.

**Spec:** `docs/superpowers/specs/2026-11-20-login-dashboard-design.md`. Baca juga `docs/PRD.md` versi 1.1, `docs/schema_inventory.sql`, `docs/dashboard_inventory_preview.html`, `AGENTS.md`, `.ai/rules/index.md`, `.ai/rules/frontend.md`, dan `docs/memory.md`.

## Global Constraints

- "Keputusan disetujui: Blade template biasa + Tailwind, tanpa Bootstrap, Flux, atau Blade component."
- "Gunakan Blade inheritance dan partial: `@extends`, `@section`, `@yield`, `@include`. Jangan memakai tag `<x-...>`, `@component`, class component, atau `<flux:...>`."
- "Gunakan Tailwind terpasang dan Vite untuk aset lokal. JavaScript biasa hanya untuk sidebar dan interaksi UI ringan. Tidak menambah framework atau dependency."
- "Pertahankan Laravel 13 dan Fortify terpasang. Fortify tetap menangani login, throttling, session, dan logout; jangan membuat autentikasi paralel."
- "Jangan mengimpor SQL di samping migrations atau menjalankan `migrate:fresh` pada database pengguna."
- "Password demo berasal dari konfigurasi environment lokal, di-hash, tidak ditulis di dokumen/repository atau ditampilkan di UI."
- "CRUD, editor permission, tautan daftar barang, hosting, dan deliverable UAS tetap pekerjaan lanjutan."
- Bahasa UI Indonesia. Referensi visual Inventra dipertahankan. Dark mode starter bukan kebutuhan tahap ini; hasil final memakai tema terang.
- Folder bukan Git repository saat perencanaan. Jangan `git init`, membuat worktree, atau mengasumsikan commit dapat dijalankan. Tiap akhir task simpan checkpoint di memory; commit hanya jika repository sudah tersedia dan pengguna meminta.
- Jangan menghapus test/file/dependency starter. File lama boleh tetap tidak terjangkau; semua route aktif login/dashboard harus bebas Flux/component.
- Semua snippet PHP berikut ditempatkan pada namespace/import yang disebutkan; bukan perintah untuk menjalankan PHP ad hoc. File Laravel baru dibuat melalui Artisan `--no-interaction`, lalu diisi lewat patch.
- Semua tes menggunakan database testing terisolasi pada `phpunit.xml`, bukan MySQL aplikasi. Sebelum `php artisan test`, pastikan `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` dan foreign key aktif untuk test, atau koneksi testing khusus yang sudah disetujui. Jangan arahkan RefreshDatabase ke DB pengguna.

---

## Peta file dan batas tanggung jawab

| File | Aksi / tanggung jawab |
|---|---|
| `database/migrations/*_create_inventory_access_tables.php` | Buat roles, permissions, pivot |
| `database/migrations/*_add_inventory_role_to_users_table.php` | FK role, backfill Manager akun lama, panjang nama/email |
| `database/migrations/*_create_inventory_catalog_tables.php` | categories, suppliers, products |
| `config/inventory.php` | Daftar permission/role default dan password demo dari environment |
| `database/seeders/InventoryAccessSeeder.php` | Inisialisasi permission transaksional; rerun tidak mengembalikan izin dicabut |
| `database/seeders/InventoryDemoSeeder.php` | Demo eksplisit, lokal/testing saja, idempotent |
| `database/seeders/DatabaseSeeder.php` | Hanya panggil seeder akses; hapus pembuatan akun starter dari method, bukan file |
| `database/factories/UserFactory.php` | Default role Manager agar seluruh test lama tetap dapat membuat user |
| `app/Models/User.php` | `hasPermission(string $permission): bool` membaca DB |
| `app/Providers/AppServiceProvider.php` | Registrasi 19 Gate tanpa query DB saat boot |
| `app/Providers/FortifyServiceProvider.php` | View login biasa dan response redirect Fortify |
| `config/fortify.php`, `config/app.php` | Fitur auth minimum, locale Indonesia |
| `lang/id/auth.php`, `lang/id/validation.php` | Pesan login/validasi Indonesia |
| `routes/web.php` | Home redirect, dashboard auth + can, tidak memuat settings |
| `app/Http/Controllers/DashboardController.php` | Query statistik dan lima record perhatian |
| `resources/css/app.css`, `resources/js/app.js`, `vite.config.js` | Tailwind tokens, dialog mobile native, font lokal/system |
| `resources/views/layouts/{auth,app}.blade.php` | Dokumen root, inheritance |
| `resources/views/partials/{head,sidebar,header,alerts}.blade.php` | Markup bersama melalui include |
| `resources/views/pages/auth/login.blade.php`, `resources/views/dashboard.blade.php` | Halaman final |
| `tests/Feature/InventoryAccessTest.php`, `InventoryDemoSeederTest.php`, `InventoryNavigationTest.php` | Test baru |
| `tests/Feature/Auth/AuthenticationTest.php`, `tests/Feature/DashboardTest.php`, `tests/Feature/ExampleTest.php` | Perluas test existing tanpa menghapus kasus |
| `tests/Feature/Auth/PasswordResetTest.php`, `tests/Feature/Settings/ProfileUpdateTest.php`, `SecurityTest.php` | Satu assertion HTTP route yang sengaja dinonaktifkan diperbarui; kasus langsung Livewire tetap tersimpan |
| `docs/memory.md` | Checkpoint tiap task, hasil validasi, blocker |

Tidak perlu model Role/Permission/Product pada tahap ini. Query Builder cukup; saat CRUD dibuat nanti, baru tambah model/factory yang dibutuhkan. Tanggal prefix migration dihasilkan Artisan; wildcard di tabel adalah satu-satunya nama dinamis, catat nama aktual pada checkpoint.

## Task 1: Baseline aman dan skema inventory minimum

**Files:** tiga migration di peta; `config/inventory.php`; `database/factories/UserFactory.php`; test baru `tests/Feature/InventoryAccessTest.php`.

**Interfaces:** consumes schema SQL dan migration users starter; produces tujuh tabel inti dengan `users.role_id` wajib. Akun lama diberi Manager (bukan Admin); role belum memberi permission sebelum Task 2.

- [ ] **1.1 Periksa baseline tanpa mengubah DB.** Jalankan `composer show --direct`, baca `package.json`, `phpunit.xml`, migration users, factory, semua test yang disebutkan. Jalankan `php artisan route:list --except-vendor` dan `php artisan migrate:status --no-interaction`; database tanpa tabel migrations boleh melaporkan belum tersedia. Gunakan Boost `database-schema` dan query read-only untuk memastikan kondisi aktual. Pada perencanaan, Boost mengembalikan MySQL dengan `tables: []`.
- [ ] **1.2 Jalankan baseline tests** dengan `php artisan test --compact`. Simpan kegagalan awal yang tidak terkait; jangan memperbaiki fitur di luar scope. Jika test memakai DB aplikasi, berhenti dan perbaiki konfigurasi testing dahulu. Jangan menjalankan migration aplikasi pada langkah ini.
- [ ] **1.3 Buat migration dan test.**

```bash
php artisan make:migration create_inventory_access_tables --no-interaction
php artisan make:migration add_inventory_role_to_users_table --no-interaction
php artisan make:migration create_inventory_catalog_tables --no-interaction
php artisan make:test --pest InventoryAccessTest --no-interaction
```

Isi test awal:

```php
<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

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
```

- [ ] **1.4 Run RED:** `php artisan test --compact tests/Feature/InventoryAccessTest.php`. Harus gagal karena tabel/role belum ada. Jangan menerima syntax error sebagai RED yang benar.
- [ ] **1.5 Isi body migration access.** Tambahkan imports `Blueprint`, `Schema`, `DB` di anonymous migration standar.

```php
public function up(): void
{
    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name', 50)->unique();
        $table->timestamps();
    });
    Schema::create('permissions', function (Blueprint $table) {
        $table->id();
        $table->string('key', 100)->unique();
        $table->string('label', 100);
        $table->timestamps();
    });
    Schema::create('role_permissions', function (Blueprint $table) {
        $table->foreignId('role_id')->constrained()->cascadeOnDelete();
        $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
        $table->primary(['role_id', 'permission_id']);
    });
    foreach (['Admin', 'Staff', 'Manager'] as $name) {
        DB::table('roles')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
    }
}

public function down(): void
{
    Schema::dropIfExists('role_permissions');
    Schema::dropIfExists('permissions');
    Schema::dropIfExists('roles');
}
```

- [ ] **1.6 Isi role migration.** Sebelum menambahkan perubahan panjang, deteksi data lama melebihi `name` 100/email 150 dengan Boost query; jika ada, minta koreksi pemilik data, jangan truncate. Letakkan pengecekan sebelum DDL agar kegagalan tidak meninggalkan setengah migration. Schema saat perencanaan kosong.

```php
public function up(): void
{
    $length = DB::getDriverName() === 'mysql' ? 'CHAR_LENGTH' : 'LENGTH';
    if (DB::table('users')->whereRaw("{$length}(name) > 100 OR {$length}(email) > 150")->exists()) {
        throw new RuntimeException('Nama/email pengguna lama melebihi batas; koreksi data sebelum migrasi.');
    }
    Schema::table('users', function (Blueprint $table) {
        $table->string('name', 100)->change();
        $table->string('email', 150)->change();
        $table->foreignId('role_id')->nullable()->constrained('roles')->restrictOnDelete();
    });
    DB::table('users')->whereNull('role_id')->update([
        'role_id' => DB::table('roles')->where('name', 'Manager')->value('id'),
    ]);
    Schema::table('users', function (Blueprint $table) {
        $table->unsignedBigInteger('role_id')->nullable(false)->change();
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropConstrainedForeignId('role_id');
        $table->string('name', 255)->change();
        $table->string('email', 255)->change();
    });
}
```

MySQL `CHAR_LENGTH` dan SQLite `LENGTH` menghitung karakter. Nama fungsi berasal dari driver internal, bukan input pengguna. Kolom `email` sudah unique dari migration starter; `change()` tidak membuat unique kedua.

- [ ] **1.7 Isi catalog migration.**

```php
public function up(): void
{
    Schema::create('categories', function (Blueprint $table) {
        $table->id();
        $table->string('name', 100)->unique();
        $table->text('description')->nullable();
        $table->timestamps();
    });
    Schema::create('suppliers', function (Blueprint $table) {
        $table->id();
        $table->string('name', 150);
        $table->string('phone', 30)->nullable();
        $table->text('address')->nullable();
        $table->timestamps();
    });
    Schema::create('products', function (Blueprint $table) {
        $table->id();
        $table->string('sku', 50)->unique();
        $table->string('name', 150);
        $table->foreignId('category_id')->constrained()->restrictOnDelete();
        $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
        $table->decimal('price', 14, 2)->default(0);
        $table->unsignedInteger('stock')->default(0);
        $table->unsignedInteger('minimum_stock')->default(0);
        $table->text('description')->nullable();
        $table->timestamps();
        $table->index('name', 'idx_products_name');
        $table->index('stock', 'idx_products_stock');
    });
}

public function down(): void
{
    Schema::dropIfExists('products');
    Schema::dropIfExists('suppliers');
    Schema::dropIfExists('categories');
}
```

- [ ] **1.8 Ubah UserFactory**: tambahkan import DB; sebelum `return` di `definition()` ambil `$roleId = DB::table('roles')->where('name', 'Manager')->value('id');`, lalu tambahkan `'role_id' => $roleId` ke array. Tidak memberi permission secara otomatis pada factory. Jangan menambahkan `role_id` ke fillable User untuk login; seed dapat memakai `forceFill` terkontrol.
- [ ] **1.9 GREEN:** jalankan test Task 1. Untuk membuktikan backfill tanpa menyentuh DB aplikasi, tambah test berikut di file yang sama; jalankan ulang setelah ditambah:

```php
test('legacy users receive Manager without automatic admin access', function () {
    $path = glob(database_path('migrations/*_add_inventory_role_to_users_table.php'))[0];
    $migration = require $path;
    $migration->down();
    $id = DB::table('users')->insertGetId([
        'name' => 'Akun Lama', 'email' => 'legacy@inventory.test',
        'password' => Illuminate\Support\Facades\Hash::make('test-only-password'),
    ]);

    $migration->up();

    $this->assertDatabaseHas('users', [
        'id' => $id, 'role_id' => DB::table('roles')->where('name', 'Manager')->value('id'),
    ]);
});
```

Test schema ini hanya berjalan pada DB test disposable; cek versi SQLite mendukung perubahan kolom/FK dari Laravel terpasang. MySQL tetap wajib diuji melalui migration aplikasi non-destruktif di Task 7.
- [ ] **1.10 Checkpoint:** jalankan `vendor/bin/pint --dirty --format agent`; jika `--dirty` tidak bekerja karena tidak ada Git, jalankan Pint dengan path file PHP yang berubah dan `--format agent`. Catat file aktual, tests lulus, dan status DB aplikasi yang belum dimigrasi di memory.

## Task 2: Permission DB dan seeder demo aman

**Files:** `config/inventory.php`, dua seeder inventory, `DatabaseSeeder.php`, `User.php`, `AppServiceProvider.php`, `tests/Feature/InventoryAccessTest.php`, `tests/Feature/InventoryDemoSeederTest.php`.

**Interfaces:** consumes tabel Task 1; produces `User::hasPermission(string $permission): bool`, Gate bernama setiap permission, `InventoryAccessSeeder::run(): void`, `InventoryDemoSeeder::run(): void`. Tidak ada model inventory baru.

- [ ] **2.1 Buat file** dengan `php artisan make:seeder InventoryAccessSeeder --no-interaction`, `php artisan make:seeder InventoryDemoSeeder --no-interaction`, dan `php artisan make:test --pest InventoryDemoSeederTest --no-interaction`. Config dibuat lewat patch.
- [ ] **2.2 Tambahkan RED access test** (imports `InventoryAccessSeeder`, `Gate`):

```php
test('permission revocation applies on the next check and is not reset by seeding', function () {
    $this->seed(Database\Seeders\InventoryAccessSeeder::class);
    $user = User::factory()->create();
    expect(Illuminate\Support\Facades\Gate::forUser($user)->allows('dashboard.view'))->toBeTrue();
    $permission = DB::table('permissions')->where('key', 'dashboard.view')->value('id');
    DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission_id', $permission)->delete();

    $this->seed(Database\Seeders\InventoryAccessSeeder::class);

    expect(Illuminate\Support\Facades\Gate::forUser($user)->allows('dashboard.view'))->toBeFalse();
});

test('default role matrix grants only specified permissions', function (string $role, array $allowed) {
    $this->seed(Database\Seeders\InventoryAccessSeeder::class);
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
```

Run `php artisan test --compact tests/Feature/InventoryAccessTest.php`; gagal karena method/config belum tersedia.
- [ ] **2.3 Isi config lengkap**:

```php
<?php

return [
    'demo_password' => env('INVENTORY_DEMO_PASSWORD'),
    'permissions' => [
        'dashboard.view' => 'Lihat Dashboard',
        'products.view' => 'Lihat Barang', 'products.create' => 'Tambah Barang',
        'products.update' => 'Edit Barang', 'products.delete' => 'Hapus Barang',
        'categories.view' => 'Lihat Kategori', 'categories.create' => 'Tambah Kategori',
        'categories.update' => 'Edit Kategori', 'categories.delete' => 'Hapus Kategori',
        'suppliers.view' => 'Lihat Supplier', 'suppliers.create' => 'Tambah Supplier',
        'suppliers.update' => 'Edit Supplier', 'suppliers.delete' => 'Hapus Supplier',
        'users.view' => 'Lihat Pengguna', 'users.create' => 'Tambah Pengguna',
        'users.update' => 'Edit Pengguna', 'users.delete' => 'Hapus Pengguna',
        'roles.view' => 'Lihat Role & Permission', 'roles.update' => 'Atur Role & Permission',
    ],
    'default_access' => [
        'Admin' => ['*'],
        'Staff' => ['dashboard.view', 'products.view', 'products.create', 'products.update', 'categories.view', 'suppliers.view'],
        'Manager' => ['dashboard.view', 'products.view', 'categories.view', 'suppliers.view'],
    ],
];
```

- [ ] **2.4 Isi access seeder** (`DB` import, namespace `Database\Seeders`, extends `Seeder`):

```php
public function run(): void
{
    DB::transaction(function (): void {
        $initialize = ! DB::table('permissions')->exists();
        foreach (config('inventory.permissions') as $key => $label) {
            if (! DB::table('permissions')->where('key', $key)->exists()) {
                DB::table('permissions')->insert(compact('key', 'label') + [
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        if (! $initialize) {
            return;
        }
        foreach (config('inventory.default_access') as $name => $keys) {
            $roleId = DB::table('roles')->where('name', $name)->value('id');
            $permissionIds = DB::table('permissions')
                ->when($keys !== ['*'], fn ($query) => $query->whereIn('key', $keys))->pluck('id');
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }
    });
}
```

Gunakan PHPDoc array shape untuk config jika analisis statis memerlukannya. Inisialisasi pivot hanya saat permission catalog masih kosong, dalam satu transaction; rerun tidak mengembalikan permission dicabut. Jangan memakai `sync`/`syncWithoutDetaching` pada tiap rerun. Tidak mendukung evolusi katalog otomatis; bila permission baru ditambah di tahap lain, berikan migration/seed terarah saat itu.
- [ ] **2.5 Tambahkan method User dan Gate.** `User.php` import DB, jangan merombak `initials()` atau cast password.

```php
public function hasPermission(string $permission): bool
{
    return DB::table('role_permissions')
        ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
        ->where('role_permissions.role_id', $this->role_id)
        ->where('permissions.key', $permission)
        ->exists();
}
```

Di `AppServiceProvider::boot()` setelah `configureDefaults()`, import `Gate` dan `User`:

```php
foreach (array_keys(config('inventory.permissions')) as $permission) {
    Gate::define($permission, fn (User $user): bool => $user->hasPermission($permission));
}
```

Tidak query permissions saat provider boot, agar `migrate`, `config:cache`, dan `route:list` bekerja sebelum schema siap. Tidak pakai `Gate::before` Admin bypass; permission tetap dari DB.
- [ ] **2.6 Ganti body DatabaseSeeder** menjadi `$this->call(InventoryAccessSeeder::class);`. Jangan membuat akun demo otomatis pada default seeder. Run access tests GREEN.
- [ ] **2.7 Tulis test demo RED**:

```php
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
```

Run `php artisan test --compact tests/Feature/InventoryDemoSeederTest.php`; gagal karena seed belum ada.
- [ ] **2.8 Isi demo seeder** (`User`, `DB`, `RuntimeException` import):

```php
public function run(): void
{
    $password = config('inventory.demo_password');
    if (! app()->environment(['local', 'testing']) || ! is_string($password) || strlen($password) < 12) {
        throw new RuntimeException('Demo hanya lokal/testing; isi INVENTORY_DEMO_PASSWORD minimal 12 karakter.');
    }
    $this->call(InventoryAccessSeeder::class);
    DB::transaction(function () use ($password): void {
        foreach (['Admin' => 'Administrator', 'Staff' => 'Staff Gudang', 'Manager' => 'Manajer'] as $role => $name) {
            $email = strtolower($role).'@inventory.test';
            if (! User::where('email', $email)->exists()) {
                $user = new User;
                $user->forceFill([
                    'name' => $name, 'email' => $email, 'password' => $password,
                    'role_id' => DB::table('roles')->where('name', $role)->value('id'),
                ])->save();
            }
        }
        foreach (['Alat Tulis Kantor', 'Elektronik', 'Kebersihan', 'Peralatan', 'Konsumsi'] as $name) {
            if (! DB::table('categories')->where('name', $name)->exists()) {
                DB::table('categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        $supplierNames = ['PT Sumber ATK', 'CV Mitra Elektronik', 'UD Bersih', 'CV Peralatan', 'UD Konsumsi'];
        foreach ($supplierNames as $name) {
            if (! DB::table('suppliers')->where('name', $name)->exists()) {
                DB::table('suppliers')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        $categoryIds = DB::table('categories')->orderBy('id')->limit(5)->pluck('id');
        $supplierIds = DB::table('suppliers')->whereIn('name', $supplierNames)->orderBy('id')->limit(5)->pluck('id');
        $names = ['Kertas A4', 'Pulpen', 'Map Plastik', 'Tinta Printer', 'Baterai AA', 'Mouse', 'Sapu', 'Pel', 'Sabun', 'Obeng', 'Tang', 'Kabel', 'Air Mineral', 'Kopi', 'Teh'];
        foreach ($names as $index => $name) {
            $sku = sprintf('BRG-%03d', $index + 1);
            if (! DB::table('products')->where('sku', $sku)->exists()) {
                DB::table('products')->insert([
                    'sku' => $sku, 'name' => $name,
                    'category_id' => $categoryIds[intdiv($index, 3)],
                    'supplier_id' => $supplierIds[intdiv($index, 3)],
                    'price' => 10000 + $index * 1000,
                    'stock' => $index < 2 ? 0 : ($index < 6 ? $index : 20 + $index),
                    'minimum_stock' => 5, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    });
}
```

Hashing dari cast User `'password' => 'hashed'`, jangan hash dua kali. Config example boleh menambahkan `INVENTORY_DEMO_PASSWORD=` kosong di `.env.example`; secret aktual diisi pengguna lokal, tidak dicetak/log. Demo dijalankan tunggal, bukan concurrent worker. Jika akun email demo sudah ada, tidak ubah role/password akun tersebut; minta pengguna konfirmasi identitas sebelum menggunakannya.
- [ ] **2.9 GREEN + checkpoint:** jalankan kedua test Task 2, Pint file PHP berubah, simpan hasil di memory. Tambah test production guard dengan `app()->instance('env', 'production')`, password test valid, assert exception dan users/products tetap nol; run ulang file demo. Jangan membuat data aplikasi sebelum Task 7.

## Task 3: Template dasar dan aset tanpa Flux

**Files:** kedua layout, empat partial, `resources/css/app.css`, `resources/js/app.js`, `vite.config.js`, login view. Test existing login screen plus test baru `InventoryNavigationTest.php`.

**Interfaces:** layout auth menerima sections `title`, `content`; layout app menerima `title`, `content` dan menyediakan `$currentUser`, `$currentRole`. Sidebar partial hanya markup navigation/profile, dapat dipakai desktop dan dialog mobile. IDs dialog/header hanya pada layout/header, bukan partial ganda.

- [ ] **3.1 Tambahkan login markup assertion RED** pada test login screen existing: `->assertSee('Masuk')->assertDontSee('<flux:', false)->assertSee('name="email"', false)`. Run file auth; saat ini belum ada teks Masuk.
- [ ] **3.2 Ganti CSS entry, bukan tambah framework.**

```css
@import 'tailwindcss';
@source '../views';

@theme {
    --font-sans: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    --color-navy: #14213d;
    --color-brand: #4665d9;
    --color-canvas: #f5f7fc;
    --color-ink: #1a2742;
    --color-muted: #596b85;
    --color-line: #e8edf5;
    --shadow-panel: 0 5px 22px rgb(25 39 72 / 4%);
}

@layer base {
    body { @apply bg-canvas font-sans text-sm text-ink; }
    button:not(:disabled), a { -webkit-tap-highlight-color: transparent; }
    :focus-visible { outline: 3px solid #4665d9; outline-offset: 3px; }
}

dialog::backdrop { background: rgb(12 25 58 / 55%); }
```

Warna muted lebih gelap dari mockup untuk keterbacaan; tidak wajib menyalin kontras rendah. Jangan class interpolation seperti `bg-{{ $color }}-100`; gunakan string class lengkap. Hapus import Flux, source vendor Flux, theme gelap, aturan data-flux dari CSS entry yang diganti.
- [ ] **3.3 Vite**: pertahankan input/plugin Tailwind/Vite existing. Hapus import `bunny` dan properti `fonts` saja dari `vite.config.js` agar build tidak membutuhkan download font. Font system cukup; jangan ganti bundler atau dependency. `resources/js/app.js` sementara kosong sampai Task 6, jangan import Flux/Livewire.
- [ ] **3.4 Isi partial head:**

```blade
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Inventra') — Inventra</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
```

`layouts/auth.blade.php`:

```blade
<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')</head>
<body>
    <main id="main-content" class="grid min-h-dvh place-items-center p-5">
        <section class="w-full max-w-[420px] rounded-[13px] border border-line bg-white p-7 shadow-panel sm:p-9" aria-labelledby="login-title">
            <p class="mb-7 text-xl font-bold tracking-tight text-navy">Inventra<span class="text-brand">.</span></p>
            @include('partials.alerts')
            @yield('content')
        </section>
    </main>
</body>
</html>
```

`partials/alerts.blade.php`:

```blade
@if (session('status'))
    <p role="status" class="mb-4 rounded-lg bg-blue-50 p-3 text-sm text-blue-900">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
        <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
```

- [ ] **3.5 Isi login view lengkap:**

```blade
@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
    <h1 id="login-title" class="text-2xl font-bold tracking-tight">Masuk</h1>
    <p class="mt-2 text-sm text-muted">Masuk untuk memantau barang dan stok inventory.</p>
    <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-2 block font-medium">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                @if ($errors->has('email')) aria-describedby="email-error" @endif
                class="w-full rounded-lg border border-slate-300 px-3 py-3">
            @error('email')<p id="email-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-2 block font-medium">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                @if ($errors->has('password')) aria-describedby="password-error" @endif
                class="w-full rounded-lg border border-slate-300 px-3 py-3">
            @error('password')<p id="password-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="min-h-11 w-full rounded-lg bg-brand px-4 py-3 font-semibold text-white hover:bg-blue-700">Masuk</button>
    </form>
@endsection
```

Di Fortify provider view callback (Task 4 juga menyentuh file ini), ubah hanya login callback menjadi `Fortify::loginView(fn () => view('pages.auth.login'));` agar memakai view inheritance biasa, bukan alias `pages::` Livewire.
- [ ] **3.6 Buat app layout:**

```blade
<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')</head>
<body>
    @php
        $currentUser = auth()->user();
        $currentRole = Illuminate\Support\Facades\DB::table('roles')->where('id', $currentUser->role_id)->value('name');
    @endphp
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-white focus:p-3">Lewati ke konten</a>
    <aside class="fixed inset-y-0 left-0 hidden w-[244px] flex-col bg-navy text-white md:flex" aria-label="Sidebar desktop">
        @include('partials.sidebar')
    </aside>
    <dialog id="mobile-sidebar" aria-label="Navigasi inventory" class="fixed inset-y-0 left-0 m-0 h-dvh max-h-none w-[min(85vw,300px)] max-w-none border-0 bg-navy p-0 text-white backdrop:bg-slate-950/60">
        <div class="flex min-h-full flex-col">
            <button type="button" data-close-sidebar class="m-3 min-h-11 self-end rounded-lg border border-white/30 px-3">Tutup menu</button>
            @include('partials.sidebar')
        </div>
    </dialog>
    <div class="min-h-dvh min-w-0 md:ml-[244px]">
        @include('partials.header')
        <main id="main-content" tabindex="-1" class="mx-auto max-w-[1550px] p-4 sm:p-7 xl:px-[42px] xl:py-8">
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
</body>
</html>
```

Native dialog memberi fokus modal, Escape, dan inert background tanpa dependency/focus-trap kustom. Mobile breakpoint 768px dipilih agar konsisten `md:`; dekat referensi 750px dan harus diverifikasi pada 768px.
- [ ] **3.7 Isi header:**

```blade
<header class="flex min-h-16 items-center justify-between gap-3 border-b border-line bg-white px-4 sm:px-7 md:min-h-[82px] xl:px-[42px]">
    <div class="flex min-w-0 items-center gap-3">
        <button id="menu-toggle" type="button" aria-controls="mobile-sidebar" aria-expanded="false" aria-haspopup="dialog" class="min-h-11 rounded-lg border border-line px-3 md:hidden">Menu</button>
        <p class="truncate text-xs text-muted">Halaman / <span class="font-semibold text-ink">@yield('title', 'Dashboard')</span></p>
    </div>
    <div class="flex min-w-0 items-center gap-3">
        <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-blue-50 font-semibold text-brand">{{ $currentUser->initials() }}</span>
        <div class="hidden min-w-0 sm:block">
            <p class="max-w-44 truncate text-xs font-semibold">{{ $currentUser->name }}</p>
            <p class="text-xs text-muted">{{ $currentRole }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="min-h-11 rounded-lg border border-line px-3 text-xs font-semibold hover:border-red-200 hover:text-red-700">Keluar</button>
        </form>
    </div>
</header>
```

Profil sidebar tetap memperlihatkan nama/role di ponsel; header sempit boleh hanya inisial.
- [ ] **3.8 Isi sidebar:**

```blade
<div class="px-6 py-7">
    <p class="text-xl font-bold tracking-tight">Inventra<span class="text-indigo-300">.</span></p>
    <p class="mt-1 text-[10px] font-semibold tracking-widest text-slate-300 uppercase">Inventory System</p>
</div>
<nav aria-label="Menu utama" class="space-y-1 px-3">
    <p class="px-3 pb-2 text-[10px] font-bold tracking-widest text-slate-300 uppercase">Menu Utama</p>
    @can('dashboard.view')
        <a href="{{ route('dashboard') }}" aria-current="page" class="block rounded-lg border-l-[3px] border-indigo-300 bg-[#334b82] px-3 py-3 font-semibold">Dashboard</a>
    @endcan
    @foreach (['products.view' => 'Barang', 'categories.view' => 'Kategori', 'suppliers.view' => 'Supplier'] as $permission => $label)
        @can($permission)
            <div class="flex items-center justify-between gap-2 rounded-lg px-3 py-3 text-slate-200"><span>{{ $label }}</span><small class="text-[10px] text-slate-300">Segera tersedia</small></div>
        @endcan
    @endforeach
</nav>
@canany(['users.view', 'roles.view'])
    <nav aria-label="Administrasi" class="mt-7 space-y-1 px-3">
        <p class="px-3 pb-2 text-[10px] font-bold tracking-widest text-slate-300 uppercase">Administrasi</p>
        @foreach (['users.view' => 'Pengguna', 'roles.view' => 'Role & Permission'] as $permission => $label)
            @can($permission)
                <div class="flex items-center justify-between gap-2 rounded-lg px-3 py-3 text-slate-200"><span>{{ $label }}</span><small class="text-[10px] text-slate-300">Segera tersedia</small></div>
            @endcan
        @endforeach
    </nav>
@endcanany
<div class="mt-auto p-3">
    <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/5 p-3">
        <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-lg bg-indigo-100 font-bold text-indigo-700">{{ $currentUser->initials() }}</span>
        <div class="min-w-0"><p class="truncate text-xs font-semibold">{{ $currentUser->name }}</p><p class="text-xs text-slate-300">{{ $currentRole }}</p></div>
    </div>
</div>
```

Tambahkan SVG inline dekoratif dari simbol `i-box`, `i-grid`, `i-tag`, `i-truck`, `i-users`, `i-settings` pada referensi untuk logo/menu saat polish Task 6; SVG `aria-hidden="true"`, `fill="none"`, `stroke="currentColor"`, ukuran 19–23px. Salin path persis dari baris simbol referensi, bukan dependency ikon. Label menu tetap teks.
- [ ] **3.9 GREEN login rendering**, lalu `npm run build`. Dashboard masih memakai view lama sampai Task 5; jangan mengklaim refactor selesai. Catat checkpoint.

## Task 4: Login/logout nyata dan penutupan route starter

**Files:** Fortify provider, `config/fortify.php`, `config/app.php`, `routes/web.php`, `lang/id/auth.php`, `lang/id/validation.php`, tests auth/password/settings/example.

**Interfaces:** consumes view Task 3, Fortify installed routes; produces GET/POST login existing, POST logout redirect login, `/` redirect sesuai session. Dashboard tetap dilindungi auth dan Gate; Task 5 mengganti handler view menjadi controller.

- [ ] **4.1 Perluas RED AuthenticationTest**: ubah expected logout dari home ke login; pertahankan tiga kasus login existing. Tambahkan:

```php
test('login rejects missing fields in Indonesian', function () {
    $this->post(route('login.store'), [])->assertSessionHasErrors([
        'email' => 'Email wajib diisi.', 'password' => 'Password wajib diisi.',
    ]);
    $this->assertGuest();
});

test('unknown email and wrong password share a generic error', function () {
    $user = App\Models\User::factory()->create();
    foreach ([$user->email, 'missing@inventory.test'] as $email) {
        $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect'])
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);
    }
    $this->assertGuest();
});

test('login rate limit rejects the sixth failed attempt', function () {
    $email = 'throttle@inventory.test';
    Illuminate\Support\Facades\RateLimiter::clear($email.'|127.0.0.1');
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect']);
    }

    $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Terlalu banyak percobaan masuk');
    $this->assertGuest();
    Illuminate\Support\Facades\RateLimiter::clear($email.'|127.0.0.1');
});

test('logout invalidates session data and dashboard becomes inaccessible', function () {
    $user = App\Models\User::factory()->create();
    $this->actingAs($user)->withSession(['private-marker' => 'old']);

    $this->post(route('logout'))->assertRedirect(route('login'))->assertSessionMissing('private-marker');

    $this->assertGuest();
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
```

Fortify browser throttling berupa validation redirect, bukan selalu HTTP 429; jangan memaksa assertion JSON. Tambahkan kasus email malformed yang ditolak dengan pesan kredensial umum:

```php
test('malformed login email is rejected without leaking account details', function () {
    $this->post(route('login.store'), ['email' => 'not-an-email', 'password' => 'incorrect'])
        ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);
    $this->assertGuest();
});
```

Run auth tests RED.
- [ ] **4.2 Fortify config**: `'features' => []`, `'home' => '/dashboard'`, `'views' => true`; tetap limiter login. Hapus import `Features` tidak dipakai. Provider `configureViews()` hanya login callback `view('pages.auth.login')`; hapus pemanggilan reset view/actions yang kini tidak terpakai dari method, tidak menghapus class action/file lama.
- [ ] **4.3 Fortify response contracts**: di `register()` bind dua anonymous response untuk redirect tepat dan return type eksplisit:

```php
$this->app->singleton(\Laravel\Fortify\Contracts\LoginResponse::class, fn () => new class implements \Laravel\Fortify\Contracts\LoginResponse {
    public function toResponse(mixed $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('dashboard');
    }
});
$this->app->singleton(\Laravel\Fortify\Contracts\LogoutResponse::class, fn () => new class implements \Laravel\Fortify\Contracts\LogoutResponse {
    public function toResponse(mixed $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('login');
    }
});
```

Parameter `$request` sengaja mengikuti signature interface `Responsable::toResponse($request)` yang tidak typed; jangan mempersempit menjadi Request (melanggar kontrak). Untuk mengikuti aturan type hint proyek tanpa mempersempit kontrak, pakai `mixed $request` pada kedua method; PHPDoc `@param \Illuminate\Http\Request $request` boleh. Tidak ada endpoint API/XHR dalam scope; kontrak ini sengaja browser-only. Login redirect tidak memulihkan intended URL settings yang sudah ditutup.
- [ ] **4.4 Locale dan pesan**: di `config/app.php` default locale menjadi `env('APP_LOCALE', 'id')`; saat eksekusi set `APP_LOCALE=id` pada environment lokal bila masih `en`, tanpa mencetak secret. Dalam tests auth `beforeEach(fn () => app()->setLocale('id'));` agar tidak tergantung env pengguna. Buat file locale berikut:

```php
<?php
// Path: lang/id/auth.php
return [
    'failed' => 'Email atau password tidak sesuai.',
    'password' => 'Password tidak sesuai.',
    'throttle' => 'Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik.',
];
```

```php
<?php
// Path: lang/id/validation.php
return [
    'required' => ':attribute wajib diisi.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'string' => ':attribute harus berupa teks.',
    'attributes' => ['email' => 'Email', 'password' => 'Password'],
];
```

Periksa `vendor/laravel/fortify/src/Http/Requests/LoginRequest.php` saat eksekusi. Fortify standar memvalidasi email login sebagai string; malformed string ditolak dengan pesan kredensial umum, sesuai test di atas. Tidak menambah request class hanya untuk pesan format login. Input required dan tipe array tetap divalidasi Fortify. `validation.email` tersedia tanpa klaim field login memakainya.
- [ ] **4.5 Ganti web routes** (saat Task 5 controller belum ada, pertahankan `Route::view` terproteksi):

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');
Route::view('/dashboard', 'dashboard')->middleware(['auth', 'can:dashboard.view'])->name('dashboard');
```

Tidak lagi `require settings.php`; file tetap ada. Hapus `verified` dari dashboard. Jangan mendaftarkan login/logout duplikat karena Fortify sudah mendaftarkannya.
- [ ] **4.6 Sesuaikan test dashboard existing** agar `$this->seed(InventoryAccessSeeder::class)` sebelum authenticated user; factory default Manager kini memiliki permission dari seed, bukan otomatis dari role name.
- [ ] **4.7 Test fitur nonaktif**: baca test PasswordReset/ProfileUpdate/Security/Example utuh sebelum edit. Pertahankan semua test, termasuk test langsung `Livewire::test(...)`, karena file lama tidak dihapus. Ubah hanya test HTTP tampilan profile/security yang sebelumnya memanggil route name menjadi literal `/settings/profile`, `/settings/security` dan expected 404; namai test sesuai route dinonaktifkan. `PasswordResetTest.php` sudah memakai `skipUnlessFortifyHas` pada beforeEach; biarkan file tersebut tetap utuh sebagai test fitur opsional starter. Tambahkan test non-gated berikut pada AuthenticationTest untuk membuktikan fitur MVP memang tertutup; jangan `skip()` kasus baru:

```php
test('self service registration and password reset are unavailable', function () {
    foreach (['/register', '/forgot-password', '/reset-password/example-token'] as $path) {
        $this->get($path)->assertNotFound();
    }
    $this->post('/register', [])->assertNotFound();
    $this->post('/forgot-password', ['email' => 'someone@inventory.test'])->assertNotFound();
    $this->post('/reset-password', [])->assertNotFound();
});
```

Contoh kode assertion penutupan settings, tempatkan juga pada AuthenticationTest agar tidak tertutup guard fitur optional:

```php
test('starter settings are not reachable in inventory', function () {
    $this->actingAs(App\Models\User::factory()->create());
    foreach (['/settings', '/settings/profile', '/settings/security', '/settings/appearance'] as $path) {
        $this->get($path)->assertNotFound();
    }
});
```

Test `ExampleTest.php` yang mengharapkan home 200 diubah menjadi redirect login, karena landing page sengaja diganti. Jika test langsung Livewire gagal setelah CSS/layout diganti, catat sebagai kompatibilitas legacy; jangan hapus kasus atau menyatakan full suite lulus. Perbaikan test di luar route assertion perlu persetujuan bila mengubah perilaku modul di luar scope.
- [ ] **4.8 GREEN** auth dan test HTTP terdampak. `php artisan route:list --path=login`, `--path=logout`, `--path=settings`; pastikan route login/logout milik Fortify, settings kosong. Checkpoint memory dan Pint.

## Task 5: Dashboard database dan test batas stok

**Files:** `DashboardController.php`, `routes/web.php`, `dashboard.blade.php`, `tests/Feature/DashboardTest.php`.

**Interfaces:** controller `__invoke(): Illuminate\Contracts\View\View`; view variables integer `totalProducts`, `totalCategories`, `totalSuppliers`, `lowStockCount`, `safeStockCount`, `thinStockCount`, `emptyStockCount`, Collection<stdClass> `attentionProducts`. Uses app layout Task 3.

- [ ] **5.1 Buat controller:** `php artisan make:controller DashboardController --invokable --no-interaction`. Tambahkan tests RED berikut ke file dashboard existing; imports `DB`, `InventoryAccessSeeder`.

```php
test('dashboard counts records and separates empty thin and safe stock', function () {
    $this->seed(Database\Seeders\InventoryAccessSeeder::class);
    $user = App\Models\User::factory()->create();
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    DB::table('suppliers')->insert(['name' => 'Supplier']);
    foreach ([['A', 0, 0], ['B', 5, 5], ['C', 100, 5]] as [$sku, $stock, $minimum]) {
        DB::table('products')->insert([
            'sku' => $sku, 'name' => 'Barang '.$sku, 'category_id' => $category,
            'price' => 0, 'stock' => $stock, 'minimum_stock' => $minimum,
        ]);
    }

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()->assertViewHasAll([
        'totalProducts' => 3, 'totalCategories' => 1, 'totalSuppliers' => 1,
        'lowStockCount' => 2, 'safeStockCount' => 1, 'thinStockCount' => 1, 'emptyStockCount' => 1,
    ])->assertSeeText('Habis')->assertSeeText('Menipis');
});

test('attention table returns five rows in stable stock then sku order', function () {
    $this->seed(Database\Seeders\InventoryAccessSeeder::class);
    $category = DB::table('categories')->insertGetId(['name' => 'ATK']);
    foreach (['G', 'F', 'E', 'D', 'C', 'B', 'A'] as $sku) {
        DB::table('products')->insert([
            'sku' => $sku, 'name' => 'Barang '.$sku, 'category_id' => $category,
            'price' => 0, 'stock' => $sku === 'G' ? 0 : 2, 'minimum_stock' => 5,
        ]);
    }

    $this->actingAs(App\Models\User::factory()->create())->get(route('dashboard'))
        ->assertOk()->assertViewHas('attentionProducts', fn ($rows): bool => $rows->pluck('sku')->all() === ['G', 'A', 'B', 'C', 'D']);
});

test('empty inventory renders zero counts without invalid progress values', function () {
    $this->seed(Database\Seeders\InventoryAccessSeeder::class);

    $this->actingAs(App\Models\User::factory()->create())->get(route('dashboard'))
        ->assertOk()->assertViewHasAll([
            'totalProducts' => 0, 'totalCategories' => 0, 'totalSuppliers' => 0,
            'lowStockCount' => 0, 'safeStockCount' => 0, 'thinStockCount' => 0, 'emptyStockCount' => 0,
        ])->assertSeeText('Belum ada barang yang perlu perhatian.')
        ->assertDontSee('NaN')->assertDontSee('INF');
});

test('dashboard denies missing permission even when user knows URL', function () {
    $this->seed(Database\Seeders\InventoryAccessSeeder::class);
    $user = App\Models\User::factory()->create();
    $permission = DB::table('permissions')->where('key', 'dashboard.view')->value('id');
    DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission_id', $permission)->delete();

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});
```

Run dashboard file RED; expected missing view data, bukan undefined table.
- [ ] **5.2 Isi controller**:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $totalProducts = DB::table('products')->count();
        $totalCategories = DB::table('categories')->count();
        $totalSuppliers = DB::table('suppliers')->count();
        $emptyStockCount = DB::table('products')->where('stock', 0)->count();
        $thinStockCount = DB::table('products')->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock')->count();
        $lowStockCount = $thinStockCount + $emptyStockCount;
        $safeStockCount = $totalProducts - $lowStockCount;
        $attentionProducts = DB::table('products')->select('sku', 'name', 'stock', 'minimum_stock')
            ->whereColumn('stock', '<=', 'minimum_stock')->orderBy('stock')->orderBy('sku')->limit(5)->get();

        return view('dashboard', compact(
            'totalProducts', 'totalCategories', 'totalSuppliers', 'lowStockCount',
            'safeStockCount', 'thinStockCount', 'emptyStockCount', 'attentionProducts',
        ));
    }
}
```

Query sederhana cukup untuk MVP; tidak memakai aggregate raw kompleks atau cache. Stok unsigned menjamin semua nol masuk aturan minimum. Jika snapshot lintas query perlu konsisten untuk sistem transaksi sibuk, baru evaluasi snapshot transaction di tahap berikut; tidak dibutuhkan satu gudang tugas UAS.
- [ ] **5.3 Ganti route view** menjadi `Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'can:dashboard.view'])->name('dashboard');` serta import controller.
- [ ] **5.4 Isi dashboard template**:

```blade
@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="mb-2 text-[11px] font-bold tracking-widest text-muted uppercase">Sistem Informasi Inventory</p>
            <h1 class="text-[28px] font-bold tracking-tight">Dashboard</h1>
            <p class="mt-1 text-[13px] text-muted">Pantau kondisi barang dan stok inventory secara ringkas.</p>
        </div>
        <p class="hidden rounded-lg border border-line bg-white px-3 py-2 text-xs text-muted sm:block">{{ now()->locale('id')->translatedFormat('d F Y') }}</p>
    </div>
    <div class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4 xl:gap-[18px]">
        @foreach ([
            ['Total Barang', $totalProducts, 'item terdaftar', 'bg-blue-50 text-blue-700'],
            ['Total Kategori', $totalCategories, 'kategori aktif', 'bg-purple-50 text-purple-700'],
            ['Total Supplier', $totalSuppliers, 'supplier terdaftar', 'bg-emerald-50 text-emerald-700'],
            ['Stok Menipis', $lowStockCount, 'perlu diperhatikan', 'bg-amber-50 text-amber-700'],
        ] as [$label, $count, $hint, $tone])
            <section class="min-h-[141px] rounded-[13px] border border-line bg-white p-4 shadow-panel xl:p-5" aria-label="{{ $label }}">
                <div class="flex items-center justify-between gap-2"><h2 class="text-xs font-semibold text-muted">{{ $label }}</h2><span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tone }}">▦</span></div>
                <p class="mt-4 flex flex-wrap items-baseline gap-2"><strong class="text-[29px] leading-none tracking-tight">{{ number_format($count, 0, ',', '.') }}</strong><small class="text-[11px] text-muted">{{ $hint }}</small></p>
            </section>
        @endforeach
    </div>
    <div class="grid min-w-0 gap-[18px] xl:grid-cols-[minmax(0,1fr)_285px]">
        <section class="min-w-0 rounded-[13px] border border-line bg-white shadow-panel" aria-labelledby="attention-title">
            <div class="flex flex-wrap items-center justify-between gap-3 p-5">
                <div><h2 id="attention-title" class="text-[15px] font-bold">Stok Perlu Perhatian</h2><p class="mt-1 text-xs text-muted">Barang dengan stok mencapai atau di bawah batas minimum</p></div>
                @can('products.view')
                    @if (Illuminate\Support\Facades\Route::has('products.index'))
                        <a href="{{ route('products.index') }}" class="text-xs font-semibold text-brand">Lihat Semua Barang</a>
                    @else
                        <span class="text-xs text-muted">Daftar barang segera tersedia</span>
                    @endif
                @endcan
            </div>
            <div class="overflow-x-auto" role="region" aria-label="Tabel stok perlu perhatian" tabindex="0">
                <table class="w-full border-collapse whitespace-nowrap text-left text-xs">
                    <caption class="sr-only">Maksimal lima barang dengan stok mencapai atau di bawah minimum</caption>
                    <thead class="bg-slate-50 text-[10px] tracking-wide text-muted uppercase"><tr>
                        @foreach (['SKU', 'Nama Barang', 'Stok', 'Minimum', 'Status'] as $column)<th scope="col" class="px-5 py-4">{{ $column }}</th>@endforeach
                    </tr></thead>
                    <tbody>
                        @forelse ($attentionProducts as $product)
                            <tr class="border-t border-line">
                                <td class="px-5 py-4 font-semibold text-muted">{{ $product->sku }}</td>
                                <td class="px-5 py-4 font-semibold">{{ $product->name }}</td>
                                <td class="px-5 py-4">{{ $product->stock }}</td><td class="px-5 py-4">{{ $product->minimum_stock }}</td>
                                <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $product->stock === 0 || $product->stock === '0' ? 'bg-rose-50 text-rose-700' : 'bg-orange-50 text-orange-800' }}">{{ (int) $product->stock === 0 ? 'Habis' : 'Menipis' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-muted">Belum ada barang yang perlu perhatian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <aside class="rounded-[13px] border border-line bg-white p-5 shadow-panel" aria-labelledby="stock-summary-title">
            <h2 id="stock-summary-title" class="text-[15px] font-bold">Ringkasan Stok</h2>
            <p class="mt-1 text-xs text-muted">Distribusi kondisi barang</p>
            @foreach ([['Stok Aman', $safeStockCount, 'bg-emerald-500'], ['Stok Menipis', $thinStockCount, 'bg-amber-500'], ['Stok Habis', $emptyStockCount, 'bg-rose-500']] as [$label, $count, $color])
                @php($percentage = $totalProducts > 0 ? round($count / $totalProducts * 100, 2) : 0)
                <div class="mt-6">
                    <div class="mb-2 flex justify-between gap-2 text-xs"><span class="text-muted">{{ $label }}</span><strong>{{ $count }} barang</strong></div>
                    <div role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}" aria-valuetext="{{ $count }} dari {{ $totalProducts }} barang" class="h-[7px] overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $color }}" style="width: {{ $percentage }}%"></div></div>
                </div>
            @endforeach
            <p class="mt-7 rounded-lg bg-blue-50 p-3 text-xs leading-relaxed text-blue-900">Stok menipis mencakup barang yang mencapai batas minimum. Stok habis ditampilkan terpisah pada ringkasan ini.</p>
        </aside>
    </div>
    <p class="mt-6 text-center text-xs text-muted">Inventra • Sistem Informasi Inventory</p>
@endsection
```

Ganti glyph `▦` dengan SVG masing-masing kartu dari referensi di Task 6; ini instruksi polish eksplisit, bukan hasil final yang boleh memakai placeholder. Tidak gunakan teks `DATA CONTOH` pada aplikasi.
- [ ] **5.5 Tambah escaping test**: pada test stok batas ubah nama salah satu produk menjadi `<script>alert(1)</script>` dan user menjadi `<img src=x onerror=alert(1)>`; assertion `assertSee(e($name), false)` dan `assertDontSee($name, false)` masing-masing. Gunakan test tersendiri agar label fixture test perhitungan tetap jelas. Header dan sidebar harus tetap `{{ }}`.
- [ ] **5.6 GREEN** dashboard file, lalu semua test Task 1–5. Checkpoint dan Pint. Jangan menambah query filter melalui input atau frontend search pada tahap ini.

## Task 6: Sidebar native dialog, fidelity visual, dan audit UI aktif

**Files:** `resources/js/app.js`, sidebar/header/dashboard templates, `tests/Feature/InventoryNavigationTest.php`.

**Interfaces:** DOM `#menu-toggle`, `#mobile-sidebar`, `[data-close-sidebar]`; dialog closed by default. Satu partial nav dipakai dua tempat, tanpa ID berulang. Desktop breakpoint `matchMedia('(min-width: 768px)')` harus sama `md:`.

- [ ] **6.1 Tambah navigation tests** (buat via `php artisan make:test --pest InventoryNavigationTest --no-interaction`):

```php
<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

test('manager sees inventory menus but no administration menus', function () {
    $this->seed(InventoryAccessSeeder::class);
    $user = User::factory()->create(['name' => 'Manajer Gudang']);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSeeText('Manajer Gudang')->assertSeeText('Manager')
        ->assertSeeText('Kategori')->assertSeeText('Supplier')->assertSeeText('Segera tersedia')
        ->assertDontSee('aria-label="Administrasi"', false)->assertDontSeeText('Role & Permission');
});

test('admin sees administration and revocation affects the next request', function () {
    $this->seed(InventoryAccessSeeder::class);
    $roleId = DB::table('roles')->where('name', 'Admin')->value('id');
    $user = User::factory()->create(['role_id' => $roleId]);
    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('aria-label="Administrasi"', false);
    DB::table('role_permissions')->where('role_id', $roleId)->whereIn('permission_id',
        DB::table('permissions')->whereIn('key', ['users.view', 'roles.view'])->select('id')
    )->delete();

    $this->get(route('dashboard'))->assertOk()->assertDontSee('aria-label="Administrasi"', false);
});

test('active pages have no Flux or Blade component tags and no fake links', function () {
    $this->get(route('login'))->assertOk()->assertDontSee('<flux:', false)->assertDontSee('<x-', false);
    $this->seed(InventoryAccessSeeder::class);

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
        ->assertDontSee('<flux:', false)->assertDontSee('<x-', false)
        ->assertDontSee('href="#"', false)->assertDontSee('wire:navigate', false)
        ->assertDontSeeText('UI PREVIEW')->assertDontSeeText('DATA CONTOH');
});
```

Markup assertions bukan bukti source bebas component karena component bisa compile menjadi HTML biasa; tetap audit source Step 6.4. Tambah dataset semua tiga role untuk auth user dashboard `assertOk()`; tambah satu test products.view dicabut tetapi dashboard.view tetap ada, assert keterangan daftar barang tidak tampil.
- [ ] **6.2 Isi JavaScript**:

```js
const trigger = document.getElementById('menu-toggle');
const dialog = document.getElementById('mobile-sidebar');

if (trigger && dialog instanceof HTMLDialogElement) {
    const desktop = window.matchMedia('(min-width: 768px)');
    const close = () => {
        if (dialog.open) dialog.close();
    };
    trigger.addEventListener('click', () => {
        if (desktop.matches || dialog.open) return;
        dialog.showModal();
        trigger.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    });
    dialog.querySelector('[data-close-sidebar]').addEventListener('click', close);
    dialog.addEventListener('click', (event) => {
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) close();
    });
    dialog.addEventListener('close', () => {
        trigger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        if (!desktop.matches) trigger.focus();
    });
    desktop.addEventListener('change', () => {
        if (desktop.matches && dialog.open) {
            close();
            document.getElementById('main-content').focus();
        }
    });
}
```

Native `cancel` event Escape otomatis menutup lalu memicu close. Native dialog menangani fokus modal dan inert background; jangan menambah focus trap manual. Tidak memakai transisi sehingga reduced motion otomatis aman. Jika JS gagal, login/logout tetap berfungsi; sidebar mobile memerlukan JS seperti kebutuhan tombol menu.
- [ ] **6.3 Polish ikon tanpa library.** Tambahkan array `$icons` SVG path lokal pada dashboard untuk empat ikon (`i-box`, `i-tag`, `i-truck`, `i-alert`) atau tulis SVG inline pada empat cabang berdasarkan `$loop->index`. Salin path dari referensi, jangan raw SVG dari DB. Gunakan contoh konkret untuk ikon box:

```blade
<svg aria-hidden="true" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 7 9-4 9 4-9 4-9-4Zm0 0v10l9 4 9-4V7M12 11v10"/></svg>
```

Untuk menghindari abstraksi ikon dan raw HTML, gunakan inline SVG dengan `@switch($loop->index)` di kartu: case 0 path box di atas; case 1 `<path d="M20 13 12 21 3 12V3h9l8 8c1 1 1 2 0 2Z"/><circle cx="7.5" cy="7.5" r="1"/>`; case 2 `<path d="M3 6h12v11H3zM15 10h4l3 4v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>`; case 3 `<path d="M12 3 2 21h20L12 3Z"/><path d="M12 9v5m0 3v.1"/>`. Seluruh case memakai wrapper SVG atribut contoh. Untuk sidebar/dashboard brand gunakan box, untuk dashboard link grid dari referensi. Jangan menaruh ikon pada teks `Segera tersedia` atau mengurangi label aksesibel.
- [ ] **6.4 Audit dependency chain aktif**: telusuri dua layout, empat partial, login, dashboard, CSS/JS. Cari:

```bash
rg -n '<flux:|<x-|@component|@flux|@livewire|wire:navigate|flux/dist|data-flux' resources/views/layouts/auth.blade.php resources/views/layouts/app.blade.php resources/views/partials/head.blade.php resources/views/partials/header.blade.php resources/views/partials/sidebar.blade.php resources/views/partials/alerts.blade.php resources/views/pages/auth/login.blade.php resources/views/dashboard.blade.php resources/css/app.css resources/js/app.js
```

Expected tidak ada match (exit 1 normal). File starter lain masih dapat berisi Flux tetapi tidak dipanggil route aktif; jangan mengklaim seluruh folder bebas Flux. Jangan menghapus `resources/views/components`, `resources/views/flux`, settings views, atau composer packages pada task ini. Route settings harus tetap 404. Hapus directive appearance/font starter dari head aktif dengan mengganti head, bukan menambahkan head lama melalui include.
- [ ] **6.5 Run test navigation, build, dan kompilasi Blade**: `php artisan test --compact tests/Feature/InventoryNavigationTest.php`, `npm run build`, `php artisan view:cache`. Jika view:cache memindai legacy views dan gagal, catat path/error, jangan menghapusnya; perbaiki hanya referensi aktif atau minta keputusan pengguna tentang arsip legacy. `php artisan view:clear` setelah pemeriksaan agar cache lokal tidak membingungkan. Checkpoint memory.

## Task 7: Integrasi MySQL, pemeriksaan browser, dan handoff

**Files:** test yang gagal relevan, `docs/memory.md`; jangan membuat script verifikasi baru atau dokumentasi tambahan tanpa kebutuhan.

**Interfaces:** consumes seluruh task; produces hasil validasi faktual, akun demo lokal siap digunakan jika seed sukses, daftar sisa pekerjaan. Tidak deployment.

- [ ] **7.1 Uji automated final**:

```bash
php artisan test --compact tests/Feature/InventoryAccessTest.php tests/Feature/InventoryDemoSeederTest.php tests/Feature/Auth/AuthenticationTest.php tests/Feature/DashboardTest.php tests/Feature/InventoryNavigationTest.php
php artisan test --compact
npm run build
php artisan view:cache
php artisan view:clear
```

Jalankan Pint sebelum rerun test terakhir jika PHP berubah. Karena folder tidak punya Git, catat explicit path formatter; jangan berharap `--dirty` menemukan file baru. Jalankan `composer types:check` untuk PHPStan existing; perbaiki error perubahan ini, pisahkan error baseline. Jangan mengubah konfigurasi static analysis agar lolos. Full suite merah berarti catat partial, bukan completed.
- [ ] **7.2 Periksa route**: `php artisan route:list --except-vendor`, `php artisan route:list --path=login`, `php artisan route:list --path=logout`; pastikan home, login, logout, dashboard benar. POST logout saja; coba GET `/logout` harus 405, bukan logout. `/register`, `/forgot-password`, `/settings/profile` harus 404. Tambah assertion GET logout tetap authenticated pada AuthenticationTest, run ulang.
- [ ] **7.3 Migration aplikasi MySQL**: pastikan backup bila DB ternyata sudah berisi data, konfirmasi schema ulang via Boost, lalu `php artisan migrate --no-interaction` dan `php artisan db:seed --class=InventoryAccessSeeder --no-interaction`. Tidak `fresh`, `refresh`, rollback massal, SQL import, atau seed produksi otomatis. Jika migrasi DDL MySQL gagal setengah jalan, berhenti dan laporkan tabel/kolom yang sudah dibuat; jangan rerun dengan drop table otomatis.
- [ ] **7.4 Demo lokal**: pengguna mengisi `INVENTORY_DEMO_PASSWORD` sendiri pada environment lokal, minimal 12 karakter. Pastikan `APP_ENV=local`, `APP_LOCALE=id`, DB/session/cache siap. `php artisan config:clear`, lalu `php artisan db:seed --class=InventoryDemoSeeder --no-interaction`. Jangan mencetak password ke tool output. Query read-only hitung 3 role, 19 permissions, 5 kategori, 5 supplier, 15 produk jika DB awal kosong. Akun `admin@inventory.test`, `staff@inventory.test`, `manager@inventory.test`; gunakan secret lokal untuk login, jangan masukkan ke memory.
- [ ] **7.5 Browser asli/manual**: gunakan server development yang sudah aktif; jika belum ada, jalankan `composer run dev` atau perintah server yang pengguna pakai. Resolusi URL melalui Boost `get-absolute-url` sebelum berbagi link. Jangan menambah dependency browser test. Jika tidak ada akses browser, minta pengguna melakukan checklist ini dan status tetap `partial` untuk visual.

| Skenario | Hasil wajib |
|---|---|
| Tamu membuka dashboard | Ke login, tanpa tampilan internal bocor |
| Login salah/kosong | Error Indonesia, email dipertahankan, password tidak tampil kembali |
| Login benar tiga role | Dashboard terbuka, nama/role akun sesuai |
| Admin vs Staff/Manager | Admin punya grup Administrasi; lainnya tidak sesuai default matrix |
| Logout | Kembali login; refresh dashboard meminta login |
| 1440px | Sidebar 244px; empat kartu; tabel + panel kanan; header tidak tumpang tindih |
| 768px | Sidebar desktop, dua kartu per baris; panel ringkasan turun; tabel scroll lokal |
| 375px | Menu membuka dialog, kartu dua kolom tetap terbaca, logout terlihat, tanpa horizontal overflow halaman |
| Keyboard mobile | Fokus masuk dialog, Tab tidak ke background, Escape menutup, fokus kembali ke Menu |
| Resize saat dialog terbuka | Dialog menutup pada 768px+, scroll pulih, fokus di konten, tidak ada backdrop tersisa |
| Nama panjang/zoom 200% | Nama terpotong visual tanpa merusak layout; teks/aksi tetap dapat diakses |
| Reduced motion | Tidak ada animasi wajib atau transisi menyulitkan |
| Tabel kosong | Pesan kosong dan angka nol; tidak NaN/INF |
| Banding referensi | Navy, aksen biru, whitespace, radius, hierarki, ikon, dan ukuran mendekati HTML referensi |
| DevTools | Tidak error JS, request aset 404, script Flux/Livewire dari layout aktif, atau font eksternal |

Jangan mengosongkan DB aplikasi untuk cek empty state. Gunakan test otomatis empty-state; browser empty-state hanya DB disposable yang disetujui. Periksa browser logs via Boost bila ada error baru.
- [ ] **7.6 Self-review kode**: tidak ada hardcode angka dashboard, password demo publik, auth paralel, role bypass Admin, raw output input, tautan palsu, library tambahan, Blade component, atau Flux pada dependency chain aktif. Tujuh tabel sesuai SQL dengan technical columns starter tetap diperbolehkan. Jangan menyatakan RBAC editor sudah dibuat.
- [ ] **7.7 Handoff akhir**: memory mencatat file aktual, tests/build/type-check/visual yang benar dijalankan, hasil, known failures, task partial/completed, dan next action. Jika Git tersedia dan pengguna mengizinkan commit, gunakan commit kecil per task; selain itu checkpoint saja. Tidak commit secret.

## Self-review plan dan coverage spec

| Spec | Task |
|---|---|
| §1–3 tujuan, batas, arsitektur minimum | Global Constraints + seluruh task |
| §4 struktur view | Task 3 |
| §5 auth/session/routes | Task 4, 7 |
| §6 login visual | Task 3, 7 |
| §7 dashboard dan menu belum tersedia | Task 3, 5, 6 |
| §8 statistik/batas/zero-state | Task 5 |
| §9 schema/backfill/seeder idempotent | Task 1, 2, 7 |
| §10 dialog/responsif/accessibility | Task 3, 6, 7 |
| §11 validasi | Tests tiap task + Task 7 |
| §12 selesai tahap/handoff | Task 7 |
| §13 kondisi repository | Baseline dan checkpoint memory |

Keputusan sengaja sederhana: Query Builder tanpa enam model/factory tambahan; native dialog tanpa focus-trap library; system font tanpa download; Gate `can:` menggantikan middleware permission kustom dengan hasil otorisasi setara. Tidak ada task CRUD/permission editor karena di luar scope disetujui.

## Pilihan eksekusi

1. **Subagent-Driven:** pengguna mengizinkan delegasi; satu task per agent, review hasil dan test di antara task, main agent satu-satunya penulis memory.
2. **Inline Execution:** jalankan berurutan pada sesi ini memakai `executing-plans`; berhenti pada checkpoint bila ada blocker atau perubahan scope.

Plan siap untuk dipilih, bukan sudah diimplementasikan.
