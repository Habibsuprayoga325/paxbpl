<?php

namespace App\Http\Controllers;

use App\Models\Kader;
use App\Models\PengajuanLk1;
use App\Models\PenilaianLk1;
use App\Models\Sertifikat;
use App\Models\User;
use App\Services\AkunService;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\ExcelService;
use App\Services\NotifikasiService;
use App\Services\TugasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Alur C5 (M1–M2): Akses sementara MoT (Koordinator & Anggota) untuk penilaian peserta LK I.
 * - Afektif 50% + Kognitif (rata-rata Tugas, Tes, Hafalan) 20% + Psikomotorik 30%; Lulus jika >= 60.
 * - Hanya Koordinator MoT yang dapat mengunci penilaian & mengunggah SK Kelulusan LK I wajib.
 * - Setelah dikunci: peserta LULUS otomatis menjadi Kader baru + akun kader + status SK Kelulusan.
 */
class PenilaianLk1Controller extends Controller
{
    public function __construct(
        private TugasService $tugasService,
        private AkunService $akunService,
        private BerkasService $berkasService,
        private ExcelService $excelService,
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $kaderId = (int) $user->kader_id;

        $daftarPengajuan = $this->tugasService->pengajuanMotAktifUntuk($kaderId);
        if ($daftarPengajuan->isEmpty()) {
            abort(403, 'Anda tidak sedang bertugas dalam SK MoT LK I yang aktif.');
        }

        $terpilihId = (int) $request->query('pengajuan_id', $daftarPengajuan->first()->id);
        $pengajuan = $daftarPengajuan->firstWhere('id', $terpilihId) ?? $daftarPengajuan->first();
        $pengajuan->load(['komisariat', 'sk', 'skKelulusanBerkas', 'penilaian.pendaftar', 'penilaian.kader']);

        $peranMot = $pengajuan->peranInstrukturMot($kaderId); // 'koordinator' atau 'anggota'
        $penilaianList = $pengajuan->penilaian->sortBy(fn ($p) => $p->pendaftar?->nama ?? $p->kader?->nama ?? '')->values();

        return view('peserta_lk1.index', compact('daftarPengajuan', 'pengajuan', 'peranMot', 'penilaianList'));
    }

    /**
     * Simpan nilai kuantitatif & kualitatif per peserta (bisa dilakukan Koordinator & Anggota sebelum dikunci).
     */
    public function simpanNilai(Request $request, PenilaianLk1 $penilaian): RedirectResponse
    {
        $pengajuan = $penilaian->pengajuan()->with('sk')->firstOrFail();
        $peranMot = $pengajuan->peranInstrukturMot((int) $request->user()->kader_id);

        if ($peranMot === null) {
            abort(403, 'Anda tidak terdaftar dalam tim MoT LK I ini.');
        }

        if ($penilaian->dikunci_at !== null || $pengajuan->penilaian_dikunci_at !== null) {
            return back()->with('galat', 'Penilaian LK I ini sudah dikunci oleh Koordinator MoT dan tidak dapat diubah lagi.');
        }

        $val = $request->validate([
            'afektif' => ['required', 'numeric', 'min:0', 'max:100'],
            'tugas' => ['required', 'numeric', 'min:0', 'max:100'],
            'tes' => ['required', 'numeric', 'min:0', 'max:100'],
            'hafalan' => ['required', 'numeric', 'min:0', 'max:100'],
            'psikomotorik' => ['required', 'numeric', 'min:0', 'max:100'],
            'kual_afektif' => ['nullable', 'string', 'max:400'],
            'kual_kognitif' => ['nullable', 'string', 'max:400'],
            'kual_psikomotorik' => ['nullable', 'string', 'max:400'],
            'kual_rekomendasi' => ['nullable', 'string', 'max:400'],
        ]);

        $nilai = [
            'afektif' => (float) $val['afektif'],
            'tugas' => (float) $val['tugas'],
            'tes' => (float) $val['tes'],
            'hafalan' => (float) $val['hafalan'],
            'psikomotorik' => (float) $val['psikomotorik'],
        ];
        $total = PenilaianLk1::hitungTotal($nilai);

        $penilaian->update([
            'nilai' => $nilai,
            'total_nilai' => $total,
            'lulus' => $total >= 60.0,
            'kualitatif' => [
                'afektif' => trim((string) ($val['kual_afektif'] ?? '')),
                'kognitif' => trim((string) ($val['kual_kognitif'] ?? '')),
                'psikomotorik' => trim((string) ($val['kual_psikomotorik'] ?? '')),
                'rekomendasi' => trim((string) ($val['kual_rekomendasi'] ?? '')),
            ],
        ]);

        $namaPeserta = $penilaian->pendaftar?->nama ?? $penilaian->kader?->nama ?? 'Peserta';
        $this->audit->catat($request, 'Menyimpan penilaian LK I', "{$namaPeserta} — Total: {$total}");

        return back()->with('sukses', "Penilaian {$namaPeserta} tersimpan (Total: {$total} — ".($total >= 60 ? 'Lulus' : 'Tidak Lulus').').');
    }

    /**
     * Kunci penilaian (KHUSUS Koordinator MoT):
     * Peserta LULUS otomatis dibuatkan data Kader + akun otomatis + entri Sertifikat LK I berstatus sk_kelulusan.
     */
    public function kunciPenilaian(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $pengajuan->load(['komisariat', 'sk', 'penilaian.pendaftar']);
        if ($pengajuan->peranInstrukturMot((int) $request->user()->kader_id) !== 'koordinator') {
            abort(403, 'Hanya Koordinator MoT yang berhak mengunci penilaian LK I.');
        }

        if ($pengajuan->penilaian_dikunci_at !== null) {
            return back()->with('galat', 'Penilaian LK I ini sudah dikunci sebelumnya.');
        }

        if ($pengajuan->penilaian->isEmpty()) {
            return back()->with('galat', 'Belum ada peserta terverifikasi yang dapat dikunci penilaiannya.');
        }

        $akunBaru = [];

        DB::transaction(function () use ($pengajuan, &$akunBaru) {
            $waktu = now();
            $pelaksana = 'Kom. '.($pengajuan->komisariat?->namaSingkat() ?? '-');
            $tahun = (int) ($pengajuan->tanggal_mulai?->year ?? date('Y'));

            foreach ($pengajuan->penilaian as $p) {
                $total = PenilaianLk1::hitungTotal($p->nilai ?? []);
                $lulus = $total >= 60.0;
                $kaderId = $p->kader_id;

                if ($lulus && ! $kaderId && $p->pendaftar) {
                    $pd = $p->pendaftar;
                    $kader = Kader::where('nim', $pd->nim)->first();
                    if (! $kader) {
                        $kader = Kader::create([
                            'nama' => $pd->nama,
                            'nim' => $pd->nim,
                            'jenis_kelamin' => $pd->jenis_kelamin,
                            'alamat' => $pd->alamat ?? '-',
                            'hp' => $pd->hp,
                            'kampus' => $pd->kampus ?? '-',
                            'fakultas' => $pd->fakultas ?? '-',
                            'jurusan' => $pd->jurusan ?? '-',
                            'angkatan' => (int) date('Y'),
                            'komisariat_id' => $pengajuan->komisariat_id,
                            'status' => 'aktif',
                        ]);
                        $dibuat = $this->akunService->buatAkunKader($kader);
                        $akunBaru[] = [
                            'nama' => $kader->nama,
                            'username' => $dibuat['user']->username,
                            'sandi' => $dibuat['sandi_sementara'],
                        ];
                    }
                    $kaderId = $kader->id;
                    $pd->update(['kader_id' => $kaderId]);

                    Sertifikat::firstOrCreate(
                        ['kader_id' => $kaderId, 'jenjang' => 'LK I'],
                        [
                            'pelaksana' => $pelaksana,
                            'tahun' => $tahun,
                            'status' => 'sk_kelulusan',
                            'sumber' => 'alur_lk1',
                        ]
                    );
                }

                $p->update([
                    'kader_id' => $kaderId,
                    'total_nilai' => $total,
                    'lulus' => $lulus,
                    'dikunci_at' => $waktu,
                ]);
            }

            $pengajuan->update(['penilaian_dikunci_at' => $waktu]);
        });

        $jmlLulus = $pengajuan->penilaian()->where('lulus', true)->count();
        $namaKom = $pengajuan->komisariat?->nama ?? 'Komisariat';

        $this->notifikasi->kirimKeKomisariat(
            $pengajuan->komisariat_id,
            "Koordinator MoT telah mengunci penilaian LK I ({$jmlLulus} peserta lulus menjadi kader baru). Segera unggah Sertifikat LK I setelah SK Kelulusan tersedia.",
            '/pengajuan-lk1'
        );
        if (count($akunBaru) > 0) {
            $this->notifikasi->kirimKePeran(User::ROLE_SUPER_ADMIN, count($akunBaru)." akun kader baru dibuat otomatis dari kelulusan LK I {$namaKom}.", '/akun');
        }
        $this->audit->catat($request, 'Mengunci penilaian LK I', "{$namaKom} — Lulus: {$jmlLulus} orang");

        return redirect()->route('peserta-lk1.index', ['pengajuan_id' => $pengajuan->id])
            ->with('sukses', "Penilaian berhasil dikunci ({$jmlLulus} peserta lulus otomatis terdaftar sebagai kader baru). Silakan unduh data Excel & unggah SK Kelulusan LK I.")
            ->with('akun_lulus_lk1', $akunBaru);
    }

    /**
     * Unggah SK Kelulusan LK I wajib (KHUSUS Koordinator MoT, setelah penilaian dikunci).
     */
    public function uploadSkKelulusan(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $pengajuan->load(['komisariat', 'sk']);
        if ($pengajuan->peranInstrukturMot((int) $request->user()->kader_id) !== 'koordinator') {
            abort(403, 'Hanya Koordinator MoT yang dapat mengunggah SK Kelulusan LK I.');
        }

        if (! $pengajuan->penilaian_dikunci_at) {
            return back()->with('galat', 'Kunci penilaian terlebih dahulu sebelum mengunggah SK Kelulusan.');
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $request->validate([
            'sk_kelulusan' => ['required', 'file', "max:{$maxKb}"],
        ], [
            'sk_kelulusan.required' => 'Pilih file PDF SK Kelulusan LK I terlebih dahulu.',
        ]);

        $berkasLama = $pengajuan->skKelulusanBerkas;
        $berkasBaru = $this->berkasService->simpanPdf($request->file('sk_kelulusan'), $request->user(), 'sk_kelulusan');

        DB::transaction(function () use ($pengajuan, $berkasBaru) {
            $pengajuan->update(['sk_kelulusan_berkas_id' => $berkasBaru->id]);

            // Tautkan SK Kelulusan ke sertifikat peserta lulus yang belum diganti Sertifikat resmi
            $kaderIds = $pengajuan->penilaian()->where('lulus', true)->whereNotNull('kader_id')->pluck('kader_id');
            Sertifikat::whereIn('kader_id', $kaderIds)
                ->where('jenjang', 'LK I')
                ->where('status', 'sk_kelulusan')
                ->update(['berkas_id' => $berkasBaru->id]);
        });

        if ($berkasLama && $berkasLama->id !== $berkasBaru->id) {
            $this->berkasService->hapusJikaTidakDipakai($berkasLama);
        }

        $namaKom = $pengajuan->komisariat?->nama ?? 'Komisariat';
        $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_PA, "Koordinator MoT telah mengunggah SK Kelulusan LK I {$namaKom}. Tersedia di Arsip Dokumen.", '/arsip');
        $this->notifikasi->kirimKeKomisariat($pengajuan->komisariat_id, 'SK Kelulusan LK I telah diunggah Koordinator MoT. Silakan unggah Sertifikat LK I bagi seluruh kader lulus dan kirim Laporan Pelaksanaan.', '/pengajuan-lk1');
        $this->audit->catat($request, 'Mengunggah SK Kelulusan LK I', $namaKom);

        return back()->with('sukses', 'SK Kelulusan LK I berhasil diunggah dan ditautkan ke profil peserta lulus serta Arsip Dokumen.');
    }

    public function eksporExcel(Request $request, PengajuanLk1 $pengajuan): StreamedResponse
    {
        $pengajuan->load('sk');
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $boleh = in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)
            || ($peran === User::ROLE_INSTRUKTUR && $pengajuan->peranInstrukturMot((int) $request->user()->kader_id) !== null);

        if (! $boleh) {
            abort(403);
        }

        $this->audit->catat($request, 'Mengunduh Excel peserta & penilaian LK I', $pengajuan->komisariat?->nama);

        return $this->excelService->eksporPesertaLk1($pengajuan);
    }
}
