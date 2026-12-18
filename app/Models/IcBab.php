<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IcBab extends Model
{
    protected $table = 'ic_bab';

    protected $fillable = [
        'bidang',
        'nama',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function indikator(): HasMany
    {
        return $this->hasMany(IcIndikator::class, 'bab_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
