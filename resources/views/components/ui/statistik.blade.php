@props(['label', 'nilai', 'ikon' => null, 'warna' => 'taupe', 'href' => null, 'teksTautan' => 'Buka'])
{{-- Kartu angka. warna ikon: taupe | navy (hijau) | peach (hijau pekat) | plum (gelap). Slot = keterangan kecil di bawah angka. --}}
<div {{ $attributes->class(['fg-card fg-stat']) }}>
    <div class="flex items-start justify-between gap-2">
        <div class="fg-stat-label">{{ $label }}</div>
        @if($ikon)<span class="fg-stat-icon {{ $warna }} max-sm:hidden"><x-ui.ikon :nama="$ikon" /></span>@endif
    </div>
    <div class="fg-stat-value mt-2">{{ $nilai }}</div>
    @if($slot->isNotEmpty())<div class="mt-1.5 text-[13px] leading-relaxed text-ink-500">{{ $slot }}</div>@endif
    @if($href)<a href="{{ $href }}" class="fg-link mt-auto pt-2">{{ $teksTautan }}<span class="sr-only">: {{ $label }}</span> &rarr;</a>@endif
</div>
