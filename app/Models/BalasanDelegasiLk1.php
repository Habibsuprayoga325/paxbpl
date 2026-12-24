<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class BalasanDelegasiLk1 extends Model
{
    protected $table = 'balasan_delegasi_lk1';

    protected $fillable = [
        'pengajuan_id',
        'komisariat_pengirim_id',
        'kader_ids',
        'berkas_id',
        'catatan',
        'dikirim_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'kader_ids' => 'array',
            'dikirim_at' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanLk1::class, 'pengajuan_id');
    }

    public function komisariatPengirim(): BelongsTo
    {
        return $this->belongsTo(Komisariat::class, 'komisariat_pengirim_id');
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return Collection<int, Kader>
     */
    public function kaderDelegasi(): Collection
    {
        $ids = array_values(array_filter(array_map('intval', (array) $this->kader_ids)));
        if ($ids === []) {
            return collect();
        }

        return Kader::with('komisariat')
            ->whereIn('id', $ids)
            ->orderBy('nama')
            ->get();
    }
}
