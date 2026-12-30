<?php

namespace App\Http\Controllers;

use App\Models\DirektoriInstruktur;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Support\FormatTeks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pengelolaan Direktori Instruktur, Spesialisasi Materi Sindikat, dan Bagan Struktural BPL
 * di Halaman Publik — khusus wewenang Admin BPL (menu Profil & Struktur -> tab Direktori & Bagan BPL).
 */
class DirektoriInstrukturController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private AuditService $audit,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $fotoId = $request->hasFile('foto')
            ? $this->berkasService->simpanGambar($request->file('foto'), $request->user(), 'foto')->id
            : null;

        $entri = DirektoriInstruktur::create([
            'kader_id' => $data['kader_id'] ?? null,
            'nama' => FormatTeks::titleCasePuebi($data['nama']) ?: trim($data['nama']),
            'jabatan' => trim($data['jabatan']),
            'kelompok_bagan' => $data['kelompok_bagan'],
            'level' => $this->tentukanLevel($data['kelompok_bagan'], $data['jabatan']),
            'urutan' => (int) ($data['urutan'] ?? (((int) DirektoriInstruktur::max('urutan')) + 1)),
            'tampil_bagan' => $request->boolean('tampil_bagan'),
            'aktif' => $request->boolean('aktif', true),
            'foto_berkas_id' => $fotoId,
            'jenjang_training' => $this->susunJenjang($request),
            'sindikat' => $this->susunSindikat($request),
        ]);

        $this->audit->catat($request, 'Menambah direktori instruktur publik', "{$entri->nama} ({$entri->jabatan})");

        return redirect()->route('profil-bidang.index', ['tab' => 'direktori'])
            ->with('sukses', "{$entri->nama} berhasil ditambahkan ke Direktori Instruktur & Bagan BPL publik.");
    }

    public function update(Request $request, DirektoriInstruktur $direktori): RedirectResponse
    {
        $data = $this->validasi($request);

        $fotoLama = null;
        if ($request->hasFile('foto')) {
            $fotoLama = $direktori->foto;
            $direktori->foto_berkas_id = $this->berkasService->simpanGambar($request->file('foto'), $request->user(), 'foto')->id;
        }

        $direktori->fill([
            'kader_id' => $data['kader_id'] ?? null,
            'nama' => FormatTeks::titleCasePuebi($data['nama']) ?: trim($data['nama']),
            'jabatan' => trim($data['jabatan']),
            'kelompok_bagan' => $data['kelompok_bagan'],
            'level' => $this->tentukanLevel($data['kelompok_bagan'], $data['jabatan']),
            'urutan' => (int) ($data['urutan'] ?? $direktori->urutan),
            'tampil_bagan' => $request->boolean('tampil_bagan'),
            'aktif' => $request->boolean('aktif'),
            'jenjang_training' => $this->susunJenjang($request),
            'sindikat' => $this->susunSindikat($request),
        ]);
        $direktori->save();

        if ($fotoLama) {
            $this->berkasService->hapus($fotoLama);
        }

        $this->audit->catat($request, 'Memperbarui direktori instruktur publik', "{$direktori->nama} ({$direktori->jabatan})");

        return redirect()->route('profil-bidang.index', ['tab' => 'direktori'])
            ->with('sukses', "Data {$direktori->nama} berhasil diperbarui di Direktori Instruktur & Bagan BPL.");
    }

    public function destroy(Request $request, DirektoriInstruktur $direktori): RedirectResponse
    {
        $nama = $direktori->nama;
        $foto = $direktori->foto;
        $direktori->delete();
        if ($foto) {
            $this->berkasService->hapus($foto);
        }

        $this->audit->catat($request, 'Menghapus direktori instruktur publik', $nama);

        return redirect()->route('profil-bidang.index', ['tab' => 'direktori'])
            ->with('sukses', "{$nama} berhasil dihapus dari Direktori Instruktur publik.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);

        return $request->validate([
            'kader_id' => ['nullable', 'integer', 'exists:kader,id'],
            'nama' => ['required', 'string', 'max:150'],
            'jabatan' => ['required', 'string', 'max:150'],
            'kelompok_bagan' => ['required', Rule::in(array_keys(DirektoriInstruktur::KELOMPOK_BAGAN))],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'tampil_bagan' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'file', "max:{$maxKb}"],
            'jenjang_lk2' => ['nullable', 'string', 'max:120'],
            'jenjang_lkk' => ['nullable', 'string', 'max:120'],
            'jenjang_lk3' => ['nullable', 'string', 'max:120'],
            'jenjang_sc' => ['nullable', 'string', 'max:120'],
            'sindikat' => ['nullable', 'array'],
            'sindikat.*' => ['string', 'max:120'],
            'sindikat_tambahan' => ['nullable', 'string', 'max:300'],
        ], [
            'nama.required' => 'Nama lengkap instruktur wajib diisi.',
            'jabatan.required' => 'Jabatan struktural wajib diisi.',
            'foto.max' => 'Ukuran foto profil maksimal '.round($maxKb / 1024, 1).' MB.',
        ]);
    }

    private function tentukanLevel(string $kelompok, string $jabatan): int
    {
        $low = mb_strtolower($jabatan);

        return match ($kelompok) {
            'ketua_umum' => 1,
            'sekretaris_umum', 'bendahara_umum' => 2,
            'bidang_pik', 'bidang_hal', 'bidang_id', 'bidang_lain' => str_contains($low, 'wakil') || str_contains($low, 'wasek') || str_contains($low, 'anggota') ? 4 : 3,
            default => 5,
        };
    }

    /**
     * @return array<int, array{jenjang: string, pelaksana: string, tahun: int|null}>
     */
    private function susunJenjang(Request $request): array
    {
        $peta = [
            'LK II' => 'jenjang_lk2',
            'LKK' => 'jenjang_lkk',
            'LK III' => 'jenjang_lk3',
            'SC' => 'jenjang_sc',
        ];
        $hasil = [];
        foreach ($peta as $kode => $field) {
            $pel = trim((string) $request->input($field, ''));
            if ($pel !== '') {
                $hasil[] = [
                    'jenjang' => $kode,
                    'pelaksana' => FormatTeks::titleCasePuebi($pel) ?: $pel,
                    'tahun' => null,
                ];
            }
        }

        return $hasil;
    }

    /**
     * @return array<int, string>
     */
    private function susunSindikat(Request $request): array
    {
        $pilihan = (array) $request->input('sindikat', []);
        $tambahan = trim((string) $request->input('sindikat_tambahan', ''));
        if ($tambahan !== '') {
            foreach (explode(',', $tambahan) as $bag) {
                $bag = trim($bag);
                if ($bag !== '') {
                    $pilihan[] = $bag;
                }
            }
        }

        return collect($pilihan)
            ->map(fn ($s) => FormatTeks::normalisasiSindikat((string) $s))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
