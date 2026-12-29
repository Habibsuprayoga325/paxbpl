<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenTahap extends Model
{
    protected $table = 'dokumen_tahap';

    protected $fillable = [
        'pengajuan_id',
        'tahap',
        'jenis',
        'berkas_id',
    ];

    protected function casts(): array
    {
        return [
            'tahap' => 'integer',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanLk1::class, 'pengajuan_id');
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_id');
    }

    public function labelJenis(): string
    {
        return match ($this->jenis) {
            'surat_pengajuan' => 'Surat Pemberitahuan Cabang',
            'ba_pengenalan_hmi' => 'Berita Acara Pengenalan HMI',
            'ba_rapat_harian_lk1' => 'Berita Acara Rapat Harian LK I',
            'proposal_lk1' => 'Proposal Kegiatan LK I',
            'susunan_panitia' => 'Susunan Panitia LK I',
            'pengajuan_delegasi' => 'Pengajuan Delegasi',
            'permohonan_sk_sc_oc' => 'Permohonan SK SC/OC',
            'hasil_rakor1' => 'Berita Acara Rakor 1',
            'surat_pemberitahuan_pa' => 'Surat Pemberitahuan ke Bidang Pembinaan Anggota',
            'daftar_mentor' => 'Daftar Mentor LK I',
            'konsep_lk1' => 'Konsep Pelaksanaan LK I',
            'surat_permohonan_mot' => 'Surat Permohonan MoT',
            'surat_permohonan_screener' => 'Surat Permohonan Screener',
            'hasil_rakor2' => 'Berita Acara Rakor 2',
            'laporan_pelaksanaan' => 'Berita Acara Pelaksanaan LK I',
            default => ucfirst(str_replace('_', ' ', $this->jenis)),
        };
    }
}
