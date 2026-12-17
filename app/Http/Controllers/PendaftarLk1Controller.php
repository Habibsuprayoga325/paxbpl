<?php

namespace App\Http\Controllers;

use App\Models\PendaftarLk1;
use App\Models\PengajuanLk1;
use App\Models\PenilaianLk1;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotifikasiService;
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
            'nim' => ['required', 'string', 'max:50', 'regex:/^[0-9A-Za-z.\-\/]+$/'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'hp' => ['required', 'string', 'max:30'],
            'alamat' => ['required', 'string', 'max:400'],
            'jurusan' => ['required', 'string', 'max:150'],
            'fakultas' => ['required', 'string', 'max:150'],
            'kampus' => ['required', 'string', 'max:150'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
        ]);

        $pengajuan = PengajuanLk1::with('komisariat')->findOrFail($val['pengajuan_id']);
        if (! $pengajuan->pendaftaranTerbuka()) {
            return back()->with('galat_publik', 'Maaf, pendaftaran untuk agenda LK I ini sudah ditutup.');
        }

        $duplikat = PendaftarLk1::where('pengajuan_id', $pengajuan->id)
            ->where('nim', trim($val['nim']))
            ->exists();
        if ($duplikat) {
            return back()->withInput()->with('galat_publik', 'NIM tersebut sudah terdaftar pada agenda LK I ini. Gunakan fitur Cek Status Pendaftaran.');
        }

        $nomor = 'LK1-'.now()->format('Y').'-'.str_pad((string) ($pengajuan->id), 2, '0', STR_PAD_LEFT).'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $pendaftar = PendaftarLk1::create([
            'nomor' => $nomor,
            'pengajuan_id' => $pengajuan->id,
            'komisariat_id' => $pengajuan->komisariat_id,
            'nama' => trim($val['nama']),
            'nim' => trim($val['nim']),
            'jenis_kelamin' => $val['jenis_kelamin'],
            'hp' => trim($val['hp']),
            'alamat' => trim($val['alamat']),
            'jurusan' => trim($val['jurusan']),
            'fakultas' => trim($val['fakultas']),
            'kampus' => trim($val['kampus']),
            'semester' => (int) $val['semester'],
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

        $query = PendaftarLk1::with('pengajuan')
            ->where('komisariat_id', $user->komisariat_id)
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 1 WHEN 'diterima' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['menunggu', 'diterima', 'ditolak'], true)) {
            $query->where('status', $status);
        }

        $pendaftarList = $query->paginate(20)->withQueryString();
        $ringkasan = [
            'menunggu' => PendaftarLk1::where('komisariat_id', $user->komisariat_id)->where('status', 'menunggu')->count(),
            'diterima' => PendaftarLk1::where('komisariat_id', $user->komisariat_id)->where('status', 'diterima')->count(),
            'ditolak' => PendaftarLk1::where('komisariat_id', $user->komisariat_id)->where('status', 'ditolak')->count(),
        ];

        return view('pendaftar_lk1.index', compact('pendaftarList', 'ringkasan', 'status'));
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
