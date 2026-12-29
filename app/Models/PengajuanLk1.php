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
            self::STATUS_AJUAN => 'Menunggu verifikasi pengajuan awal (Admin Pembinaan Anggota)',
            self::STATUS_REVISI_AJUAN => 'Perbaikan pengajuan awal',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_ISI_PENDUKUNG_RAKOR1 => 'Isi dokumen Pendukung Rakor 1',
            self::STATUS_TINJAU_PENDUKUNG_RAKOR1 => 'Menunggu verifikasi Pendukung Rakor 1 (Admin Pembinaan Anggota)',
            self::STATUS_REVISI_PENDUKUNG_RAKOR1 => 'Revisi dokumen Pendukung Rakor 1',
            self::STATUS_ISI_RAKOR1 => 'Isi rencana Rakor 1',
            self::STATUS_TINJAU_RAKOR1 => 'Menunggu persetujuan rencana Rakor 1 (Admin Pembinaan Anggota)',
            self::STATUS_REVISI_RAKOR1 => 'Perbaikan / jadwal pengganti Rakor 1',
            self::STATUS_RAKOR1_DISETUJUI => 'Rakor 1 disetujui — laporkan Berita Acara Rakor 1',
            self::STATUS_TINJAU_HASIL_RAKOR1 => 'Menunggu verifikasi Berita Acara Rakor 1 (Admin Pembinaan Anggota)',
            self::STATUS_REVISI_HASIL_RAKOR1 => 'Perbaikan Berita Acara Rakor 1',
            self::STATUS_ISI_PENDUKUNG_RAKOR2 => 'Isi data Pendukung Rakor 2',
            self::STATUS_TINJAU_PENDUKUNG_RAKOR2 => 'Menunggu verifikasi data Pendukung Rakor 2 (Admin Pembinaan Anggota)',
            self::STATUS_REVISI_PENDUKUNG_RAKOR2 => 'Revisi data Pendukung Rakor 2',
            self::STATUS_ISI_RAKOR2 => 'Isi rencana Rakor 2',
            self::STATUS_TINJAU_RAKOR2 => 'Menunggu persetujuan rencana Rakor 2 (Admin Pembinaan Anggota)',
            self::STATUS_REVISI_RAKOR2 => 'Perbaikan / jadwal pengganti Rakor 2',
            self::STATUS_RAKOR2_DISETUJUI => 'Rakor 2 disetujui — laporkan Berita Acara Rakor 2',
            self::STATUS_TINJAU_HASIL_RAKOR2 => 'Menunggu verifikasi Berita Acara Rakor 2 (Admin Pembinaan Anggota)',
            self::STATUS_REVISI_HASIL_RAKOR2 => 'Perbaikan Berita Acara Rakor 2',
            self::STATUS_MENUNGGU_SK => 'Menunggu penerbitan SK MoT & Screener (Admin BPL)',
            self::STATUS_BERJALAN => 'Pelaksanaan LK I berlangsung',
            self::STATUS_TINJAU_LAPORAN => 'Menunggu verifikasi Berita Acara Pelaksanaan LK I (Admin Pembinaan Anggota)',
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
     * Daftar baku 47 Indikator Kesiapan Latihan Kader I (9 divisi) sesuai pedoman teknis komisariat.
     *
     * @return array<int, array{id: string, divisi: string, divisi_label: string, judul: string, opsional: bool}>
     */
    public static function definisiChecklistKesiapan(): array
    {
        $grup = [
            'pengurus_komisariat' => [
                'label' => 'Pengurus Komisariat',
                'items' => [
                    'Berita Acara Pengenalan HMI Kepada Calon Kader',
                    'Berita Acara Rahar Komisariat LK I',
                    'Susunan Panitia Penyelenggara (SC & OC)',
                    'Surat Pemberitahuan & Permohonan SK (SC dan OC)',
                    'Time Line Kegiatan',
                    'Undangan Rakor 1 (Komisariat, BPL, Cabang)',
                    'Proposal Latihan Kader 1',
                ],
            ],
            'acara' => [
                'label' => 'Acara',
                'items' => [
                    'Rundown Training',
                    'Susunan Pengisi Acara Pembukaan dan Penutupan Training',
                    'Rundown Pembukaan dan Penutupan Training',
                    'Susunan Pemateri',
                    'Komposisi PJ Forum (Perhari/Pemateri)',
                ],
            ],
            'kesekretariatan' => [
                'label' => 'Kesekretariatan',
                'items' => [
                    'Data Peserta Screening',
                    'Surat Undangan Pemateri',
                    'Surat Permohonan MoT',
                    'Surat Permohonan Screener',
                    'Surat Undangan Pembukaan oleh Pengurus Cabang',
                    'Surat Undangan Penutupan oleh Pengurus Cabang',
                    'Surat Peminjaman Tempat',
                    'Surat Peminjaman Barang (Opsional)',
                    'Surat Undangan Rakor 2 (Komisariat, BPL, Cabang)',
                    'Berita Acara Rakor 2',
                    'Surat Undangan Senior',
                    'Surat Izin Orang Tua (Opsional)',
                    'Surat Undangan LPP',
                    'Formulir CV Pemateri',
                    'Formulir Presensi Kehadiran Peserta di Forum',
                    'Formulir Registrasi Keberangkatan Peserta',
                    'Formulir Penilaian Screening Calon Peserta',
                    'List Nama-Nama Kelompok Mentor',
                    'Kartu Screening Calon Peserta',
                ],
            ],
            'konsumsi' => [
                'label' => 'Konsumsi',
                'items' => [
                    'Menu Makan Peserta/Panitia',
                    'Jadwal Masuk',
                ],
            ],
            'humas' => [
                'label' => 'Humas',
                'items' => [
                    'Susunan PIC Pemateri (Follow Up dan LO)',
                    'Kirim Surat Pemateri',
                    'Kirim Surat Undangan MoT (Masing-masing MoT)',
                    'Kirim Surat Izin Setempat kepada RT atau RW (Opsional)',
                ],
            ],
            'perlengkapan' => [
                'label' => 'Perlengkapan',
                'items' => [
                    'List Kebutuhan Barang Training',
                    'Akomodasi Peserta (Keberangkatan & Kepulangan)',
                ],
            ],
            'pdd' => [
                'label' => 'PDD',
                'items' => [
                    'Template Desain Live Report',
                    'Sertifikat Pemateri & MoT',
                    'Poster/Flyer Latihan Kader I',
                    'Desain Banner',
                    'List Nama PJ Dokumentasi Forum (Perhari/Pemateri)',
                    'Formulir Registrasi LK I',
                ],
            ],
            'umum' => [
                'label' => 'Umum',
                'items' => [
                    'Jadwal Tugas',
                ],
            ],
            'k3' => [
                'label' => 'Keamanan, Kebersihan dan Kesehatan',
                'items' => [
                    'Data Obat-obatan',
                ],
            ],
        ];

        $hasil = [];
        foreach ($grup as $kode => $cfg) {
            foreach ($cfg['items'] as $idx => $judul) {
                $hasil[] = [
                    'id' => $kode.'_'.($idx + 1),
                    'divisi' => $kode,
                    'divisi_label' => $cfg['label'],
                    'judul' => $judul,
                    'opsional' => str_contains(mb_strtolower($judul), '(opsional)'),
                ];
            }
        }

        return $hasil;
    }

    /**
     * Daftar divisi resmi pada papan Kanban Kesiapan LK I.
     *
     * @return array<string, string>
     */
    public static function daftarDivisiKesiapan(): array
    {
        return [
            'pengurus_komisariat' => 'Pengurus Komisariat',
            'acara' => 'Acara',
            'kesekretariatan' => 'Kesekretariatan',
            'konsumsi' => 'Konsumsi',
            'humas' => 'Humas',
            'perlengkapan' => 'Perlengkapan',
            'pdd' => 'PDD',
            'umum' => 'Umum',
            'k3' => 'Keamanan, Kebersihan dan Kesehatan',
        ];
    }

    /**
     * Gabungkan 47 indikator baku + status tersimpan + item tambahan kustom komisariat.
     *
     * @return array<int, array{id: string, divisi: string, divisi_label: string, judul: string, opsional: bool, status: string, catatan: string, kustom: bool, updated_at: string|null}>
     */
    public function checklistKesiapan(): array
    {
        $data = is_array($this->data) ? $this->data : [];
        $tersimpan = is_array($data['checklist_kesiapan'] ?? null) ? $data['checklist_kesiapan'] : [];
        $statusValid = ['belum', 'proses', 'selesai'];
        $divisiMap = self::daftarDivisiKesiapan();

        $hasil = [];
        foreach (self::definisiChecklistKesiapan() as $item) {
            $saved = is_array($tersimpan[$item['id']] ?? null) ? $tersimpan[$item['id']] : [];
            $status = (string) ($saved['status'] ?? 'belum');
            if (! in_array($status, $statusValid, true)) {
                $status = 'belum';
            }
            $hasil[] = [
                'id' => $item['id'],
                'divisi' => $item['divisi'],
                'divisi_label' => $item['divisi_label'],
                'judul' => $item['judul'],
                'opsional' => $item['opsional'],
                'status' => $status,
                'catatan' => trim((string) ($saved['catatan'] ?? '')),
                'kustom' => false,
                'updated_at' => $saved['updated_at'] ?? null,
            ];
        }

        $kustomList = is_array($data['checklist_kesiapan_kustom'] ?? null) ? $data['checklist_kesiapan_kustom'] : [];
        foreach ($kustomList as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = trim((string) ($row['id'] ?? ''));
            $judul = trim((string) ($row['judul'] ?? ''));
            if ($id === '' || $judul === '') {
                continue;
            }
            $div = array_key_exists((string) ($row['divisi'] ?? ''), $divisiMap) ? (string) $row['divisi'] : 'umum';
            $status = (string) ($row['status'] ?? 'belum');
            if (! in_array($status, $statusValid, true)) {
                $status = 'belum';
            }
            $hasil[] = [
                'id' => $id,
                'divisi' => $div,
                'divisi_label' => $divisiMap[$div],
                'judul' => $judul,
                'opsional' => false,
                'status' => $status,
                'catatan' => trim((string) ($row['catatan'] ?? '')),
                'kustom' => true,
                'updated_at' => $row['updated_at'] ?? null,
            ];
        }

        return $hasil;
    }

    /**
     * Ringkasan progres papan Kanban Kesiapan LK I.
     *
     * @return array{total: int, belum: int, proses: int, selesai: int, persen: int}
     */
    public function ringkasanKesiapan(): array
    {
        $items = $this->checklistKesiapan();
        $total = count($items);
        $selesai = 0;
        $proses = 0;
        foreach ($items as $it) {
            if ($it['status'] === 'selesai') {
                $selesai++;
            } elseif ($it['status'] === 'proses') {
                $proses++;
            }
        }
        $belum = max(0, $total - $selesai - $proses);

        return [
            'total' => $total,
            'belum' => $belum,
            'proses' => $proses,
            'selesai' => $selesai,
            'persen' => $total > 0 ? (int) round(($selesai / $total) * 100) : 0,
        ];
    }

    /**
     * Kanban Kesiapan LK I selalu tampil mulai dari Tahap 1 (Ajuan Awal / Draf) hingga Tahap 7 (Pelaksanaan).
     */
    public function tampilkanKanbanKesiapan(): bool
    {
        if (in_array($this->status, [self::STATUS_SELESAI, self::STATUS_DITOLAK], true)) {
            return false;
        }

        return $this->nomorTahap() >= 1 && $this->nomorTahap() <= 7;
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
