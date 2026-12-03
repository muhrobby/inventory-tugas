# SQL dan Laporan UAS Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyediakan SQL tujuh tabel sesuai implementasi dan satu laporan Markdown siap dipindahkan ke Word.

**Architecture:** Migrations dan skema MySQL aktual menjadi sumber kebenaran struktur, sedangkan `config/inventory.php` dan seeder menjadi sumber data akses default. SQL merupakan berkas import penilaian pada database kosong, bukan pengganti migrations deployment. Laporan memisahkan tabel bisnis dari tabel teknis dan fitur aktual dari hasil pengujian.

**Tech Stack:** Laravel 13.43.0, MySQL, SQL, Markdown/Mermaid, PHP CLI.

**Spec:** `docs/superpowers/specs/2026-11-21-uas-deployment-design.md`, khusus §2–4 dan §6.

## Global Constraints

- Memuat tepat tujuh tabel fitur: `roles`, `permissions`, `role_permissions`, `users`, `categories`, `suppliers`, `products`.
- `users` tetap masuk karena dipakai fitur Pengguna dan RBAC, meskipun berasal dari migration Laravel.
- Tidak memuat tabel teknis: `migrations`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
- Jangan menyertakan akun/password, hash pengguna lokal, data bisnis lokal, `DROP TABLE`, atau mematikan pemeriksaan FK untuk menutupi kesalahan.
- SQL untuk import mandiri pada database kosong khusus dokumentasi/penilaian.
- Tidak mengubah fitur aplikasi dan tidak menjalankan deployment atau menulis database server selama penyusunan dokumen/rencana.
- Tidak ada hapus massal; tidak menambahkan dependency atau mengubah migrations agar cocok dengan SQL.
- Folder bukan Git repository. Jangan menjalankan commit atau membuat repository. Catat checkpoint di memory; commit hanya bila pengguna kelak menyiapkan Git dan meminta integrasi.

---

## File map

| File | Tindakan / tanggung jawab |
|---|---|
| `docs/schema_inventory.sql` | Modify: skema/seed akses penilaian |
| `docs/laporan-uas.md` | Create: laporan lengkap dan slot screenshot |
| `docs/memory.md` | Modify: status/hasil validasi faktual |
| `database/migrations/*.php`, `config/inventory.php`, `database/seeders/InventoryAccessSeeder.php`, `routes/web.php`, `app/Http/Requests/*Request.php` | Read-only: acuan implementasi |

Tidak perlu test aplikasi baru untuk perubahan dokumentasi. Validasi SQL runtime menggunakan database MySQL disposable, bukan DB aktif; apabila belum tersedia, status SQL runtime tetap belum terverifikasi.

### Task 1: Selaraskan SQL dengan tujuh tabel aktual

**Files:** Modify `docs/schema_inventory.sql:1-114`; read migrations users/access/role/catalog, config inventory dan seeder akses.

**Interfaces:** Consumes metadata migrations/MySQL, daftar `permissions` dan `default_access` dari config. Produces SQL UTF-8 yang dapat diimport sekali ke database kosong, tanpa migration history atau akun.

- [x] **Step 1: Ambil baseline read-only.** Baca memory/rules terbaru, gunakan Boost `database-schema` summary lalu detail tujuh tabel. Gunakan `SHOW CREATE TABLE` melalui Boost `database-query` untuk tiap tabel dan periksa charset/collation melalui `information_schema.TABLES`. Tidak membaca baris users atau secret. Inspeksi seeder memastikan default 19/6/4 permission untuk Admin/Staff/Manager.

```sql
SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('roles','permissions','role_permissions','users','categories','suppliers','products')
ORDER BY TABLE_NAME;
```

- [x] **Step 2: Buktikan mismatch SQL lama.** Jalankan pemeriksaan tanpa mengubah DB:

```bash
python3 - <<'PY'
from pathlib import Path
s = Path('docs/schema_inventory.sql').read_text()
assert 'email_verified_at TIMESTAMP NULL DEFAULT NULL' in s
assert 'CONSTRAINT users_role_id_foreign' in s
PY
```

Expected baseline: assertion gagal karena kolom dan nama constraint belum sesuai implementasi.

- [x] **Step 3: Perbarui SQL memakai patch.** Pertahankan tujuh CREATE dan seed yang ada; ubah tepat bagian berikut. Gunakan collation aktual dari Step 1 pada seluruh tabel, bukan menebak. Jangan mengubah data seed bila sudah identik dengan config.

```sql
-- SQL penilaian: import hanya pada database kosong yang terpisah.
-- Deployment aplikasi menggunakan php artisan migrate, bukan SQL ini.
-- Tidak mencakup tabel teknis Laravel atau akun pengguna.

-- Ganti unique inline dengan nama index Laravel di tabel masing-masing:
-- roles:
name VARCHAR(50) NOT NULL,
UNIQUE KEY roles_name_unique (name),
-- permissions:
`key` VARCHAR(100) NOT NULL,
UNIQUE KEY permissions_key_unique (`key`),
-- categories:
name VARCHAR(100) NOT NULL,
UNIQUE KEY categories_name_unique (name),
-- products:
sku VARCHAR(50) NOT NULL,
UNIQUE KEY products_sku_unique (sku),
```

Snippet di atas adalah klausa pengganti pada CREATE masing-masing, bukan SQL standalone. Ganti CREATE `users` secara utuh berikut, memakai suffix engine/charset/collation yang diperoleh Step 1:

```sql
CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  email_verified_at TIMESTAMP NULL DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY users_email_unique (email),
  KEY users_role_id_foreign (role_id),
  CONSTRAINT users_role_id_foreign FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Collation terakhir hanya baseline SQL existing; wajib ganti jika hasil Step 1 berbeda. Ganti nama FK `fk_rp_role` menjadi `role_permissions_role_id_foreign`, `fk_rp_perm` menjadi `role_permissions_permission_id_foreign`, `fk_products_category` menjadi `products_category_id_foreign`, `fk_products_supplier` menjadi `products_supplier_id_foreign`. Tambahkan index eksplisit bernama sama dengan FK untuk `role_permissions.permission_id`, `products.category_id`, `products.supplier_id`; primary pivot `(role_id, permission_id)` sudah mengindeks `role_id`. Pertahankan `idx_products_name`, `idx_products_stock`, price `DECIMAL(14,2) DEFAULT 0`, kedua stok `INT UNSIGNED DEFAULT 0`, dan seluruh nullable/timestamps sesuai migrations.

- [x] **Step 4: Verifikasi struktur dan seed secara statis.** Jalankan check Step 2 lagi; expected pass. Jalankan:

```bash
python3 - <<'PY'
from pathlib import Path
import re
s = Path('docs/schema_inventory.sql').read_text()
tables = re.findall(r'CREATE TABLE\s+`?(\w+)', s, re.I)
assert set(tables) == {'roles','permissions','role_permissions','users','categories','suppliers','products'}
assert len(tables) == 7
assert not re.search(r'DROP\s+TABLE|FOREIGN_KEY_CHECKS\s*=', s, re.I)
assert not re.search(r'INSERT\s+INTO\s+`?users', s, re.I)
assert s.count('ON DELETE RESTRICT') == 3
assert s.count('ON DELETE CASCADE') == 2
print('SQL static checks passed; runtime import not covered')
PY
php -r '$c=require "config/inventory.php"; echo count($c["permissions"]), PHP_EOL;'
```

Expected: static checks pass dan `19`. Cocokkan label/key seed SQL satu per satu dengan config, default pivot menghasilkan Admin=19, Staff=6, Manager=4, total=29.

- [ ] **Step 5: Validasi MySQL disposable.** Belum dijalankan: tidak ada environment disposable yang disediakan. Jangan memakai koneksi DB aplikasi. Operator memasok environment `CHECK_MYSQL_HOST`, `CHECK_MYSQL_PORT`, `CHECK_MYSQL_USER`, `MYSQL_PWD`, serta `CHECK_DB_URL` menuju `inventory_migrations_check`; jangan mencetak nilainya. Pastikan kedua DB kosong dengan `information_schema.TABLES` sebelum import/migrate.

```bash
mysql --host="$CHECK_MYSQL_HOST" --port="$CHECK_MYSQL_PORT" --user="$CHECK_MYSQL_USER" inventory_sql_check < docs/schema_inventory.sql
DB_CONNECTION=mysql DB_URL="$CHECK_DB_URL" APP_ENV=testing php artisan migrate --force --no-interaction
DB_CONNECTION=mysql DB_URL="$CHECK_DB_URL" APP_ENV=testing php artisan db:seed --class=InventoryAccessSeeder --force --no-interaction
```

Jika config cache aktif, gunakan checkout/copy pengujian bersih tanpa `bootstrap/cache/config.php`; jangan membuang config cache aplikasi aktif. Bandingkan metadata query berikut pada kedua schema, mengecualikan nama schema dan counter auto increment:

```sql
SELECT TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE,
       COLUMN_DEFAULT, EXTRA, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA IN ('inventory_sql_check','inventory_migrations_check')
  AND TABLE_NAME IN ('roles','permissions','role_permissions','users','categories','suppliers','products')
ORDER BY TABLE_SCHEMA, TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_SCHEMA, TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA IN ('inventory_sql_check','inventory_migrations_check')
  AND TABLE_NAME IN ('roles','permissions','role_permissions','users','categories','suppliers','products')
ORDER BY TABLE_SCHEMA, TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

SELECT CONSTRAINT_SCHEMA, TABLE_NAME, CONSTRAINT_NAME, UPDATE_RULE, DELETE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA IN ('inventory_sql_check','inventory_migrations_check')
ORDER BY CONSTRAINT_SCHEMA, TABLE_NAME, CONSTRAINT_NAME;
```

Uji dalam transaksi test-only: insert kategori, supplier, produk supplier NULL berhasil; SKU/email duplikat dan FK tidak ada ditolak; kategori/supplier terpakai dan role ber-user tidak dapat dihapus; pivot ikut terhapus ketika permission test-only dihapus. Gunakan record sintetis, rollback tiap skenario. Jalankan regression existing `ProductsTest`, `CategoriesTest`, `SuppliersTest`, `UsersTest`, `RolePermissionsTest` pada SQLite sesuai konfigurasi test, bukan dengan environment DB test-only masih terpasang. Catat bahwa regression SQLite tidak menggantikan perbandingan MySQL. Cleanup database disposable hanya dengan persetujuan operator.

- [x] **Step 6: Checkpoint.** Catat SQL partial karena metadata/import MySQL disposable belum terverifikasi. Tidak commit karena folder bukan repository.

### Task 2: Tulis laporan lengkap dan urutan screenshot

**Files:** Create `docs/laporan-uas.md`; read `routes/web.php`, controller, Form Requests, views, config inventory; modify `docs/memory.md`.

**Interfaces:** Consumes SQL final Task 1, fitur aktual dan route existing. Produces satu Markdown berbahasa Indonesia, tanpa password, tanpa klaim screenshot/deployment sudah dikerjakan.

- [x] **Step 1: Petakan isi ke kode.** Baca request CRUD, controller/filter, `routes/web.php`, Fortify provider, config dan seeder; `route:list` menunjukkan 29 route aplikasi, login GET/POST dan logout POST dari Fortify. Role tanpa pagination; supplier tanpa unique name. Laporan mengikuti implementasi aktual.

- [x] **Step 2: Buat bagian laporan berikut.** Isi narasi berikut boleh dipakai verbatim; tabel data harus dilengkapi sesuai kontrak Step 3, bukan ditinggalkan kosong.

```markdown
# Laporan Sistem Informasi Inventory — Inventra

## 1. Identitas
| Informasi | Isian |
|---|---|
| Nama mahasiswa | Diisi mahasiswa |
| NIM | Diisi mahasiswa |
| Kelas | Diisi mahasiswa |
| Mata kuliah | Algoritma dan Pemrograman 2 |
| URL aplikasi | Diisi setelah deployment terverifikasi |

## 2. Deskripsi Aplikasi
Inventra merupakan aplikasi web untuk mencatat barang, kategori, supplier, dan jumlah stok pada satu lokasi penyimpanan. Data terpusat membantu pengguna mencari barang serta memantau stok aman, menipis, dan habis. Hak akses dibedakan melalui role Admin, Staff, dan Manager.

Aplikasi merupakan MVP tugas UAS, bukan ERP atau sistem penjualan. Jumlah stok diubah melalui form barang; tidak tersedia jurnal mutasi, transaksi pembelian/penjualan, maupun hapus massal.

## 3. Teknologi
Laravel dan Fortify menangani backend serta autentikasi session. Blade, Tailwind CSS, JavaScript biasa, dan SweetAlert2 membentuk antarmuka. MySQL menyimpan data; Vite membangun aset lokal. Versi runtime deployment dicatat setelah image berhasil diverifikasi.

## 4. Daftar Fitur
| Kode | Fitur | Kemampuan |
|---|---|---|
| F01 | Login dan Logout | Email/password, session, pembatasan halaman internal |
| F02 | Dashboard | Statistik DB, ringkasan status, lima stok perlu perhatian |
| F03 | Barang | CRUD, SKU unik, kategori wajib, supplier opsional, harga dan stok |
| F04 | Kategori | CRUD, nama unik, larangan hapus kategori terpakai |
| F05 | Supplier | CRUD, kontak opsional, larangan hapus supplier terpakai |
| F06 | Pengguna | CRUD akun, role, reset password manual, larangan hapus akun sendiri |
| F07 | Role & Permission | Tiga role tetap, pengaturan izin, perlindungan akses RBAC Admin |
| F08 | Layout dan Navigasi | Sidebar sesuai izin, ponsel, konfirmasi hapus, notifikasi dan loading |

## 5. Role dan Hak Akses
Matriks berikut merupakan default seeder, bukan jaminan konfigurasi pivot setelah Admin mengubah izin. Pemeriksaan izin dilakukan backend, bukan hanya menyembunyikan menu.

## 6. Skema dan Relasi Database
Tujuh tabel fitur dijelaskan pada bagian ini. Tabel teknis Laravel tetap digunakan bila diperlukan runtime, tetapi tidak termasuk SQL penilaian.

## 7. Kamus Data
Struktur mengikuti migrations dan SQL pendamping. Validasi aplikasi dan constraint database dibedakan.

## 8. Alur Penggunaan
Admin menyiapkan kategori/supplier, lalu barang dan akun. Staff dapat menambah/mengedit barang sesuai izin. Manager memantau inventory. Admin mengubah izin Staff/Manager melalui Role & Permission.

## 9. Dokumentasi Tampilan
Setiap gambar di bawah merupakan tempat pengambilan screenshot, bukan bukti gambar sudah tersedia. Gunakan akun demo dan data sintetis; jangan tampilkan password atau data pribadi.

## 10. Pengujian
Hasil otomatis terakhir sebelum penyusunan laporan: 217 lulus dan 5 dilewati. Pengguna mengonfirmasi pengujian browser aman. Hasil tersebut bukan hasil pengujian image Docker atau VPS; verifikasi deployment dicatat terpisah setelah dijalankan.

## 11. Akses dan Berkas Pengumpulan
SQL pendamping: `schema_inventory.sql`. Source ZIP dan dokumen Word menggunakan format `UAS_KELAS_NIM_NAMA-MAHASISWA`. Akun demo menggunakan Admin, Staff, dan Manager; password hanya dicantumkan pada salinan privat penilaian, bukan berkas Markdown/source publik.
```

- [x] **Step 3: Lengkapi bagian 5–7.** Masukkan matriks sebelas baris dari PRD §2.1 setelah dicocokkan dengan config. Mermaid menggunakan tujuh tabel, relasi berikut, dan menyatakan `supplier_id` opsional dalam narasi:

```mermaid
erDiagram
    roles ||--o{ users : memiliki
    roles ||--o{ role_permissions : memiliki
    permissions ||--o{ role_permissions : diberikan
    categories ||--o{ products : mengelompokkan
    suppliers |o--o{ products : memasok
```

Buat satu tabel kamus per tabel DB, kolom `Kolom | Tipe | NULL | Default | Kunci/aturan | Keterangan`. Masukkan **setiap** kolom SQL Task 1, termasuk `users.email_verified_at`, `remember_token`, seluruh timestamps dan dua kolom pivot. Jelaskan tidak ada timestamps pada pivot. Jelaskan unique name kategori, email, SKU, key permission dan role; FK sesuai Task 1; `price` signed DECIMAL sehingga larangan negatif merupakan validasi aplikasi, bukan CHECK DB. Stok unsigned, status dihitung: Aman `stock > minimum_stock`, Menipis `stock > 0 AND stock <= minimum_stock`, Habis `stock = 0`; tabel perhatian `stock <= minimum_stock` mencakup keduanya. Bagian fitur menjelaskan toolbar/filter setiap modul, sort whitelist, pagination 5/10/20/50 default 10, tanpa pagination role, dan tabel perhatian maksimum lima. Tuliskan tabel teknis yang dikecualikan persis seperti Global Constraints dan alasan runtime.

- [x] **Step 4: Tambahkan slot screenshot bagian 9 dalam urutan berikut.** Setiap baris menjadi subjudul bernomor, label Role, Halaman, Instruksi, Tempat gambar, dan Caption. ID pada route edit ditandai untuk diverifikasi dari record aktual; tidak mengasumsikan ID=1.

| No | Judul / role | Route | Instruksi dan caption |
|---|---|---|---|
| 01 | Login / Guest | `/login` | Form kosong; Halaman autentikasi Inventra |
| 02 | Dashboard / Admin | `/dashboard` | Statistik dan tabel perhatian terlihat; Ringkasan inventory |
| 03 | Daftar Barang / Admin | `/products` | Tampilkan tabel dan aksi; Pengelolaan barang |
| 04 | Tambah Barang / Admin | `/products/create` | Field lengkap tanpa submit; Form penambahan barang |
| 05 | Edit Barang / Admin | `/products/{id}/edit` | Record demo; Pembaruan data dan stok |
| 06 | Daftar Kategori / Admin | `/categories` | Jumlah barang terlihat; Pengelolaan kategori |
| 07 | Tambah Kategori / Admin | `/categories/create` | Form; Penambahan kategori |
| 08 | Edit Kategori / Admin | `/categories/{id}/edit` | Record demo; Pembaruan kategori |
| 09 | Daftar Supplier / Admin | `/suppliers` | Kontak/jumlah barang; Pengelolaan supplier |
| 10 | Tambah Supplier / Admin | `/suppliers/create` | Form; Penambahan supplier |
| 11 | Edit Supplier / Admin | `/suppliers/{id}/edit` | Record demo; Pembaruan supplier |
| 12 | Daftar Pengguna / Admin | `/users` | Email demo saja; Pengelolaan akun |
| 13 | Tambah Pengguna / Admin | `/users/create` | Password kosong; Penambahan akun |
| 14 | Edit Pengguna / Admin | `/users/{id}/edit` | Password kosong; Pembaruan akun dan role |
| 15 | Daftar Role / Admin | `/roles` | Tiga role; Daftar role bawaan |
| 16 | Detail Permission / Admin | `/roles/{id}/edit` | Role Staff; Pengaturan izin per modul |
| 17 | Filter dan Pagination / Admin | `/products` | Terapkan status/kategori, tampilkan hasil aktif; Pencarian dan penyaringan |
| 18 | Konfirmasi Hapus / Admin | `/products` | Buka popup lalu Batal, jangan hapus data untuk screenshot; Konfirmasi penghapusan satu barang |
| 19 | Notifikasi Sukses / Admin | `/categories` | Gunakan data uji dengan izin; Informasi hasil penyimpanan |
| 20 | Validasi Form / Admin | `/products/create` | Submit field wajib kosong; Pesan validasi input |
| 21 | Tampilan Staff / Staff | `/products` | Permission default, jangan ubah pivot untuk gambar; Akses Staff sesuai izin |
| 22 | Tampilan Manager / Manager | `/dashboard` | Role terlihat; Pemantauan inventory oleh Manager |
| 23 | Sidebar Ponsel / Admin | `/dashboard` | Lebar 390 px, buka sidebar; Navigasi responsif |
| 24 | Dashboard Ponsel / Admin | `/dashboard` | Sidebar tutup; Ringkasan pada ponsel |
| 25 | Bukti Aplikasi Online / Admin | `/dashboard` | URL hosting final terlihat tanpa secret; Akses aplikasi hasil deployment |

Gunakan format slot nyata berikut untuk setiap nomor, dengan nilai tabel di atas, bukan hanya satu contoh yang tidak diulang:

```markdown
### Gambar 01 — Login
- Role: Guest
- Halaman: `/login`
- Instruksi: Tampilkan form login kosong, tanpa password.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 01. Halaman autentikasi Inventra.
```

- [x] **Step 5: Review dan validasi dokumen.** Cocokkan tujuh kamus data dengan SQL, 25 slot bernomor unik dan route existing; buka/render Mermaid bila renderer tersedia. Gunakan check berikut:

```bash
python3 - <<'PY'
from pathlib import Path
import re
s = Path('docs/laporan-uas.md').read_text()
assert len(re.findall(r'^### Gambar \d{2} — ', s, re.M)) == 25
assert len(re.findall(r'^## \d+\.', s, re.M)) == 11
assert s.count('```') % 2 == 0
for name in ['roles','permissions','role_permissions','users','categories','suppliers','products']:
    assert f'`{name}`' in s
for key in ['email_verified_at','remember_token','minimum_stock']:
    assert key in s
assert 'Hapus massal tersedia' not in s
print('Report structure passed; manual data-dictionary review required')
PY
```

Manual review memastikan tidak ada password, host server nyata, klaim gambar telah diambil atau klaim deployment sukses. Tidak perlu build atau test aplikasi untuk Markdown-only edits.

- [x] **Step 6: Handoff.** Laporan Markdown selesai secara struktural; belum ada Word/screenshot/deployment nyata. Task 1 SQL runtime tetap tertunda. Tidak commit di folder non-Git.

## Self-review coverage

- Spec §2–3: Task 1, termasuk perbedaan `users`, constraint/index dan data default.
- Spec §4: Task 2, termasuk semua kolom, relasi, role dan 25 screenshot.
- Spec §6: validasi terpisah static/runtime, data privat tidak diekspor, memory/handoff.
- Deployment sengaja terpisah di `2026-11-21-vps-docker-deployment.md`.
