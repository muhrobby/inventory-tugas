# Spesifikasi Login–Dashboard Inventra

Status: disetujui pengguna pada 2026-11-20; menjadi acuan implementation plan.

## 1. Tujuan dan sumber

Bangun alur login, dashboard, dan logout yang berfungsi dengan database, menggunakan UI Inventra buatan sendiri. Sumber kebutuhan: `docs/PRD.md` versi 1.1, `docs/schema_inventory.sql`, dan `docs/dashboard_inventory_preview.html`. Referensi HTML menentukan arah visual, bukan renderer aplikasi.

Keputusan disetujui: Blade template biasa + Tailwind, tanpa Bootstrap, Flux, atau Blade component. Tidak ada perubahan kode aplikasi pada tahap penyusunan spesifikasi.

## 2. Batas tahap

Termasuk:
- Form login email/password, validasi server, error umum berbahasa Indonesia, autentikasi session nyata, pembatasan percobaan login, dan logout POST.
- Proteksi dashboard menggunakan autentikasi dan permission `dashboard.view` dari database.
- Layout autentikasi dan aplikasi, sidebar responsif, header pengguna/role, serta dashboard dengan angka database.
- Migrations dan seed minimum untuk tujuh tabel inti PRD; akun demo Admin, Staff, Manager; minimal lima kategori, lima supplier, dan 15 barang.
- Tes perilaku auth, permission, perhitungan dashboard, serta checklist browser desktop/mobile.

Tidak termasuk: CRUD master data, manajemen pengguna, editor permission, deployment, dokumen Word, registrasi, lupa password, email verification, 2FA, grafik kompleks, atau mutasi stok. Seluruh acceptance criteria MVP tetap berlaku untuk tahap lanjutan, bukan diklaim selesai pada tahap ini.

## 3. Arsitektur minimum

- Pertahankan Laravel 13 dan Fortify terpasang. Fortify tetap menangani login, throttling, session, dan logout; jangan membuat autentikasi paralel.
- Gunakan Blade inheritance dan partial: `@extends`, `@section`, `@yield`, `@include`. Jangan memakai tag `<x-...>`, `@component`, class component, atau `<flux:...>`.
- Gunakan Tailwind terpasang dan Vite untuk aset lokal. JavaScript biasa hanya untuk sidebar dan interaksi UI ringan. Tidak menambah framework atau dependency.
- Dashboard cukup satu controller dengan query Eloquent/Query Builder. Tidak perlu service, repository, API, cache permission khusus, atau chart library.
- Role dan permission mengikuti SQL, bukan pemeriksaan role hardcode di view. Gunakan pemeriksaan permission yang sama untuk backend dan menu. Perubahan permission DB berlaku pada request berikutnya.

## 4. Struktur tampilan

| Path | Tanggung jawab |
|---|---|
| `resources/views/layouts/auth.blade.php` | Dokumen HTML dan area konten autentikasi |
| `resources/views/layouts/app.blade.php` | Dokumen HTML, sidebar, header, area konten aplikasi |
| `resources/views/partials/head.blade.php` | Metadata, judul, viewport, pemuatan aset Vite |
| `resources/views/partials/sidebar.blade.php` | Identitas Inventra, menu berdasarkan izin, profil bawah |
| `resources/views/partials/header.blade.php` | Breadcrumb, tombol menu, nama/role, form logout |
| `resources/views/partials/alerts.blade.php` | Pesan session dan error umum yang dapat dibaca teknologi bantu |
| `resources/views/pages/auth/login.blade.php` | Form login memakai layout auth |
| `resources/views/dashboard.blade.php` | Empat kartu, tabel perhatian, ringkasan stok |
| `resources/css/app.css` | Entry Tailwind dan token visual Inventra |
| `resources/js/app.js` | Interaksi sidebar tanpa renderer halaman JavaScript |

Pakai SVG inline dari referensi jika diperlukan. Jangan membuat sistem ikon, component input, atau component kartu. Semua nama, email, role, dan data barang dirender dengan escaping Blade.

## 5. Autentikasi dan route

- `/` mengarahkan tamu ke login dan pengguna terautentikasi ke dashboard; tanpa landing page starter.
- GET `/login`: halaman login Inventra. POST login tetap route Fortify, dengan field `email` dan `password`, CSRF, label eksplisit, `autocomplete="email"` dan `autocomplete="current-password"`.
- Login berhasil menuju `/dashboard`; pengguna tanpa permission dashboard menerima 403, bukan redirect berulang.
- Login gagal menampilkan pesan umum tanpa membedakan email tidak terdaftar dan password salah. Email boleh dipertahankan melalui old input; password tidak pernah dipertahankan.
- Tidak ada registrasi, lupa password, atau remember-me pada form minimum. Nonaktifkan fitur reset password Fortify yang masih aktif di starter.
- GET `/dashboard`: tamu diarahkan ke login; pengguna tanpa izin menerima 403; pengguna berizin menerima data DB. Tidak mensyaratkan email verification.
- POST `/logout`: CSRF, mengakhiri session, kembali ke login. GET tidak menjalankan logout.
- Audit dan nonaktifkan route settings starter yang tidak termasuk MVP agar UI Flux lama tidak tetap dapat dibuka. Jangan menghapus test lama tanpa persetujuan; sesuaikan assertion untuk route yang sengaja dinonaktifkan.

## 6. Desain login

Login belum punya mockup khusus; turunkan desain dari identitas dashboard. Latar `#f5f7fc`, kartu putih dengan border lembut dan radius sekitar 13px, nama Inventra, judul `Masuk`, deskripsi singkat, field Email/Password, tombol biru `Masuk`. Lebar kartu maksimum sekitar 420px, padding nyaman pada layar 375px. Tidak perlu ilustrasi, animasi, social login, atau dependency baru. Tampilkan error di dekat field dan ringkasan bila diperlukan; jangan memakai toast sebagai satu-satunya penjelasan kegagalan.

## 7. Desain dashboard

- Sidebar desktop 244px, navy `#14213d`; aktif `#334b82`; aksen biru `#4665d9`; konten `#f5f7fc`; kartu putih; teks utama `#1a2742`.
- Header sekitar 82px desktop dan 64px mobile. Profil berasal dari user login, bukan `Administrator` hardcode; inisial dapat memakai `User::initials()` yang sudah ada.
- Konten desktop memiliki padding sekitar 42px dan maksimum 1550px. Empat kartu satu baris pada layar besar, dua kolom pada layar lebih kecil. Panel ringkasan stok berada di kanan tabel pada layar besar, turun ke bawah saat ruang sempit.
- Judul `Dashboard`, deskripsi `Pantau kondisi barang dan stok inventory secara ringkas.`. Hilangkan chip `UI PREVIEW`, angka contoh, dan catatan bahwa data belum terhubung backend.
- Sidebar memuat Dashboard, Barang, Kategori, Supplier, Pengguna, Role & Permission sesuai izin. Grup Administrasi hilang jika tidak memiliki menu berizin.
- Modul belum tersedia: menu berizin tampil sebagai teks noninteraktif berlabel `Segera tersedia`; tanpa `href="#"`, handler toast palsu, atau route CRUD sementara. Setelah route nyata tersedia, tahap lanjutan menggantinya dengan tautan bernama.
- Tombol `Lihat Semua Barang` hanya menjadi tautan jika user punya `products.view` dan route `products.index` sudah tersedia. Pada tahap ini, gunakan keterangan noninteraktif `Daftar barang segera tersedia` bagi user berizin. Ini penundaan eksplisit atas bagian F02 tersebut, bukan klaim F02 sepenuhnya selesai.

## 8. Kontrak data dan perhitungan

Controller memasok angka integer `totalProducts`, `totalCategories`, `totalSuppliers`, `lowStockCount`, `safeStockCount`, `thinStockCount`, `emptyStockCount`, serta koleksi `attentionProducts` dengan field `sku`, `name`, `stock`, `minimum_stock`.

- `totalProducts`: jumlah record produk, bukan jumlah unit stok.
- `lowStockCount`: jumlah produk dengan `stock <= minimum_stock`.
- `safeStockCount`: `stock > minimum_stock`.
- `thinStockCount`: `stock > 0 AND stock <= minimum_stock`.
- `emptyStockCount`: `stock = 0`.
- Ketiganya saling eksklusif; jumlahnya sama dengan `totalProducts`. `lowStockCount = thinStockCount + emptyStockCount`.
- `attentionProducts`: filter `stock <= minimum_stock`, urut `stock ASC`, lalu `sku ASC`, limit 5. Status `Habis` jika nol, selain itu `Menipis`. Jangan simpan status sebagai kolom DB.
- Persentase ringkasan: total nol menghasilkan 0%; selain itu `count / totalProducts * 100`, pembulatan hanya untuk tampilan. Label jumlah tetap terlihat; warna bukan satu-satunya penanda.
- DB kosong: empat kartu bernilai nol, tabel menampilkan `Belum ada barang yang perlu perhatian.`, ringkasan tanpa pembagian nol.

## 9. Database dan data awal

Ikuti tujuh tabel inti beserta panjang kolom, unique, foreign key, nullability, decimal, dan indeks pada SQL. Migrations tetap sumber implementasi. Jangan mengimpor SQL di samping migrations atau menjalankan `migrate:fresh` pada database pengguna.

Pengguna starter belum memiliki `role_id`. Implementation plan harus memeriksa schema/data nyata dan menetapkan migrasi bertahap: buat role, tambah FK nullable sementara, isi role akun lama secara eksplisit tanpa memberikan Admin otomatis, lalu wajibkan role. Jangan mengubah migration yang sudah dijalankan untuk memaksa schema baru. Kolom teknis starter seperti `email_verified_at` boleh tetap ada dan tidak perlu dihapus demi kesamaan kosmetik.

Seeder role/permission mengikuti 19 permission dan matriks SQL. Seeder demo dijalankan eksplisit di lingkungan lokal/testing, bukan otomatis pada produksi. Password demo berasal dari konfigurasi environment lokal, di-hash, tidak ditulis di dokumen/repository atau ditampilkan di UI. Seeder yang dijalankan ulang tidak boleh mereset password akun yang sudah ada atau mengubah permission yang telah disesuaikan admin. Detail strategi seed idempotent wajib dijelaskan pada implementation plan.

## 10. Aksesibilitas dan responsivitas

- `lang="id"`, judul halaman jelas, landmark header/nav/main, skip link, fokus keyboard terlihat.
- Sidebar mobile membuka/menutup dengan tombol, `aria-expanded` sinkron, Escape menutup, fokus kembali ke pemicu. Fokus tidak masuk sidebar tersembunyi; sidebar overlay mengelola fokus dan mencegah interaksi konten belakang selama terbuka.
- Resize ke desktop menghapus state mobile yang bisa meninggalkan scroll terkunci atau konten inert.
- Nama pengguna panjang tidak merusak header. Tabel memiliki header kolom dan overflow horizontal lokal, bukan seluruh halaman.
- Periksa 375px, 768px, dan 1440px, termasuk zoom 200%, navigasi keyboard, serta preferensi reduced motion.

## 11. Validasi yang harus dirinci pada plan

- Pest: login benar/salah/input kosong/throttling; logout dan tamu; dashboard 403 tanpa izin; izin berubah pada request berikutnya; identitas pengguna di view; sidebar sesuai izin.
- Pest: total record versus unit, batas stok sama minimum, stok nol dengan minimum nol, total lebih dari lima barang perhatian, urutan stabil, data kosong, serta ringkasan tidak menghitung ganda.
- Audit frontend aktif bebas Flux, Blade component, import Flux CSS, directive Flux, dan navigasi Livewire. Package terpasang tidak perlu dihapus pada tahap ini.
- Periksa route list, build aset, kompilasi Blade, tes terdampak, dan lint PHP jika kode PHP berubah. Jangan menghapus test untuk mendapat hasil hijau.
- Review visual browser dibanding referensi; HTTP test dan build saja tidak membuktikan layout benar.

## 12. Urutan dan kriteria selesai tahap

Urutan implementation plan: audit starter dan baseline; fondasi data/RBAC minimum; aset dan layout template; login/logout; query serta dashboard; navigasi responsif dan pembersihan referensi starter; pengujian integrasi dan browser.

Selesai tahap bila tiga akun role dapat login/logout, dashboard terlindungi dan menampilkan DB nyata, UI sesuai referensi pada desktop/mobile, tidak ada Flux/Blade component pada view aktif, serta validasi relevan lulus. CRUD, editor permission, tautan daftar barang, hosting, dan deliverable UAS tetap pekerjaan lanjutan.

## 13. Kondisi repository terverifikasi saat eksplorasi

- Laravel 13.43.0, Fortify 1.43.0, Livewire 4.4.8; `package.json` memuat Tailwind 4, tidak memuat Bootstrap.
- Starter memiliki `User`, migrations teknis, login Fortify, route dashboard view statis, dan route settings Livewire. Modul inventory/RBAC belum memiliki model/migrations pada hasil inspeksi.
- `.ai/rules` belum ada sebelum perubahan dokumentasi ini. `docs/memory.md` kemudian berisi kerangka setup yang belum sesuai kondisi aplikasi; pembaruan sesi menyelaraskannya.
- Direktori bukan Git repository. Tidak membuat repository, worktree, atau commit tanpa permintaan pengguna.
