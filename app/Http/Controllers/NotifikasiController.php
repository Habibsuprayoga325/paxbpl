<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifikasiList = Notifikasi::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        $belumDibaca = Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_at')
            ->count();

        return view('notifikasi.index', compact('notifikasiList', 'belumDibaca'));
    }

    public function baca(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        if ((int) $notifikasi->user_id !== (int) $request->user()->id) {
            abort(403);
        }

        if ($notifikasi->dibaca_at === null) {
            $notifikasi->update(['dibaca_at' => now()]);
        }

        // Lindungi dari open-redirect: hanya izinkan path internal yang diawali "/" (bukan "//")
        $tautan = $notifikasi->tautan;
        if (is_string($tautan) && str_starts_with($tautan, '/') && ! str_starts_with($tautan, '//')) {
            // Jika kader instruktur mengklik notifikasi menu khusus Instruktur saat sedang di Mode Kader,
            // otomatis alihkan sesi ke Mode Instruktur agar langsung terbuka tanpa 403.
            $user = $request->user();
            if ($user && $user->bisaInstruktur()) {
                foreach (['/peserta-lk1', '/jadwal-memandu', '/riwayat-pengelolaan', '/absensi-nilai', '/instruktur/internship-course'] as $prefix) {
                    if ($tautan === $prefix || str_starts_with($tautan, $prefix.'/') || str_starts_with($tautan, $prefix.'?')) {
                        $request->session()->put('peran_aktif', \App\Models\User::ROLE_INSTRUKTUR);
                        break;
                    }
                }
                if ($tautan === '/internship-course' || str_starts_with($tautan, '/internship-course?')) {
                    $request->session()->put('peran_aktif', \App\Models\User::ROLE_KADER);
                }
            }

            return redirect($tautan);
        }

        return redirect()->route('notifikasi.index');
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        Notifikasi::where('user_id', $request->user()->id)
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);

        return redirect()->route('notifikasi.index')->with('sukses', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
