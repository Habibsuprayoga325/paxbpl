<?php

namespace App\Services;

use App\Models\Berkas;
use App\Models\Komisariat;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Mesin Pengaturan & Alur Kerja Workspace bergaya Ruang Tulis v2.17:
 * - Pedoman Format (per kelompok jenis surat + toggle kunci format + bebas pilih font & spasi)
 * - 10 Jenis Surat standar Ruang Tulis + SK MoT & SK Screener + jenis kustom (5 sub-bagian)
 * - Penanda Tangan per Unit (BPL, Bidang Pembinaan Anggota, Komisariat) dengan unggah TTD
 * - Penomoran Otomatis per Unit dengan token Hijriah/Masehi & counter atomik
 * - Ekspor/Impor Pengaturan (.json), Ekspor Word (.docx) asli OOXML, & Teks Polos (.txt)
 */
class WorkspaceRuangTulisService
{
    public const KUNCI_PEDOMAN = 'WORKSPACE_PEDOMAN_FORMAT';

    public const KUNCI_JENIS_SURAT = 'WORKSPACE_JENIS_SURAT';

    public const KUNCI_PENANDA_TANGAN = 'WORKSPACE_PENANDA_TANGAN';

    public const KUNCI_PIHAK_BERWENANG = 'WORKSPACE_PIHAK_BERWENANG';

    public const KUNCI_POSISI_TTD = 'WORKSPACE_POSISI_TTD_UNIT';

    public const KUNCI_PENOMORAN = 'WORKSPACE_PENOMORAN';

    public const BULAN_HIJRIAH = [
        1 => 'Muharram',
        2 => 'Safar',
        3 => 'Rabiul Awal',
        4 => 'Rabiul Akhir',
        5 => 'Jumadil Awal',
        6 => 'Jumadil Akhir',
        7 => 'Rajab',
        8 => 'Syaban',
        9 => 'Ramadan',
        10 => 'Syawal',
        11 => 'Zulkaidah',
        12 => 'Zulhijah',
    ];

    public const BULAN_ROMAWI = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    public const PILIHAN_FONT = [
        'bookman' => 'Bookman Old Style',
        'tahoma' => 'Tahoma',
        'serif' => 'Georgia (Serif Resmi)',
        'times' => 'Times New Roman',
        'arial' => 'Arial',
        'calibri' => 'Calibri',
        'sans' => 'Plus Jakarta Sans',
    ];

    public const PILIHAN_SPASI = [1.0, 1.15, 1.25, 1.5, 1.75, 2.0];

    public function __construct(private BerkasService $berkasService) {}

    // =========================================================================
    // 1. KALENDER HIJRIAH (ALGORITMA TABULAR KUWAITI — SINKRON RUANG TULIS)
    // =========================================================================

    /**
     * Konversi tanggal Masehi ke Hijriah (dengan koreksi ±hari).
     *
     * @return array{hari: int, bulan: int, bulan_nama: string, bulan_romawi: string, tahun: int, teks: string, teks_lengkap: string}
     */
    public function tanggalHijriah(?CarbonInterface $tgl = null, int $koreksi = 0): array
    {
        $dt = ($tgl ? Carbon::parse($tgl) : now())->copy()->addDays(max(-2, min(2, $koreksi)));
        $d = (int) $dt->day;
        $m = (int) $dt->month;
        $y = (int) $dt->year;

        // Julian Day Number (Gregorian)
        if ($m < 3) {
            $y -= 1;
            $m += 12;
        }
        $a = intdiv($y, 100);
        $b = 2 - $a + intdiv($a, 4);
        $jd = (int) floor(365.25 * ($y + 4716)) + (int) floor(30.6001 * ($m + 1)) + $d + $b - 1524;

        // Konversi JDN ke Hijriah Tabular (Kuwaiti)
        $l = $jd - 1948440 + 10632;
        $n = intdiv($l - 1, 10631);
        $l = $l - 10631 * $n + 354;
        $j = (intdiv(10985 - $l, 5316)) * (intdiv(50 * $l, 17719))
            + (intdiv($l, 5670)) * (intdiv(43 * $l, 15238));
        $l = $l - (intdiv(30 - $j, 15)) * (intdiv(17719 * $j, 50))
            - (intdiv($j, 16)) * (intdiv(15238 * $j, 43)) + 29;
        $hMonth = max(1, min(12, intdiv(24 * $l, 709)));
        $hDay = max(1, min(30, $l - intdiv(709 * $hMonth, 24)));
        $hYear = 30 * $n + $j - 30;

        $namaBulan = self::BULAN_HIJRIAH[$hMonth] ?? 'Muharram';
        $romawi = self::BULAN_ROMAWI[$hMonth] ?? 'I';

        return [
            'hari' => $hDay,
            'bulan' => $hMonth,
            'bulan_nama' => $namaBulan,
            'bulan_romawi' => $romawi,
            'tahun' => $hYear,
            'teks' => "{$hDay} {$namaBulan} {$hYear} H",
            'teks_lengkap' => "{$hDay} {$namaBulan} {$hYear} H",
        ];
    }

    // =========================================================================
    // 2. PEDOMAN FORMAT
    // =========================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pedomanBawaan(): array
    {
        return [
            [
                'id' => 'undangan',
                'nama' => 'Format Surat Undangan',
                'font_family' => 'tahoma',
                'font_size' => 11.0,
                'judul_size' => 13.0,
                'line_height' => 1.15,
                'align' => 'justify',
                'indent_cm' => 0.0,
                'gap_pt' => 6,
                'paper_size' => 'legal',
                'margin_top_cm' => 1.8,
                'margin_right_cm' => 2.0,
                'margin_bottom_cm' => 1.8,
                'margin_left_cm' => 2.5,
            ],
            [
                'id' => 'mandat',
                'nama' => 'Format Surat Mandat',
                'font_family' => 'bookman',
                'font_size' => 11.0,
                'judul_size' => 13.0,
                'line_height' => 1.25,
                'align' => 'justify',
                'indent_cm' => 0.0,
                'gap_pt' => 6,
                'paper_size' => 'legal',
                'margin_top_cm' => 1.8,
                'margin_right_cm' => 2.0,
                'margin_bottom_cm' => 1.8,
                'margin_left_cm' => 2.0,
            ],
            [
                'id' => 'keputusan',
                'nama' => 'Format Surat Keputusan',
                'font_family' => 'bookman',
                'font_size' => 11.0,
                'judul_size' => 13.0,
                'line_height' => 1.25,
                'align' => 'justify',
                'indent_cm' => 0.0,
                'gap_pt' => 6,
                'paper_size' => 'legal',
                'margin_top_cm' => 1.8,
                'margin_right_cm' => 2.0,
                'margin_bottom_cm' => 1.8,
                'margin_left_cm' => 2.0,
            ],
            [
                'id' => 'umum',
                'nama' => 'Format Surat Umum',
                'font_family' => 'tahoma',
                'font_size' => 11.0,
                'judul_size' => 13.0,
                'line_height' => 1.15,
                'align' => 'justify',
                'indent_cm' => 0.0,
                'gap_pt' => 6,
                'paper_size' => 'legal',
                'margin_top_cm' => 2.0,
                'margin_right_cm' => 2.0,
                'margin_bottom_cm' => 2.0,
                'margin_left_cm' => 2.5,
            ],
        ];
    }

    /**
     * @return array{kunci_format: bool, standar_id: string, daftar: array<int, array<string, mixed>>}
     */
    public function pedomanFormat(): array
    {
        $saved = Pengaturan::ambilNilai(self::KUNCI_PEDOMAN, []);
        $saved = is_array($saved) ? $saved : [];
        $daftar = is_array($saved['daftar'] ?? null) && $saved['daftar'] !== []
            ? array_values($saved['daftar'])
            : $this->pedomanBawaan();

        $daftar = array_map(fn (array $p): array => $this->normalisasiPedomanItem($p), $daftar);
        $ids = array_column($daftar, 'id');
        $standar = (string) ($saved['standar_id'] ?? 'umum');
        if (! in_array($standar, $ids, true)) {
            $standar = $ids[0] ?? 'umum';
        }

        return [
            'kunci_format' => (bool) ($saved['kunci_format'] ?? false),
            'standar_id' => $standar,
            'daftar' => $daftar,
        ];
    }

    /**
     * @param  array<string, mixed>  $p
     * @return array<string, mixed>
     */
    private function normalisasiPedomanItem(array $p): array
    {
        $font = (string) ($p['font_family'] ?? 'tahoma');
        if (! array_key_exists($font, self::PILIHAN_FONT)) {
            $font = 'tahoma';
        }
        $paper = strtolower((string) ($p['paper_size'] ?? 'legal'));
        if (! in_array($paper, ['legal', 'a4', 'f4'], true)) {
            $paper = 'legal';
        }
        $align = (string) ($p['align'] ?? 'justify');
        if (! in_array($align, ['justify', 'left'], true)) {
            $align = 'justify';
        }

        return [
            'id' => preg_replace('/[^a-z0-9_-]/', '', strtolower((string) ($p['id'] ?? ''))) ?: 'pedoman_'.Str::lower(Str::random(5)),
            'nama' => mb_substr(trim((string) ($p['nama'] ?? 'Pedoman Baru')), 0, 100) ?: 'Pedoman Baru',
            'font_family' => $font,
            'font_size' => round(max(8.0, min(16.0, (float) ($p['font_size'] ?? 11.0))), 1),
            'judul_size' => round(max(10.0, min(20.0, (float) ($p['judul_size'] ?? 13.0))), 1),
            'line_height' => round(max(1.0, min(2.5, (float) ($p['line_height'] ?? 1.15))), 2),
            'align' => $align,
            'indent_cm' => round(max(0.0, min(3.0, (float) ($p['indent_cm'] ?? 0.0))), 2),
            'gap_pt' => max(0, min(24, (int) ($p['gap_pt'] ?? 6))),
            'paper_size' => $paper,
            'margin_top_cm' => round(max(0.5, min(6.0, (float) ($p['margin_top_cm'] ?? 1.8))), 2),
            'margin_right_cm' => round(max(0.5, min(6.0, (float) ($p['margin_right_cm'] ?? 2.0))), 2),
            'margin_bottom_cm' => round(max(0.5, min(6.0, (float) ($p['margin_bottom_cm'] ?? 1.8))), 2),
            'margin_left_cm' => round(max(0.5, min(6.0, (float) ($p['margin_left_cm'] ?? 2.0))), 2),
        ];
    }

    /**
     * Simpan/tambah satu item Pedoman Format.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function simpanPedomanFormat(array $data, User $aktor): array
    {
        $cfg = $this->pedomanFormat();
        $item = $this->normalisasiPedomanItem($data);
        $ditemukan = false;

        foreach ($cfg['daftar'] as $idx => $ada) {
            if ($ada['id'] === $item['id']) {
                $cfg['daftar'][$idx] = $item;
                $ditemukan = true;
                break;
            }
        }
        if (! $ditemukan) {
            $cfg['daftar'][] = $item;
        }

        $this->tulisPengaturan(self::KUNCI_PEDOMAN, $cfg, $aktor);

        return $item;
    }

    public function toggleKunciFormat(bool $kunci, User $aktor): bool
    {
        $cfg = $this->pedomanFormat();
        $cfg['kunci_format'] = $kunci;
        $this->tulisPengaturan(self::KUNCI_PEDOMAN, $cfg, $aktor);

        return $kunci;
    }

    public function jadikanPedomanStandar(string $id, User $aktor): void
    {
        $cfg = $this->pedomanFormat();
        $ids = array_column($cfg['daftar'], 'id');
        if (in_array($id, $ids, true)) {
            $cfg['standar_id'] = $id;
            $this->tulisPengaturan(self::KUNCI_PEDOMAN, $cfg, $aktor);
        }
    }

    public function duplikatPedomanFormat(string $id, User $aktor): ?array
    {
        $cfg = $this->pedomanFormat();
        foreach ($cfg['daftar'] as $p) {
            if ($p['id'] === $id) {
                $salinan = $p;
                $salinan['id'] = 'pedoman_'.Str::lower(Str::random(6));
                $salinan['nama'] = mb_substr($p['nama'].' (Salinan)', 0, 100);
                $cfg['daftar'][] = $salinan;
                $this->tulisPengaturan(self::KUNCI_PEDOMAN, $cfg, $aktor);

                return $salinan;
            }
        }

        return null;
    }

    public function hapusPedomanFormat(string $id, User $aktor): bool
    {
        $cfg = $this->pedomanFormat();
        if (count($cfg['daftar']) <= 1) {
            return false;
        }
        $baru = array_values(array_filter($cfg['daftar'], static fn (array $p): bool => $p['id'] !== $id));
        if (count($baru) === count($cfg['daftar'])) {
            return false;
        }
        $cfg['daftar'] = $baru;
        if ($cfg['standar_id'] === $id) {
            $cfg['standar_id'] = $baru[0]['id'];
        }
        $this->tulisPengaturan(self::KUNCI_PEDOMAN, $cfg, $aktor);

        return true;
    }

    /**
     * Terapkan layout dari suatu Pedoman Format ke seluruh dokumen Workspace yang memakai pedoman tersebut.
     */
    public function terapkanPedomanKeSurat(string $pedomanId, User $aktor): int
    {
        $cfg = $this->pedomanFormat();
        $pedoman = collect($cfg['daftar'])->firstWhere('id', $pedomanId);
        if (! $pedoman) {
            return 0;
        }

        $jenisPemakai = collect($this->daftarJenisSurat())
            ->filter(fn (array $j): bool => ($j['pedoman_id'] ?: $cfg['standar_id']) === $pedomanId)
            ->pluck('id')
            ->all();

        if ($jenisPemakai === []) {
            return 0;
        }

        $layoutBaru = $this->pedomanKeLayout($pedoman);
        $terubah = 0;

        WorkspaceDokumen::whereIn('jenis', $jenisPemakai)->chunkById(50, function ($docs) use ($layoutBaru, $aktor, &$terubah): void {
            foreach ($docs as $doc) {
                $konten = is_array($doc->konten) ? $doc->konten : [];
                $layoutLama = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
                $konten['layout'] = array_merge($layoutLama, $layoutBaru);
                $doc->update(['konten' => $konten, 'updated_by' => $aktor->id]);
                $terubah++;
            }
        });

        return $terubah;
    }

    /**
     * Ambil Pedoman Format yang berlaku untuk suatu jenis surat.
     *
     * @return array<string, mixed>
     */
    public function pedomanUntukJenis(string $jenisId): array
    {
        $cfg = $this->pedomanFormat();
        $jenis = $this->detailJenis($jenisId);
        $targetId = (string) ($jenis['pedoman_id'] ?? $cfg['standar_id']);

        foreach ($cfg['daftar'] as $p) {
            if ($p['id'] === $targetId) {
                return $p;
            }
        }
        foreach ($cfg['daftar'] as $p) {
            if ($p['id'] === $cfg['standar_id']) {
                return $p;
            }
        }

        return $cfg['daftar'][0] ?? $this->pedomanBawaan()[0];
    }

    /**
     * Konversi item Pedoman Format ke format array layout Editor/PDF (`mm`).
     *
     * @param  array<string, mixed>  $pedoman
     * @return array<string, mixed>
     */
    public function pedomanKeLayout(array $pedoman): array
    {
        return [
            'paper_size' => (string) ($pedoman['paper_size'] ?? 'legal'),
            'orientation' => 'portrait',
            'font_family' => (string) ($pedoman['font_family'] ?? 'tahoma'),
            'font_size' => (float) ($pedoman['font_size'] ?? 11.0),
            'judul_size' => (float) ($pedoman['judul_size'] ?? 13.0),
            'line_height' => (float) ($pedoman['line_height'] ?? 1.15),
            'align' => (string) ($pedoman['align'] ?? 'justify'),
            'indent_cm' => (float) ($pedoman['indent_cm'] ?? 0.0),
            'gap_pt' => (int) ($pedoman['gap_pt'] ?? 6),
            'margin_top' => round(((float) ($pedoman['margin_top_cm'] ?? 1.8)) * 10, 1),
            'margin_right' => round(((float) ($pedoman['margin_right_cm'] ?? 2.0)) * 10, 1),
            'margin_bottom' => round(((float) ($pedoman['margin_bottom_cm'] ?? 1.8)) * 10, 1),
            'margin_left' => round(((float) ($pedoman['margin_left_cm'] ?? 2.0)) * 10, 1),
            'pedoman_id' => (string) ($pedoman['id'] ?? 'umum'),
        ];
    }

    // =========================================================================
    // 3. JENIS SURAT (10 RUANG TULIS + SK MoT & SK SCREENER + KUSTOM)
    // =========================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public function jenisSuratBawaan(): array
    {
        $defaultJarak = [
            'bismillah' => 2,
            'judul' => 0,
            'nomor' => 4,
            'tentang' => 6,
            'garis' => 6,
            'isi' => 6,
        ];

        $buat = static fn (array $o): array => array_merge([
            'id' => 'umum',
            'nama' => 'Surat',
            'kode' => 'UM',
            'keterangan' => '',
            'bentuk' => 'naskah', // surat_bersalam | surat_dinas | naskah
            'pakai_kop' => true,
            'sifat' => 'Biasa',
            'instansi_bawaan' => 'internal',
            'pedoman_id' => 'umum',
            'pakai_tentang' => false,
            'sistem_inti' => false,
            'judul_baris' => [],
            'tentang_baris' => [],
            'perihal_bawaan' => '',
            'kepada_bawaan' => "Yth. ...\ndi\nTempat",
            'salam_pembuka' => "Assalamu'alaikum Wr. Wb.",
            'salam_penutup' => 'Billahittaufiq Wal Hidayah',
            'salam_akhir' => "Wassalamu'alaikum Wr. Wb.",
            'baris_kosong_kepada' => 2,
            'rincian_sejajar' => true,
            'isi_baku' => '',
            'tembusan_bawaan' => '',
            'jumlah_ttd' => 2,
            'letak_jabatan' => 'bawah', // bawah | atas
            'penanda_tangan_1_id' => 'ketua',
            'penanda_tangan_2_id' => 'sekretaris',
            'bubuhkan_ttd_1' => true,
            'bubuhkan_ttd_2' => true,
            'bubuhkan_stempel' => true,
            'pihak_berwenang' => 'PENGURUS',
            'blok_kanan_cm' => 9.8,
            'jorok_kiri_cm' => 0.0,
            'tinggi_ttd_cm' => 2.2,
            'spasi_sebelum_pt' => 0,
            'spasi_sesudah_pt' => 6,
            'gaya_tanggal' => 'kota', // kota | ditetapkan
            'jarak_naskah' => $defaultJarak,
            'pakai_lampiran' => false,
            'kepala_lampiran' => '{judul} Nomor: {nomor} Tentang {tentang}',
            'tebal_kepala' => true,
            'baris_lampiran' => '-',
            'isi_lampiran' => '',
        ], $o);

        return [
            $buat([
                'id' => WorkspaceDokumen::JENIS_UNDANGAN,
                'nama' => 'Surat Undangan',
                'kode' => 'UND',
                'keterangan' => 'Rapat, acara, kegiatan',
                'bentuk' => 'surat_bersalam',
                'pedoman_id' => 'undangan',
                'perihal_bawaan' => 'Undangan Kegiatan',
                'kepada_bawaan' => "Ketua Umum Komisariat Se-Cabang (P) Kabupaten Bekasi\ndi\nTempat",
                'baris_kosong_kepada' => 3,
                'isi_baku' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan hidayah-Nya kepada kita semua dalam menjalankan aktivitas keseharian. Aamiin.\n\nSehubungan dengan akan dilaksanakannya kegiatan organisasi, maka kami mengundang Saudara/i untuk hadir pada:\n\nHari / Tanggal : ....\nWaktu : .... WIB\nTempat : ....\nAgenda : ....\n\nDemikian surat undangan ini kami sampaikan, atas perhatian dan kehadirannya kami ucapkan terima kasih.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_PERMOHONAN,
                'nama' => 'Surat Permohonan',
                'kode' => 'PMH',
                'keterangan' => 'Izin, bantuan, peminjaman',
                'bentuk' => 'surat_bersalam',
                'instansi_bawaan' => 'eksternal',
                'pedoman_id' => 'undangan',
                'perihal_bawaan' => 'Permohonan ...',
                'kepada_bawaan' => "Pimpinan / Ketua ...\ndi\nTempat",
                'baris_kosong_kepada' => 2,
                'isi_baku' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan taufik-Nya kepada kita semua.\n\nSehubungan dengan ..., bersama surat ini saya/kami yang bertanda tangan di bawah ini:\n\nNama : ....\nJabatan : ....\nKomisariat : ....\nNo. HP : ....\n\nMengajukan permohonan ... yang insya Allah akan dilaksanakan pada:\n\nHari/Tanggal : ....\nWaktu : .... WIB\nTempat : ....\n\nDemikian surat permohonan ini kami sampaikan. Atas perhatian dan kerja sama yang baik kami ucapkan terima kasih.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_PERMOHONAN_SK_SC_OC,
                'nama' => 'Permohonan SK SC/OC',
                'kode' => 'PMH',
                'keterangan' => 'Permohonan SK SC & OC LK I beserta lampiran susunan panitia',
                'bentuk' => 'surat_bersalam',
                'instansi_bawaan' => 'internal',
                'pedoman_id' => 'undangan',
                'sistem_inti' => true,
                'perihal_bawaan' => 'Permohonan Penerbitan SK Steering Committee (SC) & Organizing Committee (OC) LK I',
                'kepada_bawaan' => "Ketua Umum c.q. Bidang Pembinaan Anggota\nHMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
                'baris_kosong_kepada' => 3,
                'pakai_lampiran' => true,
                'baris_lampiran' => '1 (satu) berkas',
                'kepala_lampiran' => '{judul} Nomor: {nomor} Perihal {perihal}',
                'tebal_kepala' => true,
                'isi_baku' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan ridho-Nya kepada kita semua dalam menjalankan aktivitas keseharian. Aamiin.\n\nSehubungan dengan persiapan pelaksanaan Latihan Kader I (LK I), maka bersama surat ini kami memohon kepada Pengurus HMI Cabang (P) Kabupaten Bekasi untuk berkenan menerbitkan Surat Keputusan (SK) Susunan Steering Committee (SC) dan Organizing Committee (OC) sebagaimana susunan kepanitiaan terlampir, yang insya Allah akan dilaksanakan pada:\n\nPelaksana : ....\nHari / Tanggal : ....\nTempat : ....\n\nDemikian surat permohonan ini kami sampaikan. Atas perhatian dan kebijaksanaannya kami ucapkan terima kasih.",
                'isi_lampiran' => "## SUSUNAN KEPANITIAAN LATIHAN KADER I (LK I)\n**Komisariat Pelaksana**\n\n### A. Steering Committee (SC)\n[tabel | lebar: 10,45,45]\n| No | Jabatan | Nama |\n| 1. | Koordinator SC | .... |\n| 2. | Anggota SC | .... |\n| 3. | Anggota SC | .... |\n\n### B. Organizing Committee (OC)\n[tabel | lebar: 10,45,45]\n| No | Jabatan | Nama |\n| 1. | Ketua Panitia | .... |\n| 2. | Sekretaris Panitia | .... |\n| 3. | Bendahara Panitia | .... |\n| 4. | Koordinator Divisi Acara | .... |\n| 5. | Koordinator Divisi Kesekretariatan | .... |\n| 6. | Koordinator Divisi Perlengkapan & Logistik | .... |\n| 7. | Koordinator Divisi Humas & Publikasi | .... |\n| 8. | Koordinator Divisi Konsumsi | .... |",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_PEMBERITAHUAN,
                'nama' => 'Surat Pemberitahuan',
                'kode' => 'PBR',
                'keterangan' => 'Informasi resmi ke pihak lain',
                'bentuk' => 'surat_bersalam',
                'pedoman_id' => 'undangan',
                'perihal_bawaan' => 'Pemberitahuan ...',
                'kepada_bawaan' => "Seluruh Pengurus & Kader HMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
                'baris_kosong_kepada' => 2,
                'isi_baku' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan hidayah-Nya kepada kita semua.\n\nDengan ini kami memberitahukan bahwa akan dilaksanakan kegiatan / agenda sebagai berikut:\n\nNama Kegiatan : ....\nHari / Tanggal : ....\nTempat : ....\nKeterangan : ....\n\nDemikian surat pemberitahuan ini kami sampaikan untuk menjadi maklum.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_KETERANGAN,
                'nama' => 'Surat Keterangan',
                'kode' => 'KET',
                'keterangan' => 'Aktif kader, kepengurusan, dll.',
                'bentuk' => 'naskah',
                'pedoman_id' => 'mandat',
                'judul_baris' => [['teks' => 'SURAT KETERANGAN', 'ukuran' => 14, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => true]],
                'isi_baku' => "Yang bertanda tangan di bawah ini, Pengurus HMI Cabang (P) Kabupaten Bekasi menerangkan bahwa:\n\nNama : ....\nKomisariat : ....\nJabatan / Status : ....\nJenjang Perkaderan : ....\n\nAdalah benar merupakan kader aktif Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi. Demikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_TUGAS,
                'nama' => 'Surat Tugas',
                'kode' => 'ST',
                'keterangan' => 'Penugasan pengurus/instruktur',
                'bentuk' => 'naskah',
                'pedoman_id' => 'mandat',
                'judul_baris' => [['teks' => 'SURAT TUGAS', 'ukuran' => 14, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => true]],
                'isi_baku' => "Dengan senantiasa mengharap rahmat dan ridho Allah SWT, dengan ini kami menugaskan kepada:\n\nNama : ....\nJabatan : ....\nKeperluan : ....\nHari / Tanggal : ....\nTempat : ....\n\nAgar melaksanakan tugas tersebut dengan penuh rasa amanah dan tanggung jawab serta melaporkan hasilnya setelah selesai.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_SURAT_MANDAT,
                'nama' => 'Surat Mandat',
                'kode' => 'SM',
                'keterangan' => 'Pemberian mandat / Training Kader',
                'bentuk' => 'naskah',
                'pedoman_id' => 'mandat',
                'sistem_inti' => true,
                'judul_baris' => [['teks' => 'SURAT MANDAT', 'ukuran' => 14, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => true]],
                'isi_baku' => "Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Pengurus HMI Cabang (P) Kabupaten Bekasi dengan ini memberikan mandat kepada:\n\nNama Lengkap : ....\nKomisariat : ....\nJenjang Pelatihan : ....\nPenyelenggara : ....\nTanggal Pelaksanaan : ....\n\nUntuk mengikuti dan mewakili organisasi pada kegiatan tersebut dengan penuh tanggung jawab dan amanah.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_PENGUMUMAN,
                'nama' => 'Pengumuman',
                'kode' => 'PENG',
                'keterangan' => 'Informasi untuk umum',
                'bentuk' => 'naskah',
                'pedoman_id' => 'umum',
                'judul_baris' => [['teks' => 'PENGUMUMAN', 'ukuran' => 14, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => true]],
                'isi_baku' => "Diumumkan kepada seluruh kader dan pengurus di lingkungan HMI Cabang (P) Kabupaten Bekasi mengenai hal-hal sebagai berikut:\n\n1. ....\n2. ....\n\nDemikian pengumuman ini disampaikan untuk menjadi perhatian bersama.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                'nama' => 'Berita Acara',
                'kode' => 'BA',
                'keterangan' => 'Catatan resmi kegiatan & LK I',
                'bentuk' => 'naskah',
                'pedoman_id' => 'mandat',
                'sistem_inti' => true,
                'blok_kanan_cm' => 10.6,
                'pakai_lampiran' => true,
                'kepala_lampiran' => '{judul} Nomor: {nomor} {pihak_berwenang}',
                'baris_lampiran' => '1 (satu) berkas',
                'judul_baris' => [['teks' => 'BERITA ACARA KEGIATAN', 'ukuran' => 14, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => true]],
                'isi_baku' => "Pada hari ini .... telah dilaksanakan kegiatan organisasi dengan rincian sebagai berikut:\n\nNama Kegiatan : ....\nHari / Tanggal : ....\nTempat : ....\nPimpinan / Pemateri : ....\n\nRingkasan hasil pembahasan dan tindak lanjut tercatat sebagaimana mestinya.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN,
                'nama' => 'Surat Keputusan',
                'kode' => 'SK',
                'keterangan' => 'SK dengan konsideran',
                'bentuk' => 'naskah',
                'pedoman_id' => 'keputusan',
                'pakai_tentang' => true,
                'gaya_tanggal' => 'ditetapkan',
                'pakai_lampiran' => true,
                'baris_lampiran' => '1 (satu) lampiran',
                'judul_baris' => [
                    ['teks' => 'SURAT KEPUTUSAN', 'ukuran' => 13, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                    ['teks' => 'PENGURUS HMI CABANG (P) KABUPATEN BEKASI', 'ukuran' => 11, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'tentang_baris' => [
                    ['teks' => 'PENETAPAN ...', 'ukuran' => 11, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'isi_baku' => "Dengan senantiasa mengharap rahmat dan ridho Allah SWT, setelah:\n\nMenimbang : a. bahwa ....;\nb. bahwa ....;\nMengingat : 1. Anggaran Dasar dan Anggaran Rumah Tangga HMI;\n2. Pedoman Perkaderan HMI.\nMemperhatikan : Hasil rapat pengurus.\n\nMEMUTUSKAN\n\nMenetapkan : ....\nKESATU : ....\nKEDUA : Keputusan ini berlaku sejak tanggal ditetapkan dan akan ditinjau kembali apabila terdapat kekeliruan di kemudian hari.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_KOSONG,
                'nama' => 'Surat Kosong',
                'kode' => 'UM',
                'keterangan' => 'Mulai dari nol',
                'bentuk' => 'surat_dinas',
                'pedoman_id' => 'umum',
                'perihal_bawaan' => '',
                'kepada_bawaan' => '',
                'isi_baku' => "Tulis isi surat Anda di sini...",
            ]),
            // 2 Jenis SK terintegrasi langsung dengan Pengajuan LK I
            $buat([
                'id' => WorkspaceDokumen::JENIS_SK_MOT,
                'nama' => 'SK MoT (LK I)',
                'kode' => 'SK',
                'keterangan' => 'Pengesahan Master of Training LK I',
                'bentuk' => 'naskah',
                'pedoman_id' => 'keputusan',
                'pakai_tentang' => true,
                'gaya_tanggal' => 'ditetapkan',
                'pakai_lampiran' => true,
                'baris_lampiran' => '1 (satu) berkas',
                'sistem_inti' => true,
                'judul_baris' => [
                    ['teks' => 'SURAT KEPUTUSAN', 'ukuran' => 13, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'tentang_baris' => [
                    ['teks' => 'PENGESAHAN SUSUNAN MASTER OF TRAINING (MoT) LATIHAN KADER I (LK I)', 'ukuran' => 11, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_SK_SCREENER,
                'nama' => 'SK Screener (LK I)',
                'kode' => 'SK',
                'keterangan' => 'Pengesahan Tim Screener LK I',
                'bentuk' => 'naskah',
                'pedoman_id' => 'keputusan',
                'pakai_tentang' => true,
                'gaya_tanggal' => 'ditetapkan',
                'pakai_lampiran' => true,
                'baris_lampiran' => '1 (satu) berkas',
                'sistem_inti' => true,
                'judul_baris' => [
                    ['teks' => 'SURAT KEPUTUSAN', 'ukuran' => 13, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'tentang_baris' => [
                    ['teks' => 'PENGESAHAN SUSUNAN TIM SCREENER LATIHAN KADER I (LK I)', 'ukuran' => 11, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_SK_KELULUSAN,
                'nama' => 'SK Kelulusan (LK I)',
                'kode' => 'SK',
                'keterangan' => 'Penetapan kelulusan peserta LK I oleh MoT',
                'bentuk' => 'naskah',
                'pedoman_id' => 'keputusan',
                'pakai_tentang' => true,
                'gaya_tanggal' => 'ditetapkan',
                'pakai_lampiran' => true,
                'baris_lampiran' => '1 (satu) lampiran',
                'sistem_inti' => true,
                'judul_baris' => [
                    ['teks' => 'SURAT KEPUTUSAN', 'ukuran' => 13, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'tentang_baris' => [
                    ['teks' => 'PENETAPAN KELULUSAN PESERTA LATIHAN KADER I (LK I)', 'ukuran' => 11, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'isi_baku' => "Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Master of Training (MoT) LK I, setelah:\n\nMenimbang : Bahwa seluruh rangkaian kegiatan dan evaluasi peserta telah selesai dilaksanakan.\nMengingat : 1. Anggaran Dasar dan Anggaran Rumah Tangga HMI.\n2. Pedoman Perkaderan HMI.\nMemperhatikan : Hasil rapat evaluasi Tim Master of Training (MoT).\n\nMEMUTUSKAN\n\nMenetapkan : 1. Mengesahkan daftar kelulusan peserta sebagaimana terlampir.\n2. Keputusan ini berlaku sejak tanggal ditetapkan.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_LK1_PROPOSAL,
                'nama' => 'Proposal LK I',
                'kode' => 'PROP',
                'keterangan' => 'Template proposal kegiatan Latihan Kader I',
                'bentuk' => 'naskah',
                'pedoman_id' => 'umum',
                'sistem_inti' => true,
                'judul_baris' => [
                    ['teks' => 'PROPOSAL KEGIATAN', 'ukuran' => 13, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                    ['teks' => 'LATIHAN KADER I (BASIC TRAINING)', 'ukuran' => 12, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'isi_baku' => "## A. Latar Belakang\nTuliskan latar belakang pelaksanaan Latihan Kader I.\n\n## B. Nama & Tema Kegiatan\nNama Kegiatan : Latihan Kader I (Basic Training)\nTema : ....\nTanggal : ....\nTempat : ....\n\n## C. Penutup\nDemikian proposal ini disusun sebagai acuan pelaksanaan kegiatan.",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_LK1_PANITIA,
                'nama' => 'Susunan Panitia LK I',
                'kode' => 'PAN',
                'keterangan' => 'Template SK / susunan panitia LK I',
                'bentuk' => 'naskah',
                'pedoman_id' => 'keputusan',
                'pakai_tentang' => true,
                'gaya_tanggal' => 'ditetapkan',
                'sistem_inti' => true,
                'judul_baris' => [
                    ['teks' => 'SUSUNAN KEPANITIAAN', 'ukuran' => 13, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'tentang_baris' => [
                    ['teks' => 'SUSUNAN KEPANITIAAN LATIHAN KADER I (LK I)', 'ukuran' => 11, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'isi_baku' => "Ketua SC : ....\nKetua Panitia : ....\nSekretaris Panitia : ....\nBendahara Panitia : ....\nDivisi Acara : ....",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_LK1_KONSEP,
                'nama' => 'Konsep Pelaksanaan LK I',
                'kode' => 'KNS',
                'keterangan' => 'Template konsep & rundown LK I',
                'bentuk' => 'naskah',
                'pedoman_id' => 'umum',
                'sistem_inti' => true,
                'judul_baris' => [
                    ['teks' => 'KONSEP PELAKSANAAN', 'ukuran' => 13, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                    ['teks' => 'LATIHAN KADER I (LK I)', 'ukuran' => 12, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'isi_baku' => "## A. Konsep Kurikulum\nUraikan pendekatan materi dan metode pembelajaran LK I.\n\n## B. Jadwal & Rundown\nHari ke-1 : ....\nHari ke-2 : ....\nHari ke-3 : ....",
            ]),
            $buat([
                'id' => WorkspaceDokumen::JENIS_LK1_LAPORAN,
                'nama' => 'Laporan Pelaksanaan LK I',
                'kode' => 'LPJ',
                'keterangan' => 'Template laporan akhir pelaksanaan LK I',
                'bentuk' => 'naskah',
                'pedoman_id' => 'umum',
                'sistem_inti' => true,
                'judul_baris' => [
                    ['teks' => 'LAPORAN PELAKSANAAN', 'ukuran' => 13, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                    ['teks' => 'LATIHAN KADER I (LK I)', 'ukuran' => 12, 'warna' => '#000000', 'bold' => true, 'italic' => false, 'underline' => false],
                ],
                'isi_baku' => "## A. Ringkasan Pelaksanaan\nUraikan jalannya kegiatan Latihan Kader I secara menyeluruh.\n\n## B. Kendala & Evaluasi\n1. ....\n\n## C. Saran & Rekomendasi\n1. ....",
            ]),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftarJenisSurat(): array
    {
        $saved = Pengaturan::ambilNilai(self::KUNCI_JENIS_SURAT);
        if (! is_array($saved) || $saved === []) {
            return array_values(array_map(fn (array $b): array => $this->normalisasiJenisItem($b), $this->jenisSuratBawaan()));
        }

        // Pastikan 4 jenis sistem inti selalu tersedia agar modul LK I / Mandat / Agenda tidak terputus
        $byId = [];
        foreach ($saved as $item) {
            if (is_array($item) && ! empty($item['id'])) {
                $byId[$item['id']] = $this->normalisasiJenisItem($item);
            }
        }
        foreach ($this->jenisSuratBawaan() as $bawaan) {
            if (($this->adalahJenisInti($bawaan['id']) || ! empty($bawaan['sistem_inti'])) && ! isset($byId[$bawaan['id']])) {
                $byId[$bawaan['id']] = $this->normalisasiJenisItem($bawaan);
            }
        }

        return array_values($byId);
    }

    public function detailJenis(string $jenisId): ?array
    {
        foreach ($this->daftarJenisSurat() as $j) {
            if ($j['id'] === $jenisId) {
                return $j;
            }
        }

        return null;
    }

    public function jenisValid(string $jenisId): bool
    {
        return in_array($jenisId, WorkspaceDokumen::SEMUA_JENIS_BAWAAN, true)
            || $this->detailJenis($jenisId) !== null;
    }

    /**
     * @param  array<string, mixed>  $j
     * @return array<string, mixed>
     */
    private function normalisasiJenisItem(array $j): array
    {
        $id = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) ($j['id'] ?? '')))
            ?: Str::slug((string) ($j['nama'] ?? 'jenis'), '_');
        if ($id === '') {
            $id = 'jenis_'.Str::lower(Str::random(5));
        }
        $bentuk = (string) ($j['bentuk'] ?? 'naskah');
        if (! in_array($bentuk, ['surat_bersalam', 'surat_dinas', 'naskah'], true)) {
            $bentuk = 'naskah';
        }
        $jarak = is_array($j['jarak_naskah'] ?? null) ? $j['jarak_naskah'] : [];

        $pihakBarisRaw = is_array($j['pihak_berwenang_baris'] ?? null) ? $j['pihak_berwenang_baris'] : [];
        $pihakBarisClean = $this->normalisasiBarisPihakBerwenang($pihakBarisRaw);
        $pihakTeksPlain = trim((string) ($j['pihak_berwenang'] ?? ''));
        if ($pihakBarisClean === [] && $pihakTeksPlain !== '') {
            $dariTeks = [];
            foreach (preg_split('/\r\n|\r|\n/', $pihakTeksPlain) ?: [] as $lnPb) {
                if (trim($lnPb) !== '') {
                    $dariTeks[] = ['teks' => trim($lnPb)];
                }
            }
            $pihakBarisClean = $this->normalisasiBarisPihakBerwenang($dariTeks);
        }
        if ($pihakTeksPlain === '' && $pihakBarisClean !== []) {
            $pihakTeksPlain = implode("\n", array_column($pihakBarisClean, 'teks'));
        }
        if ($pihakTeksPlain === '') {
            $pihakTeksPlain = 'PENGURUS';
        }

        return [
            'id' => mb_substr($id, 0, 30),
            'nama' => mb_substr(trim((string) ($j['nama'] ?? 'Jenis Baru')), 0, 100) ?: 'Jenis Baru',
            'kode' => strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($j['kode'] ?? 'UM')) ?: 'UM', 0, 10)),
            'keterangan' => mb_substr(trim((string) ($j['keterangan'] ?? '')), 0, 160),
            'bentuk' => $bentuk,
            'pakai_kop' => array_key_exists('pakai_kop', $j) ? (bool) $j['pakai_kop'] : true,
            'sifat' => mb_substr(trim((string) ($j['sifat'] ?? 'Biasa')), 0, 40),
            'instansi_bawaan' => ($j['instansi_bawaan'] ?? 'internal') === 'eksternal' ? 'eksternal' : 'internal',
            'pedoman_id' => (string) ($j['pedoman_id'] ?? 'umum'),
            'pakai_tentang' => (bool) ($j['pakai_tentang'] ?? false),
            'sistem_inti' => $this->adalahJenisInti($id),
            'judul_baris' => is_array($j['judul_baris'] ?? null) ? array_values($j['judul_baris']) : [],
            'tentang_baris' => is_array($j['tentang_baris'] ?? null) ? array_values($j['tentang_baris']) : [],
            'pihak_berwenang_baris' => $pihakBarisClean,
            'lampiran_baris' => is_array($j['lampiran_baris'] ?? null) ? array_values($j['lampiran_baris']) : [],
            'perihal_bawaan' => (string) ($j['perihal_bawaan'] ?? ''),
            'kepada_bawaan' => (string) ($j['kepada_bawaan'] ?? ''),
            'salam_pembuka' => (string) ($j['salam_pembuka'] ?? "Assalamu'alaikum Wr. Wb."),
            'salam_penutup' => (string) ($j['salam_penutup'] ?? 'Billahittaufiq Wal Hidayah'),
            'salam_akhir' => (string) ($j['salam_akhir'] ?? "Wassalamu'alaikum Wr. Wb."),
            'baris_kosong_kepada' => round(max(0.0, min(8.0, (float) ($j['baris_kosong_kepada'] ?? 2))) * 2) / 2,
            'rincian_sejajar' => array_key_exists('rincian_sejajar', $j) ? (bool) $j['rincian_sejajar'] : true,
            'isi_baku' => (string) ($j['isi_baku'] ?? ''),
            'tembusan_bawaan' => (string) ($j['tembusan_bawaan'] ?? ''),
            'jumlah_ttd' => ((int) ($j['jumlah_ttd'] ?? 2)) === 1 ? 1 : 2,
            'letak_jabatan' => ($j['letak_jabatan'] ?? 'bawah') === 'atas' ? 'atas' : 'bawah',
            'penanda_tangan_1_id' => (string) ($j['penanda_tangan_1_id'] ?? 'ketua'),
            'penanda_tangan_2_id' => (string) ($j['penanda_tangan_2_id'] ?? 'sekretaris'),
            'bubuhkan_ttd_1' => array_key_exists('bubuhkan_ttd_1', $j) ? (bool) $j['bubuhkan_ttd_1'] : true,
            'bubuhkan_ttd_2' => array_key_exists('bubuhkan_ttd_2', $j) ? (bool) $j['bubuhkan_ttd_2'] : true,
            'bubuhkan_stempel' => array_key_exists('bubuhkan_stempel', $j) ? (bool) $j['bubuhkan_stempel'] : true,
            'pihak_berwenang' => $pihakTeksPlain,
            'blok_kanan_cm' => round(max(4.0, min(16.0, (float) ($j['blok_kanan_cm'] ?? 9.8))), 2),
            'jorok_kiri_cm' => round(max(0.0, min(8.0, (float) ($j['jorok_kiri_cm'] ?? 0.0))), 2),
            'tinggi_ttd_cm' => round(max(1.0, min(5.0, (float) ($j['tinggi_ttd_cm'] ?? 2.2))), 2),
            'spasi_sebelum_pt' => round(max(0.0, min(24.0, (float) ($j['spasi_sebelum_pt'] ?? 0))) * 2) / 2,
            'spasi_sesudah_pt' => round(max(0.0, min(24.0, (float) ($j['spasi_sesudah_pt'] ?? 6))) * 2) / 2,
            'gaya_tanggal' => ($j['gaya_tanggal'] ?? 'kota') === 'ditetapkan' ? 'ditetapkan' : 'kota',
            'jarak_naskah' => [
                'bismillah' => round(max(0.0, min(36.0, (float) ($jarak['bismillah'] ?? 6))) * 2) / 2,
                'judul' => round(max(0.0, min(36.0, (float) ($jarak['judul'] ?? 6))) * 2) / 2,
                'nomor' => round(max(0.0, min(36.0, (float) ($jarak['nomor'] ?? 6))) * 2) / 2,
                'tentang' => round(max(0.0, min(36.0, (float) ($jarak['tentang'] ?? 8))) * 2) / 2,
                'garis' => round(max(0.0, min(36.0, (float) ($jarak['garis'] ?? 6))) * 2) / 2,
                'isi' => round(max(0.0, min(36.0, (float) ($jarak['isi'] ?? 6))) * 2) / 2,
            ],
            'pakai_lampiran' => (bool) ($j['pakai_lampiran'] ?? false),
            'kepala_lampiran' => (static function () use ($id, $j): string {
                $defKepala = $id === WorkspaceDokumen::JENIS_BERITA_ACARA
                    ? '{judul} Nomor: {nomor} {pihak_berwenang}'
                    : '{judul} Nomor: {nomor} Tentang {tentang}';
                $raw = trim((string) preg_replace('/^\s*lampiran\s*:\s*/i', '', (string) ($j['kepala_lampiran'] ?? $defKepala)));
                if ($id === WorkspaceDokumen::JENIS_BERITA_ACARA
                    && ($raw === '' || stripos($raw, '{tentang}') !== false || stripos($raw, '{perihal}') !== false)) {
                    return '{judul} Nomor: {nomor} {pihak_berwenang}';
                }

                return $raw !== '' ? $raw : $defKepala;
            })(),
            'tebal_kepala' => array_key_exists('tebal_kepala', $j) ? (bool) $j['tebal_kepala'] : true,
            'baris_lampiran' => (string) ($j['baris_lampiran'] ?? '-'),
            'isi_lampiran' => (string) ($j['isi_lampiran'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function simpanJenisSurat(array $data, User $aktor): array
    {
        $daftar = $this->daftarJenisSurat();
        $item = $this->normalisasiJenisItem($data);
        $ditemukan = false;

        foreach ($daftar as $idx => $ada) {
            if ($ada['id'] === $item['id']) {
                $daftar[$idx] = $item;
                $ditemukan = true;
                break;
            }
        }
        if (! $ditemukan) {
            $daftar[] = $item;
        }

        $this->tulisPengaturan(self::KUNCI_JENIS_SURAT, $daftar, $aktor);

        return $item;
    }

    private function adalahJenisInti(string $id): bool
    {
        return in_array($id, array_merge(WorkspaceDokumen::SEMUA_JENIS, [
            WorkspaceDokumen::JENIS_UNDANGAN,
            WorkspaceDokumen::JENIS_PERMOHONAN,
            WorkspaceDokumen::JENIS_PERMOHONAN_SK_SC_OC,
            WorkspaceDokumen::JENIS_PEMBERITAHUAN,
            WorkspaceDokumen::JENIS_LK1_PROPOSAL,
            WorkspaceDokumen::JENIS_LK1_PANITIA,
            WorkspaceDokumen::JENIS_LK1_KONSEP,
            WorkspaceDokumen::JENIS_LK1_LAPORAN,
        ]), true);
    }

    public function hapusJenisSurat(string $id, User $aktor): bool
    {
        if ($this->adalahJenisInti($id)) {
            return false; // Jenis inti terhubung alur sistem (LK I / Mandat / Agenda) tidak boleh dihapus
        }
        $daftar = $this->daftarJenisSurat();
        $baru = array_values(array_filter($daftar, static fn (array $j): bool => $j['id'] !== $id));
        if (count($baru) === count($daftar)) {
            return false;
        }
        $this->tulisPengaturan(self::KUNCI_JENIS_SURAT, $baru, $aktor);

        return true;
    }

    public function kembalikanJenisBawaan(User $aktor): array
    {
        $bawaan = $this->jenisSuratBawaan();
        $this->tulisPengaturan(self::KUNCI_JENIS_SURAT, $bawaan, $aktor);

        return $bawaan;
    }

    // =========================================================================
    // 4. PENANDA TANGAN PER UNIT (BPL, BIDANG PEMBINAAN ANGGOTA, KOMISARIAT)
    // =========================================================================

    private function kunciUnit(string $unit, ?int $komisariatId = null): string
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);

        return ($unit === WorkspaceDokumen::UNIT_KOMISARIAT && $komisariatId && $komisariatId > 0)
            ? WorkspaceDokumen::UNIT_KOMISARIAT.'_'.$komisariatId
            : $unit;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftarPenandaTangan(string $unit = 'bpl', ?int $komisariatId = null): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PENANDA_TANGAN, []);
        $semua = is_array($semua) ? $semua : [];
        $list = $semua[$unitKey] ?? null;
        if ((! is_array($list) || $list === []) && $unitKey !== $unit && is_array($semua[$unit] ?? null) && $semua[$unit] !== []) {
            $list = $semua[$unit];
        }

        if (! is_array($list) || $list === []) {
            $hf = Pengaturan::where('kunci', WorkspaceService::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];
            $komObj = ($unit === WorkspaceDokumen::UNIT_KOMISARIAT && $komisariatId) ? Komisariat::find($komisariatId) : null;
            $labelUnit = match ($unit) {
                WorkspaceDokumen::UNIT_PA => 'Bidang Pembinaan Anggota',
                WorkspaceDokumen::UNIT_KOMISARIAT => $komObj ? $komObj->namaSingkat() : 'Komisariat',
                default => 'BPL',
            };

            // Tarik otomatis pengurus nyata dari tabel `pengurus` (Profil & Struktur) jika sudah ada
            $pengurusDb = in_array($unit, [WorkspaceDokumen::UNIT_BPL, WorkspaceDokumen::UNIT_PA], true)
                ? Pengurus::with('kader')->where('bidang', $unit)->orderBy('urutan')->limit(6)->get()
                : collect();

            if ($pengurusDb->isNotEmpty()) {
                $list = [];
                foreach ($pengurusDb as $idx => $pg) {
                    $pid = $idx === 0 ? 'ketua' : ($idx === 1 ? 'sekretaris' : 'pengurus_'.$pg->id);
                    $ttdId = null;
                    if ($unit === 'bpl') {
                        if ($idx === 0 && ! empty($hf['ttd_ketua_berkas_id'])) {
                            $ttdId = (int) $hf['ttd_ketua_berkas_id'];
                        } elseif ($idx === 1 && ! empty($hf['ttd_sekretaris_berkas_id'])) {
                            $ttdId = (int) $hf['ttd_sekretaris_berkas_id'];
                        }
                    }
                    $list[] = [
                        'id' => $pid,
                        'nama' => $pg->namaTampil(),
                        'jabatan' => $pg->jabatan,
                        'ttd_berkas_id' => $ttdId,
                    ];
                }
            } else {
                $list = [
                    [
                        'id' => 'ketua',
                        'nama' => (string) ($unit === 'bpl' ? ($hf['ketua_nama'] ?? 'KETUA UMUM') : 'KETUA '.$labelUnit),
                        'jabatan' => (string) ($unit === 'bpl' ? ($hf['ketua_jabatan'] ?? 'KETUA UMUM') : 'KETUA '.$labelUnit),
                        'ttd_berkas_id' => $unit === 'bpl' && ! empty($hf['ttd_ketua_berkas_id']) ? (int) $hf['ttd_ketua_berkas_id'] : null,
                    ],
                    [
                        'id' => 'sekretaris',
                        'nama' => (string) ($unit === 'bpl' ? ($hf['sekretaris_nama'] ?? 'SEKRETARIS UMUM') : 'SEKRETARIS '.$labelUnit),
                        'jabatan' => (string) ($unit === 'bpl' ? ($hf['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM') : 'SEKRETARIS '.$labelUnit),
                        'ttd_berkas_id' => $unit === 'bpl' && ! empty($hf['ttd_sekretaris_berkas_id']) ? (int) $hf['ttd_sekretaris_berkas_id'] : null,
                    ],
                ];
            }
        }

        return array_values(array_map(function (array $p): array {
            $berkasId = ! empty($p['ttd_berkas_id']) ? (int) $p['ttd_berkas_id'] : null;

            return [
                'id' => (string) ($p['id'] ?? 'pejabat_'.Str::lower(Str::random(5))),
                'nama' => (string) ($p['nama'] ?? ''),
                'jabatan' => (string) ($p['jabatan'] ?? ''),
                'ttd_berkas_id' => $berkasId,
                'ttd_base64' => $berkasId ? app(WorkspaceService::class)->gambarKeDataUriTrimmed($berkasId) : null,
            ];
        }, $list));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function simpanPenandaTangan(string $unit, array $data, ?UploadedFile $fileTtd, User $aktor, ?int $komisariatId = null): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PENANDA_TANGAN, []);
        $semua = is_array($semua) ? $semua : [];
        $list = array_map(
            static fn (array $p): array => [
                'id' => $p['id'],
                'nama' => $p['nama'],
                'jabatan' => $p['jabatan'],
                'ttd_berkas_id' => $p['ttd_berkas_id'],
            ],
            $this->daftarPenandaTangan($unit, $komisariatId)
        );

        $id = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) ($data['id'] ?? ''))) ?: 'pejabat_'.Str::lower(Str::random(6));
        $nama = mb_substr(trim((string) ($data['nama'] ?? '')), 0, 150);
        $jabatan = mb_substr(trim((string) ($data['jabatan'] ?? '')), 0, 180);

        $idxAda = null;
        foreach ($list as $i => $p) {
            if ($p['id'] === $id) {
                $idxAda = $i;
                break;
            }
        }

        $ttdId = $idxAda !== null ? ($list[$idxAda]['ttd_berkas_id'] ?? null) : null;
        if (! empty($data['hapus_ttd'])) {
            if ($ttdId) {
                $this->berkasService->hapus(Berkas::find($ttdId));
            }
            $ttdId = null;
        } elseif ($fileTtd instanceof UploadedFile) {
            $baru = $this->berkasService->simpanGambar($fileTtd, $aktor, 'ttd_pejabat');
            if ($ttdId) {
                $this->berkasService->hapus(Berkas::find($ttdId));
            }
            $ttdId = $baru->id;
        }

        $record = [
            'id' => $id,
            'nama' => $nama,
            'jabatan' => $jabatan,
            'ttd_berkas_id' => $ttdId,
        ];

        if ($idxAda !== null) {
            $list[$idxAda] = $record;
        } else {
            $list[] = $record;
        }

        $semua[$unitKey] = array_values($list);
        $this->tulisPengaturan(self::KUNCI_PENANDA_TANGAN, $semua, $aktor);

        return array_merge($record, ['ttd_base64' => $ttdId ? app(WorkspaceService::class)->gambarKeDataUriTrimmed($ttdId) : null]);
    }

    public function hapusPenandaTangan(string $unit, string $id, User $aktor, ?int $komisariatId = null): bool
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PENANDA_TANGAN, []);
        $semua = is_array($semua) ? $semua : [];
        $list = $this->daftarPenandaTangan($unit, $komisariatId);
        $baru = [];
        $dihapus = false;

        foreach ($list as $p) {
            if ($p['id'] === $id) {
                $dihapus = true;
                continue;
            }
            $baru[] = [
                'id' => $p['id'],
                'nama' => $p['nama'],
                'jabatan' => $p['jabatan'],
                'ttd_berkas_id' => $p['ttd_berkas_id'],
            ];
        }

        if (! $dihapus) {
            return false;
        }

        $semua[$unitKey] = $baru;
        $this->tulisPengaturan(self::KUNCI_PENANDA_TANGAN, $semua, $aktor);

        return true;
    }

    public function naikkanUrutanPenandaTangan(string $unit, string $id, User $aktor, ?int $komisariatId = null): void
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PENANDA_TANGAN, []);
        $semua = is_array($semua) ? $semua : [];
        $list = array_map(
            static fn (array $p): array => [
                'id' => $p['id'],
                'nama' => $p['nama'],
                'jabatan' => $p['jabatan'],
                'ttd_berkas_id' => $p['ttd_berkas_id'],
            ],
            $this->daftarPenandaTangan($unit, $komisariatId)
        );

        foreach ($list as $i => $p) {
            if ($p['id'] === $id && $i > 0) {
                $tmp = $list[$i - 1];
                $list[$i - 1] = $p;
                $list[$i] = $tmp;
                break;
            }
        }

        $semua[$unitKey] = array_values($list);
        $this->tulisPengaturan(self::KUNCI_PENANDA_TANGAN, $semua, $aktor);
    }

    // =========================================================================
    // 4B. PIHAK BERWENANG PER UNIT (DI BAWAH TANGGAL, DI ATAS TANDA TANGAN)
    // =========================================================================

    /**
     * Normalisasi daftar baris Pihak Berwenang (teks, ukuran pt, warna hex, bold, italic, underline, Line & Paragraph Spacing).
     *
     * @param  array<int, mixed>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function normalisasiBarisPihakBerwenang(array $rows): array
    {
        $clean = [];
        foreach (array_slice($rows, 0, 12) as $pb) {
            if (! is_array($pb)) {
                continue;
            }
            $teks = trim((string) ($pb['teks'] ?? ($pb['text'] ?? '')));
            if ($teks === '') {
                continue;
            }
            $warnaRaw = (string) ($pb['warna'] ?? ($pb['color'] ?? '#000000'));
            $ukuranRaw = (float) ($pb['ukuran'] ?? ($pb['size'] ?? 11));
            $ukuran = round(max(6.0, min(40.0, $ukuranRaw > 0 ? $ukuranRaw : 11.0)), 1);

            $lsPtRaw = (float) ($pb['line_spacing_pt'] ?? ($pb['lineSpacingPt'] ?? 0));
            $lsMultRaw = (float) ($pb['line_spacing_mult'] ?? ($pb['lineSpacingMult'] ?? 0));
            $lsModeRaw = strtolower(trim((string) ($pb['line_spacing_mode'] ?? ($pb['lineSpacingMode'] ?? ''))));
            if (! in_array($lsModeRaw, ['auto', 'multiple', 'exact', 'at_least'], true)) {
                if ($lsMultRaw >= 0.8) {
                    $lsModeRaw = 'multiple';
                } elseif ($lsPtRaw >= 6.0) {
                    $lsModeRaw = 'exact';
                } else {
                    $lsModeRaw = 'auto';
                }
            }
            $lsMult = $lsModeRaw === 'multiple'
                ? round(max(0.8, min(4.0, $lsMultRaw >= 0.8 ? $lsMultRaw : 1.15)), 2)
                : 0.0;
            $lsPt = in_array($lsModeRaw, ['exact', 'at_least'], true)
                ? round(max(6.0, min(72.0, $lsPtRaw >= 6.0 ? $lsPtRaw : round($ukuran * 1.2, 1))), 1)
                : 0.0;

            $spBefore = round(max(0.0, min(36.0, (float) ($pb['space_before_pt'] ?? ($pb['spaceBeforePt'] ?? 0)))), 1);
            $spAfter = round(max(0.0, min(36.0, (float) ($pb['space_after_pt'] ?? ($pb['spaceAfterPt'] ?? 0)))), 1);

            $clean[] = [
                'teks' => mb_substr($teks, 0, 180),
                'ukuran' => $ukuran,
                'warna' => preg_match('/^#[0-9a-fA-F]{6}$/', $warnaRaw) === 1 ? $warnaRaw : '#000000',
                'bold' => ! array_key_exists('bold', $pb) || ! empty($pb['bold']),
                'italic' => ! empty($pb['italic']),
                'underline' => ! empty($pb['underline']),
                'line_spacing_mode' => $lsModeRaw,
                'line_spacing_mult' => $lsMult,
                'line_spacing_pt' => $lsPt,
                'space_before_pt' => $spBefore,
                'space_after_pt' => $spAfter,
            ];
        }

        return $clean;
    }

    /**
     * Baris bawaan Pihak Berwenang otomatis berdasarkan unit & komisariat aktif.
     *
     * @return array<int, array{teks: string, ukuran: float, warna: string, bold: bool, italic: bool, underline: bool}>
     */
    public function pihakBerwenangBawaanUnit(string $unit = 'bpl', ?int $komisariatId = null): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $komObj = ($unit === WorkspaceDokumen::UNIT_KOMISARIAT && $komisariatId)
            ? Komisariat::find($komisariatId)
            : null;
        $hf = Pengaturan::where('kunci', WorkspaceService::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];

        $teks = match ($unit) {
            WorkspaceDokumen::UNIT_PA => "BIDANG PEMBINAAN ANGGOTA\nHMI CABANG (P) KABUPATEN BEKASI",
            WorkspaceDokumen::UNIT_KOMISARIAT => ($komObj ? strtoupper('PENGURUS '.$komObj->nama) : 'PENGURUS KOMISARIAT')."\nHMI CABANG (P) KABUPATEN BEKASI",
            default => trim((string) ($hf['penandatangan_instansi'] ?? '')) !== ''
                ? (string) $hf['penandatangan_instansi']
                : "PENGURUS BADAN PENGELOLA LATIHAN (BPL)\nHMI CABANG (P) KABUPATEN BEKASI",
        };

        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', $teks) ?: [] as $ln) {
            if (trim($ln) !== '') {
                $rows[] = [
                    'teks' => mb_substr(trim($ln), 0, 180),
                    'ukuran' => 11.0,
                    'warna' => '#000000',
                    'bold' => true,
                    'italic' => false,
                    'underline' => false,
                ];
            }
        }

        return $rows !== [] ? $rows : [[
            'teks' => 'PENGURUS',
            'ukuran' => 11.0,
            'warna' => '#000000',
            'bold' => true,
            'italic' => false,
            'underline' => false,
        ]];
    }

    /**
     * Ambil Pihak Berwenang kustom milik unit jika pernah disimpan eksplisit (null jika belum pernah dikustom).
     *
     * @return array<int, array{teks: string, ukuran: float, warna: string, bold: bool, italic: bool, underline: bool}>|null
     */
    public function pihakBerwenangUnitKustom(string $unit = 'bpl', ?int $komisariatId = null): ?array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PIHAK_BERWENANG, []);
        $semua = is_array($semua) ? $semua : [];

        $raw = is_array($semua[$unitKey] ?? null) ? $semua[$unitKey] : null;
        if ($raw === null && $unitKey !== $unit && is_array($semua[$unit] ?? null)) {
            $raw = $semua[$unit];
        }
        if ($raw === null) {
            return null;
        }
        $clean = $this->normalisasiBarisPihakBerwenang($raw);

        return $clean !== [] ? $clean : null;
    }

    /**
     * Konfigurasi Pihak Berwenang untuk tampilan Admin Surat → Penanda Tangan (beserta penanda apakah sudah kustom).
     *
     * @return array{baris: array<int, array<string, mixed>>, kustom: bool}
     */
    public function pihakBerwenangUnit(string $unit = 'bpl', ?int $komisariatId = null): array
    {
        $kustom = $this->pihakBerwenangUnitKustom($unit, $komisariatId);
        if ($kustom !== null) {
            return ['baris' => $kustom, 'kustom' => true];
        }

        return ['baris' => $this->pihakBerwenangBawaanUnit($unit, $komisariatId), 'kustom' => false];
    }

    /**
     * Simpan pengaturan Pihak Berwenang khusus unit (BPL, Bidang Pembinaan Anggota, atau per-Komisariat).
     *
     * @param  array<int, mixed>  $baris
     * @return array<int, array{teks: string, ukuran: float, warna: string, bold: bool, italic: bool, underline: bool}>
     */
    public function simpanPihakBerwenangUnit(string $unit, array $baris, User $aktor, ?int $komisariatId = null): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $clean = $this->normalisasiBarisPihakBerwenang($baris);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PIHAK_BERWENANG, []);
        $semua = is_array($semua) ? $semua : [];

        if ($clean === []) {
            unset($semua[$unitKey]);
        } else {
            $semua[$unitKey] = $clean;
        }
        $this->tulisPengaturan(self::KUNCI_PIHAK_BERWENANG, $semua, $aktor);

        return $clean !== [] ? $clean : $this->pihakBerwenangBawaanUnit($unit, $komisariatId);
    }

    public function resetPihakBerwenangUnit(string $unit, User $aktor, ?int $komisariatId = null): void
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PIHAK_BERWENANG, []);
        $semua = is_array($semua) ? $semua : [];
        unset($semua[$unitKey]);
        $this->tulisPengaturan(self::KUNCI_PIHAK_BERWENANG, $semua, $aktor);
    }

    // =========================================================================
    // 4C. POSISI & UKURAN TANDA TANGAN & STEMPEL PER UNIT (ADMIN SURAT → WORKSPACE/PDF/WORD)
    // =========================================================================

    /**
     * Normalisasi koordinat (x, y, w dalam cm) untuk sig1, sig2, dan stamp.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array{x: float, y: float, w: float}>
     */
    public function normalisasiPosisiTtd(array $data): array
    {
        $out = [];
        foreach (['sig1', 'sig2', 'stamp'] as $mk) {
            if (! is_array($data[$mk] ?? null)) {
                continue;
            }
            $m = $data[$mk];
            $x = round(max(-6.0, min(14.0, (float) ($m['x'] ?? 0.0))), 2);
            $y = round(max(-4.0, min(6.0, (float) ($m['y'] ?? 0.0))), 2);
            $w = round(max(0.8, min(12.0, (float) ($m['w'] ?? ($mk === 'stamp' ? 2.2 : 3.2)))), 2);
            $out[$mk] = ['x' => $x, 'y' => $y, 'w' => $w];
        }

        return $out;
    }

    /**
     * Ambil konfigurasi posisi TTD & Stempel kustom milik unit jika pernah disimpan (null jika belum).
     *
     * @return array<string, array{x: float, y: float, w: float}>|null
     */
    public function posisiTtdUnitKustom(string $unit = 'bpl', ?int $komisariatId = null): ?array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_POSISI_TTD, []);
        $semua = is_array($semua) ? $semua : [];

        $raw = is_array($semua[$unitKey] ?? null) ? $semua[$unitKey] : null;
        if ($raw === null && $unitKey !== $unit && is_array($semua[$unit] ?? null)) {
            $raw = $semua[$unit];
        }
        if ($raw === null) {
            return null;
        }
        $clean = $this->normalisasiPosisiTtd($raw);

        return $clean !== [] ? $clean : null;
    }

    /**
     * Gabungkan posisi TTD & Stempel kustom unit dengan posisi rata-tengah otomatis bawaan.
     *
     * @param  array<string, array<string, mixed>>  $autoDefaults
     * @return array{kustom: bool, sig1: array{x: float, y: float, w: float}, sig2: array{x: float, y: float, w: float}, stamp: array{x: float, y: float, w: float}}
     */
    public function posisiTtdUnit(string $unit = 'bpl', ?int $komisariatId = null, array $autoDefaults = []): array
    {
        $kustom = $this->posisiTtdUnitKustom($unit, $komisariatId);
        $hasil = ['kustom' => $kustom !== null];

        foreach (['sig1', 'sig2', 'stamp'] as $mk) {
            $fallback = is_array($autoDefaults[$mk] ?? null)
                ? [
                    'x' => round((float) ($autoDefaults[$mk]['x'] ?? 0.0), 2),
                    'y' => round((float) ($autoDefaults[$mk]['y'] ?? 0.0), 2),
                    'w' => round((float) ($autoDefaults[$mk]['w'] ?? ($mk === 'stamp' ? 2.2 : 3.2)), 2),
                ]
                : ['x' => ($mk === 'stamp' ? 1.5 : 2.2), 'y' => 0.15, 'w' => ($mk === 'stamp' ? 2.2 : 3.2)];

            $hasil[$mk] = ($kustom !== null && isset($kustom[$mk])) ? $kustom[$mk] : $fallback;
        }

        return $hasil;
    }

    /**
     * Simpan posisi & ukuran TTD & Stempel unit (BPL, Bidang Pembinaan Anggota, atau per-Komisariat).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array{x: float, y: float, w: float}>
     */
    public function simpanPosisiTtdUnit(string $unit, array $data, User $aktor, ?int $komisariatId = null): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $clean = $this->normalisasiPosisiTtd($data);
        $semua = Pengaturan::ambilNilai(self::KUNCI_POSISI_TTD, []);
        $semua = is_array($semua) ? $semua : [];

        if ($clean === []) {
            unset($semua[$unitKey]);
        } else {
            $semua[$unitKey] = $clean;
        }
        $this->tulisPengaturan(self::KUNCI_POSISI_TTD, $semua, $aktor);

        return $clean;
    }

    public function resetPosisiTtdUnit(string $unit, User $aktor, ?int $komisariatId = null): void
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_POSISI_TTD, []);
        $semua = is_array($semua) ? $semua : [];
        unset($semua[$unitKey]);
        $this->tulisPengaturan(self::KUNCI_POSISI_TTD, $semua, $aktor);
    }

    /**
     * Resolusi terpadu Pihak Berwenang (di bawah tanggal, di atas tanda tangan):
     * 1. Override per dokumen (konten['pihak_berwenang_baris']) jika diisi di Workspace → Data Surat.
     * 2. Pengaturan kustom per unit (Admin Surat → Penanda Tangan) jika unit menyimpannya.
     * 3. Pengaturan kustom per jenis surat (Admin Surat → Jenis Surat → Tanda Tangan) jika bukan bawaan 'PENGURUS'.
     * 4. Bawaan otomatis unit aktif (BPL / Bidang Pembinaan Anggota / Komisariat spesifik).
     *
     * @param  array<string, mixed>|null  $jenisDef
     * @param  array<string, mixed>  $konten
     * @return array<int, array{teks: string, ukuran: float, warna: string, bold: bool, italic: bool, underline: bool}>
     */
    public function resolusiPihakBerwenang(?array $jenisDef, string $unit = 'bpl', ?int $komisariatId = null, array $konten = []): array
    {
        // 1. Override per-dokumen (Workspace → Data Surat)
        if (is_array($konten['pihak_berwenang_baris'] ?? null) && $konten['pihak_berwenang_baris'] !== []) {
            $dokRows = $this->normalisasiBarisPihakBerwenang($konten['pihak_berwenang_baris']);
            if ($dokRows !== []) {
                return $dokRows;
            }
        }

        // 2. Pengaturan kustom khusus unit (Admin Surat → Penanda Tangan)
        $unitKustom = $this->pihakBerwenangUnitKustom($unit, $komisariatId);
        if ($unitKustom !== null) {
            return $unitKustom;
        }

        // 3. Pengaturan kustom pada Jenis Surat (Admin Surat → Jenis Surat → Tanda Tangan)
        $pihakBarisDef = is_array($jenisDef['pihak_berwenang_baris'] ?? null) ? $jenisDef['pihak_berwenang_baris'] : [];
        $pihakTeksDef = trim((string) ($jenisDef['pihak_berwenang'] ?? ''));
        if ($pihakBarisDef !== []) {
            $normJenis = $this->normalisasiBarisPihakBerwenang($pihakBarisDef);
            $hanyaDefault = count($normJenis) === 1 && strtoupper(trim($normJenis[0]['teks'])) === 'PENGURUS';
            if ($normJenis !== [] && ! $hanyaDefault) {
                return $normJenis;
            }
        }
        if ($pihakTeksDef !== '' && strtoupper($pihakTeksDef) !== 'PENGURUS') {
            $fromPlain = [];
            foreach (preg_split('/\r\n|\r|\n/', $pihakTeksDef) ?: [] as $ln) {
                if (trim($ln) !== '') {
                    $fromPlain[] = [
                        'teks' => mb_substr(trim($ln), 0, 180),
                        'ukuran' => 11.0,
                        'warna' => '#000000',
                        'bold' => true,
                        'italic' => false,
                        'underline' => false,
                    ];
                }
            }
            if ($fromPlain !== []) {
                return $fromPlain;
            }
        }

        // 4. Bawaan otomatis unit
        return $this->pihakBerwenangBawaanUnit($unit, $komisariatId);
    }

    /**
     * Ubah baris Pihak Berwenang ke format payload JS RTFormatter (doc.authority).
     *
     * @param  array<int, array<string, mixed>>  $baris
     * @return array<int, array<string, mixed>>
     */
    public function pihakBerwenangUntukJs(array $baris): array
    {
        return array_values(array_map(static fn (array $pb): array => [
            'text' => (string) ($pb['teks'] ?? ''),
            'size' => isset($pb['ukuran']) && (float) $pb['ukuran'] > 0 ? round((float) $pb['ukuran'], 1) : 0.0,
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($pb['warna'] ?? '')) === 1 ? (string) $pb['warna'] : '#000000',
            'bold' => ! array_key_exists('bold', $pb) || ! empty($pb['bold']),
            'italic' => ! empty($pb['italic']),
            'underline' => ! empty($pb['underline']),
            'lineSpacingMode' => (string) ($pb['line_spacing_mode'] ?? 'auto'),
            'lineSpacingMult' => (float) ($pb['line_spacing_mult'] ?? 0.0),
            'lineSpacingPt' => (float) ($pb['line_spacing_pt'] ?? 0.0),
            'spaceBeforePt' => (float) ($pb['space_before_pt'] ?? 0.0),
            'spaceAfterPt' => (float) ($pb['space_after_pt'] ?? 0.0),
        ], $this->normalisasiBarisPihakBerwenang($baris)));
    }

    // =========================================================================
    // 5. PENOMORAN OTOMATIS PER UNIT (BPL, BIDANG PEMBINAAN ANGGOTA, KOMISARIAT)
    // =========================================================================

    /**
     * @return array<string, mixed>
     */
    public function konfigurasiPenomoran(string $unit = 'bpl', ?int $komisariatId = null): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PENOMORAN, []);
        $semua = is_array($semua) ? $semua : [];
        $cfg = is_array($semua[$unitKey] ?? null)
            ? $semua[$unitKey]
            : (is_array($semua[$unit] ?? null) ? $semua[$unit] : []);

        $koreksi = max(-2, min(2, (int) ($cfg['koreksi_hijriah'] ?? 0)));
        $reset = ($cfg['reset_tahunan'] ?? 'hijriah') === 'masehi' ? 'masehi' : 'hijriah';
        $hij = $this->tanggalHijriah(now(), $koreksi);
        $tahunAktif = $reset === 'masehi' ? (string) now()->year : (string) $hij['tahun'];

        $polaKhususBawaan = [
            WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN => '{urut}/{kode}/{instansi}/{bulan}/{tahun}',
            WorkspaceDokumen::JENIS_SK_MOT => '{urut}/KPTS/{instansi}/{bulan}/{tahun}',
            WorkspaceDokumen::JENIS_SK_SCREENER => '{urut}/KPTS/{instansi}/{bulan}/{tahun}',
            WorkspaceDokumen::JENIS_SK_KELULUSAN => '{urut}/KPTS/{instansi}/{bulan}/{tahun}',
        ];
        $polaKhusus = array_key_exists('pola_khusus', $cfg) && is_array($cfg['pola_khusus'])
            ? $cfg['pola_khusus']
            : $polaKhususBawaan;

        $counterTahunan = is_array($cfg['counters'][$tahunAktif] ?? null) ? $cfg['counters'][$tahunAktif] : [];

        return [
            'unit' => $unit,
            'pola_umum' => (string) ($cfg['pola_umum'] ?? '{urut}/{instansi}/{kode}/{bulan}/{tahun}'),
            'digit' => max(2, min(5, (int) ($cfg['digit'] ?? 3))),
            'kode_internal' => (string) ($cfg['kode_internal'] ?? 'A'),
            'kode_eksternal' => (string) ($cfg['kode_eksternal'] ?? 'B'),
            'reset_tahunan' => $reset,
            'koreksi_hijriah' => $koreksi,
            'tampilkan_hijriah' => array_key_exists('tampilkan_hijriah', $cfg) ? (bool) $cfg['tampilkan_hijriah'] : true,
            'pola_khusus' => $polaKhusus,
            'tahun_aktif' => $tahunAktif,
            'nomor_terakhir' => $counterTahunan,
            'counters' => is_array($cfg['counters'] ?? null) ? $cfg['counters'] : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function simpanPolaPenomoran(string $unit, array $data, User $aktor, ?int $komisariatId = null): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PENOMORAN, []);
        $semua = is_array($semua) ? $semua : [];
        $lama = $this->konfigurasiPenomoran($unit, $komisariatId);

        $polaKhusus = is_array($data['pola_khusus'] ?? null) ? $data['pola_khusus'] : $lama['pola_khusus'];
        $polaKhususBersih = [];
        foreach ($polaKhusus as $k => $v) {
            $vTrim = trim((string) $v);
            if ($vTrim !== '') {
                $polaKhususBersih[(string) $k] = mb_substr($vTrim, 0, 120);
            }
        }

        $semua[$unitKey] = [
            'pola_umum' => mb_substr(trim((string) ($data['pola_umum'] ?? $lama['pola_umum'])), 0, 120) ?: '{urut}/{instansi}/{kode}/{bulan}/{tahun}',
            'digit' => max(2, min(5, (int) ($data['digit'] ?? $lama['digit']))),
            'kode_internal' => mb_substr(trim((string) ($data['kode_internal'] ?? $lama['kode_internal'])), 0, 12) ?: 'A',
            'kode_eksternal' => mb_substr(trim((string) ($data['kode_eksternal'] ?? $lama['kode_eksternal'])), 0, 12) ?: 'B',
            'reset_tahunan' => ($data['reset_tahunan'] ?? $lama['reset_tahunan']) === 'masehi' ? 'masehi' : 'hijriah',
            'koreksi_hijriah' => max(-2, min(2, (int) ($data['koreksi_hijriah'] ?? $lama['koreksi_hijriah']))),
            'tampilkan_hijriah' => (bool) ($data['tampilkan_hijriah'] ?? false),
            'pola_khusus' => $polaKhususBersih,
            'counters' => $lama['counters'],
        ];

        $this->tulisPengaturan(self::KUNCI_PENOMORAN, $semua, $aktor);

        return $this->konfigurasiPenomoran($unit, $komisariatId);
    }

    /**
     * @param  array<string, mixed>  $counters
     */
    public function simpanNomorTerakhir(string $unit, array $counters, User $aktor, ?int $komisariatId = null): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $semua = Pengaturan::ambilNilai(self::KUNCI_PENOMORAN, []);
        $semua = is_array($semua) ? $semua : [];
        $lama = $this->konfigurasiPenomoran($unit, $komisariatId);
        $tahun = $lama['tahun_aktif'];

        $bersih = [];
        foreach ($counters as $kode => $angka) {
            $kodeStr = strtoupper(preg_replace('/[^A-Za-z0-9.-]/', '', (string) $kode) ?: '');
            if ($kodeStr !== '') {
                $bersih[$kodeStr] = max(0, min(999999, (int) $angka));
            }
        }

        $allCounters = $lama['counters'];
        $allCounters[$tahun] = array_merge($allCounters[$tahun] ?? [], $bersih);

        $semua[$unitKey] = [
            'pola_umum' => $lama['pola_umum'],
            'digit' => $lama['digit'],
            'kode_internal' => $lama['kode_internal'],
            'kode_eksternal' => $lama['kode_eksternal'],
            'reset_tahunan' => $lama['reset_tahunan'],
            'koreksi_hijriah' => $lama['koreksi_hijriah'],
            'tampilkan_hijriah' => $lama['tampilkan_hijriah'],
            'pola_khusus' => $lama['pola_khusus'],
            'counters' => $allCounters,
        ];

        $this->tulisPengaturan(self::KUNCI_PENOMORAN, $semua, $aktor);

        return $this->konfigurasiPenomoran($unit, $komisariatId);
    }

    public function formatNomor(
        string $unit,
        string $jenisId,
        int $urut,
        string $instansi = 'internal',
        ?CarbonInterface $tgl = null,
        ?string $kodeUnit = null,
        ?int $komisariatId = null
    ): string {
        $cfg = $this->konfigurasiPenomoran($unit, $komisariatId);
        $jenis = $this->detailJenis($jenisId);
        $kode = $jenis['kode'] ?? WorkspaceDokumen::kodeJenis($jenisId);
        $pola = ! empty($cfg['pola_khusus'][$jenisId]) ? (string) $cfg['pola_khusus'][$jenisId] : $cfg['pola_umum'];

        $dt = $tgl ? Carbon::parse($tgl) : now();
        $hij = $this->tanggalHijriah($dt, $cfg['koreksi_hijriah']);
        $urutStr = str_pad((string) max(1, $urut), $cfg['digit'], '0', STR_PAD_LEFT);
        $kodeInst = $instansi === 'eksternal' ? $cfg['kode_eksternal'] : $cfg['kode_internal'];
        $unitDef = $kodeUnit ?: strtoupper($unit === 'komisariat' ? 'KOM' : $unit);

        $replacements = [
            '{urut}' => $urutStr,
            '{kode}' => $kode,
            '{instansi}' => $kodeInst,
            '{unit}' => $unitDef,
            '{bulan}' => $hij['bulan_romawi'],
            '{blnH}' => str_pad((string) $hij['bulan'], 2, '0', STR_PAD_LEFT),
            '{tahun}' => (string) $hij['tahun'],
            '{tahunH}' => (string) $hij['tahun'],
            '{bulanM}' => self::BULAN_ROMAWI[(int) $dt->month] ?? 'I',
            '{bln}' => $dt->format('m'),
            '{tahunM}' => (string) $dt->year,
        ];

        return strtr($pola, $replacements);
    }

    /**
     * Ambil & naikkan nomor urut berikutnya secara atomik di server.
     *
     * @return array{nomor: string, urut: int, kode: string, tahun: string, tanggal_hijriah: string}
     */
    public function ambilNomorBerikutnya(
        string $unit,
        string $jenisId,
        string $instansi = 'internal',
        ?CarbonInterface $tgl = null,
        ?User $aktor = null,
        ?string $kodeUnit = null,
        ?int $komisariatId = null
    ): array {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $unitKey = $this->kunciUnit($unit, $komisariatId);
        $dt = $tgl ? Carbon::parse($tgl) : now();

        return DB::transaction(function () use ($unit, $unitKey, $komisariatId, $jenisId, $instansi, $dt, $aktor, $kodeUnit): array {
            $row = Pengaturan::where('kunci', self::KUNCI_PENOMORAN)->lockForUpdate()->first();
            $semua = is_array($row?->nilai) ? $row->nilai : [];
            $cfg = $this->konfigurasiPenomoran($unit, $komisariatId);
            $jenis = $this->detailJenis($jenisId);
            $kode = $jenis['kode'] ?? WorkspaceDokumen::kodeJenis($jenisId);
            $hij = $this->tanggalHijriah($dt, $cfg['koreksi_hijriah']);
            $tahunKey = $cfg['reset_tahunan'] === 'masehi' ? (string) $dt->year : (string) $hij['tahun'];

            $counters = $cfg['counters'];
            $urutBaru = ((int) ($counters[$tahunKey][$kode] ?? 0)) + 1;
            $counters[$tahunKey][$kode] = $urutBaru;

            $semua[$unitKey] = [
                'pola_umum' => $cfg['pola_umum'],
                'digit' => $cfg['digit'],
                'kode_internal' => $cfg['kode_internal'],
                'kode_eksternal' => $cfg['kode_eksternal'],
                'reset_tahunan' => $cfg['reset_tahunan'],
                'koreksi_hijriah' => $cfg['koreksi_hijriah'],
                'tampilkan_hijriah' => $cfg['tampilkan_hijriah'],
                'pola_khusus' => $cfg['pola_khusus'],
                'counters' => $counters,
            ];

            Pengaturan::updateOrCreate(
                ['kunci' => self::KUNCI_PENOMORAN],
                ['nilai' => $semua, 'updated_by' => $aktor?->id]
            );

            $nomor = $this->formatNomor($unit, $jenisId, $urutBaru, $instansi, $dt, $kodeUnit, $komisariatId);

            return [
                'nomor' => $nomor,
                'urut' => $urutBaru,
                'kode' => $kode,
                'tahun' => $tahunKey,
                'tanggal_hijriah' => $hij['teks'],
            ];
        });
    }

    // =========================================================================
    // 6. EKSPOR / IMPOR / RESET PENGATURAN WORKSPACE (.JSON)
    // =========================================================================

    /**
     * @return array<string, mixed>
     */
    public function eksporSemuaPengaturan(WorkspaceService $ws): array
    {
        return [
            'aplikasi' => 'Dashboard PA x BPL — Workspace Ruang Tulis',
            'versi' => '2.17-hybrid',
            'diekspor_at' => now()->toIso8601String(),
            'pedoman_format' => $this->pedomanFormat(),
            'jenis_surat' => $this->daftarJenisSurat(),
            'penomoran' => [
                'bpl' => $this->konfigurasiPenomoran('bpl'),
                'pa' => $this->konfigurasiPenomoran('pa'),
                'komisariat' => $this->konfigurasiPenomoran('komisariat'),
            ],
            'penanda_tangan' => [
                'bpl' => array_map(fn ($p) => ['id' => $p['id'], 'nama' => $p['nama'], 'jabatan' => $p['jabatan']], $this->daftarPenandaTangan('bpl')),
                'pa' => array_map(fn ($p) => ['id' => $p['id'], 'nama' => $p['nama'], 'jabatan' => $p['jabatan']], $this->daftarPenandaTangan('pa')),
                'komisariat' => array_map(fn ($p) => ['id' => $p['id'], 'nama' => $p['nama'], 'jabatan' => $p['jabatan']], $this->daftarPenandaTangan('komisariat')),
            ],
            'pihak_berwenang_unit' => Pengaturan::where('kunci', self::KUNCI_PIHAK_BERWENANG)->first()?->nilai ?? [],
            'kop_surat' => [
                'bpl' => collect($ws->kopSuratBidang('bpl'))->except(['logo_base64', 'logo_kanan_base64', 'stempel_base64', 'bismillah_base64'])->all(),
                'pa' => collect($ws->kopSuratBidang('pa'))->except(['logo_base64', 'logo_kanan_base64', 'stempel_base64', 'bismillah_base64'])->all(),
                'komisariat' => collect($ws->kopSuratBidang('komisariat'))->except(['logo_base64', 'logo_kanan_base64', 'stempel_base64', 'bismillah_base64'])->all(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, string> Daftar bagian yang berhasil diimpor
     */
    public function imporSemuaPengaturan(array $payload, User $aktor, WorkspaceService $ws): array
    {
        $diimpor = [];

        if (is_array($payload['pedoman_format'] ?? null)) {
            $pf = $payload['pedoman_format'];
            $daftar = is_array($pf['daftar'] ?? null) ? array_map(fn ($p) => $this->normalisasiPedomanItem((array) $p), $pf['daftar']) : [];
            if ($daftar !== []) {
                $this->tulisPengaturan(self::KUNCI_PEDOMAN, [
                    'kunci_format' => (bool) ($pf['kunci_format'] ?? false),
                    'standar_id' => (string) ($pf['standar_id'] ?? $daftar[0]['id']),
                    'daftar' => $daftar,
                ], $aktor);
                $diimpor[] = 'Pedoman Format ('.count($daftar).')';
            }
        }

        if (is_array($payload['jenis_surat'] ?? null) && $payload['jenis_surat'] !== []) {
            $list = [];
            foreach ($payload['jenis_surat'] as $j) {
                if (is_array($j)) {
                    $list[] = $this->normalisasiJenisItem($j);
                }
            }
            if ($list !== []) {
                $this->tulisPengaturan(self::KUNCI_JENIS_SURAT, $list, $aktor);
                $diimpor[] = 'Jenis Surat ('.count($list).')';
            }
        }

        if (is_array($payload['penomoran'] ?? null)) {
            foreach (WorkspaceDokumen::SEMUA_UNIT as $u) {
                if (is_array($payload['penomoran'][$u] ?? null)) {
                    $this->simpanPolaPenomoran($u, $payload['penomoran'][$u], $aktor);
                    if (is_array($payload['penomoran'][$u]['nomor_terakhir'] ?? null)) {
                        $this->simpanNomorTerakhir($u, $payload['penomoran'][$u]['nomor_terakhir'], $aktor);
                    }
                }
            }
            $diimpor[] = 'Penomoran (3 unit)';
        }

        if (is_array($payload['penanda_tangan'] ?? null)) {
            $semuaPt = Pengaturan::where('kunci', self::KUNCI_PENANDA_TANGAN)->first()?->nilai ?? [];
            foreach (WorkspaceDokumen::SEMUA_UNIT as $u) {
                if (is_array($payload['penanda_tangan'][$u] ?? null)) {
                    $lamaById = collect($this->daftarPenandaTangan($u))->keyBy('id');
                    $baru = [];
                    foreach ($payload['penanda_tangan'][$u] as $p) {
                        if (! is_array($p)) {
                            continue;
                        }
                        $pid = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) ($p['id'] ?? ''))) ?: 'pejabat_'.Str::lower(Str::random(5));
                        $baru[] = [
                            'id' => $pid,
                            'nama' => mb_substr(trim((string) ($p['nama'] ?? '')), 0, 150),
                            'jabatan' => mb_substr(trim((string) ($p['jabatan'] ?? '')), 0, 180),
                            'ttd_berkas_id' => $lamaById->get($pid)['ttd_berkas_id'] ?? null,
                        ];
                    }
                    if ($baru !== []) {
                        $semuaPt[$u] = $baru;
                    }
                }
            }
            $this->tulisPengaturan(self::KUNCI_PENANDA_TANGAN, $semuaPt, $aktor);
            $diimpor[] = 'Penanda Tangan';
        }

        if (is_array($payload['pihak_berwenang_unit'] ?? null)) {
            $cleanUnitPb = [];
            foreach ($payload['pihak_berwenang_unit'] as $uKey => $rows) {
                if (is_string($uKey) && is_array($rows)) {
                    $normRows = $this->normalisasiBarisPihakBerwenang($rows);
                    if ($normRows !== []) {
                        $cleanUnitPb[$uKey] = $normRows;
                    }
                }
            }
            if ($cleanUnitPb !== []) {
                $this->tulisPengaturan(self::KUNCI_PIHAK_BERWENANG, $cleanUnitPb, $aktor);
                $diimpor[] = 'Pihak Berwenang Unit';
            }
        }

        if (is_array($payload['kop_surat'] ?? null)) {
            foreach (WorkspaceDokumen::SEMUA_UNIT as $u) {
                if (is_array($payload['kop_surat'][$u] ?? null)) {
                    $ws->simpanKopSuratBidang($u, $payload['kop_surat'][$u], [], $aktor);
                }
            }
            $diimpor[] = 'Kop Surat (3 unit)';
        }

        return $diimpor;
    }

    public function resetSemuaPengaturan(User $aktor): void
    {
        Pengaturan::whereIn('kunci', [
            self::KUNCI_PEDOMAN,
            self::KUNCI_JENIS_SURAT,
            self::KUNCI_PENANDA_TANGAN,
            self::KUNCI_PIHAK_BERWENANG,
            self::KUNCI_PENOMORAN,
        ])->delete();
        Pengaturan::bersihkanCache();
    }

    // =========================================================================
    // 7. EKSPOR WORD (.DOCX) ASLI OOXML & TEKS POLOS (.TXT)
    // =========================================================================

    /**
     * Hasilkan berkas Word (.docx) valid yang sesuai dengan kertas (Legal/A4/F4), margin, font, Kop, isi, & lampiran.
     *
     * @param  array<string, mixed>  $konten
     * @param  array<string, mixed>  $hf
     */
    public function bangunDocxBytes(string $jenis, array $konten, array $hf): string
    {
        $layout = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
        $paper = strtolower((string) ($layout['paper_size'] ?? 'legal'));
        $isLandscape = ($layout['orientation'] ?? 'portrait') === 'landscape';

        // Ukuran halaman dalam twips (1 inch = 1440 twips, 1 mm = 56.6929 twips, 1 cm = 566.93 twips = 360000 EMU)
        [$wTw, $hTw] = match ($paper) {
            'a4' => [11906, 16838],          // 21.0 x 29.7 cm
            'f4', 'folio' => [12190, 18711], // 21.5 x 33.0 cm
            default => [12240, 20160],       // Legal 8.5 x 14 in (21.59 x 35.56 cm)
        };
        if ($isLandscape) {
            [$wTw, $hTw] = [$hTw, $wTw];
        }

        $mmToTw = static fn (float $mm): int => max(283, (int) round($mm * 56.6929));
        $mTop = $mmToTw((float) ($layout['margin_top'] ?? 18));
        $mRight = $mmToTw((float) ($layout['margin_right'] ?? 20));
        $mBottom = $mmToTw((float) ($layout['margin_bottom'] ?? 18));
        $mLeft = $mmToTw((float) ($layout['margin_left'] ?? 20));
        $contentWTw = max(5000, $wTw - $mLeft - $mRight);

        $fontMap = [
            'bookman' => 'Bookman Old Style',
            'tahoma' => 'Tahoma',
            'serif' => 'Georgia',
            'times' => 'Times New Roman',
            'arial' => 'Arial',
            'calibri' => 'Calibri',
            'sans' => 'Tahoma',
        ];
        $fontName = $fontMap[(string) ($layout['font_family'] ?? 'bookman')] ?? 'Bookman Old Style';
        $fontHalfPt = (int) round(((float) ($layout['font_size'] ?? 11)) * 2);
        $judulHalfPt = (int) round(((float) ($layout['judul_size'] ?? (((float) ($layout['font_size'] ?? 11)) + 2))) * 2);
        $lineSpacing = (int) round(((float) ($layout['line_height'] ?? 1.15)) * 240);

        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $hexColor = static function (?string $c): string {
            $c = ltrim(trim((string) $c), '#');

            return preg_match('/^[0-9a-fA-F]{6}$/', $c) ? strtoupper($c) : '000000';
        };

        $media = [];
        $docPrId = 1;
        $wsService = app(WorkspaceService::class);

        $ctx = [
            'fontName' => $fontName,
            'fontHalfPt' => $fontHalfPt,
            'judulHalfPt' => $judulHalfPt,
            'lineSpacing' => $lineSpacing,
            'contentWTw' => $contentWTw,
        ];

        $bodyXml = '';
        $jenisDef = $this->detailJenis($jenis);
        $pakaiKop = array_key_exists('pakai_kop', $konten)
            ? (bool) $konten['pakai_kop']
            : ($jenisDef && array_key_exists('pakai_kop', $jenisDef) ? (bool) $jenisDef['pakai_kop'] : true);

        // 1. KOP SURAT LENGKAP (LOGO KIRI + TEKS INSTANSI + LOGO KANAN + GARIS KOP PRESISI)
        if ($pakaiKop && ! empty($hf['tampilkan_kop'])) {
            $leftMeta = is_array($hf['logo_left_meta'] ?? null) ? $hf['logo_left_meta'] : [];
            $rightMeta = is_array($hf['logo_right_meta'] ?? null) ? $hf['logo_right_meta'] : [];

            $logoLeftUri = (string) ($hf['logo_base64'] ?? '');
            if ($logoLeftUri !== '' && is_array($leftMeta['crop'] ?? null)) {
                $logoLeftUri = $wsService->pangkasGambarDataUri($logoLeftUri, $leftMeta['crop']);
            }
            $logoRightUri = (string) ($hf['logo_kanan_base64'] ?? '');
            if ($logoRightUri !== '' && is_array($rightMeta['crop'] ?? null)) {
                $logoRightUri = $wsService->pangkasGambarDataUri($logoRightUri, $rightMeta['crop']);
            }

            $logoL = $logoLeftUri !== '' ? $this->tambahMediaDocx($logoLeftUri, $media) : null;
            $logoR = $logoRightUri !== '' ? $this->tambahMediaDocx($logoRightUri, $media) : null;

            $logoLWcm = ! empty($leftMeta['w']) ? max(0.5, min(5.5, (float) $leftMeta['w'])) : max(0.8, min(4.5, ((float) ($hf['logo_width'] ?? 58)) / 37.795));
            $logoLHcm = ! empty($leftMeta['h']) ? max(0.5, min(5.5, (float) $leftMeta['h'])) : 0.0;
            $logoRWcm = ! empty($rightMeta['w']) ? max(0.5, min(5.5, (float) $rightMeta['w'])) : max(0.8, min(4.5, ((float) ($hf['logo_kanan_width'] ?? 58)) / 37.795));
            $logoRHcm = ! empty($rightMeta['h']) ? max(0.5, min(5.5, (float) $rightMeta['h'])) : 0.0;

            $textCellXml = '';
            $barisInstansi = is_array($hf['baris_instansi'] ?? null) ? $hf['baris_instansi'] : [];
            if ($barisInstansi !== []) {
                foreach ($barisInstansi as $bi) {
                    $teks = trim((string) ($bi['teks'] ?? ''));
                    if ($teks === '') {
                        continue;
                    }
                    $bFont = trim((string) ($bi['font'] ?? $fontName)) ?: $fontName;
                    $sz = max(12, min(80, (int) round(((float) ($bi['ukuran'] ?? 12)) * 2)));
                    $bColor = $hexColor($bi['warna'] ?? '#000000');
                    $bBold = (! array_key_exists('bold', $bi) || ! empty($bi['bold'])) ? '<w:b/>' : '';
                    $bItal = ! empty($bi['italic']) ? '<w:i/>' : '';
                    $bUnd = ! empty($bi['underline']) ? '<w:u w:val="single"/>' : '';
                    $scaleVal = max(50, min(200, (int) round((float) ($bi['scale'] ?? 100))));
                    $bScale = $scaleVal !== 100 ? '<w:w w:val="'.$scaleVal.'"/>' : '';
                    $spMode = strtolower((string) ($bi['spacing_mode'] ?? 'normal'));
                    $spBy = max(0.0, min(30.0, (float) ($bi['spacing_by'] ?? 0)));
                    $bSpacing = '';
                    if ($spMode === 'expanded' && $spBy > 0) {
                        $bSpacing = '<w:spacing w:val="'.((int) round($spBy * 20)).'"/>';
                    } elseif ($spMode === 'condensed' && $spBy > 0) {
                        $bSpacing = '<w:spacing w:val="'.(-((int) round($spBy * 20))).'"/>';
                    }
                    $posMode = strtolower((string) ($bi['position_mode'] ?? 'normal'));
                    $posBy = max(0.0, min(20.0, (float) ($bi['position_by'] ?? 0)));
                    $bPos = '';
                    if ($posMode === 'raised' && $posBy > 0) {
                        $bPos = '<w:position w:val="'.((int) round($posBy * 2)).'"/>';
                    } elseif ($posMode === 'lowered' && $posBy > 0) {
                        $bPos = '<w:position w:val="'.(-((int) round($posBy * 2))).'"/>';
                    }
                    $lsPt = round(max(0.0, min(72.0, (float) ($bi['line_spacing_pt'] ?? 0))), 1);
                    $lsMult = round(max(0.0, min(4.0, (float) ($bi['line_spacing_mult'] ?? 0))), 2);
                    $lsMode = strtolower((string) ($bi['line_spacing_mode'] ?? ($lsMult >= 0.8 ? 'multiple' : ($lsPt >= 6.0 ? 'exact' : 'auto'))));
                    $spBeforeTw = (int) round(max(0.0, min(36.0, (float) ($bi['space_before_pt'] ?? 0))) * 20);
                    $spAfterPt = max(0.0, min(36.0, (float) ($bi['space_after_pt'] ?? 0)));
                    $spAfterTw = $spAfterPt > 0 ? (int) round($spAfterPt * 20) : ($lsMode === 'auto' ? 15 : 0);
                    if ($lsMode === 'multiple' && $lsMult >= 0.8) {
                        $pSpacingXml = '<w:spacing w:before="'.$spBeforeTw.'" w:after="'.$spAfterTw.'" w:line="'.((int) round($lsMult * 240)).'" w:lineRule="auto"/>';
                    } elseif ($lsMode === 'exact' && $lsPt >= 6.0) {
                        $pSpacingXml = '<w:spacing w:before="'.$spBeforeTw.'" w:after="'.$spAfterTw.'" w:line="'.((int) round($lsPt * 20)).'" w:lineRule="exact"/>';
                    } elseif ($lsMode === 'at_least' && $lsPt >= 6.0) {
                        $pSpacingXml = '<w:spacing w:before="'.$spBeforeTw.'" w:after="'.$spAfterTw.'" w:line="'.((int) round($lsPt * 20)).'" w:lineRule="atLeast"/>';
                    } else {
                        $pSpacingXml = '<w:spacing w:before="'.$spBeforeTw.'" w:after="'.$spAfterTw.'" w:line="252" w:lineRule="auto"/>';
                    }
                    $textCellXml .= '<w:p><w:pPr><w:jc w:val="center"/>'.$pSpacingXml.'</w:pPr>'
                        .'<w:r><w:rPr><w:rFonts w:ascii="'.$esc($bFont).'" w:hAnsi="'.$esc($bFont).'"/>'.$bBold.$bItal.'<w:color w:val="'.$bColor.'"/>'.$bSpacing.$bScale.$bPos.'<w:sz w:val="'.$sz.'"/>'.$bUnd.'</w:rPr>'
                        .'<w:t xml:space="preserve">'.$esc($teks).'</w:t></w:r></w:p>';
                }
            } else {
                $barisKop = array_values(array_filter([
                    trim((string) ($hf['baris1'] ?? '')),
                    trim((string) ($hf['baris2'] ?? '')),
                    trim((string) ($hf['baris3'] ?? '')),
                ]));
                foreach ($barisKop as $idx => $b) {
                    $sz = $idx === 0 ? 28 : ($idx === 1 ? 24 : 22);
                    $textCellXml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="0" w:after="15" w:line="240" w:lineRule="auto"/></w:pPr>'
                        .'<w:r><w:rPr><w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'"/><w:b/><w:sz w:val="'.$sz.'"/></w:rPr>'
                        .'<w:t xml:space="preserve">'.$esc($b).'</w:t></w:r></w:p>';
                }
            }
            if (empty($hf['baris_terpadu'])) {
                $existingRowsLower = array_map(static fn ($r): string => mb_strtolower(trim((string) ($r['teks'] ?? ''))), $barisInstansi);
                foreach ([trim((string) ($hf['alamat'] ?? '')), trim((string) ($hf['kontak'] ?? ''))] as $subBaris) {
                    if ($subBaris !== '' && ! in_array(mb_strtolower($subBaris), $existingRowsLower, true)) {
                        $textCellXml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="10" w:after="10" w:line="220" w:lineRule="auto"/></w:pPr>'
                            .'<w:r><w:rPr><w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'"/><w:color w:val="333333"/><w:sz w:val="17"/></w:rPr>'
                            .'<w:t xml:space="preserve">'.$esc($subBaris).'</w:t></w:r></w:p>';
                    }
                }
            }
            if ($textCellXml === '') {
                $textCellXml = '<w:p/>';
            }

            $logoLTw = $logoL ? max(900, min(3200, (int) round($logoLWcm * 566.93) + 180)) : 0;
            $logoRTw = $logoR ? max(900, min(3200, (int) round($logoRWcm * 566.93) + 180)) : 0;
            $symLogoTw = max($logoLTw, $logoRTw);
            $textWTw = $symLogoTw > 0 ? max(3500, $contentWTw - ($symLogoTw * 2)) : $contentWTw;

            $kopGrid = '';
            $kopCells = '';
            if ($symLogoTw > 0) {
                $kopGrid .= '<w:gridCol w:w="'.$symLogoTw.'"/>';
                if ($logoL) {
                    [$cx, $cy] = $this->hitungEmuGambar($logoL['pxW'], $logoL['pxH'], $logoLWcm, $logoLHcm);
                    $draw = $this->xmlGambarInline($logoL['rId'], $cx, $cy, 'Logo Kiri', $docPrId);
                    $kopCells .= '<w:tc><w:tcPr><w:tcW w:w="'.$symLogoTw.'" w:type="dxa"/><w:vAlign w:val="center"/>'
                        .'<w:tcMar><w:top w:w="0" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:left w:w="0" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tcMar></w:tcPr>'
                        .'<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="0" w:after="0"/></w:pPr><w:r>'.$draw.'</w:r></w:p></w:tc>';
                } else {
                    $kopCells .= '<w:tc><w:tcPr><w:tcW w:w="'.$symLogoTw.'" w:type="dxa"/></w:tcPr><w:p/></w:tc>';
                }
            }
            $kopGrid .= '<w:gridCol w:w="'.$textWTw.'"/>';
            $kopCells .= '<w:tc><w:tcPr><w:tcW w:w="'.$textWTw.'" w:type="dxa"/><w:vAlign w:val="center"/>'
                .'<w:tcMar><w:top w:w="0" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:left w:w="40" w:type="dxa"/><w:right w:w="40" w:type="dxa"/></w:tcMar></w:tcPr>'
                .$textCellXml.'</w:tc>';
            if ($symLogoTw > 0) {
                $kopGrid .= '<w:gridCol w:w="'.$symLogoTw.'"/>';
                if ($logoR) {
                    [$cx, $cy] = $this->hitungEmuGambar($logoR['pxW'], $logoR['pxH'], $logoRWcm, $logoRHcm);
                    $draw = $this->xmlGambarInline($logoR['rId'], $cx, $cy, 'Logo Kanan', $docPrId);
                    $kopCells .= '<w:tc><w:tcPr><w:tcW w:w="'.$symLogoTw.'" w:type="dxa"/><w:vAlign w:val="center"/>'
                        .'<w:tcMar><w:top w:w="0" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:left w:w="80" w:type="dxa"/><w:right w:w="0" w:type="dxa"/></w:tcMar></w:tcPr>'
                        .'<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="0" w:after="0"/></w:pPr><w:r>'.$draw.'</w:r></w:p></w:tc>';
                } else {
                    $kopCells .= '<w:tc><w:tcPr><w:tcW w:w="'.$symLogoTw.'" w:type="dxa"/></w:tcPr><w:p/></w:tc>';
                }
            }

            $noBdr = '<w:tblBorders><w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/></w:tblBorders>';
            $bodyXml .= '<w:tbl><w:tblPr><w:tblW w:w="'.$contentWTw.'" w:type="dxa"/><w:tblLayout w:type="fixed"/>'.$noBdr.'</w:tblPr>'
                .'<w:tblGrid>'.$kopGrid.'</w:tblGrid><w:tr>'.$kopCells.'</w:tr></w:tbl>';

            // Garis pembatas kop sesuai gaya, warna, posisi kiri & panjang garis
            $gaya = (string) ($hf['garis_gaya'] ?? 'tebal_tipis');
            if ($gaya !== 'tanpa') {
                $bdrVal = match ($gaya) {
                    'ganda' => 'double',
                    'tunggal' => 'single',
                    default => 'thickThinSmallGap',
                };
                $gColor = $hexColor($hf['garis_warna'] ?? '#000000');
                $gSz = max(6, min(36, ((int) ($hf['garis_atas_px'] ?? 3)) * 6));
                $kiriPx = max(0, min(450, (int) ($hf['garis_kiri_px'] ?? 0)));
                $lebarPct = max(10, min(100, (int) ($hf['garis_lebar_pct'] ?? 100)));
                $indLeft = (int) round($kiriPx * 15);
                $lineW = (int) round($contentWTw * ($lebarPct / 100));
                $indRight = max(0, $contentWTw - $indLeft - $lineW);
                $indXml = ($indLeft > 0 || $indRight > 0) ? '<w:ind w:left="'.$indLeft.'" w:right="'.$indRight.'"/>' : '';
                $bodyXml .= '<w:p><w:pPr>'.$indXml
                    .'<w:pBdr><w:bottom w:val="'.$bdrVal.'" w:sz="'.$gSz.'" w:space="1" w:color="'.$gColor.'"/></w:pBdr>'
                    .'<w:spacing w:before="40" w:after="40" w:line="40" w:lineRule="exact"/></w:pPr></w:p>';
            }
        }

        // 2. LAFAZ BISMILLAH (GAMBAR KALIGRAFI TERPANGKAS RAPAT ATAU TEKS ARAB RTL)
        $bismShow = array_key_exists('bismillah_show', $hf)
            ? (bool) $hf['bismillah_show']
            : ! empty($hf['tampilkan_bismillah']);
        if ($bismShow) {
            $bismUri = (string) ($hf['bismillah_base64'] ?? '');
            if ($bismUri !== '') {
                $bismUri = $wsService->pangkasTransparanVertikal($bismUri);
            }
            $bismMedia = $bismUri !== '' ? $this->tambahMediaDocx($bismUri, $media) : null;
            if ($bismMedia) {
                $bismWcm = ! empty($hf['bismillah_width_cm'])
                    ? max(1.5, min(14.0, (float) $hf['bismillah_width_cm']))
                    : max(1.5, min(12.0, ((float) ($hf['bismillah_width'] ?? 200)) / 37.795));
                [$cx, $cy] = $this->hitungEmuGambar($bismMedia['pxW'], $bismMedia['pxH'], $bismWcm, 0.0);
                $draw = $this->xmlGambarInline($bismMedia['rId'], $cx, $cy, 'Bismillah', $docPrId);
                $bodyXml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="30" w:after="20" w:line="240" w:lineRule="auto"/></w:pPr><w:r>'.$draw.'</w:r></w:p>';
            } else {
                $bismSz = max(20, min(64, (int) round(((float) ($hf['bismillah_size_pt'] ?? 22)) * 1.4)));
                $bodyXml .= '<w:p><w:pPr><w:bidi/><w:jc w:val="center"/><w:spacing w:before="30" w:after="20" w:line="240" w:lineRule="auto"/></w:pPr>'
                    .'<w:r><w:rPr><w:rFonts w:ascii="Traditional Arabic" w:hAnsi="Traditional Arabic" w:cs="Traditional Arabic"/><w:rtl/><w:sz w:val="'.$bismSz.'"/><w:szCs w:val="'.$bismSz.'"/></w:rPr>'
                    .'<w:t>بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ</w:t></w:r></w:p>';
            }
        }

        // 3. ISI DOKUMEN + PENUTUP + TANGGAL HIJRIAH/MASEHI + TTD + STEMPEL
        $bodyXml .= $this->htmlKeWordXml((string) ($konten['body_html'] ?? ''), $ctx, $media, $docPrId, $contentWTw);

        // 4. LAMPIRAN (JIKA ADA)
        $lampHtml = trim((string) ($konten['lampiran_html'] ?? ''));
        if ($lampHtml !== '') {
            $bodyXml .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
            $bodyXml .= $this->htmlKeWordXml($lampHtml, $ctx, $media, $docPrId, $contentWTw);
        }

        if ($bodyXml === '') {
            $bodyXml = '<w:p/>';
        }

        $orientAttr = $isLandscape ? ' w:orient="landscape"' : '';
        $sectPr = '<w:sectPr>'
            .'<w:pgSz w:w="'.$wTw.'" w:h="'.$hTw.'"'.$orientAttr.'/>'
            .'<w:pgMar w:top="'.$mTop.'" w:right="'.$mRight.'" w:bottom="'.$mBottom.'" w:left="'.$mLeft.'" w:header="720" w:footer="720" w:gutter="0"/>'
            .'</w:sectPr>';

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
            .' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
            .' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
            .' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<w:body>'.$bodyXml.$sectPr.'</w:body></w:document>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:docDefaults><w:rPrDefault><w:rPr>'
            .'<w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'" w:cs="'.$esc($fontName).'"/>'
            .'<w:sz w:val="'.$fontHalfPt.'"/><w:szCs w:val="'.$fontHalfPt.'"/>'
            .'</w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after="80" w:line="'.$lineSpacing.'" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            .'</w:styles>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Default Extension="jpg" ContentType="image/jpeg"/>'
            .'<Default Extension="jpeg" ContentType="image/jpeg"/>'
            .'<Default Extension="gif" ContentType="image/gif"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            .'</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';

        $extraRels = '';
        foreach ($media as $m) {
            $extraRels .= '<Relationship Id="'.$m['rId'].'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/'.$m['filename'].'"/>';
        }
        $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .$extraRels
            .'</Relationships>';

        $tmpPath = tempnam(sys_get_temp_dir(), 'ws_docx_');
        $zip = new ZipArchive;
        $zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('word/_rels/document.xml.rels', $docRels);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->addFromString('word/styles.xml', $stylesXml);
        foreach ($media as $m) {
            $zip->addFromString('word/media/'.$m['filename'], $m['bytes']);
        }
        $zip->close();

        $bytes = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return $bytes;
    }

    /**
     * Daftarkan gambar (data URI atau /workspace/aset/{id}) ke paket media Word (.docx).
     *
     * @param  array<int, array{rId: string, filename: string, bytes: string, pxW: int, pxH: int}>  $media
     * @return ?array{rId: string, filename: string, bytes: string, pxW: int, pxH: int}
     */
    private function tambahMediaDocx(?string $src, array &$media): ?array
    {
        $src = trim((string) $src);
        if ($src === '') {
            return null;
        }

        $raw = null;
        $ext = 'png';

        if (preg_match('/^data:image\/([a-z0-9+.\-]+);base64,(.+)$/i', $src, $m) === 1) {
            $decoded = base64_decode($m[2], true);
            if ($decoded !== false && $decoded !== '') {
                $raw = $decoded;
                $mimeSub = strtolower($m[1]);
                $ext = match ($mimeSub) {
                    'jpeg', 'jpg' => 'jpg',
                    'gif' => 'gif',
                    'webp' => 'webp',
                    default => 'png',
                };
            }
        } elseif (preg_match('#^/workspace/aset/(\d+)(\?trim=1)?$#', $src, $m) === 1) {
            $berkas = Berkas::find((int) $m[1]);
            if ($berkas && Storage::disk($berkas->disk)->exists($berkas->path)) {
                if (! empty($m[2])) {
                    $raw = app(WorkspaceService::class)->gambarTrimmedBytes($berkas);
                    $ext = 'png';
                } else {
                    $raw = (string) Storage::disk($berkas->disk)->get($berkas->path);
                    $mime = strtolower((string) $berkas->mime);
                    $ext = str_contains($mime, 'jpeg') || str_contains($mime, 'jpg')
                        ? 'jpg'
                        : (str_contains($mime, 'webp') ? 'webp' : (str_contains($mime, 'gif') ? 'gif' : 'png'));
                }
            }
        }

        if ($raw === null || strlen($raw) < 32) {
            return null;
        }

        // Konversi WebP ke PNG agar 100% kompatibel di semua versi Microsoft Word
        if ($ext === 'webp' && function_exists('imagecreatefromstring')) {
            $im = @imagecreatefromstring($raw);
            if ($im !== false) {
                imagealphablending($im, false);
                imagesavealpha($im, true);
                ob_start();
                imagepng($im);
                $pngData = ob_get_clean();
                imagedestroy($im);
                if (is_string($pngData) && $pngData !== '') {
                    $raw = $pngData;
                    $ext = 'png';
                }
            }
        }

        $info = @getimagesizefromstring($raw);
        $pxW = is_array($info) && ! empty($info[0]) ? (int) $info[0] : 200;
        $pxH = is_array($info) && ! empty($info[1]) ? (int) $info[1] : 200;

        $idx = count($media) + 1;
        $rId = 'rId'.($idx + 1); // rId1 dipakai styles.xml
        $item = [
            'rId' => $rId,
            'filename' => "image{$idx}.{$ext}",
            'bytes' => $raw,
            'pxW' => max(1, $pxW),
            'pxH' => max(1, $pxH),
        ];
        $media[] = $item;

        return $item;
    }

    /**
     * Hitung ukuran EMU gambar (1 cm = 360000 EMU) menjaga rasio aspek alami agar tidak gepeng.
     *
     * @return array{0: int, 1: int}
     */
    private function hitungEmuGambar(int $pxW, int $pxH, float $wCm, float $hCm = 0.0): array
    {
        $ratio = $pxH > 0 ? ($pxW / $pxH) : 1.0;
        $w = max(0.3, $wCm);
        $h = $hCm > 0.0 ? max(0.3, $hCm) : ($w / max(0.05, $ratio));

        return [(int) round($w * 360000), (int) round($h * 360000)];
    }

    private function xmlGambarInline(string $rId, int $cx, int $cy, string $name, int &$docPrId): string
    {
        $id = $docPrId++;
        $escName = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
            .'<wp:extent cx="'.$cx.'" cy="'.$cy.'"/>'
            .'<wp:effectExtent l="0" t="0" r="0" b="0"/>'
            .'<wp:docPr id="'.$id.'" name="'.$escName.'"/>'
            .'<wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic><pic:nvPicPr><pic:cNvPr id="'.$id.'" name="'.$escName.'"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="'.$rId.'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic>'
            .'</a:graphicData></a:graphic></wp:inline></w:drawing>';
    }

    private function xmlGambarAnchor(string $rId, int $cx, int $cy, int $offX, int $offY, bool $behindDoc, string $name, int &$docPrId): string
    {
        $id = $docPrId++;
        $escName = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $relH = $behindDoc ? (251658240 + $id) : (251659264 + $id);
        $behind = $behindDoc ? '1' : '0';

        return '<w:drawing><wp:anchor distT="0" distB="0" distL="0" distR="0" simplePos="0" relativeHeight="'.$relH.'" behindDoc="'.$behind.'" locked="0" layoutInCell="1" allowOverlap="1">'
            .'<wp:simplePos x="0" y="0"/>'
            .'<wp:positionH relativeFrom="column"><wp:posOffset>'.$offX.'</wp:posOffset></wp:positionH>'
            .'<wp:positionV relativeFrom="paragraph"><wp:posOffset>'.$offY.'</wp:posOffset></wp:positionV>'
            .'<wp:extent cx="'.$cx.'" cy="'.$cy.'"/>'
            .'<wp:effectExtent l="0" t="0" r="0" b="0"/>'
            .'<wp:wrapNone/>'
            .'<wp:docPr id="'.$id.'" name="'.$escName.'"/>'
            .'<wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic><pic:nvPicPr><pic:cNvPr id="'.$id.'" name="'.$escName.'"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="'.$rId.'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic>'
            .'</a:graphicData></a:graphic></wp:anchor></w:drawing>';
    }

    private function parseCssCm(string $style, string $prop, float $default): float
    {
        if (preg_match('/(?:^|;)\s*'.preg_quote($prop, '/').'\s*:\s*([\-+]?\d+(?:\.\d+)?)\s*(cm|mm|px|pt)?/i', $style, $m) === 1) {
            $v = (float) $m[1];
            $u = strtolower($m[2] ?? 'cm');

            return match ($u) {
                'mm' => $v / 10.0,
                'px' => $v / 37.795,
                'pt' => $v * 0.03528,
                default => $v,
            };
        }

        return $default;
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<int, array<string, mixed>>  $media
     */
    private function htmlKeWordXml(string $html, array $ctx, array &$media, int &$docPrId, int $availWTw): string
    {
        if (trim($html) === '') {
            return '';
        }
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"?><div id="root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementsByTagName('div')->item(0);
        if (! $root) {
            return '';
        }

        return $this->konversiBlokKeWordXml($root, $ctx, $media, $docPrId, $availWTw);
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<int, array<string, mixed>>  $media
     */
    private function konversiBlokKeWordXml(DOMNode $parent, array $ctx, array &$media, int &$docPrId, int $availWTw): string
    {
        $fontName = (string) $ctx['fontName'];
        $fontHalfPt = (int) $ctx['fontHalfPt'];
        $judulHalfPt = (int) ($ctx['judulHalfPt'] ?? ($fontHalfPt + 4));
        $lineSpacing = (int) $ctx['lineSpacing'];
        $out = '';

        foreach ($parent->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $t = trim($child->nodeValue ?? '');
                if ($t !== '') {
                    $out .= $this->buatParagrafWord($t, 'left', false, false, false, $fontName, $fontHalfPt, $lineSpacing, (int) ($ctx['indentTw'] ?? 0));
                }
                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            $style = strtolower($child->getAttribute('style'));
            $cls = ' '.strtolower($child->getAttribute('class')).' ';
            $parentCls = $parent instanceof DOMElement ? ' '.strtolower($parent->getAttribute('class')).' ' : ' ';

            $align = 'left';
            if (str_contains($style, 'text-align: center') || str_contains($style, 'text-align:center')
                || str_contains($cls, ' f-center ') || str_contains($cls, ' l-no ') || str_contains($cls, ' l-tentang-k ')
                || str_contains($cls, ' f-caption ') || str_contains($parentCls, ' l-title ') || str_contains($parentCls, ' l-tentang ')) {
                $align = 'center';
            } elseif (str_contains($style, 'text-align: right') || str_contains($style, 'text-align:right') || str_contains($cls, ' f-right ')) {
                $align = 'right';
            } elseif (str_contains($style, 'text-align: justify') || str_contains($style, 'text-align:justify') || str_contains($cls, ' f-justify ') || str_contains($cls, ' f-p ')) {
                $align = 'both';
            }

            if ($tag === 'table') {
                $out .= $this->tabelKeWordXml($child, $ctx, $media, $docPrId, $availWTw);
            } elseif ($tag === 'div' && str_contains($cls, ' l-sign-gap ')) {
                $gapCm = max(0.8, min(5.0, $this->parseCssCm($style, 'height', 2.2)));
                $gapTw = (int) round($gapCm * 566.93);
                $drawRuns = '';
                foreach ($child->getElementsByTagName('img') as $imgEl) {
                    $imgSrc = $imgEl->getAttribute('src');
                    $imgCls = ' '.strtolower($imgEl->getAttribute('class')).' ';
                    $imgStyle = strtolower($imgEl->getAttribute('style'));
                    $mItem = $this->tambahMediaDocx($imgSrc, $media);
                    if (! $mItem) {
                        continue;
                    }
                    $imgAlt = strtolower($imgEl->getAttribute('alt'));
                    $isStamp = str_contains($imgCls, ' l-mark-stamp ') || str_contains($imgCls, 'stempel') || str_contains($imgAlt, 'stempel');
                    $wCm = max(0.8, min(7.0, $this->parseCssCm($imgStyle, 'width', $isStamp ? 2.8 : 3.4)));
                    $xCm = $this->parseCssCm($imgStyle, 'left', $isStamp ? -1.1 : 0.2);
                    $yCm = $this->parseCssCm($imgStyle, 'top', $isStamp ? -0.15 : 0.0);
                    [$cx, $cy] = $this->hitungEmuGambar($mItem['pxW'], $mItem['pxH'], $wCm, 0.0);
                    $drawRuns .= '<w:r>'.$this->xmlGambarAnchor(
                        $mItem['rId'],
                        $cx,
                        $cy,
                        (int) round($xCm * 360000),
                        (int) round($yCm * 360000),
                        $isStamp,
                        $isStamp ? 'Stempel' : 'Tanda Tangan',
                        $docPrId
                    ).'</w:r>';
                }
                $out .= '<w:p><w:pPr><w:spacing w:before="0" w:after="'.$gapTw.'" w:line="240" w:lineRule="auto"/></w:pPr>'.$drawRuns.'</w:p>';
            } elseif ($tag === 'div' && str_contains($cls, ' f-figure ')) {
                $figXCm = $this->parseCssCm($style, 'left', 0.0);
                $figYCm = $this->parseCssCm($style, 'top', 0.0);
                $beforeTw = max(0, 60 + (int) round($figYCm * 566.93));
                $lastWCm = 10.0;
                foreach ($child->getElementsByTagName('img') as $imgEl) {
                    $mItem = $this->tambahMediaDocx($imgEl->getAttribute('src'), $media);
                    if ($mItem) {
                        $maxWcm = min(17.0, $availWTw / 566.93);
                        $imgStyle = (string) $imgEl->getAttribute('style');
                        $explicitW = $this->parseCssCm($imgStyle, 'width', 0.0);
                        $wCm = $explicitW > 0.5
                            ? min($maxWcm, max(2.0, $explicitW))
                            : min(min(14.0, $maxWcm * 0.85), max(2.0, $mItem['pxW'] / 37.795));
                        $lastWCm = $wCm;
                        [$cx, $cy] = $this->hitungEmuGambar($mItem['pxW'], $mItem['pxH'], $wCm, 0.0);
                        if (abs($figXCm) >= 0.05) {
                            $wTw = (int) round($wCm * 566.93);
                            $indLeft = max(0, (int) round((($availWTw - $wTw) / 2) + ($figXCm * 566.93)));
                            $pPr = '<w:jc w:val="left"/><w:ind w:left="'.$indLeft.'"/><w:spacing w:before="'.$beforeTw.'" w:after="40"/>';
                        } else {
                            $pPr = '<w:jc w:val="center"/><w:spacing w:before="'.$beforeTw.'" w:after="40"/>';
                        }
                        $out .= '<w:p><w:pPr>'.$pPr.'</w:pPr><w:r>'
                            .$this->xmlGambarInline($mItem['rId'], $cx, $cy, 'Gambar', $docPrId).'</w:r></w:p>';
                    }
                }
                foreach ($child->getElementsByTagName('p') as $capP) {
                    $capRuns = $this->inlineKeWordRuns($capP, $fontName, max(16, $fontHalfPt - 4), ['bold' => false, 'italic' => true, 'underline' => false]);
                    if (abs($figXCm) >= 0.05) {
                        $wTw = (int) round($lastWCm * 566.93);
                        $indLeft = max(0, (int) round((($availWTw - $wTw) / 2) + ($figXCm * 566.93)));
                        $capPr = '<w:jc w:val="left"/><w:ind w:left="'.$indLeft.'"/><w:spacing w:before="0" w:after="80"/>';
                    } else {
                        $capPr = '<w:jc w:val="center"/><w:spacing w:before="0" w:after="80"/>';
                    }
                    $out .= '<w:p><w:pPr>'.$capPr.'</w:pPr>'.$capRuns.'</w:p>';
                }
            } elseif ($tag === 'div' && str_contains($cls, ' l-sep ')) {
                $out .= '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="12" w:space="1" w:color="000000"/></w:pBdr><w:spacing w:before="40" w:after="80" w:line="40" w:lineRule="exact"/></w:pPr></w:p>';
            } elseif ($tag === 'img') {
                $mItem = $this->tambahMediaDocx($child->getAttribute('src'), $media);
                if ($mItem) {
                    $maxWcm = min(14.0, ($availWTw / 566.93) * 0.85);
                    $wCm = min($maxWcm, max(1.5, $this->parseCssCm($style, 'width', $mItem['pxW'] / 37.795)));
                    [$cx, $cy] = $this->hitungEmuGambar($mItem['pxW'], $mItem['pxH'], $wCm, 0.0);
                    $out .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="40" w:after="60"/></w:pPr><w:r>'
                        .$this->xmlGambarInline($mItem['rId'], $cx, $cy, 'Gambar', $docPrId).'</w:r></w:p>';
                }
            } elseif (in_array($tag, ['ol', 'ul'], true)) {
                $idx = 1;
                foreach ($child->childNodes as $li) {
                    if ($li instanceof DOMElement && strtolower($li->tagName) === 'li') {
                        $prefix = $tag === 'ol' ? "{$idx}. " : '• ';
                        $teks = trim(preg_replace('/\s+/', ' ', $li->textContent ?? '') ?? '');
                        $out .= $this->buatParagrafWord($prefix.$teks, $align, false, false, false, $fontName, $fontHalfPt, $lineSpacing, 360);
                        $idx++;
                    }
                }
            } elseif ($tag === 'hr') {
                $out .= '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="8" w:space="1" w:color="000000"/></w:pBdr></w:pPr></w:p>';
            } elseif ($tag === 'div' && (str_contains($cls, ' ws-pagebreak ') || str_contains($cls, ' page-break '))) {
                $out .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
            } elseif (in_array($tag, ['p', 'h1', 'h2', 'h3', 'h4', 'blockquote'], true)) {
                $isTitle = str_contains($parentCls, ' l-title ');
                $isSkTitle = str_contains($parentCls, ' l-title-sk ');
                $isAuth = str_contains($cls, ' l-auth ');
                $isSalam = str_contains($parentCls, ' l-salam ');
                $isH2 = str_contains($cls, ' f-h2 ') || in_array($tag, ['h1', 'h2', 'h3', 'h4'], true);
                $isTentang = str_contains($cls, ' l-tentang-k ') || str_contains($parentCls, ' l-tentang ');
                $szUse = $isTitle ? $judulHalfPt : $fontHalfPt;
                if ($isAuth && preg_match('/font-size\s*:\s*([0-9]+(?:\.[0-9]+)?)\s*pt/i', $style, $mSz) === 1) {
                    $szUse = max(12, min(80, (int) round(((float) $mSz[1]) * 2)));
                }
                $authNormalWeight = $isAuth && preg_match('/font-weight\s*:\s*normal/i', $style) === 1;

                $runs = $this->inlineKeWordRuns($child, $fontName, $szUse, [
                    'bold' => $isTitle || ($isAuth && ! $authNormalWeight) || $isSalam || $isH2 || $isTentang || str_contains($style, 'font-weight: bold') || str_contains($style, 'font-weight:bold') || str_contains($style, '700'),
                    'italic' => $isSalam || str_contains($style, 'font-style: italic') || str_contains($style, 'font-style:italic'),
                    'underline' => ($isTitle && ! $isSkTitle) || str_contains($style, 'underline'),
                ]);
                $baseIndTw = (int) ($ctx['indentTw'] ?? 0);
                $effIndTw = $tag === 'blockquote' ? max(540, $baseIndTw) : $baseIndTw;
                $indentXml = $effIndTw > 0 ? '<w:ind w:left="'.$effIndTw.'"/>' : '';
                $beforeTw = $isH2 ? 120 : ($isTitle ? 20 : 0);
                $afterTw = ($isTitle || $isAuth || $isTentang) ? 20 : (str_contains($cls, ' l-no ') ? 140 : 80);
                $lsUse = ($isTitle || $isAuth) ? 240 : $lineSpacing;
                $lsRule = 'auto';
                if ($isAuth) {
                    if (preg_match('/margin-top\s*:\s*([0-9]+(?:\.[0-9]+)?)\s*pt/i', $style, $mMt) === 1) {
                        $beforeTw = (int) round(max(0.0, min(36.0, (float) $mMt[1])) * 20);
                    }
                    if (preg_match('/margin-bottom\s*:\s*([0-9]+(?:\.[0-9]+)?)\s*pt/i', $style, $mMb) === 1) {
                        $afterTw = (int) round(max(0.0, min(36.0, (float) $mMb[1])) * 20);
                    }
                    if (preg_match('/line-height\s*:\s*([0-9]+(?:\.[0-9]+)?)\s*pt/i', $style, $mLhPt) === 1) {
                        $lsUse = (int) round(max(6.0, min(72.0, (float) $mLhPt[1])) * 20);
                        $lsRule = 'exact';
                    } elseif (preg_match('/line-height\s*:\s*([0-9]+(?:\.[0-9]+)?)\s*(?:;|$)/i', $style, $mLhMult) === 1) {
                        $lsUse = (int) round(max(0.8, min(4.0, (float) $mLhMult[1])) * 240);
                        $lsRule = 'auto';
                    }
                }
                $out .= '<w:p><w:pPr><w:jc w:val="'.$align.'"/>'.$indentXml.'<w:spacing w:before="'.$beforeTw.'" w:after="'.$afterTw.'" w:line="'.$lsUse.'" w:lineRule="'.$lsRule.'"/></w:pPr>'.$runs.'</w:p>';
            } elseif ($tag === 'div') {
                $padLeftCm = $this->parseCssCm($style, 'padding-left', 0.0);
                $marLeftCm = $this->parseCssCm($style, 'margin-left', 0.0);
                $extraIndTw = (int) round(max($padLeftCm, $marLeftCm) * 566.93);
                $subCtx = $ctx;
                $subCtx['indentTw'] = (int) ($ctx['indentTw'] ?? 0) + $extraIndTw;

                $hasBlockChild = false;
                foreach ($child->childNodes as $subCh) {
                    if ($subCh instanceof DOMElement && in_array(strtolower($subCh->tagName), ['table', 'p', 'div', 'ul', 'ol', 'blockquote', 'hr', 'h1', 'h2', 'h3', 'h4'], true)) {
                        $hasBlockChild = true;
                        break;
                    }
                }
                if ($hasBlockChild) {
                    $out .= $this->konversiBlokKeWordXml($child, $subCtx, $media, $docPrId, $availWTw);
                } else {
                    $runs = $this->inlineKeWordRuns($child, $fontName, $fontHalfPt, [
                        'bold' => str_contains($style, 'bold') || str_contains($style, '700'),
                        'italic' => str_contains($style, 'italic'),
                        'underline' => str_contains($style, 'underline'),
                    ]);
                    $indXml = $subCtx['indentTw'] > 0 ? '<w:ind w:left="'.$subCtx['indentTw'].'"/>' : '';
                    $out .= '<w:p><w:pPr><w:jc w:val="'.$align.'"/>'.$indXml.'<w:spacing w:before="0" w:after="20" w:line="240" w:lineRule="auto"/></w:pPr>'.$runs.'</w:p>';
                }
            } else {
                $out .= $this->konversiBlokKeWordXml($child, $ctx, $media, $docPrId, $availWTw);
            }
        }

        return $out;
    }

    /**
     * Ambil baris <tr> langsung milik sebuah <table> (tidak menembus tabel bersarang seperti .l-penetapan di dalam .l-close).
     *
     * @return array<int, DOMElement>
     */
    private function ambilBarisLangsungTabel(DOMElement $table): array
    {
        $trs = [];
        foreach ($table->childNodes as $ch) {
            if (! $ch instanceof DOMElement) {
                continue;
            }
            $t = strtolower($ch->tagName);
            if ($t === 'tr') {
                $trs[] = $ch;
            } elseif (in_array($t, ['thead', 'tbody', 'tfoot'], true)) {
                foreach ($ch->childNodes as $sub) {
                    if ($sub instanceof DOMElement && strtolower($sub->tagName) === 'tr') {
                        $trs[] = $sub;
                    }
                }
            }
        }

        return $trs;
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<int, array<string, mixed>>  $media
     */
    private function tabelKeWordXml(DOMElement $table, array $ctx, array &$media, int &$docPrId, int $availWTw): string
    {
        $fontName = (string) $ctx['fontName'];
        $fontHalfPt = (int) $ctx['fontHalfPt'];
        $lineSpacing = (int) $ctx['lineSpacing'];

        $kelas = ' '.strtolower($table->getAttribute('class')).' ';
        $isClose = str_contains($kelas, ' l-close ');
        $isPenetapan = str_contains($kelas, ' l-penetapan ');
        $isDetail = str_contains($kelas, ' f-detail ');
        $isMeta = str_contains($kelas, ' l-meta ');
        $isItems = str_contains($kelas, ' f-items ');
        $bordered = str_contains($kelas, ' ws-table ') || str_contains($kelas, ' f-table ');

        $bdrXml = $bordered
            ? '<w:tblBorders><w:top w:val="single" w:sz="4" w:color="444444"/><w:left w:val="single" w:sz="4" w:color="444444"/><w:bottom w:val="single" w:sz="4" w:color="444444"/><w:right w:val="single" w:sz="4" w:color="444444"/><w:insideH w:val="single" w:sz="4" w:color="444444"/><w:insideV w:val="single" w:sz="4" w:color="444444"/></w:tblBorders>'
            : '<w:tblBorders><w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/></w:tblBorders>';

        $trs = $this->ambilBarisLangsungTabel($table);
        if ($trs === []) {
            return '';
        }

        // Hitung jumlah kolom & lebar kolom proporsional sesuai jenis tabel
        $maxCols = 1;
        foreach ($trs as $tr) {
            $cnt = 0;
            foreach ($tr->childNodes as $c) {
                if ($c instanceof DOMElement && in_array(strtolower($c->tagName), ['td', 'th'], true)) {
                    $cnt += max(1, (int) ($c->getAttribute('colspan') ?: 1));
                }
            }
            $maxCols = max($maxCols, $cnt);
        }

        $colWidths = [];
        if ($isClose && $maxCols === 2) {
            $leftCm = 0.0;
            foreach ($table->childNodes as $ch) {
                if ($ch instanceof DOMElement && strtolower($ch->tagName) === 'colgroup') {
                    $firstCol = $ch->getElementsByTagName('col')->item(0);
                    if ($firstCol) {
                        $leftCm = $this->parseCssCm(strtolower($firstCol->getAttribute('style')), 'width', 0.0);
                    }
                }
            }
            if ($leftCm <= 0.0) {
                foreach ($trs as $trTmp) {
                    foreach ($trTmp->childNodes as $cTmp) {
                        if ($cTmp instanceof DOMElement && str_contains(' '.strtolower($cTmp->getAttribute('class')).' ', ' l-cl ')) {
                            $wTd = $this->parseCssCm(strtolower($cTmp->getAttribute('style')), 'width', 0.0);
                            if ($wTd > 0.0) {
                                $leftCm = $wTd;
                                break 2;
                            }
                        }
                    }
                }
            }
            if ($leftCm <= 0.0) {
                $leftCm = 9.8;
            }
            $minRightTw = min(1985, (int) round($availWTw * 0.22));
            $leftTw = max(2000, min($availWTw - $minRightTw, (int) round($leftCm * 566.93)));
            $colWidths = [$leftTw, max(1985, $availWTw - $leftTw)];
        } elseif ($isPenetapan) {
            // Hitung lebar kolom tetap proporsional (dxa) agar tanggal penetapan di Word tidak terpecah vertikal per huruf
            $maxLenPerCol = array_fill(0, $maxCols, 0);
            foreach ($trs as $trTmp) {
                $ci = 0;
                foreach ($trTmp->childNodes as $cTmp) {
                    if ($cTmp instanceof DOMElement && in_array(strtolower($cTmp->tagName), ['td', 'th'], true)) {
                        $txtLen = mb_strlen(trim(preg_replace('/\s+/', ' ', (string) $cTmp->textContent) ?? ''));
                        $maxLenPerCol[$ci] = max($maxLenPerCol[$ci] ?? 0, $txtLen);
                        $ci += max(1, (int) ($cTmp->getAttribute('colspan') ?: 1));
                    }
                }
            }
            if ($maxCols === 3) {
                // Contoh: [Kab. Bekasi,] [21 Desember] [2026 M]
                $w1 = max(1250, min(2250, (int) (($maxLenPerCol[0] ?: 12) * 115 + 180)));
                $w3 = max(920, min(1250, (int) (($maxLenPerCol[2] ?: 6) * 125 + 180)));
                $w2 = max(1450, $availWTw - $w1 - $w3);
                if ($w1 + $w2 + $w3 > $availWTw && $availWTw > 3200) {
                    $w2 = max(1200, $availWTw - $w1 - $w3);
                }
                $colWidths = [$w1, $w2, $w3];
            } elseif ($maxCols === 4) {
                // Contoh: [Ditetapkan di] [:] [Kab. Bekasi] [] / [Pada Tanggal] [:] [21 Desember] [2026 M]
                $w1 = max(1450, min(1950, (int) (($maxLenPerCol[0] ?: 13) * 110 + 160)));
                $w2 = 220;
                $w4 = max(900, min(1200, (int) (($maxLenPerCol[3] ?: 6) * 125 + 160)));
                $w3 = max(1200, $availWTw - $w1 - $w2 - $w4);
                $colWidths = [$w1, $w2, $w3, $w4];
            } else {
                $each = max(900, (int) floor($availWTw / max(1, $maxCols)));
                for ($i = 0; $i < $maxCols; $i++) {
                    $colWidths[] = $each;
                }
            }
        } elseif ($isDetail && $maxCols === 3) {
            $c1 = min(3200, max(2100, (int) round($availWTw * 0.27)));
            $c2 = 220;
            $colWidths = [$c1, $c2, max(2000, $availWTw - $c1 - $c2)];
        } elseif ($isMeta && $maxCols >= 3) {
            if ($maxCols === 4) {
                $c0 = 0.0;
                $c1 = 0.0;
                $c2 = 0.0;
                foreach ($table->childNodes as $ch) {
                    if ($ch instanceof DOMElement && strtolower($ch->tagName) === 'colgroup') {
                        $cols = $ch->getElementsByTagName('col');
                        if ($cols->item(0)) {
                            $c0 = $this->parseCssCm(strtolower($cols->item(0)->getAttribute('style')), 'width', 0.0);
                        }
                        if ($cols->item(1)) {
                            $c1 = $this->parseCssCm(strtolower($cols->item(1)->getAttribute('style')), 'width', 0.0);
                        }
                        if ($cols->item(2)) {
                            $c2 = $this->parseCssCm(strtolower($cols->item(2)->getAttribute('style')), 'width', 0.0);
                        }
                    }
                }
                if ($c0 > 0 && $c1 > 0 && $c2 > 0) {
                    $w0 = max(700, (int) round($c0 * 566.93));
                    $w1 = max(180, (int) round($c1 * 566.93));
                    $w2 = max(1200, min($availWTw - $w0 - $w1 - 1985, (int) round($c2 * 566.93)));
                    $colWidths = [$w0, $w1, $w2, max(1985, $availWTw - $w0 - $w1 - $w2)];
                } else {
                    $colWidths = [1100, 200, max(2400, $availWTw - 4300), 3000];
                }
            } else {
                $colWidths = [1100, 200, max(2000, $availWTw - 1300)];
            }
        } elseif ($isItems && $maxCols === 2) {
            $colWidths = [340, max(1500, $availWTw - 340)];
        } else {
            $each = (int) floor($availWTw / $maxCols);
            for ($i = 0; $i < $maxCols; $i++) {
                $colWidths[] = $each;
            }
        }

        $rowsXml = '';
        foreach ($trs as $tr) {
            $cellsXml = '';
            $colIdx = 0;
            foreach ($tr->childNodes as $cell) {
                if (! $cell instanceof DOMElement || ! in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    continue;
                }
                $isTh = strtolower($cell->tagName) === 'th';
                $cStyle = strtolower($cell->getAttribute('style'));
                $cCls = ' '.strtolower($cell->getAttribute('class')).' ';
                $colspan = max(1, (int) ($cell->getAttribute('colspan') ?: 1));

                $cellWTw = 0;
                if ($colWidths !== []) {
                    for ($k = 0; $k < $colspan; $k++) {
                        $cellWTw += $colWidths[$colIdx + $k] ?? (int) floor($availWTw / $maxCols);
                    }
                }
                $colIdx += $colspan;

                $align = 'left';
                if ($isTh || str_contains($cStyle, 'center')) {
                    $align = 'center';
                } elseif (str_contains($cStyle, 'right') || str_contains($cCls, ' l-py ') || str_contains($cCls, ' l-md ')) {
                    $align = 'right';
                } elseif (str_contains($cStyle, 'justify') || str_contains($cCls, ' f-dv ') || str_contains($cCls, ' f-it ')) {
                    $align = 'both';
                }

                $tcPr = '';
                if ($cellWTw > 0) {
                    $tcPr .= '<w:tcW w:w="'.$cellWTw.'" w:type="dxa"/>';
                }
                if ($colspan > 1) {
                    $tcPr .= '<w:gridSpan w:val="'.$colspan.'"/>';
                }
                if ($isTh && $bordered) {
                    $tcPr .= '<w:shd w:val="clear" w:color="auto" w:fill="EFEAE8"/>';
                }
                // Garis pemisah Hijriah / Masehi pada .l-penetapan td.l-pu
                if (str_contains($cCls, ' l-pu ')) {
                    $tcPr .= '<w:tcBorders><w:bottom w:val="single" w:sz="6" w:space="0" w:color="000000"/></w:tcBorders>';
                }
                if ($isPenetapan) {
                    $padR = str_contains($cCls, ' l-py ') ? 0 : (str_contains($cCls, ' l-pd ') ? 140 : 70);
                    $tcPr .= '<w:noWrap/><w:tcMar><w:top w:w="15" w:type="dxa"/><w:bottom w:w="25" w:type="dxa"/><w:left w:w="0" w:type="dxa"/><w:right w:w="'.$padR.'" w:type="dxa"/></w:tcMar>';
                } elseif ($isClose) {
                    $tcPr .= '<w:tcMar><w:top w:w="10" w:type="dxa"/><w:bottom w:w="10" w:type="dxa"/><w:left w:w="0" w:type="dxa"/><w:right w:w="60" w:type="dxa"/></w:tcMar>';
                } elseif ($bordered) {
                    $tcPr .= '<w:tcMar><w:top w:w="60" w:type="dxa"/><w:bottom w:w="60" w:type="dxa"/><w:left w:w="90" w:type="dxa"/><w:right w:w="90" w:type="dxa"/></w:tcMar>';
                } else {
                    $tcPr .= '<w:tcMar><w:top w:w="20" w:type="dxa"/><w:bottom w:w="20" w:type="dxa"/><w:left w:w="0" w:type="dxa"/><w:right w:w="50" w:type="dxa"/></w:tcMar>';
                }

                // Cek apakah sel berisi blok anak (tabel bersarang, div, paragraf, daftar, gambar)
                $hasBlocks = false;
                foreach ($cell->childNodes as $ch) {
                    if ($ch instanceof DOMElement && in_array(strtolower($ch->tagName), ['table', 'p', 'div', 'ul', 'ol', 'blockquote', 'hr', 'img'], true)) {
                        $hasBlocks = true;
                        break;
                    }
                }

                if ($hasBlocks) {
                    $innerW = $cellWTw > 0 ? $cellWTw : $availWTw;
                    $cellContent = $this->konversiBlokKeWordXml($cell, $ctx, $media, $docPrId, $innerW);
                    if ($cellContent === '' || ! str_ends_with(rtrim($cellContent), '</w:p>')) {
                        $cellContent .= '<w:p><w:pPr><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr></w:p>';
                    }
                } else {
                    $runs = $this->inlineKeWordRuns($cell, $fontName, $fontHalfPt, [
                        'bold' => $isTh || str_contains($cStyle, 'bold') || str_contains($cStyle, '700'),
                        'italic' => str_contains($cStyle, 'italic'),
                        'underline' => str_contains($cStyle, 'underline'),
                    ]);
                    $lsCell = ($isPenetapan || $isClose) ? 240 : $lineSpacing;
                    $afterCell = ($isPenetapan || $isClose) ? 20 : 40;
                    $cellContent = '<w:p><w:pPr><w:jc w:val="'.$align.'"/><w:spacing w:before="0" w:after="'.$afterCell.'" w:line="'.$lsCell.'" w:lineRule="auto"/></w:pPr>'.$runs.'</w:p>';
                }

                $cellsXml .= '<w:tc><w:tcPr>'.$tcPr.'</w:tcPr>'.$cellContent.'</w:tc>';
            }
            if ($cellsXml !== '') {
                $trPr = $isClose ? '<w:trPr><w:cantSplit/></w:trPr>' : '';
                $rowsXml .= '<w:tr>'.$trPr.$cellsXml.'</w:tr>';
            }
        }

        if ($rowsXml === '') {
            return '';
        }

        if ($isPenetapan) {
            $penGridXml = '';
            $penSumW = 0;
            foreach ($colWidths as $cw) {
                $penGridXml .= '<w:gridCol w:w="'.$cw.'"/>';
                $penSumW += $cw;
            }
            $penW = $penSumW > 0 ? $penSumW : $availWTw;

            return '<w:tbl><w:tblPr><w:tblW w:w="'.$penW.'" w:type="dxa"/><w:tblLayout w:type="fixed"/>'.$bdrXml.'</w:tblPr>'
                .($penGridXml !== '' ? '<w:tblGrid>'.$penGridXml.'</w:tblGrid>' : '')
                .$rowsXml.'</w:tbl>';
        }

        $gridXml = '';
        foreach ($colWidths as $cw) {
            $gridXml .= '<w:gridCol w:w="'.$cw.'"/>';
        }
        $tblWXml = '<w:tblW w:w="'.$availWTw.'" w:type="dxa"/><w:tblLayout w:type="fixed"/>';
        $tblInd = ($isDetail && ! str_contains($kelas, ' f-kons ')) ? '<w:tblInd w:w="400" w:type="dxa"/>' : '';
        $preGap = $isClose ? '<w:p><w:pPr><w:spacing w:before="140" w:after="0" w:line="40" w:lineRule="exact"/></w:pPr></w:p>' : '';

        return $preGap.'<w:tbl><w:tblPr>'.$tblWXml.$tblInd.$bdrXml.'</w:tblPr>'
            .($gridXml !== '' ? '<w:tblGrid>'.$gridXml.'</w:tblGrid>' : '')
            .$rowsXml.'</w:tbl>';
    }

    /**
     * @param  array{bold: bool, italic: bool, underline: bool, color?: string, sz?: int}  $fmt
     */
    private function inlineKeWordRuns(DOMNode $node, string $fontName, int $fontHalfPt, array $fmt): string
    {
        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $out = '';

        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text = (string) ($child->nodeValue ?? '');
                if ($text === '') {
                    continue;
                }
                $sz = (int) ($fmt['sz'] ?? $fontHalfPt);
                $colorXml = ! empty($fmt['color']) ? '<w:color w:val="'.$fmt['color'].'"/>' : '';
                $rPr = '<w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'"/>'
                    .'<w:sz w:val="'.$sz.'"/>'
                    .$colorXml
                    .($fmt['bold'] ? '<w:b/>' : '')
                    .($fmt['italic'] ? '<w:i/>' : '')
                    .($fmt['underline'] ? '<w:u w:val="single"/>' : '');
                $out .= '<w:r><w:rPr>'.$rPr.'</w:rPr><w:t xml:space="preserve">'.$esc($text).'</w:t></w:r>';
            } elseif ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if ($tag === 'br') {
                    $out .= '<w:r><w:br/></w:r>';
                    continue;
                }
                if ($tag === 'img') {
                    continue;
                }
                $st = strtolower($child->getAttribute('style'));
                $subFmt = [
                    'bold' => $fmt['bold'] || in_array($tag, ['strong', 'b'], true) || str_contains($st, 'bold') || str_contains($st, '700'),
                    'italic' => $fmt['italic'] || in_array($tag, ['em', 'i'], true) || str_contains($st, 'italic'),
                    'underline' => $fmt['underline'] || $tag === 'u' || str_contains($st, 'underline'),
                    'color' => $fmt['color'] ?? null,
                    'sz' => $fmt['sz'] ?? $fontHalfPt,
                ];
                if (preg_match('/color\s*:\s*#([0-9a-f]{6})/i', $st, $mc) === 1) {
                    $subFmt['color'] = strtoupper($mc[1]);
                }
                if (preg_match('/font-size\s*:\s*(\d+(?:\.\d+)?)\s*pt/i', $st, $ms) === 1) {
                    $subFmt['sz'] = max(12, min(144, (int) round(((float) $ms[1]) * 2)));
                }
                $out .= $this->inlineKeWordRuns($child, $fontName, $fontHalfPt, $subFmt);
                if (in_array($tag, ['p', 'div'], true)) {
                    $out .= '<w:r><w:br/></w:r>';
                }
            }
        }

        return $out;
    }

    private function buatParagrafWord(
        string $teks,
        string $align,
        bool $bold,
        bool $italic,
        bool $underline,
        string $fontName,
        int $fontHalfPt,
        int $lineSpacing,
        int $indentLeft = 0
    ): string {
        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $ind = $indentLeft > 0 ? '<w:ind w:left="'.$indentLeft.'"/>' : '';
        $rPr = '<w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'"/>'
            .'<w:sz w:val="'.$fontHalfPt.'"/>'
            .($bold ? '<w:b/>' : '')
            .($italic ? '<w:i/>' : '')
            .($underline ? '<w:u w:val="single"/>' : '');

        return '<w:p><w:pPr><w:jc w:val="'.$align.'"/>'.$ind.'<w:spacing w:after="80" w:line="'.$lineSpacing.'" w:lineRule="auto"/></w:pPr>'
            .'<w:r><w:rPr>'.$rPr.'</w:rPr><w:t xml:space="preserve">'.$esc($teks).'</w:t></w:r></w:p>';
    }

    /**
     * Ekspor dokumen menjadi teks polos (.txt) rapi.
     *
     * @param  array<string, mixed>  $konten
     * @param  array<string, mixed>  $hf
     */
    public function buatTeksPolos(array $konten, array $hf): string
    {
        $bagian = [];
        if (! empty($hf['tampilkan_kop'])) {
            $barisInstansi = is_array($hf['baris_instansi'] ?? null) ? $hf['baris_instansi'] : [];
            $kop = $barisInstansi !== []
                ? array_values(array_filter(array_map(static fn (array $b): string => trim((string) ($b['teks'] ?? '')), $barisInstansi)))
                : array_values(array_filter([
                    trim((string) ($hf['baris1'] ?? '')),
                    trim((string) ($hf['baris2'] ?? '')),
                    trim((string) ($hf['baris3'] ?? '')),
                ]));
            if (empty($hf['baris_terpadu'])) {
                $kopLower = array_map(static fn (string $v): string => mb_strtolower($v), $kop);
                foreach (['alamat', 'kontak'] as $mf) {
                    $metaVal = trim((string) ($hf[$mf] ?? ''));
                    if ($metaVal !== '' && ! in_array(mb_strtolower($metaVal), $kopLower, true)) {
                        $kop[] = $metaVal;
                        $kopLower[] = mb_strtolower($metaVal);
                    }
                }
            }
            $bagian[] = implode("\n", $kop)."\n".str_repeat('=', 60);
        }

        $htmlKeTeks = static function (string $html): string {
            $s = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
            $s = preg_replace('/<\/(?:p|div|tr|h[1-4]|li)>/i', "\n", $s) ?? $s;
            $s = preg_replace('/<\/(?:td|th)>/i', "\t", $s) ?? $s;
            $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $s = preg_replace("/\n{3,}/", "\n\n", $s) ?? $s;

            return trim($s);
        };

        $isi = $htmlKeTeks((string) ($konten['body_html'] ?? ''));
        if ($isi !== '') {
            $bagian[] = $isi;
        }
        $lamp = $htmlKeTeks((string) ($konten['lampiran_html'] ?? ''));
        if ($lamp !== '') {
            $bagian[] = str_repeat('-', 60)."\n".$lamp;
        }

        return implode("\n\n", $bagian)."\n";
    }

    /**
     * Bangun teks polos berformat Ruang Tulis dari konten terstruktur (untuk SK MoT, SK Screener,
     * Surat Mandat, Berita Acara, serta dokumen lama yang belum memiliki `body_text`).
     *
     * @param  array<string, mixed>  $konten
     * @param  array<string, mixed>|null  $jenisDef
     */
    public function bangunBodyTextDariKonten(string $jenis, array $konten, ?array $jenisDef = null): string
    {
        if (isset($konten['body_text']) && trim((string) $konten['body_text']) !== '') {
            return (string) $konten['body_text'];
        }

        if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
            $blok = [];
            $pembuka = trim((string) ($konten['pembuka'] ?? ''));
            if ($pembuka !== '') {
                $blok[] = $pembuka;
            }
            $formatButir = static function (string $label, string $isi): string {
                $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $isi) ?: [])));
                if ($lines === []) {
                    return "{$label} : ....";
                }
                $first = array_shift($lines);
                $out = "{$label} : {$first}";
                foreach ($lines as $l) {
                    $out .= "\n{$l}";
                }

                return $out;
            };
            $blok[] = $formatButir('Menimbang', (string) ($konten['menimbang'] ?? ''));
            $blok[] = $formatButir('Mengingat', (string) ($konten['mengingat'] ?? ''));
            $blok[] = $formatButir('Memperhatikan', (string) ($konten['memperhatikan'] ?? ''));
            $blok[] = '[tengah] **MEMUTUSKAN**';
            $blok[] = $formatButir('Menetapkan', (string) ($konten['menetapkan'] ?? ''));

            return implode("\n\n", array_filter($blok));
        }

        if ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT) {
            $blok = [];
            $pembuka = trim((string) ($konten['pembuka'] ?? ''));
            if ($pembuka !== '') {
                $blok[] = $pembuka;
            }
            $rincian = [];
            foreach ([
                'Nama Lengkap' => ['nama_kader'],
                'Asal Kampus / NIM' => ['nim', 'kampus'],
                'Komisariat' => ['komisariat'],
                'Jenjang Pelatihan' => ['jenjang'],
                'Penyelenggara' => ['penyelenggara'],
                'Tanggal Pelaksanaan' => ['tanggal_pelaksanaan', 'tanggal_kegiatan'],
            ] as $lbl => $keys) {
                $val = '';
                foreach ($keys as $k) {
                    $c = trim((string) ($konten[$k] ?? ''));
                    if ($c !== '') {
                        $val = $c;
                        break;
                    }
                }
                if ($val !== '') {
                    $rincian[] = "{$lbl} : {$val}";
                }
            }
            if ($rincian !== []) {
                $blok[] = implode("\n", $rincian);
            }
            $isiMandat = trim((string) ($konten['isi_mandat'] ?? ''));
            if ($isiMandat !== '') {
                $blok[] = $isiMandat;
            }
            $penutup = trim((string) ($konten['penutup'] ?? ''));
            if ($penutup !== '') {
                $blok[] = $penutup;
            }

            return implode("\n\n", $blok);
        }

        if ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA) {
            $blok = [];
            $rincian = [];
            foreach ([
                'Jenis Kegiatan' => ['jenis_kegiatan'],
                'Nama Kegiatan' => ['nama_kegiatan'],
                'Hari/Tanggal & Waktu' => ['hari_tanggal', 'tanggal_waktu'],
                'Tempat' => ['tempat'],
                'Penyelenggara' => ['penyelenggara'],
                'Pemateri / Pimpinan' => ['pemateri_pimpinan'],
                'Notulis' => ['notulis'],
                'Peserta / Hadir Lainnya' => ['hadir_lainnya'],
            ] as $lbl => $keys) {
                $val = '';
                foreach ($keys as $k) {
                    $c = trim((string) ($konten[$k] ?? ''));
                    if ($c !== '') {
                        $val = $c;
                        break;
                    }
                }
                if ($val !== '') {
                    $rincian[] = "{$lbl} : {$val}";
                }
            }
            if ($rincian !== []) {
                $blok[] = implode("\n", $rincian);
            }
            if (trim((string) ($konten['ringkasan'] ?? '')) !== '') {
                $blok[] = "## Ringkasan & Pembahasan\n".trim((string) $konten['ringkasan']);
            }
            if (trim((string) ($konten['poin_penting'] ?? '')) !== '') {
                $blok[] = "## Poin Penting\n".trim((string) $konten['poin_penting']);
            }
            if (trim((string) ($konten['tindak_lanjut'] ?? '')) !== '') {
                $blok[] = "## Tindak Lanjut\n".trim((string) $konten['tindak_lanjut']);
            }

            return implode("\n\n", $blok);
        }

        if (isset($konten['isi_teks']) && trim((string) $konten['isi_teks']) !== '') {
            return (string) $konten['isi_teks'];
        }

        if ($jenisDef && trim((string) ($jenisDef['isi_baku'] ?? '')) !== '') {
            return (string) $jenisDef['isi_baku'];
        }

        $html = (string) ($konten['body_html'] ?? '');
        if ($html !== '') {
            $s = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
            $s = preg_replace('/<\/(?:p|div|tr|h[1-4]|li)>/i', "\n", $s) ?? $s;
            $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $s = preg_replace("/\n{3,}/", "\n\n", $s) ?? $s;

            return trim($s);
        }

        return '';
    }

    /**
     * Bangun isi lampiran teks Ruang Tulis dari baris lampiran terstruktur (SK MoT / SK Screener / Berita Acara).
     *
     * @param  array<string, mixed>  $konten
     * @param  array<string, mixed>|null  $jenisDef
     */
    public function bangunLampiranTextDariKonten(string $jenis, array $konten, ?array $jenisDef = null): string
    {
        if (isset($konten['lampiran_text']) && trim((string) $konten['lampiran_text']) !== '') {
            return (string) $konten['lampiran_text'];
        }

        $rows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
        if ($rows !== []) {
            $out = [];
            $judulLamp = trim((string) ($konten['lampiran_judul'] ?? ''));
            if ($judulLamp !== '') {
                $out[] = $judulLamp;
            }
            if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
                $tbl = ["[tabel | lebar: 10,55,35]", '| No | Nama | Jabatan / Peran |'];
                foreach ($rows as $i => $r) {
                    $nm = str_replace('|', '/', trim((string) ($r['nama'] ?? '....')) ?: '....');
                    $pr = str_replace('|', '/', trim((string) ($r['peran'] ?? '....')) ?: '....');
                    $tbl[] = '| '.($i + 1).'. | '.$nm.' | '.$pr.' |';
                }
                $out[] = implode("\n", $tbl);
            } elseif ($jenis === WorkspaceDokumen::JENIS_SK_KELULUSAN) {
                $tbl = ["[tabel | lebar: 8,32,20,20,20]", '| No | Nama | NIM | Nilai & Status | Rekomendasi |'];
                foreach ($rows as $i => $r) {
                    $nm = str_replace('|', '/', trim((string) ($r['nama'] ?? '....')) ?: '....');
                    $k2 = str_replace('|', '/', trim((string) ($r['kolom2'] ?? '-')) ?: '-');
                    $k3 = str_replace('|', '/', trim((string) ($r['kolom3'] ?? '-')) ?: '-');
                    $ct = str_replace('|', '/', trim((string) ($r['catatan'] ?? '-')) ?: '-');
                    $tbl[] = '| '.($i + 1).'. | '.$nm.' | '.$k2.' | '.$k3.' | '.$ct.' |';
                }
                $out[] = implode("\n", $tbl);
            } else {
                $tbl = ["[tabel | lebar: 8,34,20,18,20]", '| No | Nama | Kehadiran | Nilai | Catatan |'];
                foreach ($rows as $i => $r) {
                    $nm = str_replace('|', '/', trim((string) ($r['nama'] ?? '....')) ?: '....');
                    $k2 = str_replace('|', '/', trim((string) ($r['kolom2'] ?? '-')) ?: '-');
                    $k3 = str_replace('|', '/', trim((string) ($r['kolom3'] ?? '-')) ?: '-');
                    $ct = str_replace('|', '/', trim((string) ($r['catatan'] ?? '-')) ?: '-');
                    $tbl[] = '| '.($i + 1).'. | '.$nm.' | '.$k2.' | '.$k3.' | '.$ct.' |';
                }
                $out[] = implode("\n", $tbl);
            }

            return implode("\n\n", $out);
        }

        return (string) ($jenisDef['isi_lampiran'] ?? '');
    }

    // =========================================================================
    // HELPER INTERNAL
    // =========================================================================

    private function tulisPengaturan(string $kunci, mixed $nilai, User $aktor): void
    {
        Pengaturan::updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => $nilai, 'updated_by' => $aktor->id]
        );
    }

    private function berkasKeDataUri(?int $berkasId): ?string
    {
        if (! $berkasId) {
            return null;
        }
        $berkas = Berkas::find($berkasId);
        if (! $berkas || ! Storage::disk($berkas->disk)->exists($berkas->path)) {
            return null;
        }
        $bytes = Storage::disk($berkas->disk)->get($berkas->path);
        $mime = $berkas->mime ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
