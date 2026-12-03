# Cleanup Unused Starter Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Subagent hanya jika dipilih pengguna.

**Goal:** Membersihkan sisa starter Livewire/Flux tanpa mengubah fitur inventory, keamanan, data, atau tampilan aktif.

**Architecture:** Pertahankan controller + Query Builder + Form Request, Fortify login/logout, dan Blade inheritance/partial yang aktif. Hapus hanya file dengan seluruh pemanggil sudah ditelusuri; test legacy diselaraskan dengan kontrak settings nonaktif sebelum komponennya dihapus. Pencopotan paket menjadi tahap opsional dengan persetujuan khusus.

**Tech Stack:** PHP 8.5; Laravel 13.43.0; Fortify 1.43.0; Livewire 4.4.8; Flux 2.22.0; Blaze 1.0.21; Pest 5.3.7; Tailwind 4; Vite Plus; SweetAlert2.

**Spec:** Permintaan pengguna pada 2026-11-21: audit `resources/views/` dan folder lain, buat plan dahulu, bersihkan file yang tidak termasuk proyek. Keputusan stack: `.ai/rules/frontend.md`; kontrak fitur: `docs/PRD.md`. Dokumen ini draft untuk review, bukan izin eksekusi.

## Global Constraints

- Stack disetujui: Laravel monolith, Blade template biasa, Tailwind CSS, MySQL.
- Pertahankan Fortify untuk autentikasi. Periksa permission di backend; penyembunyian menu saja bukan otorisasi.
- Jangan menghapus file, test, atau dependency tanpa persetujuan yang sesuai.
- Tidak mengubah MySQL, `.env`, migration, seeder, atau data pengguna.
- Jangan hapus `vendor/`, `node_modules/`, `storage/`, atau `bootstrap/cache/` secara manual.
- Jangan hapus dokumen, mockup, konfigurasi agent, CI, atau alat developer hanya karena bukan bagian runtime.
- Tidak menambah dependency, fitur settings, abstraksi, maupun pengganti Livewire.
- Direktori bukan Git repository saat audit. Jangan `git init`, commit, atau mengandalkan Git untuk rollback tanpa instruksi pengguna.
- Persetujuan plan harus menyebut cakupan perubahan test legacy dan pencopotan paket secara eksplisit.

---

## Hasil Audit dan Peta File

### Pertahankan: terhubung ke alur aktif

- Seluruh tujuh file `app/Http/Controllers/`: enam controller fitur dirujuk `routes/web.php`; `Controller.php` class induk.
- Seluruh lima `app/Http/Requests/`: validasi dan otorisasi CRUD/filter aktif; periksa pemanggil lagi saat eksekusi.
- `app/Models/User.php`, kedua provider, konfigurasi inventory/Fortify, factory, migration, dan seeder.
- `resources/views/layouts/app.blade.php` dan `layouts/auth.blade.php`. Jangan tertukar dengan subfolder layout starter.
- `resources/views/pages/auth/login.blade.php`, `dashboard.blade.php`, seluruh views categories/products/roles/suppliers/users.
- Partial aktif: `head`, `header`, `sidebar`, `alerts`, `list-toolbar`, `pagination`.
- `resources/css/app.css`, `resources/js/app.js`, Vite, Tailwind, SweetAlert2.
- Seluruh test fitur inventory/auth aktif. Assertion yang memastikan tidak ada markup Flux tetap berguna setelah paket dicopot.

### Manifest penghapusan source: 31 file, setelah gate test disetujui

26 views berikut adalah kumpulan starter; referensinya berada dalam kumpulan starter, bukan layout/page inventory aktif. Settings tetap dipanggil langsung oleh test legacy, sehingga belum aman dihapus sebelum Task 1.

```text
resources/views/welcome.blade.php
resources/views/components/app-logo.blade.php
resources/views/components/app-logo-icon.blade.php
resources/views/components/auth-header.blade.php
resources/views/components/auth-session-status.blade.php
resources/views/components/desktop-user-menu.blade.php
resources/views/components/placeholder-pattern.blade.php
resources/views/flux/icon/book-open-text.blade.php
resources/views/flux/icon/chevrons-up-down.blade.php
resources/views/flux/icon/folder-git-2.blade.php
resources/views/flux/icon/layout-grid.blade.php
resources/views/flux/navlist/group.blade.php
resources/views/layouts/app/header.blade.php
resources/views/layouts/app/sidebar.blade.php
resources/views/layouts/auth/card.blade.php
resources/views/layouts/auth/simple.blade.php
resources/views/layouts/auth/split.blade.php
resources/views/pages/auth/forgot-password.blade.php
resources/views/pages/auth/reset-password.blade.php
resources/views/pages/settings/layout.blade.php
resources/views/pages/settings/⚡appearance.blade.php
resources/views/pages/settings/⚡delete-user-form.blade.php
resources/views/pages/settings/⚡delete-user-modal.blade.php
resources/views/pages/settings/⚡profile.blade.php
resources/views/pages/settings/⚡security.blade.php
resources/views/partials/settings-heading.blade.php
app/Livewire/Actions/Logout.php
app/Actions/Fortify/ResetUserPassword.php
app/Concerns/ProfileValidationRules.php
app/Concerns/PasswordValidationRules.php
routes/settings.php
```

Alasan backend: `Logout` hanya dipakai komponen hapus akun legacy; dua trait hanya dipakai settings/reset action legacy. Fortify provider hanya mendaftarkan login view, `config/fortify.php` memiliki `features => []`, dan `bootstrap/app.php` tidak memuat `routes/settings.php`. Tidak ada controller fitur yang terbukti mati.

### Kandidat aset: empat file, verifikasi ulang sebelum penghapusan

```text
resources/fonts/inter-400.ttf
resources/fonts/inter-500.ttf
resources/fonts/inter-600.ttf
resources/fonts/inter-700.ttf
```

CSS aktif tidak memiliki `@font-face`; `partials/head.blade.php` memuat Google Fonts Inter. Hapus hanya jika pencarian ulang seluruh source/config/build input tidak menemukan pemanggil. Jangan mengubah strategi font dalam cleanup ini.

### File diubah, bukan dihapus

- `tests/Feature/Settings/ProfileUpdateTest.php`: ganti test aksi komponen yang sudah dipensiunkan dengan kontrak HTTP settings tetap nonaktif.
- `tests/Feature/Settings/SecurityTest.php`: kontrak HTTP security tetap nonaktif.
- `composer.json` dan `composer.lock`: hanya jika pencopotan tiga paket disetujui terpisah.
- `docs/memory.md`: status audit, persetujuan, hasil validasi, handoff.

## Task 1: Baseline, Backup, dan Penyelarasan Test Legacy

**Files:** Modify kedua test Settings di atas; baca `phpunit.xml`, `tests/Pest.php`, `tests/Feature/Auth/AuthenticationTest.php`, `tests/Feature/UsersTest.php`.

**Interfaces:** Consumes route login/logout dan kontrak `/settings/*` nonaktif; produces test HTTP tanpa import `Livewire`.

- [ ] **Step 1: Konfirmasi scope dan backup sebelum perubahan.** Minta izin eksplisit untuk mengganti test perilaku legacy dan menghapus manifest source. Tidak cukup menyimpulkan izin dari permintaan plan. Karena tidak ada Git, buat backup private di luar proyek; pastikan lokasi backup disetujui pengguna. Backup minimal mencakup semua file manifest, empat font, kedua test, `composer.json`, dan `composer.lock`; sertakan file konfigurasi yang akhirnya akan diubah. Jangan menyalin `.env` atau rahasia ke dokumen/percakapan.
- [ ] **Step 2: Rekam baseline.** Pastikan testing memakai SQLite `:memory:` dan `RefreshDatabase`, bukan MySQL lokal. Jalankan:

```bash
php artisan route:list --no-interaction
php artisan test --compact
npm run build
```

Expected: catat hasil aktual. Memory sebelumnya menyebut enam error `Route [profile.edit] not defined.`; itu riwayat, bukan hasil run baru. Stop jika ada kegagalan baru yang tidak terkait cleanup.

- [ ] **Step 3: Review coverage pengganti sebelum menghapus assertion legacy.** Kontrak update email/password dan self-delete inventory dilindungi test `UsersTest`/auth, bukan mengaktifkan settings kembali. Cocokkan test aktual untuk validasi email, password, permission dan proteksi self-delete. Jika coverage fitur aktif hilang, pertahankan assertion yang relevan lewat endpoint inventory yang nyata; jangan buang hanya agar suite lulus.
- [ ] **Step 4: Setelah izin, ubah isi `ProfileUpdateTest.php` menjadi:**

```php
<?php

use App\Models\User;

test('retired profile and appearance pages remain unavailable', function () {
    $this->actingAs(User::factory()->create());

    foreach (['/settings', '/settings/profile', '/settings/appearance'] as $path) {
        $this->get($path)->assertNotFound();
    }
});
```

Ubah isi `SecurityTest.php` menjadi:

```php
<?php

use App\Models\User;

test('retired security page remains unavailable', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/settings/security')->assertNotFound();
});
```

Ini penyesuaian kontrak produk yang disengaja, bukan perbaikan implementasi settings. Test HTTP di auth yang overlap tetap dipertahankan dalam scope cleanup ini.

- [ ] **Step 5: Jalankan test setelah setiap perubahan file.**

```bash
php artisan test --compact tests/Feature/Settings/ProfileUpdateTest.php
php artisan test --compact tests/Feature/Settings/SecurityTest.php
php artisan test --compact tests/Feature/Auth/AuthenticationTest.php tests/Feature/UsersTest.php
```

Expected: PASS; tidak ada import/pemanggilan Livewire dalam test Settings. Catat perubahan jumlah test sebagai akibat pensiun kontrak lama, bukan peningkatan coverage.

## Task 2: Hapus Source Starter dan Aset Mati

**Files:** Delete tepat 31 file manifest source; Delete empat font hanya setelah referensi nihil; tidak mengubah controller aktif.

**Interfaces:** Consumes Task 1 PASS; produces alur inventory Blade/Fortify sama tanpa source starter settings/Flux.

- [ ] **Step 1: Telusuri ulang referensi sebelum menghapus.** Periksa `app`, `routes`, `config`, `bootstrap/app.php`, `bootstrap/providers.php`, `resources`, `tests`, `vite.config.js`, `phpstan.neon`, dan `.github`. Cari nama view lengkap, tag komponen, namespace, route include, import, `@extends`, `@include`, `@livewire`, `wire:`, `@flux`, dan path font. Abaikan hasil generated di `storage`, `bootstrap/cache`, dependency, dan dokumen historis sebagai pemanggil runtime. Jika pemanggil di luar manifest masih ada, stop dan laporkan; jangan memperlebar penghapusan otomatis.
- [ ] **Step 2: Hapus 31 file manifest dengan patch per file.** Jangan gunakan recursive delete untuk folder induk. Jangan hapus `layouts/app.blade.php`, `layouts/auth.blade.php`, `partials/head.blade.php`, atau `pages/auth/login.blade.php`. Folder kosong boleh dibiarkan; tidak perlu kode untuk membersihkannya.
- [ ] **Step 3: Jika hasil pencarian font nihil, hapus empat font secara spesifik.** Jika masih dirujuk input build atau fitur aktif, pertahankan dan catat alasan.
- [ ] **Step 4: Jalankan regression dan kompilasi Blade.**

```bash
php artisan test --compact
npm run build
php artisan view:cache --no-interaction
php artisan view:clear --no-interaction
php artisan route:list --no-interaction
```

Expected: tidak ada missing view/class, build lulus, route fitur dan login/logout tetap tersedia, settings/reset/registration tetap nonaktif. Jumlah seluruh route masih dapat memuat route milik paket Livewire selama Task 3 belum dijalankan.

## Task 3: Opsional — Copot Paket Livewire, Flux, dan Blaze

**Files:** Modify `composer.json`, `composer.lock`; generated cache/autoload dikelola Composer/Artisan, bukan diedit manual.

**Interfaces:** Consumes Task 2 PASS dan persetujuan pencopotan dependency; produces aplikasi tanpa tiga direct dependency starter, Fortify tetap aktif.

- [ ] **Step 1: Minta persetujuan khusus.** Jika ditolak, lewati task ini dan laporkan paket masih terpasang; jangan klaim proyek sepenuhnya bebas Livewire.
- [ ] **Step 2: Periksa dependency dan referensi runtime terakhir.**

```bash
composer why livewire/livewire
composer why livewire/flux
composer why livewire/blaze
composer remove livewire/livewire livewire/flux livewire/blaze --dry-run --no-interaction
```

Expected: tidak ada dependency fitur aktif yang masih memerlukan paket; review seluruh perubahan lock hasil dry-run. Stop jika ada penghapusan/perubahan paket tidak terkait yang memerlukan persetujuan tambahan.

- [ ] **Step 3: Jika dry-run diterima, copot lewat Composer.**

```bash
php artisan view:clear --no-interaction
composer remove livewire/livewire livewire/flux livewire/blaze --no-interaction
php artisan package:discover --no-interaction
```

Jangan edit `vendor` atau cache provider secara manual. Jangan menjalankan `optimize:clear` tanpa kebutuhan: perintah itu juga bisa membersihkan cache aplikasi. Jangan copot Fortify, Chisel, Tinker, Sail, Boost, atau alat developer lain tanpa audit dan izin terpisah.

- [ ] **Step 4: Jalankan validasi paket dan runtime.**

```bash
composer validate --no-check-publish
php artisan test --compact
npm run build
php artisan view:cache --no-interaction
php artisan view:clear --no-interaction
php artisan route:list --no-interaction
```

Expected: tidak ada class/directive Livewire/Flux hilang dan tidak ada route paket Livewire. Fortify login/logout dan semua route inventory tetap aktif. Warning metadata Composer dicatat terpisah; jangan mengganti identitas proyek tanpa permintaan.

## Task 4: Acceptance dan Handoff

**Files:** Modify `docs/memory.md`; tidak membuat test framework atau script verifikasi baru.

**Interfaces:** Consumes task yang disetujui sudah PASS; produces daftar file aktual terhapus, paket aktual tersisa, hasil checks dan blocker.

- [ ] **Step 1: Format PHP yang berubah.** Jalankan perintah proyek:

```bash
vendor/bin/pint --dirty --format agent
```

Jika gagal karena bukan Git repository, gunakan fallback path eksplisit:

```bash
vendor/bin/pint tests/Feature/Settings/ProfileUpdateTest.php tests/Feature/Settings/SecurityTest.php --format agent
```

- [ ] **Step 2: Jalankan final full suite setelah formatting.**

```bash
php artisan test --compact
npm run build
php artisan view:cache --no-interaction
php artisan view:clear --no-interaction
```

Expected: PASS. Bila gagal, catat error aktual dan jangan tandai cleanup completed. Jangan menjalankan migration/seed sebagai solusi error test.

- [ ] **Step 3: Browser acceptance tanpa mutasi data lokal.** Periksa login/logout; dashboard; daftar dan form edit Barang/Kategori/Supplier/Pengguna/Role; search/filter/pagination; navigasi responsif; loading dan dialog konfirmasi dengan cancel. Pastikan tidak ada error console, asset/font hilang, atau menu settings muncul. Submit CRUD destruktif tidak diperlukan untuk cleanup; bila perlu tes manual mutasi, minta izin terpisah dan gunakan data yang disetujui.
- [ ] **Step 4: Update memory dan laporkan.** Rekam jumlah file aktual dihapus, alasan file dipertahankan, persetujuan test/paket, hasil suite/build/cache/browser, lokasi backup privat tanpa rahasia, dan blocker. Riwayat plan lama tetap disimpan, tidak disunting massal karena menyebut Livewire.

## Rollback

Jika ada regression, hentikan tahap berikutnya. Pulihkan hanya file yang diubah/dihapus task cleanup ini dari backup yang disetujui. Bila paket sudah dicopot, pulihkan pasangan `composer.json` + `composer.lock`, kemudian jalankan `composer install --no-interaction`, `php artisan view:clear --no-interaction`, dan `npm run build`. Jangan memulihkan atau menimpa pekerjaan lain yang dibuat setelah backup. Tidak ada rollback DB karena plan melarang mutasi DB.

## Self-Review

- Cakupan views, backend, route, font, test, dependency dan validasi dipetakan; enam controller fitur + class induk dipertahankan.
- Manifest source berisi 31 path pasti; aset tambahan empat path, bukan penghapusan folder luas.
- Task 1 wajib mendahului penghapusan settings; Task 3 opsional dan membutuhkan izin tersendiri.
- Tidak ada kode aplikasi, test, dependency, atau DB yang diubah saat penyusunan plan ini. Checks eksekusi di atas belum dijalankan sebagai validasi hasil cleanup.
