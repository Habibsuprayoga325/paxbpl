<?php

namespace App\Http\Controllers;

use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Form pengajuan surat permohonan dari Halaman Publik (tanpa login) → Surat Masuk Admin PA.
 */
class SuratMasukController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    public function kirimPublik(Request $request): RedirectResponse
    {
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'dari' => ['required', 'string', 'max:150'],
            'kontak' => ['required', 'string', 'max:100'],
            'perihal' => ['required', 'string', 'max:160'],
            'isi' => ['required', 'string', 'min:10', 'max:2000'],
            'berkas' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $berkasId = $request->hasFile('berkas')
            ? $this->berkasService->simpanPdf($request->file('berkas'), null, 'berkas')->id
            : null;

        $surat = SuratMasuk::create([
            'dari' => trim($val['dari']),
            'kontak' => trim($val['kontak']),
            'perihal' => trim($val['perihal']),
            'isi' => trim($val['isi']),
            'berkas_id' => $berkasId,
            'status' => 'baru',
        ]);

        $this->notifikasi->kirimKePeran(
            User::ROLE_ADMIN_PA,
            "Surat permohonan baru dari {$surat->dari}: \"{$surat->perihal}\".",
            '/surat-masuk'
        );

        return redirect()->to(route('publik').'#surat-permohonan')
            ->with('sukses_surat', 'Surat permohonan Anda berhasil dikirim ke Bidang PA HMI Cabang (P) Kabupaten Bekasi.');
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $query = SuratMasuk::with(['berkas', 'oleh'])
            ->orderByRaw("CASE status WHEN 'baru' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['baru', 'ditindaklanjuti'], true)) {
            $query->where('status', $status);
        }

        $suratList = $query->paginate(20)->withQueryString();
        $jumlahBaru = SuratMasuk::where('status', 'baru')->count();

        return view('surat_masuk.index', compact('suratList', 'jumlahBaru', 'status'));
    }

    public function tindaklanjuti(Request $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $val = $request->validate([
            'status' => ['required', Rule::in(['baru', 'ditindaklanjuti'])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $suratMasuk->update([
            'status' => $val['status'],
            'catatan' => ! empty($val['catatan']) ? trim((string) $val['catatan']) : null,
            'oleh_user_id' => $request->user()->id,
            'ditindak_at' => $val['status'] === 'ditindaklanjuti' ? now() : null,
        ]);

        $this->audit->catat($request, "Memperbarui surat masuk ({$val['status']})", "{$suratMasuk->dari} — {$suratMasuk->perihal}");

        return back()->with('sukses', 'Status surat masuk berhasil diperbarui.');
    }
}
