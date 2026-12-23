@php
    $tahap = $p->nomorTahap();
    $st = (string) $p->status;
    $nada = $st === 'draf'
        ? 'netral'
        : (str_contains($st, 'revisi') || $st === 'ditolak'
            ? 'bahaya'
            : (str_contains($st, 'tinjau') || str_contains($st, 'menunggu') || str_starts_with($st, 'isi_') || $st === 'ajuan'
                ? 'menunggu'
                : 'berhasil'));
@endphp
<div>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
        <span class="font-semibold text-sm text-ink-950">{{ $p->komisariat?->nama }}</span>
        <x-ui.status :nada="$nada">{{ $p->labelStatus() }}</x-ui.status>
    </div>
    <div class="mt-3 flex items-center gap-3">
        <div class="fg-steps flex-1" aria-hidden="true">
            @for($i = 1; $i <= $total; $i++)<span class="{{ $i < $tahap ? 'lewat' : ($i === $tahap ? 'kini' : '') }}"></span>@endfor
        </div>
        <span class="text-[13px] text-ink-600 shrink-0">Tahap {{ $tahap }} dari {{ $total }}</span>
    </div>
</div>
