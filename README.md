# Dashboard Bidang PA × BPL — HMI Cabang (P) Kabupaten Bekasi

Sistem manajemen perkaderan terpadu untuk **Bidang Pembinaan Anggota (PA)** dan **Badan Pengelola Latihan (BPL)** HMI Cabang (Persiapan) Kabupaten Bekasi — **Lengkap Tahap 1 hingga Tahap 5 sesuai Flowchart**.

Dibangun menggunakan arsitektur **Full Laravel 12 (PHP 8.3) + PostgreSQL 16 + Blade + Tailwind CSS v4 + Alpine.js**, dilengkapi **DomPDF** (SK & Berita Acara PDF ber-kop), **PhpWord** (SK Word `.docx` berbasis template), **PhpSpreadsheet** (Impor/Ekspor Excel `.xlsx`), dan **ZipArchive** (arsip ZIP LK I).

---

## Ringkasan Lengkap Fitur (Tahap 1–5)

### Halaman Publik (`/`, tanpa login)
- Identitas institusional resmi berbasis Logo BPL HMI Cabang (P) Kabupaten Bekasi dengan antarmuka bersih tanpa ciri AI slop.
- Statistik live (Kader Aktif, Instruktur, Komisariat), Sambutan, Profil & Struktur Bidang PA dan BPL.
- **Agenda Kegiatan LK I & Pendaftaran Online** (otomatis terbuka saat Hasil Rakor I disetujui hingga tanggal mulai) + **Cek Status Pendaftaran memakai NIM**.
- **Jadwal Kegiatan** (Daftar + Kalender): jadwal LK II cabang & agenda instruktur yang disetujui BPL (kegiatan selesai otomatis hilang).
- **Form Pengajuan Surat Permohonan** (langsung masuk ke Surat Masuk Admin PA) + kontak sekretariat.

### Tahap 1 — Pondasi, Database Kader, Sertifikat, & Instruktur
- **Super Admin**: Akun & Hak Akses, Master Data (Komisariat dengan akun otomatis `kom[n].bekasi`, Jenis Pelatihan, Materi Follow Up & Upgrading yang otomatis sinkron ke spesialisasi instruktur), Log Aktivitas + Ekspor `.xlsx`. *(Strict RBAC: tanpa akses `/kader`, `/instruktur`, `/agenda`).*
- **Admin PA**: CRUD Data Kader + foto profil (maks. 5 MB), Impor `.xlsx` tervalidasi per baris, Ekspor multi-komisariat `.xlsx`, Input Sertifikat PDF (LKK khusus perempuan, LPP = Lembaga Pengembangan Profesi, prefiks pelaksana otomatis, SC otomatis mengaktifkan peran ganda Instruktur).
- **Admin BPL**: Data Instruktur (spesialisasi materi, aktif/nonaktif dengan alasan wajib) + akses lihat Data Kader.
- **Komisariat**: Data Kader komisariat sendiri **tanpa NIM** (disembunyikan di daftar, detail, dan pencarian).
- **Kader & Peran Ganda Instruktur**: Biodata inti *read-only*, ubah foto & kontak, lihat/unduh PDF sertifikat, dan tombol beralih peran cepat **Kader ↔ Instruktur**.

### Tahap 2 — Alur Pengajuan LK I, SK MoT/Screener, & Penilaian Peserta
- **Menu Tugas Terpusat** (Admin PA & Admin BPL) dengan keterangan **"Untuk apa"** per kelompok verifikasi.
- **Pengajuan LK I 7 Tahap (C1–C5)**: ajuan 3 dokumen PDF → Rakor I (termasuk pengaman tidak terlaksana + jadwal pengganti) → otomatis buka pendaftaran publik → 4 dokumen pendukung Rakor II + fiksasi peserta → Rakor II → Admin BPL terbitkan **SK MoT & SK Screener otomatis (PDF + Word `.docx`)** → pelaksanaan → Laporan Pelaksanaan LK I → **Berita Acara LK I PDF + Lampiran I/II/III** & paket **ZIP**.
- **Pendaftar LK I**: Verifikasi pendaftar publik oleh Komisariat (Diterima → otomatis masuk Penilaian MoT; Ditolak + alasan terlihat di cek status).
- **Peserta LK I (Akses Sementara MoT)**: Aktif sejak SK MoT terbit dan otomatis berakhir saat Laporan LK I disetujui. Penilaian kuantitatif (Afektif 50% + Kognitif 20% + Psikomotorik 30%, lulus ≥ 60) + kualitatif; Koordinator mengunci penilaian (peserta lulus otomatis menjadi Kader baru + akun + SK Kelulusan), unduh `.xlsx`, unggah SK Kelulusan PDF; Komisariat unggah Sertifikat LK I peserta lulus.
- **Template SK Word (`.docx`) & Jadwal Pelatihan** untuk Admin BPL.

### Tahap 3 — Agenda, Rapat Harian, Absensi & Nilai, dan Grafik Follow Up
- **Agenda (Daftar + Kalender + Riwayat)** untuk Admin PA, Admin BPL, Komisariat, Instruktur, dan Kader.
- Agenda buatan Instruktur melalui persetujuan Admin BPL di menu Tugas sebelum terbit ke Jadwal Kegiatan publik.
- **Konfirmasi Kehadiran** (wajib untuk Follow Up/Upgrading) + ekspor rekap `.xlsx` + **Verifikasi Absensi & Penilaian Kualitatif** (`Ingatkan kader`, `tanpa kabar`, Sahkan absensi) → grafik Follow Up & Upgrading Kader + arsip penilaian di biodata kader (khusus PA/BPL/Instruktur).
- **Notulensi & Berita Acara Rapat Harian / Kegiatan (.pdf ber-kop)** tersimpan otomatis di Arsip Dokumen.
- **Jadwal Memandu** Instruktur (penugasan SK MoT/Screener LK I + agenda sebagai pemateri).

### Tahap 4 — Surat Mandat, Riwayat Pengelolaan, & Surat Masuk
- **Surat Mandat Training**: Kader ajukan LK II (diproses Admin PA) & SC (diproses Admin BPL) di menu Tugas dengan unggahan PDF surat mandat.
- **Riwayat Pengelolaan Instruktur**: Instruktur ajukan + SK PDF → verifikasi BPL di Tugas; BPL bisa input langsung terverifikasi; penugasan SK LK I tercatat otomatis; rekap per jenis training + filter tahun + ekspor `.xlsx`.
- **Surat Masuk Admin PA**: menindaklanjuti surat permohonan publik dengan status Baru / Ditindaklanjuti + catatan.

### Tahap 5 — Arsip Dokumen, Profil Publik, Kop Surat, & Backup
- **Arsip Dokumen per hak lihat** (20/halaman, cari, filter tahun & kategori): Dokumen LK I + ZIP, Berita Acara Rapat Harian, Notulensi & Lampiran Agenda, Surat Mandat, SK Riwayat Pengelolaan.
- **Profil & Struktur Bidang PA / BPL**: ubah periode, profil, sambutan, kontak, dan struktur pengurus langsung ke Halaman Publik.
- **Kop Surat Resmi** (Super Admin) & **Backup / Pemulihan `.json`**.

---

## Arsitektur Keamanan & Penyimpanan PDF
1. **Dual-layer brute-force login** (IP+identifier & lockout akun lintas IP 5× gagal → 15 menit, diperiksa sebelum verifikasi hash) + pesan error seragam.
2. **Tanpa `plain_password` & tanpa default password backdoor**; kata sandi sementara acak tampil 1× dan wajib diganti (min. 8 karakter huruf+angka, dilarang sama dengan sandi lama).
3. **Pemutusan sesi real-time (`session_version`)** saat nonaktif akun, ubah peran, atau reset sandi; **RBAC Strict Whitelist** tanpa bypass Super Admin.
4. **Penyimpanan berkas privat di luar `public/`** (`storage/app/private/dokumen/YYYY/MM/<uuid>.*`) dengan validasi *magic bytes* (`%PDF-`, JPG/PNG/WEBP, `PK` `.docx`) + hash SHA-256 + streaming berotorisasi + siap pindah ke S3/R2 via `.env`.
5. **HTTP Security Headers** (`CSP`, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `HSTS`), `Cache-Control: no-store` untuk area login, sanitasi error SQL/PDO, dan perlindungan *Excel Formula Injection*.

---

## Menjalankan di Lokal (Windows) & Deploy VPS

### Cara Cepat Lokal
```powershell
.\scripts\start-lokal.ps1
```
Buka `http://127.0.0.1:8000`. Menghentikan PostgreSQL lokal: `.\scripts\stop-lokal.ps1`.

### Akun Uji Coba Lokal (`ContohSeeder`, kata sandi: `Demo1234`)
| Peran | Username |
|---|---|
| Super Admin | `superadmin` |
| Admin PA | `adminpa` |
| Admin BPL | `adminbpl` |
| Komisariat 1 | `kom1.bekasi` |
| Kader + Instruktur (SC) | `fajar.ramadhan` |
| Kader Biasa | `rizky.pratama` |

### Pengujian Otomatis (PostgreSQL 16 `pabpl_test`)
```powershell
php artisan test
```

### Deploy VPS (Ubuntu + Nginx + PHP 8.3-FPM + PostgreSQL 16)
Gunakan `deploy/nginx-pabpl.conf` dan jadwalkan `deploy/backup-vps.sh` harian via cron. Pastikan di `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dan `PABPL_SEED_DEMO_PASSWORD=` kosong sebelum menjalankan `php artisan db:seed --force`.
