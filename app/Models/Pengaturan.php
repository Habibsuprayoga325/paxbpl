<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    public const KUNCI_KOMISARIAT_KELOLA_KADER = 'KOMISARIAT_KELOLA_KADER_AKTIF';

    public const KUNCI_WA_PENERIMA_ADMIN = 'WA_PENERIMA_NOTIFIKASI_ADMIN';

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

    protected static function booted(): void
    {
        static::saved(static fn () => self::bersihkanCache());
        static::deleted(static fn () => self::bersihkanCache());
    }

    /**
     * Ambil nilai pengaturan dengan memoization per-request (1 query untuk semua kunci per request).
     * Otomatis bersih saat terjadi perubahan data maupun antar-request/antar-test.
     */
    public static function ambilNilai(string $kunci, mixed $default = null): mixed
    {
        /** @var \ArrayObject<string, mixed> $store */
        $store = app()->bound('pabpl.pengaturan_memo')
            ? app('pabpl.pengaturan_memo')
            : tap(new \ArrayObject, static fn (\ArrayObject $obj) => app()->instance('pabpl.pengaturan_memo', $obj));

        if (! $store->offsetExists('__loaded')) {
            $store['__loaded'] = true;
            foreach (self::query()->get(['kunci', 'nilai']) as $row) {
                $store[$row->kunci] = $row->nilai;
            }
        }

        return $store->offsetExists($kunci) ? $store[$kunci] : $default;
    }

    public static function bersihkanCache(): void
    {
        if (app()->bound('pabpl.pengaturan_memo')) {
            app()->forgetInstance('pabpl.pengaturan_memo');
        }
    }

    /**
     * Apakah Komisariat saat ini diizinkan menambah & mengimpor data kader (diatur Super Admin).
     * Ekspor data kader (CSV/Excel) tetap selalu terbuka untuk Komisariat.
     */
    public static function komisariatBolehKelolaKader(): bool
    {
        $nilai = self::ambilNilai(self::KUNCI_KOMISARIAT_KELOLA_KADER);
        if (! is_array($nilai)) {
            return true;
        }

        return (bool) ($nilai['aktif'] ?? true);
    }
}
