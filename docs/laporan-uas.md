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
| F08 | Layout dan Navigasi | Sidebar sesuai izin, ponsel, konfirmasi hapus satu per satu, notifikasi dan loading |

Daftar Barang menyediakan pencarian SKU/nama, filter status/kategori/supplier, sort whitelist, dan pagination 5/10/20/50 (default 10). Kategori menyediakan pencarian nama/deskripsi, filter penggunaan/deskripsi, jumlah barang, sort whitelist dan pagination yang sama. Supplier menyediakan pencarian nama/telepon/alamat, filter penggunaan, status telepon/alamat, jumlah barang, sort whitelist dan pagination yang sama. Pengguna menyediakan pencarian nama/email, filter role/akun sendiri, sort whitelist dan pagination yang sama. Role menyediakan pencarian nama, filter role/permission, dan sort whitelist; tiga role ditampilkan tanpa pagination. Filter yang tidak valid ditolak. Dashboard membatasi tabel perhatian hingga lima barang.

## 5. Role dan Hak Akses
Matriks berikut merupakan default seeder, bukan jaminan konfigurasi pivot setelah Admin mengubah izin. Pemeriksaan izin dilakukan backend, bukan hanya menyembunyikan menu.

| Modul / aksi | Admin | Staff | Manager |
|---|:---:|:---:|:---:|
| Lihat Dashboard | Ya | Ya | Ya |
| Barang — lihat | Ya | Ya | Ya |
| Barang — tambah | Ya | Ya | Tidak |
| Barang — edit | Ya | Ya | Tidak |
| Barang — hapus | Ya | Tidak | Tidak |
| Kategori — lihat | Ya | Ya | Ya |
| Kategori — tambah/edit/hapus | Ya | Tidak | Tidak |
| Supplier — lihat | Ya | Ya | Ya |
| Supplier — tambah/edit/hapus | Ya | Tidak | Tidak |
| Pengguna — lihat/tambah/edit/hapus | Ya | Tidak | Tidak |
| Role & Permission — lihat/atur | Ya | Tidak | Tidak |

Admin dapat mengubah permission Staff dan Manager. Permission `roles.view` dan `roles.update` Admin dipertahankan agar akses pengelolaan RBAC tidak terkunci. Role bawaan tidak dapat dibuat atau dihapus.

## 6. Skema dan Relasi Database

SQL penilaian memuat tujuh tabel fitur. `users` berasal dari migration Laravel dan memuat `role_id`; tabel teknis Laravel tidak disertakan. `supplier_id` pada `products` nullable, sehingga barang dapat tanpa supplier.

```mermaid
erDiagram
    roles ||--o{ users : memiliki
    roles ||--o{ role_permissions : memiliki
    permissions ||--o{ role_permissions : diberikan
    categories ||--o{ products : mengelompokkan
    suppliers |o--o{ products : memasok
```

Relasi `users.role_id` → `roles.id` dan `products.category_id` → `categories.id` menggunakan `ON DELETE RESTRICT`. `products.supplier_id` → `suppliers.id` juga `RESTRICT`. Kedua FK `role_permissions` memakai `ON DELETE CASCADE`. Index unique berlaku untuk `roles.name`, `permissions.key`, `users.email`, `categories.name`, dan `products.sku`. Supplier tidak memiliki nama unik. `price` adalah `DECIMAL(14,2)` signed; larangan harga negatif dijalankan validasi aplikasi, bukan CHECK database. `stock` dan `minimum_stock` adalah `INT UNSIGNED`.

Status stok dihitung dari nilai: Aman jika `stock > minimum_stock`; Menipis jika `stock > 0 AND stock <= minimum_stock`; Habis jika `stock = 0`. Tabel perhatian menggunakan `stock <= minimum_stock`, sehingga mencakup Menipis dan Habis.

Tabel teknis yang tidak disertakan pada SQL penilaian: `migrations`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. Tabel tersebut merupakan infrastruktur runtime/framework, bukan tabel fitur inventory; aplikasi membuat/mengelolanya melalui migration dan konfigurasi Laravel.

## 7. Kamus Data
`NULL: Tidak` berarti wajib terisi. Timestamp memakai `TIMESTAMP NULL DEFAULT NULL`. Kolom ID bertipe `BIGINT UNSIGNED AUTO_INCREMENT` dan menjadi primary key tunggal, kecuali pivot yang memakai primary key gabungan. Kolom bertipe string mengikuti collation `utf8mb4_unicode_ci`.

### Tabel `roles`
| Kolom | Tipe | NULL | Default | Kunci/aturan | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PK | ID role |
| `name` | VARCHAR(50) | Tidak | — | UNIQUE `roles_name_unique` | Nama role bawaan |
| `created_at` | TIMESTAMP | Ya | NULL | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | NULL | — | Waktu diperbarui |

### Tabel `permissions`
| Kolom | Tipe | NULL | Default | Kunci/aturan | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PK | ID permission |
| `key` | VARCHAR(100) | Tidak | — | UNIQUE `permissions_key_unique` | Kunci izin, misalnya `products.view` |
| `label` | VARCHAR(100) | Tidak | — | — | Label izin |
| `created_at` | TIMESTAMP | Ya | NULL | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | NULL | — | Waktu diperbarui |

### Tabel `role_permissions`
| Kolom | Tipe | NULL | Default | Kunci/aturan | Keterangan |
|---|---|---|---|---|---|
| `role_id` | BIGINT UNSIGNED | Tidak | — | PK gabungan; FK `roles.id` CASCADE | Role |
| `permission_id` | BIGINT UNSIGNED | Tidak | — | PK gabungan; index/FK `permissions.id` CASCADE | Permission |

Tabel pivot tidak memiliki kolom timestamp.

### Tabel `users`
| Kolom | Tipe | NULL | Default | Kunci/aturan | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PK | ID pengguna |
| `name` | VARCHAR(100) | Tidak | — | — | Nama pengguna |
| `email` | VARCHAR(150) | Tidak | — | UNIQUE `users_email_unique` | Email login |
| `email_verified_at` | TIMESTAMP | Ya | NULL | — | Waktu verifikasi email |
| `password` | VARCHAR(255) | Tidak | — | — | Hash password |
| `remember_token` | VARCHAR(100) | Ya | NULL | — | Token remember-me Laravel |
| `created_at` | TIMESTAMP | Ya | NULL | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | NULL | — | Waktu diperbarui |
| `role_id` | BIGINT UNSIGNED | Tidak | — | Index/FK `roles.id` RESTRICT | Role pengguna |

### Tabel `categories`
| Kolom | Tipe | NULL | Default | Kunci/aturan | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PK | ID kategori |
| `name` | VARCHAR(100) | Tidak | — | UNIQUE `categories_name_unique` | Nama kategori |
| `description` | TEXT | Ya | NULL | — | Deskripsi kategori |
| `created_at` | TIMESTAMP | Ya | NULL | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | NULL | — | Waktu diperbarui |

### Tabel `suppliers`
| Kolom | Tipe | NULL | Default | Kunci/aturan | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PK | ID supplier |
| `name` | VARCHAR(150) | Tidak | — | — | Nama supplier; tidak unik |
| `phone` | VARCHAR(30) | Ya | NULL | — | Nomor telepon |
| `address` | TEXT | Ya | NULL | — | Alamat |
| `created_at` | TIMESTAMP | Ya | NULL | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | NULL | — | Waktu diperbarui |

### Tabel `products`
| Kolom | Tipe | NULL | Default | Kunci/aturan | Keterangan |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PK | ID barang |
| `sku` | VARCHAR(50) | Tidak | — | UNIQUE `products_sku_unique` | Kode barang |
| `name` | VARCHAR(150) | Tidak | — | Index `idx_products_name` | Nama barang |
| `category_id` | BIGINT UNSIGNED | Tidak | — | Index/FK `categories.id` RESTRICT | Kategori |
| `supplier_id` | BIGINT UNSIGNED | Ya | NULL | Index/FK `suppliers.id` RESTRICT | Supplier opsional |
| `price` | DECIMAL(14,2) | Tidak | 0.00 | Signed; validasi aplikasi >= 0 | Harga |
| `stock` | INT UNSIGNED | Tidak | 0 | Index `idx_products_stock` | Jumlah stok |
| `minimum_stock` | INT UNSIGNED | Tidak | 0 | — | Batas minimum stok |
| `description` | TEXT | Ya | NULL | — | Deskripsi barang |
| `created_at` | TIMESTAMP | Ya | NULL | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | NULL | — | Waktu diperbarui |

Validasi panjang, format, nilai minimum, keberadaan referensi, dan keunikan form diterapkan di aplikasi. FK/UNIQUE/index di database menjadi perlindungan integritas tambahan; database tidak memiliki CHECK untuk harga nonnegatif.

## 8. Alur Penggunaan
Admin menyiapkan kategori dan supplier, lalu barang dan akun. Staff dapat menambah atau mengedit barang sesuai izin. Manager memantau inventory. Admin mengubah izin Staff/Manager melalui Role & Permission.

## 9. Dokumentasi Tampilan
Setiap gambar berikut merupakan slot pengambilan screenshot, bukan bukti gambar sudah tersedia. Gunakan akun demo dan data sintetis; jangan tampilkan password atau data pribadi.

### Gambar 01 — Login
- Role: Guest
- Halaman: `/login`
- Instruksi: Tampilkan form login kosong, tanpa password.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 01. Halaman autentikasi Inventra.

### Gambar 02 — Dashboard
- Role: Admin
- Halaman: `/dashboard`
- Instruksi: Tampilkan statistik dan tabel perhatian.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 02. Ringkasan inventory.

### Gambar 03 — Daftar Barang
- Role: Admin
- Halaman: `/products`
- Instruksi: Tampilkan tabel dan aksi.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 03. Pengelolaan barang.

### Gambar 04 — Tambah Barang
- Role: Admin
- Halaman: `/products/create`
- Instruksi: Tampilkan field lengkap tanpa submit.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 04. Form penambahan barang.

### Gambar 05 — Edit Barang
- Role: Admin
- Halaman: `/products/{id}/edit`
- Instruksi: Gunakan record barang yang tersedia; tentukan ID setelah data demo diverifikasi.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 05. Pembaruan data dan stok.

### Gambar 06 — Daftar Kategori
- Role: Admin
- Halaman: `/categories`
- Instruksi: Tampilkan jumlah barang.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 06. Pengelolaan kategori.

### Gambar 07 — Tambah Kategori
- Role: Admin
- Halaman: `/categories/create`
- Instruksi: Tampilkan form.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 07. Penambahan kategori.

### Gambar 08 — Edit Kategori
- Role: Admin
- Halaman: `/categories/{id}/edit`
- Instruksi: Gunakan record kategori yang tersedia; tentukan ID setelah data demo diverifikasi.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 08. Pembaruan kategori.

### Gambar 09 — Daftar Supplier
- Role: Admin
- Halaman: `/suppliers`
- Instruksi: Tampilkan kontak dan jumlah barang.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 09. Pengelolaan supplier.

### Gambar 10 — Tambah Supplier
- Role: Admin
- Halaman: `/suppliers/create`
- Instruksi: Tampilkan form.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 10. Penambahan supplier.

### Gambar 11 — Edit Supplier
- Role: Admin
- Halaman: `/suppliers/{id}/edit`
- Instruksi: Gunakan record supplier yang tersedia; tentukan ID setelah data demo diverifikasi.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 11. Pembaruan supplier.

### Gambar 12 — Daftar Pengguna
- Role: Admin
- Halaman: `/users`
- Instruksi: Tampilkan email demo saja.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 12. Pengelolaan akun.

### Gambar 13 — Tambah Pengguna
- Role: Admin
- Halaman: `/users/create`
- Instruksi: Pastikan field password kosong.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 13. Penambahan akun.

### Gambar 14 — Edit Pengguna
- Role: Admin
- Halaman: `/users/{id}/edit`
- Instruksi: Gunakan akun demo yang tersedia; verifikasi ID, password tetap kosong.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 14. Pembaruan akun dan role.

### Gambar 15 — Daftar Role
- Role: Admin
- Halaman: `/roles`
- Instruksi: Tampilkan tiga role bawaan.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 15. Daftar role bawaan.

### Gambar 16 — Detail Permission
- Role: Admin
- Halaman: `/roles/{id}/edit`
- Instruksi: Pilih role Staff setelah ID role diverifikasi.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 16. Pengaturan izin per modul.

### Gambar 17 — Filter dan Pagination
- Role: Admin
- Halaman: `/products`
- Instruksi: Terapkan status/kategori dan tampilkan hasil aktif.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 17. Pencarian dan penyaringan barang.

### Gambar 18 — Konfirmasi Hapus
- Role: Admin
- Halaman: `/products`
- Instruksi: Buka popup lalu pilih Batal; jangan hapus data.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 18. Konfirmasi penghapusan satu barang.

### Gambar 19 — Notifikasi Sukses
- Role: Admin
- Halaman: `/categories`
- Instruksi: Ambil dari alur simpan data uji yang diizinkan; jangan hapus data untuk screenshot.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 19. Informasi hasil penyimpanan.

### Gambar 20 — Validasi Form
- Role: Admin
- Halaman: `/products/create`
- Instruksi: Submit form dengan field wajib kosong.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 20. Pesan validasi input.

### Gambar 21 — Tampilan Staff
- Role: Staff
- Halaman: `/products`
- Instruksi: Gunakan permission default; jangan ubah pivot untuk gambar.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 21. Akses Staff sesuai izin.

### Gambar 22 — Tampilan Manager
- Role: Manager
- Halaman: `/dashboard`
- Instruksi: Tampilkan dashboard dengan role Manager.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 22. Pemantauan inventory oleh Manager.

### Gambar 23 — Sidebar Ponsel
- Role: Admin
- Halaman: `/dashboard`
- Instruksi: Atur lebar viewport 390 px dan buka sidebar.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 23. Navigasi responsif.

### Gambar 24 — Dashboard Ponsel
- Role: Admin
- Halaman: `/dashboard`
- Instruksi: Atur lebar viewport 390 px dan tutup sidebar.
- Tempat gambar: Tempel screenshot di bagian ini pada dokumen Word.
- Caption: Gambar 24. Ringkasan inventory pada ponsel.

### Gambar 25 — Bukti Aplikasi Online
- Role: Admin
- Halaman: `/dashboard`
- Instruksi: Isi setelah deployment; tampilkan URL hosting final tanpa secret.
- Tempat gambar: Tempel screenshot setelah aplikasi online terverifikasi.
- Caption: Gambar 25. Akses aplikasi hasil deployment.

## 10. Pengujian
Hasil otomatis terakhir sebelum penyusunan laporan: 217 lulus dan 5 dilewati. Pengguna mengonfirmasi pengujian browser aman. Hasil tersebut bukan hasil pengujian image Docker atau VPS; verifikasi deployment dicatat terpisah setelah dijalankan.

## 11. Akses dan Berkas Pengumpulan
SQL pendamping: `schema_inventory.sql`. Source ZIP dan dokumen Word menggunakan format `UAS_KELAS_NIM_NAMA-MAHASISWA`. Akun demo menggunakan Admin, Staff, dan Manager; password hanya dicantumkan pada salinan privat penilaian, bukan berkas Markdown/source publik.
