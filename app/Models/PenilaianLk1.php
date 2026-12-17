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

    /**
     * Rumus resmi Flowchart:
     * Afektif 50% + Kognitif (rata-rata Tugas, Tes, Hafalan) 20% + Psikomotorik 30%.
     * Lulus jika total >= 60.
     */
    public static function hitungTotal(array $nilai): float
    {
        $afektif = (float) ($nilai['afektif'] ?? 0);
        $tugas = (float) ($nilai['tugas'] ?? 0);
        $tes = (float) ($nilai['tes'] ?? 0);
        $hafalan = (float) ($nilai['hafalan'] ?? 0);
        $psikomotorik = (float) ($nilai['psikomotorik'] ?? 0);

        $kognitif = ($tugas + $tes + $hafalan) / 3;

        return round(($afektif * 0.5) + ($kognitif * 0.2) + ($psikomotorik * 0.3), 2);
    }
}
