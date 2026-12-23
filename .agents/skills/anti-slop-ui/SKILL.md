---
name: anti-slop-ui
description: Standar tampilan Dashboard PA × BPL bergaya template Figma "Management dashboard (Community)". Pakai setiap kali membuat atau mengubah Blade/CSS, supaya warna, komponen, dan aksesibilitas tetap seragam dan tidak tampak seperti hasil AI generik.
---

# Standar Tampilan Dashboard PA × BPL

Acuan tata letak: template Figma "Management dashboard (Community)". Acuan warna: logo BPL dan bendera HMI, yaitu hijau, hitam, dan putih. Keduanya dipilih pemilik proyek untuk semua halaman. Palet biru, krem, dan plum dari Figma warna kuning, serta font Plus Jakarta Sans tidak dipakai.

## 1. Warna

Sumber warna hanya satu: blok `@theme` di `resources/css/app.css`. Untuk mengganti warna, ubah di sana lalu jalankan `npm run build`.

| Keluarga token | Arti | Contoh pemakaian |
| --- | --- | --- |
| `hmi` (700 = `#00753A`) | hijau, warna utama | tombol utama, tautan, status berhasil/aktif |
| `hmi-900` (`#12211A`) | hitam kehijauan | bidang gelap, status khusus dan label Instruktur dengan teks putih |
| `peach` (500 = `#3D4F45`) | arang (hitam kehijauan): menunggu, perlu tindakan | status "Menunggu", "Draf", latar putih bergaris arang |
| `gold` | arang pada halaman lama | hindari di halaman baru, pakai `peach` |
| `kuning` | hanya legenda "Kuning: Proses" di kalender agenda | jangan dipakai di tempat lain |
| `taupe` | netral kehijauan | latar kecil, tab, menu aktif |
| `canvas` (`#F6F8F5`) | latar halaman | `body` |
| `ink` | teks | 950 judul, 800 isi, 600/500 keterangan |
| `line` | garis tepi | 200 kartu, 400 tepi kolom isian |
| `danger` | ditolak, hapus, galat | tombol hapus, pesan galat |

Aturan:
- Jangan menulis kode warna di Blade atau CSS komponen. Pakai kelas `text-ink-600`, `bg-hmi-700`, atau `var(--color-hmi-700)`.
- Pengecualian: `public/css/workspace-rt-editor.css` (halaman editor berdiri sendiri, nilainya harus sama dengan `@theme`), kertas surat, dan pilihan warna kop.
- Nama `peach`, `taupe`, dan `gold` berasal dari versi lama dan dipertahankan agar kelas yang ada tetap jalan. Ikuti arti di tabel, bukan namanya.
- Kotak, tombol, dan latar berwarna kuning tidak dipakai, sesuai permintaan pemilik proyek.
- Arti status tidak boleh hanya lewat warna. Selalu sertakan teksnya.

## 2. Huruf

- Font antarmuka: Poppins. Angka sejajar memakai kelas `tabular-nums`.
- Judul halaman `text-2xl font-semibold tracking-tight`, judul kartu `.fg-card-title`, isi 14px, keterangan 13px.
- Ukuran terkecil 12px. Jangan memakai `text-[10px]` atau `text-[11px]`.
- Label dan judul memakai huruf biasa. Jangan memakai `uppercase tracking-wider`.

## 3. Komponen

Pakai komponen yang sudah ada sebelum membuat yang baru. Definisinya di `public/css/theme-figma.css`, versi Blade di `resources/views/components/ui/`.

| Kebutuhan | Kelas |
| --- | --- |
| Kartu | `.fg-card`, `.fg-card-title`, `.fg-card-desc` |
| Tombol | `.fg-btn-primary`, `.fg-btn-secondary`, `.fg-btn-ghost`, `.fg-btn-danger`, ukuran kecil `.fg-btn-sm` |
| Status | `.fg-status` + `berhasil`, `menunggu`, `khusus`, `bahaya` |
| Pesan | `.fg-alert` |
| Tabel | `.fg-table-wrap` > `.fg-table.bertumpuk`, setiap `td` diberi `data-label` |
| Tab | `.fg-tabs` > `.fg-tab` (`aktif` + `aria-current="page"`) |
| Isian | `.fg-label`, `.fg-input`, `.fg-hint`, `.fg-error` |
| Jendela | `.fg-modal` > `.fg-modal-box` dengan `role="dialog"` dan `aria-modal="true"` |
| Angka ringkasan | `.fg-stat`, `.fg-stat-label`, `.fg-stat-value` |
| Kosong | `.fg-empty` |

Workspace dan Admin Surat memakai keluarga `.rt-*` di `public/css/workspace-rt.css` dengan token warna yang sama. Halaman publik memakai `public/css/publik.css`.

- Ilustrasi 3D dari `public/images/3d/`: satu gambar di kepala halaman (`<x-ui.kepala-halaman gambar="map">` atau kelas `.fg-gambar-kepala`, tersembunyi di HP) dan satu di keadaan kosong (`<x-ui.kosong gambar="map">`). Pilih objek yang sesuai isi halaman, beri `alt=""`, dan jangan menaruhnya di dalam tabel berisi data, formulir, atau setiap kartu.
- Satu area cukup punya satu tombol utama. Aksi lain memakai `secondary` atau `ghost`.
- Sudut membulat: kartu 16 sampai 22px, isian sekitar 10 sampai 12px, tombol sesuai komponennya. Bentuk pil boleh untuk tombol di Workspace dan halaman publik.
- Pembatas kartu memakai garis tipis `line-200`. Bayangan lembut hanya untuk jendela dan menu.

## 4. Yang dilarang

1. Gradasi baru. Yang diizinkan hanya `.fg-hero`, `.fg-promo-card`, dan yang sudah ada di `publik.css`.
2. Efek kaca buram, cahaya neon, dan pola sunburst.
3. Titik warna di sebelah teks status, misalnya `● Aktif`.
4. `shadow-xl` atau `shadow-2xl` pada kartu biasa.
5. Nomor hias `01`, `02`, `03`. Angka urutan hanya boleh bila memang menunjukkan langkah, seperti alur pendaftaran.
6. Slogan pemasaran. Tulis fungsi nyatanya dalam bahasa Indonesia yang jelas.
7. Ikon hias yang tidak membantu pengguna mengenali menu atau data. Ilustrasi 3D punya aturan sendiri di bagian 3.
8. `alert()` dan `confirm()` bawaan browser. Pakai atribut `data-konfirmasi` yang sudah ada.

## 5. Mudah dipakai

- Periksa lebar 390px dan 1366px. Halaman tidak boleh bergeser ke samping.
- Di HP, tabel berubah menjadi blok per baris melalui `.bertumpuk` dan `data-label`.
- Tombol dan tautan aksi setinggi minimal 36px, aksi utama di HP 44px.
- Setiap isian punya `<label for>` atau `aria-label`. Tombol berisi ikon saja wajib punya `aria-label`.
- Kontras teks minimal 4,5:1, tepi kolom isian 3:1. Jangan menghapus tanda fokus keyboard.

- Gerakan harus berhenti bila pengguna memilih "kurangi gerakan" (`prefers-reduced-motion`).

**Halaman publik:** jangan menampilkan data pribadi atau internal. Cek status hanya menunjukkan statusnya, tanpa nama, nomor pendaftaran, dan alasan penolakan.

## 6. Yang tidak boleh berubah saat memperbaiki tampilan

- `action`, `method`, `name`, `value`, `@csrf`, `@method`, `route(...)`, `old(...)`, dan syarat `@if` peran.
- Atribut Alpine (`x-data`, `x-model`, `x-show`, `@click`) dan `id` yang dipakai JavaScript, terutama di Workspace.
- Gaya kertas surat: kelas `.f-*` dan `.l-*` di `workspace-rt-editor.css`, `.rt-mini-paper`, dan isi `resources/views/pdf/`. Semua ini memengaruhi hasil cetak.
- Pesan galat tetap berbahasa Indonesia dan muncul dekat isiannya. Isian lama tetap terisi saat validasi gagal.
- File PHP di `app/`, `routes/`, dan `database/` tidak diubah untuk urusan tampilan.

## 7. Sebelum selesai

1. `npm run build` lalu `php artisan view:clear`.
2. `php artisan test` di lingkungan pengembangan dengan database uji. Tes memeriksa sejumlah teks di tampilan.
3. Buka halaman yang berubah di lebar 390px dan 1366px dengan peran yang memakainya.
