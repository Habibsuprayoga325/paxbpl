{{--
    Dialog memakai fg-modal. Di HP muncul sebagai lembar dari bawah selebar layar.
    tampil: ekspresi Alpine yang bernilai benar saat terbuka · tutup: ekspresi untuk menutup.
    judulX / keteranganX: teks dari Alpine. Slot "kaki" selalu terlihat di bawah;
    tombol submit di sana memakai atribut form="id-formulir".
--}}
@props(['tampil', 'tutup', 'judul' => null, 'judulX' => null, 'keterangan' => null, 'keteranganX' => null, 'kaki' => null])
@php($idJudul = 'dialog-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)))
<div x-data x-show="{{ $tampil }}" x-cloak
     x-effect="if ({{ $tampil }}) $nextTick(() => $refs.kotak.focus())"
     @keydown.escape.window="if ({{ $tampil }}) { {{ $tutup }} }"
     @click.self="{{ $tutup }}"
     class="fg-modal max-sm:items-end max-sm:p-0">
    <div x-ref="kotak" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="{{ $idJudul }}"
         {{ $attributes->class('fg-modal-box outline-none max-sm:max-w-none max-sm:rounded-b-none') }}>
        <div class="fg-modal-head items-start!">
            <div class="min-w-0">
                <h2 id="{{ $idJudul }}" class="fg-card-title" @if($judulX) x-text="{{ $judulX }}" @endif>{{ $judul }}</h2>
                @if($keteranganX)
                    <p class="fg-card-desc" x-text="{{ $keteranganX }}"></p>
                @elseif($keterangan)
                    <p class="fg-card-desc">{{ $keterangan }}</p>
                @endif
            </div>
            <button type="button" @click="{{ $tutup }}" aria-label="Tutup"
                    class="-my-2 -mr-2 inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-full text-ink-600 hover:bg-taupe-100 hover:text-ink-950">
                <x-ui.ikon nama="tutup" />
            </button>
        </div>
        <div class="fg-modal-body">{{ $slot }}</div>
        @if($kaki)
            <div class="fg-modal-foot shrink-0 max-sm:*:flex-1">{{ $kaki }}</div>
        @endif
    </div>
</div>
