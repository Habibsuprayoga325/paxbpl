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
            'ttd_ketua_berkas_id' => $ttdKetuaId,
            'ttd_ketua_base64' => $this->gambarKeDataUri($ttdKetuaId),
            'ttd_sekretaris_berkas_id' => $ttdSekretarisId,
            'ttd_sekretaris_base64' => $this->gambarKeDataUri($ttdSekretarisId),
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
                    'salam_penutup' => trim((string) ($data['salam_penutup'] ?? 'Billahittaufiq wal hidayah')),
                    'tempat_default' => trim((string) ($data['tempat_default'] ?? 'Kabupaten Bekasi')),
                    'penandatangan_instansi' => trim((string) ($data['penandatangan_instansi'] ?? 'BADAN PENGELOLA LATIHAN HIMPUNAN MAHASISWA ISLAM CABANG (P) KABUPATEN BEKASI')),
                    'ketua_nama' => trim((string) ($data['ketua_nama'] ?? 'KETUA UMUM')),
                    'ketua_jabatan' => trim((string) ($data['ketua_jabatan'] ?? 'KETUA UMUM')),
                    'sekretaris_nama' => trim((string) ($data['sekretaris_nama'] ?? 'SEKRETARIS UMUM')),
                    'sekretaris_jabatan' => trim((string) ($data['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM')),
                    'stempel_berkas_id' => $stempelId,
                    'ttd_ketua_berkas_id' => $ttdKetuaId,
                    'ttd_sekretaris_berkas_id' => $ttdSekretarisId,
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
            return [
                'judul' => $saved->judul,
                'konten' => array_merge($master, $saved->konten ?? []),
                'record' => $saved,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1 && $sumberId > 0) {
            $sk = SkLk1::with('pengajuan.komisariat')->findOrFail($sumberId);
            $konten = $this->hidrasiDariSkLk1($master, $sk);

            return [
                'judul' => $sk->labelJenis().' — '.($sk->pengajuan?->komisariat?->namaSingkat() ?? $sk->nomor),
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $sumberId > 0) {
            $mandat = SuratMandat::with('kader.komisariat')->findOrFail($sumberId);
            $konten = $this->hidrasiDariSuratMandat($master, $mandat);

            return [
                'judul' => "Surat Mandat {$mandat->labelJenjang()} — {$mandat->kader?->nama}",
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA && $sumberId > 0) {
            $agenda = Agenda::with(['pembuat', 'pemateriKader', 'penerima.kader'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariAgenda($master, $agenda);

            return [
                'judul' => 'Berita Acara: '.$agenda->judul,
                'konten' => $konten,
                'record' => null,
            ];
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_PENGAJUAN_LK1 && $sumberId > 0) {
            $pengajuan = PengajuanLk1::with(['komisariat', 'penilaian.pendaftar', 'penilaian.kader'])->findOrFail($sumberId);
            $konten = $this->hidrasiDariPengajuanLk1($master, $pengajuan);

            return [
                'judul' => 'Berita Acara LK I — '.($pengajuan->komisariat?->namaSingkat() ?? 'Komisariat'),
                'konten' => $konten,
                'record' => null,
            ];
        }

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
     * Render PDF A4 identik dengan pratinjau live Workspace (dengan Header & Footer terkunci).
     *
     * @param  array<string, mixed>  $konten
     */
    public function renderPdfBytes(string $jenis, array $konten): string
    {
        $hf = $this->headerFooter();

        return Pdf::loadView('pdf.workspace-dokumen', [
            'jenis' => $jenis,
            'hf' => $hf,
            'konten' => $konten,
        ])->setPaper('a4', 'portrait')->output();
    }

    /**
     * Ekspor data tabel / rekap dokumen Workspace ke CSV UTF-8 (dengan BOM agar rapi di Excel).
     *
     * @param  array<string, mixed>  $konten
     */
    public function buatCsv(string $jenis, array $konten): string
    {
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");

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
