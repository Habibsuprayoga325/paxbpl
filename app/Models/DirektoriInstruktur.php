<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

/**
 * Direktori Instruktur & Bagan Struktural BPL yang ditampilkan di Halaman Publik
 * dan dikelola langsung oleh Admin BPL pada menu Profil & Struktur.
 */
class DirektoriInstruktur extends Model
{
    protected $table = 'direktori_instruktur';

    public const KELOMPOK_BAGAN = [
        'ketua_umum' => 'Ketua Umum BPL (Puncak)',
        'sekretaris_umum' => 'Sekretaris Umum BPL (Pengurus Harian)',
        'bendahara_umum' => 'Bendahara Umum BPL (Pengurus Harian)',
        'bidang_pik' => 'Bidang Pembinaan Instruktur dan Kurikulum',
        'bidang_hal' => 'Bidang Hubungan Antar Lembaga',
        'bidang_id' => 'Bidang Informasi dan Digitalisasi',
        'bidang_lain' => 'Bidang / Divisi Tambahan',
        'anggota' => 'Anggota Instruktur (Direktori Saja)',
    ];

    public const SINDIKAT_BAKU = [
        'Nilai-nilai Dasar Perjuangan (NDP)',
        'Mission HMI',
        'Konstitusi HMI',
        'Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)',
        'Kepemimpinan, Manajemen, dan Organisasi (KMO)',
        'Pedoman Perkaderan',
        'Wawasan Nusantara',
        'Teori Perubahan Sosial (TPS)',
        'Ideopolitorstratak',
        'Studi Gerakan Islam',
    ];

    protected $fillable = [
        'kader_id',
        'nama',
        'jabatan',
        'kelompok_bagan',
        'level',
        'urutan',
        'tampil_bagan',
        'aktif',
        'foto_berkas_id',
        'foto_statis',
        'jenjang_training',
        'sindikat',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'urutan' => 'integer',
            'tampil_bagan' => 'boolean',
            'aktif' => 'boolean',
            'jenjang_training' => 'array',
            'sindikat' => 'array',
        ];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }

    public function foto(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'foto_berkas_id');
    }

    public function fotoUrl(): ?string
    {
        if ($this->foto_berkas_id) {
            return route('publik.direktori.foto', $this).'?v='.$this->foto_berkas_id;
        }
        if ($this->kader && $this->kader->foto_berkas_id && $this->kader->is_instruktur && $this->kader->instruktur_aktif) {
            return route('publik.instruktur.foto', $this->kader).'?v='.$this->kader->foto_berkas_id;
        }
        if ($this->foto_statis && is_file(public_path($this->foto_statis))) {
            return asset($this->foto_statis).'?v=2';
        }

        return null;
    }

    public function inisial(): string
    {
        $bagian = preg_split('/\s+/', trim((string) $this->nama)) ?: [];
        $out = '';
        foreach (array_slice($bagian, 0, 2) as $kata) {
            $out .= mb_strtoupper(mb_substr($kata, 0, 1));
        }

        return $out ?: 'IN';
    }

    /**
     * Isi otomatis 14 data bawaan BPL saat tabel baru dibuat & masih kosong,
     * serta tautkan otomatis ke tabel kader bila nama instruktur sudah terdaftar.
     */
    public static function seedBawaanJikaKosong(): void
    {
        if (! Schema::hasTable('direktori_instruktur') || self::count() > 0) {
            return;
        }

        $kaderByNama = [];
        foreach (Kader::where('is_instruktur', true)->get(['id', 'nama']) as $k) {
            $kunci = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $k->nama) ?? ''));
            if ($kunci !== '') {
                $kaderByNama[$kunci] = $k->id;
            }
        }

        foreach ((array) config('struktural_bpl.instruktur_bpl', []) as $item) {
            $nama = trim((string) ($item['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $kunci = mb_strtolower(trim(preg_replace('/\s+/', ' ', $nama) ?? ''));
            $level = (int) ($item['level'] ?? 5);

            self::create([
                'kader_id' => $kaderByNama[$kunci] ?? null,
                'nama' => $nama,
                'jabatan' => (string) ($item['jabatan'] ?? 'Anggota Instruktur'),
                'kelompok_bagan' => (string) ($item['kelompok_bagan'] ?? ($level <= 4 ? 'bidang_lain' : 'anggota')),
                'level' => $level,
                'urutan' => (int) ($item['urutan'] ?? 50),
                'tampil_bagan' => (bool) ($item['tampil_bagan'] ?? ($level <= 4)),
                'aktif' => true,
                'foto_statis' => ! empty($item['foto']) ? (string) $item['foto'] : null,
                'jenjang_training' => array_values((array) ($item['jenjang'] ?? [])),
                'sindikat' => array_values((array) ($item['sindikat'] ?? [])),
            ]);
        }
    }
}
