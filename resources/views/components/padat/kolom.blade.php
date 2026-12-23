{{--
    Kolom formulir untuk formulir yang berulang di satu halaman (kartu tugas, dialog, dan sejenisnya).
    Bedanya dengan <x-ui.isian>: id dibuat unik per kolom, dan old() tidak dibaca otomatis supaya
    catatan yang gagal terkirim pada satu kartu tidak ikut muncul di kartu lain.
    Atribut lain (name, value, x-model, accept, ...) diteruskan ke isian.
--}}
@props(['label', 'jenis' => 'text', 'petunjuk' => null, 'wajib' => false, 'nilai' => null, 'pembungkus' => ''])
@php
    $id = $attributes->get('id') ?? 'kolom-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
    $attr = $attributes->merge(['id' => $id, 'required' => (bool) $wajib, 'aria-describedby' => $petunjuk ? $id.'-ket' : null])->class(['fg-input']);
@endphp
<div class="min-w-0 {{ $pembungkus }}">
    <label for="{{ $id }}" class="fg-label">{{ $label }}@if($wajib)<span class="text-danger-700" aria-hidden="true"> *</span>@endif</label>
    @if($jenis === 'textarea')
        <textarea {{ $attr->merge(['rows' => 3]) }}>{{ $nilai }}</textarea>
    @elseif($jenis === 'select')
        <select {{ $attr }}>{{ $slot }}</select>
    @elseif($jenis === 'file')
        <input type="file" {{ $attr->class(['p-1.5! text-[13px]! file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-hmi-100 file:px-3 file:py-1.5 file:text-[13px] file:font-semibold file:text-hmi-800']) }}>
    @else
        <input type="{{ $jenis }}" @if($nilai !== null) value="{{ $nilai }}" @endif {{ $attr }}>
    @endif
    @if($petunjuk)<p id="{{ $id }}-ket" class="fg-hint">{{ $petunjuk }}</p>@endif
</div>
