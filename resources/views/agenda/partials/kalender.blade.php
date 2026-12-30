@php
    $awalBulan = $bulanCarbon->copy()->startOfMonth();
    $hariKosong = ($awalBulan->dayOfWeekIso - 1);
    $jumlahHari = $awalBulan->daysInMonth;
    $selKosongAkhir = (7 - ($hariKosong + $jumlahHari) % 7) % 7;
    $hariIni = now()->format('Y-m-d');
    $awalan = $awalBulan->format('Y-m');
    $agendaBulanIni = $agendaKalender->filter(fn ($isi, $tgl) => str_starts_with((string) $tgl, $awalan))->sortKeys();

    // Data dialog rincian, dipakai kisi (layar lebar) dan daftar (HP)
    $rincian = function ($ag) {
        $rk = $ag->ringkasanKehadiran();
        $teks = '';
        if ($rk['sasaran'] > 0) {
            $teks = "Sasaran {$rk['sasaran']} · Hadir {$rk['hadir']} · Tidak Hadir {$rk['tidak_hadir']}".($rk['final'] ? '' : " · Belum {$rk['belum']}");
        }

        return [
            'judul' => $ag->judul,
            'jenis' => $ag->labelJenis(),
            'status' => $ag->labelStatus(),
            'kategori' => $ag->kategoriKalender()['label'],
            'penyelenggara' => $ag->namaPenyelenggara(),
            'tanggal' => $ag->tanggal?->format('d/m/Y') ?? '-',
            'jam' => $ag->jam_mulai.'–'.$ag->jam_selesai.' WIB',
            'tempat' => $ag->tempat,
            'pemateri' => $ag->namaPemateri(),
            'ringkasan_hadir' => $teks,
        ];
    };

    // Warna sesuai legenda: hijau selesai, kuning berjalan, merah batal, abu-abu terjadwal
    $nadaKategori = ['terlaksana' => 'berhasil', 'proses' => 'kuning', 'batal' => 'bahaya', 'terjadwal' => ''];
    $titikKategori = ['terlaksana' => 'bg-hmi-700', 'proses' => 'bg-kuning-500', 'batal' => 'bg-danger-600', 'terjadwal' => 'bg-line-400'];
@endphp

<section class="fg-card overflow-hidden" aria-label="Kalender {{ $awalBulan->translatedFormat('F Y') }}">
    <div class="flex items-center justify-between gap-2 p-3 sm:px-5 sm:py-4">
        <x-ui.tombol varian="sekunder" kecil class="max-sm:min-h-11" :href="route('agenda.index', ['tampilan' => 'kalender', 'bulan' => $awalBulan->copy()->subMonth()->format('Y-m')])" aria-label="Bulan sebelumnya">&larr;<span class="max-sm:hidden">Sebelumnya</span></x-ui.tombol>
        <h2 class="text-base font-semibold text-ink-950 sm:text-lg">{{ $awalBulan->translatedFormat('F Y') }}</h2>
        <x-ui.tombol varian="sekunder" kecil class="max-sm:min-h-11" :href="route('agenda.index', ['tampilan' => 'kalender', 'bulan' => $awalBulan->copy()->addMonth()->format('Y-m')])" aria-label="Bulan berikutnya"><span class="max-sm:hidden">Berikutnya</span>&rarr;</x-ui.tombol>
    </div>

    <div class="flex flex-wrap items-center gap-2 border-t border-line-200 px-3 py-3 sm:px-5" aria-label="Arti warna">
        <x-ui.status nada="berhasil">Hijau: Terlaksana</x-ui.status>
        <x-ui.status nada="kuning">Kuning: Proses</x-ui.status>
        <x-ui.status nada="bahaya">Merah: Batal</x-ui.status>
        <x-ui.status>Abu-abu: Terjadwal</x-ui.status>
    </div>

    <div class="grid grid-cols-7 border-t border-line-200 bg-taupe-100 py-2 text-center text-xs font-semibold text-ink-600">
        @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)
            <div>{{ $h }}</div>
        @endforeach
    </div>
    <div class="grid grid-cols-7 gap-px border-t border-line-200 bg-line-200">
        @for($i = 0; $i < $hariKosong; $i++)
            <div class="bg-taupe-50"></div>
        @endfor
        @for($d = 1; $d <= $jumlahHari; $d++)
            @php
                $tglStr = $awalBulan->copy()->day($d)->format('Y-m-d');
                $itemsHari = $agendaKalender->get($tglStr, collect());
            @endphp
            <div class="min-w-0 bg-white md:min-h-28 md:p-2">
                {{-- HP: angka dan penanda, menuju daftar di bawah --}}
                @if($itemsHari->isEmpty())
                    <div class="flex min-h-13 flex-col items-center justify-center gap-1 pb-2.5 md:hidden">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full text-sm tabular-nums {{ $tglStr === $hariIni ? 'bg-hmi-700 font-semibold text-white' : 'text-ink-600' }}">{{ $d }}</span>
                    </div>
                @else
                    <a href="#tgl-{{ $tglStr }}" aria-label="{{ $d }} {{ $awalBulan->translatedFormat('F') }}, {{ $itemsHari->count() }} agenda" class="flex min-h-13 flex-col items-center justify-center gap-1 md:hidden">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full text-sm font-semibold tabular-nums {{ $tglStr === $hariIni ? 'bg-hmi-700 text-white' : 'text-ink-950' }}">{{ $d }}</span>
                        <span class="flex gap-0.5" aria-hidden="true">
                            @foreach($itemsHari->take(3) as $ag)<span class="h-1.5 w-1.5 rounded-full {{ $titikKategori[$ag->kategoriKalender()['kode']] ?? 'bg-line-400' }}"></span>@endforeach
                        </span>
                    </a>
                @endif

                {{-- Layar lebar: agenda langsung di dalam kotak tanggal --}}
                <div class="max-md:hidden">
                    <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-full text-[13px] tabular-nums {{ $tglStr === $hariIni ? 'bg-hmi-700 font-semibold text-white' : 'text-ink-600' }}">{{ $d }}</span>
                    <div class="mt-1 space-y-1">
                        @foreach($itemsHari as $ag)
                            @php($kat = $ag->kategoriKalender())
                            <button type="button" @click="bukaKalender(@js($rincian($ag)))"
                                    class="fg-status {{ $nadaKategori[$kat['kode']] ?? '' }} block! w-full! cursor-pointer px-2! text-left hover:underline {{ $kat['kode'] === 'batal' ? 'line-through' : '' }}"
                                    title="{{ $kat['label'] }}: {{ $ag->judul }} ({{ $ag->jam_mulai }} WIB) — {{ $ag->namaPenyelenggara() }}">
                                <span class="block tabular-nums">{{ $ag->jam_mulai }}</span>
                                <span class="line-clamp-2 break-words font-medium">{{ $ag->judul }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @endfor
        @for($i = 0; $i < $selKosongAkhir; $i++)
            <div class="bg-taupe-50"></div>
        @endfor
    </div>
</section>

{{-- HP: agenda bulan ini sebagai daftar yang terbaca --}}
<div class="mt-5 space-y-5 md:hidden">
    @forelse($agendaBulanIni as $tgl => $itemsHari)
        <section id="tgl-{{ $tgl }}" class="scroll-mt-24">
            <h3 class="mb-2 text-sm font-semibold text-ink-800">{{ \Carbon\Carbon::parse($tgl)->translatedFormat('l, j F Y') }}</h3>
            <div class="space-y-2">
                @foreach($itemsHari as $ag)
                    @php($kat = $ag->kategoriKalender())
                    <button type="button" @click="bukaKalender(@js($rincian($ag)))" class="fg-row flex w-full cursor-pointer items-start gap-3 p-3.5 text-left">
                        <span class="w-11 shrink-0 text-sm font-semibold tabular-nums text-ink-950">{{ $ag->jam_mulai }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold leading-snug text-ink-950 {{ $kat['kode'] === 'batal' ? 'line-through' : '' }}">{{ $ag->judul }}</span>
                            <span class="mt-0.5 block break-words text-[13px] text-ink-600">{{ collect([$ag->namaPenyelenggara() !== '-' ? $ag->namaPenyelenggara() : null, $ag->tempat])->filter()->implode(' · ') }}</span>
                        </span>
                        <span class="fg-status shrink-0 {{ $nadaKategori[$kat['kode']] ?? '' }}">{{ $kat['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </section>
    @empty
        <p class="py-4 text-center text-sm text-ink-600">Tidak ada agenda pada bulan ini.</p>
    @endforelse
</div>

{{-- Dialog rincian agenda dari kalender --}}
<x-padat.modal tampil="modalKalender" tutup="modalKalender = false" judulX="kalItem.judul" keteranganX="kalItem.jenis + ' · ' + kalItem.kategori" class="sm:max-w-md">
    <dl class="fg-list text-sm">
        @foreach(['status' => 'Status', 'penyelenggara' => 'Penyelenggara', 'tanggal' => 'Tanggal', 'jam' => 'Jam', 'tempat' => 'Tempat', 'pemateri' => 'Pemateri', 'ringkasan_hadir' => 'Kehadiran'] as $kunci => $lbl)
            <div class="flex justify-between gap-4" x-show="kalItem.{{ $kunci }} && kalItem.{{ $kunci }} !== '-'">
                <dt class="shrink-0 text-ink-600">{{ $lbl }}</dt>
                <dd class="min-w-0 break-words text-right font-medium text-ink-950" x-text="kalItem.{{ $kunci }}"></dd>
            </div>
        @endforeach
    </dl>
</x-padat.modal>
