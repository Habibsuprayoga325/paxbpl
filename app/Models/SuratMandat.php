<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratMandat extends Model
{
    protected $table = 'surat_mandat';

    protected $fillable = [
        'kader_id',
        'jenjang',
        'penyelenggara',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'berkas_id',
        'alasan_tolak',
        'diputus_oleh',
        'diputus_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diputus_at' => 'datetime',
        ];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputus_oleh');
    }
}
