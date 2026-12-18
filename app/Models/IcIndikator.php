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

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'materi_id');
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
