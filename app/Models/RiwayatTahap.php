<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatTahap extends Model
{
    protected $table = 'riwayat_tahap';

    public $timestamps = false;

    protected $fillable = [
        'pengajuan_id',
        'aksi',
        'keterangan',
        'oleh_user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanLk1::class, 'pengajuan_id');
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_user_id');
    }
}
