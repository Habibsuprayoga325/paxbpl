@extends('layouts.app')

@section('judul', 'Arsip Dokumen')

@section('konten')
    <div class="mb-5">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/3d/map.webp') }}" alt="" class="fg-gambar-kepala">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Arsip Dokumen</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">Penyimpanan dokumen resmi terverifikasi sesuai kewenangan {{ \App\Models\User::labelPeran($peran) }}.</p>
            </div>
        </div>
    </div>

    {{-- Tab Kategori --}}
    <div class="fg-tabs mb-5">
        @foreach($tabs as $kode => $lbl)
            <a href="{{ route('arsip.index', ['tab' => $kode]) }}"
               class="fg-tab {{ $tab === $kode ? 'aktif' : '' }}" @if($tab === $kode) aria-current="page" @endif>
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    {{-- Filter Cari & Tahun --}}
    <form method="GET" action="{{ route('arsip.index') }}" class="fg-card p-4 mb-5 grid grid-cols-2 sm:grid-cols-12 gap-3 items-center">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="col-span-2 sm:col-span-7">
            <input aria-label="Cari judul dokumen, komisariat, atau nama" name="q" type="text" value="{{ $q }}" placeholder="Cari judul dokumen, komisariat, atau nama..."
                   class="fg-input">
        </div>
        <div class="col-span-2 sm:col-span-3">
            <select aria-label="Tahun" name="tahun" class="fg-input">
                <option value="">Semua Tahun</option>
                @foreach($daftarTahun as $th)
                    <option value="{{ $th }}" @selected((int) $tahun === (int) $th)>{{ $th }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-span-2 sm:col-span-2 flex gap-2">
            <button type="submit" class="fg-btn-primary flex-1">Filter</button>
            @if($q !== '' || $tahun > 0)
                <a href="{{ route('arsip.index', ['tab' => $tab]) }}" class="fg-btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar Arsip --}}
    <div class="space-y-3">
        @forelse($paginated as $item)
            @if($item['tipe'] === 'lk1')
                @php
                    $p = $item['pengajuan'];
                    $dokPengajuan = $p->dokumenTahap->filter(fn ($d) => $d->berkas !== null)->sortBy(['tahap', 'id'])->values();
                    $jumlahBerkas = $dokPengajuan->count()
                        + $p->sk->filter(fn ($sk) => $sk->pdfBerkas || $sk->docxBerkas)->count()
                        + ($p->skKelulusanBerkas ? 1 : 0)
                        + ($p->beritaAcaraBerkas ? 1 : 0);
                @endphp
                <div class="fg-card p-4 sm:p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-line-200">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-bold text-ink-950 text-base">{{ $item['judul'] }}</h2>
                                <span class="fg-status {{ $p->status === 'selesai' ? 'berhasil' : 'netral' }}">{{ $p->labelStatus() }}</span>
                                <span class="text-xs text-ink-500 tabular-nums">{{ $jumlahBerkas }} dokumen</span>
                            </div>
                            <div class="text-[13px] text-ink-600 mt-0.5">{{ $item['sub'] }}</div>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <a href="{{ route('lk1.zip', $p) }}" class="fg-btn-primary fg-btn-sm">
                                Unduh Paket ZIP
                            </a>
                            @if($p->beritaAcaraBerkas)
                                <a href="{{ route('workspace.editor', ['jenis' => 'berita_acara', 'sumber' => 'pengajuan_lk1', 'id' => $p->id, 'kembali' => route('arsip.index', ['tab' => 'lk1'], false)]) }}" class="fg-btn-secondary fg-btn-sm">
                                    Berita Acara di Workspace
                                </a>
                                <a href="{{ route('berkas.dokumen', $p->beritaAcaraBerkas) }}" data-pdf-preview data-pdf-judul="Berita Acara LK I — {{ $p->komisariat?->namaSingkat() }}" class="fg-btn-secondary fg-btn-sm">
                                    Berita Acara PDF
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Kelompok 1: Dokumen Pengajuan & Rakor (Tabel / Kartu Ringkas Terkelompok) --}}
                    @if($dokPengajuan->isNotEmpty())
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-ink-500 mb-2">Dokumen Pengajuan &amp; Rakor ({{ $dokPengajuan->count() }})</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @foreach($dokPengajuan as $d)
                                    <div class="fg-tile p-3 flex items-center justify-between gap-2.5">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="inline-flex items-center rounded-md bg-hmi-50 px-1.5 py-0.5 text-xs font-semibold text-hmi-800 shrink-0">T{{ $d->tahap }}</span>
                                                <span class="text-sm font-medium text-ink-950 truncate" title="{{ $d->labelJenis() }}">{{ $d->labelJenis() }}</span>
                                            </div>
                                            <div class="text-xs text-ink-500 mt-1 tabular-nums">PDF &middot; {{ $d->berkas->ukuranTerbaca() }}</div>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <a href="{{ route('berkas.dokumen', $d->berkas) }}" data-pdf-preview data-pdf-judul="Tahap {{ $d->tahap }}: {{ $d->labelJenis() }}" class="fg-btn-secondary fg-btn-sm">Lihat</a>
                                            <a href="{{ route('berkas.dokumen', [$d->berkas, 'unduh' => 1]) }}" class="fg-btn-secondary fg-btn-sm" aria-label="Unduh {{ $d->labelJenis() }}">Unduh</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Kelompok 2: SK Resmi BPL & Kelulusan --}}
                    @if($p->sk->isNotEmpty() || $p->skKelulusanBerkas)
                        <div class="pt-3 border-t border-line-200">
                            <div class="text-xs font-semibold uppercase tracking-wide text-ink-500 mb-2">Surat Keputusan (SK BPL &amp; Kelulusan)</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @foreach($p->sk as $sk)
                                    <div class="fg-tile p-3 flex flex-col justify-between gap-2">
                                        <div>
                                            <div class="text-sm font-semibold text-ink-950">{{ $sk->labelJenis() }}</div>
                                            <div class="text-xs text-ink-500 mt-0.5 font-mono truncate">{{ $sk->nomor }}</div>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($sk->pdfBerkas)
                                                <a href="{{ route('berkas.dokumen', $sk->pdfBerkas) }}" data-pdf-preview data-pdf-judul="{{ $sk->labelJenis() }} (PDF)" class="fg-btn-secondary text-hmi-800 fg-btn-sm">Lihat PDF</a>
                                            @endif
                                            @if($sk->docxBerkas)
                                                <a href="{{ route('berkas.dokumen', [$sk->docxBerkas, 'unduh' => 1]) }}" class="fg-btn-secondary fg-btn-sm">Unduh Word</a>
                                            @endif
                                            @if(in_array($peran, ['super_admin', 'admin_bpl'], true))
                                                <a href="{{ route('workspace.editor', ['jenis' => $sk->jenis === 'mot' ? 'sk_mot' : 'sk_screener', 'sumber' => 'sk_lk1', 'id' => $sk->id, 'kembali' => route('arsip.index', ['tab' => 'lk1'], false)]) }}" class="fg-btn-secondary fg-btn-sm">Workspace</a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                                @if($p->skKelulusanBerkas)
                                    <div class="fg-tile p-3 flex flex-col justify-between gap-2">
                                        <div>
                                            <div class="text-sm font-semibold text-hmi-800">SK Kelulusan LK I</div>
                                            <div class="text-xs text-ink-500 mt-0.5 tabular-nums">PDF &middot; {{ $p->skKelulusanBerkas->ukuranTerbaca() }}</div>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <a href="{{ route('berkas.dokumen', $p->skKelulusanBerkas) }}" data-pdf-preview data-pdf-judul="SK Kelulusan LK I — {{ $p->komisariat?->namaSingkat() }}" class="fg-btn-secondary text-hmi-800 fg-btn-sm">Lihat PDF</a>
                                            <a href="{{ route('berkas.dokumen', [$p->skKelulusanBerkas, 'unduh' => 1]) }}" class="fg-btn-secondary fg-btn-sm">Unduh</a>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            @else
                @php($berkas = $item['berkas'])
                <div class="fg-card px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-ink-950 truncate">{{ $item['judul'] }}</div>
                        <div class="text-[13px] text-ink-600 mt-0.5">{{ $item['sub'] }} &middot; <span class="tabular-nums">{{ $berkas?->ukuranTerbaca() }}</span></div>
                    </div>
                    @if($berkas)
                        <div class="flex flex-wrap gap-2 shrink-0">
                            @if(! empty($item['workspace_url']))
                                <a href="{{ $item['workspace_url'] }}" class="fg-btn-secondary fg-btn-sm">Workspace</a>
                            @endif
                            @if($berkas->mime === 'application/pdf')
                                <a href="{{ route('berkas.dokumen', $berkas) }}" data-pdf-preview data-pdf-judul="{{ $item['judul'] }}" class="fg-btn-secondary fg-btn-sm">Lihat</a>
                            @endif
                            <a href="{{ route('berkas.dokumen', [$berkas, 'unduh' => 1]) }}" class="fg-btn-primary fg-btn-sm">Unduh</a>
                        </div>
                    @endif
                </div>
            @endif
        @empty
            <x-ui.kosong gambar="map" class="fg-card sm:[&>img]:hidden">Belum ada arsip dokumen pada kategori ini.</x-ui.kosong>
        @endforelse
    </div>

    @if($paginated->hasPages())
        <div class="mt-5">{{ $paginated->links() }}</div>
    @endif
@endsection
