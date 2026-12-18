<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IcIndikator extends Model
{
    protected $table = 'ic_indikator';

    public const BIDANG_BTQ = 'btq';
    public const BIDANG_PEDOMAN = 'pedoman';
    public const BIDANG_SINDIKAT = 'sindikat';

    public const SEMUA_BIDANG = [
        self::BIDANG_BTQ,
        self::BIDANG_PEDOMAN,
        self::BIDANG_SINDIKAT,
    ];

    protected $fillable = [
        'bidang',
        'bab_id',
        'materi_id',
        'kategori',
        'judul',
        'rincian',
        'metode_uji',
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

    public function bab(): BelongsTo
    {
        return $this->belongsTo(IcBab::class, 'bab_id');
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'materi_id');
    }

    public function tahapTerisi(): int
    {
        // Tahap 1 (Bab) + Tahap 2 (Judul / Pokok Bahasan) selalu ada saat record dibuat
        if (trim((string) $this->rincian) === '') {
            return 2;
        }
        if (trim((string) $this->metode_uji) === '') {
            return 3;
        }

        return 4;
    }

    public function sudahLengkap(): bool
    {
        return $this->tahapTerisi() === 4;
    }

    public static function labelBidang(string $bidang): string
    {
        return match ($bidang) {
            self::BIDANG_BTQ => 'BTQ (Baca Tulis Al-Qur\'an)',
            self::BIDANG_PEDOMAN => 'Pedoman Perkaderan',
            self::BIDANG_SINDIKAT => 'Sindikat Pilihan / 5 Materi Wajib',
            default => ucfirst($bidang),
        };
    }
}
