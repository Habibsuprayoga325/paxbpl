@props(['nama', 'label', 'type' => 'text', 'nilai' => null, 'bantuan' => null, 'id' => null])
{{--
    Kolom formulir lengkap: label terhubung, old(), pesan galat.
    <x-ui.isian nama="nim" label="NIM" required />
    type="select" / "textarea": opsi atau isi lewat slot.
--}}
@php
    $id = $id ?? 'isian-'.str_replace(['[', ']', '.'], '-', $nama);
    $kunci = trim(str_replace(['[', ']'], ['.', ''], $nama), '.');
    $galat = $errors->first($kunci);
    $aria = $attributes->merge(['id' => $id, 'name' => $nama])->class(['fg-input']);
    if ($galat) { $aria = $aria->merge(['aria-invalid' => 'true']); }
    if ($galat || $bantuan) { $aria = $aria->merge(['aria-describedby' => $id.'-ket']); }
@endphp
<div>
    <label for="{{ $id }}" class="fg-label">{{ $label }}@if(! (bool) $attributes->get('required')) <span class="font-normal text-ink-500">(opsional)</span>@endif</label>
    @if($type === 'select')
        <select {{ $aria }}>{{ $slot }}</select>
    @elseif($type === 'textarea')
        <textarea {{ $aria->merge(['rows' => 4]) }}>{{ old($kunci, $nilai) }}</textarea>
    @else
        <input type="{{ $type }}" @unless(in_array($type, ['password', 'file'], true) || $attributes->has('value') || $attributes->has('x-model')) value="{{ old($kunci, $nilai) }}" @endunless {{ $aria }}>
    @endif
    @if($galat)<p id="{{ $id }}-ket" class="fg-error">{{ $galat }}</p>
    @elseif($bantuan)<p id="{{ $id }}-ket" class="fg-hint">{{ $bantuan }}</p>@endif
</div>
