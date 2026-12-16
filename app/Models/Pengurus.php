<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengurus extends Model
{
    protected $table = 'pengurus';

    protected $fillable = [
        'bidang',
        'jabatan',
        'kader_id',
        'nama',
        'foto_berkas_id',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }

    public function foto(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'foto_berkas_id');
    }

    public function namaTampil(): string
    {
        return $this->kader?->nama ?? $this->nama ?? '-';
    }

    public function inisial(): string
    {
        $bagian = preg_split('/\s+/', trim($this->namaTampil())) ?: [];
        $huruf = array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($bagian, 0, 2));

        return implode('', $huruf) ?: 'P';
    }
}
