# Dokumentasi Lengkap Sistem — Dashboard Bidang PA × BPL HMI Cabang (P) Kabupaten Bekasi

> **Dokumen Referensi Teknis & Fungsional Menyeluruh**  
> **Cakupan**: Halaman Publik, Tahap 1–5 (Flowchart Perkaderan A–G), Internship Course, Workspace Ruang Tulis 2-Pane & Admin Surat, Notifikasi WhatsApp Otomatis, Keamanan Berlapis, Basis Data PostgreSQL, Panduan Lokal & Deploy VPS.  
> **Repositori**: `https://github.com/Habibsuprayoga325/paxbpl.git`

---

## 1. Ringkasan Eksekutif & Arsitektur Teknologi

**Dashboard Bidang PA × BPL** adalah sistem manajemen perkaderan dan persuratan terpadu untuk **Bidang Pembinaan Anggota (PA)** dan **Badan Pengelola Latihan (BPL)** Himpunan Mahasiswa Islam (HMI) Cabang (Persiapan) Kabupaten Bekasi. Sistem ini menghubungkan seluruh pemangku kepentingan—mulai dari publik/calon peserta, kader, instruktur, pengurus komisariat, Admin PA, Admin BPL, hingga Super Admin—dalam satu basis data relasional terpusat yang siap di-deploy ke VPS produksi.

### Stack Teknologi Utama

| Lapisan | Teknologi | Peran & Keterangan |
|---|---|---|
| **Backend & Framework** | **Laravel 12** (PHP 8.2 / 8.3) | Routing, Eloquent ORM, RBAC middleware, Blade templating, validasi & otorisasi terpusat |
| **Basis Data** | **PostgreSQL 16** | Database utama lokal & VPS (`pabpl` untuk aplikasi, `pabpl_test` untuk PHPUnit) |
| **Frontend & UI** | **Blade + Tailwind CSS v4 + Alpine.js + Vanilla JS** | Antarmuka institusional bersih (Anti-Slop UI, palet Slate Navy `#456086` / `#334866`, nol `alert()`/`confirm()` bawaan browser) |
| **Mesin Editor Dokumen** | **Ruang Tulis 2-Pane** (`rt-formatter.js`, `rt-toolbar.js`, `rt-stylebar.js`, `rt-editor.js`) | Editor surat 50/50 split (`Tulis` kiri \| `Pratinjau` kanan) terhubung live ke database |
| **Generator PDF** | **DomPDF** (`barryvdh/laravel-dompdf` ^3.1) | Ekspor PDF 1:1 ber-kop (Legal 21,59 × 35,56 cm, A4, F4), SK MoT/Screener, Berita Acara, Surat Mandat |
| **Generator Word** | **PhpWord** (`phpoffice/phpword` ^1.4) | Ekspor dokumen `.docx` siap cetak & olah lanjut di Microsoft Word |
| **Impor / Ekspor Excel** | **PhpSpreadsheet** (`phpoffice/phpspreadsheet` ^5.13) | Impor massal kader tervalidasi per baris, ekspor rekap kader, log, absensi, nilai LK I, & riwayat instruktur |
| **Arsip Paket** | **PHP `ZipArchive`** | Pengemasan otomatis arsip lengkap dokumen & lampiran LK I dalam 1 berkas `.zip` |
| **Notifikasi WhatsApp** | **Node.js `wa-gateway` (Baileys)** / Fonnte / Wablas / Webhook | Pengiriman notifikasi otomatis berbasis nomor HP terdaftar di latar belakang |
| **Pengujian Otomatis** | **PHPUnit 11** (`php artisan test`) | 10 file Feature Test, **55 skenario**, **1.306 assertions** |

### Diagram Arsitektur Tingkat Tinggi

```mermaid
flowchart LR
    U["Pengguna (Publik / Kader / Instruktur / Komisariat / Admin PA / Admin BPL / Super Admin)"] --> N["Nginx / PHP 8.3 (Laravel 12)"]
    N --> MW["Middleware Keamanan (SecurityHeaders, NoCache, PastikanAkunAktif, CekPeran)"]
    MW --> C["28 Controllers + 13 Domain Services"]
    C --> DB["PostgreSQL 16 (31 Tabel Domain)"]
    C --> FS["Private Storage (storage/app/private/dokumen atau S3/R2)"]
    C --> DOC["Generator Dokumen (DomPDF, PhpWord, PhpSpreadsheet, ZipArchive)"]
    C --> WA["WhatsappService -> wa-gateway Baileys (:3001) / Fonnte / Wablas"]
```

---

## 2. Peran Pengguna, Strict RBAC, & Matriks Menu

Sistem menerapkan **Strict Whitelist RBAC** (bahkan Super Admin tidak memiliki bypass terhadap menu operasional yang bukan wewenangnya). Akun **Kader** yang memiliki sertifikat **Senior Course (SC)** aktif otomatis memperoleh hak **Peran Ganda (`Kader ↔ Instruktur`)** melalui tombol alih peran di bilah atas tanpa perlu login ulang.

### Daftar Peran & Wewenang Inti

| Peran (`role` / `peran_aktif`) | Cakupan Wewenang | Pembatasan Ketat (Anti-Deadlock & Anti-IDOR) |
|---|---|---|
| **Super Admin** (`super_admin`) | Akun & hak akses (termasuk lihat/ubah sandi terenkripsi AES-256), Master Data (Komisariat, Jenis Pelatihan, Materi), Workspace, Admin Surat penuh (semua unit & pengaturan global), Arsip Dokumen, Log Aktivitas, Backup & Pemulihan `.json` | **Dilarang** mengakses `/kader`, `/instruktur`, `/agenda`, `/tugas` (operasional murni milik PA/BPL) |
| **Admin PA** (`admin_pa`) | Menu Tugas (verifikasi LK I, Surat Mandat LK II/LK III/LKK/LPP), Workspace, Admin Surat (global + unit), CRUD Data Kader & Sertifikat (impor/ekspor `.xlsx`), Agenda (Rapat Koordinasi/Kajian/Diskusi), Surat Mandat non-SC, Surat Masuk publik, Arsip, Profil & Struktur Bidang PA | Tidak dapat menerbitkan SK MoT/Screener atau memutus Surat Mandat SC (wewenang BPL) |
| **Admin BPL** (`admin_bpl`) | Menu Tugas (terbitkan SK MoT/Screener LK I, tinjau agenda instruktur, Surat Mandat SC, verifikasi riwayat pengelolaan), Workspace, Admin Surat (global + unit), **Internship Course** (konfigurasi, toggle aktif/nonaktif, struktur indikator 4 level), Data Instruktur & Spesialisasi, lihat Data Kader, Agenda, Arsip, Profil & Struktur BPL | Tidak dapat memodifikasi biodata/sertifikat kader atau memutus Mandat non-SC |
| **Komisariat** (`komisariat`) | Workspace, **Admin Surat khusus unit Komisariat** (`Kop Surat`, `Penanda Tangan`, `Penomoran`, `Studio Header`), Pengajuan LK I (7 tahap), Pendaftar LK I (verifikasi + input manual), lihat Data Kader komisariat sendiri, Agenda | **NIM kader disembunyikan total** di daftar, detail, pencarian, dan Tarik Data Workspace; `403` untuk pengaturan Admin Surat global/unit BPL/PA dan data komisariat lain |
| **Instruktur** (`instruktur` — peran ganda Kader lulus SC) | Workspace, Agenda (pengajuan disetujui BPL terlebih dahulu), Absensi & Nilai, Jadwal Memandu, **Peserta LK I** (muncul otomatis saat tercantum di SK MoT aktif), **Internship Course** (penilaian kader bimbingan), lihat Data Kader, Riwayat Pengelolaan | Tidak mendapat menu `Admin Surat`; akses Peserta LK I otomatis berakhir saat Laporan LK I selesai |
| **Kader** (`kader`) | Workspace, Agenda & konfirmasi kehadiran, Profil & Biodata (ubah kontak & foto, biodata inti read-only), Sertifikat saya, Grafik Follow Up & Upgrading, Surat Mandat Training (filter otomatis riwayat), **Internship Course** (khusus lulus LK II/LK III) | Tidak mendapat menu `Admin Surat`; hanya bisa menarik data pribadi sendiri pada fitur Tarik Data Workspace |

### Matriks Sidebar Menu (`MenuService.php`)

| Menu | Super Admin | Admin PA | Admin BPL | Komisariat | Instruktur | Kader |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| Beranda | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Tugas (badge antrean) | — | ✓ | ✓ | — | — | — |
| Akun & hak akses | ✓ | — | — | — | — | — |
| Master data | ✓ | — | — | — | — | — |
| **Workspace** | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| **Admin Surat** | ✓ (Penuh) | ✓ (Penuh) | ✓ (Penuh) | ✓ (Unit sendiri) | — | — |
| Internship Course | — | — | ✓ (Kelola) | — | ✓ (Dinamis) | ✓ (Dinamis) |
| Data instruktur | — | — | ✓ | — | — | — |
| Pengajuan LK I | — | — | — | ✓ | — | — |
| Pendaftar LK I | — | — | — | ✓ | — | — |
| Peserta LK I (MoT) | — | — | — | — | ✓ (Saat SK MoT aktif) | — |
| Data kader | — | ✓ (CRUD) | ✓ (Lihat) | ✓ (Tanpa NIM) | ✓ (Lihat) | — |
| Agenda | — | ✓ | ✓ | ✓ | ✓ | ✓ |
| Absensi & nilai | — | — | — | — | ✓ | — |
| Jadwal memandu | — | — | — | — | ✓ | — |
| Surat mandat training | — | ✓ (Non-SC) | ✓ (SC) | — | — | ✓ |
| Surat masuk | — | ✓ | — | — | — | — |
| Profil & biodata / Sertifikat / Follow Up | — | — | — | — | — | ✓ |
| Riwayat pengelolaan | — | — | — | — | ✓ | — |
| Arsip dokumen | ✓ | ✓ | ✓ | — | — | — |
| Profil & struktur | — | ✓ (PA) | ✓ (BPL) | — | — | — |
| Log aktivitas & Backup | ✓ | — | — | — | — | — |

---

## 3. Peta Modul & Alur Bisnis End-to-End

### 3.1 Halaman Publik (`/`, Tanpa Login)
- **Identitas & Statistik Live**: Logo resmi BPL HMI Cabang (P) Kabupaten Bekasi, jumlah Kader Aktif, Instruktur Aktif, dan Komisariat.
- **Profil & Struktur Organisasi**: Menampilkan periode aktif, sambutan, visi/profil, serta foto & susunan pengurus Bidang PA dan BPL.
- **Pendaftaran Online LK I & Cek Status (NIM)**: Terbuka otomatis sejak **Hasil Rakor I disetujui** hingga tanggal mulai LK I (`POST /daftar-lk1` dilindungi `throttle:15,1`). Calon peserta dapat mengecek status verifikasi (Menunggu / Diterima / Ditolak beserta alasan) menggunakan NIM.
- **Jadwal Kegiatan Publik**: Daftar & kalender kegiatan resmi yang telah disetujui BPL (kegiatan selesai otomatis tersaring).
- **Form Surat Permohonan Publik**: Pihak eksternal/komisariat dapat mengirim surat permohonan PDF (`POST /surat-permohonan`, `throttle:10,1`) yang langsung masuk ke menu **Surat Masuk** Admin PA.

### 3.2 Tahap 1 — Pondasi, Master Data, Data Kader, Sertifikat, & Instruktur
- **Komisariat Otomatis**: Penambahan komisariat di Master Data otomatis membentuk akun komisariat (`kom[n].bekasi`) dengan sandi acak awal.
- **Materi & Spesialisasi**: Master Materi (5 Materi Wajib: NDP, SPI & SPHMI, Konstitusi HMI, Mission HMI, KMO + materi lain) langsung sinkron ke daftar spesialisasi Instruktur dan kurikulum Internship Course.
- **Data Kader & Sertifikat**:
  - Impor Excel `.xlsx` dengan validasi per baris + unduh template resmi; ekspor `.xlsx` lintas komisariat dengan perlindungan *Excel Formula Injection*.
  - Input sertifikat diakses langsung dari halaman detail kader (`Data Kader -> Detail -> Buka`) untuk mencegah salah entri.
  - Aturan jenjang otomatis: **LKK** khusus kader perempuan (Kohati), **LPP** mencatat jenis lembaga profesi, **LK III** otomatis terkunci pelaksana tingkat **Badko**, dan input sertifikat **SC** otomatis mengaktifkan status `is_instruktur = true` sehingga peran ganda Instruktur terbuka.

### 3.3 Tahap 2 — Alur Pengajuan LK I (7 Tahap), SK MoT/Screener, & Penilaian MoT

```mermaid
flowchart TD
    T1["Tahap 1: Komisariat Ajukan LK I (3 PDF)"] --> V1{"Verifikasi Admin PA"}
    V1 -- "Revisi / Tolak" --> T1
    V1 -- "Disetujui" --> T2["Tahap 2: Rencana & Pelaksanaan Rakor I"]
    T2 --> V2{"Verifikasi Hasil Rakor I (Admin PA)"}
    V2 -- "Disetujui" --> PUB["Pendaftaran Publik LK I Otomatis Terbuka"]
    PUB --> T3["Tahap 3: 4 Dokumen Pendukung Rakor II + Verifikasi Pendaftar"]
    T3 --> T4["Tahap 4: Rencana & Hasil Rakor II (Admin PA)"]
    T4 -- "Disetujui" --> T5["Tahap 5: Admin BPL Terbitkan SK MoT & SK Screener (PDF + DOCX)"]
    T5 --> T6["Tahap 6: Pelaksanaan LK I & Penilaian MoT (Afektif 50%, Kognitif 20%, Psikomotorik 30%)"]
    T6 --> LOCK["Koordinator MoT Kunci Nilai -> Kader & Akun Baru Otomatis Terbentuk + Upload SK Kelulusan"]
    LOCK --> T7["Tahap 7: Komisariat Upload Sertifikat Peserta & Laporan LK I -> Berita Acara PDF + Arsip ZIP"]
```

- **Penilaian MoT**: Bobot nilai `Afektif 50% + Kognitif 20% + Psikomotorik 30%`, ambang lulus `≥ 60`, disertai penilaian kualitatif. Saat dikunci oleh Koordinator MoT, peserta lulus otomatis dikonversi menjadi data `Kader`, akun `User` baru, dan tercatat di riwayat sertifikat (`status = sk_kelulusan` hingga Komisariat mengunggah berkas sertifikat PDF resmi).
- **Menu Pendaftar LK I**: Mendukung pendaftaran dari halaman publik maupun input manual langsung oleh Komisariat (`POST /pendaftar-lk1`).

### 3.4 Tahap 3 — Agenda, Kalender 4 Warna, Konfirmasi Kehadiran, Absensi & Nilai
- **Format Waktu**: Seluruh jadwal dan notifikasi menggunakan format **24 jam WIB**.
- **Aturan Jenis Kegiatan Per Peran**:
  - **Admin PA**: menggunakan opsi **Rapat Koordinasi** (tanpa `Rapat Harian` dan tanpa `LK II`); opsi pemateri non-instruktur berlabel **`Pemateri luar`**.
  - **Admin BPL**: tanpa opsi `LK II` pada form buat agenda.
  - **Instruktur**: agenda yang diajukan harus disetujui Admin BPL di menu Tugas sebelum tampil di jadwal.
- **Kalender 4 Warna Status** (`Agenda::kategoriKalender()`):
  - **Hijau**: Terlaksana (`selesai`)
  - **Kuning**: Proses (`menunggu_bpl`, `revisi`, atau agenda hari ini/lewat yang belum disahkan)
  - **Merah**: Batal (`dibatalkan`, `ditolak`)
  - **Abu-abu**: Terjadwal (`terbit` di tanggal mendatang)
- **Konfirmasi Kehadiran anti-human error**:
  - Dialog konfirmasi sistem saat klik Hadir / Tidak Hadir; begitu kader menekan **Hadir**, status terkunci permanen (tidak dapat di-undo) dan boks konfirmasi disembunyikan.
  - Instruktur yang menjadi pemateri pada suatu agenda tidak menerima notifikasi/boks konfirmasi kehadiran sebagai peserta pada mode Instruktur.
- **Absensi, Nilai, & Notulensi**:
  - Riwayat & rekap kehadiran menghitung akurat `Hadir + Tidak Hadir = Sasaran` (mengecualikan pemateri).
  - Agenda yang absensinya sudah disahkan otomatis diringkas menjadi section tertutup yang dapat diklik untuk membuka detailnya.
  - Notulensi & Berita Acara mewajibkan pengisian kolom **Poin Penting** dan **Tindak Lanjut**, lalu menghasilkan **Berita Acara PDF ber-kop** otomatis ke Arsip Dokumen.

### 3.5 Tahap 4 — Surat Mandat, Riwayat Pengelolaan, & Surat Masuk
- **Surat Mandat Training (`SuratMandat::jenjangTersediaUntuk()`)**:
  - Sistem memeriksa riwayat sertifikat kader secara otomatis: jenjang yang sudah pernah diikuti tidak muncul lagi di pilihan.
  - **LK III** dan **SC** hanya tersedia jika kader sudah lulus **LK II**; **LKK** khusus kader perempuan.
  - Mandat non-SC (`LK II`, `LK III`, `LKK`, `LPP`) diproses **Admin PA**; Mandat **`SC`** diproses **Admin BPL**.
- **Riwayat Pengelolaan Instruktur**: Instruktur dapat mengajukan riwayat pengelolaan beserta bukti SK PDF untuk diverifikasi BPL; penugasan dari SK MoT/Screener LK I di dalam sistem otomatis masuk sebagai riwayat terverifikasi; tersedia rekap & ekspor `.xlsx`.
- **Surat Masuk Admin PA**: Daftar surat permohonan publik dengan tindak lanjut status, catatan, dan tombol 1-klik **Buat Surat Balasan di Workspace** yang otomatis mengisi pengirim & perihal surat.

### 3.6 Tahap 5 — Arsip Dokumen, Profil Publik, Log Aktivitas, & Backup
- **Arsip Dokumen Terpusat**: Pencarian, filter tahun & kategori dengan paginasi 20/halaman sesuai hak akses masing-masing peran (Super Admin, Admin PA, Admin BPL).
- **Profil & Struktur Bidang**: Edit periode, sambutan, kontak, dan susunan pengurus PA/BPL yang langsung tampil di halaman publik sekaligus menjadi sumber **Penanda Tangan** di Workspace.
- **Log Aktivitas & Backup**: Pencatatan audit trail seluruh aksi penting (+ ekspor `.xlsx`) dan backup/pemulihan basis data format `.json` oleh Super Admin.

### 3.7 Modul Internship Course (Persiapan Senior Course)
- **Kelola & Toggle di Dashboard BPL (`/bpl/internship-course`)**:
  - Admin BPL dapat mengaktifkan atau menonaktifkan fitur secara global. Ketika dinonaktifkan, menu disembunyikan bagi kader yang belum mendaftar, namun kader yang **sudah terdaftar** tetap dapat mengakses progresnya hingga selesai.
  - Admin BPL menetapkan daftar instruktur **BTQ** dan **Pedoman Perkaderan**, serta memilih daftar **5 Materi Wajib / Sindikat Pilihan** (*Nilai-nilai Dasar Perjuangan, SPI & SPHMI, Konstitusi HMI, Mission HMI, KMO*).
- **Kurikulum Indikator Bertingkat 4 Level** (dengan warna indikator stage hijau tegas & auto-reorder urutan tanpa duplikasi):
  1. **Bab** (khusus Sindikat Pilihan dimulai dari pemilihan salah satu dari **5 Materi Wajib** terlebih dahulu, lalu masuk ke daftar Bab per materi).
  2. **Judul / Pokok Bahasan**
  3. **Rincian & Indikator Capaian**
  4. **Metode Uji**
  *(Dilengkapi indikator bawaan lengkap BTQ Makharijul & Sifatul Huruf, Tajwid, Sejarah Al-Qur'an, Nahwu Al-Ajurrumiyyah, Shorof Tsulatsi Mujarrad, Pedoman Perkaderan, dan Sindikat Pilihan).*
- **Alur Kader & 3 Instruktur Paralel (Model Progres ala Cisco)**:
  - Tersedia bagi kader lulus **LK II / LK III**.
  - Saat mendaftar, kader memilih Instruktur **BTQ**, Instruktur **Pedoman Perkaderan**, dan **Materi Sindikat Pilihan** (instruktur sindikat otomatis terisi berdasarkan spesialisasi materi yang dipegang instruktur).
  - Ketiga instruktur terpilih menerima notifikasi otomatis dan melakukan penilaian per indikator dengan status **Belum / Proses / Lulus** + catatan pembimbing. Progres persentase dihitung otomatis per bidang maupun keseluruhan.

### 3.8 Modul Workspace (Ruang Tulis 2-Pane) & Admin Surat

```mermaid
flowchart LR
    ADM["Admin Surat (/workspace/admin): Pedoman Format, Jenis Surat, Kop Surat, Penanda Tangan, Penomoran, Studio Header"] --> WS["Workspace Buku Agenda (/workspace)"]
    DB["Data Sistem (Profil Login, Kader, Pengurus, LK I, Agenda, Mandat, Surat Masuk)"] --> HYD["WorkspaceDataHydratorService (RBAC & Anti-IDOR)"]
    HYD --> ED["Editor Ruang Tulis 2-Pane (/workspace/editor/{jenis})"]
    WS --> ED
    ED --> OUT["Ekspor 1:1: PDF Resmi (DomPDF), Word (.docx), Cetak Browser, CSV, TXT"]
```

- **Pemisahan Menu Jelas**:
  - **`Workspace` (`/workspace`)**: Buku Agenda surat keluar, filter unit/status/pencarian, tombol **`+ Surat baru`** dengan pilihan **Tarik Data Otomatis ke Isi Surat**, duplikat, hapus (dengan dialog sistem), dan ekspor agenda `.csv`.
  - **`Admin Surat` (`/workspace/admin`)**: Tab **Pedoman Format**, **Jenis Surat** (12 jenis termasuk SK MoT, SK Screener, Surat Mandat, Berita Acara, Undangan, Permohonan, Pemberitahuan, Keterangan, Tugas, Pengumuman, SK, Surat Kosong), **Kop Surat** (unit BPL, Bidang PA, & Komisariat), **Penanda Tangan** (termasuk 1-klik tarik dari Data Pengurus), **Penomoran Otomatis** (kode internal `A` / eksternal `B` + kalender Hijriah/Masehi), **Pengguna**, **Keamanan & Data** (ekspor/impor/reset JSON), serta **Studio Header & Garis Bebas**.
- **Editor Ruang Tulis 2-Pane 50/50 (`/workspace/editor/{jenis}`)**:
  - Tulis teks polos di panel kiri dengan toolbar ringkas 2 baris (`Paragraf`, `B I U`, warna/ukuran/jarak, daftar, perataan, tabel, bingkai, gambar, `≡ Rincian`, `“ Kalimat baku`) + tombol **`Tarik Data`**.
  - Pratinjau kertas **Legal (21,59 × 35,56 cm)** / **A4** / **F4** secara live di panel kanan lengkap dengan Kop Surat, Bismillah (`AmiriArab`), perataan otomatis `Label : Nilai`, seret & ubah ukuran TTD/stempel, seret lebar kolom tabel, modal **Data Surat**, drawer **Format**, modal **Isi Lampiran** (`....`), modal **Panduan Menulis (`?`)**, dan auto-save ke PostgreSQL.
  - Sinkronisasi penuh dengan dokumen inti: membuka SK MoT/Screener (`sumber=sk_lk1`), Surat Mandat (`sumber=surat_mandat`), atau Berita Acara (`sumber=agenda` / `pengajuan_lk1`) di Workspace langsung menyinkronkan nomor & PDF ke entitas sumbernya.

### 3.9 Notifikasi Terpadu & Gateway WhatsApp Otomatis
- **Lonceng Notifikasi**: Ikon lonceng di sudut kanan atas menampilkan daftar notifikasi interaktif yang bisa diklik langsung menuju detail halaman terkait (tanpa menu sidebar terpisah).
- **WhatsApp Otomatis (`WhatsappService.php` + `wa-gateway/server.js`)**:
  - Setiap notifikasi sistem otomatis diteruskan ke nomor WhatsApp pengguna (`users.no_hp` atau fallback `kader.hp`, dinormalisasi otomatis ke `628xxx`) tanpa perlu menu konfigurasi di dashboard.
  - Mendukung bridge lokal **Baileys** (`http://127.0.0.1:3001/send`, dipasangkan lewat `Hubungkan-WhatsApp.bat`), maupun provider produksi **Fonnte**, **Wablas**, atau **Webhook VPS** cukup melalui `.env`. Seluruh percobaan kirim dicatat di tabel `whatsapp_logs`.

---

## 4. Arsitektur Basis Data PostgreSQL (31 Tabel Domain)

Seluruh skema dikelola melalui 13 file migrasi pada `database/migrations/` (ditambah 6 tabel infrastruktur Laravel: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`).

| Kelompok Domain | Tabel PostgreSQL | Ringkasan Peran |
|---|---|---|
| **Identitas & Organisasi** | `users`, `komisariat`, `kader`, `profil_bidang`, `pengurus`, `pengaturan` | Akun + peran + `session_version` + `sandi_terenkripsi`, master komisariat, biodata kader & flag instruktur, struktur publik PA/BPL, konfigurasi JSON sistem |
| **Master & Sertifikat** | `jenis_pelatihan`, `materi`, `kader_spesialisasi`, `sertifikat`, `berkas` | Master jenjang & materi, pivot spesialisasi instruktur, riwayat sertifikat kader, metadata file privat (disk, path UUID, MIME, ukuran, SHA-256) |
| **Alur LK I (Tahap 2)** | `pengajuan_lk1`, `dokumen_tahap`, `riwayat_tahap`, `sk_lk1`, `pendaftar_lk1`, `penilaian_lk1` | State machine 7 tahap pengajuan LK I, unggahan PDF per tahap, jejak revisi, SK MoT & Screener, pendaftar publik/manual, penilaian kuantitatif & kualitatif MoT |
| **Agenda & Absensi (Tahap 3)** | `agenda`, `agenda_penerima` | Jadwal kegiatan, status persetujuan BPL, sasaran, absensi & verifikasi kehadiran, notulensi, berita acara PDF |
| **Mandat, Riwayat, & Surat Masuk (Tahap 4)** | `surat_mandat`, `riwayat_pengelolaan`, `surat_masuk` | Pengajuan & penerbitan surat mandat training, catatan pengelolaan training instruktur, surat permohonan publik masuk |
| **Internship Course** | `ic_bab`, `ic_indikator`, `ic_pendaftaran`, `ic_penilaian` | Struktur kurikulum 4 level (Bab → Pokok Bahasan → Rincian → Metode Uji), pendaftaran kader + 3 instruktur paralel, penilaian progres per indikator |
| **Workspace Persuratan** | `workspace_dokumen` | Buku agenda surat keluar, unit (`bpl`/`pa`/`komisariat`), nomor surat, tanggal, penanda tangan, status (`draf`/`bernomor`), payload JSON konten & layout Ruang Tulis |
| **Audit & Notifikasi** | `notifikasi`, `whatsapp_logs`, `log_aktivitas` | Notifikasi in-app, log pengiriman WhatsApp, jejak audit seluruh aksi pengguna |

---

## 5. Arsitektur Kode & Direktori Proyek

```text
dashboard-pa-bpl/
├── app/
│   ├── Http/
│   │   ├── Controllers/        # 28 Controller (Auth, Beranda, Publik, Akun, Master, Kader, Sertifikat,
│   │   │                       #   Instruktur, PengajuanLk1, PendaftarLk1, PenilaianLk1, Agenda, Absensi,
│   │   │                       #   FollowUp, SuratMandat, RiwayatPengelolaan, SuratMasuk, Tugas, Arsip,
│   │   │                       #   Profil, ProfilBidang, KopSurat, Log, Backup, Notifikasi, Berkas,
│   │   │                       #   InternshipCourse, Workspace)
│   │   └── Middleware/         # CekPeran, PastikanAkunAktif, SecurityHeaders, NoCacheHeaders
│   ├── Models/                 # 29 Eloquent Models
│   └── Services/               # 13 Domain Services (Akun, Audit, Berkas, DokumenGenerator, Excel,
│                               #   InternshipCourse, Menu, Notifikasi, Tugas, Whatsapp,
│                               #   WorkspaceDataHydrator, WorkspaceRuangTulis, Workspace)
├── config/pabpl.php            # Konfigurasi batas unggah, brute-force, urutan jenjang, WhatsApp
├── database/
│   ├── migrations/             # 13 file migrasi PostgreSQL
│   └── seeders/                # IntiSeeder, ContohSeeder, DatabaseSeeder
├── deploy/
│   ├── nginx-pabpl.conf        # Template virtual host Nginx + PHP 8.3-FPM untuk VPS
│   └── backup-vps.sh           # Skrip backup otomatis PostgreSQL + berkas privat via cron
├── public/
│   ├── build/assets/           # Bundel Tailwind CSS v4 & Alpine.js siap pakai
│   ├── css/                    # theme-figma.css, workspace-rt.css, workspace-rt-editor.css, bookman-font.css
│   ├── fonts/                  # amiri-arab.woff2, bookman/, georgia/, tahoma/
│   ├── images/                 # logo-bpl-hmi.png & aset visual institusional
│   └── js/                     # rt-formatter.js, rt-stylebar.js, rt-toolbar.js, rt-editor.js, workspace-tools.js
├── resources/views/            # 30 folder Blade view (layouts, publik, auth, beranda, workspace, ic, lk1, pdf, dll.)
├── routes/web.php              # Peta rute lengkap dengan middleware RBAC & throttling
├── scripts/                    # start-lokal.ps1 & stop-lokal.ps1
├── tests/Feature/              # 10 file Feature Test PHPUnit (55 tests, 1.306 assertions)
├── wa-gateway/                 # Bridge Node.js Baileys lokal (:3001)
├── Mulai-Dashboard.bat         # Launcher 1-klik lokal Windows
├── Hentikan-Dashboard.bat      # Stopper 1-klik lokal Windows
└── Hubungkan-WhatsApp.bat      # Pairing QR WhatsApp lokal Windows
```

---

## 6. Arsitektur Keamanan & Penyimpanan Berkas Privat

1. **Proteksi Brute-Force Login Dual-Layer (`AuthController`)**:
   - Pembatasan per kombinasi IP + identifier **dan** lockout akun lintas IP (`5×` gagal → kunci `15` menit), diperiksa **sebelum** verifikasi hash bcrypt, dengan pesan gagal seragam agar tidak membocorkan eksistensi username.
2. **Manajemen Kata Sandi & Pemutusan Sesi Real-Time (`User`, `PastikanAkunAktif`)**:
   - Hash autentikasi memakai `bcrypt` dengan mutator anti *double-hashing*; salinan sandi untuk fitur pantau Super Admin dienkripsi simetris **AES-256** (`Crypt::encryptString`) yang terikat `APP_KEY` dan disembunyikan dari serialisasi model (`$hidden`).
   - Kata sandi baru wajib minimal 8 karakter (kombinasi huruf + angka) dan tidak boleh sama dengan sandi lama.
   - Setiap penonaktifan akun, perubahan peran, atau reset sandi menaikkan `users.session_version` sehingga seluruh sesi di perangkat lain terputus seketika pada request berikutnya.
3. **Strict Whitelist RBAC & Proteksi IDOR**:
   - Semua rute terproteksi middleware `auth`, `aktif`, `nocache`, dan `peran:...`.
   - Otorisasi tingkat baris (row-level) diterapkan pada `BerkasController`, `KaderController`, `PengajuanLk1Controller`, `WorkspaceController`, dan `WorkspaceDataHydratorService` (Komisariat terisolasi pada komisariatnya tanpa NIM; Kader terisolasi pada biodata & dokumennya sendiri).
4. **Penyimpanan Berkas Privat di Luar `public/` (`BerkasService`)**:
   - Seluruh PDF, foto kader, dan berkas Word disimpan di `storage/app/private/dokumen/YYYY/MM/<uuid>.*` (mudah dipindah ke S3/Cloudflare R2 lewat variabel `FILESYSTEM_DOCS_DISK`).
   - Validasi berlapis: batas ukuran (5 MB), **Magic Bytes** biner (`%PDF-`, header JPG/PNG/WEBP, header ZIP `PK\x03\x04` + struktur OOXML `word/document.xml` untuk `.docx`), checksum **SHA-256**, pembersihan berkas yatim (`hapusJikaTidakDipakai`), dan pengiriman via streaming berotorisasi (`Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`).
5. **HTTP Security Headers (`SecurityHeaders`, `NoCacheHeaders`)**:
   - `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies: none`, `Content-Security-Policy` ketat, `Strict-Transport-Security` (HSTS pada HTTPS), dan `Cache-Control: no-store` untuk area terautentikasi.
6. **Sanitasi Dokumen & Anti-Injeksi**:
   - Sanitasi HTML ketat pada konten Workspace (`WorkspaceService::sanitasiHtml()`) mencegah XSS sembari menjaga tag/kelas tata letak surat resmi.
   - Perlindungan *Excel Formula Injection* pada seluruh ekspor `.xlsx` dan `.csv` (`=`, `+`, `-`, `@`).
   - Nol pemanggilan dialog bawaan browser (`alert()`, `confirm()`, `prompt()`) di seluruh antarmuka; seluruh konfirmasi memakai modal resmi sistem.

---

## 7. Panduan Menjalankan di Lokal (Windows) & Deploy VPS

### A. Menjalankan di Lokal (Windows)
1. **Cara 1-Klik**: Klik ganda **`Mulai-Dashboard.bat`** (menjalankan PostgreSQL 16 lokal + server Laravel di `http://127.0.0.1:8000`).
2. **Lewat PowerShell**:
   ```powershell
   .\scripts\start-lokal.ps1
   ```
3. **Menghubungkan WhatsApp Gateway Lokal (Opsional)**: Klik ganda **`Hubungkan-WhatsApp.bat`**, lalu pindai QR di terminal menggunakan WhatsApp (perangkat tertaut).
4. **Menghentikan Layanan Lokal**: Klik ganda **`Hentikan-Dashboard.bat`** atau jalankan `.\scripts\stop-lokal.ps1`.

### Akun Uji Coba Lokal (`ContohSeeder`, Sandi Bawaan: `Demo1234`)

| Peran | Username | Catatan |
|---|---|---|
| Super Admin | `superadmin` | Akses penuh sistem, akun, master data, & Admin Surat |
| Admin PA | `adminpa` | Operasional Bidang PA, kader, sertifikat, & verifikasi LK I |
| Admin BPL | `adminbpl` | Operasional BPL, instruktur, SK MoT/Screener, & Internship Course |
| Komisariat | `kom1.bekasi` | Pengajuan & pendaftar LK I, kader tanpa NIM, Admin Surat unit komisariat |
| Kader + Instruktur (SC) | `fajar.ramadhan` | Memiliki peran ganda `Kader ↔ Instruktur` |
| Kader | `rizky.pratama` | Lulus LK II, dapat mengakses Internship Course & ajukan Mandat LK III/SC |

### B. Deploy ke VPS Produksi (Ubuntu + Nginx + PHP 8.3-FPM + PostgreSQL 16)
1. Siapkan PHP 8.3 (`pdo_pgsql`, `mbstring`, `xml`, `zip`, `gd`, `intl`, `bcmath`), PostgreSQL 16, Composer, dan Nginx.
2. Salin konfigurasi virtual host dari `deploy/nginx-pabpl.conf` dan aktifkan SSL (Certbot/HTTPS).
3. Konfigurasi `.env` produksi:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda.id`
   - `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`
   - Kredensial PostgreSQL produksi (`DB_CONNECTION=pgsql`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
   - Kosongkan `PABPL_SEED_DEMO_PASSWORD=` sebelum menjalankan `php artisan migrate --force && php artisan db:seed --class=IntiSeeder --force`.
   - Untuk WhatsApp produksi, isi `WHATSAPP_ENABLED=true`, `WHATSAPP_PROVIDER=fonnte|wablas|webhook`, `WHATSAPP_ENDPOINT`, dan `WHATSAPP_TOKEN`.
4. Jadwalkan backup otomatis harian menggunakan `deploy/backup-vps.sh` melalui `crontab`.

> **Catatan Lingkungan Windows Lokal**: `npm run build` di mesin Windows lokal dapat terblokir oleh Windows App Control; aset CSS/JS tambahan diletakkan langsung di `public/css/` dan `public/js/` sehingga berjalan langsung tanpa perlu kompilasi ulang Vite.

---

## 8. Ringkasan Pengujian Otomatis (`tests/Feature/`)

Seluruh pengujian berjalan menggunakan PostgreSQL uji (`pabpl_test`) dengan perintah `php artisan test --compact`. Status terverifikasi: **55 passed, 1.306 assertions, 0 failed**.

| File Pengujian | Fokus Pengujian |
|---|---|
| `AuthKeamananTest.php` | Brute-force dual-layer, lockout lintas IP, wajib ganti sandi awal, pemutusan sesi `session_version`, HTTP security headers |
| `RbacDanMasterTest.php` | Strict Whitelist RBAC 6 peran, isolasi Super Admin, CRUD master komisariat/pelatihan/materi |
| `KaderBerkasPdfTest.php` | CRUD Kader, impor/ekspor `.xlsx`, sembunyikan NIM bagi Komisariat, validasi magic bytes PDF/foto, aktivasi SC → Instruktur |
| `Tahap2Lk1WorkflowTest.php` | Alur penuh LK I 7 tahap, pendaftaran publik, SK MoT/Screener (PDF + DOCX), penilaian MoT, konversi kader baru, ZIP |
| `Tahap345WorkflowTest.php` | Agenda & persetujuan BPL, konfirmasi hadir anti-undo, absensi & nilai, notulensi/berita acara PDF, Surat Mandat, Riwayat Pengelolaan, Surat Masuk, Arsip, Backup |
| `InternshipCourseTest.php` | Konfigurasi & toggle BPL, struktur bertingkat 4 level + auto-reorder urutan, pendaftaran kader & 3 instruktur paralel, penilaian & kalkulasi progres |
| `WorkspaceTest.php` | Buku Agenda, pemisahan menu Workspace & Admin Surat, RBAC unit Komisariat, editor Ruang Tulis 2-pane, tarik data lintas modul & proteksi IDOR, penomoran, ekspor PDF 1:1 / DOCX / CSV / TXT |
| `WhatsappNotifikasiTest.php` | Pengiriman notifikasi otomatis WhatsApp, normalisasi nomor `628xxx`, pencatatan `whatsapp_logs` |
| `AuditMenyeluruhSemuaAlurTest.php` | Uji regresi menyeluruh lintas seluruh peran dan skenario A–G end-to-end |
| `ExampleTest.php` | Verifikasi halaman publik `/` |
