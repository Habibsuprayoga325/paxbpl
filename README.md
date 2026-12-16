# Dashboard Bidang PA × BPL — HMI Cabang (P) Kabupaten Bekasi

Kode sumber Tahap 1: struktur proyek, skema database lengkap, login & peran, akun, master data, data kader, dan data instruktur.

| Bagian | Teknologi | Folder |
|---|---|---|
| Frontend | Laravel 12 (Blade) + TypeScript + CSS vanilla, dibangun dengan Vite | `frontend/` |
| Backend (API) | Node.js 22 + Express 5 + TypeScript | `backend/` |
| Database | PostgreSQL 16 lewat Prisma 7 | `backend/prisma/schema.prisma` |

Laravel hanya menyajikan halaman. Semua data, login, dan pemeriksaan hak akses ada di API Node.js. TypeScript di tiap halaman memanggil API dengan cookie sesi.

```
Peramban ──(halaman Blade + JS/CSS)──▶ Laravel :8000
    │
    └──(fetch /api, cookie httpOnly)──▶ Node.js API :3000 ──▶ PostgreSQL :5432
```

## Isi Tahap 1

**Login & sesi**
- Masuk dengan username atau email.
- Kata sandi sementara wajib diganti saat login pertama.
- Batas 5 kali gagal per 15 menit.
- Sesi berupa cookie httpOnly (12 jam).
- Kader lulus SC bisa beralih ke peran Instruktur.

**Akun & hak akses (Super Admin)**
- Daftar akun dengan cari dan filter.
- Membuat akun Admin PA, Admin BPL, dan Super Admin.
- Menonaktifkan akun; sesinya langsung terputus.
- Mengatur ulang kata sandi, acak atau manual.

**Master data (Super Admin)**
- Komisariat: menambah komisariat otomatis membuat akun `kom[nomor].bekasi`.
- Jenis pelatihan.
- Materi Follow Up dan Upgrading. Mengganti nama materi ikut mengganti spesialisasi instruktur.

**Data kader**
- Admin PA bisa:
  - menambah dan mengubah kader (akun kader dibuat otomatis);
  - mengimpor dari .xlsx (template disediakan; baris yang salah dilaporkan);
  - mengunduh data per komisariat;
  - menambah sertifikat (sertifikat SC otomatis menjadikan kader instruktur);
  - mengunggah foto.
- Admin BPL dan Instruktur: baca saja, semua kader.
- Komisariat: hanya kadernya sendiri, tanpa NIM.
- Kader: hanya profil sendiri; bisa mengubah kontak dan foto.

**Data instruktur (Admin BPL)**
- Tabel berisi nama, spesialisasi, dan jumlah riwayat.
- Satu pop-up **Edit** berisi biodata, spesialisasi (dari master materi), riwayat, lalu Nonaktifkan/Aktifkan dengan alasan.

**Lainnya**
- Beranda per peran.
- Notifikasi.
- Log aktivitas, bisa diunduh sebagai .xlsx (Super Admin).
- Halaman publik dengan ringkasan.

Menu tahap berikutnya sudah tampil di menu, ditandai *Tahap 2–5*:
- Tahap 2: Pengajuan LK I dan Tugas.
- Tahap 3: Agenda, Absensi & nilai, dan Jadwal memandu.
- Tahap 4: Surat mandat dan Surat masuk.
- Tahap 5: Arsip dokumen dan Profil & struktur.

Tabelnya sudah ada di skema database.

## Menjalankan di komputer sendiri (tanpa Docker)

Kebutuhan:
- Node.js 22 atau lebih baru.
- PHP 8.2 atau lebih baru, dengan Composer.
- PostgreSQL 16.

### 1. Database

```sql
CREATE USER pabpl WITH PASSWORD 'kata-sandi-anda';
CREATE DATABASE pabpl OWNER pabpl;
```

### 2. Backend

```bash
cd backend
cp .env.example .env          # isi DATABASE_URL dan JWT_SECRET (min. 32 karakter acak)
npm install
npx prisma generate
npx prisma migrate dev --name init   # buat migrasi awal + tabel (sekali saja; commit folder prisma/migrations)
npm run seed                  # data inti + akun admin + akun komisariat
npm run dev                   # API di http://localhost:3000/api
```

`npm run seed` mencetak **username dan kata sandi sementara** di konsol, hanya sekali. Catat dan serahkan langsung ke pemiliknya; jangan simpan di dokumen bersama. Untuk data contoh kader, jalankan `npm run seed:contoh`.

### 3. Frontend

```bash
cd frontend
cp .env.example .env          # PABPL_API_URL=http://localhost:3000/api
composer install
php artisan key:generate
npm install
npm run build                 # atau `npm run dev` saat mengembangkan
php artisan serve             # http://localhost:8000
```

Buka http://localhost:8000, lalu masuk dengan akun dari hasil seed.

## Menjalankan dengan Docker Compose

```bash
cp .env.example .env          # isi POSTGRES_PASSWORD dan JWT_SECRET
# Migrasi awal harus sudah ada di backend/prisma/migrations (langkah 2 di atas)
docker compose up -d --build
docker compose exec backend npm run seed
```

- Frontend: http://localhost:8000
- API: http://localhost:3000/api

## Produksi

- Pakai satu domain. Nginx menyajikan Laravel (PHP-FPM) dan meneruskan `/api` ke Node.js. Lalu isi `PABPL_API_URL=/api`, `FRONTEND_ORIGIN=https://domain-anda`, dan `COOKIE_SECURE=true`.
- `php artisan serve` di Dockerfile frontend hanya untuk uji coba.
- Cadangkan database dan folder unggahan (`backend/storage/uploads`) secara berkala.

## Uji otomatis (backend)

Jalankan uji hanya ke **database uji khusus**, karena uji mengganti kata sandi semua akun.

```bash
cd backend
# .env mengarah ke database uji, lalu tambahkan: UJI_IZINKAN=ya
npx prisma migrate reset --force   # kosongkan database uji
npm run seed:contoh
npm test
```

Ada 25 uji yang mencakup:
- login, CSRF, batas login, dan wajib ganti sandi;
- beralih peran;
- akun dan master data;
- lingkup data per peran;
- impor dan unduh .xlsx;
- instruktur;
- beranda dan log.

## Keamanan

- Kata sandi di-hash dengan bcrypt (12 putaran). Kata sandi sementara dibuat acak dan hanya ditampilkan sekali.
- Cookie sesi httpOnly dengan SameSite=Lax. Permintaan yang mengubah data wajib membawa header `X-Requested-With` (perlindungan CSRF).
- Hak akses diperiksa di API pada setiap permintaan. Akun yang dinonaktifkan langsung kehilangan akses.
- Berkas unggahan:
  - jenis dan ukurannya dibatasi;
  - disimpan dengan nama acak di luar folder publik;
  - hanya bisa diunduh lewat API oleh peran yang berhak.
- Semua perubahan data tercatat di Log aktivitas.
- File `.env` tidak boleh di-commit. Gunakan `.env.example` sebagai contoh.

## Struktur folder

```
backend/
  prisma/schema.prisma    skema lengkap (semua tahap)
  prisma/seed.ts          data awal
  src/app.ts              rangkaian middleware & rute
  src/middleware/auth.ts  sesi, peran, CSRF, batas login
  src/routes/             auth, akun, master, kader, instruktur, beranda, notifikasi, log, publik
  src/lib/                galat, kata sandi, username, unggahan, log, notifikasi
  test/                   uji integrasi API
frontend/
  routes/web.php          daftar halaman
  resources/views/        Blade (layouts/, app/)
  resources/ts/           api.ts, sesi.ts (menu per peran), ui.ts, halaman/*.ts
  resources/css/app.css   CSS vanilla
```
