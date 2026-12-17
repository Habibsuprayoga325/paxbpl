<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Berkas;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Services\AuditService;
use App\Services\BerkasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Admin BPL: Template SK Word (.docx) dan Jadwal Pelatihan (LK I + LK II Cabang).
 */
class TemplateSkController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private AuditService $audit,
    ) {}

    public function index(): View
    {
        $cfgMot = Pengaturan::where('kunci', 'TEMPLATE_SK_MOT')->first()?->nilai;
        $cfgScr = Pengaturan::where('kunci', 'TEMPLATE_SK_SCREENER')->first()?->nilai;

        $berkasMot = ! empty($cfgMot['berkas_id']) ? Berkas::find($cfgMot['berkas_id']) : null;
        $berkasScr = ! empty($cfgScr['berkas_id']) ? Berkas::find($cfgScr['berkas_id']) : null;

        return view('template_sk.index', compact('berkasMot', 'berkasScr'));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'jenis' => ['required', Rule::in(['mot', 'screener'])],
            'template' => ['required', 'file', "max:{$maxKb}"],
        ], [
            'template.required' => 'Pilih file Microsoft Word (.docx) terlebih dahulu.',
        ]);

        $kunci = $val['jenis'] === 'mot' ? 'TEMPLATE_SK_MOT' : 'TEMPLATE_SK_SCREENER';
        $lamaId = Pengaturan::where('kunci', $kunci)->first()?->nilai['berkas_id'] ?? null;

        $berkasBaru = $this->berkasService->simpanDocx($request->file('template'), $request->user(), 'template');

        Pengaturan::updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => ['berkas_id' => $berkasBaru->id, 'diperbarui_at' => now()->toIso8601String()]]
        );

        if ($lamaId) {
            $this->berkasService->hapus(Berkas::find($lamaId));
        }

        $label = $val['jenis'] === 'mot' ? 'SK MoT' : 'SK Screener';
        $this->audit->catat($request, "Memperbarui template Word {$label}", $berkasBaru->nama_asli);

        return redirect()->route('template-sk.index')->with('sukses', "Template Word {$label} berhasil diperbarui.");
    }

    /**
     * Jadwal Pelatihan BPL: LK I dari pengajuan komisariat + agenda LK II cabang.
     */
    public function jadwalPelatihan(): View
    {
        $lk1List = PengajuanLk1::with(['komisariat', 'sk'])
            ->whereNotNull('tanggal_mulai')
            ->whereNotIn('status', [PengajuanLk1::STATUS_DITOLAK])
            ->orderByDesc('tanggal_mulai')
            ->get();

        $lk2List = Agenda::with(['pembuat', 'pemateriKader'])
            ->where('jenis', Agenda::JENIS_LK2)
            ->orderByDesc('tanggal')
            ->get();

        return view('jadwal_pelatihan.index', compact('lk1List', 'lk2List'));
    }
}
