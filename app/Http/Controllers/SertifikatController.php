<?php

namespace App\Http\Controllers;

use App\Models\JenisPelatihan;
use App\Models\Kader;
use App\Models\Sertifikat;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SertifikatController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private AuditService $audit,
        private NotifikasiService $notifikasi,
    ) {}

    public function create(Request $request): View
    {
        $kaderList = Kader::with('komisariat')
            ->orderBy('nama')
            ->get()
            ->map(fn (Kader $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'nim' => $k->nim ?? '-',
                'jk' => $k->jenis_kelamin,
                'komisariat' => $k->komisariat?->namaSingkat() ?? '-',
            ])
            ->values();

        $pelatihanList = JenisPelatihan::where('aktif', true)->orderBy('urutan')->get();
        $selectedKaderId = (int) $request->query('kader_id', 0);

        $terbaru = Sertifikat::with(['kader.komisariat', 'berkas'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('sertifikat.create', compact('kaderList', 'pelatihanList', 'selectedKaderId', 'terbaru'));
    }

    public function store(Request $request): RedirectResponse
    {
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);

        $data = $request->validate([
            'kader_id' => ['required', 'integer', 'exists:kader,id'],
            'jenjang' => ['required', Rule::in(config('pabpl.urutan_jenjang'))],
            'jenis_lpp' => ['nullable', 'required_if:jenjang,LPP', 'string', 'max:120'],
            'pelaksana_nama' => ['required', 'string', 'max:120'],
            'tahun' => ['required', 'integer', 'min:1990', 'max:'.((int) date('Y') + 1)],
            'berkas' => ['required', 'file', "max:{$maxKb}"],
        ], [
            'kader_id.required' => 'Pilih kader terlebih dahulu.',
            'jenis_lpp.required_if' => 'Nama lembaga/jenis LPP wajib diisi (misalnya: LKBH, Lapmi, Lembaga Kesehatan, dll).',
            'pelaksana_nama.required' => 'Nama pelaksana pelatihan wajib diisi.',
            'berkas.required' => 'File PDF sertifikat wajib diunggah.',
            'berkas.max' => 'Ukuran file PDF sertifikat maksimal '.round($maxKb / 1024, 1).' MB.',
        ]);

        $kader = Kader::with('akun')->findOrFail($data['kader_id']);

        // Aturan Flowchart: LKK hanya khusus kader perempuan (Kohati)
        if ($data['jenjang'] === 'LKK' && $kader->jenis_kelamin !== 'P') {
            return back()
                ->withInput()
                ->withErrors(['jenjang' => 'Sertifikat LKK (Latihan Khusus Kohati) hanya dapat ditambahkan untuk kader perempuan.']);
        }

        // Format pelaksana otomatis sesuai prefiks baku (Kom. / Badko / Cab.)
        $prefiks = JenisPelatihan::prefiksPelaksana($data['jenjang']);
        $namaPelaksana = trim($data['pelaksana_nama']);
        if (! preg_match('/^(Kom\.|Badko|Cab\.)\s+/i', $namaPelaksana)) {
            $pelaksana = "{$prefiks} {$namaPelaksana}";
        } else {
            $pelaksana = $namaPelaksana;
        }

        // Simpan PDF dengan validasi signature %PDF- di luar public/
        $berkas = $this->berkasService->simpanPdf($request->file('berkas'), $request->user(), 'berkas');

        $naikInstruktur = false;

        $sertifikat = DB::transaction(function () use ($kader, $data, $pelaksana, $berkas, &$naikInstruktur) {
            $s = Sertifikat::create([
                'kader_id' => $kader->id,
                'jenjang' => $data['jenjang'],
                'jenis_lpp' => $data['jenjang'] === 'LPP' ? trim((string) $data['jenis_lpp']) : null,
                'pelaksana' => $pelaksana,
                'tahun' => (int) $data['tahun'],
                'status' => 'sertifikat',
                'berkas_id' => $berkas->id,
                'sumber' => 'input_admin_pa',
            ]);

            // Aturan Flowchart: Input sertifikat SC otomatis mengaktifkan peran ganda Instruktur
            if ($data['jenjang'] === 'SC') {
                $naikInstruktur = ! $kader->is_instruktur || ! $kader->instruktur_aktif;
                $kader->is_instruktur = true;
                $kader->instruktur_aktif = true;
                $kader->instruktur_keterangan = null;
                $kader->save();
            }

            return $s;
        });

        if ($data['jenjang'] === 'SC') {
            if ($kader->akun) {
                $this->notifikasi->kirimKeUser(
                    $kader->akun->id,
                    "Sertifikat SC ({$pelaksana} {$sertifikat->tahun}) telah ditambahkan. Anda kini dapat beralih ke peran Instruktur.",
                    '/sertifikat'
                );
            }
            $this->notifikasi->kirimKePeran(
                User::ROLE_ADMIN_BPL,
                "Instruktur baru aktif otomatis dari sertifikat SC: {$kader->nama} ({$pelaksana} {$sertifikat->tahun}). Silakan atur spesialisasi materinya.",
                '/instruktur'
            );
            $this->notifikasi->kirimKePeran(
                User::ROLE_SUPER_ADMIN,
                "Peran ganda Instruktur diaktifkan otomatis untuk kader {$kader->nama} (lulus SC {$sertifikat->tahun}).",
                '/akun'
            );
        } elseif ($kader->akun) {
            $this->notifikasi->kirimKeUser(
                $kader->akun->id,
                "Sertifikat {$sertifikat->labelLengkap()} ({$pelaksana} {$sertifikat->tahun}) telah ditambahkan ke profil Anda.",
                '/sertifikat'
            );
        }

        $this->audit->catat(
            $request,
            'Menambah sertifikat kader',
            "{$kader->nama} — {$sertifikat->labelLengkap()} ({$pelaksana} {$sertifikat->tahun})"
        );

        $pesan = "Sertifikat {$sertifikat->labelLengkap()} milik {$kader->nama} berhasil disimpan.";
        if ($naikInstruktur) {
            $pesan .= ' Status Instruktur otomatis aktif dan notifikasi telah dikirim ke Kader, Admin BPL, serta Super Admin.';
        }

        return redirect()->route('kader.show', $kader)->with('sukses', $pesan);
    }

    public function destroy(Request $request, Sertifikat $sertifikat): RedirectResponse
    {
        $sertifikat->load(['kader.akun', 'berkas']);
        $kader = $sertifikat->kader;
        $berkas = $sertifikat->berkas;
        $label = $sertifikat->labelLengkap();
        $pelaksana = $sertifikat->pelaksana;
        $tahun = $sertifikat->tahun;
        $adalahSc = $sertifikat->jenjang === 'SC';

        DB::transaction(function () use ($sertifikat, $kader, $adalahSc) {
            $sertifikat->delete();

            if ($adalahSc && $kader && ! $kader->sertifikat()->where('jenjang', 'SC')->exists()) {
                $kader->is_instruktur = false;
                $kader->instruktur_aktif = false;
                $kader->save();
            }
        });

        // Hapus file fisik PDF hanya jika tidak lagi dipakai peserta/entitas lain (aman untuk SK Kelulusan kolektif)
        $this->berkasService->hapusJikaTidakDipakai($berkas);

        $this->audit->catat(
            $request,
            'Menghapus sertifikat kader',
            "{$kader?->nama} — {$label} ({$pelaksana} {$tahun})"
        );

        return back()->with('sukses', "Sertifikat {$label} beserta file PDF-nya berhasil dihapus.");
    }

    public function saya(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load(['kader.komisariat', 'kader.sertifikat.berkas']);
        $kader = $user->kader;
        $sertifikatList = $kader ? $kader->sertifikatTerurut() : collect();

        return view('sertifikat.saya', compact('kader', 'sertifikatList'));
    }
}
