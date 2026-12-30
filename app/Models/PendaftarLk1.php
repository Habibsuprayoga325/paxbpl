<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PendaftarLk1 extends Model
{
    protected $table = 'pendaftar_lk1';

    protected $fillable = [
        'nomor',
        'pengajuan_id',
        'komisariat_id',
        'kader_id',
        'nama',
        'nim',
        'nik',
        'jenis_kelamin',
        'hp',
        'email',
        'alamat',
        'jurusan',
        'fakultas',
        'kampus',
        'semester',
        'angkatan',
        'status',
        'alasan_tolak',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'angkatan' => 'integer',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanLk1::class, 'pengajuan_id');
    }

    public function komisariat(): BelongsTo
    {
        return $this->belongsTo(Komisariat::class);
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }

    public function penilaian(): HasOne
    {
        return $this->hasOne(PenilaianLk1::class, 'pendaftar_id');
    }
}
