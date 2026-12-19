<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\AgendaPenerima;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\LogAktivitas;
use App\Models\Notifikasi;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\RiwayatPengelolaan;
use App\Models\Sertifikat;
use App\Models\SuratMandat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\TugasService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __construct(private TugasService $tugasService) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load(['kader.sertifikat', 'kader.komisariat', 'komisariat']);
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $notifikasi = Notifikasi::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $ringkasan = match ($peran) {
            User::ROLE_SUPER_ADMIN => $this->dataSuperAdmin(),
            User::ROLE_ADMIN_PA => $this->dataAdminPa(),
            User::ROLE_ADMIN_BPL => $this->dataAdminBpl(),
            User::ROLE_KOMISARIAT => $this->dataKomisariat($user),
            User::ROLE_INSTRUKTUR => $this->dataInstruktur($user),
            default => $this->dataKader($user),
        };

        $tanggalAgendaBulan = Agenda::whereIn('status', [Agenda::STATUS_TERBIT, Agenda::STATUS_SELESAI])
            ->whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->pluck('tanggal')
            ->map(fn ($t) => (int) $t?->format('j'))
            ->unique()
            ->values()
            ->all();

        return view('beranda.index', [
            'peran' => $peran,
            'notifikasi' => $notifikasi,
            'ringkasan' => $ringkasan,
            'tanggalAgendaBulan' => $tanggalAgendaBulan,
        ]);
    }

    private function dataSuperAdmin(): array
    {
        $akunAktif = User::where('aktif', true)->count();
        $akunNonaktif = User::where('aktif', false)->count();
        $belumGantiSandi = User::where('aktif', true)->where('wajib_ganti_sandi', true)->count();
        $instrukturAktif = Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->count();
        $adaKop = Pengaturan::where('kunci', 'KOP_SURAT')->exists();
        $backupTerakhir = Pengaturan::where('kunci', 'BACKUP_TERAKHIR')->first()?->nilai['waktu'] ?? 'Belum pernah';
        $komTanpaAkun = Komisariat::where('aktif', true)->doesntHave('akun')->count();

        $perRole = [];
        foreach ([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_KOMISARIAT, User::ROLE_KADER] as $r) {
            $perRole[] = [
                'label' => User::labelPeran($r),
                'jumlah' => User::where('aktif', true)->where('role', $r)->count(),
            ];
        }
        $perRole[] = ['label' => 'Kader + Instruktur', 'jumlah' => $instrukturAktif];

        $logTerbaru = LogAktivitas::orderByDesc('created_at')->limit(6)->get();

        return compact('akunAktif', 'akunNonaktif', 'belumGantiSandi', 'instrukturAktif', 'adaKop', 'backupTerakhir', 'komTanpaAkun', 'perRole', 'logTerbaru');
    }

    private function dataAdminPa(): array
    {
        $tugas = $this->tugasService->ringkasan(User::ROLE_ADMIN_PA);
        $totalKader = Kader::count();
        $kaderP = Kader::where('jenis_kelamin', 'P')->count();
        $kaderL = $totalKader - $kaderP;
        $suratMasukBaru = SuratMasuk::where('status', 'baru')->count();
        $lk1Selesai = PengajuanLk1::where('status', PengajuanLk1::STATUS_SELESAI)->count();
        $totalSertifikatPdf = Sertifikat::whereNotNull('berkas_id')->count();

        $progresLk1 = PengajuanLk1::with('komisariat')
            ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        $perKomisariat = Komisariat::where('aktif', true)
            ->withCount('kader')
            ->orderBy('nomor')
            ->get()
            ->map(fn ($k) => ['label' => $k->namaSingkat(), 'jumlah' => $k->kader_count])
            ->all();

        $perJenjang = collect(config('pabpl.urutan_jenjang'))->map(fn ($j) => [
            'label' => $j,
            'jumlah' => Kader::whereHas('sertifikat', fn ($q) => $q->where('jenjang', $j))->count(),
        ])->all();

        $agendaTerdekat = Agenda::where('status', Agenda::STATUS_TERBIT)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->where(function ($sub) {
                $sub->where('jenis', '!=', Agenda::JENIS_RAPAT_HARIAN)
                    ->orWhere('pembuat_role', User::ROLE_ADMIN_PA);
            })
            ->orderBy('tanggal')
            ->limit(5)
            ->get();

        return compact('tugas', 'totalKader', 'kaderP', 'kaderL', 'suratMasukBaru', 'lk1Selesai', 'totalSertifikatPdf', 'progresLk1', 'perKomisariat', 'perJenjang', 'agendaTerdekat');
    }

    private function dataAdminBpl(): array
    {
        $tugas = $this->tugasService->ringkasan(User::ROLE_ADMIN_BPL);
        $instrukturAktif = Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->count();
        $instrukturNonaktif = Kader::where('is_instruktur', true)->where('instruktur_aktif', false)->count();
        $pelatihanTerjadwal = PengajuanLk1::whereNotNull('tanggal_mulai')
            ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
            ->count()
            + Agenda::where('jenis', Agenda::JENIS_LK2)->where('status', Agenda::STATUS_TERBIT)->count();

        $lk1MenujuSk = PengajuanLk1::with('komisariat')
            ->whereIn('status', [
                PengajuanLk1::STATUS_RAKOR2_DISETUJUI,
                PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR2,
                PengajuanLk1::STATUS_MENUNGGU_SK,
                PengajuanLk1::STATUS_BERJALAN,
            ])
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        $daftarInstruktur = Kader::with(['komisariat', 'spesialisasi'])
            ->where('is_instruktur', true)
            ->orderByDesc('instruktur_aktif')
            ->orderBy('nama')
            ->limit(6)
            ->get();

        $agendaTerdekat = Agenda::where('status', Agenda::STATUS_TERBIT)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->where(function ($sub) {
                $sub->where('jenis', '!=', Agenda::JENIS_RAPAT_HARIAN)
                    ->orWhere('pembuat_role', User::ROLE_ADMIN_BPL);
            })
            ->orderBy('tanggal')
            ->limit(5)
            ->get();

        return compact('tugas', 'instrukturAktif', 'instrukturNonaktif', 'pelatihanTerjadwal', 'lk1MenujuSk', 'daftarInstruktur', 'agendaTerdekat');
    }

    private function dataKomisariat(User $user): array
    {
        $komId = $user->komisariat_id;
        $totalKader = Kader::where('komisariat_id', $komId)->count();
        $kaderP = Kader::where('komisariat_id', $komId)->where('jenis_kelamin', 'P')->count();
        $kaderL = $totalKader - $kaderP;
        $sudahLk1 = Kader::where('komisariat_id', $komId)->whereHas('sertifikat', fn ($q) => $q->where('jenjang', 'LK I'))->count();
        $lanjutan = Kader::where('komisariat_id', $komId)->whereHas('sertifikat', fn ($q) => $q->where('jenjang', '!=', 'LK I'))->count();
        $lk1Selesai = PengajuanLk1::where('komisariat_id', $komId)->where('status', PengajuanLk1::STATUS_SELESAI)->count();
        $lk1Aktif = PengajuanLk1::where('komisariat_id', $komId)
            ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
            ->latest()
            ->first();

        $perJenjang = collect(config('pabpl.urutan_jenjang'))->map(fn ($j) => [
            'label' => $j,
            'jumlah' => Kader::where('komisariat_id', $komId)->whereHas('sertifikat', fn ($q) => $q->where('jenjang', $j))->count(),
        ])->all();

        $komKey = 'kom:'.$komId;
        $agendaTerdekat = Agenda::where('status', Agenda::STATUS_TERBIT)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->where(function ($sub) use ($user, $komKey) {
                $sub->where('pembuat_id', $user->id)
                    ->orWhereHas('penerima', fn ($p) => $p->where('penerima_key', $komKey))
                    ->orWhere('jenis', Agenda::JENIS_LK1);
            })
            ->orderBy('tanggal')
            ->limit(5)
            ->get();

        return compact('totalKader', 'kaderP', 'kaderL', 'sudahLk1', 'lanjutan', 'lk1Selesai', 'lk1Aktif', 'perJenjang', 'agendaTerdekat');
    }

    private function dataKader(User $user): array
    {
        $kader = $user->kader;
        $sertifikat = $kader ? $kader->sertifikatTerurut() : collect();
        $jenjangDimiliki = $kader ? $kader->jenjangUnik() : [];
        $jalur = ['LK I', 'LK II', 'LK III'];
        if ($kader?->jenis_kelamin === 'P') {
            $jalur[] = 'LKK';
        }
        $jalur[] = 'SC';
        $jalur[] = 'LPP';

        $berikutnya = collect($jalur)->first(fn ($j) => ! in_array($j, $jenjangDimiliki, true));

        $followUp6Bulan = $kader
            ? AgendaPenerima::where('kader_id', $kader->id)
                ->where('status_verifikasi', 'hadir')
                ->whereHas('agenda', fn ($q) => $q->whereIn('jenis', [Agenda::JENIS_FOLLOW_UP, Agenda::JENIS_UPGRADING])
                    ->whereNotNull('absensi_disahkan_at')
                    ->whereDate('tanggal', '>=', now()->subMonths(6)->toDateString()))
                ->count()
            : 0;

        $mandatTerakhir = $kader ? SuratMandat::where('kader_id', $kader->id)->latest()->first() : null;

        $agendaTerdekat = Agenda::where('status', Agenda::STATUS_TERBIT)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->where(function ($sub) use ($user) {
                $sub->whereHas('penerima', fn ($p) => $p->where('kader_id', $user->kader_id))
                    ->orWhere('pembuat_id', $user->id)
                    ->orWhere('pemateri_kader_id', $user->kader_id)
                    ->orWhere('jenis', Agenda::JENIS_LK1);
            })
            ->orderBy('tanggal')
            ->limit(5)
            ->get();

        $kartuMot = ($user->bisaInstruktur() && $kader)
            ? $this->tugasService->pengajuanMotAktifUntuk((int) $kader->id)
            : collect();

        return compact('kader', 'sertifikat', 'jenjangDimiliki', 'jalur', 'berikutnya', 'followUp6Bulan', 'mandatTerakhir', 'agendaTerdekat', 'kartuMot');
    }

    private function dataInstruktur(User $user): array
    {
        $kader = $user->kader?->load(['spesialisasi', 'sertifikat', 'komisariat']);
        $kaderId = (int) $user->kader_id;

        $absensiBelumSelesai = Agenda::whereIn('jenis', [Agenda::JENIS_FOLLOW_UP, Agenda::JENIS_UPGRADING])
            ->where('status', Agenda::STATUS_TERBIT)
            ->where(fn ($q) => $q->where('pemateri_kader_id', $kaderId)->orWhere('pembuat_id', $user->id))
            ->whereNull('absensi_disahkan_at')
            ->count();

        $notulensiBelumSelesai = Agenda::where('status', Agenda::STATUS_TERBIT)
            ->where('pembuat_id', $user->id)
            ->count();

        $riwayatTerverifikasi = RiwayatPengelolaan::where('kader_id', $kaderId)
            ->where('status', 'diverifikasi')
            ->count();

        $kartuMot = $this->tugasService->pengajuanMotAktifUntuk($kaderId);

        $agendaTerdekat = Agenda::where('status', Agenda::STATUS_TERBIT)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->where(fn ($q) => $q->where('pemateri_kader_id', $kaderId)->orWhere('pembuat_id', $user->id))
            ->orderBy('tanggal')
            ->limit(5)
            ->get();

        $jadwalMemanduCount = $kartuMot->count() + $agendaTerdekat->count();

        return compact('kader', 'absensiBelumSelesai', 'notulensiBelumSelesai', 'jadwalMemanduCount', 'riwayatTerverifikasi', 'kartuMot', 'agendaTerdekat');
    }
}
