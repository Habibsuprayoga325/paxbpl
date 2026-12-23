{{-- Navigasi halaman daftar kader --}}
<nav class="flex items-center justify-between gap-3" aria-label="Halaman daftar kader">
    @if($paginator->onFirstPage())
        <span class="fg-btn-secondary fg-btn-sm cursor-not-allowed! opacity-50 max-sm:min-h-11" aria-disabled="true">Sebelumnya</span>
    @else
        <x-ui.tombol varian="sekunder" kecil class="max-sm:min-h-11" :href="$paginator->previousPageUrl()" rel="prev">Sebelumnya</x-ui.tombol>
    @endif
    <span class="text-[13px] tabular-nums text-ink-600">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages())
        <x-ui.tombol varian="sekunder" kecil class="max-sm:min-h-11" :href="$paginator->nextPageUrl()" rel="next">Berikutnya</x-ui.tombol>
    @else
        <span class="fg-btn-secondary fg-btn-sm cursor-not-allowed! opacity-50 max-sm:min-h-11" aria-disabled="true">Berikutnya</span>
    @endif
</nav>
