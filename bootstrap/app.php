<?php

use App\Http\Middleware\CekPeran;
use App\Http\Middleware\NoCacheHeaders;
use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Batasi proxy tepercaya (default hanya localhost Nginx di VPS; jangan pernah '*' di produksi agar IP tak bisa dipalsukan)
        $rawProxies = trim((string) env('TRUSTED_PROXIES', '127.0.0.1,::1'));
        $trustedProxies = $rawProxies === '*'
            ? '*'
            : array_values(array_filter(array_map('trim', explode(',', $rawProxies))));
        $middleware->trustProxies(at: $trustedProxies !== [] ? $trustedProxies : ['127.0.0.1', '::1']);

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'aktif' => PastikanAkunAktif::class,
            'peran' => CekPeran::class,
            'nocache' => NoCacheHeaders::class,
        ]);

        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/beranda');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Tangani 419 Page Expired (CSRF token kedaluwarsa / sesi login berubah di tab lain) secara ramah
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            $pesan = 'Sesi halaman telah diperbarui. Silakan kirim ulang formulir Anda.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], 419);
            }

            $target = url()->previous();
            if (! $target || $target === $request->fullUrl()) {
                $target = route('publik');
            }

            return redirect()->to($target)
                ->withInput($request->except(['password', 'password_lama', 'password_baru', 'password_baru_confirmation', '_token']))
                ->with('galat', $pesan)
                ->with('galat_publik', $pesan);
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            $pesan = 'Sesi halaman telah diperbarui. Silakan kirim ulang formulir Anda.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], 419);
            }

            $target = url()->previous();
            if (! $target || $target === $request->fullUrl()) {
                $target = route('publik');
            }

            return redirect()->to($target)
                ->withInput($request->except(['password', 'password_lama', 'password_baru', 'password_baru_confirmation', '_token']))
                ->with('galat', $pesan)
                ->with('galat_publik', $pesan);
        });

        // Diadopsi & ditingkatkan dari erpPS: sanitasi pesan SQL/DB & rate limit agar tak pernah bocor ke layar pengguna
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $pesan = 'Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu beberapa saat sebelum mencoba kembali.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], 429);
            }

            return back()->withErrors(['umum' => $pesan])->setStatusCode(429);
        });

        $exceptions->render(function (QueryException|\PDOException $e, Request $request) {
            Log::error('Database Exception', [
                'url' => $request->fullUrl(),
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
            ]);

            if (! app()->environment('local')) {
                $pesan = 'Terjadi kendala pada sistem database. Silakan coba beberapa saat lagi.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $pesan], 500);
                }

                return response()->view('errors.500', ['pesan' => $pesan], 500);
            }

            return null;
        });
    })->create();
