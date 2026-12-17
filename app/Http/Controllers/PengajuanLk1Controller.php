<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\DokumenTahap;
use App\Models\Kader;
use App\Models\PengajuanLk1;
use App\Models\RiwayatPengelolaan;
use App\Models\RiwayatTahap;
use App\Models\Sertifikat;
use App\Models\SkLk1;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\DokumenGeneratorService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Alur Pengajuan & Pelaksanaan LK I (Flowchart C1–C5):
 * - Komisariat: ajukan 3 dokumen, rencana & hasil Rakor I, data pendukung Rakor II (4 dokumen + fiksasi),
 *   rencana & hasil Rakor II, unggah Sertifikat LK I peserta lulus, Laporan Pelaksanaan LK I.
 * - Admin PA: verifikasi setiap tahap di menu Tugas, tandai Rakor tidak terlaksana, unduh ZIP + Berita Acara.
 * - Admin BPL: terbitkan SK MoT & SK Screener otomatis (PDF + Word .docx) di menu Tugas.
 */
class PengajuanLk1Controller extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private DokumenGeneratorService $generator,
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $tab = in_array($request->query('tab'), ['pengajuan', 'arsip'], true)
            ? (string) $request->query('tab')
            : 'pengajuan';

        $pengajuanList = PengajuanLk1::with([
            'komisariat',
            'dokumenTahap.berkas',
            'riwayat.oleh',
            'sk.pdfBerkas',
            'sk.docxBerkas',
            'skKelulusanBerkas',
            'beritaAcaraBerkas',
            'penilaian.kader',
        ])
            ->where('komisariat_id', $user->komisariat_id)
            ->orderByDesc('created_at')
            ->get();

        $aktif = $pengajuanList->first(fn (PengajuanLk1 $p) => ! in_array($p->status, [
            PengajuanLk1::STATUS_SELESAI,
            PengajuanLk1::STATUS_DITOLAK,
        ], true));

        // Kader lulus LK I yang masih berstatus sk_kelulusan (menunggu Sertifikat LK I dari Komisariat)
        $menungguSertifikat = $aktif
            ? Sertifikat::with('kader')
                ->whereIn('kader_id', $aktif->penilaian->where('lulus', true)->pluck('kader_id')->filter())
                ->where('jenjang', 'LK I')
                ->where('status', 'sk_kelulusan')
                ->get()
            : collect();

        return view('lk1.index', compact('tab', 'pengajuanList', 'aktif', 'menungguSertifikat'));
    }

    /**
     * C1a: Komisariat mengajukan LK I baru atau mengirim ulang revisi ajuan (3 dokumen PDF).
     */
    public function storeAjuan(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);

        $request->validate([
            'pengajuan_id' => ['nullable', 'integer'],
            'catatan_ajuan' => ['nullable', 'string', 'max:500'],
            'surat_pengajuan' => ['required', 'file', "max:{$maxKb}"],
            'proposal_lk1' => ['required', 'file', "max:{$maxKb}"],
            'susunan_panitia' => ['required', 'file', "max:{$maxKb}"],
        ], [
            'surat_pengajuan.required' => 'Surat pengajuan LK I (PDF) wajib diunggah.',
            'proposal_lk1.required' => 'Proposal kegiatan LK I (PDF) wajib diunggah.',
            'susunan_panitia.required' => 'SK / susunan panitia (PDF) wajib diunggah.',
        ]);

        $pengajuan = null;
        if ($request->filled('pengajuan_id')) {
            $pengajuan = PengajuanLk1::where('id', $request->integer('pengajuan_id'))
                ->where('komisariat_id', $user->komisariat_id)
                ->where('status', PengajuanLk1::STATUS_REVISI_AJUAN)
                ->firstOrFail();
        } else {
            $masihAktif = PengajuanLk1::where('komisariat_id', $user->komisariat_id)
                ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
                ->exists();
            if ($masihAktif) {
                return back()->with('galat', 'Komisariat Anda masih memiliki pengajuan LK I yang sedang berjalan.');
            }
        }

        $b1 = $this->berkasService->simpanPdf($request->file('surat_pengajuan'), $user, 'surat_pengajuan');
        $b2 = $this->berkasService->simpanPdf($request->file('proposal_lk1'), $user, 'proposal_lk1');
        $b3 = $this->berkasService->simpanPdf($request->file('susunan_panitia'), $user, 'susunan_panitia');

        $pengajuan = DB::transaction(function () use ($pengajuan, $user, $request, $b1, $b2, $b3) {
            if (! $pengajuan) {
                $pengajuan = PengajuanLk1::create([
                    'komisariat_id' => $user->komisariat_id,
                    'status' => PengajuanLk1::STATUS_AJUAN,
                    'data' => ['catatan_ajuan' => trim((string) $request->input('catatan_ajuan', ''))],
                ]);
            } else {
                $data = $pengajuan->data ?? [];
                $data['catatan_ajuan'] = trim((string) $request->input('catatan_ajuan', ''));
                $pengajuan->update([
                    'status' => PengajuanLk1::STATUS_AJUAN,
                    'data' => $data,
                ]);
            }

            foreach ([
                'surat_pengajuan' => $b1,
                'proposal_lk1' => $b2,
                'susunan_panitia' => $b3,
            ] as $jenis => $berkas) {
                $lama = $pengajuan->dokumenTahap()->where('tahap', 1)->where('jenis', $jenis)->first();
                if ($lama) {
                    $berkasLama = $lama->berkas;
                    $lama->update(['berkas_id' => $berkas->id]);
                    $this->berkasService->hapus($berkasLama);
                } else {
                    DokumenTahap::create([
                        'pengajuan_id' => $pengajuan->id,
                        'tahap' => 1,
                        'jenis' => $jenis,
                        'berkas_id' => $berkas->id,
                    ]);
                }
            }

            $this->catatRiwayat($pengajuan, 'Mengirim pengajuan LK I (3 dokumen)', $request->input('catatan_ajuan'), $user);

            return $pengajuan;
        });

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Pengajuan LK I baru dari {$user->komisariat?->nama} menunggu verifikasi di menu Tugas.",
            '/tugas'
        );
        $this->audit->catat($request, 'Mengajukan LK I', $user->komisariat?->nama);

        return redirect()->route('lk1.index')->with('sukses', 'Pengajuan LK I (3 dokumen) berhasil dikirim ke Admin PA.');
    }

    /**
     * C1d / C3c: Komisariat mengisi rencana Rakor I atau Rakor II (termasuk alasan jika jadwal pengganti).
     */
    public function simpanRencanaRakor(Request $request, PengajuanLk1 $pengajuan, int $rakorKe): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if (! in_array($rakorKe, [1, 2], true)) {
            abort(404);
        }

        $izinStatus = $rakorKe === 1
            ? [PengajuanLk1::STATUS_ISI_RAKOR1, PengajuanLk1::STATUS_REVISI_RAKOR1]
            : [PengajuanLk1::STATUS_ISI_RAKOR2, PengajuanLk1::STATUS_REVISI_RAKOR2];

        if (! in_array($pengajuan->status, $izinStatus, true)) {
            return back()->with('galat', 'Tahap saat ini bukan pengisian rencana Rakor '.$rakorKe.'.');
        }

        $butuhAlasan = in_array($pengajuan->status, [PengajuanLk1::STATUS_REVISI_RAKOR1, PengajuanLk1::STATUS_REVISI_RAKOR2], true);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'waktu' => ['required', 'string', 'max:30'],
            'tempat' => ['required', 'string', 'max:200'],
            'alasan_pengganti' => [$butuhAlasan ? 'required' : 'nullable', 'string', 'max:400'],
        ]);

        $meta = $pengajuan->data ?? [];
        $meta["rakor{$rakorKe}"] = [
            'tanggal' => $data['tanggal'],
            'waktu' => trim($data['waktu']),
            'tempat' => trim($data['tempat']),
            'alasan_pengganti' => trim((string) ($data['alasan_pengganti'] ?? '')),
        ];

        $pengajuan->update([
            'status' => $rakorKe === 1 ? PengajuanLk1::STATUS_TINJAU_RAKOR1 : PengajuanLk1::STATUS_TINJAU_RAKOR2,
            'data' => $meta,
        ]);

        $this->catatRiwayat(
            $pengajuan,
            "Mengirim rencana Rakor {$rakorKe}",
            "{$data['tanggal']} {$data['waktu']} di {$data['tempat']}",
            $request->user()
        );

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Rencana Rakor {$rakorKe} dari {$pengajuan->komisariat?->nama} menunggu persetujuan di menu Tugas.",
            '/tugas'
        );

        return redirect()->route('lk1.index')->with('sukses', "Rencana Rakor {$rakorKe} berhasil dikirim ke Admin PA.");
    }

    /**
     * C2c / C3f: Komisariat melaporkan hasil Rakor I atau Rakor II (Terlaksana + PDF, atau Tidak Terlaksana + alasan).
     */
    public function laporRakor(Request $request, PengajuanLk1 $pengajuan, int $rakorKe): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        $statusHarus = $rakorKe === 1 ? PengajuanLk1::STATUS_RAKOR1_DISETUJUI : PengajuanLk1::STATUS_RAKOR2_DISETUJUI;
        $statusRevisi = $rakorKe === 1 ? PengajuanLk1::STATUS_REVISI_HASIL_RAKOR1 : PengajuanLk1::STATUS_REVISI_HASIL_RAKOR2;

        if (! in_array($pengajuan->status, [$statusHarus, $statusRevisi], true)) {
            return back()->with('galat', 'Tahap saat ini bukan pelaporan Rakor '.$rakorKe.'.');
        }

        $terlaksana = $request->input('hasil') === 'terlaksana';
        if (! $terlaksana) {
            $alasan = $request->validate([
                'alasan_tidak_terlaksana' => ['required', 'string', 'min:5', 'max:400'],
            ])['alasan_tidak_terlaksana'];

            $pengajuan->update([
                'status' => $rakorKe === 1 ? PengajuanLk1::STATUS_REVISI_RAKOR1 : PengajuanLk1::STATUS_REVISI_RAKOR2,
            ]);
            $this->catatRiwayat($pengajuan, "Rakor {$rakorKe} tidak terlaksana", $alasan, $request->user());
            $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_PA, "Rakor {$rakorKe} {$pengajuan->komisariat?->nama} dilaporkan tidak terlaksana: {$alasan}.", '/tugas');

            return redirect()->route('lk1.index')->with('sukses', "Rakor {$rakorKe} dicatat tidak terlaksana. Silakan isi jadwal pengganti.");
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $rules = [
            'dokumen_hasil' => ['required', 'file', "max:{$maxKb}"],
        ];
        if ($rakorKe === 1) {
            $rules['tanggal_mulai'] = ['required', 'date'];
            $rules['tanggal_selesai'] = ['required', 'date', 'after_or_equal:tanggal_mulai'];
            $rules['tempat'] = ['required', 'string', 'max:200'];
        }
        $val = $request->validate($rules);

        $berkas = $this->berkasService->simpanPdf($request->file('dokumen_hasil'), $request->user(), 'dokumen_hasil');

        DB::transaction(function () use ($pengajuan, $rakorKe, $val, $berkas, $request) {
            $update = [
                'status' => $rakorKe === 1 ? PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR1 : PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR2,
            ];
            if ($rakorKe === 1) {
                $update['tanggal_mulai'] = $val['tanggal_mulai'];
                $update['tanggal_selesai'] = $val['tanggal_selesai'];
                $update['tempat'] = trim($val['tempat']);
            }
            $pengajuan->update($update);

            $tahap = $rakorKe === 1 ? 2 : 4;
            $jenis = "hasil_rakor{$rakorKe}";
            $lama = $pengajuan->dokumenTahap()->where('tahap', $tahap)->where('jenis', $jenis)->first();
            if ($lama) {
                $bLama = $lama->berkas;
                $lama->update(['berkas_id' => $berkas->id]);
                $this->berkasService->hapus($bLama);
            } else {
                DokumenTahap::create([
                    'pengajuan_id' => $pengajuan->id,
                    'tahap' => $tahap,
                    'jenis' => $jenis,
                    'berkas_id' => $berkas->id,
                ]);
            }

            $this->catatRiwayat($pengajuan, "Mengunggah dokumen hasil Rakor {$rakorKe}", null, $request->user());
        });

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Dokumen hasil Rakor {$rakorKe} dari {$pengajuan->komisariat?->nama} menunggu verifikasi di menu Tugas.",
            '/tugas'
        );

        return redirect()->route('lk1.index')->with('sukses', "Dokumen hasil Rakor {$rakorKe} berhasil diunggah ke Admin PA.");
    }

    /**
     * C3a: Komisariat mengisi fiksasi peserta + 4 dokumen pendukung Rakor II.
     */
    public function simpanPendukungRakor2(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if (! in_array($pengajuan->status, [PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2, PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR2], true)) {
            return back()->with('galat', 'Tahap saat ini bukan pengisian data pendukung Rakor II.');
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'fiksasi_peserta' => ['required', 'integer', 'min:1', 'max:500'],
            'surat_pemberitahuan_pa' => ['required', 'file', "max:{$maxKb}"],
            'konsep_lk1' => ['required', 'file', "max:{$maxKb}"],
            'surat_permohonan_mot' => ['required', 'file', "max:{$maxKb}"],
            'surat_permohonan_screener' => ['required', 'file', "max:{$maxKb}"],
        ]);

        $dokumen = [
            'surat_pemberitahuan_pa' => $this->berkasService->simpanPdf($request->file('surat_pemberitahuan_pa'), $request->user(), 'surat_pemberitahuan_pa'),
            'konsep_lk1' => $this->berkasService->simpanPdf($request->file('konsep_lk1'), $request->user(), 'konsep_lk1'),
            'surat_permohonan_mot' => $this->berkasService->simpanPdf($request->file('surat_permohonan_mot'), $request->user(), 'surat_permohonan_mot'),
            'surat_permohonan_screener' => $this->berkasService->simpanPdf($request->file('surat_permohonan_screener'), $request->user(), 'surat_permohonan_screener'),
        ];

        DB::transaction(function () use ($pengajuan, $val, $dokumen, $request) {
            $meta = $pengajuan->data ?? [];
            $meta['fiksasi_peserta'] = (int) $val['fiksasi_peserta'];
            $pengajuan->update([
                'status' => PengajuanLk1::STATUS_TINJAU_PENDUKUNG_RAKOR2,
                'data' => $meta,
            ]);

            foreach ($dokumen as $jenis => $berkas) {
                $lama = $pengajuan->dokumenTahap()->where('tahap', 3)->where('jenis', $jenis)->first();
                if ($lama) {
                    $bLama = $lama->berkas;
                    $lama->update(['berkas_id' => $berkas->id]);
                    $this->berkasService->hapus($bLama);
                } else {
                    DokumenTahap::create([
                        'pengajuan_id' => $pengajuan->id,
                        'tahap' => 3,
                        'jenis' => $jenis,
                        'berkas_id' => $berkas->id,
                    ]);
                }
            }

            $this->catatRiwayat($pengajuan, 'Mengirim data pendukung Rakor II (4 dokumen)', 'Fiksasi peserta: '.$val['fiksasi_peserta'].' orang', $request->user());
        });

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Data pendukung Rakor II ({$val['fiksasi_peserta']} peserta) dari {$pengajuan->komisariat?->nama} menunggu verifikasi di menu Tugas.",
            '/tugas'
        );

        return redirect()->route('lk1.index')->with('sukses', 'Data pendukung Rakor II berhasil dikirim ke Admin PA.');
    }

    /**
     * C5b: Komisariat mengirim Laporan Pelaksanaan LK I (catatan, kendala, saran + 1 dokumen PDF).
     */
    public function simpanLaporan(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if (! in_array($pengajuan->status, [PengajuanLk1::STATUS_BERJALAN, PengajuanLk1::STATUS_REVISI_LAPORAN], true)) {
            return back()->with('galat', 'Laporan pelaksanaan hanya dapat dikirim saat LK I berjalan atau revisi laporan.');
        }

        if ($pengajuan->penilaian()->doesntExist()) {
            return back()->with('galat', 'Laporan pelaksanaan belum dapat dikirim karena belum ada peserta LK I yang diterima. Verifikasi pendaftar atau tambahkan peserta manual di menu Pendaftar LK I terlebih dahulu.');
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'catatan_pelaksanaan' => ['required', 'string', 'min:30'],
            'kendala' => ['required', 'string', 'min:20'],
            'saran' => ['required', 'string', 'min:20'],
            'dokumen_laporan' => ['required', 'file', "max:{$maxKb}"],
        ]);

        $berkas = $this->berkasService->simpanPdf($request->file('dokumen_laporan'), $request->user(), 'dokumen_laporan');

        DB::transaction(function () use ($pengajuan, $val, $berkas, $request) {
            $meta = $pengajuan->data ?? [];
            $meta['laporan'] = [
                'catatan_pelaksanaan' => trim($val['catatan_pelaksanaan']),
                'kendala' => trim($val['kendala']),
                'saran' => trim($val['saran']),
            ];

            $pengajuan->update([
                'status' => PengajuanLk1::STATUS_TINJAU_LAPORAN,
                'data' => $meta,
            ]);

            $lama = $pengajuan->dokumenTahap()->where('tahap', 7)->where('jenis', 'laporan_pelaksanaan')->first();
            if ($lama) {
                $bLama = $lama->berkas;
                $lama->update(['berkas_id' => $berkas->id]);
                $this->berkasService->hapus($bLama);
            } else {
                DokumenTahap::create([
                    'pengajuan_id' => $pengajuan->id,
                    'tahap' => 7,
                    'jenis' => 'laporan_pelaksanaan',
                    'berkas_id' => $berkas->id,
                ]);
            }

            $this->catatRiwayat($pengajuan, 'Mengirim Laporan Pelaksanaan LK I', null, $request->user());
        });

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Laporan Pelaksanaan LK I dari {$pengajuan->komisariat?->nama} menunggu verifikasi akhir di menu Tugas.",
            '/tugas'
        );

        return redirect()->route('lk1.index')->with('sukses', 'Laporan Pelaksanaan LK I berhasil dikirim ke Admin PA.');
    }

    /**
     * C5 (M3): Komisariat mengunggah Sertifikat LK I bagi peserta lulus yang masih berstatus SK Kelulusan.
     */
    public function uploadSertifikatPeserta(Request $request, Sertifikat $sertifikat): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $sertifikat->load('kader.akun');

        if ((int) $sertifikat->kader?->komisariat_id !== (int) $user->komisariat_id || $sertifikat->jenjang !== 'LK I') {
            abort(403, 'Anda hanya dapat mengunggah Sertifikat LK I bagi kader komisariat sendiri.');
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $request->validate([
            'berkas' => ['required', 'file', "max:{$maxKb}"],
        ]);

        $berkasLama = $sertifikat->berkas;
        $berkasBaru = $this->berkasService->simpanPdf($request->file('berkas'), $user, 'berkas');

        $sertifikat->update([
            'status' => 'sertifikat',
            'berkas_id' => $berkasBaru->id,
        ]);

        if ($berkasLama && $berkasLama->id !== $berkasBaru->id) {
            // Jangan hapus berkas SK Kelulusan kolektif yang dipakai kader lain
            $dipakaiLain = Sertifikat::where('berkas_id', $berkasLama->id)->exists()
                || PengajuanLk1::where('sk_kelulusan_berkas_id', $berkasLama->id)->exists();
            if (! $dipakaiLain) {
                $this->berkasService->hapus($berkasLama);
            }
        }

        if ($sertifikat->kader?->akun) {
            $this->notifikasi->kirimKeUser(
                $sertifikat->kader->akun->id,
                'Sertifikat LK I resmi Anda telah diunggah oleh pengurus komisariat dan dapat diunduh di menu Sertifikat.',
                '/sertifikat'
            );
        }

        $this->audit->catat($request, 'Mengunggah Sertifikat LK I peserta baru', $sertifikat->kader?->nama);

        return back()->with('sukses', "Sertifikat LK I untuk {$sertifikat->kader?->nama} berhasil diperbarui.");
    }

    /**
     * Keputusan Admin PA pada setiap tahap LK I (dari menu Tugas).
     */
    public function tinjauAdminPa(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $val = $request->validate([
            'keputusan' => ['required', Rule::in(['setuju', 'revisi', 'tolak', 'tidak_terlaksana'])],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $keputusan = $val['keputusan'];
        $ket = trim((string) ($val['keterangan'] ?? ''));

        if (in_array($keputusan, ['revisi', 'tolak', 'tidak_terlaksana'], true) && $ket === '') {
            return back()->with('galat', 'Tuliskan keterangan / catatan alasan untuk keputusan ini.');
        }

        $komId = (int) $pengajuan->komisariat_id;
        $namaKom = $pengajuan->komisariat?->nama ?? 'Komisariat';

        // Pengaman Rakor I & II: Admin PA bisa menandai Rakor tidak terlaksana
        if ($keputusan === 'tidak_terlaksana') {
            if ($pengajuan->status === PengajuanLk1::STATUS_RAKOR1_DISETUJUI) {
                $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_RAKOR1]);
                $this->catatRiwayat($pengajuan, 'Admin PA menandai Rakor I tidak terlaksana', $ket, $request->user());
                $this->notifikasi->kirimKeKomisariat($komId, "Admin PA menandai Rakor I tidak terlaksana ({$ket}). Isi jadwal pengganti.", '/pengajuan-lk1');

                return back()->with('sukses', 'Rakor I ditandai tidak terlaksana.');
            }
            if ($pengajuan->status === PengajuanLk1::STATUS_RAKOR2_DISETUJUI) {
                $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_RAKOR2]);
                $this->catatRiwayat($pengajuan, 'Admin PA menandai Rakor II tidak terlaksana', $ket, $request->user());
                $this->notifikasi->kirimKeKomisariat($komId, "Admin PA menandai Rakor II tidak terlaksana ({$ket}). Isi jadwal pengganti.", '/pengajuan-lk1');

                return back()->with('sukses', 'Rakor II ditandai tidak terlaksana.');
            }
        }

        $pesanSukses = 'Keputusan verifikasi berhasil disimpan.';

        switch ($pengajuan->status) {
            case PengajuanLk1::STATUS_AJUAN:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_ISI_RAKOR1]);
                    $this->catatRiwayat($pengajuan, 'Pengajuan awal LK I disetujui Admin PA', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, 'Pengajuan LK I disetujui Admin PA. Silakan isi rencana Rapat Koordinasi I.', '/pengajuan-lk1');
                } elseif ($keputusan === 'revisi') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_AJUAN]);
                    $this->catatRiwayat($pengajuan, 'Pengajuan awal perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Pengajuan LK I memerlukan perbaikan: {$ket}", '/pengajuan-lk1');
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_DITOLAK]);
                    $this->catatRiwayat($pengajuan, 'Pengajuan LK I ditolak', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Pengajuan LK I ditolak Admin PA. Alasan: {$ket}", '/pengajuan-lk1');
                }
                break;

            case PengajuanLk1::STATUS_TINJAU_RAKOR1:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_RAKOR1_DISETUJUI]);
                    $r1 = $pengajuan->data['rakor1'] ?? [];
                    $infoRakor = ($r1['tanggal'] ?? '-').' '.($r1['waktu'] ?? '').' di '.($r1['tempat'] ?? '-');
                    $this->catatRiwayat($pengajuan, 'Rencana Rakor I disetujui Admin PA', $infoRakor, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Rencana Rakor I disetujui ({$infoRakor}). Laporkan hasil setelah Rakor terlaksana.", '/pengajuan-lk1');
                    $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_BPL, "Undangan Rakor I LK I {$namaKom}: {$infoRakor}.", '/beranda');
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_RAKOR1]);
                    $this->catatRiwayat($pengajuan, 'Rencana Rakor I perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Rencana Rakor I perlu perbaikan: {$ket}", '/pengajuan-lk1');
                }
                break;

            case PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR1:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2]);
                    $this->catatRiwayat($pengajuan, 'Hasil Rakor I disetujui — Pendaftaran LK I publik otomatis dibuka', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, 'Hasil Rakor I disetujui! Agenda LK I telah dibuka di halaman publik. Lanjutkan unggah 4 dokumen pendukung Rakor II.', '/pengajuan-lk1');
                    // Buat agenda LK I otomatis agar tampil di Agenda seluruh peran
                    $this->sinkronAgendaLk1($pengajuan, $request->user());
                    $pesanSukses = 'Hasil Rakor I disetujui. Pendaftaran LK I otomatis dibuka di halaman publik.';
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_HASIL_RAKOR1]);
                    $this->catatRiwayat($pengajuan, 'Dokumen hasil Rakor I perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Dokumen hasil Rakor I perlu perbaikan: {$ket}", '/pengajuan-lk1');
                }
                break;

            case PengajuanLk1::STATUS_TINJAU_PENDUKUNG_RAKOR2:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_ISI_RAKOR2]);
                    $this->catatRiwayat($pengajuan, 'Data pendukung Rakor II disetujui Admin PA', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, 'Data pendukung Rakor II disetujui. Silakan isi rencana Rapat Koordinasi II.', '/pengajuan-lk1');
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR2]);
                    $this->catatRiwayat($pengajuan, 'Data pendukung Rakor II perlu revisi', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Data pendukung Rakor II perlu revisi: {$ket}", '/pengajuan-lk1');
                }
                break;

            case PengajuanLk1::STATUS_TINJAU_RAKOR2:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_RAKOR2_DISETUJUI]);
                    $r2 = $pengajuan->data['rakor2'] ?? [];
                    $infoRakor = ($r2['tanggal'] ?? '-').' '.($r2['waktu'] ?? '').' di '.($r2['tempat'] ?? '-');
                    $this->catatRiwayat($pengajuan, 'Rencana Rakor II disetujui Admin PA', $infoRakor, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Rencana Rakor II disetujui ({$infoRakor}). Laporkan hasil setelah Rakor terlaksana.", '/pengajuan-lk1');
                    $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_BPL, "Undangan Rakor II LK I {$namaKom}: {$infoRakor}.", '/beranda');
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_RAKOR2]);
                    $this->catatRiwayat($pengajuan, 'Rencana Rakor II perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Rencana Rakor II perlu perbaikan: {$ket}", '/pengajuan-lk1');
                }
                break;

            case PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR2:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_MENUNGGU_SK]);
                    $this->catatRiwayat($pengajuan, 'Hasil Rakor II disetujui — diteruskan ke Admin BPL untuk SK MoT & Screener', $ket, $request->user());
                    $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_BPL, "Hasil Rakor II LK I {$namaKom} telah disetujui. Silakan terbitkan SK MoT & SK Screener di menu Tugas.", '/tugas');
                    $this->notifikasi->kirimKeKomisariat($komId, 'Hasil Rakor II disetujui Admin PA. Menunggu penerbitan SK MoT & SK Screener dari Admin BPL.', '/pengajuan-lk1');
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_HASIL_RAKOR2]);
                    $this->catatRiwayat($pengajuan, 'Dokumen hasil Rakor II perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Dokumen hasil Rakor II perlu perbaikan: {$ket}", '/pengajuan-lk1');
                }
                break;

            case PengajuanLk1::STATUS_TINJAU_LAPORAN:
                if ($keputusan === 'setuju') {
                    // Syarat persetujuan laporan sesuai Flowchart C5:
                    // 1) SK Kelulusan sudah diunggah Koordinator MoT
                    // 2) Seluruh peserta lulus sudah diperbarui Komisariat menjadi Sertifikat LK I
                    if (! $pengajuan->sk_kelulusan_berkas_id) {
                        return back()->with('galat', 'Laporan belum dapat disetujui: Koordinator MoT belum mengunggah SK Kelulusan LK I.');
                    }
                    if (! $pengajuan->semuaPesertaLulusBersertifikat()) {
                        return back()->with('galat', 'Laporan belum dapat disetujui: Komisariat belum mengunggah Sertifikat LK I untuk seluruh peserta yang lulus.');
                    }

                    $baBerkas = $this->generator->buatBeritaAcaraLk1($pengajuan, $request->user());
                    $pengajuan->update([
                        'status' => PengajuanLk1::STATUS_SELESAI,
                        'berita_acara_berkas_id' => $baBerkas->id,
                    ]);
                    Agenda::where('pengajuan_lk1_id', $pengajuan->id)->update([
                        'status' => Agenda::STATUS_SELESAI,
                        'selesai_at' => now(),
                    ]);

                    $this->catatRiwayat($pengajuan, 'Laporan Pelaksanaan LK I disetujui — LK I Selesai & Berita Acara diterbitkan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, 'Selamat! Laporan Pelaksanaan LK I disetujui Admin PA. Seluruh dokumen tersimpan di Arsip Dokumen.', '/pengajuan-lk1?tab=arsip');
                    $pesanSukses = 'Laporan LK I disetujui. Berita Acara PDF + Lampiran I–III telah diterbitkan ke Arsip Dokumen dan akses sementara MoT ditutup.';
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_LAPORAN]);
                    $this->catatRiwayat($pengajuan, 'Laporan Pelaksanaan LK I perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Laporan Pelaksanaan LK I perlu perbaikan: {$ket}", '/pengajuan-lk1');
                }
                break;

            default:
                return back()->with('galat', 'Status pengajuan ini tidak menunggu tinjauan Admin PA.');
        }

        $this->audit->catat($request, "Verifikasi LK I ({$keputusan})", "{$namaKom} — status baru: {$pengajuan->status}");

        return redirect()->route('tugas.index')->with('sukses', $pesanSukses);
    }

    /**
     * C4d: Admin BPL menerbitkan SK MoT & SK Screener otomatis (PDF + Word .docx)
     * sekaligus mencatat Riwayat Pengelolaan terverifikasi bagi seluruh instruktur yang ditugaskan.
     */
    public function terbitkanSk(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        if ($pengajuan->status !== PengajuanLk1::STATUS_MENUNGGU_SK) {
            return back()->with('galat', 'Pengajuan ini tidak berada pada tahap penerbitan SK.');
        }

        $val = $request->validate([
            'nomor_sk_mot' => ['required', 'string', 'max:80'],
            'nomor_sk_screener' => ['required', 'string', 'max:80'],
            'koordinator_id' => ['required', 'integer', 'exists:kader,id'],
            'anggota_ids' => ['nullable', 'array'],
            'anggota_ids.*' => ['integer', 'exists:kader,id'],
            'screener_ids' => ['required', 'array', 'min:1'],
            'screener_ids.*' => ['integer', 'exists:kader,id'],
        ], [
            'koordinator_id.required' => 'Pilih 1 Koordinator MoT.',
            'screener_ids.required' => 'Pilih minimal 1 instruktur Screener.',
        ]);

        $koordinator = Kader::with('akun')->where('is_instruktur', true)->where('instruktur_aktif', true)->find($val['koordinator_id']);
        if (! $koordinator) {
            return back()->withInput()->withErrors(['koordinator_id' => 'Koordinator MoT harus dipilih dari instruktur BPL yang berstatus aktif.']);
        }

        $anggotaIds = array_values(array_diff(array_unique(array_map('intval', $val['anggota_ids'] ?? [])), [$koordinator->id]));
        $anggotaKader = Kader::with('akun')->whereIn('id', $anggotaIds)->where('is_instruktur', true)->where('instruktur_aktif', true)->get();
        if (count($anggotaIds) > 0 && $anggotaKader->count() !== count($anggotaIds)) {
            return back()->withInput()->withErrors(['anggota_ids' => 'Seluruh Anggota MoT harus merupakan instruktur BPL yang berstatus aktif.']);
        }

        $screenerIds = array_values(array_unique(array_map('intval', $val['screener_ids'])));
        $screenerKader = Kader::with('akun')->whereIn('id', $screenerIds)->where('is_instruktur', true)->where('instruktur_aktif', true)->get();
        if ($screenerKader->isEmpty() || $screenerKader->count() !== count($screenerIds)) {
            return back()->withInput()->withErrors(['screener_ids' => 'Seluruh Tim Screener harus merupakan instruktur BPL yang berstatus aktif.']);
        }

        $motData = [
            'koordinator_id' => $koordinator->id,
            'koordinator_nama' => $koordinator->nama,
            'anggota_ids' => $anggotaKader->pluck('id')->all(),
            'anggota_nama' => $anggotaKader->pluck('nama')->all(),
        ];
        $scrData = [
            'screener_ids' => $screenerKader->pluck('id')->all(),
            'screener_nama' => $screenerKader->pluck('nama')->all(),
        ];

        $fileMot = $this->generator->buatSkLk1($pengajuan, 'mot', trim($val['nomor_sk_mot']), $motData, $request->user());
        $fileScr = $this->generator->buatSkLk1($pengajuan, 'screener', trim($val['nomor_sk_screener']), $scrData, $request->user());

        DB::transaction(function () use ($pengajuan, $val, $motData, $scrData, $fileMot, $fileScr, $koordinator, $anggotaKader, $screenerKader, $request) {
            SkLk1::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id, 'jenis' => 'mot'],
                [
                    'nomor' => trim($val['nomor_sk_mot']),
                    'pdf_berkas_id' => $fileMot['pdf']->id,
                    'docx_berkas_id' => $fileMot['docx']->id,
                    'anggota' => $motData,
                ]
            );

            SkLk1::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id, 'jenis' => 'screener'],
                [
                    'nomor' => trim($val['nomor_sk_screener']),
                    'pdf_berkas_id' => $fileScr['pdf']->id,
                    'docx_berkas_id' => $fileScr['docx']->id,
                    'anggota' => $scrData,
                ]
            );

            $pengajuan->update(['status' => PengajuanLk1::STATUS_BERJALAN]);

            $pelaksana = 'Kom. '.($pengajuan->komisariat?->namaSingkat() ?? '-');
            $tglMulai = $pengajuan->tanggal_mulai ?? now()->toDateString();
            $tglSelesai = $pengajuan->tanggal_selesai;

            // Alur G6: Otomatis mencatat Riwayat Pengelolaan terverifikasi bagi Koordinator MoT, Anggota MoT, & Screener
            RiwayatPengelolaan::create([
                'kader_id' => $koordinator->id,
                'jenjang' => 'LK I',
                'pelaksana' => $pelaksana,
                'tanggal_mulai' => $tglMulai,
                'tanggal_selesai' => $tglSelesai,
                'peran' => 'Koordinator',
                'sk_berkas_id' => $fileMot['pdf']->id,
                'status' => 'diverifikasi',
                'sumber' => 'sk_lk1',
            ]);
            foreach ($anggotaKader as $ang) {
                RiwayatPengelolaan::create([
                    'kader_id' => $ang->id,
                    'jenjang' => 'LK I',
                    'pelaksana' => $pelaksana,
                    'tanggal_mulai' => $tglMulai,
                    'tanggal_selesai' => $tglSelesai,
                    'peran' => 'Anggota',
                    'sk_berkas_id' => $fileMot['pdf']->id,
                    'status' => 'diverifikasi',
                    'sumber' => 'sk_lk1',
                ]);
            }
            foreach ($screenerKader as $scr) {
                RiwayatPengelolaan::create([
                    'kader_id' => $scr->id,
                    'jenjang' => 'LK I',
                    'pelaksana' => $pelaksana,
                    'tanggal_mulai' => $tglMulai,
                    'tanggal_selesai' => $tglSelesai,
                    'peran' => 'Screener',
                    'sk_berkas_id' => $fileScr['pdf']->id,
                    'status' => 'diverifikasi',
                    'sumber' => 'sk_lk1',
                ]);
            }

            $this->catatRiwayat($pengajuan, 'Admin BPL menerbitkan SK MoT & SK Screener', "SK MoT: {$val['nomor_sk_mot']} | SK Screener: {$val['nomor_sk_screener']}", $request->user());
        });

        // Notifikasi ke Komisariat, Admin PA (tembusan), dan seluruh tim Instruktur
        $namaKom = $pengajuan->komisariat?->nama ?? 'Komisariat';
        $this->notifikasi->kirimKeKomisariat($pengajuan->komisariat_id, 'SK MoT dan SK Screener telah diterbitkan Admin BPL (PDF & Word tersedia di tab Dokumen & arsip LK I).', '/pengajuan-lk1?tab=arsip');
        $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_PA, "Tembusan: Admin BPL menerbitkan SK MoT & SK Screener untuk LK I {$namaKom}.", '/arsip');

        foreach (collect([$koordinator])->merge($anggotaKader) as $mot) {
            if ($mot->akun) {
                $this->notifikasi->kirimKeUser($mot->akun->id, "Anda ditunjuk dalam SK MoT LK I {$namaKom}. Akses menu Peserta LK I kini aktif pada mode Instruktur.", '/peserta-lk1');
            }
        }
        foreach ($screenerKader as $scr) {
            if ($scr->akun) {
                $this->notifikasi->kirimKeUser($scr->akun->id, "Anda ditunjuk dalam SK Screener LK I {$namaKom}. Jadwal tersedia di menu Jadwal memandu.", '/jadwal-memandu');
            }
        }

        $this->audit->catat($request, 'Menerbitkan SK MoT & SK Screener LK I', "{$namaKom} — Koordinator: {$koordinator->nama}");

        return redirect()->route('tugas.index')->with('sukses', "SK MoT dan SK Screener untuk {$namaKom} berhasil diterbitkan (PDF & Word).");
    }

    /**
     * Unduh paket ZIP lengkap seluruh dokumen LK I (Admin PA & Super Admin).
     */
    public function unduhZip(Request $request, PengajuanLk1 $pengajuan): BinaryFileResponse
    {
        $tmpZip = $this->generator->buatZipArsipLk1($pengajuan);
        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'Komisariat');

        $this->audit->catat($request, 'Mengunduh ZIP arsip LK I', $pengajuan->komisariat?->nama);

        return response()->download($tmpZip, "Arsip_LK1_{$slug}_".now()->format('Ymd').'.zip')->deleteFileAfterSend(true);
    }

    private function pastikanMilikKomisariat(Request $request, PengajuanLk1 $pengajuan): void
    {
        if ((int) $pengajuan->komisariat_id !== (int) $request->user()->komisariat_id) {
            abort(403, 'Anda hanya dapat mengelola pengajuan LK I milik komisariat sendiri.');
        }
    }

    private function catatRiwayat(PengajuanLk1 $pengajuan, string $aksi, ?string $keterangan, ?User $user): void
    {
        RiwayatTahap::create([
            'pengajuan_id' => $pengajuan->id,
            'aksi' => $aksi,
            'keterangan' => $keterangan ?: null,
            'oleh_user_id' => $user?->id,
            'created_at' => now(),
        ]);
    }

    private function sinkronAgendaLk1(PengajuanLk1 $pengajuan, User $adminPa): void
    {
        if (! $pengajuan->tanggal_mulai) {
            return;
        }

        Agenda::updateOrCreate(
            ['pengajuan_lk1_id' => $pengajuan->id],
            [
                'jenis' => Agenda::JENIS_LK1,
                'sub' => 'LK I',
                'judul' => 'Latihan Kader I — '.($pengajuan->komisariat?->nama ?? 'Komisariat'),
                'deskripsi' => 'Pelaksanaan Latihan Kader I (Basic Training) '.$pengajuan->komisariat?->nama.'. Pendaftaran peserta dibuka melalui halaman publik hingga tanggal mulai.',
                'tanggal' => $pengajuan->tanggal_mulai,
                'jam_mulai' => '08:00',
                'jam_selesai' => '17:00',
                'tempat' => $pengajuan->tempat ?? '-',
                'minta_konfirmasi' => false,
                'status' => Agenda::STATUS_TERBIT,
                'pembuat_id' => $adminPa->id,
                'pembuat_role' => User::ROLE_ADMIN_PA,
                'sasaran' => ['tipe' => 'semua'],
            ]
        );
    }
}
