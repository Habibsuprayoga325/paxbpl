<?php

namespace App\Http\Controllers;

use App\Models\DirektoriInstruktur;
use App\Models\Kader;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\ProfilBidang;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\GaleriPublikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu Profil & Struktur untuk Admin Pembinaan Anggota (bidang = pa) & Admin BPL (bidang = bpl).
 * Perubahan langsung tampil pada Halaman Publik (/).
 */
class ProfilBidangController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private AuditService $audit,
        private GaleriPublikService $galeriPublik,
    ) {}

    public function index(Request $request): View
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $bidang = $peran === User::ROLE_ADMIN_BPL ? 'bpl' : 'pa';
        $tab = (string) $request->query('tab', 'profil');
        $tabValid = $bidang === 'bpl' ? ['profil', 'direktori', 'galeri'] : ['profil', 'galeri'];
        if (! in_array($tab, $tabValid, true)) {
            $tab = 'profil';
        }

        $direktoriList = collect();
        if ($bidang === 'bpl') {
            DirektoriInstruktur::seedBawaanJikaKosong();
            $direktoriList = DirektoriInstruktur::with(['kader.foto', 'foto'])
                ->orderBy('urutan')
                ->orderBy('nama')
                ->get();
        }

        $profil = ProfilBidang::firstOrCreate(
            ['bidang' => $bidang],
            ['periode' => date('Y').'–'.((int) date('Y') + 1), 'profil' => '']
        );
        $pengurusList = Pengurus::with(['kader.foto', 'foto'])
            ->where('bidang', $bidang)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        // Untuk BPL pengurus diambil dari data instruktur; untuk Bidang Pembinaan Anggota opsional pilih dari kader atau nama manual
        $kandidat = $bidang === 'bpl'
            ? Kader::where('is_instruktur', true)->orderBy('nama')->get()
            : Kader::where('status', 'aktif')->orderBy('nama')->get();

        $kontakPublik = Pengaturan::where('kunci', 'KONTAK_PUBLIK')->first()?->nilai ?? [];
        $galeriItems = $this->galeriPublik->semua();

        return view('profil_bidang.index', compact('bidang', 'tab', 'profil', 'pengurusList', 'kandidat', 'kontakPublik', 'galeriItems', 'direktoriList'));
    }

    public function updateProfil(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $bidang = $peran === User::ROLE_ADMIN_BPL ? 'bpl' : 'pa';

        $val = $request->validate([
            'periode' => ['required', 'string', 'max:40'],
            'profil' => ['required', 'string', 'max:2500'],
            'sambutan_ketum' => ['nullable', 'string', 'max:2500'],
            'nama_ketum' => ['nullable', 'string', 'max:120'],
            'kontak_email' => ['nullable', 'email', 'max:120'],
            'kontak_wa' => ['nullable', 'string', 'max:50'],
            'instagram' => ['nullable', 'string', 'max:80'],
            'alamat_sekretariat' => ['nullable', 'string', 'max:300'],
        ]);

        ProfilBidang::updateOrCreate(
            ['bidang' => $bidang],
            [
                'periode' => trim($val['periode']),
                'profil' => trim($val['profil']),
            ]
        );

        if ($bidang === 'pa') {
            $kontak = Pengaturan::where('kunci', 'KONTAK_PUBLIK')->first()?->nilai ?? [];
            $kontak['sambutan_ketum'] = trim((string) ($val['sambutan_ketum'] ?? ($kontak['sambutan_ketum'] ?? '')));
            $kontak['nama_ketum'] = trim((string) ($val['nama_ketum'] ?? ($kontak['nama_ketum'] ?? 'Ketua Umum Cabang')));
            $kontak['email'] = trim((string) ($val['kontak_email'] ?? ($kontak['email'] ?? '')));
            $kontak['wa'] = trim((string) ($val['kontak_wa'] ?? ($kontak['wa'] ?? '')));
            $kontak['instagram'] = trim((string) ($val['instagram'] ?? ($kontak['instagram'] ?? '')));
            $kontak['alamat'] = trim((string) ($val['alamat_sekretariat'] ?? ($kontak['alamat'] ?? '')));

            Pengaturan::updateOrCreate(['kunci' => 'KONTAK_PUBLIK'], ['nilai' => $kontak]);
        }

        $this->audit->catat($request, 'Memperbarui profil bidang '.strtoupper($bidang), "Periode: {$val['periode']}");

        return redirect()->route('profil-bidang.index')->with('sukses', 'Profil bidang dan informasi halaman publik berhasil diperbarui.');
    }

    public function storePengurus(Request $request): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $bidang = $peran === User::ROLE_ADMIN_BPL ? 'bpl' : 'pa';
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);

        $val = $request->validate([
            'jabatan' => ['required', 'string', 'max:120'],
            'kader_id' => ['nullable', 'integer', 'exists:kader,id'],
            'nama' => ['nullable', 'string', 'max:120'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'foto' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        // Sesuai Flowchart: Struktur kepengurusan BPL wajib diambil dari data instruktur
        if ($bidang === 'bpl') {
            if (empty($val['kader_id'])) {
                return back()->withInput()->withErrors(['kader_id' => 'Pengurus BPL wajib dipilih dari data instruktur yang terdaftar.']);
            }
            $adalahInstruktur = Kader::where('id', $val['kader_id'])->where('is_instruktur', true)->exists();
            if (! $adalahInstruktur) {
                return back()->withInput()->withErrors(['kader_id' => 'Kader yang dipilih belum berstatus instruktur BPL.']);
            }
            $val['nama'] = null;
        } elseif (empty($val['kader_id']) && empty($val['nama'])) {
            return back()->with('galat', 'Pilih kader/instruktur atau isi nama pengurus secara manual.');
        }

        $fotoId = $request->hasFile('foto')
            ? $this->berkasService->simpanGambar($request->file('foto'), $request->user(), 'foto')->id
            : null;

        $urutan = $val['urutan'] ?? (((int) Pengurus::where('bidang', $bidang)->max('urutan')) + 1);

        Pengurus::create([
            'bidang' => $bidang,
            'jabatan' => trim($val['jabatan']),
            'kader_id' => $val['kader_id'] ?? null,
            'nama' => ! empty($val['nama']) ? trim((string) $val['nama']) : null,
            'foto_berkas_id' => $fotoId,
            'urutan' => $urutan,
        ]);

        $this->audit->catat($request, 'Menambah pengurus bidang '.strtoupper($bidang), $val['jabatan']);

        return redirect()->route('profil-bidang.index')->with('sukses', 'Pengurus baru berhasil ditambahkan ke halaman publik.');
    }

    public function destroyPengurus(Request $request, Pengurus $pengurus): RedirectResponse
    {
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $bidang = $peran === User::ROLE_ADMIN_BPL ? 'bpl' : 'pa';

        if ($pengurus->bidang !== $bidang) {
            abort(403);
        }

        $foto = $pengurus->foto;
        $jabatan = $pengurus->jabatan;
        $pengurus->delete();
        $this->berkasService->hapus($foto);

        $this->audit->catat($request, 'Menghapus pengurus bidang '.strtoupper($bidang), $jabatan);

        return back()->with('sukses', "Pengurus {$jabatan} berhasil dihapus.");
    }
}
