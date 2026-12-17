<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agenda extends Model
{
    protected $table = 'agenda';

    public const JENIS_FOLLOW_UP = 'follow_up';
    public const JENIS_UPGRADING = 'upgrading';
    public const JENIS_DISKUSI = 'diskusi';
    public const JENIS_KAJIAN = 'kajian';
    public const JENIS_RAPAT_HARIAN = 'rapat_harian';
    public const JENIS_LK1 = 'lk1';
    public const JENIS_LK2 = 'lk2';
    public const JENIS_LAINNYA = 'lainnya';

    public const STATUS_MENUNGGU_BPL = 'menunggu_bpl';
    public const STATUS_REVISI = 'revisi';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_TERBIT = 'terbit';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'jenis',
        'sub',
        'judul',
        'deskripsi',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'tempat',
        'minta_konfirmasi',
        'status',
        'catatan_tinjau',
        'pembuat_id',
        'pembuat_role',
        'pemateri_kader_id',
        'pemateri_lain',
        'sasaran',
        'lampiran_berkas_id',
        'berita_acara_berkas_id',
        'pengajuan_lk1_id',
        'absensi',
        'notulensi',
        'absensi_disahkan_at',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'minta_konfirmasi' => 'boolean',
            'pemateri_lain' => 'array',
            'sasaran' => 'array',
            'absensi' => 'array',
            'notulensi' => 'array',
            'absensi_disahkan_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembuat_id');
    }

    public function pemateriKader(): BelongsTo
    {
        return $this->belongsTo(Kader::class, 'pemateri_kader_id');
    }

    public function lampiran(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'lampiran_berkas_id');
    }

    public function beritaAcara(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berita_acara_berkas_id');
    }

    public function pengajuanLk1(): BelongsTo
    {
        return $this->belongsTo(PengajuanLk1::class, 'pengajuan_lk1_id');
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(AgendaPenerima::class, 'agenda_id');
    }

    public function adalahFollowUpAtauUpgrading(): bool
    {
        return in_array($this->jenis, [self::JENIS_FOLLOW_UP, self::JENIS_UPGRADING], true);
    }

    public function labelJenis(): string
    {
        return match ($this->jenis) {
            self::JENIS_FOLLOW_UP => 'Follow Up',
            self::JENIS_UPGRADING => 'Upgrading',
            self::JENIS_DISKUSI => 'Diskusi',
            self::JENIS_KAJIAN => 'Kajian',
            self::JENIS_RAPAT_HARIAN => 'Rapat Harian',
            self::JENIS_LK1 => 'Latihan Kader I',
            self::JENIS_LK2 => 'Latihan Kader II',
            default => 'Lainnya',
        };
    }

    public function namaPemateri(): string
    {
        if ($this->pemateriKader) {
            return $this->pemateriKader->nama.' (Instruktur BPL)';
        }
        if (is_array($this->pemateri_lain) && ! empty($this->pemateri_lain['nama'])) {
            $asal = ! empty($this->pemateri_lain['asal']) ? ' — '.$this->pemateri_lain['asal'] : '';

            return $this->pemateri_lain['nama'].$asal;
        }

        return '-';
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU_BPL => 'Menunggu persetujuan BPL',
            self::STATUS_REVISI => 'Perlu perbaikan',
            self::STATUS_DITOLAK => 'Ditolak BPL',
            self::STATUS_TERBIT => 'Terjadwal',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }
}
