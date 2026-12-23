{{-- Slot dokumen LK I terhubung Workspace atau khusus unggah PDF. Variabel: $pengajuan, $slot, $label, $pdfOnly?, $dikunci?, $pesanKunci?, $infoKhusus? --}}
@php
    $meta = \App\Models\WorkspaceDokumen::SLOT_DOKUMEN_LK1[$slot];
    $jenisWs = $meta['jenis'];
    $dokAda = $pengajuan->dokumenTahap->first(fn ($d) => $d->jenis === $slot && $d->berkas);
    $encodedId = \App\Models\WorkspaceDokumen::encodeSlotLk1((int) $pengajuan->id, $slot);
    $urlWs = route('workspace.editor', [
        'jenis' => $jenisWs,
        'sumber' => \App\Models\WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
        'id' => $encodedId,
        'kembali' => route('lk1.index', [], false),
    ]);
    $hanyaPdf = ! empty($pdfOnly) || $slot === 'proposal_lk1';
    $terkunci = ! empty($dikunci);
@endphp
<div class="fg-tile p-3.5 space-y-2.5 {{ $terkunci ? 'opacity-75' : '' }}">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold text-ink-950">{{ $label }}</span>
                @if($terkunci)
                    <x-ui.status nada="menunggu">Terkunci</x-ui.status>
                @elseif($dokAda)
                    <x-ui.status nada="berhasil">Siap</x-ui.status>
                @else
                    <x-ui.status nada="menunggu">{{ $hanyaPdf ? 'Belum diunggah' : 'Belum dibuat' }}</x-ui.status>
                @endif
            </div>
            <p class="mt-0.5 text-xs text-ink-600">
                @if($terkunci)
                    {{ $pesanKunci ?? 'Lengkapi seluruh syarat penyelesaian LK I terlebih dahulu untuk membuka dokumen ini.' }}
                @elseif($dokAda)
                    Tersimpan sebagai PDF ({{ $dokAda->berkas->nama_asli }}).
                    {{ $hanyaPdf ? 'Unggah PDF baru di bawah jika ingin menggantinya.' : 'Anda dapat mengeditnya kembali di Workspace kapan saja.' }}
                @elseif($hanyaPdf)
                    Unggah dokumen dalam format PDF (maks. 5 MB). Khusus Proposal Kegiatan tidak melalui Workspace.
                @else
                    Susun langsung dengan format resmi di Workspace, lalu klik <strong>Simpan &amp; Lampirkan</strong>.
                @endif
            </p>
            @if(! empty($infoKhusus))
                <p class="mt-1 text-xs font-medium text-hmi-700">{{ $infoKhusus }}</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($dokAda)
                <x-ui.tombol varian="sekunder" kecil ikon="dokumen" :href="route('berkas.dokumen', $dokAda->berkas)" data-pdf-preview data-pdf-judul="{{ $label }}">Lihat PDF</x-ui.tombol>
            @endif
            @if(! $hanyaPdf)
                @if($terkunci)
                    <button type="button" disabled class="fg-btn-secondary fg-btn-sm opacity-60 cursor-not-allowed">
                        Terkunci
                    </button>
                @else
                    <x-ui.tombol :varian="$dokAda ? 'sekunder' : 'utama'" kecil :href="$urlWs">
                        {{ $dokAda ? 'Edit di Workspace' : 'Tulis di Workspace' }}
                    </x-ui.tombol>
                @endif
            @endif
        </div>
    </div>

    @if($hanyaPdf && ! $terkunci)
        <div>
            <input aria-label="Unggah PDF {{ $label }}" name="{{ $inputName ?? $slot }}" type="file" accept="application/pdf,.pdf" class="fg-input">
        </div>
    @endif
</div>
