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
        'berkas_balasan_id',
        'status',
        'catatan',
        'oleh_user_id',
        'ditindak_at',
        'balasan_dikirim_at',
        'balasan_saluran',
        'balasan_status',
        'balasan_detail',
    ];

    protected function casts(): array
    {
        return [
            'ditindak_at' => 'datetime',
            'balasan_dikirim_at' => 'datetime',
        ];
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }

    public function berkasBalasan(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_balasan_id');
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_user_id');
    }

    /**
     * Ekstrak alamat email dan/atau nomor WhatsApp dari kolom kontak (atau input tujuan kustom).
     *
     * @return array{email: ?string, wa: ?string}
     */
    public static function ekstrakTujuan(?string $raw): array
    {
        $teks = trim((string) $raw);
        if ($teks === '') {
            return ['email' => null, 'wa' => null];
        }

        $email = null;
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $teks, $m) === 1) {
            $kandidat = mb_strtolower(trim($m[0]));
            if (filter_var($kandidat, FILTER_VALIDATE_EMAIL)) {
                $email = $kandidat;
            }
            $teks = str_replace($m[0], ' ', $teks);
        }

        $wa = null;
        if (preg_match('/(?:\+?62|0)\s*8[\d\s\-().]{7,16}/', $teks, $mw) === 1) {
            $wa = User::normalisasiNomor($mw[0]);
        } else {
            $wa = User::normalisasiNomor($teks);
        }

        return ['email' => $email, 'wa' => $wa];
    }

    /**
     * @return array{email: ?string, wa: ?string}
     */
    public function ekstrakKontak(): array
    {
        return self::ekstrakTujuan($this->kontak);
    }
}
