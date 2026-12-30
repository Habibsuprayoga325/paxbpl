<?php

namespace App\Http\Controllers;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\AkunService;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\ExcelService;
use App\Services\NotifikasiService;
use App\Support\FormatTeks;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KaderController extends Controller
{
    public function __construct(
        private AkunService $akunService,
        private BerkasService $berkasService,
        private ExcelService $excelService,
        private AuditService $audit,
        private NotifikasiService $notifikasi,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $bolehKelola = $peran === User::ROLE_ADMIN_PA;
        $komisariatBolehKelolaKader = Pengaturan::komisariatBolehKelolaKader();
        $bolehTambahImpor = $bolehKelola || ($peran === User::ROLE_KOMISARIAT && $komisariatBolehKelolaKader);
        $bolehEkspor = in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_KOMISARIAT], true);
        $bolehLihatNim = true;

        $q = trim((string) $request->query('q', ''));
        $komisariatId = $peran === User::ROLE_KOMISARIAT
            ? (int) $user->komisariat_id
            : (int) $request->query('komisariat_id', 0);
        $jenjang = (string) $request->query('jenjang', '');
        $jk = (string) $request->query('jk', '');
        $status = (string) $request->query('status', '');

        $query = Kader::with(['komisariat', 'sertifikat', 'foto'])
            ->orderBy('nama');

        if ($komisariatId > 0) {
            $query->where('komisariat_id', $komisariatId);
        }

        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function ($sub) use ($like, $bolehLihatNim) {
                $sub->whereRaw('LOWER(nama) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(nik, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(kampus, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(jurusan, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(fakultas, \'\')) LIKE ?', [$like]);

                if ($bolehLihatNim) {
                    $sub->orWhereRaw('LOWER(COALESCE(nim, \'\')) LIKE ?', [$like]);
                }
            });
        }

        if ($jenjang !== '' && in_array($jenjang, config('pabpl.urutan_jenjang'), true)) {
            $query->whereHas('sertifikat', fn ($s) => $s->where('jenjang', $jenjang));
        }

        if (in_array($jk, ['L', 'P'], true)) {
            $query->where('jenis_kelamin', $jk);
        }

        if (in_array($status, ['aktif', 'alumni', 'nonaktif'], true)) {
            $query->where('status', $status);
        }

        $kaderList = $query->paginate(15)->withQueryString();
        $komisariatList = Komisariat::where('aktif', true)->orderBy('nomor')->get();
        $jenjangList = config('pabpl.urutan_jenjang');

        return view('kader.index', compact(
            'kaderList',
            'komisariatList',
            'jenjangList',
            'bolehKelola',
            'bolehTambahImpor',
            'bolehEkspor',
            'komisariatBolehKelolaKader',
            'bolehLihatNim',
            'peran',
            'q',
            'komisariatId',
            'jenjang',
            'jk',
            'status'
        ));
    }

    public function show(Request $request, Kader $kader): View
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_KOMISARIAT && (int) $kader->komisariat_id !== (int) $user->komisariat_id) {
            abort(403, 'Komisariat hanya dapat melihat data kader komisariatnya sendiri.');
        }

        $kader->load([
            'komisariat',
            'foto',
            'akun',
            'sertifikat.berkas',
            'spesialisasi',
            'penilaianLk1.pengajuan.komisariat',
            'agendaPenerima' => fn ($q) => $q->with('agenda')->whereNotNull('penilaian_kualitatif'),
        ]);
        $komisariatList = Komisariat::where('aktif', true)->orderBy('nomor')->get();

        return view('kader.show', [
            'kader' => $kader,
            'sertifikatList' => $kader->sertifikatTerurut(),
            'komisariatList' => $komisariatList,
            'bolehKelola' => $peran === User::ROLE_ADMIN_PA,
            'bolehLihatNim' => true,
            'bolehLihatPenilaian' => in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_INSTRUKTUR], true),
            'bolehUploadSertifikatLk1' => $peran === User::ROLE_KOMISARIAT && (int) $kader->komisariat_id === (int) $user->komisariat_id,
            'peran' => $peran,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_KOMISARIAT) {
            if (! Pengaturan::komisariatBolehKelolaKader()) {
                abort(403, 'Akses tambah data kader oleh Komisariat sedang dinonaktifkan oleh Super Admin.');
            }
            $request->merge([
                'komisariat_id' => (int) $user->komisariat_id,
                'status' => 'aktif',
            ]);
        }

        $data = $this->validasiKader($request);

        $hasil = DB::transaction(function () use ($request, $data) {
            $fotoBerkasId = null;
            if ($request->hasFile('foto')) {
                $berkas = $this->berkasService->simpanGambar($request->file('foto'), $request->user(), 'foto');
                $fotoBerkasId = $berkas->id;
            }

            $kader = Kader::create([
                'nama' => FormatTeks::titleCasePuebi($data['nama']) ?: trim($data['nama']),
                'nik' => ! empty($data['nik']) ? trim((string) $data['nik']) : null,
                'nim' => trim($data['nim']),
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => ! empty($data['tempat_lahir']) ? FormatTeks::titleCasePuebi($data['tempat_lahir']) : null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'alamat' => trim($data['alamat']),
                'hp' => ! empty($data['hp']) ? trim($data['hp']) : null,
                'email' => ! empty($data['email']) ? mb_strtolower(trim($data['email'])) : null,
                'kampus' => FormatTeks::titleCasePuebi($data['kampus']) ?: trim($data['kampus']),
                'fakultas' => FormatTeks::titleCasePuebi($data['fakultas']) ?: trim($data['fakultas']),
                'jurusan' => FormatTeks::titleCasePuebi($data['jurusan']) ?: trim($data['jurusan']),
                'angkatan' => $data['angkatan'] ?? null,
                'komisariat_id' => $data['komisariat_id'],
                'status' => $data['status'] ?? 'aktif',
                'foto_berkas_id' => $fotoBerkasId,
            ]);

            $akun = $this->akunService->buatAkunKader($kader);

            return ['kader' => $kader, 'akun' => $akun];
        });

        /** @var Kader $kader */
        $kader = $hasil['kader'];
        $akunData = $hasil['akun'];

        $pelaku = $peran === User::ROLE_KOMISARIAT
            ? 'Komisariat '.($user->komisariat?->namaSingkat() ?? $user->nama)
            : 'Admin Pembinaan Anggota';

        $this->notifikasi->kirimKePeran(
            User::ROLE_SUPER_ADMIN,
            "Akun kader baru dibuat otomatis oleh {$pelaku}: {$akunData['user']->username} ({$kader->nama}).",
            '/akun'
        );

        $this->audit->catat($request, 'Menambah data kader', "{$kader->nama} (NIM: {$kader->nim}, akun: {$akunData['user']->username})");

        return redirect()->route('kader.show', $kader)
            ->with('sukses', "Data kader {$kader->nama} dan akun {$akunData['user']->username} berhasil dibuat.")
            ->with('sandi_sementara', [
                'judul' => 'Akun Kader Baru Dibuat Otomatis',
                'username' => $akunData['user']->username,
                'nama' => $kader->nama,
                'sandi' => $akunData['sandi_sementara'],
            ]);
    }

    public function update(Request $request, Kader $kader): RedirectResponse
    {
        $data = $this->validasiKader($request, $kader->id);

        $fotoLama = null;
        DB::transaction(function () use ($request, $kader, $data, &$fotoLama) {
            if ($request->hasFile('foto')) {
                $fotoLama = $kader->foto;
                $berkasBaru = $this->berkasService->simpanGambar($request->file('foto'), $request->user(), 'foto');
                $kader->foto_berkas_id = $berkasBaru->id;
            }

            $kader->fill([
                'nama' => FormatTeks::titleCasePuebi($data['nama']) ?: trim($data['nama']),
                'nik' => ! empty($data['nik']) ? trim((string) $data['nik']) : null,
                'nim' => trim($data['nim']),
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => ! empty($data['tempat_lahir']) ? FormatTeks::titleCasePuebi($data['tempat_lahir']) : null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'alamat' => trim($data['alamat']),
                'hp' => ! empty($data['hp']) ? trim($data['hp']) : null,
                'email' => ! empty($data['email']) ? mb_strtolower(trim($data['email'])) : null,
                'kampus' => FormatTeks::titleCasePuebi($data['kampus']) ?: trim($data['kampus']),
                'fakultas' => FormatTeks::titleCasePuebi($data['fakultas']) ?: trim($data['fakultas']),
                'jurusan' => FormatTeks::titleCasePuebi($data['jurusan']) ?: trim($data['jurusan']),
                'angkatan' => $data['angkatan'] ?? null,
                'komisariat_id' => $data['komisariat_id'],
                'status' => $data['status'] ?? $kader->status,
            ]);
            $kader->save();

            if ($kader->akun) {
                $updateAkun = ['nama' => $kader->nama];
                if ($kader->email && ! User::where('email', $kader->email)->where('id', '!=', $kader->akun->id)->exists()) {
                    $updateAkun['email'] = $kader->email;
                }
                $kader->akun->update($updateAkun);
            }
        });

        if ($fotoLama) {
            $this->berkasService->hapus($fotoLama);
        }

        $this->audit->catat($request, 'Mengubah data kader', "{$kader->nama} (NIM: {$kader->nim})");

        return redirect()->route('kader.show', $kader)
            ->with('sukses', "Biodata kader {$kader->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, Kader $kader): RedirectResponse
    {
        $kader->load(['foto', 'sertifikat.berkas', 'akun']);
        $nama = $kader->nama;
        $nim = $kader->nim;

        $berkasHapus = collect();
        if ($kader->foto) {
            $berkasHapus->push($kader->foto);
        }
        foreach ($kader->sertifikat as $s) {
            if ($s->berkas) {
                $berkasHapus->push($s->berkas);
            }
        }

        DB::transaction(function () use ($kader) {
            if ($kader->akun && $kader->akun->role === User::ROLE_KADER) {
                $kader->akun->delete();
            }
            $kader->delete();
        });

        // Hapus file fisik setelah transaksi DB sukses hanya jika tidak dipakai entitas lain (aman untuk SK Kelulusan kolektif)
        foreach ($berkasHapus as $berkas) {
            $this->berkasService->hapusJikaTidakDipakai($berkas);
        }

        $this->audit->catat($request, 'Menghapus data kader', "{$nama} (NIM: {$nim})");

        return redirect()->route('kader.index')
            ->with('sukses', "Data kader {$nama} beserta seluruh berkas terkait berhasil dihapus.");
    }

    public function unduhTemplate(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_KOMISARIAT && ! Pengaturan::komisariatBolehKelolaKader()) {
            abort(403, 'Akses impor data kader oleh Komisariat sedang dinonaktifkan oleh Super Admin.');
        }

        return $this->excelService->unduhTemplateImporKader(
            $peran === User::ROLE_KOMISARIAT ? $user->komisariat : null
        );
    }

    public function impor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_KOMISARIAT && ! Pengaturan::komisariatBolehKelolaKader()) {
            abort(403, 'Akses impor data kader oleh Komisariat sedang dinonaktifkan oleh Super Admin.');
        }

        $maxKb = (int) config('pabpl.xlsx_max_kb', 5120);
        $request->validate([
            'file_excel' => ['required', 'file', 'mimes:xlsx,xls', "max:{$maxKb}"],
        ], [
            'file_excel.required' => 'Pilih file Excel (.xlsx) terlebih dahulu.',
            'file_excel.mimes' => 'File harus berformat Excel (.xlsx atau .xls).',
        ]);

        $paksaKomisariatId = $peran === User::ROLE_KOMISARIAT ? (int) $user->komisariat_id : null;
        $timpaDataAda = $request->has('timpa_data_ada') ? $request->boolean('timpa_data_ada') : true;

        try {
            $hasil = $this->excelService->parseImporKader($request->file('file_excel'), $paksaKomisariatId, $timpaDataAda);
        } catch (\Throwable $e) {
            return back()->with('galat', 'File Excel tidak dapat dibaca. Pastikan menggunakan template resmi (.xlsx).');
        }

        if ($hasil['total'] === 0) {
            return back()->with('galat', 'File Excel tidak berisi baris data kader.');
        }

        $akunTerbuat = [];
        $diperbarui = [];

        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        DB::transaction(function () use ($hasil, $paksaKomisariatId, &$akunTerbuat, &$diperbarui) {
            $dipakaiUsernames = [];
            $dipakaiEmails = [];
            if (! empty($hasil['siap'])) {
                foreach (User::select(['username', 'email'])->get() as $uEx) {
                    $dipakaiUsernames[mb_strtolower(trim((string) $uEx->username))] = true;
                    if (! empty($uEx->email)) {
                        $dipakaiEmails[mb_strtolower(trim((string) $uEx->email))] = true;
                    }
                }
            }

            foreach ($hasil['siap'] as $row) {
                $kader = Kader::create([
                    'nama' => $row['nama'],
                    'nik' => $row['nik'],
                    'nim' => $row['nim'],
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'alamat' => $row['alamat'],
                    'jurusan' => $row['jurusan'],
                    'fakultas' => $row['fakultas'],
                    'kampus' => $row['kampus'],
                    'komisariat_id' => $row['komisariat_id'],
                    'hp' => $row['hp'],
                    'email' => $row['email'],
                    'angkatan' => $row['angkatan'],
                    'status' => 'aktif',
                ]);

                $akun = $this->akunService->buatAkunKader($kader, null, $dipakaiUsernames, $dipakaiEmails);
                $akunTerbuat[] = [
                    'baris' => $row['baris'],
                    'nama' => $kader->nama,
                    'nik' => $kader->nik,
                    'nim' => $kader->nim,
                    'username' => $akun['user']->username,
                    'sandi' => $akun['sandi_sementara'],
                ];
            }

            $perbaruiRows = $hasil['perbarui'] ?? [];
            $kaderMap = $perbaruiRows !== []
                ? Kader::with('akun')->whereIn('id', array_column($perbaruiRows, 'kader_id'))->get()->keyBy('id')
                : collect();

            foreach ($perbaruiRows as $row) {
                $kader = $kaderMap->get($row['kader_id']);
                if (! $kader) {
                    continue;
                }
                if ($paksaKomisariatId !== null && (int) $kader->komisariat_id !== $paksaKomisariatId) {
                    continue;
                }

                $kader->fill([
                    'nama' => $row['nama'],
                    'nik' => $row['nik'] !== null ? $row['nik'] : $kader->nik,
                    'nim' => $row['nim'] !== '' ? $row['nim'] : $kader->nim,
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'alamat' => $row['alamat'] !== '' ? $row['alamat'] : $kader->alamat,
                    'jurusan' => $row['jurusan'] !== '' ? $row['jurusan'] : $kader->jurusan,
                    'fakultas' => $row['fakultas'] !== '' ? $row['fakultas'] : $kader->fakultas,
                    'kampus' => $row['kampus'] !== '' ? $row['kampus'] : $kader->kampus,
                    'komisariat_id' => $paksaKomisariatId !== null ? $paksaKomisariatId : $row['komisariat_id'],
                    'hp' => $row['hp'] !== null ? $row['hp'] : $kader->hp,
                    'email' => $row['email'] !== null ? $row['email'] : $kader->email,
                    'angkatan' => $row['angkatan'] !== null ? $row['angkatan'] : $kader->angkatan,
                ]);
                $kader->save();

                if ($kader->akun) {
                    $updateAkun = ['nama' => $kader->nama];
                    if ($kader->email && ! User::where('email', $kader->email)->where('id', '!=', $kader->akun->id)->exists()) {
                        $updateAkun['email'] = $kader->email;
                    }
                    $kader->akun->update($updateAkun);
                }

                $diperbarui[] = [
                    'baris' => $row['baris'],
                    'nama' => $kader->nama,
                    'nik' => $kader->nik ?: '-',
                    'nim' => $kader->nim,
                ];
            }
        });

        $jmlBerhasil = count($akunTerbuat);
        $jmlDiperbarui = count($diperbarui);
        $jmlGagal = count($hasil['gagal']);

        if ($jmlBerhasil > 0) {
            $pelaku = $peran === User::ROLE_KOMISARIAT
                ? 'Komisariat '.($user->komisariat?->namaSingkat() ?? $user->nama)
                : 'Admin Pembinaan Anggota';
            $this->notifikasi->kirimKePeran(
                User::ROLE_SUPER_ADMIN,
                "Impor Excel oleh {$pelaku} membuat {$jmlBerhasil} akun kader baru secara otomatis.",
                '/akun'
            );
        }

        $this->audit->catat(
            $request,
            'Impor data kader dari Excel',
            "Baru: {$jmlBerhasil} baris, Diperbarui: {$jmlDiperbarui} baris, Gagal: {$jmlGagal} baris"
        );

        $bagianPesan = [];
        if ($jmlBerhasil > 0) {
            $bagianPesan[] = "{$jmlBerhasil} kader baru ditambahkan";
        }
        if ($jmlDiperbarui > 0) {
            $bagianPesan[] = "{$jmlDiperbarui} kader diperbarui dengan data baru";
        }
        if ($jmlGagal > 0) {
            $bagianPesan[] = "{$jmlGagal} baris dilewati karena tidak valid";
        }
        $ringkasan = $bagianPesan !== [] ? implode(', ', $bagianPesan).'.' : 'Tidak ada perubahan data.';

        return redirect()->route('kader.index')
            ->with('sukses', 'Impor selesai: '.$ringkasan)
            ->with('hasil_impor', [
                'berhasil' => $akunTerbuat,
                'diperbarui' => $diperbarui,
                'gagal' => $hasil['gagal'],
            ]);
    }

    public function ekspor(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_KOMISARIAT) {
            $ids = [(int) $user->komisariat_id];
        } else {
            $ids = array_values(array_filter(array_map('intval', (array) $request->input('komisariat_ids', []))));
            if ($ids === []) {
                $ids = Komisariat::where('aktif', true)->orderBy('nomor')->pluck('id')->all();
            }
        }

        $this->audit->catat($request, 'Ekspor data kader ke Excel', 'Jumlah komisariat dipilih: '.count($ids));

        return $this->excelService->eksporDataKader($ids);
    }

    public function eksporPdf(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_KOMISARIAT) {
            $ids = [(int) $user->komisariat_id];
            $sembunyikanNim = false;
        } else {
            $ids = array_values(array_filter(array_map('intval', (array) $request->input('komisariat_ids', []))));
            if ($ids === []) {
                $ids = Komisariat::where('aktif', true)->orderBy('nomor')->pluck('id')->all();
            }
            $sembunyikanNim = false;
        }

        $jenjang = trim((string) $request->input('jenjang', ''));
        $status = trim((string) $request->input('status', ''));

        $komisariatList = Komisariat::whereIn('id', $ids)->orderBy('nomor')->get();
        $query = Kader::with(['komisariat', 'sertifikat'])
            ->whereIn('komisariat_id', $komisariatList->pluck('id'))
            ->orderBy('komisariat_id')
            ->orderBy('nama');

        $filterBagian = [];
        if ($jenjang !== '' && in_array($jenjang, config('pabpl.urutan_jenjang'), true)) {
            $query->whereHas('sertifikat', fn ($s) => $s->where('jenjang', $jenjang));
            $filterBagian[] = "Jenjang {$jenjang}";
        }
        if (in_array($status, ['aktif', 'alumni', 'nonaktif'], true)) {
            $query->where('status', $status);
            $filterBagian[] = 'Status '.ucfirst($status);
        }

        $kaderList = $query->get();
        $ringkasanKomisariat = $komisariatList->count() === 1
            ? ($komisariatList->first()?->nama ?? 'Komisariat')
            : ($komisariatList->count() === Komisariat::where('aktif', true)->count()
                ? 'Semua Komisariat ('.$komisariatList->count().')'
                : $komisariatList->map(fn ($k) => $k->namaSingkat())->implode(', '));
        $filterRingkas = implode(' · ', $filterBagian);

        if (! is_dir(storage_path('fonts'))) {
            @mkdir(storage_path('fonts'), 0755, true);
        }

        $pdfBytes = Pdf::loadView('pdf.data-kader', [
            'kaderList' => $kaderList,
            'sembunyikanNim' => $sembunyikanNim,
            'ringkasanKomisariat' => $ringkasanKomisariat,
            'filterRingkas' => $filterRingkas,
        ])->setPaper('a4', 'landscape')->output();

        $this->audit->catat($request, 'Ekspor data kader ke PDF', 'Komisariat: '.count($ids).', Total kader: '.$kaderList->count());

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Data_Kader_'.now()->format('Y-m-d').'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function eksporCsv(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_KOMISARIAT) {
            $ids = [(int) $user->komisariat_id];
        } else {
            $ids = array_values(array_filter(array_map('intval', (array) $request->input('komisariat_ids', []))));
            if ($ids === []) {
                $ids = Komisariat::where('aktif', true)->orderBy('nomor')->pluck('id')->all();
            }
        }

        $this->audit->catat($request, 'Ekspor data kader ke CSV', 'Jumlah komisariat dipilih: '.count($ids));

        return $this->excelService->eksporDataKaderCsv($ids);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiKader(Request $request, ?int $ignoreId = null): array
    {
        $fotoMaxKb = (int) config('pabpl.foto_max_kb', 5120);

        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nik' => [$ignoreId === null ? 'required' : 'nullable', 'digits:16', Rule::unique('kader', 'nik')->ignore($ignoreId)],
            'nim' => [
                'required',
                'string',
                'max:50',
                'regex:/^[0-9A-Za-z.\-\/]+$/',
                Rule::unique('kader', 'nim')->ignore($ignoreId),
            ],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'alamat' => ['required', 'string', 'max:500'],
            'hp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120'],
            'kampus' => ['required', 'string', 'max:150'],
            'fakultas' => ['required', 'string', 'max:150'],
            'jurusan' => ['required', 'string', 'max:150'],
            'angkatan' => ['required', 'integer', 'min:1990', 'max:'.((int) date('Y') + 1)],
            'komisariat_id' => ['required', 'integer', 'exists:komisariat,id'],
            'status' => ['nullable', Rule::in(['aktif', 'alumni', 'nonaktif'])],
            'foto' => ['nullable', 'file', "max:{$fotoMaxKb}"],
        ], [
            'nik.required' => 'NIK wajib diisi (16 digit sesuai KTP).',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada kader lain.',
            'nim.unique' => 'NIM ini sudah terdaftar pada kader lain.',
            'nim.regex' => 'Format NIM hanya boleh berisi huruf, angka, titik, strip, atau garis miring tanpa spasi.',
            'jenis_kelamin.in' => 'Pilih jenis kelamin Laki-laki atau Perempuan.',
            'hp.required' => 'No. HP / WhatsApp wajib diisi.',
            'email.required' => 'Email aktif wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'angkatan.required' => 'Angkatan (tahun masuk kuliah) wajib diisi.',
            'foto.max' => 'Ukuran foto profil maksimal '.round($fotoMaxKb / 1024, 1).' MB.',
        ]);
    }
}
