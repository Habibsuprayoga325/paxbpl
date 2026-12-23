{{-- Kepala satu kelompok tugas. Variabel: $id, $judul, $jumlah, $untuk --}}
<div class="mb-3">
    <h2 id="{{ $id }}-judul" class="flex items-center gap-2 text-base font-bold text-ink-950">
        {{ $judul }}
        <span class="inline-flex min-w-6 items-center justify-center rounded-md bg-gold-700 px-1.5 py-0.5 text-xs font-semibold text-white">{{ $jumlah }}</span>
    </h2>
    <p class="mt-0.5 text-[13px] text-ink-600">Untuk apa: {{ $untuk }}</p>
</div>
