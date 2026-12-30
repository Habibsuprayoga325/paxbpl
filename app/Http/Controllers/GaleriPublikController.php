<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\GaleriPublikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pengelolaan Galeri Foto & Video Kegiatan Halaman Publik (tautan URL maupun unggah gambar dari perangkat).
 * Dapat diakses oleh Super Admin, Admin Pembinaan Anggota, dan Admin BPL.
 */
class GaleriPublikController extends Controller
{
    public function __construct(
        private GaleriPublikService $galeri,
        private BerkasService $berkas,
        private AuditService $audit,
    ) {}

    public function unggahGambar(Request $request): JsonResponse
    {
        $request->validate([
            'gambar' => ['required', 'file', 'max:5120'],
        ], [
            'gambar.required' => 'Pilih file gambar terlebih dahulu.',
            'gambar.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $berkas = $this->berkas->simpanGambar($request->file('gambar'), $request->user(), 'gambar');
        $url = '/publik/galeri/'.$berkas->id;

        $this->audit->catat(
            $request,
            'Mengunggah foto Galeri Kegiatan Publik dari perangkat',
            $berkas->nama_asli.' -> '.$url
        );

        return response()->json([
            'ok' => true,
            'berkas_id' => $berkas->id,
            'url' => $url,
            'nama' => pathinfo((string) $berkas->nama_asli, PATHINFO_FILENAME),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $rawItems = $request->input('items', []);
        if (! is_array($rawItems)) {
            $rawItems = [];
        }

        foreach ($rawItems as $idx => $item) {
            $url = trim((string) ($item['url'] ?? ''));
            if ($url !== '' && ! GaleriPublikService::urlAman($url)) {
                return back()->withInput()->with('galat', 'URL pada baris ke-'.((int) $idx + 1).' harus berupa tautan http://, https://, atau hasil unggah gambar dari perangkat.');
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
