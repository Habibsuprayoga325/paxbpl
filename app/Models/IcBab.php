<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IcBab extends Model
{
    protected $table = 'ic_bab';

    protected $fillable = [
        'bidang',
        'materi_id',
        'nama',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'materi_id' => 'integer',
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'materi_id');
    }

    public function indikator(): HasMany
    {
        return $this->hasMany(IcIndikator::class, 'bab_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
