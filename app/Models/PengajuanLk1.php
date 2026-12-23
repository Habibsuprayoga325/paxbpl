<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanLk1 extends Model
{
    protected $table = 'pengajuan_lk1';

    public const STATUS_DRAF = 'draf';
    public const STATUS_AJUAN = 'ajuan';
    public const STATUS_REVISI_AJUAN = 'revisi_ajuan';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_ISI_PENDUKUNG_RAKOR1 = 'isi_pendukung_rakor1';
    public const STATUS_TINJAU_PENDUKUNG_RAKOR1 = 'tinjau_pendukung_rakor1';
    public const STATUS_REVISI_PENDUKUNG_RAKOR1 = 'revisi_pendukung_rakor1';
    public const STATUS_ISI_RAKOR1 = 'isi_rakor1';
    public const STATUS_TINJAU_RAKOR1 = 'tinjau_rakor1';
    public const STATUS_REVISI_RAKOR1 = 'revisi_rakor1';
    public const STATUS_RAKOR1_DISETUJUI = 'rakor1_disetujui';
    public const STATUS_TINJAU_HASIL_RAKOR1 = 'tinjau_hasil_rakor1';
    public const STATUS_REVISI_HASIL_RAKOR1 = 'revisi_hasil_rakor1';
    public const STATUS_ISI_PENDUKUNG_RAKOR2 = 'isi_pendukung_rakor2';
    public const STATUS_TINJAU_PENDUKUNG_RAKOR2 = 'tinjau_pendukung_rakor2';
    public const STATUS_REVISI_PENDUKUNG_RAKOR2 = 'revisi_pendukung_rakor2';
    public const STATUS_ISI_RAKOR2 = 'isi_rakor2';
    public const STATUS_TINJAU_RAKOR2 = 'tinjau_rakor2';
    public const STATUS_REVISI_RAKOR2 = 'revisi_rakor2';
    public const STATUS_RAKOR2_DISETUJUI = 'rakor2_disetujui';
    public const STATUS_TINJAU_HASIL_RAKOR2 = 'tinjau_hasil_rakor2';
    public const STATUS_REVISI_HASIL_RAKOR2 = 'revisi_hasil_rakor2';
    public const STATUS_MENUNGGU_SK = 'menunggu_sk';
    public const STATUS_BERJALAN = 'berjalan';
    public const STATUS_TINJAU_LAPORAN = 'tinjau_laporan';
    public const STATUS_REVISI_LAPORAN = 'revisi_laporan';
    public const STATUS_SELESAI = 'selesai';

    protected $fillable = [
        'komisariat_id',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
        'tempat',
        'data',
        'sk_kelulusan_berkas_id',
        'berita_acara_berkas_id',
        'penilaian_dikunci_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'data' => 'array',
            'penilaian_dikunci_at' => 'datetime',
        ];
    }

    public function komisariat(): BelongsTo
    {
        return $this->belongsTo(Komisariat::class);
    }

    public function dokumenTahap(): HasMany
    {
        return $this->hasMany(DokumenTahap::class, 'pengajuan_id')->orderBy('tahap')->orderBy('id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatTahap::class, 'pengajuan_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function sk(): HasMany
    {
        return $this->hasMany(SkLk1::class, 'pengajuan_id');
    }

    public function pendaftar(): HasMany
    {
        return $this->hasMany(PendaftarLk1::class, 'pengajuan_id')->orderBy('nama');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(PenilaianLk1::class, 'pengajuan_id');
    }

    public function skKelulusanBerkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'sk_kelulusan_berkas_id');
    }

    public function beritaAcaraBerkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berita_acara_berkas_id');
    }

    public function skMot(): ?SkLk1
    {
        return $this->sk->firstWhere('jenis', 'mot');
    }

    public function skScreener(): ?SkLk1
    {
        return $this->sk->firstWhere('jenis', 'screener');
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            self::STATUS_DRAF => 'Draf pengajuan — lengkapi 3 dokumen awal di Workspace',
            self::STATUS_AJUAN => 'Menunggu verifikasi pengajuan awal (Admin PA)',
            self::STATUS_REVISI_AJUAN => 'Perbaikan pengajuan awal',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_ISI_PENDUKUNG_RAKOR1 => 'Isi dokumen Pendukung Rakor 1',
            self::STATUS_TINJAU_PENDUKUNG_RAKOR1 => 'Menunggu verifikasi Pendukung Rakor 1 (Admin PA)',
            self::STATUS_REVISI_PENDUKUNG_RAKOR1 => 'Revisi dokumen Pendukung Rakor 1',
            self::STATUS_ISI_RAKOR1 => 'Isi rencana Rakor 1',
            self::STATUS_TINJAU_RAKOR1 => 'Menunggu persetujuan rencana Rakor 1 (Admin PA)',
            self::STATUS_REVISI_RAKOR1 => 'Perbaikan / jadwal pengganti Rakor 1',
            self::STATUS_RAKOR1_DISETUJUI => 'Rakor 1 disetujui — laporkan Berita Acara Rakor 1',
            self::STATUS_TINJAU_HASIL_RAKOR1 => 'Menunggu verifikasi Berita Acara Rakor 1 (Admin PA)',
            self::STATUS_REVISI_HASIL_RAKOR1 => 'Perbaikan Berita Acara Rakor 1',
            self::STATUS_ISI_PENDUKUNG_RAKOR2 => 'Isi data Pendukung Rakor 2',
            self::STATUS_TINJAU_PENDUKUNG_RAKOR2 => 'Menunggu verifikasi data Pendukung Rakor 2 (Admin PA)',
            self::STATUS_REVISI_PENDUKUNG_RAKOR2 => 'Revisi data Pendukung Rakor 2',
            self::STATUS_ISI_RAKOR2 => 'Isi rencana Rakor 2',
            self::STATUS_TINJAU_RAKOR2 => 'Menunggu persetujuan rencana Rakor 2 (Admin PA)',
            self::STATUS_REVISI_RAKOR2 => 'Perbaikan / jadwal pengganti Rakor 2',
            self::STATUS_RAKOR2_DISETUJUI => 'Rakor 2 disetujui — laporkan Berita Acara Rakor 2',
            self::STATUS_TINJAU_HASIL_RAKOR2 => 'Menunggu verifikasi Berita Acara Rakor 2 (Admin PA)',
            self::STATUS_REVISI_HASIL_RAKOR2 => 'Perbaikan Berita Acara Rakor 2',
            self::STATUS_MENUNGGU_SK => 'Menunggu penerbitan SK MoT & Screener (Admin BPL)',
            self::STATUS_BERJALAN => 'Pelaksanaan LK I berlangsung',
            self::STATUS_TINJAU_LAPORAN => 'Menunggu verifikasi Berita Acara Pelaksanaan LK I (Admin PA)',
            self::STATUS_REVISI_LAPORAN => 'Perbaikan Berita Acara Pelaksanaan LK I',
            self::STATUS_SELESAI => 'Selesai',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function nomorTahap(): int
    {
        return match ($this->status) {
            self::STATUS_DRAF, self::STATUS_AJUAN, self::STATUS_REVISI_AJUAN, self::STATUS_DITOLAK => 1,
            self::STATUS_ISI_PENDUKUNG_RAKOR1, self::STATUS_TINJAU_PENDUKUNG_RAKOR1, self::STATUS_REVISI_PENDUKUNG_RAKOR1 => 2,
            self::STATUS_ISI_RAKOR1, self::STATUS_TINJAU_RAKOR1, self::STATUS_REVISI_RAKOR1,
            self::STATUS_RAKOR1_DISETUJUI, self::STATUS_TINJAU_HASIL_RAKOR1, self::STATUS_REVISI_HASIL_RAKOR1 => 3,
            self::STATUS_ISI_PENDUKUNG_RAKOR2, self::STATUS_TINJAU_PENDUKUNG_RAKOR2, self::STATUS_REVISI_PENDUKUNG_RAKOR2 => 4,
            self::STATUS_ISI_RAKOR2, self::STATUS_TINJAU_RAKOR2, self::STATUS_REVISI_RAKOR2,
            self::STATUS_RAKOR2_DISETUJUI, self::STATUS_TINJAU_HASIL_RAKOR2, self::STATUS_REVISI_HASIL_RAKOR2 => 5,
            self::STATUS_MENUNGGU_SK => 6,
            self::STATUS_BERJALAN => 7,
            self::STATUS_TINJAU_LAPORAN, self::STATUS_REVISI_LAPORAN, self::STATUS_SELESAI => 8,
            default => 1,
        };
    }

    /**
     * Pendaftaran peserta LK I publik terbuka otomatis sejak Berita Acara Rakor 1 disetujui
     * hingga tanggal mulai LK I (termasuk hari mulai).
     */
    public function pendaftaranTerbuka(): bool
    {
        $statusBuka = [
            self::STATUS_ISI_PENDUKUNG_RAKOR2,
            self::STATUS_TINJAU_PENDUKUNG_RAKOR2,
            self::STATUS_REVISI_PENDUKUNG_RAKOR2,
            self::STATUS_ISI_RAKOR2,
            self::STATUS_TINJAU_RAKOR2,
            self::STATUS_REVISI_RAKOR2,
            self::STATUS_RAKOR2_DISETUJUI,
            self::STATUS_TINJAU_HASIL_RAKOR2,
            self::STATUS_REVISI_HASIL_RAKOR2,
            self::STATUS_MENUNGGU_SK,
            self::STATUS_BERJALAN,
        ];

        if (! in_array($this->status, $statusBuka, true) || ! $this->tanggal_mulai) {
            return false;
        }

        return now()->startOfDay()->lte($this->tanggal_mulai->endOfDay());
    }

    public static function statusMenungguAdminPa(): array
    {
        return [
            self::STATUS_AJUAN,
            self::STATUS_TINJAU_PENDUKUNG_RAKOR1,
            self::STATUS_TINJAU_RAKOR1,
            self::STATUS_TINJAU_HASIL_RAKOR1,
            self::STATUS_TINJAU_PENDUKUNG_RAKOR2,
            self::STATUS_TINJAU_RAKOR2,
            self::STATUS_TINJAU_HASIL_RAKOR2,
            self::STATUS_TINJAU_LAPORAN,
        ];
    }

    public function semuaSyaratPenyelesaianTerpenuhi(): bool
    {
        return $this->penilaian()->exists()
            && $this->penilaian_dikunci_at !== null
            && $this->sk_kelulusan_berkas_id !== null
            && $this->semuaPesertaLulusBersertifikat();
    }

    public function aksesMotAktif(): bool
    {
        return in_array($this->status, [
            self::STATUS_BERJALAN,
            self::STATUS_TINJAU_LAPORAN,
            self::STATUS_REVISI_LAPORAN,
        ], true);
    }

    public function peranInstrukturMot(int $kaderId): ?string
    {
        if (! $this->aksesMotAktif()) {
            return null;
        }

        $skMot = $this->skMot();
        if (! $skMot) {
            return null;
        }

        $anggota = $skMot->anggota ?? [];
        if ((int) ($anggota['koordinator_id'] ?? 0) === $kaderId) {
            return 'koordinator';
        }

        $anggotaIds = array_map('intval', (array) ($anggota['anggota_ids'] ?? []));
        if (in_array($kaderId, $anggotaIds, true)) {
            return 'anggota';
        }

        return null;
    }

    /**
     * Cek apakah kader berstatus lulus LK I ini semuanya sudah diperbarui dari sk_kelulusan -> sertifikat.
     */
    public function semuaPesertaLulusBersertifikat(): bool
    {
        $kaderIds = $this->penilaian()
            ->where('lulus', true)
            ->whereNotNull('kader_id')
            ->pluck('kader_id')
            ->all();

        if ($kaderIds === []) {
            return $this->penilaian_dikunci_at !== null;
        }

        $sudahSertifikat = Sertifikat::whereIn('kader_id', $kaderIds)
            ->where('jenjang', 'LK I')
            ->where('status', 'sertifikat')
            ->whereNotNull('berkas_id')
            ->distinct('kader_id')
            ->count('kader_id');

        return $sudahSertifikat >= count($kaderIds);
    }
}
