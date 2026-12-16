<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Materi extends Model
{
    protected $table = 'materi';

    public const KATEGORI_FOLLOW_UP = 'follow_up';
    public const KATEGORI_UPGRADING = 'upgrading';

    protected $fillable = [
        'kategori',
        'nama',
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

    public function instruktur(): BelongsToMany
    {
        return $this->belongsToMany(Kader::class, 'kader_spesialisasi', 'materi_id', 'kader_id');
    }
}
