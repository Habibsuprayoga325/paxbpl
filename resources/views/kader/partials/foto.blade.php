{{-- Foto kecil atau inisial. Variabel: $k, $ukuran --}}
@if($k->foto_berkas_id)
    <img src="{{ route('berkas.foto', $k) }}" alt="" class="fg-avatar object-cover {{ $ukuran }}">
@else
    <span class="fg-avatar bg-hmi-100! text-hmi-800! {{ $ukuran }}" aria-hidden="true">{{ $k->inisial() }}</span>
@endif
