<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianLk1 extends Model
{
    protected $table = 'penilaian_lk1';

    protected $fillable = [
        'pengajuan_id',
        'pendaftar_id',
        'peserta_key',
        'kader_id',
        'nilai',
        'total_nilai',
        'lulus',
        'kualitatif',
        'dikunci_at',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'array',
            'total_nilai' => 'float',
            'lulus' => 'boolean',
            'kualitatif' => 'array',
            'dikunci_at' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanLk1::class, 'pengajuan_id');
    }

    public function pendaftar(): BelongsTo
    {
        return $this->belongsTo(PendaftarLk1::class, 'pendaftar_id');
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }

    public const MATERI_WAJIB = [
        'spi_sph' => 'SPI/SPH',
        'ndp' => 'NDP',
        'mission' => 'MISSION HMI',
        'konstitusi' => 'KONSTITUSI',
        'kmo' => 'KMO',
    ];

    /**
     * Susun & hitung nilai lengkap dari format Spreadsheet CSV (sesuai file Excel Penilaian_LK_I_Kom_PB.xlsx):
     * - Afektif (50%): nilai dasar 100 dikurangi total poin pengurangan di 5 materi wajib (0 = tanpa pengurangan / 100).
     * - Kognitif (20%): rata-rata dari (Rata-rata Tugas 5 materi, Nilai Tes 1, Nilai Tes 2).
     * - Psikomotorik (30%): jumlah total keaktifan di 5 materi wajib.
     * Lulus jika total >= 60.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function susunNilaiSpreadsheet(array $input): array
    {
        $afektifMateri = [];
        $totalPenguranganAfektif = 0.0;
        foreach (array_keys(self::MATERI_WAJIB) as $k) {
            $v = max(0.0, (float) ($input['afektif_materi'][$k] ?? 0));
            $afektifMateri[$k] = $v;
            $totalPenguranganAfektif += $v;
        }
        $afektifTotal = array_key_exists('afektif_materi', $input)
            ? max(0.0, round(100.0 - $totalPenguranganAfektif, 2))
            : max(0.0, min(100.0, (float) ($input['afektif'] ?? 100)));

        $tugasMateri = [];
        $sumTugas = 0.0;
        foreach (array_keys(self::MATERI_WAJIB) as $k) {
            $v = max(0.0, min(100.0, (float) ($input['tugas_materi'][$k] ?? 0)));
            $tugasMateri[$k] = $v;
            $sumTugas += $v;
        }
        $tugasRata = array_key_exists('tugas_materi', $input)
            ? round($sumTugas / count(self::MATERI_WAJIB), 2)
            : max(0.0, min(100.0, (float) ($input['tugas'] ?? 0)));

        $tes1 = max(0.0, min(100.0, (float) ($input['tes1'] ?? $input['tes'] ?? 0)));
        $tes2 = max(0.0, min(100.0, (float) ($input['tes2'] ?? $input['hafalan'] ?? 0)));

        $psikoSesi = [];
        $psikoMateri = [];
        $psikoTotal = 0.0;
        foreach (array_keys(self::MATERI_WAJIB) as $k) {
            if (isset($input['psiko_sesi'][$k]) && is_array($input['psiko_sesi'][$k])) {
                $sesiVals = [];
                $subSum = 0.0;
                for ($i = 0; $i < 10; $i++) {
                    $sv = max(0.0, (float) ($input['psiko_sesi'][$k][$i] ?? 0));
                    $sesiVals[$i] = $sv;
                    $subSum += $sv;
                }
                $psikoSesi[$k] = $sesiVals;
                $psikoMateri[$k] = round($subSum, 2);
            } else {
                $psikoMateri[$k] = max(0.0, (float) ($input['psiko_materi'][$k] ?? 0));
                $psikoSesi[$k] = array_fill(0, 10, 0);
            }
            $psikoTotal += $psikoMateri[$k];
        }
        if (! array_key_exists('psiko_materi', $input) && ! array_key_exists('psiko_sesi', $input)) {
            $psikoTotal = max(0.0, min(100.0, (float) ($input['psikomotorik'] ?? 0)));
        } else {
            $psikoTotal = round($psikoTotal, 2);
        }

        $kognitifTotal = round(($tugasRata + $tes1 + $tes2) / 3, 2);
        $afektifKonv = round($afektifTotal * 0.5, 2);
        $kognitifKonv = round($kognitifTotal * 0.2, 2);
        $psikoKonv = round($psikoTotal * 0.3, 2);

        return [
            'afektif' => $afektifTotal,
            'afektif_konversi' => $afektifKonv,
            'afektif_materi' => $afektifMateri,
            'tugas' => $tugasRata,
            'tugas_jumlah' => round($sumTugas, 2),
            'tugas_materi' => $tugasMateri,
            'tes' => $tes1,
            'hafalan' => $tes2,
            'tes1' => $tes1,
            'tes2' => $tes2,
            'kognitif' => $kognitifTotal,
            'kognitif_konversi' => $kognitifKonv,
            'psikomotorik' => $psikoTotal,
            'psikomotorik_konversi' => $psikoKonv,
            'psiko_materi' => $psikoMateri,
            'psiko_sesi' => $psikoSesi,
        ];
    }

    /**
     * Rumus resmi:
     * Afektif 50% + Kognitif (rata-rata Tugas, Tes 1, Tes 2/Hafalan) 20% + Psikomotorik 30%.
     * Lulus jika total >= 60.
     */
    public static function hitungTotal(array $nilai): float
    {
        $afektif = (float) ($nilai['afektif'] ?? 0);
        $tugas = (float) ($nilai['tugas'] ?? 0);
        $tes = (float) ($nilai['tes1'] ?? $nilai['tes'] ?? 0);
        $hafalan = (float) ($nilai['tes2'] ?? $nilai['hafalan'] ?? 0);
        $psikomotorik = (float) ($nilai['psikomotorik'] ?? 0);

        $kognitif = ($tugas + $tes + $hafalan) / 3;

        return round(($afektif * 0.5) + ($kognitif * 0.2) + ($psikomotorik * 0.3), 2);
    }

    public static function predikat(float $total): string
    {
        if ($total >= 85.0) {
            return 'ISTIMEWA';
        }
        if ($total >= 75.0) {
            return 'BAIK';
        }
        if ($total >= 60.0) {
            return 'CUKUP';
        }

        return 'KURANG';
    }
}
