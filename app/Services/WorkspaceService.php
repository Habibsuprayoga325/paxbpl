<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Berkas;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\SkLk1;
use App\Models\SuratMandat;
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
     * Ambil konfigurasi Kop Surat untuk masing-masing unit ('bpl', 'pa', atau 'komisariat').
     *
     * @return array<string, mixed>
     */
    public function kopSuratBidang(string $bidang = 'bpl'): array
    {
        $bidang = WorkspaceDokumen::normalisasiUnit($bidang);
        $kunci = match ($bidang) {
            WorkspaceDokumen::UNIT_PA => self::KUNCI_KOP_PA,
            WorkspaceDokumen::UNIT_KOMISARIAT => self::KUNCI_KOP_KOMISARIAT,
            default => self::KUNCI_KOP_BPL,
        };
        $saved = Pengaturan::where('kunci', $kunci)->first()?->nilai ?? [];
        $legacyKop = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai ?? [];

        $defaultBaris3 = match ($bidang) {
            WorkspaceDokumen::UNIT_PA => 'BIDANG PEMBINAAN ANGGOTA (PA)',
            WorkspaceDokumen::UNIT_KOMISARIAT => 'PENGURUS KOMISARIAT',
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

        $stempelUnitId = ! empty($saved['stempel_berkas_id']) ? (int) $saved['stempel_berkas_id'] : null;
        $stempelUnitBase64 = $this->gambarKeDataUri($stempelUnitId);

        // BPL mewarisi data legacy KOP_SURAT jika KOP_SURAT_BPL belum pernah disimpan tersendiri
        $fallback = $bidang === 'bpl' ? $legacyKop : [];

        $baris1 = $saved['baris1'] ?? $fallback['baris1'] ?? 'HIMPUNAN MAHASISWA ISLAM (HMI)';
        $baris2 = $saved['baris2'] ?? $fallback['baris2'] ?? 'CABANG (PERSIAPAN) KABUPATEN BEKASI';
        $baris3 = $saved['baris3'] ?? $fallback['baris3'] ?? $defaultBaris3;
        $alamat = $saved['alamat'] ?? $fallback['alamat'] ?? 'Sekretariat HMI Cabang (P) Kabupaten Bekasi, Jawa Barat';
        $kontak = $saved['kontak'] ?? $fallback['kontak'] ?? 'Email: sekretariat@hmi-kabbekasi.or.id';
        $kota = $saved['kota'] ?? 'Kabupaten Bekasi';
        $kodeUnit = $saved['kode_unit'] ?? strtoupper($bidang === 'komisariat' ? 'KOM' : $bidang);

        $barisInstansi = is_array($saved['baris_instansi'] ?? null) && $saved['baris_instansi'] !== []
            ? array_values($saved['baris_instansi'])
            : [
                ['teks' => $baris1, 'font' => 'Bookman Old Style', 'ukuran' => 14, 'warna' => '#0B3B21', 'bold' => true, 'italic' => false, 'underline' => false],
                ['teks' => $baris2, 'font' => 'Bookman Old Style', 'ukuran' => 12, 'warna' => '#141A17', 'bold' => true, 'italic' => false, 'underline' => false],
                ['teks' => $baris3, 'font' => 'Bookman Old Style', 'ukuran' => 11, 'warna' => '#141A17', 'bold' => true, 'italic' => false, 'underline' => false],
            ];

        $kopHtml = trim((string) ($saved['kop_html'] ?? ''));
        if ($kopHtml === '') {
            $kopHtml = $this->buatKopHtmlBawaan($baris1, $baris2, $baris3, $alamat, $kontak);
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
            'alamat' => $alamat,
            'kontak' => $kontak,
            'kota' => $kota,
            'kode_unit' => $kodeUnit,
            'kop_html' => $kopHtml,
            'logo_berkas_id' => $logoId,
            'logo_base64' => $logoBase64,
            'logo_width' => max(28, min(180, (int) ($saved['logo_width'] ?? 58))),
            'logo_height' => max(28, min(180, (int) ($saved['logo_height'] ?? 58))),
            'logo_x' => max(-260, min(540, (int) ($saved['logo_x'] ?? 0))),
            'logo_y' => max(-140, min(280, (int) ($saved['logo_y'] ?? 0))),
            'logo_z' => ((int) ($saved['logo_z'] ?? 10)) === 1 ? 1 : 10,
            'logo_kanan_berkas_id' => $logoKananId,
            'logo_kanan_base64' => $logoKananBase64,
            'logo_kanan_width' => max(28, min(180, (int) ($saved['logo_kanan_width'] ?? 58))),
            'logo_kanan_height' => max(28, min(180, (int) ($saved['logo_kanan_height'] ?? 58))),
            'stempel_berkas_id' => $stempelUnitId,
            'stempel_base64' => $stempelUnitBase64,
            'garis_gaya' => $garisGaya,
            'garis_atas_px' => max(1, min(8, (int) ($saved['garis_atas_px'] ?? 3))),
            'garis_bawah_px' => max(0, min(6, (int) ($saved['garis_bawah_px'] ?? 1))),
            'garis_jarak_px' => max(1, min(8, (int) ($saved['garis_jarak_px'] ?? 2))),
            'garis_warna' => $garisWarna,
            'garis_kiri_px' => max(0, min(160, (int) ($saved['garis_kiri_px'] ?? 0))),
            'garis_lebar_pct' => max(30, min(100, (int) ($saved['garis_lebar_pct'] ?? 100))),
            'berkas_id' => ! empty($saved['berkas_id']) ? (int) $saved['berkas_id'] : (! empty($fallback['berkas_id']) ? (int) $fallback['berkas_id'] : null),
        ];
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
    public function simpanKopSuratBidang(string $bidang, array $data, array $files, User $aktor): void
    {
        $bidang = WorkspaceDokumen::normalisasiUnit($bidang);
        $kunci = match ($bidang) {
            WorkspaceDokumen::UNIT_PA => self::KUNCI_KOP_PA,
            WorkspaceDokumen::UNIT_KOMISARIAT => self::KUNCI_KOP_KOMISARIAT,
            default => self::KUNCI_KOP_BPL,
        };
        $lama = Pengaturan::where('kunci', $kunci)->first()?->nilai ?? [];

        $logoId = ! empty($lama['logo_berkas_id']) ? (int) $lama['logo_berkas_id'] : null;
        if (! empty($data['hapus_logo'])) {
            if ($logoId) {
                $this->berkasService->hapus(Berkas::find($logoId));
            }
            $logoId = null;
        } elseif (! empty($files['logo']) && $files['logo'] instanceof UploadedFile) {
            $baru = $this->berkasService->simpanGambar($files['logo'], $aktor, 'logo');
            if ($logoId) {
                $this->berkasService->hapus(Berkas::find($logoId));
            }
            $logoId = $baru->id;
        }

        $logoKananId = ! empty($lama['logo_kanan_berkas_id']) ? (int) $lama['logo_kanan_berkas_id'] : null;
        if (! empty($data['hapus_logo_kanan'])) {
            if ($logoKananId) {
                $this->berkasService->hapus(Berkas::find($logoKananId));
            }
            $logoKananId = null;
        } elseif (! empty($files['logo_kanan']) && $files['logo_kanan'] instanceof UploadedFile) {
            $baruKanan = $this->berkasService->simpanGambar($files['logo_kanan'], $aktor, 'logo_kanan');
            if ($logoKananId) {
                $this->berkasService->hapus(Berkas::find($logoKananId));
            }
            $logoKananId = $baruKanan->id;
        }

        $stempelUnitId = ! empty($lama['stempel_berkas_id']) ? (int) $lama['stempel_berkas_id'] : null;
        if (! empty($data['hapus_stempel_unit'])) {
            if ($stempelUnitId) {
                $this->berkasService->hapus(Berkas::find($stempelUnitId));
            }
            $stempelUnitId = null;
        } elseif (! empty($files['stempel_unit']) && $files['stempel_unit'] instanceof UploadedFile) {
            $baruSt = $this->berkasService->simpanGambar($files['stempel_unit'], $aktor, 'stempel_unit');
            if ($stempelUnitId) {
                $this->berkasService->hapus(Berkas::find($stempelUnitId));
            }
            $stempelUnitId = $baruSt->id;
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
            WorkspaceDokumen::UNIT_PA => 'BIDANG PEMBINAAN ANGGOTA (PA)',
            WorkspaceDokumen::UNIT_KOMISARIAT => 'PENGURUS KOMISARIAT',
            default => 'BADAN PENGELOLA LATIHAN (BPL)',
        };

        $barisInstansi = null;
        if (is_array($data['baris_instansi'] ?? null) && $data['baris_instansi'] !== []) {
            $barisInstansi = [];
            foreach ($data['baris_instansi'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $teks = trim((string) ($row['teks'] ?? ''));
                if ($teks === '') {
                    continue;
                }
                $warna = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($row['warna'] ?? '')) === 1 ? (string) $row['warna'] : '#141A17';
                $barisInstansi[] = [
                    'teks' => mb_substr($teks, 0, 180),
                    'font' => mb_substr(trim((string) ($row['font'] ?? 'Bookman Old Style')), 0, 60) ?: 'Bookman Old Style',
                    'ukuran' => max(9, min(26, (int) ($row['ukuran'] ?? 13))),
                    'warna' => $warna,
                    'bold' => ! empty($row['bold']),
                    'italic' => ! empty($row['italic']),
                    'underline' => ! empty($row['underline']),
                ];
            }
        }

        $baris1 = trim((string) ($data['baris1'] ?? ($barisInstansi[0]['teks'] ?? ($lama['baris1'] ?? 'HIMPUNAN MAHASISWA ISLAM (HMI)'))));
        $baris2 = trim((string) ($data['baris2'] ?? ($barisInstansi[1]['teks'] ?? ($lama['baris2'] ?? 'CABANG (PERSIAPAN) KABUPATEN BEKASI'))));
        $baris3 = trim((string) ($data['baris3'] ?? ($barisInstansi[2]['teks'] ?? ($lama['baris3'] ?? $defaultB3))));
        $alamat = trim((string) ($data['alamat'] ?? ($lama['alamat'] ?? 'Sekretariat HMI Cabang (P) Kabupaten Bekasi, Jawa Barat')));
        $kontak = trim((string) ($data['kontak'] ?? ($lama['kontak'] ?? 'Email: sekretariat@hmi-kabbekasi.or.id')));
        $kota = trim((string) ($data['kota'] ?? ($lama['kota'] ?? 'Kabupaten Bekasi')));
        $kodeUnit = strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($data['kode_unit'] ?? ($lama['kode_unit'] ?? ($bidang === 'komisariat' ? 'KOM' : $bidang)))) ?: 'BPL', 0, 16));

        $kopHtmlInput = isset($data['kop_html']) ? trim((string) $data['kop_html']) : null;
        if ($kopHtmlInput !== null && $kopHtmlInput !== '') {
            $kopHtml = $this->sanitasiHtml($kopHtmlInput);
            $plainLines = array_values(array_filter(array_map(
                static fn (string $l): string => trim(html_entity_decode(strip_tags($l), ENT_QUOTES, 'UTF-8')),
                preg_split('/<\/(?:p|div|h[1-4]|tr|li)>|<br\s*\/?>/i', $kopHtml) ?: []
            ), static fn (string $l): bool => $l !== ''));
            if (isset($plainLines[0]) && empty($data['baris1'])) {
                $baris1 = mb_substr($plainLines[0], 0, 150);
            }
            if (isset($plainLines[1]) && empty($data['baris2'])) {
                $baris2 = mb_substr($plainLines[1], 0, 150);
            }
            if (isset($plainLines[2]) && empty($data['baris3'])) {
                $baris3 = mb_substr($plainLines[2], 0, 180);
            }
        } elseif ($barisInstansi !== null && $barisInstansi !== []) {
            $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
            $kopHtml = '';
            foreach ($barisInstansi as $bi) {
                $st = 'text-align: center; margin: 0 0 2px; font-family: \''.$e($bi['font']).'\', serif; font-size: '.$bi['ukuran'].'px; color: '.$bi['warna'].';';
                if ($bi['bold']) {
                    $st .= ' font-weight: bold;';
                }
                if ($bi['italic']) {
                    $st .= ' font-style: italic;';
                }
                if ($bi['underline']) {
                    $st .= ' text-decoration: underline;';
                }
                $kopHtml .= '<p style="'.$st.'">'.$e($bi['teks']).'</p>';
            }
            $kopHtml .= '<p style="text-align: center; margin: 2px 0 0; font-size: 9.5px; color: #526058;">'.$e($alamat).' &middot; '.$e($kontak).'</p>';
        } else {
            $kopHtml = $this->buatKopHtmlBawaan($baris1, $baris2, $baris3, $alamat, $kontak);
        }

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
            'baris_instansi' => $barisInstansi ?? ($lama['baris_instansi'] ?? null),
            'alamat' => $alamat,
            'kontak' => $kontak,
            'kota' => $kota,
            'kode_unit' => $kodeUnit,
            'kop_html' => $kopHtml,
            'logo_berkas_id' => $logoId,
            'logo_width' => max(28, min(180, (int) ($data['logo_width'] ?? ($lama['logo_width'] ?? 58)))),
            'logo_height' => max(28, min(180, (int) ($data['logo_height'] ?? ($lama['logo_height'] ?? 58)))),
            'logo_x' => max(-260, min(540, (int) ($data['logo_x'] ?? ($lama['logo_x'] ?? 0)))),
            'logo_y' => max(-140, min(280, (int) ($data['logo_y'] ?? ($lama['logo_y'] ?? 0)))),
            'logo_z' => ((int) ($data['logo_z'] ?? ($lama['logo_z'] ?? 10))) === 1 ? 1 : 10,
            'logo_kanan_berkas_id' => $logoKananId,
            'logo_kanan_width' => max(28, min(180, (int) ($data['logo_kanan_width'] ?? ($lama['logo_kanan_width'] ?? 58)))),
            'logo_kanan_height' => max(28, min(180, (int) ($data['logo_kanan_height'] ?? ($lama['logo_kanan_height'] ?? 58)))),
            'stempel_berkas_id' => $stempelUnitId,
            'garis_gaya' => $garisGaya,
            'garis_atas_px' => max(1, min(8, (int) ($data['garis_atas_px'] ?? ($lama['garis_atas_px'] ?? 3)))),
            'garis_bawah_px' => max(0, min(6, (int) ($data['garis_bawah_px'] ?? ($lama['garis_bawah_px'] ?? 1)))),
            'garis_jarak_px' => max(1, min(8, (int) ($data['garis_jarak_px'] ?? ($lama['garis_jarak_px'] ?? 2)))),
            'garis_warna' => $garisWarna,
            'garis_kiri_px' => max(0, min(160, (int) ($data['garis_kiri_px'] ?? ($lama['garis_kiri_px'] ?? 0)))),
            'garis_lebar_pct' => max(30, min(100, (int) ($data['garis_lebar_pct'] ?? ($lama['garis_lebar_pct'] ?? 100)))),
            'berkas_id' => $berkasId,
            'diperbarui_at' => now()->toIso8601String(),
        ];

        Pengaturan::updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => $nilai, 'updated_by' => $aktor->id]
        );

        // Sinkronisasi legacy KOP_SURAT untuk kompatibilitas modul lain
        if ($bidang === 'bpl') {
            $lamaKop = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai ?? [];
            Pengaturan::updateOrCreate(
                ['kunci' => 'KOP_SURAT'],
                [
                    'nilai' => array_merge($lamaKop, [
                        'baris1' => $nilai['baris1'],
                        'baris2' => $nilai['baris2'],
                        'baris3' => $nilai['baris3'],
                        'alamat' => $nilai['alamat'],
                        'kontak' => $nilai['kontak'],
                        'berkas_id' => $berkasId ?? ($lamaKop['berkas_id'] ?? null),
                        'diperbarui_at' => now()->toIso8601String(),
                    ]),
                    'updated_by' => $aktor->id,
                ]
            );
        }
    }

    /**
     * Tentukan unit Kop Surat otomatis ('bpl', 'pa', atau 'komisariat') berdasarkan dokumen / sumbernya.
     */
    public function tentukanKopOtomatis(string $jenis, string $sumberTipe = WorkspaceDokumen::SUMBER_TEMPLATE, int $sumberId = 0): string
    {
        if ($sumberTipe === WorkspaceDokumen::SUMBER_MANDIRI && $sumberId > 0) {
            $doc = WorkspaceDokumen::where('jenis', $jenis)
                ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
                ->where('sumber_id', $sumberId)
                ->first();
            if ($doc) {
                return WorkspaceDokumen::normalisasiUnit($doc->unit);
            }
        }
        if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
            return 'bpl';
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
                return 'bpl';
            }
            if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA && $sumberId > 0) {
                $a = Agenda::find($sumberId);

                return ($a && $a->pembuat_role === User::ROLE_ADMIN_PA) ? 'pa' : 'bpl';
            }
        }

        return 'bpl';
    }

    /**
     * Ambil seluruh konfigurasi Header Terkunci & Preset Footer (mendukung 3 Unit: BPL, Bidang PA, Komisariat).
     *
     * @return array<string, mixed>
     */
    public function headerFooter(?string $kopTipe = null): array
    {
        $bidang = WorkspaceDokumen::normalisasiUnit($kopTipe);
        $kopPa = $this->kopSuratBidang(WorkspaceDokumen::UNIT_PA);
        $kopBpl = $this->kopSuratBidang(WorkspaceDokumen::UNIT_BPL);
        $kopKom = $this->kopSuratBidang(WorkspaceDokumen::UNIT_KOMISARIAT);
        $kopAktif = match ($bidang) {
            WorkspaceDokumen::UNIT_PA => $kopPa,
            WorkspaceDokumen::UNIT_KOMISARIAT => $kopKom,
            default => $kopBpl,
        };
        $wsSaved = Pengaturan::where('kunci', self::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];

        $bismillahId = ! empty($wsSaved['bismillah_berkas_id']) ? (int) $wsSaved['bismillah_berkas_id'] : null;
        $stempelId = ! empty($kopAktif['stempel_berkas_id'])
            ? (int) $kopAktif['stempel_berkas_id']
            : (! empty($wsSaved['stempel_berkas_id']) ? (int) $wsSaved['stempel_berkas_id'] : null);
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
            'logo_kanan_berkas_id' => $kopAktif['logo_kanan_berkas_id'] ?? null,
            'logo_kanan_base64' => $kopAktif['logo_kanan_base64'] ?? null,
            'logo_kanan_width' => $kopAktif['logo_kanan_width'] ?? 58,
            'logo_kanan_height' => $kopAktif['logo_kanan_height'] ?? 58,
            'garis_gaya' => $kopAktif['garis_gaya'],
            'garis_atas_px' => $kopAktif['garis_atas_px'],
            'garis_bawah_px' => $kopAktif['garis_bawah_px'],
            'garis_jarak_px' => $kopAktif['garis_jarak_px'],
            'garis_warna' => $kopAktif['garis_warna'],
            'garis_kiri_px' => $kopAktif['garis_kiri_px'],
            'garis_lebar_pct' => $kopAktif['garis_lebar_pct'],

            'tampilkan_kop' => array_key_exists('tampilkan_kop', $wsSaved) ? (bool) $wsSaved['tampilkan_kop'] : true,
            'tampilkan_bismillah' => array_key_exists('tampilkan_bismillah', $wsSaved) ? (bool) $wsSaved['tampilkan_bismillah'] : true,
            'bismillah_berkas_id' => $bismillahId,
            'bismillah_base64' => $this->gambarKeDataUri($bismillahId),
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
                'penyelenggara' => 'Pengurus Bidang PA × BPL',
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
            $konten = $this->pastikanHtmlTerisi($jenis, $konten);

            return [
                'judul' => $saved->judul,
                'konten' => $konten,
                'record' => $saved,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1 && $sumberId > 0) {
            $sk = SkLk1::with('pengajuan.komisariat')->findOrFail($sumberId);
            $konten = $this->hidrasiDariSkLk1($master, $sk);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true);

            return [
                'judul' => $sk->labelJenis().' — '.($sk->pengajuan?->komisariat?->namaSingkat() ?? $sk->nomor),
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $sumberId > 0) {
            $mandat = SuratMandat::with('kader.komisariat')->findOrFail($sumberId);
            $konten = $this->hidrasiDariSuratMandat($master, $mandat);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true);

            return [
                'judul' => "Surat Mandat {$mandat->labelJenjang()} — {$mandat->kader?->nama}",
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA && $sumberId > 0) {
            $agenda = Agenda::with(['pembuat', 'pemateriKader', 'penerima.kader'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariAgenda($master, $agenda);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true);

            return [
                'judul' => 'Berita Acara: '.$agenda->judul,
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_PENGAJUAN_LK1 && $sumberId > 0) {
            $pengajuan = PengajuanLk1::with(['komisariat', 'penilaian.pendaftar', 'penilaian.kader'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariPengajuanLk1($master, $pengajuan);
            $konten = $this->pastikanHtmlTerisi($jenis, $konten, true);

            return [
                'judul' => 'Berita Acara LK I — '.($pengajuan->komisariat?->namaSingkat() ?? 'Komisariat'),
                'konten' => $konten,
                'record' => null,
            ];
        }

        $master = $this->pastikanHtmlTerisi($jenis, $master);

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

        return array_merge($master, [
            'nomor' => $nomorSk,
            'tentang' => $tentang,
            'memperhatikan' => "1. Surat permohonan penerbitan SK dari {$komNama} untuk pelaksanaan LK I tanggal {$tglPelaksanaan} di ".($pengajuan->tempat ?? '-').".\n2. Saran dan pendapat yang berkembang pada rapat koordinasi Badan Pengelola Latihan HMI Cabang (P) Kabupaten Bekasi.",
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
            'lampiran_judul' => $lampJudul,
            'lampiran_rows' => $rows,
        ]);
    }

    /**
     * Render PDF Legal (21,59 x 35,56 cm / 8,5 x 14 in) atau A4/F4 1:1 identik dengan pratinjau live Workspace.
     *
     * @param  array<string, mixed>  $konten
     */
    public function renderPdfBytes(string $jenis, array $konten, ?string $kopTipe = null): string
    {
        $konten = $this->pastikanHtmlTerisi($jenis, $konten);
        $layout = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
        $kopDipakai = $kopTipe ?: ((string) ($layout['kop_tipe'] ?? '') ?: $this->tentukanKopOtomatis($jenis));
        $hf = $this->headerFooter($kopDipakai);

        if (! empty($hf['kop_html'])) {
            $hf['kop_html'] = $this->normalisasiHtmlUntukPdf((string) $hf['kop_html']);
        }
        $hf['logo_fit'] = $this->hitungDimensiContain(
            $hf['logo_base64'] ?? null,
            max(28, min(180, (int) ($hf['logo_width'] ?? 58))),
            max(28, min(180, (int) ($hf['logo_height'] ?? 58)))
        );
        $hf['bismillah_fit'] = $this->hitungDimensiContain(
            $hf['bismillah_base64'] ?? null,
            max(60, min(520, (int) ($hf['bismillah_width'] ?? 200))),
            max(0, min(260, (int) ($hf['bismillah_height'] ?? 0)))
        );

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
        ])->setPaper($paperSpec, $orientation)->output();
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

        // Prioritas 2: Untuk Surat Mandat atau dokumen yang tabelnya ada di body_html
        $bodyHtml = trim((string) ($konten['body_html'] ?? ''));
        if ($bodyHtml !== '' && stripos($bodyHtml, '<table') !== false && $jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT) {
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
    public function pastikanHtmlTerisi(string $jenis, array $konten, bool $paksaBangunUlang = false): array
    {
        $pedomanLayout = [];
        try {
            $rt = app(WorkspaceRuangTulisService::class);
            $pedomanLayout = $rt->pedomanKeLayout($rt->pedomanUntukJenis($jenis));
        } catch (\Throwable) {
            $pedomanLayout = [];
        }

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
            'kop_tipe' => $this->tentukanKopOtomatis($jenis),
        ], in_array($jenis, WorkspaceDokumen::SEMUA_JENIS, true) ? [] : $pedomanLayout);

        $konten['referensi'] = is_array($konten['referensi'] ?? null) ? array_values($konten['referensi']) : [];
        $konten['revisi'] = is_array($konten['revisi'] ?? null) ? array_values($konten['revisi']) : [];

        if (! $paksaBangunUlang && ! empty($konten['body_html'])) {
            // Migrasi halus untuk dokumen lama (tersimpan sebelum Footer dibuka dari kunci)
            if (empty($konten['footer_di_kanvas']) && stripos((string) $konten['body_html'], 'Ditetapkan di') === false) {
                $konten['body_html'] = rtrim((string) $konten['body_html'])."\n".$this->buatFooterEditableHtml($konten);
            }
            $konten['footer_di_kanvas'] = true;
            $konten['lampiran_html'] = (string) ($konten['lampiran_html'] ?? '');
            $konten['layout'] = array_merge($layoutDefault, is_array($konten['layout'] ?? null) ? $konten['layout'] : []);

            return $konten;
        }

        $built = $this->bangunHtmlDariStruktur($jenis, $konten);
        $konten['body_html'] = $built['body_html'];
        $konten['lampiran_html'] = $built['lampiran_html'];
        $konten['footer_di_kanvas'] = true;
        $konten['layout'] = array_merge($layoutDefault, is_array($konten['layout'] ?? null) ? $konten['layout'] : []);

        return $konten;
    }

    /**
     * Bangun blok Footer & Tanda Tangan yang bebas diedit langsung di kanvas Word (tidak lagi dikunci).
     *
     * @param  array<string, mixed>  $konten
     */
    public function buatFooterEditableHtml(array $konten = []): string
    {
        $hf = $this->headerFooter();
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
            ? '<img src="/workspace/aset/'.((int) $hf['ttd_ketua_berkas_id']).'" alt="TTD Ketua" style="position: relative; z-index: 2; width: '.$ttdKetuaWidth.'px; height: auto; display: block; margin: 0;">'
            : '<br><br><br>';
        $imgTtdSek = ! empty($hf['ttd_sekretaris_berkas_id'])
            ? '<img src="/workspace/aset/'.((int) $hf['ttd_sekretaris_berkas_id']).'" alt="TTD Sekretaris" style="position: relative; z-index: 2; width: '.$ttdSekWidth.'px; height: auto; display: block; margin: 0 0 0 8px;">'
            : '<br><br><br>';
        $imgStempel = ! empty($hf['stempel_berkas_id'])
            ? '<img src="/workspace/aset/'.((int) $hf['stempel_berkas_id']).'" alt="Stempel" style="position: absolute; left: -24px; top: -20px; width: '.$stempelWidth.'px; height: '.$stempelHeightCss.'; opacity: 0.85; z-index: 1;">'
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
     * Bangun HTML awal bergaya Microsoft Word dari data terstruktur (SK MoT, SK Screener, Surat Mandat, Berita Acara).
     *
     * @param  array<string, mixed>  $konten
     * @return array{body_html: string, lampiran_html: string}
     */
    public function bangunHtmlDariStruktur(string $jenis, array $konten): array
    {
        $esc = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $nl = fn (string $s): string => nl2br($esc($s));

        if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
            $judul = $esc((string) ($konten['judul_dokumen'] ?? 'SURAT KEPUTUSAN'));
            $sub = $esc((string) ($konten['sub_instansi'] ?? ''));
            $nomor = $esc((string) ($konten['nomor'] ?? '-'));
            $tentang = $esc((string) ($konten['tentang'] ?? ''));
            $pembuka = $esc((string) ($konten['pembuka'] ?? ''));
            $menimbang = $nl((string) ($konten['menimbang'] ?? '-'));
            $mengingat = $nl((string) ($konten['mengingat'] ?? '-'));
            $memperhatikan = $nl((string) ($konten['memperhatikan'] ?? '-'));
            $menetapkan = $nl((string) ($konten['menetapkan'] ?? '-'));

            $body = <<<HTML
<p style="text-align: center; font-weight: bold; letter-spacing: 2px; font-size: 13px; margin: 0 0 2px;">{$judul}</p>
<p style="text-align: center; font-weight: bold; margin: 0 0 4px;">{$sub}</p>
<p style="text-align: center; margin: 0 0 8px;">Nomor : {$nomor}</p>
<p style="text-align: center; margin: 0 0 2px;">Tentang:</p>
<p style="text-align: center; font-weight: bold; margin: 0 0 12px;">{$tentang}</p>
<p style="text-align: justify; margin: 6px 0 10px;">{$pembuka}</p>
<table class="ws-diktum" style="width: 100%; border-collapse: collapse; margin: 4px 0 8px;">
<tbody>
<tr><td style="width: 118px; font-weight: bold; vertical-align: top;">MENIMBANG</td><td style="width: 14px; text-align: center; vertical-align: top;">:</td><td style="text-align: justify; vertical-align: top;">{$menimbang}</td></tr>
<tr><td style="width: 118px; font-weight: bold; vertical-align: top;">MENGINGAT</td><td style="width: 14px; text-align: center; vertical-align: top;">:</td><td style="text-align: justify; vertical-align: top;">{$mengingat}</td></tr>
<tr><td style="width: 118px; font-weight: bold; vertical-align: top;">MEMPERHATIKAN</td><td style="width: 14px; text-align: center; vertical-align: top;">:</td><td style="text-align: justify; vertical-align: top;">{$memperhatikan}</td></tr>
</tbody>
</table>
<p style="text-align: center; font-weight: bold; letter-spacing: 2px; margin: 12px 0 6px;">MEMUTUSKAN</p>
<table class="ws-diktum" style="width: 100%; border-collapse: collapse; margin: 4px 0 8px;">
<tbody>
<tr><td style="width: 118px; font-weight: bold; vertical-align: top;">MENETAPKAN</td><td style="width: 14px; text-align: center; vertical-align: top;">:</td><td style="text-align: justify; vertical-align: top;">{$menetapkan}</td></tr>
</tbody>
</table>
HTML;

            $body .= "\n".$this->buatFooterEditableHtml($konten);

            $rows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
            $lampJudul = $esc((string) ($konten['lampiran_judul'] ?? 'Daftar Lampiran:'));
            $trHtml = '';
            foreach ($rows as $i => $r) {
                $no = $i + 1;
                $nm = $esc((string) ($r['nama'] ?? '-'));
                $pr = $esc((string) ($r['peran'] ?? '-'));
                $trHtml .= "<tr><td style=\"width: 40px;\">{$no}.</td><td>{$nm}</td><td style=\"width: 185px;\">{$pr}</td></tr>";
            }
            $lampiran = $rows !== []
                ? "<p style=\"font-weight: bold; margin: 0 0 4px;\">Lampiran</p><p style=\"margin: 0 0 10px;\">{$lampJudul}</p><table class=\"ws-table\" style=\"width: 100%; border-collapse: collapse;\"><thead><tr><th style=\"width: 40px;\">No</th><th>Nama</th><th style=\"width: 185px;\">Jabatan / Peran</th></tr></thead><tbody>{$trHtml}</tbody></table>"
                : '';

            return ['body_html' => $body, 'lampiran_html' => $lampiran];
        }

        if ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT) {
            $judul = $esc((string) ($konten['judul_dokumen'] ?? 'SURAT MANDAT'));
            $sub = $esc((string) ($konten['sub_instansi'] ?? ''));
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

            $body = <<<HTML
<p style="text-align: center; font-weight: bold; text-decoration: underline; letter-spacing: 2px; font-size: 13px; margin: 0 0 2px;">{$judul}</p>
<p style="text-align: center; font-weight: bold; margin: 0 0 4px;">{$sub}</p>
<p style="text-align: center; margin: 0 0 14px;">Nomor : {$nomor}</p>
<p style="text-align: justify; margin: 6px 0 10px;">{$pembuka}</p>
<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin: 8px 0 12px;">
<tbody>
<tr><td style="width: 165px; font-weight: bold;">Nama Lengkap</td><td style="width: 14px;">:</td><td style="font-weight: bold;">{$nama}</td></tr>
<tr><td style="width: 165px; font-weight: bold;">Komisariat</td><td style="width: 14px;">:</td><td>{$kom}</td></tr>
<tr><td style="width: 165px; font-weight: bold;">Asal Kampus / NIM</td><td style="width: 14px;">:</td><td>{$kampus}</td></tr>
<tr><td style="width: 165px; font-weight: bold;">Jenjang Pelatihan</td><td style="width: 14px;">:</td><td>{$jenjang}</td></tr>
<tr><td style="width: 165px; font-weight: bold;">Penyelenggara</td><td style="width: 14px;">:</td><td>{$peny}</td></tr>
<tr><td style="width: 165px; font-weight: bold;">Tanggal Pelaksanaan</td><td style="width: 14px;">:</td><td>{$tgl}</td></tr>
</tbody>
</table>
<p style="text-align: justify; margin: 8px 0;">{$isi}</p>
<p style="text-align: justify; margin: 8px 0;">{$penutup}</p>
HTML;

            $body .= "\n".$this->buatFooterEditableHtml($konten);

            return ['body_html' => $body, 'lampiran_html' => ''];
        }

        if ($jenis !== WorkspaceDokumen::JENIS_BERITA_ACARA) {
            return $this->bangunHtmlRuangTulis($jenis, $konten);
        }

        // Berita Acara (Agenda / Rapat Harian / LK I)
        $judul = $esc((string) ($konten['judul_dokumen'] ?? 'BERITA ACARA KEGIATAN'));
        $sub = $esc((string) ($konten['sub_instansi'] ?? ''));
        $nomor = trim((string) ($konten['nomor'] ?? ''));
        $nomorLine = ($nomor !== '' && $nomor !== '-') ? '<p style="text-align: center; margin: 0 0 10px;">Nomor : '.$esc($nomor).'</p>' : '';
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

        $extraMeta = '';
        if ($pemateri !== '' && $pemateri !== '-') {
            $extraMeta .= '<tr><th style="width: 170px;">Pemateri / Pimpinan</th><td>'.$esc($pemateri).'</td></tr>';
        }
        if ($notulis !== '' && $notulis !== '-') {
            $extraMeta .= '<tr><th style="width: 170px;">Notulis</th><td>'.$esc($notulis).'</td></tr>';
        }

        $extraSections = '';
        if ($poin !== '') {
            $extraSections .= '<h3>Poin Penting</h3><p style="text-align: justify;">'.$nl($poin).'</p>';
        }
        if ($tindak !== '') {
            $extraSections .= '<h3>Tindak Lanjut</h3><p style="text-align: justify;">'.$nl($tindak).'</p>';
        }
        if ($lain !== '') {
            $extraSections .= '<h3>Keterangan &amp; Peserta Lainnya</h3><p style="text-align: justify;">'.$nl($lain).'</p>';
        }

        $body = <<<HTML
<p style="text-align: center; font-weight: bold; text-decoration: underline; letter-spacing: 1.5px; font-size: 13px; margin: 0 0 2px;">{$judul}</p>
<p style="text-align: center; font-weight: bold; margin: 0 0 8px;">{$sub}</p>
{$nomorLine}
<table class="ws-table" style="width: 100%; border-collapse: collapse; margin: 8px 0 12px;">
<tbody>
<tr><th style="width: 170px;">Jenis Kegiatan</th><td>{$jenisKeg}</td></tr>
<tr><th style="width: 170px;">Nama Kegiatan</th><td style="font-weight: bold;">{$namaKeg}</td></tr>
<tr><th style="width: 170px;">Hari / Tanggal &amp; Waktu</th><td>{$tglWkt}</td></tr>
<tr><th style="width: 170px;">Tempat</th><td>{$tempat}</td></tr>
<tr><th style="width: 170px;">Penyelenggara</th><td>{$peny}</td></tr>
{$extraMeta}
</tbody>
</table>
<h3>Ringkasan &amp; Pembahasan</h3>
<p style="text-align: justify;">{$ringkasan}</p>
{$extraSections}
HTML;

        $body .= "\n".$this->buatFooterEditableHtml($konten);

        $rows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
        $lampJudul = $esc((string) ($konten['lampiran_judul'] ?? 'Daftar Kehadiran & Catatan Peserta:'));
        $trHtml = '';
        foreach ($rows as $i => $r) {
            $no = $i + 1;
            $nm = $esc((string) ($r['nama'] ?? '-'));
            $k2 = $esc((string) ($r['kolom2'] ?? '-'));
            $k3 = $esc((string) ($r['kolom3'] ?? '-'));
            $ct = $esc((string) ($r['catatan'] ?? '-'));
            $trHtml .= "<tr><td style=\"width: 34px;\">{$no}.</td><td>{$nm}</td><td>{$k2}</td><td>{$k3}</td><td>{$ct}</td></tr>";
        }
        $lampiran = $rows !== []
            ? "<p style=\"font-weight: bold; margin: 0 0 4px;\">Lampiran</p><p style=\"margin: 0 0 10px;\">{$lampJudul}</p><table class=\"ws-table\" style=\"width: 100%; border-collapse: collapse;\"><thead><tr><th style=\"width: 34px;\">No</th><th>Nama</th><th>Konfirmasi / NIM</th><th>Status / Nilai</th><th>Catatan</th></tr></thead><tbody>{$trHtml}</tbody></table>"
            : '';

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
        $hf = $this->headerFooter($unit);
        $pejabatList = $rt->daftarPenandaTangan($unit);

        $bentuk = (string) ($konten['bentuk'] ?? ($def['bentuk'] ?? 'naskah'));
        $nomor = trim((string) ($konten['nomor'] ?? ''));
        $nomorTampil = $nomor !== '' ? $esc($nomor) : '(nomor belum diambil)';
        $perihal = $esc((string) ($konten['perihal'] ?? ($def['perihal_bawaan'] ?? '')));
        $lampKet = $esc((string) ($konten['lampiran_ket'] ?? ($def['baris_lampiran'] ?? '-')));
        $kepada = trim((string) ($konten['kepada'] ?? ($def['kepada_bawaan'] ?? '')));
        $kepadaHtml = nl2br($esc($kepada));
        $isiTeks = (string) ($konten['isi_teks'] ?? ($def['isi_baku'] ?? ''));
        $isiHtml = $this->formatParagrafDanRincian($isiTeks);

        $body = '';

        if ($bentuk === 'surat_bersalam' || $bentuk === 'surat_dinas') {
            $salamBuka = $esc((string) ($konten['salam_pembuka'] ?? ($def['salam_pembuka'] ?? "Assalamu'alaikum Wr. Wb.")));
            $salamTutup = $esc((string) ($konten['salam_penutup'] ?? ($def['salam_penutup'] ?? 'Billahittaufiq Wal Hidayah')));
            $salamAkhir = $esc((string) ($konten['salam_akhir'] ?? ($def['salam_akhir'] ?? "Wassalamu'alaikum Wr. Wb.")));

            if ($jenis === WorkspaceDokumen::JENIS_KOSONG) {
                $body = '<p style="text-align: justify; margin: 6px 0;">'.$esc($isiTeks ?: 'Tulis isi surat Anda di sini...').'</p>';
            } else {
                $body .= '<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin: 4px 0 12px;"><tbody><tr>';
                $body .= '<td style="width: 56%; vertical-align: top;">'
                    .'<table class="ws-meta" style="width: 100%; border-collapse: collapse;"><tbody>'
                    .'<tr><td style="width: 72px; padding: 1px 2px;">Nomor</td><td style="width: 12px; padding: 1px 2px;">:</td><td style="padding: 1px 2px;">'.$nomorTampil.'</td></tr>'
                    .'<tr><td style="padding: 1px 2px;">Lamp.</td><td style="padding: 1px 2px;">:</td><td style="padding: 1px 2px;">'.$lampKet.'</td></tr>'
                    .'<tr><td style="padding: 1px 2px; vertical-align: top;">Perihal</td><td style="padding: 1px 2px; vertical-align: top;">:</td><td style="padding: 1px 2px; font-weight: bold;">'.$perihal.'</td></tr>'
                    .'</tbody></table></td>';
                $body .= '<td style="width: 44%; vertical-align: top; padding-left: 16px;">'
                    .'<p style="margin: 0;">Kepada Yth.</p>'
                    .'<p style="margin: 2px 0 0; font-weight: bold;">'.$kepadaHtml.'</p>'
                    .'</td>';
                $body .= '</tr></tbody></table>';

                if ($bentuk === 'surat_bersalam') {
                    $body .= '<p style="font-style: italic; font-weight: bold; margin: 10px 0 8px;">'.$salamBuka.'</p>';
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
            $body .= '<p style="text-align: center; margin: 0 0 8px;">Nomor : '.$nomorTampil.'</p>';

            if (! empty($def['pakai_tentang']) || ! empty($konten['pakai_tentang'])) {
                $tentang = trim((string) ($konten['tentang'] ?? 'PENETAPAN ...'));
                $body .= '<p style="text-align: center; margin: 4px 0 2px;">Tentang:</p>';
                $body .= '<p style="text-align: center; font-weight: bold; margin: 0 0 8px;">'.nl2br($esc($tentang)).'</p>';
                $body .= '<hr style="border: 0; border-top: 1.5px solid #000000; margin: 4px 0 10px;">';
            }

            $body .= $isiHtml;
        }

        // Susun footer tanda tangan sesuai unit & pengaturan jenis surat
        $body .= "\n".$this->buatFooterDariPengaturan($konten, $def, $hf, $pejabatList, $bentuk === 'surat_bersalam');

        $tembusan = trim((string) ($konten['tembusan'] ?? ($def['tembusan_bawaan'] ?? '')));
        if ($tembusan !== '') {
            $body .= '<p style="margin: 12px 0 2px; font-weight: bold; text-decoration: underline;">Tembusan:</p>'
                .'<p style="margin: 0;">'.nl2br($esc($tembusan)).'</p>';
        }

        $lampiranHtml = '';
        if (! empty($def['pakai_lampiran']) || trim((string) ($konten['isi_lampiran_teks'] ?? '')) !== '') {
            $kepalaLamp = (string) ($def['kepala_lampiran'] ?? 'Lampiran : {judul} Nomor: {nomor} Tentang {tentang}');
            $kepalaLamp = strtr($kepalaLamp, [
                '{judul}' => (string) ($konten['judul_dokumen'] ?? WorkspaceDokumen::labelJenis($jenis)),
                '{nomor}' => $nomor !== '' ? $nomor : '...',
                '{tentang}' => (string) ($konten['tentang'] ?? ($konten['perihal'] ?? '...')),
                '{tanggal}' => (string) ($konten['tanggal_masehi'] ?? now()->translatedFormat('d F Y').' M'),
            ]);
            $isiLamp = trim((string) ($konten['isi_lampiran_teks'] ?? ($def['isi_lampiran'] ?? '')));
            if ($isiLamp !== '') {
                $lampiranHtml = '<p style="font-weight: bold; margin: 0 0 8px;">'.$esc($kepalaLamp).'</p>'
                    .$this->formatParagrafDanRincian($isiLamp);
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

        foreach ($barisList as $raw) {
            $line = trim($raw);
            if ($line === '') {
                $flushRincian();
                continue;
            }
            if ($line === 'MEMUTUSKAN') {
                $flushRincian();
                $html .= '<p style="text-align: center; font-weight: bold; letter-spacing: 2px; margin: 10px 0 6px;">MEMUTUSKAN</p>';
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
    private function buatFooterDariPengaturan(array $konten, ?array $def, array $hf, array $pejabatList, bool $tanpaSalam = false): string
    {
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
            ? '<img src="/workspace/aset/'.((int) $ttd1Id).'" alt="TTD 1" style="position: relative; z-index: 2; width: '.((int) ($hf['ttd_ketua_width'] ?? 130)).'px; height: auto; display: block; margin: 0;">'
            : '<br><br><br>';
        $imgTtd2 = $pakaiTtd2
            ? '<img src="/workspace/aset/'.((int) $ttd2Id).'" alt="TTD 2" style="position: relative; z-index: 2; width: '.((int) ($hf['ttd_sekretaris_width'] ?? 130)).'px; height: auto; display: block; margin: 0 0 0 8px;">'
            : '<br><br><br>';
        $imgStempel = $pakaiStempel
            ? '<img src="/workspace/aset/'.((int) $stempelId).'" alt="Stempel" style="position: absolute; left: -24px; top: -20px; width: '.((int) ($hf['stempel_width'] ?? 96)).'px; height: auto; opacity: 0.85; z-index: 1;">'
            : '';

        $tempat = $esc((string) ($konten['tempat_tetap'] ?? $hf['kota'] ?? $hf['tempat_default'] ?? 'Kabupaten Bekasi'));
        $hijriah = $esc((string) ($konten['tanggal_hijriah'] ?? '1448 H'));
        $masehi = $esc((string) ($konten['tanggal_masehi'] ?? now()->translatedFormat('d F Y').' M'));
        $pihak = $esc((string) ($def['pihak_berwenang'] ?? 'PENGURUS'));
        $instansi = $esc((string) ($hf['baris3'] ?? $hf['penandatangan_instansi'] ?? 'HMI CABANG (P) KABUPATEN BEKASI'));
        $gayaTanggal = (string) ($def['gaya_tanggal'] ?? 'kota');

        $blokTanggal = $gayaTanggal === 'ditetapkan'
            ? '<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin: 0 0 10px;"><tbody>'
                .'<tr><td style="width: 96px; padding: 1px 2px;">Ditetapkan di</td><td style="width: 12px; padding: 1px 2px;">:</td><td style="padding: 1px 2px;">'.$tempat.'</td></tr>'
                .'<tr><td style="padding: 1px 2px;">Pada Tanggal</td><td style="padding: 1px 2px;">:</td><td style="padding: 1px 2px;"><u>'.$hijriah.'</u></td></tr>'
                .'<tr><td style="padding: 1px 2px;"></td><td style="padding: 1px 2px;"></td><td style="padding: 2px 2px 1px;">'.$masehi.'</td></tr>'
                .'</tbody></table>'
            : '<p style="margin: 0 0 2px;">'.$tempat.', <u>'.$hijriah.'</u></p><p style="margin: 0 0 10px;">'.$masehi.'</p>';

        $salamHtml = $tanpaSalam
            ? ''
            : '<p style="font-style: italic; font-weight: bold; margin: 16px 0 10px;">'.$esc((string) ($hf['salam_penutup'] ?? 'Billahittaufiq wal hidayah')).'</p>';

        $jumlahTtd = (int) ($def['jumlah_ttd'] ?? 2);
        if ($jumlahTtd === 1) {
            return $salamHtml.'<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 8px;"><tbody><tr>'
                .'<td style="width: 48%;"></td>'
                .'<td style="width: 52%; text-align: left; vertical-align: top;">'.$blokTanggal
                .'<p style="font-weight: bold; margin: 4px 0 8px;">'.$pihak.'<br>'.$instansi.'</p>'
                .'<div style="position: relative; width: 100%; padding-top: 6px;">'.$imgStempel.'<div style="min-height: '.$ttdBoxHeight.'px;">'.$imgTtd1.'</div>'
                .'<p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; margin: 4px 0 0;">'.$ketuaNama.'</p>'
                .'<p style="position: relative; z-index: 2; font-weight: bold; margin: 0;">'.$ketuaJab.'</p></div></td></tr></tbody></table>';
        }

        return $salamHtml.'<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 4px;"><tbody><tr>'
            .'<td style="width: 48%; text-align: left; vertical-align: bottom; padding-left: 16px;"><div style="position: relative; width: 100%; padding-top: 6px;"><div style="min-height: '.$ttdBoxHeight.'px;">'.$imgTtd1.'</div><p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; text-align: left; margin: 4px 0 0;">'.$ketuaNama.'</p><p style="position: relative; z-index: 2; font-weight: bold; text-align: left; margin: 0;">'.$ketuaJab.'</p></div></td>'
            .'<td style="width: 52%; text-align: left; vertical-align: top;">'.$blokTanggal.'<p style="text-align: left; font-weight: bold; line-height: 1.35; margin: 4px 0 8px;">'.$pihak.'<br>'.$instansi.'</p><div style="position: relative; width: 100%; padding-top: 6px;">'.$imgStempel.'<div style="min-height: '.$ttdBoxHeight.'px;">'.$imgTtd2.'</div><p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; text-align: left; margin: 4px 0 0;">'.$sekNama.'</p><p style="position: relative; z-index: 2; font-weight: bold; text-align: left; margin: 0;">'.$sekJab.'</p></div></td>'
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

                    // Untuk tag <img>, hanya izinkan aset internal /workspace/aset/{id} atau data:image aman
                    if ($tag === 'img') {
                        $src = trim((string) $child->getAttribute('src'));
                        $srcAman = preg_match('#^/workspace/aset/\d+$#', $src) === 1
                            || preg_match('#^data:image/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$#', $src) === 1;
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
                                    'l-penetapan', 'l-sdate', 'l-sdate-t', 'l-pk', 'l-pc', 'l-pd', 'l-py', 'l-pu',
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
                                    && preg_match('/^(auto|0|-?\d+(\.\d+)?(px|%))$/i', $val) !== 1) {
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
            '#src=["\']/workspace/aset/(\d+)["\']#i',
            function (array $m): string {
                $dataUri = $this->gambarKeDataUri((int) $m[1]);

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

        $rows = [];
        $firstTable = $tables->item(0);
        if (! $firstTable) {
            return [];
        }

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
            'judul_dokumen' => 'BERITA ACARA PELAKSANAAN LATIHAN KADER I (LK I)',
            'jenis_kegiatan' => 'Latihan Kader I (Basic Training)',
            'nama_kegiatan' => 'LK I '.($pengajuan->komisariat?->nama ?? ''),
            'tanggal_waktu' => $tglPelaksanaan,
            'tempat' => $pengajuan->tempat ?? '-',
            'penyelenggara' => $pengajuan->komisariat?->nama ?? '-',
            'pemateri_pimpinan' => 'Tim Master of Training (MoT) BPL',
            'notulis' => 'Admin Bidang PA × BPL',
            'ringkasan' => (string) ($lap['catatan_pelaksanaan'] ?? 'Pelaksanaan Latihan Kader I telah selesai dan diverifikasi.'),
            'poin_penting' => 'Kendala: '.($lap['kendala'] ?? '-'),
            'tindak_lanjut' => 'Saran & Rekomendasi: '.($lap['saran'] ?? '-'),
            'hadir_lainnya' => 'Total Peserta Dinilai: '.$penilaianList->count().' orang (Lulus: '.$penilaianList->where('lulus', true)->count().' orang)',
            'tanggal_masehi' => now()->translatedFormat('d F Y').' M',
            'lampiran_judul' => 'Daftar Hasil Penilaian Peserta LK I — '.($pengajuan->komisariat?->nama ?? '').':',
            'lampiran_rows' => $rows,
        ]);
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
