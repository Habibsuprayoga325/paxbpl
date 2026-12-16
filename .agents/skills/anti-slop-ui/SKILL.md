---
name: anti-slop-ui
description: Standar desain antarmuka institusional bersih tanpa ciri khas AI slop untuk seluruh halaman Dashboard PA × BPL (Tahap 1–5).
---

# Standar Desain Anti-AI-Slop — Dashboard PA × BPL

Gunakan panduan ini setiap kali merancang atau merevisi tampilan Blade/CSS pada proyek ini agar hasilnya terlihat seperti sistem organisasi resmi buatan desainer manusia (terinspirasi Tabler, TailAdmin, Shadcn, dan portal kelembagaan modern).

## Daftar Larangan Keras (Dilarang Muncul di Halaman Mana Pun)
1. **Dilarang memakai latar belakang gradasi norak / sunburst / radial glow** (tidak ada `repeating-conic-gradient`, tidak ada `radial-gradient` neon, tidak ada kartu `backdrop-blur` kaca buram di atas warna gelap).
2. **Dilarang memakai pill badge dengan titik warna di sebelah teks** (contoh yang dilarang: `[ ● Admin BPL ]`, `[ ● SISTEM MANAJEMEN ... ]`, `● Aktif`). Status dan label peran cukup berupa teks polos atau tag persegi panjang tipis (`rounded`, `border`, tanpa dot).
3. **Dilarang memakai sudut membulat berlebihan** (`rounded-3xl`, `rounded-2xl` pada kartu data). Gunakan radius terkendali (`rounded-md` / `rounded-lg`, 6–8 px).
4. **Dilarang menumpuk bayangan tebal** (`shadow-xl`, `shadow-2xl`) pada kartu biasa. Gunakan garis tepi tipis `1px` (`border-line-200`) dan kontras warna permukaan (`#F7F8F7` kanvas vs `#FFFFFF` panel).
5. **Dilarang memasang kartu angka bernomor generik** (`01`, `02`, `03`, `04`) atau teks slogan pemasaran ala SaaS buatan AI. Gunakan bahasa Indonesia formal dan langsung ke fungsi nyata organisasi.
6. **Dilarang memberi ikon dekoratif acak** pada setiap label/judul yang tidak membantu pemindaian data.

## Prinsip Visual Wajib
- **Palet Warna Terkendali (berasal dari Logo BPL HMI)**:
  - Kanvas halaman: `#F7F8F7` (putih abu netral tenang)
  - Permukaan kartu/panel/topbar: `#FFFFFF` dengan border `#E2E7E4`
  - Hijau HMI Institusional: `#0B3B21` (sidebar solid datar), `#0F6A36` (tombol aksi utama & penekanan aktif), `#0C532A` (hover)
  - Teks utama: `#141A17` (charcoal gelap, bukan hitam pekat), teks sekunder `#526058`
  - Aksen Kuningan/Emas Kompas logo: `#9A7D1E` / `#FBF7E8` dipakai hemat hanya untuk penanda Instruktur / peringatan penting
  - Bahaya: `#B42318` / `#FEF3F2`
- **Tipografi & Kepadatan Data**:
  - Sans: `Plus Jakarta Sans`, Mono: `IBM Plex Mono` untuk NIM, username, kode, tanggal, dan angka statistik (`tabular-nums`).
  - Header halaman ringkas (`text-xl font-bold tracking-tight`), angka KPI sejajar dalam blok horizontal tersegmentasi (`divide-x`) atau kartu datar rapi.
- **Keadaan Form & Interaksi**:
  - Selalu pertahankan input `old(...)` jika validasi gagal dan tampilkan pesan error bahasa Indonesia yang jelas dekat konteksnya.
