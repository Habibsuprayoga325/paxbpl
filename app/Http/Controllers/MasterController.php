<?php

namespace App\Http\Controllers;

use App\Models\JenisPelatihan;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\AkunService;
use App\Services\AuditService;
use App\Services\GaleriPublikService;
use App\Services\WhatsappService;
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
        private WhatsappService $whatsapp,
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

    // =========================================================================
    // PENGATURAN PENERIMA NOTIFIKASI WHATSAPP (ADMIN PEMBINAAN ANGGOTA & BPL)
    // =========================================================================

    public function notifikasiWa(): View
    {
        $penerima = $this->whatsapp->penerimaNotifikasiAdmin();
        $cfgWa = $this->whatsapp->konfigurasi();

        // Kumpulkan kandidat dari Pengurus, Kader/Instruktur, dan Akun aktif agar Super Admin tinggal pilih (mis. Faris Muammar)
        $kandidatMap = [];

        foreach (Kader::with('akun')->orderBy('nama')->get(['id', 'nama', 'hp', 'is_instruktur']) as $k) {
            $hp = trim((string) ($k->hp ?? ($k->akun?->no_hp ?? '')));
            $key = mb_strtolower(trim($k->nama));
            $kandidatMap[$key] = [
                'nama' => trim($k->nama),
                'nomor' => $hp,
                'kader_id' => $k->id,
                'user_id' => $k->akun?->id,
                'ket' => $k->is_instruktur ? 'Instruktur / Kader' : 'Kader',
            ];
        }

        foreach (Pengurus::with('kader:id,nama,no_hp')->orderBy('bidang')->orderBy('urutan')->get(['nama', 'jabatan', 'bidang', 'kader_id']) as $pg) {
            $namaClean = trim($pg->namaTampil());
            if ($namaClean === '' || $namaClean === '-') {
                continue;
            }
            $key = mb_strtolower($namaClean);
            $hpPg = trim((string) ($pg->kader?->no_hp ?? ''));
            $bidLabel = $pg->bidang === 'bpl' ? 'Pengurus BPL' : 'Pengurus Bidang Pembinaan Anggota';
            if (isset($kandidatMap[$key])) {
                $kandidatMap[$key]['ket'] = trim($pg->jabatan.' · '.$bidLabel);
                if ($kandidatMap[$key]['nomor'] === '' && $hpPg !== '') {
                    $kandidatMap[$key]['nomor'] = $hpPg;
                }
            } else {
                $kandidatMap[$key] = [
                    'nama' => $namaClean,
                    'nomor' => $hpPg,
                    'kader_id' => $pg->kader_id,
                    'user_id' => null,
                    'ket' => trim($pg->jabatan.' · '.$bidLabel),
                ];
            }
        }

        foreach (User::where('aktif', true)->whereIn('role', [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_SUPER_ADMIN])->orderBy('nama')->get(['id', 'nama', 'role', 'no_hp', 'kader_id']) as $u) {
            $key = mb_strtolower(trim($u->nama));
            if (! isset($kandidatMap[$key])) {
                $kandidatMap[$key] = [
                    'nama' => trim($u->nama),
                    'nomor' => trim((string) ($u->no_hp ?? '')),
                    'kader_id' => $u->kader_id,
                    'user_id' => $u->id,
                    'ket' => User::labelPeran($u->role),
                ];
            } elseif (empty($kandidatMap[$key]['user_id'])) {
                $kandidatMap[$key]['user_id'] = $u->id;
            }
        }

        $kandidatList = collect($kandidatMap)
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        $logWaTerbaru = WhatsappLog::query()
            ->latest('created_at')
            ->limit(15)
            ->get();

        return view('master.notifikasi-wa', compact(
            'penerima',
            'cfgWa',
            'kandidatList',
            'logWaTerbaru'
        ));
    }

    public function tetapkanNotifikasiWa(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'peran' => ['required', Rule::in([User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL])],
            'nama' => ['required', 'string', 'max:150'],
            'nomor' => ['required', 'string', 'max:30'],
            'kader_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'mode' => ['nullable', Rule::in(['tetapkan', 'tambah'])],
        ], [
            'nama.required' => 'Nama penerima WhatsApp wajib diisi.',
            'nomor.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $nomorNormal = User::normalisasiNomor($val['nomor']);
        if ($nomorNormal === null) {
            return redirect()->route('wa-notifikasi.index')
                ->withErrors(['nomor_'.$val['peran'] => 'Nomor WhatsApp tidak valid. Masukkan nomor aktif Indonesia (contoh: 081234567890 atau 6281234567890).'])
                ->withInput();
        }

        $peranTarget = (string) $val['peran'];
        $entriBaru = [
            'nama' => trim((string) $val['nama']),
            'nomor' => $nomorNormal,
            'kader_id' => ! empty($val['kader_id']) ? (int) $val['kader_id'] : null,
            'user_id' => ! empty($val['user_id']) ? (int) $val['user_id'] : null,
        ];

        $sekarang = $this->whatsapp->nomorPenerimaPeran($peranTarget);
        $mode = (string) ($val['mode'] ?? 'tambah');
        $daftarBaru = $mode === 'tetapkan' ? [$entriBaru] : array_merge($sekarang, [$entriBaru]);

        $this->whatsapp->simpanPenerimaPeran($peranTarget, $daftarBaru, $request->user());
        $labelPeran = User::labelPeran($peranTarget);
        $this->audit->catat(
            $request,
            "Menetapkan penerima notifikasi WhatsApp ({$labelPeran})",
            "{$entriBaru['nama']} ({$nomorNormal})"
        );

        return redirect()->route('wa-notifikasi.index')
            ->with('sukses', "Penerima notifikasi WhatsApp {$labelPeran} ditetapkan ke {$entriBaru['nama']} (+{$nomorNormal}).");
    }

    public function hapusNotifikasiWa(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'peran' => ['required', Rule::in([User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL])],
            'nomor' => ['required', 'string', 'max:30'],
        ]);

        $peranTarget = (string) $val['peran'];
        $nomorHapus = User::normalisasiNomor($val['nomor']) ?? trim($val['nomor']);
        $sekarang = $this->whatsapp->nomorPenerimaPeran($peranTarget);
        $sisa = array_values(array_filter(
            $sekarang,
            static fn (array $item): bool => (string) ($item['nomor'] ?? '') !== $nomorHapus
        ));

        $this->whatsapp->simpanPenerimaPeran($peranTarget, $sisa, $request->user());
        $labelPeran = User::labelPeran($peranTarget);
        $this->audit->catat($request, "Menghapus penerima notifikasi WhatsApp ({$labelPeran})", $nomorHapus);

        return redirect()->route('wa-notifikasi.index')
            ->with('sukses', "Nomor +{$nomorHapus} berhasil dihapus dari daftar penerima WhatsApp {$labelPeran}.");
    }

    public function ujiNotifikasiWa(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'peran' => ['required', Rule::in([User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL])],
        ]);

        $peranTarget = (string) $val['peran'];
        $daftar = $this->whatsapp->nomorPenerimaPeran($peranTarget);
        $labelPeran = User::labelPeran($peranTarget);

        if ($daftar === []) {
            return redirect()->route('wa-notifikasi.index')
                ->with('galat', "Belum ada nomor penerima WhatsApp yang ditetapkan untuk {$labelPeran}.");
        }

        $terkirim = 0;
        $gagal = 0;
        foreach ($daftar as $p) {
            $log = $this->whatsapp->kirimKeNomor(
                $p['nomor'],
                "Uji coba notifikasi WhatsApp untuk {$labelPeran} ({$p['nama']}). Sistem notifikasi agenda & tahapan LK I terhubung aktif.",
                $p['user_id'] ?? $request->user()?->id,
                '/tugas',
                true
            );
            if (in_array($log->status, ['terkirim', 'simulasi'], true)) {
                $terkirim++;
            } else {
                $gagal++;
            }
        }

        $this->audit->catat($request, "Menguji pengiriman WhatsApp ({$labelPeran})", "Berhasil: {$terkirim}, Gagal: {$gagal}");

        return redirect()->route('wa-notifikasi.index')
            ->with($gagal === 0 ? 'sukses' : 'galat', $gagal === 0
                ? "Pesan uji WhatsApp berhasil dikirim ke {$terkirim} penerima {$labelPeran}."
                : "Pengiriman uji selesai (berhasil: {$terkirim}, gagal: {$gagal}). Cek riwayat log di bawah.");
    }
}
