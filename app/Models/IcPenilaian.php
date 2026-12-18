<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IcPenilaian extends Model
{
    protected $table = 'ic_penilaian';

    protected $fillable = [
        'pendaftaran_id',
        'indikator_id',
        'bidang',
        'status',
        'catatan',
        'dinilai_oleh_kader_id',
        'dinilai_at',
    ];

    protected function casts(): array
    {
        return [
            'dinilai_at' => 'datetime',
        ];
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(IcPendaftaran::class, 'pendaftaran_id');
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(IcIndikator::class, 'indikator_id');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(Kader::class, 'dinilai_oleh_kader_id');
    }
}
