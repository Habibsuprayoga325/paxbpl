<?php

namespace App\Services;

use App\Models\PengajuanLk1;
use App\Models\WorkspaceDokumen;
use Illuminate\Support\Str;

/**
 * Mengekstrak, menyinkronkan, dan membangun Lampiran Surat Undangan Pemateri
 * langsung dari Bagian A (Konsep Umum & Kurikulum — Materi Wajib & Muatan Lokal)
 * pada dokumen Workspace "Konsep Pelaksanaan LK I" (Tahap 4 Pendukung Rakor 2).
 */
class KonsepLk1MateriService
{
    public const KATEGORI_WAJIB = 'wajib';

    public const KATEGORI_MUATAN_LOKAL = 'muatan_lokal';

    /**
     * Daftar pola materi wajib baku Pedoman Perkaderan HMI untuk klasifikasi otomatis.
     *
     * @var array<int, string>
     */
    private const KATA_KUNCI_WAJIB = [
        'nilai-nilai dasar perjuangan',
        'nilai nilai dasar perjuangan',
        'ndp',
        'sejarah peradaban islam',
        'sejarah perjuangan hmi',
        'spi',
        'sph',
        'konstitusi hmi',
        'mission hmi',
        'misi hmi',
        'kepemimpinan dan manajemen organisasi',
        'kepemimpinan manajemen organisasi',
        'kmo',
    ];

    /**
     * Ekstrak daftar materi (Wajib & Muatan Lokal) dari teks Konsep Pelaksanaan LK I (Bagian A).
     * Detail TOR / sub-bahasan / pemateri yang sudah disimpan sebelumnya untuk judul materi yang sama tetap dipertahankan.
     *
     * @param  array<int, array<string, mixed>>  $existing
     * @return array<int, array{
     *     key: string,
     *     judul: string,
     *     kategori: string,
     *     kategori_label: string,
     *     sub_bahasan: string,
     *     tujuan: string,
     *     alokasi_waktu: string,
     *     hari_tanggal: string,
     *     nama_pemateri: string,
     *     asal_sumber: string
     * }>
     */
    public function ekstrakDariTeks(string $isiTeks, array $existing = []): array
    {
        $teks = str_replace(["\r\n", "\r"], "\n", $isiTeks);
        $bagianA = $this->potongBagianKurikulum($teks);
        $lines = explode("\n", $bagianA);

        $existingByKey = [];
        $existingBySlug = [];
        foreach ($existing as $row) {
            if (! is_array($row)) {
                continue;
            }
            $k = trim((string) ($row['key'] ?? ''));
            $j = trim((string) ($row['judul'] ?? ''));
            if ($k !== '') {
                $existingByKey[$k] = $row;
            }
            if ($j !== '') {
                $existingBySlug[$this->normalisasiSlug($j)] = $row;
            }
        }

        $kategoriAktif = self::KATEGORI_WAJIB;
        $hasil = [];
        $terlihatSlug = [];
        $currentIdx = null;

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);
            if ($trimmed === '') {
                continue;
            }

            // Abaikan judul utama Bagian A sendiri
            if (preg_match('/^#{1,4}\s*A\.\s*/i', $trimmed)) {
                continue;
            }

            // Deteksi sub-heading penanda kategori Materi Wajib vs Muatan Lokal
            $lower = mb_strtolower($trimmed);
            if (preg_match('/^(#{1,4}\s*)?(?:materi\s+)?(?:muatan\s+lokal|lokal|tambahan|suplemen|pendukung)\b/i', $trimmed)
                || (str_contains($lower, 'muatan lokal') && str_ends_with($trimmed, ':'))) {
                $kategoriAktif = self::KATEGORI_MUATAN_LOKAL;
                $currentIdx = null;

                continue;
            }
            if (preg_match('/^(#{1,4}\s*)?(?:lima\s+)?materi\s+wajib\b/i', $trimmed)
                || (str_contains($lower, 'materi wajib') && str_ends_with($trimmed, ':'))) {
                $kategoriAktif = self::KATEGORI_WAJIB;
                $currentIdx = null;

                continue;
            }

            // Baris sub-poin / uraian di bawah materi yang sedang dibaca (misal: "   - Sub bahasan..." atau "Sub-bahasan: ...")
            $indent = strlen($rawLine) - strlen(ltrim($rawLine));
            if ($currentIdx !== null && (
                ($indent >= 2 && preg_match('/^[-*•a-z]\s*[.)]?\s+(.+)$/i', $trimmed, $subM))
                || preg_match('/^(?:sub[\s-]*bahasan|pokok\s+bahasan|uraian|tor|fokus|tujuan)\s*:\s*(.+)$/i', $trimmed, $subM)
            )) {
                $barisSub = trim($subM[1]);
                if ($barisSub !== '' && ! preg_match('/^\.{2,}$/', $barisSub)) {
                    $lamaSub = (string) $hasil[$currentIdx]['sub_bahasan_auto'];
                    $hasil[$currentIdx]['sub_bahasan_auto'] = $lamaSub !== '' ? $lamaSub."\n- ".$barisSub : '- '.$barisSub;
                }

                continue;
            }

            // Item daftar bernomor (1., 2., 1)) atau bullet (- / * / •)
            if (preg_match('/^(?:\d+[.)]|[-*•])\s+(.+)$/', $trimmed, $m)) {
                $kandidat = $this->bersihkanJudulMateri($m[1]);
                if ($kandidat === '' || preg_match('/^\.{2,}$/', $kandidat) || str_contains(mb_strtolower($kandidat), 'tambahkan materi muatan lokal')) {
                    continue;
                }

                // Pisahkan jika format "Judul Materi : uraian singkat" atau "Judul Materi — uraian"
                $subInline = '';
                if (preg_match('/^(.+?)\s*(?::|\s[—–-]\s)\s*(.+)$/', $kandidat, $splitM)) {
                    $bagianJudul = trim($splitM[1], " .-\t");
                    $bagianUraian = trim($splitM[2]);
                    if (mb_strlen($bagianJudul) >= 3 && $bagianUraian !== '' && ! preg_match('/^\.{2,}$/', $bagianUraian)) {
                        $kandidat = $bagianJudul;
                        $subInline = '- '.$bagianUraian;
                    }
                }

                $slug = $this->normalisasiSlug($kandidat);
                if ($slug === '' || isset($terlihatSlug[$slug])) {
                    continue;
                }
                $terlihatSlug[$slug] = true;

                // Klasifikasi kategori: hormati sub-heading Muatan Lokal, atau deteksi dari daftar wajib baku
                $kategori = $kategoriAktif;
                if ($kategori === self::KATEGORI_WAJIB && ! $this->termasukMateriWajib($kandidat) && count($hasil) >= 5) {
                    $kategori = self::KATEGORI_MUATAN_LOKAL;
                }

                $prev = $existingBySlug[$slug] ?? $existingByKey['m_'.$slug] ?? null;
                $hasil[] = [
                    'key' => is_array($prev) && ! empty($prev['key']) ? (string) $prev['key'] : 'm_'.$slug,
                    'judul' => $kandidat,
                    'kategori' => $kategori,
                    'kategori_label' => $kategori === self::KATEGORI_MUATAN_LOKAL ? 'Materi Muatan Lokal' : 'Materi Wajib',
                    'sub_bahasan_auto' => $subInline,
                    'sub_bahasan' => is_array($prev) ? trim((string) ($prev['sub_bahasan'] ?? '')) : '',
                    'tujuan' => is_array($prev) ? trim((string) ($prev['tujuan'] ?? '')) : '',
                    'alokasi_waktu' => is_array($prev) ? trim((string) ($prev['alokasi_waktu'] ?? '')) : '',
                    'hari_tanggal' => is_array($prev) ? trim((string) ($prev['hari_tanggal'] ?? '')) : '',
                    'nama_pemateri' => is_array($prev) ? trim((string) ($prev['nama_pemateri'] ?? '')) : '',
                    'asal_sumber' => 'konsep_lk1',
                ];
                $currentIdx = count($hasil) - 1;
            }
        }

        // Gabungkan sub_bahasan_auto ke sub_bahasan bila user belum menimpa manual
        $final = [];
        foreach ($hasil as $item) {
            $autoSub = trim((string) ($item['sub_bahasan_auto'] ?? ''));
            if ($item['sub_bahasan'] === '' && $autoSub !== '') {
                $item['sub_bahasan'] = $autoSub;
            }
            unset($item['sub_bahasan_auto']);
            $final[] = $item;
        }

        return $final;
    }

    /**
     * Sinkronkan daftar materi ke `pengajuan_lk1.data['materi_konsep']` ketika dokumen Konsep Pelaksanaan LK I disimpan.
     *
     * @param  array<string, mixed>  $konten
     * @return array<int, array<string, mixed>>
     */
    public function sinkronkanDariKonten(PengajuanLk1 $pengajuan, array $konten): array
    {
        $teks = trim((string) ($konten['body_text'] ?? ($konten['isi_teks'] ?? '')));
        if ($teks === '' && ! empty($konten['body_html'])) {
            $teks = trim(html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>', '<br/>', '<br />', '</h2>', '</h3>'], "\n", (string) $konten['body_html'])), ENT_QUOTES, 'UTF-8'));
        }

        $data = is_array($pengajuan->data) ? $pengajuan->data : [];
        $existing = is_array($data['materi_konsep'] ?? null) ? $data['materi_konsep'] : [];

        $ekstrak = $this->ekstrakDariTeks($teks, $existing);
        if ($ekstrak === []) {
            return $existing;
        }

        $data['materi_konsep'] = $ekstrak;
        $data['materi_konsep_synced_at'] = now()->toIso8601String();
        $pengajuan->forceFill(['data' => $data])->save();

        return $ekstrak;
    }

    /**
     * Ambil daftar materi Konsep Pelaksanaan untuk satu Pengajuan LK I (termasuk fallback membaca dokumen Workspace bila belum tersinkron).
     *
     * @return array<int, array<string, mixed>>
     */
    public function daftarMateriUntukPengajuan(PengajuanLk1 $pengajuan): array
    {
        $data = is_array($pengajuan->data) ? $pengajuan->data : [];
        $tersimpan = is_array($data['materi_konsep'] ?? null) ? $data['materi_konsep'] : [];
        if ($tersimpan !== []) {
            return array_values($tersimpan);
        }

        // Cek dokumen Workspace konsep_lk1 milik pengajuan ini
        $slotId = WorkspaceDokumen::encodeSlotLk1($pengajuan->id, 'konsep_lk1');
        $wsDoc = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_LK1_KONSEP)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_DOKUMEN_LK1)
            ->where('sumber_id', $slotId)
            ->first();

        if ($wsDoc && is_array($wsDoc->konten)) {
            return $this->sinkronkanDariKonten($pengajuan, $wsDoc->konten);
        }

        return [];
    }

    /**
     * Cari satu materi berdasarkan key pada Pengajuan LK I.
     *
     * @return array<string, mixed>|null
     */
    public function cariMateri(PengajuanLk1 $pengajuan, string $key): ?array
    {
        foreach ($this->daftarMateriUntukPengajuan($pengajuan) as $item) {
            if ((string) ($item['key'] ?? '') === $key) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Perbarui detail TOR / sub-bahasan / alokasi waktu / nama pemateri untuk satu materi.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>|null
     */
    public function perbaruiDetailMateri(PengajuanLk1 $pengajuan, string $key, array $input): ?array
    {
        $daftar = $this->daftarMateriUntukPengajuan($pengajuan);
        $ditemukan = null;

        foreach ($daftar as &$item) {
            if ((string) ($item['key'] ?? '') !== $key) {
                continue;
            }
            if (array_key_exists('kategori', $input) && in_array($input['kategori'], [self::KATEGORI_WAJIB, self::KATEGORI_MUATAN_LOKAL], true)) {
                $item['kategori'] = (string) $input['kategori'];
                $item['kategori_label'] = $item['kategori'] === self::KATEGORI_MUATAN_LOKAL ? 'Materi Muatan Lokal' : 'Materi Wajib';
            }
            if (array_key_exists('sub_bahasan', $input)) {
                $item['sub_bahasan'] = trim((string) ($input['sub_bahasan'] ?? ''));
            }
            if (array_key_exists('tujuan', $input)) {
                $item['tujuan'] = trim((string) ($input['tujuan'] ?? ''));
            }
            if (array_key_exists('alokasi_waktu', $input)) {
                $item['alokasi_waktu'] = trim((string) ($input['alokasi_waktu'] ?? ''));
            }
            if (array_key_exists('hari_tanggal', $input)) {
                $item['hari_tanggal'] = trim((string) ($input['hari_tanggal'] ?? ''));
            }
            if (array_key_exists('nama_pemateri', $input)) {
                $item['nama_pemateri'] = trim((string) ($input['nama_pemateri'] ?? ''));
            }
            $ditemukan = $item;
            break;
        }
        unset($item);

        if ($ditemukan === null) {
            return null;
        }

        $data = is_array($pengajuan->data) ? $pengajuan->data : [];
        $data['materi_konsep'] = array_values($daftar);
        $data['materi_konsep_synced_at'] = now()->toIso8601String();
        $pengajuan->forceFill(['data' => $data])->save();

        return $ditemukan;
    }

    /**
     * Bangun paket konten siap pakai untuk Surat Undangan Pemateri (isi surat + lampiran TOR materi).
     *
     * @param  array<string, mixed>  $materi
     * @return array{
     *     judul_dok: string,
     *     perihal: string,
     *     kepada: string,
     *     baris_lampiran: string,
     *     body_text: string,
     *     lampiran_text: string
     * }
     */
    public function bangunPaketUndanganPemateri(PengajuanLk1 $pengajuan, array $materi): array
    {
        $pengajuan->loadMissing('komisariat');
        $komNama = $pengajuan->komisariat?->nama ?? 'Komisariat HMI';
        $komSingkat = $pengajuan->komisariat?->namaSingkat() ?? $komNama;
        $judulMateri = trim((string) ($materi['judul'] ?? 'Materi Latihan Kader I'));
        $kategoriLabel = (string) ($materi['kategori_label'] ?? (($materi['kategori'] ?? '') === self::KATEGORI_MUATAN_LOKAL ? 'Materi Muatan Lokal' : 'Materi Wajib'));
        $namaPemateri = trim((string) ($materi['nama_pemateri'] ?? ''));
        $hariTanggal = trim((string) ($materi['hari_tanggal'] ?? ''));
        $alokasiWaktu = trim((string) ($materi['alokasi_waktu'] ?? ''));

        $tglRentang = $pengajuan->tanggal_mulai
            ? $pengajuan->tanggal_mulai->translatedFormat('d F Y').($pengajuan->tanggal_selesai ? ' s.d. '.$pengajuan->tanggal_selesai->translatedFormat('d F Y') : '')
            : '....';
        $tempat = trim((string) ($pengajuan->tempat ?? '')) ?: '....';

        $tujuanBaris = $namaPemateri !== '' ? "Kakanda / Yunda {$namaPemateri}" : 'Kakanda / Yunda Pemateri';
        $kepada = "{$tujuanBaris}\ndi\nTempat";
        $perihal = "Undangan Pemateri {$judulMateri} — LK I {$komSingkat}";

        $bodyLines = [
            'Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat, taufik, dan hidayah-Nya kepada kita semua dalam menjalankan aktivitas keseharian. Aamiin.',
            '',
            "Sehubungan dengan akan dilaksanakannya Latihan Kader I (Basic Training) {$komNama} HMI Cabang (P) Kabupaten Bekasi, maka dengan ini kami memohon kesediaan Kakanda/Yunda untuk berkenan hadir sebagai Pemateri pada:",
            '',
            "Materi : {$judulMateri} ({$kategoriLabel})",
            'Hari / Tanggal : '.($hariTanggal !== '' ? $hariTanggal : $tglRentang),
            'Waktu : '.($alokasiWaktu !== '' ? $alokasiWaktu : '.... WIB'),
            "Tempat : {$tempat}",
            '',
            'Sebagai bahan acuan penyampaian materi, bersama surat ini kami lampirkan Kerangka Acuan Materi (TOR) yang telah disusun dalam Konsep Pelaksanaan LK I.',
            '',
            'Demikian surat undangan ini kami sampaikan. Atas perhatian, kesediaan, dan kontribusinya bagi perkaderan HMI kami ucapkan terima kasih.',
        ];

        $lampiranText = $this->bangunLampiranTor($pengajuan, $materi, $tglRentang, $tempat);

        return [
            'judul_dok' => "Undangan Pemateri: {$judulMateri}",
            'perihal' => $perihal,
            'kepada' => $kepada,
            'baris_lampiran' => '1 (Satu) Berkas Kerangka Acuan Materi',
            'body_text' => implode("\n", $bodyLines),
            'lampiran_text' => $lampiranText,
        ];
    }

    /**
     * Bangun teks Lampiran (Halaman 2) Kerangka Acuan Materi (TOR) yang sinkron dari Konsep Pelaksanaan LK I.
     *
     * @param  array<string, mixed>  $materi
     */
    public function bangunLampiranTor(PengajuanLk1 $pengajuan, array $materi, ?string $tglRentang = null, ?string $tempat = null): string
    {
        $pengajuan->loadMissing('komisariat');
        $komNama = $pengajuan->komisariat?->nama ?? 'Komisariat HMI';
        $judulMateri = trim((string) ($materi['judul'] ?? 'Materi Latihan Kader I'));
        $kategoriLabel = (string) ($materi['kategori_label'] ?? (($materi['kategori'] ?? '') === self::KATEGORI_MUATAN_LOKAL ? 'Materi Muatan Lokal' : 'Materi Wajib'));
        $subBahasan = trim((string) ($materi['sub_bahasan'] ?? ''));
        $tujuan = trim((string) ($materi['tujuan'] ?? ''));
        $alokasiWaktu = trim((string) ($materi['alokasi_waktu'] ?? ''));
        $hariTanggal = trim((string) ($materi['hari_tanggal'] ?? ''));
        $namaPemateri = trim((string) ($materi['nama_pemateri'] ?? ''));

        $tglRentang ??= $pengajuan->tanggal_mulai
            ? $pengajuan->tanggal_mulai->translatedFormat('d F Y').($pengajuan->tanggal_selesai ? ' s.d. '.$pengajuan->tanggal_selesai->translatedFormat('d F Y') : '')
            : '....';
        $tempat ??= (trim((string) ($pengajuan->tempat ?? '')) ?: '....');

        $lines = [
            '## KERANGKA ACUAN MATERI (TOR)',
            "Kegiatan : Latihan Kader I (Basic Training) {$komNama}",
            "Judul Materi : {$judulMateri}",
            "Kategori Kurikulum : {$kategoriLabel}",
            'Pemateri : '.($namaPemateri !== '' ? $namaPemateri : '....'),
            'Hari / Tanggal : '.($hariTanggal !== '' ? $hariTanggal : $tglRentang),
            'Alokasi Waktu : '.($alokasiWaktu !== '' ? $alokasiWaktu : '120 Menit (Penyampaian & Diskusi)'),
            "Tempat : {$tempat}",
            '',
            '## Pokok Bahasan & Uraian Materi',
        ];

        if ($subBahasan !== '') {
            $lines[] = $subBahasan;
        } else {
            $lines[] = "1. Pengantar dan ruang lingkup materi {$judulMateri} sesuai Pedoman Perkaderan HMI.";
            $lines[] = '2. Pendalaman substansi, relevansi kontekstual, dan studi kasus untuk calon kader.';
            $lines[] = '3. Diskusi interaktif, tanya jawab, dan penguatan pemahaman peserta.';
        }

        $lines[] = '';
        $lines[] = '## Tujuan / Target Capaian Peserta';
        if ($tujuan !== '') {
            $lines[] = $tujuan;
        } else {
            $lines[] = "Peserta Latihan Kader I memahami dasar-dasar {$judulMateri} secara utuh serta mampu menginternalisasikannya dalam kehidupan berorganisasi dan bermasyarakat.";
        }

        $lines[] = '';
        $lines[] = '## Metode Penyampaian';
        $lines[] = 'Ceramah interaktif, dialog/diskusi forum, dan evaluasi singkat bersama Master of Training (MoT).';

        return implode("\n", $lines);
    }

    /**
     * Ambil daftar pilihan materi LK I aktif untuk konteks pengguna (dipakai pada Workspace & Modal Surat Baru).
     *
     * @return array<int, array{pengajuan_id: int, komisariat: string, key: string, judul: string, kategori: string, kategori_label: string, sub_bahasan: string, tujuan: string, alokasi_waktu: string, hari_tanggal: string, nama_pemateri: string}>
     */
    public function daftarPilihanUntukUser(?int $komisariatId = null): array
    {
        $query = PengajuanLk1::with('komisariat')
            ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
            ->orderByDesc('updated_at');

        if ($komisariatId && $komisariatId > 0) {
            $query->where('komisariat_id', $komisariatId);
        }

        $pengajuanList = $query->limit(5)->get();
        $pilihan = [];

        foreach ($pengajuanList as $p) {
            $komNama = $p->komisariat?->namaSingkat() ?? $p->komisariat?->nama ?? 'Komisariat';
            foreach ($this->daftarMateriUntukPengajuan($p) as $m) {
                $pilihan[] = [
                    'pengajuan_id' => (int) $p->id,
                    'komisariat' => $komNama,
                    'key' => (string) ($m['key'] ?? ''),
                    'judul' => (string) ($m['judul'] ?? ''),
                    'kategori' => (string) ($m['kategori'] ?? self::KATEGORI_WAJIB),
                    'kategori_label' => (string) ($m['kategori_label'] ?? 'Materi Wajib'),
                    'sub_bahasan' => (string) ($m['sub_bahasan'] ?? ''),
                    'tujuan' => (string) ($m['tujuan'] ?? ''),
                    'alokasi_waktu' => (string) ($m['alokasi_waktu'] ?? ''),
                    'hari_tanggal' => (string) ($m['hari_tanggal'] ?? ''),
                    'nama_pemateri' => (string) ($m['nama_pemateri'] ?? ''),
                ];
            }
        }

        return $pilihan;
    }

    private function potongBagianKurikulum(string $teks): string
    {
        $awal = 0;
        if (preg_match('/^#{1,4}\s*A\.\s*.*$/mi', $teks, $mA, PREG_OFFSET_CAPTURE)) {
            $awal = (int) $mA[0][1];
        }

        $sisa = substr($teks, $awal);
        if (preg_match('/\n#{1,4}\s*B\.\s*/i', $sisa, $mB, PREG_OFFSET_CAPTURE)) {
            return substr($sisa, 0, (int) $mB[0][1]);
        }

        return $sisa;
    }

    private function bersihkanJudulMateri(string $raw): string
    {
        $clean = preg_replace('/\*\*|__|[*`]/', '', $raw) ?? $raw;
        $clean = trim($clean, " \t\n\r\0\x0B.");

        return trim((string) preg_replace('/\s+/', ' ', $clean));
    }

    private function normalisasiSlug(string $judul): string
    {
        return Str::slug(mb_substr($judul, 0, 80), '_');
    }

    private function termasukMateriWajib(string $judul): bool
    {
        $lower = mb_strtolower($judul);
        foreach (self::KATA_KUNCI_WAJIB as $kw) {
            if (str_contains($lower, $kw)) {
                return true;
            }
        }

        return false;
    }
}
