<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratMasuk extends Model
{
    protected $table = 'surat_masuk';

    protected $fillable = [
        'dari',
        'kontak',
        'perihal',
        'isi',
        'berkas_id',
        'status',
        'catatan',
        'oleh_user_id',
        'ditindak_at',
    ];

    protected function casts(): array
    {
        return [
            'ditindak_at' => 'datetime',
        ];
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_user_id');
    }
}
