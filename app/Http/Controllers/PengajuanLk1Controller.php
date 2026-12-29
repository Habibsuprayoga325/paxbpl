<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\BalasanDelegasiLk1;
use App\Models\DokumenTahap;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\PengajuanLk1;
use App\Models\RiwayatPengelolaan;
use App\Models\RiwayatTahap;
use App\Models\Sertifikat;
use App\Models\SkLk1;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\DokumenGeneratorService;
use App\Services\KonsepLk1MateriService;
use App\Services\NotifikasiService;
use App\Services\WorkspaceRuangTulisService;
use App\Services\WorkspaceService;
use Illuminate\Http\JsonResponse;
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
 * - Admin Pembinaan Anggota: verifikasi setiap tahap di menu Tugas, tandai Rakor tidak terlaksana, unduh ZIP + Berita Acara.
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
        $tab = in_array($request->query('tab'), ['pengajuan', 'delegasi', 'arsip'], true)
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

        // Daftar seluruh kader aktif sebagai pilihan dropdown "File List Mentor" pada tahap Pendukung Rakor 2
        $kaderMentorList = Kader::with(['komisariat', 'sertifikat'])
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        // Surat "Pengajuan Delegasi" dari komisariat lain yang dikirim khusus ke seluruh Komisariat
        $delegasiMasuk = DokumenTahap::with(['pengajuan.komisariat', 'berkas'])
            ->where('jenis', 'pengajuan_delegasi')
            ->whereNotNull('berkas_id')
            ->whereHas('pengajuan', fn ($q) => $q
                ->where('komisariat_id', '!=', (int) $user->komisariat_id)
                ->whereNotIn('status', [PengajuanLk1::STATUS_DRAF, PengajuanLk1::STATUS_DITOLAK]))
            ->orderByDesc('updated_at')
            ->get();

        // Data kader komisariat sendiri (untuk dipilih saat membalas Pengajuan Delegasi di Workspace)
        $kaderKomisariatList = Kader::with('sertifikat')
            ->where('komisariat_id', (int) $user->komisariat_id)
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        // Balasan delegasi yang sudah dikirim oleh komisariat ini ke komisariat lain
        $balasanSayaMap = BalasanDelegasiLk1::with('berkas')
            ->where('komisariat_pengirim_id', (int) $user->komisariat_id)
            ->get()
            ->keyBy('pengajuan_id');

        // Balasan delegasi yang masuk dari komisariat lain untuk LK I milik komisariat ini
        $balasanDelegasiMasuk = BalasanDelegasiLk1::with(['komisariatPengirim', 'berkas', 'pengajuan'])
            ->whereHas('pengajuan', fn ($q) => $q->where('komisariat_id', (int) $user->komisariat_id))
            ->whereNotNull('berkas_id')
            ->orderByDesc('dikirim_at')
            ->orderByDesc('updated_at')
            ->get();

        // Kanban Indikator Kesiapan LK I (47 indikator baku dari 9 divisi, aktif dari Tahap 1 sampai Tahap 7 Pelaksanaan)
        $checklistKesiapan = ($aktif && $aktif->tampilkanKanbanKesiapan()) ? $aktif->checklistKesiapan() : [];
        $ringkasanKesiapan = ($aktif && $aktif->tampilkanKanbanKesiapan()) ? $aktif->ringkasanKesiapan() : null;
        $daftarDivisiKesiapan = PengajuanLk1::daftarDivisiKesiapan();

        // Daftar Materi Konsep Pelaksanaan LK I (Bagian A: Wajib & Muatan Lokal) untuk sinkronisasi Lampiran Surat Undangan Pemateri
        $materiService = app(KonsepLk1MateriService::class);
        $materiKonsepList = ($aktif && $aktif->nomorTahap() >= 4)
            ? $materiService->daftarMateriUntukPengajuan($aktif)
            : [];

        // Peta dokumen Surat Undangan Pemateri yang sudah dibuat di Workspace untuk tiap materi pengajuan aktif
        $undanganMateriMap = [];
        if ($aktif && $materiKonsepList !== []) {
            $undanganDocs = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_UNDANGAN)
                ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
                ->where('unit', WorkspaceDokumen::UNIT_KOMISARIAT)
                ->where('created_by', $user->id)
                ->orderByDesc('updated_at')
                ->get();

            foreach ($undanganDocs as $doc) {
                $st = is_array($doc->konten['sumber_terhubung'] ?? null) ? $doc->konten['sumber_terhubung'] : [];
                if (($st['tipe'] ?? '') === 'materi_konsep_lk1' && (int) ($st['pengajuan_id'] ?? 0) === (int) $aktif->id) {
                    $mKey = (string) ($st['materi_key'] ?? '');
                    if ($mKey !== '' && ! isset($undanganMateriMap[$mKey])) {
                        $undanganMateriMap[$mKey] = [
                            'sumber_id' => (int) $doc->sumber_id,
                            'nomor' => $doc->nomor_surat ?: null,
                            'status' => $doc->status_surat,
                            'updated_at' => $doc->updated_at?->format('d/m/Y H:i').' WIB',
                        ];
                    }
                }
            }
        }

        return view('lk1.index', compact(
            'tab',
            'pengajuanList',
            'aktif',
            'menungguSertifikat',
            'kaderMentorList',
            'delegasiMasuk',
            'kaderKomisariatList',
            'balasanSayaMap',
            'balasanDelegasiMasuk',
            'checklistKesiapan',
            'ringkasanKesiapan',
            'daftarDivisiKesiapan',
            'materiKonsepList',
            'undanganMateriMap'
        ));
    }

    /**
     * Siapkan Surat Balasan Pengajuan Delegasi di Workspace dengan menarik data Kader milik Komisariat pengirim.
     */
    public function siapkanBalasanDelegasi(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $komPengirimId = (int) $user->komisariat_id;
        if ($komPengirimId <= 0 || $komPengirimId === (int) $pengajuan->komisariat_id) {
            abort(403, 'Komisariat tidak dapat membalas pengajuan delegasi miliknya sendiri.');
        }

        $adaSuratDelegasi = DokumenTahap::where('pengajuan_id', $pengajuan->id)
            ->where('jenis', 'pengajuan_delegasi')
            ->whereNotNull('berkas_id')
            ->exists();
        if (! $adaSuratDelegasi) {
            return back()->with('galat', 'Surat Pengajuan Delegasi untuk LK I ini belum tersedia.');
        }

        $val = $request->validate([
            'kader_ids' => ['required', 'array', 'min:1'],
            'kader_ids.*' => ['integer'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'kader_ids.required' => 'Pilih minimal 1 kader dari komisariat Anda yang akan didelegasikan.',
            'kader_ids.min' => 'Pilih minimal 1 kader dari komisariat Anda yang akan didelegasikan.',
        ]);

        // Pastikan seluruh kader yang dipilih benar-benar milik komisariat pengirim (anti-IDOR)
        $kaderValidIds = Kader::where('komisariat_id', $komPengirimId)
            ->whereIn('id', array_map('intval', $val['kader_ids']))
            ->orderBy('nama')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if ($kaderValidIds === []) {
            return back()->with('galat', 'Kader yang dipilih tidak ditemukan pada data komisariat Anda.');
        }

        $balasan = BalasanDelegasiLk1::updateOrCreate(
            [
                'pengajuan_id' => $pengajuan->id,
                'komisariat_pengirim_id' => $komPengirimId,
            ],
            [
                'kader_ids' => $kaderValidIds,
                'catatan' => ! empty($val['catatan']) ? trim((string) $val['catatan']) : null,
                'created_by' => $user->id,
            ]
        );

        // Segarkan konten Workspace agar daftar kader delegasi terbaru langsung terhidrasi di kanvas
        $wsService = app(\App\Services\WorkspaceService::class);
        $master = $wsService->templateUntukJenis(WorkspaceDokumen::JENIS_PEMBERITAHUAN);
        $konten = $wsService->hidrasiDariBalasanDelegasi($master, $balasan->fresh(['pengajuan.komisariat', 'komisariatPengirim']));
        $konten['unit'] = WorkspaceDokumen::UNIT_KOMISARIAT;
        $konten['layout'] = array_merge(is_array($konten['layout'] ?? null) ? $konten['layout'] : [], ['kop_tipe' => WorkspaceDokumen::UNIT_KOMISARIAT]);
        $konten = $wsService->pastikanHtmlTerisi(WorkspaceDokumen::JENIS_PEMBERITAHUAN, $konten, true, WorkspaceDokumen::UNIT_KOMISARIAT, $komPengirimId);

        WorkspaceDokumen::updateOrCreate(
            [
                'jenis' => WorkspaceDokumen::JENIS_PEMBERITAHUAN,
                'sumber_tipe' => WorkspaceDokumen::SUMBER_BALASAN_DELEGASI,
                'sumber_id' => $balasan->id,
            ],
            [
                'unit' => WorkspaceDokumen::UNIT_KOMISARIAT,
                'judul' => 'Balasan Delegasi LK I — '.($pengajuan->komisariat?->namaSingkat() ?? 'Komisariat'),
                'konten' => $konten,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]
        );

        $this->audit->catat(
            $request,
            'Menyiapkan balasan pengajuan delegasi di Workspace',
            'Tujuan: '.($pengajuan->komisariat?->nama ?? '#'.$pengajuan->id).' ('.count($kaderValidIds).' kader)'
        );

        return redirect()->route('workspace.editor', [
            'jenis' => WorkspaceDokumen::JENIS_PEMBERITAHUAN,
            'sumber' => WorkspaceDokumen::SUMBER_BALASAN_DELEGASI,
            'id' => $balasan->id,
            'kembali' => route('lk1.index', ['tab' => 'delegasi'], false),
        ]);
    }

    /**
     * Buat draf Pengajuan LK I agar Komisariat dapat menulis 3 dokumen awal langsung di Workspace (tanpa unggah PDF manual).
     */
    public function mulaiDraf(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->komisariat_id) {
            abort(403, 'Akun komisariat Anda belum terhubung dengan data komisariat.');
        }

        $aktif = PengajuanLk1::where('komisariat_id', $user->komisariat_id)
            ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
            ->first();

        if ($aktif && $aktif->status !== PengajuanLk1::STATUS_DRAF) {
            return redirect()->route('lk1.index')->with('galat', 'Komisariat Anda sudah memiliki pengajuan LK I yang sedang berjalan.');
        }

        if (! $aktif) {
            $aktif = PengajuanLk1::create([
                'komisariat_id' => $user->komisariat_id,
                'status' => PengajuanLk1::STATUS_DRAF,
                'data' => [],
            ]);
            $this->catatRiwayat($aktif, 'Membuka draf pengajuan LK I', 'Dokumen disusun di Workspace', $user);
        }

        return redirect()->route('lk1.index')->with('sukses', 'Draf pengajuan LK I siap. Silakan tulis ketiga dokumen langsung di Workspace lalu kirim ke Admin Pembinaan Anggota.');
    }

    /**
     * Batalkan draf pengajuan LK I yang belum dikirim ke Admin Pembinaan Anggota (beserta dokumen Workspace/PDF drafnya).
     */
    public function batalDraf(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if ($pengajuan->status !== PengajuanLk1::STATUS_DRAF) {
            return redirect()->route('lk1.index')->with('galat', 'Hanya draf pengajuan LK I yang belum dikirim yang dapat dibatalkan.');
        }

        $pengajuan->load('dokumenTahap.berkas');
        $berkasUntukHapus = $pengajuan->dokumenTahap->pluck('berkas')->filter()->values();
        $slotIds = array_map(
            static fn (string $slot): int => WorkspaceDokumen::encodeSlotLk1((int) $pengajuan->id, $slot),
            array_keys(WorkspaceDokumen::SLOT_DOKUMEN_LK1)
        );

        DB::transaction(function () use ($pengajuan, $slotIds): void {
            WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_DOKUMEN_LK1)
                ->whereIn('sumber_id', $slotIds)
                ->delete();
            $pengajuan->dokumenTahap()->delete();
            $pengajuan->riwayat()->delete();
            $pengajuan->delete();
        });

        foreach ($berkasUntukHapus as $berkas) {
            $this->berkasService->hapusJikaTidakDipakai($berkas);
        }

        $this->audit->catat($request, 'Membatalkan draf pengajuan LK I', $request->user()->komisariat?->nama);

        return redirect()->route('lk1.index')->with('sukses', 'Draf pengajuan LK I berhasil dibatalkan.');
    }

    /**
     * Tahap 1 (Ajuan Awal): Surat Pemberitahuan Cabang, Berita Acara Pengenalan HMI, Berita Acara Rapat Harian LK I.
     */
    public function storeAjuan(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);

        $request->validate([
            'pengajuan_id' => ['nullable', 'integer'],
            'surat_pengajuan' => ['nullable', 'file', "max:{$maxKb}"],
            'ba_pengenalan_hmi' => ['nullable', 'file', "max:{$maxKb}"],
            'ba_rapat_harian_lk1' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $pengajuan = null;
        if ($request->filled('pengajuan_id')) {
            $pengajuan = PengajuanLk1::with('dokumenTahap')->where('id', $request->integer('pengajuan_id'))
                ->where('komisariat_id', $user->komisariat_id)
                ->whereIn('status', [PengajuanLk1::STATUS_DRAF, PengajuanLk1::STATUS_REVISI_AJUAN])
                ->firstOrFail();
        } else {
            $aktif = PengajuanLk1::with('dokumenTahap')->where('komisariat_id', $user->komisariat_id)
                ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
                ->first();
            if ($aktif) {
                if ($aktif->status === PengajuanLk1::STATUS_DRAF) {
                    $pengajuan = $aktif;
                } else {
                    return back()->with('galat', 'Komisariat Anda masih memiliki pengajuan LK I yang sedang berjalan.');
                }
            }
        }

        $slotWajib = [
            'surat_pengajuan' => 'Surat Pemberitahuan Cabang',
            'ba_pengenalan_hmi' => 'Berita Acara Pengenalan HMI',
            'ba_rapat_harian_lk1' => 'Berita Acara Rapat Harian LK I',
        ];
        // Cek kelengkapan semua slot sebelum menyimpan berkas baru agar tidak meninggalkan orphan file
        $kurang = [];
        foreach ($slotWajib as $slot => $label) {
            $sudahAda = $pengajuan && $pengajuan->dokumenTahap->first(fn ($d) => $d->jenis === $slot && $d->berkas_id);
            if (! $request->hasFile($slot) && ! $sudahAda) {
                $kurang[] = $label;
            }
        }
        if ($kurang !== []) {
            return back()->withErrors([
                'dokumen' => 'Lengkapi di Workspace terlebih dahulu: '.implode(', ', $kurang).'.',
            ])->withInput();
        }

        $berkasBaru = [];
        try {
            foreach ($slotWajib as $slot => $label) {
                if ($request->hasFile($slot)) {
                    $berkasBaru[$slot] = $this->berkasService->simpanPdf($request->file($slot), $user, $slot);
                }
            }
        } catch (\Throwable $e) {
            foreach ($berkasBaru as $b) {
                $this->berkasService->hapusJikaTidakDipakai($b);
            }
            throw $e;
        }

        $berkasLamaUntukHapus = [];
        $pengajuan = DB::transaction(function () use ($pengajuan, $user, $berkasBaru, &$berkasLamaUntukHapus) {
            if (! $pengajuan) {
                $pengajuan = PengajuanLk1::create([
                    'komisariat_id' => $user->komisariat_id,
                    'status' => PengajuanLk1::STATUS_AJUAN,
                    'data' => [],
                ]);
            } else {
                $pengajuan->update([
                    'status' => PengajuanLk1::STATUS_AJUAN,
                ]);
            }

            foreach ($berkasBaru as $jenis => $berkas) {
                $lama = $pengajuan->dokumenTahap()->where('jenis', $jenis)->first();
                if ($lama) {
                    if ($lama->berkas) {
                        $berkasLamaUntukHapus[] = $lama->berkas;
                    }
                    $lama->update(['tahap' => 1, 'berkas_id' => $berkas->id]);
                } else {
                    DokumenTahap::create([
                        'pengajuan_id' => $pengajuan->id,
                        'tahap' => 1,
                        'jenis' => $jenis,
                        'berkas_id' => $berkas->id,
                    ]);
                }
            }

            $this->catatRiwayat($pengajuan, 'Mengirim pengajuan awal LK I (3 dokumen)', null, $user);

            return $pengajuan;
        });

        foreach ($berkasLamaUntukHapus as $bLama) {
            $this->berkasService->hapusJikaTidakDipakai($bLama);
        }

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Pengajuan awal LK I baru dari {$user->komisariat?->nama} menunggu verifikasi di menu Tugas.",
            '/tugas'
        );
        $this->audit->catat($request, 'Mengajukan LK I (Tahap 1)', $user->komisariat?->nama);

        return redirect()->route('lk1.index')->with('sukses', 'Pengajuan awal LK I (3 dokumen) berhasil dikirim ke Admin Pembinaan Anggota.');
    }

    /**
     * Tahap 2 (Pendukung Rakor 1):
     * - Proposal Kegiatan LK I (khusus unggah PDF)
     * - Susunan Panitia LK I (Workspace)
     * - Pengajuan Delegasi (Workspace -> khusus berkas ini dikirimkan ke SELURUH Komisariat aktif)
     * - Permohonan SK SC/OC (Workspace)
     */
    public function simpanPendukungRakor1(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if (! in_array($pengajuan->status, [PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR1, PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR1], true)) {
            return back()->with('galat', 'Tahap saat ini bukan pengisian dokumen Pendukung Rakor 1.');
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $request->validate([
            'proposal_lk1' => ['nullable', 'file', "max:{$maxKb}"],
            'susunan_panitia' => ['nullable', 'file', "max:{$maxKb}"],
            'pengajuan_delegasi' => ['nullable', 'file', "max:{$maxKb}"],
            'permohonan_sk_sc_oc' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $pengajuan->loadMissing(['dokumenTahap.berkas', 'komisariat']);
        $slotWajib = [
            'proposal_lk1' => 'Proposal Kegiatan LK I (Unggah PDF)',
            'susunan_panitia' => 'Susunan Panitia LK I',
            'pengajuan_delegasi' => 'Pengajuan Delegasi',
            'permohonan_sk_sc_oc' => 'Permohonan SK SC/OC',
        ];
        $kurang = [];
        foreach ($slotWajib as $slot => $label) {
            $sudahAda = $pengajuan->dokumenTahap->first(fn ($d) => $d->jenis === $slot && $d->berkas_id);
            if (! $request->hasFile($slot) && ! $sudahAda) {
                $kurang[] = $label;
            }
        }
        if ($kurang !== []) {
            return back()->withErrors([
                'dokumen' => 'Lengkapi berkas Pendukung Rakor 1 terlebih dahulu: '.implode(', ', $kurang).'.',
            ])->withInput();
        }

        $berkasBaru = [];
        try {
            foreach ($slotWajib as $slot => $label) {
                if ($request->hasFile($slot)) {
                    $berkasBaru[$slot] = $this->berkasService->simpanPdf($request->file($slot), $request->user(), $slot);
                }
            }
        } catch (\Throwable $e) {
            foreach ($berkasBaru as $b) {
                $this->berkasService->hapusJikaTidakDipakai($b);
            }
            throw $e;
        }

        $berkasLamaUntukHapus = [];
        DB::transaction(function () use ($pengajuan, $berkasBaru, $request, &$berkasLamaUntukHapus): void {
            $meta = $pengajuan->data ?? [];
            $meta['delegasi_terkirim_at'] = now()->toDateTimeString();
            $pengajuan->update([
                'status' => PengajuanLk1::STATUS_TINJAU_PENDUKUNG_RAKOR1,
                'data' => $meta,
            ]);

            foreach ($berkasBaru as $jenis => $berkas) {
                $lama = $pengajuan->dokumenTahap()->where('jenis', $jenis)->first();
                if ($lama) {
                    if ($lama->berkas) {
                        $berkasLamaUntukHapus[] = $lama->berkas;
                    }
                    $lama->update(['tahap' => 2, 'berkas_id' => $berkas->id]);
                } else {
                    DokumenTahap::create([
                        'pengajuan_id' => $pengajuan->id,
                        'tahap' => 2,
                        'jenis' => $jenis,
                        'berkas_id' => $berkas->id,
                    ]);
                }
            }

            $this->catatRiwayat($pengajuan, 'Mengirim dokumen Pendukung Rakor 1 (4 dokumen; Pengajuan Delegasi diteruskan ke seluruh Komisariat)', null, $request->user());
        });

        foreach ($berkasLamaUntukHapus as $bLama) {
            $this->berkasService->hapusJikaTidakDipakai($bLama);
        }

        $namaKom = $pengajuan->komisariat?->nama ?? 'Komisariat';
        // 1. Berkas Pendukung Rakor 1 (Proposal, Susunan Panitia, Permohonan SK SC/OC) dikirim ke Admin Pembinaan Anggota
        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Dokumen Pendukung Rakor 1 LK I dari {$namaKom} menunggu verifikasi di menu Tugas.",
            '/tugas'
        );

        // 2. KHUSUS Pengajuan Delegasi dikirimkan ke seluruh Komisariat aktif (selain pengaju)
        $komLainIds = Komisariat::where('aktif', true)
            ->where('id', '!=', (int) $pengajuan->komisariat_id)
            ->pluck('id');
        foreach ($komLainIds as $kid) {
            $this->notifikasi->kirimKeKomisariat(
                (int) $kid,
                "Surat Pengajuan Delegasi LK I dari {$namaKom} telah diterima. Buka tab Pengajuan Delegasi pada menu Pengajuan LK I untuk melihat surat.",
                '/pengajuan-lk1?tab=delegasi'
            );
        }

        $this->audit->catat($request, 'Mengirim Pendukung Rakor 1 LK I', "{$namaKom} (Pengajuan Delegasi dikirim ke {$komLainIds->count()} komisariat)");

        return redirect()->route('lk1.index')->with('sukses', 'Dokumen Pendukung Rakor 1 dikirim ke Admin Pembinaan Anggota, dan surat Pengajuan Delegasi telah diteruskan ke seluruh Komisariat.');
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

        return redirect()->route('lk1.index')->with('sukses', "Rencana Rakor {$rakorKe} berhasil dikirim ke Admin Pembinaan Anggota.");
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
        $ubahAgenda = $rakorKe === 2 && $request->boolean('ubah_agenda');
        $rules = [
            'dokumen_hasil' => ['nullable', 'file', "max:{$maxKb}"],
        ];
        if ($rakorKe === 1 || $ubahAgenda) {
            $rules['tanggal_mulai'] = ['required', 'date'];
            $rules['tanggal_selesai'] = ['required', 'date', 'after_or_equal:tanggal_mulai'];
            $rules['tempat'] = ['required', 'string', 'max:200'];
        }
        $val = $request->validate($rules);

        $tahap = $rakorKe === 1 ? 3 : 5;
        $jenis = "hasil_rakor{$rakorKe}";
        $berkas = null;
        if ($request->hasFile('dokumen_hasil')) {
            $berkas = $this->berkasService->simpanPdf($request->file('dokumen_hasil'), $request->user(), 'dokumen_hasil');
        } elseif (! $pengajuan->dokumenTahap()->where('jenis', $jenis)->whereNotNull('berkas_id')->exists()) {
            return back()->withErrors([
                'dokumen_hasil' => "Susun Berita Acara Rakor {$rakorKe} terlebih dahulu di Workspace (klik \"Tulis di Workspace\" → \"Simpan & Lampirkan\").",
            ])->withInput();
        }

        $bLamaUntukHapus = null;
        DB::transaction(function () use ($pengajuan, $rakorKe, $tahap, $jenis, $val, $ubahAgenda, $berkas, $request, &$bLamaUntukHapus) {
            $update = [
                'status' => $rakorKe === 1 ? PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR1 : PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR2,
            ];
            $meta = $pengajuan->data ?? [];
            if ($rakorKe === 1 || $ubahAgenda) {
                $update['tanggal_mulai'] = $val['tanggal_mulai'];
                $update['tanggal_selesai'] = $val['tanggal_selesai'];
                $update['tempat'] = trim($val['tempat']);
            }
            if ($rakorKe === 2) {
                $meta['rakor2_ubah_agenda'] = $ubahAgenda;
                $update['data'] = $meta;
            }
            $pengajuan->update($update);

            if ($berkas) {
                $lama = $pengajuan->dokumenTahap()->where('jenis', $jenis)->first();
                if ($lama) {
                    $bLamaUntukHapus = $lama->berkas;
                    $lama->update(['tahap' => $tahap, 'berkas_id' => $berkas->id]);
                } else {
                    DokumenTahap::create([
                        'pengajuan_id' => $pengajuan->id,
                        'tahap' => $tahap,
                        'jenis' => $jenis,
                        'berkas_id' => $berkas->id,
                    ]);
                }
            }

            $ketRiwayat = $ubahAgenda
                ? "Jadwal pelaksanaan diperbarui ke {$val['tanggal_mulai']} s.d. {$val['tanggal_selesai']} ({$val['tempat']})"
                : null;
            $this->catatRiwayat($pengajuan, "Mengirim Berita Acara Rakor {$rakorKe}", $ketRiwayat, $request->user());
        });

        // Jika Rakor 2 mengubah tanggal/tempat pelaksanaan LK I, sinkronkan otomatis ke Kalender Agenda & Halaman Publik
        if ($ubahAgenda) {
            $this->sinkronAgendaLk1($pengajuan->fresh('komisariat'), $request->user());
        }

        if ($bLamaUntukHapus) {
            $this->berkasService->hapusJikaTidakDipakai($bLamaUntukHapus);
        }

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Berita Acara Rakor {$rakorKe} dari {$pengajuan->komisariat?->nama}".($ubahAgenda ? ' (disertai perubahan jadwal LK I)' : '').' menunggu verifikasi di menu Tugas.',
            '/tugas'
        );

        return redirect()->route('lk1.index')->with('sukses', "Berita Acara Rakor {$rakorKe} berhasil dikirim ke Admin Pembinaan Anggota.".($ubahAgenda ? ' Jadwal pelaksanaan LK I di kalender telah diperbarui.' : ''));
    }

    /**
     * Simpan otomatis (draf) jumlah peserta pasti & daftar mentor pada Tahap 4 (Pendukung Rakor 2)
     * agar isian tidak hilang saat Komisariat membuka Workspace untuk menyusun dokumen lainnya.
     */
    public function simpanDrafPendukungRakor2(Request $request, PengajuanLk1 $pengajuan): JsonResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if (! in_array($pengajuan->status, [PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2, PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR2], true)) {
            return response()->json(['ok' => false, 'pesan' => 'Tahap saat ini bukan pengisian data Pendukung Rakor 2.'], 422);
        }

        $val = $request->validate([
            'fiksasi_peserta' => ['nullable', 'integer', 'min:1', 'max:500'],
            'mentor_ids' => ['nullable', 'array'],
            'mentor_ids.*' => ['integer', 'exists:kader,id'],
        ]);

        $meta = $pengajuan->data ?? [];

        if ($request->exists('fiksasi_peserta')) {
            $rawFiksasi = $request->input('fiksasi_peserta');
            if ($rawFiksasi === null || $rawFiksasi === '') {
                unset($meta['fiksasi_peserta']);
            } else {
                $meta['fiksasi_peserta'] = (int) $val['fiksasi_peserta'];
            }
        }

        $mentorIds = [];
        if ($request->exists('mentor_ids')) {
            $mentorIds = array_values(array_unique(array_filter(array_map('intval', (array) ($val['mentor_ids'] ?? [])))));
            $meta['mentor_ids'] = $mentorIds;
            if ($mentorIds !== []) {
                $kaderMap = Kader::with(['komisariat', 'sertifikat'])
                    ->whereIn('id', $mentorIds)
                    ->get()
                    ->keyBy('id');
                $mentorList = [];
                foreach ($mentorIds as $mid) {
                    $km = $kaderMap->get($mid);
                    if (! $km) {
                        continue;
                    }
                    $jenjang = $km->jenjangUnik();
                    $mentorList[] = [
                        'id' => $km->id,
                        'nama' => $km->nama,
                        'komisariat' => $km->komisariat?->namaSingkat() ?? '-',
                        'jenjang' => $jenjang !== [] ? implode(', ', $jenjang) : 'Kader',
                        'hp' => $km->hp ?: '-',
                    ];
                }
                $meta['mentor_list'] = $mentorList;
            } else {
                $meta['mentor_list'] = [];
            }
        } else {
            $mentorIds = array_values(array_unique(array_filter(array_map('intval', (array) ($meta['mentor_ids'] ?? [])))));
        }

        $pengajuan->update(['data' => $meta]);

        return response()->json([
            'ok' => true,
            'fiksasi_peserta' => $meta['fiksasi_peserta'] ?? null,
            'mentor_ids' => $mentorIds,
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Tahap 4 (Pendukung Rakor 2): fiksasi peserta + File List Mentor (dropdown dari Kader) + 3 dokumen Workspace
     * (Surat pemberitahuan ke Bidang Pembinaan Anggota dihapus).
     */
    public function simpanPendukungRakor2(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if (! in_array($pengajuan->status, [PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2, PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR2], true)) {
            return back()->with('galat', 'Tahap saat ini bukan pengisian data Pendukung Rakor 2.');
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'fiksasi_peserta' => ['required', 'integer', 'min:1', 'max:500'],
            'mentor_ids' => ['nullable', 'array'],
            'mentor_ids.*' => ['integer', 'exists:kader,id'],
            'konsep_lk1' => ['nullable', 'file', "max:{$maxKb}"],
            'surat_permohonan_mot' => ['nullable', 'file', "max:{$maxKb}"],
            'surat_permohonan_screener' => ['nullable', 'file', "max:{$maxKb}"],
        ], [
            'fiksasi_peserta.required' => 'Jumlah peserta LK I yang sudah pasti wajib diisi.',
            'fiksasi_peserta.integer' => 'Jumlah peserta LK I harus berupa angka bulat.',
            'fiksasi_peserta.min' => 'Jumlah peserta LK I minimal 1 orang.',
            'fiksasi_peserta.max' => 'Jumlah peserta LK I maksimal 500 orang.',
        ]);

        $mentorIds = array_values(array_unique(array_filter(array_map('intval', (array) ($val['mentor_ids'] ?? [])))));
        if ($mentorIds === [] && ! empty($pengajuan->data['mentor_ids'])) {
            $mentorIds = array_values(array_unique(array_filter(array_map('intval', (array) $pengajuan->data['mentor_ids']))));
        }

        $slotRakor2 = [
            'konsep_lk1' => 'Konsep Pelaksanaan LK I',
            'surat_permohonan_mot' => 'Surat Permohonan MoT',
            'surat_permohonan_screener' => 'Surat Permohonan Screener',
        ];
        $pengajuan->loadMissing('dokumenTahap');
        $kurang = [];
        foreach ($slotRakor2 as $slot => $label) {
            $sudahAda = $pengajuan->dokumenTahap->first(fn ($d) => $d->jenis === $slot && $d->berkas_id);
            if (! $request->hasFile($slot) && ! $sudahAda) {
                $kurang[] = $label;
            }
        }
        if ($kurang !== []) {
            return back()->withErrors([
                'dokumen' => 'Lengkapi di Workspace terlebih dahulu: '.implode(', ', $kurang).'.',
            ])->withInput();
        }

        $dokumen = [];
        try {
            foreach ($slotRakor2 as $slot => $label) {
                if ($request->hasFile($slot)) {
                    $dokumen[$slot] = $this->berkasService->simpanPdf($request->file($slot), $request->user(), $slot);
                }
            }

            // Susun data & PDF File List Mentor dari kader terpilih (dropdown)
            $mentorList = [];
            if ($mentorIds !== []) {
                $kaderMentors = Kader::with(['komisariat', 'sertifikat'])
                    ->whereIn('id', $mentorIds)
                    ->orderBy('nama')
                    ->get();
                foreach ($kaderMentors as $km) {
                    $jenjang = $km->jenjangUnik();
                    $mentorList[] = [
                        'id' => $km->id,
                        'nama' => $km->nama,
                        'komisariat' => $km->komisariat?->namaSingkat() ?? '-',
                        'jenjang' => $jenjang !== [] ? implode(', ', $jenjang) : 'Kader',
                        'hp' => $km->hp ?: '-',
                    ];
                }
                $dokumen['daftar_mentor'] = $this->generator->buatDaftarMentorLk1($pengajuan, $mentorList, $request->user());
            }
        } catch (\Throwable $e) {
            foreach ($dokumen as $b) {
                $this->berkasService->hapusJikaTidakDipakai($b);
            }
            throw $e;
        }

        $berkasLamaUntukHapus = [];
        DB::transaction(function () use ($pengajuan, $val, $mentorIds, $mentorList, $dokumen, $request, &$berkasLamaUntukHapus) {
            $meta = $pengajuan->data ?? [];
            $meta['fiksasi_peserta'] = (int) $val['fiksasi_peserta'];
            if ($mentorIds !== []) {
                $meta['mentor_ids'] = $mentorIds;
                $meta['mentor_list'] = $mentorList;
            }
            $pengajuan->update([
                'status' => PengajuanLk1::STATUS_TINJAU_PENDUKUNG_RAKOR2,
                'data' => $meta,
            ]);

            foreach ($dokumen as $jenis => $berkas) {
                $lama = $pengajuan->dokumenTahap()->where('jenis', $jenis)->first();
                if ($lama) {
                    if ($lama->berkas) {
                        $berkasLamaUntukHapus[] = $lama->berkas;
                    }
                    $lama->update(['tahap' => 4, 'berkas_id' => $berkas->id]);
                } else {
                    DokumenTahap::create([
                        'pengajuan_id' => $pengajuan->id,
                        'tahap' => 4,
                        'jenis' => $jenis,
                        'berkas_id' => $berkas->id,
                    ]);
                }
            }

            $ketMentor = count($mentorList) > 0 ? ' · Mentor: '.count($mentorList).' orang' : '';
            $this->catatRiwayat($pengajuan, 'Mengirim data Pendukung Rakor 2', 'Fiksasi peserta: '.$val['fiksasi_peserta'].' orang'.$ketMentor, $request->user());
        });

        foreach ($berkasLamaUntukHapus as $bLama) {
            $this->berkasService->hapusJikaTidakDipakai($bLama);
        }

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Data Pendukung Rakor 2 ({$val['fiksasi_peserta']} peserta) dari {$pengajuan->komisariat?->nama} menunggu verifikasi di menu Tugas.",
            '/tugas'
        );

        return redirect()->route('lk1.index')->with('sukses', 'Data Pendukung Rakor 2 berhasil dikirim ke Admin Pembinaan Anggota.');
    }

    /**
     * Tahap 8: Komisariat mengirim Berita Acara Pelaksanaan LK I (baru terbuka setelah seluruh 4 syarat penyelesaian terpenuhi).
     */
    public function simpanLaporan(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if (! in_array($pengajuan->status, [PengajuanLk1::STATUS_BERJALAN, PengajuanLk1::STATUS_REVISI_LAPORAN], true)) {
            return back()->with('galat', 'Berita Acara Pelaksanaan LK I hanya dapat dikirim saat LK I berjalan atau revisi akhir.');
        }

        if (! $pengajuan->semuaSyaratPenyelesaianTerpenuhi()) {
            return back()->with('galat', 'Berita Acara Pelaksanaan LK I baru dapat dikirim setelah seluruh 4 syarat penyelesaian LK I (peserta terverifikasi, kunci nilai MoT, SK Kelulusan, dan sertifikat seluruh peserta lulus) terpenuhi.');
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'catatan_pelaksanaan' => ['nullable', 'string', 'max:5000'],
            'kendala' => ['nullable', 'string', 'max:5000'],
            'saran' => ['nullable', 'string', 'max:5000'],
            'dokumen_laporan' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $berkas = null;
        if ($request->hasFile('dokumen_laporan')) {
            $berkas = $this->berkasService->simpanPdf($request->file('dokumen_laporan'), $request->user(), 'dokumen_laporan');
        } elseif (! $pengajuan->dokumenTahap()->where('jenis', 'laporan_pelaksanaan')->whereNotNull('berkas_id')->exists()) {
            return back()->withErrors([
                'dokumen_laporan' => 'Susun Berita Acara Pelaksanaan LK I terlebih dahulu di Workspace (klik "Tulis di Workspace" → "Simpan & Lampirkan").',
            ])->withInput();
        }

        $bLamaUntukHapus = null;
        DB::transaction(function () use ($pengajuan, $val, $berkas, $request, &$bLamaUntukHapus) {
            $meta = $pengajuan->data ?? [];
            if (! empty($val['catatan_pelaksanaan']) || ! empty($val['kendala']) || ! empty($val['saran'])) {
                $meta['laporan'] = [
                    'catatan_pelaksanaan' => trim((string) ($val['catatan_pelaksanaan'] ?? '')),
                    'kendala' => trim((string) ($val['kendala'] ?? '')),
                    'saran' => trim((string) ($val['saran'] ?? '')),
                ];
            }

            $pengajuan->update([
                'status' => PengajuanLk1::STATUS_TINJAU_LAPORAN,
                'data' => $meta,
            ]);

            if ($berkas) {
                $lama = $pengajuan->dokumenTahap()->where('jenis', 'laporan_pelaksanaan')->first();
                if ($lama) {
                    $bLamaUntukHapus = $lama->berkas;
                    $lama->update(['tahap' => 8, 'berkas_id' => $berkas->id]);
                } else {
                    DokumenTahap::create([
                        'pengajuan_id' => $pengajuan->id,
                        'tahap' => 8,
                        'jenis' => 'laporan_pelaksanaan',
                        'berkas_id' => $berkas->id,
                    ]);
                }
            }

            $this->catatRiwayat($pengajuan, 'Mengirim Berita Acara Pelaksanaan LK I', null, $request->user());
        });

        if ($bLamaUntukHapus) {
            $this->berkasService->hapusJikaTidakDipakai($bLamaUntukHapus);
        }

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Berita Acara Pelaksanaan LK I dari {$pengajuan->komisariat?->nama} menunggu verifikasi akhir di menu Tugas.",
            '/tugas'
        );

        return redirect()->route('lk1.index')->with('sukses', 'Berita Acara Pelaksanaan LK I berhasil dikirim ke Admin Pembinaan Anggota.');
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
     * Keputusan Admin Pembinaan Anggota pada setiap tahap LK I (dari menu Tugas).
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

        // Pengaman Rakor I & II: Admin Pembinaan Anggota bisa menandai Rakor tidak terlaksana
        if ($keputusan === 'tidak_terlaksana') {
            if ($pengajuan->status === PengajuanLk1::STATUS_RAKOR1_DISETUJUI) {
                $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_RAKOR1]);
                $this->catatRiwayat($pengajuan, 'Admin Pembinaan Anggota menandai Rakor I tidak terlaksana', $ket, $request->user());
                $this->notifikasi->kirimKeKomisariat($komId, "Admin Pembinaan Anggota menandai Rakor I tidak terlaksana ({$ket}). Isi jadwal pengganti.", '/pengajuan-lk1');

                return back()->with('sukses', 'Rakor I ditandai tidak terlaksana.');
            }
            if ($pengajuan->status === PengajuanLk1::STATUS_RAKOR2_DISETUJUI) {
                $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_RAKOR2]);
                $this->catatRiwayat($pengajuan, 'Admin Pembinaan Anggota menandai Rakor II tidak terlaksana', $ket, $request->user());
                $this->notifikasi->kirimKeKomisariat($komId, "Admin Pembinaan Anggota menandai Rakor II tidak terlaksana ({$ket}). Isi jadwal pengganti.", '/pengajuan-lk1');

                return back()->with('sukses', 'Rakor II ditandai tidak terlaksana.');
            }
        }

        $pesanSukses = 'Keputusan verifikasi berhasil disimpan.';

        switch ($pengajuan->status) {
            case PengajuanLk1::STATUS_AJUAN:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR1]);
                    $this->catatRiwayat($pengajuan, 'Pengajuan awal LK I disetujui Admin Pembinaan Anggota', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, 'Pengajuan awal LK I disetujui Admin Pembinaan Anggota. Silakan lengkapi dokumen Pendukung Rakor 1.', '/pengajuan-lk1');
                } elseif ($keputusan === 'revisi') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_AJUAN]);
                    $this->catatRiwayat($pengajuan, 'Pengajuan awal perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Pengajuan awal LK I memerlukan perbaikan: {$ket}", '/pengajuan-lk1');
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_DITOLAK]);
                    $this->catatRiwayat($pengajuan, 'Pengajuan LK I ditolak', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Pengajuan LK I ditolak Admin Pembinaan Anggota. Alasan: {$ket}", '/pengajuan-lk1');
                }
                break;

            case PengajuanLk1::STATUS_TINJAU_PENDUKUNG_RAKOR1:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_ISI_RAKOR1]);
                    $this->catatRiwayat($pengajuan, 'Dokumen Pendukung Rakor 1 disetujui Admin Pembinaan Anggota', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, 'Dokumen Pendukung Rakor 1 disetujui Admin Pembinaan Anggota. Silakan isi rencana Rapat Koordinasi 1.', '/pengajuan-lk1');
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR1]);
                    $this->catatRiwayat($pengajuan, 'Dokumen Pendukung Rakor 1 perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Dokumen Pendukung Rakor 1 perlu perbaikan: {$ket}", '/pengajuan-lk1');
                }
                break;

            case PengajuanLk1::STATUS_TINJAU_RAKOR1:
                if ($keputusan === 'setuju') {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_RAKOR1_DISETUJUI]);
                    $r1 = $pengajuan->data['rakor1'] ?? [];
                    $infoRakor = ($r1['tanggal'] ?? '-').' '.($r1['waktu'] ?? '').' di '.($r1['tempat'] ?? '-');
                    $this->catatRiwayat($pengajuan, 'Rencana Rakor I disetujui Admin Pembinaan Anggota', $infoRakor, $request->user());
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
                    $this->catatRiwayat($pengajuan, 'Data pendukung Rakor II disetujui Admin Pembinaan Anggota', $ket, $request->user());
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
                    $this->catatRiwayat($pengajuan, 'Rencana Rakor II disetujui Admin Pembinaan Anggota', $infoRakor, $request->user());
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
                    $this->notifikasi->kirimKeKomisariat($komId, 'Hasil Rakor II disetujui Admin Pembinaan Anggota. Menunggu penerbitan SK MoT & SK Screener dari Admin BPL.', '/pengajuan-lk1');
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
                    $this->notifikasi->kirimKeKomisariat($komId, 'Selamat! Laporan Pelaksanaan LK I disetujui Admin Pembinaan Anggota. Seluruh dokumen tersimpan di Arsip Dokumen.', '/pengajuan-lk1?tab=arsip');
                    $pesanSukses = 'Laporan LK I disetujui. Berita Acara PDF + Lampiran I–III telah diterbitkan ke Arsip Dokumen dan akses sementara MoT ditutup.';
                } else {
                    $pengajuan->update(['status' => PengajuanLk1::STATUS_REVISI_LAPORAN]);
                    $this->catatRiwayat($pengajuan, 'Laporan Pelaksanaan LK I perlu perbaikan', $ket, $request->user());
                    $this->notifikasi->kirimKeKomisariat($komId, "Laporan Pelaksanaan LK I perlu perbaikan: {$ket}", '/pengajuan-lk1');
                }
                break;

            default:
                return back()->with('galat', 'Status pengajuan ini tidak menunggu tinjauan Admin Pembinaan Anggota.');
        }

        $this->audit->catat($request, "Verifikasi LK I ({$keputusan})", "{$namaKom} — status baru: {$pengajuan->status}");

        return redirect()->route('tugas.index')->with('sukses', $pesanSukses);
    }

    /**
     * Siapkan draf SK MoT & SK Screener dari susunan tim terpilih, lalu buka langsung di Workspace format SK
     * agar data lampiran susunan tim otomatis terhubung ke naskah SK.
     */
    public function siapkanSkWorkspace(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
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
            'buka_sk' => ['nullable', Rule::in(['mot', 'screener'])],
        ], [
            'koordinator_id.required' => 'Pilih 1 Koordinator MoT.',
            'screener_ids.required' => 'Pilih minimal 1 instruktur Screener.',
        ]);

        $koordinator = Kader::with('akun')->where('is_instruktur', true)->where('instruktur_aktif', true)->find($val['koordinator_id']);
        if (! $koordinator) {
            return back()->withInput()->withErrors(['koordinator_id' => 'Koordinator MoT harus dipilih dari instruktur BPL yang berstatus aktif.']);
        }

        $rawAnggotaIds = array_values(array_unique(array_map('intval', $val['anggota_ids'] ?? [])));
        if (in_array((int) $koordinator->id, $rawAnggotaIds, true)) {
            return back()->withInput()->withErrors(['anggota_ids' => 'Koordinator MoT tidak boleh dipilih kembali sebagai Anggota MoT.']);
        }
        $anggotaKader = Kader::with('akun')->whereIn('id', $rawAnggotaIds)->where('is_instruktur', true)->where('instruktur_aktif', true)->get();
        if (count($rawAnggotaIds) > 0 && $anggotaKader->count() !== count($rawAnggotaIds)) {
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

        $skMot = SkLk1::updateOrCreate(
            ['pengajuan_id' => $pengajuan->id, 'jenis' => 'mot'],
            ['nomor' => trim($val['nomor_sk_mot']), 'anggota' => $motData]
        );
        $skScr = SkLk1::updateOrCreate(
            ['pengajuan_id' => $pengajuan->id, 'jenis' => 'screener'],
            ['nomor' => trim($val['nomor_sk_screener']), 'anggota' => $scrData]
        );

        // Sinkronkan lampiran susunan tim terbaru ke WorkspaceDokumen (format SK MoT & SK Screener)
        $wsService = app(\App\Services\WorkspaceService::class);
        foreach ([['sk' => $skMot, 'jenis' => WorkspaceDokumen::JENIS_SK_MOT, 'tipe' => 'mot', 'data' => $motData], ['sk' => $skScr, 'jenis' => WorkspaceDokumen::JENIS_SK_SCREENER, 'tipe' => 'screener', 'data' => $scrData]] as $cfg) {
            $kontenBaru = $wsService->susunKontenSkBaru($pengajuan, $cfg['tipe'], $cfg['sk']->nomor, $cfg['data']);
            $kontenBaru = $wsService->pastikanHtmlTerisi($cfg['jenis'], $kontenBaru, true, WorkspaceDokumen::UNIT_BPL);
            WorkspaceDokumen::updateOrCreate(
                [
                    'jenis' => $cfg['jenis'],
                    'sumber_tipe' => WorkspaceDokumen::SUMBER_SK_LK1,
                    'sumber_id' => $cfg['sk']->id,
                ],
                [
                    'unit' => WorkspaceDokumen::UNIT_BPL,
                    'judul' => $cfg['sk']->labelJenis().' — '.($pengajuan->komisariat?->namaSingkat() ?? $cfg['sk']->nomor),
                    'nomor_surat' => $cfg['sk']->nomor,
                    'tanggal_surat' => now()->toDateString(),
                    'status_surat' => WorkspaceDokumen::STATUS_BERNOMOR,
                    'konten' => $kontenBaru,
                    'updated_by' => $request->user()->id,
                    'created_by' => $request->user()->id,
                ]
            );
        }

        // Hasilkan PDF & DOCX awal agar sudah tersedia pratinjau langsung
        $fileMot = $this->generator->buatSkLk1($pengajuan, 'mot', $skMot->nomor, $motData, $request->user(), $skMot->id);
        $fileScr = $this->generator->buatSkLk1($pengajuan, 'screener', $skScr->nomor, $scrData, $request->user(), $skScr->id);
        $skMot->update(['pdf_berkas_id' => $fileMot['pdf']->id, 'docx_berkas_id' => $fileMot['docx']->id]);
        $skScr->update(['pdf_berkas_id' => $fileScr['pdf']->id, 'docx_berkas_id' => $fileScr['docx']->id]);

        $targetBuka = (string) ($val['buka_sk'] ?? 'mot');
        $skTarget = $targetBuka === 'screener' ? $skScr : $skMot;
        $jenisTarget = $targetBuka === 'screener' ? WorkspaceDokumen::JENIS_SK_SCREENER : WorkspaceDokumen::JENIS_SK_MOT;

        return redirect()->route('workspace.editor', [
            'jenis' => $jenisTarget,
            'sumber' => WorkspaceDokumen::SUMBER_SK_LK1,
            'id' => $skTarget->id,
            'kembali' => route('tugas.index', [], false).'#penerbitan-sk',
        ]);
    }

    /**
     * C4d: Admin BPL menerbitkan & mengesahkan SK MoT & SK Screener (PDF + Word .docx dari Workspace)
     * sekaligus mencatat Riwayat Pengelolaan terverifikasi bagi seluruh instruktur yang ditugaskan.
     */
    public function terbitkanSk(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        if ($pengajuan->status !== PengajuanLk1::STATUS_MENUNGGU_SK) {
            return back()->with('galat', 'Pengajuan ini tidak berada pada tahap penerbitan SK.');
        }

        $skMotLama = $pengajuan->sk()->where('jenis', 'mot')->first();
        $skScrLama = $pengajuan->sk()->where('jenis', 'screener')->first();

        // Jika BPL mengesahkan langsung dari draf Workspace yang sudah disusun sebelumnya (tanpa mengirim ulang semua input)
        if ($request->boolean('dari_workspace') && $skMotLama && $skScrLama) {
            $val = [
                'nomor_sk_mot' => $skMotLama->nomor,
                'nomor_sk_screener' => $skScrLama->nomor,
                'koordinator_id' => (int) ($skMotLama->anggota['koordinator_id'] ?? 0),
                'anggota_ids' => (array) ($skMotLama->anggota['anggota_ids'] ?? []),
                'screener_ids' => (array) ($skScrLama->anggota['screener_ids'] ?? []),
            ];
        } else {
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
        }

        $koordinator = Kader::with('akun')->where('is_instruktur', true)->where('instruktur_aktif', true)->find($val['koordinator_id']);
        if (! $koordinator) {
            return back()->withInput()->withErrors(['koordinator_id' => 'Koordinator MoT harus dipilih dari instruktur BPL yang berstatus aktif.']);
        }

        $rawAnggotaIds = array_values(array_unique(array_map('intval', $val['anggota_ids'] ?? [])));
        if (in_array((int) $koordinator->id, $rawAnggotaIds, true)) {
            return back()->withInput()->withErrors(['anggota_ids' => 'Koordinator MoT tidak boleh dipilih kembali sebagai Anggota MoT.']);
        }
        $anggotaIds = $rawAnggotaIds;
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

        $fileMot = $this->generator->buatSkLk1($pengajuan, 'mot', trim((string) $val['nomor_sk_mot']), $motData, $request->user(), $skMotLama?->id);
        $fileScr = $this->generator->buatSkLk1($pengajuan, 'screener', trim((string) $val['nomor_sk_screener']), $scrData, $request->user(), $skScrLama?->id);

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

        // Notifikasi ke Komisariat, Admin Pembinaan Anggota (tembusan), dan seluruh tim Instruktur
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
     * Simpan perubahan papan Kanban Indikator Kesiapan LK I (ubah status ceklis, catatan, tambah/hapus item kustom).
     */
    public function simpanChecklistKesiapan(Request $request, PengajuanLk1 $pengajuan): JsonResponse|RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);
        if (! $pengajuan->tampilkanKanbanKesiapan()) {
            $pesan = 'Papan kesiapan hanya dapat diperbarui mulai Tahap 1 hingga Tahap Pelaksanaan LK I.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $pesan], 422);
            }

            return back()->with('galat', $pesan);
        }

        $aksi = (string) $request->input('aksi', 'ubah_status');
        $divisiValid = array_keys(PengajuanLk1::daftarDivisiKesiapan());
        $data = is_array($pengajuan->data) ? $pengajuan->data : [];
        $tersimpan = is_array($data['checklist_kesiapan'] ?? null) ? $data['checklist_kesiapan'] : [];
        $kustomList = is_array($data['checklist_kesiapan_kustom'] ?? null) ? $data['checklist_kesiapan_kustom'] : [];

        if ($aksi === 'tambah_kustom') {
            $val = $request->validate([
                'divisi' => ['required', Rule::in($divisiValid)],
                'judul' => ['required', 'string', 'max:180'],
                'catatan' => ['nullable', 'string', 'max:300'],
            ], [
                'judul.required' => 'Tuliskan nama item kesiapan terlebih dahulu.',
            ]);

            $kustomList[] = [
                'id' => 'kustom_'.now()->format('YmdHis').'_'.substr(bin2hex(random_bytes(3)), 0, 6),
                'divisi' => (string) $val['divisi'],
                'judul' => trim((string) $val['judul']),
                'status' => 'belum',
                'catatan' => trim((string) ($val['catatan'] ?? '')),
                'updated_at' => now()->format('d/m/Y H:i').' WIB',
            ];
            $data['checklist_kesiapan_kustom'] = array_values($kustomList);
        } elseif ($aksi === 'hapus_kustom') {
            $itemId = trim((string) $request->input('item_id', ''));
            $data['checklist_kesiapan_kustom'] = array_values(array_filter(
                $kustomList,
                static fn ($r): bool => is_array($r) && (string) ($r['id'] ?? '') !== $itemId
            ));
        } else {
            $val = $request->validate([
                'item_id' => ['required', 'string', 'max:80'],
                'status' => ['required', Rule::in(['belum', 'proses', 'selesai'])],
                'catatan' => ['nullable', 'string', 'max:300'],
            ]);

            $itemId = trim((string) $val['item_id']);
            $status = (string) $val['status'];
            $catatanInput = $request->has('catatan') ? trim((string) ($val['catatan'] ?? '')) : null;
            $waktu = now()->format('d/m/Y H:i').' WIB';

            $ketemuKustom = false;
            foreach ($kustomList as &$row) {
                if (is_array($row) && (string) ($row['id'] ?? '') === $itemId) {
                    $row['status'] = $status;
                    if ($catatanInput !== null) {
                        $row['catatan'] = $catatanInput;
                    }
                    $row['updated_at'] = $waktu;
                    $ketemuKustom = true;
                    break;
                }
            }
            unset($row);

            if ($ketemuKustom) {
                $data['checklist_kesiapan_kustom'] = array_values($kustomList);
            } else {
                $bakuIds = array_column(PengajuanLk1::definisiChecklistKesiapan(), 'id');
                if (! in_array($itemId, $bakuIds, true)) {
                    if ($request->expectsJson()) {
                        return response()->json(['ok' => false, 'message' => 'Indikator kesiapan tidak ditemukan.'], 404);
                    }

                    return back()->with('galat', 'Indikator kesiapan tidak ditemukan.');
                }

                $prev = is_array($tersimpan[$itemId] ?? null) ? $tersimpan[$itemId] : [];
                $tersimpan[$itemId] = [
                    'status' => $status,
                    'catatan' => $catatanInput !== null ? $catatanInput : (string) ($prev['catatan'] ?? ''),
                    'updated_at' => $waktu,
                ];
                $data['checklist_kesiapan'] = $tersimpan;
            }
        }

        $pengajuan->forceFill(['data' => $data])->save();
        $pengajuan->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'items' => $pengajuan->checklistKesiapan(),
                'ringkasan' => $pengajuan->ringkasanKesiapan(),
            ]);
        }

        return back()->with('sukses', 'Progres indikator kesiapan LK I berhasil diperbarui.');
    }

    /**
     * Perbarui detail TOR / sub-bahasan / pemateri / jadwal untuk satu materi Konsep Pelaksanaan LK I.
     */
    public function simpanMateriKonsep(Request $request, PengajuanLk1 $pengajuan): JsonResponse|RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);

        $val = $request->validate([
            'materi_key' => ['required', 'string', 'max:120'],
            'kategori' => ['nullable', Rule::in([KonsepLk1MateriService::KATEGORI_WAJIB, KonsepLk1MateriService::KATEGORI_MUATAN_LOKAL])],
            'sub_bahasan' => ['nullable', 'string', 'max:2500'],
            'tujuan' => ['nullable', 'string', 'max:1200'],
            'alokasi_waktu' => ['nullable', 'string', 'max:120'],
            'hari_tanggal' => ['nullable', 'string', 'max:120'],
            'nama_pemateri' => ['nullable', 'string', 'max:160'],
        ]);

        $materiService = app(KonsepLk1MateriService::class);
        $updated = $materiService->perbaruiDetailMateri($pengajuan, (string) $val['materi_key'], $val);

        if (! $updated) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Materi tidak ditemukan dalam Konsep Pelaksanaan LK I.'], 404);
            }

            return back()->with('galat', 'Materi tidak ditemukan dalam Konsep Pelaksanaan LK I.');
        }

        $this->audit->catat($request, 'Memperbarui TOR materi Konsep Pelaksanaan LK I', (string) ($updated['judul'] ?? ''));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'materi' => $updated,
                'daftar' => $materiService->daftarMateriUntukPengajuan($pengajuan->fresh()),
            ]);
        }

        return back()->with('sukses', 'Detail TOR & pokok bahasan materi "'.$updated['judul'].'" berhasil disimpan.');
    }

    /**
     * Buat atau buka Surat Undangan Pemateri di Workspace dengan Lampiran TOR otomatis dari Konsep Pelaksanaan LK I.
     * Surat ini diunduh PDF/Word dan dikirim secara pribadi oleh panitia/user kepada pemateri masing-masing.
     */
    public function buatUndanganPemateri(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $this->pastikanMilikKomisariat($request, $pengajuan);

        /** @var User $user */
        $user = $request->user();

        $val = $request->validate([
            'materi_key' => ['required', 'string', 'max:120'],
            'sinkron_ulang' => ['nullable', 'boolean'],
            'nama_pemateri' => ['nullable', 'string', 'max:160'],
            'hari_tanggal' => ['nullable', 'string', 'max:120'],
            'alokasi_waktu' => ['nullable', 'string', 'max:120'],
            'sub_bahasan' => ['nullable', 'string', 'max:2500'],
            'tujuan' => ['nullable', 'string', 'max:1200'],
        ]);

        $materiService = app(KonsepLk1MateriService::class);
        $materiKey = (string) $val['materi_key'];

        // Bila user turut mengisi pembaruan detail inline saat menekan Buat Undangan, simpan dulu ke materi konsep
        $adaUpdateInline = collect(['nama_pemateri', 'hari_tanggal', 'alokasi_waktu', 'sub_bahasan', 'tujuan'])
            ->contains(fn (string $k): bool => $request->has($k));
        if ($adaUpdateInline) {
            $materiService->perbaruiDetailMateri($pengajuan, $materiKey, $val);
            $pengajuan->refresh();
        }

        $materi = $materiService->cariMateri($pengajuan, $materiKey);
        if (! $materi) {
            return back()->with('galat', 'Materi belum ditemukan. Pastikan Anda sudah menyimpan dokumen Konsep Pelaksanaan LK I terlebih dahulu.');
        }

        $komId = (int) $pengajuan->komisariat_id;
        $wsService = app(WorkspaceService::class);
        $rtService = app(WorkspaceRuangTulisService::class);

        // Cek apakah dokumen Surat Undangan Pemateri untuk pengajuan + materi ini sudah pernah dibuat
        $existingDoc = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_UNDANGAN)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->where('unit', WorkspaceDokumen::UNIT_KOMISARIAT)
            ->where('created_by', $user->id)
            ->orderByDesc('updated_at')
            ->get()
            ->first(static function (WorkspaceDokumen $d) use ($pengajuan, $materiKey): bool {
                $st = is_array($d->konten['sumber_terhubung'] ?? null) ? $d->konten['sumber_terhubung'] : [];

                return ($st['tipe'] ?? '') === 'materi_konsep_lk1'
                    && (int) ($st['pengajuan_id'] ?? 0) === (int) $pengajuan->id
                    && (string) ($st['materi_key'] ?? '') === $materiKey;
            });

        $paket = $materiService->bangunPaketUndanganPemateri($pengajuan, $materi);

        if ($existingDoc) {
            if ($request->boolean('sinkron_ulang') || $adaUpdateInline) {
                $kontenLama = is_array($existingDoc->konten) ? $existingDoc->konten : [];
                $kontenLama['lampiran_text'] = $paket['lampiran_text'];
                $kontenLama['isi_lampiran_teks'] = $paket['lampiran_text'];
                $kontenLama['baris_lampiran'] = $paket['baris_lampiran'];
                $kontenLama['lampiran_ket'] = $paket['baris_lampiran'];
                if ($adaUpdateInline && ! empty($val['nama_pemateri'])) {
                    $kontenLama['kepada'] = $paket['kepada'];
                }
                $kontenLama = $wsService->pastikanHtmlTerisi(WorkspaceDokumen::JENIS_UNDANGAN, $kontenLama, true, WorkspaceDokumen::UNIT_KOMISARIAT, $komId);
                $existingDoc->update([
                    'konten' => $kontenLama,
                    'updated_by' => $user->id,
                ]);
            }

            return redirect()->route('workspace.editor', [
                'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
                'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
                'id' => $existingDoc->sumber_id,
                'kembali' => route('lk1.index', [], false),
            ]);
        }

        $penomoran = $rtService->konfigurasiPenomoran(WorkspaceDokumen::UNIT_KOMISARIAT, $komId);
        $hfUnit = $wsService->headerFooter(WorkspaceDokumen::UNIT_KOMISARIAT, $komId);
        $pedoman = $rtService->pedomanUntukJenis(WorkspaceDokumen::JENIS_UNDANGAN);
        $tgl = now();
        $hij = $rtService->tanggalHijriah($tgl, (int) ($penomoran['koreksi_hijriah'] ?? 0));

        $konten = $wsService->kontenBawaan(WorkspaceDokumen::JENIS_UNDANGAN);
        $konten['unit'] = WorkspaceDokumen::UNIT_KOMISARIAT;
        $konten['tempat_tetap'] = (string) ($hfUnit['kota'] ?? $hfUnit['tempat_default'] ?? 'Kabupaten Bekasi');
        $konten['tanggal_iso'] = $tgl->format('Y-m-d');
        $konten['tanggal_hijriah'] = $hij['teks'];
        $konten['tanggal_masehi'] = $tgl->translatedFormat('d F Y').' M';
        $konten['nomor'] = '';
        $konten['perihal'] = $paket['perihal'];
        $konten['kepada'] = $paket['kepada'];
        $konten['baris_lampiran'] = $paket['baris_lampiran'];
        $konten['lampiran_ket'] = $paket['baris_lampiran'];
        $konten['body_text'] = $paket['body_text'];
        $konten['isi_teks'] = $paket['body_text'];
        $konten['lampiran_text'] = $paket['lampiran_text'];
        $konten['isi_lampiran_teks'] = $paket['lampiran_text'];
        $konten['lampiran_fill'] = [];
        $konten['sumber_terhubung'] = [
            'tipe' => 'materi_konsep_lk1',
            'pengajuan_id' => (int) $pengajuan->id,
            'materi_key' => $materiKey,
            'judul' => (string) ($materi['judul'] ?? ''),
            'kategori' => (string) ($materi['kategori'] ?? KonsepLk1MateriService::KATEGORI_WAJIB),
        ];
        $konten['layout'] = array_merge(
            $rtService->pedomanKeLayout($pedoman),
            ['kop_tipe' => WorkspaceDokumen::UNIT_KOMISARIAT, 'gutter' => 0.0, 'gutter_pos' => 'left', 'margin_unit' => 'mm']
        );
        $konten = $wsService->pastikanHtmlTerisi(WorkspaceDokumen::JENIS_UNDANGAN, $konten, true, WorkspaceDokumen::UNIT_KOMISARIAT, $komId);

        $nextId = ((int) WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_UNDANGAN)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->max('sumber_id')) + 1;

        WorkspaceDokumen::create([
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'unit' => WorkspaceDokumen::UNIT_KOMISARIAT,
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $nextId,
            'judul' => mb_substr($paket['judul_dok'], 0, 220),
            'nomor_surat' => null,
            'tanggal_surat' => $tgl->toDateString(),
            'status_surat' => WorkspaceDokumen::STATUS_DRAF,
            'konten' => $konten,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $this->audit->catat($request, 'Membuat Surat Undangan Pemateri LK I di Workspace', (string) ($materi['judul'] ?? ''));

        return redirect()->route('workspace.editor', [
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $nextId,
            'kembali' => route('lk1.index', [], false),
        ]);
    }

    /**
     * Unduh paket ZIP lengkap seluruh dokumen LK I (Admin Pembinaan Anggota & Super Admin).
     */
    public function unduhZip(Request $request, PengajuanLk1 $pengajuan): BinaryFileResponse
    {
        if ($pengajuan->status === PengajuanLk1::STATUS_DRAF) {
            abort(404, 'Draf pengajuan LK I belum dikirim.');
        }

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
