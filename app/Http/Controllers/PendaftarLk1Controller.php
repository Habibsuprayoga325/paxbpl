<?php

namespace App\Http\Controllers;

use App\Models\PendaftarLk1;
use App\Models\PengajuanLk1;
use App\Models\PenilaianLk1;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotifikasiService;
use App\Support\FormatTeks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Alur C2b: Pendaftaran Peserta LK I dari Halaman Publik & Verifikasi Komisariat.
 */
class PendaftarLk1Controller extends Controller
{
    public function __construct(
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    /**
     * Pendaftaran tamu tanpa login dari halaman publik.
     */
    public function daftarPublik(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'pengajuan_id' => ['required', 'integer', 'exists:pengajuan_lk1,id'],
            'nama' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16'],
            'nim' => ['required', 'string', 'max:50', 'regex:/^[0-9A-Za-z.\-\/]+$/'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'hp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120'],
            'alamat' => ['required', 'string', 'max:400'],
            'jurusan' => ['required', 'string', 'max:150'],
            'fakultas' => ['required', 'string', 'max:150'],
            'kampus' => ['required', 'string', 'max:150'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'angkatan' => ['required', 'integer', 'min:1990', 'max:'.((int) date('Y') + 1)],
        ], [
            'nik.required' => 'NIK wajib diisi (16 digit sesuai KTP).',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'hp.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'email.required' => 'Email aktif wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'angkatan.required' => 'Angkatan (tahun masuk kuliah) wajib diisi.',
        ]);

        $pengajuan = PengajuanLk1::with('komisariat')->findOrFail($val['pengajuan_id']);
        if (! $pengajuan->pendaftaranTerbuka()) {
            return back()->with('galat_publik', 'Maaf, pendaftaran untuk agenda LK I ini sudah ditutup.');
        }

        $nimTrim = trim($val['nim']);
        $nikTrim = trim($val['nik']);
        $duplikat = PendaftarLk1::where('pengajuan_id', $pengajuan->id)
            ->where(function ($sub) use ($nimTrim, $nikTrim) {
                $sub->whereRaw('LOWER(nim) = ?', [mb_strtolower($nimTrim)])
                    ->orWhere('nik', $nikTrim);
            })
            ->exists();
        if ($duplikat) {
            return back()->withInput()->with('galat_publik', 'NIM atau NIK tersebut sudah terdaftar pada agenda LK I ini. Gunakan fitur Cek Status Pendaftaran.');
        }

        $nomor = 'LK1-'.now()->format('Y').'-'.str_pad((string) ($pengajuan->id), 2, '0', STR_PAD_LEFT).'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $pendaftar = PendaftarLk1::create([
            'nomor' => $nomor,
            'pengajuan_id' => $pengajuan->id,
            'komisariat_id' => $pengajuan->komisariat_id,
            'nama' => FormatTeks::titleCasePuebi($val['nama']) ?: trim($val['nama']),
            'nik' => $nikTrim,
            'nim' => $nimTrim,
            'jenis_kelamin' => $val['jenis_kelamin'],
            'hp' => trim($val['hp']),
            'email' => mb_strtolower(trim($val['email'])),
            'alamat' => trim($val['alamat']),
            'jurusan' => FormatTeks::titleCasePuebi($val['jurusan']) ?: trim($val['jurusan']),
            'fakultas' => FormatTeks::titleCasePuebi($val['fakultas']) ?: trim($val['fakultas']),
            'kampus' => FormatTeks::titleCasePuebi($val['kampus']) ?: trim($val['kampus']),
            'semester' => (int) $val['semester'],
            'angkatan' => (int) $val['angkatan'],
            'status' => 'menunggu',
        ]);

        $this->notifikasi->kirimKeKomisariat(
            $pengajuan->komisariat_id,
            "Pendaftar LK I baru: {$pendaftar->nama} ({$pendaftar->kampus}) menunggu verifikasi di menu Pendaftar LK I.",
            '/pendaftar-lk1'
        );

        return redirect()->route('publik', ['cek_nim' => $pendaftar->nim])
            ->with('sukses_publik', "Pendaftaran berhasil! Nomor pendaftaran Anda: {$pendaftar->nomor}. Pantau hasil verifikasi komisariat di bawah menggunakan NIM Anda.");
    }

    /**
     * Halaman verifikasi pendaftar LK I untuk peran Komisariat.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = (string) $request->query('status', '');

        $komId = (int) $user->komisariat_id;
        $scopeKomisariat = function ($q) use ($komId): void {
            $q->where('komisariat_id', $komId)
                ->orWhereHas('pengajuan', fn ($p) => $p->where('komisariat_id', $komId));
        };

        $query = PendaftarLk1::with('pengajuan')
            ->where($scopeKomisariat)
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 1 WHEN 'diterima' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['menunggu', 'diterima', 'ditolak'], true)) {
            $query->where('status', $status);
        }

        $pendaftarList = $query->paginate(20)->withQueryString();
        $ringkasan = [
            'menunggu' => PendaftarLk1::where($scopeKomisariat)->where('status', 'menunggu')->count(),
            'diterima' => PendaftarLk1::where($scopeKomisariat)->where('status', 'diterima')->count(),
            'ditolak' => PendaftarLk1::where($scopeKomisariat)->where('status', 'ditolak')->count(),
        ];

        $pengajuanAktif = PengajuanLk1::where('komisariat_id', $user->komisariat_id)
            ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
            ->latest()
            ->first();

        $bolehTambahManual = $pengajuanAktif !== null
            && $pengajuanAktif->penilaian_dikunci_at === null
            && in_array($pengajuanAktif->status, [
                PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2,
                PengajuanLk1::STATUS_TINJAU_PENDUKUNG_RAKOR2,
                PengajuanLk1::STATUS_REVISI_PENDUKUNG_RAKOR2,
                PengajuanLk1::STATUS_ISI_RAKOR2,
                PengajuanLk1::STATUS_TINJAU_RAKOR2,
                PengajuanLk1::STATUS_REVISI_RAKOR2,
                PengajuanLk1::STATUS_RAKOR2_DISETUJUI,
                PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR2,
                PengajuanLk1::STATUS_REVISI_HASIL_RAKOR2,
                PengajuanLk1::STATUS_MENUNGGU_SK,
                PengajuanLk1::STATUS_BERJALAN,
                PengajuanLk1::STATUS_TINJAU_LAPORAN,
                PengajuanLk1::STATUS_REVISI_LAPORAN,
            ], true);

        return view('pendaftar_lk1.index', compact('pendaftarList', 'ringkasan', 'status', 'pengajuanAktif', 'bolehTambahManual'));
    }

    /**
     * Input pendaftar LK I secara manual oleh Admin Komisariat (untuk peserta yang mendaftar langsung/offline ke panitia).
     */
    public function storeManual(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $pengajuan = PengajuanLk1::where('komisariat_id', $user->komisariat_id)
            ->whereNotIn('status', [PengajuanLk1::STATUS_SELESAI, PengajuanLk1::STATUS_DITOLAK])
            ->whereNull('penilaian_dikunci_at')
            ->latest()
            ->first();

        if (! $pengajuan || $pengajuan->nomorTahap() < 4) {
            return back()->with('galat', 'Pendaftaran peserta baru dapat dilakukan setelah Berita Acara Rakor I disetujui Admin Pembinaan Anggota.');
        }

        $val = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'digits:16'],
            'nim' => ['required', 'string', 'max:50', 'regex:/^[0-9A-Za-z.\-\/]+$/'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'hp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120'],
            'alamat' => ['required', 'string', 'max:400'],
            'jurusan' => ['required', 'string', 'max:150'],
            'fakultas' => ['required', 'string', 'max:150'],
            'kampus' => ['required', 'string', 'max:150'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'angkatan' => ['required', 'integer', 'min:1990', 'max:'.((int) date('Y') + 1)],
            'status_awal' => ['nullable', Rule::in(['menunggu', 'diterima'])],
        ], [
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'hp.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'email.required' => 'Email aktif wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'angkatan.required' => 'Angkatan wajib diisi.',
        ]);

        $nim = trim($val['nim']);
        $nik = ! empty($val['nik']) ? trim((string) $val['nik']) : null;
        if (PendaftarLk1::where('pengajuan_id', $pengajuan->id)->whereRaw('LOWER(nim) = ?', [mb_strtolower($nim)])->exists()) {
            return back()->withInput()->withErrors(['nim' => 'NIM tersebut sudah terdaftar pada pengajuan LK I aktif ini.']);
        }
        if ($nik && PendaftarLk1::where('pengajuan_id', $pengajuan->id)->where('nik', $nik)->exists()) {
            return back()->withInput()->withErrors(['nik' => 'NIK tersebut sudah terdaftar pada pengajuan LK I aktif ini.']);
        }

        $statusAwal = $val['status_awal'] ?? 'diterima';
        $nomor = 'LK1-'.now()->format('Y').'-'.str_pad((string) $pengajuan->id, 2, '0', STR_PAD_LEFT).'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $pendaftar = DB::transaction(function () use ($pengajuan, $user, $val, $nim, $nik, $statusAwal, $nomor) {
            $pd = PendaftarLk1::create([
                'nomor' => $nomor,
                'pengajuan_id' => $pengajuan->id,
                'komisariat_id' => $user->komisariat_id,
                'nama' => FormatTeks::titleCasePuebi($val['nama']) ?: trim($val['nama']),
                'nik' => $nik,
                'nim' => $nim,
                'jenis_kelamin' => $val['jenis_kelamin'],
                'hp' => trim($val['hp']),
                'email' => mb_strtolower(trim($val['email'])),
                'alamat' => trim($val['alamat']),
                'jurusan' => FormatTeks::titleCasePuebi($val['jurusan']) ?: trim($val['jurusan']),
                'fakultas' => FormatTeks::titleCasePuebi($val['fakultas']) ?: trim($val['fakultas']),
                'kampus' => FormatTeks::titleCasePuebi($val['kampus']) ?: trim($val['kampus']),
                'semester' => (int) $val['semester'],
                'angkatan' => (int) $val['angkatan'],
                'status' => $statusAwal,
            ]);

            if ($statusAwal === 'diterima') {
                PenilaianLk1::firstOrCreate(
                    [
                        'pengajuan_id' => $pengajuan->id,
                        'peserta_key' => 'pendaftar:'.$pd->id,
                    ],
                    [
                        'pendaftar_id' => $pd->id,
                        'nilai' => ['afektif' => 0, 'tugas' => 0, 'tes' => 0, 'hafalan' => 0, 'psikomotorik' => 0],
                        'total_nilai' => 0,
                        'lulus' => false,
                    ]
                );
            }

            return $pd;
        });

        $this->audit->catat($request, 'Menambah pendaftar LK I secara manual', "{$pendaftar->nama} ({$pendaftar->nomor}) — status: {$statusAwal}");

        return redirect()->route('pendaftar-lk1.index')
            ->with('sukses', "Pendaftar {$pendaftar->nama} ({$pendaftar->nomor}) berhasil ditambahkan".($statusAwal === 'diterima' ? ' dan otomatis masuk daftar Peserta Penilaian MoT.' : '.'));
    }

    /**
     * Verifikasi pendaftar LK I oleh Komisariat:
     * - Diterima → otomatis masuk tabel penilaian_lk1 (Peserta Penilaian MoT, C5)
     * - Ditolak → wajib alasan (terlihat di Cek Status Publik)
     */
    public function verifikasi(Request $request, PendaftarLk1 $pendaftar): RedirectResponse
    {
        if ((int) $pendaftar->komisariat_id !== (int) $request->user()->komisariat_id) {
            abort(403);
        }

        if ($pendaftar->status !== 'menunggu') {
            return back()->with('galat', 'Pendaftar ini sudah diverifikasi ('.($pendaftar->status === 'diterima' ? 'Diterima' : 'Ditolak').') dan statusnya sudah final.');
        }

        $val = $request->validate([
            'keputusan' => ['required', Rule::in(['diterima', 'ditolak'])],
            'alasan_tolak' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:400'],
        ], [
            'alasan_tolak.required_if' => 'Tuliskan alasan penolakan agar terlihat oleh pendaftar saat cek status.',
        ]);

        DB::transaction(function () use ($pendaftar, $val) {
            $pendaftar->update([
                'status' => $val['keputusan'],
                'alasan_tolak' => $val['keputusan'] === 'ditolak' ? trim((string) $val['alasan_tolak']) : null,
            ]);

            if ($val['keputusan'] === 'diterima') {
                PenilaianLk1::firstOrCreate(
                    [
                        'pengajuan_id' => $pendaftar->pengajuan_id,
                        'peserta_key' => 'pendaftar:'.$pendaftar->id,
                    ],
                    [
                        'pendaftar_id' => $pendaftar->id,
                        'nilai' => ['afektif' => 0, 'tugas' => 0, 'tes' => 0, 'hafalan' => 0, 'psikomotorik' => 0],
                        'total_nilai' => 0,
                        'lulus' => false,
                    ]
                );
            } else {
                PenilaianLk1::where('pengajuan_id', $pendaftar->pengajuan_id)
                    ->where('pendaftar_id', $pendaftar->id)
                    ->whereNull('dikunci_at')
                    ->delete();
            }
        });

        $this->audit->catat($request, "Verifikasi pendaftar LK I ({$val['keputusan']})", "{$pendaftar->nama} ({$pendaftar->nomor})");

        return back()->with('sukses', "Pendaftar {$pendaftar->nama} berhasil ditandai ".($val['keputusan'] === 'diterima' ? 'diterima dan otomatis masuk daftar Peserta LK I.' : 'ditolak.'));
    }
}
