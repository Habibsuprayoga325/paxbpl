{{-- Satu permohonan surat mandat beserta keputusannya. Variabel: $m --}}
<article class="fg-card p-4 sm:p-5">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
                <x-ui.status :nada="$m->jenjang === 'SC' ? 'khusus' : 'berhasil'">{{ $m->labelJenjang() }}</x-ui.status>
                @if($m->berkas)
                    <x-ui.status nada="berhasil">Draft PDF tersimpan di Workspace</x-ui.status>
                @endif
            </div>
            <h3 class="mt-2 text-base font-bold leading-snug text-ink-950">{{ $m->kader?->nama }}</h3>
            <p class="mt-0.5 text-[13px] text-ink-600">{{ $m->kader?->komisariat?->namaSingkat() }}</p>
            <p class="mt-2 text-[13px] text-ink-800">
                {{ $m->penyelenggara }}<br class="sm:hidden">
                <span class="tabular-nums text-ink-600"><span class="max-sm:hidden">&middot;</span> {{ $m->tanggal_mulai?->format('d/m/Y') }} – {{ $m->tanggal_selesai?->format('d/m/Y') }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($m->berkas)
                <x-ui.tombol varian="sekunder" kecil ikon="dokumen" :href="route('berkas.dokumen', $m->berkas)" data-pdf-preview data-pdf-judul="Draft Surat Mandat {{ $m->labelJenjang() }} — {{ $m->kader?->nama }}">
                    Pratinjau PDF
                </x-ui.tombol>
                <x-ui.tombol varian="sekunder" kecil :href="route('workspace.editor', ['jenis' => 'surat_mandat', 'sumber' => 'surat_mandat', 'id' => $m->id, 'kembali' => route('tugas.index', [], false)])">
                    Edit di Workspace
                </x-ui.tombol>
                <form method="POST" action="{{ route('mandat.kirim', $m) }}" class="inline"
                      data-konfirmasi="Kirim dan terbitkan Surat Mandat {{ $m->labelJenjang() }} kepada {{ $m->kader?->nama }} sekarang?"
                      data-konfirmasi-judul="Kirim Surat Mandat"
                      data-konfirmasi-tombol="Ya, Kirim Surat Mandat"
                      data-konfirmasi-jenis="utama">
                    @csrf
                    <x-ui.tombol type="submit" class="max-sm:min-h-11">Kirim Surat Mandat</x-ui.tombol>
                </form>
            @else
                <x-ui.tombol class="max-sm:min-h-11" :href="route('workspace.editor', ['jenis' => 'surat_mandat', 'sumber' => 'surat_mandat', 'id' => $m->id, 'kembali' => route('tugas.index', [], false)])">
                    Susun di Workspace
                </x-ui.tombol>
            @endif
        </div>
    </div>

    <div class="mt-4 border-t border-line-200 pt-4">
        <details class="text-xs text-ink-600">
            <summary class="cursor-pointer font-semibold text-ink-700 hover:text-hmi-700 w-fit">Tolak permohonan</summary>
            <form method="POST" action="{{ route('mandat.putuskan', $m) }}" class="mt-3"
                  x-data @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()"
                  data-konfirmasi="Tolak permohonan surat mandat {{ $m->labelJenjang() }} milik {{ $m->kader?->nama }}? Keputusan bersifat final."
                  data-konfirmasi-judul="Tolak Permohonan"
                  data-konfirmasi-tombol="Ya, Tolak"
                  data-konfirmasi-jenis="bahaya">
                @csrf
                <input type="hidden" name="keputusan" value="ditolak">
                <div class="grid gap-4 md:grid-cols-[1fr_auto] md:items-end">
                    <x-padat.kolom label="Alasan penolakan" name="alasan_tolak" petunjuk="Wajib diisi. Alasan akan dikirim ke kader sebagai notifikasi." wajib />
                    <x-ui.tombol varian="sekunder" type="submit" class="text-danger-700">Tolak permohonan</x-ui.tombol>
                </div>
            </form>
        </details>
    </div>
</article>
