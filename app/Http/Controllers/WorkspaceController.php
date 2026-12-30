<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\BalasanDelegasiLk1;
use App\Models\Berkas;
use App\Models\DokumenTahap;
use App\Models\Komisariat;
use App\Models\PengajuanLk1;
use App\Models\Sertifikat;
use App\Models\SkLk1;
use App\Models\SuratMandat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\KonsepLk1MateriService;
use App\Services\NotifikasiService;
use App\Services\WorkspaceDataHydratorService;
use App\Services\WorkspaceRuangTulisService;
use App\Services\WorkspaceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fitur Workspace Dokumen Resmi (Hybrid Ruang Tulis v2.17 × Kanvas MS Word):
 * - Dashboard Buku Agenda, Perlu Diselesaikan, Buat Cepat, Modal Surat Baru (10+ Jenis), 3 Unit (BPL, Bidang Pembinaan Anggota, Komisariat).
 * - Tab Pengaturan Admin Workspace (Pedoman Format, Jenis Surat, Kop Surat 3 Unit, Penanda Tangan, Penomoran, Pengguna, Keamanan & Data, Studio Header)
 *   terpasang di Super Admin, Admin BPL, dan Admin Pembinaan Anggota.
 * - Editor Hybrid (Top bar & modal Ruang Tulis + Kanvas Word penuh) tersedia untuk seluruh peran terkorelasi
 *   (Super Admin, Admin Pembinaan Anggota, Admin BPL, Komisariat, Instruktur, & Kader) sesuai otorisasi ketat.
 */
class WorkspaceController extends Controller
{
    private const PERAN_ADMIN_WS = [
        User::ROLE_SUPER_ADMIN,
        User::ROLE_ADMIN_PA,
        User::ROLE_ADMIN_BPL,
    ];

    private const PERAN_ADMIN_SURAT = [
        User::ROLE_SUPER_ADMIN,
        User::ROLE_ADMIN_PA,
        User::ROLE_ADMIN_BPL,
        User::ROLE_KOMISARIAT,
    ];

    private const TAB_ADMIN_PENUH = [
        'pedoman',
        'jenis',
        'kop_surat',
        'pejabat',
        'penomoran',
        'pengguna',
        'keamanan',
        'header_footer',
    ];

    private const TAB_ADMIN_UNIT = [
        'kop_surat',
        'pejabat',
        'penomoran',
        'header_footer',
    ];

    public function __construct(
        private WorkspaceService $workspace,
        private WorkspaceRuangTulisService $rt,
        private WorkspaceDataHydratorService $hydrator,
        private BerkasService $berkasService,
        private AuditService $audit,
        private NotifikasiService $notifikasi,
    ) {}

    // =========================================================================
    // 1. WORKSPACE (DASHBOARD BUKU AGENDA — TERPISAH DARI MENU ADMIN SURAT)
    // =========================================================================

    public function index(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        // Kompatibilitas tautan lama ?tampilan=pedoman|jenis|kop_surat|pejabat|penomoran|pengguna|keamanan|header_footer
        $tampilanReq = (string) $request->query('tampilan', 'dashboard');
        if (in_array($tampilanReq, self::TAB_ADMIN_PENUH, true)) {
            $request->merge(['tab' => $tampilanReq]);

            return $this->admin($request);
        }

        $bolehAdminWs = $this->bolehAdminWorkspace($peran);
        $bolehPilihUnit = $this->bolehPilihSemuaUnit($peran);
        $bolehAdminSurat = $this->bolehAdminSurat($peran);
        $tampilan = 'dashboard';

        $unitDefault = $this->unitDefaultUntukPeran($peran);
        $unitReq = (string) ($request->query('unit') ?: $request->query('kop') ?: $unitDefault);
        $unitAktif = $bolehPilihUnit
            ? WorkspaceDokumen::normalisasiUnit($unitReq)
            : $unitDefault;
        $komisariatId = $this->komisariatIdKonteks($user, $peran);

        $hf = $this->workspace->headerFooter($unitAktif, $komisariatId);
        $pedoman = $this->rt->pedomanFormat();
        $daftarJenis = $this->rt->daftarJenisSurat();
        $penandaTangan = $this->rt->daftarPenandaTangan($unitAktif, $komisariatId);
        $penomoran = $this->rt->konfigurasiPenomoran($unitAktif, $komisariatId);
        $hijriahHariIni = $this->rt->tanggalHijriah(now(), (int) ($penomoran['koreksi_hijriah'] ?? 0));
        $tanggalMasehiHariIni = now()->translatedFormat('l, d F Y');

        // Kartu 4 format baku inti sistem
        $templateSaved = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE)
            ->where('sumber_id', 0)
            ->get()
            ->keyBy('jenis');

        $kartuDokumen = [];
        foreach (WorkspaceDokumen::SEMUA_JENIS as $jenis) {
            $rec = $templateSaved->get($jenis);
            $konten = $this->workspace->templateUntukJenis($jenis);
            $kartuDokumen[] = [
                'jenis' => $jenis,
                'label' => WorkspaceDokumen::labelJenis($jenis),
                'deskripsi' => WorkspaceDokumen::deskripsiJenis($jenis),
                'judul_cover' => (string) ($konten['tentang'] ?? $konten['judul_dokumen'] ?? WorkspaceDokumen::labelJenis($jenis)),
                'nomor' => (string) ($konten['nomor'] ?? '-'),
                'sudah_disimpan' => $rec !== null,
                'updated_at' => $rec?->updated_at,
            ];
        }

        // Buku Agenda (dokumen mandiri + dokumen terintegrasi sistem untuk unit & peran aktif)
        $filterQ = trim((string) $request->query('q', ''));
        $filterJenis = trim((string) $request->query('jenis', ''));
        $filterStatus = trim((string) $request->query('status', ''));
        $filterPeriode = trim((string) $request->query('periode', ''));
        $filterKode = trim((string) $request->query('kode', ''));

        $semuaAgenda = $this->kumpulkanBukuAgenda($user, $peran, $unitAktif, $bolehAdminWs);
        $perluDiselesaikan = $semuaAgenda
            ->filter(static fn (array $r): bool => $r['status'] === 'draf' || $r['ada_titik'])
            ->take(6)
            ->values();

        $bukuAgenda = $semuaAgenda->filter(function (array $row) use ($filterQ, $filterJenis, $filterStatus, $filterPeriode, $filterKode, $hijriahHariIni): bool {
            if ($filterJenis !== '' && $row['jenis'] !== $filterJenis) {
                return false;
            }
            if ($filterKode !== '' && strtoupper((string) $row['kode']) !== strtoupper($filterKode)) {
                return false;
            }
            if ($filterStatus !== '' && $row['status'] !== $filterStatus) {
                return false;
            }
            if ($filterPeriode === 'bulan_ini') {
                if (! $row['tanggal'] || ! $row['tanggal']->isSameMonth(now())) {
                    return false;
                }
            } elseif ($filterPeriode === 'tahun_masehi') {
                if (! $row['tanggal'] || $row['tanggal']->year !== now()->year) {
                    return false;
                }
            } elseif ($filterPeriode === 'tahun_hijriah') {
                if (! str_contains((string) $row['tanggal_hijriah'], (string) $hijriahHariIni['tahun'])) {
                    return false;
                }
            }
            if ($filterQ !== '') {
                $needle = mb_strtolower($filterQ);
                $hay = mb_strtolower(implode(' ', [
                    $row['nomor'],
                    $row['perihal'],
                    $row['label_jenis'],
                    $row['penanda_tangan'],
                    $row['sub'],
                ]));
                if (! str_contains($hay, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        // Statistik 6 bulan terakhir (Surat per bulan)
        $suratPerBulan = [];
        for ($i = 0; $i < 6; $i++) {
            $bln = now()->startOfMonth()->subMonths($i);
            $diBulan = $semuaAgenda->filter(fn (array $r): bool => $r['tanggal'] && $r['tanggal']->isSameMonth($bln));
            $suratPerBulan[] = [
                'label' => $bln->translatedFormat('M Y'),
                'total' => $diBulan->count(),
                'draf' => $diBulan->where('status', 'draf')->count(),
            ];
        }

        // Buat cepat (3 jenis surat tersering untuk unit ini, fallback ke 3 jenis populer)
        $populer = $semuaAgenda->groupBy('jenis')->map->count()->sortDesc()->keys()->take(3)->all();
        $defaultCepat = $unitAktif === WorkspaceDokumen::UNIT_BPL
            ? [WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN, WorkspaceDokumen::JENIS_UNDANGAN, WorkspaceDokumen::JENIS_PERMOHONAN]
            : [WorkspaceDokumen::JENIS_UNDANGAN, WorkspaceDokumen::JENIS_PERMOHONAN, WorkspaceDokumen::JENIS_PEMBERITAHUAN];
        $buatCepatIds = array_slice(array_values(array_unique(array_merge($populer, $defaultCepat))), 0, 3);
        $jenisById = collect($daftarJenis)->keyBy('id');
        $buatCepat = collect($buatCepatIds)->map(fn (string $id) => $jenisById->get($id))->filter()->values();

        $daftarKodeNomor = collect($daftarJenis)
            ->map(fn (array $j): array => ['kode' => $j['kode'], 'nama' => $j['nama'], 'id' => $j['id']])
            ->unique('kode')
            ->sortBy('kode')
            ->values();

        // Data sumber nyata lintas modul untuk modal + Surat Baru (tarik otomatis pembuat & subjek terkait)
        $profilPembuat = $this->hydrator->profilPembuat($user, $peran);
        $sumberDataSistem = ['saya' => [$profilPembuat]];
        $materiKonsepLk1 = app(KonsepLk1MateriService::class)->daftarPilihanUntukUser($komisariatId);
        $prefillBaru = [
            'buka' => $request->boolean('baru'),
            'jenis' => (string) $request->query('baru_jenis', ''),
            'data_tipe' => (string) $request->query('data_tipe', ''),
            'data_id' => (int) $request->query('data_id', 0),
        ];

        $indeksDokumen = $semuaAgenda;

        return view('workspace.index', compact(
            'tampilan',
            'peran',
            'bolehAdminWs',
            'bolehPilihUnit',
            'bolehAdminSurat',
            'unitAktif',
            'hf',
            'pedoman',
            'daftarJenis',
            'penandaTangan',
            'penomoran',
            'hijriahHariIni',
            'tanggalMasehiHariIni',
            'kartuDokumen',
            'indeksDokumen',
            'bukuAgenda',
            'semuaAgenda',
            'perluDiselesaikan',
            'suratPerBulan',
            'buatCepat',
            'daftarKodeNomor',
            'profilPembuat',
            'sumberDataSistem',
            'materiKonsepLk1',
            'prefillBaru',
            'filterQ',
            'filterJenis',
            'filterStatus',
            'filterPeriode',
            'filterKode'
        ));
    }

    // =========================================================================
    // 1B. ADMIN SURAT (MENU TERPISAH DARI WORKSPACE — RBAC KETAT PER PERAN & UNIT)
    // =========================================================================

    public function admin(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if (! $this->bolehAdminSurat($peran)) {
            abort(403, 'Menu Admin Surat hanya dapat diakses oleh Super Admin, Admin Pembinaan Anggota, Admin BPL, dan Komisariat.');
        }

        $bolehAdminPenuh = $this->bolehAdminWorkspace($peran);
        $bolehKeamananData = $peran === User::ROLE_SUPER_ADMIN;
        $tabDiizinkan = $bolehKeamananData
            ? self::TAB_ADMIN_PENUH
            : ($bolehAdminPenuh
                ? array_values(array_diff(self::TAB_ADMIN_PENUH, ['keamanan']))
                : self::TAB_ADMIN_UNIT);
        $tabDefault = $bolehAdminPenuh ? 'pedoman' : 'kop_surat';
        $tabReq = (string) ($request->query('tab') ?: $request->input('tab') ?: $request->query('tampilan') ?: $tabDefault);

        if (! in_array($tabReq, self::TAB_ADMIN_PENUH, true)) {
            $tabReq = $tabDefault;
        }
        if (! in_array($tabReq, $tabDiizinkan, true)) {
            $pesanTolak = $tabReq === 'keamanan'
                ? 'Fitur Keamanan & Data hanya dapat diakses oleh Super Admin.'
                : 'Komisariat hanya dapat mengelola Kop Surat, Penanda Tangan, Penomoran, & Header untuk unit Komisariat.';
            abort(403, $pesanTolak);
        }

        $tampilan = $tabReq;
        $bolehPilihUnit = $this->bolehPilihSemuaUnit($peran);
        $unitDefault = $this->unitDefaultUntukPeran($peran);
        $unitReq = (string) ($request->query('unit') ?: $request->query('kop') ?: $unitDefault);
        $unitAktif = $bolehPilihUnit
            ? WorkspaceDokumen::normalisasiUnit($unitReq)
            : $unitDefault;
        $komisariatId = $this->komisariatIdKonteks($user, $peran);

        $hf = $this->workspace->headerFooter($unitAktif, $komisariatId);
        $kopBpl = $hf['kop_bpl'];
        $kopPa = $hf['kop_pa'];
        $kopKom = $hf['kop_komisariat'];
        $kopAktif = $unitAktif;
        $bolehAdminWs = $bolehAdminPenuh;

        if ($tampilan === 'header_footer') {
            return redirect()->route('workspace.admin', ['tab' => 'kop_surat', 'unit' => $unitAktif, 'kop' => $unitAktif]);
        }

        $pedoman = $this->rt->pedomanFormat();
        $daftarJenis = $this->rt->daftarJenisSurat();
        $penandaTangan = $this->rt->daftarPenandaTangan($unitAktif, $komisariatId);
        $pihakBerwenangUnit = $this->rt->pihakBerwenangUnit($unitAktif, $komisariatId);
        $p1Admin = $penandaTangan[0] ?? null;
        $p2Admin = $penandaTangan[1] ?? null;
        $stempelBerkasAdminId = ! empty($hf['stempel_berkas_id']) ? (int) $hf['stempel_berkas_id'] : null;
        $stempelPrvUri = $stempelBerkasAdminId
            ? $this->workspace->gambarKeDataUriTrimmed($stempelBerkasAdminId)
            : ($hf['stempel_base64'] ?? null);
        $posisiTtdAuto = [
            'sig1' => $this->workspace->hitungPosisiTengahMark(
                ! empty($p1Admin['ttd_berkas_id']) ? (int) $p1Admin['ttd_berkas_id'] : null,
                $p1Admin['ttd_base64'] ?? null,
                9.8,
                2.2,
                'sig',
                false
            ),
            'sig2' => $this->workspace->hitungPosisiTengahMark(
                ! empty($p2Admin['ttd_berkas_id']) ? (int) $p2Admin['ttd_berkas_id'] : null,
                $p2Admin['ttd_base64'] ?? null,
                7.79,
                2.2,
                'sig',
                false
            ),
            'stamp' => $this->workspace->hitungPosisiTengahMark(
                $stempelBerkasAdminId,
                $stempelPrvUri,
                7.79,
                2.2,
                'stamp',
                ! empty($p2Admin['ttd_base64']) || ! empty($p2Admin['ttd_berkas_id'])
            ),
        ];
        $posisiTtdUnit = $this->rt->posisiTtdUnit($unitAktif, $komisariatId, $posisiTtdAuto);
        $kandidatPejabat = $tampilan === 'pejabat'
            ? $this->hydrator->kandidatPenandaTangan($unitAktif, $user, $peran)
            : [];
        $penomoran = $this->rt->konfigurasiPenomoran($unitAktif, $komisariatId);
        $hijriahHariIni = $this->rt->tanggalHijriah(now(), (int) ($penomoran['koreksi_hijriah'] ?? 0));
        $tanggalMasehiHariIni = now()->translatedFormat('l, d F Y');

        $berkasKopPa = $tampilan === 'kop_surat' && ! empty($kopPa['berkas_id']) ? Berkas::find((int) $kopPa['berkas_id']) : null;
        $berkasKopBpl = $tampilan === 'kop_surat' && ! empty($kopBpl['berkas_id']) ? Berkas::find((int) $kopBpl['berkas_id']) : null;
        $berkasKopKom = $tampilan === 'kop_surat' && ! empty($kopKom['berkas_id']) ? Berkas::find((int) $kopKom['berkas_id']) : null;

        $daftarKodeNomor = collect($daftarJenis)
            ->map(fn (array $j): array => ['kode' => $j['kode'], 'nama' => $j['nama'], 'id' => $j['id']])
            ->unique('kode')
            ->sortBy('kode')
            ->values();

        $penggunaWs = null;
        $penggunaCari = trim((string) $request->query('q_pengguna', ''));
        if ($tampilan === 'pengguna' && $bolehAdminPenuh) {
            $jumlahPerUser = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
                ->select('created_by', DB::raw('COUNT(*) as total'), DB::raw('MAX(updated_at) as terakhir'))
                ->groupBy('created_by')
                ->get()
                ->keyBy('created_by');

            $qUser = User::select(['id', 'nama', 'username', 'role', 'aktif'])
                ->orderBy('role')
                ->orderBy('nama');
            if ($penggunaCari !== '') {
                $like = '%'.mb_strtolower($penggunaCari).'%';
                $qUser->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(nama) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(username) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(role) LIKE ?', [$like]);
                });
            }

            $penggunaWs = $qUser->paginate(25, ['*'], 'hal_pengguna')->withQueryString();
            $penggunaWs->setCollection(
                $penggunaWs->getCollection()->map(function (User $u) use ($jumlahPerUser): array {
                    $stat = $jumlahPerUser->get($u->id);

                    return [
                        'id' => $u->id,
                        'nama' => $u->nama,
                        'username' => $u->username,
                        'role' => $u->role,
                        'label_peran' => User::labelPeran($u->role),
                        'aktif' => (bool) $u->aktif,
                        'jumlah_surat' => (int) ($stat->total ?? 0),
                        'terakhir' => $stat?->terakhir ? Carbon::parse($stat->terakhir)->diffForHumans() : 'Belum ada',
                    ];
                })
            );
        }

        $pengaturanJson = $tampilan === 'keamanan' && $bolehKeamananData
            ? json_encode($this->rt->eksporSemuaPengaturan($this->workspace), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            : '';

        $pilihanFont = WorkspaceRuangTulisService::PILIHAN_FONT;
        $pilihanSpasi = WorkspaceRuangTulisService::PILIHAN_SPASI;

        return view('workspace.admin', compact(
            'tampilan',
            'peran',
            'bolehAdminWs',
            'bolehAdminPenuh',
            'bolehKeamananData',
            'bolehPilihUnit',
            'tabDiizinkan',
            'unitAktif',
            'kopAktif',
            'hf',
            'kopBpl',
            'kopPa',
            'kopKom',
            'berkasKopPa',
            'berkasKopBpl',
            'berkasKopKom',
            'pedoman',
            'daftarJenis',
            'penandaTangan',
            'pihakBerwenangUnit',
            'posisiTtdUnit',
            'posisiTtdAuto',
            'stempelPrvUri',
            'kandidatPejabat',
            'penomoran',
            'hijriahHariIni',
            'tanggalMasehiHariIni',
            'daftarKodeNomor',
            'penggunaWs',
            'pengaturanJson',
            'pilihanFont',
            'pilihanSpasi'
        ));
    }

    /**
     * Endpoint JSON sumber data nyata lintas modul untuk hidrasi otomatis di Workspace (RBAC ketat).
     */
    public function sumberData(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $tipe = trim((string) $request->query('tipe', ''));
        $id = (int) $request->query('id', 0);

        if ($tipe !== '') {
            $detail = $this->hydrator->detailSumberData($user, $peran, $tipe, $id);
            if (! $detail) {
                return response()->json(['ok' => false, 'pesan' => 'Data sumber tidak ditemukan.'], 404);
            }

            return response()->json(['ok' => true, 'data' => $detail]);
        }

        return response()->json([
            'ok' => true,
            'profil_pembuat' => $this->hydrator->profilPembuat($user, $peran),
            'sumber' => $this->hydrator->daftarSumberData($user, $peran),
        ]);
    }

    // =========================================================================
    // 2. AKSI BUKU AGENDA: BUAT SURAT BARU, SALIN, HAPUS, EKSPOR AGENDA CSV, AMBIL NOMOR
    // =========================================================================

    public function buatSuratBaru(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);
        $bolehAdminWs = $this->bolehAdminWorkspace($peran);

        $val = $request->validate([
            'jenis' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/'],
            'unit' => ['nullable', 'in:bpl,pa,komisariat'],
            'perihal' => ['nullable', 'string', 'max:220'],
            'kepada' => ['nullable', 'string', 'max:400'],
            'tanggal' => ['nullable', 'date'],
            'sumber_data_tipe' => ['nullable', 'in:saya,kader,pengurus,pengajuan_lk1,agenda,surat_mandat,surat_masuk'],
            'sumber_data_id' => ['nullable', 'integer', 'min:0'],
            'materi_konsep_pilih' => ['nullable', 'string', 'max:160'],
        ]);

        $jenis = (string) $val['jenis'];
        if (! $this->rt->jenisValid($jenis)) {
            abort(404, 'Jenis surat tidak ditemukan.');
        }

        $unit = $this->bolehPilihSemuaUnit($peran)
            ? WorkspaceDokumen::normalisasiUnit($val['unit'] ?? $this->unitDefaultUntukPeran($peran))
            : $this->unitDefaultUntukPeran($peran);
        $komisariatId = $this->komisariatIdKonteks($user, $peran);

        $def = $this->rt->detailJenis($jenis);
        $penomoran = $this->rt->konfigurasiPenomoran($unit, $komisariatId);
        $tgl = ! empty($val['tanggal']) ? Carbon::parse($val['tanggal']) : now();
        $hij = $this->rt->tanggalHijriah($tgl, (int) ($penomoran['koreksi_hijriah'] ?? 0));
        $hfUnit = $this->workspace->headerFooter($unit, $komisariatId);
        $pejabat = $this->rt->daftarPenandaTangan($unit, $komisariatId);
        $pedoman = $this->rt->pedomanUntukJenis($jenis);

        // Tarik otomatis profil akun yang login + data sumber lintas modul jika dipilih
        $profilSaya = $this->hydrator->profilPembuat($user, $peran);
        $sumberDataTipe = (string) ($val['sumber_data_tipe'] ?? '');
        $sumberDataId = (int) ($val['sumber_data_id'] ?? 0);
        $dataTerpilih = ($sumberDataTipe !== '' && $sumberDataTipe !== 'saya')
            ? $this->hydrator->detailSumberData($user, $peran, $sumberDataTipe, $sumberDataId)
            : null;

        $konten = $this->workspace->kontenBawaan($jenis);
        $konten['unit'] = $unit;
        $konten['tempat_tetap'] = $dataTerpilih['tempat'] ?? ($hfUnit['kota'] ?? $hfUnit['tempat_default'] ?? 'Kabupaten Bekasi');
        $konten['tanggal_iso'] = $tgl->format('Y-m-d');
        $konten['tanggal_hijriah'] = $hij['teks'];
        $konten['tanggal_masehi'] = $tgl->translatedFormat('d F Y').' M';
        $konten['nomor'] = '';

        $perihalInput = trim((string) ($val['perihal'] ?? ''));
        $perihalAuto = $perihalInput !== '' ? $perihalInput : trim((string) ($dataTerpilih['perihal_saran'] ?? ($def['perihal_bawaan'] ?? '')));
        if ($perihalAuto !== '') {
            $konten['perihal'] = $perihalAuto;
            if (! empty($def['pakai_tentang']) || in_array($jenis, [WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN, WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER, WorkspaceDokumen::JENIS_SK_KELULUSAN], true)) {
                $konten['tentang'] = $perihalAuto;
            }
        }

        $kepadaInput = trim((string) ($val['kepada'] ?? ''));
        $kepadaAuto = $kepadaInput !== '' ? $kepadaInput : trim((string) ($dataTerpilih['kepada_saran'] ?? ($def['kepada_bawaan'] ?? '')));
        if ($kepadaAuto !== '') {
            $konten['kepada'] = $kepadaAuto;
        }

        // Bangun teks polos Ruang Tulis lalu hidrasi otomatis dari sumber terpilih & profil pembuat yang login
        $bodyText = $this->rt->bangunBodyTextDariKonten($jenis, $konten, $def);
        if ($dataTerpilih) {
            $bodyText = $this->hydrator->terapkanDataKeTeks($bodyText, $dataTerpilih, $jenis);
        }
        $bodyText = $this->hydrator->terapkanDataKeTeks($bodyText, $profilSaya, $jenis);
        $konten['body_text'] = $bodyText;
        $konten['lampiran_text'] = $this->rt->bangunLampiranTextDariKonten($jenis, $konten, $def);
        $konten['lampiran_fill'] = [];
        $konten['sumber_terhubung'] = $dataTerpilih ? [
            'tipe' => $dataTerpilih['tipe'] ?? $sumberDataTipe,
            'id' => $dataTerpilih['id'] ?? $sumberDataId,
            'label' => $dataTerpilih['label'] ?? '',
        ] : null;

        // Sinkronisasi opsional Lampiran Materi dari Konsep Pelaksanaan LK I (khusus Surat Undangan Pemateri)
        $materiPilihRaw = trim((string) ($val['materi_konsep_pilih'] ?? ''));
        if ($jenis === WorkspaceDokumen::JENIS_UNDANGAN && $materiPilihRaw !== '' && str_contains($materiPilihRaw, ':')) {
            [$pIdStr, $mKey] = explode(':', $materiPilihRaw, 2);
            $pengLk1 = PengajuanLk1::with('komisariat')->find((int) $pIdStr);
            $bolehPakaiPengajuan = $pengLk1 && ($this->bolehPilihSemuaUnit($peran) || (int) $pengLk1->komisariat_id === (int) $komisariatId);
            if ($bolehPakaiPengajuan) {
                $materiSvc = app(KonsepLk1MateriService::class);
                $materiItem = $materiSvc->cariMateri($pengLk1, trim($mKey));
                if ($materiItem) {
                    $paket = $materiSvc->bangunPaketUndanganPemateri($pengLk1, $materiItem);
                    if ($perihalInput === '') {
                        $konten['perihal'] = $paket['perihal'];
                        $perihalAuto = $paket['perihal'];
                    }
                    if ($kepadaInput === '') {
                        $konten['kepada'] = $paket['kepada'];
                    }
                    $konten['body_text'] = $paket['body_text'];
                    $konten['isi_teks'] = $paket['body_text'];
                    $konten['baris_lampiran'] = $paket['baris_lampiran'];
                    $konten['lampiran_ket'] = $paket['baris_lampiran'];
                    $konten['lampiran_text'] = $paket['lampiran_text'];
                    $konten['isi_lampiran_teks'] = $paket['lampiran_text'];
                    $konten['sumber_terhubung'] = [
                        'tipe' => 'materi_konsep_lk1',
                        'pengajuan_id' => (int) $pengLk1->id,
                        'materi_key' => (string) ($materiItem['key'] ?? ''),
                        'judul' => (string) ($materiItem['judul'] ?? ''),
                        'kategori' => (string) ($materiItem['kategori'] ?? KonsepLk1MateriService::KATEGORI_WAJIB),
                        'label' => 'Materi LK I: '.(string) ($materiItem['judul'] ?? ''),
                    ];
                }
            }
        }

        $konten['layout'] = array_merge(
            $this->rt->pedomanKeLayout($pedoman),
            ['kop_tipe' => $unit, 'gutter' => 0.0, 'gutter_pos' => 'left', 'margin_unit' => 'mm']
        );
        $konten = $this->workspace->pastikanHtmlTerisi($jenis, $konten, true);

        $nextId = ((int) WorkspaceDokumen::where('jenis', $jenis)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->max('sumber_id')) + 1;

        $judul = $perihalAuto !== '' && ! str_contains($perihalAuto, '...')
            ? $perihalAuto
            : (($def['nama'] ?? WorkspaceDokumen::labelJenis($jenis)).' — '.$tgl->format('d/m/Y'));

        $penandaNama = (string) ($pejabat[0]['nama'] ?? $hfUnit['ketua_nama'] ?? '-');

        $doc = WorkspaceDokumen::create([
            'jenis' => $jenis,
            'unit' => $unit,
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $nextId,
            'judul' => mb_substr($judul, 0, 220),
            'nomor_surat' => null,
            'tanggal_surat' => $tgl->toDateString(),
            'penanda_tangan' => mb_substr($penandaNama, 0, 180),
            'status_surat' => WorkspaceDokumen::STATUS_DRAF,
            'konten' => $konten,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $this->audit->catat($request, 'Membuat surat baru di Workspace', "{$doc->judul} ({$jenis} · unit {$unit})");

        return redirect()->route('workspace.editor', [
            'jenis' => $doc->jenis,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $doc->sumber_id,
            'kembali' => route('workspace.index', ['unit' => $unit], false),
        ]);
    }

    public function salinDokumen(Request $request, WorkspaceDokumen $dokumen): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $this->otorisasiAkses($peran, $dokumen->jenis, $dokumen->sumber_tipe, (int) $dokumen->sumber_id, $user);

        $nextId = ((int) WorkspaceDokumen::where('jenis', $dokumen->jenis)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->max('sumber_id')) + 1;

        $konten = is_array($dokumen->konten) ? $dokumen->konten : [];
        $konten['nomor'] = '';

        $salinan = WorkspaceDokumen::create([
            'jenis' => $dokumen->jenis,
            'unit' => $dokumen->unit ?: $this->unitDefaultUntukPeran($peran),
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $nextId,
            'judul' => mb_substr($dokumen->judul.' (Salinan)', 0, 220),
            'nomor_surat' => null,
            'tanggal_surat' => now()->toDateString(),
            'penanda_tangan' => $dokumen->penanda_tangan,
            'status_surat' => WorkspaceDokumen::STATUS_DRAF,
            'konten' => $konten,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        return redirect()->route('workspace.editor', [
            'jenis' => $salinan->jenis,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $salinan->sumber_id,
        ])->with('sukses', 'Surat berhasil disalin sebagai draf baru.');
    }

    public function hapusDokumen(Request $request, WorkspaceDokumen $dokumen): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($dokumen->sumber_tipe !== WorkspaceDokumen::SUMBER_MANDIRI) {
            abort(403, 'Dokumen terintegrasi modul sistem tidak dapat dihapus dari Buku Agenda.');
        }

        if (! $this->bolehAdminWorkspace($peran) && (int) $dokumen->created_by !== $user->id) {
            abort(403, 'Anda hanya dapat menghapus draf surat milik Anda sendiri.');
        }

        $unit = $dokumen->unit ?: 'bpl';
        $judul = $dokumen->judul;
        $dokumen->delete();

        $this->audit->catat($request, 'Menghapus draf surat Workspace', $judul);

        return redirect()->route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unit])
            ->with('sukses', 'Draf surat berhasil dihapus.');
    }

    public function unduhAgendaCsv(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);
        $bolehAdminWs = $this->bolehAdminWorkspace($peran);
        $unitAktif = $this->bolehPilihSemuaUnit($peran)
            ? WorkspaceDokumen::normalisasiUnit((string) $request->query('unit', $this->unitDefaultUntukPeran($peran)))
            : $this->unitDefaultUntukPeran($peran);

        $rows = $this->kumpulkanBukuAgenda($user, $peran, $unitAktif, $bolehAdminWs);

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['No', 'Unit', 'Nomor Surat', 'Tanggal Masehi', 'Tanggal Hijriah', 'Jenis Surat', 'Perihal / Judul', 'Penanda Tangan', 'Status']);
        foreach ($rows as $i => $r) {
            fputcsv($fh, [
                $i + 1,
                WorkspaceDokumen::labelUnit($unitAktif),
                $r['nomor'] !== '' ? $r['nomor'] : 'Belum bernomor',
                $r['tanggal'] ? $r['tanggal']->translatedFormat('d F Y') : '-',
                $r['tanggal_hijriah'] ?: '-',
                $r['label_jenis'],
                $r['perihal'],
                $r['penanda_tangan'] ?: '-',
                $r['status'] === 'bernomor' ? 'Bernomor' : 'Draf',
            ]);
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        $nama = 'Buku_Agenda_'.strtoupper($unitAktif).'_'.now()->format('Ymd_His').'.csv';
        $this->audit->catat($request, 'Mengunduh Buku Agenda Workspace CSV', $nama);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function ambilNomor(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $val = $request->validate([
            'unit' => ['nullable', 'in:bpl,pa,komisariat'],
            'jenis' => ['required', 'string', 'max:40'],
            'instansi' => ['nullable', 'in:internal,eksternal'],
            'tanggal' => ['nullable', 'date'],
        ]);

        $unit = $this->bolehPilihSemuaUnit($peran)
            ? WorkspaceDokumen::normalisasiUnit($val['unit'] ?? $this->unitDefaultUntukPeran($peran))
            : $this->unitDefaultUntukPeran($peran);
        $komisariatId = $this->komisariatIdKonteks($user, $peran);
        $kop = $this->workspace->kopSuratBidang($unit, $komisariatId);
        $tgl = ! empty($val['tanggal']) ? Carbon::parse($val['tanggal']) : now();

        $hasil = $this->rt->ambilNomorBerikutnya(
            $unit,
            (string) $val['jenis'],
            (string) ($val['instansi'] ?? 'internal'),
            $tgl,
            $user,
            $kop['kode_unit'] ?? null,
            $komisariatId
        );

        $this->audit->catat($request, 'Mengambil nomor surat otomatis Workspace', "{$hasil['nomor']} (unit {$unit})");

        return response()->json(array_merge(['ok' => true], $hasil));
    }

    // =========================================================================
    // 3. PENGATURAN ADMIN WORKSPACE (SUPER ADMIN, ADMIN PA, ADMIN BPL)
    // =========================================================================

    public function simpanPedoman(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'id' => ['nullable', 'string', 'max:40'],
            'nama' => ['required', 'string', 'max:100'],
            'font_family' => ['required', 'in:bookman,tahoma,serif,times,arial,calibri,sans'],
            'font_size' => ['required', 'numeric', 'min:8', 'max:16'],
            'judul_size' => ['required', 'numeric', 'min:10', 'max:20'],
            'line_height' => ['required', 'numeric', 'min:1.0', 'max:2.5'],
            'align' => ['required', 'in:justify,left'],
            'indent_cm' => ['required', 'numeric', 'min:0', 'max:3'],
            'gap_pt' => ['required', 'integer', 'min:0', 'max:24'],
            'paper_size' => ['required', 'in:legal,a4,f4'],
            'margin_top_cm' => ['required', 'numeric', 'min:0.5', 'max:6'],
            'margin_right_cm' => ['required', 'numeric', 'min:0.5', 'max:6'],
            'margin_bottom_cm' => ['required', 'numeric', 'min:0.5', 'max:6'],
            'margin_left_cm' => ['required', 'numeric', 'min:0.5', 'max:6'],
        ]);

        $item = $this->rt->simpanPedomanFormat($val, $request->user());
        $this->audit->catat($request, 'Menyimpan Pedoman Format Workspace', $item['nama']);

        return redirect()->route('workspace.admin', ['tab' => 'pedoman', 'pedoman' => $item['id']])
            ->with('sukses', 'Pedoman Format "'.$item['nama'].'" berhasil disimpan.');
    }

    public function toggleKunciFormat(Request $request): RedirectResponse|JsonResponse
    {
        $kunci = $request->boolean('kunci_format');
        $this->rt->toggleKunciFormat($kunci, $request->user());
        $this->audit->catat($request, 'Mengubah status Kunci Format Workspace', $kunci ? 'Terkunci' : 'Terbuka');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'kunci_format' => $kunci]);
        }

        return redirect()->route('workspace.admin', ['tab' => 'pedoman'])
            ->with('sukses', $kunci ? 'Format surat kini dikunci untuk semua pengguna non-admin.' : 'Kunci format dibuka — pengguna dapat menyesuaikan format suratnya.');
    }

    public function jadikanPedomanStandar(Request $request, string $id): RedirectResponse
    {
        $this->rt->jadikanPedomanStandar($id, $request->user());

        return redirect()->route('workspace.admin', ['tab' => 'pedoman', 'pedoman' => $id])
            ->with('sukses', 'Pedoman standar berhasil diperbarui.');
    }

    public function duplikatPedoman(Request $request, string $id): RedirectResponse
    {
        $salinan = $this->rt->duplikatPedomanFormat($id, $request->user());

        return redirect()->route('workspace.admin', ['tab' => 'pedoman', 'pedoman' => $salinan['id'] ?? $id])
            ->with('sukses', 'Pedoman format berhasil diduplikasi.');
    }

    public function terapkanPedoman(Request $request, string $id): RedirectResponse
    {
        $jumlah = $this->rt->terapkanPedomanKeSurat($id, $request->user());
        $this->audit->catat($request, 'Menerapkan Pedoman Format ke surat eksisting', "Pedoman {$id} ({$jumlah} dokumen)");

        return redirect()->route('workspace.admin', ['tab' => 'pedoman', 'pedoman' => $id])
            ->with('sukses', "Pedoman diterapkan ke {$jumlah} dokumen Workspace yang menggunakan pedoman ini.");
    }

    public function hapusPedoman(Request $request, string $id): RedirectResponse
    {
        $ok = $this->rt->hapusPedomanFormat($id, $request->user());

        return redirect()->route('workspace.admin', ['tab' => 'pedoman'])
            ->with($ok ? 'sukses' : 'galat', $ok ? 'Pedoman format berhasil dihapus.' : 'Minimal harus tersisa satu pedoman format.');
    }

    public function simpanJenisSurat(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'id' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:100'],
            'kode' => ['required', 'string', 'max:10'],
            'keterangan' => ['nullable', 'string', 'max:160'],
            'bentuk' => ['required', 'in:surat_bersalam,surat_dinas,naskah'],
            'pakai_kop' => ['nullable', 'boolean'],
            'sifat' => ['nullable', 'string', 'max:40'],
            'instansi_bawaan' => ['required', 'in:internal,eksternal'],
            'pedoman_id' => ['required', 'string', 'max:40'],
            'pakai_tentang' => ['nullable', 'boolean'],
            'judul_teks' => ['nullable', 'string', 'max:500'],
            'tentang_teks' => ['nullable', 'string', 'max:500'],
            'perihal_bawaan' => ['nullable', 'string', 'max:220'],
            'kepada_bawaan' => ['nullable', 'string', 'max:400'],
            'salam_pembuka' => ['nullable', 'string', 'max:120'],
            'salam_penutup' => ['nullable', 'string', 'max:120'],
            'salam_akhir' => ['nullable', 'string', 'max:120'],
            'baris_kosong_kepada' => ['nullable', 'numeric', 'min:0', 'max:8'],
            'rincian_sejajar' => ['nullable', 'boolean'],
            'isi_baku' => ['nullable', 'string', 'max:20000'],
            'tembusan_bawaan' => ['nullable', 'string', 'max:600'],
            'jumlah_ttd' => ['required', 'in:1,2'],
            'letak_jabatan' => ['required', 'in:bawah,atas'],
            'penanda_tangan_1_id' => ['nullable', 'string', 'max:40'],
            'penanda_tangan_2_id' => ['nullable', 'string', 'max:40'],
            'bubuhkan_ttd_1' => ['nullable', 'boolean'],
            'bubuhkan_ttd_2' => ['nullable', 'boolean'],
            'bubuhkan_stempel' => ['nullable', 'boolean'],
            'pihak_berwenang' => ['nullable', 'string', 'max:500'],
            'pihak_berwenang_baris_json' => ['nullable', 'string', 'max:20000'],
            'blok_kanan_cm' => ['nullable', 'numeric', 'min:4', 'max:16'],
            'jorok_kiri_cm' => ['nullable', 'numeric', 'min:0', 'max:8'],
            'tinggi_ttd_cm' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'spasi_sebelum_pt' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'spasi_sesudah_pt' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'gaya_tanggal' => ['nullable', 'in:kota,ditetapkan'],
            'jarak_bismillah' => ['nullable', 'numeric', 'min:0', 'max:36'],
            'jarak_judul' => ['nullable', 'numeric', 'min:0', 'max:36'],
            'jarak_nomor' => ['nullable', 'numeric', 'min:0', 'max:36'],
            'jarak_tentang' => ['nullable', 'numeric', 'min:0', 'max:36'],
            'jarak_garis' => ['nullable', 'numeric', 'min:0', 'max:36'],
            'jarak_isi' => ['nullable', 'numeric', 'min:0', 'max:36'],
            'pakai_lampiran' => ['nullable', 'boolean'],
            'kepala_lampiran' => ['nullable', 'string', 'max:300'],
            'tebal_kepala' => ['nullable', 'boolean'],
            'baris_lampiran' => ['nullable', 'string', 'max:120'],
            'isi_lampiran' => ['nullable', 'string', 'max:15000'],
        ]);

        $lamaDef = ! empty($val['id']) ? $this->rt->detailJenis((string) $val['id']) : null;
        $lamaJudul = is_array($lamaDef['judul_baris'] ?? null) ? array_values($lamaDef['judul_baris']) : [];
        $lamaTentang = is_array($lamaDef['tentang_baris'] ?? null) ? array_values($lamaDef['tentang_baris']) : [];
        $pakaiTentang = $request->boolean('pakai_tentang');

        $judulBaris = [];
        $idxJ = 0;
        foreach (preg_split('/\r\n|\r|\n/', trim((string) ($val['judul_teks'] ?? ''))) ?: [] as $ln) {
            if (trim($ln) !== '') {
                $prevJ = is_array($lamaJudul[$idxJ] ?? null) ? $lamaJudul[$idxJ] : ($lamaJudul[0] ?? null);
                $judulBaris[] = [
                    'teks' => trim($ln),
                    'ukuran' => (float) ($prevJ['ukuran'] ?? 13),
                    'warna' => (string) ($prevJ['warna'] ?? '#000000'),
                    'bold' => is_array($prevJ) && array_key_exists('bold', $prevJ) ? (bool) $prevJ['bold'] : true,
                    'italic' => (bool) ($prevJ['italic'] ?? false),
                    'underline' => is_array($prevJ) && array_key_exists('underline', $prevJ) ? (bool) $prevJ['underline'] : ! $pakaiTentang,
                ];
                $idxJ++;
            }
        }
        $tentangBaris = [];
        $idxT = 0;
        foreach (preg_split('/\r\n|\r|\n/', trim((string) ($val['tentang_teks'] ?? ''))) ?: [] as $ln) {
            if (trim($ln) !== '') {
                $prevT = is_array($lamaTentang[$idxT] ?? null) ? $lamaTentang[$idxT] : ($lamaTentang[0] ?? null);
                $tentangBaris[] = [
                    'teks' => trim($ln),
                    'ukuran' => (float) ($prevT['ukuran'] ?? 11),
                    'warna' => (string) ($prevT['warna'] ?? '#000000'),
                    'bold' => is_array($prevT) && array_key_exists('bold', $prevT) ? (bool) $prevT['bold'] : true,
                    'italic' => (bool) ($prevT['italic'] ?? false),
                    'underline' => (bool) ($prevT['underline'] ?? false),
                ];
                $idxT++;
            }
        }

        // Parse baris Pihak Berwenang bergaya per baris (paritas Ruang Tulis pajan)
        $pihakBaris = [];
        $rawPbJson = trim((string) ($val['pihak_berwenang_baris_json'] ?? ''));
        if ($rawPbJson !== '') {
            $decodedPb = json_decode($rawPbJson, true);
            if (is_array($decodedPb)) {
                foreach (array_slice($decodedPb, 0, 12) as $rowPb) {
                    if (! is_array($rowPb)) {
                        continue;
                    }
                    $teksPb = trim((string) ($rowPb['teks'] ?? ($rowPb['text'] ?? '')));
                    if ($teksPb === '') {
                        continue;
                    }
                    $clrPb = (string) ($rowPb['warna'] ?? ($rowPb['color'] ?? '#000000'));
                    $pihakBaris[] = [
                        'teks' => mb_substr($teksPb, 0, 180),
                        'ukuran' => round(max(6.0, min(40.0, (float) ($rowPb['ukuran'] ?? ($rowPb['size'] ?? 12)))), 1),
                        'warna' => preg_match('/^#[0-9a-fA-F]{6}$/', $clrPb) === 1 ? $clrPb : '#000000',
                        'bold' => array_key_exists('bold', $rowPb) ? (bool) $rowPb['bold'] : true,
                        'italic' => (bool) ($rowPb['italic'] ?? false),
                        'underline' => (bool) ($rowPb['underline'] ?? false),
                    ];
                }
            }
        }
        $pihakPlain = $pihakBaris !== []
            ? implode("\n", array_column($pihakBaris, 'teks'))
            : trim((string) ($val['pihak_berwenang'] ?? ''));

        $payload = array_merge($val, [
            'pakai_kop' => $request->boolean('pakai_kop'),
            'pakai_tentang' => $pakaiTentang,
            'rincian_sejajar' => $request->boolean('rincian_sejajar'),
            'bubuhkan_ttd_1' => $request->boolean('bubuhkan_ttd_1'),
            'bubuhkan_ttd_2' => $request->boolean('bubuhkan_ttd_2'),
            'bubuhkan_stempel' => $request->boolean('bubuhkan_stempel'),
            'pakai_lampiran' => $request->boolean('pakai_lampiran'),
            'tebal_kepala' => $request->boolean('tebal_kepala'),
            'judul_baris' => $judulBaris,
            'tentang_baris' => $tentangBaris,
            'pihak_berwenang' => $pihakPlain,
            'pihak_berwenang_baris' => $pihakBaris,
            'jarak_naskah' => [
                'bismillah' => round(max(0.0, min(36.0, (float) ($val['jarak_bismillah'] ?? 6))) * 2) / 2,
                'judul' => round(max(0.0, min(36.0, (float) ($val['jarak_judul'] ?? 6))) * 2) / 2,
                'nomor' => round(max(0.0, min(36.0, (float) ($val['jarak_nomor'] ?? 6))) * 2) / 2,
                'tentang' => round(max(0.0, min(36.0, (float) ($val['jarak_tentang'] ?? 8))) * 2) / 2,
                'garis' => round(max(0.0, min(36.0, (float) ($val['jarak_garis'] ?? 6))) * 2) / 2,
                'isi' => round(max(0.0, min(36.0, (float) ($val['jarak_isi'] ?? 6))) * 2) / 2,
            ],
        ]);

        $item = $this->rt->simpanJenisSurat($payload, $request->user());
        $this->audit->catat($request, 'Menyimpan konfigurasi Jenis Surat Workspace', "{$item['nama']} ({$item['kode']})");

        return redirect()->route('workspace.admin', ['tab' => 'jenis', 'pilih' => $item['id']])
            ->with('sukses', 'Jenis surat "'.$item['nama'].'" berhasil disimpan.');
    }

    public function hapusJenisSurat(Request $request, string $id): RedirectResponse
    {
        $ok = $this->rt->hapusJenisSurat($id, $request->user());

        return redirect()->route('workspace.admin', ['tab' => 'jenis'])
            ->with($ok ? 'sukses' : 'galat', $ok ? 'Jenis surat berhasil dihapus.' : 'Jenis surat inti sistem (SK MoT, SK Screener, Surat Mandat, Berita Acara) tidak dapat dihapus.');
    }

    public function kembalikanJenisBawaan(Request $request): RedirectResponse
    {
        $this->rt->kembalikanJenisBawaan($request->user());
        $this->audit->catat($request, 'Mengembalikan daftar Jenis Surat bawaan Workspace', '12 jenis standar');

        return redirect()->route('workspace.admin', ['tab' => 'jenis'])
            ->with('sukses', 'Seluruh 10 jenis surat Ruang Tulis + SK MoT & SK Screener berhasil dikembalikan ke bawaan.');
    }

    public function simpanPenandaTangan(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        $val = $request->validate([
            'unit' => ['required', 'in:bpl,pa,komisariat'],
            'id' => ['nullable', 'string', 'max:40'],
            'nama' => ['required', 'string', 'max:150'],
            'jabatan' => ['required', 'string', 'max:180'],
            'ttd' => ['nullable', 'file', "max:{$maxKb}"],
            'hapus_ttd' => ['nullable', 'boolean'],
        ]);

        $this->pastikanBolehKelolaUnit($peran, $val['unit']);
        $komId = $this->komisariatIdKonteks($request->user(), $peran);

        $saved = $this->rt->simpanPenandaTangan($val['unit'], $val, $request->file('ttd'), $request->user(), $komId);
        $this->audit->catat($request, 'Menyimpan Penanda Tangan Workspace ('.strtoupper($val['unit']).')', $saved['nama']);

        return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $val['unit'], 'pejabat' => $saved['id']])
            ->with('sukses', 'Pejabat penanda tangan "'.$saved['nama'].'" berhasil disimpan.');
    }

    public function naikkanPenandaTangan(Request $request, string $id): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $unit = WorkspaceDokumen::normalisasiUnit((string) $request->input('unit', 'bpl'));
        $this->pastikanBolehKelolaUnit($peran, $unit);
        $komId = $this->komisariatIdKonteks($request->user(), $peran);
        $this->rt->naikkanUrutanPenandaTangan($unit, $id, $request->user(), $komId);

        return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unit]);
    }

    public function hapusPenandaTangan(Request $request, string $id): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $unit = WorkspaceDokumen::normalisasiUnit((string) $request->input('unit', 'bpl'));
        $this->pastikanBolehKelolaUnit($peran, $unit);
        $komId = $this->komisariatIdKonteks($request->user(), $peran);
        $this->rt->hapusPenandaTangan($unit, $id, $request->user(), $komId);

        return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unit])
            ->with('sukses', 'Pejabat penanda tangan berhasil dihapus.');
    }

    public function simpanPihakBerwenangUnit(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $val = $request->validate([
            'unit' => ['required', 'in:bpl,pa,komisariat'],
            'pihak_berwenang_baris_json' => ['required', 'string', 'max:20000'],
        ]);
        $unit = WorkspaceDokumen::normalisasiUnit($val['unit']);
        $this->pastikanBolehKelolaUnit($peran, $unit);

        $decoded = json_decode((string) $val['pihak_berwenang_baris_json'], true);
        if (! is_array($decoded)) {
            return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unit])
                ->with('galat', 'Format baris Pihak Berwenang tidak valid.');
        }

        $komId = $this->komisariatIdKonteks($request->user(), $peran);
        $tersimpan = $this->rt->simpanPihakBerwenangUnit($unit, $decoded, $request->user(), $komId);
        $ringkas = implode(' / ', array_column($tersimpan, 'teks'));
        $this->audit->catat($request, 'Memperbarui Pihak Berwenang Unit ('.strtoupper($unit).')', mb_substr($ringkas, 0, 200));

        return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unit])
            ->with('sukses', 'Pihak Berwenang unit '.WorkspaceDokumen::labelUnit($unit).' berhasil disimpan dan langsung tersinkron ke seluruh surat & PDF.');
    }

    public function resetPihakBerwenangUnit(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $val = $request->validate([
            'unit' => ['required', 'in:bpl,pa,komisariat'],
        ]);
        $unit = WorkspaceDokumen::normalisasiUnit($val['unit']);
        $this->pastikanBolehKelolaUnit($peran, $unit);

        $komId = $this->komisariatIdKonteks($request->user(), $peran);
        $this->rt->resetPihakBerwenangUnit($unit, $request->user(), $komId);
        $this->audit->catat($request, 'Mengembalikan Pihak Berwenang Unit ke Bawaan ('.strtoupper($unit).')', $unit);

        return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unit])
            ->with('sukses', 'Pihak Berwenang unit '.WorkspaceDokumen::labelUnit($unit).' dikembalikan ke format bawaan.');
    }

    public function simpanPosisiTtdUnit(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $val = $request->validate([
            'unit' => ['required', 'in:bpl,pa,komisariat'],
            'posisi_ttd_json' => ['required', 'string', 'max:5000'],
        ]);
        $unit = WorkspaceDokumen::normalisasiUnit($val['unit']);
        $this->pastikanBolehKelolaUnit($peran, $unit);

        $decoded = json_decode((string) $val['posisi_ttd_json'], true);
        if (! is_array($decoded)) {
            return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unit])
                ->with('galat', 'Format data posisi tanda tangan & stempel tidak valid.');
        }

        $komId = $this->komisariatIdKonteks($request->user(), $peran);
        $saved = $this->rt->simpanPosisiTtdUnit($unit, $decoded, $request->user(), $komId);
        $this->audit->catat($request, 'Memperbarui Posisi & Ukuran TTD/Stempel Unit ('.strtoupper($unit).')', json_encode($saved));

        return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unit])
            ->with('sukses', 'Posisi & ukuran tanda tangan serta stempel unit '.WorkspaceDokumen::labelUnit($unit).' berhasil disimpan dan langsung tersinkron ke Workspace, PDF, & Word.');
    }

    public function resetPosisiTtdUnit(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $val = $request->validate([
            'unit' => ['required', 'in:bpl,pa,komisariat'],
        ]);
        $unit = WorkspaceDokumen::normalisasiUnit($val['unit']);
        $this->pastikanBolehKelolaUnit($peran, $unit);

        $komId = $this->komisariatIdKonteks($request->user(), $peran);
        $this->rt->resetPosisiTtdUnit($unit, $request->user(), $komId);
        $this->audit->catat($request, 'Mengembalikan Posisi TTD/Stempel Unit ke Rata Tengah Bawaan ('.strtoupper($unit).')', $unit);

        return redirect()->route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unit])
            ->with('sukses', 'Posisi tanda tangan & stempel unit '.WorkspaceDokumen::labelUnit($unit).' dikembalikan ke posisi rata tengah otomatis.');
    }

    public function simpanPolaPenomoran(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $val = $request->validate([
            'unit' => ['required', 'in:bpl,pa,komisariat'],
            'pola_umum' => ['required', 'string', 'max:120'],
            'digit' => ['required', 'integer', 'min:2', 'max:5'],
            'kode_internal' => ['required', 'string', 'max:12'],
            'kode_eksternal' => ['required', 'string', 'max:12'],
            'reset_tahunan' => ['required', 'in:hijriah,masehi'],
            'koreksi_hijriah' => ['required', 'integer', 'min:-2', 'max:2'],
            'tampilkan_hijriah' => ['nullable', 'boolean'],
            'pola_khusus' => ['nullable', 'array'],
        ]);
        $this->pastikanBolehKelolaUnit($peran, $val['unit']);
        $val['tampilkan_hijriah'] = $request->boolean('tampilkan_hijriah');
        $komId = $this->komisariatIdKonteks($request->user(), $peran);

        $this->rt->simpanPolaPenomoran($val['unit'], $val, $request->user(), $komId);
        $this->audit->catat($request, 'Memperbarui Pola Penomoran Workspace ('.strtoupper($val['unit']).')', $val['pola_umum']);

        return redirect()->route('workspace.admin', ['tab' => 'penomoran', 'unit' => $val['unit']])
            ->with('sukses', 'Pola nomor surat untuk unit '.WorkspaceDokumen::labelUnit($val['unit']).' berhasil disimpan.');
    }

    public function simpanNomorTerakhir(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $val = $request->validate([
            'unit' => ['required', 'in:bpl,pa,komisariat'],
            'counters' => ['required', 'array'],
        ]);
        $this->pastikanBolehKelolaUnit($peran, $val['unit']);
        $komId = $this->komisariatIdKonteks($request->user(), $peran);

        $this->rt->simpanNomorTerakhir($val['unit'], $val['counters'], $request->user(), $komId);
        $this->audit->catat($request, 'Memperbarui Nomor Terakhir Workspace ('.strtoupper($val['unit']).')', json_encode($val['counters']));

        return redirect()->route('workspace.admin', ['tab' => 'penomoran', 'unit' => $val['unit']])
            ->with('sukses', 'Nomor terakhir unit '.WorkspaceDokumen::labelUnit($val['unit']).' berhasil diperbarui.');
    }

    public function eksporPengaturan(Request $request): Response
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()?->role ?? '');
        abort_if($peran !== User::ROLE_SUPER_ADMIN, 403, 'Tab Keamanan & Data hanya dapat diakses oleh Super Admin.');

        $json = json_encode($this->rt->eksporSemuaPengaturan($this->workspace), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $nama = 'Pengaturan_Workspace_'.now()->format('Ymd_His').'.json';
        $this->audit->catat($request, 'Mengekspor pengaturan Workspace JSON', $nama);

        return response((string) $json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function imporPengaturan(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()?->role ?? '');
        abort_if($peran !== User::ROLE_SUPER_ADMIN, 403, 'Tab Keamanan & Data hanya dapat diakses oleh Super Admin.');

        $raw = '';
        if ($request->hasFile('berkas_json')) {
            $request->validate(['berkas_json' => ['file', 'max:2048']]);
            $raw = (string) file_get_contents($request->file('berkas_json')->getRealPath());
        } else {
            $raw = trim((string) $request->input('teks_json', ''));
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return redirect()->route('workspace.admin', ['tab' => 'keamanan'])
                ->with('galat', 'Format JSON pengaturan Workspace tidak valid.');
        }

        $bagian = $this->rt->imporSemuaPengaturan($decoded, $request->user(), $this->workspace);
        $this->audit->catat($request, 'Mengimpor pengaturan Workspace JSON', implode(', ', $bagian));

        return redirect()->route('workspace.admin', ['tab' => 'keamanan'])
            ->with('sukses', 'Pengaturan berhasil diimpor: '.($bagian !== [] ? implode(', ', $bagian) : 'tidak ada bagian yang berubah').'.');
    }

    public function resetPengaturan(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()?->role ?? '');
        abort_if($peran !== User::ROLE_SUPER_ADMIN, 403, 'Tab Keamanan & Data hanya dapat diakses oleh Super Admin.');

        $this->rt->resetSemuaPengaturan($request->user());
        $this->audit->catat($request, 'Mengembalikan pengaturan Workspace ke bawaan', 'Pedoman, Jenis Surat, Penanda Tangan, Penomoran');

        return redirect()->route('workspace.admin', ['tab' => 'keamanan'])
            ->with('sukses', 'Seluruh pengaturan Workspace (Pedoman, Jenis Surat, Penanda Tangan, Penomoran) telah dikembalikan ke bawaan.');
    }

    /**
     * Simpan pengaturan Kop Surat unit (BPL, Bidang Pembinaan Anggota, atau Komisariat) dari menu Admin Surat.
     */
    public function simpanKopSurat(Request $request): RedirectResponse|JsonResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        $val = $request->validate([
            'bidang' => ['required', 'in:pa,bpl,komisariat'],
            'baris1' => ['nullable', 'string', 'max:150'],
            'baris2' => ['nullable', 'string', 'max:150'],
            'baris3' => ['nullable', 'string', 'max:180'],
            'baris_instansi_json' => ['nullable', 'string', 'max:40000'],
            'baris_terpadu' => ['nullable', 'boolean'],
            'alamat' => ['nullable', 'string', 'max:250'],
            'kontak' => ['nullable', 'string', 'max:180'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kode_unit' => ['nullable', 'string', 'max:16'],
            'logo' => ['nullable', 'file', "max:{$maxKb}"],
            'logo_kanan' => ['nullable', 'file', "max:{$maxKb}"],
            'stempel_unit' => ['nullable', 'file', "max:{$maxKb}"],
            'hapus_logo' => ['nullable', 'boolean'],
            'hapus_logo_kanan' => ['nullable', 'boolean'],
            'hapus_stempel_unit' => ['nullable', 'boolean'],
            'logo_width' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_height' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_kanan_width' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_kanan_height' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_left_meta_json' => ['nullable', 'string', 'max:2000'],
            'logo_right_meta_json' => ['nullable', 'string', 'max:2000'],
            'bismillah_show' => ['nullable', 'boolean'],
            'bismillah_size_pt' => ['nullable', 'integer', 'min:10', 'max:60'],
            'bismillah_width_cm' => ['nullable', 'numeric', 'min:1.5', 'max:16'],
            'bismillah' => ['nullable', 'file', "max:{$maxKb}"],
            'hapus_bismillah' => ['nullable', 'boolean'],
            'stempel_transparent_data' => ['nullable', 'string', 'max:4000000'],
            'garis_gaya' => ['nullable', 'in:tebal_tipis,ganda,tunggal,tanpa'],
            'garis_atas_px' => ['nullable', 'integer', 'min:1', 'max:8'],
            'garis_bawah_px' => ['nullable', 'integer', 'min:0', 'max:6'],
            'garis_jarak_px' => ['nullable', 'integer', 'min:1', 'max:8'],
            'garis_warna' => ['nullable', 'string', 'max:20'],
            'garis_kiri_px' => ['nullable', 'integer', 'min:0', 'max:450'],
            'garis_lebar_pct' => ['nullable', 'integer', 'min:10', 'max:100'],
            'berkas_kop' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $bidang = WorkspaceDokumen::normalisasiUnit($val['bidang']);
        $this->pastikanBolehKelolaUnit($peran, $bidang);
        if (! empty($val['baris_instansi_json'])) {
            $decodedBaris = json_decode((string) $val['baris_instansi_json'], true);
            if (is_array($decodedBaris)) {
                $val['baris_instansi'] = $decodedBaris;
            }
        }
        if ($request->has('baris_terpadu')) {
            $val['baris_terpadu'] = $request->boolean('baris_terpadu');
        }
        if ($request->has('bismillah_show')) {
            $val['bismillah_show'] = $request->boolean('bismillah_show');
        } else {
            unset($val['bismillah_show']);
        }

        $stempelFile = $request->file('stempel_unit');
        $tmpStempelPath = null;
        $stempelData = (string) ($val['stempel_transparent_data'] ?? '');
        if ($stempelData !== '' && preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=]+)$/', $stempelData, $mSt) === 1 && empty($val['hapus_stempel_unit'])) {
            $bin = base64_decode($mSt[1], true);
            if ($bin !== false && strlen($bin) > 64) {
                $tmpPath = tempnam(sys_get_temp_dir(), 'stempel_');
                if ($tmpPath !== false) {
                    file_put_contents($tmpPath, $bin);
                    $tmpStempelPath = $tmpPath;
                    $stempelFile = new \Illuminate\Http\UploadedFile($tmpPath, 'stempel-transparan.png', 'image/png', null, true);
                }
            }
        }

        $komId = $this->komisariatIdKonteks($request->user(), $peran);
        try {
            $this->workspace->simpanKopSuratBidang($bidang, $val, [
                'logo' => $request->file('logo'),
                'logo_kanan' => $request->file('logo_kanan'),
                'stempel_unit' => $stempelFile,
                'bismillah' => $request->file('bismillah'),
                'berkas_kop' => $request->file('berkas_kop'),
            ], $request->user(), $komId);
        } finally {
            if ($tmpStempelPath !== null && is_file($tmpStempelPath)) {
                @unlink($tmpStempelPath);
            }
        }

        $this->audit->catat($request, 'Memperbarui Kop Surat '.WorkspaceDokumen::labelUnit($bidang), (string) ($val['baris1'] ?? $bidang));

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'saved_at' => now()->format('H:i:s')]);
        }

        return redirect()->route('workspace.admin', ['tab' => 'kop_surat', 'kop' => $bidang, 'unit' => $bidang])
            ->with('sukses', 'Kop Surat '.WorkspaceDokumen::labelUnit($bidang).' berhasil disimpan dan langsung tersinkron ke seluruh dokumen Workspace.');
    }

    public function simpanHeaderFooter(Request $request): RedirectResponse|JsonResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        $val = $request->validate([
            'kop_aktif' => ['nullable', 'in:pa,bpl,komisariat'],
            'baris1' => ['nullable', 'string', 'max:150'],
            'baris2' => ['nullable', 'string', 'max:150'],
            'baris3' => ['nullable', 'string', 'max:180'],
            'alamat' => ['nullable', 'string', 'max:250'],
            'kontak' => ['nullable', 'string', 'max:180'],
            'kop_html' => ['nullable', 'string', 'max:30000'],
            'garis_gaya' => ['nullable', 'in:tebal_tipis,ganda,tunggal,tanpa'],
            'garis_atas_px' => ['nullable', 'integer', 'min:1', 'max:8'],
            'garis_bawah_px' => ['nullable', 'integer', 'min:0', 'max:6'],
            'garis_jarak_px' => ['nullable', 'integer', 'min:1', 'max:8'],
            'garis_warna' => ['nullable', 'string', 'max:20'],
            'garis_kiri_px' => ['nullable', 'integer', 'min:0', 'max:450'],
            'garis_lebar_pct' => ['nullable', 'integer', 'min:10', 'max:100'],
            'tampilkan_kop' => ['nullable', 'boolean'],
            'tampilkan_bismillah' => ['nullable', 'boolean'],
            'salam_penutup' => ['required', 'string', 'max:120'],
            'tempat_default' => ['required', 'string', 'max:100'],
            'penandatangan_instansi' => ['required', 'string', 'max:220'],
            'ketua_nama' => ['required', 'string', 'max:120'],
            'ketua_jabatan' => ['required', 'string', 'max:120'],
            'sekretaris_nama' => ['required', 'string', 'max:120'],
            'sekretaris_jabatan' => ['required', 'string', 'max:120'],
            'logo' => ['nullable', 'file', "max:{$maxKb}"],
            'bismillah' => ['nullable', 'file', "max:{$maxKb}"],
            'stempel' => ['nullable', 'file', "max:{$maxKb}"],
            'ttd_ketua' => ['nullable', 'file', "max:{$maxKb}"],
            'ttd_sekretaris' => ['nullable', 'file', "max:{$maxKb}"],
            'hapus_logo' => ['nullable', 'boolean'],
            'hapus_bismillah' => ['nullable', 'boolean'],
            'hapus_stempel' => ['nullable', 'boolean'],
            'hapus_ttd_ketua' => ['nullable', 'boolean'],
            'hapus_ttd_sekretaris' => ['nullable', 'boolean'],
            'logo_width' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_height' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_x' => ['nullable', 'integer', 'min:-260', 'max:540'],
            'logo_y' => ['nullable', 'integer', 'min:-140', 'max:280'],
            'logo_z' => ['nullable', 'integer', 'in:1,10'],
            'bismillah_width' => ['nullable', 'integer', 'min:60', 'max:520'],
            'bismillah_height' => ['nullable', 'integer', 'min:0', 'max:260'],
            'bismillah_x' => ['nullable', 'integer', 'min:-300', 'max:300'],
            'bismillah_y' => ['nullable', 'integer', 'min:-160', 'max:260'],
            'bismillah_z' => ['nullable', 'integer', 'in:1,10'],
            'stempel_width' => ['nullable', 'integer', 'min:40', 'max:320'],
            'stempel_height' => ['nullable', 'integer', 'min:0', 'max:320'],
            'stempel_x' => ['nullable', 'integer', 'min:-260', 'max:260'],
            'stempel_y' => ['nullable', 'integer', 'min:-160', 'max:160'],
            'ttd_ketua_width' => ['nullable', 'integer', 'min:40', 'max:360'],
            'ttd_ketua_x' => ['nullable', 'integer', 'min:-220', 'max:220'],
            'ttd_ketua_y' => ['nullable', 'integer', 'min:-140', 'max:140'],
            'ttd_sekretaris_width' => ['nullable', 'integer', 'min:40', 'max:360'],
            'ttd_sekretaris_x' => ['nullable', 'integer', 'min:-220', 'max:220'],
            'ttd_sekretaris_y' => ['nullable', 'integer', 'min:-140', 'max:140'],
            'ttd_height' => ['nullable', 'integer', 'min:24', 'max:240'],
            'header_font_family' => ['nullable', 'in:sans,serif,times,bookman,tahoma,arial,calibri'],
            'header_font_size' => ['nullable', 'integer', 'min:10', 'max:20'],
            'header_color' => ['nullable', 'string', 'max:20'],
        ]);

        $val['tampilkan_kop'] = $request->boolean('tampilkan_kop');
        $val['tampilkan_bismillah'] = $request->boolean('tampilkan_bismillah');
        $kopAktif = WorkspaceDokumen::normalisasiUnit((string) ($val['kop_aktif'] ?? ($peran === User::ROLE_KOMISARIAT ? 'komisariat' : 'bpl')));
        $this->pastikanBolehKelolaUnit($peran, $kopAktif);
        $val['kop_aktif'] = $kopAktif;

        $this->workspace->simpanHeaderFooter($val, [
            'logo' => $request->file('logo'),
            'bismillah' => $request->file('bismillah'),
            'stempel' => $request->file('stempel'),
            'ttd_ketua' => $request->file('ttd_ketua'),
            'ttd_sekretaris' => $request->file('ttd_sekretaris'),
        ], $request->user());

        if (! $request->expectsJson()) {
            $ringkas = trim((string) ($val['baris1'] ?? 'Kop '.strtoupper($kopAktif)));
            $this->audit->catat($request, 'Memperbarui Header Terkunci & Preset Footer (Kop '.strtoupper($kopAktif).')', $ringkas.' | '.$val['ketua_nama']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved_at' => now()->format('H:i:s'),
            ]);
        }

        return redirect()->route('workspace.admin', ['tab' => 'kop_surat', 'unit' => $kopAktif, 'kop' => $kopAktif])
            ->with('sukses', 'Pengaturan Kop Surat & Footer berhasil disimpan.');
    }

    public function unggahGambar(Request $request): JsonResponse
    {
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        $request->validate([
            'gambar' => ['required', 'file', "max:{$maxKb}"],
        ]);

        $berkas = $this->berkasService->simpanGambar($request->file('gambar'), $request->user(), 'gambar');
        $this->audit->catat($request, 'Mengunggah aset gambar kanvas Workspace', $berkas->nama_asli);

        return response()->json([
            'ok' => true,
            'id' => $berkas->id,
            'url' => '/workspace/aset/'.$berkas->id,
            'nama' => $berkas->nama_asli,
        ]);
    }

    public function aset(Request $request, Berkas $berkas): StreamedResponse|Response
    {
        if (! str_starts_with((string) $berkas->mime, 'image/')) {
            abort(404);
        }

        if ($request->boolean('trim')) {
            $bytes = $this->workspace->gambarTrimmedBytes($berkas);
            if (is_string($bytes) && $bytes !== '') {
                $info = @getimagesizefromstring($bytes);
                $mime = is_array($info) && ! empty($info['mime']) ? (string) $info['mime'] : 'image/png';

                return response($bytes, 200, [
                    'Content-Type' => $mime,
                    'Cache-Control' => 'private, max-age=86400',
                    'Content-Disposition' => 'inline; filename="mark-'.$berkas->id.'.png"',
                ]);
            }
        }

        return $this->berkasService->responStream($berkas, false);
    }

    // =========================================================================
    // 4. EDITOR HYBRID WORKSPACE (RUANG TULIS UX + KANVAS WORD PENUH)
    // =========================================================================

    public function editor(Request $request, string $jenis): View
    {
        if (! $this->rt->jenisValid($jenis)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->query('sumber', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->query('id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId, $user);

        $muatan = $this->workspace->muatKonten($jenis, $sumberTipe, $sumberId);
        $konten = $muatan['konten'];
        $judulDok = $muatan['judul'];
        $record = $muatan['record'];

        $sumberTerintegrasi = in_array($sumberTipe, [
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
        if ($sumberTerintegrasi) {
            $kopTipe = $this->workspace->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId);
        } elseif (! $this->bolehPilihSemuaUnit($peran)) {
            $kopTipe = $this->unitDefaultUntukPeran($peran);
        } else {
            $kopOtomatis = $record?->unit
                ? WorkspaceDokumen::normalisasiUnit($record->unit)
                : $this->workspace->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId);
            $kopTipe = $record === null
                ? $kopOtomatis
                : (in_array($konten['layout']['kop_tipe'] ?? '', WorkspaceDokumen::SEMUA_UNIT, true)
                    ? (string) $konten['layout']['kop_tipe']
                    : $kopOtomatis);
        }
        $konten['layout']['kop_tipe'] = $kopTipe;

        $komisariatId = $this->komisariatIdKonteks($user, $peran, $sumberTipe, $sumberId);
        $hf = $this->workspace->headerFooter($kopTipe, $komisariatId);
        $daftarSumber = $this->daftarSumberUntukJenis($peran, $jenis, $user);
        $kembaliInfo = $this->resolveUrlKembali($request, $peran, $sumberTipe, $kopTipe, $sumberId);
        $urlKembali = $kembaliInfo['url'];
        $labelKembali = $kembaliInfo['label'];

        $bolehEditKanvas = true;
        $bolehAturHeader = $this->bolehAdminWorkspace($peran);
        $footerPresetHtml = $this->workspace->buatFooterEditableHtml($konten, $kopTipe);
        $namaPengguna = (string) ($user->nama ?: $user->username);

        // Data Ruang Tulis untuk modal Data Surat, Pengaturan Format, Ambil Nomor, & Checklist
        $pedomanCfg = $this->rt->pedomanFormat();
        $pedomanJenis = $this->rt->pedomanUntukJenis($jenis);
        $jenisDef = $this->rt->detailJenis($jenis);
        $pejabatUnit = $this->rt->daftarPenandaTangan($kopTipe, $komisariatId);
        $penomoranUnit = $this->rt->konfigurasiPenomoran($kopTipe, $komisariatId);
        $formatTerkunci = (bool) $pedomanCfg['kunci_format'] && ! $bolehAturHeader;
        $contohNomor = $this->rt->formatNomor(
            $kopTipe,
            $jenis,
            ((int) ($penomoranUnit['nomor_terakhir'][$jenisDef['kode'] ?? WorkspaceDokumen::kodeJenis($jenis)] ?? 0)) + 1,
            (string) ($konten['kode_instansi'] ?? ($jenisDef['instansi_bawaan'] ?? 'internal')),
            now(),
            $hf['kode_unit'] ?? null,
            $komisariatId
        );
        $hijriahSekarang = $this->rt->tanggalHijriah(now(), (int) ($penomoranUnit['koreksi_hijriah'] ?? 0));

        // Bangun payload lengkap mesin Ruang Tulis (100% sinkron dengan database, Kop Studio Header, Legal 21,59×35,56 cm, & Tarik Data sistem)
        $bodyText = $this->rt->bangunBodyTextDariKonten($jenis, $konten, $jenisDef);
        $lampiranText = $this->rt->bangunLampiranTextDariKonten($jenis, $konten, $jenisDef);
        $sumberDataSistem = [];
        $profilPembuat = $this->hydrator->profilPembuat($user, $peran);

        $rtPayload = $this->bangunPayloadRuangTulis(
            $jenis,
            $sumberTipe,
            $sumberId,
            $kopTipe,
            $judulDok,
            $konten,
            $bodyText,
            $lampiranText,
            $hf,
            $jenisDef ?? [],
            $pedomanCfg,
            $pedomanJenis,
            $pejabatUnit,
            $penomoranUnit,
            $formatTerkunci,
            $sumberDataSistem,
            $profilPembuat,
            $urlKembali,
            $peran,
            $user,
            $komisariatId
        );

        return view('workspace.editor', compact(
            'jenis',
            'peran',
            'bolehEditKanvas',
            'bolehAturHeader',
            'namaPengguna',
            'sumberTipe',
            'sumberId',
            'kopTipe',
            'hf',
            'konten',
            'judulDok',
            'record',
            'daftarSumber',
            'urlKembali',
            'labelKembali',
            'footerPresetHtml',
            'pedomanCfg',
            'pedomanJenis',
            'jenisDef',
            'pejabatUnit',
            'penomoranUnit',
            'formatTerkunci',
            'contohNomor',
            'hijriahSekarang',
            'rtPayload'
        ));
    }

    public function simpanKonten(Request $request, string $jenis): RedirectResponse|JsonResponse
    {
        if (! $this->rt->jenisValid($jenis)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->input('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->input('sumber_id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId, $user, true);

        $konten = $this->ekstrakKontenDariRequest($request, $jenis, $peran, $sumberTipe, $sumberId);
        $judul = trim((string) $request->input('judul_workspace', WorkspaceDokumen::labelJenis($jenis)));

        $unit = WorkspaceDokumen::normalisasiUnit((string) ($konten['layout']['kop_tipe'] ?? $this->workspace->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId)));
        $nomorRaw = trim((string) ($konten['nomor'] ?? ''));
        $nomorClean = ($nomorRaw !== '' && $nomorRaw !== '-' && ! str_contains(strtolower($nomorRaw), 'belum')) ? mb_substr($nomorRaw, 0, 120) : null;

        // Nomor surat wajib diisi/diambil terlebih dahulu sebelum dokumen surat dapat disimpan
        // Pengecualian: template master bawaan & khusus dokumen SK Kelulusan LK I (boleh diterbitkan tanpa nomor surat)
        $nomorOpsional = $sumberTipe === WorkspaceDokumen::SUMBER_TEMPLATE
            || $jenis === WorkspaceDokumen::JENIS_SK_KELULUSAN
            || $sumberTipe === WorkspaceDokumen::SUMBER_SK_KELULUSAN;
        if (! $nomorOpsional && $nomorClean === null) {
            $pesanNomor = 'Nomor surat wajib diisi terlebih dahulu. Buka tab "Data Surat" lalu klik "Ambil nomor" sebelum menyimpan dokumen.';
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'kode' => 'nomor_kosong',
                    'message' => $pesanNomor,
                ], 422);
            }

            return back()->with('galat', $pesanNomor)->withInput();
        }

        // Khusus Berita Acara: halaman Lampiran wajib memuat minimal 1 gambar dokumentasi sebelum disimpan
        if ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA && $sumberTipe !== WorkspaceDokumen::SUMBER_TEMPLATE) {
            $lampAktif = ! array_key_exists('lampiran_on', $konten) || (bool) $konten['lampiran_on'];
            $lampHtmlCek = (string) ($konten['lampiran_html'] ?? '');
            $lampTextCek = (string) ($konten['lampiran_text'] ?? ($konten['isi_lampiran_teks'] ?? ''));
            $rtImagesCek = is_array($konten['rt_images'] ?? null) ? $konten['rt_images'] : [];

            $adaImgHtml = preg_match('/<img\b[^>]*\bsrc=["\'](?:\/workspace\/aset\/\d+(?:\?trim=1)?|data:image\/)/i', $lampHtmlCek) === 1;
            $adaImgTeks = false;
            if (preg_match_all('/\[gambar\s*:[^\]]*\]/i', $lampTextCek, $mImgs)) {
                foreach ($mImgs[0] as $tagImg) {
                    $bag = array_map('trim', explode('|', trim((string) preg_replace('/^\[gambar\s*:?|\]$/i', '', $tagImg))));
                    foreach (array_slice($bag, 1) as $seg) {
                        if ($seg !== '' && ! preg_match('/^(bingkai|garis|lebar|x|y)\s*:/i', $seg)) {
                            $srcData = (string) ($rtImagesCek[$seg]['data'] ?? '');
                            if (preg_match('#^(/workspace/aset/\d+(\?trim=1)?|data:image/)#i', $srcData) === 1) {
                                $adaImgTeks = true;
                                break 2;
                            }
                        }
                    }
                }
            }

            if (! $lampAktif || (! $adaImgHtml && ! $adaImgTeks)) {
                $pesanImg = 'Khusus surat Berita Acara, halaman Lampiran wajib memuat minimal 1 gambar dokumentasi sebelum dapat disimpan. Buka tab "Lampiran (Edit Bebas)" lalu klik ikon Sisipkan Gambar.';
                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'kode' => 'lampiran_gambar_kosong',
                        'message' => $pesanImg,
                    ], 422);
                }

                return back()->with('galat', $pesanImg)->withInput();
            }
        }
        $tglSurat = null;
        if (! empty($konten['tanggal_iso'])) {
            try {
                $tglSurat = Carbon::parse((string) $konten['tanggal_iso'])->toDateString();
            } catch (\Throwable) {
                $tglSurat = now()->toDateString();
            }
        }
        $existing = WorkspaceDokumen::where('jenis', $jenis)
            ->where('sumber_tipe', $sumberTipe)
            ->where('sumber_id', $sumberId)
            ->first();

        $komisariatId = $this->komisariatIdKonteks($user, $peran, $sumberTipe, $sumberId);
        $pejabat = $this->rt->daftarPenandaTangan($unit, $komisariatId);
        $penandaNama = trim((string) ($konten['penanda_tangan_nama'] ?? ($existing?->penanda_tangan ?? ($pejabat[0]['nama'] ?? ''))));

        WorkspaceDokumen::updateOrCreate(
            [
                'jenis' => $jenis,
                'sumber_tipe' => $sumberTipe,
                'sumber_id' => $sumberId,
            ],
            [
                'unit' => $unit,
                'judul' => mb_substr($judul ?: WorkspaceDokumen::labelJenis($jenis), 0, 220),
                'nomor_surat' => $nomorClean,
                'tanggal_surat' => $tglSurat ?? $existing?->tanggal_surat ?? now()->toDateString(),
                'penanda_tangan' => $penandaNama !== '' ? mb_substr($penandaNama, 0, 180) : null,
                'status_surat' => $nomorClean ? WorkspaceDokumen::STATUS_BERNOMOR : WorkspaceDokumen::STATUS_DRAF,
                'konten' => $konten,
                'updated_by' => $user->id,
                'created_by' => $existing?->created_by ?? $user->id,
            ]
        );

        // Otomatis sinkronkan daftar Materi Wajib & Muatan Lokal dari Bagian A saat Konsep Pelaksanaan LK I disimpan
        if ($sumberTipe === WorkspaceDokumen::SUMBER_DOKUMEN_LK1 && $sumberId > 0) {
            $slotKonsep = WorkspaceDokumen::decodeSlotLk1($sumberId);
            if ($slotKonsep && ($slotKonsep['slot'] ?? '') === 'konsep_lk1') {
                $pengLk1Konsep = PengajuanLk1::find((int) $slotKonsep['pengajuan_id']);
                if ($pengLk1Konsep) {
                    app(KonsepLk1MateriService::class)->sinkronkanDariKonten($pengLk1Konsep, $konten);
                }
            }
        }

        $lampirkan = $request->boolean('lampirkan');
        $terbitkanMandat = $request->boolean('terbitkan_mandat');
        $sudahTerlampir = $sumberId > 0 && $this->sudahPunyaBerkasTerlampir($sumberTipe, $sumberId);
        $paksaSinkronPdf = $lampirkan
            || $terbitkanMandat
            || ! $request->expectsJson()
            || ($sumberId > 0 && ($request->boolean('sinkron_pdf') || $sudahTerlampir));
        $kirimNotif = $lampirkan || $terbitkanMandat;
        $berkasTersinkron = $this->sinkronPdfSumberNyata(
            $jenis,
            $sumberTipe,
            $sumberId,
            $konten,
            $user,
            $peran,
            $paksaSinkronPdf,
            $terbitkanMandat,
            $komisariatId,
            $kirimNotif
        );

        if (! $request->expectsJson() || $lampirkan || $terbitkanMandat) {
            $aksi = $terbitkanMandat
                ? 'Menerbitkan Surat Mandat dari Workspace'
                : ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $lampirkan
                    ? 'Menyimpan Draft Surat Mandat PDF dari Workspace'
                    : ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MASUK && $lampirkan
                        ? 'Menyimpan Surat Balasan PDF dari Workspace'
                        : ($sumberTipe === WorkspaceDokumen::SUMBER_BALASAN_DELEGASI && $lampirkan
                            ? 'Mengirim Surat Balasan Delegasi LK I dari Workspace'
                            : ($lampirkan ? 'Melampirkan dokumen PDF dari Workspace' : 'Menyimpan dokumen Workspace'))));
            $this->audit->catat($request, $aksi, WorkspaceDokumen::labelJenis($jenis)." ({$sumberTipe}#{$sumberId}) — {$judul}");
        }

        $redirectUrl = ($lampirkan || $terbitkanMandat)
            ? $this->resolveUrlKembali($request, $peran, $sumberTipe, $unit, $sumberId)['url']
            : null;

        $pesanSukses = $terbitkanMandat
            ? 'Surat Mandat berhasil disimpan, di-PDF-kan, dan diterbitkan ke Kader.'
            : ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $lampirkan
                ? 'Draft Surat Mandat berhasil disimpan sebagai PDF. Silakan tinjau lalu klik "Kirim Surat Mandat" pada halaman sebelumnya.'
                : ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MASUK && $lampirkan
                    ? 'Surat balasan PDF berhasil disimpan dan ditautkan ke Surat Masuk. Silakan klik "Verifikasi & Kirim Balasan" untuk mengirim ke pengirim.'
                    : ($sumberTipe === WorkspaceDokumen::SUMBER_BALASAN_DELEGASI && $lampirkan
                        ? 'Surat Balasan Delegasi berhasil disimpan sebagai PDF dan dikirimkan ke Komisariat penyelenggara LK I.'
                        : ($lampirkan ? 'Dokumen berhasil disimpan sebagai PDF dan dilampirkan ke alur terkait.' : 'Perubahan tersimpan.'))));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved_at' => now()->format('H:i:s'),
                'body_html' => $konten['body_html'] ?? '',
                'lampiran_html' => $konten['lampiran_html'] ?? '',
                'berkas_id' => $berkasTersinkron?->id,
                'redirect_url' => $redirectUrl,
                'pesan' => $pesanSukses,
            ]);
        }

        if ($redirectUrl) {
            return redirect()->to($redirectUrl)->with('sukses', $pesanSukses);
        }

        return redirect()->route('workspace.editor', [
            'jenis' => $jenis,
            'sumber' => $sumberTipe,
            'id' => $sumberId,
        ])->with('sukses', 'Perubahan isi dokumen Workspace berhasil disimpan.');
    }

    public function eksporPdf(Request $request, string $jenis): Response
    {
        if (! $this->rt->jenisValid($jenis)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->input('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->input('sumber_id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId, $user);

        $konten = $this->ekstrakKontenDariRequest($request, $jenis, $peran, $sumberTipe, $sumberId);
        $komisariatId = $this->komisariatIdKonteks($user, $peran, $sumberTipe, $sumberId);
        $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, null, $komisariatId);

        $namaFile = $this->workspace->namaFileEkspor($jenis, $konten, 'pdf');
        $this->audit->catat($request, 'Mengekspor PDF dari Workspace', $namaFile);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $this->workspace->headerContentDisposition($namaFile),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function eksporDocx(Request $request, string $jenis): Response
    {
        if (! $this->rt->jenisValid($jenis)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->input('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->input('sumber_id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId, $user);

        $konten = $this->ekstrakKontenDariRequest($request, $jenis, $peran, $sumberTipe, $sumberId);
        $kopTipe = WorkspaceDokumen::normalisasiUnit((string) ($konten['layout']['kop_tipe'] ?? 'bpl'));
        $komisariatId = $this->komisariatIdKonteks($user, $peran, $sumberTipe, $sumberId);
        $hf = $this->workspace->headerFooter($kopTipe, $komisariatId);
        $docxBytes = $this->rt->bangunDocxBytes($jenis, $konten, $hf);

        $namaFile = $this->workspace->namaFileEkspor($jenis, $konten, 'docx');
        $this->audit->catat($request, 'Mengekspor Word (.docx) dari Workspace', $namaFile);

        return response($docxBytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => $this->workspace->headerContentDisposition($namaFile),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function eksporCsv(Request $request, string $jenis): Response
    {
        if (! $this->rt->jenisValid($jenis)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->input('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->input('sumber_id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId, $user);

        $konten = $this->ekstrakKontenDariRequest($request, $jenis, $peran, $sumberTipe, $sumberId);
        $csv = $this->workspace->buatCsv($jenis, $konten);

        $namaFile = $this->workspace->namaFileEkspor($jenis, $konten, 'csv');
        $this->audit->catat($request, 'Mengekspor CSV dari Workspace', $namaFile);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => $this->workspace->headerContentDisposition($namaFile),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function eksporTxt(Request $request, string $jenis): Response
    {
        if (! $this->rt->jenisValid($jenis)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->input('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->input('sumber_id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId, $user);

        $konten = $this->ekstrakKontenDariRequest($request, $jenis, $peran, $sumberTipe, $sumberId);
        $kopTipe = WorkspaceDokumen::normalisasiUnit((string) ($konten['layout']['kop_tipe'] ?? 'bpl'));
        $komisariatId = $this->komisariatIdKonteks($user, $peran, $sumberTipe, $sumberId);
        $hf = $this->workspace->headerFooter($kopTipe, $komisariatId);
        $txt = $this->rt->buatTeksPolos($konten, $hf);

        $namaFile = $this->workspace->namaFileEkspor($jenis, $konten, 'txt');
        $this->audit->catat($request, 'Mengekspor Teks (.txt) dari Workspace', $namaFile);

        return response($txt, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => $this->workspace->headerContentDisposition($namaFile),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // =========================================================================
    // 5. HELPER OTORISASI, BUKU AGENDA, SANITASI INPUT, & SINKRONISASI PDF ARSIP
    // =========================================================================

    private function bolehAdminWorkspace(string $peran): bool
    {
        return in_array($peran, self::PERAN_ADMIN_WS, true);
    }

    private function bolehPilihSemuaUnit(string $peran): bool
    {
        return $peran === User::ROLE_SUPER_ADMIN;
    }

    private function bolehAdminSurat(string $peran): bool
    {
        return in_array($peran, self::PERAN_ADMIN_SURAT, true);
    }

    private function pastikanBolehKelolaUnit(string $peran, string $unit): void
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        if ($peran === User::ROLE_SUPER_ADMIN) {
            return;
        }
        if ($peran === User::ROLE_ADMIN_PA && $unit === WorkspaceDokumen::UNIT_PA) {
            return;
        }
        if ($peran === User::ROLE_ADMIN_BPL && $unit === WorkspaceDokumen::UNIT_BPL) {
            return;
        }
        if ($peran === User::ROLE_KOMISARIAT && $unit === WorkspaceDokumen::UNIT_KOMISARIAT) {
            return;
        }

        abort(403, 'Anda hanya berwenang mengelola pengaturan surat untuk unit Anda sendiri.');
    }

    private function komisariatIdKonteks(?User $user, string $peran, string $sumberTipe = '', int $sumberId = 0): ?int
    {
        if ($sumberTipe === WorkspaceDokumen::SUMBER_DOKUMEN_LK1 && $sumberId > 0) {
            $slotInfo = WorkspaceDokumen::decodeSlotLk1($sumberId);
            if ($slotInfo) {
                $komId = PengajuanLk1::whereKey($slotInfo['pengajuan_id'])->value('komisariat_id');
                if ($komId) {
                    return (int) $komId;
                }
            }
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_BALASAN_DELEGASI && $sumberId > 0) {
            $komId = BalasanDelegasiLk1::whereKey($sumberId)->value('komisariat_pengirim_id');
            if ($komId) {
                return (int) $komId;
            }
        }
        if (in_array($sumberTipe, [WorkspaceDokumen::SUMBER_AGENDA, WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN], true) && $sumberId > 0) {
            $ag = Agenda::with('pembuat')->find($sumberId);
            if ($ag && $ag->pembuat_role === User::ROLE_KOMISARIAT && $ag->pembuat?->komisariat_id) {
                return (int) $ag->pembuat->komisariat_id;
            }
        }
        if ($peran === User::ROLE_KOMISARIAT && $user?->komisariat_id) {
            return (int) $user->komisariat_id;
        }

        return null;
    }

    /**
     * Susun payload JSON Ruang Tulis lengkap untuk Editor Workspace 1:1 (tanpa clutter Word lama).
     *
     * @param  array<string, mixed>  $konten
     * @param  array<string, mixed>  $hf
     * @param  array<string, mixed>  $jenisDef
     * @param  array<string, mixed>  $pedomanCfg
     * @param  array<string, mixed>  $pedomanJenis
     * @param  array<int, array<string, mixed>>  $pejabatUnit
     * @param  array<string, mixed>  $penomoranUnit
     * @param  array<string, array<int, array<string, mixed>>>  $sumberDataSistem
     * @param  array<string, mixed>  $profilPembuat
     * @return array<string, mixed>
     */
    private function bangunPayloadRuangTulis(
        string $jenis,
        string $sumberTipe,
        int $sumberId,
        string $kopTipe,
        string $judulDok,
        array $konten,
        string $bodyText,
        string $lampiranText,
        array $hf,
        array $jenisDef,
        array $pedomanCfg,
        array $pedomanJenis,
        array $pejabatUnit,
        array $penomoranUnit,
        bool $formatTerkunci,
        array $sumberDataSistem,
        array $profilPembuat,
        string $urlKembali,
        string $peran = User::ROLE_SUPER_ADMIN,
        ?User $user = null,
        ?int $komisariatId = null
    ): array {
        $bentuk = (string) ($jenisDef['bentuk'] ?? (in_array($jenis, [WorkspaceDokumen::JENIS_UNDANGAN, WorkspaceDokumen::JENIS_PERMOHONAN, WorkspaceDokumen::JENIS_PEMBERITAHUAN], true) ? 'surat_bersalam' : 'naskah'));
        $isNaskah = $bentuk === 'naskah';
        $isSalam = $bentuk === 'surat_bersalam';
        $pakaiTentang = (bool) ($jenisDef['pakai_tentang'] ?? in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER, WorkspaceDokumen::JENIS_SK_KELULUSAN, WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN], true));

        $layout = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
        $fontMap = [
            'tahoma' => 'Tahoma',
            'bookman' => 'Bookman Old Style',
            'serif' => 'Georgia',
            'times' => 'Times New Roman',
            'arial' => 'Arial',
            'calibri' => 'Calibri',
            'sans' => 'Tahoma',
        ];
        $paperMap = ['legal' => 'Legal', 'a4' => 'A4', 'folio' => 'F4', 'f4' => 'F4'];

        $paperCode = $paperMap[strtolower((string) ($layout['paper_size'] ?? $pedomanJenis['paper_size'] ?? 'legal'))] ?? 'Legal';
        $fontName = $fontMap[(string) ($layout['font_family'] ?? $pedomanJenis['font_family'] ?? 'tahoma')] ?? 'Tahoma';

        $formatDoc = [
            'font' => $fontName,
            'font_code' => (string) ($layout['font_family'] ?? $pedomanJenis['font_family'] ?? 'tahoma'),
            'size' => (float) ($layout['font_size'] ?? $pedomanJenis['font_size'] ?? 11),
            'chapterSize' => (float) ($layout['judul_size'] ?? $pedomanJenis['judul_size'] ?? 13),
            'line' => (float) ($layout['line_height'] ?? $pedomanJenis['line_height'] ?? 1.15),
            'align' => (string) ($layout['align'] ?? $pedomanJenis['align'] ?? 'justify'),
            'indent' => (float) ($layout['indent_cm'] ?? $pedomanJenis['indent_cm'] ?? 0),
            'gap' => (int) ($layout['gap_pt'] ?? $pedomanJenis['gap_pt'] ?? 6),
            'paper' => $paperCode,
            'top' => round(((float) ($layout['margin_top'] ?? ($pedomanJenis['margin_top_cm'] ?? 1.8) * 10)) / 10, 2),
            'right' => round(((float) ($layout['margin_right'] ?? ($pedomanJenis['margin_right_cm'] ?? 2.0) * 10)) / 10, 2),
            'bottom' => round(((float) ($layout['margin_bottom'] ?? ($pedomanJenis['margin_bottom_cm'] ?? 1.8) * 10)) / 10, 2),
            'left' => round(((float) ($layout['margin_left'] ?? ($pedomanJenis['margin_left_cm'] ?? 2.0) * 10)) / 10, 2),
        ];

        // Cari penanda tangan 1 & 2 berdasarkan konfigurasi jenis surat (pakai URL /workspace/aset/{id} agar konten_json ringan)
        $pejabatById = collect($pejabatUnit)->keyBy('id');
        $p1 = $pejabatById->get((string) ($jenisDef['penanda_tangan_1_id'] ?? 'ketua')) ?? ($pejabatUnit[0] ?? [
            'nama' => (string) ($hf['ketua_nama'] ?? 'KETUA UMUM'),
            'jabatan' => (string) ($hf['ketua_jabatan'] ?? 'KETUA UMUM'),
            'ttd_berkas_id' => $hf['ttd_ketua_berkas_id'] ?? null,
            'ttd_base64' => $hf['ttd_ketua_base64'] ?? null,
        ]);
        $p2 = $pejabatById->get((string) ($jenisDef['penanda_tangan_2_id'] ?? 'sekretaris')) ?? ($pejabatUnit[1] ?? [
            'nama' => (string) ($hf['sekretaris_nama'] ?? 'SEKRETARIS UMUM'),
            'jabatan' => (string) ($hf['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM'),
            'ttd_berkas_id' => $hf['ttd_sekretaris_berkas_id'] ?? null,
            'ttd_base64' => $hf['ttd_sekretaris_base64'] ?? null,
        ]);

        $p1Img = ! empty($p1['ttd_berkas_id']) ? '/workspace/aset/'.((int) $p1['ttd_berkas_id']).'?trim=1' : ($p1['ttd_base64'] ?? null);
        $p2Img = ! empty($p2['ttd_berkas_id']) ? '/workspace/aset/'.((int) $p2['ttd_berkas_id']).'?trim=1' : ($p2['ttd_base64'] ?? null);
        $stempelImg = ! empty($hf['stempel_berkas_id']) ? '/workspace/aset/'.((int) $hf['stempel_berkas_id']).'?trim=1' : ($hf['stempel_base64'] ?? null);

        // Hitung posisi default TTD & Stempel tepat di tengah kotak .l-sign-gap (hasil pangkas 4 sisi), lalu lapis dengan konfigurasi unit di Admin Surat
        $paperWMap = ['Legal' => 21.59, 'A4' => 21.0, 'F4' => 21.5];
        $paperW = $paperWMap[$paperCode] ?? 21.59;
        $contentW = max(8.0, $paperW - (float) $formatDoc['left'] - (float) $formatDoc['right']);
        $savedSignPre = is_array($konten['rt_sign_layout'] ?? null) ? $konten['rt_sign_layout'] : [];
        $effRs = isset($savedSignPre['rightStart']) ? (float) $savedSignPre['rightStart'] : (float) ($jenisDef['blok_kanan_cm'] ?? 9.8);
        $effRs = max(3.0, min($contentW - 3.5, $effRs));
        $effLi = (isset($savedSignPre['leftIndent']) ? (float) $savedSignPre['leftIndent'] : (float) ($jenisDef['jorok_kiri_cm'] ?? 0)) + ($isSalam ? 1.8 : 0.0);
        $effGap = max(1.0, min(5.0, isset($savedSignPre['gap']) ? (float) $savedSignPre['gap'] : (float) ($jenisDef['tinggi_ttd_cm'] ?? 2.2)));
        $signCountPre = (int) ($jenisDef['jumlah_ttd'] ?? 2);
        $rightBoxW = max(3.5, round($contentW - $effRs, 2));
        $leftBoxW = $signCountPre === 2 ? max(3.5, round($effRs - $effLi, 2)) : $rightBoxW;

        $p1BerkasId = ! empty($p1['ttd_berkas_id']) ? (int) $p1['ttd_berkas_id'] : null;
        $p2BerkasId = ! empty($p2['ttd_berkas_id']) ? (int) $p2['ttd_berkas_id'] : null;
        $stempelBerkasId = ! empty($hf['stempel_berkas_id']) ? (int) $hf['stempel_berkas_id'] : null;

        $autoSig1 = $this->workspace->hitungPosisiTengahMark($p1BerkasId, $p1['ttd_base64'] ?? null, $leftBoxW, $effGap, 'sig', false);
        $autoSig2 = $this->workspace->hitungPosisiTengahMark($p2BerkasId, $p2['ttd_base64'] ?? null, $rightBoxW, $effGap, 'sig', false);
        $adaTtdBersamaStamp = $signCountPre === 2
            ? ((bool) ($jenisDef['bubuhkan_ttd_2'] ?? true) && ! empty($p2Img))
            : ((bool) ($jenisDef['bubuhkan_ttd_1'] ?? true) && ! empty($p1Img));
        $autoStamp = $this->workspace->hitungPosisiTengahMark($stempelBerkasId, $hf['stempel_base64'] ?? null, $rightBoxW, $effGap, 'stamp', $adaTtdBersamaStamp);

        $posisiUnitKustom = $this->rt->posisiTtdUnitKustom($kopTipe, $komisariatId);
        $markAutoDefaults = [
            'sig1' => $posisiUnitKustom['sig1'] ?? $autoSig1,
            'sig2' => $posisiUnitKustom['sig2'] ?? $autoSig2,
            'stamp' => $posisiUnitKustom['stamp'] ?? $autoStamp,
        ];

        $marksSaved = is_array($konten['rt_marks'] ?? null) ? $konten['rt_marks'] : [];
        $pakaiPosisiTersimpan = static function (string $mk, mixed $saved): bool {
            if (! is_array($saved)) {
                return false;
            }
            if (! empty($saved['custom'])) {
                return true;
            }
            if (array_key_exists('custom', $saved) && ! $saved['custom']) {
                return false;
            }
            $sx = isset($saved['x']) ? round((float) $saved['x'], 2) : null;
            $sy = isset($saved['y']) ? round((float) $saved['y'], 2) : null;
            $sw = isset($saved['w']) ? round((float) $saved['w'], 2) : null;
            if ($sx === null || $sy === null || $sw === null) {
                return false;
            }
            // Abaikan koordinat bawaan lama yang belum pernah digeser manual pengguna agar otomatis rata tengah di kotak
            if ($mk === 'sig1' || $mk === 'sig2') {
                return ! ($sx === 0.3 && $sy === 0.0 && in_array($sw, [3.6, 3.8], true));
            }
            if ($mk === 'stamp') {
                return ! (($sx === -1.5 && $sy === -0.1 && $sw === 3.4) || ($sx === -1.1 && $sy === -0.15 && $sw === 2.8));
            }

            return true;
        };

        $marks = [];
        foreach (['sig1' => 'bubuhkan_ttd_1', 'sig2' => 'bubuhkan_ttd_2', 'stamp' => 'bubuhkan_stempel'] as $mk => $flagKey) {
            $savedM = is_array($marksSaved[$mk] ?? null) ? $marksSaved[$mk] : null;
            $onVal = $savedM !== null && array_key_exists('on', $savedM)
                ? (bool) $savedM['on']
                : (bool) ($jenisDef[$flagKey] ?? true);
            if ($pakaiPosisiTersimpan($mk, $savedM)) {
                $marks[$mk] = [
                    'on' => $onVal,
                    'x' => (float) $savedM['x'],
                    'y' => (float) $savedM['y'],
                    'w' => (float) $savedM['w'],
                    'custom' => true,
                ];
            } else {
                $marks[$mk] = [
                    'on' => $onVal,
                    'x' => $markAutoDefaults[$mk]['x'],
                    'y' => $markAutoDefaults[$mk]['y'],
                    'w' => $markAutoDefaults[$mk]['w'],
                    'custom' => false,
                ];
            }
        }

        $judulLines = [];
        if (! empty($konten['judul_dokumen'])) {
            $judulLines[] = (string) $konten['judul_dokumen'];
        } elseif (! empty($jenisDef['judul_baris'])) {
            foreach ($jenisDef['judul_baris'] as $jb) {
                if (trim((string) ($jb['teks'] ?? '')) !== '') {
                    $judulLines[] = (string) $jb['teks'];
                }
            }
        } else {
            $judulLines[] = strtoupper((string) ($jenisDef['nama'] ?? WorkspaceDokumen::labelJenis($jenis)));
        }

        $authorityDefaultRows = $this->rt->pihakBerwenangUntukJs(
            $this->rt->resolusiPihakBerwenang($jenisDef, $kopTipe, $komisariatId, [])
        );
        $authorityCustom = is_array($konten['pihak_berwenang_baris'] ?? null)
            && $this->rt->normalisasiBarisPihakBerwenang($konten['pihak_berwenang_baris']) !== [];
        $authorityRows = $this->rt->pihakBerwenangUntukJs(
            $this->rt->resolusiPihakBerwenang($jenisDef, $kopTipe, $komisariatId, $konten)
        );

        $perihalAwal = $pakaiTentang
            ? (string) ($konten['tentang'] ?? ($konten['perihal'] ?? ($jenisDef['perihal_bawaan'] ?? '')))
            : (string) ($konten['perihal'] ?? ($jenisDef['perihal_bawaan'] ?? $judulDok));

        $salamTutupArr = array_filter([
            trim((string) ($jenisDef['salam_penutup'] ?? 'Billahittaufiq Wal Hidayah')),
            trim((string) ($jenisDef['salam_akhir'] ?? "Wassalamu'alaikum Wr. Wb.")),
        ]);

        // Format daftar pedoman untuk tombol Format di workspace
        $formatsList = array_map(function (array $p) use ($fontMap, $paperMap): array {
            return [
                'id' => $p['id'],
                'name' => $p['nama'],
                'font' => $fontMap[$p['font_family'] ?? 'tahoma'] ?? 'Tahoma',
                'font_code' => (string) ($p['font_family'] ?? 'tahoma'),
                'size' => (float) ($p['font_size'] ?? 11),
                'chapterSize' => (float) ($p['judul_size'] ?? 13),
                'line' => (float) ($p['line_height'] ?? 1.15),
                'align' => (string) ($p['align'] ?? 'justify'),
                'indent' => (float) ($p['indent_cm'] ?? 0),
                'gap' => (int) ($p['gap_pt'] ?? 6),
                'paper' => $paperMap[strtolower((string) ($p['paper_size'] ?? 'legal'))] ?? 'Legal',
                'top' => (float) ($p['margin_top_cm'] ?? 1.8),
                'right' => (float) ($p['margin_right_cm'] ?? 2.0),
                'bottom' => (float) ($p['margin_bottom_cm'] ?? 1.8),
                'left' => (float) ($p['margin_left_cm'] ?? 2.0),
            ];
        }, $pedomanCfg['daftar'] ?? []);

        // Konfigurasi Kop Surat unit aktif (tersinkron dengan Kop Surat & Studio Header)
        $kopUnit = match ($kopTipe) {
            WorkspaceDokumen::UNIT_PA => $hf['kop_pa'] ?? [],
            WorkspaceDokumen::UNIT_KOMISARIAT => $hf['kop_komisariat'] ?? [],
            default => $hf['kop_bpl'] ?? [],
        };
        $kopRows = $this->workspace->barisInstansiUntukJs(
            is_array($kopUnit['baris_instansi'] ?? null) ? $kopUnit['baris_instansi'] : []
        );

        $workflowAction = null;
        if ($sumberTipe === WorkspaceDokumen::SUMBER_DOKUMEN_LK1 && $sumberId > 0) {
            $slotInfo = WorkspaceDokumen::decodeSlotLk1($sumberId);
            $pengLk1 = $slotInfo ? PengajuanLk1::find($slotInfo['pengajuan_id']) : null;
            if ($slotInfo && $pengLk1 && $peran === User::ROLE_KOMISARIAT && $user
                && (int) $pengLk1->komisariat_id === (int) $user->komisariat_id
                && $this->tahapLk1BolehDiedit((int) $slotInfo['tahap'], $pengLk1->status)) {
                $workflowAction = [
                    'mode' => 'lampirkan',
                    'label' => 'Simpan & Lampirkan',
                    'hint' => 'Menyimpan dokumen sebagai PDF resmi untuk '.($slotInfo['label'] ?? 'Pengajuan LK I').' lalu kembali ke halaman Pengajuan LK I.',
                    'urlKembali' => $urlKembali,
                ];
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_BALASAN_DELEGASI && $sumberId > 0) {
            $balasanCek = BalasanDelegasiLk1::find($sumberId);
            if ($balasanCek && $peran === User::ROLE_KOMISARIAT && $user
                && (int) $balasanCek->komisariat_pengirim_id === (int) $user->komisariat_id) {
                $workflowAction = [
                    'mode' => 'lampirkan',
                    'label' => 'Simpan & Kirim Balasan Delegasi',
                    'hint' => 'Menyimpan PDF Surat Balasan Delegasi dan mengirimkannya langsung ke Komisariat penyelenggara LK I.',
                    'urlKembali' => $urlKembali,
                ];
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_SK_KELULUSAN && $sumberId > 0) {
            $pengSk = PengajuanLk1::with('sk')->find($sumberId);
            if ($pengSk && $peran === User::ROLE_INSTRUKTUR && $user
                && $pengSk->peranInstrukturMot((int) $user->kader_id) === 'koordinator'
                && $pengSk->aksesMotAktif()
                && $pengSk->penilaian_dikunci_at !== null) {
                $workflowAction = [
                    'mode' => 'lampirkan',
                    'label' => 'Simpan & Lampirkan SK',
                    'hint' => 'Menghasilkan PDF SK Kelulusan LK I dan menautkannya otomatis ke seluruh peserta lulus & Arsip Dokumen.',
                    'urlKembali' => $urlKembali,
                ];
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN && $sumberId > 0) {
            $agCek = Agenda::find($sumberId);
            if ($agCek && ! in_array($agCek->status, [Agenda::STATUS_SELESAI, Agenda::STATUS_DIBATALKAN, Agenda::STATUS_DITOLAK], true)) {
                $workflowAction = [
                    'mode' => 'lampirkan',
                    'label' => 'Simpan & Lampirkan',
                    'hint' => 'Menghasilkan PDF lampiran/TOR agenda lalu kembali ke daftar Agenda.',
                    'urlKembali' => $urlKembali,
                ];
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $sumberId > 0) {
            $mandatCek = SuratMandat::find($sumberId);
            $bolehPutusMandat = $mandatCek && $mandatCek->status === 'menunggu' && (
                ($peran === User::ROLE_ADMIN_BPL && $mandatCek->adalahWewenangBpl())
                || ($peran === User::ROLE_ADMIN_PA && ! $mandatCek->adalahWewenangBpl())
            );
            if ($bolehPutusMandat) {
                $workflowAction = [
                    'mode' => 'simpan_mandat',
                    'label' => 'Simpan Draft Mandat',
                    'hint' => 'Menyimpan PDF Surat Mandat ke draf lalu kembali ke halaman sebelumnya untuk meninjau & mengirim ke Kader.',
                    'urlKembali' => $urlKembali,
                ];
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MASUK && $sumberId > 0) {
            $suratCek = SuratMasuk::find($sumberId);
            if ($suratCek && in_array($peran, [User::ROLE_ADMIN_BPL, User::ROLE_SUPER_ADMIN], true)) {
                $workflowAction = [
                    'mode' => 'simpan_balasan',
                    'label' => 'Simpan Balasan & Kembali',
                    'hint' => 'Menyimpan PDF Surat Balasan ke Surat Masuk lalu kembali ke halaman Surat Masuk untuk mengirim ke Email/WA pengirim.',
                    'urlKembali' => $urlKembali,
                ];
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1 && $sumberId > 0) {
            $skCek = SkLk1::find($sumberId);
            if ($skCek && in_array($peran, [User::ROLE_ADMIN_BPL, User::ROLE_SUPER_ADMIN], true)) {
                $workflowAction = [
                    'mode' => 'lampirkan',
                    'label' => 'Simpan SK & Kembali',
                    'hint' => 'Menyimpan naskah SK resmi (PDF & Word) dan kembali ke halaman Tugas BPL.',
                    'urlKembali' => $urlKembali,
                ];
            }
        }

        $rtStyle = is_array($konten['rt_style'] ?? null) ? $konten['rt_style'] : [];
        if (empty($rtStyle['isi'])) {
            $isiDef = [];
            if (isset($jenisDef['spasi_sebelum_pt']) && (float) $jenisDef['spasi_sebelum_pt'] > 0) {
                $isiDef['before'] = round((float) $jenisDef['spasi_sebelum_pt'] * 2) / 2;
            }
            if (isset($jenisDef['spasi_sesudah_pt']) && (float) $jenisDef['spasi_sesudah_pt'] !== 6.0) {
                $isiDef['after'] = round((float) $jenisDef['spasi_sesudah_pt'] * 2) / 2;
            }
            if ($isiDef !== []) {
                $rtStyle['isi'] = $isiDef;
            }
        }
        $judulStyle = array_values(array_map(static fn (array $r): array => [
            'size' => (float) ($r['ukuran'] ?? 0),
            'color' => (string) ($r['warna'] ?? '#000000'),
            'bold' => ! array_key_exists('bold', $r) || ! empty($r['bold']),
            'italic' => ! empty($r['italic']),
            'underline' => ! empty($r['underline']),
        ], is_array($jenisDef['judul_baris'] ?? null) ? $jenisDef['judul_baris'] : []));
        $tentangStyle = array_values(array_map(static fn (array $r): array => [
            'size' => (float) ($r['ukuran'] ?? 0),
            'color' => (string) ($r['warna'] ?? '#000000'),
            'bold' => ! array_key_exists('bold', $r) || ! empty($r['bold']),
            'italic' => ! empty($r['italic']),
            'underline' => ! empty($r['underline']),
        ], is_array($jenisDef['tentang_baris'] ?? null) ? $jenisDef['tentang_baris'] : []));

        $logoLeftMeta = is_array($kopUnit['logo_left_meta'] ?? null) ? $kopUnit['logo_left_meta'] : [];
        $logoRightMeta = is_array($kopUnit['logo_right_meta'] ?? null) ? $kopUnit['logo_right_meta'] : [];

        // Daftar materi dari Konsep Pelaksanaan LK I (untuk tombol sinkron Lampiran TOR pada Surat Undangan)
        $materiKonsepLk1 = [];
        if ($jenis === WorkspaceDokumen::JENIS_UNDANGAN) {
            $materiSvc = app(KonsepLk1MateriService::class);
            $komFilter = $this->bolehPilihSemuaUnit($peran) ? null : $komisariatId;
            $pilihan = $materiSvc->daftarPilihanUntukUser($komFilter);
            $pengCache = [];
            foreach ($pilihan as $mk) {
                $pid = (int) $mk['pengajuan_id'];
                $pengCache[$pid] ??= PengajuanLk1::with('komisariat')->find($pid);
                if (! $pengCache[$pid]) {
                    continue;
                }
                $pkt = $materiSvc->bangunPaketUndanganPemateri($pengCache[$pid], $mk);
                $materiKonsepLk1[] = array_merge($mk, [
                    'perihal' => $pkt['perihal'],
                    'baris_lampiran' => $pkt['baris_lampiran'],
                    'lampiran_text' => $pkt['lampiran_text'],
                ]);
            }
        }

        return [
            'workflowAction' => $workflowAction,
            'materiKonsepLk1' => $materiKonsepLk1,
            'doc' => [
                'jenis' => $jenis,
                'type' => $jenis,
                'typeLabel' => (string) ($jenisDef['nama'] ?? WorkspaceDokumen::labelJenis($jenis)),
                'kode' => (string) ($jenisDef['kode'] ?? WorkspaceDokumen::kodeJenis($jenis)),
                'unit' => $kopTipe,
                'unitLabel' => WorkspaceDokumen::labelUnit($kopTipe),
                'sumber_tipe' => $sumberTipe,
                'sumber_id' => $sumberId,
                'title' => $judulDok,
                'nomor' => (string) ($konten['nomor'] ?? ''),
                'nomorOpsional' => $jenis === WorkspaceDokumen::JENIS_SK_KELULUSAN || $sumberTipe === WorkspaceDokumen::SUMBER_SK_KELULUSAN,
                'tujuan' => (string) ($konten['kode_instansi'] ?? ($jenisDef['instansi_bawaan'] ?? 'internal')),
                'tempat' => (string) ($konten['tempat_tetap'] ?? ($kopUnit['kota'] ?? $hf['tempat_default'] ?? 'Kabupaten Bekasi')),
                'tanggal' => (string) ($konten['tanggal_iso'] ?? now()->format('Y-m-d')),
                'perihal' => $perihalAwal,
                'perihalUnderline' => array_key_exists('perihal_underline', $konten) ? (bool) $konten['perihal_underline'] : true,
                'kepada' => (string) ($konten['kepada'] ?? ($jenisDef['kepada_bawaan'] ?? '')),
                'judul' => implode("\n", $judulLines),
                'judulStyle' => $judulStyle,
                'tentangStyle' => $tentangStyle,
                'layout' => $isNaskah ? 'naskah' : 'surat',
                'salam' => $isSalam,
                'salamBuka' => (string) ($jenisDef['salam_pembuka'] ?? "Assalamu'alaikum Wr. Wb."),
                'salamTutup' => implode("\n", $salamTutupArr),
                'salamGap' => array_key_exists('salam_gap', $konten)
                    ? round(max(0.0, min(8.0, (float) $konten['salam_gap'])) * 2) / 2
                    : round(max(0.0, min(8.0, (float) ($jenisDef['baris_kosong_kepada'] ?? 5))) * 2) / 2,
                'useTentang' => $pakaiTentang,
                'showKop' => (bool) ($jenisDef['pakai_kop'] ?? true) && (bool) ($hf['tampilkan_kop'] ?? true),
                'sifat' => (string) ($jenisDef['sifat'] ?? 'Biasa'),
                'lampiran' => (string) ($konten['baris_lampiran'] ?? ($konten['lampiran_ket'] ?? ($jenisDef['baris_lampiran'] ?? '-'))),
                'lampiranBebas' => in_array($jenis, [WorkspaceDokumen::JENIS_BERITA_ACARA, WorkspaceDokumen::JENIS_PERMOHONAN_SK_SC_OC], true),
                'lampiranOn' => array_key_exists('lampiran_on', $konten)
                    ? (bool) $konten['lampiran_on']
                    : ((bool) ($jenisDef['pakai_lampiran'] ?? false) || trim($lampiranText) !== ''),
                'lampiranJudul' => (static function () use ($jenis, $jenisDef): string {
                    $kj = trim((string) ($jenisDef['kepala_lampiran'] ?? ''));
                    if ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA
                        && ($kj === '' || stripos($kj, '{tentang}') !== false || stripos($kj, '{perihal}') !== false)) {
                        return '{judul} Nomor: {nomor} {pihak_berwenang}';
                    }

                    return $kj;
                })(),
                'lampiranTebal' => (bool) ($jenisDef['tebal_kepala'] ?? true),
                'lampiranKiri' => 0,
                'lampiranIsi' => $lampiranText,
                'lampiranFill' => is_array($konten['lampiran_fill'] ?? null) ? array_values($konten['lampiran_fill']) : [],
                'tembusan' => (string) ($jenisDef['tembusan_bawaan'] ?? ''),
                'rincianRata' => (bool) ($jenisDef['rincian_sejajar'] ?? true),
                'signCount' => (int) ($jenisDef['jumlah_ttd'] ?? 2),
                'jabatanPos' => (string) ($jenisDef['letak_jabatan'] ?? 'bawah'),
                'tanggalGaya' => ($jenisDef['gaya_tanggal'] ?? 'kota') === 'ditetapkan' ? 'penetapan' : 'kota',
                'authority' => $authorityRows,
                'authorityDefault' => $authorityDefaultRows,
                'authorityCustom' => $authorityCustom,
                'ttd' => [
                    'nama' => (string) ($p1['nama'] ?? ''),
                    'jabatan' => (string) ($p1['jabatan'] ?? ''),
                    'img' => $p1Img,
                ],
                'ttd2' => [
                    'nama' => (string) ($p2['nama'] ?? ''),
                    'jabatan' => (string) ($p2['jabatan'] ?? ''),
                    'img' => $p2Img,
                ],
                'stampImg' => $stempelImg,
                'marks' => $marks,
                'markAutoDefaults' => $markAutoDefaults,
                'style' => $rtStyle,
                'images' => is_array($konten['rt_images'] ?? null) ? $konten['rt_images'] : [],
                'body' => $bodyText,
                'format' => $formatDoc,
                'formatCustom' => false,
                'sumber_terhubung' => $konten['sumber_terhubung'] ?? null,
            ],
            'settings' => [
                'lockFormat' => $formatTerkunci,
                'formats' => $formatsList,
                'pedomanJenisId' => (string) ($pedomanJenis['id'] ?? $pedomanCfg['standar_id'] ?? 'umum'),
                'kop' => [
                    'rows' => $kopRows,
                    'barisTerpadu' => ! empty($kopUnit['baris_terpadu']),
                    'kop_html' => (string) ($kopUnit['kop_html'] ?? $hf['kop_html'] ?? ''),
                    'alamat' => (string) ($kopUnit['alamat'] ?? $hf['alamat'] ?? ''),
                    'kontak' => (string) ($kopUnit['kontak'] ?? $hf['kontak'] ?? ''),
                    'unit' => (string) ($kopUnit['kode_unit'] ?? strtoupper($kopTipe)),
                    'logoLeft' => ! empty($kopUnit['logo_base64']) ? [
                        'data' => $kopUnit['logo_base64'],
                        'w' => (float) ($logoLeftMeta['w'] ?? round(((int) ($kopUnit['logo_width'] ?? 58)) / 37.795, 2)),
                        'h' => (float) ($logoLeftMeta['h'] ?? 0),
                        'x' => (float) ($logoLeftMeta['x'] ?? round(((int) ($kopUnit['logo_x'] ?? 0)) / 37.795, 2)),
                        'y' => (float) ($logoLeftMeta['y'] ?? round(((int) ($kopUnit['logo_y'] ?? 0)) / 37.795, 2)),
                        'wrap' => (string) ($logoLeftMeta['wrap'] ?? 'inline'),
                        'lock' => (bool) ($logoLeftMeta['lock'] ?? true),
                        'crop' => is_array($logoLeftMeta['crop'] ?? null) ? $logoLeftMeta['crop'] : ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0],
                    ] : null,
                    'logoRight' => ! empty($kopUnit['logo_kanan_base64']) ? [
                        'data' => $kopUnit['logo_kanan_base64'],
                        'w' => (float) ($logoRightMeta['w'] ?? round(((int) ($kopUnit['logo_kanan_width'] ?? 58)) / 37.795, 2)),
                        'h' => (float) ($logoRightMeta['h'] ?? 0),
                        'x' => (float) ($logoRightMeta['x'] ?? 0),
                        'y' => (float) ($logoRightMeta['y'] ?? 0),
                        'wrap' => (string) ($logoRightMeta['wrap'] ?? 'inline'),
                        'lock' => (bool) ($logoRightMeta['lock'] ?? true),
                        'crop' => is_array($logoRightMeta['crop'] ?? null) ? $logoRightMeta['crop'] : ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0],
                    ] : null,
                    'garis' => [
                        'gaya' => (string) ($kopUnit['garis_gaya'] ?? $hf['garis_gaya'] ?? 'tebal_tipis'),
                        'atas' => (int) ($kopUnit['garis_atas_px'] ?? $hf['garis_atas_px'] ?? 3),
                        'bawah' => (int) ($kopUnit['garis_bawah_px'] ?? $hf['garis_bawah_px'] ?? 1),
                        'jarak' => (int) ($kopUnit['garis_jarak_px'] ?? $hf['garis_jarak_px'] ?? 2),
                        'warna' => (string) ($kopUnit['garis_warna'] ?? $hf['garis_warna'] ?? '#000000'),
                        'kiri' => (int) ($kopUnit['garis_kiri_px'] ?? $hf['garis_kiri_px'] ?? 0),
                        'lebar' => (int) ($kopUnit['garis_lebar_pct'] ?? $hf['garis_lebar_pct'] ?? 100),
                    ],
                    'bismillah' => [
                        'show' => array_key_exists('bismillah_show', $kopUnit) ? (bool) $kopUnit['bismillah_show'] : (bool) ($hf['tampilkan_bismillah'] ?? true),
                        'size' => (int) ($kopUnit['bismillah_size_pt'] ?? ($hf['bismillah_size_pt'] ?? 22)),
                        'data' => $kopUnit['bismillah_base64'] ?? ($hf['bismillah_base64'] ?? null),
                        'w' => (float) ($kopUnit['bismillah_width_cm'] ?? round(((int) ($hf['bismillah_width'] ?? 200)) / 37.795, 2)),
                    ],
                ],
                'numbering' => [
                    'pattern' => (string) ($penomoranUnit['pola_khusus'][$jenis] ?? $penomoranUnit['pola_umum'] ?? '{urut}/{kode}/{instansi}/{bulan}/{tahun}'),
                    'digits' => (int) ($penomoranUnit['digit'] ?? 3),
                    'internal' => (string) ($penomoranUnit['kode_internal'] ?? 'A'),
                    'external' => (string) ($penomoranUnit['kode_eksternal'] ?? 'B'),
                    'showHijri' => (bool) ($penomoranUnit['tampilkan_hijriah'] ?? true),
                    'hijriOffset' => (int) ($penomoranUnit['koreksi_hijriah'] ?? 0),
                ],
                'template' => (static function () use ($jenis, $jenisDef, $konten): array {
                    $defSignLayout = [
                        'rightStart' => (float) ($jenisDef['blok_kanan_cm'] ?? 9.8),
                        'leftIndent' => (float) ($jenisDef['jorok_kiri_cm'] ?? 0),
                        'gap' => (float) ($jenisDef['tinggi_ttd_cm'] ?? 2.2),
                    ];
                    $defSpacing = [
                        'bismKop' => round((float) ($jenisDef['jarak_naskah']['bismillah'] ?? 2) * 2) / 2,
                        'judulBism' => round((float) ($jenisDef['jarak_naskah']['judul'] ?? 0) * 2) / 2,
                        'nomorJudul' => round((float) ($jenisDef['jarak_naskah']['nomor'] ?? 4) * 2) / 2,
                        'tentangNomor' => round((float) ($jenisDef['jarak_naskah']['tentang'] ?? 6) * 2) / 2,
                        'garisTentang' => round((float) ($jenisDef['jarak_naskah']['garis'] ?? 6) * 2) / 2,
                        'isiGaris' => round((float) ($jenisDef['jarak_naskah']['isi'] ?? 6) * 2) / 2,
                        'isiNomor' => 14.0,
                    ];
                    $savedSign = is_array($konten['rt_sign_layout'] ?? null) ? $konten['rt_sign_layout'] : [];
                    $savedSp = is_array($konten['rt_spacing'] ?? null) ? $konten['rt_spacing'] : [];

                    return [
                        'key' => $jenis,
                        'signLayout' => [
                            'rightStart' => isset($savedSign['rightStart']) ? (float) $savedSign['rightStart'] : $defSignLayout['rightStart'],
                            'leftIndent' => isset($savedSign['leftIndent']) ? (float) $savedSign['leftIndent'] : $defSignLayout['leftIndent'],
                            'gap' => isset($savedSign['gap']) ? (float) $savedSign['gap'] : $defSignLayout['gap'],
                        ],
                        'spacing' => [
                            'bismKop' => isset($savedSp['bismKop']) ? round((float) $savedSp['bismKop'] * 2) / 2 : $defSpacing['bismKop'],
                            'judulBism' => isset($savedSp['judulBism']) ? round((float) $savedSp['judulBism'] * 2) / 2 : $defSpacing['judulBism'],
                            'nomorJudul' => isset($savedSp['nomorJudul']) ? round((float) $savedSp['nomorJudul'] * 2) / 2 : $defSpacing['nomorJudul'],
                            'tentangNomor' => isset($savedSp['tentangNomor']) ? round((float) $savedSp['tentangNomor'] * 2) / 2 : $defSpacing['tentangNomor'],
                            'garisTentang' => isset($savedSp['garisTentang']) ? round((float) $savedSp['garisTentang'] * 2) / 2 : $defSpacing['garisTentang'],
                            'isiGaris' => isset($savedSp['isiGaris']) ? round((float) $savedSp['isiGaris'] * 2) / 2 : $defSpacing['isiGaris'],
                            'isiNomor' => isset($savedSp['isiNomor']) ? round((float) $savedSp['isiNomor'] * 2) / 2 : $defSpacing['isiNomor'],
                        ],
                        'defaults' => [
                            'signLayout' => $defSignLayout,
                            'spacing' => $defSpacing,
                            'salamGap' => round(max(0.0, min(8.0, (float) ($jenisDef['baris_kosong_kepada'] ?? 5))) * 2) / 2,
                            'spasiBefore' => round((float) ($jenisDef['spasi_sebelum_pt'] ?? 0) * 2) / 2,
                            'spasiAfter' => round((float) ($jenisDef['spasi_sesudah_pt'] ?? 6) * 2) / 2,
                        ],
                    ];
                })(),
            ],
            'sumberData' => $sumberDataSistem,
            'profilPembuat' => $profilPembuat,
            'routes' => [
                'kembali' => $urlKembali,
                'simpan' => route('workspace.editor.simpan', ['jenis' => $jenis]),
                'ambilNomor' => route('workspace.ambil-nomor'),
                'unggahGambar' => route('workspace.unggah-gambar'),
                'sumberData' => route('workspace.sumber-data'),
                'pdf' => route('workspace.editor.pdf', ['jenis' => $jenis]),
                'docx' => route('workspace.editor.docx', ['jenis' => $jenis]),
                'csv' => route('workspace.editor.csv', ['jenis' => $jenis]),
                'txt' => route('workspace.editor.txt', ['jenis' => $jenis]),
            ],
        ];
    }

    private function unitDefaultUntukPeran(string $peran): string
    {
        return match ($peran) {
            User::ROLE_ADMIN_PA => WorkspaceDokumen::UNIT_PA,
            User::ROLE_KOMISARIAT, User::ROLE_KADER => WorkspaceDokumen::UNIT_KOMISARIAT,
            default => WorkspaceDokumen::UNIT_BPL,
        };
    }

    private function tahapLk1BolehDiedit(int $tahap, string $status): bool
    {
        return match ($tahap) {
            1 => in_array($status, [PengajuanLk1::STATUS_DRAF, PengajuanLk1::STATUS_REVISI_AJUAN], true),
            2 => in_array($status, [PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR1, PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR1], true),
            3 => in_array($status, [PengajuanLk1::STATUS_RAKOR1_DISETUJUI, PengajuanLk1::STATUS_REVISI_HASIL_RAKOR1], true),
            4 => in_array($status, [PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2, PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR2], true),
            5 => in_array($status, [PengajuanLk1::STATUS_RAKOR2_DISETUJUI, PengajuanLk1::STATUS_REVISI_HASIL_RAKOR2], true),
            8 => in_array($status, [PengajuanLk1::STATUS_BERJALAN, PengajuanLk1::STATUS_REVISI_LAPORAN], true),
            default => false,
        };
    }

    private function otorisasiAkses(string $peran, string $jenis, string $sumberTipe, int $sumberId, ?User $user = null, bool $untukTulis = false): void
    {
        $sumberValid = [
            WorkspaceDokumen::SUMBER_TEMPLATE,
            WorkspaceDokumen::SUMBER_MANDIRI,
            WorkspaceDokumen::SUMBER_SK_LK1,
            WorkspaceDokumen::SUMBER_SURAT_MANDAT,
            WorkspaceDokumen::SUMBER_SURAT_MASUK,
            WorkspaceDokumen::SUMBER_AGENDA,
            WorkspaceDokumen::SUMBER_PENGAJUAN_LK1,
            WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            WorkspaceDokumen::SUMBER_BALASAN_DELEGASI,
            WorkspaceDokumen::SUMBER_SK_KELULUSAN,
            WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN,
        ];
        if (! in_array($sumberTipe, $sumberValid, true)) {
            abort(404);
        }

        if ($peran === User::ROLE_KADER) {
            abort(403, 'Menu Workspace tidak tersedia untuk peran Kader.');
        }

        // Balasan Pengajuan Delegasi antar Komisariat (tulis khusus Komisariat pengirim; baca untuk Komisariat penyelenggara & Admin Pembinaan Anggota/SA)
        if ($sumberTipe === WorkspaceDokumen::SUMBER_BALASAN_DELEGASI && $sumberId > 0) {
            $balasan = BalasanDelegasiLk1::with('pengajuan')->findOrFail($sumberId);
            if ($peran === User::ROLE_KOMISARIAT && $user && (int) $balasan->komisariat_pengirim_id === (int) $user->komisariat_id) {
                return;
            }
            if (! $untukTulis) {
                if ($peran === User::ROLE_KOMISARIAT && $user && (int) ($balasan->pengajuan?->komisariat_id ?? 0) === (int) $user->komisariat_id) {
                    return;
                }
                if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
                    return;
                }
            }
            abort(403, 'Anda tidak berwenang mengakses atau mengubah surat balasan delegasi ini.');
        }

        // Balasan Surat Masuk (khusus Admin BPL & Super Admin)
        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MASUK && $sumberId > 0) {
            SuratMasuk::findOrFail($sumberId);
            if (in_array($peran, [User::ROLE_ADMIN_BPL, User::ROLE_SUPER_ADMIN], true)) {
                return;
            }
            abort(403, 'Hanya Admin BPL atau Super Admin yang berwenang menyusun surat balasan untuk Surat Masuk.');
        }

        // Dokumen tahapan LK I (tulis khusus Komisariat pemilik saat tahap terbuka; baca untuk Admin Pembinaan Anggota/BPL/SA non-draf)
        if ($sumberTipe === WorkspaceDokumen::SUMBER_DOKUMEN_LK1) {
            $slotInfo = WorkspaceDokumen::decodeSlotLk1($sumberId);
            if (! $slotInfo || $slotInfo['jenis'] !== $jenis) {
                abort(404);
            }
            if ($slotInfo['slot'] === 'proposal_lk1') {
                abort(403, 'Proposal Kegiatan LK I hanya diunggah dalam format PDF pada tahap Pendukung Rakor 1 (tidak melalui Workspace).');
            }
            $pengajuan = PengajuanLk1::findOrFail($slotInfo['pengajuan_id']);
            if ($peran === User::ROLE_KOMISARIAT && $user && (int) $pengajuan->komisariat_id === (int) $user->komisariat_id) {
                if ($slotInfo['slot'] === 'laporan_pelaksanaan' && ! $pengajuan->semuaSyaratPenyelesaianTerpenuhi()) {
                    abort(403, 'Berita Acara Pelaksanaan LK I baru dapat diakses setelah seluruh 4 syarat penyelesaian LK I terpenuhi.');
                }
                if ($untukTulis && ! $this->tahapLk1BolehDiedit((int) $slotInfo['tahap'], $pengajuan->status)) {
                    abort(403, 'Dokumen pada tahap ini sedang ditinjau atau sudah selesai sehingga tidak dapat diubah.');
                }

                return;
            }
            if (! $untukTulis && $pengajuan->status !== PengajuanLk1::STATUS_DRAF
                && in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
                return;
            }
            abort(403, 'Anda tidak berwenang mengakses atau mengubah dokumen pengajuan LK I ini.');
        }

        // SK Kelulusan LK I (tulis khusus Koordinator MoT aktif setelah penilaian dikunci; baca untuk Admin/SA)
        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_KELULUSAN && $sumberId > 0) {
            if ($jenis !== WorkspaceDokumen::JENIS_SK_KELULUSAN) {
                abort(404);
            }
            $pengajuan = PengajuanLk1::with('sk')->findOrFail($sumberId);
            if ($peran === User::ROLE_INSTRUKTUR && $user && $pengajuan->peranInstrukturMot((int) $user->kader_id) === 'koordinator') {
                if (! $pengajuan->aksesMotAktif()) {
                    abort(403, 'Akses MoT untuk pelaksanaan LK I ini sudah tidak aktif.');
                }
                if ($pengajuan->penilaian_dikunci_at === null) {
                    abort(403, 'Kunci penilaian & kelulusan peserta terlebih dahulu sebelum menyusun SK Kelulusan LK I.');
                }

                return;
            }
            if (! $untukTulis && in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_BPL, User::ROLE_ADMIN_PA], true)) {
                return;
            }
            abort(403, 'Hanya Koordinator MoT yang berwenang menyusun atau melampirkan SK Kelulusan LK I.');
        }

        // Lampiran Agenda (pembuat agenda, pemateri aktif, Admin Pembinaan Anggota/BPL sesuai bidang rapat harian, SA)
        if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN && $sumberId > 0) {
            $agenda = Agenda::findOrFail($sumberId);
            if ($untukTulis && in_array($agenda->status, [Agenda::STATUS_SELESAI, Agenda::STATUS_DIBATALKAN, Agenda::STATUS_DITOLAK], true)) {
                abort(403, 'Lampiran agenda yang sudah selesai, dibatalkan, atau ditolak tidak dapat diubah.');
            }
            if ($peran === User::ROLE_SUPER_ADMIN) {
                return;
            }
            if (in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
                if ($agenda->jenis === Agenda::JENIS_RAPAT_HARIAN && $agenda->pembuat_role !== $peran) {
                    abort(403, 'Rapat Harian bersifat internal bidang terkait.');
                }

                return;
            }
            if ($user && (int) $agenda->pembuat_id === $user->id) {
                return;
            }
            if ($peran === User::ROLE_INSTRUKTUR && $user && $user->kader_id && (int) $agenda->pemateri_kader_id === (int) $user->kader_id) {
                return;
            }
            abort(403, 'Anda tidak berwenang mengubah lampiran agenda ini.');
        }

        if ($peran === User::ROLE_SUPER_ADMIN) {
            return;
        }

        // Dokumen surat mandiri (dibuat lewat Buku Agenda / Surat Baru)
        if ($sumberTipe === WorkspaceDokumen::SUMBER_MANDIRI) {
            if ($sumberId <= 0) {
                abort(404);
            }
            $doc = WorkspaceDokumen::where('jenis', $jenis)
                ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
                ->where('sumber_id', $sumberId)
                ->firstOrFail();

            if ($this->bolehAdminWorkspace($peran)) {
                return;
            }
            if ($user && (int) $doc->created_by === $user->id) {
                return;
            }

            abort(403, 'Anda hanya dapat membuka dokumen surat milik Anda sendiri.');
        }

        // Format baku (template master): hanya Super Admin, Admin Pembinaan Anggota, dan Admin BPL
        if ($sumberTipe === WorkspaceDokumen::SUMBER_TEMPLATE || $sumberId <= 0) {
            if ($this->bolehAdminWorkspace($peran)) {
                return;
            }
            abort(403, 'Pengaturan format baku Workspace hanya dapat diakses oleh pengelola Workspace (Super Admin, Admin Pembinaan Anggota, Admin BPL).');
        }

        // Dokumen terintegrasi modul sistem (ketat sesuai wewenang bidang)
        if ($peran === User::ROLE_ADMIN_BPL) {
            if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)
                && $sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1) {
                return;
            }
            if ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT && $sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT) {
                $mandat = SuratMandat::findOrFail($sumberId);
                if ($mandat->adalahWewenangBpl()) {
                    return;
                }
            }
            if ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA
                && in_array($sumberTipe, [WorkspaceDokumen::SUMBER_AGENDA, WorkspaceDokumen::SUMBER_PENGAJUAN_LK1], true)) {
                if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA) {
                    $agCek = Agenda::findOrFail($sumberId);
                    if ($agCek->jenis === Agenda::JENIS_RAPAT_HARIAN && $agCek->pembuat_role !== User::ROLE_ADMIN_BPL) {
                        abort(403, 'Rapat Harian bersifat internal bidang terkait.');
                    }
                }

                return;
            }

            abort(403, 'Anda tidak berwenang membuka dokumen ini di Workspace.');
        }

        if ($peran === User::ROLE_ADMIN_PA) {
            if ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT && $sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT) {
                $mandat = SuratMandat::findOrFail($sumberId);
                if (! $mandat->adalahWewenangBpl()) {
                    return;
                }
            }
            if ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA
                && in_array($sumberTipe, [WorkspaceDokumen::SUMBER_AGENDA, WorkspaceDokumen::SUMBER_PENGAJUAN_LK1], true)) {
                if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA) {
                    $agCek = Agenda::findOrFail($sumberId);
                    if ($agCek->jenis === Agenda::JENIS_RAPAT_HARIAN && $agCek->pembuat_role !== User::ROLE_ADMIN_PA) {
                        abort(403, 'Rapat Harian bersifat internal bidang terkait.');
                    }
                }

                return;
            }

            abort(403, 'Anda tidak berwenang membuka dokumen ini di Workspace.');
        }

        if ($peran === User::ROLE_INSTRUKTUR && $jenis === WorkspaceDokumen::JENIS_BERITA_ACARA && $sumberTipe === WorkspaceDokumen::SUMBER_AGENDA && $user) {
            $agenda = Agenda::findOrFail($sumberId);
            if ((int) $agenda->pembuat_id === $user->id || ($user->kader_id && (int) $agenda->pemateri_kader_id === (int) $user->kader_id)) {
                return;
            }
        }

        abort(403, 'Anda tidak berwenang membuka dokumen ini di Workspace.');
    }

    /**
     * Kumpulkan daftar Buku Agenda gabungan (dokumen mandiri + dokumen sistem terintegrasi) sesuai unit & peran.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function kumpulkanBukuAgenda(User $user, string $peran, string $unitAktif, bool $bolehAdminWs)
    {
        $items = collect();
        $komId = $this->komisariatIdKonteks($user, $peran);
        $penomoran = $this->rt->konfigurasiPenomoran($unitAktif, $komId);
        $koreksi = (int) ($penomoran['koreksi_hijriah'] ?? 0);
        $jenisMap = collect($this->rt->daftarJenisSurat())->keyBy('id');
        $kembaliBukuAgenda = route('workspace.index', ['unit' => $unitAktif], false);

        // 1. Surat Mandiri Workspace (unit aktif)
        $qMandiri = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->where('unit', $unitAktif)
            ->orderByDesc('updated_at');

        if (! $bolehAdminWs) {
            $qMandiri->where('created_by', $user->id);
        }

        foreach ($qMandiri->limit(120)->get() as $doc) {
            $jDef = $jenisMap->get($doc->jenis);
            $tgl = $doc->tanggal_surat ?: $doc->updated_at;
            $hij = $this->rt->tanggalHijriah($tgl, $koreksi);
            $bodyText = strip_tags((string) ($doc->konten['body_html'] ?? ''));
            $adaTitik = str_contains($bodyText, '....') || str_contains($doc->judul, '...');

            $items->push([
                'doc_id' => $doc->id,
                'sumber_tipe' => $doc->sumber_tipe,
                'jenis' => $doc->jenis,
                'kode' => (string) ($jDef['kode'] ?? WorkspaceDokumen::kodeJenis($doc->jenis)),
                'label_jenis' => (string) ($jDef['nama'] ?? WorkspaceDokumen::labelJenis($doc->jenis)),
                'nomor' => (string) ($doc->nomor_surat ?? ''),
                'tanggal' => $tgl,
                'tanggal_hijriah' => $hij['teks'],
                'perihal' => $doc->judul,
                'sub' => (string) ($doc->konten['kepada'] ?? ''),
                'penanda_tangan' => (string) ($doc->penanda_tangan ?? '-'),
                'status' => $doc->nomor_surat ? 'bernomor' : 'draf',
                'ada_titik' => $adaTitik,
                'diubah_relatif' => $doc->updated_at?->diffForHumans() ?? 'baru saja',
                'bisa_salin' => true,
                'bisa_hapus' => $bolehAdminWs || (int) $doc->created_by === $user->id,
                'url' => route('workspace.editor', [
                    'jenis' => $doc->jenis,
                    'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
                    'id' => $doc->sumber_id,
                    'kembali' => $kembaliBukuAgenda,
                ]),
            ]);
        }

        // 2. Dokumen terintegrasi sistem (tampil di unit BPL / PA sesuai wewenang peran)
        if ($unitAktif === WorkspaceDokumen::UNIT_BPL && in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_BPL], true)) {
            foreach (SkLk1::with('pengajuan.komisariat')->orderByDesc('created_at')->limit(15)->get() as $sk) {
                $wsJenis = $sk->jenis === 'mot' ? WorkspaceDokumen::JENIS_SK_MOT : WorkspaceDokumen::JENIS_SK_SCREENER;
                $hij = $this->rt->tanggalHijriah($sk->created_at, $koreksi);
                $items->push([
                    'doc_id' => null,
                    'sumber_tipe' => WorkspaceDokumen::SUMBER_SK_LK1,
                    'jenis' => $wsJenis,
                    'kode' => 'SK',
                    'label_jenis' => WorkspaceDokumen::labelJenis($wsJenis),
                    'nomor' => (string) ($sk->nomor ?? ''),
                    'tanggal' => $sk->created_at,
                    'tanggal_hijriah' => $hij['teks'],
                    'perihal' => $sk->labelJenis().' — '.($sk->pengajuan?->komisariat?->namaSingkat() ?? '-'),
                    'sub' => 'Terintegrasi LK I',
                    'penanda_tangan' => 'Pengurus BPL',
                    'status' => trim((string) $sk->nomor) !== '' ? 'bernomor' : 'draf',
                    'ada_titik' => false,
                    'diubah_relatif' => $sk->updated_at?->diffForHumans() ?? '-',
                    'bisa_salin' => false,
                    'bisa_hapus' => false,
                    'url' => route('workspace.editor', [
                        'jenis' => $wsJenis,
                        'sumber' => WorkspaceDokumen::SUMBER_SK_LK1,
                        'id' => $sk->id,
                        'kembali' => $kembaliBukuAgenda,
                    ]),
                ]);
            }

            foreach (PengajuanLk1::with('komisariat')->whereNotNull('berita_acara_berkas_id')->orderByDesc('updated_at')->limit(10)->get() as $p) {
                $hij = $this->rt->tanggalHijriah($p->updated_at, $koreksi);
                $items->push([
                    'doc_id' => null,
                    'sumber_tipe' => WorkspaceDokumen::SUMBER_PENGAJUAN_LK1,
                    'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                    'kode' => 'BA',
                    'label_jenis' => 'Berita Acara LK I',
                    'nomor' => '',
                    'tanggal' => $p->updated_at,
                    'tanggal_hijriah' => $hij['teks'],
                    'perihal' => 'Berita Acara LK I — '.($p->komisariat?->namaSingkat() ?? '-'),
                    'sub' => (string) ($p->tempat ?? '-'),
                    'penanda_tangan' => 'MoT / BPL',
                    'status' => 'bernomor',
                    'ada_titik' => false,
                    'diubah_relatif' => $p->updated_at?->diffForHumans() ?? '-',
                    'bisa_salin' => false,
                    'bisa_hapus' => false,
                    'url' => route('workspace.editor', [
                        'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                        'sumber' => WorkspaceDokumen::SUMBER_PENGAJUAN_LK1,
                        'id' => $p->id,
                        'kembali' => $kembaliBukuAgenda,
                    ]),
                ]);
            }
        }

        if ($bolehAdminWs && in_array($unitAktif, [WorkspaceDokumen::UNIT_BPL, WorkspaceDokumen::UNIT_PA], true)) {
            $qMandat = SuratMandat::with('kader.komisariat')->orderByDesc('created_at')->limit(15);
            if ($unitAktif === WorkspaceDokumen::UNIT_BPL) {
                $qMandat->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_BPL);
            } else {
                $qMandat->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_PA);
            }
            foreach ($qMandat->get() as $m) {
                if ($peran === User::ROLE_ADMIN_BPL && ! $m->adalahWewenangBpl()) {
                    continue;
                }
                if ($peran === User::ROLE_ADMIN_PA && $m->adalahWewenangBpl()) {
                    continue;
                }
                $hij = $this->rt->tanggalHijriah($m->created_at, $koreksi);
                $items->push([
                    'doc_id' => null,
                    'sumber_tipe' => WorkspaceDokumen::SUMBER_SURAT_MANDAT,
                    'jenis' => WorkspaceDokumen::JENIS_SURAT_MANDAT,
                    'kode' => 'SM',
                    'label_jenis' => 'Surat Mandat',
                    'nomor' => (string) ($m->nomor_surat ?? ''),
                    'tanggal' => $m->created_at,
                    'tanggal_hijriah' => $hij['teks'],
                    'perihal' => "Surat Mandat {$m->labelJenjang()} — {$m->kader?->nama}",
                    'sub' => ($m->penyelenggara ?? '-').' · '.ucfirst($m->status),
                    'penanda_tangan' => $unitAktif === WorkspaceDokumen::UNIT_BPL ? 'Pengurus BPL' : 'Bidang Pembinaan Anggota',
                    'status' => trim((string) ($m->nomor_surat ?? '')) !== '' ? 'bernomor' : 'draf',
                    'ada_titik' => false,
                    'diubah_relatif' => $m->updated_at?->diffForHumans() ?? '-',
                    'bisa_salin' => false,
                    'bisa_hapus' => false,
                    'url' => route('workspace.editor', [
                        'jenis' => WorkspaceDokumen::JENIS_SURAT_MANDAT,
                        'sumber' => WorkspaceDokumen::SUMBER_SURAT_MANDAT,
                        'id' => $m->id,
                        'kembali' => $kembaliBukuAgenda,
                    ]),
                ]);
            }

            $qAgenda = Agenda::with('pembuat')
                ->where(fn ($q) => $q->whereNotNull('berita_acara_berkas_id')->orWhere('status', Agenda::STATUS_SELESAI))
                ->orderByDesc('tanggal')
                ->limit(15);
            if ($unitAktif === WorkspaceDokumen::UNIT_PA) {
                $qAgenda->where('pembuat_role', User::ROLE_ADMIN_PA);
            } else {
                $qAgenda->where('pembuat_role', '!=', User::ROLE_ADMIN_PA);
            }
            foreach ($qAgenda->get() as $a) {
                $hij = $this->rt->tanggalHijriah($a->tanggal ?: $a->updated_at, $koreksi);
                $items->push([
                    'doc_id' => null,
                    'sumber_tipe' => WorkspaceDokumen::SUMBER_AGENDA,
                    'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                    'kode' => 'BA',
                    'label_jenis' => 'Berita Acara',
                    'nomor' => '',
                    'tanggal' => $a->tanggal ?: $a->updated_at,
                    'tanggal_hijriah' => $hij['teks'],
                    'perihal' => 'Berita Acara: '.$a->judul,
                    'sub' => $a->labelJenis(),
                    'penanda_tangan' => $a->pembuat?->nama ?? 'Pengurus',
                    'status' => $a->berita_acara_berkas_id ? 'bernomor' : 'draf',
                    'ada_titik' => false,
                    'diubah_relatif' => $a->updated_at?->diffForHumans() ?? '-',
                    'bisa_salin' => false,
                    'bisa_hapus' => false,
                    'url' => route('workspace.editor', [
                        'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                        'sumber' => WorkspaceDokumen::SUMBER_AGENDA,
                        'id' => $a->id,
                        'kembali' => $kembaliBukuAgenda,
                    ]),
                ]);
            }
        }

        return $items->sortByDesc(fn (array $r) => $r['tanggal']?->timestamp ?? 0)->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function ekstrakKontenDariRequest(
        Request $request,
        string $jenis,
        string $peran = User::ROLE_SUPER_ADMIN,
        string $sumberTipe = WorkspaceDokumen::SUMBER_TEMPLATE,
        int $sumberId = 0
    ): array {
        $val = $request->validate([
            'konten_json' => ['required', 'string', 'max:1200000'],
        ]);

        $decoded = json_decode($val['konten_json'], true);
        if (! is_array($decoded)) {
            abort(422, 'Format data dokumen Workspace tidak valid.');
        }

        $bawaan = $this->workspace->kontenBawaan($jenis);
        $hasil = [];

        foreach ($bawaan as $kunci => $nilaiDefault) {
            if ($kunci === 'lampiran_rows') {
                continue;
            }
            $hasil[$kunci] = mb_substr(trim((string) ($decoded[$kunci] ?? $nilaiDefault)), 0, 4000);
        }

        if (array_key_exists('lampiran_rows', $bawaan) || is_array($decoded['lampiran_rows'] ?? null)) {
            $rawRows = is_array($decoded['lampiran_rows'] ?? null) ? $decoded['lampiran_rows'] : [];
            $bersih = [];
            foreach (array_slice($rawRows, 0, 200) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
                    $nama = trim((string) ($row['nama'] ?? ''));
                    $peranRow = trim((string) ($row['peran'] ?? ''));
                    if ($nama !== '' || $peranRow !== '') {
                        $bersih[] = ['nama' => mb_substr($nama, 0, 180), 'peran' => mb_substr($peranRow, 0, 120)];
                    }
                } else {
                    $nama = trim((string) ($row['nama'] ?? ''));
                    if ($nama !== '') {
                        $bersih[] = [
                            'nama' => mb_substr($nama, 0, 180),
                            'kolom2' => mb_substr(trim((string) ($row['kolom2'] ?? '')), 0, 120),
                            'kolom3' => mb_substr(trim((string) ($row['kolom3'] ?? '')), 0, 120),
                            'catatan' => mb_substr(trim((string) ($row['catatan'] ?? '')), 0, 400),
                        ];
                    }
                }
            }
            $hasil['lampiran_rows'] = $bersih;
        }

        // Metadata & struktur teks polos Ruang Tulis
        foreach (['nomor', 'kode_instansi', 'perihal', 'kepada', 'judul_dokumen', 'tentang', 'tempat_tetap', 'tanggal_iso', 'tanggal_hijriah', 'tanggal_masehi', 'penanda_tangan_nama', 'baris_lampiran', 'lampiran_ket'] as $kMeta) {
            if (array_key_exists($kMeta, $decoded)) {
                $hasil[$kMeta] = mb_substr(trim((string) $decoded[$kMeta]), 0, 1000);
            }
        }
        if (array_key_exists('body_text', $decoded)) {
            $hasil['body_text'] = mb_substr((string) $decoded['body_text'], 0, 120000);
        }
        if (array_key_exists('lampiran_text', $decoded)) {
            $hasil['lampiran_text'] = mb_substr((string) $decoded['lampiran_text'], 0, 60000);
            $hasil['isi_lampiran_teks'] = $hasil['lampiran_text'];
        }
        if (array_key_exists('lampiran_on', $decoded)) {
            $hasil['lampiran_on'] = (bool) $decoded['lampiran_on'];
        }
        if (is_array($decoded['lampiran_fill'] ?? null)) {
            $hasil['lampiran_fill'] = array_values(array_map(
                static fn ($v): string => mb_substr(trim((string) $v), 0, 500),
                array_slice($decoded['lampiran_fill'], 0, 200)
            ));
        }
        if (array_key_exists('pihak_berwenang_baris', $decoded)) {
            $cleanPb = is_array($decoded['pihak_berwenang_baris'])
                ? $this->rt->normalisasiBarisPihakBerwenang($decoded['pihak_berwenang_baris'])
                : [];
            if ($cleanPb !== []) {
                $hasil['pihak_berwenang_baris'] = $cleanPb;
            } else {
                unset($hasil['pihak_berwenang_baris']);
            }
        }
        if (array_key_exists('perihal_underline', $decoded)) {
            $hasil['perihal_underline'] = (bool) $decoded['perihal_underline'];
        }
        if (array_key_exists('salam_gap', $decoded) && is_numeric($decoded['salam_gap'])) {
            $hasil['salam_gap'] = round(max(0.0, min(8.0, (float) $decoded['salam_gap'])) * 2) / 2;
        }
        if (is_array($decoded['rt_sign_layout'] ?? null)) {
            $sl = $decoded['rt_sign_layout'];
            $cleanSl = array_filter([
                'rightStart' => isset($sl['rightStart']) && is_numeric($sl['rightStart']) ? round(max(4.0, min(16.0, (float) $sl['rightStart'])), 2) : null,
                'leftIndent' => isset($sl['leftIndent']) && is_numeric($sl['leftIndent']) ? round(max(0.0, min(8.0, (float) $sl['leftIndent'])), 2) : null,
                'gap' => isset($sl['gap']) && is_numeric($sl['gap']) ? round(max(1.0, min(5.0, (float) $sl['gap'])), 2) : null,
            ], static fn ($v) => $v !== null);
            if ($cleanSl !== []) {
                $hasil['rt_sign_layout'] = $cleanSl;
            }
        }
        if (is_array($decoded['rt_spacing'] ?? null)) {
            $sp = $decoded['rt_spacing'];
            $cleanSp = [];
            foreach (['bismKop', 'judulBism', 'nomorJudul', 'tentangNomor', 'garisTentang', 'isiGaris', 'isiNomor'] as $spKey) {
                if (isset($sp[$spKey]) && is_numeric($sp[$spKey])) {
                    $cleanSp[$spKey] = round(max(0.0, min(36.0, (float) $sp[$spKey])) * 2) / 2;
                }
            }
            if ($cleanSp !== []) {
                $hasil['rt_spacing'] = $cleanSp;
            }
        }
        if (is_array($decoded['rt_style'] ?? null)) {
            $cleanStyle = [];
            foreach (['isi', 'kel'] as $sc) {
                if (is_array($decoded['rt_style'][$sc] ?? null)) {
                    $st = $decoded['rt_style'][$sc];
                    $cleanStyle[$sc] = array_filter([
                        'size' => isset($st['size']) && is_numeric($st['size']) ? max(6, min(72, (float) $st['size'])) : null,
                        'color' => isset($st['color']) && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $st['color']) ? (string) $st['color'] : null,
                        'before' => isset($st['before']) && is_numeric($st['before']) ? round(max(0.0, min(72.0, (float) $st['before'])) * 2) / 2 : null,
                        'after' => isset($st['after']) && is_numeric($st['after']) ? round(max(0.0, min(72.0, (float) $st['after'])) * 2) / 2 : null,
                    ], static fn ($v) => $v !== null);
                }
            }
            $hasil['rt_style'] = $cleanStyle;
        }
        if (is_array($decoded['rt_marks'] ?? null)) {
            $cleanMarks = [];
            foreach (['sig1', 'sig2', 'stamp'] as $mk) {
                if (is_array($decoded['rt_marks'][$mk] ?? null)) {
                    $m = $decoded['rt_marks'][$mk];
                    $cleanMarks[$mk] = [
                        'on' => (bool) ($m['on'] ?? false),
                        'x' => max(-15, min(15, round((float) ($m['x'] ?? 0), 2))),
                        'y' => max(-15, min(15, round((float) ($m['y'] ?? 0), 2))),
                        'w' => max(0.5, min(14, round((float) ($m['w'] ?? 3.5), 2))),
                        'custom' => ! empty($m['custom']),
                    ];
                }
            }
            $hasil['rt_marks'] = $cleanMarks;
        }
        if (is_array($decoded['rt_images'] ?? null)) {
            $cleanImgs = [];
            foreach (array_slice($decoded['rt_images'], 0, 20, true) as $imgKey => $imgVal) {
                $k = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $imgKey);
                if ($k === '' || ! is_array($imgVal)) {
                    continue;
                }
                $src = trim((string) ($imgVal['data'] ?? ''));
                if (preg_match('/^(\/workspace\/aset\/\d+|data:image\/(png|jpeg|jpg|webp|gif);base64,[A-Za-z0-9+\/=]+)$/', $src) === 1) {
                    $cleanImgs[$k] = [
                        'data' => $src,
                        'w' => max(1, min(3000, (int) ($imgVal['w'] ?? 600))),
                        'h' => max(1, min(3000, (int) ($imgVal['h'] ?? 400))),
                    ];
                }
            }
            $hasil['rt_images'] = $cleanImgs;
        }
        if (is_array($decoded['sumber_terhubung'] ?? null)) {
            $stRaw = $decoded['sumber_terhubung'];
            $hasil['sumber_terhubung'] = array_filter([
                'tipe' => mb_substr(preg_replace('/[^a-z0-9_]/', '', (string) ($stRaw['tipe'] ?? '')), 0, 30),
                'id' => max(0, (int) ($stRaw['id'] ?? 0)),
                'label' => mb_substr(trim((string) ($stRaw['label'] ?? '')), 0, 180),
                'pengajuan_id' => isset($stRaw['pengajuan_id']) ? max(0, (int) $stRaw['pengajuan_id']) : null,
                'materi_key' => isset($stRaw['materi_key']) ? mb_substr(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $stRaw['materi_key']), 0, 120) : null,
                'judul' => isset($stRaw['judul']) ? mb_substr(trim((string) $stRaw['judul']), 0, 180) : null,
                'kategori' => isset($stRaw['kategori']) ? mb_substr(preg_replace('/[^a-z_]/', '', (string) $stRaw['kategori']), 0, 30) : null,
            ], static fn ($v) => $v !== null);
        }

        $rawLayout = is_array($decoded['layout'] ?? null) ? $decoded['layout'] : [];
        $fontSize = max(8, min(16, (float) ($rawLayout['font_size'] ?? 11)));
        $lineHeight = max(1.0, min(3.0, round((float) ($rawLayout['line_height'] ?? 1.5), 2)));
        $rawFont = (string) ($rawLayout['font_family'] ?? 'serif');
        $fontFamily = in_array($rawFont, ['serif', 'times', 'bookman', 'sans', 'arial', 'calibri', 'tahoma', 'mono'], true) ? $rawFont : 'serif';
        $rawPaper = strtolower((string) ($rawLayout['paper_size'] ?? 'legal'));
        if ($rawPaper === 'f4') {
            $rawPaper = 'folio';
        }
        $paperSize = in_array($rawPaper, ['legal', 'a4', 'folio'], true) ? $rawPaper : 'legal';
        $orientation = ($rawLayout['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
        $gutterPos = ($rawLayout['gutter_pos'] ?? 'left') === 'top' ? 'top' : 'left';
        $rawUnit = (string) ($rawLayout['margin_unit'] ?? 'mm');
        $marginUnit = in_array($rawUnit, ['mm', 'cm', 'in'], true) ? $rawUnit : 'mm';
        $rawKop = (string) ($rawLayout['kop_tipe'] ?? '');
        $sumberTerkunciKop = in_array($sumberTipe, [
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
        if ($sumberTerkunciKop) {
            $kopTipe = $this->workspace->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId);
        } elseif (! $this->bolehPilihSemuaUnit($peran)) {
            $kopTipe = $this->unitDefaultUntukPeran($peran);
        } else {
            $kopTipe = in_array($rawKop, WorkspaceDokumen::SEMUA_UNIT, true)
                ? $rawKop
                : $this->workspace->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId);
        }

        $judulSize = isset($rawLayout['judul_size']) && is_numeric($rawLayout['judul_size'])
            ? max(10.0, min(20.0, round((float) $rawLayout['judul_size'], 1)))
            : null;
        $align = in_array((string) ($rawLayout['align'] ?? ''), ['justify', 'left'], true)
            ? (string) $rawLayout['align']
            : null;
        $indentCm = isset($rawLayout['indent_cm']) && is_numeric($rawLayout['indent_cm'])
            ? max(0.0, min(3.0, round((float) $rawLayout['indent_cm'], 2)))
            : null;
        $gapPt = isset($rawLayout['gap_pt']) && is_numeric($rawLayout['gap_pt'])
            ? max(0, min(24, (int) $rawLayout['gap_pt']))
            : null;

        $hasil['layout'] = array_filter([
            'paper_size' => $paperSize,
            'orientation' => $orientation,
            'font_size' => $fontSize,
            'judul_size' => $judulSize,
            'line_height' => $lineHeight,
            'font_family' => $fontFamily,
            'align' => $align,
            'indent_cm' => $indentCm,
            'gap_pt' => $gapPt,
            'margin_top' => max(2.0, min(60.0, round((float) ($rawLayout['margin_top'] ?? 18), 1))),
            'margin_right' => max(2.0, min(60.0, round((float) ($rawLayout['margin_right'] ?? 20), 1))),
            'margin_bottom' => max(2.0, min(60.0, round((float) ($rawLayout['margin_bottom'] ?? 18), 1))),
            'margin_left' => max(2.0, min(60.0, round((float) ($rawLayout['margin_left'] ?? 20), 1))),
            'gutter' => max(0.0, min(30.0, round((float) ($rawLayout['gutter'] ?? 0), 1))),
            'gutter_pos' => $gutterPos,
            'margin_unit' => $marginUnit,
            'kop_tipe' => $kopTipe,
        ], static fn ($v) => $v !== null);

        // Terapkan Kunci Format server-side jika Admin mengaktifkan "Kunci format untuk semua pengguna" dan user non-admin
        $pedomanCfg = $this->rt->pedomanFormat();
        if (! empty($pedomanCfg['kunci_format']) && ! $this->bolehAdminWorkspace($peran)) {
            $pedLayout = $this->rt->pedomanKeLayout($this->rt->pedomanUntukJenis($jenis));
            $hasil['layout'] = array_merge($hasil['layout'], $pedLayout, ['kop_tipe' => $kopTipe]);
        }

        // Referensi & Sitasi
        $rawRef = is_array($decoded['referensi'] ?? null) ? $decoded['referensi'] : [];
        $refBersih = [];
        foreach (array_slice($rawRef, 0, 100) as $r) {
            if (! is_array($r)) {
                continue;
            }
            $judulRef = trim((string) ($r['judul'] ?? ''));
            if ($judulRef === '') {
                continue;
            }
            $refBersih[] = [
                'id' => mb_substr(trim((string) ($r['id'] ?? uniqid('ref_'))), 0, 40),
                'tipe' => mb_substr(trim((string) ($r['tipe'] ?? 'Dokumen')), 0, 40),
                'penulis' => mb_substr(trim((string) ($r['penulis'] ?? '-')), 0, 140),
                'tahun' => mb_substr(trim((string) ($r['tahun'] ?? '')), 0, 20),
                'judul' => mb_substr($judulRef, 0, 260),
                'sumber' => mb_substr(trim((string) ($r['sumber'] ?? '')), 0, 200),
            ];
        }
        $hasil['referensi'] = $refBersih;

        // Catatan Revisi
        $rawRev = is_array($decoded['revisi'] ?? null) ? $decoded['revisi'] : [];
        $revBersih = [];
        foreach (array_slice($rawRev, 0, 100) as $rv) {
            if (! is_array($rv)) {
                continue;
            }
            $catatanRev = trim((string) ($rv['catatan'] ?? ''));
            if ($catatanRev === '') {
                continue;
            }
            $revBersih[] = [
                'id' => mb_substr(trim((string) ($rv['id'] ?? uniqid('rev_'))), 0, 40),
                'bagian' => mb_substr(trim((string) ($rv['bagian'] ?? 'Umum')), 0, 100),
                'catatan' => mb_substr($catatanRev, 0, 800),
                'penulis' => mb_substr(trim((string) ($rv['penulis'] ?? 'Pengurus')), 0, 120),
                'peran' => mb_substr(trim((string) ($rv['peran'] ?? $peran)), 0, 40),
                'waktu' => mb_substr(trim((string) ($rv['waktu'] ?? now()->format('d/m/Y H:i').' WIB')), 0, 40),
                'selesai' => (bool) ($rv['selesai'] ?? false),
            ];
        }
        $hasil['revisi'] = $revBersih;

        if (array_key_exists('body_html', $decoded)) {
            $hasil['body_html'] = $this->workspace->sanitasiHtml((string) $decoded['body_html']);
            $hasil['footer_di_kanvas'] = true;
        }
        if (array_key_exists('lampiran_html', $decoded)) {
            $hasil['lampiran_html'] = $this->workspace->sanitasiHtml((string) $decoded['lampiran_html']);
        }

        return $this->workspace->pastikanHtmlTerisi($jenis, $hasil, false, $kopTipe);
    }

    /**
     * Cek apakah dokumen sumber ini sudah memiliki berkas PDF yang tertaut (agar edit lanjutan ikut memperbarui PDF).
     */
    private function sudahPunyaBerkasTerlampir(string $sumberTipe, int $sumberId): bool
    {
        if ($sumberId <= 0) {
            return false;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_DOKUMEN_LK1) {
            $slotInfo = WorkspaceDokumen::decodeSlotLk1($sumberId);
            if (! $slotInfo) {
                return false;
            }

            return DokumenTahap::where('pengajuan_id', $slotInfo['pengajuan_id'])
                ->where('jenis', $slotInfo['slot'])
                ->whereNotNull('berkas_id')
                ->exists();
        }

        return match ($sumberTipe) {
            WorkspaceDokumen::SUMBER_SK_KELULUSAN => PengajuanLk1::whereKey($sumberId)->whereNotNull('sk_kelulusan_berkas_id')->exists(),
            WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN => Agenda::whereKey($sumberId)->whereNotNull('lampiran_berkas_id')->exists(),
            WorkspaceDokumen::SUMBER_SURAT_MASUK => SuratMasuk::whereKey($sumberId)->whereNotNull('berkas_balasan_id')->exists(),
            WorkspaceDokumen::SUMBER_BALASAN_DELEGASI => BalasanDelegasiLk1::whereKey($sumberId)->whereNotNull('berkas_id')->exists(),
            WorkspaceDokumen::SUMBER_SURAT_MANDAT => SuratMandat::whereKey($sumberId)->whereNotNull('berkas_id')->exists(),
            WorkspaceDokumen::SUMBER_SK_LK1 => SkLk1::whereKey($sumberId)->whereNotNull('pdf_berkas_id')->exists(),
            WorkspaceDokumen::SUMBER_AGENDA => Agenda::whereKey($sumberId)->whereNotNull('berita_acara_berkas_id')->exists(),
            WorkspaceDokumen::SUMBER_PENGAJUAN_LK1 => PengajuanLk1::whereKey($sumberId)->whereNotNull('berita_acara_berkas_id')->exists(),
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $konten
     */
    private function sinkronPdfSumberNyata(
        string $jenis,
        string $sumberTipe,
        int $sumberId,
        array $konten,
        User $user,
        string $peran,
        bool $paksaLampirkan = false,
        bool $terbitkanMandat = false,
        ?int $komisariatId = null,
        bool $kirimNotif = true
    ): ?Berkas {
        if ($sumberId <= 0 || ! $paksaLampirkan) {
            return null;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_DOKUMEN_LK1) {
            $slotInfo = WorkspaceDokumen::decodeSlotLk1($sumberId);
            if (! $slotInfo) {
                return null;
            }
            $pengajuan = PengajuanLk1::with('komisariat')->find($slotInfo['pengajuan_id']);
            if (! $pengajuan) {
                return null;
            }
            $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, WorkspaceDokumen::UNIT_KOMISARIAT, (int) $pengajuan->komisariat_id);
            $fallbackNama = trim(($slotInfo['label'] ?? $slotInfo['slot']).' '.($pengajuan->komisariat?->namaSingkat() ?? ''));
            $namaFile = $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', $fallbackNama);
            $baru = $this->berkasService->simpanDariKonten($pdfBytes, $namaFile, 'application/pdf', 'pdf', $user);

            $berkasLama = null;
            DB::transaction(function () use ($pengajuan, $slotInfo, $baru, &$berkasLama): void {
                $terkunci = PengajuanLk1::whereKey($pengajuan->id)->lockForUpdate()->first();
                if (! $terkunci) {
                    return;
                }
                $lama = $terkunci->dokumenTahap()->where('jenis', $slotInfo['slot'])->first();
                if ($lama) {
                    $berkasLama = $lama->berkas;
                    $lama->update(['tahap' => $slotInfo['tahap'], 'berkas_id' => $baru->id]);
                } else {
                    DokumenTahap::create([
                        'pengajuan_id' => $terkunci->id,
                        'tahap' => $slotInfo['tahap'],
                        'jenis' => $slotInfo['slot'],
                        'berkas_id' => $baru->id,
                    ]);
                }
            });
            if ($berkasLama && $berkasLama->id !== $baru->id) {
                $this->berkasService->hapusJikaTidakDipakai($berkasLama);
            }

            return $baru;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_KELULUSAN) {
            $pengajuan = PengajuanLk1::with('komisariat')->find($sumberId);
            if (! $pengajuan || $pengajuan->penilaian_dikunci_at === null) {
                return null;
            }
            $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, WorkspaceDokumen::UNIT_BPL);
            $fallbackSk = 'SK Kelulusan LK I '.($pengajuan->komisariat?->namaSingkat() ?? 'Komisariat');
            $lama = $pengajuan->skKelulusanBerkas;
            $baru = $this->berkasService->simpanDariKonten($pdfBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', $fallbackSk), 'application/pdf', 'pdf', $user);

            DB::transaction(function () use ($pengajuan, $baru): void {
                $pengajuan->update(['sk_kelulusan_berkas_id' => $baru->id]);
                $kaderIds = $pengajuan->penilaian()->where('lulus', true)->whereNotNull('kader_id')->pluck('kader_id');
                Sertifikat::whereIn('kader_id', $kaderIds)
                    ->where('jenjang', 'LK I')
                    ->where('status', 'sk_kelulusan')
                    ->update(['berkas_id' => $baru->id]);
            });
            if ($lama && $lama->id !== $baru->id) {
                $this->berkasService->hapusJikaTidakDipakai($lama);
            }

            if ($kirimNotif) {
                $namaKom = $pengajuan->komisariat?->nama ?? 'Komisariat';
                $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_PA, "Koordinator MoT telah menerbitkan SK Kelulusan LK I {$namaKom} lewat Workspace. Tersedia di Arsip Dokumen.", '/arsip');
                $this->notifikasi->kirimKeKomisariat($pengajuan->komisariat_id, 'SK Kelulusan LK I telah diterbitkan Koordinator MoT. Silakan unggah Sertifikat LK I bagi seluruh kader lulus dan kirim Laporan Pelaksanaan.', '/pengajuan-lk1');
            }

            return $baru;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN) {
            $agenda = Agenda::find($sumberId);
            if (! $agenda) {
                return null;
            }
            $kopUnit = match ($agenda->pembuat_role) {
                User::ROLE_ADMIN_PA => WorkspaceDokumen::UNIT_PA,
                User::ROLE_KOMISARIAT => WorkspaceDokumen::UNIT_KOMISARIAT,
                default => WorkspaceDokumen::UNIT_BPL,
            };
            $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, $kopUnit, $komisariatId);
            $lama = $agenda->lampiran;
            $baru = $this->berkasService->simpanDariKonten($pdfBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', 'Lampiran '.$agenda->judul), 'application/pdf', 'pdf', $user);
            $agenda->update(['lampiran_berkas_id' => $baru->id]);
            if ($lama && $lama->id !== $baru->id) {
                $this->berkasService->hapusJikaTidakDipakai($lama);
            }

            return $baru;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MASUK) {
            $surat = SuratMasuk::find($sumberId);
            if (! $surat) {
                return null;
            }
            $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, WorkspaceDokumen::UNIT_BPL);
            $lama = $surat->berkasBalasan;
            $baru = $this->berkasService->simpanDariKonten($pdfBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', 'Balasan '.($surat->perihal ?: $surat->dari)), 'application/pdf', 'pdf', $user);
            $surat->update(['berkas_balasan_id' => $baru->id]);
            if ($lama && $lama->id !== $baru->id) {
                $this->berkasService->hapusJikaTidakDipakai($lama);
            }

            return $baru;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_BALASAN_DELEGASI) {
            $balasan = BalasanDelegasiLk1::with(['pengajuan.komisariat', 'komisariatPengirim', 'berkas'])->find($sumberId);
            if (! $balasan) {
                return null;
            }
            $komPengirimId = (int) $balasan->komisariat_pengirim_id;
            $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, WorkspaceDokumen::UNIT_KOMISARIAT, $komPengirimId);
            $lama = $balasan->berkas;
            $baru = $this->berkasService->simpanDariKonten($pdfBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', 'Balasan Delegasi '.($balasan->komisariatPengirim?->namaSingkat() ?? 'Komisariat')), 'application/pdf', 'pdf', $user);
            $updateBalasan = ['berkas_id' => $baru->id];
            if (! $balasan->dikirim_at || $kirimNotif) {
                $updateBalasan['dikirim_at'] = now();
            }
            $balasan->update($updateBalasan);
            if ($lama && $lama->id !== $baru->id) {
                $this->berkasService->hapusJikaTidakDipakai($lama);
            }

            // Kirim notifikasi langsung ke Komisariat penyelenggara LK I
            if ($kirimNotif && $balasan->pengajuan?->komisariat_id) {
                $jmlKader = count((array) $balasan->kader_ids);
                $namaPengirim = $balasan->komisariatPengirim?->nama ?? 'Komisariat';
                $this->notifikasi->kirimKeKomisariat(
                    (int) $balasan->pengajuan->komisariat_id,
                    "Balasan Pengajuan Delegasi LK I diterima dari {$namaPengirim} ({$jmlKader} kader didelegasikan). Buka tab Pengajuan Delegasi untuk melihat suratnya.",
                    '/pengajuan-lk1?tab=delegasi'
                );
            }

            return $baru;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT) {
            $mandat = SuratMandat::with('kader.akun')->find($sumberId);
            if (! $mandat || $mandat->status === 'ditolak') {
                return null;
            }
            $bolehPutus = ($peran === User::ROLE_ADMIN_BPL && $mandat->adalahWewenangBpl())
                || ($peran === User::ROLE_ADMIN_PA && ! $mandat->adalahWewenangBpl());
            if ($terbitkanMandat && ! $bolehPutus) {
                abort(403, 'Anda tidak berwenang menyetujui dan menerbitkan Surat Mandat ini.');
            }
            if (! $paksaLampirkan && ! $terbitkanMandat && ! $mandat->berkas_id) {
                return null;
            }
            $kopUnit = $mandat->adalahWewenangBpl() ? WorkspaceDokumen::UNIT_BPL : WorkspaceDokumen::UNIT_PA;
            $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, $kopUnit);
            $lama = $mandat->berkas;
            $baru = $this->berkasService->simpanDariKonten($pdfBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', 'Surat Mandat '.$mandat->labelJenjang().' '.($mandat->kader?->nama ?? '')), 'application/pdf', 'pdf', $user);

            $baruDisetujui = $terbitkanMandat && $mandat->status === 'menunggu';
            $update = ['berkas_id' => $baru->id];
            if ($baruDisetujui) {
                $update['status'] = 'disetujui';
                $update['alasan_tolak'] = null;
                $update['diputus_oleh'] = $user->id;
                $update['diputus_at'] = now();
            }
            $mandat->update($update);

            if ($lama && $lama->id !== $baru->id) {
                $this->berkasService->hapusJikaTidakDipakai($lama);
            }

            if ($baruDisetujui && $mandat->kader?->akun) {
                $this->notifikasi->kirimKeUser(
                    $mandat->kader->akun->id,
                    "Permohonan Surat Mandat {$mandat->labelJenjang()} ({$mandat->penyelenggara}) disetujui dan diterbitkan melalui Workspace. File PDF siap diunduh.",
                    '/surat-mandat'
                );
            }

            return $baru;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1) {
            $sk = SkLk1::with('pengajuan.komisariat')->find($sumberId);
            if ($sk) {
                $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, WorkspaceDokumen::UNIT_BPL);
                $fallbackSkLk = ($sk->jenis === 'mot' ? 'SK MoT ' : 'SK Screener ').($sk->pengajuan?->komisariat?->namaSingkat() ?? 'Komisariat');
                $lama = $sk->pdfBerkas;
                $lamaDocx = $sk->docxBerkas;
                $baru = $this->berkasService->simpanDariKonten($pdfBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', $fallbackSkLk), 'application/pdf', 'pdf', $user);

                $updateSk = ['nomor' => ! empty($konten['nomor']) ? (string) $konten['nomor'] : $sk->nomor, 'pdf_berkas_id' => $baru->id];
                try {
                    $hfBpl = $this->workspace->headerFooter(WorkspaceDokumen::UNIT_BPL);
                    $docxBytes = $this->rt->bangunDocxBytes($jenis, $konten, $hfBpl, $this->workspace);
                    $baruDocx = $this->berkasService->simpanDariKonten($docxBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'docx', $fallbackSkLk), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'docx', $user);
                    $updateSk['docx_berkas_id'] = $baruDocx->id;
                } catch (\Throwable) {
                    // PDF tetap tersimpan
                }

                $sk->update($updateSk);
                if ($lama && $lama->id !== $baru->id) {
                    $this->berkasService->hapusJikaTidakDipakai($lama);
                }
                if ($lamaDocx && isset($updateSk['docx_berkas_id']) && $lamaDocx->id !== $updateSk['docx_berkas_id']) {
                    $this->berkasService->hapusJikaTidakDipakai($lamaDocx);
                }

                return $baru;
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA) {
            $agenda = Agenda::with('pembuat')->find($sumberId);
            if ($agenda) {
                $kopUnit = match ($agenda->pembuat_role) {
                    User::ROLE_ADMIN_PA => WorkspaceDokumen::UNIT_PA,
                    User::ROLE_KOMISARIAT => WorkspaceDokumen::UNIT_KOMISARIAT,
                    default => WorkspaceDokumen::UNIT_BPL,
                };
                $komAgenda = $kopUnit === WorkspaceDokumen::UNIT_KOMISARIAT
                    ? ($agenda->pembuat?->komisariat_id ? (int) $agenda->pembuat->komisariat_id : $komisariatId)
                    : null;
                $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, $kopUnit, $komAgenda);
                $lama = $agenda->beritaAcara;
                $baru = $this->berkasService->simpanDariKonten($pdfBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', 'Berita Acara '.$agenda->judul), 'application/pdf', 'pdf', $user);
                $agenda->update(['berita_acara_berkas_id' => $baru->id]);
                if ($lama && $lama->id !== $baru->id) {
                    $this->berkasService->hapusJikaTidakDipakai($lama);
                }

                return $baru;
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_PENGAJUAN_LK1) {
            $pengajuan = PengajuanLk1::with('komisariat')->find($sumberId);
            if ($pengajuan) {
                $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten, WorkspaceDokumen::UNIT_PA);
                $lama = $pengajuan->beritaAcaraBerkas;
                $baru = $this->berkasService->simpanDariKonten($pdfBytes, $this->workspace->namaFileEkspor($jenis, $konten, 'pdf', 'Berita Acara LK I '.($pengajuan->komisariat?->namaSingkat() ?? 'Komisariat')), 'application/pdf', 'pdf', $user);
                $pengajuan->update(['berita_acara_berkas_id' => $baru->id]);
                if ($lama && $lama->id !== $baru->id) {
                    $this->berkasService->hapusJikaTidakDipakai($lama);
                }

                return $baru;
            }
        }

        return null;
    }

    /**
     * @return array<int, array{label: string, url: string, aktif: bool}>
     */
    private function daftarSumberUntukJenis(string $peran, string $jenis, ?User $user = null): array
    {
        $items = [];
        $reqSumber = (string) request()->query('sumber', WorkspaceDokumen::SUMBER_TEMPLATE);
        $reqId = (int) request()->query('id', 0);

        if ($this->bolehAdminWorkspace($peran)) {
            $items[] = [
                'label' => 'Format Baku (Template Master)',
                'url' => route('workspace.editor', ['jenis' => $jenis]),
                'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_TEMPLATE,
            ];
        }

        // Dokumen mandiri jenis ini
        $qM = WorkspaceDokumen::where('jenis', $jenis)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->orderByDesc('updated_at')
            ->limit(15);
        if (! $this->bolehAdminWorkspace($peran) && $user) {
            $qM->where('created_by', $user->id);
        }
        foreach ($qM->get() as $d) {
            $items[] = [
                'label' => $d->judul.($d->nomor_surat ? ' ('.$d->nomor_surat.')' : ' · Draf'),
                'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_MANDIRI, 'id' => $d->sumber_id]),
                'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_MANDIRI && $reqId === (int) $d->sumber_id,
            ];
        }

        if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true) && in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_BPL], true)) {
            $jenisDb = $jenis === WorkspaceDokumen::JENIS_SK_MOT ? 'mot' : 'screener';
            foreach (SkLk1::with('pengajuan.komisariat')->where('jenis', $jenisDb)->orderByDesc('created_at')->limit(15)->get() as $sk) {
                $items[] = [
                    'label' => ($sk->pengajuan?->komisariat?->namaSingkat() ?? '-').' — '.$sk->nomor,
                    'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_SK_LK1, 'id' => $sk->id]),
                    'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_SK_LK1 && $reqId === $sk->id,
                ];
            }
        } elseif ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT && $this->bolehAdminWorkspace($peran)) {
            $q = SuratMandat::with('kader')->orderByDesc('created_at')->limit(15);
            if ($peran === User::ROLE_ADMIN_BPL) {
                $q->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_BPL);
            } elseif ($peran === User::ROLE_ADMIN_PA) {
                $q->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_PA);
            }
            foreach ($q->get() as $m) {
                $items[] = [
                    'label' => ($m->kader?->nama ?? '-').' ('.$m->labelJenjang().')',
                    'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_SURAT_MANDAT, 'id' => $m->id]),
                    'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $reqId === $m->id,
                ];
            }
        } elseif ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA && $this->bolehAdminWorkspace($peran)) {
            foreach (Agenda::where(fn ($q) => $q->whereNotNull('berita_acara_berkas_id')->orWhere('status', Agenda::STATUS_SELESAI))->orderByDesc('tanggal')->limit(10)->get() as $a) {
                $items[] = [
                    'label' => 'Agenda: '.$a->judul,
                    'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_AGENDA, 'id' => $a->id]),
                    'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_AGENDA && $reqId === $a->id,
                ];
            }
            foreach (PengajuanLk1::with('komisariat')->whereNotNull('berita_acara_berkas_id')->orderByDesc('updated_at')->limit(8)->get() as $p) {
                $items[] = [
                    'label' => 'LK I: '.($p->komisariat?->namaSingkat() ?? '-'),
                    'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_PENGAJUAN_LK1, 'id' => $p->id]),
                    'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_PENGAJUAN_LK1 && $reqId === $p->id,
                ];
            }
        }

        return $items;
    }

    /**
     * Tentukan URL & label tombol kembali secara kontekstual (mengikuti halaman asal ?kembali=..., Referer aman, atau fallback peran).
     *
     * @return array{url: string, label: string}
     */
    private function resolveUrlKembali(Request $request, string $peran, string $sumberTipe, string $unit = 'bpl', int $sumberId = 0): array
    {
        $kandidat = trim((string) ($request->query('kembali') ?: $request->input('kembali', '')));
        if ($kandidat === '') {
            $ref = (string) $request->headers->get('referer', '');
            if ($ref !== '') {
                $parsed = parse_url($ref);
                $refHost = (string) ($parsed['host'] ?? '');
                if ($refHost === '' || strcasecmp($refHost, (string) $request->getHost()) === 0) {
                    $path = (string) ($parsed['path'] ?? '');
                    $qs = isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '';
                    if ($path !== '' && ! str_starts_with($path, '/workspace/editor')) {
                        $kandidat = $path.$qs;
                    }
                }
            }
        }

        if ($kandidat !== '' && str_starts_with($kandidat, '/') && ! str_starts_with($kandidat, '//') && ! str_starts_with($kandidat, '/workspace/editor')) {
            return [
                'url' => $kandidat,
                'label' => $this->labelUntukUrlKembali($kandidat),
            ];
        }

        $fallbackUrl = $this->urlKembali($peran, $sumberTipe, $unit, $sumberId);

        return [
            'url' => $fallbackUrl,
            'label' => $this->labelUntukUrlKembali((string) (parse_url($fallbackUrl, PHP_URL_PATH) ?: '/workspace')),
        ];
    }

    private function labelUntukUrlKembali(string $path): string
    {
        $clean = (string) (parse_url($path, PHP_URL_PATH) ?: $path);

        return match (true) {
            str_starts_with($clean, '/surat-mandat') => 'Surat Mandat',
            str_starts_with($clean, '/surat-masuk') => 'Surat Masuk',
            str_starts_with($clean, '/tugas') => 'Tugas',
            str_starts_with($clean, '/agenda') => 'Agenda',
            str_starts_with($clean, '/pengajuan-lk1') => 'Pengajuan LK I',
            str_starts_with($clean, '/peserta-lk1') => 'Penilaian MoT',
            str_starts_with($clean, '/arsip') => 'Arsip',
            str_starts_with($clean, '/workspace') => 'Workspace',
            default => 'Kembali',
        };
    }

    private function urlKembali(string $peran, string $sumberTipe, string $unit = 'bpl', int $sumberId = 0): string
    {
        if ($sumberTipe === WorkspaceDokumen::SUMBER_BALASAN_DELEGASI) {
            return $peran === User::ROLE_KOMISARIAT
                ? route('lk1.index', ['tab' => 'delegasi'])
                : route('arsip.index');
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_DOKUMEN_LK1) {
            return match ($peran) {
                User::ROLE_KOMISARIAT => route('lk1.index'),
                User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL => route('tugas.index'),
                default => route('arsip.index'),
            };
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_KELULUSAN) {
            if ($peran === User::ROLE_INSTRUKTUR) {
                $sid = $sumberId > 0 ? $sumberId : (int) (request()->query('id') ?: request()->input('sumber_id', 0));

                return $sid > 0 ? route('peserta-lk1.index', ['pengajuan_id' => $sid]) : route('peserta-lk1.index');
            }

            return route('arsip.index');
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN) {
            return $peran === User::ROLE_SUPER_ADMIN
                ? route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unit])
                : route('agenda.index');
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_MANDIRI || $sumberTipe === WorkspaceDokumen::SUMBER_TEMPLATE) {
            return route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unit]);
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MASUK) {
            return $peran === User::ROLE_ADMIN_BPL
                ? route('surat-masuk.index')
                : route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unit]);
        }
        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1) {
            return $peran === User::ROLE_ADMIN_BPL
                ? route('tugas.index')
                : route('arsip.index', ['tab' => 'lk1']);
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT) {
            return match ($peran) {
                User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL => route('tugas.index'),
                User::ROLE_SUPER_ADMIN => route('arsip.index'),
                default => route('mandat.index'),
            };
        }
        if ($peran === User::ROLE_SUPER_ADMIN) {
            return route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unit]);
        }

        return match ($sumberTipe) {
            WorkspaceDokumen::SUMBER_AGENDA => route('agenda.index'),
            default => route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unit]),
        };
    }
}
