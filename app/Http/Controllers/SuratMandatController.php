<?php

namespace App\Http\Controllers;

use App\Models\JenisPelatihan;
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
        $user = $request->user()->loadMissing('kader.sertifikat');
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $query = SuratMandat::with(['kader.komisariat', 'berkas', 'pemutus'])
            ->orderByDesc('created_at');

        if (in_array($peran, [User::ROLE_KADER, User::ROLE_INSTRUKTUR], true)) {
            $query->where('kader_id', $user->kader_id);
        } elseif ($peran === User::ROLE_ADMIN_PA) {
            $query->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_PA);
        } elseif ($peran === User::ROLE_ADMIN_BPL) {
            $query->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_BPL);
        }

        $mandatList = $query->paginate(20);
        $menungguCount = $peran === User::ROLE_ADMIN_PA
            ? SuratMandat::whereIn('jenjang', SuratMandat::JENJANG_ADMIN_PA)->where('status', 'menunggu')->count()
            : ($peran === User::ROLE_ADMIN_BPL ? SuratMandat::whereIn('jenjang', SuratMandat::JENJANG_ADMIN_BPL)->where('status', 'menunggu')->count() : 0);

        $kader = $user->kader;
        $jenjangDimiliki = $kader ? $kader->jenjangUnik() : [];
        $jenjangTersedia = $kader ? SuratMandat::jenjangTersediaUntuk($kader) : [];
        $bolehLkk = in_array('LKK', $jenjangTersedia, true);

        return view('mandat.index', compact('peran', 'mandatList', 'menungguCount', 'kader', 'jenjangDimiliki', 'jenjangTersedia', 'bolehLkk'));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user()->loadMissing('kader.sertifikat');
        if (! $user->kader) {
            abort(403);
        }

        $jenjangTersedia = SuratMandat::jenjangTersediaUntuk($user->kader);

        $val = $request->validate([
            'jenjang' => ['required', Rule::in(SuratMandat::SEMUA_JENJANG)],
            'jenis_lpp' => ['nullable', 'required_if:jenjang,LPP', 'string', 'max:120'],
            'penyelenggara' => ['required', 'string', 'max:160'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'jenis_lpp.required_if' => 'Sebutkan lembaga / jenis LPP yang dituju (mis. LAPMI, LKBH, Lembaga Kesehatan).',
        ]);

        if ($val['jenjang'] === 'LKK' && $user->kader->jenis_kelamin !== 'P') {
            return back()->withInput()->withErrors([
                'jenjang' => 'Surat mandat LKK (Latihan Khusus Kohati) hanya dapat diajukan oleh kader perempuan.',
            ]);
        }

        if (! in_array($val['jenjang'], $jenjangTersedia, true)) {
            $dimiliki = $user->kader->jenjangUnik();
            if (in_array($val['jenjang'], $dimiliki, true)) {
                $pesan = "Anda sudah tercatat lulus {$val['jenjang']}, sehingga tidak dapat mengajukan surat mandat untuk jenjang tersebut lagi.";
            } elseif (in_array($val['jenjang'], ['LK III', 'SC'], true)) {
                $pesan = "Jenjang {$val['jenjang']} hanya dapat diajukan setelah Anda lulus LK II terlebih dahulu.";
            } else {
                $pesan = "Jenjang {$val['jenjang']} tidak tersedia berdasarkan riwayat pelatihan Anda.";
            }

            return back()->withInput()->withErrors(['jenjang' => $pesan]);
        }

        $penyelenggara = JenisPelatihan::formatPelaksana($val['jenjang'], $val['penyelenggara']);

        $mandat = SuratMandat::create([
            'kader_id' => $user->kader_id,
            'jenjang' => $val['jenjang'],
            'jenis_lpp' => $val['jenjang'] === 'LPP' ? trim((string) $val['jenis_lpp']) : null,
            'penyelenggara' => $penyelenggara,
            'tanggal_mulai' => $val['tanggal_mulai'],
            'tanggal_selesai' => $val['tanggal_selesai'],
            'status' => 'menunggu',
        ]);

        $tujuanRole = $mandat->adalahWewenangBpl() ? User::ROLE_ADMIN_BPL : User::ROLE_ADMIN_PA;
        $this->notifikasi->kirimKePeran(
            $tujuanRole,
            "Permohonan Surat Mandat {$mandat->labelJenjang()} dari {$user->kader->nama} ({$mandat->penyelenggara}) menunggu verifikasi di menu Tugas.",
            '/tugas'
        );
        $this->audit->catat($request, "Mengajukan surat mandat {$mandat->labelJenjang()}", $mandat->penyelenggara);

        return redirect()->route('mandat.index')->with('sukses', "Permohonan surat mandat {$mandat->labelJenjang()} berhasil dikirim ke ".User::labelPeran($tujuanRole).'.');
    }

    /**
     * Admin PA (LK II, LK III, LKK, LPP) / Admin BPL (SC) memutuskan permohonan dari menu Tugas.
     */
    public function putuskan(Request $request, SuratMandat $mandat): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $boleh = ($peran === User::ROLE_ADMIN_PA && ! $mandat->adalahWewenangBpl())
            || ($peran === User::ROLE_ADMIN_BPL && $mandat->adalahWewenangBpl());

        if (! $boleh) {
            abort(403, 'Anda tidak berwenang memproses surat mandat untuk jenjang ini.');
        }

        if ($mandat->status !== 'menunggu') {
            return back()->with('galat', 'Permohonan surat mandat ini sudah diputus sebelumnya dan bersifat final.');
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
                ? "Permohonan Surat Mandat {$mandat->labelJenjang()} ({$mandat->penyelenggara}) disetujui. File PDF sudah dapat diunduh."
                : "Permohonan Surat Mandat {$mandat->labelJenjang()} ({$mandat->penyelenggara}) ditolak. Alasan: {$mandat->alasan_tolak}";
            $this->notifikasi->kirimKeUser($mandat->kader->akun->id, $pesan, '/surat-mandat');
        }

        $this->audit->catat($request, "Memutus surat mandat {$mandat->labelJenjang()} ({$val['keputusan']})", $mandat->kader?->nama);

        return redirect()->route('tugas.index')->with('sukses', "Surat mandat {$mandat->labelJenjang()} milik {$mandat->kader?->nama} berhasil diproses.");
    }

    /**
     * Kirim & terbitkan Surat Mandat yang draf PDF-nya sudah disimpan dari Workspace (alur 2 tahap).
     */
    public function kirimDariWorkspace(Request $request, SuratMandat $mandat): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $boleh = ($peran === User::ROLE_ADMIN_PA && ! $mandat->adalahWewenangBpl())
            || ($peran === User::ROLE_ADMIN_BPL && $mandat->adalahWewenangBpl());

        if (! $boleh) {
            abort(403, 'Anda tidak berwenang menerbitkan surat mandat untuk jenjang ini.');
        }

        if ($mandat->status !== 'menunggu') {
            return back()->with('galat', 'Permohonan surat mandat ini sudah diputus sebelumnya.');
        }

        if (! $mandat->berkas_id) {
            return back()->with('galat', 'Susun dan simpan draft Surat Mandat di Workspace terlebih dahulu sebelum mengirimnya ke Kader.');
        }

        $mandat->update([
            'status' => 'disetujui',
            'alasan_tolak' => null,
            'diputus_oleh' => $user->id,
            'diputus_at' => now(),
        ]);

        $mandat->load('kader.akun');
        if ($mandat->kader?->akun) {
            $this->notifikasi->kirimKeUser(
                $mandat->kader->akun->id,
                "Permohonan Surat Mandat {$mandat->labelJenjang()} ({$mandat->penyelenggara}) disetujui dan telah dikirim. File PDF sudah dapat dilihat dan diunduh.",
                '/surat-mandat'
            );
        }

        $this->audit->catat($request, "Mengirim & menerbitkan surat mandat {$mandat->labelJenjang()} dari Workspace", $mandat->kader?->nama);

        return back()->with('sukses', "Surat mandat {$mandat->labelJenjang()} untuk {$mandat->kader?->nama} berhasil dikirim dan diterbitkan.");
    }
}
