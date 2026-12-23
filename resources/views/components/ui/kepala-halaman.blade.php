@props(['judul', 'keterangan' => null, 'gambar' => null])
{{-- gambar="map" memakai public/images/3d/map.webp di kiri judul (disembunyikan di HP) --}}
<div {{ $attributes->class(['flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5']) }}>
    <div class="min-w-0 flex items-center gap-4">
        @if($gambar)<img src="{{ asset('images/3d/'.$gambar.'.webp') }}" alt="" class="fg-gambar-kepala">@endif
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight text-ink-950">{{ $judul }}</h1>
            @if($keterangan)<p class="mt-1 text-sm text-ink-600 max-w-2xl">{{ $keterangan }}</p>@endif
        </div>
    </div>
    @isset($aksi)<div class="flex flex-wrap gap-2 shrink-0">{{ $aksi }}</div>@endisset
</div>
