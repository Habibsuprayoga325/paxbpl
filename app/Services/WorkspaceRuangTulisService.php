<?php

namespace App\Services;

use App\Models\Berkas;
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
 * - Penanda Tangan per Unit (BPL, Bidang PA, Komisariat) dengan unggah TTD
 * - Penomoran Otomatis per Unit dengan token Hijriah/Masehi & counter atomik
 * - Ekspor/Impor Pengaturan (.json), Ekspor Word (.docx) asli OOXML, & Teks Polos (.txt)
 */
class WorkspaceRuangTulisService
{
    public const KUNCI_PEDOMAN = 'WORKSPACE_PEDOMAN_FORMAT';

    public const KUNCI_JENIS_SURAT = 'WORKSPACE_JENIS_SURAT';

    public const KUNCI_PENANDA_TANGAN = 'WORKSPACE_PENANDA_TANGAN';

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
        $saved = Pengaturan::where('kunci', self::KUNCI_PEDOMAN)->first()?->nilai ?? [];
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
            'bismillah' => 6,
            'judul' => 6,
            'nomor' => 6,
            'tentang' => 8,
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
            'kepala_lampiran' => 'Lampiran : {judul} Nomor: {nomor} Tentang {tentang}',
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
                'pakai_lampiran' => true,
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
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftarJenisSurat(): array
    {
        $saved = Pengaturan::where('kunci', self::KUNCI_JENIS_SURAT)->first()?->nilai;
        if (! is_array($saved) || $saved === []) {
            return $this->jenisSuratBawaan();
        }

        // Pastikan 4 jenis sistem inti selalu tersedia agar modul LK I / Mandat / Agenda tidak terputus
        $byId = [];
        foreach ($saved as $item) {
            if (is_array($item) && ! empty($item['id'])) {
                $byId[$item['id']] = $this->normalisasiJenisItem($item);
            }
        }
        foreach ($this->jenisSuratBawaan() as $bawaan) {
            if (! empty($bawaan['sistem_inti']) && ! isset($byId[$bawaan['id']])) {
                $byId[$bawaan['id']] = $bawaan;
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
            'sistem_inti' => in_array($id, WorkspaceDokumen::SEMUA_JENIS, true),
            'judul_baris' => is_array($j['judul_baris'] ?? null) ? array_values($j['judul_baris']) : [],
            'tentang_baris' => is_array($j['tentang_baris'] ?? null) ? array_values($j['tentang_baris']) : [],
            'perihal_bawaan' => (string) ($j['perihal_bawaan'] ?? ''),
            'kepada_bawaan' => (string) ($j['kepada_bawaan'] ?? ''),
            'salam_pembuka' => (string) ($j['salam_pembuka'] ?? "Assalamu'alaikum Wr. Wb."),
            'salam_penutup' => (string) ($j['salam_penutup'] ?? 'Billahittaufiq Wal Hidayah'),
            'salam_akhir' => (string) ($j['salam_akhir'] ?? "Wassalamu'alaikum Wr. Wb."),
            'baris_kosong_kepada' => max(0, min(8, (int) ($j['baris_kosong_kepada'] ?? 2))),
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
            'pihak_berwenang' => (string) ($j['pihak_berwenang'] ?? 'PENGURUS'),
            'blok_kanan_cm' => round(max(4.0, min(16.0, (float) ($j['blok_kanan_cm'] ?? 9.8))), 2),
            'jorok_kiri_cm' => round(max(0.0, min(8.0, (float) ($j['jorok_kiri_cm'] ?? 0.0))), 2),
            'tinggi_ttd_cm' => round(max(1.0, min(5.0, (float) ($j['tinggi_ttd_cm'] ?? 2.2))), 2),
            'spasi_sebelum_pt' => max(0, min(24, (int) ($j['spasi_sebelum_pt'] ?? 0))),
            'spasi_sesudah_pt' => max(0, min(24, (int) ($j['spasi_sesudah_pt'] ?? 6))),
            'gaya_tanggal' => ($j['gaya_tanggal'] ?? 'kota') === 'ditetapkan' ? 'ditetapkan' : 'kota',
            'jarak_naskah' => [
                'bismillah' => max(0, min(36, (int) ($jarak['bismillah'] ?? 6))),
                'judul' => max(0, min(36, (int) ($jarak['judul'] ?? 6))),
                'nomor' => max(0, min(36, (int) ($jarak['nomor'] ?? 6))),
                'tentang' => max(0, min(36, (int) ($jarak['tentang'] ?? 8))),
                'garis' => max(0, min(36, (int) ($jarak['garis'] ?? 6))),
                'isi' => max(0, min(36, (int) ($jarak['isi'] ?? 6))),
            ],
            'pakai_lampiran' => (bool) ($j['pakai_lampiran'] ?? false),
            'kepala_lampiran' => (string) ($j['kepala_lampiran'] ?? 'Lampiran : {judul} Nomor: {nomor} Tentang {tentang}'),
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

    public function hapusJenisSurat(string $id, User $aktor): bool
    {
        if (in_array($id, WorkspaceDokumen::SEMUA_JENIS, true)) {
            return false; // 4 jenis inti sistem tidak boleh dihapus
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
    // 4. PENANDA TANGAN PER UNIT (BPL, BIDANG PA, KOMISARIAT)
    // =========================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftarPenandaTangan(string $unit = 'bpl'): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $semua = Pengaturan::where('kunci', self::KUNCI_PENANDA_TANGAN)->first()?->nilai ?? [];
        $list = $semua[$unit] ?? null;

        if (! is_array($list) || $list === []) {
            $hf = Pengaturan::where('kunci', WorkspaceService::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];
            $labelUnit = match ($unit) {
                WorkspaceDokumen::UNIT_PA => 'Bidang PA',
                WorkspaceDokumen::UNIT_KOMISARIAT => 'Komisariat',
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
                'ttd_base64' => $this->berkasKeDataUri($berkasId),
            ];
        }, $list));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function simpanPenandaTangan(string $unit, array $data, ?UploadedFile $fileTtd, User $aktor): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $semua = Pengaturan::where('kunci', self::KUNCI_PENANDA_TANGAN)->first()?->nilai ?? [];
        $list = array_map(
            static fn (array $p): array => [
                'id' => $p['id'],
                'nama' => $p['nama'],
                'jabatan' => $p['jabatan'],
                'ttd_berkas_id' => $p['ttd_berkas_id'],
            ],
            $this->daftarPenandaTangan($unit)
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

        $semua[$unit] = array_values($list);
        $this->tulisPengaturan(self::KUNCI_PENANDA_TANGAN, $semua, $aktor);

        return array_merge($record, ['ttd_base64' => $this->berkasKeDataUri($ttdId)]);
    }

    public function hapusPenandaTangan(string $unit, string $id, User $aktor): bool
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $semua = Pengaturan::where('kunci', self::KUNCI_PENANDA_TANGAN)->first()?->nilai ?? [];
        $list = $this->daftarPenandaTangan($unit);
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

        $semua[$unit] = $baru;
        $this->tulisPengaturan(self::KUNCI_PENANDA_TANGAN, $semua, $aktor);

        return true;
    }

    public function naikkanUrutanPenandaTangan(string $unit, string $id, User $aktor): void
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $semua = Pengaturan::where('kunci', self::KUNCI_PENANDA_TANGAN)->first()?->nilai ?? [];
        $list = array_map(
            static fn (array $p): array => [
                'id' => $p['id'],
                'nama' => $p['nama'],
                'jabatan' => $p['jabatan'],
                'ttd_berkas_id' => $p['ttd_berkas_id'],
            ],
            $this->daftarPenandaTangan($unit)
        );

        foreach ($list as $i => $p) {
            if ($p['id'] === $id && $i > 0) {
                $tmp = $list[$i - 1];
                $list[$i - 1] = $p;
                $list[$i] = $tmp;
                break;
            }
        }

        $semua[$unit] = array_values($list);
        $this->tulisPengaturan(self::KUNCI_PENANDA_TANGAN, $semua, $aktor);
    }

    // =========================================================================
    // 5. PENOMORAN OTOMATIS PER UNIT (BPL, BIDANG PA, KOMISARIAT)
    // =========================================================================

    /**
     * @return array<string, mixed>
     */
    public function konfigurasiPenomoran(string $unit = 'bpl'): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $semua = Pengaturan::where('kunci', self::KUNCI_PENOMORAN)->first()?->nilai ?? [];
        $cfg = is_array($semua[$unit] ?? null) ? $semua[$unit] : [];

        $koreksi = max(-2, min(2, (int) ($cfg['koreksi_hijriah'] ?? 0)));
        $reset = ($cfg['reset_tahunan'] ?? 'hijriah') === 'masehi' ? 'masehi' : 'hijriah';
        $hij = $this->tanggalHijriah(now(), $koreksi);
        $tahunAktif = $reset === 'masehi' ? (string) now()->year : (string) $hij['tahun'];

        $polaKhususBawaan = [
            WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN => '{urut}/{kode}/{instansi}/{bulan}/{tahun}',
            WorkspaceDokumen::JENIS_SK_MOT => '{urut}/KPTS/{instansi}/{bulan}/{tahun}',
            WorkspaceDokumen::JENIS_SK_SCREENER => '{urut}/KPTS/{instansi}/{bulan}/{tahun}',
        ];
        $polaKhusus = array_merge($polaKhususBawaan, is_array($cfg['pola_khusus'] ?? null) ? $cfg['pola_khusus'] : []);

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
    public function simpanPolaPenomoran(string $unit, array $data, User $aktor): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $semua = Pengaturan::where('kunci', self::KUNCI_PENOMORAN)->first()?->nilai ?? [];
        $lama = $this->konfigurasiPenomoran($unit);

        $polaKhusus = is_array($data['pola_khusus'] ?? null) ? $data['pola_khusus'] : $lama['pola_khusus'];
        $polaKhususBersih = [];
        foreach ($polaKhusus as $k => $v) {
            $vTrim = trim((string) $v);
            if ($vTrim !== '') {
                $polaKhususBersih[(string) $k] = mb_substr($vTrim, 0, 120);
            }
        }

        $semua[$unit] = [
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

        return $this->konfigurasiPenomoran($unit);
    }

    /**
     * @param  array<string, mixed>  $counters
     */
    public function simpanNomorTerakhir(string $unit, array $counters, User $aktor): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $semua = Pengaturan::where('kunci', self::KUNCI_PENOMORAN)->first()?->nilai ?? [];
        $lama = $this->konfigurasiPenomoran($unit);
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

        $semua[$unit] = [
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

        return $this->konfigurasiPenomoran($unit);
    }

    public function formatNomor(
        string $unit,
        string $jenisId,
        int $urut,
        string $instansi = 'internal',
        ?CarbonInterface $tgl = null,
        ?string $kodeUnit = null
    ): string {
        $cfg = $this->konfigurasiPenomoran($unit);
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
        ?string $kodeUnit = null
    ): array {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $dt = $tgl ? Carbon::parse($tgl) : now();

        return DB::transaction(function () use ($unit, $jenisId, $instansi, $dt, $aktor, $kodeUnit): array {
            $row = Pengaturan::where('kunci', self::KUNCI_PENOMORAN)->lockForUpdate()->first();
            $semua = is_array($row?->nilai) ? $row->nilai : [];
            $cfg = $this->konfigurasiPenomoran($unit);
            $jenis = $this->detailJenis($jenisId);
            $kode = $jenis['kode'] ?? WorkspaceDokumen::kodeJenis($jenisId);
            $hij = $this->tanggalHijriah($dt, $cfg['koreksi_hijriah']);
            $tahunKey = $cfg['reset_tahunan'] === 'masehi' ? (string) $dt->year : (string) $hij['tahun'];

            $counters = $cfg['counters'];
            $urutBaru = ((int) ($counters[$tahunKey][$kode] ?? 0)) + 1;
            $counters[$tahunKey][$kode] = $urutBaru;

            $semua[$unit] = [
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

            $nomor = $this->formatNomor($unit, $jenisId, $urutBaru, $instansi, $dt, $kodeUnit);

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
            'kop_surat' => [
                'bpl' => collect($ws->kopSuratBidang('bpl'))->except(['logo_base64', 'logo_kanan_base64', 'stempel_base64'])->all(),
                'pa' => collect($ws->kopSuratBidang('pa'))->except(['logo_base64', 'logo_kanan_base64', 'stempel_base64'])->all(),
                'komisariat' => collect($ws->kopSuratBidang('komisariat'))->except(['logo_base64', 'logo_kanan_base64', 'stempel_base64'])->all(),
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
            self::KUNCI_PENOMORAN,
        ])->delete();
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

        // Ukuran halaman dalam twips (1 inch = 1440 twips, 1 mm = 56.6929 twips)
        [$wTw, $hTw] = match ($paper) {
            'a4' => [11906, 16838],     // 21.0 x 29.7 cm
            'f4', 'folio' => [12190, 18711], // 21.5 x 33.0 cm
            default => [12240, 20160],  // Legal 8.5 x 14 in (21.59 x 35.56 cm)
        };
        if ($isLandscape) {
            [$wTw, $hTw] = [$hTw, $wTw];
        }

        $mmToTw = static fn (float $mm): int => max(283, (int) round($mm * 56.6929));
        $mTop = $mmToTw((float) ($layout['margin_top'] ?? 18));
        $mRight = $mmToTw((float) ($layout['margin_right'] ?? 20));
        $mBottom = $mmToTw((float) ($layout['margin_bottom'] ?? 18));
        $mLeft = $mmToTw((float) ($layout['margin_left'] ?? 20));

        $fontMap = [
            'bookman' => 'Bookman Old Style',
            'tahoma' => 'Tahoma',
            'serif' => 'Georgia',
            'times' => 'Times New Roman',
            'arial' => 'Arial',
            'calibri' => 'Calibri',
            'sans' => 'Calibri',
        ];
        $fontName = $fontMap[(string) ($layout['font_family'] ?? 'tahoma')] ?? 'Tahoma';
        $fontHalfPt = (int) round(((float) ($layout['font_size'] ?? 11)) * 2);
        $lineSpacing = (int) round(((float) ($layout['line_height'] ?? 1.15)) * 240);

        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $bodyXml = '';

        // Kop Surat di awal dokumen
        if (! empty($hf['tampilkan_kop'])) {
            $barisKop = array_values(array_filter([
                trim((string) ($hf['baris1'] ?? '')),
                trim((string) ($hf['baris2'] ?? '')),
                trim((string) ($hf['baris3'] ?? '')),
            ]));
            foreach ($barisKop as $idx => $b) {
                $sz = $idx === 0 ? 28 : ($idx === 1 ? 24 : 22);
                $bodyXml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="20" w:line="240" w:lineRule="auto"/></w:pPr>'
                    .'<w:r><w:rPr><w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'"/><w:b/><w:sz w:val="'.$sz.'"/></w:rPr>'
                    .'<w:t xml:space="preserve">'.$esc($b).'</w:t></w:r></w:p>';
            }
            $alamatKontak = trim(implode(' · ', array_filter([
                trim((string) ($hf['alamat'] ?? '')),
                trim((string) ($hf['kontak'] ?? '')),
            ])));
            if ($alamatKontak !== '') {
                $bodyXml .= '<w:p><w:pPr><w:jc w:val="center"/><w:pBdr><w:bottom w:val="double" w:sz="12" w:space="4" w:color="000000"/></w:pBdr><w:spacing w:after="160" w:line="240" w:lineRule="auto"/></w:pPr>'
                    .'<w:r><w:rPr><w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'"/><w:sz w:val="18"/></w:rPr>'
                    .'<w:t xml:space="preserve">'.$esc($alamatKontak).'</w:t></w:r></w:p>';
            }
        }

        if (! empty($hf['tampilkan_bismillah'])) {
            $bodyXml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="60" w:after="120"/></w:pPr>'
                .'<w:r><w:rPr><w:sz w:val="26"/></w:rPr><w:t>بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ</w:t></w:r></w:p>';
        }

        $bodyXml .= $this->htmlKeWordXml((string) ($konten['body_html'] ?? ''), $fontName, $fontHalfPt, $lineSpacing);

        $lampHtml = trim((string) ($konten['lampiran_html'] ?? ''));
        if ($lampHtml !== '') {
            $bodyXml .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
            $bodyXml .= $this->htmlKeWordXml($lampHtml, $fontName, $fontHalfPt, $lineSpacing);
        }

        $orientAttr = $isLandscape ? ' w:orient="landscape"' : '';
        $sectPr = '<w:sectPr>'
            .'<w:pgSz w:w="'.$wTw.'" w:h="'.$hTw.'"'.$orientAttr.'/>'
            .'<w:pgMar w:top="'.$mTop.'" w:right="'.$mRight.'" w:bottom="'.$mBottom.'" w:left="'.$mLeft.'" w:header="720" w:footer="720" w:gutter="0"/>'
            .'</w:sectPr>';

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$bodyXml.$sectPr.'</w:body></w:document>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:docDefaults><w:rPrDefault><w:rPr>'
            .'<w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'" w:cs="'.$esc($fontName).'"/>'
            .'<w:sz w:val="'.$fontHalfPt.'"/><w:szCs w:val="'.$fontHalfPt.'"/>'
            .'</w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after="100" w:line="'.$lineSpacing.'" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            .'</w:styles>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            .'</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';

        $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';

        $tmpPath = tempnam(sys_get_temp_dir(), 'ws_docx_');
        $zip = new ZipArchive;
        $zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('word/_rels/document.xml.rels', $docRels);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->addFromString('word/styles.xml', $stylesXml);
        $zip->close();

        $bytes = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return $bytes;
    }

    private function htmlKeWordXml(string $html, string $fontName, int $fontHalfPt, int $lineSpacing): string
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

        return $this->konversiBlokKeWordXml($root, $fontName, $fontHalfPt, $lineSpacing);
    }

    private function konversiBlokKeWordXml(DOMNode $parent, string $fontName, int $fontHalfPt, int $lineSpacing): string
    {
        $out = '';
        foreach ($parent->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $t = trim($child->nodeValue ?? '');
                if ($t !== '') {
                    $out .= $this->buatParagrafWord($t, 'left', false, false, false, $fontName, $fontHalfPt, $lineSpacing);
                }
                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            $style = strtolower($child->getAttribute('style'));
            $align = 'left';
            if (str_contains($style, 'text-align: center') || str_contains($style, 'text-align:center')) {
                $align = 'center';
            } elseif (str_contains($style, 'text-align: right') || str_contains($style, 'text-align:right')) {
                $align = 'right';
            } elseif (str_contains($style, 'text-align: justify') || str_contains($style, 'text-align:justify')) {
                $align = 'both';
            }

            if ($tag === 'table') {
                $out .= $this->tabelKeWordXml($child, $fontName, $fontHalfPt, $lineSpacing);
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
            } elseif ($tag === 'div' && str_contains($child->getAttribute('class'), 'ws-pagebreak')) {
                $out .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
            } elseif (in_array($tag, ['p', 'h1', 'h2', 'h3', 'h4', 'blockquote'], true)) {
                $runs = $this->inlineKeWordRuns($child, $fontName, $fontHalfPt, [
                    'bold' => in_array($tag, ['h1', 'h2', 'h3', 'h4'], true) || str_contains($style, 'font-weight: bold') || str_contains($style, 'font-weight:bold') || str_contains($style, '700'),
                    'italic' => str_contains($style, 'font-style: italic') || str_contains($style, 'font-style:italic'),
                    'underline' => str_contains($style, 'underline'),
                ]);
                $indentXml = $tag === 'blockquote' ? '<w:ind w:left="540"/>' : '';
                $out .= '<w:p><w:pPr><w:jc w:val="'.$align.'"/>'.$indentXml.'<w:spacing w:after="100" w:line="'.$lineSpacing.'" w:lineRule="auto"/></w:pPr>'.$runs.'</w:p>';
            } else {
                $out .= $this->konversiBlokKeWordXml($child, $fontName, $fontHalfPt, $lineSpacing);
            }
        }

        return $out;
    }

    private function tabelKeWordXml(DOMElement $table, string $fontName, int $fontHalfPt, int $lineSpacing): string
    {
        $kelas = strtolower($table->getAttribute('class'));
        $bordered = str_contains($kelas, 'ws-table');
        $bdrXml = $bordered
            ? '<w:tblBorders><w:top w:val="single" w:sz="4" w:color="888888"/><w:left w:val="single" w:sz="4" w:color="888888"/><w:bottom w:val="single" w:sz="4" w:color="888888"/><w:right w:val="single" w:sz="4" w:color="888888"/><w:insideH w:val="single" w:sz="4" w:color="888888"/><w:insideV w:val="single" w:sz="4" w:color="888888"/></w:tblBorders>'
            : '<w:tblBorders><w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/></w:tblBorders>';

        $rowsXml = '';
        foreach ($table->getElementsByTagName('tr') as $tr) {
            if ($tr->parentNode?->parentNode !== $table && $tr->parentNode !== $table) {
                continue;
            }
            $cellsXml = '';
            foreach ($tr->childNodes as $cell) {
                if (! $cell instanceof DOMElement || ! in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    continue;
                }
                $isTh = strtolower($cell->tagName) === 'th';
                $cStyle = strtolower($cell->getAttribute('style'));
                $align = str_contains($cStyle, 'center') ? 'center' : (str_contains($cStyle, 'right') ? 'right' : (str_contains($cStyle, 'justify') ? 'both' : 'left'));
                $runs = $this->inlineKeWordRuns($cell, $fontName, $fontHalfPt, [
                    'bold' => $isTh || str_contains($cStyle, 'bold') || str_contains($cStyle, '700'),
                    'italic' => str_contains($cStyle, 'italic'),
                    'underline' => str_contains($cStyle, 'underline'),
                ]);
                $shade = $isTh && $bordered ? '<w:shd w:val="clear" w:color="auto" w:fill="EFEAE8"/>' : '';
                $cellsXml .= '<w:tc><w:tcPr>'.$shade.'<w:tcMar><w:top w:w="60" w:type="dxa"/><w:bottom w:w="60" w:type="dxa"/><w:left w:w="90" w:type="dxa"/><w:right w:w="90" w:type="dxa"/></w:tcMar></w:tcPr>'
                    .'<w:p><w:pPr><w:jc w:val="'.$align.'"/><w:spacing w:after="40" w:line="'.$lineSpacing.'" w:lineRule="auto"/></w:pPr>'.$runs.'</w:p></w:tc>';
            }
            if ($cellsXml !== '') {
                $rowsXml .= '<w:tr>'.$cellsXml.'</w:tr>';
            }
        }

        if ($rowsXml === '') {
            return '';
        }

        return '<w:tbl><w:tblPr><w:tblW w:w="5000" w:type="pct"/>'.$bdrXml.'</w:tblPr>'.$rowsXml.'</w:tbl>';
    }

    /**
     * @param  array{bold: bool, italic: bool, underline: bool}  $fmt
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
                $rPr = '<w:rFonts w:ascii="'.$esc($fontName).'" w:hAnsi="'.$esc($fontName).'"/>'
                    .'<w:sz w:val="'.$fontHalfPt.'"/>'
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
                ];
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

        return '<w:p><w:pPr><w:jc w:val="'.$align.'"/>'.$ind.'<w:spacing w:after="100" w:line="'.$lineSpacing.'" w:lineRule="auto"/></w:pPr>'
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
            $kop = array_filter([
                trim((string) ($hf['baris1'] ?? '')),
                trim((string) ($hf['baris2'] ?? '')),
                trim((string) ($hf['baris3'] ?? '')),
                trim((string) ($hf['alamat'] ?? '')),
                trim((string) ($hf['kontak'] ?? '')),
            ]);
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
                'Nama Lengkap' => 'nama_kader',
                'NIM' => 'nim',
                'Komisariat' => 'komisariat',
                'Jenjang Pelatihan' => 'jenjang',
                'Penyelenggara' => 'penyelenggara',
                'Tanggal Pelaksanaan' => 'tanggal_pelaksanaan',
            ] as $lbl => $k) {
                $val = trim((string) ($konten[$k] ?? ''));
                if ($val !== '') {
                    $rincian[] = "{$lbl} : {$val}";
                }
            }
            if ($rincian !== []) {
                $blok[] = implode("\n", $rincian);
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
                'Jenis Kegiatan' => 'jenis_kegiatan',
                'Nama Kegiatan' => 'nama_kegiatan',
                'Hari/Tanggal & Waktu' => 'hari_tanggal',
                'Tempat' => 'tempat',
                'Penyelenggara' => 'penyelenggara',
            ] as $lbl => $k) {
                $val = trim((string) ($konten[$k] ?? ''));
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
