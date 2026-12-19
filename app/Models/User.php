<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN_PA = 'admin_pa';
    public const ROLE_ADMIN_BPL = 'admin_bpl';
    public const ROLE_KOMISARIAT = 'komisariat';
    public const ROLE_KADER = 'kader';
    public const ROLE_INSTRUKTUR = 'instruktur'; // peran aktif ganda milik akun KADER lulus SC

    protected $fillable = [
        'username',
        'email',
        'no_hp',
        'password',
        'sandi_terenkripsi',
        'role',
        'nama',
        'aktif',
        'wajib_ganti_sandi',
        'session_version',
        'kader_id',
        'komisariat_id',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'sandi_terenkripsi',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'wajib_ganti_sandi' => 'boolean',
            'session_version' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Mutator anti double-hashing: menyimpan hash bcrypt untuk autentikasi sekaligus
     * salinan terenkripsi AES-256 (terikat APP_KEY) agar hanya Super Admin yang dapat melihatnya di menu Akun.
     */
    public function setPasswordAttribute(?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $info = password_get_info($value);
        if (($info['algo'] ?? 0) !== 0 && $info['algo'] !== null) {
            $this->attributes['password'] = $value;
        } else {
            $this->attributes['password'] = Hash::make($value);
            $this->attributes['sandi_terenkripsi'] = Crypt::encryptString($value);
        }
    }

    /**
     * Dekripsi kata sandi aktif khusus tampilan menu Akun Super Admin.
     */
    public function lihatSandi(): ?string
    {
        if (! $this->sandi_terenkripsi) {
            return null;
        }

        try {
            return Crypt::decryptString($this->sandi_terenkripsi);
        } catch (\Throwable) {
            return null;
        }
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }

    public function komisariat(): BelongsTo
    {
        return $this->belongsTo(Komisariat::class);
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LogAktivitas::class);
    }

    public function bisaInstruktur(): bool
    {
        return $this->role === self::ROLE_KADER
            && $this->kader !== null
            && $this->kader->is_instruktur
            && $this->kader->instruktur_aktif;
    }

    public function komisariatEfektifId(): ?int
    {
        return $this->komisariat_id ?? $this->kader?->komisariat_id;
    }

    /**
     * Naikkan session_version agar seluruh sesi lama akun ini otomatis terputus.
     */
    public function putuskanSemuaSesi(): void
    {
        $this->increment('session_version');
    }

    public function nomorWhatsapp(): ?string
    {
        $raw = trim((string) ($this->no_hp ?? ''));
        if ($raw === '' && $this->kader_id) {
            $kader = $this->relationLoaded('kader') ? $this->kader : $this->kader()->first();
            $raw = trim((string) ($kader?->hp ?? ''));
        }

        return self::normalisasiNomor($raw);
    }

    /**
     * Normalisasi nomor telepon Indonesia ke format internasional WhatsApp (628xxxxxxxxxx).
     */
    public static function normalisasiNomor(?string $raw): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $raw);
        if ($digits === null || strlen($digits) < 9) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }
        if (strlen($digits) < 10 || strlen($digits) > 16) {
            return null;
        }

        return $digits;
    }

    public static function labelPeran(string $peran): string
    {
        return config("pabpl.label_peran.{$peran}", ucfirst($peran));
    }
}
