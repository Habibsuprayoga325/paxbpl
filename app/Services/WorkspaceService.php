<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\BalasanDelegasiLk1;
use App\Models\Berkas;
use App\Models\Komisariat;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\SkLk1;
use App\Models\SuratMandat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Layanan inti fitur Workspace (terinspirasi SIMBA):
 * - Mengelola Header & Footer terkunci (tersinkron dua arah dengan Kop Surat) beserta aset gambar Stempel/TTD/Bismillah.
 * - Menyediakan format baku & hidrasi otomatis data nyata untuk 4 jenis dokumen resmi:
 *   1. SK MoT  2. SK Screener  3. Surat Mandat  4. Berita Acara (Agenda & LK I).
 * - Menghasilkan PDF A4 identik dengan pratinjau Workspace serta ekspor CSV UTF-8 untuk Lampiran/Rekap.
 */
class WorkspaceService
{
    public const KUNCI_HEADER_FOOTER = 'WORKSPACE_HEADER_FOOTER';

    public const KUNCI_KOP_PA = 'KOP_SURAT_PA';

    public const KUNCI_KOP_BPL = 'KOP_SURAT_BPL';

    public const KUNCI_KOP_KOMISARIAT = 'KOP_SURAT_KOMISARIAT';

    public function __construct(private BerkasService $berkasService) {}

    /**
     * Normalisasi metadata gambar logo Kop Surat bergaya Ruang Tulis (pajan):
     * 7 mode Wrap Text, Crop %, ukuran/posisi cm, dan kunci rasio aspek.
     *
     * @param  array<string, mixed>  $meta
     * @return array{wrap: string, w: float, h: float, x: float, y: float, lock: bool, crop: array{t: float, r: float, b: float, l: float}, ratio: float}
     */
    public function normalisasiLogoMeta(mixed $meta, float $defaultWCm = 1.6, float $defaultHCm = 0.0): array
    {
        $m = is_array($meta) ? $meta : [];
        $wrapList = ['inline', 'square', 'tight', 'through', 'topBottom', 'behind', 'front'];
        $wrap = in_array((string) ($m['wrap'] ?? ''), $wrapList, true) ? (string) $m['wrap'] : 'inline';
        $c = is_array($m['crop'] ?? null) ? $m['crop'] : [];
        $pc = static fn (mixed $v): float => round(max(0.0, min(45.0, (float) ($v ?? 0))), 1);
        $w = round(max(0.3, min(10.0, (float) ($m['w'] ?? $defaultWCm))), 2);
        $hRaw = (float) ($m['h'] ?? $defaultHCm);
        $h = $hRaw > 0 ? round(max(0.3, min(10.0, $hRaw)), 2) : 0.0;
        $ratioRaw = (float) ($m['ratio'] ?? 0);

        return [
            'wrap' => $wrap,
            'w' => $w,
            'h' => $h,
            'x' => round(max(-10.0, min(18.0, (float) ($m['x'] ?? 0))), 2),
            'y' => round(max(-8.0, min(10.0, (float) ($m['y'] ?? 0))), 2),
            'lock' => array_key_exists('lock', $m) ? (bool) $m['lock'] : true,
            'crop' => [
                't' => $pc($c['t'] ?? 0),
                'r' => $pc($c['r'] ?? 0),
                'b' => $pc($c['b'] ?? 0),
                'l' => $pc($c['l'] ?? 0),
            ],
            'ratio' => $ratioRaw > 0.05 && $ratioRaw < 20.0 ? round($ratioRaw, 4) : 0.0,
        ];
    }

    /**
     * Normalisasi satu baris Nama Instansi Kop Surat termasuk Character Spacing (Scale %, Spacing Normal/Expanded/Condensed + pt, Position Normal/Raised/Lowered + pt).
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    public function normalisasiBarisInstansi(array $row, int $defaultUkuran = 13, string $defaultWarna = '#141A17'): ?array
    {
        $teks = trim((string) ($row['teks'] ?? ($row['text'] ?? '')));
        if ($teks === '') {
            return null;
        }
        $warnaRaw = (string) ($row['warna'] ?? ($row['color'] ?? $defaultWarna));
        $warna = preg_match('/^#[0-9a-fA-F]{6}$/', $warnaRaw) === 1 ? $warnaRaw : $defaultWarna;

        $scaleRaw = (int) round((float) ($row['scale'] ?? 100));
        $scale = max(50, min(200, $scaleRaw > 0 ? $scaleRaw : 100));

        $spModeRaw = strtolower(trim((string) ($row['spacing_mode'] ?? ($row['spacingMode'] ?? 'normal'))));
        $spacingMode = in_array($spModeRaw, ['normal', 'expanded', 'condensed'], true) ? $spModeRaw : 'normal';
        $spacingByRaw = (float) ($row['spacing_by'] ?? ($row['spacingBy'] ?? 0));
        $spacingBy = $spacingMode === 'normal'
            ? 0.0
            : round(max(0.0, min(30.0, $spacingByRaw)), 1);

        $posModeRaw = strtolower(trim((string) ($row['position_mode'] ?? ($row['positionMode'] ?? 'normal'))));
        $positionMode = in_array($posModeRaw, ['normal', 'raised', 'lowered'], true) ? $posModeRaw : 'normal';
        $positionByRaw = (float) ($row['position_by'] ?? ($row['positionBy'] ?? 0));
        $positionBy = $positionMode === 'normal'
            ? 0.0
            : round(max(0.0, min(20.0, $positionByRaw)), 1);

        $lineSpacingRaw = (float) ($row['line_spacing_pt'] ?? ($row['lineSpacingPt'] ?? 0));
        $lsMultRaw = (float) ($row['line_spacing_mult'] ?? ($row['lineSpacingMult'] ?? 0));
        $lsModeRaw = strtolower(trim((string) ($row['line_spacing_mode'] ?? ($row['lineSpacingMode'] ?? ''))));
        if (! in_array($lsModeRaw, ['auto', 'multiple', 'exact', 'at_least'], true)) {
            if ($lsMultRaw > 0) {
                $lsModeRaw = 'multiple';
            } elseif ($lineSpacingRaw >= 6.0) {
                $lsModeRaw = 'exact';
            } else {
                $lsModeRaw = 'auto';
            }
        }
        $ukuranNorm = round(max(6.0, min(40.0, (float) ($row['ukuran'] ?? ($row['size'] ?? $defaultUkuran)))), 1);
        $lineSpacingMult = $lsModeRaw === 'multiple'
            ? round(max(0.8, min(4.0, $lsMultRaw > 0 ? $lsMultRaw : 1.15)), 2)
            : 0.0;
        $lineSpacingPt = in_array($lsModeRaw, ['exact', 'at_least'], true)
            ? round(max(6.0, min(72.0, $lineSpacingRaw >= 6.0 ? $lineSpacingRaw : round($ukuranNorm * 1.2, 1))), 1)
            : 0.0;

        $spaceBeforeRaw = (float) ($row['space_before_pt'] ?? ($row['spaceBeforePt'] ?? 0));
        $spaceBeforePt = round(max(0.0, min(36.0, $spaceBeforeRaw)), 1);
        $spaceAfterRaw = (float) ($row['space_after_pt'] ?? ($row['spaceAfterPt'] ?? 0));
        $spaceAfterPt = round(max(0.0, min(36.0, $spaceAfterRaw)), 1);

        return [
            'teks' => mb_substr($teks, 0, 180),
            'font' => mb_substr(trim((string) ($row['font'] ?? 'Bookman Old Style')), 0, 60) ?: 'Bookman Old Style',
            'ukuran' => $ukuranNorm,
            'warna' => $warna,
            'bold' => ! array_key_exists('bold', $row) || ! empty($row['bold']),
            'italic' => ! empty($row['italic']),
            'underline' => ! empty($row['underline']),
            'scale' => $scale,
            'spacing_mode' => $spacingMode,
            'spacing_by' => $spacingBy,
            'position_mode' => $positionMode,
            'position_by' => $positionBy,
            'line_spacing_mode' => $lsModeRaw,
            'line_spacing_mult' => $lineSpacingMult,
            'line_spacing_pt' => $lineSpacingPt,
            'space_before_pt' => $spaceBeforePt,
            'space_after_pt' => $spaceAfterPt,
        ];
    }

    /**
     * Format array baris instansi untuk payload JavaScript RTFormatter (kop.rows).
     *
     * @param  array<int, array<string, mixed>>  $barisInstansi
     * @return array<int, array<string, mixed>>
     */
    public function barisInstansiUntukJs(array $barisInstansi): array
    {
        $out = [];
        foreach ($barisInstansi as $raw) {
            if (! is_array($raw)) {
                continue;
            }
            $b = $this->normalisasiBarisInstansi($raw);
            if ($b === null) {
                continue;
            }
            $out[] = [
                'text' => $b['teks'],
                'font' => $b['font'],
                'size' => (float) $b['ukuran'],
                'color' => $b['warna'],
                'bold' => (bool) $b['bold'],
                'italic' => (bool) $b['italic'],
                'underline' => (bool) $b['underline'],
                'scale' => (int) $b['scale'],
                'spacingMode' => (string) $b['spacing_mode'],
                'spacingBy' => (float) $b['spacing_by'],
                'positionMode' => (string) $b['position_mode'],
                'positionBy' => (float) $b['position_by'],
                'lineSpacingMode' => (string) $b['line_spacing_mode'],
                'lineSpacingMult' => (float) $b['line_spacing_mult'],
                'lineSpacingPt' => (float) $b['line_spacing_pt'],
                'spaceBeforePt' => (float) $b['space_before_pt'],
                'spaceAfterPt' => (float) $b['space_after_pt'],
            ];
        }

        return $out;
    }

    public static function kunciKopBidang(string $bidang, ?int $komisariatId = null): string
    {
        $bidang = WorkspaceDokumen::normalisasiUnit($bidang);

        return match ($bidang) {
            WorkspaceDokumen::UNIT_PA => self::KUNCI_KOP_PA,
            WorkspaceDokumen::UNIT_KOMISARIAT => ($komisariatId && $komisariatId > 0)
                ? self::KUNCI_KOP_KOMISARIAT.'_'.$komisariatId
                : self::KUNCI_KOP_KOMISARIAT,
            default => self::KUNCI_KOP_BPL,
        };
    }

    /**
     * Ambil konfigurasi Kop Surat untuk masing-masing unit ('bpl', 'pa', atau 'komisariat' / per komisariat).
     *
     * @return array<string, mixed>
     */
    public function kopSuratBidang(string $bidang = 'bpl', ?int $komisariatId = null): array
    {
        $bidang = WorkspaceDokumen::normalisasiUnit($bidang);
        $kunci = self::kunciKopBidang($bidang, $komisariatId);
        $saved = Pengaturan::ambilNilai($kunci, []);
        $saved = is_array($saved) ? $saved : [];
        $pakaiFallbackKom = false;
        if ($bidang === WorkspaceDokumen::UNIT_KOMISARIAT && $komisariatId && $saved === []) {
            $saved = Pengaturan::ambilNilai(self::KUNCI_KOP_KOMISARIAT, []);
            $saved = is_array($saved) ? $saved : [];
            $pakaiFallbackKom = true;
        }
        $legacyKop = Pengaturan::ambilNilai('KOP_SURAT', []);
        $legacyKop = is_array($legacyKop) ? $legacyKop : [];
        $wsSaved = Pengaturan::ambilNilai(self::KUNCI_HEADER_FOOTER, []);
        $wsSaved = is_array($wsSaved) ? $wsSaved : [];

        $komObj = ($bidang === WorkspaceDokumen::UNIT_KOMISARIAT && $komisariatId)
            ? Komisariat::find($komisariatId)
            : null;
        $defaultBaris3 = match ($bidang) {
            WorkspaceDokumen::UNIT_PA => 'BIDANG PEMBINAAN ANGGOTA',
            WorkspaceDokumen::UNIT_KOMISARIAT => $komObj ? strtoupper('PENGURUS '.$komObj->nama) : 'PENGURUS KOMISARIAT',
            default => 'BADAN PENGELOLA LATIHAN (BPL)',
        };

        $logoId = ! empty($saved['logo_berkas_id']) ? (int) $saved['logo_berkas_id'] : null;
        $logoBase64 = $this->gambarKeDataUri($logoId);
        if (! $logoBase64) {
            $logoPath = public_path('images/logo-bpl-hmi.png');
            $logoBase64 = is_file($logoPath)
                ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
                : null;
        }

        $logoKananId = ! empty($saved['logo_kanan_berkas_id']) ? (int) $saved['logo_kanan_berkas_id'] : null;
        $logoKananBase64 = $this->gambarKeDataUri($logoKananId);

        $stempelUnitId = ! empty($saved['stempel_berkas_id'])
            ? (int) $saved['stempel_berkas_id']
            : ($bidang === WorkspaceDokumen::UNIT_BPL && ! empty($wsSaved['stempel_berkas_id']) ? (int) $wsSaved['stempel_berkas_id'] : null);
        $stempelUnitBase64 = $this->gambarKeDataUri($stempelUnitId);

        $bismillahId = array_key_exists('bismillah_berkas_id', $saved)
            ? (! empty($saved['bismillah_berkas_id']) ? (int) $saved['bismillah_berkas_id'] : null)
            : ($bidang === WorkspaceDokumen::UNIT_BPL && ! empty($wsSaved['bismillah_berkas_id']) ? (int) $wsSaved['bismillah_berkas_id'] : null);
        $bismillahBase64 = $this->gambarKeDataUri($bismillahId);
        $bismillahShow = array_key_exists('bismillah_show', $saved)
            ? (bool) $saved['bismillah_show']
            : (array_key_exists('tampilkan_bismillah', $wsSaved) ? (bool) $wsSaved['tampilkan_bismillah'] : true);
        $bismillahSizePt = max(10, min(60, (int) ($saved['bismillah_size_pt'] ?? 22)));
        $bismillahWidthCm = round(max(1.5, min(16.0, (float) ($saved['bismillah_width_cm'] ?? round(((int) ($wsSaved['bismillah_width'] ?? 200)) / 37.795, 2)))), 2);

        // BPL mewarisi data legacy KOP_SURAT jika KOP_SURAT_BPL belum pernah disimpan tersendiri
        $fallback = $bidang === 'bpl' ? $legacyKop : [];

        $baris1 = $saved['baris1'] ?? $fallback['baris1'] ?? 'HIMPUNAN MAHASISWA ISLAM (HMI)';
        $baris2 = $saved['baris2'] ?? $fallback['baris2'] ?? 'CABANG (PERSIAPAN) KABUPATEN BEKASI';
        $baris3 = ($pakaiFallbackKom && $komObj && strtoupper(trim((string) ($saved['baris3'] ?? ''))) === 'PENGURUS KOMISARIAT')
            ? $defaultBaris3
            : ($saved['baris3'] ?? $fallback['baris3'] ?? $defaultBaris3);
        $alamat = $saved['alamat'] ?? $fallback['alamat'] ?? ($komObj && $komObj->kampus ? 'Sekretariat '.$komObj->nama.' — '.$komObj->kampus : 'Sekretariat HMI Cabang (P) Kabupaten Bekasi, Jawa Barat');
        $kontak = $saved['kontak'] ?? $fallback['kontak'] ?? 'Email: sekretariat@hmi-kabbekasi.or.id';
        $kota = $saved['kota'] ?? 'Kabupaten Bekasi';
        $kodeUnit = $saved['kode_unit'] ?? strtoupper($bidang === 'komisariat' ? 'KOM' : $bidang);

        $barisInstansiRaw = is_array($saved['baris_instansi'] ?? null) && $saved['baris_instansi'] !== []
            ? array_values($saved['baris_instansi'])
            : [
                ['teks' => $baris1, 'font' => 'Bookman Old Style', 'ukuran' => 14, 'warna' => '#0B3B21', 'bold' => true, 'italic' => false, 'underline' => false],
                ['teks' => $baris2, 'font' => 'Bookman Old Style', 'ukuran' => 12, 'warna' => '#141A17', 'bold' => true, 'italic' => false, 'underline' => false],
                ['teks' => $baris3, 'font' => 'Bookman Old Style', 'ukuran' => 11, 'warna' => '#141A17', 'bold' => true, 'italic' => false, 'underline' => false],
            ];
        $barisInstansi = [];
        foreach ($barisInstansiRaw as $biIdx => $biRow) {
            if (! is_array($biRow)) {
                continue;
            }
            $norm = $this->normalisasiBarisInstansi($biRow, $biIdx === 0 ? 14 : ($biIdx === 1 ? 12 : 11));
            if ($norm !== null) {
                $barisInstansi[] = $norm;
            }
        }
        if ($pakaiFallbackKom && $komObj) {
            foreach ($barisInstansi as &$biRow) {
                $tUpper = strtoupper(trim((string) ($biRow['teks'] ?? '')));
                if ($tUpper === 'PENGURUS KOMISARIAT' || $tUpper === 'KOMISARIAT') {
                    $biRow['teks'] = $defaultBaris3;
                }
            }
            unset($biRow);
        }

        // Migrasi otomatis satu kali: satukan Alamat sekretariat & Kontak ke baris_instansi agar semua baris punya fitur tipografi penuh
        $barisTerpaduSudah = ! empty($saved['baris_terpadu']);
        if (! $barisTerpaduSudah) {
            $sudahAda = array_map(
                static fn (array $r): string => mb_strtolower(trim((string) ($r['teks'] ?? ''))),
                $barisInstansi
            );
            foreach ([$alamat, $kontak] as $extraStr) {
                $extraLines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $extraStr) ?: []));
                foreach ($extraLines as $exLine) {
                    $exKey = mb_strtolower($exLine);
                    if ($exKey === '' || in_array($exKey, $sudahAda, true)) {
                        continue;
                    }
                    $normExtra = $this->normalisasiBarisInstansi([
                        'teks' => $exLine,
                        'font' => 'Tahoma',
                        'ukuran' => 8.5,
                        'warna' => '#333333',
                        'bold' => false,
                        'italic' => false,
                        'underline' => false,
                        'space_before_pt' => 1.0,
                        'space_after_pt' => 0.0,
                    ], 8.5);
                    if ($normExtra !== null) {
                        $barisInstansi[] = $normExtra;
                        $sudahAda[] = $exKey;
                    }
                }
            }
        }

        $logoW = max(28, min(180, (int) ($saved['logo_width'] ?? 58)));
        $logoH = max(28, min(180, (int) ($saved['logo_height'] ?? 58)));
        $logoLeftMeta = $this->normalisasiLogoMeta(
            $saved['logo_left_meta'] ?? [
                'wrap' => 'inline',
                'w' => round($logoW / 37.795, 2),
                'h' => 0,
                'x' => round(((int) ($saved['logo_x'] ?? 0)) / 37.795, 2),
                'y' => round(((int) ($saved['logo_y'] ?? 0)) / 37.795, 2),
            ],
            round($logoW / 37.795, 2),
            0.0
        );
        $logoKananW = max(28, min(180, (int) ($saved['logo_kanan_width'] ?? 58)));
        $logoRightMeta = $this->normalisasiLogoMeta(
            $saved['logo_right_meta'] ?? [
                'wrap' => 'inline',
                'w' => round($logoKananW / 37.795, 2),
                'h' => 0,
                'x' => 0,
                'y' => 0,
            ],
            round($logoKananW / 37.795, 2),
            0.0
        );

        $kopHtml = trim((string) ($saved['kop_html'] ?? ''));
        if ($kopHtml === '' || ! $barisTerpaduSudah) {
            $kopHtml = $this->buatKopHtmlDariBaris($barisInstansi, $alamat, $kontak, true);
        }

        $garisGaya = in_array((string) ($saved['garis_gaya'] ?? ''), ['tebal_tipis', 'ganda', 'tunggal', 'tanpa'], true)
            ? (string) $saved['garis_gaya']
            : 'tebal_tipis';
        $garisWarna = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($saved['garis_warna'] ?? '')) === 1
            ? (string) $saved['garis_warna']
            : '#000000';

        return [
            'bidang' => $bidang,
            'baris1' => $baris1,
            'baris2' => $baris2,
            'baris3' => $baris3,
            'baris_instansi' => $barisInstansi,
            'baris_terpadu' => true,
            'alamat' => $alamat,
            'kontak' => $kontak,
            'kota' => $kota,
            'kode_unit' => $kodeUnit,
            'kop_html' => $kopHtml,
            'logo_berkas_id' => $logoId,
            'logo_base64' => $logoBase64,
            'logo_width' => $logoW,
            'logo_height' => $logoH,
            'logo_x' => max(-260, min(540, (int) ($saved['logo_x'] ?? 0))),
            'logo_y' => max(-140, min(280, (int) ($saved['logo_y'] ?? 0))),
            'logo_z' => ((int) ($saved['logo_z'] ?? 10)) === 1 ? 1 : 10,
            'logo_left_meta' => $logoLeftMeta,
            'logo_kanan_berkas_id' => $logoKananId,
            'logo_kanan_base64' => $logoKananBase64,
            'logo_kanan_width' => $logoKananW,
            'logo_kanan_height' => max(28, min(180, (int) ($saved['logo_kanan_height'] ?? 58))),
            'logo_right_meta' => $logoRightMeta,
            'stempel_berkas_id' => $stempelUnitId,
            'stempel_base64' => $stempelUnitBase64,
            'bismillah_show' => $bismillahShow,
            'bismillah_size_pt' => $bismillahSizePt,
            'bismillah_width_cm' => $bismillahWidthCm,
            'bismillah_berkas_id' => $bismillahId,
            'bismillah_base64' => $bismillahBase64,
            'garis_gaya' => $garisGaya,
            'garis_atas_px' => max(1, min(8, (int) ($saved['garis_atas_px'] ?? 3))),
            'garis_bawah_px' => max(0, min(6, (int) ($saved['garis_bawah_px'] ?? 1))),
            'garis_jarak_px' => max(1, min(8, (int) ($saved['garis_jarak_px'] ?? 2))),
            'garis_warna' => $garisWarna,
            'garis_kiri_px' => max(0, min(450, (int) ($saved['garis_kiri_px'] ?? 0))),
            'garis_lebar_pct' => max(10, min(100, (int) ($saved['garis_lebar_pct'] ?? 100))),
            'berkas_id' => ! empty($saved['berkas_id']) ? (int) $saved['berkas_id'] : (! empty($fallback['berkas_id']) ? (int) $fallback['berkas_id'] : null),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $barisInstansi
     */
    public function buatKopHtmlDariBaris(array $barisInstansi, string $alamat, string $kontak, bool $barisTerpadu = false): string
    {
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $kopHtml = '';
        $existingLower = [];
        foreach ($barisInstansi as $rawBi) {
            if (! is_array($rawBi)) {
                continue;
            }
            $bi = $this->normalisasiBarisInstansi($rawBi, 12);
            if ($bi === null) {
                continue;
            }
            $teks = $bi['teks'];
            $existingLower[] = mb_strtolower(trim($teks));
            $font = $bi['font'];
            $ukuran = $bi['ukuran'];
            $warna = $bi['warna'];
            $spBefore = (float) ($bi['space_before_pt'] ?? 0);
            $spAfter = (float) ($bi['space_after_pt'] ?? 0);
            $lsMode = (string) ($bi['line_spacing_mode'] ?? 'auto');
            $lsMult = (float) ($bi['line_spacing_mult'] ?? 0);
            $lsPt = (float) ($bi['line_spacing_pt'] ?? 0);
            $lineCss = '1.05';
            if ($lsMode === 'multiple' && $lsMult >= 0.8) {
                $lineCss = (string) $lsMult;
            } elseif ($lsMode === 'exact' && $lsPt >= 6.0) {
                $lineCss = $lsPt.'pt';
            } elseif ($lsMode === 'at_least' && $lsPt >= 6.0) {
                $lineCss = max(round($ukuran * 1.05, 1), $lsPt).'pt';
            }
            $st = 'text-align: center; margin: '.$spBefore.'pt 0 '.$spAfter.'pt 0; line-height: '.$lineCss.'; font-family: \''.$e($font).'\', serif; font-size: '.$ukuran.'pt; color: '.$warna.';';
            if ($bi['bold']) {
                $st .= ' font-weight: bold;';
            }
            if ($bi['italic']) {
                $st .= ' font-style: italic;';
            }
            if ($bi['underline']) {
                $st .= ' text-decoration: underline;';
            }
            if ($bi['spacing_mode'] === 'expanded' && $bi['spacing_by'] > 0) {
                $st .= ' letter-spacing: '.$bi['spacing_by'].'pt; padding-left: '.$bi['spacing_by'].'pt;';
            } elseif ($bi['spacing_mode'] === 'condensed' && $bi['spacing_by'] > 0) {
                $st .= ' letter-spacing: -'.$bi['spacing_by'].'pt;';
            }
            if ($bi['position_mode'] === 'raised' && $bi['position_by'] > 0) {
                $st .= ' position: relative; top: -'.$bi['position_by'].'pt;';
            } elseif ($bi['position_mode'] === 'lowered' && $bi['position_by'] > 0) {
                $st .= ' position: relative; top: '.$bi['position_by'].'pt;';
            }
            $inner = $e($teks);
            if ($bi['scale'] !== 100) {
                $sx = round($bi['scale'] / 100, 3);
                $inner = '<span style="display: inline-block; transform: scaleX('.$sx.'); transform-origin: center center;">'.$inner.'</span>';
            }
            $kopHtml .= '<p style="'.$st.'">'.$inner.'</p>';
        }
        if (! $barisTerpadu) {
            $meta = array_values(array_filter(
                [trim($alamat), trim($kontak)],
                static fn (string $v): bool => $v !== '' && ! in_array(mb_strtolower($v), $existingLower, true)
            ));
            if ($meta !== []) {
                $kopHtml .= '<p style="text-align: center; margin: 2px 0 0; font-size: 9pt; color: #526058;">'.$e(implode(' · ', $meta)).'</p>';
            }
        }

        return $kopHtml;
    }

    public function buatKopHtmlBawaan(string $baris1, string $baris2, string $baris3, string $alamat, string $kontak): string
    {
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $b3Lines = implode('<br>', array_map($e, preg_split('/\r\n|\r|\n/', trim($baris3)) ?: [$baris3]));

        return '<p style="text-align: center; margin: 0 0 2px; font-weight: bold; font-size: 14px; color: #0B3B21;">'.$e($baris1).'</p>'
            .'<p style="text-align: center; margin: 0 0 2px; font-weight: bold; font-size: 12px; color: #141A17;">'.$e($baris2).'</p>'
            .'<p style="text-align: center; margin: 0 0 3px; font-weight: bold; font-size: 11px; color: #141A17;">'.$b3Lines.'</p>'
            .'<p style="text-align: center; margin: 0; font-size: 9.5px; color: #526058;">'.$e($alamat).' &middot; '.$e($kontak).'</p>';
    }

    /**
     * Simpan pengaturan Kop Surat khusus unit (bpl, pa, atau komisariat) beserta logo kiri/kanan, stempel, & baris instansi.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, ?UploadedFile>  $files
     */
    public function simpanKopSuratBidang(string $bidang, array $data, array $files, User $aktor, ?int $komisariatId = null): void
    {
        $bidang = WorkspaceDokumen::normalisasiUnit($bidang);
        $kunci = self::kunciKopBidang($bidang, $komisariatId);
        $lama = Pengaturan::where('kunci', $kunci)->first()?->nilai ?? [];
        if ($bidang === WorkspaceDokumen::UNIT_KOMISARIAT && $komisariatId && $lama === []) {
            $lama = Pengaturan::where('kunci', self::KUNCI_KOP_KOMISARIAT)->first()?->nilai ?? [];
        }

        $logoId = ! empty($lama['logo_berkas_id']) ? (int) $lama['logo_berkas_id'] : null;
        if (! empty($data['hapus_logo'])) {
            if ($logoId && ! $this->berkasDipakaiPengaturanLain($logoId, $kunci, 'logo_berkas_id', false)) {
                $this->berkasService->hapus(Berkas::find($logoId));
            }
            $logoId = null;
        } elseif (! empty($files['logo']) && $files['logo'] instanceof UploadedFile) {
            $baru = $this->berkasService->simpanGambar($files['logo'], $aktor, 'logo');
            if ($logoId && ! $this->berkasDipakaiPengaturanLain($logoId, $kunci, 'logo_berkas_id', false)) {
                $this->berkasService->hapus(Berkas::find($logoId));
            }
            $logoId = $baru->id;
        }

        $logoKananId = ! empty($lama['logo_kanan_berkas_id']) ? (int) $lama['logo_kanan_berkas_id'] : null;
        if (! empty($data['hapus_logo_kanan'])) {
            if ($logoKananId && ! $this->berkasDipakaiPengaturanLain($logoKananId, $kunci, 'logo_kanan_berkas_id', false)) {
                $this->berkasService->hapus(Berkas::find($logoKananId));
            }
            $logoKananId = null;
        } elseif (! empty($files['logo_kanan']) && $files['logo_kanan'] instanceof UploadedFile) {
            $baruKanan = $this->berkasService->simpanGambar($files['logo_kanan'], $aktor, 'logo_kanan');
            if ($logoKananId && ! $this->berkasDipakaiPengaturanLain($logoKananId, $kunci, 'logo_kanan_berkas_id', false)) {
                $this->berkasService->hapus(Berkas::find($logoKananId));
            }
            $logoKananId = $baruKanan->id;
        }

        $wsLama = Pengaturan::where('kunci', self::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];
        $stempelUnitId = ! empty($lama['stempel_berkas_id'])
            ? (int) $lama['stempel_berkas_id']
            : ($bidang === WorkspaceDokumen::UNIT_BPL && ! empty($wsLama['stempel_berkas_id']) ? (int) $wsLama['stempel_berkas_id'] : null);
        if (! empty($data['hapus_stempel_unit'])) {
            if ($stempelUnitId && ! $this->berkasDipakaiPengaturanLain($stempelUnitId, $kunci, 'stempel_berkas_id', $bidang === WorkspaceDokumen::UNIT_BPL)) {
                $this->berkasService->hapus(Berkas::find($stempelUnitId));
            }
            $stempelUnitId = null;
        } elseif (! empty($files['stempel_unit']) && $files['stempel_unit'] instanceof UploadedFile) {
            $baruSt = $this->berkasService->simpanGambar($files['stempel_unit'], $aktor, 'stempel_unit');
            if ($stempelUnitId && ! $this->berkasDipakaiPengaturanLain($stempelUnitId, $kunci, 'stempel_berkas_id', $bidang === WorkspaceDokumen::UNIT_BPL)) {
                $this->berkasService->hapus(Berkas::find($stempelUnitId));
            }
            $stempelUnitId = $baruSt->id;
        }

        $bismillahId = array_key_exists('bismillah_berkas_id', $lama)
            ? (! empty($lama['bismillah_berkas_id']) ? (int) $lama['bismillah_berkas_id'] : null)
            : ($bidang === WorkspaceDokumen::UNIT_BPL && ! empty($wsLama['bismillah_berkas_id']) ? (int) $wsLama['bismillah_berkas_id'] : null);
        if (! empty($data['hapus_bismillah'])) {
            if ($bismillahId && ! $this->berkasDipakaiPengaturanLain($bismillahId, $kunci, 'bismillah_berkas_id', $bidang === WorkspaceDokumen::UNIT_BPL)) {
                $this->berkasService->hapus(Berkas::find($bismillahId));
            }
            $bismillahId = null;
        } elseif (! empty($files['bismillah']) && $files['bismillah'] instanceof UploadedFile) {
            $baruBism = $this->berkasService->simpanGambar($files['bismillah'], $aktor, 'bismillah');
            if ($bismillahId && ! $this->berkasDipakaiPengaturanLain($bismillahId, $kunci, 'bismillah_berkas_id', $bidang === WorkspaceDokumen::UNIT_BPL)) {
                $this->berkasService->hapus(Berkas::find($bismillahId));
            }
            $bismillahId = $baruBism->id;
        }

        $berkasId = ! empty($lama['berkas_id']) ? (int) $lama['berkas_id'] : null;
        if (! empty($files['berkas_kop']) && $files['berkas_kop'] instanceof UploadedFile) {
            $baruDoc = $this->berkasService->simpanDocx($files['berkas_kop'], $aktor, 'berkas_kop');
            if ($berkasId) {
                $this->berkasService->hapus(Berkas::find($berkasId));
            }
            $berkasId = $baruDoc->id;
        }

        $defaultB3 = match ($bidang) {
            WorkspaceDokumen::UNIT_PA => 'BIDANG PEMBINAAN ANGGOTA',
            WorkspaceDokumen::UNIT_KOMISARIAT => 'PENGURUS KOMISARIAT',
            default => 'BADAN PENGELOLA LATIHAN (BPL)',
        };

        $barisInstansi = null;
        $rawBaris = $data['baris_instansi'] ?? null;
        if (is_string($rawBaris) && $rawBaris !== '') {
            $decodedBaris = json_decode($rawBaris, true);
            $rawBaris = is_array($decodedBaris) ? $decodedBaris : null;
        }
        if (is_array($rawBaris) && $rawBaris !== []) {
            $barisInstansi = [];
            foreach ($rawBaris as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $norm = $this->normalisasiBarisInstansi($row, 13);
                if ($norm !== null) {
                    $barisInstansi[] = $norm;
                }
            }
        }

        $isUnified = ! empty($data['baris_terpadu']);
        $baris1 = trim((string) ($data['baris1'] ?? ($barisInstansi[0]['teks'] ?? ($lama['baris1'] ?? 'HIMPUNAN MAHASISWA ISLAM (HMI)'))));
        $baris2 = trim((string) ($data['baris2'] ?? ($barisInstansi[1]['teks'] ?? ($lama['baris2'] ?? 'CABANG (PERSIAPAN) KABUPATEN BEKASI'))));
        $baris3 = trim((string) ($data['baris3'] ?? ($barisInstansi[2]['teks'] ?? ($lama['baris3'] ?? $defaultB3))));
        $alamat = $isUnified
            ? trim((string) ($data['alamat'] ?? ''))
            : trim((string) ($data['alamat'] ?? ($lama['alamat'] ?? 'Sekretariat HMI Cabang (P) Kabupaten Bekasi, Jawa Barat')));
        $kontak = $isUnified
            ? trim((string) ($data['kontak'] ?? ''))
            : trim((string) ($data['kontak'] ?? ($lama['kontak'] ?? 'Email: sekretariat@hmi-kabbekasi.or.id')));
        $kota = trim((string) ($data['kota'] ?? ($lama['kota'] ?? 'Kabupaten Bekasi')));
        $kodeUnit = strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($data['kode_unit'] ?? ($lama['kode_unit'] ?? ($bidang === 'komisariat' ? 'KOM' : $bidang)))) ?: 'BPL', 0, 16));

        $finalBaris = $barisInstansi !== null && $barisInstansi !== []
            ? $barisInstansi
            : (is_array($lama['baris_instansi'] ?? null) && $lama['baris_instansi'] !== [] && ! isset($data['baris1'])
                ? $lama['baris_instansi']
                : [
                    ['teks' => $baris1, 'font' => 'Bookman Old Style', 'ukuran' => 14, 'warna' => '#0B3B21', 'bold' => true, 'italic' => false, 'underline' => false],
                    ['teks' => $baris2, 'font' => 'Bookman Old Style', 'ukuran' => 12, 'warna' => '#141A17', 'bold' => true, 'italic' => false, 'underline' => false],
                    ['teks' => $baris3, 'font' => 'Bookman Old Style', 'ukuran' => 11, 'warna' => '#141A17', 'bold' => true, 'italic' => false, 'underline' => false],
                ]);
        if (! $isUnified) {
            $sudahAda = array_map(
                static fn (array $r): string => mb_strtolower(trim((string) ($r['teks'] ?? ''))),
                $finalBaris
            );
            foreach ([$alamat, $kontak] as $extraStr) {
                $extraLines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $extraStr) ?: []));
                foreach ($extraLines as $exLine) {
                    $exKey = mb_strtolower($exLine);
                    if ($exKey === '' || in_array($exKey, $sudahAda, true)) {
                        continue;
                    }
                    $normExtra = $this->normalisasiBarisInstansi([
                        'teks' => $exLine,
                        'font' => 'Tahoma',
                        'ukuran' => 8.5,
                        'warna' => '#333333',
                        'bold' => false,
                        'italic' => false,
                        'underline' => false,
                        'space_before_pt' => 1.0,
                        'space_after_pt' => 0.0,
                    ], 8.5);
                    if ($normExtra !== null) {
                        $finalBaris[] = $normExtra;
                        $sudahAda[] = $exKey;
                    }
                }
            }
        }
        $kopHtml = $this->buatKopHtmlDariBaris($finalBaris, $alamat, $kontak, true);

        $logoLeftMetaInput = $data['logo_left_meta'] ?? null;
        if (is_string($data['logo_left_meta_json'] ?? null) && $data['logo_left_meta_json'] !== '') {
            $decodedL = json_decode($data['logo_left_meta_json'], true);
            if (is_array($decodedL)) {
                $logoLeftMetaInput = $decodedL;
            }
        }
        if ($logoLeftMetaInput === null) {
            $logoLeftMetaInput = is_array($lama['logo_left_meta'] ?? null) ? $lama['logo_left_meta'] : ['wrap' => 'inline'];
            if (isset($data['logo_width']) && $data['logo_width'] !== null && $data['logo_width'] !== '') {
                $logoLeftMetaInput['w'] = round(((int) $data['logo_width']) / 37.795, 2);
            }
            if (isset($data['logo_x']) && $data['logo_x'] !== null && $data['logo_x'] !== '') {
                $logoLeftMetaInput['x'] = round(((int) $data['logo_x']) / 37.795, 2);
            }
            if (isset($data['logo_y']) && $data['logo_y'] !== null && $data['logo_y'] !== '') {
                $logoLeftMetaInput['y'] = round(((int) $data['logo_y']) / 37.795, 2);
            }
        }
        $logoLeftMeta = $this->normalisasiLogoMeta(
            $logoLeftMetaInput,
            round(((int) ($data['logo_width'] ?? ($lama['logo_width'] ?? 58))) / 37.795, 2),
            0.0
        );

        $logoRightMetaInput = $data['logo_right_meta'] ?? null;
        if (is_string($data['logo_right_meta_json'] ?? null) && $data['logo_right_meta_json'] !== '') {
            $decodedR = json_decode($data['logo_right_meta_json'], true);
            if (is_array($decodedR)) {
                $logoRightMetaInput = $decodedR;
            }
        }
        if ($logoRightMetaInput === null) {
            $logoRightMetaInput = is_array($lama['logo_right_meta'] ?? null) ? $lama['logo_right_meta'] : ['wrap' => 'inline'];
            if (isset($data['logo_kanan_width']) && $data['logo_kanan_width'] !== null && $data['logo_kanan_width'] !== '') {
                $logoRightMetaInput['w'] = round(((int) $data['logo_kanan_width']) / 37.795, 2);
            }
        }
        $logoRightMeta = $this->normalisasiLogoMeta(
            $logoRightMetaInput,
            round(((int) ($data['logo_kanan_width'] ?? ($lama['logo_kanan_width'] ?? 58))) / 37.795, 2),
            0.0
        );

        $logoWidthPx = max(28, min(180, (int) round($logoLeftMeta['w'] * 37.795)));
        $logoHeightPx = $logoLeftMeta['h'] > 0
            ? max(28, min(180, (int) round($logoLeftMeta['h'] * 37.795)))
            : max(28, min(180, (int) ($data['logo_height'] ?? ($lama['logo_height'] ?? $logoWidthPx))));
        $logoXPx = max(-260, min(540, (int) round($logoLeftMeta['x'] * 37.795)));
        $logoYPx = max(-140, min(280, (int) round($logoLeftMeta['y'] * 37.795)));
        $logoZ = $logoLeftMeta['wrap'] === 'behind' ? 1 : (((int) ($data['logo_z'] ?? ($lama['logo_z'] ?? 10))) === 1 ? 1 : 10);

        $logoKananWidthPx = max(28, min(180, (int) round($logoRightMeta['w'] * 37.795)));
        $logoKananHeightPx = $logoRightMeta['h'] > 0
            ? max(28, min(180, (int) round($logoRightMeta['h'] * 37.795)))
            : max(28, min(180, (int) ($data['logo_kanan_height'] ?? ($lama['logo_kanan_height'] ?? $logoKananWidthPx))));

        $bismillahShow = array_key_exists('bismillah_show', $data)
            ? (bool) $data['bismillah_show']
            : (bool) ($lama['bismillah_show'] ?? ($wsLama['tampilkan_bismillah'] ?? true));
        $bismillahSizePt = max(10, min(60, (int) ($data['bismillah_size_pt'] ?? ($lama['bismillah_size_pt'] ?? 22))));
        $bismillahWidthCm = round(max(1.5, min(16.0, (float) ($data['bismillah_width_cm'] ?? ($lama['bismillah_width_cm'] ?? 5.5)))), 2);

        $gayaIn = isset($data['garis_gaya']) ? (string) $data['garis_gaya'] : '';
        $garisGaya = in_array($gayaIn, ['tebal_tipis', 'ganda', 'tunggal', 'tanpa'], true)
            ? $gayaIn
            : ($lama['garis_gaya'] ?? 'tebal_tipis');
        $garisWarna = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($data['garis_warna'] ?? '')) === 1
            ? (string) $data['garis_warna']
            : ($lama['garis_warna'] ?? '#000000');

        $nilai = [
            'baris1' => $baris1,
            'baris2' => $baris2,
            'baris3' => $baris3,
            'baris_instansi' => $finalBaris,
            'baris_terpadu' => true,
            'alamat' => $alamat,
            'kontak' => $kontak,
            'kota' => $kota,
            'kode_unit' => $kodeUnit,
            'kop_html' => $kopHtml,
            'logo_berkas_id' => $logoId,
            'logo_width' => $logoWidthPx,
            'logo_height' => $logoHeightPx,
            'logo_x' => $logoXPx,
            'logo_y' => $logoYPx,
            'logo_z' => $logoZ,
            'logo_left_meta' => $logoLeftMeta,
            'logo_kanan_berkas_id' => $logoKananId,
            'logo_kanan_width' => $logoKananWidthPx,
            'logo_kanan_height' => $logoKananHeightPx,
            'logo_right_meta' => $logoRightMeta,
            'stempel_berkas_id' => $stempelUnitId,
            'bismillah_show' => $bismillahShow,
            'bismillah_size_pt' => $bismillahSizePt,
            'bismillah_width_cm' => $bismillahWidthCm,
            'bismillah_berkas_id' => $bismillahId,
            'garis_gaya' => $garisGaya,
            'garis_atas_px' => max(1, min(8, (int) ($data['garis_atas_px'] ?? ($lama['garis_atas_px'] ?? 3)))),
            'garis_bawah_px' => max(0, min(6, (int) ($data['garis_bawah_px'] ?? ($lama['garis_bawah_px'] ?? 1)))),
            'garis_jarak_px' => max(1, min(8, (int) ($data['garis_jarak_px'] ?? ($lama['garis_jarak_px'] ?? 2)))),
            'garis_warna' => $garisWarna,
            'garis_kiri_px' => max(0, min(450, (int) ($data['garis_kiri_px'] ?? ($lama['garis_kiri_px'] ?? 0)))),
            'garis_lebar_pct' => max(10, min(100, (int) ($data['garis_lebar_pct'] ?? ($lama['garis_lebar_pct'] ?? 100)))),
            'berkas_id' => $berkasId,
            'diperbarui_at' => now()->toIso8601String(),
        ];

        Pengaturan::updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => $nilai, 'updated_by' => $aktor->id]
        );

        // Sinkronisasi legacy KOP_SURAT & WORKSPACE_HEADER_FOOTER untuk kompatibilitas modul lain
        if ($bidang === 'bpl') {
            $lamaKop = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai ?? [];
            Pengaturan::updateOrCreate(
                ['kunci' => 'KOP_SURAT'],
                [
                    'nilai' => array_merge($lamaKop, [
                        'baris1' => $nilai['baris1'],
                        'baris2' => $nilai['baris2'],
                        'baris3' => $nilai['baris3'],
                        'alamat' => $nilai['alamat'] !== '' ? $nilai['alamat'] : (string) ($finalBaris[3]['teks'] ?? ''),
                        'kontak' => $nilai['kontak'] !== '' ? $nilai['kontak'] : (string) ($finalBaris[4]['teks'] ?? ''),
                        'berkas_id' => $berkasId ?? ($lamaKop['berkas_id'] ?? null),
                        'diperbarui_at' => now()->toIso8601String(),
                    ]),
                    'updated_by' => $aktor->id,
                ]
            );

            $wsSync = array_merge($wsLama, [
                'tampilkan_bismillah' => $nilai['bismillah_show'],
                'bismillah_berkas_id' => $nilai['bismillah_berkas_id'],
                'bismillah_width' => max(60, min(520, (int) round($nilai['bismillah_width_cm'] * 37.795))),
            ]);
            if ($stempelUnitId !== null || ! empty($data['hapus_stempel_unit'])) {
                $wsSync['stempel_berkas_id'] = $stempelUnitId;
            }
            Pengaturan::updateOrCreate(
                ['kunci' => self::KUNCI_HEADER_FOOTER],
                ['nilai' => $wsSync, 'updated_by' => $aktor->id]
            );
        }
    }

    /**
     * Tentukan unit Kop Surat otomatis ('bpl', 'pa', atau 'komisariat') berdasarkan dokumen / sumbernya.
     */
    public function tentukanKopOtomatis(string $jenis, string $sumberTipe = WorkspaceDokumen::SUMBER_TEMPLATE, int $sumberId = 0): string
    {
        if (in_array($sumberTipe, [WorkspaceDokumen::SUMBER_DOKUMEN_LK1, WorkspaceDokumen::SUMBER_BALASAN_DELEGASI], true)) {
            return WorkspaceDokumen::UNIT_KOMISARIAT;
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MASUK) {
            return WorkspaceDokumen::UNIT_BPL;
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_KELULUSAN) {
            return WorkspaceDokumen::UNIT_BPL;
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN && $sumberId > 0) {
            $a = Agenda::find($sumberId);

            return match ($a?->pembuat_role) {
                User::ROLE_ADMIN_PA => WorkspaceDokumen::UNIT_PA,
                User::ROLE_KOMISARIAT => WorkspaceDokumen::UNIT_KOMISARIAT,
                default => WorkspaceDokumen::UNIT_BPL,
            };
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_MANDIRI && $sumberId > 0) {
            $doc = WorkspaceDokumen::where('jenis', $jenis)
                ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
                ->where('sumber_id', $sumberId)
                ->first();
            if ($doc) {
                return WorkspaceDokumen::normalisasiUnit($doc->unit);
            }
        }
        if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER, WorkspaceDokumen::JENIS_SK_KELULUSAN], true)) {
            return 'bpl';
        }
        if (in_array($jenis, [WorkspaceDokumen::JENIS_LK1_PROPOSAL, WorkspaceDokumen::JENIS_LK1_PANITIA, WorkspaceDokumen::JENIS_LK1_KONSEP, WorkspaceDokumen::JENIS_LK1_LAPORAN, WorkspaceDokumen::JENIS_PERMOHONAN_SK_SC_OC], true)) {
            return WorkspaceDokumen::UNIT_KOMISARIAT;
        }
        if ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT) {
            if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $sumberId > 0) {
                $m = SuratMandat::find($sumberId);

                return ($m && $m->adalahWewenangBpl()) ? 'bpl' : 'pa';
            }

            return 'pa';
        }
        if ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA) {
            if ($sumberTipe === WorkspaceDokumen::SUMBER_PENGAJUAN_LK1) {
                return WorkspaceDokumen::UNIT_PA;
            }
            if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA && $sumberId > 0) {
                $a = Agenda::find($sumberId);

                return match ($a?->pembuat_role) {
                    User::ROLE_ADMIN_PA => WorkspaceDokumen::UNIT_PA,
                    User::ROLE_KOMISARIAT => WorkspaceDokumen::UNIT_KOMISARIAT,
                    default => WorkspaceDokumen::UNIT_BPL,
                };
            }
        }

        return 'bpl';
    }

    /**
     * Ambil seluruh konfigurasi Header Terkunci & Preset Footer (mendukung 3 Unit: BPL, Bidang Pembinaan Anggota, Komisariat).
     *
     * @return array<string, mixed>
     */
    public function headerFooter(?string $kopTipe = null, ?int $komisariatId = null): array
    {
        $bidang = WorkspaceDokumen::normalisasiUnit($kopTipe);
        $kopPa = $this->kopSuratBidang(WorkspaceDokumen::UNIT_PA);
        $kopBpl = $this->kopSuratBidang(WorkspaceDokumen::UNIT_BPL);
        $kopKom = $this->kopSuratBidang(WorkspaceDokumen::UNIT_KOMISARIAT, $komisariatId);
        $kopAktif = match ($bidang) {
            WorkspaceDokumen::UNIT_PA => $kopPa,
            WorkspaceDokumen::UNIT_KOMISARIAT => $kopKom,
            default => $kopBpl,
        };
        $wsSaved = Pengaturan::ambilNilai(self::KUNCI_HEADER_FOOTER, []);
        $wsSaved = is_array($wsSaved) ? $wsSaved : [];

        $bismillahId = ! empty($kopAktif['bismillah_berkas_id']) ? (int) $kopAktif['bismillah_berkas_id'] : null;
        $stempelId = ! empty($kopAktif['stempel_berkas_id']) ? (int) $kopAktif['stempel_berkas_id'] : null;
        $ttdKetuaId = ! empty($wsSaved['ttd_ketua_berkas_id']) ? (int) $wsSaved['ttd_ketua_berkas_id'] : null;
        $ttdSekretarisId = ! empty($wsSaved['ttd_sekretaris_berkas_id']) ? (int) $wsSaved['ttd_sekretaris_berkas_id'] : null;

        return [
            'kop_aktif' => $bidang,
            'kop_pa' => $kopPa,
            'kop_bpl' => $kopBpl,
            'kop_komisariat' => $kopKom,

            // Header terkunci (mengambil Kop aktif BPL / PA / Komisariat)
            'baris1' => $kopAktif['baris1'],
            'baris2' => $kopAktif['baris2'],
            'baris3' => $kopAktif['baris3'],
            'baris_instansi' => $kopAktif['baris_instansi'] ?? [],
            'baris_terpadu' => ! empty($kopAktif['baris_terpadu']),
            'alamat' => $kopAktif['alamat'],
            'kontak' => $kopAktif['kontak'],
            'kota' => $kopAktif['kota'] ?? 'Kabupaten Bekasi',
            'kode_unit' => $kopAktif['kode_unit'] ?? strtoupper($bidang),
            'kop_html' => $kopAktif['kop_html'],
            'logo_berkas_id' => $kopAktif['logo_berkas_id'],
            'logo_base64' => $kopAktif['logo_base64'],
            'logo_width' => $kopAktif['logo_width'],
            'logo_height' => $kopAktif['logo_height'],
            'logo_x' => $kopAktif['logo_x'],
            'logo_y' => $kopAktif['logo_y'],
            'logo_z' => $kopAktif['logo_z'],
            'logo_left_meta' => $kopAktif['logo_left_meta'] ?? $this->normalisasiLogoMeta([]),
            'logo_kanan_berkas_id' => $kopAktif['logo_kanan_berkas_id'] ?? null,
            'logo_kanan_base64' => $kopAktif['logo_kanan_base64'] ?? null,
            'logo_kanan_width' => $kopAktif['logo_kanan_width'] ?? 58,
            'logo_kanan_height' => $kopAktif['logo_kanan_height'] ?? 58,
            'logo_right_meta' => $kopAktif['logo_right_meta'] ?? $this->normalisasiLogoMeta([]),
            'garis_gaya' => $kopAktif['garis_gaya'],
            'garis_atas_px' => $kopAktif['garis_atas_px'],
            'garis_bawah_px' => $kopAktif['garis_bawah_px'],
            'garis_jarak_px' => $kopAktif['garis_jarak_px'],
            'garis_warna' => $kopAktif['garis_warna'],
            'garis_kiri_px' => $kopAktif['garis_kiri_px'],
            'garis_lebar_pct' => $kopAktif['garis_lebar_pct'],

            'tampilkan_kop' => array_key_exists('tampilkan_kop', $wsSaved) ? (bool) $wsSaved['tampilkan_kop'] : true,
            'tampilkan_bismillah' => (bool) ($kopAktif['bismillah_show'] ?? (array_key_exists('tampilkan_bismillah', $wsSaved) ? $wsSaved['tampilkan_bismillah'] : true)),
            'bismillah_show' => (bool) ($kopAktif['bismillah_show'] ?? true),
            'bismillah_size_pt' => (int) ($kopAktif['bismillah_size_pt'] ?? 22),
            'bismillah_width_cm' => (float) ($kopAktif['bismillah_width_cm'] ?? 5.5),
            'bismillah_berkas_id' => array_key_exists('bismillah_berkas_id', $kopAktif) ? $kopAktif['bismillah_berkas_id'] : $bismillahId,
            'bismillah_base64' => array_key_exists('bismillah_base64', $kopAktif) ? $kopAktif['bismillah_base64'] : $this->gambarKeDataUri($bismillahId),
            'bismillah_width' => max(60, min(520, (int) ($wsSaved['bismillah_width'] ?? 200))),
            'bismillah_height' => max(0, min(260, (int) ($wsSaved['bismillah_height'] ?? 0))),
            'bismillah_x' => max(-300, min(300, (int) ($wsSaved['bismillah_x'] ?? 0))),
            'bismillah_y' => max(-160, min(260, (int) ($wsSaved['bismillah_y'] ?? 0))),
            'bismillah_z' => ((int) ($wsSaved['bismillah_z'] ?? 10)) === 1 ? 1 : 10,

            // Gaya tipografi Header opsional
            'header_font_family' => (string) ($wsSaved['header_font_family'] ?? 'sans'),
            'header_font_size' => max(10, min(20, (int) ($wsSaved['header_font_size'] ?? 14))),
            'header_color' => (string) ($wsSaved['header_color'] ?? '#0B3B21'),

            // Preset Footer (bebas diedit ulang di kanvas)
            'salam_penutup' => $wsSaved['salam_penutup'] ?? 'Billahittaufiq wal hidayah',
            'tempat_default' => $wsSaved['tempat_default'] ?? 'Kabupaten Bekasi',
            'penandatangan_instansi' => $wsSaved['penandatangan_instansi'] ?? 'BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI',
            'ketua_nama' => $wsSaved['ketua_nama'] ?? 'KETUA UMUM',
            'ketua_jabatan' => $wsSaved['ketua_jabatan'] ?? 'KETUA UMUM',
            'sekretaris_nama' => $wsSaved['sekretaris_nama'] ?? 'SEKRETARIS UMUM',
            'sekretaris_jabatan' => $wsSaved['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM',
            'stempel_berkas_id' => $stempelId,
            'stempel_base64' => $this->gambarKeDataUri($stempelId),
            'stempel_width' => max(40, min(320, (int) ($wsSaved['stempel_width'] ?? 96))),
            'stempel_height' => max(0, min(320, (int) ($wsSaved['stempel_height'] ?? 0))),
            'stempel_x' => max(-260, min(260, (int) ($wsSaved['stempel_x'] ?? 0))),
            'stempel_y' => max(-160, min(160, (int) ($wsSaved['stempel_y'] ?? 0))),
            'ttd_ketua_berkas_id' => $ttdKetuaId,
            'ttd_ketua_base64' => $this->gambarKeDataUri($ttdKetuaId),
            'ttd_ketua_width' => max(40, min(360, (int) ($wsSaved['ttd_ketua_width'] ?? 130))),
            'ttd_ketua_x' => max(-220, min(220, (int) ($wsSaved['ttd_ketua_x'] ?? 0))),
            'ttd_ketua_y' => max(-140, min(140, (int) ($wsSaved['ttd_ketua_y'] ?? 0))),
            'ttd_sekretaris_berkas_id' => $ttdSekretarisId,
            'ttd_sekretaris_base64' => $this->gambarKeDataUri($ttdSekretarisId),
            'ttd_sekretaris_width' => max(40, min(360, (int) ($wsSaved['ttd_sekretaris_width'] ?? 130))),
            'ttd_sekretaris_x' => max(-220, min(220, (int) ($wsSaved['ttd_sekretaris_x'] ?? 0))),
            'ttd_sekretaris_y' => max(-140, min(140, (int) ($wsSaved['ttd_sekretaris_y'] ?? 0))),
            'ttd_height' => max(24, min(240, (int) ($wsSaved['ttd_height'] ?? 62))),
        ];
    }

    /**
     * Simpan pengaturan Header Terkunci & Preset Footer (termasuk Kop bidang aktif & ukuran gambar bebas).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, ?UploadedFile>  $files
     */
    public function simpanHeaderFooter(array $data, array $files, User $aktor): void
    {
        $lamaWs = Pengaturan::where('kunci', self::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];
        $kopBidang = WorkspaceDokumen::normalisasiUnit((string) ($data['kop_aktif'] ?? 'bpl'));

        $prosesGambar = function (string $field, string $kunciId) use ($data, $files, $lamaWs, $aktor): ?int {
            $idLama = ! empty($lamaWs[$kunciId]) ? (int) $lamaWs[$kunciId] : null;

            if (! empty($data['hapus_'.$field])) {
                if ($idLama) {
                    $this->berkasService->hapus(Berkas::find($idLama));
                }

                return null;
            }

            if (! empty($files[$field]) && $files[$field] instanceof UploadedFile) {
                $baru = $this->berkasService->simpanGambar($files[$field], $aktor, $field);
                if ($idLama) {
                    $this->berkasService->hapus(Berkas::find($idLama));
                }

                return $baru->id;
            }

            return $idLama;
        };

        $bismillahId = $prosesGambar('bismillah', 'bismillah_berkas_id');
        $stempelId = $prosesGambar('stempel', 'stempel_berkas_id');
        $ttdKetuaId = $prosesGambar('ttd_ketua', 'ttd_ketua_berkas_id');
        $ttdSekretarisId = $prosesGambar('ttd_sekretaris', 'ttd_sekretaris_berkas_id');

        // Simpan Kop Surat bidang aktif (PA atau BPL) beserta kop_html bebas, logo, posisi, & garis kop manual
        $this->simpanKopSuratBidang($kopBidang, [
            'baris1' => $data['baris1'] ?? null,
            'baris2' => $data['baris2'] ?? null,
            'baris3' => $data['baris3'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'kontak' => $data['kontak'] ?? null,
            'kop_html' => $data['kop_html'] ?? null,
            'logo_width' => $data['logo_width'] ?? null,
            'logo_height' => $data['logo_height'] ?? null,
            'logo_x' => $data['logo_x'] ?? null,
            'logo_y' => $data['logo_y'] ?? null,
            'logo_z' => $data['logo_z'] ?? null,
            'hapus_logo' => ! empty($data['hapus_logo']),
            'garis_gaya' => $data['garis_gaya'] ?? null,
            'garis_atas_px' => $data['garis_atas_px'] ?? null,
            'garis_bawah_px' => $data['garis_bawah_px'] ?? null,
            'garis_jarak_px' => $data['garis_jarak_px'] ?? null,
            'garis_warna' => $data['garis_warna'] ?? null,
            'garis_kiri_px' => $data['garis_kiri_px'] ?? null,
            'garis_lebar_pct' => $data['garis_lebar_pct'] ?? null,
        ], [
            'logo' => $files['logo'] ?? null,
        ], $aktor);

        $kopBaru = $this->kopSuratBidang($kopBidang);

        $fontInput = isset($data['header_font_family']) ? (string) $data['header_font_family'] : '';
        $headerFont = in_array($fontInput, ['sans', 'serif', 'times', 'bookman', 'tahoma', 'arial', 'calibri'], true)
            ? $fontInput
            : ($lamaWs['header_font_family'] ?? 'sans');
        $headerColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($data['header_color'] ?? '')) === 1
            ? (string) $data['header_color']
            : ($lamaWs['header_color'] ?? '#0B3B21');

        Pengaturan::updateOrCreate(
            ['kunci' => self::KUNCI_HEADER_FOOTER],
            [
                'nilai' => [
                    'baris1' => $kopBaru['baris1'],
                    'baris2' => $kopBaru['baris2'],
                    'baris3' => $kopBaru['baris3'],
                    'alamat' => $kopBaru['alamat'],
                    'kontak' => $kopBaru['kontak'],
                    'tampilkan_kop' => (bool) ($data['tampilkan_kop'] ?? true),
                    'tampilkan_bismillah' => (bool) ($data['tampilkan_bismillah'] ?? true),
                    'bismillah_berkas_id' => $bismillahId,
                    'bismillah_width' => max(60, min(520, (int) ($data['bismillah_width'] ?? ($lamaWs['bismillah_width'] ?? 200)))),
                    'bismillah_height' => max(0, min(260, (int) ($data['bismillah_height'] ?? ($lamaWs['bismillah_height'] ?? 0)))),
                    'bismillah_x' => max(-300, min(300, (int) ($data['bismillah_x'] ?? ($lamaWs['bismillah_x'] ?? 0)))),
                    'bismillah_y' => max(-160, min(260, (int) ($data['bismillah_y'] ?? ($lamaWs['bismillah_y'] ?? 0)))),
                    'bismillah_z' => ((int) ($data['bismillah_z'] ?? ($lamaWs['bismillah_z'] ?? 10))) === 1 ? 1 : 10,
                    'header_font_family' => $headerFont,
                    'header_font_size' => max(10, min(20, (int) ($data['header_font_size'] ?? ($lamaWs['header_font_size'] ?? 14)))),
                    'header_color' => $headerColor,
                    'salam_penutup' => trim((string) ($data['salam_penutup'] ?? 'Billahittaufiq wal hidayah')),
                    'tempat_default' => trim((string) ($data['tempat_default'] ?? 'Kabupaten Bekasi')),
                    'penandatangan_instansi' => trim((string) ($data['penandatangan_instansi'] ?? 'BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI')),
                    'ketua_nama' => trim((string) ($data['ketua_nama'] ?? 'KETUA UMUM')),
                    'ketua_jabatan' => trim((string) ($data['ketua_jabatan'] ?? 'KETUA UMUM')),
                    'sekretaris_nama' => trim((string) ($data['sekretaris_nama'] ?? 'SEKRETARIS UMUM')),
                    'sekretaris_jabatan' => trim((string) ($data['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM')),
                    'stempel_berkas_id' => $stempelId,
                    'stempel_width' => max(40, min(320, (int) ($data['stempel_width'] ?? ($lamaWs['stempel_width'] ?? 96)))),
                    'stempel_height' => max(0, min(320, (int) ($data['stempel_height'] ?? ($lamaWs['stempel_height'] ?? 0)))),
                    'stempel_x' => max(-260, min(260, (int) ($data['stempel_x'] ?? ($lamaWs['stempel_x'] ?? 0)))),
                    'stempel_y' => max(-160, min(160, (int) ($data['stempel_y'] ?? ($lamaWs['stempel_y'] ?? 0)))),
                    'ttd_ketua_berkas_id' => $ttdKetuaId,
                    'ttd_ketua_width' => max(40, min(360, (int) ($data['ttd_ketua_width'] ?? ($lamaWs['ttd_ketua_width'] ?? 130)))),
                    'ttd_ketua_x' => max(-220, min(220, (int) ($data['ttd_ketua_x'] ?? ($lamaWs['ttd_ketua_x'] ?? 0)))),
                    'ttd_ketua_y' => max(-140, min(140, (int) ($data['ttd_ketua_y'] ?? ($lamaWs['ttd_ketua_y'] ?? 0)))),
                    'ttd_sekretaris_berkas_id' => $ttdSekretarisId,
                    'ttd_sekretaris_width' => max(40, min(360, (int) ($data['ttd_sekretaris_width'] ?? ($lamaWs['ttd_sekretaris_width'] ?? 130)))),
                    'ttd_sekretaris_x' => max(-220, min(220, (int) ($data['ttd_sekretaris_x'] ?? ($lamaWs['ttd_sekretaris_x'] ?? 0)))),
                    'ttd_sekretaris_y' => max(-140, min(140, (int) ($data['ttd_sekretaris_y'] ?? ($lamaWs['ttd_sekretaris_y'] ?? 0)))),
                    'ttd_height' => max(24, min(240, (int) ($data['ttd_height'] ?? ($lamaWs['ttd_height'] ?? 62)))),
                    'diperbarui_at' => now()->toIso8601String(),
                ],
                'updated_by' => $aktor->id,
            ]
        );
    }

    /**
     * Format baku default (template) untuk keempat jenis dokumen Workspace.
     *
     * @return array<string, mixed>
     */
    public function kontenBawaan(string $jenis): array
    {
        $hf = $this->headerFooter();
        $tempatDefault = $hf['tempat_default'];
        $tglMasehi = now()->translatedFormat('d F Y').' M';

        return match ($jenis) {
            WorkspaceDokumen::JENIS_SK_MOT => [
                'judul_dokumen' => 'SURAT KEPUTUSAN',
                'sub_instansi' => 'PENGURUS BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI',
                'nomor' => '001/KPTS/A/I/1448',
                'tentang' => 'PENGESAHAN SUSUNAN MASTER OF TRAINING (MoT) LATIHAN KADER I (LK I) HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI',
                'pembuka' => 'Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Pengurus Badan Pengelola Latihan Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi, setelah:',
                'menimbang' => 'Bahwa demi menjaga kesinambungan dan kelancaran mekanisme perkaderan, maka dipandang perlu untuk mengesahkan susunan Master of Training (MoT) Latihan Kader I (LK I) Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi.',
                'mengingat' => "1. Pasal 4, 5, 8, 10, dan 15 Anggaran Dasar HMI.\n2. Pasal 2, 4, 5, 6, 7, 51, 52, dan 55 Anggaran Rumah Tangga HMI.\n3. Pedoman Perkaderan HMI.",
                'memperhatikan' => "1. Surat permohonan penerbitan SK Master of Training (MoT) dari Komisariat pelaksana.\n2. Saran dan pendapat yang berkembang pada rapat koordinasi Badan Pengelola Latihan HMI Cabang (P) Kabupaten Bekasi.",
                'menetapkan' => "1. Mengesahkan susunan Master of Training (MoT) Latihan Kader I (LK I) dengan susunan selengkapnya sebagaimana terlampir.\n2. Surat keputusan ini disampaikan kepada masing-masing yang bersangkutan untuk dilaksanakan dengan penuh rasa amanah dan tanggung jawab.\n3. Surat keputusan ini berlaku sejak tanggal ditetapkannya dan akan ditinjau kembali jika terdapat kekeliruan di dalamnya.",
                'tempat_tetap' => $tempatDefault,
                'tanggal_hijriah' => '1448 H',
                'tanggal_masehi' => $tglMasehi,
                'lampiran_judul' => 'Daftar Susunan Master of Training (MoT) Latihan Kader I (LK I) Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi:',
                'lampiran_rows' => [
                    ['nama' => 'Nama Koordinator MoT', 'peran' => 'Koordinator MoT'],
                    ['nama' => 'Nama Anggota MoT', 'peran' => 'Anggota'],
                ],
            ],
            WorkspaceDokumen::JENIS_SK_SCREENER => [
                'judul_dokumen' => 'SURAT KEPUTUSAN',
                'sub_instansi' => 'PENGURUS BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI',
                'nomor' => '002/KPTS/A/I/1448',
                'tentang' => 'PENGESAHAN SUSUNAN TIM SCREENER LATIHAN KADER I (LK I) HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI',
                'pembuka' => 'Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Pengurus Badan Pengelola Latihan Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi, setelah:',
                'menimbang' => 'Bahwa demi menjaga kualitas seleksi peserta dan kelancaran mekanisme perkaderan, maka dipandang perlu untuk mengesahkan susunan Tim Screener Latihan Kader I (LK I) Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi.',
                'mengingat' => "1. Pasal 4, 5, 8, 10, dan 15 Anggaran Dasar HMI.\n2. Pasal 2, 4, 5, 6, 7, 51, 52, dan 55 Anggaran Rumah Tangga HMI.\n3. Pedoman Perkaderan HMI.",
                'memperhatikan' => "1. Surat permohonan penerbitan SK Tim Screener dari Komisariat pelaksana.\n2. Saran dan pendapat yang berkembang pada rapat koordinasi Badan Pengelola Latihan HMI Cabang (P) Kabupaten Bekasi.",
                'menetapkan' => "1. Mengesahkan susunan Tim Screener Latihan Kader I (LK I) dengan susunan selengkapnya sebagaimana terlampir.\n2. Surat keputusan ini disampaikan kepada masing-masing yang bersangkutan untuk dilaksanakan dengan penuh rasa amanah dan tanggung jawab.\n3. Surat keputusan ini berlaku sejak tanggal ditetapkannya dan akan ditinjau kembali jika terdapat kekeliruan di dalamnya.",
                'tempat_tetap' => $tempatDefault,
                'tanggal_hijriah' => '1448 H',
                'tanggal_masehi' => $tglMasehi,
                'lampiran_judul' => 'Daftar Susunan Tim Screener Latihan Kader I (LK I) Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi:',
                'lampiran_rows' => [
                    ['nama' => 'Nama Anggota Screener 1', 'peran' => 'Tim Screener'],
                    ['nama' => 'Nama Anggota Screener 2', 'peran' => 'Tim Screener'],
                ],
            ],
            WorkspaceDokumen::JENIS_SURAT_MANDAT => [
                'judul_dokumen' => 'SURAT MANDAT',
                'sub_instansi' => 'PENGURUS HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI',
                'nomor' => '001/A/Sek/I/1448',
                'pembuka' => 'Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Pengurus Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi dengan ini memberikan mandat kepada:',
                'nama_kader' => 'Nama Lengkap Kader',
                'komisariat' => 'Komisariat Asal',
                'kampus' => 'Universitas / NIM',
                'jenjang' => 'Latihan Kader II (LK II)',
                'penyelenggara' => 'HMI Cabang Tujuan',
                'tanggal_kegiatan' => now()->format('d/m/Y').' s.d. '.now()->addDays(5)->format('d/m/Y'),
                'isi_mandat' => 'Untuk mengikuti dan mewakili HMI Cabang (P) Kabupaten Bekasi sebagai peserta pada kegiatan pelatihan tersebut dengan penuh tanggung jawab, amanah, serta menjaga nama baik organisasi.',
                'penutup' => 'Demikian surat mandat ini kami sampaikan agar dapat dipergunakan sebagaimana mestinya.',
                'tempat_tetap' => $tempatDefault,
                'tanggal_hijriah' => '1448 H',
                'tanggal_masehi' => $tglMasehi,
            ],
            WorkspaceDokumen::JENIS_BERITA_ACARA => [ // berita_acara
                'judul_dokumen' => 'BERITA ACARA KEGIATAN',
                'sub_instansi' => 'BIDANG PEMBINAAN ANGGOTA × BADAN PENGELOLA LATIHAN HMI CABANG (P) KABUPATEN BEKASI',
                'nomor' => '-',
                'jenis_kegiatan' => 'Rapat / Kegiatan Perkaderan',
                'nama_kegiatan' => 'Judul Kegiatan / Rapat',
                'tanggal_waktu' => now()->format('d/m/Y').' (09:00–12:00 WIB)',
                'tempat' => 'Sekretariat HMI Cabang (P) Kabupaten Bekasi',
                'penyelenggara' => 'Pengurus Bidang Pembinaan Anggota × BPL',
                'pemateri_pimpinan' => '-',
                'notulis' => '-',
                'ringkasan' => 'Tuliskan ringkasan jalannya kegiatan atau pembahasan utama secara jelas dan terstruktur.',
                'poin_penting' => "1. Poin penting hasil pembahasan pertama.\n2. Poin penting hasil pembahasan kedua.",
                'tindak_lanjut' => "1. Tindak lanjut yang disepakati beserta penanggung jawabnya.",
                'hadir_lainnya' => '',
                'tempat_tetap' => $tempatDefault,
                'tanggal_hijriah' => '1448 H',
                'tanggal_masehi' => $tglMasehi,
                'lampiran_judul' => 'Daftar Kehadiran & Catatan Peserta:',
                'lampiran_rows' => [
                    ['nama' => 'Contoh Peserta', 'kolom2' => 'Hadir', 'kolom3' => 'Hadir', 'catatan' => '-'],
                ],
            ],
            default => $this->kontenBawaanRuangTulis($jenis, $tempatDefault, $tglMasehi),
        };
    }

    /**
     * Format baku default untuk 10 jenis surat Ruang Tulis + jenis surat kustom admin.
     *
     * @return array<string, mixed>
     */
    private function kontenBawaanRuangTulis(string $jenis, string $tempatDefault, string $tglMasehi): array
    {
        $rt = app(WorkspaceRuangTulisService::class);
        $def = $rt->detailJenis($jenis);
        $hij = $rt->tanggalHijriah(now());
        $judulBaris = is_array($def['judul_baris'] ?? null) && $def['judul_baris'] !== []
            ? implode("\n", array_column($def['judul_baris'], 'teks'))
            : strtoupper($def['nama'] ?? WorkspaceDokumen::labelJenis($jenis));
        $tentangBaris = is_array($def['tentang_baris'] ?? null) && $def['tentang_baris'] !== []
            ? implode("\n", array_column($def['tentang_baris'], 'teks'))
            : '';

        return [
            'judul_dokumen' => $judulBaris,
            'tentang' => $tentangBaris,
            'nomor' => '',
            'kode_instansi' => (string) ($def['instansi_bawaan'] ?? 'internal'),
            'lampiran_ket' => (string) ($def['baris_lampiran'] ?? '-'),
            'perihal' => (string) ($def['perihal_bawaan'] ?? ($def['nama'] ?? WorkspaceDokumen::labelJenis($jenis))),
            'kepada' => (string) ($def['kepada_bawaan'] ?? ''),
            'salam_pembuka' => (string) ($def['salam_pembuka'] ?? "Assalamu'alaikum Wr. Wb."),
            'salam_penutup' => (string) ($def['salam_penutup'] ?? 'Billahittaufiq Wal Hidayah'),
            'salam_akhir' => (string) ($def['salam_akhir'] ?? "Wassalamu'alaikum Wr. Wb."),
            'isi_teks' => (string) ($def['isi_baku'] ?? 'Tulis isi surat Anda di sini...'),
            'tembusan' => (string) ($def['tembusan_bawaan'] ?? ''),
            'tempat_tetap' => $tempatDefault,
            'tanggal_iso' => now()->format('Y-m-d'),
            'tanggal_hijriah' => $hij['teks'],
            'tanggal_masehi' => $tglMasehi,
            'bentuk' => (string) ($def['bentuk'] ?? 'naskah'),
            'pakai_tentang' => (bool) ($def['pakai_tentang'] ?? false),
            'isi_lampiran_teks' => (string) ($def['isi_lampiran'] ?? ''),
        ];
    }

    /**
     * Ambil template master (sumber_tipe = template) untuk suatu jenis dokumen.
     *
     * @return array<string, mixed>
     */
    public function templateUntukJenis(string $jenis): array
    {
        $saved = WorkspaceDokumen::where('jenis', $jenis)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE)
            ->where('sumber_id', 0)
            ->first();

        return array_merge($this->kontenBawaan($jenis), $saved?->konten ?? []);
    }

    /**
     * Muat konten Workspace untuk suatu dokumen (template master ATAU dokumen nyata dari DB).
     *
     * @return array{judul: string, konten: array<string, mixed>, record: ?WorkspaceDokumen}
     */
    public function muatKonten(string $jenis, string $sumberTipe = WorkspaceDokumen::SUMBER_TEMPLATE, int $sumberId = 0): array
    {
        $saved = WorkspaceDokumen::where('jenis', $jenis)
            ->where('sumber_tipe', $sumberTipe)
            ->where('sumber_id', $sumberId)
            ->first();

        $master = $this->templateUntukJenis($jenis);

        if ($saved) {
            $konten = array_merge($master, $saved->konten ?? []);
            $terintegrasi = in_array($sumberTipe, [
                WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
                WorkspaceDokumen::SUMBER_BALASAN_DELEGASI,
                WorkspaceDokumen::SUMBER_SK_KELULUSAN,
                WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN,
                WorkspaceDokumen::SUMBER_SURAT_MANDAT,
                WorkspaceDokumen::SUMBER_SURAT_MASUK,
                WorkspaceDokumen::SUMBER_SK_LK1,
                WorkspaceDokumen::SUMBER_AGENDA,
                WorkspaceDokumen::SUMBER_PENGAJUAN_LK1,
            ], true);
            $kopUnit = $terintegrasi
                ? $this->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId)
                : WorkspaceDokumen::normalisasiUnit($saved->unit ?: $this->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId));
            if ($terintegrasi) {
                $konten['unit'] = $kopUnit;
                $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopUnit]);
            }
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, false, $kopUnit);

            return [
                'judul' => $saved->judul,
                'konten' => $konten,
                'record' => $saved,
            ];
        }

        $kopOtomatis = $this->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId);

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1 && $sumberId > 0) {
            $sk = SkLk1::with('pengajuan.komisariat')->findOrFail($sumberId);
            $konten = $this->hidrasiDariSkLk1($master, $sk);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopOtomatis]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, $kopOtomatis);

            return [
                'judul' => $sk->labelJenis().' — '.($sk->pengajuan?->komisariat?->namaSingkat() ?? $sk->nomor),
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $sumberId > 0) {
            $mandat = SuratMandat::with('kader.komisariat')->findOrFail($sumberId);
            $konten = $this->hidrasiDariSuratMandat($master, $mandat);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopOtomatis]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, $kopOtomatis);

            return [
                'judul' => "Surat Mandat {$mandat->labelJenjang()} — {$mandat->kader?->nama}",
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA && $sumberId > 0) {
            $agenda = Agenda::with(['pembuat', 'pemateriKader', 'penerima.kader'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariAgenda($master, $agenda);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopOtomatis]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, $kopOtomatis);

            return [
                'judul' => 'Berita Acara: '.$agenda->judul,
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_PENGAJUAN_LK1 && $sumberId > 0) {
            $pengajuan = PengajuanLk1::with(['komisariat', 'penilaian.pendaftar', 'penilaian.kader'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariPengajuanLk1($master, $pengajuan);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopOtomatis]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, $kopOtomatis);

            return [
                'judul' => 'Berita Acara LK I — '.($pengajuan->komisariat?->namaSingkat() ?? 'Komisariat'),
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_DOKUMEN_LK1 && $sumberId > 0) {
            $slotInfo = WorkspaceDokumen::decodeSlotLk1($sumberId);
            abort_if(! $slotInfo, 404);
            $pengajuan = PengajuanLk1::with(['komisariat', 'dokumenTahap.berkas', 'sk.pdfBerkas', 'pendaftar', 'penilaian'])->findOrFail($slotInfo['pengajuan_id']);
            $konten = $this->hidrasiDariDokumenLk1($master, $pengajuan, $slotInfo);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopOtomatis]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, $kopOtomatis);

            return [
                'judul' => $slotInfo['label'].' — '.($pengajuan->komisariat?->namaSingkat() ?? 'Komisariat'),
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_BALASAN_DELEGASI && $sumberId > 0) {
            $balasan = BalasanDelegasiLk1::with(['pengajuan.komisariat', 'komisariatPengirim'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariBalasanDelegasi($master, $balasan);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopOtomatis]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, $kopOtomatis, (int) $balasan->komisariat_pengirim_id);

            return [
                'judul' => 'Balasan Delegasi LK I — '.($balasan->pengajuan?->komisariat?->namaSingkat() ?? 'Komisariat'),
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_KELULUSAN && $sumberId > 0) {
            $pengajuan = PengajuanLk1::with(['komisariat', 'penilaian.pendaftar', 'penilaian.kader'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariSkKelulusan($master, $pengajuan);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopOtomatis]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, $kopOtomatis);

            return [
                'judul' => 'SK Kelulusan LK I — '.($pengajuan->komisariat?->namaSingkat() ?? 'Komisariat'),
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN && $sumberId > 0) {
            $agenda = Agenda::with(['pembuat', 'pemateriKader', 'penerima.kader'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariAgendaLampiran($master, $agenda);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopOtomatis]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, $kopOtomatis);

            return [
                'judul' => 'Lampiran Agenda: '.$agenda->judul,
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MASUK && $sumberId > 0) {
            $surat = SuratMasuk::findOrFail($sumberId);
            $konten = $this->hidrasiDariSuratMasuk($master, $surat);
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => WorkspaceDokumen::UNIT_BPL]);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true, WorkspaceDokumen::UNIT_BPL);

            return [
                'judul' => 'Surat Balasan — '.($surat->perihal ?: $surat->dari),
                'konten' => $konten,
                'record' => null,
            ];
        }

        $master = $this->pastikanHtmlTerisi($jenis, $master, false, $kopOtomatis);

        return [
            'judul' => 'Format Baku '.WorkspaceDokumen::labelJenis($jenis),
            'konten' => $master,
            'record' => null,
        ];
    }

    /**
     * Hidrasi konten SK MoT / SK Screener langsung dari data Pengajuan LK I & susunan anggota.
     *
     * @param  array<string, mixed>  $anggotaData
     * @return array<string, mixed>
     */
    public function susunKontenSkBaru(PengajuanLk1 $pengajuan, string $jenisSk, string $nomorSk, array $anggotaData): array
    {
        $wsJenis = $jenisSk === 'mot' ? WorkspaceDokumen::JENIS_SK_MOT : WorkspaceDokumen::JENIS_SK_SCREENER;
        $master = $this->templateUntukJenis($wsJenis);
        $komNama = $pengajuan->komisariat?->nama ?? 'Komisariat';
        $tglPelaksanaan = ($pengajuan->tanggal_mulai?->format('d/m/Y') ?? '-').' s.d. '.($pengajuan->tanggal_selesai?->format('d/m/Y') ?? '-');

        $rows = [];
        if ($jenisSk === 'mot') {
            $rows[] = ['nama' => (string) ($anggotaData['koordinator_nama'] ?? '-'), 'peran' => 'Koordinator MoT'];
            foreach ($anggotaData['anggota_nama'] ?? [] as $nm) {
                $rows[] = ['nama' => (string) $nm, 'peran' => 'Anggota'];
            }
            $tentang = "PENGESAHAN SUSUNAN MASTER OF TRAINING (MoT) LATIHAN KADER I (LK I) {$komNama} HMI CABANG (P) KABUPATEN BEKASI";
            $lampJudul = "Daftar Susunan Master of Training (MoT) Latihan Kader I (LK I) {$komNama} ({$tglPelaksanaan}, {$pengajuan->tempat}):";
        } else {
            foreach ($anggotaData['screener_nama'] ?? [] as $nm) {
                $rows[] = ['nama' => (string) $nm, 'peran' => 'Tim Screener'];
            }
            $tentang = "PENGESAHAN SUSUNAN TIM SCREENER LATIHAN KADER I (LK I) {$komNama} HMI CABANG (P) KABUPATEN BEKASI";
            $lampJudul = "Daftar Susunan Tim Screener Latihan Kader I (LK I) {$komNama} ({$tglPelaksanaan}, {$pengajuan->tempat}):";
        }

        $rt = app(WorkspaceRuangTulisService::class);
        $ped = $rt->pedomanUntukJenis($wsJenis);
        $layoutPed = [
            'paper_size' => (string) ($ped['paper_size'] ?? 'legal'),
            'orientation' => 'portrait',
            'font_family' => (string) ($ped['font_family'] ?? 'tahoma'),
            'font_size' => (float) ($ped['font_size'] ?? 11),
            'judul_size' => (float) ($ped['judul_size'] ?? 13),
            'line_height' => (float) ($ped['line_height'] ?? 1.15),
            'align' => (string) ($ped['align'] ?? 'justify'),
            'indent_cm' => (float) ($ped['indent_cm'] ?? 0),
            'gap_pt' => (int) ($ped['gap_pt'] ?? 6),
            'margin_top' => round(((float) ($ped['margin_top_cm'] ?? 1.8)) * 10, 1),
            'margin_right' => round(((float) ($ped['margin_right_cm'] ?? 2.0)) * 10, 1),
            'margin_bottom' => round(((float) ($ped['margin_bottom_cm'] ?? 1.8)) * 10, 1),
            'margin_left' => round(((float) ($ped['margin_left_cm'] ?? 2.0)) * 10, 1),
            'gutter' => 0,
            'gutter_pos' => 'left',
            'margin_unit' => 'mm',
            'kop_tipe' => WorkspaceDokumen::UNIT_BPL,
        ];

        $hasil = array_merge($master, [
            'unit' => WorkspaceDokumen::UNIT_BPL,
            'nomor' => $nomorSk,
            'tentang' => $tentang,
            'memperhatikan' => "1. Surat permohonan penerbitan SK dari {$komNama} untuk pelaksanaan LK I tanggal {$tglPelaksanaan} di ".($pengajuan->tempat ?? '-').".\n2. Saran dan pendapat yang berkembang pada rapat koordinasi Badan Pengelola Latihan HMI Cabang (P) Kabupaten Bekasi.",
            'tanggal_iso' => now()->toDateString(),
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
            'lampiran_judul' => $lampJudul,
            'lampiran_rows' => $rows,
            'layout' => $layoutPed,
        ]);
        // Hapus HTML warisan dari master agar pastikanHtmlTerisi selalu membangun HTML Ruang Tulis 1:1
        unset($hasil['body_html'], $hasil['lampiran_html']);

        return $hasil;
    }

    /**
     * Susun nama berkas ekspor otomatis mengikuti Nomor Surat dan Perihal.
     * Bila dokumen tidak memiliki nomor surat (kosong / draf / SK Kelulusan tanpa nomor),
     * nama berkas hanya memakai Perihal (atau Tentang / Judul Dokumen sebagai fallback).
     *
     * @param  array<string, mixed>  $konten
     */
    public function namaFileEkspor(string $jenis, array $konten, string $ekstensi = 'pdf', ?string $perihalFallback = null): string
    {
        $ext = strtolower(ltrim(trim($ekstensi), '.')) ?: 'pdf';

        $bersihkanSegmen = static function (string $teks): string {
            $s = preg_replace('/[\r\n\t]+/u', ' ', $teks) ?? $teks;
            $s = str_replace(['/', '\\'], '-', $s);
            $s = preg_replace('/[<>:"|?*\x00-\x1F;]+/u', '', $s) ?? $s;
            $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
            $s = preg_replace('/\s*-\s*-+\s*/u', '-', $s) ?? $s;

            return trim($s, " .-\t\n\r\0\x0B");
        };

        $nomorRaw = trim((string) ($konten['nomor'] ?? ''));
        $punyaNomor = $nomorRaw !== ''
            && $nomorRaw !== '-'
            && preg_match('/belum|draf|draft|^\.{2,}$|^…+$/iu', $nomorRaw) !== 1;
        $nomorAman = $punyaNomor ? $bersihkanSegmen($nomorRaw) : '';

        $kandidatPerihal = [
            $konten['perihal'] ?? null,
            $konten['tentang'] ?? null,
            $konten['nama_kegiatan'] ?? null,
            $perihalFallback,
            $konten['judul_dokumen'] ?? null,
            WorkspaceDokumen::labelJenis($jenis),
        ];
        $perihalAman = '';
        foreach ($kandidatPerihal as $kand) {
            $t = trim((string) $kand);
            if ($t === '' || $t === '-' || preg_match('/^[\.…\s]+$/u', $t) === 1) {
                continue;
            }
            $clean = $bersihkanSegmen($t);
            if ($clean !== '') {
                $perihalAman = $clean;
                break;
            }
        }

        if ($nomorAman !== '' && $perihalAman !== '') {
            $base = $nomorAman.' - '.$perihalAman;
        } elseif ($perihalAman !== '') {
            $base = $perihalAman;
        } elseif ($nomorAman !== '') {
            $base = $nomorAman;
        } else {
            $base = $bersihkanSegmen(WorkspaceDokumen::labelJenis($jenis)) ?: 'Dokumen_Workspace';
        }

        if (mb_strlen($base) > 140) {
            $base = trim(mb_substr($base, 0, 140), " .-");
        }

        return ($base !== '' ? $base : 'Dokumen_Workspace').'.'.$ext;
    }

    /**
     * Bangun nilai header Content-Disposition yang aman untuk seluruh browser (mendukung spasi, tanda hubung, & UTF-8).
     */
    public function headerContentDisposition(string $namaFile, string $disposisi = 'attachment'): string
    {
        $disp = $disposisi === 'inline' ? 'inline' : 'attachment';
        $safe = str_replace(['"', '\\', "\r", "\n"], '', $namaFile);
        $ascii = preg_replace('/[^\x20-\x7E]/', '', $safe) ?: 'dokumen.pdf';
        if ($ascii !== $safe) {
            return $disp.'; filename="'.$ascii.'"; filename*=UTF-8\'\''.rawurlencode($safe);
        }

        return $disp.'; filename="'.$ascii.'"';
    }

    /**
     * Render PDF Legal (21,59 x 35,56 cm / 8,5 x 14 in) atau A4/F4 1:1 identik dengan pratinjau live Workspace.
     *
     * @param  array<string, mixed>  $konten
     */
    public function renderPdfBytes(string $jenis, array $konten, ?string $kopTipe = null, ?int $komisariatId = null): string
    {
        $layoutAwal = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
        $kopDipakai = $kopTipe ?: ((string) ($layoutAwal['kop_tipe'] ?? '') ?: $this->tentukanKopOtomatis($jenis));
        $konten = $this->pastikanHtmlTerisi($jenis, $konten, false, $kopDipakai, $komisariatId);
        $layout = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
        $hf = $this->headerFooter($kopDipakai, $komisariatId);

        $pakaiKop = true;
        $jenisDef = null;
        try {
            $jenisDef = app(WorkspaceRuangTulisService::class)->detailJenis($jenis);
            if ($jenisDef && array_key_exists('pakai_kop', $jenisDef)) {
                $pakaiKop = (bool) $jenisDef['pakai_kop'];
            }
        } catch (\Throwable) {
            $pakaiKop = true;
            $jenisDef = null;
        }
        if (array_key_exists('pakai_kop', $konten)) {
            $pakaiKop = (bool) $konten['pakai_kop'];
        }

        if (! empty($hf['kop_html'])) {
            $hf['kop_html'] = $this->normalisasiHtmlUntukPdf((string) $hf['kop_html']);
        }

        $leftMeta = is_array($hf['logo_left_meta'] ?? null) ? $hf['logo_left_meta'] : [];
        $rightMeta = is_array($hf['logo_right_meta'] ?? null) ? $hf['logo_right_meta'] : [];
        if (! empty($hf['logo_base64']) && is_array($leftMeta['crop'] ?? null)) {
            $hf['logo_base64'] = $this->pangkasGambarDataUri((string) $hf['logo_base64'], $leftMeta['crop']);
        }
        if (! empty($hf['logo_kanan_base64']) && is_array($rightMeta['crop'] ?? null)) {
            $hf['logo_kanan_base64'] = $this->pangkasGambarDataUri((string) $hf['logo_kanan_base64'], $rightMeta['crop']);
        }

        $logoBoxW = ! empty($leftMeta['w'])
            ? max(12, min(380, (int) round(((float) $leftMeta['w']) * 37.795)))
            : max(28, min(380, (int) ($hf['logo_width'] ?? 58)));
        $logoBoxH = ! empty($leftMeta['h'])
            ? max(12, min(380, (int) round(((float) $leftMeta['h']) * 37.795)))
            : 0;
        $hf['logo_fit'] = $this->hitungDimensiContain($hf['logo_base64'] ?? null, $logoBoxW, $logoBoxH);

        $logoRBoxW = ! empty($rightMeta['w'])
            ? max(12, min(380, (int) round(((float) $rightMeta['w']) * 37.795)))
            : max(28, min(380, (int) ($hf['logo_kanan_width'] ?? 58)));
        $logoRBoxH = ! empty($rightMeta['h'])
            ? max(12, min(380, (int) round(((float) $rightMeta['h']) * 37.795)))
            : 0;
        $hf['logo_right_fit'] = $this->hitungDimensiContain($hf['logo_kanan_base64'] ?? null, $logoRBoxW, $logoRBoxH);

        $bismBoxW = ! empty($hf['bismillah_width_cm'])
            ? max(60, min(560, (int) round(((float) $hf['bismillah_width_cm']) * 37.795)))
            : max(60, min(520, (int) ($hf['bismillah_width'] ?? 200)));
        $bismBoxH = ! empty($hf['bismillah_width_cm']) ? 0 : max(0, min(260, (int) ($hf['bismillah_height'] ?? 0)));
        if (! empty($hf['bismillah_base64'])) {
            $hf['bismillah_base64'] = $this->pangkasTransparanVertikal((string) $hf['bismillah_base64']);
        }
        $hf['bismillah_fit'] = $this->hitungDimensiContain($hf['bismillah_base64'] ?? null, $bismBoxW, $bismBoxH);

        $konten['body_html'] = $this->normalisasiHtmlUntukPdf(
            $this->konversiAsetKeBase64UntukPdf($this->sanitasiHtml((string) ($konten['body_html'] ?? '')))
        );
        $konten['lampiran_html'] = $this->normalisasiHtmlUntukPdf(
            $this->konversiAsetKeBase64UntukPdf($this->sanitasiHtml((string) ($konten['lampiran_html'] ?? '')))
        );

        $paperKey = (string) ($layout['paper_size'] ?? 'legal');
        $orientation = ($layout['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
        $paperSpec = match ($paperKey) {
            'a4' => [0, 0, 595.28, 841.89],            // A4 (21,0 x 29,7 cm)
            'folio', 'f4' => [0, 0, 609.45, 935.43],   // F4 / Folio (21,5 x 33,0 cm)
            default => [0, 0, 612.0, 1008.0],          // Legal tepat 21,59 x 35,56 cm (8,5 x 14 in)
        };

        if (! is_dir(storage_path('fonts'))) {
            @mkdir(storage_path('fonts'), 0755, true);
        }

        return Pdf::loadView('pdf.workspace-dokumen', [
            'jenis' => $jenis,
            'hf' => $hf,
            'konten' => $konten,
            'pakaiKop' => $pakaiKop,
            'jenisDef' => $jenisDef ?? [],
        ])->setOption('fontHeightRatio', 0.95)->setPaper($paperSpec, $orientation)->output();
    }

    /**
     * Emulasi CSS object-fit: contain untuk DomPDF agar logo/kaligrafi tidak tertarik atau gepeng.
     *
     * @return array{w: int, h: int, pad_x: int}
     */
    public function hitungDimensiContain(?string $dataUri, int $boxW, int $boxH): array
    {
        if (! $dataUri || ! str_contains($dataUri, ',')) {
            return ['w' => $boxW, 'h' => $boxH, 'pad_x' => 0];
        }

        $parts = explode(',', $dataUri, 2);
        $raw = base64_decode($parts[1], true);
        if ($raw === false) {
            return ['w' => $boxW, 'h' => $boxH, 'pad_x' => 0];
        }

        $info = @getimagesizefromstring($raw);
        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            return ['w' => $boxW, 'h' => $boxH, 'pad_x' => 0];
        }

        $natW = (float) $info[0];
        $natH = (float) $info[1];

        if ($boxH <= 0) {
            $h = max(1, (int) round($boxW * ($natH / $natW)));

            return ['w' => $boxW, 'h' => $h, 'pad_x' => 0];
        }

        $scale = min($boxW / $natW, $boxH / $natH);
        $w = max(1, (int) round($natW * $scale));
        $h = max(1, (int) round($natH * $scale));
        $padX = max(0, (int) round(($boxW - $w) / 2));

        return ['w' => $w, 'h' => $h, 'pad_x' => $padX];
    }

    /**
     * Ubah tag warisan <font face="..." color="..."> menjadi <span style="..."> agar DomPDF
     * menerapkan jenis font (Bookman Old Style, Tahoma, Georgia) secara presisi identik dengan browser.
     */
    private function normalisasiHtmlUntukPdf(string $html): string
    {
        if ($html === '' || stripos($html, '<font') === false) {
            return $html;
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="ws-pdf-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('ws-pdf-root');
        if (! $root) {
            return $html;
        }

        $fonts = [];
        foreach ($dom->getElementsByTagName('font') as $f) {
            $fonts[] = $f;
        }

        foreach (array_reverse($fonts) as $f) {
            $span = $dom->createElement('span');
            $styles = [];
            $existing = trim((string) $f->getAttribute('style'));
            if ($existing !== '') {
                $styles[] = rtrim($existing, ';');
            }
            $face = trim((string) $f->getAttribute('face'));
            if ($face !== '') {
                $faceParts = array_map(static function (string $part): string {
                    $p = trim($part, " \t\n\r\0\x0B'\"");

                    return str_contains($p, ' ') ? "'{$p}'" : $p;
                }, explode(',', $face));
                $styles[] = 'font-family: '.implode(', ', array_filter($faceParts));
            }
            $color = trim((string) $f->getAttribute('color'));
            if ($color !== '') {
                $styles[] = 'color: '.$color;
            }
            if ($styles !== []) {
                $span->setAttribute('style', implode('; ', $styles).';');
            }
            while ($f->firstChild) {
                $span->appendChild($f->firstChild);
            }
            $f->parentNode?->replaceChild($span, $f);
        }

        $out = '';
        foreach ($root->childNodes as $c) {
            $out .= $dom->saveHTML($c);
        }

        return trim($out);
    }

    /**
     * Ekspor data tabel / rekap dokumen Workspace ke CSV UTF-8 (dengan BOM agar rapi di Excel).
     * Bila pengguna mengedit tabel langsung pada kanvas Word (lampiran_html / body_html),
     * baris tabel HTML diekstrak secara otomatis sehingga CSV selalu sesuai isi terbaru.
     *
     * @param  array<string, mixed>  $konten
     */
    public function buatCsv(string $jenis, array $konten): string
    {
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");

        // Prioritas 1: Ekstrak tabel dari lampiran_html (untuk SK MoT, SK Screener, Berita Acara)
        $lampHtml = trim((string) ($konten['lampiran_html'] ?? ''));
        if ($lampHtml !== '' && stripos($lampHtml, '<table') !== false) {
            $tableRows = $this->ekstrakBarisTabelHtml($lampHtml);
            if ($tableRows !== []) {
                foreach ($tableRows as $row) {
                    fputcsv($fh, $row);
                }
                rewind($fh);
                $csv = (string) stream_get_contents($fh);
                fclose($fh);

                return $csv;
            }
        }

        // Prioritas 2: Tabel data di body_html (mengabaikan tabel tata letak surat seperti l-meta / l-close / l-penetapan)
        $bodyHtml = trim((string) ($konten['body_html'] ?? ''));
        if ($bodyHtml !== '' && stripos($bodyHtml, '<table') !== false) {
            $tableRows = $this->ekstrakBarisTabelHtml($bodyHtml);
            if ($tableRows !== []) {
                foreach ($tableRows as $row) {
                    fputcsv($fh, $row);
                }
                rewind($fh);
                $csv = (string) stream_get_contents($fh);
                fclose($fh);

                return $csv;
            }
        }

        if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
            fputcsv($fh, ['No', 'Nama Instruktur', 'Jabatan / Peran', 'Nomor SK', 'Tentang', 'Tanggal Masehi']);
            $rows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
            foreach ($rows as $i => $r) {
                fputcsv($fh, [
                    $i + 1,
                    (string) ($r['nama'] ?? ''),
                    (string) ($r['peran'] ?? ''),
                    (string) ($konten['nomor'] ?? ''),
                    (string) ($konten['tentang'] ?? ''),
                    (string) ($konten['tanggal_masehi'] ?? ''),
                ]);
            }
        } elseif ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT) {
            fputcsv($fh, ['Nomor Surat', 'Nama Kader', 'Komisariat', 'Kampus / NIM', 'Jenjang Pelatihan', 'Penyelenggara', 'Tanggal Kegiatan', 'Tanggal Masehi']);
            fputcsv($fh, [
                (string) ($konten['nomor'] ?? ''),
                (string) ($konten['nama_kader'] ?? ''),
                (string) ($konten['komisariat'] ?? ''),
                (string) ($konten['kampus'] ?? ''),
                (string) ($konten['jenjang'] ?? ''),
                (string) ($konten['penyelenggara'] ?? ''),
                (string) ($konten['tanggal_kegiatan'] ?? ''),
                (string) ($konten['tanggal_masehi'] ?? ''),
            ]);
        } else {
            fputcsv($fh, ['No', 'Nama Peserta', 'Konfirmasi / NIM', 'Status Akhir / Nilai', 'Catatan', 'Nama Kegiatan', 'Tanggal & Waktu']);
            $rows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
            if ($rows === []) {
                fputcsv($fh, [
                    1,
                    '-',
                    '-',
                    '-',
                    (string) ($konten['ringkasan'] ?? ''),
                    (string) ($konten['nama_kegiatan'] ?? ''),
                    (string) ($konten['tanggal_waktu'] ?? ''),
                ]);
            } else {
                foreach ($rows as $i => $r) {
                    fputcsv($fh, [
                        $i + 1,
                        (string) ($r['nama'] ?? ''),
                        (string) ($r['kolom2'] ?? ''),
                        (string) ($r['kolom3'] ?? ''),
                        (string) ($r['catatan'] ?? ''),
                        (string) ($konten['nama_kegiatan'] ?? ''),
                        (string) ($konten['tanggal_waktu'] ?? ''),
                    ]);
                }
            }
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    /**
     * Pastikan konten memiliki body_html & lampiran_html siap edit ala Microsoft Word.
     *
     * @param  array<string, mixed>  $konten
     * @return array<string, mixed>
     */
    public function pastikanHtmlTerisi(string $jenis, array $konten, bool $paksaBangunUlang = false, ?string $kopTipe = null, ?int $komisariatId = null): array
    {
        $pedomanLayout = [];
        try {
            $rt = app(WorkspaceRuangTulisService::class);
            $pedomanLayout = $rt->pedomanKeLayout($rt->pedomanUntukJenis($jenis));
        } catch (\Throwable) {
            $pedomanLayout = [];
        }

        $kopUnit = $kopTipe ?: ((string) ($konten['layout']['kop_tipe'] ?? '') ?: $this->tentukanKopOtomatis($jenis));
        $jenisIntiLama = [
            WorkspaceDokumen::JENIS_SK_MOT,
            WorkspaceDokumen::JENIS_SK_SCREENER,
            WorkspaceDokumen::JENIS_SURAT_MANDAT,
        ];
        $layoutDefault = array_merge([
            'paper_size' => 'legal',
            'orientation' => 'portrait',
            'font_size' => 11,
            'line_height' => 1.5,
            'font_family' => 'serif',
            'margin_top' => 18.0,
            'margin_right' => 20.0,
            'margin_bottom' => 18.0,
            'margin_left' => 20.0,
            'gutter' => 0.0,
            'gutter_pos' => 'left',
            'margin_unit' => 'mm',
            'kop_tipe' => $kopUnit,
        ], in_array($jenis, $jenisIntiLama, true) ? [] : $pedomanLayout);

        $konten['referensi'] = is_array($konten['referensi'] ?? null) ? array_values($konten['referensi']) : [];
        $konten['revisi'] = is_array($konten['revisi'] ?? null) ? array_values($konten['revisi']) : [];

        if (! $paksaBangunUlang && ! empty($konten['body_html'])) {
            // Migrasi halus untuk dokumen lama (tersimpan sebelum Footer dibuka dari kunci)
            if (empty($konten['footer_di_kanvas']) && stripos((string) $konten['body_html'], 'Ditetapkan di') === false) {
                $konten['body_html'] = rtrim((string) $konten['body_html'])."\n".$this->buatFooterRuangTulisHtml($konten, $kopUnit, $komisariatId);
            }
            $konten['footer_di_kanvas'] = true;
            $konten['lampiran_html'] = (string) ($konten['lampiran_html'] ?? '');
            $konten['layout'] = array_merge($layoutDefault, is_array($konten['layout'] ?? null) ? $konten['layout'] : []);
            if ($kopTipe) {
                $konten['layout']['kop_tipe'] = $kopUnit;
            }

            return $konten;
        }

        $konten['layout'] = array_merge($layoutDefault, is_array($konten['layout'] ?? null) ? $konten['layout'] : []);
        if ($kopTipe) {
            $konten['layout']['kop_tipe'] = $kopUnit;
        }
        $built = $this->bangunHtmlDariStruktur($jenis, $konten, $komisariatId);
        $konten['body_html'] = $built['body_html'];
        if ($paksaBangunUlang || trim((string) ($konten['lampiran_html'] ?? '')) === '') {
            $konten['lampiran_html'] = $built['lampiran_html'];
        }
        $konten['footer_di_kanvas'] = true;

        return $konten;
    }

    /**
     * Bangun blok Footer & Tanda Tangan yang bebas diedit langsung di kanvas Word (tidak lagi dikunci).
     *
     * @param  array<string, mixed>  $konten
     */
    public function buatFooterEditableHtml(array $konten = [], ?string $kopTipe = null): string
    {
        $unit = $kopTipe ?: ((string) ($konten['layout']['kop_tipe'] ?? '') ?: WorkspaceDokumen::UNIT_BPL);
        $hf = $this->headerFooter($unit);
        $esc = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $salam = $esc((string) ($hf['salam_penutup'] ?? 'Billahittaufiq wal hidayah'));
        $tempat = $esc((string) ($konten['tempat_tetap'] ?? $hf['tempat_default'] ?? 'Kabupaten Bekasi'));
        $hijriah = $esc((string) ($konten['tanggal_hijriah'] ?? '1448 H'));
        $masehi = $esc((string) ($konten['tanggal_masehi'] ?? now()->translatedFormat('d F Y').' M'));
        $instansi = $esc((string) ($hf['penandatangan_instansi'] ?? 'BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI'));
        $ketuaNama = $esc((string) ($hf['ketua_nama'] ?? 'KETUA UMUM'));
        $ketuaJab = $esc((string) ($hf['ketua_jabatan'] ?? 'KETUA UMUM'));
        $sekNama = $esc((string) ($hf['sekretaris_nama'] ?? 'SEKRETARIS UMUM'));
        $sekJab = $esc((string) ($hf['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM'));

        $ttdHeight = (int) ($hf['ttd_height'] ?? 62);
        $ttdBoxHeight = $ttdHeight + 12;
        $ttdKetuaWidth = (int) ($hf['ttd_ketua_width'] ?? max(90, (int) round($ttdHeight * 2.1)));
        $ttdSekWidth = (int) ($hf['ttd_sekretaris_width'] ?? max(90, (int) round($ttdHeight * 2.1)));
        $stempelWidth = (int) ($hf['stempel_width'] ?? 96);
        $stempelHeightCss = ! empty($hf['stempel_height']) ? ((int) $hf['stempel_height']).'px' : 'auto';

        // Format baris instansi agar rapi per baris (PENGURUS / BPL / HMI / CABANG ...) sejajar kiri di kolom kanan
        $instansiRapi = preg_replace(
            '/\s+(HIMPUNAN MAHASISWA ISLAM)\s+(CABANG\b)/i',
            '<br>$1<br>$2',
            $instansi
        ) ?: $instansi;

        $imgTtdKetua = ! empty($hf['ttd_ketua_berkas_id'])
            ? '<img src="/workspace/aset/'.((int) $hf['ttd_ketua_berkas_id']).'?trim=1" alt="TTD Ketua" style="position: relative; z-index: 2; width: '.$ttdKetuaWidth.'px; height: auto; display: block; margin: 0;">'
            : '<br><br><br>';
        $imgTtdSek = ! empty($hf['ttd_sekretaris_berkas_id'])
            ? '<img src="/workspace/aset/'.((int) $hf['ttd_sekretaris_berkas_id']).'?trim=1" alt="TTD Sekretaris" style="position: relative; z-index: 2; width: '.$ttdSekWidth.'px; height: auto; display: block; margin: 0 0 0 8px;">'
            : '<br><br><br>';
        $imgStempel = ! empty($hf['stempel_berkas_id'])
            ? '<img src="/workspace/aset/'.((int) $hf['stempel_berkas_id']).'?trim=1" alt="Stempel" style="position: absolute; left: -24px; top: -20px; width: '.$stempelWidth.'px; height: '.$stempelHeightCss.'; opacity: 0.85; z-index: 1;">'
            : '';

        return <<<HTML
<p style="font-style: italic; font-weight: bold; margin: 16px 0 10px;">{$salam}</p>
<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 4px;">
<tbody>
<tr>
<td style="width: 48%; text-align: left; vertical-align: bottom; padding-left: 16px;"><div style="position: relative; width: 100%; padding-top: 6px;"><div style="min-height: {$ttdBoxHeight}px;">{$imgTtdKetua}</div><p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; text-align: left; margin: 4px 0 0;">{$ketuaNama}</p><p style="position: relative; z-index: 2; font-weight: bold; text-align: left; margin: 0;">{$ketuaJab}</p></div></td>
<td style="width: 52%; text-align: left; vertical-align: top;"><table class="ws-meta" style="width: 100%; border-collapse: collapse; margin: 0 0 10px;"><tbody><tr><td style="width: 96px; padding: 1px 2px;">Ditetapkan di</td><td style="width: 12px; padding: 1px 2px;">:</td><td style="padding: 1px 2px;">{$tempat}</td></tr><tr><td style="padding: 1px 2px;">Pada Tanggal</td><td style="padding: 1px 2px;">:</td><td style="padding: 1px 2px;"><u>{$hijriah}</u></td></tr><tr><td style="padding: 1px 2px;"></td><td style="padding: 1px 2px;"></td><td style="padding: 2px 2px 1px;">{$masehi}</td></tr></tbody></table><p style="text-align: left; font-weight: bold; line-height: 1.35; margin: 4px 0 8px;">PENGURUS<br>{$instansiRapi}</p><div style="position: relative; width: 100%; padding-top: 6px;">{$imgStempel}<div style="min-height: {$ttdBoxHeight}px;">{$imgTtdSek}</div><p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; text-align: left; margin: 4px 0 0;">{$sekNama}</p><p style="position: relative; z-index: 2; font-weight: bold; text-align: left; margin: 0;">{$sekJab}</p></div></td>
</tr>
</tbody>
</table>
HTML;
    }

    /**
     * Bangun blok penutup (tanggal Hijriah/Masehi sejajar, instansi, 2 tanda tangan, & stempel)
     * 100% identik dengan format Ruang Tulis (.l-close / .l-penetapan / .l-sign-gap).
     *
     * @param  array<string, mixed>  $konten
     */
    public function buatFooterRuangTulisHtml(array $konten = [], ?string $kopTipe = null, ?int $komisariatId = null): string
    {
        $unit = WorkspaceDokumen::normalisasiUnit((string) ($kopTipe ?: ($konten['layout']['kop_tipe'] ?? ($konten['unit'] ?? WorkspaceDokumen::UNIT_BPL))));
        $hf = $this->headerFooter($unit, $komisariatId);
        $rt = app(WorkspaceRuangTulisService::class);
        $pejabatList = $rt->daftarPenandaTangan($unit, $komisariatId);
        $penomoran = $rt->konfigurasiPenomoran($unit, $komisariatId);
        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $p1 = $pejabatList[0] ?? null;
        $p2 = $pejabatList[1] ?? $p1;
        $ketuaNama = $esc((string) ($p1['nama'] ?? $hf['ketua_nama'] ?? 'Ketua Umum'));
        $ketuaJab = $esc((string) ($p1['jabatan'] ?? $hf['ketua_jabatan'] ?? 'Ketua Umum'));
        $sekNama = $esc((string) ($p2['nama'] ?? $hf['sekretaris_nama'] ?? 'Sekretaris Umum'));
        $sekJab = $esc((string) ($p2['jabatan'] ?? $hf['sekretaris_jabatan'] ?? 'Sekretaris Umum'));

        $ttd1Id = ! empty($p1['ttd_berkas_id']) ? (int) $p1['ttd_berkas_id'] : (! empty($hf['ttd_ketua_berkas_id']) ? (int) $hf['ttd_ketua_berkas_id'] : null);
        $ttd2Id = ! empty($p2['ttd_berkas_id']) ? (int) $p2['ttd_berkas_id'] : (! empty($hf['ttd_sekretaris_berkas_id']) ? (int) $hf['ttd_sekretaris_berkas_id'] : null);
        $stempelId = ! empty($hf['stempel_berkas_id']) ? (int) $hf['stempel_berkas_id'] : null;

        $tglCarbon = ! empty($konten['tanggal_iso']) ? \Carbon\Carbon::parse((string) $konten['tanggal_iso']) : now();
        $hij = $rt->tanggalHijriah($tglCarbon, (int) ($penomoran['koreksi_hijriah'] ?? 0));
        $hijHariBulan = $esc($hij['hari'].' '.$hij['bulan_nama']);
        $hijTahun = $esc($hij['tahun'].' H');
        $masHariBulan = $esc($tglCarbon->translatedFormat('j F'));
        $masTahun = $esc($tglCarbon->format('Y').' M');
        $tempat = $esc((string) ($konten['tempat_tetap'] ?? $hf['kota'] ?? $hf['tempat_default'] ?? 'Kabupaten Bekasi'));

        $jenisAktif = trim((string) ($konten['jenis'] ?? ''));
        $jenisDef = $jenisAktif !== '' ? $rt->detailJenis($jenisAktif) : null;
        $signLayoutKonten = is_array($konten['rt_sign_layout'] ?? null) ? $konten['rt_sign_layout'] : [];
        $blokKananCm = round(max(4.0, min(14.0, (float) ($signLayoutKonten['rightStart'] ?? $jenisDef['blok_kanan_cm'] ?? ($jenisAktif === WorkspaceDokumen::JENIS_BERITA_ACARA ? 10.6 : 9.8)))), 2);
        $contentW = 17.59;
        $rightColW = round(max(3.5, $contentW - $blokKananCm), 2);
        $leftIndentCm = round(max(0.0, min(8.0, (float) ($signLayoutKonten['leftIndent'] ?? $jenisDef['jorok_kiri_cm'] ?? 0))), 2);
        $tinggiTtdCm = round(max(1.0, min(5.0, (float) ($signLayoutKonten['gap'] ?? $jenisDef['tinggi_ttd_cm'] ?? 2.2))), 2);
        $leftBoxW = round(max(3.5, $blokKananCm - $leftIndentCm), 2);
        $gayaTgl = (string) ($jenisDef['gaya_tanggal'] ?? 'kota');
        $wrapKiri = static fn (string $isi): string => $leftIndentCm > 0 ? '<div style="padding-left:'.$leftIndentCm.'cm">'.$isi.'</div>' : $isi;

        $posSig1 = $ttd1Id ? $this->hitungPosisiTengahMark($ttd1Id, null, $leftBoxW, $tinggiTtdCm, 'sig', false) : null;
        $posSig2 = $ttd2Id ? $this->hitungPosisiTengahMark($ttd2Id, null, $rightColW, $tinggiTtdCm, 'sig', false) : null;
        $posStamp = $stempelId ? $this->hitungPosisiTengahMark($stempelId, null, $rightColW, $tinggiTtdCm, 'stamp', (bool) $ttd2Id) : null;

        $markSig1 = $posSig1
            ? '<img class="l-mark l-mark-sig" src="/workspace/aset/'.$ttd1Id.'" alt="TTD 1" style="left:'.$posSig1['x'].'cm;top:'.$posSig1['y'].'cm;width:'.$posSig1['w'].'cm;">'
            : '';
        $markSig2 = $posSig2
            ? '<img class="l-mark l-mark-sig" src="/workspace/aset/'.$ttd2Id.'" alt="TTD 2" style="left:'.$posSig2['x'].'cm;top:'.$posSig2['y'].'cm;width:'.$posSig2['w'].'cm;">'
            : '';
        $markStamp = $posStamp
            ? '<img class="l-mark l-mark-stamp" src="/workspace/aset/'.$stempelId.'" alt="Stempel" style="left:'.$posStamp['x'].'cm;top:'.$posStamp['y'].'cm;width:'.$posStamp['w'].'cm;">'
            : '';

        $pihakBarisResolved = $rt->resolusiPihakBerwenang($jenisDef, $unit, $komisariatId, $konten);
        $authHtml = '';
        foreach ($pihakBarisResolved as $pb) {
            $tPb = trim((string) ($pb['teks'] ?? ''));
            if ($tPb === '') {
                continue;
            }
            $authHtml .= '<p class="l-auth" style="'.$this->gayaCssBarisPihakBerwenang($pb, false).'">'.$esc($tPb).'</p>';
        }

        $puSt = 'border-bottom:1px solid #000;padding-bottom:1.5pt;white-space:nowrap';
        $pySt = 'text-align:right;white-space:nowrap';
        if ($gayaTgl === 'ditetapkan') {
            $penetapan = '<table class="l-penetapan" style="width:100%">'
                .'<tr><td class="l-pk">Ditetapkan di</td><td class="l-pc">:</td><td colspan="2">'.$tempat.'</td></tr>'
                .'<tr><td class="l-pk">Pada Tanggal</td><td class="l-pc">:</td><td class="l-pd l-pu" style="'.$puSt.'">'.$hijHariBulan.'</td><td class="l-py l-pu" style="'.$puSt.';'.$pySt.'">'.$hijTahun.'</td></tr>'
                .'<tr><td></td><td></td><td class="l-pd" style="white-space:nowrap">'.$masHariBulan.'</td><td class="l-py" style="'.$pySt.'">'.$masTahun.'</td></tr>'
                .'</table>';
        } else {
            $penetapan = '<table class="l-penetapan l-sdate-t" style="width:100%">'
                .'<tr><td class="l-pk" style="width:1%;white-space:nowrap">'.$tempat.',</td><td class="l-pd l-pu" style="'.$puSt.'">'.$hijHariBulan.'</td><td class="l-py l-pu" style="'.$puSt.';'.$pySt.'">'.$hijTahun.'</td></tr>'
                .'<tr><td class="l-pk"></td><td class="l-pd" style="white-space:nowrap">'.$masHariBulan.'</td><td class="l-py" style="'.$pySt.'">'.$masTahun.'</td></tr>'
                .'</table>';
        }

        return '<table class="l-close l-close-salam" style="width:100%">'
            .'<colgroup><col style="width:'.$blokKananCm.'cm"><col style="width:'.$rightColW.'cm"></colgroup>'
            .'<tr><td class="l-cl" style="width:'.$blokKananCm.'cm"></td><td class="l-cr" style="width:'.$rightColW.'cm">'.$penetapan.'</td></tr>'
            .'<tr><td class="l-cl" style="width:'.$blokKananCm.'cm"></td><td class="l-cr" style="width:'.$rightColW.'cm"><div class="l-auth-wrap">'.$authHtml.'</div></td></tr>'
            .'<tr><td class="l-cl" style="width:'.$blokKananCm.'cm">'.$wrapKiri('<div class="l-sign-gap" style="height:'.$tinggiTtdCm.'cm">'.$markSig1.'</div>').'</td>'
            .'<td class="l-cr" style="width:'.$rightColW.'cm"><div class="l-sign-gap" style="height:'.$tinggiTtdCm.'cm">'.$markSig2.$markStamp.'</div></td></tr>'
            .'<tr><td class="l-cl" style="width:'.$blokKananCm.'cm">'.$wrapKiri('<b style="font-weight:bold"><u style="text-decoration:underline">'.$ketuaNama.'</u></b>').'</td><td class="l-cr" style="width:'.$rightColW.'cm"><b style="font-weight:bold"><u style="text-decoration:underline">'.$sekNama.'</u></b></td></tr>'
            .'<tr><td class="l-cl" style="width:'.$blokKananCm.'cm">'.$wrapKiri($ketuaJab).'</td><td class="l-cr" style="width:'.$rightColW.'cm">'.$sekJab.'</td></tr>'
            .'</table>';
    }

    /**
     * Bangun HTML awal bergaya Ruang Tulis dari data terstruktur (SK MoT, SK Screener, Surat Mandat, Berita Acara).
     *
     * @param  array<string, mixed>  $konten
     * @return array{body_html: string, lampiran_html: string}
     */
    public function bangunHtmlDariStruktur(string $jenis, array $konten, ?int $komisariatId = null): array
    {
        $esc = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $nl = fn (string $s): string => nl2br($esc($s));

        if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
            $judul = $esc((string) ($konten['judul_dokumen'] ?? 'SURAT KEPUTUSAN'));
            $nomor = $esc((string) ($konten['nomor'] ?? '-'));
            $tentang = $esc((string) ($konten['tentang'] ?? ''));
            $pembuka = $esc((string) ($konten['pembuka'] ?? ''));
            $pecahButir = static function (string $teks) use ($esc): string {
                $baris = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $teks) ?: [])));
                if (count($baris) <= 1) {
                    return $esc($baris[0] ?? '-');
                }
                $tr = '';
                foreach ($baris as $b) {
                    if (preg_match('/^([0-9]+\.|[a-z]\.)\s+(.*)$/iu', $b, $m) === 1) {
                        $tr .= '<tr><td class="f-im">'.$esc($m[1]).'</td><td class="f-it">'.$esc($m[2]).'</td></tr>';
                    } else {
                        $tr .= '<tr><td class="f-im"></td><td class="f-it">'.$esc($b).'</td></tr>';
                    }
                }

                return '<table class="f-items">'.$tr.'</table>';
            };

            $menimbang = $pecahButir((string) ($konten['menimbang'] ?? '-'));
            $mengingat = $pecahButir((string) ($konten['mengingat'] ?? '-'));
            $memperhatikan = $pecahButir((string) ($konten['memperhatikan'] ?? '-'));
            $menetapkan = $pecahButir((string) ($konten['menetapkan'] ?? '-'));

            $kontenSk = $konten;
            $kontenSk['jenis'] = $jenis;
            $kopUnitSk = (string) ($konten['layout']['kop_tipe'] ?? ($konten['unit'] ?? WorkspaceDokumen::UNIT_BPL));

            $body = '<div class="l-title l-title-sk" style="margin-top: 6pt;"><p style="font-size: 13pt; font-weight: bold; text-decoration: none;">'.$judul.'</p></div>'
                .'<p class="l-no" style="margin: 6pt 0 0;">Nomor: '.$nomor.'</p>'
                .'<p class="l-tentang-k" style="margin-top: 8pt;">TENTANG</p>'
                .'<div class="l-tentang"><p style="font-size: 11pt; font-weight: bold; text-decoration: none;">'.$tentang.'</p></div>'
                .'<div class="l-sep" style="margin: 6pt 0 6pt;"></div>'
                .'<div class="l-body l-body-rata">'
                .'<p class="f-p">'.$pembuka.'</p>'
                .'<table class="f-detail f-kons">'
                .'<tr><td class="f-dk">Menimbang</td><td class="f-dc">:</td><td class="f-dv">'.$menimbang.'</td></tr>'
                .'<tr><td class="f-dk">Mengingat</td><td class="f-dc">:</td><td class="f-dv">'.$mengingat.'</td></tr>'
                .'<tr><td class="f-dk">Memperhatikan</td><td class="f-dc">:</td><td class="f-dv">'.$memperhatikan.'</td></tr>'
                .'<tr class="f-kons-mid"><td colspan="3"><p class="f-p f-center"><strong>MEMUTUSKAN</strong></p></td></tr>'
                .'<tr><td class="f-dk">Menetapkan</td><td class="f-dc">:</td><td class="f-dv">'.$menetapkan.'</td></tr>'
                .'</table></div>'
                ."\n".$this->buatFooterRuangTulisHtml($kontenSk, $kopUnitSk, $komisariatId);

            $rows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
            $lampJudul = $esc((string) ($konten['lampiran_judul'] ?? 'Daftar Lampiran:'));
            $trHtml = '';
            foreach ($rows as $i => $r) {
                $no = $i + 1;
                $nm = $esc((string) ($r['nama'] ?? '-'));
                $pr = $esc((string) ($r['peran'] ?? '-'));
                $trHtml .= "<tr><td style=\"width: 10%;\">{$no}.</td><td>{$nm}</td><td style=\"width: 35%;\">{$pr}</td></tr>";
            }
            $lampiran = $rows !== []
                ? '<table class="l-lamp-head" style="font-weight: bold; width: 100%;"><tr><td class="l-lk" style="white-space:nowrap;width:1%;padding-right:4pt;">Lampiran</td><td class="l-lc" style="white-space:nowrap;width:1%;padding-right:6pt;">:</td><td class="l-lv" style="text-align:left;">'.$judul.' Nomor: '.$nomor.' Tentang '.$tentang.'</td></tr></table>'
                    .'<div class="l-body l-body-rata"><p class="f-p">'.$lampJudul.'</p>'
                    .'<table class="f-table"><colgroup><col style="width: 10%;"><col style="width: 55%;"><col style="width: 35%;"></colgroup>'
                    .'<tr><th>No</th><th>Nama</th><th>Jabatan / Peran</th></tr>'.$trHtml.'</table></div>'
                : '';

            return ['body_html' => $body, 'lampiran_html' => $lampiran];
        }

        if ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT) {
            $judul = $esc((string) ($konten['judul_dokumen'] ?? 'SURAT MANDAT'));
            $nomor = $esc((string) ($konten['nomor'] ?? '-'));
            $pembuka = $esc((string) ($konten['pembuka'] ?? ''));
            $nama = $esc((string) ($konten['nama_kader'] ?? '-'));
            $kom = $esc((string) ($konten['komisariat'] ?? '-'));
            $kampus = $esc((string) ($konten['kampus'] ?? '-'));
            $jenjang = $esc((string) ($konten['jenjang'] ?? '-'));
            $peny = $esc((string) ($konten['penyelenggara'] ?? '-'));
            $tgl = $esc((string) ($konten['tanggal_kegiatan'] ?? '-'));
            $isi = $nl((string) ($konten['isi_mandat'] ?? ''));
            $penutup = $nl((string) ($konten['penutup'] ?? ''));

            $kontenSm = $konten;
            $kontenSm['jenis'] = $jenis;
            $kopUnitSm = (string) ($konten['layout']['kop_tipe'] ?? ($konten['unit'] ?? WorkspaceDokumen::UNIT_PA));

            $body = '<div class="l-title"><p>'.$judul.'</p></div>'
                .'<p class="l-no">Nomor: '.$nomor.'</p>'
                .'<div class="l-body l-body-rata">'
                .'<p class="f-p">'.$pembuka.'</p>'
                .'<table class="f-detail" style="margin-left: 0;"><tbody>'
                .'<tr><td class="f-dk" style="width: 4.5cm;">Nama Lengkap</td><td class="f-dc">:</td><td class="f-dv"><strong>'.$nama.'</strong></td></tr>'
                .'<tr><td class="f-dk">Komisariat</td><td class="f-dc">:</td><td class="f-dv">'.$kom.'</td></tr>'
                .'<tr><td class="f-dk">Asal Kampus / NIM</td><td class="f-dc">:</td><td class="f-dv">'.$kampus.'</td></tr>'
                .'<tr><td class="f-dk">Jenjang Pelatihan</td><td class="f-dc">:</td><td class="f-dv">'.$jenjang.'</td></tr>'
                .'<tr><td class="f-dk">Penyelenggara</td><td class="f-dc">:</td><td class="f-dv">'.$peny.'</td></tr>'
                .'<tr><td class="f-dk">Tanggal Pelaksanaan</td><td class="f-dc">:</td><td class="f-dv">'.$tgl.'</td></tr>'
                .'</tbody></table>'
                .'<p class="f-p">'.$isi.'</p>'
                .'<p class="f-p">'.$penutup.'</p>'
                .'</div>'
                ."\n".$this->buatFooterRuangTulisHtml($kontenSm, $kopUnitSm, $komisariatId);

            return ['body_html' => $body, 'lampiran_html' => ''];
        }

        if ($jenis !== WorkspaceDokumen::JENIS_BERITA_ACARA) {
            return $this->bangunHtmlRuangTulis($jenis, $konten);
        }

        // Berita Acara (Agenda / Rapat Harian / LK I) — mengikuti tata letak Ruang Tulis 1:1
        $judul = $esc((string) ($konten['judul_dokumen'] ?? 'BERITA ACARA KEGIATAN'));
        $nomor = trim((string) ($konten['nomor'] ?? ''));
        $nomorLine = ($nomor !== '' && $nomor !== '-') ? '<p class="l-no">Nomor: '.$esc($nomor).'</p>' : '<p class="l-no">&nbsp;</p>';
        $jenisKeg = $esc((string) ($konten['jenis_kegiatan'] ?? '-'));
        $namaKeg = $esc((string) ($konten['nama_kegiatan'] ?? '-'));
        $tglWkt = $esc((string) ($konten['tanggal_waktu'] ?? '-'));
        $tempat = $esc((string) ($konten['tempat'] ?? '-'));
        $peny = $esc((string) ($konten['penyelenggara'] ?? '-'));
        $pemateri = trim((string) ($konten['pemateri_pimpinan'] ?? ''));
        $notulis = trim((string) ($konten['notulis'] ?? ''));
        $ringkasan = $nl((string) ($konten['ringkasan'] ?? '-'));
        $poin = trim((string) ($konten['poin_penting'] ?? ''));
        $tindak = trim((string) ($konten['tindak_lanjut'] ?? ''));
        $lain = trim((string) ($konten['hadir_lainnya'] ?? ''));

        $detailRows = [
            ['Jenis Kegiatan', $jenisKeg],
            ['Nama Kegiatan', '<strong>'.$namaKeg.'</strong>'],
            ['Hari / Tanggal &amp; Waktu', $tglWkt],
            ['Tempat', $tempat],
            ['Penyelenggara', $peny],
        ];
        if ($pemateri !== '' && $pemateri !== '-') {
            $detailRows[] = ['Pemateri / Pimpinan', $esc($pemateri)];
        }
        if ($notulis !== '' && $notulis !== '-') {
            $detailRows[] = ['Notulis', $esc($notulis)];
        }
        $detailHtml = '<table class="f-detail" style="margin-left: 0;"><tbody>';
        foreach ($detailRows as [$lbl, $val]) {
            $detailHtml .= '<tr><td class="f-dk" style="width: 4.6cm;">'.$lbl.'</td><td class="f-dc">:</td><td class="f-dv">'.$val.'</td></tr>';
        }
        $detailHtml .= '</tbody></table>';

        $extraSections = '';
        if ($poin !== '') {
            $extraSections .= '<p class="f-h2">Poin Penting</p><p class="f-p">'.$nl($poin).'</p>';
        }
        if ($tindak !== '') {
            $extraSections .= '<p class="f-h2">Tindak Lanjut</p><p class="f-p">'.$nl($tindak).'</p>';
        }
        if ($lain !== '') {
            $extraSections .= '<p class="f-h2">Keterangan &amp; Peserta Lainnya</p><p class="f-p">'.$nl($lain).'</p>';
        }

        $kopUnitBa = (string) ($konten['layout']['kop_tipe'] ?? ($konten['unit'] ?? WorkspaceDokumen::UNIT_BPL));
        $konten['jenis'] = $jenis;
        $body = '<div class="l-title"><p>'.$judul.'</p></div>'
            .$nomorLine
            .$detailHtml
            .'<p class="f-h2">Ringkasan &amp; Pembahasan</p>'
            .'<p class="f-p">'.$ringkasan.'</p>'
            .$extraSections
            ."\n".$this->buatFooterRuangTulisHtml($konten, $kopUnitBa, $komisariatId);

        $rows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
        $lampJudul = $esc((string) ($konten['lampiran_judul'] ?? 'Daftar Kehadiran & Catatan Peserta:'));
        $trHtml = '';
        foreach ($rows as $i => $r) {
            $no = $i + 1;
            $nm = $esc((string) ($r['nama'] ?? '-'));
            $k2 = $esc((string) ($r['kolom2'] ?? '-'));
            $k3 = $esc((string) ($r['kolom3'] ?? '-'));
            $ct = $esc((string) ($r['catatan'] ?? '-'));
            $trHtml .= '<tr><td style="width: 34px; text-align: center;">'.$no.'</td><td>'.$nm.'</td><td>'.$k2.'</td><td>'.$k3.'</td><td>'.$ct.'</td></tr>';
        }
        $rtBa = app(WorkspaceRuangTulisService::class);
        $defBa = $rtBa->detailJenis(WorkspaceDokumen::JENIS_BERITA_ACARA);
        $pbBaRows = $rtBa->resolusiPihakBerwenang($defBa, $kopUnitBa, $komisariatId, $konten);
        $pbBaTeks = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_filter(array_map(
            static fn (array $r): string => trim((string) ($r['teks'] ?? '')),
            $pbBaRows
        )))));
        $nomorBaTeks = ($nomor !== '' && $nomor !== '-') ? 'Nomor: '.$nomor : '';
        $kepalaBaGabung = trim((string) preg_replace('/\s{2,}/', ' ', trim(implode(' ', array_filter([
            (string) ($konten['judul_dokumen'] ?? 'BERITA ACARA KEGIATAN'),
            $nomorBaTeks,
            $pbBaTeks,
        ])))));
        $headLampBa = '<table class="l-lamp-head" style="font-weight:bold;width:100%"><tr><td class="l-lk" style="white-space:nowrap;width:1%;padding-right:4pt">Lampiran</td><td class="l-lc" style="white-space:nowrap;width:1%;padding-right:6pt">:</td><td class="l-lv" style="text-align:left">'.$esc($kepalaBaGabung).'</td></tr></table>';

        $teksLampBa = trim((string) ($konten['isi_lampiran_teks'] ?? ($konten['lampiran_text'] ?? '')));
        $lampAktifBa = array_key_exists('lampiran_on', $konten)
            ? (bool) $konten['lampiran_on']
            : ($rows !== [] || $teksLampBa !== '');

        $lampiran = '';
        if ($lampAktifBa) {
            if ($rows !== []) {
                $lampiran = $headLampBa
                    .'<div class="l-body l-body-rata"><p class="f-p" style="text-indent: 0;">'.$lampJudul.'</p>'
                    .'<table class="f-table"><thead><tr><th style="width: 34px;">No</th><th>Nama</th><th>Konfirmasi / NIM</th><th>Status / Nilai</th><th>Catatan</th></tr></thead><tbody>'.$trHtml.'</tbody></table></div>';
            } elseif ($teksLampBa !== '') {
                $lampiran = $headLampBa
                    .'<div class="l-body l-body-rata">'.$this->formatParagrafDanRincian($teksLampBa).'</div>';
            }
        }

        return ['body_html' => $body, 'lampiran_html' => $lampiran];
    }

    /**
     * Bangun HTML awal untuk 10 jenis surat Ruang Tulis + jenis kustom (Surat Dinas Bersalam / Naskah Berjudul / SK / Kosong).
     *
     * @param  array<string, mixed>  $konten
     * @return array{body_html: string, lampiran_html: string}
     */
    private function bangunHtmlRuangTulis(string $jenis, array $konten): array
    {
        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $rt = app(WorkspaceRuangTulisService::class);
        $def = $rt->detailJenis($jenis);
        $unit = WorkspaceDokumen::normalisasiUnit((string) ($konten['layout']['kop_tipe'] ?? ($konten['unit'] ?? 'bpl')));
        $komisariatId = isset($konten['komisariat_id']) && (int) $konten['komisariat_id'] > 0 ? (int) $konten['komisariat_id'] : null;
        $hf = $this->headerFooter($unit, $komisariatId);
        $pejabatList = $rt->daftarPenandaTangan($unit, $komisariatId);

        $bentuk = (string) ($konten['bentuk'] ?? ($def['bentuk'] ?? 'naskah'));
        $nomor = trim((string) ($konten['nomor'] ?? ''));
        $nomorTampil = $nomor !== '' ? $esc($nomor) : '(nomor belum diambil)';
        $perihal = $esc((string) ($konten['perihal'] ?? ($def['perihal_bawaan'] ?? '')));
        $lampKet = $esc((string) ($konten['lampiran_ket'] ?? ($konten['baris_lampiran'] ?? ($def['baris_lampiran'] ?? '-'))));
        $kepada = trim((string) ($konten['kepada'] ?? ($def['kepada_bawaan'] ?? '')));
        $kepadaHtml = nl2br($esc($kepada));
        $isiTeks = (string) ($konten['body_text'] ?? ($konten['isi_teks'] ?? ($def['isi_baku'] ?? '')));
        $isiHtml = $this->formatParagrafDanRincian($isiTeks);

        $body = '';

        if ($bentuk === 'surat_bersalam' || $bentuk === 'surat_dinas') {
            $salamBuka = $esc((string) ($konten['salam_pembuka'] ?? ($def['salam_pembuka'] ?? "Assalamu'alaikum Wr. Wb.")));
            $salamTutup = $esc((string) ($konten['salam_penutup'] ?? ($def['salam_penutup'] ?? 'Billahittaufiq Wal Hidayah')));
            $salamAkhir = $esc((string) ($konten['salam_akhir'] ?? ($def['salam_akhir'] ?? "Wassalamu'alaikum Wr. Wb.")));

            if ($jenis === WorkspaceDokumen::JENIS_KOSONG) {
                $body = '<p style="text-align: justify; margin: 6px 0;">'.$esc($isiTeks ?: 'Tulis isi surat Anda di sini...').'</p>';
            } else {
                $gapBawah = $bentuk === 'surat_bersalam' ? '5.5em' : '12px';
                $body .= '<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin: 4px 0 '.$gapBawah.';"><tbody><tr>';
                $body .= '<td style="width: 58%; vertical-align: top;">'
                    .'<table class="ws-meta" style="width: 100%; border-collapse: collapse;"><tbody>'
                    .'<tr><td style="width: 56px; padding: 1px 2px; white-space: nowrap;">Nomor</td><td style="width: 10px; padding: 1px 2px; text-align: center;">:</td><td style="padding: 1px 2px;">'.$nomorTampil.'</td></tr>'
                    .'<tr><td style="width: 56px; padding: 1px 2px; white-space: nowrap;">Lamp.</td><td style="width: 10px; padding: 1px 2px; text-align: center;">:</td><td style="padding: 1px 2px;">'.$lampKet.'</td></tr>'
                    .'<tr><td style="width: 56px; padding: 1px 2px; vertical-align: top; white-space: nowrap;">Perihal</td><td style="width: 10px; padding: 1px 2px; vertical-align: top; text-align: center;">:</td><td style="padding: 1px 2px; font-weight: bold;">'.((! array_key_exists('perihal_underline', $konten) || ! empty($konten['perihal_underline'])) ? '<u style="text-decoration: underline;">'.$perihal.'</u>' : $perihal).'</td></tr>'
                    .'</tbody></table></td>';
                $body .= '<td style="width: 42%; vertical-align: top; padding-left: 14px;">'
                    .'<p style="margin: 0;">Kepada Yth.</p>'
                    .'<p style="margin: 2px 0 0; font-weight: bold;">'.$kepadaHtml.'</p>'
                    .'</td>';
                $body .= '</tr></tbody></table>';

                if ($bentuk === 'surat_bersalam') {
                    $body .= '<p style="font-style: italic; font-weight: bold; margin: 0 0 8px;">'.$salamBuka.'</p>';
                }
                $body .= $isiHtml;
                if ($bentuk === 'surat_bersalam') {
                    $body .= '<p style="font-style: italic; font-weight: bold; margin: 12px 0 2px;">'.$salamTutup.'</p>';
                    $body .= '<p style="font-style: italic; font-weight: bold; margin: 0 0 10px;">'.$salamAkhir.'</p>';
                }
            }
        } else {
            // Naskah berjudul (SK, Surat Tugas, Surat Keterangan, Pengumuman, kustom)
            $judulLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($konten['judul_dokumen'] ?? strtoupper(WorkspaceDokumen::labelJenis($jenis)))) ?: [])));
            foreach ($judulLines as $idx => $jl) {
                $ul = empty($def['pakai_tentang']) && $idx === 0 ? ' text-decoration: underline;' : '';
                $sz = $idx === 0 ? ' font-size: 13px; letter-spacing: 1.5px;' : '';
                $body .= '<p style="text-align: center; font-weight: bold;'.$ul.$sz.' margin: 0 0 3px;">'.$esc($jl).'</p>';
            }
            $nomorOpsionalSk = $jenis === WorkspaceDokumen::JENIS_SK_KELULUSAN;
            if (! $nomorOpsionalSk || $nomor !== '') {
                $body .= '<p style="text-align: center; margin: 0 0 8px;">Nomor : '.$nomorTampil.'</p>';
            }

            if (! empty($def['pakai_tentang']) || ! empty($konten['pakai_tentang'])) {
                $tentang = trim((string) ($konten['tentang'] ?? 'PENETAPAN ...'));
                $body .= '<p style="text-align: center; margin: 4px 0 2px;">Tentang:</p>';
                $body .= '<p style="text-align: center; font-weight: bold; margin: 0 0 8px;">'.nl2br($esc($tentang)).'</p>';
                $body .= '<hr style="border: 0; border-top: 1.5px solid #000000; margin: 4px 0 10px;">';
            }

            $body .= $isiHtml;
        }

        // Susun footer tanda tangan sesuai unit & pengaturan jenis surat
        $body .= "\n".$this->buatFooterDariPengaturan($konten, $def, $hf, $pejabatList, $bentuk === 'surat_bersalam', $unit, $komisariatId);

        $tembusan = trim((string) ($konten['tembusan'] ?? ($def['tembusan_bawaan'] ?? '')));
        if ($tembusan !== '') {
            $body .= '<p style="margin: 12px 0 2px; font-weight: bold; text-decoration: underline;">Tembusan:</p>'
                .'<p style="margin: 0;">'.nl2br($esc($tembusan)).'</p>';
        }

        $lampiranHtml = '';
        $lampRows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
        $teksLampSumber = trim((string) ($konten['isi_lampiran_teks'] ?? ($konten['lampiran_text'] ?? '')));
        $lampiranAktif = array_key_exists('lampiran_on', $konten)
            ? (bool) $konten['lampiran_on']
            : (! empty($def['pakai_lampiran']) || $teksLampSumber !== '' || $lampRows !== []);
        if ($lampiranAktif && (! empty($def['pakai_lampiran']) || $teksLampSumber !== '' || $lampRows !== [])) {
            $isBa = $jenis === WorkspaceDokumen::JENIS_BERITA_ACARA;
            $kepalaLamp = (string) ($def['kepala_lampiran'] ?? ($isBa ? '{judul} Nomor: {nomor} {pihak_berwenang}' : '{judul} Nomor: {nomor} Tentang {tentang}'));
            $kepalaLamp = (string) preg_replace('/^\s*lampiran\s*:\s*/i', '', $kepalaLamp);
            if ($isBa && (stripos($kepalaLamp, '{tentang}') !== false || stripos($kepalaLamp, '{perihal}') !== false)) {
                $kepalaLamp = '{judul} Nomor: {nomor} {pihak_berwenang}';
            }
            if ($jenis === WorkspaceDokumen::JENIS_SK_KELULUSAN && $nomor === '') {
                $kepalaLamp = trim((string) preg_replace('/\s{2,}/', ' ', (string) preg_replace('/\s*Nomor\s*:?\s*\{nomor\}\s*/i', ' ', $kepalaLamp)));
            }
            $pbResolved = app(WorkspaceRuangTulisService::class)->resolusiPihakBerwenang($def, $unit, $komisariatId, $konten);
            $pbSatuParagraf = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_filter(array_map(
                static fn (array $r): string => trim((string) ($r['teks'] ?? '')),
                $pbResolved
            )))));
            $kepalaLamp = 'Lampiran : '.trim((string) preg_replace('/\s{2,}/', ' ', strtr($kepalaLamp, [
                '{judul}' => (string) ($konten['judul_dokumen'] ?? WorkspaceDokumen::labelJenis($jenis)),
                '{nomor}' => $nomor !== '' ? $nomor : '...',
                '{tentang}' => (string) ($konten['tentang'] ?? ($konten['perihal'] ?? '...')),
                '{perihal}' => (string) ($konten['perihal'] ?? ($konten['tentang'] ?? '...')),
                '{pihak_berwenang}' => $pbSatuParagraf,
                '{tanggal}' => (string) ($konten['tanggal_masehi'] ?? now()->translatedFormat('d F Y').' M'),
            ])));
            if ($lampRows !== []) {
                $lampJudul = trim((string) ($konten['lampiran_judul'] ?? ''));
                $lampiranHtml = '<p style="font-weight: bold; margin: 0 0 6px;">'.$esc($kepalaLamp).'</p>';
                if ($lampJudul !== '') {
                    $lampiranHtml .= '<p style="margin: 0 0 8px;">'.$esc($lampJudul).'</p>';
                }
                if ($jenis === WorkspaceDokumen::JENIS_SK_KELULUSAN) {
                    $lampiranHtml .= '<table class="ws-table f-table"><thead><tr><th>No</th><th>Nama Peserta</th><th>NIM / Asal</th><th>Status</th><th>Nilai / Catatan</th></tr></thead><tbody>';
                    foreach ($lampRows as $idx => $r) {
                        $lampiranHtml .= '<tr><td>'.($idx + 1).'</td><td>'.$esc((string) ($r['nama'] ?? '')).'</td><td>'.$esc((string) ($r['kolom2'] ?? '')).'</td><td>'.$esc((string) ($r['kolom3'] ?? '')).'</td><td>'.$esc((string) ($r['catatan'] ?? '')).'</td></tr>';
                    }
                    $lampiranHtml .= '</tbody></table>';
                } else {
                    $lampiranHtml .= '<table class="ws-table f-table"><thead><tr><th>No</th><th>Nama</th><th>Jabatan / Peran</th></tr></thead><tbody>';
                    foreach ($lampRows as $idx => $r) {
                        $lampiranHtml .= '<tr><td>'.($idx + 1).'</td><td>'.$esc((string) ($r['nama'] ?? '')).'</td><td>'.$esc((string) ($r['peran'] ?? ($r['kolom2'] ?? ''))).'</td></tr>';
                    }
                    $lampiranHtml .= '</tbody></table>';
                }
            } else {
                $isiLamp = $teksLampSumber !== '' ? $teksLampSumber : trim((string) ($def['isi_lampiran'] ?? ''));
                if ($isiLamp !== '') {
                    $lampiranHtml = '<p style="font-weight: bold; margin: 0 0 8px;">'.$esc($kepalaLamp).'</p>'
                        .$this->formatParagrafDanRincian($isiLamp);
                }
            }
        }

        return ['body_html' => $body, 'lampiran_html' => $lampiranHtml];
    }

    /**
     * Ubah teks polos dengan pola rincian (`Label : Nilai`) & paragraf menjadi HTML rapi dengan titik dua sejajar.
     */
    private function formatParagrafDanRincian(string $teks): string
    {
        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $barisList = preg_split('/\r\n|\r|\n/', trim($teks)) ?: [];
        $html = '';
        $rincianBuf = [];
        $tableRows = [];
        $tableWidths = [];

        $flushRincian = static function () use (&$rincianBuf, &$html, $esc): void {
            if ($rincianBuf === []) {
                return;
            }
            $html .= '<table class="ws-diktum" style="width: 100%; border-collapse: collapse; margin: 4px 0 8px;"><tbody>';
            foreach ($rincianBuf as [$lbl, $val]) {
                $html .= '<tr><td style="width: 145px; font-weight: bold; vertical-align: top; padding: 2px 4px 2px 0;">'.$esc($lbl).'</td>'
                    .'<td style="width: 14px; text-align: center; vertical-align: top; padding: 2px 0;">:</td>'
                    .'<td style="text-align: justify; vertical-align: top; padding: 2px 0;">'.$esc($val).'</td></tr>';
            }
            $html .= '</tbody></table>';
            $rincianBuf = [];
        };

        $flushTable = static function () use (&$tableRows, &$tableWidths, &$html, $esc): void {
            if ($tableRows === []) {
                return;
            }
            $html .= '<table class="ws-table f-table" style="width: 100%; border-collapse: collapse; margin: 6px 0 10px;">';
            foreach ($tableRows as $rIdx => $cells) {
                $tag = $rIdx === 0 ? 'th' : 'td';
                if ($rIdx === 0) {
                    $html .= '<thead><tr>';
                } elseif ($rIdx === 1) {
                    $html .= '<tbody><tr>';
                } else {
                    $html .= '<tr>';
                }
                foreach ($cells as $cIdx => $cell) {
                    $w = isset($tableWidths[$cIdx]) && $tableWidths[$cIdx] > 0 ? ' width: '.$tableWidths[$cIdx].'%;' : '';
                    $html .= '<'.$tag.' style="border: 1px solid #000; padding: 4px 6px; vertical-align: top;'.$w.'">'.$esc($cell).'</'.$tag.'>';
                }
                $html .= '</tr>';
                if ($rIdx === 0) {
                    $html .= '</thead>';
                }
            }
            if (count($tableRows) > 1) {
                $html .= '</tbody>';
            }
            $html .= '</table>';
            $tableRows = [];
            $tableWidths = [];
        };

        foreach ($barisList as $raw) {
            $line = trim($raw);
            if ($line === '') {
                $flushRincian();
                $flushTable();
                continue;
            }
            if (preg_match('/^\[tabel(?:\s*\|\s*lebar\s*:\s*([0-9,\s]+))?\]$/i', $line, $mt) === 1) {
                $flushRincian();
                $flushTable();
                if (! empty($mt[1])) {
                    $tableWidths = array_values(array_map('intval', array_filter(array_map('trim', explode(',', $mt[1])))));
                }
                continue;
            }
            if (str_starts_with($line, '|') && str_ends_with($line, '|')) {
                $flushRincian();
                $cells = array_map('trim', explode('|', trim($line, '|')));
                $tableRows[] = $cells;
                continue;
            }
            $flushTable();
            if ($line === 'MEMUTUSKAN') {
                $flushRincian();
                $html .= '<p style="text-align: center; font-weight: bold; letter-spacing: 2px; margin: 10px 0 6px;">MEMUTUSKAN</p>';
                continue;
            }
            if (preg_match('/^(#{2,3})\s+(.+)$/', $line, $mh) === 1) {
                $flushRincian();
                $isH2 = strlen($mh[1]) === 2;
                $html .= '<p style="font-weight: bold; margin: '.($isH2 ? '10px 0 4px; text-align: center;' : '8px 0 4px;').'">'.$esc(trim($mh[2])).'</p>';
                continue;
            }
            if (preg_match('/^\*\*(.+)\*\*$/', $line, $mb) === 1) {
                $flushRincian();
                $html .= '<p style="font-weight: bold; text-align: center; margin: 2px 0 8px;">'.$esc(trim($mb[1])).'</p>';
                continue;
            }
            if (preg_match('/^([A-Za-z0-9 \/\.()-]{2,28})\s*:\s*(.*)$/', $line, $m) === 1) {
                $rincianBuf[] = [trim($m[1]), trim($m[2])];
                continue;
            }
            $flushRincian();
            $html .= '<p style="text-align: justify; margin: 4px 0 8px;">'.$esc($line).'</p>';
        }
        $flushRincian();
        $flushTable();

        return $html;
    }

    /**
     * Bangun blok tanda tangan & tanggal sesuai pengaturan Jenis Surat + Penanda Tangan unit aktif.
     *
     * @param  array<string, mixed>  $konten
     * @param  ?array<string, mixed>  $def
     * @param  array<string, mixed>  $hf
     * @param  array<int, array<string, mixed>>  $pejabatList
     */
    /**
     * Susun deklarasi CSS inline untuk satu baris Pihak Berwenang (font-size, warna, B/I/U, Line & Paragraph Spacing).
     *
     * @param  array<string, mixed>  $pb
     */
    private function gayaCssBarisPihakBerwenang(array $pb, bool $denganDasar = false): string
    {
        $st = $denganDasar ? ['margin:0', 'text-align:left'] : [];
        $sz = ! empty($pb['ukuran']) && (float) $pb['ukuran'] > 0 ? round((float) $pb['ukuran'], 1) : 11.0;
        if (! empty($pb['ukuran']) && (float) $pb['ukuran'] > 0) {
            $st[] = 'font-size:'.$sz.'pt';
        }
        if (! empty($pb['warna']) && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $pb['warna']) === 1) {
            $st[] = 'color:'.$pb['warna'];
        }
        $st[] = 'font-weight:'.((! array_key_exists('bold', $pb) || ! empty($pb['bold'])) ? 'bold' : 'normal');
        if (! empty($pb['italic'])) {
            $st[] = 'font-style:italic';
        }
        if (! empty($pb['underline'])) {
            $st[] = 'text-decoration:underline';
        }

        $lsPt = round(max(0.0, min(72.0, (float) ($pb['line_spacing_pt'] ?? 0))), 1);
        $lsMult = round(max(0.0, min(4.0, (float) ($pb['line_spacing_mult'] ?? 0))), 2);
        $lsMode = strtolower((string) ($pb['line_spacing_mode'] ?? ($lsMult >= 0.8 ? 'multiple' : ($lsPt >= 6.0 ? 'exact' : 'auto'))));
        if ($lsMode === 'multiple' && $lsMult >= 0.8) {
            $st[] = 'line-height:'.$lsMult;
        } elseif ($lsMode === 'exact' && $lsPt >= 6.0) {
            $st[] = 'line-height:'.$lsPt.'pt';
        } elseif ($lsMode === 'at_least' && $lsPt >= 6.0) {
            $st[] = 'line-height:'.max(round($sz * 1.05, 1), $lsPt).'pt';
        } elseif ($denganDasar) {
            $st[] = 'line-height:1.25';
        }

        $spBefore = round(max(0.0, min(36.0, (float) ($pb['space_before_pt'] ?? 0))), 1);
        $spAfter = round(max(0.0, min(36.0, (float) ($pb['space_after_pt'] ?? 0))), 1);
        if ($spBefore > 0 || $spAfter > 0) {
            $st[] = 'margin-top:'.$spBefore.'pt';
            $st[] = 'margin-bottom:'.$spAfter.'pt';
        }

        return implode(';', $st);
    }

    private function buatFooterDariPengaturan(
        array $konten,
        ?array $def,
        array $hf,
        array $pejabatList,
        bool $tanpaSalam = false,
        string $unit = 'bpl',
        ?int $komisariatId = null
    ): string
    {
        $rt = app(WorkspaceRuangTulisService::class);
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $byId = collect($pejabatList)->keyBy('id');

        $p1 = $byId->get($konten['penanda_tangan_1_id'] ?? ($def['penanda_tangan_1_id'] ?? 'ketua')) ?? ($pejabatList[0] ?? null);
        $p2 = $byId->get($konten['penanda_tangan_2_id'] ?? ($def['penanda_tangan_2_id'] ?? 'sekretaris')) ?? ($pejabatList[1] ?? $p1);

        $ketuaNama = $esc((string) ($p1['nama'] ?? $hf['ketua_nama'] ?? 'KETUA UMUM'));
        $ketuaJab = $esc((string) ($p1['jabatan'] ?? $hf['ketua_jabatan'] ?? 'KETUA UMUM'));
        $sekNama = $esc((string) ($p2['nama'] ?? $hf['sekretaris_nama'] ?? 'SEKRETARIS UMUM'));
        $sekJab = $esc((string) ($p2['jabatan'] ?? $hf['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM'));

        $ttdHeight = (int) ($hf['ttd_height'] ?? 62);
        $ttdBoxHeight = $ttdHeight + 12;
        $ttd1Id = $p1['ttd_berkas_id'] ?? ($hf['ttd_ketua_berkas_id'] ?? null);
        $ttd2Id = $p2['ttd_berkas_id'] ?? ($hf['ttd_sekretaris_berkas_id'] ?? null);
        $stempelId = $hf['stempel_berkas_id'] ?? null;

        $pakaiTtd1 = ! empty($def['bubuhkan_ttd_1']) && $ttd1Id;
        $pakaiTtd2 = ! empty($def['bubuhkan_ttd_2']) && $ttd2Id;
        $pakaiStempel = ! empty($def['bubuhkan_stempel']) && $stempelId;

        $imgTtd1 = $pakaiTtd1
            ? '<img src="/workspace/aset/'.((int) $ttd1Id).'?trim=1" alt="TTD 1" style="position: relative; z-index: 2; width: '.((int) ($hf['ttd_ketua_width'] ?? 130)).'px; height: auto; display: block; margin: 0;">'
            : '<br><br><br>';
        $imgTtd2 = $pakaiTtd2
            ? '<img src="/workspace/aset/'.((int) $ttd2Id).'?trim=1" alt="TTD 2" style="position: relative; z-index: 2; width: '.((int) ($hf['ttd_sekretaris_width'] ?? 130)).'px; height: auto; display: block; margin: 0 0 0 8px;">'
            : '<br><br><br>';
        $imgStempel = $pakaiStempel
            ? '<img src="/workspace/aset/'.((int) $stempelId).'?trim=1" alt="Stempel" style="position: absolute; left: -24px; top: -20px; width: '.((int) ($hf['stempel_width'] ?? 96)).'px; height: auto; opacity: 0.85; z-index: 1;">'
            : '';

        $tempat = $esc((string) ($konten['tempat_tetap'] ?? $hf['kota'] ?? $hf['tempat_default'] ?? 'Kabupaten Bekasi'));
        $hijriah = $esc((string) ($konten['tanggal_hijriah'] ?? '1448 H'));
        $masehi = $esc((string) ($konten['tanggal_masehi'] ?? now()->translatedFormat('d F Y').' M'));
        $pihakBarisResolved = $rt->resolusiPihakBerwenang($def, $unit, $komisariatId, $konten);
        $pihakHtml = '';
        foreach ($pihakBarisResolved as $pb) {
            $tPb = trim((string) ($pb['teks'] ?? ''));
            if ($tPb === '') {
                continue;
            }
            $pihakHtml .= '<p class="l-auth" style="'.$this->gayaCssBarisPihakBerwenang($pb, true).'">'.$esc($tPb).'</p>';
        }
        $pihakHtml = $pihakHtml !== ''
            ? '<div style="margin: 4px 0 8px;">'.$pihakHtml.'</div>'
            : '<p style="text-align: left; font-weight: bold; line-height: 1.35; margin: 4px 0 8px;">PENGURUS</p>';
        $gayaTanggal = (string) ($def['gaya_tanggal'] ?? 'kota');

        $blokTanggal = $gayaTanggal === 'ditetapkan'
            ? '<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin: 0 0 10px;"><tbody>'
                .'<tr><td style="width: 96px; padding: 1px 2px;">Ditetapkan di</td><td style="width: 12px; padding: 1px 2px;">:</td><td style="padding: 1px 2px;">'.$tempat.'</td></tr>'
                .'<tr><td style="padding: 1px 2px;">Pada Tanggal</td><td style="padding: 1px 2px;">:</td><td style="padding: 1px 2px;"><u style="text-decoration: underline;">'.$hijriah.'</u></td></tr>'
                .'<tr><td style="padding: 1px 2px;"></td><td style="padding: 1px 2px;"></td><td style="padding: 2px 2px 1px;">'.$masehi.'</td></tr>'
                .'</tbody></table>'
            : '<p style="margin: 0 0 2px;">'.$tempat.', <u style="text-decoration: underline;">'.$hijriah.'</u></p><p style="margin: 0 0 10px;">'.$masehi.'</p>';

        $salamHtml = $tanpaSalam
            ? ''
            : '<p style="font-style: italic; font-weight: bold; margin: 16px 0 10px;">'.$esc((string) ($hf['salam_penutup'] ?? 'Billahittaufiq wal hidayah')).'</p>';

        $jumlahTtd = (int) ($def['jumlah_ttd'] ?? 2);
        if ($jumlahTtd === 1) {
            return $salamHtml.'<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 8px;"><tbody><tr>'
                .'<td style="width: 48%;"></td>'
                .'<td style="width: 52%; text-align: left; vertical-align: top;">'.$blokTanggal
                .$pihakHtml
                .'<div style="position: relative; width: 100%; padding-top: 6px;">'.$imgStempel.'<div style="min-height: '.$ttdBoxHeight.'px;">'.$imgTtd1.'</div>'
                .'<p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; margin: 4px 0 0;">'.$ketuaNama.'</p>'
                .'<p style="position: relative; z-index: 2; font-weight: bold; margin: 0;">'.$ketuaJab.'</p></div></td></tr></tbody></table>';
        }

        return $salamHtml.'<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 4px;"><tbody><tr>'
            .'<td style="width: 48%; text-align: left; vertical-align: bottom; padding-left: 16px;"><div style="position: relative; width: 100%; padding-top: 6px;"><div style="min-height: '.$ttdBoxHeight.'px;">'.$imgTtd1.'</div><p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; text-align: left; margin: 4px 0 0;">'.$ketuaNama.'</p><p style="position: relative; z-index: 2; font-weight: bold; text-align: left; margin: 0;">'.$ketuaJab.'</p></div></td>'
            .'<td style="width: 52%; text-align: left; vertical-align: top;">'.$blokTanggal.$pihakHtml.'<div style="position: relative; width: 100%; padding-top: 6px;">'.$imgStempel.'<div style="min-height: '.$ttdBoxHeight.'px;">'.$imgTtd2.'</div><p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; text-align: left; margin: 4px 0 0;">'.$sekNama.'</p><p style="position: relative; z-index: 2; font-weight: bold; text-align: left; margin: 0;">'.$sekJab.'</p></div></td>'
            .'</tr></tbody></table>';
    }

    /**
     * Sanitasi HTML editor Word secara ketat (whitelist tag + atribut + CSS aman) untuk mencegah XSS.
     */
    public function sanitasiHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        // Hapus blok berbahaya beserta isinya terlebih dahulu
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|svg|form|input|button|textarea|select|meta|link)\b[^>]*>.*?</\1>#is', '', $html);
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|svg|form|input|button|textarea|select|meta|link)\b[^>]*/?>#is', '', $html);

        $allowedTags = [
            'p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'strike',
            'h1', 'h2', 'h3', 'h4', 'ul', 'ol', 'li',
            'table', 'colgroup', 'col', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
            'blockquote', 'hr', 'sub', 'sup', 'img', 'font',
        ];
        $allowedCssProps = [
            'text-align', 'font-weight', 'font-style', 'text-decoration', 'font-family',
            'width', 'max-width', 'min-width', 'height', 'max-height', 'min-height',
            'padding', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right',
            'margin', 'margin-top', 'margin-bottom', 'margin-left', 'margin-right',
            'letter-spacing', 'font-size', 'border', 'border-top', 'border-bottom', 'border-left', 'border-right',
            'border-collapse', 'border-radius', 'text-indent', 'vertical-align', 'line-height',
            'background', 'background-color', 'color', 'display', 'opacity', 'list-style-type',
            'position', 'top', 'left', 'right', 'bottom', 'z-index', 'white-space', 'table-layout',
        ];

        $prevErrors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="ws-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $root = $dom->getElementById('ws-root');
        if (! $root) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $cleanNode = function (\DOMNode $node) use (&$cleanNode, $allowedTags, $allowedCssProps): void {
            $children = [];
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }

            foreach ($children as $child) {
                if ($child instanceof \DOMElement) {
                    $tag = strtolower($child->tagName);
                    if (! in_array($tag, $allowedTags, true)) {
                        // Unwrap isi teks/anak dari tag yang tidak diizinkan
                        $cleanNode($child);
                        while ($child->firstChild) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                        $node->removeChild($child);
                        continue;
                    }

                    // Untuk tag <img>, hanya izinkan aset internal /workspace/aset/{id} (opsional ?trim=1) atau data:image aman
                    if ($tag === 'img') {
                        $src = trim((string) $child->getAttribute('src'));
                        $srcAman = preg_match('#^/workspace/aset/\d+(\?trim=1)?$#', $src) === 1
                            || preg_match('#^data:image/(png|jpeg|jpg|webp|gif);base64,[A-Za-z0-9+/=]+$#', $src) === 1;
                        if (! $srcAman) {
                            $node->removeChild($child);
                            continue;
                        }
                    }

                    // Filter atribut hanya ke whitelist aman
                    $attrsToRemove = [];
                    foreach ($child->attributes as $attr) {
                        $attrName = strtolower($attr->name);
                        if ($tag === 'img' && in_array($attrName, ['src', 'alt'], true)) {
                            continue;
                        }
                        if ($tag === 'font' && in_array($attrName, ['face', 'color', 'size'], true)) {
                            continue;
                        }
                        if ($attrName === 'class') {
                            $safeClasses = array_filter(
                                preg_split('/\s+/', trim($attr->value)) ?: [],
                                fn ($c) => in_array($c, [
                                    'ws-table', 'ws-diktum', 'ws-meta', 'ws-page-break', 'ws-callout',
                                    'ws-list-paren', 'ws-list-dash', 'ws-eq', 'ws-eq-frac', 'ws-eq-num', 'ws-eq-den',
                                    'ws-toc', 'ws-cover',
                                    // Kelas tata letak resmi Ruang Tulis (untuk sinkronisasi PDF 1:1)
                                    'l-meta', 'l-meta-salam', 'l-mk', 'l-mc', 'l-mv', 'l-mto', 'l-md', 'l-to', 'l-to-place',
                                    'l-salam', 'l-salam-buka', 'l-salam-tutup', 'l-title', 'l-title-sk', 'l-no',
                                    'l-tentang-k', 'l-tentang', 'l-sep', 'l-body', 'l-body-salam', 'l-body-rata',
                                    'l-close', 'l-close-center', 'l-close-salam', 'l-cl', 'l-cr',
                                    'l-penetapan', 'l-sdate', 'l-sdate-t', 'l-sdate-shift', 'l-pk', 'l-pc', 'l-pd', 'l-py', 'l-pu',
                                    'l-auth', 'l-auth-wrap', 'l-sign-gap', 'l-mark', 'l-mark-sig', 'l-mark-stamp',
                                    'l-cc', 'l-lamp-head', 'l-lk', 'l-lc', 'l-lv',
                                    'f-p', 'f-h2', 'f-list', 'f-quote', 'f-figure', 'f-img', 'f-caption',
                                    'f-table', 'f-detail', 'f-kons', 'f-kons-mid', 'f-dk', 'f-dc', 'f-dv',
                                    'f-items', 'f-im', 'f-it', 'f-center', 'f-left', 'f-right', 'f-justify',
                                ], true)
                            );
                            if ($safeClasses === []) {
                                $attrsToRemove[] = $attr->name;
                            } else {
                                $child->setAttribute('class', implode(' ', $safeClasses));
                            }
                        } elseif ($tag === 'ol' && $attrName === 'start') {
                            $num = max(1, min(999, (int) $attr->value));
                            $child->setAttribute('start', (string) $num);
                        } elseif (in_array($attrName, ['colspan', 'rowspan'], true)) {
                            $num = max(1, min(20, (int) $attr->value));
                            $child->setAttribute($attrName, (string) $num);
                        } elseif ($attrName === 'align') {
                            $al = strtolower(trim($attr->value));
                            if (in_array($al, ['left', 'center', 'right', 'justify'], true)) {
                                $child->setAttribute('align', $al);
                            } else {
                                $attrsToRemove[] = $attr->name;
                            }
                        } elseif ($attrName === 'style') {
                            $rules = array_filter(explode(';', $attr->value));
                            $safeRules = [];
                            foreach ($rules as $rule) {
                                $parts = explode(':', $rule, 2);
                                if (count($parts) !== 2) {
                                    continue;
                                }
                                $prop = strtolower(trim($parts[0]));
                                $val = trim($parts[1]);
                                if (! in_array($prop, $allowedCssProps, true)) {
                                    continue;
                                }
                                if (preg_match('/(expression|javascript|vbscript|url\s*\()/i', $val)) {
                                    continue;
                                }
                                if ($prop === 'position' && ! in_array(strtolower($val), ['static', 'relative', 'absolute'], true)) {
                                    continue;
                                }
                                if (in_array($prop, ['top', 'left', 'right', 'bottom'], true)
                                    && preg_match('/^(auto|0|-?\d+(\.\d+)?(px|%|cm|mm|pt|em))$/i', $val) !== 1) {
                                    continue;
                                }
                                if ($prop === 'z-index') {
                                    if (! preg_match('/^-?\d+$/', $val)) {
                                        continue;
                                    }
                                    $val = (string) max(-5, min(50, (int) $val));
                                }
                                $safeRules[] = $prop.': '.$val;
                            }
                            if ($safeRules === []) {
                                $attrsToRemove[] = $attr->name;
                            } else {
                                $child->setAttribute('style', implode('; ', $safeRules).';');
                            }
                        } else {
                            $attrsToRemove[] = $attr->name;
                        }
                    }

                    foreach ($attrsToRemove as $rm) {
                        $child->removeAttribute($rm);
                    }

                    $cleanNode($child);
                } elseif ($child instanceof \DOMComment) {
                    $node->removeChild($child);
                }
            }
        };

        $cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $c) {
            $out .= $dom->saveHTML($c);
        }

        return trim($out);
    }

    /**
     * Ubah src="/workspace/aset/{id}" menjadi data URI base64 agar DomPDF merender gambar secara luring dan cepat.
     */
    public function konversiAsetKeBase64UntukPdf(string $html): string
    {
        if ($html === '' || ! str_contains($html, '/workspace/aset/')) {
            return $html;
        }

        return (string) preg_replace_callback(
            '#src=["\']/workspace/aset/(\d+)(\?trim=1)?["\']#i',
            function (array $m): string {
                $id = (int) $m[1];
                $pakaiTrim = ! empty($m[2]);
                $dataUri = $pakaiTrim
                    ? $this->gambarKeDataUriTrimmed($id)
                    : $this->gambarKeDataUri($id);

                return $dataUri ? 'src="'.$dataUri.'"' : 'src=""';
            },
            $html
        );
    }

    /**
     * Ekstrak seluruh baris dari tabel HTML pertama untuk ekspor CSV akurat.
     *
     * @return array<int, array<int, string>>
     */
    private function ekstrakBarisTabelHtml(string $html): array
    {
        $prevErrors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $tables = $dom->getElementsByTagName('table');
        if ($tables->length === 0) {
            return [];
        }

        // Prioritaskan tabel data (f-table / ws-table) dan lewati tabel tata letak (l-lamp-head, l-meta, l-close, l-penetapan)
        $targetTable = null;
        $fallbackTable = null;
        foreach ($tables as $tbl) {
            if (! $tbl instanceof \DOMElement) {
                continue;
            }
            $cls = ' '.strtolower((string) $tbl->getAttribute('class')).' ';
            if (str_contains($cls, ' f-table ') || str_contains($cls, ' ws-table ')) {
                $targetTable = $tbl;
                break;
            }
            if ($fallbackTable === null
                && ! str_contains($cls, ' l-lamp-head ')
                && ! str_contains($cls, ' l-meta ')
                && ! str_contains($cls, ' l-close ')
                && ! str_contains($cls, ' l-penetapan ')
                && ! str_contains($cls, ' l-kop ')) {
                $fallbackTable = $tbl;
            }
        }
        $firstTable = $targetTable ?? $fallbackTable;
        if (! $firstTable) {
            return [];
        }

        $rows = [];

        foreach ($firstTable->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell instanceof \DOMElement && in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                    $txt = preg_replace('/\s+/u', ' ', trim($cell->textContent)) ?? '';
                    $cells[] = $txt;
                }
            }
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $master
     * @return array<string, mixed>
     */
    private function hidrasiDariSkLk1(array $master, SkLk1 $sk): array
    {
        $pengajuan = $sk->pengajuan;
        $anggota = is_array($sk->anggota) ? $sk->anggota : [];

        return $pengajuan
            ? $this->susunKontenSkBaru($pengajuan, $sk->jenis, $sk->nomor, $anggota)
            : array_merge($master, ['nomor' => $sk->nomor]);
    }

    /**
     * @param  array<string, mixed>  $master
     * @return array<string, mixed>
     */
    private function hidrasiDariSuratMandat(array $master, SuratMandat $mandat): array
    {
        $kader = $mandat->kader;
        $tglKeg = ($mandat->tanggal_mulai?->format('d/m/Y') ?? '-').' s.d. '.($mandat->tanggal_selesai?->format('d/m/Y') ?? '-');

        return array_merge($master, [
            'sub_instansi' => $mandat->adalahWewenangBpl()
                ? 'PENGURUS BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI'
                : 'PENGURUS HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI',
            'nama_kader' => $kader?->nama ?? '-',
            'komisariat' => $kader?->komisariat?->nama ?? '-',
            'kampus' => trim(($kader?->kampus ?? '-').($kader?->nim ? ' / NIM '.$kader->nim : '')),
            'jenjang' => $mandat->labelJenjang(),
            'penyelenggara' => $mandat->penyelenggara ?? '-',
            'tanggal_kegiatan' => $tglKeg,
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
        ]);
    }

    /**
     * @param  array<string, mixed>  $master
     * @return array<string, mixed>
     */
    public function hidrasiDariAgenda(array $master, Agenda $agenda): array
    {
        $not = is_array($agenda->notulensi) ? $agenda->notulensi : [];
        $pesertaBa = $agenda->penerima
            ->reject(fn ($p) => $agenda->pemateri_kader_id && (int) $p->kader_id === (int) $agenda->pemateri_kader_id)
            ->values();

        $rows = [];
        foreach ($pesertaBa as $p) {
            $statusAkhir = $p->status_verifikasi
                ? ucfirst(str_replace('_', ' ', $p->status_verifikasi))
                : ($p->konfirmasi === 'hadir' ? 'Hadir' : 'Tidak hadir');
            $rows[] = [
                'nama' => (string) ($p->kader?->nama ?? $p->penerima_key),
                'kolom2' => $p->konfirmasi ? ucfirst(str_replace('_', ' ', $p->konfirmasi)) : 'Belum konfirmasi',
                'kolom3' => $statusAkhir,
                'catatan' => (string) ($p->penilaian_kualitatif ?? '-'),
            ];
        }

        $judulDok = $agenda->jenis === Agenda::JENIS_RAPAT_HARIAN
            ? 'BERITA ACARA RAPAT HARIAN'
            : 'BERITA ACARA KEGIATAN';

        $pemateriPimpinan = $agenda->namaPemateri() !== '-'
            ? $agenda->namaPemateri()
            : (string) ($not['pimpinan'] ?? '-');

        return array_merge($master, [
            'judul_dokumen' => $judulDok,
            'jenis_kegiatan' => $agenda->labelJenis(),
            'nama_kegiatan' => $agenda->judul,
            'tanggal_waktu' => ($agenda->tanggal?->format('d/m/Y') ?? '-')." ({$agenda->jam_mulai}–{$agenda->jam_selesai} WIB)",
            'tempat' => $agenda->tempat ?? '-',
            'penyelenggara' => ($agenda->pembuat?->nama ?? '-').' ('.User::labelPeran($agenda->pembuat_role).')',
            'pemateri_pimpinan' => $pemateriPimpinan,
            'notulis' => (string) ($not['notulis'] ?? '-'),
            'ringkasan' => (string) ($not['ringkasan'] ?? $not['pembahasan'] ?? '-'),
            'poin_penting' => (string) ($not['poin_penting'] ?? ''),
            'tindak_lanjut' => (string) ($not['tindak_lanjut'] ?? ''),
            'hadir_lainnya' => (string) ($not['hadir_lainnya'] ?? ''),
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
            'lampiran_judul' => 'Daftar Kehadiran Peserta — '.$agenda->judul.':',
            'lampiran_rows' => $rows,
        ]);
    }

    /**
     * @param  array<string, mixed>  $master
     * @return array<string, mixed>
     */
    public function hidrasiDariPengajuanLk1(array $master, PengajuanLk1 $pengajuan): array
    {
        $lap = $pengajuan->data['laporan'] ?? [];
        $penilaianList = $pengajuan->penilaian->sortByDesc('total_nilai')->values();

        $rows = [];
        foreach ($penilaianList as $p) {
            $kual = $p->kualitatif ?? [];
            $rows[] = [
                'nama' => (string) ($p->kader?->nama ?? $p->pendaftar?->nama ?? '-'),
                'kolom2' => (string) ($p->kader?->nim ?? $p->pendaftar?->nim ?? '-'),
                'kolom3' => number_format((float) $p->total_nilai, 2).' ('.($p->lulus ? 'LULUS' : 'TIDAK LULUS').')',
                'catatan' => (string) ($kual['rekomendasi'] ?? '-'),
            ];
        }

        $tglPelaksanaan = ($pengajuan->tanggal_mulai?->format('d/m/Y') ?? '-').' s.d. '.($pengajuan->tanggal_selesai?->format('d/m/Y') ?? '-');

        return array_merge($master, [
            'unit' => WorkspaceDokumen::UNIT_PA,
            'judul_dokumen' => 'BERITA ACARA PELAKSANAAN LATIHAN KADER I (LK I)',
            'jenis_kegiatan' => 'Latihan Kader I (Basic Training)',
            'nama_kegiatan' => 'LK I '.($pengajuan->komisariat?->nama ?? ''),
            'tanggal_waktu' => $tglPelaksanaan,
            'tempat' => $pengajuan->tempat ?? '-',
            'penyelenggara' => $pengajuan->komisariat?->nama ?? '-',
            'pemateri_pimpinan' => 'Tim Master of Training (MoT) BPL',
            'notulis' => 'Admin Pembinaan Anggota × BPL',
            'ringkasan' => (string) ($lap['catatan_pelaksanaan'] ?? 'Pelaksanaan Latihan Kader I telah selesai dan diverifikasi.'),
            'poin_penting' => 'Kendala: '.($lap['kendala'] ?? '-'),
            'tindak_lanjut' => 'Saran & Rekomendasi: '.($lap['saran'] ?? '-'),
            'hadir_lainnya' => 'Total Peserta Dinilai: '.$penilaianList->count().' orang (Lulus: '.$penilaianList->where('lulus', true)->count().' orang)',
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
            'lampiran_judul' => 'Daftar Hasil Penilaian Peserta LK I — '.($pengajuan->komisariat?->nama ?? '').':',
            'lampiran_rows' => $rows,
        ]);
    }

    /**
     * Hidrasi otomatis 10 slot dokumen tahapan LK I (Proposal, Surat Pengajuan, Panitia,
     * Hasil Rakor I/II, Pemberitahuan PA, Konsep, Permohonan MoT/Screener, Laporan Akhir).
     *
     * @param  array<string, mixed>  $master
     * @param  array{pengajuan_id: int, slot: string, tahap: int, jenis: string, label: string}  $slotInfo
     * @return array<string, mixed>
     */
    public function hidrasiDariDokumenLk1(array $master, PengajuanLk1 $pengajuan, array $slotInfo): array
    {
        $komNama = $pengajuan->komisariat?->nama ?? 'Komisariat';
        $komSingkat = $pengajuan->komisariat?->namaSingkat() ?? $komNama;
        $slot = $slotInfo['slot'];
        $tglMulai = $pengajuan->tanggal_mulai?->translatedFormat('d F Y') ?? '....';
        $tglSelesai = $pengajuan->tanggal_selesai?->translatedFormat('d F Y') ?? '....';
        $tglRentang = $pengajuan->tanggal_mulai && $pengajuan->tanggal_selesai
            ? "{$tglMulai} s.d. {$tglSelesai}"
            : ($tglMulai !== '....' ? $tglMulai : '....');
        $tempat = $pengajuan->tempat ?: '....';
        $rakor1 = $pengajuan->data['rakor1'] ?? [];
        $rakor2 = $pengajuan->data['rakor2'] ?? [];
        $lap = $pengajuan->data['laporan'] ?? [];
        $fiksasi = (int) ($pengajuan->data['fiksasi_peserta'] ?? 0);
        $jmlPendaftar = $pengajuan->relationLoaded('pendaftar') ? $pengajuan->pendaftar->count() : $pengajuan->pendaftar()->count();
        $jmlDinilai = $pengajuan->relationLoaded('penilaian') ? $pengajuan->penilaian->count() : $pengajuan->penilaian()->count();
        $jmlLulus = $pengajuan->relationLoaded('penilaian')
            ? $pengajuan->penilaian->where('lulus', true)->count()
            : $pengajuan->penilaian()->where('lulus', true)->count();
        $estimasiTeks = $fiksasi > 0 ? "{$fiksasi} orang" : ($jmlPendaftar > 0 ? "{$jmlPendaftar} orang" : '.... orang');
        $pendaftarTeks = $jmlPendaftar > 0 ? "{$jmlPendaftar} orang" : '.... orang';
        $hadirTeks = $jmlDinilai > 0 ? "{$jmlDinilai} orang" : '.... orang';
        $lulusTeks = $jmlLulus > 0 ? "{$jmlLulus} orang" : '.... orang';
        $ringkasLap = trim((string) ($lap['catatan_pelaksanaan'] ?? '')) ?: "Kegiatan Latihan Kader I {$komNama} telah terlaksana dengan baik sesuai pedoman perkaderan HMI.";
        $kendalaLap = trim((string) ($lap['kendala'] ?? '')) ?: '1. ....';
        $saranLap = trim((string) ($lap['saran'] ?? '')) ?: '1. ....';

        $base = array_merge($master, [
            'tempat_tetap' => 'Kabupaten Bekasi',
            'tanggal_iso' => now()->format('Y-m-d'),
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
        ]);

        return match ($slot) {
            'surat_pengajuan' => array_merge($base, [
                'perihal' => "Pemberitahuan Pelaksanaan Latihan Kader I (LK I) {$komSingkat}",
                'kepada' => "Ketua Umum c.q. Bidang Pembinaan Anggota\nHMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
                'isi_teks' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan taufik-Nya kepada kita semua dalam menjalankan aktivitas keseharian. Aamiin.\n\nSehubungan dengan program kerja Pengurus {$komNama} mengenai pengkaderan tingkat dasar, maka bersama surat ini kami menyampaikan pemberitahuan kepada Cabang terkait rencana pelaksanaan Latihan Kader I (LK I) yang insya Allah akan dilaksanakan pada:\n\nKomisariat Pelaksana : {$komNama}\nRencana Tanggal : {$tglRentang}\nRencana Tempat : {$tempat}\n\nDemikian surat pemberitahuan cabang ini kami sampaikan. Atas perhatian dan arahannya kami ucapkan terima kasih.",
            ]),
            'ba_pengenalan_hmi' => array_merge($base, [
                'judul_dokumen' => 'BERITA ACARA PENGENALAN HMI',
                'sub_instansi' => strtoupper($komNama).' HMI CABANG (P) KABUPATEN BEKASI',
                'jenis_kegiatan' => 'Pengenalan Himpunan Mahasiswa Islam (Maperca / Pengenalan HMI)',
                'nama_kegiatan' => "Pengenalan HMI {$komSingkat}",
                'tanggal_waktu' => now()->translatedFormat('l, d F Y').' (09.00 WIB)',
                'tempat' => $tempat !== '....' ? $tempat : ($pengajuan->komisariat?->kampus ?: 'Sekretariat Komisariat'),
                'penyelenggara' => $komNama,
                'pemateri_pimpinan' => 'Pengurus '.$komNama,
                'notulis' => 'Sekretaris Umum Komisariat',
                'ringkasan' => "Telah dilaksanakan kegiatan Pengenalan Himpunan Mahasiswa Islam (HMI) oleh {$komNama} sebagai prasyarat awal pengajuan Latihan Kader I (LK I).",
                'poin_penting' => "1. Pengenalan visi, misi, sejarah singkat, dan peran mahasiswa HMI kepada calon peserta.\n2. Pendataan minat calon peserta Latihan Kader I (LK I) {$komSingkat}.",
                'tindak_lanjut' => "1. Menyusun laporan kesiapan untuk Rapat Harian LK I Komisariat.\n2. Mengajukan berkas awal pelaksanaan LK I ke Bidang Pembinaan Anggota HMI Cabang (P) Kabupaten Bekasi.",
                'lampiran_rows' => [
                    ['nama' => 'Ketua Umum Komisariat', 'kolom2' => 'Hadir', 'kolom3' => 'Penanggung Jawab', 'catatan' => '-'],
                    ['nama' => 'Sekretaris Umum Komisariat', 'kolom2' => 'Hadir', 'kolom3' => 'Notulis', 'catatan' => '-'],
                ],
            ]),
            'ba_rapat_harian_lk1' => array_merge($base, [
                'judul_dokumen' => 'BERITA ACARA RAPAT HARIAN LK I',
                'sub_instansi' => strtoupper($komNama).' HMI CABANG (P) KABUPATEN BEKASI',
                'jenis_kegiatan' => 'Rapat Harian Pengurus Komisariat Persiapan LK I',
                'nama_kegiatan' => "Rapat Harian Persiapan Latihan Kader I (LK I) {$komSingkat}",
                'tanggal_waktu' => now()->translatedFormat('l, d F Y').' (14.00 WIB)',
                'tempat' => 'Sekretariat '.$komSingkat,
                'penyelenggara' => $komNama,
                'pemateri_pimpinan' => 'Ketua Umum '.$komSingkat,
                'notulis' => 'Sekretaris Umum '.$komSingkat,
                'ringkasan' => "Telah dilaksanakan Rapat Harian Pengurus {$komNama} guna memutuskan pelaksanaan Latihan Kader I (LK I) serta pembentukan panitia pelaksana dan pengarah.",
                'poin_penting' => "1. Disepakati pelaksanaan Latihan Kader I (LK I) {$komNama}.\n2. Penetapan struktur Steering Committee (SC) dan Organizing Committee (OC).\n3. Penyusunan Proposal Kegiatan dan Permohonan SK SC/OC.",
                'tindak_lanjut' => "1. Mengirimkan berkas ajuan awal ke Bidang Pembinaan Anggota Cabang.\n2. Menyiapkan berkas Pendukung Rakor 1.",
                'lampiran_rows' => [
                    ['nama' => 'Ketua Umum Komisariat', 'kolom2' => 'Hadir', 'kolom3' => 'Pimpinan Rapat', 'catatan' => '-'],
                    ['nama' => 'Sekretaris Umum Komisariat', 'kolom2' => 'Hadir', 'kolom3' => 'Notulis', 'catatan' => '-'],
                ],
            ]),
            'proposal_lk1' => array_merge($base, [
                'judul_dokumen' => "PROPOSAL KEGIATAN\nLATIHAN KADER I (BASIC TRAINING)",
                'isi_teks' => "## A. Latar Belakang\nLatihan Kader I (LK I) merupakan jenjang perkaderan formal tingkat dasar di Himpunan Mahasiswa Islam yang diselenggarakan oleh {$komNama} guna membentuk karakter kader yang berkualitas insan cita.\n\n## B. Landasan Kegiatan\n1. Anggaran Dasar dan Anggaran Rumah Tangga HMI.\n2. Pedoman Perkaderan HMI.\n3. Program Kerja Pengurus {$komNama}.\n\n## C. Nama & Tema Kegiatan\nNama Kegiatan : Latihan Kader I (Basic Training) {$komSingkat}\nTema : ....\nHari / Tanggal : {$tglRentang}\nTempat : {$tempat}\nTarget Peserta : .... orang\n\n## D. Penutup\nDemikian proposal ini disusun sebagai acuan pelaksanaan kegiatan. Semoga Allah SWT senantiasa meridhoi langkah kita.",
            ]),
            'susunan_panitia' => array_merge($base, [
                'judul_dokumen' => "SUSUNAN KEPANITIAAN\nLATIHAN KADER I (LK I)",
                'tentang' => "SUSUNAN KEPANITIAAN LATIHAN KADER I (LK I) {$komNama}",
                'isi_teks' => "Kegiatan : Latihan Kader I (Basic Training) {$komSingkat}\nPelaksana : {$komNama}\nTanggal Pelaksanaan : {$tglRentang}\nTempat : {$tempat}\n\n## Panitia Pengarah (Steering Committee)\nKetua SC : ....\nAnggota SC : ....\n\n## Panitia Pelaksana (Organizing Committee)\nKetua Panitia : ....\nSekretaris Panitia : ....\nBendahara Panitia : ....\nDivisi Acara : ....\nDivisi Perlengkapan : ....\nDivisi Konsumsi & Humas : ....",
            ]),
            'pengajuan_delegasi' => array_merge($base, [
                'perihal' => "Permohonan Pengajuan Delegasi Peserta LK I {$komSingkat}",
                'kepada' => "Ketua Umum Komisariat Se-Lingkungan\nHMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
                'salam_gap' => 5,
                'isi_teks' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat, taufik, dan hidayah-Nya kepada kita semua dalam menjalankan aktivitas sehari-hari. Aamiin.\n\nSehubungan dengan akan dilaksanakannya Latihan Kader I (Basic Training) oleh {$komNama}, maka bersama surat ini kami memohon kepada seluruh Pengurus Komisariat se-Cabang (P) Kabupaten Bekasi untuk berkenan mengirimkan delegasi calon peserta pada kegiatan yang insya Allah akan dilaksanakan pada:\n\nPelaksana : {$komNama}\nRencana Tanggal : {$tglRentang}\nRencana Tempat : {$tempat}\n\nDemikian surat pengajuan delegasi ini kami sampaikan. Atas perhatian dan kerja samanya kami ucapkan terima kasih.",
            ]),
            'permohonan_sk_sc_oc' => (static function () use ($base, $komNama, $komSingkat, $tglRentang, $tempat): array {
                $def = app(WorkspaceRuangTulisService::class)->detailJenis(WorkspaceDokumen::JENIS_PERMOHONAN_SK_SC_OC) ?? [];
                $ganti = [
                    '{komisariat}' => $komNama,
                    '{komisariat_singkat}' => $komSingkat,
                    '{tanggal_lk1}' => $tglRentang,
                    '{tempat_lk1}' => $tempat,
                    'Pelaksana : ....' => "Pelaksana : {$komNama}",
                    'Hari / Tanggal : ....' => "Hari / Tanggal : {$tglRentang}",
                    'Tempat : ....' => "Tempat : {$tempat}",
                    '**Komisariat Pelaksana**' => '**'.strtoupper($komNama).'**',
                ];

                $perihalDef = trim((string) ($def['perihal_bawaan'] ?? ''));
                $perihal = $perihalDef !== ''
                    ? strtr($perihalDef, $ganti)
                    : "Permohonan Penerbitan SK Steering Committee (SC) & Organizing Committee (OC) LK I {$komSingkat}";
                if ($perihalDef !== '' && ! str_contains(strtolower($perihal), strtolower($komSingkat))) {
                    $perihal .= " {$komSingkat}";
                }

                $kepadaDef = trim((string) ($def['kepada_bawaan'] ?? ''));
                $kepada = $kepadaDef !== ''
                    ? strtr($kepadaDef, $ganti)
                    : "Ketua Umum c.q. Bidang Pembinaan Anggota\nHMI Cabang (P) Kabupaten Bekasi\ndi\nTempat";

                $isiDef = trim((string) ($def['isi_baku'] ?? ''));
                $isiTeks = $isiDef !== ''
                    ? strtr($isiDef, $ganti)
                    : "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan ridho-Nya kepada kita semua dalam menjalankan aktivitas keseharian. Aamiin.\n\nSehubungan dengan persiapan pelaksanaan Latihan Kader I (LK I) {$komNama}, maka bersama surat ini kami memohon kepada Pengurus HMI Cabang (P) Kabupaten Bekasi untuk berkenan menerbitkan Surat Keputusan (SK) Susunan Steering Committee (SC) dan Organizing Committee (OC) sebagaimana susunan kepanitiaan terlampir, yang insya Allah akan dilaksanakan pada:\n\nPelaksana : {$komNama}\nHari / Tanggal : {$tglRentang}\nTempat : {$tempat}\n\nDemikian surat permohonan ini kami sampaikan. Atas perhatian dan kebijaksanaannya kami ucapkan terima kasih.";

                $lampDef = trim((string) ($def['isi_lampiran'] ?? ''));
                $lampTeks = $lampDef !== ''
                    ? strtr($lampDef, $ganti)
                    : "## SUSUNAN KEPANITIAAN LATIHAN KADER I (LK I)\n**".strtoupper($komNama)."**\n\n### A. Steering Committee (SC)\n[tabel | lebar: 10,45,45]\n| No | Jabatan | Nama |\n| 1. | Koordinator SC | .... |\n| 2. | Anggota SC | .... |\n| 3. | Anggota SC | .... |\n\n### B. Organizing Committee (OC)\n[tabel | lebar: 10,45,45]\n| No | Jabatan | Nama |\n| 1. | Ketua Panitia | .... |\n| 2. | Sekretaris Panitia | .... |\n| 3. | Bendahara Panitia | .... |\n| 4. | Koordinator Divisi Acara | .... |\n| 5. | Koordinator Divisi Kesekretariatan | .... |\n| 6. | Koordinator Divisi Perlengkapan & Logistik | .... |\n| 7. | Koordinator Divisi Humas & Publikasi | .... |\n| 8. | Koordinator Divisi Konsumsi | .... |";

                $barisLamp = trim((string) ($def['baris_lampiran'] ?? ''));
                if ($barisLamp === '' || $barisLamp === '-') {
                    $barisLamp = '1 (satu) berkas';
                }

                return array_merge($base, [
                    'perihal' => $perihal,
                    'kepada' => $kepada,
                    'isi_teks' => $isiTeks,
                    'baris_lampiran' => $barisLamp,
                    'lampiran_ket' => $barisLamp,
                    'lampiran_on' => array_key_exists('pakai_lampiran', $def) ? (bool) $def['pakai_lampiran'] : true,
                    'lampiran_text' => $lampTeks,
                    'isi_lampiran_teks' => $lampTeks,
                ]);
            })(),
            'hasil_rakor1' => array_merge($base, [
                'judul_dokumen' => 'BERITA ACARA RAKOR 1 LK I',
                'sub_instansi' => strtoupper($komNama).' HMI CABANG (P) KABUPATEN BEKASI',
                'jenis_kegiatan' => 'Rapat Koordinasi 1 (Rakor 1) LK I',
                'nama_kegiatan' => "Rakor 1 Persiapan LK I {$komSingkat}",
                'tanggal_waktu' => ($rakor1['tanggal'] ?? now()->format('Y-m-d')).' ('.($rakor1['waktu'] ?? '09.00').' WIB)',
                'tempat' => $rakor1['tempat'] ?? $tempat,
                'penyelenggara' => $komNama,
                'pemateri_pimpinan' => 'Admin Pembinaan Anggota & Pengurus Komisariat',
                'notulis' => 'Sekretaris Panitia',
                'ringkasan' => "Telah dilaksanakan Rapat Koordinasi 1 (Rakor 1) untuk persiapan pelaksanaan Latihan Kader I (LK I) {$komNama} bersama Bidang Pembinaan Anggota HMI Cabang (P) Kabupaten Bekasi.",
                'poin_penting' => "1. Penetapan rencana tanggal pelaksanaan LK I: {$tglRentang}.\n2. Penetapan lokasi kegiatan: {$tempat}.\n3. Pembahasan kesiapan kepanitiaan, proposal, delegasi, dan persyaratan tahap berikutnya.",
                'tindak_lanjut' => "1. Komisariat melengkapi dokumen Pendukung Rakor 2 dan daftar mentor.\n2. Koordinasi teknis dengan Badan Pengelola Latihan (BPL).",
                'lampiran_rows' => [
                    ['nama' => 'Ketua Komisariat', 'kolom2' => 'Hadir', 'kolom3' => 'Penanggung Jawab', 'catatan' => '-'],
                    ['nama' => 'Perwakilan Bidang Pembinaan Anggota', 'kolom2' => 'Hadir', 'kolom3' => 'Pendamping', 'catatan' => '-'],
                ],
            ]),
            'surat_pemberitahuan_pa' => array_merge($base, [
                'perihal' => "Pemberitahuan Pelaksanaan Latihan Kader I (LK I) {$komSingkat}",
                'kepada' => "Ketua Bidang Pembinaan Anggota\nHMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
                'isi_teks' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan hidayah-Nya kepada kita semua.\n\nBerdasarkan hasil Rapat Koordinasi 1, dengan ini kami memberitahukan kesiapan pelaksanaan Latihan Kader I (LK I) {$komNama} yang akan diselenggarakan pada:\n\nTanggal Pelaksanaan : {$tglRentang}\nTempat : {$tempat}\nEstimasi Peserta : {$estimasiTeks}\n\nDemikian surat pemberitahuan ini kami sampaikan untuk menjadi maklum dan bahan koordinasi lebih lanjut.",
            ]),
            'konsep_lk1' => array_merge($base, [
                'judul_dokumen' => "KONSEP PELAKSANAAN\nLATIHAN KADER I (LK I)",
                'isi_teks' => "## A. Konsep Umum & Kurikulum\nPelaksanaan Latihan Kader I (Basic Training) {$komNama} mengacu pada Pedoman Perkaderan HMI.\n\n### Materi Wajib:\n1. Nilai-Nilai Dasar Perjuangan (NDP).\n2. Sejarah Peradaban Islam & Sejarah Perjuangan HMI (SPI & SPH).\n3. Konstitusi HMI.\n4. Mission HMI.\n5. Kepemimpinan dan Manajemen Organisasi (KMO).\n\n### Materi Muatan Lokal:\n1. .... (Tambahkan materi muatan lokal sesuai kebutuhan komisariat)\n\n## B. Jadwal & Lokasi\nTanggal Pelaksanaan : {$tglRentang}\nTempat : {$tempat}\nSkema Screening : ....\n\n## C. Rancangan Rundown\nHari ke-1 : Pembukaan & Kontrak Belajar\nHari ke-2 : Penyampaian Materi & Forum Group Discussion\nHari ke-3 : Evaluasi & Penutupan",
            ]),
            'surat_permohonan_mot' => array_merge($base, [
                'perihal' => "Permohonan SK Master of Training (MoT) LK I {$komSingkat}",
                'kepada' => "Badan Pengelola Latihan (BPL)\nHMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
                'isi_teks' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan ridho-Nya kepada kita semua.\n\nSehubungan dengan akan dilaksanakannya Latihan Kader I (LK I) {$komNama}, maka kami memohon kepada Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi untuk menerbitkan Surat Keputusan Master of Training (MoT) bagi kegiatan yang insya Allah akan dilaksanakan pada:\n\nPelaksana : {$komNama}\nHari / Tanggal : {$tglRentang}\nTempat : {$tempat}\n\nDemikian permohonan ini kami sampaikan. Atas perhatian dan kerja samanya kami ucapkan terima kasih.",
            ]),
            'surat_permohonan_screener' => array_merge($base, [
                'perihal' => "Permohonan SK Tim Screener LK I {$komSingkat}",
                'kepada' => "Badan Pengelola Latihan (BPL)\nHMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
                'isi_teks' => "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan ridho-Nya kepada kita semua.\n\nSehubungan dengan proses seleksi calon peserta Latihan Kader I (LK I) {$komNama}, kami memohon kepada Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi untuk menerbitkan Surat Keputusan Tim Screener pada kegiatan yang dilaksanakan pada:\n\nPelaksana : {$komNama}\nHari / Tanggal : {$tglRentang}\nTempat : {$tempat}\n\nDemikian permohonan ini kami sampaikan. Atas perhatian dan kerja samanya kami ucapkan terima kasih.",
            ]),
            'hasil_rakor2' => array_merge($base, [
                'judul_dokumen' => 'BERITA ACARA RAKOR 2 LK I',
                'sub_instansi' => strtoupper($komNama).' HMI CABANG (P) KABUPATEN BEKASI',
                'jenis_kegiatan' => 'Rapat Koordinasi 2 (Rakor 2) LK I',
                'nama_kegiatan' => "Rakor 2 Finalisasi Teknis LK I {$komSingkat}",
                'tanggal_waktu' => ($rakor2['tanggal'] ?? now()->format('Y-m-d')).' ('.($rakor2['waktu'] ?? '09.00').' WIB)',
                'tempat' => $rakor2['tempat'] ?? $tempat,
                'penyelenggara' => $komNama,
                'pemateri_pimpinan' => 'Admin Pembinaan Anggota, BPL & Pengurus Komisariat',
                'notulis' => 'Sekretaris Panitia',
                'ringkasan' => "Telah dilaksanakan Rapat Koordinasi 2 (Rakor 2) untuk finalisasi teknis, materi, pemateri, mentor, serta kesiapan penerbitan SK MoT dan SK Screener bagi Latihan Kader I (LK I) {$komNama}.",
                'poin_penting' => "1. Verifikasi kesiapan akhir tempat ({$tempat}) dan tanggal ({$tglRentang}).\n2. Penyelarasan konsep pelaksanaan bersama BPL.\n3. Persiapan screening calon peserta.",
                'tindak_lanjut' => "1. BPL memproses penerbitan SK MoT dan SK Screener.\n2. Panitia melaksanakan screening sesuai jadwal.",
                'lampiran_rows' => [
                    ['nama' => 'Ketua Komisariat', 'kolom2' => 'Hadir', 'kolom3' => 'Penanggung Jawab', 'catatan' => '-'],
                    ['nama' => 'Perwakilan BPL', 'kolom2' => 'Hadir', 'kolom3' => 'Koordinator Teknis', 'catatan' => '-'],
                ],
            ]),
            default => array_merge($base, [
                'judul_dokumen' => 'BERITA ACARA PELAKSANAAN LK I',
                'sub_instansi' => strtoupper($komNama).' HMI CABANG (P) KABUPATEN BEKASI',
                'jenis_kegiatan' => 'Pelaksanaan Latihan Kader I (Basic Training)',
                'nama_kegiatan' => "Latihan Kader I (Basic Training) {$komSingkat}",
                'tanggal_waktu' => $tglRentang,
                'tempat' => $tempat,
                'penyelenggara' => $komNama,
                'pemateri_pimpinan' => 'Pengurus Komisariat & Master of Training (MoT)',
                'notulis' => 'Sekretaris Panitia Pelaksana',
                'ringkasan' => $ringkasLap,
                'poin_penting' => "1. Jumlah Pendaftar: {$pendaftarTeks}.\n2. Jumlah Peserta Mengikuti Penilaian: {$hadirTeks}.\n3. Jumlah Peserta Lulus: {$lulusTeks}.\n4. SK Kelulusan dan Sertifikat LK I peserta lulus telah lengkap.",
                'tindak_lanjut' => "1. Penyerahan Berita Acara Pelaksanaan LK I kepada Bidang Pembinaan Anggota HMI Cabang (P) Kabupaten Bekasi.\n2. Pembinaan lanjutan kader baru melalui Follow Up & Upgrading.",
                'lampiran_rows' => [
                    ['nama' => 'Ketua Umum Komisariat', 'kolom2' => 'Hadir', 'kolom3' => 'Penanggung Jawab', 'catatan' => '-'],
                    ['nama' => 'Koordinator MoT', 'kolom2' => 'Hadir', 'kolom3' => 'Pengelola Latihan', 'catatan' => '-'],
                ],
            ]),
        };
    }

    /**
     * Hidrasi SK Kelulusan LK I langsung dari data penilaian peserta yang sudah dikunci.
     *
     * @param  array<string, mixed>  $master
     * @return array<string, mixed>
     */
    public function hidrasiDariSkKelulusan(array $master, PengajuanLk1 $pengajuan): array
    {
        $komNama = $pengajuan->komisariat?->nama ?? 'Komisariat';
        $tglPelaksanaan = ($pengajuan->tanggal_mulai?->format('d/m/Y') ?? '-').' s.d. '.($pengajuan->tanggal_selesai?->format('d/m/Y') ?? '-');
        $penilaianList = $pengajuan->penilaian->sortByDesc('total_nilai')->values();
        $rows = [];
        foreach ($penilaianList as $p) {
            $rows[] = [
                'nama' => (string) ($p->kader?->nama ?? $p->pendaftar?->nama ?? '-'),
                'kolom2' => (string) ($p->kader?->nim ?? $p->pendaftar?->nim ?? '-'),
                'kolom3' => number_format((float) $p->total_nilai, 2).' ('.($p->lulus ? 'LULUS' : 'TIDAK LULUS').')',
                'catatan' => (string) (($p->kualitatif['rekomendasi'] ?? null) ?: '-'),
            ];
        }

        return array_merge($master, [
            'judul_dokumen' => 'SURAT KEPUTUSAN',
            'tentang' => "PENETAPAN KELULUSAN PESERTA LATIHAN KADER I (LK I) {$komNama}",
            'nomor' => '',
            'isi_teks' => "Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Master of Training (MoT) Latihan Kader I (LK I) {$komNama} HMI Cabang (P) Kabupaten Bekasi, setelah:\n\nMenimbang : Bahwa seluruh rangkaian kegiatan dan evaluasi Latihan Kader I (LK I) {$komNama} telah selesai dilaksanakan sehingga perlu ditetapkan kelulusan pesertanya.\nMengingat : 1. Anggaran Dasar dan Anggaran Rumah Tangga HMI.\n2. Pedoman Perkaderan HMI.\nMemperhatikan : Hasil rapat evaluasi Tim Master of Training (MoT) pada akhir pelaksanaan LK I ({$tglPelaksanaan}, ".($pengajuan->tempat ?? '-').").\n\nMEMUTUSKAN\n\nMenetapkan : 1. Mengesahkan daftar kelulusan peserta Latihan Kader I (LK I) {$komNama} sebagaimana terlampir.\n2. Keputusan ini berlaku sejak tanggal ditetapkan dan akan ditinjau kembali apabila terdapat kekeliruan.",
            'tempat_tetap' => 'Kabupaten Bekasi',
            'tanggal_iso' => now()->format('Y-m-d'),
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
            'lampiran_judul' => "Daftar Hasil Penilaian & Kelulusan Peserta LK I {$komNama} ({$tglPelaksanaan}):",
            'lampiran_rows' => $rows,
        ]);
    }

    /**
     * Hidrasi lampiran Agenda dari data Agenda kegiatan/rapat.
     *
     * @param  array<string, mixed>  $master
     * @return array<string, mixed>
     */
    public function hidrasiDariAgendaLampiran(array $master, Agenda $agenda): array
    {
        return array_merge($master, [
            'judul_dokumen' => 'LAMPIRAN KEGIATAN / TOR',
            'perihal' => 'Lampiran '.$agenda->judul,
            'isi_teks' => "## A. Identitas Kegiatan\nNama Agenda : {$agenda->judul}\nJenis Kegiatan : {$agenda->labelJenis()}\nHari / Tanggal : ".($agenda->tanggal?->translatedFormat('d F Y') ?? '-')."\nWaktu : {$agenda->jam_mulai}–{$agenda->jam_selesai} WIB\nTempat : ".($agenda->tempat ?? '-')."\nPemateri / Pimpinan : ".$agenda->namaPemateri()."\n\n## B. Keterangan / Rundown / Materi\n".($agenda->deskripsi ?: 'Tuliskan rincian rundown, ketentuan peserta, atau kerangka acuan kegiatan di sini.'),
            'tempat_tetap' => 'Kabupaten Bekasi',
            'tanggal_iso' => now()->format('Y-m-d'),
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
        ]);
    }

    /**
     * Hidrasi otomatis Surat Balasan Pengajuan Delegasi antar Komisariat (menarik data Kader dari Komisariat pengirim).
     *
     * @param  array<string, mixed>  $master
     * @return array<string, mixed>
     */
    public function hidrasiDariBalasanDelegasi(array $master, BalasanDelegasiLk1 $balasan): array
    {
        $balasan->loadMissing(['pengajuan.komisariat', 'komisariatPengirim']);
        $komPemohon = $balasan->pengajuan?->komisariat?->nama ?? 'Komisariat Penyelenggara';
        $komPemohonSingkat = $balasan->pengajuan?->komisariat?->namaSingkat() ?? $komPemohon;
        $komPengirim = $balasan->komisariatPengirim?->nama ?? 'Pengurus Komisariat';
        $kaderList = $balasan->kaderDelegasi();

        $tglRentang = $balasan->pengajuan?->tanggal_mulai && $balasan->pengajuan?->tanggal_selesai
            ? $balasan->pengajuan->tanggal_mulai->translatedFormat('d F Y').' s.d. '.$balasan->pengajuan->tanggal_selesai->translatedFormat('d F Y')
            : ($balasan->pengajuan?->tanggal_mulai?->translatedFormat('d F Y') ?? 'Menyesuaikan jadwal Rakor');

        $barisTabel = "| No | Nama Lengkap | NIK | Fakultas / Prodi | No. HP |\n|---|---|---|---|---|\n";
        foreach ($kaderList->values() as $idx => $k) {
            $no = $idx + 1;
            $nik = $k->nik ?: '-';
            $prodi = trim(($k->fakultas ? $k->fakultas.' / ' : '').($k->jurusan ?: ''), ' /') ?: '-';
            $hp = $k->hp ?: '-';
            $barisTabel .= "| {$no} | {$k->nama} | {$nik} | {$prodi} | {$hp} |\n";
        }
        if ($kaderList->isEmpty()) {
            $barisTabel .= "| 1 | .... | .... | .... | .... |\n";
        }

        $catatanTambahan = trim((string) ($balasan->catatan ?? ''));
        $isi = "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat, taufik, dan hidayah-Nya kepada kita semua dalam menjalankan amanah organisasi. Aamiin.\n\n"
            ."Menindaklanjuti surat permohonan pengajuan delegasi Latihan Kader I (Basic Training) dari {$komPemohon} (rencana pelaksanaan: {$tglRentang}), bersama ini {$komPengirim} mendelegasikan kader kami sebagai berikut:\n\n"
            .$barisTabel."\n"
            .($catatanTambahan !== '' ? "Catatan: {$catatanTambahan}\n\n" : '')
            .'Demikian surat balasan delegasi ini kami sampaikan agar dapat ditindaklanjuti sebagaimana mestinya. Atas perhatian dan kerja samanya kami ucapkan terima kasih.';

        return array_merge($master, [
            'unit' => WorkspaceDokumen::UNIT_KOMISARIAT,
            'perihal' => "Balasan Pengajuan Delegasi LK I {$komPemohonSingkat}",
            'kepada' => "Ketua Umum & Panitia Pelaksana LK I\n{$komPemohon}\ndi\nTempat",
            'salam_gap' => 5,
            'isi_teks' => $isi,
            'body_text' => $isi,
            'tanggal_iso' => now()->format('Y-m-d'),
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
            'kode_instansi' => 'internal',
        ]);
    }

    /**
     * Hidrasi otomatis draf Surat Balasan dari Surat Permohonan Masuk (Admin BPL).
     *
     * @param  array<string, mixed>  $master
     * @return array<string, mixed>
     */
    public function hidrasiDariSuratMasuk(array $master, SuratMasuk $surat): array
    {
        $perihalAsal = trim((string) ($surat->perihal ?: 'Permohonan Surat'));
        $tglMasuk = $surat->created_at ? $surat->created_at->translatedFormat('d F Y') : now()->translatedFormat('d F Y');
        $ringkasIsi = trim((string) preg_replace('/\s+/', ' ', (string) $surat->isi));

        $body = "Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan hidayah-Nya kepada kita semua dalam menjalankan amanah organisasi.\n\n"
            ."Menindaklanjuti surat permohonan yang kami terima pada tanggal {$tglMasuk} dengan rincian sebagai berikut:\n\n"
            ."Pengirim : {$surat->dari}\n"
            ."Perihal : {$perihalAsal}\n"
            ."Kontak : {$surat->kontak}\n\n"
            ."Setelah dilakukan peninjauan oleh Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi terkait permohonan dimaksud"
            .($ringkasIsi !== '' ? ' ('.mb_substr($ringkasIsi, 0, 180).(mb_strlen($ringkasIsi) > 180 ? '...' : '').')' : '')
            .", dengan ini kami sampaikan tanggapan sebagai berikut:\n\n"
            .($surat->catatan ? $surat->catatan."\n\n" : "Permohonan saudara/i pada prinsipnya kami terima dan dapat ditindaklanjuti sesuai ketentuan organisasi.\n\n")
            .'Demikian surat balasan ini kami sampaikan agar dapat dipergunakan sebagaimana mestinya. Atas perhatian dan kerja samanya kami ucapkan terima kasih.';

        return array_merge($master, [
            'unit' => WorkspaceDokumen::UNIT_BPL,
            'judul_dokumen' => 'SURAT BALASAN',
            'perihal' => 'Balasan: '.$perihalAsal,
            'kepada' => $surat->dari."\ndi Tempat",
            'isi_teks' => $body,
            'body_text' => $body,
            'tanggal_iso' => now()->format('Y-m-d'),
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
            'kode_instansi' => 'eksternal',
        ]);
    }

    /**
     * Cek apakah suatu berkas_id (mis. Bismillah atau Stempel) masih direferensikan oleh pengaturan Kop/Header unit lain.
     */
    private function berkasDipakaiPengaturanLain(int $berkasId, string $kunciAbaikan, string $field, bool $abaikanHeaderFooter = false): bool
    {
        $kunciList = array_merge([
            self::KUNCI_KOP_BPL,
            self::KUNCI_KOP_PA,
            self::KUNCI_KOP_KOMISARIAT,
            self::KUNCI_HEADER_FOOTER,
        ], Pengaturan::where('kunci', 'like', self::KUNCI_KOP_KOMISARIAT.'_%')->pluck('kunci')->all());
        foreach (array_unique($kunciList) as $k) {
            if ($k === $kunciAbaikan) {
                continue;
            }
            if ($abaikanHeaderFooter && $k === self::KUNCI_HEADER_FOOTER) {
                continue;
            }
            $val = Pengaturan::where('kunci', $k)->first()?->nilai ?? [];
            if ((int) ($val[$field] ?? 0) === $berkasId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pangkas ruang transparan/putih berlebih pada keempat sisi gambar (atas, bawah, kiri, kanan)
     * untuk tanda tangan & stempel agar kotak bingkai pas di area tinta dan rata tengah 100% akurat.
     */
    public function pangkasTransparanSemuaSisi(string $rawBytes): string
    {
        if ($rawBytes === '' || ! function_exists('imagecreatefromstring')) {
            return $rawBytes;
        }

        $src = @imagecreatefromstring($rawBytes);
        if (! $src) {
            return $rawBytes;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 4 || $h <= 4) {
            imagedestroy($src);

            return $rawBytes;
        }

        $step = ($w * $h) > 650000 ? 2 : 1;
        $minX = $w;
        $maxX = -1;
        $minY = $h;
        $maxY = -1;

        for ($py = 0; $py < $h; $py += $step) {
            for ($px = 0; $px < $w; $px += $step) {
                $rgba = imagecolorat($src, $px, $py);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha >= 115) {
                    continue;
                }
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                if ($r >= 246 && $g >= 246 && $b >= 246) {
                    continue;
                }
                if ($px < $minX) {
                    $minX = $px;
                }
                if ($px > $maxX) {
                    $maxX = $px;
                }
                if ($py < $minY) {
                    $minY = $py;
                }
                if ($py > $maxY) {
                    $maxY = $py;
                }
            }
        }

        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($src);

            return $rawBytes;
        }

        // Beri padding 4px di sekeliling tinta agar goresan tidak terpotong
        $pad = max(4, $step * 2);
        $x0 = max(0, $minX - $pad);
        $y0 = max(0, $minY - $pad);
        $x1 = min($w - 1, $maxX + $pad);
        $y1 = min($h - 1, $maxY + $pad);
        $cw = $x1 - $x0 + 1;
        $ch = $y1 - $y0 + 1;

        if ($cw < 4 || $ch < 4 || ($cw >= (int) round($w * 0.94) && $ch >= (int) round($h * 0.94))) {
            imagedestroy($src);

            return $rawBytes;
        }

        $dst = imagecreatetruecolor($cw, $ch);
        if (! $dst) {
            imagedestroy($src);

            return $rawBytes;
        }

        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $cw, $ch, $transparent);
        imagecopy($dst, $src, 0, 0, $x0, $y0, $cw, $ch);

        ob_start();
        imagepng($dst, null, 6);
        $pngBytes = ob_get_clean();
        imagedestroy($dst);
        imagedestroy($src);

        return (is_string($pngBytes) && strlen($pngBytes) > 32) ? $pngBytes : $rawBytes;
    }

    /**
     * Ambil byte PNG gambar TTD/Stempel yang sudah dipangkas rapat di keempat sisinya (ber-cache disk lokal).
     */
    public function gambarTrimmedBytes(Berkas $berkas): ?string
    {
        if (! Storage::disk($berkas->disk)->exists($berkas->path)) {
            return null;
        }

        $cacheDir = storage_path('app/private/trimmed_marks');
        $cacheKey = $berkas->id.'_'.substr(md5($berkas->path.'|'.($berkas->ukuran ?? 0)), 0, 12).'.png';
        $cachePath = $cacheDir.DIRECTORY_SEPARATOR.$cacheKey;

        if (is_file($cachePath) && filesize($cachePath) > 32) {
            $cached = @file_get_contents($cachePath);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $raw = (string) Storage::disk($berkas->disk)->get($berkas->path);
        if ($raw === '') {
            return null;
        }

        $trimmed = $this->pangkasTransparanSemuaSisi($raw);

        try {
            if (! is_dir($cacheDir)) {
                @mkdir($cacheDir, 0775, true);
            }
            if (is_dir($cacheDir) && is_writable($cacheDir)) {
                @file_put_contents($cachePath, $trimmed);
            }
        } catch (\Throwable) {
            // Abaikan error cache disk — tetap kembalikan hasil pangkas dari memori
        }

        return $trimmed;
    }

    /**
     * Data URI PNG hasil pangkas 4 sisi untuk TTD & Stempel (digunakan pada Admin Surat, Workspace, & PDF 1:1).
     */
    public function gambarKeDataUriTrimmed(?int $berkasId): ?string
    {
        if (! $berkasId || $berkasId <= 0) {
            return null;
        }

        $berkas = Berkas::find($berkasId);
        if (! $berkas) {
            return null;
        }

        $bytes = $this->gambarTrimmedBytes($berkas);
        if (! is_string($bytes) || $bytes === '') {
            return $this->gambarKeDataUri($berkasId);
        }

        $info = @getimagesizefromstring($bytes);
        $mime = is_array($info) && ! empty($info['mime']) ? (string) $info['mime'] : 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    /**
     * Hitung posisi (x, y) & lebar (w) dalam cm agar gambar tanda tangan atau stempel
     * berada tepat di tengah kotak .l-sign-gap saat pertama kali dibuka (memakai gambar
     * hasil pangkas 4 sisi sehingga kotak bingkai pas di area tinta dan tidak meluber menimpa nama).
     *
     * @return array{x: float, y: float, w: float, h: float, ratio: float}
     */
    public function hitungPosisiTengahMark(
        ?int $berkasId,
        ?string $dataUri,
        float $boxWCm,
        float $boxHCm,
        string $jenis = 'sig',
        bool $bersamaTtdKanan = false
    ): array {
        $boxW = max(3.2, $boxWCm);
        $boxH = max(1.0, $boxHCm);
        $isStamp = $jenis === 'stamp';

        $ratio = $isStamp ? 1.0 : 1.75;

        $raw = null;
        if ($berkasId && $berkasId > 0) {
            $berkas = Berkas::find($berkasId);
            if ($berkas) {
                $raw = $this->gambarTrimmedBytes($berkas);
            }
        } elseif ($dataUri && str_contains($dataUri, ',')) {
            [, $b64] = explode(',', $dataUri, 2);
            $decoded = base64_decode($b64, true);
            if ($decoded !== false && $decoded !== '') {
                $raw = $this->pangkasTransparanSemuaSisi($decoded);
            }
        }

        if (is_string($raw) && $raw !== '') {
            $info = @getimagesizefromstring($raw);
            if (is_array($info) && ($info[0] ?? 0) > 0 && ($info[1] ?? 0) > 0) {
                $ratio = max(0.25, min(6.0, ((float) $info[0]) / ((float) $info[1])));
            }
        }

        if ($isStamp) {
            $targetMaxH = max(1.2, min(2.15, $boxH * 0.94));
            $targetMaxW = max(1.4, min(2.45, $boxW * 0.44));
            $wMin = 1.4;
            $wMax = 3.2;
        } else {
            $targetMaxH = max(1.0, min(1.9, $boxH * 0.84));
            $targetMaxW = max(1.6, min(3.4, $boxW * 0.56));
            $wMin = 1.4;
            $wMax = 4.4;
        }

        $w = round(max($wMin, min($wMax, min($targetMaxW, $targetMaxH * $ratio))), 2);
        $h = round($w / $ratio, 2);

        $targetCX = $boxW / 2;
        if ($isStamp && $bersamaTtdKanan) {
            $targetCX = max(($w / 2) + 0.1, ($boxW / 2) - 0.75);
        }
        $targetCY = $boxH / 2;

        $x = round($targetCX - ($w / 2), 2);
        $y = round($targetCY - ($h / 2), 2);

        return [
            'x' => $x,
            'y' => $y,
            'w' => $w,
            'h' => $h,
            'ratio' => round($ratio, 3),
            'inkCenterX' => 0.5,
            'inkCenterY' => 0.5,
            'inkWFrac' => 1.0,
            'inkHFrac' => 1.0,
        ];
    }

    /**
     * Pangkas ruang transparan/putih berlebih di bagian atas & bawah gambar (mis. kaligrafi Bismillah)
     * agar tidak meninggalkan jarak kosong besar terhadap judul di bawahnya pada PDF.
     */
    public function pangkasTransparanVertikal(string $dataUri): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagecrop') || ! str_contains($dataUri, ',')) {
            return $dataUri;
        }
        [, $b64] = explode(',', $dataUri, 2);
        $raw = base64_decode($b64, true);
        if ($raw === false) {
            return $dataUri;
        }
        $img = @imagecreatefromstring($raw);
        if (! $img) {
            return $dataUri;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        if ($w <= 2 || $h <= 2) {
            imagedestroy($img);

            return $dataUri;
        }
        $isKosong = static function ($gd, int $x, int $y): bool {
            $rgba = imagecolorat($gd, $x, $y);
            $alpha = ($rgba >> 24) & 0x7F;
            if ($alpha >= 120) {
                return true;
            }
            $r = ($rgba >> 16) & 0xFF;
            $g = ($rgba >> 8) & 0xFF;
            $b = $rgba & 0xFF;

            return $r >= 248 && $g >= 248 && $b >= 248;
        };
        $top = 0;
        for ($y = 0; $y < $h; $y++) {
            $ada = false;
            for ($x = 0; $x < $w; $x += 2) {
                if (! $isKosong($img, $x, $y)) {
                    $ada = true;
                    break;
                }
            }
            if ($ada) {
                $top = $y;
                break;
            }
        }
        $bottom = $h - 1;
        for ($y = $h - 1; $y >= $top; $y--) {
            $ada = false;
            for ($x = 0; $x < $w; $x += 2) {
                if (! $isKosong($img, $x, $y)) {
                    $ada = true;
                    break;
                }
            }
            if ($ada) {
                $bottom = $y;
                break;
            }
        }
        $newH = max(1, $bottom - $top + 1);
        if ($top === 0 && $newH >= $h - 2) {
            imagedestroy($img);

            return $dataUri;
        }
        $cropped = @imagecrop($img, ['x' => 0, 'y' => $top, 'width' => $w, 'height' => $newH]);
        imagedestroy($img);
        if (! $cropped) {
            return $dataUri;
        }
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        ob_start();
        imagepng($cropped);
        $png = (string) ob_get_clean();
        imagedestroy($cropped);

        return $png !== '' ? 'data:image/png;base64,'.base64_encode($png) : $dataUri;
    }

    /**
     * Pangkas gambar logo data URI sesuai persentase crop (t, r, b, l) memakai GD agar PDF identik dengan pratinjau Kop.
     *
     * @param  array<string, mixed>  $crop
     */
    public function pangkasGambarDataUri(string $dataUri, array $crop): string
    {
        $t = max(0.0, min(45.0, (float) ($crop['t'] ?? 0)));
        $r = max(0.0, min(45.0, (float) ($crop['r'] ?? 0)));
        $b = max(0.0, min(45.0, (float) ($crop['b'] ?? 0)));
        $l = max(0.0, min(45.0, (float) ($crop['l'] ?? 0)));
        if (($t + $r + $b + $l) <= 0.0 || ! function_exists('imagecreatefromstring') || ! function_exists('imagecrop')) {
            return $dataUri;
        }
        if (! str_contains($dataUri, ',')) {
            return $dataUri;
        }
        [, $b64] = explode(',', $dataUri, 2);
        $raw = base64_decode($b64, true);
        if ($raw === false) {
            return $dataUri;
        }
        $img = @imagecreatefromstring($raw);
        if (! $img) {
            return $dataUri;
        }
        $natW = imagesx($img);
        $natH = imagesy($img);
        $x = (int) round($natW * ($l / 100.0));
        $y = (int) round($natH * ($t / 100.0));
        $w = max(1, (int) round($natW * max(0.1, 1.0 - ($l + $r) / 100.0)));
        $h = max(1, (int) round($natH * max(0.1, 1.0 - ($t + $b) / 100.0)));
        $w = min($w, max(1, $natW - $x));
        $h = min($h, max(1, $natH - $y));
        $cropped = @imagecrop($img, ['x' => $x, 'y' => $y, 'width' => $w, 'height' => $h]);
        imagedestroy($img);
        if (! $cropped) {
            return $dataUri;
        }
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        ob_start();
        imagepng($cropped);
        $png = (string) ob_get_clean();
        imagedestroy($cropped);

        return $png !== '' ? 'data:image/png;base64,'.base64_encode($png) : $dataUri;
    }

    private function gambarKeDataUri(?int $berkasId): ?string
    {
        if (! $berkasId) {
            return null;
        }
        $berkas = Berkas::find($berkasId);
        if (! $berkas) {
            return null;
        }
        $disk = Storage::disk($berkas->disk);
        if (! $disk->exists($berkas->path)) {
            return null;
        }
        $bytes = (string) $disk->get($berkas->path);

        return 'data:'.$berkas->mime.';base64,'.base64_encode($bytes);
    }
}
