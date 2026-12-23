@props(['href', 'ikon', 'aktif' => false, 'badge' => 0])
<a href="{{ $href }}" @if($aktif) aria-current="page" @endif {{ $attributes->class(['fg-nav-item', 'aktif' => $aktif]) }}>
    <span class="flex items-center gap-3 min-w-0">
        <x-ui.ikon :nama="$ikon" class="fg-nav-icon" />
        <span class="truncate">{{ $slot }}</span>
    </span>
    @if($badge > 0)
        <span class="fg-nav-badge">{{ $badge > 99 ? '99+' : $badge }}<span class="sr-only"> menunggu</span></span>
    @elseif($aktif)
        <span class="fg-nav-arrow"><x-ui.ikon nama="panah" class="w-3.5 h-3.5" :tebal="2.2" /></span>
    @endif
</a>
