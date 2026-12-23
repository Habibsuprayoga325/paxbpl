{{-- Daftar agenda yang absensinya perlu diverifikasi. Variabel: $absensiAgenda --}}
<div class="fg-card divide-y divide-line-200 overflow-hidden">
    @foreach($absensiAgenda as $a)
        <div class="flex flex-col justify-between gap-3 p-4 sm:flex-row sm:items-center sm:px-5">
            <div class="min-w-0">
                <h3 class="text-sm font-bold text-ink-950">{{ $a->judul }}</h3>
                <p class="mt-0.5 text-[13px] text-ink-600"><span class="tabular-nums">{{ $a->tanggal?->format('d/m/Y') }}</span> &middot; Pemateri: {{ $a->namaPemateri() }}</p>
            </div>
            <x-ui.tombol kecil class="max-sm:min-h-11 shrink-0" :href="route('absensi.index', ['agenda_id' => $a->id])">Verifikasi absensi</x-ui.tombol>
        </div>
    @endforeach
</div>
