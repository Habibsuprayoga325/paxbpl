<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC ketat (strict whitelist) sesuai Flowchart PA × BPL.
 * Penting: Super Admin TIDAK otomatis bypass menu lain — hak akses selalu eksplisit per route
 * (mis. Super Admin dilarang membuka Data Kader dan Data Instruktur).
 */
class CekPeran
{
    public function handle(Request $request, Closure $next, string ...$izin): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $peranAktif = (string) ($request->attributes->get('peran_aktif')
            ?? $request->session()->get('peran_aktif', $user->role));

        if (! in_array($peranAktif, $izin, true)) {
            abort(403, 'Menu atau tindakan ini tidak tersedia untuk peran Anda.');
        }

        return $next($request);
    }
}
