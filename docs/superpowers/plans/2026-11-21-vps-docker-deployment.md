# VPS Docker Deployment Implementation Plan

> **For agentic workers:** gunakan `superpowers:executing-plans` untuk menjalankan checklist. Jangan deploy atau menulis ke database server tanpa izin operator.

**Goal:** Menyediakan deployment minimum Inventra di Dokploy: container aplikasi, port host `8002`, batas runtime `512m`, network `dokploy-network`, dan MySQL eksternal.

**Architecture:** Satu image PHP-Apache menyajikan Laravel dari `public/` dengan aset Vite. Compose meneruskan konfigurasi DB dari environment dan mempertahankan `storage` pada named volume. Dokploy menangani HTTPS/reverse proxy. Migration dijalankan operator secara manual, bukan saat container start.

**Security baseline:** Rahasia hanya diberikan saat runtime; jangan masukkan `.env` atau `APP_KEY` ke image. Gunakan akun MySQL khusus aplikasi dan batasi akses DB ke host aplikasi; jangan publikasikan port DB. Jangan gunakan `APP_DEBUG=true`, `migrate:fresh`, atau `down -v` pada deployment.

**Spec:** `docs/superpowers/specs/2026-11-21-uas-deployment-design.md`, §5–7.

## Kontrak

- Compose service `app`; host port `8002` → container port `80`.
- External network bernama tepat `dokploy-network`.
- Runtime memory limit `512m`; tidak membatasi kebutuhan saat image build.
- `APP_KEY` wajib, rahasia, dan tetap sama saat redeploy. `APP_URL` wajib memakai URL domain.
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_LOCALE=id`, `DB_CONNECTION=mysql`.
- DB MySQL eksternal lewat `DB_URL` atau `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD`.
- Storage persisten, restart policy, dan healthcheck `/up`.
- Tidak ada migration atau seeding otomatis. Backup DB sebelum migration.
- HTTP publik tidak dianggap aman: aktifkan HTTPS pada Dokploy sebelum login; cookie secure tetap aktif.
- Tidak mengubah dependency/lockfile, `.env` lokal, atau melakukan deploy/DB write tanpa izin.

## File map

| File | Tugas |
|---|---|
| `Dockerfile` | Build aset dan image PHP-Apache produksi |
| `.dockerignore` | Keluarkan `.env`, storage lokal, dependencies, dan file yang tak perlu |
| `docker-entrypoint.sh` | Validasi environment dan siapkan cache runtime |
| `docker-compose.yml` | Port, environment, volume, healthcheck, resource, network |
| `.env.production.example` | Nama environment deployment tanpa secret |
| `docs/deployment-vps.md` | Langkah deploy, migration, dan smoke check minimum |
| `docs/memory.md` | Status aktual dan hasil verifikasi |

## Task 1: Build image aplikasi

**Files:** `Dockerfile`, `.dockerignore`, `docker-entrypoint.sh`.

- [ ] **1. Periksa versi dan kemampuan lokal.** Baca `docs/memory.md`, `.ai/rules/index.md`, aturan yang cocok, `composer show --direct`, `package.json`, dan lockfiles. Periksa versi PHP/Node yang kompatibel dengan lockfiles serta ketersediaan tag resmi. Jalankan `docker version` dan `docker compose version`. Jangan mengubah dependency atau memakai `--ignore-platform-reqs`; catat blocker jika Docker atau tag yang kompatibel tidak tersedia.
- [ ] **2. Buat `.dockerignore`.** Pastikan minimal mengecualikan `.env`, `.env.*`, `vendor`, `node_modules`, `public/hot`, `storage`, `bootstrap/cache/*.php`, `.git`, dan file backup/archive. Jangan mengecualikan `package-lock.json` atau `composer.lock`.
- [ ] **3. Buat Dockerfile multi-stage.** Build frontend dengan `npm ci` dan `npm run build`; install dependency PHP dari `composer.lock` memakai `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`; verifikasi `composer check-platform-reqs --no-dev`. Image final memakai PHP-Apache stabil yang lolos pemeriksaan tersebut, menyajikan `public/`, mengaktifkan rewrite, dan tidak mengandung `.env` maupun key. Tambahkan hanya ekstensi PHP yang dibutuhkan hasil platform check. Tidak perlu image test khusus atau tuning worker untuk target minimum.
- [ ] **4. Buat entrypoint kecil.** Fail-fast jika `APP_KEY` atau `APP_URL` kosong. Siapkan direktori Laravel, atur ownership storage/cache untuk worker web, lalu bangun config/route/view cache. Jangan membuat key, menjalankan migration/seed, atau menghubungi DB saat startup. Pertahankan permission ketat; jangan gunakan `chmod 777`.
- [ ] **5. Verifikasi image lokal.** Build target aplikasi, cek `public/build/manifest.json`, `sh -n docker-entrypoint.sh`, dan pastikan image tidak menyertakan `.env`, `public/hot`, atau secret. Jalankan suite aplikasi yang tersedia bila build/test environment kompatibel. Catat hasil; jangan klaim deployment VPS berhasil.

## Task 2: Compose, environment, dan deploy minimum

**Files:** `docker-compose.yml`, `.env.production.example`, `docs/deployment-vps.md`.

- [ ] **1. Buat Compose.** Service `app` memakai image Task 1, `restart: unless-stopped`, `mem_limit: ${APP_MEM_LIMIT:-512m}`, port `8002:80`, named volume hanya untuk `/var/www/html/storage`, healthcheck ke `/up`, dan external network `dokploy-network`. Teruskan `APP_KEY`, `APP_URL`, production flags, locale, `DB_CONNECTION=mysql`, dan seluruh opsi DB secara eksplisit. Jangan tambahkan service/publikasi MySQL.
- [ ] **2. Buat template env tanpa nilai rahasia.** Sertakan `APP_KEY`, `APP_URL`, `APP_MEM_LIMIT=512m`, `DB_URL`, field DB terpisah, dan `IMAGE_TAG`. Pilih `DB_URL` atau field terpisah; jelaskan credential di URL perlu percent-encoding. Jangan baca atau menyalin `.env` lokal.
- [ ] **3. Validasi Compose dengan nilai dummy.** Jalankan `docker compose config --quiet` dengan `APP_KEY` sintetis dan URL lokal. Pastikan port `8002:80`, limit `512m`, volume storage, `DB_CONNECTION=mysql`, dan network external sesuai kontrak. Jangan tampilkan output config dengan secret produksi.
- [ ] **4. Tulis panduan deploy ringkas di `docs/deployment-vps.md`.** Langkah wajib: siapkan `dokploy-network` dan port; masukkan secret melalui environment privat Dokploy; pastikan domain memakai HTTPS; batasi firewall MySQL ke host aplikasi dan gunakan akun DB khusus; build/push image; set service/container port `80` pada Dokploy; backup DB lalu jalankan migration manual setelah konfirmasi target; deploy tanpa menghapus volume; cek status/log yang sudah disanitasi dan `/up`; verifikasi login serta koneksi DB. Jelaskan `/up` tidak membuktikan koneksi DB. Jangan menyertakan host atau credential nyata.
- [ ] **5. Smoke lokal tanpa DB pengguna.** Gunakan konfigurasi DB dummy atau driver test yang sudah tersedia. Cek container start, `/up`, entrypoint menolak `APP_KEY` kosong, dan storage tetap ada setelah restart. Jangan membuat network/volume produksi atau menghubungi DB pengguna tanpa izin.

## Acceptance

- Compose valid dan memenuhi port, resource, volume, DB environment, dan network yang ditentukan.
- Build image selesai tanpa secret di build context/image; aset Vite tersedia.
- Entrypoint gagal aman jika variabel wajib kosong dan tidak memigrasikan DB.
- `/up` merespons; storage persisten saat restart lokal.
- Panduan menyebut HTTPS, akun DB least-privilege, akses DB terbatas, backup sebelum migration, dan larangan menghapus volume.
- Catat versi image, build/test/smoke result, blocker, dan langkah operator berikutnya di `docs/memory.md`. Server VPS/DB belum dianggap terverifikasi sampai operator menjalankan dan mengonfirmasi.

## Di luar cakupan minimum

Trusted-proxy custom Laravel dan test khusus, TLS CA mount DB, tuning worker/PHP memory, pin digest seluruh base image, benchmark kapasitas, demo seeder, matriks role CRUD browser, serta prosedur rollback rinci. Tambahkan hanya bila kondisi deployment membutuhkannya.
