<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratMandat extends Model
{
    protected $table = 'surat_mandat';

    public const JENJANG_ADMIN_PA = ['LK II', 'LK III', 'LKK', 'LPP'];
    public const JENJANG_ADMIN_BPL = ['SC'];
    public const SEMUA_JENJANG = ['LK II', 'LK III', 'LKK', 'SC', 'LPP'];

    protected $fillable = [
        'kader_id',
        'jenjang',
        'jenis_lpp',
        'penyelenggara',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'berkas_id',
        'alasan_tolak',
        'diputus_oleh',
        'diputus_at',
    ];

    public function labelJenjang(): string
    {
        return $this->jenjang === 'LPP' && $this->jenis_lpp
            ? "LPP ({$this->jenis_lpp})"
            : $this->jenjang;
    }

    public function adalahWewenangBpl(): bool
    {
        return $this->jenjang === 'SC';
    }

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
