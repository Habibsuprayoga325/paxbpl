<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisPelatihan extends Model
{
    protected $table = 'jenis_pelatihan';

    protected $fillable = [
        'kode',
        'nama',
        'keterangan',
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

    public static function prefiksPelaksana(string $kode): string
    {
        return match ($kode) {
            'LK I' => 'Kom.',
            'LK III' => 'Badko',
            default => 'Cab.',
        };
    }
}
