@props(['kolom' => [], 'bertumpuk' => true, 'keterangan' => null])
{{--
    <x-ui.tabel :kolom="['Nama', 'Status', '']" keterangan="Daftar kader">
        <tr><td>Nama</td><td data-label="Status">...</td><td>aksi</td></tr>
    </x-ui.tabel>
    bertumpuk: di HP tiap baris menjadi blok; beri data-label pada <td> yang perlu label.
--}}
<div {{ $attributes->class(['fg-table-wrap']) }}>
    <table class="fg-table {{ $bertumpuk ? 'bertumpuk' : '' }}">
        @if($keterangan)<caption class="sr-only">{{ $keterangan }}</caption>@endif
        <thead><tr>
            @foreach($kolom as $k)<th scope="col">@if($k === '')<span class="sr-only">Aksi</span>@else{{ $k }}@endif</th>@endforeach
        </tr></thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
