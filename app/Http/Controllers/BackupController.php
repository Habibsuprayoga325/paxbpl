<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Backup & Pemulihan (.json) untuk Super Admin.
 * Mengekspor snapshot terstruktur seluruh tabel inti & memulihkan konfigurasi/master/data dari JSON yang valid.
 */
class BackupController extends Controller
{
    private const TABEL_BACKUP = [
        'komisariat',
        'jenis_pelatihan',
        'materi',
        'profil_bidang',
        'pengaturan',
        'kader',
        'kader_spesialisasi',
        'sertifikat',
        'pengurus',
        'pengajuan_lk1',
        'pendaftar_lk1',
        'penilaian_lk1',
        'agenda',
        'agenda_penerima',
        'surat_mandat',
        'riwayat_pengelolaan',
        'surat_masuk',
    ];

    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        $infoTerakhir = Pengaturan::where('kunci', 'BACKUP_TERAKHIR')->first()?->nilai;

        $statistik = [];
        foreach (self::TABEL_BACKUP as $tbl) {
            $statistik[$tbl] = DB::table($tbl)->count();
        }
        $statistik['users'] = DB::table('users')->count();
        $statistik['berkas'] = DB::table('berkas')->count();

        return view('backup.index', compact('infoTerakhir', 'statistik'));
    }

    public function unduh(Request $request): StreamedResponse
    {
        $payload = [
            'sistem' => 'Dashboard PA x BPL — HMI Cabang (P) Kabupaten Bekasi',
            'versi_skema' => 1,
            'dibuat_pada' => now()->toIso8601String(),
            'dibuat_oleh' => $request->user()->username,
            'tabel' => [],
        ];

        foreach (self::TABEL_BACKUP as $tbl) {
            $payload['tabel'][$tbl] = DB::table($tbl)->get()->map(fn ($r) => (array) $r)->all();
        }

        Pengaturan::updateOrCreate(
            ['kunci' => 'BACKUP_TERAKHIR'],
            ['nilai' => ['waktu' => now()->format('d/m/Y H:i').' WIB', 'oleh' => $request->user()->nama]]
        );

        $this->audit->catat($request, 'Mengunduh cadangan database (.json)', count(self::TABEL_BACKUP).' tabel');

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $namaFile = 'Backup_PABPL_'.now()->format('Y-m-d_His').'.json';

        return response()->streamDownload(function () use ($json) {
            echo $json;
        }, $namaFile, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Pemulihan penuh & aman dari file cadangan JSON:
     * Memulihkan seluruh 17 tabel cadangan sesuai urutan ketergantungan Foreign Key,
     * membersihkan referensi berkas/user yang tak ada di DB target, lalu menyinkronkan sequence PostgreSQL.
     */
    public function pulihkan(Request $request): RedirectResponse
    {
        $request->validate([
            'file_backup' => ['required', 'file', 'max:10240'],
            'konfirmasi' => ['required', 'in:PULIHKAN'],
        ], [
            'file_backup.required' => 'Pilih file cadangan (.json) terlebih dahulu.',
            'konfirmasi.in' => 'Ketik kata PULIHKAN dengan huruf kapital untuk mengonfirmasi pemulihan.',
        ]);

        $raw = (string) file_get_contents($request->file('file_backup')->getRealPath());
        $decoded = json_decode($raw, true);

        if (! is_array($decoded) || ! isset($decoded['tabel']) || ! is_array($decoded['tabel'])) {
            return back()->with('galat', 'Format file cadangan JSON tidak valid atau rusak.');
        }

        $aktorId = (int) $request->user()->id;
        $dipulihkan = 0;

        DB::transaction(function () use ($decoded, $aktorId, &$dipulihkan) {
            $berkasIds = array_flip(DB::table('berkas')->pluck('id')->all());
            $userIds = array_flip(DB::table('users')->pluck('id')->all());

            $kolomBerkas = ['foto_berkas_id', 'berkas_id', 'sk_kelulusan_berkas_id', 'berita_acara_berkas_id', 'lampiran_berkas_id', 'sk_berkas_id'];
            $kolomUserNullable = ['diputus_oleh', 'oleh_user_id'];

            foreach (self::TABEL_BACKUP as $tbl) {
                $rows = $decoded['tabel'][$tbl] ?? [];
                if (! is_array($rows)) {
                    continue;
                }

                $kolomTabel = array_flip(\Illuminate\Support\Facades\Schema::getColumnListing($tbl));

                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    // Hanya sertakan kolom yang masih ada pada skema saat ini
                    $clean = array_intersect_key($row, $kolomTabel);

                    // Sanitasi referensi berkas & user agar pemulihan ke database baru tidak gagal FK
                    foreach ($kolomBerkas as $kb) {
                        if (array_key_exists($kb, $clean) && $clean[$kb] !== null && ! isset($berkasIds[$clean[$kb]])) {
                            $clean[$kb] = null;
                        }
                    }
                    foreach ($kolomUserNullable as $ku) {
                        if (array_key_exists($ku, $clean) && $clean[$ku] !== null && ! isset($userIds[$clean[$ku]])) {
                            $clean[$ku] = null;
                        }
                    }
                    if ($tbl === 'agenda' && array_key_exists('pembuat_id', $clean) && ! isset($userIds[$clean['pembuat_id']])) {
                        $clean['pembuat_id'] = $aktorId;
                    }

                    $pk = match ($tbl) {
                        'profil_bidang' => ['bidang' => $clean['bidang'] ?? null],
                        'pengaturan' => ['kunci' => $clean['kunci'] ?? null],
                        'kader_spesialisasi' => ['kader_id' => $clean['kader_id'] ?? null, 'materi_id' => $clean['materi_id'] ?? null],
                        default => ['id' => $clean['id'] ?? null],
                    };
                    if (in_array(null, $pk, true)) {
                        continue;
                    }

                    DB::table($tbl)->updateOrInsert($pk, $clean);
                    $dipulihkan++;
                }

                // Sinkronkan sequence PostgreSQL setelah penyisipan ID eksplisit agar insert berikutnya tidak bentrok PK
                if (DB::getDriverName() === 'pgsql' && isset($kolomTabel['id'])) {
                    $maxId = DB::table($tbl)->max('id');
                    if ($maxId !== null) {
                        DB::statement("SELECT setval(pg_get_serial_sequence('{$tbl}', 'id'), ?, true)", [(int) $maxId]);
                    }
                }
            }
        });

        $this->audit->catat($request, 'Memulihkan data dari cadangan JSON', "{$dipulihkan} baris diproses");

        return redirect()->route('backup.index')
            ->with('sukses', "Pemulihan selesai: {$dipulihkan} baris data dari seluruh tabel cadangan berhasil disinkronkan.");
    }
}
