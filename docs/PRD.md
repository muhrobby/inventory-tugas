# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## Rancangan Aplikasi Sistem Informasi Inventory

| Informasi | Detail |
|---|---|
| Versi | 1.2 — MVP UAS + Refactor UI/UX |
| Status | Fitur inti dan peningkatan UI/UX tersedia; pengujian browser dikonfirmasi aman; hosting dan deliverables UAS belum diverifikasi |
| Tujuan | Project Akhir Algoritma dan Pemrograman 2 |
| Platform | Aplikasi web responsif |
| Teknologi | Laravel, Blade templates, Tailwind CSS, MySQL |
| Bahasa aplikasi | Indonesia |

## 1. Ringkasan dan masalah
Aplikasi Inventory digunakan untuk mendata barang, kategori, supplier, dan jumlah stok pada satu lokasi penyimpanan. Pada proses manual, pencatatan tersebar dan jumlah stok sulit dipantau. Aplikasi menyediakan pengelolaan data terpusat yang dapat diakses sesuai hak akses pengguna.

Aplikasi ini dibuat sebagai **MVP untuk tugas UAS**, bukan ERP, sistem penjualan, atau sistem gudang tingkat perusahaan. Desain sengaja sederhana agar mudah dibuat, diuji, di-hosting, dan didokumentasikan.

### 1.1 Tujuan
1. Mengelola data **barang, kategori, dan supplier** dengan operasi create, read, update, delete (3 CRUD wajib).
2. Menyediakan minimal **3 role**: Admin, Staff, dan Manager.
3. Memungkinkan Admin mengatur hak akses setiap role melalui halaman **Role & Permission (RBAC)**.
4. Menampilkan informasi stok di dashboard menggunakan sidebar.
5. Menyediakan aplikasi online, akun demo, struktur database, source code, dan berkas SQL untuk penilaian.

### 1.2 Batasan ruang lingkup
- Satu gudang/lokasi, satu satuan stok per barang (unit/pcs).
- Perubahan jumlah stok dilakukan dari form edit barang; **tidak ada jurnal mutasi stok**.
- Tidak ada pembelian, penjualan, transaksi kasir, barcode scanner, impor/ekspor Excel, upload gambar, notifikasi email/WA, API eksternal, dan grafik kompleks.
- Tidak ada registrasi mandiri; akun dibuat oleh Admin.
- Password disimpan dengan hashing Laravel; tidak menggunakan OTP, 2FA, audit log kompleks, atau konfigurasi keamanan enterprise.
- Target desain: desktop dan ponsel.
- Peningkatan versi 1.2: Google Fonts Inter, tombol pill, SweetAlert2, loading state, pagination configurable, dan filter terstruktur. Hapus massal dibatalkan; penghapusan dilakukan satu per satu.

## 2. Role dan pengguna
- **Admin**: mengelola seluruh master data, akun, dan permission.
- **Staff**: melihat serta menambah/mengubah barang, melihat kategori dan supplier.
- **Manager**: memantau dashboard dan melihat data inventory, tanpa mengubahnya.

### 2.1 Matriks RBAC default
| Modul / aksi | Admin | Staff | Manager |
|---|:---:|:---:|:---:|
| Lihat Dashboard | ✅ | ✅ | ✅ |
| Barang — lihat | ✅ | ✅ | ✅ |
| Barang — tambah | ✅ | ✅ | ❌ |
| Barang — edit | ✅ | ✅ | ❌ |
| Barang — hapus | ✅ | ❌ | ❌ |
| Kategori — lihat | ✅ | ✅ | ✅ |
| Kategori — tambah/edit/hapus | ✅ | ❌ | ❌ |
| Supplier — lihat | ✅ | ✅ | ✅ |
| Supplier — tambah/edit/hapus | ✅ | ❌ | ❌ |
| Pengguna — lihat/tambah/edit/hapus | ✅ | ❌ | ❌ |
| Role & Permission — lihat/atur | ✅ | ❌ | ❌ |

**Catatan:** Tabel adalah konfigurasi awal. Admin dapat mengubah permission Staff/Manager dari UI tanpa mengubah kode. Untuk menghindari kehilangan akses, permission pengelolaan RBAC pada role Admin tidak dapat dicabut melalui UI MVP.

### 2.2 Kunci permission (database)
- `dashboard.view`
- `products.view`, `products.create`, `products.update`, `products.delete`
- `categories.view`, `categories.create`, `categories.update`, `categories.delete`
- `suppliers.view`, `suppliers.create`, `suppliers.update`, `suppliers.delete`
- `users.view`, `users.create`, `users.update`, `users.delete`
- `roles.view`, `roles.update`

Pemeriksaan izin wajib dilakukan di **backend** (middleware/policy), bukan hanya menyembunyikan tombol. Setiap akun memiliki satu `role_id`.

## 3. Daftar fitur wajib dan spesifikasi

### F01 — Login dan Logout
**Akses:** seluruh pengguna.
- Login melalui email dan password.
- Setelah berhasil login, redirect ke dashboard.
- Logout mengakhiri session dan kembali ke login.
- Jika belum login, pengguna yang membuka halaman internal diarahkan ke login.
- Tidak ada tombol registrasi atau lupa password pada MVP.

### F02 — Dashboard
**Permission:** `dashboard.view`.
- Empat kartu statistik: Total Barang (jumlah record produk), Total Kategori, Total Supplier, dan Barang Stok Menipis.
- Kartu Barang Stok Menipis menghitung `stock > 0 AND stock <= minimum_stock`; stok habis (`stock = 0`) ditampilkan terpisah pada ringkasan stok. Tabel perhatian tetap mencakup `stock <= minimum_stock`, termasuk stok habis.
- Tabel "Stok Perlu Perhatian" menampilkan maksimal 5 barang: SKU, nama, stok, batas minimum, status.
- Tombol "Lihat Semua Barang" menuju halaman Barang jika memiliki izin `products.view`.
- Nilai statistik diambil dari database, bukan hardcode.

### F03 — Manajemen Barang (CRUD 1)
**Permission:** `products.view/create/update/delete`.
- Daftar barang: tabel, pencarian SKU/nama, filter status/kategori/supplier, tombol tambah, edit, hapus sesuai izin. Aturan pagination dan filter mengikuti §3.1–3.2.
- Field: SKU (unik), nama barang, kategori, supplier (opsional), harga, stok, stok minimum, deskripsi (opsional).
- `stock` dan `minimum_stock` harus bilangan bulat >= 0; `price` >= 0.
- Hapus satu barang memakai konfirmasi SweetAlert2; tidak ada penghapusan bila dibatalkan.
- Kategori harus dipilih dari daftar kategori yang ada.

### F04 — Manajemen Kategori (CRUD 2)
**Permission:** `categories.view/create/update/delete`.
- Daftar, tambah, edit, hapus kategori.
- Field: nama kategori (unik), deskripsi (opsional).
- Kategori yang masih dipakai barang tidak boleh dihapus; tampilkan pesan yang mudah dipahami.

### F05 — Manajemen Supplier (CRUD 3)
**Permission:** `suppliers.view/create/update/delete`.
- Daftar, tambah, edit, hapus supplier.
- Field: nama supplier, nomor telepon (opsional), alamat (opsional).
- Supplier yang masih direferensikan oleh barang tidak boleh dihapus.

### F06 — Manajemen Pengguna
**Permission:** `users.view/create/update/delete`.
- Admin melihat daftar akun, menambah akun, mengubah nama/email/role, reset password secara manual dengan mengisi password baru, dan menghapus akun demo yang tidak dipakai.
- Email unik; role wajib dipilih dari daftar role.
- Tidak boleh menghapus akun yang sedang digunakan sendiri.
- Password baru di-hash dengan fitur standar Laravel.

### F07 — Pengelolaan Role & Permission
**Permission:** `roles.view`, `roles.update`.
- Daftar 3 role bawaan: Admin, Staff, Manager.
- Halaman detail setiap role menampilkan checkbox permission, dikelompokkan menurut modul.
- Admin dapat mencentang/melepas izin dan menyimpan konfigurasi role Staff/Manager.
- Role bawaan tidak dapat ditambah/dihapus pada MVP agar tetap sederhana.
- Hak akses berubah pada request berikutnya (setelah simpan), tidak perlu mekanisme sinkronisasi atau cache khusus.
- Permission `roles.view`/`roles.update` role Admin dipertahankan agar tidak terkunci dari sistem.

### F08 — Layout dan navigasi
- **Sidebar kiri**: Dashboard, Barang, Kategori, Supplier, Pengguna, Role & Permission.
- Menu yang tidak diizinkan disembunyikan untuk user bersangkutan.
- Header atas: judul halaman, nama pengguna, nama role, dan tombol logout.
- Konten: judul, deskripsi singkat, aksi utama, tabel/form, notifikasi hasil simpan.
- Pada ponsel, sidebar dapat dibuka/tutup dengan tombol menu.
- Gunakan Blade template biasa dengan Tailwind CSS, tanpa Bootstrap, Flux, SPA, atau frontend framework tambahan.
- Layout menggunakan `@extends`, `@section`, dan `@yield`; potongan tampilan bersama menggunakan `@include`.
- Tidak menggunakan Blade component: tag `<x-...>`, `@component`, dan class component tidak digunakan.
- Tampilan mengikuti referensi visual `dashboard_inventory_preview.html`; HTML/CSS dan JavaScript mockup bukan implementasi aplikasi yang harus disalin apa adanya.
- Interaksi ringan, termasuk sidebar ponsel, menggunakan JavaScript biasa. Alur login dan dashboard tidak memerlukan Livewire.
- Font memakai **Inter melalui Google Fonts**, weights 400/500/600/700, `display=swap`, dengan fallback system font; tidak memuat Inter dari folder font lokal. Request font ke Google memerlukan internet; UI tetap terbaca bila font gagal dimuat.
- Semua tombol aksi berbentuk **pill**, termasuk tautan bergaya tombol, pagination, serta tombol SweetAlert2. Tombol icon boleh lingkaran, memiliki nama aksesibel dan target minimum 44px. Edit merupakan tautan bergaya tombol; Hapus merupakan submit button, bukan teks aksi polos.
- Card, panel form, dan pembungkus tabel memiliki shadow ringan konsisten. Tabel memiliki border luar serta pemisah baris/kolom yang terlihat, header jelas, dan overflow horizontal lokal pada ponsel.
- SweetAlert2 digunakan untuk konfirmasi hapus satu per satu serta informasi berhasil tambah, edit, hapus, dan simpan permission. Pesan dari server, dirender sebagai teks aman; jangan memasukkan data pengguna sebagai HTML popup.
- Spinner dan teks `Memproses…` muncul setelah submit valid/dikonfirmasi; cegah submit ganda, gunakan `aria-busy`, pulihkan state saat browser Back/Forward. Batal konfirmasi tidak memulai loading. Reduced motion tetap menyediakan indikator teks.
- Validasi tetap inline dekat field dan memiliki ringkasan; popup tidak menjadi satu-satunya penyampai error. Status sukses inline menjadi fallback ketika JavaScript gagal; hindari popup ganda. Hapus tidak boleh berjalan tanpa konfirmasi saat JavaScript tidak tersedia.

### 3.1 Pagination dan toolbar tabel
- Berlaku pada daftar Barang, Kategori, Supplier, Pengguna: pilihan **5, 10, 20, 50** baris, default **10**. Role tetap tiga; tabel perhatian dashboard tetap maksimal lima dan tidak memakai pagination.
- `per_page` divalidasi backend hanya menerima pilihan tersebut; `page` bilangan bulat minimal 1. Tidak ada pilihan semua data tanpa batas.
- Toolbar berlabel jelas, pencarian/filter relevan, tombol **Terapkan** dan **Reset**, jumlah hasil, serta selector jumlah baris. Pergantian filter/ukuran halaman kembali ke halaman pertama.
- Link pagination mempertahankan pencarian, filter, dan ukuran halaman lewat query URL; tersedia Previous/Next, nomor halaman, penanda aktif, dan ringkasan rentang/total. Pilihan halaman tidak mengubah hak akses.

### 3.2 Filter terstruktur
- **Barang:** pencarian SKU/nama digabung dengan dropdown Status, Kategori, Supplier; default semua. Supplier menyediakan pilihan **Tanpa supplier** untuk nilai NULL.
- Status Barang bersifat saling eksklusif: **Aman** `stock > minimum_stock`; **Menipis** `stock > 0 AND stock <= minimum_stock`; **Habis** `stock = 0`. Tidak menyimpan status sebagai kolom database.
- Semua filter Barang dapat digabung (AND); pencarian SKU/nama memakai OR di dalam satu kelompok tersendiri agar tidak melewati filter lain.
- **Kategori:** pencarian nama/deskripsi; filter Penggunaan **Semua / Digunakan barang / Belum digunakan**, serta Deskripsi **Semua / Terisi / Belum diisi**. Penggunaan dihitung dari keberadaan produk yang mereferensikan kategori; bukan status aktif/nonaktif baru.
- **Supplier:** pencarian nama/telepon/alamat; filter Penggunaan **Semua / Digunakan barang / Belum digunakan**, Telepon **Semua / Terisi / Belum diisi**, dan Alamat **Semua / Terisi / Belum diisi**. Filter telepon/alamat independen dan dapat digabung.
- **Pengguna:** pencarian nama/email; filter Role dari daftar role database dan Akun **Semua / Akun saya / Akun lainnya**. Tidak membuat status aktif/nonaktif karena skema saat ini tidak memilikinya.
- **Role & Permission:** daftar role memiliki pencarian nama, filter Role **Semua / Admin / Staff / Manager**, serta **Memiliki permission** dari 19 permission existing (default Semua). Filter permission berdasarkan pivot DB, bukan matriks default. Daftar tetap tiga role maksimum, tanpa pagination; checkbox permission hanya untuk pengaturan izin.
- Setiap daftar memiliki **Urutkan** dengan pilihan relevan: Barang nama A–Z/Z–A, stok terendah/tertinggi, terbaru/terlama; Kategori/Supplier nama A–Z/Z–A, jumlah barang terbanyak/tersedikit, terbaru/terlama; Pengguna nama A–Z/Z–A, terbaru/terlama; Role nama A–Z/Z–A. Default nama A–Z, tie-break ID agar pagination stabil. Kolom/arah sort dipetakan dari whitelist server, tidak langsung dari query pengguna.
- Tampilkan jumlah barang terkait pada daftar Kategori/Supplier agar filter Penggunaan dan urutan jumlah barang dapat dipahami. Hitung tanpa N+1; data kelengkapan kosong mencakup NULL, string kosong, dan hanya spasi.
- Dashboard tetap ringkasan, bukan daftar CRUD baru. Tautan status Aman/Menipis/Habis menuju daftar Barang dengan filter terkait dan tetap mengikuti `products.view`. Tabel perhatian tetap maksimum lima; tidak menambah filter yang mengubah arti kartu ringkasan.
- Filter diterapkan server-side sebelum pagination; nilai status/ID kategori/supplier/role/permission, penggunaan, kelengkapan, cakupan akun, dan sort divalidasi backend. Parameter array/scalar tidak sesuai atau nilai tidak dikenal ditolak dengan pesan jelas. Seluruh dropdown filter data hanya tersedia pada halaman yang diizinkan, tanpa membuka permission modul lain.
- Tampilkan pilihan aktif (label/chip), jumlah hasil, dan jumlah total sesuai izin; Reset menghapus pencarian/filter/page, mengembalikan sort default, mempertahankan ukuran halaman yang valid. Filter gabungan memakai AND, pencarian beberapa kolom dikelompokkan OR. Empty state membedakan belum ada data dengan tidak ada hasil sesuai filter. Kontrak ini berlaku konsisten pada semua daftar modul, termasuk Role.
- UI responsif: toolbar bisa membungkus/bertumpuk pada ponsel; label tidak digantikan placeholder. Tidak menambah library tabel atau filter builder kompleks.

### 3.3 Penghapusan data
- Penghapusan dilakukan satu per satu sesuai permission `*.delete`; hapus massal tidak termasuk ruang lingkup.
- Akun sendiri serta kategori/supplier yang masih direferensikan barang tidak dapat dihapus. Konfirmasi pembatalan tidak mengirim request.

## 4. Alur pengguna singkat
1. Pengguna login.
2. Sistem mengambil role dan permission dari database.
3. Pengguna melihat dashboard dan menu yang diizinkan.
4. Admin menyiapkan kategori dan supplier, kemudian menambah barang.
5. Staff bisa memperbarui jumlah stok barang tanpa bisa menghapus barang.
6. Manager memantau ringkasan serta melihat tabel barang.
7. Admin mengatur permission melalui halaman Role & Permission bila diperlukan.

## 5. Database — MySQL
Jumlah tabel inti: **7 tabel**. Laravel juga dapat membuat tabel teknis bawaan seperti `migrations`; tabel teknis tersebut bukan bagian modul bisnis.

### 5.1 Tabel inti
| Tabel | Kolom utama | Keterangan |
|---|---|---|
| `roles` | `id BIGINT PK`, `name VARCHAR(50) UNIQUE`, timestamps | 3 role tetap |
| `permissions` | `id BIGINT PK`, `key VARCHAR(100) UNIQUE`, `label VARCHAR(100)`, timestamps | Daftar 19 permission |
| `role_permissions` | `role_id BIGINT FK`, `permission_id BIGINT FK`, PK gabungan | Relasi banyak-ke-banyak role dan permission |
| `users` | `id BIGINT PK`, `name VARCHAR(100)`, `email VARCHAR(150) UNIQUE`, `password VARCHAR(255)`, `role_id BIGINT FK`, timestamps | 1 user memiliki 1 role |
| `categories` | `id BIGINT PK`, `name VARCHAR(100) UNIQUE`, `description TEXT NULL`, timestamps | Master kategori |
| `suppliers` | `id BIGINT PK`, `name VARCHAR(150)`, `phone VARCHAR(30) NULL`, `address TEXT NULL`, timestamps | Master supplier |
| `products` | `id BIGINT PK`, `sku VARCHAR(50) UNIQUE`, `name VARCHAR(150)`, `category_id BIGINT FK`, `supplier_id BIGINT FK NULL`, `price DECIMAL(14,2)`, `stock INT UNSIGNED`, `minimum_stock INT UNSIGNED`, `description TEXT NULL`, timestamps | Data barang & stok |

### 5.2 Relasi
- `roles` 1—N `users`
- `roles` N—N `permissions` melalui `role_permissions`
- `categories` 1—N `products`
- `suppliers` 1—N `products` (supplier pada barang boleh kosong)

### 5.3 Aturan data
- SKU, email, nama kategori, dan key permission harus unik.
- Foreign key kategori/supplier pada produk menggunakan `RESTRICT` saat delete agar master yang masih dipakai tidak terhapus.
- Setiap jumlah stok nonnegatif. Status dihitung, **tidak disimpan terpisah**: Aman `stock > minimum_stock`, Menipis `stock > 0 AND stock <= minimum_stock`, Habis `stock = 0`. Kelompok perhatian `stock <= minimum_stock` mencakup Menipis dan Habis.
- Tidak ada tabel transaksi stok pada MVP.
- Implementasi database menggunakan **Laravel migrations**. Berkas `schema_inventory.sql` adalah representasi skema untuk keperluan dokumentasi/import SQL, bukan pengganti migrations.

## 6. Konsep desain UI/UX
**Gaya:** dashboard admin sederhana, latar netral, sidebar gelap, kartu putih, aksen indigo, Google Fonts Inter, tombol pill, shadow ringan, tabel dengan border jelas. Pertahankan identitas Inventra dan polish existing, bukan kembali ke renderer mockup.

### 6.1 Rancangan dashboard desktop
```text
┌──────────────────────┬─────────────────────────────────────────────────────────┐
│ INVENTORY APP        │ Dashboard                         Admin • Logout       │
│                      ├─────────────────────────────────────────────────────────┤
│ ▣ Dashboard          │ Ringkasan Inventory                                     │
│ ▤ Barang             │ [Total Barang] [Kategori] [Supplier] [Stok Menipis]    │
│ ◈ Kategori           │                                                         │
│ ◉ Supplier           │ Stok Perlu Perhatian                  Lihat Semua Barang │
│ ▥ Pengguna           │ SKU     Nama Barang       Stok     Minimum     Status    │
│ ⚙ Role & Permission  │ ...     ...               ...      ...         ...       │
│                      │                                                         │
│ [User + Role]        │                                                         │
└──────────────────────┴─────────────────────────────────────────────────────────┘
```

### 6.2 Halaman modul
- **Barang:** judul, tombol Tambah Barang, pencarian SKU/nama, filter Status/Kategori/Supplier, Terapkan/Reset, tabel bordered, pagination configurable, tombol Edit/Hapus sesuai izin, form Tambah/Edit.
- **Kategori:** pencarian nama/deskripsi, filter Penggunaan/Deskripsi, pengurutan, tabel nama/deskripsi/jumlah barang, pagination configurable dan aksi Tambah/Edit/Hapus.
- **Supplier:** pencarian nama/telepon/alamat, filter Penggunaan/Telepon/Alamat, pengurutan, tabel kontak/jumlah barang, pagination configurable dan aksi Tambah/Edit/Hapus.
- **Pengguna:** tabel nama, email, role; filter Role, pagination configurable, hapus satu per satu kecuali akun sendiri; form tambah/edit akun.
- **Role & Permission:** pencarian/filter Role/Memiliki permission dan pengurutan pada daftar role, lalu detail checkbox permission per modul dan tombol Simpan. Role tidak dapat dihapus.

Diagram visual relasi database: `erd_inventory.png`.

Lihat file `dashboard_inventory_preview.html` untuk mockup HTML yang dapat langsung dibuka di browser (UI contoh, bukan aplikasi backend).

## 7. Kebutuhan teknis dan keamanan dasar
- Laravel monolith + Blade templates + Tailwind CSS + MySQL; tidak perlu Redis, queue, API, atau Docker untuk fitur aplikasi.
- Gunakan Tailwind yang sudah tersedia dan build aset lokal melalui Vite; jangan menambahkan Bootstrap atau UI component library.
- Pengecualian dependency yang diminta untuk versi 1.2: **SweetAlert2** melalui npm dan bundle Vite lokal; bukan Bootstrap/SPA atau UI component framework. Tidak memerlukan jQuery, DataTables, atau dependency ikon. Google Fonts hanya untuk font eksternal, bukan CDN JavaScript/CSS aplikasi.
- Pertahankan Fortify yang sudah tersedia untuk backend autentikasi session; halaman login menggunakan Blade template buatan sendiri tanpa Flux atau Blade component.
- Gunakan `auth` middleware dan middleware izin (contoh `permission:products.create`).
- Password disimpan menggunakan hash; session login Laravel, CSRF pada form, validasi server, dan query database melalui Eloquent/Query Builder.
- Pesan error user-friendly; jangan tampilkan stack trace pada produksi (`APP_DEBUG=false`).
- Tidak perlu OTP, email verification, audit trail, IP restriction, dan fitur keamanan enterprise untuk tugas ini.
- Hosting di VPS atau shared hosting yang mendukung Laravel, PHP, dan MySQL.

## 8. Kriteria penerimaan (acceptance criteria)
1. Login benar berhasil; login salah ditolak dengan pesan umum.
2. Pengguna tanpa login tidak dapat membuka `/dashboard`.
3. Admin berhasil tambah, lihat, edit, hapus **barang, kategori, dan supplier**.
4. Staff berhasil menambah/edit barang, tetapi request hapus barang ditolak (`403`).
5. Manager dapat melihat dashboard/daftar barang, tetapi tidak dapat menambah/edit/hapus.
6. Admin dapat mengubah permission Staff/Manager dari UI dan perubahan berlaku pada request berikutnya.
7. Pengguna tidak bisa mengakses endpoint tanpa izin meskipun menebak URL.
8. SKU dan email duplikat ditolak; stok dan harga negatif ditolak.
9. Kategori/supplier yang masih dipakai barang tidak dapat dihapus.
10. Nilai kartu dashboard berasal dari data MySQL dan indikator stok menipis sesuai aturan.
11. Sidebar menyesuaikan permission dan tampil layak di ponsel.
12. Aplikasi dapat diakses dari URL hosting dan akun demo tiap role bisa digunakan.
13. Inter dimuat dari Google Fonts, tidak dari folder font lokal; fallback tetap terbaca saat jaringan font gagal. Semua tombol aksi/pagination/popup pill; card/panel memiliki shadow dan border tabel jelas.
14. Keempat daftar CRUD mendukung 5/10/20/50 baris (default 10); query pencarian/filter bertahan pada pagination, ukuran/filter baru kembali ke halaman 1, parameter invalid ditolak backend.
15. Semua daftar modul memiliki filter relevan sesuai §3.2: Barang status/kategori/supplier; Kategori penggunaan/deskripsi; Supplier penggunaan/telepon/alamat; Pengguna role/cakupan akun; Role nama role/permission DB. Kombinasi pencarian/filter, indikator aktif, pengurutan whitelist yang stabil, Reset, empty state, dan query pagination bekerja. Boundary stok 0/minimum 0, master tanpa barang, NULL/kosong/spasi, perubahan pivot permission, dan parameter invalid tercakup tes. Tautan status dashboard menuju filter Barang sesuai izin.
16. Penghapusan dilakukan satu per satu sesuai permission; akun sendiri dan kategori/supplier yang masih digunakan tidak dapat dihapus. Hapus massal tidak tersedia.
17. SweetAlert2 mengonfirmasi hapus satu per satu dan menampilkan keberhasilan tambah/edit/hapus/simpan permission. Batal tidak mengirim request; status/error tetap memiliki fallback aksesibel.
18. Spinner muncul setelah submit valid/dikonfirmasi, mencegah double-submit, tidak menghilangkan field request, dan pulih setelah navigasi Back/Forward. Seluruh perubahan tetap layak pada ponsel/keyboard/zoom 200%.

## 9. Akun demo dan data awal
Buat minimal **3 akun demo** lewat database seeder untuk penilaian. Contoh identitas (bukan akun aktif sebelum dibuat):

| Role | Email contoh |
|---|---|
| Admin | `admin@inventory.test` |
| Staff | `staff@inventory.test` |
| Manager | `manager@inventory.test` |

Password demo ditentukan saat implementasi, di-hash, dan dicantumkan dalam dokumentasi penilaian (bukan pada repository publik). Siapkan sampel minimal 5 kategori, 5 supplier, dan 15 barang agar dashboard terlihat terisi.

## 10. Deliverables UAS
- Aplikasi Laravel yang berfungsi dan sudah di-hosting, beserta URL.
- Akun demo Admin, Staff, Manager.
- Source code ZIP dan file `.sql` sesuai arahan dosen.
- File **Word** dokumentasi aplikasi yang memuat deskripsi, daftar fitur, screenshot tiap halaman, skema/tabel database, URL hosting, dan akun demo.
- Penamaan file mengikuti format dari dosen: `UAS_KELAS_NIM_NAMA-MAHASISWA`.

## 11. Urutan implementasi per fitur
1. Setup Laravel, koneksi MySQL, migrations, dan seeder role/permission.
2. Tahap awal frontend: F01 Login/Logout nyata, pemeriksaan permission backend, serta F08 layout Blade template + Tailwind tanpa Flux atau Blade component.
3. F02 Dashboard sesuai referensi, dengan statistik dari DB. Siapkan migrations dan data awal inventory minimum agar dashboard bukan mockup; tahap ini tidak mencakup CRUD.
4. F04 Kategori (CRUD).
5. F05 Supplier (CRUD).
6. F03 Barang (CRUD dan validasi stok).
7. F06 Pengguna (Admin).
8. F07 Role & Permission (Admin).
9. Lengkapi navigasi sidebar untuk modul yang sudah tersedia dan uji izin seluruh halaman.
10. Uji semua role, deploy, siapkan akun demo dan dokumentasi Word.
11. Peningkatan versi 1.2: font/tombol/tabel, filter dan pagination, SweetAlert2/loading, serta penghapusan satu per satu telah diterapkan. Hapus massal dibatalkan.

**Definition of Done:** seluruh 18 acceptance criteria terpenuhi dan dokumen serta file UAS siap dikumpulkan. Pengguna mengonfirmasi pengujian browser aman; hasil otomatis terakhir tercatat 217 lulus dan 5 dilewati. Hosting, akses akun demo online, dan kelengkapan deliverables UAS masih perlu diverifikasi.
