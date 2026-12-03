# Desain refactor UI/UX Inventra

Status: desain beserta perluasan filter seluruh modul disetujui pengguna pada 2026-11-21. Pilihan hapus massal atomik disetujui. Implementation plan: `docs/superpowers/plans/2026-11-21-ui-ux-refactor.md`; belum mengizinkan implementasi aplikasi.

## Tujuan dan batas scope

Rapikan UI aktif login, dashboard, Barang, Kategori, Supplier, Pengguna, Role & Permission dengan pola konsisten. Tambahkan pagination configurable dan bulk delete pada empat daftar CRUD. Pertahankan Laravel monolith, Blade inheritance/partial, Tailwind dan vanilla JavaScript; tidak memakai Flux, Blade component atau SPA. Fitur bisnis/RBAC existing tetap berlaku.

Scope ini mengikuti `docs/PRD.md` versi 1.2: font tidak lagi self-hosted, SweetAlert2 merupakan dependency tambahan yang diminta pengguna, pagination bukan lagi 15 tetap, filter terstruktur dan bulk delete merupakan fitur baru. Requirement baru belum diimplementasikan; implementation plan harus membedakan baseline dari target.

## 1. Font Google Fonts Inter

- Muat Inter weights 400/500/600/700 melalui Google Fonts CSS di partial head bersama, dengan display=swap, preconnect fonts.googleapis.com dan fonts.gstatic.com (crossorigin).
- Hapus empat @font-face lokal dari app.css; pertahankan font stack Inter, ui-sans-serif, system-ui, sans-serif.
- Audit seluruh referensi resources/fonts sebelum menghapus empat aset Inter lokal yang memang digantikan; jangan menghapus aset font lain atau file pengguna yang tidak dikenal. Jangan mengedit output build secara manual; rebuild Vite.
- Fonts memerlukan internet dan mengirim request ke Google; bila gagal, fallback tetap terbaca. Aset JS/CSS aplikasi termasuk SweetAlert2 tetap dibundle lokal, bukan CDN.

## 2. Tombol pill, border dan shadow

- Standarkan kelas tombol bersama di stylesheet, bukan component Blade. Terapkan ke button dan anchor yang berfungsi sebagai aksi: tambah/edit/simpan/batal/kembali/cari/reset/logout/pagination serta SweetAlert2 confirm/cancel.
- Radius pill 9999px; icon-only menjadi lingkaran dengan min target 44px, SVG aria-hidden, aria-label nama aksi dan item. Tautan Edit tetap anchor semantik bergaya tombol; Hapus tetap submit button.
- Semua tombol memiliki hover/focus/disabled/loading yang jelas. Tidak memaksa checkbox/select/input menjadi pill.
- Kartu statistik, panel form dan pembungkus tabel memakai shadow ringan konsisten. Tidak memberi shadow per sel tabel atau menurunkan kontras.
- Tabel memiliki border luar dan pemisah baris/kolom terlihat; header berbeda warna, hover lembut, empty state jelas, status tidak mengandalkan warna saja. Horizontal scroll hanya dalam pembungkus tabel.

## 3. Pagination 5/10/20/50

- Berlaku Barang, Kategori, Supplier, Pengguna; default 10. Role hanya tiga tetap dan tabel perhatian dashboard tetap maksimum lima tanpa pagination.
- GET per_page divalidasi integer dan whitelist 5/10/20/50 pada backend. Query page juga divalidasi integer minimum satu. Nilai invalid ditolak dengan pesan jelas; tidak menjalankan query tak terbatas.
- Selector tampil dengan label Tampilkan; tombol Terapkan GET tetap bisa dipakai tanpa JavaScript. Pergantian ukuran kembali ke page 1; pencarian Barang q dipertahankan.
- Link pagination mempertahankan q/per_page, menyajikan Previous/Next/nomor, active/disabled state aksesibel, ringkasan rentang dan total. Gunakan pagination view Blade biasa bila perlu agar tidak membawa Blade component/default style berbeda.
- Tidak menambah DataTables atau library tabel; query server existing cukup.

### Filter terstruktur

- Barang: search SKU/nama + Status Semua/Aman/Menipis/Habis + Kategori + Supplier termasuk Tanpa supplier. Aman: stock > minimum_stock; Menipis: stock >0 AND stock <= minimum_stock; Habis: stock=0. Ketiganya saling eksklusif, dihitung bukan disimpan.
- Gabungkan filter AND; OR SKU/nama wajib dikelompokkan. Filter dijalankan sebelum pagination dan dihitung pada total hasil.
- Kategori: search nama/deskripsi; filter Penggunaan (Semua/Digunakan barang/Belum digunakan) dan Deskripsi (Semua/Terisi/Belum diisi).
- Supplier: search nama/telepon/alamat; filter Penggunaan serta Telepon dan Alamat (masing-masing Semua/Terisi/Belum diisi). Kelengkapan kosong mencakup NULL/string kosong/hanya spasi. Tampilkan jumlah barang terkait pada Kategori/Supplier, dihitung tanpa N+1; penggunaan berasal dari relasi produk, bukan flag baru.
- Pengguna: search nama/email; filter Role database dan Akun (Semua/Akun saya/Akun lainnya). Tidak membuat status aktif fiktif.
- Role: search nama, filter Role dan Memiliki permission berdasarkan pivot 19 permission aktual, bukan config default. Maksimum tiga hasil, tanpa pagination/bulk delete; filter daftar tidak mengubah checklist detail.
- Seluruh daftar memiliki Urutkan: nama A–Z/Z–A; empat CRUD juga terbaru/terlama; Barang juga stok terendah/tertinggi; Kategori/Supplier juga jumlah barang terbanyak/tersedikit. Default nama A–Z, tie-break ID; sort key dipetakan lewat whitelist, bukan interpolasi input ke SQL.
- Dashboard tetap ringkasan; tautan status Aman/Menipis/Habis membuka daftar Barang dengan status terkait jika products.view diizinkan. Tidak mengubah tabel perhatian lima baris menjadi daftar CRUD baru.
- Backend memvalidasi status/ID/tipe parameter, penggunaan, kelengkapan, akun dan sort. URL query mempertahankan pilihan aktif/sort/per_page; Terapkan kembali page1; Reset membersihkan search/filter/page, mengembalikan sort default, mempertahankan per_page valid. Empty state membedakan data kosong dan hasil filter kosong. Tampilkan label/chip filter aktif dan jumlah hasil/total sesuai izin pada semua daftar.
- Toolbar berlabel dan responsif, menampilkan total hasil, tidak membutuhkan JavaScript untuk GET filter. Perubahan filter/page menghapus checklist.

## 4. Pilihan baris dan bulk delete atomik

- Empat modul: Barang/Kategori/Supplier/Pengguna. Role tidak bisa dihapus dan tidak punya selection.
- Checkbox per baris dan pilih semua pada halaman aktif; header indeterminate bila sebagian terpilih. Tidak ada pemilihan seluruh hasil lintas halaman. Navigasi/filter/page-size menghapus selection; jumlah pilihan dan tombol Hapus Pilihan terlihat jelas.
- Hanya user dengan permission modul.delete melihat dan menjalankan bulk action. Akun sendiri tidak selectable, backend tetap menolak bila ID dimanipulasi.
- Satu endpoint DELETE bulk per modul, route statis didefinisikan sebelum wildcard ID. Body ids array required, min1/max50, integer/distinct dan seluruh record harus ada saat transaksi berjalan. Tidak mengandalkan tampilan untuk authorization.
- CSRF dan method spoofing tetap dipakai. Tidak ada nested form: form bulk terpisah dengan checkbox memakai atribut form; single-delete forms tetap independen.
- Dalam transaksi, ambil/lock record target urut ID untuk pemeriksaan existence dan aturan bisnis. Jika satu ID hilang, kategori/supplier terpakai, atau akun sendiri, rollback seluruh pilihan, tampilkan alasan dan item bermasalah. Jangan menghapus sebagian.
- FK RESTRICT existing tetap aktif untuk melindungi race referensi produk. Tangkap hanya constraint conflict yang dikenal, rollback dahulu lalu beri pesan user-friendly; exception tidak dikenal tidak disamarkan sebagai sukses.
- Successful bulk response redirect ke route daftar bernama dengan status jumlah dihapus. Setelah sukses mulai page1 untuk menghindari halaman kosong setelah delete. Bila view permission tidak ada, gunakan 204 sesuai pola existing. Error tidak diarahkan ke URL arbitrary dari body.
- Tidak menambah service generic CRUD. Reuse local pattern seperlunya tanpa mencampur aturan kategori/supplier/user.

## 5. SweetAlert2

- Tambahkan hanya dependency sweetalert2 melalui npm; konfirmasi versi stabil/API melalui dokumentasi resmi saat menulis plan. Import via Vite, tanpa jQuery/CDN.
- Ganti window.confirm existing dengan SweetAlert2 untuk single/bulk delete: pesan jumlah/nama aman, tombol Batal/Hapus pill, default fokus Batal, focus restore dan keyboard accessible. Batal tidak mengirim request dan tidak memulai loading.
- Semua keberhasilan tambah/edit/hapus/bulk delete/simpan permission memakai session status existing sebagai sumber pesan. JS membaca teks aman dari markup/data JSON yang di-escape, tidak menyisipkan data pengguna melalui Swal html. Tampilkan satu success alert per response, bukan inline dan popup ganda.
- Pertahankan inline status role=status sebagai fallback ketika JS tidak tersedia/gagal; sembunyikan hanya setelah popup berhasil diinisialisasi. Error validasi tetap inline dekat field, ringkasan tetap bisa dibaca; error bulk dapat memakai SweetAlert2 bersama fallback inline.
- Jika JS tidak tersedia, jangan mengirim aksi hapus tanpa konfirmasi: single/bulk delete buttons nonaktif sampai handler terpasang, dengan noscript penjelasan. Operasi tambah/edit/read tetap server-rendered.

## 6. Loading/spinner dan state submit

- Satu pengendali submit menangani validasi HTML, confirmation async, selection dan loading; hindari listener ganda atau submit rekursif.
- Submit baru loading setelah form valid dan pengguna menyetujui jika destruktif. Tampilkan spinner plus Memproses…, aria-busy, cegah submit ganda. Jangan disable fields CSRF/method/checkbox hingga nilainya hilang dari request.
- Pertahankan semantik submitter saat memakai requestSubmit; guard flag melewati confirm kedua. Jangan form.submit yang melewati validasi tanpa alasan.
- Pergantian halaman/list GET serta pagination menampilkan indikator navigasi ringan; tidak ada spinner pada sekadar membuka dialog atau tindakan yang dibatalkan.
- Reset semua state busy/disabled pada pageshow termasuk browser back-forward cache; native dialog sidebar existing tidak boleh rusak.
- Reduced motion: spinner dapat menjadi indikator statis dengan teks tetap; tidak memakai animasi sebagai satu-satunya tanda.

## 7. Pengujian dan penerimaan

- Pest: pilihan per_page valid/default/invalid, page invalid, jumlah hasil/link query, bulk sukses empat modul, missing/duplicate/malformed IDs, >50 IDs, permission/guest, self-delete, kategori/supplier terpakai, tidak ada partial delete, hanya target IDs hilang, record non-target tetap.
- Tes filter setiap modul: kombinasi AND dengan OR search yang dikelompokkan, boundary stok, relasi tanpa barang, NULL/kosong/spasi, akun sendiri/lainnya, permission role dari pivot yang berubah, sort whitelist/tie-break, query persistence/reset, total hasil dan empty state. Uji tautan status dashboard serta izin langsung. Tes daftar/filter/pagination tidak boleh melemahkan RBAC existing atau membocorkan data pengguna/secret. Pertahankan enam legacy settings failures sebagai known issue terpisah sampai diminta perbaikan.
- Browser: semua halaman aktif, ukuran 375/768/1440px, zoom200%, keyboard/screen reader labels, pill termasuk pagination/Swal, Google Inter dan offline fallback, border/shadow, selection/indeterminate/reset, batal versus confirm, loading/double-submit/BFCache/reduced-motion, sukses single popup, error fallback, password tidak terpapar.
- Build Vite, Blade cache/clear, Pint PHP yang berubah dan seluruh suite terdampak. Tidak mengklaim concurrency MySQL dibuktikan SQLite tests.
- Dilarang menulis/menghapus data demo atau mengubah RBAC lokal untuk browser tanpa izin spesifik pengguna; gunakan DB tes dan data uji yang diizinkan.

## Matriks permintaan pengguna

| Permintaan | Bagian |
|---|---|
| Inter melalui Google Fonts, bukan folder | 1 |
| Semua button pill | 2,5 |
| Pagination pilih 5/10/20/50 | 3 |
| Filter profesional seluruh daftar Barang/Kategori/Supplier/Pengguna/Role serta tautan status dashboard | 3, Filter terstruktur |
| Checklist hapus massal atomik | 4 |
| SweetAlert2 confirm dan informasi sukses | 5 |
| Spinner saat loading | 6 |
| Shadow card/table/panel | 2 |
| Border tabel jelas | 2 |
| Edit/hapus button/icon | 2 |
| Dependency sesuai, bukan library berlebihan | 3,5 |

Seluruh permintaan tercakup. Tidak ada kode aplikasi berubah pada tahap desain. Berikutnya: pengguna review desain ini, lalu susun implementation plan rinci dengan exact files, kode dan tes per task.
