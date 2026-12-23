<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kader extends Model
{
    protected $table = 'kader';

    protected $fillable = [
        'nama',
        'nim',
        'nik',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'hp',
        'email',
        'kampus',
        'fakultas',
        'jurusan',
        'angkatan',
        'status',
        'foto_berkas_id',
        'komisariat_id',
        'is_instruktur',
        'instruktur_aktif',
        'instruktur_keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'angkatan' => 'integer',
            'is_instruktur' => 'boolean',
            'instruktur_aktif' => 'boolean',
        ];
    }

    public function komisariat(): BelongsTo
    {
        return $this->belongsTo(Komisariat::class, 'komisariat_id');
    }

    public function foto(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'foto_berkas_id');
    }

    public function akun(): HasOne
    {
        return $this->hasOne(User::class, 'kader_id');
    }

    public function sertifikat(): HasMany
    {
        return $this->hasMany(Sertifikat::class, 'kader_id');
    }

    public function spesialisasi(): BelongsToMany
    {
        return $this->belongsToMany(Materi::class, 'kader_spesialisasi', 'kader_id', 'materi_id')
            ->orderBy('kategori')
            ->orderBy('urutan');
    }

    public function riwayatPengelolaan(): HasMany
    {
        return $this->hasMany(RiwayatPengelolaan::class, 'kader_id')->orderByDesc('tanggal_mulai');
    }

    public function suratMandat(): HasMany
    {
        return $this->hasMany(SuratMandat::class, 'kader_id')->orderByDesc('created_at');
    }

    public function penilaianLk1(): HasMany
    {
        return $this->hasMany(PenilaianLk1::class, 'kader_id')->orderByDesc('dikunci_at');
    }

    public function agendaPenerima(): HasMany
    {
        return $this->hasMany(AgendaPenerima::class, 'kader_id');
    }

    public function sertifikatTerurut()
    {
        $urutan = array_flip(config('pabpl.urutan_jenjang'));

        return $this->sertifikat->sortBy(function (Sertifikat $s) use ($urutan) {
            return [
                $urutan[$s->jenjang] ?? 99,
                $s->tahun,
                $s->id,
            ];
        })->values();
    }

    public function jenjangUnik(): array
    {
        $urutan = array_flip(config('pabpl.urutan_jenjang'));

        return $this->sertifikat
            ->pluck('jenjang')
            ->unique()
            ->sortBy(fn (string $j) => $urutan[$j] ?? 99)
            ->values()
            ->all();
    }

    public function sertifikatSc(): ?Sertifikat
    {
        return $this->sertifikat->firstWhere('jenjang', 'SC');
    }

    public function inisial(): string
    {
        $bagian = preg_split('/\s+/', trim($this->nama)) ?: [];
        $huruf = array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($bagian, 0, 2));

        return implode('', $huruf) ?: 'K';
    }
}
