# Desain Berkas UAS dan Deployment VPS Inventra

Tanggal: 2026-11-21
Status: spesifikasi tertulis disetujui pengguna; dua implementation plan disusun pada 2026-11-21, belum dieksekusi.

## 1. Tujuan dan hasil

Menghasilkan SQL yang mencerminkan implementasi inventory, laporan Markdown siap dipindahkan ke Word, serta konfigurasi container siap dikonfigurasi untuk VPS/Dokploy dengan MySQL eksternal. Tidak mengubah fitur aplikasi dan tidak menjalankan deployment atau menulis database server selama penyusunan dokumen/rencana.

Pisahkan implementation plan menjadi dua keluaran independen:
1. Berkas SQL dan laporan UAS.
2. Container produksi dan panduan deployment.

## 2. Sumber kebenaran

- `database/migrations/0001_01_01_000000_create_users_table.php`.
- `database/migrations/2026_11_20_030659_create_inventory_access_tables.php`.
- `database/migrations/2026_11_20_030702_add_inventory_role_to_users_table.php`.
- `database/migrations/2026_11_20_030706_create_inventory_catalog_tables.php`.
- Seeder/config permission aktual, routes, controller, Form Request, dan views untuk fitur serta halaman laporan.
- Skema MySQL aktual dibaca tanpa memodifikasi data; bila berbeda dari migrations, jelaskan perbedaan sebelum menyatakan SQL konsisten.
- PRD menjadi acuan ruang lingkup, bukan pengganti kode aktual.

Inspeksi awal mengonfirmasi Laravel `13.43.0`, Fortify `1.43.0`, tujuh tabel fitur, dan tabel teknis Laravel. Direktori bukan repository Git; tidak membuat repository atau commit tanpa permintaan.

## 3. SQL UAS

Perbarui `docs/schema_inventory.sql`, bukan membuat skema tandingan.

- Memuat tepat tujuh tabel fitur: `roles`, `permissions`, `role_permissions`, `users`, `categories`, `suppliers`, `products`.
- Cocokkan tipe, panjang, unsigned, nullable, default, primary key, unique/index, charset/collation yang relevan, serta aturan foreign key dengan hasil migrations/MySQL aktual. Nama constraint/index mengikuti hasil implementasi.
- `users` tetap masuk karena dipakai fitur Pengguna dan RBAC, meskipun berasal dari migration Laravel. Kolom `email_verified_at` nullable dan `remember_token` nullable tetap dimuat karena ada pada implementasi, tanpa mengklaim tersedia fitur verifikasi email.
- `users.role_id` wajib dan `RESTRICT`; `products.category_id` wajib dan `RESTRICT`; `products.supplier_id` nullable dan `RESTRICT`; kedua FK pivot menggunakan `CASCADE`.
- Pivot memakai primary key gabungan. Jangan menambah timestamps pivot atau kolom status stok.
- Data awal hanya tiga role, 19 permission beserta label aktual dan pivot default sesuai seeder/config project. Jangan mengekspor permission pengguna yang sedang diuji sebagai default baru.
- Jangan menyertakan akun/password, hash pengguna lokal, data bisnis lokal, `DROP TABLE`, atau mematikan pemeriksaan FK untuk menutupi kesalahan.
- Tidak memuat tabel teknis: `migrations`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
- SQL untuk import mandiri pada database kosong khusus dokumentasi/penilaian. SQL bukan bootstrap deployment: jangan import lalu menjalankan migrations pada database yang sama karena migration history tidak tersedia.

### Validasi SQL

Bandingkan tujuh tabel hasil import SQL dengan tujuh tabel hasil migrations pada dua database MySQL sekali pakai. Periksa metadata kolom, unique/index, dan FK, bukan hanya keberhasilan parsing. Periksa jumlah role/permission/pivot, pelanggaran unique/FK, nullable supplier, dan aturan delete `RESTRICT`/`CASCADE`. Jangan memakai database lokal aktif atau server eksternal pengguna sebagai target pengujian. Bila MySQL/Docker pengujian tidak tersedia, tandai validasi runtime belum dilakukan.

## 4. Laporan Markdown

Buat `docs/laporan-uas.md` sebagai satu laporan agar mudah dipindahkan ke Word:

- Identitas mahasiswa, kelas, NIM, judul dan tujuan tugas; kolom yang perlu diisi pengguna diberi label jelas.
- Deskripsi masalah, solusi Inventra, teknologi, dan batas MVP: satu lokasi, perubahan stok melalui edit barang, tanpa jurnal transaksi dan tanpa hapus massal.
- Daftar fitur aktual F01–F08, tiga role, matriks izin default dan kemampuan Admin mengubah izin Staff/Manager.
- Skema relasi Mermaid dan penjelasan kardinalitas, FK, `RESTRICT`/`CASCADE`, serta supplier opsional.
- Kamus data seluruh kolom pada tujuh tabel: tipe, nullable, default, kunci dan fungsi. Bedakan validasi aplikasi dari constraint DB, khususnya batas nilai harga.
- Catatan singkat tabel teknis Laravel sebagai kebutuhan runtime yang tidak dimasukkan ke SQL/laporan tabel fitur.
- Penjelasan filter, pagination 5/10/20/50, status stok eksklusif, SweetAlert2 dan loading sesuai implementasi aktual.
- Template screenshot berurutan: login; dashboard; daftar/tambah/edit Barang; daftar/tambah/edit Kategori; daftar/tambah/edit Supplier; daftar/tambah/edit Pengguna; daftar Role & Permission dan detail pengaturan; contoh filter/pagination; konfirmasi hapus dan notifikasi sukses; validasi; tampilan Staff/Manager; sidebar/dashboard ponsel; bukti aplikasi online.
- Setiap slot screenshot mempunyai nomor, judul, role, route yang diverifikasi, instruksi pengambilan dan caption. Tidak mengklaim gambar sudah diambil; hindari data pribadi dan password.
- Bagian hasil pengujian membedakan hasil otomatis terdahulu, konfirmasi pengguna dan pengujian deployment yang belum dijalankan.
- Tempat URL hosting dan akun demo penilaian; password hanya diisi pengguna pada salinan privat Word, bukan disimpan pada Markdown repository.

## 5. Deployment produksi

### Arsitektur

Satu service `app`, PHP dengan Apache produksi, MySQL berada di server eksternal pengguna. Gunakan multi-stage build untuk Composer dan Vite; runtime tidak memerlukan Node, worker queue, Redis, atau container MySQL. Dokploy dapat meneruskan domain/HTTPS ke port internal 80; akses host tetap tersedia pada port 8002.

### Berkas yang direncanakan

- `docker-compose.yml`: service, environment, volume, healthcheck, network dan limit.
- `Dockerfile`: build dependencies/aset dan image runtime produksi.
- `.dockerignore`: mengecualikan `.env`, secret, dependency/build/cache lokal yang tidak diperlukan, backup dan log.
- `.env.production.example`: template tanpa secret nyata, terpisah dari environment lokal.
- `docs/deployment-vps.md`: langkah Docker Compose dan Dokploy, konfigurasi DB eksternal, backup/migrations/seed opsional, verifikasi serta rollback image.
- Konfigurasi Apache/PHP dan entrypoint hanya bila diperlukan; rencana harus menentukan path tepat. Jangan mengasumsikan direktori baru boleh dibuat tanpa persetujuan; utamakan berkas root atau konfigurasi yang ditulis saat Docker build.
- `bootstrap/app.php` hanya bila konfigurasi trusted proxy diperlukan agar HTTPS/login bekerja melalui Dokploy; batasi proxy terpercaya berdasarkan lingkungan, bukan percaya seluruh pengirim tanpa penjelasan risiko.

### Kontrak environment dan resource

- External network bernama tepat `dokploy-network`, dinyatakan `external: true`.
- Port host `8002`, port container `80`.
- `mem_limit: ${APP_MEM_LIMIT:-512m}`. Batas 512 MB berlaku pada container aplikasi, bukan proses build maupun server MySQL eksternal.
- PHP `memory_limit` dan jumlah worker Apache dibatasi agar tidak melampaui anggaran container; nilai akhir dan pemeriksaan beban ringan harus ada dalam implementation plan.
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_LOCALE=id`, `APP_URL` dari pengguna, `APP_KEY` wajib dan persisten antar-redeploy.
- `DB_CONNECTION=mysql`; `DB_URL` dari environment diteruskan eksplisit ke container. Alternatif `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`; `DB_URL` jika terisi mengambil prioritas. Karakter khusus pada kredensial URL harus percent-encoded.
- Tidak membuat/mengisi secret pada build; tidak menyalin `.env` ke image. `.env` Compose dipakai untuk substitusi, bukan dianggap otomatis tersedia di container.
- Volume bernama menyimpan `storage`; `bootstrap/cache` writable dan cache konfigurasi dibangun saat runtime setelah environment terpasang. Log menuju stderr dengan rotasi log Docker.
- Default session/cache database tetap didukung melalui migrations project. Tidak mengimpor SQL UAS ke DB deployment.
- Healthcheck `/up`, restart policy, dan tidak ada migrasi/seeding otomatis setiap container restart.

### Versi PHP

Pengguna meminta PHP stabil terbaru. Halaman resmi PHP yang dibaca pada 2026-11-21 menampilkan PHP 8.6 sebagai rilis terbaru, sementara project lokal berjalan pada 8.5. Karena itu jangan otomatis menyebut 8.5 versi terbaru.

Sebelum memilih tag final: konfirmasi rilis stabil di php.net, ketersediaan tag image PHP resmi, `composer.lock` production platform requirements, ekstensi, build, dan tes project pada versi tersebut. Pin tag versi eksplisit yang terverifikasi; jangan memakai `latest`, RC atau nightly. Jika versi terbaru tidak kompatibel/imagenya belum tersedia, catat blocker dan minta persetujuan sebelum fallback. Jangan mengubah dependency atau lockfile agar lolos tanpa izin.

### Keamanan DB dan operasional

- Koneksi antarserver perlu jalur privat/VPN atau TLS terverifikasi; jangan membuka MySQL untuk seluruh internet. Pengguna mengatur firewall, CA dan akun DB khusus aplikasi dengan hak minimum sesuai kebutuhan runtime/migrations.
- Tidak menyimpan URL DB nyata atau password pada source, laporan, log, maupun plan.
- `APP_KEY` dibuat satu kali melalui command operasional dan disimpan privat, tidak diganti otomatis ketika restart.
- Backup DB server sebelum migration deployment. Migration dilakukan eksplisit oleh operator; seeder akses/demo hanya dijalankan dengan izin dan password privat karena dapat mengubah data/permission.
- Tidak menggunakan `migrate:fresh`, menghapus volume, atau rollback schema otomatis.

## 6. Kriteria selesai

1. SQL tujuh tabel konsisten dengan implementasi dan hasil validasi dicatat jujur.
2. Laporan Markdown memiliki seluruh kamus data, relasi, fitur dan slot screenshot; siap diedit ke Word, bukan klaim dokumen Word sudah dibuat.
3. Compose memakai DB eksternal, network/port/limit sesuai kontrak dan environment jelas.
4. Image berhasil dibangun dan diuji pada PHP terbaru terverifikasi; `composer check-platform-reqs --no-dev`, assets dan healthcheck lulus, atau blocker tercatat tanpa klaim siap deploy terverifikasi.
5. Compose config diperiksa memakai nilai dummy, tanpa mencetak secret. Runtime, persistensi storage, route login/dashboard dan HTTPS proxy diperiksa bila lingkungan tersedia.
6. Tidak ada modifikasi DB lokal/server, deployment VPS, dependency upgrade, fitur baru atau pengambilan screenshot otomatis tanpa izin tambahan.
7. `docs/memory.md` mencatat status, validasi dan langkah berikutnya.

## 7. Referensi dokumentasi

- https://www.php.net/downloads.php
- https://www.php.net/releases/
- https://docs.docker.com/reference/compose-file/services/
- https://docs.docker.com/reference/compose-file/networks/
- https://laravel.com/docs/13.x/deployment
- https://laravel.com/docs/13.x/database#configuration-using-urls

Dokumentasi Laravel 13 dan Docker Compose ditelusuri melalui Boost/Context7 saat penyusunan desain. Halaman PHP masih harus diperiksa ulang saat memilih tag implementasi.
