<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\Pengaturan;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\DokumenGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengaturan Kop Surat resmi (Super Admin) untuk seluruh Berita Acara & SK PDF/Word.
 */
class KopSuratController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private DokumenGeneratorService $generator,
        private AuditService $audit,
    ) {}

    public function index(): View
    {
        $kop = $this->generator->kopSurat();
        $saved = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai ?? [];
        $berkasKop = ! empty($saved['berkas_id']) ? Berkas::find($saved['berkas_id']) : null;

        return view('kop.index', compact('kop', 'berkasKop'));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'baris1' => ['required', 'string', 'max:150'],
            'baris2' => ['required', 'string', 'max:150'],
            'baris3' => ['required', 'string', 'max:180'],
            'alamat' => ['required', 'string', 'max:250'],
            'kontak' => ['required', 'string', 'max:180'],
            'berkas_kop' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $lama = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai ?? [];
        $berkasId = $lama['berkas_id'] ?? null;

        if ($request->hasFile('berkas_kop')) {
            $berkasLama = $berkasId ? Berkas::find($berkasId) : null;
            $berkasBaru = $this->berkasService->simpanDocx($request->file('berkas_kop'), $request->user(), 'berkas_kop');
            $berkasId = $berkasBaru->id;
            $this->berkasService->hapus($berkasLama);
        }

        $nilaiKop = [
            'baris1' => trim($val['baris1']),
            'baris2' => trim($val['baris2']),
            'baris3' => trim($val['baris3']),
            'alamat' => trim($val['alamat']),
            'kontak' => trim($val['kontak']),
            'berkas_id' => $berkasId,
            'diperbarui_at' => now()->toIso8601String(),
        ];

        Pengaturan::updateOrCreate(
            ['kunci' => 'KOP_SURAT'],
            ['nilai' => $nilaiKop, 'updated_by' => $request->user()->id]
        );

        // Sinkronkan juga ke Header Terkunci Workspace
        $lamaWs = Pengaturan::where('kunci', \App\Services\WorkspaceService::KUNCI_HEADER_FOOTER)->first()?->nilai ?? [];
        Pengaturan::updateOrCreate(
            ['kunci' => \App\Services\WorkspaceService::KUNCI_HEADER_FOOTER],
            [
                'nilai' => array_merge($lamaWs, [
                    'baris1' => $nilaiKop['baris1'],
                    'baris2' => $nilaiKop['baris2'],
                    'baris3' => $nilaiKop['baris3'],
                    'alamat' => $nilaiKop['alamat'],
                    'kontak' => $nilaiKop['kontak'],
                    'diperbarui_at' => now()->toIso8601String(),
                ]),
                'updated_by' => $request->user()->id,
            ]
        );

        $this->audit->catat($request, 'Memperbarui kop surat resmi', $val['baris1']);

        return redirect()->route('kop.index')->with('sukses', 'Pengaturan kop surat berhasil disimpan dan disinkronkan ke Header Terkunci Workspace.');
    }
}
