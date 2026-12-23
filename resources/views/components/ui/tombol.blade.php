@props(['varian' => 'utama', 'kecil' => false, 'href' => null, 'ikon' => null, 'type' => 'button'])
{{-- varian: utama | sekunder | hitam | bahaya | teks. Untuk formulir tulis type="submit". --}}
@php
    $kelas = [
        'utama' => 'fg-btn-primary', 'sekunder' => 'fg-btn-secondary', 'hitam' => 'fg-btn-black',
        'bahaya' => 'fg-btn-danger', 'teks' => 'fg-btn-ghost',
    ][$varian] ?? 'fg-btn-primary';
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class([$kelas, 'fg-btn-sm' => $kecil]) }}>@if($ikon)<x-ui.ikon :nama="$ikon" class="w-4 h-4" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$kelas, 'fg-btn-sm' => $kecil]) }}>@if($ikon)<x-ui.ikon :nama="$ikon" class="w-4 h-4" />@endif{{ $slot }}</button>
@endif
