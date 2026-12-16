# Dashboard Bidang PA × BPL — HMI Cabang (P) Kabupaten Bekasi

Sistem manajemen perkaderan terpadu untuk **Bidang Pembinaan Anggota (PA)** dan **Badan Pengelola Latihan (BPL)** HMI Cabang (Persiapan) Kabupaten Bekasi.

Dibangun menggunakan arsitektur **Full Laravel 12 (PHP 8.3) + PostgreSQL 16 + Blade + Tailwind CSS v4 + Alpine.js** yang siap dijalankan di lokal maupun di-deploy ke **VPS (Ubuntu + Nginx + PHP-FPM + PostgreSQL)**.

---

## Fitur Tahap 1 (Selesai & Terverifikasi)

- **Halaman Publik (`/`)**: Identitas visual resmi berbasis Logo BPL HMI Cabang (P) Kabupaten Bekasi (Hijau HMI `#0F6A36`, Hijau Gelap `#083D1E`, Hitam Sunburst `#0E1310`, Emas Kompas `#B59F45`), statistik kader/instruktur/komisariat real-time, sambutan, profil & struktur PA dan BPL.
- **6 Peran Pengguna & RBAC Ketat (Strict Whitelist)**:
  - **Super Admin**: Kelola Akun & Hak Akses, Master Data (Komisariat dengan pembuatan akun otomatis `kom[nomor].bekasi`, Jenis Pelatihan, Materi Follow Up & Upgrading yang otomatis sinkron ke spesialisasi instruktur), Log Aktivitas + Ekspor Excel. *(Sesuai Flowchart, Super Admin tidak memiliki akses ke Data Kader dan Data Instruktur)*.
  - **Admin PA**: Kelola penuh Data Kader (CRUD + pembuatan akun otomatis & notifikasi ke Super Admin), Impor Excel `.xlsx` dengan validasi per baris + Ekspor multi-komisariat, serta Input Sertifikat PDF (aturan LKK khusus perempuan, LPP = Lembaga Pengembangan Profesi, prefiks pelaksana otomatis `Kom.`/`Badko`/`Cab.`, dan sertifikat SC otomatis mengaktifkan peran ganda Instruktur).
  - **Admin BPL**: Kelola Data Instruktur (spesialisasi materi dari Master Materi, aktif/nonaktif dengan alasan wajib + notifikasi) serta akses lihat Data Kader.
  - **Komisariat**: Melihat statistik dan Data Kader khusus komisariatnya sendiri **tanpa NIM** (disembunyikan di daftar, detail, maupun pencarian).
  - **Kader**: Melihat jalur perkaderan, memperbarui foto profil dan kontak pribadi (biodata inti read-only), serta melihat/mengunduh PDF sertifikat miliknya.
  - **Instruktur (Peran Ganda)**: Kader lulus SC aktif dapat beralih cepat antara mode Kader ↔ Instruktur di bilah atas. Bila dinonaktifkan Admin BPL, akses Instruktur otomatis turun kembali ke mode Kader secara real-time.

---

## Arsitektur Keamanan & Penyimpanan PDF

Diadopsi dari standar keamanan produksi (`erpPS`) dan ditingkatkan lebih lanjut:

1. **Autentikasi & Anti Brute-Force Berlapis**:
   - Dual-layer rate limiting (per `IP + identifier` & lockout akun lintas IP setelah 5 percobaan gagal selama 15 menit) — **diperiksa sebelum verifikasi hash password**.
   - Pesan error login seragam (anti user-enumeration).
   - Tanpa kolom `plain_password` dan tanpa default password backdoor. Kata sandi sementara acak hanya ditampilkan **sekali** saat pembuatan/reset akun dan wajib diganti saat login pertama (minimal 8 karakter kombinasi huruf & angka, tidak boleh sama dengan sandi lama).
   - **Session Revocation (`session_version`)**: Menonaktifkan akun, mengubah peran, atau mereset sandi langsung memutus seluruh sesi aktif akun tersebut di semua perangkat.
2. **Keamanan HTTP & Error**:
   - Security Headers (`CSP`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `HSTS` saat HTTPS).
   - `Cache-Control: no-store` pada seluruh halaman terautentikasi (mencegah data tampil lewat tombol *Back* browser setelah logout).
   - Sanitasi pesan error database (`PDOException`/`QueryException`) agar tidak membocorkan struktur SQL di produksi.
   - Perlindungan *Excel Formula Injection* pada seluruh ekspor `.xlsx`.
3. **Penyimpanan PDF Privat & Siap Skala Besar**:
   - Seluruh file PDF sertifikat & foto profil disimpan di disk privat `private_docs` (`storage/app/private/dokumen/YYYY/MM/<uuid>.pdf`) **di luar `public/`** sehingga tidak bisa diakses melalui URL langsung.
   - Validasi header biner (*magic bytes* `%PDF-` untuk PDF dan signature JPG/PNG/WEBP untuk gambar) serta pencatatan hash `SHA-256`.
   - File dikirim secara streaming (`BerkasController`) hanya setelah pemeriksaan hak akses per peran, dan penghapusan sertifikat/kader/penggantian foto otomatis menghapus file fisik lama (bebas *orphan files*).
   - Siap dipindahkan ke Object Storage (Cloudflare R2 / S3 / MinIO) cukup lewat `.env` (`FILESYSTEM_DOCS_DISK=s3`) tanpa mengubah kode.

---

## Menjalankan di Lokal (Windows)

### Prasyarat
- PHP 8.3+ dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `gd`, `zip`, `fileinfo`, `openssl`, `intl`
- PostgreSQL 16
- Composer & Node.js

### Cara Cepat (Jika PostgreSQL 16 Lokal Sudah Terpasang di `~/.local/pgsql16`)
```powershell
.\scripts\start-lokal.ps1
```
Buka browser ke `http://127.0.0.1:8000`. Untuk menghentikan PostgreSQL lokal:
```powershell
.\scripts\stop-lokal.ps1
```

### Instalasi dari Awal
```powershell
composer install
npm install && npm run build
copy .env.example .env
php artisan key:generate
# Sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env
php artisan migrate --seed --seeder=ContohSeeder
php artisan serve
```

### Akun Uji Coba Lokal (`ContohSeeder` dengan `PABPL_SEED_DEMO_PASSWORD=Demo1234`)
| Peran | Username | Kata Sandi |
|---|---|---|
| Super Admin | `superadmin` | `Demo1234` |
| Admin PA | `adminpa` | `Demo1234` |
| Admin BPL | `adminbpl` | `Demo1234` |
| Komisariat 1 | `kom1.bekasi` | `Demo1234` |
| Kader + Instruktur (SC) | `fajar.ramadhan` | `Demo1234` |
| Kader Biasa | `rizky.pratama` | `Demo1234` |

> **Penting untuk Produksi VPS**: Kosongkan `PABPL_SEED_DEMO_PASSWORD=` di `.env` dan jalankan `php artisan db:seed` (`IntiSeeder`) agar seluruh akun awal memakai kata sandi acak yang wajib diganti saat login pertama.

---

## Pengujian Otomatis

Seluruh pengujian fitur dijalankan langsung pada database PostgreSQL 16 terpisah (`pabpl_test`):
```powershell
php artisan test
```

---

## Panduan Ringkas Deploy VPS (Ubuntu + Nginx + PHP 8.3-FPM + PostgreSQL 16)

1. Pasang PHP 8.3-FPM (`php8.3-pgsql php8.3-mbstring php8.3-xml php8.3-gd php8.3-zip php8.3-curl php8.3-intl`), Nginx, PostgreSQL 16, Composer, dan Node.js.
2. Clone repository ke `/var/www/dashboard-pa-bpl`, jalankan `composer install --no-dev --optimize-autoloader` dan `npm ci && npm run build`.
3. Salin `.env.example` → `.env`, isi kredensial PostgreSQL produksi, pastikan `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dan `PABPL_SEED_DEMO_PASSWORD=` kosong.
4. Jalankan:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan optimize
   ```
5. Gunakan konfigurasi Nginx di `deploy/nginx-pabpl.conf`, aktifkan HTTPS dengan Certbot (`certbot --nginx`), dan jadwalkan `deploy/backup-vps.sh` di cron harian untuk backup database + arsip PDF.
