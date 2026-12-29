<?php

namespace App\Http\Controllers;

use App\Models\Komisariat;
use App\Models\User;
use App\Services\AkunService;
use App\Services\AuditService;
use App\Services\NotifikasiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function __construct(
        private AkunService $akunService,
        private AuditService $audit,
        private NotifikasiService $notifikasi,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $query = User::with(['kader.komisariat', 'komisariat'])
            ->orderByRaw("CASE role
                WHEN 'super_admin' THEN 1
                WHEN 'admin_pa' THEN 2
                WHEN 'admin_bpl' THEN 3
                WHEN 'komisariat' THEN 4
                ELSE 5 END")
            ->orderBy('nama');

        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(username) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$like]);
            });
        }

        if ($role === User::ROLE_INSTRUKTUR) {
            $query->where(function ($sub) {
                $sub->where('role', User::ROLE_INSTRUKTUR)
                    ->orWhereHas('kader', fn ($k) => $k->where('is_instruktur', true));
            });
        } elseif ($role !== '' && in_array($role, [
            User::ROLE_SUPER_ADMIN,
            User::ROLE_ADMIN_PA,
            User::ROLE_ADMIN_BPL,
            User::ROLE_KOMISARIAT,
            User::ROLE_KADER,
        ], true)) {
            $query->where('role', $role);
        }

        if ($status === 'aktif') {
            $query->where('aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('aktif', false);
        }

        $akunList = $query->paginate(20)->withQueryString();

        $ringkasan = [
            'total' => User::count(),
            'aktif' => User::where('aktif', true)->count(),
            'nonaktif' => User::where('aktif', false)->count(),
            'belum_ganti_sandi' => User::where('aktif', true)->where('wajib_ganti_sandi', true)->count(),
        ];

        $komisariatList = Komisariat::orderBy('nomor')->get();

        return view('akun.index', compact('akunList', 'ringkasan', 'q', 'role', 'status', 'komisariatList'));
    }

    /**
     * Ekspor PDF daftar akun & kata sandi (khusus Super Admin) dengan filter peran, status, dan komisariat.
     */
    public function eksporPdf(Request $request): Response
    {
        $role = trim((string) $request->input('role', User::ROLE_KADER));
        $status = trim((string) $request->input('status', 'semua'));
        $komisariatId = (int) $request->input('komisariat_id', 0);
        $q = trim((string) $request->input('q', ''));
        $mode = (string) $request->input('mode', 'unduh');

        $query = User::with(['kader.komisariat', 'komisariat'])
            ->orderByRaw("CASE role
                WHEN 'super_admin' THEN 1
                WHEN 'admin_pa' THEN 2
                WHEN 'admin_bpl' THEN 3
                WHEN 'komisariat' THEN 4
                ELSE 5 END")
            ->orderBy('nama');

        if ($role === User::ROLE_INSTRUKTUR) {
            $query->where(function ($sub) {
                $sub->where('role', User::ROLE_INSTRUKTUR)
                    ->orWhereHas('kader', fn ($k) => $k->where('is_instruktur', true));
            });
        } elseif ($role !== '' && $role !== 'semua' && in_array($role, [
            User::ROLE_SUPER_ADMIN,
            User::ROLE_ADMIN_PA,
            User::ROLE_ADMIN_BPL,
            User::ROLE_KOMISARIAT,
            User::ROLE_KADER,
        ], true)) {
            $query->where('role', $role);
        }

        if ($status === 'aktif') {
            $query->where('aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('aktif', false);
        } elseif ($status === 'belum_ganti_sandi') {
            $query->where('aktif', true)->where('wajib_ganti_sandi', true);
        }

        $komisariatObj = null;
        if ($komisariatId > 0) {
            $komisariatObj = Komisariat::find($komisariatId);
            if ($komisariatObj) {
                $query->where(function ($sub) use ($komisariatId) {
                    $sub->where('komisariat_id', $komisariatId)
                        ->orWhereHas('kader', fn ($k) => $k->where('komisariat_id', $komisariatId));
                });
            }
        }

        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(username) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$like]);
            });
        }

        $daftarUser = $query->get();

        $barisAkun = $daftarUser->map(function (User $u): array {
            $komNama = $u->komisariat?->namaSingkat()
                ?? $u->kader?->komisariat?->namaSingkat()
                ?? match ($u->role) {
                    User::ROLE_SUPER_ADMIN => 'Super Admin',
                    User::ROLE_ADMIN_PA => 'Bidang Pembinaan Anggota',
                    User::ROLE_ADMIN_BPL => 'BPL Cabang',
                    default => '-',
                };

            return [
                'nama' => $u->nama,
                'nim' => $u->kader?->nim,
                'komisariat' => $komNama,
                'peran' => User::labelPeran($u->role),
                'is_instruktur' => $u->bisaInstruktur(),
                'aktif' => (bool) $u->aktif,
                'wajib_ganti_sandi' => (bool) $u->wajib_ganti_sandi,
                'username' => $u->username,
                'sandi' => $u->lihatSandi() ?: 'Belum tercatat (reset sandi)',
                'no_hp' => $u->no_hp ?: $u->kader?->hp,
            ];
        })->all();

        $labelPeran = match ($role) {
            '', 'semua' => 'Semua Peran',
            User::ROLE_INSTRUKTUR => 'Instruktur',
            default => User::labelPeran($role),
        };
        $labelStatus = match ($status) {
            'aktif' => 'Aktif',
            'nonaktif' => 'Nonaktif',
            'belum_ganti_sandi' => 'Belum Ganti Sandi Awal',
            default => 'Semua Status',
        };
        $labelKomisariat = $komisariatObj ? $komisariatObj->namaSingkat() : 'Semua Komisariat';

        if (! is_dir(storage_path('fonts'))) {
            @mkdir(storage_path('fonts'), 0755, true);
        }

        $pdfBytes = Pdf::loadView('pdf.akun-kader', [
            'barisAkun' => $barisAkun,
            'labelPeran' => $labelPeran,
            'labelStatus' => $labelStatus,
            'labelKomisariat' => $labelKomisariat,
        ])->setPaper('a4', 'landscape')->output();

        $this->audit->catat(
            $request,
            'Mengekspor PDF daftar akun & kata sandi',
            "Peran: {$labelPeran} · Status: {$labelStatus} · Komisariat: {$labelKomisariat} · Jumlah: ".count($barisAkun).' akun'
        );

        $slugPeran = preg_replace('/[^A-Za-z0-9]+/', '_', $labelPeran) ?: 'Akun';
        $disposition = $mode === 'lihat' ? 'inline' : 'attachment';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="Daftar_Akun_'.$slugPeran.'_'.now()->format('Ymd_His').'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[a-zA-Z0-9._]+$/', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:120', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL])],
            'password_manual' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
        ], [
            'username.min' => 'Username minimal 3 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan akun lain.',
            'email.unique' => 'Email sudah terdaftar pada akun lain.',
            'password_manual.min' => 'Kata sandi sementara minimal 8 karakter dan harus mengandung huruf serta angka.',
        ]);

        $sandi = ! empty($data['password_manual'])
            ? (string) $data['password_manual']
            : $this->akunService->buatSandiAcak();

        $user = User::create([
            'username' => mb_strtolower(trim($data['username'])),
            'nama' => trim($data['nama']),
            'email' => ! empty($data['email']) ? mb_strtolower(trim($data['email'])) : null,
            'no_hp' => ! empty($data['no_hp']) ? trim((string) $data['no_hp']) : null,
            'role' => $data['role'],
            'password' => $sandi,
            'aktif' => true,
            'wajib_ganti_sandi' => true,
        ]);

        $this->audit->catat($request, 'Membuat akun admin baru', "{$user->username} ({$user->nama}) — ".User::labelPeran($user->role));

        return redirect()->route('akun.index')
            ->with('sukses', "Akun {$user->username} berhasil dibuat.")
            ->with('sandi_sementara', [
                'judul' => 'Akun Baru Berhasil Dibuat',
                'username' => $user->username,
                'nama' => $user->nama,
                'sandi' => $sandi,
            ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $peranAdmin = [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL];
        $adalahAdmin = in_array($user->role, $peranAdmin, true);

        $rules = [
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'password_baru' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
            'wajib_ganti_sandi' => ['nullable', 'boolean'],
        ];

        if ($adalahAdmin) {
            $rules['role'] = ['required', Rule::in($peranAdmin)];
        }

        $data = $request->validate($rules, [
            'password_baru.min' => 'Kata sandi baru minimal 8 karakter dan harus mengandung huruf serta angka.',
        ]);

        if ($adalahAdmin && $user->role === User::ROLE_SUPER_ADMIN && $data['role'] !== User::ROLE_SUPER_ADMIN) {
            $jumlahSuperAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->where('aktif', true)->count();
            if ($jumlahSuperAdmin <= 1) {
                return back()->with('galat', 'Tidak dapat mengubah peran Super Admin aktif terakhir.');
            }
        }

        $peranLama = $user->role;
        $user->nama = trim($data['nama']);
        $user->email = ! empty($data['email']) ? mb_strtolower(trim($data['email'])) : null;
        $noHpBaru = ! empty($data['no_hp']) ? trim((string) $data['no_hp']) : null;
        $user->no_hp = $noHpBaru;
        if ($user->kader_id && $noHpBaru !== null) {
            $user->kader()->update(['hp' => $noHpBaru]);
        }

        $sandiDiubah = false;
        if (! empty($data['password_baru'])) {
            $user->password = (string) $data['password_baru'];
            $user->wajib_ganti_sandi = $request->boolean('wajib_ganti_sandi');
            $user->session_version = ((int) $user->session_version) + 1;
            $sandiDiubah = true;
        }

        if ($adalahAdmin && isset($data['role']) && $data['role'] !== $peranLama) {
            $user->role = $data['role'];
            $user->session_version = ((int) $user->session_version) + 1;
        }

        $user->save();

        // Jika Super Admin mengubah sandinya sendiri, perbarui session_version lokal agar tidak ikut ter-logout
        if ($sandiDiubah && (int) $user->id === (int) $request->user()->id) {
            $request->session()->put('session_version', (int) $user->session_version);
        }

        $detail = "{$user->username} ({$user->nama}) — ".User::labelPeran($user->role).($sandiDiubah ? ' [kata sandi diperbarui]' : '');
        $this->audit->catat($request, 'Mengubah data akun', $detail);

        $pesan = "Data akun {$user->username} berhasil diperbarui.";
        if ($sandiDiubah) {
            $pesan .= ' Kata sandi baru telah disimpan dan sesi perangkat lain diputus.';
        }

        return redirect()->route('akun.index')->with('sukses', $pesan);
    }

    public function toggleAktif(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('galat', 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.');
        }

        if ($user->aktif && $user->role === User::ROLE_SUPER_ADMIN) {
            $jumlahSuperAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->where('aktif', true)->count();
            if ($jumlahSuperAdmin <= 1) {
                return back()->with('galat', 'Minimal harus ada satu akun Super Admin yang tetap aktif.');
            }
        }

        $user->aktif = ! $user->aktif;
        $user->save();

        if (! $user->aktif) {
            $user->putuskanSemuaSesi();
        }

        $aksi = $user->aktif ? 'Mengaktifkan akun' : 'Menonaktifkan akun';
        $this->audit->catat($request, $aksi, "{$user->username} ({$user->nama})");

        return redirect()->route('akun.index')
            ->with('sukses', "Akun {$user->username} berhasil ".($user->aktif ? 'diaktifkan kembali.' : 'dinonaktifkan dan semua sesinya diputus.'));
    }

    public function resetSandi(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password_manual' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
        ]);

        $sandi = ! empty($data['password_manual'])
            ? (string) $data['password_manual']
            : $this->akunService->buatSandiAcak();

        $user->password = $sandi;
        $user->wajib_ganti_sandi = true;
        $user->session_version = ((int) $user->session_version) + 1;
        $user->save();

        $this->notifikasi->kirimKeUser(
            $user->id,
            'Kata sandi akun Anda telah direset oleh Super Admin. Segera ganti kata sandi setelah masuk.',
            '/ganti-sandi'
        );

        $this->audit->catat($request, 'Mereset kata sandi akun', "{$user->username} ({$user->nama})");

        return redirect()->route('akun.index')
            ->with('sukses', "Kata sandi {$user->username} berhasil direset dan seluruh sesi lama diputus.")
            ->with('sandi_sementara', [
                'judul' => 'Kata Sandi Sementara (Reset)',
                'username' => $user->username,
                'nama' => $user->nama,
                'sandi' => $sandi,
            ]);
    }
}
