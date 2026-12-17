<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkLk1 extends Model
{
    protected $table = 'sk_lk1';

    protected $fillable = [
        'pengajuan_id',
        'jenis',
        'nomor',
        'pdf_berkas_id',
        'docx_berkas_id',
        'anggota',
    ];

    protected function casts(): array
    {
        return [
            'anggota' => 'array',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanLk1::class, 'pengajuan_id');
    }

    public function pdfBerkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'pdf_berkas_id');
    }

    public function docxBerkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'docx_berkas_id');
    }

    public function labelJenis(): string
    {
        return $this->jenis === 'mot' ? 'SK Master of Training (MoT)' : 'SK Screener';
    }
}
