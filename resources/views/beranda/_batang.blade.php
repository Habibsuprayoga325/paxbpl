@php $maks = max(1, (int) (collect($data)->max('jumlah') ?? 0)); @endphp
<div class="space-y-3.5">
    @forelse($data as $item)
        <div>
            <div class="flex justify-between gap-3 text-sm mb-1.5">
                <span class="text-ink-800 truncate">{{ $item['label'] }}</span>
                <span class="tabular-nums font-semibold text-ink-950">{{ $item['jumlah'] }}</span>
            </div>
            <div class="fg-bar" aria-hidden="true"><span style="width: {{ round($item['jumlah'] / $maks * 100) }}%"></span></div>
        </div>
    @empty
        <x-ui.kosong>Belum ada data.</x-ui.kosong>
    @endforelse
</div>
