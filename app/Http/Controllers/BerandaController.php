<?php

namespace App\Http\Controllers;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\LogAktivitas;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\Sertifikat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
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

        return view('beranda.index', [
            'peran' => $peran,
            'notifikasi' => $notifikasi,
            'ringkasan' => $ringkasan,
        ]);
    }

    private function dataSuperAdmin(): array
    {
        $akunAktif = User::where('aktif', true)->count();
        $akunNonaktif = User::where('aktif', false)->count();
        $belumGantiSandi = User::where('aktif', true)->where('wajib_ganti_sandi', true)->count();
        $instrukturAktif = Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->count();
        $adaKop = Pengaturan::where('kunci', 'KOP_SURAT')->exists();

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

        return compact('akunAktif', 'akunNonaktif', 'belumGantiSandi', 'instrukturAktif', 'adaKop', 'komTanpaAkun', 'perRole', 'logTerbaru');
    }

    private function dataAdminPa(): array
    {
        $totalKader = Kader::count();
        $kaderP = Kader::where('jenis_kelamin', 'P')->count();
        $kaderL = $totalKader - $kaderP;
        $totalSertifikatPdf = Sertifikat::whereNotNull('berkas_id')->count();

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

        return compact('totalKader', 'kaderP', 'kaderL', 'totalSertifikatPdf', 'perKomisariat', 'perJenjang');
    }

    private function dataAdminBpl(): array
    {
        $instrukturAktif = Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->count();
        $instrukturNonaktif = Kader::where('is_instruktur', true)->where('instruktur_aktif', false)->count();
        $totalKader = Kader::count();
        $daftarInstruktur = Kader::with(['komisariat', 'spesialisasi'])
            ->where('is_instruktur', true)
            ->orderByDesc('instruktur_aktif')
            ->orderBy('nama')
            ->limit(6)
            ->get();

        return compact('instrukturAktif', 'instrukturNonaktif', 'totalKader', 'daftarInstruktur');
    }

    private function dataKomisariat(User $user): array
    {
        $komId = $user->komisariat_id;
        $totalKader = Kader::where('komisariat_id', $komId)->count();
        $kaderP = Kader::where('komisariat_id', $komId)->where('jenis_kelamin', 'P')->count();
        $kaderL = $totalKader - $kaderP;
        $sudahLk1 = Kader::where('komisariat_id', $komId)->whereHas('sertifikat', fn ($q) => $q->where('jenjang', 'LK I'))->count();
        $lanjutan = Kader::where('komisariat_id', $komId)->whereHas('sertifikat', fn ($q) => $q->where('jenjang', '!=', 'LK I'))->count();

        $perJenjang = collect(config('pabpl.urutan_jenjang'))->map(fn ($j) => [
            'label' => $j,
            'jumlah' => Kader::where('komisariat_id', $komId)->whereHas('sertifikat', fn ($q) => $q->where('jenjang', $j))->count(),
        ])->all();

        return compact('totalKader', 'kaderP', 'kaderL', 'sudahLk1', 'lanjutan', 'perJenjang');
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

        return compact('kader', 'sertifikat', 'jenjangDimiliki', 'jalur', 'berikutnya');
    }

    private function dataInstruktur(User $user): array
    {
        $kader = $user->kader?->load(['spesialisasi', 'sertifikat', 'komisariat']);
        $totalKader = Kader::count();

        return compact('kader', 'totalKader');
    }
}
