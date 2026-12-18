<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceDokumen extends Model
{
    protected $table = 'workspace_dokumen';

    public const JENIS_SK_MOT = 'sk_mot';
    public const JENIS_SK_SCREENER = 'sk_screener';
    public const JENIS_SURAT_MANDAT = 'surat_mandat';
    public const JENIS_BERITA_ACARA = 'berita_acara';

    public const SEMUA_JENIS = [
        self::JENIS_SK_MOT,
        self::JENIS_SK_SCREENER,
        self::JENIS_SURAT_MANDAT,
        self::JENIS_BERITA_ACARA,
    ];

    public const SUMBER_TEMPLATE = 'template';
    public const SUMBER_SK_LK1 = 'sk_lk1';
    public const SUMBER_SURAT_MANDAT = 'surat_mandat';
    public const SUMBER_AGENDA = 'agenda';
    public const SUMBER_PENGAJUAN_LK1 = 'pengajuan_lk1';

    protected $fillable = [
        'jenis',
        'sumber_tipe',
        'sumber_id',
        'judul',
        'konten',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sumber_id' => 'integer',
            'konten' => 'array',
        ];
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function labelJenis(string $jenis): string
    {
        return match ($jenis) {
            self::JENIS_SK_MOT => 'SK MoT',
            self::JENIS_SK_SCREENER => 'SK Screener',
            self::JENIS_SURAT_MANDAT => 'Surat Mandat',
            self::JENIS_BERITA_ACARA => 'Berita Acara',
            default => ucfirst(str_replace('_', ' ', $jenis)),
        };
    }

    public static function deskripsiJenis(string $jenis): string
    {
        return match ($jenis) {
            self::JENIS_SK_MOT => 'Pengesahan Susunan Master of Training (MoT) & Lampiran Tim',
            self::JENIS_SK_SCREENER => 'Pengesahan Susunan Tim Screener & Lampiran Tim',
            self::JENIS_SURAT_MANDAT => 'Surat Mandat Training Kader (LK II, LK III, LKK, SC, LPP)',
            self::JENIS_BERITA_ACARA => 'Berita Acara Rapat Harian, Kegiatan, & Pelaksanaan LK I',
            default => 'Dokumen Resmi Organisasi',
        };
    }
}
