<?php

namespace App\Http\Controllers;

use App\Models\Kader;
use App\Models\Sertifikat;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengiriman berkas privat (PDF sertifikat & foto kader) dengan pemeriksaan hak akses ketat.
 * File fisik tidak pernah diletakkan di public/ sehingga URL tidak bisa ditebak atau diakses tanpa izin.
 */
class BerkasController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private AuditService $audit,
    ) {}

    public function fotoKader(Request $request, Kader $kader): StreamedResponse
    {
        $this->pastikanBolehLihatKader($request, $kader, izinkanSuperAdmin: true);

        if (! $kader->foto) {
            abort(404, 'Foto profil tidak ditemukan.');
        }

        return $this->berkasService->responStream($kader->foto, download: false);
    }

    public function sertifikat(Request $request, Sertifikat $sertifikat): StreamedResponse
    {
        $sertifikat->load(['kader', 'berkas']);
        $this->pastikanBolehLihatKader($request, $sertifikat->kader, izinkanSuperAdmin: false);

        if (! $sertifikat->berkas) {
            abort(404, 'File PDF sertifikat belum tersedia.');
        }

        $download = $request->boolean('unduh');
        $nama = 'Sertifikat_'.str_replace(' ', '_', $sertifikat->jenjang).'_'.$sertifikat->tahun.'_'.str_replace(' ', '_', $sertifikat->kader->nama).'.pdf';

        if ($download) {
            $this->audit->catat($request, 'Mengunduh PDF sertifikat', "{$sertifikat->labelLengkap()} — {$sertifikat->kader->nama}");
        }

        return $this->berkasService->responStream($sertifikat->berkas, $download, $nama);
    }

    private function pastikanBolehLihatKader(Request $request, Kader $kader, bool $izinkanSuperAdmin): void
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $boleh = match ($peran) {
            User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_INSTRUKTUR => true,
            User::ROLE_KOMISARIAT => (int) $user->komisariat_id === (int) $kader->komisariat_id,
            User::ROLE_KADER => (int) $user->kader_id === (int) $kader->id,
            User::ROLE_SUPER_ADMIN => $izinkanSuperAdmin,
            default => false,
        };

        if (! $boleh) {
            abort(403, 'Anda tidak berhak mengakses berkas ini.');
        }
    }
}
