@props(['judul' => null, 'keterangan' => null, 'tautan' => null, 'teksTautan' => 'Lihat semua'])
{{-- <x-ui.kartu judul="..." :tautan="route('...')"> isi </x-ui.kartu>; tombol lain lewat <x-slot:aksi> --}}
<section {{ $attributes->class(['fg-card p-4 sm:p-5 min-w-0']) }}>
    @if($judul)
        <div class="fg-card-head">
            <div class="min-w-0">
                <h2 class="fg-card-title">{{ $judul }}</h2>
                @if($keterangan)<p class="fg-card-desc">{{ $keterangan }}</p>@endif
            </div>
            @if(isset($aksi))
                <div class="flex flex-wrap justify-end gap-2 shrink-0">{{ $aksi }}</div>
            @elseif($tautan)
                <a href="{{ $tautan }}" class="fg-link shrink-0 mt-0.5" aria-label="{{ $teksTautan }}: {{ $judul }}">{{ $teksTautan }}</a>
            @endif
        </div>
    @endif
    {{ $slot }}
</section>
