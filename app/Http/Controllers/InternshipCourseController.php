<?php

namespace App\Http\Controllers;

use App\Models\IcBab;
use App\Models\IcIndikator;
use App\Models\IcPendaftaran;
use App\Models\IcPenilaian;
use App\Models\Kader;
use App\Models\Materi;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\InternshipCourseService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Fitur Internship Course (Persiapan Senior Course):
 * - Admin BPL: aktif/nonaktifkan fitur, atur instruktur BTQ & Pedoman Perkaderan,
 *   pilih materi Sindikat Pilihan, kelola indikator per kategori, dan pantau progres peserta.
 * - Kader (khusus lulus LK II / LK III saat fitur aktif): mendaftar dengan menarik 3 instruktur
 *   (BTQ, Pedoman Perkaderan, dan Sindikat Pilihan otomatis sesuai spesialisasi instruktur),
 *   lalu memantau progres per kategori/indikator ala modul Cisco.
 * - Instruktur terpilih: menerima notifikasi, menilai setiap indikator (Belum / Proses / Lulus + catatan),
 *   serta menetapkan status akhir & catatan bidang.
 */
class InternshipCourseController extends Controller
{
    public function __construct(
        private InternshipCourseService $icService,
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    // =========================================================================
    // 1. DASHBOARD ADMIN BPL (KONFIGURASI, INDIKATOR, MONITORING PESERTA)
    // =========================================================================

    /**
     * Susun parameter query navigasi bertingkat Tab Indikator BPL (selalu sertakan materi_id untuk Sindikat).
     *
     * @return array<string, mixed>
     */
    private function paramsIndikator(
        string $bidang,
        ?int $materiId = null,
        ?int $babId = null,
        ?int $indikatorId = null,
        ?string $tahap = null,
    ): array {
        $params = [
            'tab' => 'indikator',
            'bidang' => $bidang,
        ];

        if ($bidang === IcIndikator::BIDANG_SINDIKAT && $materiId) {
            $params['materi_id'] = $materiId;
        }
        if ($babId) {
            $params['bab_id'] = $babId;
        }
        if ($indikatorId) {
            $params['indikator_id'] = $indikatorId;
        }
        if ($tahap) {
            $params['tahap'] = $tahap;
        }

        return $params;
    }

    public function indexBpl(Request $request): View|RedirectResponse
    {
        $this->icService->pastikanIndikatorBawaan();

        $tab = in_array($request->query('tab'), ['pengaturan', 'indikator', 'peserta'], true)
            ? (string) $request->query('tab')
            : 'pengaturan';
        $bidangAktif = in_array($request->query('bidang'), IcIndikator::SEMUA_BIDANG, true)
            ? (string) $request->query('bidang')
            : IcIndikator::BIDANG_BTQ;

        $pengaturan = $this->icService->pengaturan();
        $instrukturAktif = Kader::with(['komisariat', 'spesialisasi'])
            ->where('is_instruktur', true)
            ->where('instruktur_aktif', true)
            ->orderBy('nama')
            ->get();

        $semuaMateri = Materi::with(['instruktur' => fn ($q) => $q->where('is_instruktur', true)->where('instruktur_aktif', true)->orderBy('nama')])
            ->where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->get();

        // Daftar materi untuk Tab Sindikat Pilihan / 5 Materi Wajib (tahap 1 khusus Sindikat)
        $materiSindikatList = $this->icService->materiSindikatAktif();

        $babSindikatPerMateri = IcBab::with('indikator')
            ->where('bidang', IcIndikator::BIDANG_SINDIKAT)
            ->whereNotNull('materi_id')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('materi_id');

        $ringkasanMateriSindikat = [];
        foreach ($materiSindikatList as $m) {
            $babs = $babSindikatPerMateri->get($m->id, collect());
            $semuaInd = $babs->flatMap(fn (IcBab $b) => $b->indikator);
            $ringkasanMateriSindikat[$m->id] = [
                'bab' => $babs->count(),
                'pokok' => $semuaInd->count(),
                'lengkap' => $semuaInd->filter(fn (IcIndikator $i) => $i->sudahLengkap())->count(),
            ];
        }

        // Hitung jumlah Bab per bidang (BTQ & Pedoman) serta jumlah Materi (Sindikat)
        $jumlahBabPerBidang = IcBab::query()
            ->whereNull('materi_id')
            ->selectRaw('bidang, COUNT(*) as total')
            ->groupBy('bidang')
            ->pluck('total', 'bidang')
            ->all();
        $jumlahMateriSindikat = $materiSindikatList->count();

        $materiAktif = null;
        if ($bidangAktif === IcIndikator::BIDANG_SINDIKAT) {
            $materiIdReq = (int) $request->query('materi_id', 0);
            if ($materiIdReq > 0) {
                $materiAktif = $materiSindikatList->firstWhere('id', $materiIdReq)
                    ?? Materi::with(['instruktur' => fn ($q) => $q->where('is_instruktur', true)->where('instruktur_aktif', true)->orderBy('nama')])->find($materiIdReq);
            }

            $babList = $materiAktif
                ? IcBab::with(['indikator.materi'])
                    ->where('bidang', IcIndikator::BIDANG_SINDIKAT)
                    ->where('materi_id', $materiAktif->id)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get()
                : collect();
        } else {
            $babList = IcBab::with(['indikator.materi'])
                ->where('bidang', $bidangAktif)
                ->whereNull('materi_id')
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();
        }

        $babIdReq = (int) $request->query('bab_id', 0);
        $babAktif = $babIdReq > 0 ? $babList->firstWhere('id', $babIdReq) : null;

        $indikatorIdReq = (int) $request->query('indikator_id', 0);
        $indikatorAktif = ($babAktif && $indikatorIdReq > 0)
            ? $babAktif->indikator->firstWhere('id', $indikatorIdReq)
            : null;

        // Tentukan tahap bertingkat:
        // - BTQ & Pedoman: bab -> pokok -> rincian -> metode (4 tahap)
        // - Sindikat Pilihan: materi -> bab -> pokok -> rincian -> metode (5 tahap)
        if ($bidangAktif === IcIndikator::BIDANG_SINDIKAT && ! $materiAktif) {
            $tahapAktif = 'materi';
        } elseif (! $babAktif) {
            $tahapAktif = 'bab';
        } elseif (! $indikatorAktif) {
            $tahapAktif = 'pokok';
        } else {
            $reqTahap = (string) $request->query('tahap', 'rincian');
            if ($reqTahap === 'metode') {
                if (trim((string) $indikatorAktif->rincian) === '') {
                    return redirect()->route('ic.bpl.index', $this->paramsIndikator(
                        $bidangAktif,
                        $materiAktif?->id,
                        $babAktif->id,
                        $indikatorAktif->id,
                        'rincian'
                    ))->with('galat', 'Lengkapi Rincian & Indikator Capaian terlebih dahulu sebelum mengisi Metode Uji.');
                }
                $tahapAktif = 'metode';
            } else {
                $tahapAktif = 'rincian';
            }
        }

        $pendaftaranList = IcPendaftaran::with([
            'kader.komisariat',
            'btqInstruktur',
            'pedomanInstruktur',
            'sindikatMateri',
            'sindikatInstruktur',
            'penilaian',
        ])->orderByDesc('created_at')->get();

        $progresMap = [];
        foreach ($pendaftaranList as $pd) {
            $progresMap[$pd->id] = $this->icService->hitungProgresKeseluruhan($pd);
        }

        $ringkasan = [
            'peserta' => $pendaftaranList->count(),
            'lulus' => $pendaftaranList->where('status_keseluruhan', IcPendaftaran::STATUS_LULUS)->count(),
            'proses' => $pendaftaranList->where('status_keseluruhan', IcPendaftaran::STATUS_PROSES)->count(),
            'bab' => IcBab::where('aktif', true)->count(),
            'indikator' => IcIndikator::where('aktif', true)->count(),
        ];

        return view('ic.bpl', compact(
            'tab',
            'bidangAktif',
            'pengaturan',
            'instrukturAktif',
            'semuaMateri',
            'materiSindikatList',
            'ringkasanMateriSindikat',
            'jumlahBabPerBidang',
            'jumlahMateriSindikat',
            'materiAktif',
            'babList',
            'babAktif',
            'indikatorAktif',
            'tahapAktif',
            'pendaftaranList',
            'progresMap',
            'ringkasan'
        ));
    }

    public function simpanPengaturan(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'aktif' => ['nullable', 'boolean'],
            'instruktur_btq_ids' => ['nullable', 'array'],
            'instruktur_btq_ids.*' => ['integer', 'exists:kader,id'],
            'instruktur_pedoman_ids' => ['nullable', 'array'],
            'instruktur_pedoman_ids.*' => ['integer', 'exists:kader,id'],
            'materi_sindikat_ids' => ['nullable', 'array'],
            'materi_sindikat_ids.*' => ['integer', 'exists:materi,id'],
            'catatan' => ['nullable', 'string', 'max:400'],
        ]);

        // Pastikan hanya instruktur BPL aktif yang tersimpan
        $validInsIds = Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $btqIds = array_values(array_intersect($validInsIds, array_map('intval', $val['instruktur_btq_ids'] ?? [])));
        $pedomanIds = array_values(array_intersect($validInsIds, array_map('intval', $val['instruktur_pedoman_ids'] ?? [])));
        $materiIds = array_values(array_unique(array_map('intval', $val['materi_sindikat_ids'] ?? [])));

        $aktif = (bool) $request->boolean('aktif');

        Pengaturan::updateOrCreate(
            ['kunci' => InternshipCourseService::KUNCI_PENGATURAN],
            [
                'nilai' => [
                    'aktif' => $aktif,
                    'instruktur_btq_ids' => $btqIds,
                    'instruktur_pedoman_ids' => $pedomanIds,
                    'materi_sindikat_ids' => $materiIds,
                    'catatan' => trim((string) ($val['catatan'] ?? '')),
                ],
                'updated_by' => $request->user()->id,
            ]
        );

        $this->audit->catat(
            $request,
            'Memperbarui pengaturan Internship Course',
            'Status: '.($aktif ? 'Aktif' : 'Nonaktif').' | BTQ: '.count($btqIds).' ins, Pedoman: '.count($pedomanIds).' ins, Sindikat: '.count($materiIds).' materi'
        );

        return redirect()->route('ic.bpl.index', ['tab' => 'pengaturan'])
            ->with('sukses', 'Konfigurasi Internship Course berhasil disimpan (Status: '.($aktif ? 'Aktif' : 'Nonaktif').').');
    }

    public function toggleAktif(Request $request): RedirectResponse
    {
        $cfg = $this->icService->pengaturan();
        $aktifBaru = ! $cfg['aktif'];

        Pengaturan::updateOrCreate(
            ['kunci' => InternshipCourseService::KUNCI_PENGATURAN],
            [
                'nilai' => [
                    'aktif' => $aktifBaru,
                    'instruktur_btq_ids' => $cfg['instruktur_btq_ids'],
                    'instruktur_pedoman_ids' => $cfg['instruktur_pedoman_ids'],
                    'materi_sindikat_ids' => $cfg['materi_sindikat_ids'],
                    'catatan' => $cfg['catatan'],
                ],
                'updated_by' => $request->user()->id,
            ]
        );

        $this->audit->catat(
            $request,
            $aktifBaru ? 'Mengaktifkan fitur Internship Course' : 'Menonaktifkan fitur Internship Course',
            'Status: '.($aktifBaru ? 'Aktif' : 'Nonaktif')
        );

        $pesan = $aktifBaru
            ? 'Fitur Internship Course berhasil DIAKTIFKAN untuk kader lulus LK II & LK III.'
            : 'Fitur Internship Course berhasil DINONAKTIFKAN. Menu disembunyikan bagi kader yang belum mendaftar (peserta yang sudah terdaftar tetap dapat memantau progresnya).';

        return back()->with('sukses', $pesan);
    }

    // --- KELOLA BAB (AUTO-SHIFT URUTAN) ---

    public function storeBab(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'bidang' => ['required', Rule::in(IcIndikator::SEMUA_BIDANG)],
            'materi_id' => [
                Rule::requiredIf(fn () => $request->input('bidang') === IcIndikator::BIDANG_SINDIKAT),
                'nullable',
                'integer',
                'exists:materi,id',
            ],
            'nama' => ['required', 'string', 'max:180'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'aksi' => ['nullable', Rule::in(['simpan', 'lanjut'])],
        ], [
            'nama.required' => 'Nama Bab wajib diisi.',
            'materi_id.required' => 'Pilih materi Sindikat Pilihan terlebih dahulu sebelum membuat Bab.',
        ]);

        $materiId = $val['bidang'] === IcIndikator::BIDANG_SINDIKAT ? (int) $val['materi_id'] : null;
        $jumlahSekarang = IcBab::where('bidang', $val['bidang'])
            ->when($materiId !== null, fn ($q) => $q->where('materi_id', $materiId), fn ($q) => $q->whereNull('materi_id'))
            ->count();
        $posisiTarget = (int) ($val['urutan'] ?? ($jumlahSekarang + 1));

        $bab = DB::transaction(function () use ($val, $materiId, $posisiTarget) {
            $bab = IcBab::create([
                'bidang' => $val['bidang'],
                'materi_id' => $materiId,
                'nama' => trim($val['nama']),
                'urutan' => $posisiTarget,
                'aktif' => true,
            ]);

            $this->icService->aturUlangUrutanBab($bab->bidang, $bab->materi_id, $bab->id, $posisiTarget);

            return $bab->fresh();
        });

        $this->audit->catat($request, 'Menambah Bab Internship Course', IcIndikator::labelBidang($bab->bidang)." — {$bab->nama}");

        if (($val['aksi'] ?? 'simpan') === 'lanjut') {
            return redirect()->route('ic.bpl.index', $this->paramsIndikator($bab->bidang, $bab->materi_id, $bab->id))
                ->with('sukses', "Bab \"{$bab->nama}\" berhasil dibuat pada urutan #{$bab->urutan}. Silakan isi Judul / Pokok Bahasan.");
        }

        return redirect()->route('ic.bpl.index', $this->paramsIndikator($bab->bidang, $bab->materi_id))
            ->with('sukses', "Bab \"{$bab->nama}\" berhasil ditambahkan pada urutan #{$bab->urutan}. Klik Detail pada Bab untuk mengisi Judul / Pokok Bahasan.");
    }

    public function updateBab(Request $request, IcBab $bab): RedirectResponse
    {
        $val = $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'nama.required' => 'Nama Bab wajib diisi.',
        ]);

        $namaBaru = trim($val['nama']);
        $posisiBaru = (int) $val['urutan'];

        DB::transaction(function () use ($bab, $namaBaru, $posisiBaru) {
            $bab->update([
                'nama' => $namaBaru,
            ]);

            // Geser otomatis urutan Bab lain agar seluruh urutan 1..N tetap unik dan rapi
            $this->icService->aturUlangUrutanBab($bab->bidang, $bab->materi_id, $bab->id, $posisiBaru);

            // Sinkronkan kolom kategori pada seluruh indikator di dalam Bab agar tampilan Kader & Instruktur selalu selaras
            IcIndikator::where('bab_id', $bab->id)->update(['kategori' => $namaBaru]);
        });

        $bab->refresh();
        $this->audit->catat($request, 'Mengubah Bab Internship Course', "{$bab->nama} (Urutan #{$bab->urutan})");

        return redirect()->route('ic.bpl.index', $this->paramsIndikator($bab->bidang, $bab->materi_id))
            ->with('sukses', "Bab \"{$bab->nama}\" berhasil dipindahkan ke urutan #{$bab->urutan} dan urutan Bab lain otomatis disesuaikan.");
    }

    public function destroyBab(Request $request, IcBab $bab): RedirectResponse
    {
        $bidang = $bab->bidang;
        $materiId = $bab->materi_id;
        $nama = $bab->nama;

        DB::transaction(function () use ($bab, $bidang, $materiId) {
            $bab->delete();
            $this->icService->aturUlangUrutanBab($bidang, $materiId);
        });

        $this->audit->catat($request, 'Menghapus Bab Internship Course', $nama);

        return redirect()->route('ic.bpl.index', $this->paramsIndikator($bidang, $materiId))
            ->with('sukses', "Bab \"{$nama}\" beserta seluruh pokok bahasannya berhasil dihapus.");
    }

    // --- KELOLA JUDUL / POKOK BAHASAN (AUTO-SHIFT URUTAN) ---

    public function storePokok(Request $request, IcBab $bab): RedirectResponse
    {
        $val = $request->validate([
            'judul' => ['required', 'string', 'max:220'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'aksi' => ['nullable', Rule::in(['lanjut', 'tetap'])],
        ], [
            'judul.required' => 'Judul / Pokok Bahasan wajib diisi.',
        ]);

        $jumlahSekarang = IcIndikator::where('bab_id', $bab->id)->count();
        $posisiTarget = (int) ($val['urutan'] ?? ($jumlahSekarang + 1));

        $ind = DB::transaction(function () use ($bab, $val, $posisiTarget) {
            $ind = IcIndikator::create([
                'bidang' => $bab->bidang,
                'bab_id' => $bab->id,
                'materi_id' => $bab->bidang === IcIndikator::BIDANG_SINDIKAT ? $bab->materi_id : null,
                'kategori' => $bab->nama,
                'judul' => trim($val['judul']),
                'rincian' => null,
                'metode_uji' => null,
                'urutan' => $posisiTarget,
                'aktif' => true,
            ]);

            $this->icService->aturUlangUrutanIndikator($bab->id, $ind->id, $posisiTarget);

            return $ind->fresh();
        });

        $this->audit->catat($request, 'Menambah Pokok Bahasan Internship Course', "{$bab->nama} — {$ind->judul}");

        if (($val['aksi'] ?? 'lanjut') === 'tetap') {
            return redirect()->route('ic.bpl.index', $this->paramsIndikator($bab->bidang, $bab->materi_id, $bab->id))
                ->with('sukses', "Judul / Pokok Bahasan \"{$ind->judul}\" tersimpan pada urutan #{$ind->urutan}. Klik Detail untuk mengisi Rincian & Indikator Capaian.");
        }

        return redirect()->route('ic.bpl.index', $this->paramsIndikator($bab->bidang, $bab->materi_id, $bab->id, $ind->id, 'rincian'))
            ->with('sukses', "Judul / Pokok Bahasan \"{$ind->judul}\" tersimpan. Lanjutkan tahap berikutnya: mengisi Rincian & Indikator Capaian.");
    }

    public function updatePokok(Request $request, IcIndikator $indikator): RedirectResponse
    {
        $val = $request->validate([
            'judul' => ['required', 'string', 'max:220'],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'judul.required' => 'Judul / Pokok Bahasan wajib diisi.',
        ]);

        $posisiBaru = (int) $val['urutan'];

        DB::transaction(function () use ($indikator, $val, $posisiBaru) {
            $indikator->update([
                'judul' => trim($val['judul']),
            ]);

            if ($indikator->bab_id) {
                $this->icService->aturUlangUrutanIndikator((int) $indikator->bab_id, $indikator->id, $posisiBaru);
            } else {
                $indikator->update(['urutan' => $posisiBaru]);
            }
        });

        $indikator->refresh();
        $materiId = $indikator->bab?->materi_id ?? $indikator->materi_id;
        $this->audit->catat($request, 'Mengubah Pokok Bahasan Internship Course', "{$indikator->judul} (Urutan #{$indikator->urutan})");

        return redirect()->route('ic.bpl.index', $this->paramsIndikator($indikator->bidang, $materiId, $indikator->bab_id))
            ->with('sukses', "Judul / Pokok Bahasan \"{$indikator->judul}\" berhasil diperbarui (urutan #{$indikator->urutan}).");
    }

    // --- MENGISI RINCIAN & INDIKATOR CAPAIAN ---

    public function simpanRincian(Request $request, IcIndikator $indikator): RedirectResponse
    {
        $val = $request->validate([
            'rincian' => ['required', 'string', 'max:1500'],
        ], [
            'rincian.required' => 'Rincian & Indikator Capaian wajib diisi sebelum melanjutkan ke tahap Metode Uji.',
        ]);

        $indikator->update([
            'rincian' => trim($val['rincian']),
        ]);

        $materiId = $indikator->bab?->materi_id ?? $indikator->materi_id;
        $this->audit->catat($request, 'Mengisi Rincian Indikator Internship Course', $indikator->judul);

        return redirect()->route('ic.bpl.index', $this->paramsIndikator($indikator->bidang, $materiId, $indikator->bab_id, $indikator->id, 'metode'))
            ->with('sukses', "Rincian & Indikator Capaian untuk \"{$indikator->judul}\" tersimpan. Lanjutkan tahap akhir: mengisi Metode Uji.");
    }

    // --- MENGISI METODE UJI ---

    public function simpanMetode(Request $request, IcIndikator $indikator): RedirectResponse
    {
        $materiId = $indikator->bab?->materi_id ?? $indikator->materi_id;

        if (trim((string) $indikator->rincian) === '') {
            return redirect()->route('ic.bpl.index', $this->paramsIndikator($indikator->bidang, $materiId, $indikator->bab_id, $indikator->id, 'rincian'))
                ->with('galat', 'Lengkapi Rincian & Indikator Capaian terlebih dahulu sebelum mengisi Metode Uji.');
        }

        $val = $request->validate([
            'metode_uji' => ['required', 'string', 'max:255'],
        ], [
            'metode_uji.required' => 'Metode Uji wajib diisi.',
        ]);

        $indikator->update([
            'metode_uji' => trim($val['metode_uji']),
        ]);

        $this->audit->catat($request, 'Mengisi Metode Uji Internship Course', "{$indikator->judul} — {$indikator->metode_uji}");

        return redirect()->route('ic.bpl.index', $this->paramsIndikator($indikator->bidang, $materiId, $indikator->bab_id))
            ->with('sukses', "Metode Uji untuk \"{$indikator->judul}\" berhasil disimpan. Seluruh tahapan indikator kini lengkap.");
    }

    public function destroyIndikator(Request $request, IcIndikator $indikator): RedirectResponse
    {
        $bidang = $indikator->bidang;
        $babId = $indikator->bab_id;
        $materiId = $indikator->bab?->materi_id ?? $indikator->materi_id;
        $judul = $indikator->judul;

        DB::transaction(function () use ($indikator, $babId) {
            $indikator->delete();
            if ($babId) {
                $this->icService->aturUlangUrutanIndikator((int) $babId);
            }
        });

        $this->audit->catat($request, 'Menghapus Pokok Bahasan Internship Course', $judul);

        return redirect()->route('ic.bpl.index', $this->paramsIndikator($bidang, $materiId, $babId))
            ->with('sukses', "Pokok Bahasan \"{$judul}\" berhasil dihapus.");
    }

    // =========================================================================
    // 2. DASHBOARD KADER (PENDAFTARAN 3 INSTRUKTUR & PROGRES ALA CISCO)
    // =========================================================================

    public function indexKader(Request $request): View
    {
        $this->icService->pastikanIndikatorBawaan();

        /** @var User $user */
        $user = $request->user()->loadMissing('kader.sertifikat');
        $kader = $user->kader;

        $sudahDaftar = $this->icService->kaderSudahMendaftar($kader);

        if (! $sudahDaftar && ! $this->icService->aktif()) {
            abort(403, 'Fitur Internship Course saat ini sedang dinonaktifkan oleh Admin BPL.');
        }

        if (! $sudahDaftar && ! $this->icService->kaderMemenuhiSyarat($kader)) {
            abort(403, 'Internship Course khusus bagi kader yang telah lulus LK II atau LK III.');
        }

        $pengaturan = $this->icService->pengaturan();
        $pendaftaran = IcPendaftaran::with([
            'btqInstruktur',
            'pedomanInstruktur',
            'sindikatMateri',
            'sindikatInstruktur',
            'penilaian',
        ])->where('kader_id', $kader->id)->first();

        if ($pendaftaran) {
            $bidangTab = in_array($request->query('bidang'), IcIndikator::SEMUA_BIDANG, true)
                ? (string) $request->query('bidang')
                : IcIndikator::BIDANG_BTQ;

            $progres = $this->icService->hitungProgresKeseluruhan($pendaftaran);
            $materiId = $bidangTab === IcIndikator::BIDANG_SINDIKAT ? (int) $pendaftaran->sindikat_materi_id : null;
            $indikatorTab = $this->icService->indikatorUntukBidang($bidangTab, $materiId)->groupBy('kategori');
            $nilaiMap = $pendaftaran->penilaian->where('bidang', $bidangTab)->keyBy('indikator_id');

            return view('ic.kader', compact(
                'pengaturan',
                'pendaftaran',
                'bidangTab',
                'progres',
                'indikatorTab',
                'nilaiMap'
            ));
        }

        // Data untuk formulir pendaftaran (menarik 3 instruktur)
        $opsiBtq = Kader::with('komisariat')
            ->where('is_instruktur', true)
            ->where('instruktur_aktif', true)
            ->whereIn('id', $pengaturan['instruktur_btq_ids'])
            ->orderBy('nama')
            ->get();

        $opsiPedoman = Kader::with('komisariat')
            ->where('is_instruktur', true)
            ->where('instruktur_aktif', true)
            ->whereIn('id', $pengaturan['instruktur_pedoman_ids'])
            ->orderBy('nama')
            ->get();

        $opsiMateriSindikat = Materi::with(['instruktur' => fn ($q) => $q->with('komisariat')->where('is_instruktur', true)->where('instruktur_aktif', true)->orderBy('nama')])
            ->where('aktif', true)
            ->when($pengaturan['materi_sindikat_ids'] !== [], fn ($q) => $q->whereIn('id', $pengaturan['materi_sindikat_ids']))
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->get()
            ->map(fn (Materi $m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'kategori' => $m->kategori === Materi::KATEGORI_FOLLOW_UP ? '5 Materi Wajib' : 'Materi Spesialisasi',
                'instruktur' => $m->instruktur->map(fn (Kader $k) => [
                    'id' => $k->id,
                    'nama' => $k->nama,
                    'komisariat' => $k->komisariat?->namaSingkat() ?? '-',
                ])->values()->all(),
            ])
            ->values();

        return view('ic.kader', compact(
            'pengaturan',
            'pendaftaran',
            'opsiBtq',
            'opsiPedoman',
            'opsiMateriSindikat'
        ));
    }

    public function daftarKader(Request $request): RedirectResponse
    {
        $this->icService->pastikanIndikatorBawaan();

        /** @var User $user */
        $user = $request->user()->loadMissing('kader.sertifikat');
        $kader = $user->kader;

        if (! $this->icService->aktif()) {
            abort(403, 'Fitur Internship Course saat ini sedang dinonaktifkan oleh Admin BPL.');
        }

        if (! $this->icService->kaderMemenuhiSyarat($kader)) {
            abort(403, 'Internship Course khusus bagi kader yang telah lulus LK II atau LK III.');
        }

        if (IcPendaftaran::where('kader_id', $kader->id)->exists()) {
            return redirect()->route('ic.kader.index')->with('galat', 'Anda sudah terdaftar pada Internship Course.');
        }

        $pengaturan = $this->icService->pengaturan();

        $val = $request->validate([
            'btq_instruktur_id' => ['required', 'integer', Rule::in($pengaturan['instruktur_btq_ids'])],
            'pedoman_instruktur_id' => ['required', 'integer', Rule::in($pengaturan['instruktur_pedoman_ids'])],
            'sindikat_materi_id' => ['required', 'integer', 'exists:materi,id'],
            'sindikat_instruktur_id' => ['nullable', 'integer', 'exists:kader,id'],
        ], [
            'btq_instruktur_id.required' => 'Pilih instruktur pembimbing BTQ.',
            'btq_instruktur_id.in' => 'Instruktur BTQ yang dipilih tidak termasuk daftar yang dibuka oleh Admin BPL.',
            'pedoman_instruktur_id.required' => 'Pilih instruktur pembimbing Pedoman Perkaderan.',
            'pedoman_instruktur_id.in' => 'Instruktur Pedoman Perkaderan yang dipilih tidak termasuk daftar yang dibuka oleh Admin BPL.',
            'sindikat_materi_id.required' => 'Pilih 1 materi Sindikat Pilihan / 5 Materi Wajib.',
        ]);

        if ($pengaturan['materi_sindikat_ids'] !== [] && ! in_array((int) $val['sindikat_materi_id'], $pengaturan['materi_sindikat_ids'], true)) {
            return back()->withInput()->withErrors(['sindikat_materi_id' => 'Materi sindikat tersebut tidak diaktifkan oleh Admin BPL.']);
        }

        $materi = Materi::with(['instruktur' => fn ($q) => $q->where('is_instruktur', true)->where('instruktur_aktif', true)->orderBy('nama')])
            ->findOrFail($val['sindikat_materi_id']);

        if ($materi->instruktur->isEmpty()) {
            return back()->withInput()->withErrors([
                'sindikat_materi_id' => "Belum ada instruktur aktif dengan spesialisasi materi \"{$materi->nama}\". Hubungi Admin BPL untuk menetapkan spesialisasi instruktur.",
            ]);
        }

        // Jika pemegang spesialisasi 1 orang, otomatis terpilih; jika >1 orang, pakai pilihan kader (validasi harus pemegang spesialisasi)
        $pemegangIds = $materi->instruktur->pluck('id')->map(fn ($id) => (int) $id)->all();
        $sindikatInsId = ! empty($val['sindikat_instruktur_id'])
            ? (int) $val['sindikat_instruktur_id']
            : $pemegangIds[0];

        if (! in_array($sindikatInsId, $pemegangIds, true)) {
            return back()->withInput()->withErrors([
                'sindikat_instruktur_id' => "Instruktur terpilih tidak memegang spesialisasi materi \"{$materi->nama}\".",
            ]);
        }

        $pendaftaran = IcPendaftaran::create([
            'kader_id' => $kader->id,
            'btq_instruktur_id' => (int) $val['btq_instruktur_id'],
            'pedoman_instruktur_id' => (int) $val['pedoman_instruktur_id'],
            'sindikat_materi_id' => $materi->id,
            'sindikat_instruktur_id' => $sindikatInsId,
            'status_btq' => IcPendaftaran::STATUS_BELUM,
            'status_pedoman' => IcPendaftaran::STATUS_BELUM,
            'status_sindikat' => IcPendaftaran::STATUS_BELUM,
            'status_keseluruhan' => IcPendaftaran::STATUS_BELUM,
        ]);

        // Kirim notifikasi ke masing-masing instruktur terpilih (BTQ, Pedoman Perkaderan, & Sindikat Pilihan)
        $tugasPerInstruktur = [];
        $tugasPerInstruktur[(int) $pendaftaran->btq_instruktur_id][] = 'BTQ';
        $tugasPerInstruktur[(int) $pendaftaran->pedoman_instruktur_id][] = 'Pedoman Perkaderan';
        $tugasPerInstruktur[(int) $pendaftaran->sindikat_instruktur_id][] = "Sindikat Pilihan ({$materi->nama})";

        foreach ($tugasPerInstruktur as $insKaderId => $bidangLabels) {
            $akunIns = User::where('kader_id', $insKaderId)->where('aktif', true)->first();
            if ($akunIns) {
                $daftarTugas = implode(' & ', $bidangLabels);
                $this->notifikasi->kirimKeUser(
                    $akunIns->id,
                    "Internship Course: {$kader->nama} memilih Anda sebagai instruktur pembimbing bidang {$daftarTugas}. Buka menu Internship Course pada Mode Instruktur untuk menilai indikator capaian.",
                    '/instruktur/internship-course?pendaftaran_id='.$pendaftaran->id
                );
            }
        }

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_BPL,
            "Peserta baru Internship Course: {$kader->nama} (Sindikat: {$materi->nama}).",
            '/bpl/internship-course?tab=peserta'
        );

        $this->audit->catat($request, 'Mendaftar Internship Course', "{$kader->nama} — Sindikat: {$materi->nama}");

        return redirect()->route('ic.kader.index')
            ->with('sukses', 'Pendaftaran Internship Course berhasil! Notifikasi otomatis telah dikirim ke ketiga instruktur pembimbing Anda.');
    }

    // =========================================================================
    // 3. DASHBOARD INSTRUKTUR (PENILAIAN INDIKATOR PER KATEGORI ALA CISCO)
    // =========================================================================

    public function indexInstruktur(Request $request): View
    {
        $this->icService->pastikanIndikatorBawaan();

        /** @var User $user */
        $user = $request->user();
        $kaderId = (int) $user->kader_id;

        $daftarPendaftaran = IcPendaftaran::with([
            'kader.komisariat',
            'btqInstruktur',
            'pedomanInstruktur',
            'sindikatMateri',
            'sindikatInstruktur',
            'penilaian',
        ])
            ->where(function ($sub) use ($kaderId) {
                $sub->where('btq_instruktur_id', $kaderId)
                    ->orWhere('pedoman_instruktur_id', $kaderId)
                    ->orWhere('sindikat_instruktur_id', $kaderId);
            })
            ->orderByDesc('created_at')
            ->get();

        // Buat daftar kartu tugas (kombinasi pendaftaran + bidang yang diampu instruktur ini)
        $daftarTugas = collect();
        foreach ($daftarPendaftaran as $pd) {
            foreach ($pd->bidangUntukInstruktur($kaderId) as $b) {
                $daftarTugas->push([
                    'pendaftaran' => $pd,
                    'bidang' => $b,
                    'progres' => $this->icService->hitungProgresBidang($pd, $b),
                ]);
            }
        }

        $reqPdId = (int) $request->query('pendaftaran_id', 0);
        $reqBidang = (string) $request->query('bidang', '');

        $terpilih = $daftarTugas->first(function ($item) use ($reqPdId, $reqBidang) {
            if ($reqPdId > 0 && $item['pendaftaran']->id !== $reqPdId) {
                return false;
            }
            if ($reqBidang !== '' && $item['bidang'] !== $reqBidang) {
                return false;
            }

            return true;
        }) ?? $daftarTugas->first();

        $indikatorPerKategori = collect();
        $nilaiMap = collect();
        if ($terpilih) {
            $pdAktif = $terpilih['pendaftaran'];
            $bidAktif = $terpilih['bidang'];
            $materiId = $bidAktif === IcIndikator::BIDANG_SINDIKAT ? (int) $pdAktif->sindikat_materi_id : null;
            $indikatorPerKategori = $this->icService->indikatorUntukBidang($bidAktif, $materiId)->groupBy('kategori');
            $nilaiMap = $pdAktif->penilaian->where('bidang', $bidAktif)->keyBy('indikator_id');
        }

        return view('ic.instruktur', compact(
            'daftarTugas',
            'terpilih',
            'indikatorPerKategori',
            'nilaiMap'
        ));
    }

    public function simpanPenilaian(Request $request, IcPendaftaran $pendaftaran, string $bidang): RedirectResponse
    {
        if (! in_array($bidang, IcIndikator::SEMUA_BIDANG, true)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $kaderId = (int) $user->kader_id;

        if ($pendaftaran->instrukturIdUntukBidang($bidang) !== $kaderId) {
            abort(403, 'Anda tidak ditugaskan sebagai instruktur pada bidang ini.');
        }

        $val = $request->validate([
            'status_indikator' => ['nullable', 'array'],
            'status_indikator.*' => ['required', Rule::in(IcPendaftaran::SEMUA_STATUS)],
            'catatan_indikator' => ['nullable', 'array'],
            'catatan_indikator.*' => ['nullable', 'string', 'max:500'],
            'status_bidang' => ['required', Rule::in(IcPendaftaran::SEMUA_STATUS)],
            'catatan_bidang' => ['nullable', 'string', 'max:1000'],
        ]);

        $materiId = $bidang === IcIndikator::BIDANG_SINDIKAT ? (int) $pendaftaran->sindikat_materi_id : null;
        $validIndikatorIds = $this->icService->indikatorUntukBidang($bidang, $materiId)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $statusIndMap = $val['status_indikator'] ?? [];
        $catatanIndMap = $val['catatan_indikator'] ?? [];

        DB::transaction(function () use ($pendaftaran, $bidang, $validIndikatorIds, $statusIndMap, $catatanIndMap, $val, $kaderId) {
            foreach ($validIndikatorIds as $indId) {
                if (! array_key_exists($indId, $statusIndMap)) {
                    continue;
                }
                IcPenilaian::updateOrCreate(
                    [
                        'pendaftaran_id' => $pendaftaran->id,
                        'indikator_id' => $indId,
                    ],
                    [
                        'bidang' => $bidang,
                        'status' => $statusIndMap[$indId],
                        'catatan' => trim((string) ($catatanIndMap[$indId] ?? '')) ?: null,
                        'dinilai_oleh_kader_id' => $kaderId,
                        'dinilai_at' => now(),
                    ]
                );
            }

            $kolomStatus = 'status_'.$bidang;
            $kolomCatatan = 'catatan_'.$bidang;
            $pendaftaran->{$kolomStatus} = $val['status_bidang'];
            $pendaftaran->{$kolomCatatan} = trim((string) ($val['catatan_bidang'] ?? '')) ?: null;

            $this->icService->sinkronStatusKeseluruhan($pendaftaran);
        });

        $pendaftaran->load(['kader.akun', 'sindikatMateri', 'penilaian']);
        $progres = $this->icService->hitungProgresBidang($pendaftaran, $bidang);
        $labelBidang = $bidang === IcIndikator::BIDANG_SINDIKAT
            ? 'Sindikat Pilihan ('.$pendaftaran->sindikatMateri?->nama.')'
            : IcIndikator::labelBidang($bidang);
        $labelStatus = IcPendaftaran::labelStatus($val['status_bidang']);

        if ($pendaftaran->kader?->akun) {
            $pesan = "Internship Course — Progres {$labelBidang} diperbarui oleh {$user->nama}: {$progres['persen']}% (Status: {$labelStatus}).";
            if ($pendaftaran->status_keseluruhan === IcPendaftaran::STATUS_LULUS) {
                $pesan .= ' Selamat! Anda dinyatakan LULUS seluruh 3 bidang Internship Course.';
            }
            $this->notifikasi->kirimKeUser($pendaftaran->kader->akun->id, $pesan, '/internship-course?bidang='.$bidang);
        }

        $this->audit->catat(
            $request,
            'Menilai Internship Course',
            "{$pendaftaran->kader?->nama} — {$labelBidang}: {$labelStatus} ({$progres['persen']}%)"
        );

        return redirect()->route('ic.instruktur.index', ['pendaftaran_id' => $pendaftaran->id, 'bidang' => $bidang])
            ->with('sukses', "Penilaian {$labelBidang} untuk {$pendaftaran->kader?->nama} tersimpan (Progres: {$progres['persen']}%, Status: {$labelStatus}).");
    }
}
