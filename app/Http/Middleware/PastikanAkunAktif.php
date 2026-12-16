<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validasi sesi aktif pada setiap request:
 * 1. Jika akun dinonaktifkan atau session_version berubah (mis. sandi di-reset Super Admin),
 *    sesi langsung diputus otomatis di semua perangkat.
 * 2. Jika wajib_ganti_sandi = true, paksa ke halaman /ganti-sandi.
 * 3. Validasi peran_aktif (Kader vs Instruktur) secara real-time terhadap status instruktur di DB.
 */
class PastikanAkunAktif
{
    public function handle(Request $request, Closure $next, string $mode = 'ketat'): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Pastikan status aktif, session_version, dan status instruktur selalu dibaca segar dari database
        $user->refresh();
        if ($user->kader_id !== null) {
            $user->load('kader');
        }

        // 1. Akun dinonaktifkan atau versi sesi sudah dicabut (reset sandi / revoke paksa)
        $versiSesi = (int) $request->session()->get('session_version', 0);
        if (! $user->aktif || ($versiSesi > 0 && $versiSesi !== (int) $user->session_version)) {
            $pesan = ! $user->aktif
                ? 'Akun Anda telah dinonaktifkan. Hubungi Super Admin.'
                : 'Sesi Anda telah berakhir karena pengaturan keamanan akun. Silakan login kembali.';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => $pesan]);
        }

        if ($versiSesi === 0) {
            $request->session()->put('session_version', (int) $user->session_version);
        }

        // 2. Wajib ganti kata sandi awal sebelum membuka menu apa pun
        if ($user->wajib_ganti_sandi && $mode !== 'boleh_sandi_awal') {
            return redirect()->route('sandi.edit')
                ->with('peringatan', 'Buat kata sandi baru terlebih dahulu sebelum melanjutkan.');
        }

        // 3. Sinkronisasi peran aktif (Kader lulus SC aktif boleh memakai peran 'instruktur')
        $peranAktif = (string) $request->session()->get('peran_aktif', $user->role);
        if ($user->role !== User::ROLE_KADER) {
            $peranAktif = $user->role;
        } elseif ($peranAktif === User::ROLE_INSTRUKTUR && ! $user->bisaInstruktur()) {
            $peranAktif = User::ROLE_KADER;
        } elseif (! in_array($peranAktif, [User::ROLE_KADER, User::ROLE_INSTRUKTUR], true)) {
            $peranAktif = User::ROLE_KADER;
        }

        $request->session()->put('peran_aktif', $peranAktif);
        $request->attributes->set('peran_aktif', $peranAktif);

        return $next($request);
    }
}
