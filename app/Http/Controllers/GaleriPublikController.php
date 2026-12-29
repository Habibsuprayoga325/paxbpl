<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\GaleriPublikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pengelolaan Galeri Foto & Video Kegiatan Halaman Publik (berbasis link URL).
 * Dapat diakses oleh Super Admin, Admin Pembinaan Anggota, dan Admin BPL.
 */
class GaleriPublikController extends Controller
{
    public function __construct(
        private GaleriPublikService $galeri,
        private AuditService $audit,
    ) {}

    public function simpan(Request $request): RedirectResponse
    {
        $rawItems = $request->input('items', []);
        if (! is_array($rawItems)) {
            $rawItems = [];
        }

        foreach ($rawItems as $idx => $item) {
            $url = trim((string) ($item['url'] ?? ''));
            if ($url !== '' && ! GaleriPublikService::urlAman($url)) {
                return back()->withInput()->with('galat', 'URL pada baris ke-'.((int) $idx + 1).' harus berupa tautan http:// atau https:// yang valid.');
            }
        }

        $tersimpan = $this->galeri->simpan($rawItems);
        $aktif = count(array_filter($tersimpan, fn ($m) => $m['publish'] && $m['url'] !== ''));

        $this->audit->catat(
            $request,
            'Memperbarui Galeri Kegiatan Halaman Publik',
            'Total media: '.count($tersimpan).', dipublikasikan: '.$aktif
        );

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_SUPER_ADMIN) {
            return redirect()->route('master.index', ['tab' => 'galeri'])
                ->with('sukses', 'Pengaturan Galeri Kegiatan berhasil disimpan ('.$aktif.' media tampil di halaman publik).');
        }

        return redirect()->route('profil-bidang.index', ['tab' => 'galeri'])
            ->with('sukses', 'Pengaturan Galeri Kegiatan berhasil disimpan ('.$aktif.' media tampil di halaman publik).');
    }
}
