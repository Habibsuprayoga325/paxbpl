<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    public const KUNCI_KOMISARIAT_KELOLA_KADER = 'KOMISARIAT_KELOLA_KADER_AKTIF';

    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kunci',
        'nilai',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'array',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Apakah Komisariat saat ini diizinkan menambah & mengimpor data kader (diatur Super Admin).
     * Ekspor data kader (CSV/Excel) tetap selalu terbuka untuk Komisariat.
     */
    public static function komisariatBolehKelolaKader(): bool
    {
        $row = self::where('kunci', self::KUNCI_KOMISARIAT_KELOLA_KADER)->first();
        if (! $row || ! is_array($row->nilai)) {
            return true;
        }

        return (bool) ($row->nilai['aktif'] ?? true);
    }
}
