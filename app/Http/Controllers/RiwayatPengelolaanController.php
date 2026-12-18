<?php

namespace App\Http\Controllers;

use App\Models\JenisPelatihan;
use App\Models\Kader;
use App\Models\RiwayatPengelolaan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\ExcelService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Alur G: Riwayat Pengelolaan Instruktur (tambah oleh Instruktur → verifikasi Admin BPL di Tugas,
 * input langsung oleh Admin BPL, dan rekap per jenis training + ekspor .xlsx).
 */
class RiwayatPengelolaanController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private ExcelService $excelService,
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $kaderId = (int) $request->user()->kader_id;

        $riwayatList = RiwayatPengelolaan::with('skBerkas')
            ->where('kader_id', $kaderId)
            ->orderByDesc('tanggal_mulai')
            ->get();

        $jenjangList = config('pabpl.urutan_jenjang');
        $ringkasan = [
            'diverifikasi' => $riwayatList->where('status', 'diverifikasi')->count(),
            'menunggu' => $riwayatList->where('status', 'menunggu')->count(),
            'ditolak' => $riwayatList->where('status', 'ditolak')->count(),
        ];

        return view('riwayat_pengelolaan.index', compact('riwayatList', 'jenjangList', 'ringkasan'));
    }

    /**
     * G1: Instruktur menambah riwayat pengelolaan (status: menunggu verifikasi Admin BPL).
     */
    public function storeInstruktur(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user()->loadMissing('kader');
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);

        $val = $request->validate([
            'jenjang' => ['required', Rule::in(config('pabpl.urutan_jenjang'))],
            'pelaksana' => ['required', 'string', 'max:160'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'peran' => ['required', Rule::in(['Koordinator', 'Anggota', 'Screener', 'Pemateri'])],
            'sk_berkas' => ['required', 'file', "max:{$maxKb}"],
        ], [
            'sk_berkas.required' => 'Unggah file PDF SK atau surat tugas pengelolaan.',
        ]);

        $berkas = $this->berkasService->simpanPdf($request->file('sk_berkas'), $user, 'sk_berkas');

        $pelaksana = JenisPelatihan::formatPelaksana($val['jenjang'], $val['pelaksana']);

        $riwayat = RiwayatPengelolaan::create([
            'kader_id' => $user->kader_id,
            'jenjang' => $val['jenjang'],
            'pelaksana' => $pelaksana,
            'tanggal_mulai' => $val['tanggal_mulai'],
            'tanggal_selesai' => $val['tanggal_selesai'] ?? null,
            'peran' => $val['peran'],
            'sk_berkas_id' => $berkas->id,
            'status' => 'menunggu',
            'sumber' => 'instruktur',
        ]);

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_BPL,
            "Riwayat pengelolaan {$riwayat->jenjang} ({$riwayat->peran}) oleh {$user->kader?->nama} menunggu verifikasi di menu Tugas.",
            '/tugas'
        );
        $this->audit->catat($request, 'Mengajukan riwayat pengelolaan instruktur', "{$riwayat->jenjang} — {$riwayat->pelaksana}");

        return redirect()->route('riwayat-pengelolaan.index')->with('sukses', 'Riwayat pengelolaan berhasil dikirim ke Admin BPL untuk diverifikasi.');
    }

    /**
     * G5: Admin BPL menginput riwayat pengelolaan langsung untuk instruktur (otomatis terverifikasi).
     */
    public function storeAdminBpl(Request $request, Kader $kader): RedirectResponse
    {
        if (! $kader->is_instruktur) {
            abort(404);
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'jenjang' => ['required', Rule::in(config('pabpl.urutan_jenjang'))],
            'pelaksana' => ['required', 'string', 'max:160'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'peran' => ['required', Rule::in(['Koordinator', 'Anggota', 'Screener', 'Pemateri'])],
            'sk_berkas' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $berkasId = $request->hasFile('sk_berkas')
            ? $this->berkasService->simpanPdf($request->file('sk_berkas'), $request->user(), 'sk_berkas')->id
            : null;

        $pelaksana = JenisPelatihan::formatPelaksana($val['jenjang'], $val['pelaksana']);

        RiwayatPengelolaan::create([
            'kader_id' => $kader->id,
            'jenjang' => $val['jenjang'],
            'pelaksana' => $pelaksana,
            'tanggal_mulai' => $val['tanggal_mulai'],
            'tanggal_selesai' => $val['tanggal_selesai'] ?? null,
            'peran' => $val['peran'],
            'sk_berkas_id' => $berkasId,
            'status' => 'diverifikasi',
            'sumber' => 'admin_bpl',
        ]);

        if ($kader->akun) {
            $this->notifikasi->kirimKeUser($kader->akun->id, "Admin BPL menambahkan riwayat pengelolaan {$val['jenjang']} ({$pelaksana}) yang langsung terverifikasi.", '/riwayat-pengelolaan');
        }
        $this->audit->catat($request, 'Menambahkan riwayat pengelolaan instruktur', "{$kader->nama} — {$val['jenjang']} ({$pelaksana})");

        return back()->with('sukses', "Riwayat pengelolaan untuk {$kader->nama} berhasil ditambahkan dan langsung terverifikasi.");
    }

    /**
     * G2: Admin BPL memverifikasi atau menolak pengajuan riwayat dari menu Tugas.
     */
    public function verifikasi(Request $request, RiwayatPengelolaan $riwayat): RedirectResponse
    {
        if ($riwayat->status !== 'menunggu') {
            return back()->with('galat', 'Riwayat pengelolaan ini sudah diproses sebelumnya.');
        }

        $val = $request->validate([
            'keputusan' => ['required', Rule::in(['diverifikasi', 'ditolak'])],
            'keterangan' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:400'],
        ]);

        $riwayat->update([
            'status' => $val['keputusan'],
            'keterangan' => $val['keputusan'] === 'ditolak' ? trim((string) $val['keterangan']) : null,
        ]);

        $riwayat->load('kader.akun');
        if ($riwayat->kader?->akun) {
            $pesan = $val['keputusan'] === 'diverifikasi'
                ? "Riwayat pengelolaan {$riwayat->jenjang} ({$riwayat->pelaksana}) telah diverifikasi Admin BPL."
                : "Riwayat pengelolaan {$riwayat->jenjang} ({$riwayat->pelaksana}) ditolak Admin BPL: {$riwayat->keterangan}";
            $this->notifikasi->kirimKeUser($riwayat->kader->akun->id, $pesan, '/riwayat-pengelolaan');
        }

        $this->audit->catat($request, "Verifikasi riwayat pengelolaan ({$val['keputusan']})", "{$riwayat->kader?->nama} — {$riwayat->jenjang}");

        return redirect()->route('tugas.index')->with('sukses', 'Riwayat pengelolaan instruktur berhasil diproses.');
    }

    /**
     * G7: Ekspor rekap instruktur × jenis training (.xlsx) untuk Admin BPL.
     */
    public function eksporRekap(Request $request): StreamedResponse
    {
        $tahun = $request->filled('tahun') ? $request->integer('tahun') : null;
        $instrukturList = Kader::with(['komisariat', 'spesialisasi', 'riwayatPengelolaan'])
            ->where('is_instruktur', true)
            ->orderBy('nama')
            ->get();

        $this->audit->catat($request, 'Mengunduh laporan Excel instruktur BPL', $tahun ? "Tahun {$tahun}" : 'Semua tahun');

        return $this->excelService->eksporRekapInstruktur($instrukturList, $tahun);
    }
}
