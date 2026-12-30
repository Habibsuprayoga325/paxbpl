<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private AuditService $audit,
    ) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load(['kader.komisariat', 'kader.foto', 'kader.sertifikat', 'kader.spesialisasi']);
        $kader = $user->kader;

        if (! $kader) {
            abort(404, 'Data profil kader tidak ditemukan.');
        }

        return view('profil.show', compact('kader', 'user'));
    }

    public function updateKontak(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user()->load('kader');
        $kader = $user->kader;

        if (! $kader) {
            abort(404, 'Data profil kader tidak ditemukan.');
        }

        // Kader boleh memperbarui NIK (16 digit) serta informasi kontak & alamat domisili
        $data = $request->validate([
            'nik' => ['nullable', 'digits:16', Rule::unique('kader', 'nik')->ignore($kader->id)],
            'hp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120'],
            'alamat' => ['required', 'string', 'max:500'],
        ], [
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka sesuai KTP.',
            'nik.unique' => 'NIK tersebut sudah terdaftar pada data kader lain.',
            'hp.required' => 'No. HP / WhatsApp wajib diisi.',
            'email.required' => 'Email aktif wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'alamat.required' => 'Alamat domisili wajib diisi.',
        ]);

        $emailBaru = ! empty($data['email']) ? mb_strtolower(trim($data['email'])) : null;
        $hpBaru = ! empty($data['hp']) ? trim($data['hp']) : null;
        $nikBaru = ! empty($data['nik']) ? trim((string) $data['nik']) : null;

        $kader->update([
            'nik' => $nikBaru,
            'hp' => $hpBaru,
            'email' => $emailBaru,
            'alamat' => trim($data['alamat']),
        ]);

        $updateUser = ['no_hp' => $hpBaru];
        if ($emailBaru && ! User::where('email', $emailBaru)->where('id', '!=', $user->id)->exists()) {
            $updateUser['email'] = $emailBaru;
        }
        $user->update($updateUser);

        $this->audit->catat($request, 'Memperbarui NIK & kontak profil pribadi', $kader->nama);

        return redirect()->route('profil.show')->with('sukses', 'NIK dan informasi kontak berhasil diperbarui.');
    }

    public function updateFoto(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user()->load('kader.foto');
        $kader = $user->kader;

        if (! $kader) {
            abort(404, 'Data profil kader tidak ditemukan.');
        }

        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        $request->validate([
            'foto' => ['required', 'file', "max:{$maxKb}"],
        ], [
            'foto.required' => 'Pilih file foto profil terlebih dahulu.',
            'foto.max' => 'Ukuran foto profil maksimal '.round($maxKb / 1024, 1).' MB.',
        ]);

        $fotoLama = $kader->foto;
        $fotoBaru = $this->berkasService->simpanGambar($request->file('foto'), $user, 'foto');

        $kader->update(['foto_berkas_id' => $fotoBaru->id]);

        if ($fotoLama) {
            $this->berkasService->hapus($fotoLama);
        }

        $this->audit->catat($request, 'Mengganti foto profil', $kader->nama);

        return redirect()->route('profil.show')->with('sukses', 'Foto profil berhasil diperbarui.');
    }
}
