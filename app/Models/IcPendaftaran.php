<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IcPendaftaran extends Model
{
    protected $table = 'ic_pendaftaran';

    public const STATUS_BELUM = 'belum';
    public const STATUS_PROSES = 'proses';
    public const STATUS_LULUS = 'lulus';

    public const SEMUA_STATUS = [
        self::STATUS_BELUM,
        self::STATUS_PROSES,
        self::STATUS_LULUS,
    ];

    protected $fillable = [
        'kader_id',
        'btq_instruktur_id',
        'pedoman_instruktur_id',
        'sindikat_materi_id',
        'sindikat_instruktur_id',
        'status_btq',
        'catatan_btq',
        'status_pedoman',
        'catatan_pedoman',
        'status_sindikat',
        'catatan_sindikat',
        'status_keseluruhan',
        'lulus_at',
    ];

    protected function casts(): array
    {
        return [
            'lulus_at' => 'datetime',
        ];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class, 'kader_id');
    }

    public function btqInstruktur(): BelongsTo
    {
        return $this->belongsTo(Kader::class, 'btq_instruktur_id');
    }

    public function pedomanInstruktur(): BelongsTo
    {
        return $this->belongsTo(Kader::class, 'pedoman_instruktur_id');
    }

    public function sindikatMateri(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'sindikat_materi_id');
    }

    public function sindikatInstruktur(): BelongsTo
    {
        return $this->belongsTo(Kader::class, 'sindikat_instruktur_id');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(IcPenilaian::class, 'pendaftaran_id');
    }

    public function instrukturUntukBidang(string $bidang): ?Kader
    {
        return match ($bidang) {
            IcIndikator::BIDANG_BTQ => $this->btqInstruktur,
            IcIndikator::BIDANG_PEDOMAN => $this->pedomanInstruktur,
            IcIndikator::BIDANG_SINDIKAT => $this->sindikatInstruktur,
            default => null,
        };
    }

    public function instrukturIdUntukBidang(string $bidang): int
    {
        return match ($bidang) {
            IcIndikator::BIDANG_BTQ => (int) $this->btq_instruktur_id,
            IcIndikator::BIDANG_PEDOMAN => (int) $this->pedoman_instruktur_id,
            IcIndikator::BIDANG_SINDIKAT => (int) $this->sindikat_instruktur_id,
            default => 0,
        };
    }

    public function statusUntukBidang(string $bidang): string
    {
        return match ($bidang) {
            IcIndikator::BIDANG_BTQ => (string) $this->status_btq,
            IcIndikator::BIDANG_PEDOMAN => (string) $this->status_pedoman,
            IcIndikator::BIDANG_SINDIKAT => (string) $this->status_sindikat,
            default => self::STATUS_BELUM,
        };
    }

    public function catatanUntukBidang(string $bidang): ?string
    {
        return match ($bidang) {
            IcIndikator::BIDANG_BTQ => $this->catatan_btq,
            IcIndikator::BIDANG_PEDOMAN => $this->catatan_pedoman,
            IcIndikator::BIDANG_SINDIKAT => $this->catatan_sindikat,
            default => null,
        };
    }

    /**
     * Daftar bidang yang ditugaskan kepada instruktur tertentu pada pendaftaran ini.
     *
     * @return array<int, string>
     */
    public function bidangUntukInstruktur(int $kaderId): array
    {
        $out = [];
        if ((int) $this->btq_instruktur_id === $kaderId) {
            $out[] = IcIndikator::BIDANG_BTQ;
        }
        if ((int) $this->pedoman_instruktur_id === $kaderId) {
            $out[] = IcIndikator::BIDANG_PEDOMAN;
        }
        if ((int) $this->sindikat_instruktur_id === $kaderId) {
            $out[] = IcIndikator::BIDANG_SINDIKAT;
        }

        return $out;
    }

    public static function labelStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_LULUS => 'Lulus',
            self::STATUS_PROSES => 'Proses',
            default => 'Belum',
        };
    }
}
