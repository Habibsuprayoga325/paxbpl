<?php

namespace App\Http\Controllers;

use App\Models\JenisPelatihan;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\Pengaturan;
use App\Services\AkunService;
use App\Services\AuditService;
use App\Services\GaleriPublikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterController extends Controller
{
    public function __construct(
        private AkunService $akunService,
        private AuditService $audit,
        private GaleriPublikService $galeriPublik,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'komisariat');
        if (! in_array($tab, ['komisariat', 'pelatihan', 'materi', 'galeri'], true)) {
            $tab = 'komisariat';
        }

        $komisariatList = Komisariat::with('akun')
            ->withCount('kader')
            ->orderBy('nomor')
            ->get();

        $pelatihanList = JenisPelatihan::orderBy('urutan')->get();

        $materiFollowUp = Materi::withCount('instruktur')
            ->where('kategori', Materi::KATEGORI_FOLLOW_UP)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $materiUpgrading = Materi::withCount('instruktur')
            ->where('kategori', Materi::KATEGORI_UPGRADING)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $komisariatBolehKelolaKader = Pengaturan::komisariatBolehKelolaKader();
        $galeriItems = $this->galeriPublik->semua();

        return view('master.index', compact(
            'tab',
            'komisariatList',
            'pelatihanList',
            'materiFollowUp',
            'materiUpgrading',
            'komisariatBolehKelolaKader',
            'galeriItems'
        ));
    }

    public function toggleKomisariatKelolaKader(Request $request): RedirectResponse
    {
        $baru = ! Pengaturan::komisariatBolehKelolaKader();
        Pengaturan::updateOrCreate(
            ['kunci' => Pengaturan::KUNCI_KOMISARIAT_KELOLA_KADER],
            [
                'nilai' => ['aktif' => $baru, 'diubah_at' => now()->toIso8601String()],
                'updated_by' => $request->user()?->id,
            ]
        );

        $aksi = $baru
            ? 'Mengaktifkan akses Tambah & Impor Data Kader oleh Komisariat'
            : 'Menonaktifkan akses Tambah & Impor Data Kader oleh Komisariat';
        $this->audit->catat($request, $aksi, 'Ekspor PDF Komisariat tetap aktif.');

        return redirect()->route('master.index', ['tab' => 'komisariat'])
            ->with('sukses', $baru
                ? 'Akses Tambah & Impor Data Kader oleh Komisariat berhasil DIAKTIFKAN.'
                : 'Akses Tambah & Impor Data Kader oleh Komisariat berhasil DINONAKTIFKAN (Ekspor PDF tetap aktif).');
    }

    public function storeKomisariat(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150', 'unique:komisariat,nama'],
            'kampus' => ['nullable', 'string', 'max:150'],
        ], [
            'nama.required' => 'Nama komisariat wajib diisi.',
            'nama.unique' => 'Nama komisariat sudah terdaftar.',
        ]);

        $hasil = DB::transaction(function () use ($data) {
            $nomor = ((int) Komisariat::max('nomor')) + 1;
            $komisariat = Komisariat::create([
                'nomor' => $nomor,
                'nama' => trim($data['nama']),
                'kampus' => ! empty($data['kampus']) ? trim($data['kampus']) : null,
                'aktif' => true,
            ]);

            $akun = $this->akunService->buatAkunKomisariat($komisariat);

            return ['komisariat' => $komisariat, 'akun' => $akun];
        });

        /** @var Komisariat $kom */
        $kom = $hasil['komisariat'];
        $akunData = $hasil['akun'];

        $this->audit->catat(
            $request,
            'Menambah komisariat baru',
            "{$kom->nama} (Akun otomatis: {$akunData['user']->username})"
        );

        return redirect()->route('master.index', ['tab' => 'komisariat'])
            ->with('sukses', "Komisariat {$kom->nama} dan akun {$akunData['user']->username} berhasil dibuat.")
            ->with('sandi_sementara', [
                'judul' => 'Akun Komisariat Baru Dibuat Otomatis',
                'username' => $akunData['user']->username,
                'nama' => $kom->nama,
                'sandi' => $akunData['sandi_sementara'],
            ]);
    }

    public function updateKomisariat(Request $request, Komisariat $komisariat): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('komisariat', 'nama')->ignore($komisariat->id)],
            'kampus' => ['nullable', 'string', 'max:150'],
        ]);

        $namaLama = $komisariat->nama;
        $komisariat->nama = trim($data['nama']);
        $komisariat->kampus = ! empty($data['kampus']) ? trim($data['kampus']) : null;
        $komisariat->save();

        if ($komisariat->akun) {
            $komisariat->akun->update(['nama' => $komisariat->nama]);
        }

        $this->audit->catat($request, 'Mengubah data komisariat', "{$namaLama} → {$komisariat->nama}");

        return redirect()->route('master.index', ['tab' => 'komisariat'])
            ->with('sukses', "Data komisariat {$komisariat->nama} berhasil diperbarui.");
    }

    public function toggleKomisariat(Request $request, Komisariat $komisariat): RedirectResponse
    {
        $komisariat->aktif = ! $komisariat->aktif;
        $komisariat->save();

        $akun = $komisariat->akun;
        if ($akun) {
            $akun->aktif = $komisariat->aktif;
            $akun->save();
            if (! $akun->aktif) {
                $akun->putuskanSemuaSesi();
            }
        }

        $aksi = $komisariat->aktif ? 'Mengaktifkan komisariat' : 'Menonaktifkan komisariat';
        $this->audit->catat($request, $aksi, $komisariat->nama);

        return redirect()->route('master.index', ['tab' => 'komisariat'])
            ->with('sukses', "Komisariat {$komisariat->nama} berhasil ".($komisariat->aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function updateJenisPelatihan(Request $request, JenisPelatihan $jenisPelatihan): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $jenisPelatihan->update([
            'nama' => trim($data['nama']),
            'keterangan' => ! empty($data['keterangan']) ? trim($data['keterangan']) : null,
        ]);

        $this->audit->catat($request, 'Mengubah master jenis pelatihan', "{$jenisPelatihan->kode} — {$jenisPelatihan->nama}");

        return redirect()->route('master.index', ['tab' => 'pelatihan'])
            ->with('sukses', "Jenis pelatihan {$jenisPelatihan->kode} berhasil diperbarui.");
    }

    public function storeMateri(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kategori' => ['required', Rule::in([Materi::KATEGORI_FOLLOW_UP, Materi::KATEGORI_UPGRADING])],
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('materi', 'nama')->where('kategori', $request->input('kategori')),
            ],
        ], [
            'nama.unique' => 'Materi dengan nama tersebut sudah ada pada kategori ini.',
        ]);

        $urutan = ((int) Materi::where('kategori', $data['kategori'])->max('urutan')) + 1;
        $materi = Materi::create([
            'kategori' => $data['kategori'],
            'nama' => trim($data['nama']),
            'urutan' => $urutan,
            'aktif' => true,
        ]);

        $labelKat = $materi->kategori === Materi::KATEGORI_FOLLOW_UP ? 'Follow Up' : 'Upgrading';
        $this->audit->catat($request, 'Menambah master materi', "[{$labelKat}] {$materi->nama}");

        return redirect()->route('master.index', ['tab' => 'materi'])
            ->with('sukses', "Materi \"{$materi->nama}\" berhasil ditambahkan.");
    }

    public function updateMateri(Request $request, Materi $materi): RedirectResponse
    {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('materi', 'nama')->where('kategori', $materi->kategori)->ignore($materi->id),
            ],
        ]);

        $namaLama = $materi->nama;
        $materi->update(['nama' => trim($data['nama'])]);

        $this->audit->catat($request, 'Mengubah master materi', "{$namaLama} → {$materi->nama}");

        return redirect()->route('master.index', ['tab' => 'materi'])
            ->with('sukses', "Materi berhasil diubah menjadi \"{$materi->nama}\" (otomatis terbarui pada spesialisasi instruktur).");
    }

    public function destroyMateri(Request $request, Materi $materi): RedirectResponse
    {
        $nama = $materi->nama;
        $materi->delete();

        $this->audit->catat($request, 'Menghapus master materi', $nama);

        return redirect()->route('master.index', ['tab' => 'materi'])
            ->with('sukses', "Materi \"{$nama}\" berhasil dihapus.");
    }
}
