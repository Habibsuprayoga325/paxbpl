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
use App\Support\FormatTeks;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Alur C5 (M1–M2): Akses sementara MoT (Koordinator & Anggota) untuk penilaian peserta LK I.
 * - Mode Spreadsheet & CSV persis format penilaian LK I:
 *   Afektif kuantitatif (50%) + Kognitif (rata-rata Tugas 5 materi, Tes 1, Tes 2) (20%) + Psikomotorik keaktifan 5 materi (30%).
 * - Lulus jika total >= 60.
 * - Hanya Koordinator MoT yang dapat mengunci penilaian & menyusun SK Kelulusan LK I di Workspace.
 * - Setelah dikunci: peserta LULUS otomatis menjadi Kader baru + akun otomatis + fitur Unduh PDF/CSV daftar akun baru.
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
        $akunBaruList = $this->ambilDaftarAkunBaru($pengajuan);

        return view('peserta_lk1.index', compact('daftarPengajuan', 'pengajuan', 'peranMot', 'penilaianList', 'akunBaruList'));
    }

    /**
     * Simpan nilai kuantitatif & kualitatif per peserta (tetap didukung untuk kompatibilitas).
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

        $nilai = PenilaianLk1::susunNilaiSpreadsheet([
            'afektif' => (float) $val['afektif'],
            'tugas' => (float) $val['tugas'],
            'tes' => (float) $val['tes'],
            'hafalan' => (float) $val['hafalan'],
            'psikomotorik' => (float) $val['psikomotorik'],
        ]);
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

        return back()->with('sukses', "Penilaian {$namaPeserta} tersimpan (Total: {$total} — ".($total >= 60 ? 'Lulus' : 'Belum Lulus').').');
    }

    /**
     * Simpan seluruh baris penilaian Spreadsheet sekaligus (Afektif kuantitatif 5 materi, Kognitif Tugas+Tes, Psikomotorik Keaktifan).
     */
    public function simpanMassal(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $pengajuan->load(['sk', 'penilaian.pendaftar', 'penilaian.kader']);
        if ($pengajuan->peranInstrukturMot((int) $request->user()->kader_id) === null) {
            abort(403, 'Anda tidak terdaftar dalam tim MoT LK I ini.');
        }
        if ($pengajuan->penilaian_dikunci_at !== null) {
            return back()->with('galat', 'Penilaian LK I ini sudah dikunci oleh Koordinator MoT dan tidak dapat diubah lagi.');
        }

        $baris = $request->input('baris', []);
        if (! is_array($baris) || $baris === []) {
            return back()->with('galat', 'Tidak ada data penilaian yang dikirim.');
        }

        $tersimpan = 0;
        DB::transaction(function () use ($pengajuan, $baris, &$tersimpan): void {
            $peta = $pengajuan->penilaian->keyBy('id');
            foreach ($baris as $id => $row) {
                $p = $peta->get((int) $id);
                if (! $p || $p->dikunci_at !== null || ! is_array($row)) {
                    continue;
                }

                $nilai = PenilaianLk1::susunNilaiSpreadsheet($row);
                $total = PenilaianLk1::hitungTotal($nilai);

                $kualLama = is_array($p->kualitatif) ? $p->kualitatif : [];
                $kualBaru = [
                    'afektif' => trim((string) ($row['kual_afektif'] ?? $kualLama['afektif'] ?? '')),
                    'kognitif' => trim((string) ($row['kual_kognitif'] ?? $kualLama['kognitif'] ?? '')),
                    'psikomotorik' => trim((string) ($row['kual_psikomotorik'] ?? $kualLama['psikomotorik'] ?? '')),
                    'rekomendasi' => trim((string) ($row['kual_rekomendasi'] ?? $kualLama['rekomendasi'] ?? '')),
                ];

                $p->update([
                    'nilai' => $nilai,
                    'total_nilai' => $total,
                    'lulus' => $total >= 60.0,
                    'kualitatif' => $kualBaru,
                ]);
                $tersimpan++;
            }
        });

        $this->audit->catat($request, 'Menyimpan spreadsheet penilaian LK I', ($pengajuan->komisariat?->nama ?? 'Komisariat')." ({$tersimpan} peserta)");

        return back()->with('sukses', "Seluruh nilai spreadsheet ({$tersimpan} peserta) berhasil disimpan.");
    }

    /**
     * Unduh Template CSV Penilaian Peserta LK I siap isi (format kuantitatif 5 materi sesuai standar BPL).
     */
    public function unduhTemplateCsv(Request $request, PengajuanLk1 $pengajuan): StreamedResponse
    {
        $pengajuan->load(['komisariat', 'sk', 'penilaian.pendaftar', 'penilaian.kader']);
        if ($pengajuan->peranInstrukturMot((int) $request->user()->kader_id) === null) {
            abort(403, 'Anda tidak terdaftar dalam tim MoT LK I ini.');
        }

        $penilaianList = $pengajuan->penilaian->sortBy(fn ($p) => $p->pendaftar?->nama ?? $p->kader?->nama ?? '')->values();
        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'LK1');

        return response()->streamDownload(function () use ($penilaianList): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID',
                'No',
                'Nama Peserta',
                'NIM',
                'Program Studi',
                'Fakultas/Universitas',
                'Afektif_SPI_SPH',
                'Afektif_NDP',
                'Afektif_MISSION',
                'Afektif_KONSTITUSI',
                'Afektif_KMO',
                'Tugas_SPI_SPH',
                'Tugas_NDP',
                'Tugas_MISSION',
                'Tugas_KONSTITUSI',
                'Tugas_KMO',
                'Nilai_Tes_1',
                'Nilai_Tes_2',
                'Psiko_SPI_SPH',
                'Psiko_NDP',
                'Psiko_MISSION',
                'Psiko_KONSTITUSI',
                'Psiko_KMO',
                'Catatan_Rekomendasi',
            ]);

            foreach ($penilaianList as $idx => $p) {
                $n = is_array($p->nilai) ? $p->nilai : [];
                $afM = is_array($n['afektif_materi'] ?? null) ? $n['afektif_materi'] : [];
                $tgM = is_array($n['tugas_materi'] ?? null) ? $n['tugas_materi'] : [];
                $psM = is_array($n['psiko_materi'] ?? null) ? $n['psiko_materi'] : [];
                $nama = $p->kader?->nama ?? $p->pendaftar?->nama ?? '-';
                $nim = $p->kader?->nim ?? $p->pendaftar?->nim ?? '-';
                $prodi = $p->pendaftar?->jurusan ?? $p->kader?->jurusan ?? '-';
                $fakUniv = trim(($p->pendaftar?->fakultas ?? $p->kader?->fakultas ?? '').' / '.($p->pendaftar?->kampus ?? $p->kader?->kampus ?? ''), ' /');

                fputcsv($out, [
                    $p->id,
                    $idx + 1,
                    $nama,
                    $this->teksCsvExcel($nim),
                    $prodi,
                    $fakUniv ?: '-',
                    $afM['spi_sph'] ?? 0,
                    $afM['ndp'] ?? 0,
                    $afM['mission'] ?? 0,
                    $afM['konstitusi'] ?? 0,
                    $afM['kmo'] ?? 0,
                    $tgM['spi_sph'] ?? ($n['tugas'] ?? 0),
                    $tgM['ndp'] ?? ($n['tugas'] ?? 0),
                    $tgM['mission'] ?? ($n['tugas'] ?? 0),
                    $tgM['konstitusi'] ?? ($n['tugas'] ?? 0),
                    $tgM['kmo'] ?? ($n['tugas'] ?? 0),
                    $n['tes1'] ?? ($n['tes'] ?? 0),
                    $n['tes2'] ?? ($n['hafalan'] ?? 0),
                    $psM['spi_sph'] ?? 0,
                    $psM['ndp'] ?? 0,
                    $psM['mission'] ?? 0,
                    $psM['konstitusi'] ?? 0,
                    $psM['kmo'] ?? 0,
                    $p->kualitatif['rekomendasi'] ?? '',
                ]);
            }
            fclose($out);
        }, "Template_Penilaian_LK1_{$slug}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Impor file CSV Penilaian Peserta LK I dan langsung hitung Afektif 50% + Kognitif 20% + Psikomotorik 30%.
     */
    public function imporCsv(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $pengajuan->load(['komisariat', 'sk', 'penilaian.pendaftar', 'penilaian.kader']);
        if ($pengajuan->peranInstrukturMot((int) $request->user()->kader_id) === null) {
            abort(403, 'Anda tidak terdaftar dalam tim MoT LK I ini.');
        }
        if ($pengajuan->penilaian_dikunci_at !== null) {
            return back()->with('galat', 'Penilaian LK I sudah dikunci sehingga impor CSV tidak dapat dilakukan.');
        }

        $request->validate([
            'file_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file_csv.required' => 'Pilih file CSV penilaian terlebih dahulu.',
            'file_csv.mimes' => 'File penilaian harus berformat .csv.',
        ]);

        $path = $request->file('file_csv')->getRealPath();
        $fh = fopen($path, 'r');
        if (! $fh) {
            return back()->with('galat', 'File CSV tidak dapat dibaca.');
        }

        $barisRaw = [];
        while (($r = fgetcsv($fh)) !== false) {
            $barisRaw[] = $r;
        }
        fclose($fh);

        if (count($barisRaw) < 2) {
            return back()->with('galat', 'File CSV kosong atau tidak memiliki baris data.');
        }

        // Bersihkan UTF-8 BOM di kolom pertama header
        $header = array_map(
            static fn ($h) => mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h) ?? '')),
            $barisRaw[0]
        );
        $idx = array_flip($header);

        $ambil = static function (array $row, array $kunci) use ($idx): ?string {
            foreach ($kunci as $k) {
                if (isset($idx[$k])) {
                    return trim((string) ($row[$idx[$k]] ?? ''));
                }
            }

            return null;
        };

        $byId = $pengajuan->penilaian->keyBy('id');
        $byNim = $pengajuan->penilaian->keyBy(fn ($p) => mb_strtolower(trim((string) ($p->kader?->nim ?? $p->pendaftar?->nim ?? ''))));
        $byNama = $pengajuan->penilaian->keyBy(fn ($p) => mb_strtolower(trim((string) ($p->kader?->nama ?? $p->pendaftar?->nama ?? ''))));

        $diperbarui = 0;
        DB::transaction(function () use ($barisRaw, $ambil, $byId, $byNim, $byNama, &$diperbarui): void {
            for ($i = 1; $i < count($barisRaw); $i++) {
                $row = $barisRaw[$i];
                if (trim(implode('', $row)) === '') {
                    continue;
                }

                $p = null;
                $idVal = $ambil($row, ['id']);
                if ($idVal !== null && ctype_digit($idVal)) {
                    $p = $byId->get((int) $idVal);
                }
                if (! $p) {
                    $nimVal = $ambil($row, ['nim']);
                    if ($nimVal !== null && $nimVal !== '') {
                        $nimBersih = preg_replace('/^="(.*)"$/', '$1', $nimVal) ?? $nimVal;
                        $p = $byNim->get(mb_strtolower(trim($nimBersih)));
                    }
                }
                if (! $p) {
                    $namaVal = $ambil($row, ['nama peserta', 'nama']);
                    if ($namaVal !== null && $namaVal !== '') {
                        $p = $byNama->get(mb_strtolower($namaVal));
                    }
                }
                if (! $p || $p->dikunci_at !== null) {
                    continue;
                }

                $num = static fn (?string $v): float => is_numeric(str_replace(',', '.', (string) $v)) ? (float) str_replace(',', '.', (string) $v) : 0.0;
                $input = [
                    'afektif_materi' => [
                        'spi_sph' => $num($ambil($row, ['afektif_spi_sph'])),
                        'ndp' => $num($ambil($row, ['afektif_ndp'])),
                        'mission' => $num($ambil($row, ['afektif_mission'])),
                        'konstitusi' => $num($ambil($row, ['afektif_konstitusi'])),
                        'kmo' => $num($ambil($row, ['afektif_kmo'])),
                    ],
                    'tugas_materi' => [
                        'spi_sph' => $num($ambil($row, ['tugas_spi_sph'])),
                        'ndp' => $num($ambil($row, ['tugas_ndp'])),
                        'mission' => $num($ambil($row, ['tugas_mission'])),
                        'konstitusi' => $num($ambil($row, ['tugas_konstitusi'])),
                        'kmo' => $num($ambil($row, ['tugas_kmo'])),
                    ],
                    'tes1' => $num($ambil($row, ['nilai_tes_1', 'tes1', 'tes'])),
                    'tes2' => $num($ambil($row, ['nilai_tes_2', 'tes2', 'hafalan'])),
                    'psiko_materi' => [
                        'spi_sph' => $num($ambil($row, ['psiko_spi_sph'])),
                        'ndp' => $num($ambil($row, ['psiko_ndp'])),
                        'mission' => $num($ambil($row, ['psiko_mission'])),
                        'konstitusi' => $num($ambil($row, ['psiko_konstitusi'])),
                        'kmo' => $num($ambil($row, ['psiko_kmo'])),
                    ],
                ];

                $nilai = PenilaianLk1::susunNilaiSpreadsheet($input);
                $total = PenilaianLk1::hitungTotal($nilai);
                $kual = is_array($p->kualitatif) ? $p->kualitatif : [];
                $rek = $ambil($row, ['catatan_rekomendasi', 'rekomendasi']);
                if ($rek !== null) {
                    $kual['rekomendasi'] = $rek;
                }

                $p->update([
                    'nilai' => $nilai,
                    'total_nilai' => $total,
                    'lulus' => $total >= 60.0,
                    'kualitatif' => $kual,
                ]);
                $diperbarui++;
            }
        });

        if ($diperbarui === 0) {
            return back()->with('galat', 'Tidak ada peserta yang cocok di file CSV. Gunakan Template CSV yang diunduh dari halaman ini.');
        }

        $this->audit->catat($request, 'Mengimpor CSV penilaian LK I', ($pengajuan->komisariat?->nama ?? 'Komisariat')." ({$diperbarui} peserta)");

        return back()->with('sukses', "Impor CSV berhasil: {$diperbarui} data penilaian peserta telah diperbarui dan dihitung otomatis.");
    }

    /**
     * Ekspor Rekap Penilaian CSV persis format standar penilaian LK I (Afektif, Kognitif, Psikomotorik, Total, Status, Predikat).
     */
    public function eksporCsv(Request $request, PengajuanLk1 $pengajuan): StreamedResponse
    {
        $pengajuan->load(['komisariat', 'sk', 'penilaian.pendaftar', 'penilaian.kader']);
        $peran = (string) $request->attributes->get('peran_aktif', $request->user()->role);
        $boleh = in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)
            || ($peran === User::ROLE_INSTRUKTUR && $pengajuan->peranInstrukturMot((int) $request->user()->kader_id) !== null);
        if (! $boleh) {
            abort(403);
        }

        $penilaianList = $pengajuan->penilaian->sortBy(fn ($p) => $p->pendaftar?->nama ?? $p->kader?->nama ?? '')->values();
        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'LK1');
        $this->audit->catat($request, 'Mengunduh Rekap CSV penilaian LK I', $pengajuan->komisariat?->nama);

        return response()->streamDownload(function () use ($penilaianList): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'NO', 'NAMA', 'NIM', 'NIK', 'PROGRAM STUDI', 'FAKULTAS/UNIVERSITAS',
                'Afektif TOTAL', 'Afektif Konversi (50%)',
                'Kognitif TOTAL', 'Kognitif Konversi (20%)',
                'Psikomotorik TOTAL', 'Psikomotorik Konversi (30%)',
                'NILAI TOTAL', 'Status', 'Predikat', 'Kesimpulan & Rekomendasi',
            ]);

            foreach ($penilaianList as $idx => $p) {
                $n = is_array($p->nilai) ? $p->nilai : [];
                $af = (float) ($n['afektif'] ?? 0);
                $tg = (float) ($n['tugas'] ?? 0);
                $t1 = (float) ($n['tes1'] ?? $n['tes'] ?? 0);
                $t2 = (float) ($n['tes2'] ?? $n['hafalan'] ?? 0);
                $kog = round(($tg + $t1 + $t2) / 3, 2);
                $psi = (float) ($n['psikomotorik'] ?? 0);
                $tot = (float) $p->total_nilai;

                $nama = $p->kader?->nama ?? $p->pendaftar?->nama ?? '-';
                $nim = $p->kader?->nim ?? $p->pendaftar?->nim ?? '-';
                $nik = $p->kader?->nik ?? $p->pendaftar?->nik ?? '-';
                $prodi = $p->pendaftar?->jurusan ?? $p->kader?->jurusan ?? '-';
                $fakUniv = trim(($p->pendaftar?->fakultas ?? $p->kader?->fakultas ?? '').' / '.($p->pendaftar?->kampus ?? $p->kader?->kampus ?? ''), ' /');

                fputcsv($out, [
                    $idx + 1,
                    $nama,
                    $this->teksCsvExcel($nim),
                    $this->teksCsvExcel($nik),
                    $prodi,
                    $fakUniv ?: '-',
                    $af,
                    round($af * 0.5, 2),
                    $kog,
                    round($kog * 0.2, 2),
                    $psi,
                    round($psi * 0.3, 2),
                    $tot,
                    $p->lulus ? 'LULUS' : 'BELUM LULUS',
                    PenilaianLk1::predikat($tot),
                    $p->kualitatif['rekomendasi'] ?? '',
                ]);
            }
            fclose($out);
        }, "Rekap_Penilaian_LK1_{$slug}_".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Kunci penilaian (KHUSUS Koordinator MoT):
     * Peserta LULUS otomatis dibuatkan data Kader (termasuk NIK) + akun otomatis + simpan snapshot terenkripsi untuk Unduh PDF/CSV.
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
                            'nama' => FormatTeks::titleCasePuebi($pd->nama) ?: $pd->nama,
                            'nim' => $pd->nim,
                            'nik' => $pd->nik ?: null,
                            'jenis_kelamin' => $pd->jenis_kelamin,
                            'alamat' => $pd->alamat ?? '-',
                            'hp' => $pd->hp,
                            'email' => $pd->email ?: null,
                            'kampus' => FormatTeks::titleCasePuebi($pd->kampus) ?: ($pd->kampus ?? '-'),
                            'fakultas' => FormatTeks::titleCasePuebi($pd->fakultas) ?: ($pd->fakultas ?? '-'),
                            'jurusan' => FormatTeks::titleCasePuebi($pd->jurusan) ?: ($pd->jurusan ?? '-'),
                            'angkatan' => $pd->angkatan ?: (int) date('Y'),
                            'komisariat_id' => $pengajuan->komisariat_id,
                            'status' => 'aktif',
                        ]);
                        $dibuat = $this->akunService->buatAkunKader($kader);
                        $akunBaru[] = [
                            'nama' => $kader->nama,
                            'nim' => $kader->nim,
                            'nik' => $kader->nik ?: '-',
                            'kampus' => $kader->kampus,
                            'username' => $dibuat['user']->username,
                            'sandi' => $dibuat['sandi_sementara'],
                        ];
                    } else {
                        $lengkapi = [];
                        if (! $kader->nik && $pd->nik) {
                            $lengkapi['nik'] = $pd->nik;
                        }
                        if (! $kader->email && $pd->email) {
                            $lengkapi['email'] = $pd->email;
                        }
                        if (! $kader->hp && $pd->hp) {
                            $lengkapi['hp'] = $pd->hp;
                        }
                        if (! $kader->angkatan && $pd->angkatan) {
                            $lengkapi['angkatan'] = $pd->angkatan;
                        }
                        if ($lengkapi !== []) {
                            $kader->update($lengkapi);
                        }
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

            $meta = $pengajuan->data ?? [];
            if ($akunBaru !== []) {
                $meta['akun_lulus_terenkripsi'] = Crypt::encryptString(json_encode($akunBaru, JSON_UNESCAPED_UNICODE));
            }
            $pengajuan->update([
                'penilaian_dikunci_at' => $waktu,
                'data' => $meta,
            ]);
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
            ->with('sukses', "Penilaian berhasil dikunci ({$jmlLulus} peserta lulus otomatis terdaftar sebagai kader baru). Silakan unduh daftar akun baru (PDF/CSV) dan susun SK Kelulusan di Workspace.")
            ->with('akun_lulus_lk1', $akunBaru);
    }

    /**
     * Unduh daftar Akun Kader Baru hasil kelulusan LK I dalam format PDF.
     */
    public function unduhAkunBaruPdf(Request $request, PengajuanLk1 $pengajuan): Response
    {
        $pengajuan->load(['komisariat', 'sk']);
        if ($pengajuan->peranInstrukturMot((int) $request->user()->kader_id) === null) {
            abort(403, 'Hanya tim MoT LK I ini yang dapat mengunduh daftar akun kader baru.');
        }

        $akunList = $this->ambilDaftarAkunBaru($pengajuan);
        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'LK1');

        if (! is_dir(storage_path('fonts'))) {
            @mkdir(storage_path('fonts'), 0755, true);
        }

        $pdfBytes = Pdf::loadView('pdf.akun-lulus-lk1', [
            'pengajuan' => $pengajuan,
            'akunList' => $akunList,
        ])->setPaper('a4', 'portrait')->output();

        $this->audit->catat($request, 'Mengunduh PDF daftar akun kader baru LK I', $pengajuan->komisariat?->nama);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Akun_Kader_Baru_LK1_'.$slug.'_'.now()->format('Ymd').'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Unduh daftar Akun Kader Baru hasil kelulusan LK I dalam format CSV.
     */
    public function unduhAkunBaruCsv(Request $request, PengajuanLk1 $pengajuan): StreamedResponse
    {
        $pengajuan->load(['komisariat', 'sk']);
        if ($pengajuan->peranInstrukturMot((int) $request->user()->kader_id) === null) {
            abort(403, 'Hanya tim MoT LK I ini yang dapat mengunduh daftar akun kader baru.');
        }

        $akunList = $this->ambilDaftarAkunBaru($pengajuan);
        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'LK1');
        $this->audit->catat($request, 'Mengunduh CSV daftar akun kader baru LK I', $pengajuan->komisariat?->nama);

        return response()->streamDownload(function () use ($akunList): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'Nama Kader', 'NIM', 'NIK', 'Kampus', 'Username', 'Sandi Sementara']);
            foreach (array_values($akunList) as $i => $ak) {
                fputcsv($out, [
                    $i + 1,
                    $ak['nama'] ?? '-',
                    $this->teksCsvExcel((string) ($ak['nim'] ?? '-')),
                    $this->teksCsvExcel((string) ($ak['nik'] ?? '-')),
                    $ak['kampus'] ?? '-',
                    $ak['username'] ?? '-',
                    $ak['sandi'] ?? '-',
                ]);
            }
            fclose($out);
        }, "Akun_Kader_Baru_LK1_{$slug}_".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Unggah SK Kelulusan LK I (tetap dipertahankan di backend untuk kompatibilitas tes lama; UI utama memakai Workspace).
     */
    public function uploadSkKelulusan(Request $request, PengajuanLk1 $pengajuan): RedirectResponse
    {
        $pengajuan->load(['komisariat', 'sk']);
        if ($pengajuan->peranInstrukturMot((int) $request->user()->kader_id) !== 'koordinator') {
            abort(403, 'Hanya Koordinator MoT yang dapat mengunggah SK Kelulusan LK I.');
        }

        if (! $pengajuan->penilaian_dikunci_at) {
            return back()->with('galat', 'Kunci penilaian terlebih dahulu sebelum menyusun SK Kelulusan.');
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
        $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_PA, "Koordinator MoT telah menerbitkan SK Kelulusan LK I {$namaKom}. Tersedia di Arsip Dokumen.", '/arsip');
        $this->notifikasi->kirimKeKomisariat($pengajuan->komisariat_id, 'SK Kelulusan LK I telah tersedia dari Koordinator MoT. Silakan unggah Sertifikat LK I bagi seluruh kader lulus lalu susun Berita Acara Pelaksanaan LK I.', '/pengajuan-lk1');
        $this->audit->catat($request, 'Menerbitkan SK Kelulusan LK I', $namaKom);

        return back()->with('sukses', 'SK Kelulusan LK I berhasil disimpan dan ditautkan ke profil peserta lulus serta Arsip Dokumen.');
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

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ambilDaftarAkunBaru(PengajuanLk1 $pengajuan): array
    {
        $dariSesi = session('akun_lulus_lk1');
        if (is_array($dariSesi) && $dariSesi !== []) {
            return $dariSesi;
        }

        $enc = $pengajuan->data['akun_lulus_terenkripsi'] ?? null;
        if (is_string($enc) && $enc !== '') {
            try {
                $dec = json_decode(Crypt::decryptString($enc), true);
                if (is_array($dec)) {
                    return $dec;
                }
            } catch (\Throwable) {
                // Abaikan bila kunci berubah
            }
        }

        return [];
    }

    /**
     * Format angka panjang/nol-depan (NIK 16 digit, NIM seperti 0000000) agar Excel membacanya sebagai teks utuh
     * dan tidak memotongnya ke notasi ilmiah (2.65418E+15) atau menghilangkan angka 0 di depan.
     */
    private function teksCsvExcel(?string $nilai): string
    {
        $teks = trim((string) $nilai);
        if ($teks === '' || $teks === '-') {
            return '-';
        }
        $aman = ltrim($teks, "=+-@\t\r\n");
        if ($aman === '') {
            return '-';
        }
        if (preg_match('/^\d+$/', $aman) === 1 && (strlen($aman) >= 10 || str_starts_with($aman, '0'))) {
            return '="'.str_replace('"', '""', $aman).'"';
        }

        return $aman;
    }
}
