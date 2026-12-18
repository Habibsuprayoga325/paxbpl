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

    public function __construct(private BerkasService $berkasService) {}

    /**
     * Ambil seluruh konfigurasi Header & Footer terkunci (tersinkron dengan KOP_SURAT).
     *
     * @return array<string, mixed>
     */
    public function headerFooter(): array
    {
        $kopSaved = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai ?? [];
        $wsSaved = Pengaturan::where('kunci', self::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];

        $logoPath = public_path('images/logo-bpl-hmi.png');
        $logoBase64 = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $bismillahId = ! empty($wsSaved['bismillah_berkas_id']) ? (int) $wsSaved['bismillah_berkas_id'] : null;
        $stempelId = ! empty($wsSaved['stempel_berkas_id']) ? (int) $wsSaved['stempel_berkas_id'] : null;
        $ttdKetuaId = ! empty($wsSaved['ttd_ketua_berkas_id']) ? (int) $wsSaved['ttd_ketua_berkas_id'] : null;
        $ttdSekretarisId = ! empty($wsSaved['ttd_sekretaris_berkas_id']) ? (int) $wsSaved['ttd_sekretaris_berkas_id'] : null;

        return [
            // Header terkunci (sinkron dengan Kop Surat)
            'baris1' => $kopSaved['baris1'] ?? $wsSaved['baris1'] ?? 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => $kopSaved['baris2'] ?? $wsSaved['baris2'] ?? 'CABANG (PERSIAPAN) KABUPATEN BEKASI',
            'baris3' => $kopSaved['baris3'] ?? $wsSaved['baris3'] ?? 'BIDANG PEMBINAAN ANGGOTA × BADAN PENGELOLA LATIHAN',
            'alamat' => $kopSaved['alamat'] ?? $wsSaved['alamat'] ?? 'Sekretariat HMI Cabang (P) Kabupaten Bekasi, Jawa Barat',
            'kontak' => $kopSaved['kontak'] ?? $wsSaved['kontak'] ?? 'Email: sekretariat@hmi-kabbekasi.or.id',
            'tampilkan_kop' => array_key_exists('tampilkan_kop', $wsSaved) ? (bool) $wsSaved['tampilkan_kop'] : true,
            'tampilkan_bismillah' => array_key_exists('tampilkan_bismillah', $wsSaved) ? (bool) $wsSaved['tampilkan_bismillah'] : true,
            'logo_base64' => $logoBase64,
            'bismillah_berkas_id' => $bismillahId,
            'bismillah_base64' => $this->gambarKeDataUri($bismillahId),
            'bismillah_width' => max(80, min(320, (int) ($wsSaved['bismillah_width'] ?? 200))),

            // Footer terkunci (Pengesahan, Stempel, & TTD)
            'salam_penutup' => $wsSaved['salam_penutup'] ?? 'Billahittaufiq wal hidayah',
            'tempat_default' => $wsSaved['tempat_default'] ?? 'Kabupaten Bekasi',
            'penandatangan_instansi' => $wsSaved['penandatangan_instansi'] ?? 'BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI',
            'ketua_nama' => $wsSaved['ketua_nama'] ?? 'KETUA UMUM',
            'ketua_jabatan' => $wsSaved['ketua_jabatan'] ?? 'KETUA UMUM',
            'sekretaris_nama' => $wsSaved['sekretaris_nama'] ?? 'SEKRETARIS UMUM',
            'sekretaris_jabatan' => $wsSaved['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM',
            'stempel_berkas_id' => $stempelId,
            'stempel_base64' => $this->gambarKeDataUri($stempelId),
            'stempel_width' => max(60, min(160, (int) ($wsSaved['stempel_width'] ?? 96))),
            'ttd_ketua_berkas_id' => $ttdKetuaId,
            'ttd_ketua_base64' => $this->gambarKeDataUri($ttdKetuaId),
            'ttd_sekretaris_berkas_id' => $ttdSekretarisId,
            'ttd_sekretaris_base64' => $this->gambarKeDataUri($ttdSekretarisId),
            'ttd_height' => max(40, min(100, (int) ($wsSaved['ttd_height'] ?? 62))),
        ];
    }

    /**
     * Simpan pengaturan Header & Footer terkunci dan sinkronkan langsung ke KOP_SURAT.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, ?UploadedFile>  $files
     */
    public function simpanHeaderFooter(array $data, array $files, User $aktor): void
    {
        $lamaWs = Pengaturan::where('kunci', self::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];
        $lamaKop = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai ?? [];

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

        $baris1 = trim((string) $data['baris1']);
        $baris2 = trim((string) $data['baris2']);
        $baris3 = trim((string) $data['baris3']);
        $alamat = trim((string) $data['alamat']);
        $kontak = trim((string) $data['kontak']);

        // Sinkronisasi langsung ke KOP_SURAT
        Pengaturan::updateOrCreate(
            ['kunci' => 'KOP_SURAT'],
            [
                'nilai' => array_merge($lamaKop, [
                    'baris1' => $baris1,
                    'baris2' => $baris2,
                    'baris3' => $baris3,
                    'alamat' => $alamat,
                    'kontak' => $kontak,
                    'diperbarui_at' => now()->toIso8601String(),
                ]),
                'updated_by' => $aktor->id,
            ]
        );

        Pengaturan::updateOrCreate(
            ['kunci' => self::KUNCI_HEADER_FOOTER],
            [
                'nilai' => [
                    'baris1' => $baris1,
                    'baris2' => $baris2,
                    'baris3' => $baris3,
                    'alamat' => $alamat,
                    'kontak' => $kontak,
                    'tampilkan_kop' => (bool) ($data['tampilkan_kop'] ?? true),
                    'tampilkan_bismillah' => (bool) ($data['tampilkan_bismillah'] ?? true),
                    'bismillah_berkas_id' => $bismillahId,
                    'bismillah_width' => max(80, min(320, (int) ($data['bismillah_width'] ?? ($lamaWs['bismillah_width'] ?? 200)))),
                    'salam_penutup' => trim((string) ($data['salam_penutup'] ?? 'Billahittaufiq wal hidayah')),
                    'tempat_default' => trim((string) ($data['tempat_default'] ?? 'Kabupaten Bekasi')),
                    'penandatangan_instansi' => trim((string) ($data['penandatangan_instansi'] ?? 'BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI')),
                    'ketua_nama' => trim((string) ($data['ketua_nama'] ?? 'KETUA UMUM')),
                    'ketua_jabatan' => trim((string) ($data['ketua_jabatan'] ?? 'KETUA UMUM')),
                    'sekretaris_nama' => trim((string) ($data['sekretaris_nama'] ?? 'SEKRETARIS UMUM')),
                    'sekretaris_jabatan' => trim((string) ($data['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM')),
                    'stempel_berkas_id' => $stempelId,
                    'stempel_width' => max(60, min(160, (int) ($data['stempel_width'] ?? ($lamaWs['stempel_width'] ?? 96)))),
                    'ttd_ketua_berkas_id' => $ttdKetuaId,
                    'ttd_sekretaris_berkas_id' => $ttdSekretarisId,
                    'ttd_height' => max(40, min(100, (int) ($data['ttd_height'] ?? ($lamaWs['ttd_height'] ?? 62)))),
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
            default => [ // berita_acara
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
        };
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
     * Render PDF Legal (atau A4/F4 sesuai Custom Page Layout) identik dengan pratinjau live Workspace.
     *
     * @param  array<string, mixed>  $konten
     */
    public function renderPdfBytes(string $jenis, array $konten): string
    {
        $hf = $this->headerFooter();
        $konten = $this->pastikanHtmlTerisi($jenis, $konten);
        $konten['body_html'] = $this->konversiAsetKeBase64UntukPdf($this->sanitasiHtml((string) ($konten['body_html'] ?? '')));
        $konten['lampiran_html'] = $this->konversiAsetKeBase64UntukPdf($this->sanitasiHtml((string) ($konten['lampiran_html'] ?? '')));

        $layout = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
        $paperKey = (string) ($layout['paper_size'] ?? 'legal');
        $orientation = ($layout['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
        $paperSpec = match ($paperKey) {
            'a4' => 'a4',
            'folio' => [0, 0, 609.45, 935.43], // F4 / Folio (215 x 330 mm)
            default => 'legal',                // Legal (215.9 x 355.6 mm)
        };

        return Pdf::loadView('pdf.workspace-dokumen', [
            'jenis' => $jenis,
            'hf' => $hf,
            'konten' => $konten,
        ])->setPaper($paperSpec, $orientation)->output();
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
        $layoutDefault = [
            'paper_size' => 'legal',
            'orientation' => 'portrait',
            'font_size' => 11,
            'line_height' => 1.5,
            'font_family' => 'serif',
            'margin_top' => 18,
            'margin_right' => 20,
            'margin_bottom' => 18,
            'margin_left' => 20,
        ];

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
        $ttdWidthDefault = max(90, (int) round($ttdHeight * 2.1));
        $stempelWidth = (int) ($hf['stempel_width'] ?? 96);

        // Format baris instansi agar rapi per baris (PENGURUS / BPL / HMI / CABANG ...) sejajar kiri di kolom kanan
        $instansiRapi = preg_replace(
            '/\s+(HIMPUNAN MAHASISWA ISLAM)\s+(CABANG\b)/i',
            '<br>$1<br>$2',
            $instansi
        ) ?: $instansi;

        $imgTtdKetua = ! empty($hf['ttd_ketua_berkas_id'])
            ? '<img src="/workspace/aset/'.((int) $hf['ttd_ketua_berkas_id']).'" alt="TTD Ketua" style="position: relative; z-index: 2; width: '.$ttdWidthDefault.'px; height: auto; display: block; margin: 0;">'
            : '<br><br><br>';
        $imgTtdSek = ! empty($hf['ttd_sekretaris_berkas_id'])
            ? '<img src="/workspace/aset/'.((int) $hf['ttd_sekretaris_berkas_id']).'" alt="TTD Sekretaris" style="position: relative; z-index: 2; width: '.$ttdWidthDefault.'px; height: auto; display: block; margin: 0 0 0 8px;">'
            : '<br><br><br>';
        $imgStempel = ! empty($hf['stempel_berkas_id'])
            ? '<img src="/workspace/aset/'.((int) $hf['stempel_berkas_id']).'" alt="Stempel" style="position: absolute; left: -24px; top: -20px; width: '.$stempelWidth.'px; height: auto; opacity: 0.85; z-index: 1;">'
            : '';

        return <<<HTML
<p style="font-style: italic; font-weight: bold; margin: 16px 0 10px;">{$salam}</p>
<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 4px;">
<tbody>
<tr>
<td style="width: 48%; text-align: left; vertical-align: bottom; padding-left: 16px;"><div style="position: relative; width: 100%; padding-top: 6px;"><div style="min-height: {$ttdBoxHeight}px;">{$imgTtdKetua}</div><p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; text-align: left; margin: 4px 0 0;">{$ketuaNama}</p><p style="position: relative; z-index: 2; font-weight: bold; text-align: left; margin: 0;">{$ketuaJab}</p></div></td>
<td style="width: 52%; text-align: left; vertical-align: top;"><table class="ws-meta" style="width: 100%; border-collapse: collapse; margin: 0 0 10px;"><tbody><tr><td style="width: 96px; padding: 1px 2px;">Ditetapkan di</td><td style="width: 12px; padding: 1px 2px;">:</td><td style="padding: 1px 2px;">{$tempat}</td></tr><tr><td style="padding: 1px 2px;">Pada Tanggal</td><td style="padding: 1px 2px;">:</td><td style="border-bottom: 1px solid #141A17; padding: 1px 2px 2px;">{$hijriah}</td></tr><tr><td style="padding: 1px 2px;"></td><td style="padding: 1px 2px;"></td><td style="padding: 2px 2px 1px;">{$masehi}</td></tr></tbody></table><p style="text-align: left; font-weight: bold; line-height: 1.35; margin: 4px 0 8px;">PENGURUS<br>{$instansiRapi}</p><div style="position: relative; width: 100%; padding-top: 6px;">{$imgStempel}<div style="min-height: {$ttdBoxHeight}px;">{$imgTtdSek}</div><p style="position: relative; z-index: 2; font-weight: bold; text-decoration: underline; text-align: left; margin: 4px 0 0;">{$sekNama}</p><p style="position: relative; z-index: 2; font-weight: bold; text-align: left; margin: 0;">{$sekJab}</p></div></td>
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
            'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
            'blockquote', 'hr', 'sub', 'sup', 'img', 'font',
        ];
        $allowedCssProps = [
            'text-align', 'font-weight', 'font-style', 'text-decoration', 'font-family',
            'width', 'max-width', 'height', 'max-height', 'min-height',
            'padding', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right',
            'margin', 'margin-top', 'margin-bottom', 'margin-left', 'margin-right',
            'letter-spacing', 'font-size', 'border', 'border-top', 'border-bottom', 'border-left', 'border-right',
            'border-collapse', 'border-radius', 'text-indent', 'vertical-align', 'line-height',
            'background', 'background-color', 'color', 'display', 'opacity', 'list-style-type',
            'position', 'top', 'left', 'right', 'bottom', 'z-index',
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
