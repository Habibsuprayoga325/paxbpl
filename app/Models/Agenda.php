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
    public const JENIS_RAPAT_KOORDINASI = 'rapat_koordinasi';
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
            self::JENIS_RAPAT_KOORDINASI => 'Rapat Koordinasi',
            self::JENIS_LK1 => 'Latihan Kader I',
            self::JENIS_LK2 => 'Latihan Kader II',
            default => 'Lainnya',
        };
    }

    public function namaPemateri(): string
    {
        if ($this->pemateriKader) {
            return $this->pemateriKader->nama.' (Instruktur)';
        }
        if (is_array($this->pemateri_lain) && ! empty($this->pemateri_lain['nama'])) {
            $asal = ! empty($this->pemateri_lain['asal']) ? ' — '.$this->pemateri_lain['asal'] : '';

            return $this->pemateri_lain['nama'].$asal;
        }

        return '-';
    }

    /**
     * Nama penyelenggara / pembuat agenda yang ditampilkan pada daftar, kalender, beranda, publik, dan notifikasi.
     */
    public function namaPenyelenggara(): string
    {
        if ($this->jenis === self::JENIS_LK1 && $this->pengajuanLk1?->komisariat?->nama) {
            return (string) $this->pengajuanLk1->komisariat->nama;
        }

        if ($this->pembuat_role === User::ROLE_KOMISARIAT) {
            $komNama = $this->pembuat?->komisariat?->nama;
            if (! empty($komNama)) {
                return (string) $komNama;
            }

            return (string) ($this->pembuat?->nama ?: 'Komisariat');
        }

        if ($this->pembuat_role === User::ROLE_ADMIN_PA) {
            return 'Bidang Pembinaan Anggota';
        }

        if ($this->pembuat_role === User::ROLE_ADMIN_BPL) {
            return 'Badan Pengelola Latihan (BPL)';
        }

        if ($this->pembuat_role === User::ROLE_INSTRUKTUR) {
            $nama = trim((string) ($this->pembuat?->nama ?? ''));

            return $nama !== '' ? "{$nama} (Instruktur)" : 'Instruktur BPL';
        }

        $nama = trim((string) ($this->pembuat?->nama ?? ''));
        if ($nama !== '') {
            return $nama;
        }

        return $this->pembuat_role ? User::labelPeran($this->pembuat_role) : '-';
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

    /**
     * Hitung ringkasan kehadiran sasaran secara akurat (mengecualikan pemateri sendiri).
     * Saat agenda selesai atau absensi sudah disahkan, seluruh sasaran yang tidak hadir
     * (termasuk yang tidak konfirmasi / tanpa kabar) terhitung sebagai Tidak Hadir
     * agar Hadir + Tidak Hadir === Sasaran.
     *
     * @return array{sasaran: int, hadir: int, tidak_hadir: int, tanpa_kabar: int, belum: int, final: bool}
     */
    public function ringkasanKehadiran(): array
    {
        $peserta = $this->penerima->filter(function (AgendaPenerima $p) {
            if ($this->pemateri_kader_id && (int) $p->kader_id === (int) $this->pemateri_kader_id) {
                return false;
            }

            return true;
        });

        $sasaran = $peserta->count();
        $final = $this->absensi_disahkan_at !== null || $this->status === self::STATUS_SELESAI;

        if ($final) {
            $hadir = $peserta->filter(function (AgendaPenerima $p) {
                if ($this->absensi_disahkan_at !== null || $p->status_verifikasi !== null) {
                    return $p->status_verifikasi === 'hadir';
                }

                return $p->konfirmasi === 'hadir';
            })->count();

            $tanpaKabar = $peserta->where('status_verifikasi', 'tanpa_kabar')->count();
            $tidakHadir = max(0, $sasaran - $hadir);

            return [
                'sasaran' => $sasaran,
                'hadir' => $hadir,
                'tidak_hadir' => $tidakHadir,
                'tanpa_kabar' => $tanpaKabar,
                'belum' => 0,
                'final' => true,
            ];
        }

        $hadir = $peserta->where('konfirmasi', 'hadir')->count();
        $tidakHadir = $peserta->where('konfirmasi', 'tidak_hadir')->count();
        $belum = max(0, $sasaran - $hadir - $tidakHadir);

        return [
            'sasaran' => $sasaran,
            'hadir' => $hadir,
            'tidak_hadir' => $tidakHadir,
            'tanpa_kabar' => 0,
            'belum' => $belum,
            'final' => false,
        ];
    }

    /**
     * Query kanonik visibilitas agenda sesuai peran (dipakai seragam oleh Kalender Penuh, Mini Kalender Beranda, & Agenda Terdekat).
     *
     * @return \Illuminate\Database\Eloquent\Builder<self>
     */
    public static function queryTerlihatUntuk(User $user, string $peran): \Illuminate\Database\Eloquent\Builder
    {
        $query = self::query();

        if ($peran === User::ROLE_ADMIN_PA) {
            $query->where(function ($sub) {
                $sub->where('jenis', '!=', self::JENIS_RAPAT_HARIAN)
                    ->orWhere('pembuat_role', User::ROLE_ADMIN_PA);
            });
        } elseif ($peran === User::ROLE_ADMIN_BPL) {
            $query->where(function ($sub) {
                $sub->where('jenis', '!=', self::JENIS_RAPAT_HARIAN)
                    ->orWhere('pembuat_role', User::ROLE_ADMIN_BPL);
            });
        } elseif ($peran === User::ROLE_KOMISARIAT) {
            $komKey = 'kom:'.$user->komisariat_id;
            $query->where(function ($sub) use ($user, $komKey) {
                $sub->where('pembuat_id', $user->id)
                    ->orWhereHas('penerima', fn ($p) => $p->where('penerima_key', $komKey))
                    ->orWhere('jenis', self::JENIS_LK1);
            });
        } elseif ($peran === User::ROLE_INSTRUKTUR) {
            $query->where(function ($sub) use ($user) {
                $sub->where('pembuat_id', $user->id)
                    ->orWhere('pemateri_kader_id', $user->kader_id)
                    ->orWhereHas('penerima', fn ($p) => $p->where('kader_id', $user->kader_id))
                    ->orWhere('jenis', self::JENIS_LK1);
            });
        } elseif ($peran === User::ROLE_KADER) {
            $query->whereIn('status', [self::STATUS_TERBIT, self::STATUS_SELESAI, self::STATUS_DIBATALKAN])
                ->where(function ($sub) use ($user) {
                    $sub->whereHas('penerima', fn ($p) => $p->where('kader_id', $user->kader_id))
                        ->orWhere('pembuat_id', $user->id)
                        ->orWhere('pemateri_kader_id', $user->kader_id)
                        ->orWhere('jenis', self::JENIS_LK1);
                });
        }

        return $query;
    }

    /**
     * Daftar agenda terdekat yang 100% sinkron dengan Kalender & tab Aktif untuk peran pengguna:
     * memprioritaskan jadwal hari ini / mendatang (tidak batal/ditolak), lalu agenda aktif yang masih dalam proses.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function ambilTerdekatUntuk(User $user, string $peran, int $limit = 6): \Illuminate\Database\Eloquent\Collection
    {
        $hariIni = now()->toDateString();

        return self::queryTerlihatUntuk($user, $peran)
            ->with(['pembuat.komisariat', 'pengajuanLk1.komisariat'])
            ->whereNotIn('status', [self::STATUS_DIBATALKAN, self::STATUS_DITOLAK])
            ->where(function ($sub) use ($hariIni) {
                $sub->whereDate('tanggal', '>=', $hariIni)
                    ->orWhereIn('status', [self::STATUS_TERBIT, self::STATUS_MENUNGGU_BPL, self::STATUS_REVISI]);
            })
            ->orderByRaw('CASE WHEN tanggal >= ? THEN 0 ELSE 1 END ASC', [$hariIni])
            ->orderByRaw('CASE WHEN tanggal >= ? THEN tanggal END ASC', [$hariIni])
            ->orderByRaw('CASE WHEN tanggal < ? THEN tanggal END DESC', [$hariIni])
            ->orderBy('jam_mulai')
            ->limit($limit)
            ->get();
    }

    /**
     * Warna & label kalender untuk seluruh status agenda:
     * - Hijau: Terlaksana (selesai)
     * - Kuning: Proses (menunggu BPL / revisi / berlangsung hari ini atau melewati jadwal belum selesai)
     * - Merah: Batal (dibatalkan / ditolak)
     * - Abu-abu: Terjadwal (terbit di tanggal mendatang)
     *
     * @return array{kode: string, label: string, kelas: string}
     */
    public function kategoriKalender(): array
    {
        if ($this->status === self::STATUS_SELESAI) {
            return [
                'kode' => 'terlaksana',
                'label' => 'Terlaksana',
                'kelas' => 'bg-hmi-100 border-hmi-600 text-hmi-900',
            ];
        }

        if (in_array($this->status, [self::STATUS_DIBATALKAN, self::STATUS_DITOLAK], true)) {
            return [
                'kode' => 'batal',
                'label' => 'Batal',
                'kelas' => 'bg-danger-50 border-danger-600 text-danger-700',
            ];
        }

        $dalamProses = in_array($this->status, [self::STATUS_MENUNGGU_BPL, self::STATUS_REVISI], true)
            || ($this->status === self::STATUS_TERBIT && $this->tanggal && $this->tanggal->lte(now()->endOfDay()));

        if ($dalamProses) {
            return [
                'kode' => 'proses',
                'label' => 'Proses',
                'kelas' => 'bg-peach-100 border-peach-500 text-peach-800',
            ];
        }

        return [
            'kode' => 'terjadwal',
            'label' => 'Terjadwal',
            'kelas' => 'bg-ink-200 border-line-300 text-ink-800',
        ];
    }
}
