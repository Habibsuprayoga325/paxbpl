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

    /**
     * Kunci prefiks pelaksana pelatihan sesuai jenjang (LK I: Kom., LK III: Badko, lainnya: Cab.).
     */
    public static function formatPelaksana(string $kode, string $nama): string
    {
        $prefiks = self::prefiksPelaksana($kode);
        $bersih = trim($nama);
        $bersih = preg_replace('/^(HMI\s+)?(Kom\.|Komisariat|Badko|Cab\.|Cabang)\s+/i', '', $bersih) ?? $bersih;
        $bersih = trim($bersih);

        return $bersih !== '' ? "{$prefiks} {$bersih}" : $prefiks;
    }
}
