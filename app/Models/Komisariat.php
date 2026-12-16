<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Komisariat extends Model
{
    protected $table = 'komisariat';

    protected $fillable = [
        'nomor',
        'nama',
        'kampus',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function akun(): HasOne
    {
        return $this->hasOne(User::class, 'komisariat_id');
    }

    public function kader(): HasMany
    {
        return $this->hasMany(Kader::class, 'komisariat_id');
    }

    public function namaSingkat(): string
    {
        return trim(preg_replace('/^KOMISARIAT\s+/i', '', $this->nama));
    }
}
