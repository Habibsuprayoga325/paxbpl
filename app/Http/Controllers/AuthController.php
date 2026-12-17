<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Autentikasi aman dengan proteksi berlapis (diadopsi & ditingkatkan dari erpPS):
 * 1. Dual-layer brute-force protection: RateLimiter (identifier+IP) + Account Lockout lintas IP di Cache.
 * 2. Lockout & rate limit diperiksa SEBELUM verifikasi password (anti timing/bypass).
 * 3. Pesan kesalahan seragam (anti user-enumeration).
 * 4. Tanpa plain_password & tanpa default password backdoor.
 * 5. Session regeneration saat login & ganti sandi + session_version tracking.
 */
class AuthController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function formMasuk(): View
    {
        return view('auth.masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:200'],
        ], [
            'login.required' => 'Masukkan username atau email.',
            'password.required' => 'Masukkan kata sandi.',
        ]);

        $loginLower = mb_strtolower(trim($data['login']));
        $maxAttempts = (int) config('pabpl.login_max_attempts', 5);
        $lockoutMinutes = (int) config('pabpl.login_lockout_minutes', 15);

        $throttleKey = 'login_ip|'.$loginLower.'|'.$request->ip();
        $lockoutKey = 'login_lock|'.$loginLower;

        // 1. Cek Account Lockout lintas IP SEBELUM cek password
        if (Cache::has($lockoutKey)) {
            $sisaDetik = max(60, ((int) Cache::get($lockoutKey.'_expires', time() + 60)) - time());
            $sisaMenit = (int) ceil($sisaDetik / 60);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => "Akun dikunci sementara karena terlalu banyak percobaan login gagal. Coba lagi dalam {$sisaMenit} menit."]);
        }

        // 2. Cek Rate Limiter per IP + identifier
        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $detik = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => "Terlalu banyak percobaan login dari perangkat ini. Coba lagi dalam {$detik} detik."]);
        }

        // 3. Cari user berdasarkan username atau email (case-insensitive)
        $user = User::with('kader')
            ->whereRaw('LOWER(username) = ?', [$loginLower])
            ->orWhereRaw('LOWER(email) = ?', [$loginLower])
            ->first();

        // Verifikasi hash bcrypt murni (timing-safe; dummy hash bila user tidak ditemukan)
        $hashTarget = $user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $passwordCocok = Hash::check($data['password'], $hashTarget) && $user !== null;

        if (! $passwordCocok) {
            RateLimiter::hit($throttleKey, $lockoutMinutes * 60);
            $gagalCount = ((int) Cache::get($lockoutKey.'_count', 0)) + 1;
            Cache::put($lockoutKey.'_count', $gagalCount, now()->addMinutes($lockoutMinutes));

            $this->audit->catat($request, 'Login gagal', "Identifier: {$loginLower}", $user);

            if ($gagalCount >= $maxAttempts) {
                $expires = time() + ($lockoutMinutes * 60);
                Cache::put($lockoutKey, true, now()->addMinutes($lockoutMinutes));
                Cache::put($lockoutKey.'_expires', $expires, now()->addMinutes($lockoutMinutes));
                Cache::forget($lockoutKey.'_count');

                $this->audit->catat($request, 'Akun dikunci sementara (brute-force)', "Identifier: {$loginLower}", $user);

                return back()
                    ->withInput($request->only('login'))
                    ->withErrors(['login' => "Akun dikunci sementara selama {$lockoutMinutes} menit karena terlalu banyak percobaan login gagal."]);
            }

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Username/email atau kata sandi salah.']);
        }

        if (! $user->aktif) {
            $this->audit->catat($request, 'Login ditolak (akun nonaktif)', null, $user);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun ini dinonaktifkan. Hubungi Super Admin.']);
        }

        // Login sukses: bersihkan catatan brute-force & regenerasi sesi (anti session fixation)
        RateLimiter::clear($throttleKey);
        Cache::forget($lockoutKey);
        Cache::forget($lockoutKey.'_count');
        Cache::forget($lockoutKey.'_expires');

        Auth::login($user, false);
        $request->session()->regenerate();
        $request->session()->put('session_version', (int) $user->session_version);
        $request->session()->put('peran_aktif', $user->role);

        $user->forceFill(['last_login_at' => now()])->save();
        $this->audit->catat($request, 'Login', null, $user);

        if ($user->wajib_ganti_sandi) {
            return redirect()->route('sandi.edit');
        }

        return redirect()->intended(route('beranda'));
    }

    public function formGantiSandi(Request $request): View
    {
        return view('auth.ganti-sandi', [
            'wajib' => (bool) $request->user()->wajib_ganti_sandi,
        ]);
    }

    public function simpanSandi(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $rules = [
            'password_baru' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
        if (! $user->wajib_ganti_sandi) {
            $rules['password_lama'] = ['required', 'string'];
        }

        $data = $request->validate($rules, [
            'password_baru.required' => 'Kata sandi baru wajib diisi.',
            'password_baru.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
            'password_baru.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        if (! $user->wajib_ganti_sandi && ! Hash::check($data['password_lama'], $user->password)) {
            return back()->withErrors(['password_lama' => 'Kata sandi saat ini tidak sesuai.']);
        }

        if (Hash::check($data['password_baru'], $user->password)) {
            return back()->withErrors(['password_baru' => 'Gunakan kata sandi yang berbeda dari kata sandi sebelumnya.']);
        }

        $wajibAwal = $user->wajib_ganti_sandi;
        $user->password = $data['password_baru'];
        $user->wajib_ganti_sandi = false;
        $user->session_version = ((int) $user->session_version) + 1;
        $user->save();

        // Regenerasi sesi lokal & perbarui session_version agar sesi perangkat lain otomatis terputus
        $request->session()->regenerate();
        $request->session()->put('session_version', (int) $user->session_version);

        $this->audit->catat($request, $wajibAwal ? 'Mengganti kata sandi awal' : 'Mengganti kata sandi');

        return redirect()->route('beranda')->with('sukses', 'Kata sandi baru berhasil disimpan.');
    }

    public function beralihPeran(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user()->load('kader');
        $target = (string) $request->input('ke', '');

        if (! in_array($target, [User::ROLE_KADER, User::ROLE_INSTRUKTUR], true)) {
            abort(400, 'Peran tujuan tidak valid.');
        }

        if ($user->role !== User::ROLE_KADER) {
            abort(403, 'Hanya akun kader lulus SC yang dapat beralih peran.');
        }

        if ($target === User::ROLE_INSTRUKTUR && ! $user->bisaInstruktur()) {
            return back()->with('galat', 'Status instruktur Anda belum aktif atau sedang dinonaktifkan oleh Admin BPL.');
        }

        $request->session()->put('peran_aktif', $target);
        $request->attributes->set('peran_aktif', $target);
        $this->audit->catat($request, 'Beralih ke peran '.User::labelPeran($target));

        $tujuan = (string) $request->input('tujuan', '');
        if ($tujuan !== '' && str_starts_with($tujuan, '/') && ! str_starts_with($tujuan, '//')) {
            return redirect($tujuan)
                ->with('sukses', 'Sekarang Anda masuk sebagai '.User::labelPeran($target).'.');
        }

        return redirect()->route('beranda')
            ->with('sukses', 'Sekarang Anda masuk sebagai '.User::labelPeran($target).'.');
    }

    public function keluar(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->audit->catat($request, 'Logout', null, $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Anda telah keluar dengan aman.');
    }
}
