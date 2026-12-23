@props(['judul' => null, 'gambar' => null])
{{-- Keadaan kosong. Slot = penjelasan; <x-slot:aksi> untuk tombol langkah berikutnya. gambar="map" memakai public/images/3d/map.webp --}}
<div {{ $attributes->class(['fg-empty']) }}>
    @if($gambar)<img src="{{ asset('images/3d/'.$gambar.'.webp') }}" alt="" class="fg-gambar-kosong" loading="lazy">@endif
    @if($judul)<div class="font-semibold text-ink-950">{{ $judul }}</div>@endif
    <div>{{ $slot }}</div>
    @isset($aksi)<div class="mt-3">{{ $aksi }}</div>@endisset
</div>
