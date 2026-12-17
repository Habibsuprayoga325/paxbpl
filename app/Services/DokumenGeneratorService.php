<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Berkas;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\SkLk1;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\TemplateProcessor;
use ZipArchive;

/**
 * Generator dokumen resmi HMI (PDF via DomPDF, Word .docx via PhpWord, dan arsip ZIP)
 * dengan kop surat dari Pengaturan Super Admin & template SK dari Admin BPL.
 */
class DokumenGeneratorService
{
    public function __construct(private BerkasService $berkasService) {}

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
    public function buatSkLk1(PengajuanLk1 $pengajuan, string $jenis, string $nomorSk, array $anggotaData, User $aktor): array
    {
        $kop = $this->kopSurat();
        $judulSk = $jenis === 'mot' ? 'SURAT KEPUTUSAN MASTER OF TRAINING (MoT)' : 'SURAT KEPUTUSAN TIM SCREENER';
        $komisariatNama = $pengajuan->komisariat?->nama ?? '-';

        // 1. Render PDF via DomPDF
        $pdfBytes = Pdf::loadView('pdf.sk-lk1', [
            'kop' => $kop,
            'judulSk' => $judulSk,
            'jenis' => $jenis,
            'nomorSk' => $nomorSk,
            'pengajuan' => $pengajuan,
            'anggota' => $anggotaData,
            'tanggalTerbit' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait')->output();

        $slugKom = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'Komisariat');
        $prefix = $jenis === 'mot' ? 'SK_MoT' : 'SK_Screener';
        $pdfBerkas = $this->berkasService->simpanDariKonten(
            $pdfBytes,
            "{$prefix}_{$slugKom}_".now()->format('Ymd').'.pdf',
            'application/pdf',
            'pdf',
            $aktor
        );

        // 2. Buat Word (.docx): gunakan template unggahan Admin BPL jika tersedia, atau susun otomatis
        $docxBytes = $this->buatDocxSk($jenis, $kop, $judulSk, $nomorSk, $komisariatNama, $pengajuan, $anggotaData);
        $docxBerkas = $this->berkasService->simpanDariKonten(
            $docxBytes,
            "{$prefix}_{$slugKom}_".now()->format('Ymd').'.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'docx',
            $aktor
        );

        return ['pdf' => $pdfBerkas, 'docx' => $docxBerkas];
    }

    public function buatBeritaAcaraLk1(PengajuanLk1 $pengajuan, User $aktor): Berkas
    {
        $pengajuan->load(['komisariat', 'dokumenTahap.berkas', 'sk', 'penilaian.pendaftar', 'penilaian.kader']);
        $kop = $this->kopSurat();

        $pdfBytes = Pdf::loadView('pdf.berita-acara-lk1', [
            'kop' => $kop,
            'pengajuan' => $pengajuan,
            'penilaianList' => $pengajuan->penilaian->sortByDesc('total_nilai')->values(),
            'tanggalTerbit' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait')->output();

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
        $kop = $this->kopSurat();

        $pdfBytes = Pdf::loadView('pdf.berita-acara-agenda', [
            'kop' => $kop,
            'agenda' => $agenda,
            'tanggalTerbit' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait')->output();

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
        $kunciTemplate = $jenis === 'mot' ? 'TEMPLATE_SK_MOT' : 'TEMPLATE_SK_SCREENER';
        $tplCfg = Pengaturan::where('kunci', $kunciTemplate)->first()?->nilai;
        $tmpOut = tempnam(sys_get_temp_dir(), 'sk_docx_').'.docx';

        // Cek apakah Admin BPL sudah mengunggah template .docx khusus
        if (! empty($tplCfg['berkas_id'])) {
            $tplBerkas = Berkas::find($tplCfg['berkas_id']);
            if ($tplBerkas && Storage::disk($tplBerkas->disk)->exists($tplBerkas->path)) {
                $tmpTpl = tempnam(sys_get_temp_dir(), 'tpl_in_').'.docx';
                file_put_contents($tmpTpl, (string) Storage::disk($tplBerkas->disk)->get($tplBerkas->path));
                try {
                    $proc = new TemplateProcessor($tmpTpl);
                    $daftarNama = $jenis === 'mot'
                        ? trim('Koordinator: '.($anggota['koordinator_nama'] ?? '-')."\nAnggota: ".implode(', ', $anggota['anggota_nama'] ?? []))
                        : implode(', ', $anggota['screener_nama'] ?? []);
                    $proc->setValue('NOMOR_SK', $nomorSk);
                    $proc->setValue('KOMISARIAT', $komisariatNama);
                    $proc->setValue('TANGGAL_MULAI', $pengajuan->tanggal_mulai?->format('d/m/Y') ?? '-');
                    $proc->setValue('TANGGAL_SELESAI', $pengajuan->tanggal_selesai?->format('d/m/Y') ?? '-');
                    $proc->setValue('TEMPAT', $pengajuan->tempat ?? '-');
                    $proc->setValue('KOORDINATOR', $anggota['koordinator_nama'] ?? '-');
                    $proc->setValue('DAFTAR_TIM', $daftarNama);
                    $proc->setValue('TANGGAL_TERBIT', now()->translatedFormat('d F Y'));
                    $proc->saveAs($tmpOut);
                    $bytes = (string) file_get_contents($tmpOut);
                    @unlink($tmpTpl);
                    @unlink($tmpOut);

                    return $bytes;
                } catch (\Throwable) {
                    @unlink($tmpTpl);
                }
            }
        }

        // Fallback: generate dokumen Word resmi dari awal menggunakan PhpWord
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
