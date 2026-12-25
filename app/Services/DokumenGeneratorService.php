<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Berkas;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;
use ZipArchive;

/**
 * Generator dokumen resmi HMI (PDF via DomPDF mengikuti format Workspace Super Admin,
 * Word .docx via PhpWord, dan arsip ZIP) dengan Header & Footer terkunci tersinkron dengan Kop Surat.
 */
class DokumenGeneratorService
{
    public function __construct(
        private BerkasService $berkasService,
        private WorkspaceService $workspaceService,
    ) {}

    /**
     * @return array{baris1: string, baris2: string, baris3: string, alamat: string, kontak: string, logo_base64: ?string}
     */
    public function kopSurat(): array
    {
        $saved = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai ?? [];
        $logoPath = public_path('images/logo-bpl-hmi.png');
        $logoBase64 = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        return [
            'baris1' => $saved['baris1'] ?? 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => $saved['baris2'] ?? 'CABANG (PERSIAPAN) KABUPATEN BEKASI',
            'baris3' => $saved['baris3'] ?? 'BIDANG PEMBINAAN ANGGOTA × BADAN PENGELOLA LATIHAN',
            'alamat' => $saved['alamat'] ?? 'Sekretariat HMI Cabang (P) Kabupaten Bekasi, Jawa Barat',
            'kontak' => $saved['kontak'] ?? 'Email: sekretariat@hmi-kabbekasi.or.id',
            'logo_base64' => $logoBase64,
        ];
    }

    /**
     * Terbitkan SK MoT atau SK Screener dalam bentuk PDF + Word (.docx) sekaligus.
     *
     * @param  array<string, mixed>  $anggotaData
     * @return array{pdf: Berkas, docx: Berkas}
     */
    public function buatSkLk1(PengajuanLk1 $pengajuan, string $jenis, string $nomorSk, array $anggotaData, User $aktor, ?int $skId = null): array
    {
        $kop = $this->kopSurat();
        $judulSk = $jenis === 'mot' ? 'SURAT KEPUTUSAN MASTER OF TRAINING (MoT)' : 'SURAT KEPUTUSAN TIM SCREENER';
        $komisariatNama = $pengajuan->komisariat?->nama ?? '-';
        $wsJenis = $jenis === 'mot' ? WorkspaceDokumen::JENIS_SK_MOT : WorkspaceDokumen::JENIS_SK_SCREENER;

        // 1. Jika BPL sudah menyusun/mengedit SK di Workspace, pakai konten Workspace tersebut; jika belum, susun dari lampiran susunan tim
        $wsTersimpan = $skId
            ? WorkspaceDokumen::where('jenis', $wsJenis)
                ->where('sumber_tipe', WorkspaceDokumen::SUMBER_SK_LK1)
                ->where('sumber_id', $skId)
                ->first()
            : null;

        $bodyWs = is_array($wsTersimpan?->konten ?? null) ? (string) ($wsTersimpan->konten['body_html'] ?? '') : '';
        $pakaiWs = $wsTersimpan && $bodyWs !== '' && ! str_contains($bodyWs, 'ws-meta') && ! str_contains($bodyWs, 'ws-diktum');

        if ($pakaiWs) {
            $kontenWs = $wsTersimpan->konten;
            if ($nomorSk !== '' && empty($kontenWs['nomor'])) {
                $kontenWs['nomor'] = $nomorSk;
            }
        } else {
            $kontenWs = $this->workspaceService->susunKontenSkBaru($pengajuan, $jenis, $nomorSk, $anggotaData);
            if ($wsTersimpan) {
                $kontenSegar = $this->workspaceService->pastikanHtmlTerisi($wsJenis, $kontenWs, true, WorkspaceDokumen::UNIT_BPL);
                $wsTersimpan->update(['konten' => $kontenSegar, 'nomor_surat' => $nomorSk ?: $wsTersimpan->nomor_surat]);
                $kontenWs = $kontenSegar;
            }
        }

        $pdfBytes = $this->workspaceService->renderPdfBytes($wsJenis, $kontenWs, WorkspaceDokumen::UNIT_BPL);

        $slugKom = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'Komisariat');
        $prefix = $jenis === 'mot' ? 'SK_MoT' : 'SK_Screener';
        $pdfBerkas = $this->berkasService->simpanDariKonten(
            $pdfBytes,
            "{$prefix}_{$slugKom}_".now()->format('Ymd').'.pdf',
            'application/pdf',
            'pdf',
            $aktor
        );

        // 2. Buat Word (.docx) pendamping menggunakan OOXML Workspace agar identik (fallback PhpWord jika gagal)
        try {
            $rt = app(WorkspaceRuangTulisService::class);
            $hfBpl = $this->workspaceService->headerFooter(WorkspaceDokumen::UNIT_BPL);
            $kontenDocx = $this->workspaceService->pastikanHtmlTerisi($wsJenis, $kontenWs, false, WorkspaceDokumen::UNIT_BPL);
            $docxBytes = $rt->bangunDocxBytes($wsJenis, $kontenDocx, $hfBpl, $this->workspaceService);
        } catch (\Throwable) {
            $docxBytes = $this->buatDocxSk($jenis, $kop, $judulSk, $nomorSk, $komisariatNama, $pengajuan, $anggotaData);
        }

        $docxBerkas = $this->berkasService->simpanDariKonten(
            $docxBytes,
            "{$prefix}_{$slugKom}_".now()->format('Ymd').'.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'docx',
            $aktor
        );

        return ['pdf' => $pdfBerkas, 'docx' => $docxBerkas];
    }

    /**
     * Buat berkas PDF resmi "Daftar Mentor LK I" dari daftar Kader terpilih di tahap Pendukung Rakor 2.
     *
     * @param  array<int, array{id: int, nama: string, komisariat: string, hp?: string, jenjang?: string}>  $mentorList
     */
    public function buatDaftarMentorLk1(PengajuanLk1 $pengajuan, array $mentorList, User $aktor): Berkas
    {
        $pengajuan->loadMissing('komisariat');
        $komNama = $pengajuan->komisariat?->nama ?? 'Komisariat';
        $komId = (int) $pengajuan->komisariat_id;
        $tglRentang = $pengajuan->tanggal_mulai && $pengajuan->tanggal_selesai
            ? $pengajuan->tanggal_mulai->translatedFormat('d F Y').' s.d. '.$pengajuan->tanggal_selesai->translatedFormat('d F Y')
            : ($pengajuan->tanggal_mulai?->translatedFormat('d F Y') ?? '-');

        $rowsHtml = '';
        foreach (array_values($mentorList) as $idx => $m) {
            $no = $idx + 1;
            $nm = e((string) ($m['nama'] ?? '-'));
            $kom = e((string) ($m['komisariat'] ?? '-'));
            $jnj = e((string) ($m['jenjang'] ?? '-'));
            $hp = e((string) ($m['hp'] ?? '-'));
            $rowsHtml .= "<tr><td style=\"text-align:center;\">{$no}</td><td>{$nm}</td><td>{$kom}</td><td>{$jnj}</td><td>{$hp}</td></tr>";
        }
        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td colspan="5" style="text-align:center;">Belum ada mentor terpilih.</td></tr>';
        }

        $bodyHtml = '<div class="l-title"><p style="text-align:center;font-weight:bold;text-decoration:underline;">DAFTAR MENTOR LATIHAN KADER I (LK I)</p></div>'
            .'<p class="l-no">'.e(strtoupper($komNama)).'</p>'
            .'<table class="f-detail">'
            .'<tr><td class="f-dk">Komisariat Pelaksana</td><td class="f-dc">:</td><td class="f-dv">'.e($komNama).'</td></tr>'
            .'<tr><td class="f-dk">Tanggal Pelaksanaan</td><td class="f-dc">:</td><td class="f-dv">'.e($tglRentang).'</td></tr>'
            .'<tr><td class="f-dk">Tempat Pelaksanaan</td><td class="f-dc">:</td><td class="f-dv">'.e($pengajuan->tempat ?? '-').'</td></tr>'
            .'<tr><td class="f-dk">Jumlah Mentor</td><td class="f-dc">:</td><td class="f-dv">'.count($mentorList).' orang</td></tr>'
            .'</table>'
            .'<table class="f-table"><thead><tr><th style="width:7%;">No</th><th>Nama Mentor</th><th>Komisariat</th><th>Jenjang</th><th>Kontak</th></tr></thead><tbody>'.$rowsHtml.'</tbody></table>';

        $konten = [
            'unit' => WorkspaceDokumen::UNIT_KOMISARIAT,
            'judul_dokumen' => 'DAFTAR MENTOR LATIHAN KADER I (LK I)',
            'body_html' => $bodyHtml,
            'layout' => ['paper_size' => 'legal', 'orientation' => 'portrait', 'kop_tipe' => WorkspaceDokumen::UNIT_KOMISARIAT],
            'footer_di_kanvas' => true,
        ];

        $pdfBytes = $this->workspaceService->renderPdfBytes(
            WorkspaceDokumen::JENIS_KOSONG,
            $konten,
            WorkspaceDokumen::UNIT_KOMISARIAT,
            $komId
        );

        $slugKom = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'Komisariat');

        return $this->berkasService->simpanDariKonten(
            $pdfBytes,
            "Daftar_Mentor_LK1_{$slugKom}_".now()->format('Ymd_His').'.pdf',
            'application/pdf',
            'pdf',
            $aktor
        );
    }

    public function buatBeritaAcaraLk1(PengajuanLk1 $pengajuan, User $aktor): Berkas
    {
        $pengajuan->load(['komisariat', 'dokumenTahap.berkas', 'sk', 'penilaian.pendaftar', 'penilaian.kader']);
        $wsTersimpan = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_BERITA_ACARA)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_PENGAJUAN_LK1)
            ->where('sumber_id', $pengajuan->id)
            ->first();

        if ($wsTersimpan && is_array($wsTersimpan->konten) && ! empty($wsTersimpan->konten['body_html'])) {
            $konten = $wsTersimpan->konten;
            $konten['unit'] = WorkspaceDokumen::UNIT_PA;
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => WorkspaceDokumen::UNIT_PA]);
        } else {
            $master = $this->workspaceService->templateUntukJenis(WorkspaceDokumen::JENIS_BERITA_ACARA);
            $konten = $this->workspaceService->hidrasiDariPengajuanLk1($master, $pengajuan);
            $konten['unit'] = WorkspaceDokumen::UNIT_PA;
            $konten['body_html'] = '';
            $konten['lampiran_html'] = '';
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => WorkspaceDokumen::UNIT_PA]);
        }

        $pdfBytes = $this->workspaceService->renderPdfBytes(WorkspaceDokumen::JENIS_BERITA_ACARA, $konten, WorkspaceDokumen::UNIT_PA);

        $slugKom = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'Komisariat');

        return $this->berkasService->simpanDariKonten(
            $pdfBytes,
            "Berita_Acara_LK1_{$slugKom}_".now()->format('Ymd').'.pdf',
            'application/pdf',
            'pdf',
            $aktor
        );
    }

    public function buatBeritaAcaraAgenda(Agenda $agenda, User $aktor): Berkas
    {
        $agenda->load(['pembuat', 'pemateriKader', 'penerima.kader']);
        $kopUnit = match ($agenda->pembuat_role) {
            User::ROLE_ADMIN_PA => WorkspaceDokumen::UNIT_PA,
            User::ROLE_KOMISARIAT => WorkspaceDokumen::UNIT_KOMISARIAT,
            default => WorkspaceDokumen::UNIT_BPL,
        };
        $komisariatId = $kopUnit === WorkspaceDokumen::UNIT_KOMISARIAT
            ? ($agenda->pembuat?->komisariat_id ? (int) $agenda->pembuat->komisariat_id : null)
            : null;

        $wsTersimpan = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_BERITA_ACARA)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_AGENDA)
            ->where('sumber_id', $agenda->id)
            ->first();

        if ($wsTersimpan && is_array($wsTersimpan->konten) && ! empty($wsTersimpan->konten['body_html'])) {
            $konten = $wsTersimpan->konten;
            $konten['unit'] = $kopUnit;
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopUnit]);
        } else {
            $master = $this->workspaceService->templateUntukJenis(WorkspaceDokumen::JENIS_BERITA_ACARA);
            $konten = $this->workspaceService->hidrasiDariAgenda($master, $agenda);
            $konten['unit'] = $kopUnit;
            $konten['body_html'] = '';
            $konten['lampiran_html'] = '';
            $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => $kopUnit]);
        }

        $pdfBytes = $this->workspaceService->renderPdfBytes(WorkspaceDokumen::JENIS_BERITA_ACARA, $konten, $kopUnit, $komisariatId);

        $prefix = $agenda->jenis === Agenda::JENIS_RAPAT_HARIAN ? 'Berita_Acara_Rapat_Harian' : 'Berita_Acara_Kegiatan';
        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', mb_substr($agenda->judul, 0, 40));

        return $this->berkasService->simpanDariKonten(
            $pdfBytes,
            "{$prefix}_{$slug}_".now()->format('Ymd').'.pdf',
            'application/pdf',
            'pdf',
            $aktor
        );
    }

    /**
     * Kemas seluruh dokumen pengajuan LK I (dokumen tahap, SK PDF/Word, SK Kelulusan, Berita Acara) ke file ZIP temporer.
     */
    public function buatZipArsipLk1(PengajuanLk1 $pengajuan): string
    {
        $pengajuan->load(['komisariat', 'dokumenTahap.berkas', 'sk.pdfBerkas', 'sk.docxBerkas', 'skKelulusanBerkas', 'beritaAcaraBerkas']);

        $tmpZip = tempnam(sys_get_temp_dir(), 'arsip_lk1_').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Gagal menyiapkan arsip ZIP.');
        }

        $usedEntries = [];
        $tambahBerkas = function (?Berkas $berkas, string $folder, string $prefix = '') use ($zip, &$usedEntries): void {
            if (! $berkas) {
                return;
            }
            $disk = Storage::disk($berkas->disk);
            if (! $disk->exists($berkas->path)) {
                return;
            }

            $base = ($prefix !== '' ? $prefix.'_' : '').$berkas->nama_asli;
            $entry = $folder.'/'.$base;
            if (isset($usedEntries[$entry])) {
                $info = pathinfo($base);
                $ext = isset($info['extension']) ? '.'.$info['extension'] : '';
                $n = 2;
                do {
                    $entry = $folder.'/'.$info['filename'].'_'.$n.$ext;
                    $n++;
                } while (isset($usedEntries[$entry]));
            }
            $usedEntries[$entry] = true;
            $zip->addFromString($entry, (string) $disk->get($berkas->path));
        };

        foreach ($pengajuan->dokumenTahap as $dok) {
            $tambahBerkas($dok->berkas, 'Tahap_'.$dok->tahap, $dok->jenis);
        }
        foreach ($pengajuan->sk as $sk) {
            $tambahBerkas($sk->pdfBerkas, 'SK_BPL', $sk->jenis);
            $tambahBerkas($sk->docxBerkas, 'SK_BPL', $sk->jenis);
        }
        $tambahBerkas($pengajuan->skKelulusanBerkas, 'Kelulusan', 'sk_kelulusan');
        $tambahBerkas($pengajuan->beritaAcaraBerkas, 'Berita_Acara', 'berita_acara');

        // Jika zip masih kosong, sertakan ringkasan teks agar ZIP tetap valid
        if ($zip->numFiles === 0) {
            $zip->addFromString('README.txt', 'Arsip LK I '.$pengajuan->komisariat?->nama);
        }

        $zip->close();

        return $tmpZip;
    }

    /**
     * @param  array<string, mixed>  $kop
     * @param  array<string, mixed>  $anggota
     */
    private function buatDocxSk(string $jenis, array $kop, string $judulSk, string $nomorSk, string $komisariatNama, PengajuanLk1 $pengajuan, array $anggota): string
    {
        $tmpOut = tempnam(sys_get_temp_dir(), 'sk_docx_').'.docx';

        // Generate dokumen Word resmi menggunakan PhpWord sesuai kop surat & format Workspace
        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);
        $section = $phpWord->addSection();

        $section->addText($kop['baris1'], ['bold' => true, 'size' => 13], ['alignment' => 'center']);
        $section->addText($kop['baris2'], ['bold' => true, 'size' => 12], ['alignment' => 'center']);
        $section->addText('BADAN PENGELOLA LATIHAN (BPL)', ['bold' => true, 'size' => 11], ['alignment' => 'center']);
        $section->addText($kop['alamat'], ['size' => 9], ['alignment' => 'center', 'spaceAfter' => 240]);

        $section->addText($judulSk, ['bold' => true, 'size' => 12, 'underline' => 'single'], ['alignment' => 'center']);
        $section->addText("Nomor: {$nomorSk}", ['size' => 10], ['alignment' => 'center', 'spaceAfter' => 240]);

        $section->addText('Dengan mengharap ridho Allah SWT, Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi menetapkan susunan tim pengelola Latihan Kader I (LK I):', [], ['spaceAfter' => 160]);
        $section->addText("Komisariat Pelaksana : {$komisariatNama}");
        $section->addText('Waktu Pelaksanaan    : '.($pengajuan->tanggal_mulai?->format('d/m/Y') ?? '-').' s.d. '.($pengajuan->tanggal_selesai?->format('d/m/Y') ?? '-'));
        $section->addText('Tempat               : '.($pengajuan->tempat ?? '-'), [], ['spaceAfter' => 180]);

        if ($jenis === 'mot') {
            $section->addText('Koordinator MoT: '.($anggota['koordinator_nama'] ?? '-'), ['bold' => true]);
            $section->addText('Anggota MoT:', ['bold' => true]);
            foreach ($anggota['anggota_nama'] ?? [] as $idx => $nm) {
                $section->addText(($idx + 1).". {$nm}");
            }
        } else {
            $section->addText('Tim Screener:', ['bold' => true]);
            foreach ($anggota['screener_nama'] ?? [] as $idx => $nm) {
                $section->addText(($idx + 1).". {$nm}");
            }
        }

        $section->addTextBreak(2);
        $section->addText('Ditetapkan di Kabupaten Bekasi, '.now()->translatedFormat('d F Y'), [], ['alignment' => 'right']);
        $section->addText('BADAN PENGELOLA LATIHAN', ['bold' => true], ['alignment' => 'right']);
        $section->addText('HMI CABANG (P) KABUPATEN BEKASI', ['bold' => true], ['alignment' => 'right']);

        $phpWord->save($tmpOut, 'Word2007');
        $bytes = (string) file_get_contents($tmpOut);
        @unlink($tmpOut);

        return $bytes;
    }
}
