<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Berkas extends Model
{
    protected $table = 'berkas';

    protected $fillable = [
        'nama_asli',
        'disk',
        'path',
        'mime',
        'ukuran',
        'sha256',
        'diunggah_oleh',
    ];

    protected function casts(): array
    {
        return [
            'ukuran' => 'integer',
        ];
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function ukuranTerbaca(): string
    {
        if ($this->ukuran >= 1048576) {
            return number_format($this->ukuran / 1048576, 2, ',', '.').' MB';
        }
        if ($this->ukuran >= 1024) {
            return number_format($this->ukuran / 1024, 1, ',', '.').' KB';
        }

        return $this->ukuran.' B';
    }
}
