@extends('layouts.app')

@section('judul', 'Surat Masuk')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/3d/amplop.webp') }}" alt="" class="fg-gambar-kepala">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Surat Permohonan Masuk (BPL)</h1>
                    <p class="mt-1 text-sm text-ink-600 max-w-3xl">Surat permohonan dari halaman publik masuk langsung ke Admin BPL. Susun surat balasan di Workspace (Kop BPL), lalu verifikasi untuk mengirim balasan ke email atau nomor WhatsApp pengirim.</p>
                </div>
            </div>
        </div>
        <span class="fg-status">
            Surat baru: {{ $jumlahBaru }}
        </span>
    </div>

    <div class="fg-tabs mb-4">
        @foreach(['' => 'Semua', 'baru' => 'Baru', 'ditindaklanjuti' => 'Ditindaklanjuti'] as $k => $lbl)
            <a href="{{ route('surat-masuk.index', $k ? ['status' => $k] : []) }}"
               class="fg-tab {{ $status === $k ? 'aktif' : '' }}" @if($status === $k) aria-current="page" @endif>
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse($suratList as $s)
            @php
                $tujuanDeteksi = $s->ekstrakKontak();
                $labelTujuan = collect([
                    $tujuanDeteksi['email'] ? 'Email: '.$tujuanDeteksi['email'] : null,
                    $tujuanDeteksi['wa'] ? 'WA: '.$tujuanDeteksi['wa'] : null,
                ])->filter()->implode(' · ');
            @endphp
            <div class="fg-card p-4 sm:p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 pb-3 border-b border-line-200">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="fg-status {{ $s->status === 'baru' ? 'menunggu' : 'berhasil' }}">
                                {{ $s->status === 'baru' ? 'Baru' : 'Ditindaklanjuti' }}
                            </span>
                            @if($s->berkasBalasan)
                                <span class="fg-status berhasil">Surat Balasan PDF Tersimpan</span>
                            @endif
                            <span class="tabular-nums text-xs text-ink-500">{{ $s->created_at?->format('d/m/Y H:i') }} WIB</span>
                        </div>
                        <h2 class="fg-card-title mt-1.5">{{ $s->perihal ?: 'Permohonan Surat' }}</h2>
                        <div class="text-[13px] text-ink-600">
                            Dari: <strong class="text-ink-900">{{ $s->dari }}</strong>
                            &middot; Kontak: <span class="tabular-nums">{{ $s->kontak }}</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('workspace.editor', ['jenis' => 'pemberitahuan', 'sumber' => 'surat_masuk', 'id' => $s->id, 'kembali' => route('surat-masuk.index', [], false)]) }}"
                           class="fg-btn-secondary text-hmi-800 fg-btn-sm shrink-0">
                            {{ $s->berkasBalasan ? 'Edit Surat Balasan' : 'Buat Surat Balasan di Workspace' }}
                        </a>
                        @if($s->berkasBalasan)
                            <a href="{{ route('berkas.dokumen', $s->berkasBalasan) }}" data-pdf-preview data-pdf-judul="Surat Balasan — {{ $s->perihal ?: $s->dari }}" class="fg-btn-secondary text-hmi-800 fg-btn-sm shrink-0">Pratinjau Balasan PDF</a>
                        @endif
                        @if($s->berkas)
                            <a href="{{ route('berkas.dokumen', $s->berkas) }}" data-pdf-preview data-pdf-judul="Lampiran Surat — {{ $s->perihal ?: 'Permohonan Surat' }}" class="fg-btn-secondary fg-btn-sm shrink-0">Lihat Lampiran PDF</a>
                        @endif
                    </div>
                </div>

                <p class="text-sm text-ink-800 whitespace-pre-line">{{ $s->isi }}</p>

                @if($s->status === 'baru')
                    <form method="POST" action="{{ route('surat-masuk.tindak', $s) }}" class="pt-3 border-t border-line-200 space-y-3"
                          data-konfirmasi="Verifikasi surat masuk dari {{ $s->dari }} dan kirim balasan otomatis ke {{ $labelTujuan ?: $s->kontak }}?"
                          data-konfirmasi-judul="Verifikasi & Kirim Balasan"
                          data-konfirmasi-tombol="Ya, Verifikasi & Kirim"
                          data-konfirmasi-jenis="utama">
                        @csrf
                        <input type="hidden" name="status" value="ditindaklanjuti">
                        <input type="hidden" name="kirim_otomatis" value="1">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-5">
                                <label for="surat_masuk-catatan-{{ $loop->index }}" class="fg-label">Catatan Tindak Lanjut</label>
                                <input id="surat_masuk-catatan-{{ $loop->index }}" name="catatan" type="text" value="{{ $s->catatan }}" placeholder="Catatan penanganan & isi ringkas balasan..." class="fg-input">
                            </div>
                            <div class="sm:col-span-4">
                                <label for="surat_masuk-tujuan-{{ $loop->index }}" class="fg-label">Tujuan Kirim (Email / WA)</label>
                                <input id="surat_masuk-tujuan-{{ $loop->index }}" name="tujuan_override" type="text" value="{{ $s->kontak }}" placeholder="email@contoh.com atau 08xxxx" class="fg-input">
                            </div>
                            <div class="sm:col-span-3 flex justify-end">
                                <button type="submit" class="fg-btn-primary w-full sm:w-auto">Verifikasi &amp; Kirim Balasan</button>
                            </div>
                        </div>
                        <p class="text-xs text-ink-500">
                            @if($s->berkasBalasan)
                                Lampiran PDF balasan dari Workspace akan otomatis disertakan saat pengiriman email.
                            @else
                                Tips: klik <strong>Buat Surat Balasan di Workspace</strong> terlebih dahulu bila ingin menyertakan file PDF balasan resmi.
                            @endif
                        </p>
                    </form>
                @else
                    <div class="pt-3 border-t border-line-200 space-y-2.5">
                        <div class="fg-tile p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1 text-sm min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-hmi-800 bg-hmi-50 border border-hmi-200 px-2.5 py-1 rounded-xl">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                        Sudah Ditindaklanjuti
                                    </span>
                                    @if($s->balasan_status)
                                        @php
                                            $nadaBalas = match ($s->balasan_status) {
                                                'terkirim' => 'berhasil',
                                                'simulasi' => 'menunggu',
                                                default => 'bahaya',
                                            };
                                            $labelBalas = match ($s->balasan_status) {
                                                'terkirim' => 'Balasan Terkirim',
                                                'simulasi' => 'Balasan Tercatat (Mode Lokal)',
                                                default => 'Pengiriman Terkendala',
                                            };
                                        @endphp
                                        <x-ui.status :nada="$nadaBalas">{{ $labelBalas }}</x-ui.status>
                                    @endif
                                    @if($s->ditindak_at)
                                        <span class="text-xs text-ink-500 tabular-nums">{{ $s->ditindak_at->format('d/m/Y H:i') }} WIB @if($s->oleh) &middot; {{ $s->oleh->nama }} @endif</span>
                                    @endif
                                </div>
                                @if($s->catatan)
                                    <p class="text-[13px] text-ink-800"><strong class="font-semibold">Catatan:</strong> {{ $s->catatan }}</p>
                                @endif
                                @if($s->balasan_detail)
                                    <p class="text-xs text-ink-600">{{ $s->balasan_detail }}</p>
                                @else
                                    <p class="text-xs text-ink-500">Balasan belum dikirimkan ke pengirim. Gunakan tombol di samping untuk mengirim balasan ke email/WA.</p>
                                @endif
                            </div>

                            <div class="shrink-0" x-data="{ bukaKirim: false }">
                                <button type="button" @click="bukaKirim = !bukaKirim" class="fg-btn-secondary fg-btn-sm">
                                    {{ $s->balasan_dikirim_at ? 'Kirim Ulang Balasan' : 'Kirim Balasan Sekarang' }}
                                </button>

                                <form x-show="bukaKirim" x-cloak method="POST" action="{{ route('surat-masuk.kirim-balasan', $s) }}" class="mt-3 p-3 rounded-xl bg-white border border-line-200 space-y-2.5 sm:w-80">
                                    @csrf
                                    <div>
                                        <label for="resend-tujuan-{{ $s->id }}" class="fg-label">Email / No. WhatsApp Tujuan</label>
                                        <input id="resend-tujuan-{{ $s->id }}" name="tujuan_override" type="text" value="{{ $s->kontak }}" required class="fg-input">
                                    </div>
                                    <div>
                                        <label for="resend-catatan-{{ $s->id }}" class="fg-label">Catatan (opsional)</label>
                                        <input id="resend-catatan-{{ $s->id }}" name="catatan" type="text" value="{{ $s->catatan }}" class="fg-input">
                                    </div>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" @click="bukaKirim = false" class="fg-btn-secondary fg-btn-sm">Batal</button>
                                        <button type="submit" class="fg-btn-primary fg-btn-sm">Kirim Balasan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <x-ui.kosong gambar="amplop" class="fg-card sm:[&>img]:hidden">Belum ada surat permohonan masuk.</x-ui.kosong>
        @endforelse
    </div>

    @if($suratList->hasPages())
        <div class="mt-4">{{ $suratList->links() }}</div>
    @endif
@endsection
