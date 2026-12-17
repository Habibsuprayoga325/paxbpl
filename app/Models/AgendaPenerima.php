<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaPenerima extends Model
{
    protected $table = 'agenda_penerima';

    public $timestamps = false;

    protected $fillable = [
        'agenda_id',
        'penerima_key',
        'kader_id',
        'konfirmasi',
        'alasan',
        'status_verifikasi',
        'penilaian_kualitatif',
        'dikonfirmasi_at',
    ];

    protected function casts(): array
    {
        return [
            'dikonfirmasi_at' => 'datetime',
        ];
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }
}
