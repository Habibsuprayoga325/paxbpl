{{-- Satu baris riwayat proses. Variabel: $r --}}
<li class="relative border-l-2 border-line-200 pb-4 pl-4 last:pb-0">
    <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-hmi-700" aria-hidden="true"></span>
    <div class="text-sm font-semibold leading-snug text-ink-950">{{ $r->aksi }}</div>
    @if($r->keterangan)
        <div class="mt-0.5 break-words text-[13px] text-ink-700">{{ $r->keterangan }}</div>
    @endif
    <div class="mt-1 text-xs tabular-nums text-ink-600">{{ $r->created_at?->format('d/m/Y H:i') }} WIB &middot; {{ $r->oleh?->nama ?? 'Sistem' }}</div>
</li>
