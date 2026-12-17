<?php

namespace App\Http\Controllers;

use App\Models\SuratMandat;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Alur D: Permohonan Surat Mandat Training (LK II → Admin PA, SC → Admin BPL).
 */
class SuratMandatController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $query = SuratMandat::with(['kader.komisariat', 'berkas', 'pemutus'])
            ->orderByDesc('created_at');

        if (in_array($peran, [User::ROLE_KADER, User::ROLE_INSTRUKTUR], true)) {
            $query->where('kader_id', $user->kader_id);
        } elseif ($peran === User::ROLE_ADMIN_PA) {
            $query->where('jenjang', 'LK II');
        } elseif ($peran === User::ROLE_ADMIN_BPL) {
            $query->where('jenjang', 'SC');
        }

        $mandatList = $query->paginate(20);
        $menungguCount = $peran === User::ROLE_ADMIN_PA
            ? SuratMandat::where('jenjang', 'LK II')->where('status', 'menunggu')->count()
            : ($peran === User::ROLE_ADMIN_BPL ? SuratMandat::where('jenjang', 'SC')->where('status', 'menunggu')->count() : 0);

        return view('mandat.index', compact('peran', 'mandatList', 'menungguCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user()->loadMissing('kader');
        if (! $user->kader) {
            abort(403);
        }

        $val = $request->validate([
            'jenjang' => ['required', Rule::in(['LK II', 'SC'])],
            'penyelenggara' => ['required', 'string', 'max:160'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $mandat = SuratMandat::create([
            'kader_id' => $user->kader_id,
            'jenjang' => $val['jenjang'],
            'penyelenggara' => trim($val['penyelenggara']),
            'tanggal_mulai' => $val['tanggal_mulai'],
            'tanggal_selesai' => $val['tanggal_selesai'],
            'status' => 'menunggu',
        ]);

        $tujuanRole = $val['jenjang'] === 'SC' ? User::ROLE_ADMIN_BPL : User::ROLE_ADMIN_PA;
        $this->notifikasi->kirimKePeran(
            $tujuanRole,
            "Permohonan Surat Mandat {$mandat->jenjang} dari {$user->kader->nama} ({$mandat->penyelenggara}) menunggu verifikasi di menu Tugas.",
            '/tugas'
        );
        $this->audit->catat($request, "Mengajukan surat mandat {$mandat->jenjang}", $mandat->penyelenggara);

        return redirect()->route('mandat.index')->with('sukses', "Permohonan surat mandat {$mandat->jenjang} berhasil dikirim ke ".User::labelPeran($tujuanRole).'.');
    }

    /**
     * Admin PA (LK II) / Admin BPL (SC) memutuskan permohonan dari menu Tugas.
     */
    public function putuskan(Request $request, SuratMandat $mandat): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $boleh = ($peran === User::ROLE_ADMIN_PA && $mandat->jenjang === 'LK II')
            || ($peran === User::ROLE_ADMIN_BPL && $mandat->jenjang === 'SC');

        if (! $boleh) {
            abort(403, 'Anda tidak berwenang memproses surat mandat untuk jenjang ini.');
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'keputusan' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'berkas' => ['nullable', 'required_if:keputusan,disetujui', 'file', "max:{$maxKb}"],
            'alasan_tolak' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:500'],
        ], [
            'berkas.required_if' => 'Unggah file PDF surat mandat yang telah ditandatangani.',
            'alasan_tolak.required_if' => 'Tuliskan keterangan alasan penolakan.',
        ]);

        $berkasId = null;
        if ($val['keputusan'] === 'disetujui') {
            $berkasId = $this->berkasService->simpanPdf($request->file('berkas'), $user, 'berkas')->id;
        }

        $mandat->update([
            'status' => $val['keputusan'],
            'berkas_id' => $berkasId,
            'alasan_tolak' => $val['keputusan'] === 'ditolak' ? trim((string) $val['alasan_tolak']) : null,
            'diputus_oleh' => $user->id,
            'diputus_at' => now(),
        ]);

        $mandat->load('kader.akun');
        if ($mandat->kader?->akun) {
            $pesan = $val['keputusan'] === 'disetujui'
                ? "Permohonan Surat Mandat {$mandat->jenjang} ({$mandat->penyelenggara}) disetujui. File PDF sudah dapat diunduh."
                : "Permohonan Surat Mandat {$mandat->jenjang} ({$mandat->penyelenggara}) ditolak. Alasan: {$mandat->alasan_tolak}";
            $this->notifikasi->kirimKeUser($mandat->kader->akun->id, $pesan, '/surat-mandat');
        }

        $this->audit->catat($request, "Memutus surat mandat {$mandat->jenjang} ({$val['keputusan']})", $mandat->kader?->nama);

        return redirect()->route('tugas.index')->with('sukses', "Surat mandat {$mandat->jenjang} milik {$mandat->kader?->nama} berhasil diproses.");
    }
}
