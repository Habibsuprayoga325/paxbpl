<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sertifikat extends Model
{
    protected $table = 'sertifikat';

    protected $fillable = [
        'kader_id',
        'jenjang',
        'jenis_lpp',
        'pelaksana',
        'tahun',
        'status',
        'berkas_id',
        'sumber',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
        ];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class, 'kader_id');
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_id');
    }

    public function labelLengkap(): string
    {
        return $this->jenjang === 'LPP' && $this->jenis_lpp
            ? "LPP ({$this->jenis_lpp})"
            : $this->jenjang;
    }
}
