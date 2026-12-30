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

    // Jenis tambahan terintegrasi alur LK I & Penilaian MoT (menggantikan unggah PDF manual)
    public const JENIS_LK1_PROPOSAL = 'lk1_proposal';

    public const JENIS_LK1_PANITIA = 'lk1_panitia';

    public const JENIS_LK1_KONSEP = 'lk1_konsep';

    public const JENIS_LK1_LAPORAN = 'lk1_laporan';

    public const JENIS_SK_KELULUSAN = 'sk_kelulusan';

    public const JENIS_PERMOHONAN_SK_SC_OC = 'permohonan_sk_sc_oc';

    /** 4 jenis utama sistem yang sejak awal terhubung langsung ke LK I, Mandat, & Agenda */
    public const SEMUA_JENIS = [
        self::JENIS_SK_MOT,
        self::JENIS_SK_SCREENER,
        self::JENIS_SURAT_MANDAT,
        self::JENIS_BERITA_ACARA,
        self::JENIS_SK_KELULUSAN,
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

    /** Gabungan seluruh jenis bawaan (10 Ruang Tulis + 2 SK khusus LK I + template dokumen tahapan LK I & SK Kelulusan) */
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
        self::JENIS_SK_KELULUSAN,
        self::JENIS_LK1_PROPOSAL,
        self::JENIS_LK1_PANITIA,
        self::JENIS_LK1_KONSEP,
        self::JENIS_LK1_LAPORAN,
        self::JENIS_PERMOHONAN_SK_SC_OC,
    ];

    /** Pemetaan slot dokumen tahapan LK I (8 tahap) -> [kode unik, tahap, jenis template Workspace, label] */
    public const SLOT_DOKUMEN_LK1 = [
        // Tahap 1: Ajuan Awal
        'surat_pengajuan' => ['kode' => 1, 'tahap' => 1, 'jenis' => self::JENIS_PEMBERITAHUAN, 'label' => 'Surat Pemberitahuan Cabang'],
        'ba_pengenalan_hmi' => ['kode' => 11, 'tahap' => 1, 'jenis' => self::JENIS_BERITA_ACARA, 'label' => 'Berita Acara Pengenalan HMI'],
        'ba_rapat_harian_lk1' => ['kode' => 12, 'tahap' => 1, 'jenis' => self::JENIS_BERITA_ACARA, 'label' => 'Berita Acara Rapat Harian LK I'],
        // Tahap 2: Pendukung Rakor 1
        'proposal_lk1' => ['kode' => 2, 'tahap' => 2, 'jenis' => self::JENIS_LK1_PROPOSAL, 'label' => 'Proposal Kegiatan LK I'],
        'susunan_panitia' => ['kode' => 3, 'tahap' => 2, 'jenis' => self::JENIS_LK1_PANITIA, 'label' => 'Susunan Panitia LK I'],
        'pengajuan_delegasi' => ['kode' => 13, 'tahap' => 2, 'jenis' => self::JENIS_PERMOHONAN, 'label' => 'Pengajuan Delegasi'],
        'permohonan_sk_sc_oc' => ['kode' => 14, 'tahap' => 2, 'jenis' => self::JENIS_PERMOHONAN_SK_SC_OC, 'label' => 'Permohonan SK SC/OC'],
        // Tahap 3: Rakor 1
        'hasil_rakor1' => ['kode' => 4, 'tahap' => 3, 'jenis' => self::JENIS_BERITA_ACARA, 'label' => 'Berita Acara Rakor 1'],
        // Tahap 4: Pendukung Rakor 2
        'surat_pemberitahuan_pa' => ['kode' => 5, 'tahap' => 4, 'jenis' => self::JENIS_PEMBERITAHUAN, 'label' => 'Surat Pemberitahuan ke Bidang Pembinaan Anggota'],
        'konsep_lk1' => ['kode' => 6, 'tahap' => 4, 'jenis' => self::JENIS_LK1_KONSEP, 'label' => 'Konsep Pelaksanaan LK I'],
        'surat_permohonan_mot' => ['kode' => 7, 'tahap' => 4, 'jenis' => self::JENIS_PERMOHONAN, 'label' => 'Surat Permohonan MoT'],
        'surat_permohonan_screener' => ['kode' => 8, 'tahap' => 4, 'jenis' => self::JENIS_PERMOHONAN, 'label' => 'Surat Permohonan Screener'],
        // Tahap 5: Rakor 2
        'hasil_rakor2' => ['kode' => 9, 'tahap' => 5, 'jenis' => self::JENIS_BERITA_ACARA, 'label' => 'Berita Acara Rakor 2'],
        // Tahap 8: Berita Acara Pelaksanaan LK I (Laporan Akhir)
        'laporan_pelaksanaan' => ['kode' => 10, 'tahap' => 8, 'jenis' => self::JENIS_BERITA_ACARA, 'label' => 'Berita Acara Pelaksanaan LK I'],
    ];

    // 3 Unit administrasi (BPL, Bidang Pembinaan Anggota, Komisariat)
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

    public const SUMBER_DOKUMEN_LK1 = 'dokumen_lk1';

    public const SUMBER_BALASAN_DELEGASI = 'balasan_delegasi';

    public const SUMBER_SK_KELULUSAN = 'sk_kelulusan';

    public const SUMBER_AGENDA_LAMPIRAN = 'agenda_lampiran';

    public const SUMBER_SURAT_MASUK = 'surat_masuk';

    public static function encodeSlotLk1(int $pengajuanId, string $slot): int
    {
        $kode = self::SLOT_DOKUMEN_LK1[$slot]['kode'] ?? 0;
        if ($pengajuanId <= 0 || $kode <= 0) {
            return 0;
        }

        return ($pengajuanId * 100) + $kode;
    }

    /**
     * @return array{pengajuan_id: int, slot: string, tahap: int, jenis: string, label: string}|null
     */
    public static function decodeSlotLk1(int $sumberId): ?array
    {
        if ($sumberId < 100) {
            return null;
        }
        $pengajuanId = intdiv($sumberId, 100);
        $kode = $sumberId % 100;
        foreach (self::SLOT_DOKUMEN_LK1 as $slot => $meta) {
            if ($meta['kode'] === $kode) {
                return array_merge(['pengajuan_id' => $pengajuanId, 'slot' => $slot], $meta);
            }
        }

        return null;
    }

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
            self::UNIT_PA => 'Bidang Pembinaan Anggota',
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
            self::JENIS_SK_KELULUSAN => 'SK Kelulusan LK I',
            self::JENIS_LK1_PROPOSAL => 'Proposal LK I',
            self::JENIS_LK1_PANITIA => 'SK / Susunan Panitia LK I',
            self::JENIS_LK1_KONSEP => 'Konsep LK I',
            self::JENIS_LK1_LAPORAN => 'Laporan Pelaksanaan LK I',
            self::JENIS_PERMOHONAN_SK_SC_OC => 'Permohonan SK SC/OC',
            default => ucwords(str_replace(['_', '-'], ' ', $jenis)),
        };
    }

    public static function kodeJenis(string $jenis): string
    {
        return match ($jenis) {
            self::JENIS_UNDANGAN => 'UND',
            self::JENIS_PERMOHONAN, self::JENIS_PERMOHONAN_SK_SC_OC => 'PMH',
            self::JENIS_PEMBERITAHUAN => 'PBR',
            self::JENIS_KETERANGAN => 'KET',
            self::JENIS_TUGAS => 'ST',
            self::JENIS_SURAT_MANDAT => 'SM',
            self::JENIS_PENGUMUMAN => 'PENG',
            self::JENIS_BERITA_ACARA => 'BA',
            self::JENIS_SURAT_KEPUTUSAN, self::JENIS_SK_MOT, self::JENIS_SK_SCREENER, self::JENIS_SK_KELULUSAN => 'SK',
            self::JENIS_LK1_PROPOSAL => 'PROP',
            self::JENIS_LK1_PANITIA => 'PAN',
            self::JENIS_LK1_KONSEP => 'KNS',
            self::JENIS_LK1_LAPORAN => 'LPJ',
            self::JENIS_KOSONG => 'UM',
            default => strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $jenis) ?: 'UM', 0, 4)),
        };
    }

    public static function deskripsiJenis(string $jenis): string
    {
        return match ($jenis) {
            self::JENIS_UNDANGAN => 'Rapat, acara, dan kegiatan resmi',
            self::JENIS_PERMOHONAN => 'Izin, bantuan, peminjaman, atau delegasi',
            self::JENIS_PERMOHONAN_SK_SC_OC => 'Permohonan penerbitan SK Steering Committee (SC) & Organizing Committee (OC) LK I beserta lampiran susunan panitia',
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
            self::JENIS_SK_KELULUSAN => 'Penetapan kelulusan peserta Latihan Kader I (LK I) oleh Koordinator MoT',
            self::JENIS_LK1_PROPOSAL => 'Dokumen proposal pelaksanaan Latihan Kader I (LK I) Komisariat',
            self::JENIS_LK1_PANITIA => 'SK pengesahan dan susunan panitia pelaksana LK I Komisariat',
            self::JENIS_LK1_KONSEP => 'Konsep, tujuan, kurikulum, dan jadwal kegiatan LK I Komisariat',
            self::JENIS_LK1_LAPORAN => 'Laporan pertanggungjawaban dan evaluasi pelaksanaan LK I Komisariat',
            default => 'Dokumen Resmi Organisasi',
        };
    }
}
