{{--
    Satu kolom isian formulir publik: label, isian, bantuan, dan pesan galat yang saling terhubung.
    "form" menentukan galat dan isian lama milik formulir mana, karena halaman publik punya dua formulir.
--}}
@props(['form', 'nama', 'label', 'jenis' => 'text', 'wajib' => true, 'bantuan' => null, 'lebar' => false, 'baris' => null])
@php
    $id = str_replace('_', '-', $form).'-'.$nama;
    $aktif = old('_form') === $form;
    $galat = $aktif ? $errors->first($nama) : null;
    $nilai = $aktif ? old($nama) : '';
    $keterangan = trim(($bantuan ? $id.'-bantuan ' : '').($galat ? $id.'-galat' : ''));
@endphp
<div class="pb-kolom {{ $lebar ? 'lebar' : '' }}">
    <label for="{{ $id }}">{{ $label }} @unless($wajib)<small>(opsional)</small>@endunless</label>
    @if($baris)
        <textarea id="{{ $id }}" name="{{ $nama }}" rows="{{ $baris }}" class="pb-isian" @required($wajib)
            @if($galat) aria-invalid="true" @endif @if($keterangan) aria-describedby="{{ $keterangan }}" @endif {{ $attributes }}>{{ $nilai }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $nama }}" type="{{ $jenis }}" class="pb-isian" @required($wajib)
            @if($jenis !== 'file') value="{{ $nilai }}" @endif
            @if($galat) aria-invalid="true" @endif @if($keterangan) aria-describedby="{{ $keterangan }}" @endif {{ $attributes }}>
    @endif
    @if($bantuan)<p class="pb-bantuan" id="{{ $id }}-bantuan">{{ $bantuan }}</p>@endif
    @if($galat)<p class="pb-galat" id="{{ $id }}-galat">{{ $galat }}</p>@endif
</div>
