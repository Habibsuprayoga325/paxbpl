{{-- Overlay Pemblokir Layar Saat Sistem Memproses / Menyimpan / Mengunggah / CRUD --}}
<div id="pabplLoadingOverlay"
     role="alertdialog"
     aria-modal="true"
     aria-live="assertive"
     aria-busy="true"
     aria-labelledby="pabplLoadingJudul"
     aria-describedby="pabplLoadingSub"
     tabindex="-1"
     hidden
     class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-hmi-900/65 select-none">
    <div class="w-full max-w-sm rounded-2xl bg-surface border border-line-200 shadow-lg px-6 py-6 text-center">
        <div class="mx-auto mb-3.5 w-12 h-12 rounded-2xl bg-hmi-50 border border-hmi-200 flex items-center justify-center text-hmi-700">
            <svg class="w-6 h-6 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity="0.22"/>
                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
        </div>
        <h2 id="pabplLoadingJudul" class="text-base font-semibold text-ink-950 leading-snug">Memproses permintaan…</h2>
        <p id="pabplLoadingSub" class="mt-1.5 text-[13px] text-ink-600 leading-relaxed">Mohon tunggu sebentar, jangan menutup halaman atau mengklik tombol lain.</p>
    </div>
</div>
