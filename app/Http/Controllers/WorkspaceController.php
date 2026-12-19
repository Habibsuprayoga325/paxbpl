<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Berkas;
use App\Models\PengajuanLk1;
use App\Models\SkLk1;
use App\Models\SuratMandat;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\WorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fitur Workspace Dokumen Resmi (terinspirasi SIMBA):
 * - Menu Hub Workspace & pengaturan Header/Footer Terkunci: KHUSUS Super Admin.
 * - Editor Split-Pane (Header/Footer terkunci + Editor Isi + Live A4 Preview + Ekspor PDF/CSV):
 *   Super Admin (seluruh format baku & dokumen), Admin BPL (SK MoT, SK Screener, Mandat SC, Berita Acara),
 *   dan Admin PA (Surat Mandat PA & Berita Acara).
 */
class WorkspaceController extends Controller
{
    public function __construct(
        private WorkspaceService $workspace,
        private BerkasService $berkasService,
        private AuditService $audit,
    ) {}

    // =========================================================================
    // 1. HUB WORKSPACE SUPER ADMIN (COVER / INDEKS / HEADER & FOOTER TERKUNCI)
    // =========================================================================

    public function index(Request $request): View
    {
        $tampilan = in_array($request->query('tampilan'), ['cover', 'indeks', 'kop_surat', 'header_footer'], true)
            ? (string) $request->query('tampilan')
            : 'cover';

        $kopAktif = $request->query('kop') === 'pa' ? 'pa' : 'bpl';
        $hf = $this->workspace->headerFooter($kopAktif);
        $kopPa = $hf['kop_pa'];
        $kopBpl = $hf['kop_bpl'];

        if ($tampilan === 'header_footer') {
            return view('workspace.header-footer', compact('hf', 'kopPa', 'kopBpl', 'kopAktif'));
        }

        $berkasKopPa = ! empty($kopPa['berkas_id']) ? Berkas::find((int) $kopPa['berkas_id']) : null;
        $berkasKopBpl = ! empty($kopBpl['berkas_id']) ? Berkas::find((int) $kopBpl['berkas_id']) : null;

        $templateSaved = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE)
            ->where('sumber_id', 0)
            ->get()
            ->keyBy('jenis');

        $kartuDokumen = [];
        foreach (WorkspaceDokumen::SEMUA_JENIS as $jenis) {
            $rec = $templateSaved->get($jenis);
            $konten = $this->workspace->templateUntukJenis($jenis);
            $kartuDokumen[] = [
                'jenis' => $jenis,
                'label' => WorkspaceDokumen::labelJenis($jenis),
                'deskripsi' => WorkspaceDokumen::deskripsiJenis($jenis),
                'judul_cover' => (string) ($konten['tentang'] ?? $konten['judul_dokumen'] ?? WorkspaceDokumen::labelJenis($jenis)),
                'nomor' => (string) ($konten['nomor'] ?? '-'),
                'sudah_disimpan' => $rec !== null,
                'updated_at' => $rec?->updated_at,
            ];
        }

        // Indeks dokumen nyata dari seluruh sistem untuk ditinjau / diekspor di Workspace
        $indeksDokumen = collect();

        foreach (SkLk1::with('pengajuan.komisariat')->orderByDesc('created_at')->limit(15)->get() as $sk) {
            $wsJenis = $sk->jenis === 'mot' ? WorkspaceDokumen::JENIS_SK_MOT : WorkspaceDokumen::JENIS_SK_SCREENER;
            $indeksDokumen->push([
                'jenis' => $wsJenis,
                'label_jenis' => WorkspaceDokumen::labelJenis($wsJenis),
                'judul' => $sk->labelJenis().' — '.($sk->pengajuan?->komisariat?->namaSingkat() ?? '-'),
                'sub' => 'Nomor: '.$sk->nomor,
                'tanggal' => $sk->created_at,
                'url' => route('workspace.editor', [
                    'jenis' => $wsJenis,
                    'sumber' => WorkspaceDokumen::SUMBER_SK_LK1,
                    'id' => $sk->id,
                ]),
            ]);
        }

        foreach (SuratMandat::with('kader.komisariat')->orderByDesc('created_at')->limit(15)->get() as $m) {
            $indeksDokumen->push([
                'jenis' => WorkspaceDokumen::JENIS_SURAT_MANDAT,
                'label_jenis' => 'Surat Mandat',
                'judul' => "Surat Mandat {$m->labelJenjang()} — {$m->kader?->nama}",
                'sub' => ($m->penyelenggara ?? '-').' · Status: '.ucfirst($m->status),
                'tanggal' => $m->created_at,
                'url' => route('workspace.editor', [
                    'jenis' => WorkspaceDokumen::JENIS_SURAT_MANDAT,
                    'sumber' => WorkspaceDokumen::SUMBER_SURAT_MANDAT,
                    'id' => $m->id,
                ]),
            ]);
        }

        foreach (Agenda::with('pembuat')->where(fn ($q) => $q->whereNotNull('berita_acara_berkas_id')->orWhere('status', Agenda::STATUS_SELESAI))->orderByDesc('tanggal')->limit(15)->get() as $a) {
            $indeksDokumen->push([
                'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                'label_jenis' => 'Berita Acara',
                'judul' => 'Berita Acara: '.$a->judul,
                'sub' => $a->labelJenis().' · '.$a->tanggal?->format('d/m/Y'),
                'tanggal' => $a->updated_at,
                'url' => route('workspace.editor', [
                    'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                    'sumber' => WorkspaceDokumen::SUMBER_AGENDA,
                    'id' => $a->id,
                ]),
            ]);
        }

        foreach (PengajuanLk1::with('komisariat')->whereNotNull('berita_acara_berkas_id')->orderByDesc('updated_at')->limit(10)->get() as $p) {
            $indeksDokumen->push([
                'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                'label_jenis' => 'Berita Acara LK I',
                'judul' => 'Berita Acara LK I — '.($p->komisariat?->namaSingkat() ?? '-'),
                'sub' => $p->tempat ?? '-',
                'tanggal' => $p->updated_at,
                'url' => route('workspace.editor', [
                    'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                    'sumber' => WorkspaceDokumen::SUMBER_PENGAJUAN_LK1,
                    'id' => $p->id,
                ]),
            ]);
        }

        $indeksDokumen = $indeksDokumen->sortByDesc('tanggal')->values();

        return view('workspace.index', compact('tampilan', 'hf', 'kopPa', 'kopBpl', 'berkasKopPa', 'berkasKopBpl', 'kartuDokumen', 'indeksDokumen'));
    }

    /**
     * Simpan pengaturan Kop Surat Bidang PA atau BPL dari tab Kop Surat di Hub Workspace (Super Admin).
     */
    public function simpanKopSurat(Request $request): RedirectResponse|JsonResponse
    {
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        $val = $request->validate([
            'bidang' => ['required', 'in:pa,bpl'],
            'baris1' => ['required', 'string', 'max:150'],
            'baris2' => ['required', 'string', 'max:150'],
            'baris3' => ['required', 'string', 'max:180'],
            'alamat' => ['required', 'string', 'max:250'],
            'kontak' => ['required', 'string', 'max:180'],
            'logo' => ['nullable', 'file', "max:{$maxKb}"],
            'hapus_logo' => ['nullable', 'boolean'],
            'logo_width' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_height' => ['nullable', 'integer', 'min:28', 'max:180'],
            'berkas_kop' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $bidang = $val['bidang'] === 'pa' ? 'pa' : 'bpl';

        $this->workspace->simpanKopSuratBidang($bidang, $val, [
            'logo' => $request->file('logo'),
            'berkas_kop' => $request->file('berkas_kop'),
        ], $request->user());

        $this->audit->catat($request, 'Memperbarui Kop Surat '.strtoupper($bidang), $val['baris1']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'saved_at' => now()->format('H:i:s')]);
        }

        return redirect()->route('workspace.index', ['tampilan' => 'kop_surat', 'kop' => $bidang])
            ->with('sukses', 'Kop Surat '.($bidang === 'pa' ? 'Bidang PA' : 'BPL').' berhasil disimpan dan langsung tersinkron ke seluruh dokumen Workspace.');
    }

    public function simpanHeaderFooter(Request $request): RedirectResponse|JsonResponse
    {
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        $val = $request->validate([
            'kop_aktif' => ['nullable', 'in:pa,bpl'],
            'baris1' => ['nullable', 'string', 'max:150'],
            'baris2' => ['nullable', 'string', 'max:150'],
            'baris3' => ['nullable', 'string', 'max:180'],
            'alamat' => ['nullable', 'string', 'max:250'],
            'kontak' => ['nullable', 'string', 'max:180'],
            'kop_html' => ['nullable', 'string', 'max:30000'],
            'garis_gaya' => ['nullable', 'in:tebal_tipis,ganda,tunggal,tanpa'],
            'garis_atas_px' => ['nullable', 'integer', 'min:1', 'max:8'],
            'garis_bawah_px' => ['nullable', 'integer', 'min:0', 'max:6'],
            'garis_jarak_px' => ['nullable', 'integer', 'min:1', 'max:8'],
            'garis_warna' => ['nullable', 'string', 'max:20'],
            'garis_kiri_px' => ['nullable', 'integer', 'min:0', 'max:160'],
            'garis_lebar_pct' => ['nullable', 'integer', 'min:30', 'max:100'],
            'tampilkan_kop' => ['nullable', 'boolean'],
            'tampilkan_bismillah' => ['nullable', 'boolean'],
            'salam_penutup' => ['required', 'string', 'max:120'],
            'tempat_default' => ['required', 'string', 'max:100'],
            'penandatangan_instansi' => ['required', 'string', 'max:220'],
            'ketua_nama' => ['required', 'string', 'max:120'],
            'ketua_jabatan' => ['required', 'string', 'max:120'],
            'sekretaris_nama' => ['required', 'string', 'max:120'],
            'sekretaris_jabatan' => ['required', 'string', 'max:120'],
            'logo' => ['nullable', 'file', "max:{$maxKb}"],
            'bismillah' => ['nullable', 'file', "max:{$maxKb}"],
            'stempel' => ['nullable', 'file', "max:{$maxKb}"],
            'ttd_ketua' => ['nullable', 'file', "max:{$maxKb}"],
            'ttd_sekretaris' => ['nullable', 'file', "max:{$maxKb}"],
            'hapus_logo' => ['nullable', 'boolean'],
            'hapus_bismillah' => ['nullable', 'boolean'],
            'hapus_stempel' => ['nullable', 'boolean'],
            'hapus_ttd_ketua' => ['nullable', 'boolean'],
            'hapus_ttd_sekretaris' => ['nullable', 'boolean'],
            'logo_width' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_height' => ['nullable', 'integer', 'min:28', 'max:180'],
            'logo_x' => ['nullable', 'integer', 'min:-260', 'max:540'],
            'logo_y' => ['nullable', 'integer', 'min:-140', 'max:280'],
            'logo_z' => ['nullable', 'integer', 'in:1,10'],
            'bismillah_width' => ['nullable', 'integer', 'min:60', 'max:520'],
            'bismillah_height' => ['nullable', 'integer', 'min:0', 'max:260'],
            'bismillah_x' => ['nullable', 'integer', 'min:-300', 'max:300'],
            'bismillah_y' => ['nullable', 'integer', 'min:-160', 'max:260'],
            'bismillah_z' => ['nullable', 'integer', 'in:1,10'],
            'stempel_width' => ['nullable', 'integer', 'min:40', 'max:320'],
            'stempel_height' => ['nullable', 'integer', 'min:0', 'max:320'],
            'stempel_x' => ['nullable', 'integer', 'min:-260', 'max:260'],
            'stempel_y' => ['nullable', 'integer', 'min:-160', 'max:160'],
            'ttd_ketua_width' => ['nullable', 'integer', 'min:40', 'max:360'],
            'ttd_ketua_x' => ['nullable', 'integer', 'min:-220', 'max:220'],
            'ttd_ketua_y' => ['nullable', 'integer', 'min:-140', 'max:140'],
            'ttd_sekretaris_width' => ['nullable', 'integer', 'min:40', 'max:360'],
            'ttd_sekretaris_x' => ['nullable', 'integer', 'min:-220', 'max:220'],
            'ttd_sekretaris_y' => ['nullable', 'integer', 'min:-140', 'max:140'],
            'ttd_height' => ['nullable', 'integer', 'min:24', 'max:240'],
            'header_font_family' => ['nullable', 'in:sans,serif,times,bookman,tahoma,arial,calibri'],
            'header_font_size' => ['nullable', 'integer', 'min:10', 'max:20'],
            'header_color' => ['nullable', 'string', 'max:20'],
        ]);

        $val['tampilkan_kop'] = $request->boolean('tampilkan_kop');
        $val['tampilkan_bismillah'] = $request->boolean('tampilkan_bismillah');
        $kopAktif = ($val['kop_aktif'] ?? 'bpl') === 'pa' ? 'pa' : 'bpl';

        $this->workspace->simpanHeaderFooter($val, [
            'logo' => $request->file('logo'),
            'bismillah' => $request->file('bismillah'),
            'stempel' => $request->file('stempel'),
            'ttd_ketua' => $request->file('ttd_ketua'),
            'ttd_sekretaris' => $request->file('ttd_sekretaris'),
        ], $request->user());

        if (! $request->expectsJson()) {
            $ringkas = trim((string) ($val['baris1'] ?? 'Kop '.strtoupper($kopAktif)));
            $this->audit->catat($request, 'Memperbarui Header Terkunci & Preset Footer (Kop '.strtoupper($kopAktif).')', $ringkas.' | '.$val['ketua_nama']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved_at' => now()->format('H:i:s'),
            ]);
        }

        return redirect()->route('workspace.index', ['tampilan' => 'header_footer', 'kop' => $kopAktif])
            ->with('sukses', 'Header Terkunci & Preset Footer berhasil disimpan.');
    }

    /**
     * Unggah gambar (TTD, stempel, logo, foto) langsung ke kanvas Word (KHUSUS Super Admin).
     */
    public function unggahGambar(Request $request): JsonResponse
    {
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        $request->validate([
            'gambar' => ['required', 'file', "max:{$maxKb}"],
        ]);

        $berkas = $this->berkasService->simpanGambar($request->file('gambar'), $request->user(), 'gambar');
        $this->audit->catat($request, 'Mengunggah aset gambar kanvas Workspace', $berkas->nama_asli);

        return response()->json([
            'ok' => true,
            'id' => $berkas->id,
            'url' => '/workspace/aset/'.$berkas->id,
            'nama' => $berkas->nama_asli,
        ]);
    }

    /**
     * Sajikan gambar aset Workspace untuk pratinjau terautentikasi (Super Admin, Admin PA, Admin BPL).
     */
    public function aset(Berkas $berkas): StreamedResponse
    {
        if (! str_starts_with((string) $berkas->mime, 'image/')) {
            abort(404);
        }

        return $this->berkasService->responStream($berkas, false);
    }

    // =========================================================================
    // 2. EDITOR SPLIT-PANE WORKSPACE (SUPER ADMIN + ADMIN PA / BPL SESUAI WEWENANG)
    // =========================================================================

    public function editor(Request $request, string $jenis): View
    {
        if (! in_array($jenis, WorkspaceDokumen::SEMUA_JENIS, true)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->query('sumber', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->query('id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId);

        $muatan = $this->workspace->muatKonten($jenis, $sumberTipe, $sumberId);
        $konten = $muatan['konten'];
        $judulDok = $muatan['judul'];
        $record = $muatan['record'];

        // Tentukan Kop Surat (PA atau BPL) secara otomatis berdasarkan dokumen, atau gunakan pilihan layout yang tersimpan
        $kopOtomatis = $this->workspace->tentukanKopOtomatis($jenis, $sumberTipe, $sumberId);
        $kopTipe = in_array($konten['layout']['kop_tipe'] ?? '', ['pa', 'bpl'], true)
            ? (string) $konten['layout']['kop_tipe']
            : $kopOtomatis;
        $konten['layout']['kop_tipe'] = $kopTipe;

        $hf = $this->workspace->headerFooter($kopTipe);
        $daftarSumber = $this->daftarSumberUntukJenis($peran, $jenis);
        $urlKembali = $this->urlKembali($peran, $sumberTipe);

        // Sinkronisasi penuh seluruh fitur studio editor ke seluruh peran yang berwenang (Super Admin, Admin PA, Admin BPL),
        // sementara Header & Kop Surat tetap TERKUNCI dan hanya bisa diatur Super Admin!
        $bolehEditKanvas = true;
        $bolehAturHeader = $peran === User::ROLE_SUPER_ADMIN;
        $footerPresetHtml = $this->workspace->buatFooterEditableHtml($konten);
        $namaPengguna = (string) ($user->nama ?: $user->username);

        return view('workspace.editor', compact(
            'jenis',
            'peran',
            'bolehEditKanvas',
            'bolehAturHeader',
            'namaPengguna',
            'sumberTipe',
            'sumberId',
            'hf',
            'konten',
            'judulDok',
            'record',
            'daftarSumber',
            'urlKembali',
            'footerPresetHtml'
        ));
    }

    public function simpanKonten(Request $request, string $jenis): RedirectResponse|JsonResponse
    {
        if (! in_array($jenis, WorkspaceDokumen::SEMUA_JENIS, true)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->input('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->input('sumber_id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId);

        $konten = $this->ekstrakKontenDariRequest($request, $jenis, $peran);
        $judul = trim((string) $request->input('judul_workspace', WorkspaceDokumen::labelJenis($jenis)));

        WorkspaceDokumen::updateOrCreate(
            [
                'jenis' => $jenis,
                'sumber_tipe' => $sumberTipe,
                'sumber_id' => $sumberId,
            ],
            [
                'judul' => $judul ?: WorkspaceDokumen::labelJenis($jenis),
                'konten' => $konten,
                'updated_by' => $user->id,
            ]
        );

        // Jika dokumen terhubung ke record nyata yang sudah memiliki berkas PDF, perbarui PDF arsipnya sekalian
        $this->sinkronPdfSumberNyata($jenis, $sumberTipe, $sumberId, $konten, $user);

        if (! $request->expectsJson()) {
            $this->audit->catat($request, 'Menyimpan dokumen Workspace', WorkspaceDokumen::labelJenis($jenis)." ({$sumberTipe}#{$sumberId}) — {$judul}");
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved_at' => now()->format('H:i:s'),
                'body_html' => $konten['body_html'] ?? '',
                'lampiran_html' => $konten['lampiran_html'] ?? '',
            ]);
        }

        return redirect()->route('workspace.editor', [
            'jenis' => $jenis,
            'sumber' => $sumberTipe,
            'id' => $sumberId,
        ])->with('sukses', 'Perubahan isi dokumen Workspace berhasil disimpan (Header & Footer tetap terkunci).');
    }

    public function eksporPdf(Request $request, string $jenis): Response
    {
        if (! in_array($jenis, WorkspaceDokumen::SEMUA_JENIS, true)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->input('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->input('sumber_id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId);

        $konten = $this->ekstrakKontenDariRequest($request, $jenis, $peran);
        $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten);

        $namaFile = 'Workspace_'.strtoupper($jenis).'_'.now()->format('Ymd_His').'.pdf';
        $this->audit->catat($request, 'Mengekspor PDF dari Workspace', $namaFile);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$namaFile.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function eksporCsv(Request $request, string $jenis): Response
    {
        if (! in_array($jenis, WorkspaceDokumen::SEMUA_JENIS, true)) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $sumberTipe = (string) $request->input('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE);
        $sumberId = (int) $request->input('sumber_id', 0);

        $this->otorisasiAkses($peran, $jenis, $sumberTipe, $sumberId);

        $konten = $this->ekstrakKontenDariRequest($request, $jenis, $peran);
        $csv = $this->workspace->buatCsv($jenis, $konten);

        $namaFile = 'Workspace_'.strtoupper($jenis).'_'.now()->format('Ymd_His').'.csv';
        $this->audit->catat($request, 'Mengekspor CSV dari Workspace', $namaFile);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$namaFile.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // =========================================================================
    // HELPER OTORISASI, SANITASI INPUT, & SINKRONISASI PDF ARSIP
    // =========================================================================

    private function otorisasiAkses(string $peran, string $jenis, string $sumberTipe, int $sumberId): void
    {
        $sumberValid = [
            WorkspaceDokumen::SUMBER_TEMPLATE,
            WorkspaceDokumen::SUMBER_SK_LK1,
            WorkspaceDokumen::SUMBER_SURAT_MANDAT,
            WorkspaceDokumen::SUMBER_AGENDA,
            WorkspaceDokumen::SUMBER_PENGAJUAN_LK1,
        ];
        if (! in_array($sumberTipe, $sumberValid, true)) {
            abort(404);
        }

        if ($peran === User::ROLE_SUPER_ADMIN) {
            return;
        }

        // Mengedit format baku (template) hanya boleh oleh Super Admin
        if ($sumberTipe === WorkspaceDokumen::SUMBER_TEMPLATE || $sumberId <= 0) {
            abort(403, 'Pengaturan format baku Workspace hanya dapat diakses oleh Super Admin.');
        }

        if ($peran === User::ROLE_ADMIN_BPL) {
            if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)
                && $sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1) {
                return;
            }
            if ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT && $sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT) {
                $mandat = SuratMandat::findOrFail($sumberId);
                if ($mandat->adalahWewenangBpl()) {
                    return;
                }
            }
            if ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA
                && in_array($sumberTipe, [WorkspaceDokumen::SUMBER_AGENDA, WorkspaceDokumen::SUMBER_PENGAJUAN_LK1], true)) {
                return;
            }

            abort(403, 'Anda tidak berwenang membuka dokumen ini di Workspace.');
        }

        if ($peran === User::ROLE_ADMIN_PA) {
            if ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT && $sumberTipe === WorkspaceDokumen::SUMBER_SURAT_MANDAT) {
                $mandat = SuratMandat::findOrFail($sumberId);
                if (! $mandat->adalahWewenangBpl()) {
                    return;
                }
            }
            if ($jenis === WorkspaceDokumen::JENIS_BERITA_ACARA
                && in_array($sumberTipe, [WorkspaceDokumen::SUMBER_AGENDA, WorkspaceDokumen::SUMBER_PENGAJUAN_LK1], true)) {
                return;
            }

            abort(403, 'Anda tidak berwenang membuka dokumen ini di Workspace.');
        }

        abort(403);
    }

    /**
     * @return array<string, mixed>
     */
    private function ekstrakKontenDariRequest(Request $request, string $jenis, string $peran = User::ROLE_SUPER_ADMIN): array
    {
        $val = $request->validate([
            'konten_json' => ['required', 'string', 'max:400000'],
        ]);

        $decoded = json_decode($val['konten_json'], true);
        if (! is_array($decoded)) {
            abort(422, 'Format data dokumen Workspace tidak valid.');
        }

        $bawaan = $this->workspace->kontenBawaan($jenis);
        $hasil = [];

        foreach ($bawaan as $kunci => $nilaiDefault) {
            if ($kunci === 'lampiran_rows') {
                $rawRows = is_array($decoded['lampiran_rows'] ?? null) ? $decoded['lampiran_rows'] : [];
                $bersih = [];
                foreach (array_slice($rawRows, 0, 200) as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
                        $nama = trim((string) ($row['nama'] ?? ''));
                        $peranRow = trim((string) ($row['peran'] ?? ''));
                        if ($nama !== '' || $peranRow !== '') {
                            $bersih[] = ['nama' => mb_substr($nama, 0, 180), 'peran' => mb_substr($peranRow, 0, 120)];
                        }
                    } else {
                        $nama = trim((string) ($row['nama'] ?? ''));
                        if ($nama !== '') {
                            $bersih[] = [
                                'nama' => mb_substr($nama, 0, 180),
                                'kolom2' => mb_substr(trim((string) ($row['kolom2'] ?? '')), 0, 120),
                                'kolom3' => mb_substr(trim((string) ($row['kolom3'] ?? '')), 0, 120),
                                'catatan' => mb_substr(trim((string) ($row['catatan'] ?? '')), 0, 400),
                            ];
                        }
                    }
                }
                $hasil['lampiran_rows'] = $bersih;
            } else {
                $hasil[$kunci] = mb_substr(trim((string) ($decoded[$kunci] ?? $nilaiDefault)), 0, 4000);
            }
        }

        // Pengaturan tata letak kanvas & margin kertas (Default: Legal; tersedia untuk seluruh peran berwenang
        // di dokumen masing-masing, sementara Header tetap terkunci dan hanya dapat diatur oleh Super Admin)
        $rawLayout = is_array($decoded['layout'] ?? null) ? $decoded['layout'] : [];
        $fontSize = max(8, min(16, (int) ($rawLayout['font_size'] ?? 11)));
        $lineHeight = max(1.0, min(3.0, round((float) ($rawLayout['line_height'] ?? 1.5), 2)));
        $rawFont = (string) ($rawLayout['font_family'] ?? 'serif');
        $fontFamily = in_array($rawFont, ['serif', 'times', 'bookman', 'sans', 'arial', 'calibri', 'tahoma', 'mono'], true) ? $rawFont : 'serif';
        $rawPaper = (string) ($rawLayout['paper_size'] ?? 'legal');
        $paperSize = in_array($rawPaper, ['legal', 'a4', 'folio'], true) ? $rawPaper : 'legal';
        $orientation = ($rawLayout['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
        $gutterPos = ($rawLayout['gutter_pos'] ?? 'left') === 'top' ? 'top' : 'left';
        $rawUnit = (string) ($rawLayout['margin_unit'] ?? 'mm');
        $marginUnit = in_array($rawUnit, ['mm', 'cm', 'in'], true) ? $rawUnit : 'mm';
        $rawKop = (string) ($rawLayout['kop_tipe'] ?? '');
        $kopTipe = in_array($rawKop, ['pa', 'bpl'], true) ? $rawKop : $this->workspace->tentukanKopOtomatis($jenis);

        $hasil['layout'] = [
            'paper_size' => $paperSize,
            'orientation' => $orientation,
            'font_size' => $fontSize,
            'line_height' => $lineHeight,
            'font_family' => $fontFamily,
            'margin_top' => max(2.0, min(60.0, round((float) ($rawLayout['margin_top'] ?? 18), 1))),
            'margin_right' => max(2.0, min(60.0, round((float) ($rawLayout['margin_right'] ?? 20), 1))),
            'margin_bottom' => max(2.0, min(60.0, round((float) ($rawLayout['margin_bottom'] ?? 18), 1))),
            'margin_left' => max(2.0, min(60.0, round((float) ($rawLayout['margin_left'] ?? 20), 1))),
            'gutter' => max(0.0, min(30.0, round((float) ($rawLayout['gutter'] ?? 0), 1))),
            'gutter_pos' => $gutterPos,
            'margin_unit' => $marginUnit,
            'kop_tipe' => $kopTipe,
        ];

        // Referensi & Sitasi (Reference Manager — disimpan terstruktur & bersih)
        $rawRef = is_array($decoded['referensi'] ?? null) ? $decoded['referensi'] : [];
        $refBersih = [];
        foreach (array_slice($rawRef, 0, 100) as $r) {
            if (! is_array($r)) {
                continue;
            }
            $judulRef = trim((string) ($r['judul'] ?? ''));
            if ($judulRef === '') {
                continue;
            }
            $refBersih[] = [
                'id' => mb_substr(trim((string) ($r['id'] ?? uniqid('ref_'))), 0, 40),
                'tipe' => mb_substr(trim((string) ($r['tipe'] ?? 'Dokumen')), 0, 40),
                'penulis' => mb_substr(trim((string) ($r['penulis'] ?? '-')), 0, 140),
                'tahun' => mb_substr(trim((string) ($r['tahun'] ?? '')), 0, 20),
                'judul' => mb_substr($judulRef, 0, 260),
                'sumber' => mb_substr(trim((string) ($r['sumber'] ?? '')), 0, 200),
            ];
        }
        $hasil['referensi'] = $refBersih;

        // Catatan Revisi / Review Pengurus (Lecturer Revisions — kolaboratif antar Super Admin, PA, & BPL)
        $rawRev = is_array($decoded['revisi'] ?? null) ? $decoded['revisi'] : [];
        $revBersih = [];
        foreach (array_slice($rawRev, 0, 100) as $rv) {
            if (! is_array($rv)) {
                continue;
            }
            $catatanRev = trim((string) ($rv['catatan'] ?? ''));
            if ($catatanRev === '') {
                continue;
            }
            $revBersih[] = [
                'id' => mb_substr(trim((string) ($rv['id'] ?? uniqid('rev_'))), 0, 40),
                'bagian' => mb_substr(trim((string) ($rv['bagian'] ?? 'Umum')), 0, 100),
                'catatan' => mb_substr($catatanRev, 0, 800),
                'penulis' => mb_substr(trim((string) ($rv['penulis'] ?? 'Pengurus')), 0, 120),
                'peran' => mb_substr(trim((string) ($rv['peran'] ?? $peran)), 0, 40),
                'waktu' => mb_substr(trim((string) ($rv['waktu'] ?? now()->format('d/m/Y H:i').' WIB')), 0, 40),
                'selesai' => (bool) ($rv['selesai'] ?? false),
            ];
        }
        $hasil['revisi'] = $revBersih;

        // Konten rich HTML dari editor ala MS Word (disanitasi ketat anti-XSS)
        if (array_key_exists('body_html', $decoded)) {
            $hasil['body_html'] = $this->workspace->sanitasiHtml((string) $decoded['body_html']);
            $hasil['footer_di_kanvas'] = true;
        }
        if (array_key_exists('lampiran_html', $decoded)) {
            $hasil['lampiran_html'] = $this->workspace->sanitasiHtml((string) $decoded['lampiran_html']);
        }

        return $this->workspace->pastikanHtmlTerisi($jenis, $hasil);
    }

    /**
     * @param  array<string, mixed>  $konten
     */
    private function sinkronPdfSumberNyata(string $jenis, string $sumberTipe, int $sumberId, array $konten, User $user): void
    {
        if ($sumberId <= 0) {
            return;
        }

        if ($sumberTipe === WorkspaceDokumen::SUMBER_SK_LK1) {
            $sk = SkLk1::with('pengajuan.komisariat')->find($sumberId);
            if ($sk) {
                $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten);
                $slugKom = preg_replace('/[^A-Za-z0-9]+/', '_', $sk->pengajuan?->komisariat?->namaSingkat() ?? 'Komisariat');
                $prefix = $sk->jenis === 'mot' ? 'SK_MoT' : 'SK_Screener';
                $lama = $sk->pdfBerkas;
                $baru = $this->berkasService->simpanDariKonten($pdfBytes, "{$prefix}_{$slugKom}_".now()->format('Ymd').'.pdf', 'application/pdf', 'pdf', $user);
                $sk->update(['nomor' => $konten['nomor'] ?: $sk->nomor, 'pdf_berkas_id' => $baru->id]);
                $this->berkasService->hapusJikaTidakDipakai($lama);
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_AGENDA) {
            $agenda = Agenda::find($sumberId);
            if ($agenda && $agenda->berita_acara_berkas_id) {
                $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten);
                $slug = preg_replace('/[^A-Za-z0-9]+/', '_', mb_substr($agenda->judul, 0, 40));
                $lama = $agenda->beritaAcara;
                $baru = $this->berkasService->simpanDariKonten($pdfBytes, "Berita_Acara_{$slug}_".now()->format('Ymd').'.pdf', 'application/pdf', 'pdf', $user);
                $agenda->update(['berita_acara_berkas_id' => $baru->id]);
                $this->berkasService->hapusJikaTidakDipakai($lama);
            }
        } elseif ($sumberTipe === WorkspaceDokumen::SUMBER_PENGAJUAN_LK1) {
            $pengajuan = PengajuanLk1::with('komisariat')->find($sumberId);
            if ($pengajuan && $pengajuan->berita_acara_berkas_id) {
                $pdfBytes = $this->workspace->renderPdfBytes($jenis, $konten);
                $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'Komisariat');
                $lama = $pengajuan->beritaAcaraBerkas;
                $baru = $this->berkasService->simpanDariKonten($pdfBytes, "Berita_Acara_LK1_{$slug}_".now()->format('Ymd').'.pdf', 'application/pdf', 'pdf', $user);
                $pengajuan->update(['berita_acara_berkas_id' => $baru->id]);
                $this->berkasService->hapusJikaTidakDipakai($lama);
            }
        }
    }

    /**
     * Daftar opsi dokumen nyata di sidebar kiri studio Workspace agar mudah berpindah data.
     *
     * @return array<int, array{label: string, url: string, aktif: bool}>
     */
    private function daftarSumberUntukJenis(string $peran, string $jenis): array
    {
        $items = [];
        $reqSumber = (string) request()->query('sumber', WorkspaceDokumen::SUMBER_TEMPLATE);
        $reqId = (int) request()->query('id', 0);

        if ($peran === User::ROLE_SUPER_ADMIN) {
            $items[] = [
                'label' => 'Format Baku (Template Master)',
                'url' => route('workspace.editor', ['jenis' => $jenis]),
                'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_TEMPLATE,
            ];
        }

        if (in_array($jenis, [WorkspaceDokumen::JENIS_SK_MOT, WorkspaceDokumen::JENIS_SK_SCREENER], true)) {
            $jenisDb = $jenis === WorkspaceDokumen::JENIS_SK_MOT ? 'mot' : 'screener';
            foreach (SkLk1::with('pengajuan.komisariat')->where('jenis', $jenisDb)->orderByDesc('created_at')->limit(15)->get() as $sk) {
                $items[] = [
                    'label' => ($sk->pengajuan?->komisariat?->namaSingkat() ?? '-').' — '.$sk->nomor,
                    'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_SK_LK1, 'id' => $sk->id]),
                    'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_SK_LK1 && $reqId === $sk->id,
                ];
            }
        } elseif ($jenis === WorkspaceDokumen::JENIS_SURAT_MANDAT) {
            $q = SuratMandat::with('kader')->orderByDesc('created_at')->limit(15);
            if ($peran === User::ROLE_ADMIN_BPL) {
                $q->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_BPL);
            } elseif ($peran === User::ROLE_ADMIN_PA) {
                $q->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_PA);
            }
            foreach ($q->get() as $m) {
                $items[] = [
                    'label' => ($m->kader?->nama ?? '-').' ('.$m->labelJenjang().')',
                    'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_SURAT_MANDAT, 'id' => $m->id]),
                    'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_SURAT_MANDAT && $reqId === $m->id,
                ];
            }
        } else {
            foreach (Agenda::where(fn ($q) => $q->whereNotNull('berita_acara_berkas_id')->orWhere('status', Agenda::STATUS_SELESAI))->orderByDesc('tanggal')->limit(10)->get() as $a) {
                $items[] = [
                    'label' => 'Agenda: '.$a->judul,
                    'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_AGENDA, 'id' => $a->id]),
                    'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_AGENDA && $reqId === $a->id,
                ];
            }
            foreach (PengajuanLk1::with('komisariat')->whereNotNull('berita_acara_berkas_id')->orderByDesc('updated_at')->limit(8)->get() as $p) {
                $items[] = [
                    'label' => 'LK I: '.($p->komisariat?->namaSingkat() ?? '-'),
                    'url' => route('workspace.editor', ['jenis' => $jenis, 'sumber' => WorkspaceDokumen::SUMBER_PENGAJUAN_LK1, 'id' => $p->id]),
                    'aktif' => $reqSumber === WorkspaceDokumen::SUMBER_PENGAJUAN_LK1 && $reqId === $p->id,
                ];
            }
        }

        return $items;
    }

    private function urlKembali(string $peran, string $sumberTipe): string
    {
        if ($peran === User::ROLE_SUPER_ADMIN) {
            return route('workspace.index');
        }

        return match ($sumberTipe) {
            WorkspaceDokumen::SUMBER_SURAT_MANDAT => route('mandat.index'),
            WorkspaceDokumen::SUMBER_AGENDA => route('agenda.index'),
            default => route('arsip.index'),
        };
    }
}
