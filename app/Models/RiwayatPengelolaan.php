<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPengelolaan extends Model
{
    protected $table = 'riwayat_pengelolaan';

    protected $fillable = [
        'kader_id',
        'jenjang',
        'pelaksana',
        'tanggal_mulai',
        'tanggal_selesai',
        'peran',
        'sk_berkas_id',
        'status',
        'keterangan',
        'sumber',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }

    public function skBerkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'sk_berkas_id');
    }
}
