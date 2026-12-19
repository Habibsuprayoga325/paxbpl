<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\WorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pengaturan Kop Surat resmi (Super Admin) — kini dipusatkan di tab Kop Surat (PA & BPL) pada menu Workspace.
 */
class KopSuratController extends Controller
{
    public function __construct(
        private WorkspaceService $workspace,
        private AuditService $audit,
    ) {}

    public function index(): RedirectResponse
    {
        return redirect()->route('workspace.index', ['tampilan' => 'kop_surat']);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'bidang' => ['nullable', 'in:pa,bpl'],
            'baris1' => ['required', 'string', 'max:150'],
            'baris2' => ['required', 'string', 'max:150'],
            'baris3' => ['required', 'string', 'max:180'],
            'alamat' => ['required', 'string', 'max:250'],
            'kontak' => ['required', 'string', 'max:180'],
            'logo' => ['nullable', 'file', "max:{$maxKb}"],
            'berkas_kop' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $bidang = ($val['bidang'] ?? 'bpl') === 'pa' ? 'pa' : 'bpl';

        $this->workspace->simpanKopSuratBidang($bidang, $val, [
            'logo' => $request->file('logo'),
            'berkas_kop' => $request->file('berkas_kop'),
        ], $request->user());

        $this->audit->catat($request, 'Memperbarui Kop Surat '.strtoupper($bidang), $val['baris1']);

        return redirect()->route('workspace.index', ['tampilan' => 'kop_surat'])
            ->with('sukses', 'Pengaturan Kop Surat '.strtoupper($bidang).' berhasil disimpan dan disinkronkan ke Workspace.');
    }
}
