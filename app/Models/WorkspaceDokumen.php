<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceDokumen extends Model
{
    protected $table = 'workspace_dokumen';

    // 4 Jenis resmi terintegrasi modul sistem
    public const JENIS_SK_MOT = 'sk_mot';

    public const JENIS_SK_SCREENER = 'sk_screener';

    public const JENIS_SURAT_MANDAT = 'surat_mandat';

    public const JENIS_BERITA_ACARA = 'berita_acara';

    // 8 Jenis tambahan Ruang Tulis (genap 10 jenis standar + 2 SK khusus LK I = 12 bawaan)
    public const JENIS_UNDANGAN = 'undangan';

    public const JENIS_PERMOHONAN = 'permohonan';

    public const JENIS_PEMBERITAHUAN = 'pemberitahuan';

    public const JENIS_KETERANGAN = 'keterangan';

    public const JENIS_TUGAS = 'tugas';

    public const JENIS_PENGUMUMAN = 'pengumuman';

    public const JENIS_SURAT_KEPUTUSAN = 'surat_keputusan';

    public const JENIS_KOSONG = 'kosong';

    /** 4 jenis utama sistem yang sejak awal terhubung langsung ke LK I, Mandat, & Agenda */
    public const SEMUA_JENIS = [
        self::JENIS_SK_MOT,
        self::JENIS_SK_SCREENER,
        self::JENIS_SURAT_MANDAT,
        self::JENIS_BERITA_ACARA,
    ];

    /** 10 jenis standar Ruang Tulis untuk modal Surat Baru & manajemen Jenis Surat */
    public const JENIS_RUANG_TULIS = [
        self::JENIS_UNDANGAN,
        self::JENIS_PERMOHONAN,
        self::JENIS_PEMBERITAHUAN,
        self::JENIS_KETERANGAN,
        self::JENIS_TUGAS,
        self::JENIS_SURAT_MANDAT,
        self::JENIS_PENGUMUMAN,
        self::JENIS_BERITA_ACARA,
        self::JENIS_SURAT_KEPUTUSAN,
        self::JENIS_KOSONG,
    ];

    /** Gabungan seluruh jenis bawaan (10 Ruang Tulis + 2 SK khusus LK I) */
    public const SEMUA_JENIS_BAWAAN = [
        self::JENIS_UNDANGAN,
        self::JENIS_PERMOHONAN,
        self::JENIS_PEMBERITAHUAN,
        self::JENIS_KETERANGAN,
        self::JENIS_TUGAS,
        self::JENIS_SURAT_MANDAT,
        self::JENIS_PENGUMUMAN,
        self::JENIS_BERITA_ACARA,
        self::JENIS_SURAT_KEPUTUSAN,
        self::JENIS_KOSONG,
        self::JENIS_SK_MOT,
        self::JENIS_SK_SCREENER,
    ];

    // 3 Unit administrasi (BPL, Bidang PA, Komisariat)
    public const UNIT_BPL = 'bpl';

    public const UNIT_PA = 'pa';

    public const UNIT_KOMISARIAT = 'komisariat';

    public const SEMUA_UNIT = [
        self::UNIT_BPL,
        self::UNIT_PA,
        self::UNIT_KOMISARIAT,
    ];

    // Tipe sumber dokumen
    public const SUMBER_TEMPLATE = 'template';

    public const SUMBER_MANDIRI = 'mandiri';

    public const SUMBER_SK_LK1 = 'sk_lk1';

    public const SUMBER_SURAT_MANDAT = 'surat_mandat';

    public const SUMBER_AGENDA = 'agenda';

    public const SUMBER_PENGAJUAN_LK1 = 'pengajuan_lk1';

    // Status surat di Buku Agenda
    public const STATUS_DRAF = 'draf';

    public const STATUS_BERNOMOR = 'bernomor';

    protected $fillable = [
        'jenis',
        'unit',
        'sumber_tipe',
        'sumber_id',
        'judul',
        'nomor_surat',
        'tanggal_surat',
        'penanda_tangan',
        'status_surat',
        'konten',
        'updated_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sumber_id' => 'integer',
            'tanggal_surat' => 'date',
            'konten' => 'array',
        ];
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function labelUnit(string $unit): string
    {
        return match ($unit) {
            self::UNIT_PA => 'Bidang PA',
            self::UNIT_KOMISARIAT => 'Komisariat',
            default => 'BPL',
        };
    }

    public static function normalisasiUnit(?string $unit): string
    {
        return in_array($unit, self::SEMUA_UNIT, true) ? (string) $unit : self::UNIT_BPL;
    }

    public static function labelJenis(string $jenis): string
    {
        return match ($jenis) {
            self::JENIS_UNDANGAN => 'Surat Undangan',
            self::JENIS_PERMOHONAN => 'Surat Permohonan',
            self::JENIS_PEMBERITAHUAN => 'Surat Pemberitahuan',
            self::JENIS_KETERANGAN => 'Surat Keterangan',
            self::JENIS_TUGAS => 'Surat Tugas',
            self::JENIS_SURAT_MANDAT => 'Surat Mandat',
            self::JENIS_PENGUMUMAN => 'Pengumuman',
            self::JENIS_BERITA_ACARA => 'Berita Acara',
            self::JENIS_SURAT_KEPUTUSAN => 'Surat Keputusan',
            self::JENIS_KOSONG => 'Surat Kosong',
            self::JENIS_SK_MOT => 'SK MoT',
            self::JENIS_SK_SCREENER => 'SK Screener',
            default => ucwords(str_replace(['_', '-'], ' ', $jenis)),
        };
    }

    public static function kodeJenis(string $jenis): string
    {
        return match ($jenis) {
            self::JENIS_UNDANGAN => 'UND',
            self::JENIS_PERMOHONAN => 'PMH',
            self::JENIS_PEMBERITAHUAN => 'PBR',
            self::JENIS_KETERANGAN => 'KET',
            self::JENIS_TUGAS => 'ST',
            self::JENIS_SURAT_MANDAT => 'SM',
            self::JENIS_PENGUMUMAN => 'PENG',
            self::JENIS_BERITA_ACARA => 'BA',
            self::JENIS_SURAT_KEPUTUSAN, self::JENIS_SK_MOT, self::JENIS_SK_SCREENER => 'SK',
            self::JENIS_KOSONG => 'UM',
            default => strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $jenis) ?: 'UM', 0, 4)),
        };
    }

    public static function deskripsiJenis(string $jenis): string
    {
        return match ($jenis) {
            self::JENIS_UNDANGAN => 'Rapat, acara, dan kegiatan resmi',
            self::JENIS_PERMOHONAN => 'Izin, bantuan, peminjaman, atau delegasi',
            self::JENIS_PEMBERITAHUAN => 'Informasi resmi ke pihak internal/eksternal',
            self::JENIS_KETERANGAN => 'Keterangan kader aktif, kepengurusan, dll.',
            self::JENIS_TUGAS => 'Penugasan pengurus atau instruktur',
            self::JENIS_SURAT_MANDAT => 'Pemberian mandat / Surat Mandat Training (LK II, LK III, SC)',
            self::JENIS_PENGUMUMAN => 'Informasi resmi untuk umum / kader',
            self::JENIS_BERITA_ACARA => 'Catatan resmi rapat, kegiatan, & pelaksanaan LK I',
            self::JENIS_SURAT_KEPUTUSAN => 'Surat Keputusan (SK) resmi dengan konsideran',
            self::JENIS_KOSONG => 'Mulai menulis surat dari halaman kosong',
            self::JENIS_SK_MOT => 'Pengesahan Susunan Master of Training (MoT) & Lampiran Tim',
            self::JENIS_SK_SCREENER => 'Pengesahan Susunan Tim Screener & Lampiran Tim',
            default => 'Dokumen Resmi Organisasi',
        };
    }
}
