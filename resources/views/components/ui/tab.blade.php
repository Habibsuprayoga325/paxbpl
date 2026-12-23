@props(['href', 'aktif' => false, 'jumlah' => null])
{{-- Letakkan di dalam <nav class="fg-tabs" aria-label="..."> --}}
<a href="{{ $href }}" @if($aktif) aria-current="page" @endif {{ $attributes->class(['fg-tab', 'aktif' => $aktif]) }}>{{ $slot }}@if($jumlah)<span class="fg-nav-badge">{{ $jumlah }}</span>@endif</a>
