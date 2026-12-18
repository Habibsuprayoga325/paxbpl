@extends('layouts.app')

@section('judul', 'Arsip Dokumen')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Arsip Dokumen</h1>
        <p class="text-sm text-ink-600 mt-0.5">Penyimpanan dokumen resmi terverifikasi sesuai kewenangan {{ \App\Models\User::labelPeran($peran) }}.</p>
    </div>

    {{-- Tab Kategori --}}
    <div class="flex flex-wrap gap-2 mb-5 border-b border-line-200 pb-3">
        @foreach($tabs as $kode => $lbl)
            <a href="{{ route('arsip.index', ['tab' => $kode]) }}"
               class="px-3.5 py-1.5 rounded-md text-xs sm:text-sm font-semibold {{ $tab === $kode ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700 hover:bg-canvas' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    {{-- Filter Cari & Tahun --}}
    <form method="GET" action="{{ route('arsip.index') }}" class="bg-white border border-line-200 rounded-lg p-4 mb-5 grid sm:grid-cols-12 gap-3 items-center">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="sm:col-span-7">
            <input name="q" type="text" value="{{ $q }}" placeholder="Cari judul dokumen, komisariat, atau nama..."
                   class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
        </div>
        <div class="sm:col-span-3">
            <select name="tahun" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                <option value="">Semua Tahun</option>
                @foreach($daftarTahun as $th)
                    <option value="{{ $th }}" @selected((int) $tahun === (int) $th)>{{ $th }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 px-3 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">Filter</button>
            @if($q !== '' || $tahun > 0)
                <a href="{{ route('arsip.index', ['tab' => $tab]) }}" class="px-3 py-2 rounded-md border border-line-300 text-xs font-semibold flex items-center">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar Arsip --}}
    <div class="space-y-3">
        @forelse($paginated as $item)
            @if($item['tipe'] === 'lk1')
                @php($p = $item['pengajuan'])
                <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-line-200">
                        <div>
                            <div class="font-bold text-ink-950">{{ $item['judul'] }}</div>
                            <div class="text-xs text-ink-600 mt-0.5">{{ $item['sub'] }}</div>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <a href="{{ route('lk1.zip', $p) }}" class="px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">
                                Unduh Paket ZIP
                            </a>
                            @if($p->beritaAcaraBerkas)
                                <a href="{{ route('workspace.editor', ['jenis' => 'berita_acara', 'sumber' => 'pengajuan_lk1', 'id' => $p->id]) }}" class="px-3 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold">
                                    Berita Acara di Workspace
                                </a>
                                <a href="{{ route('berkas.dokumen', [$p->beritaAcaraBerkas, 'unduh' => 1]) }}" class="px-3 py-1.5 rounded-md border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">
                                    Unduh Berita Acara PDF
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($p->dokumenTahap as $d)
                            @if($d->berkas)
                                <a href="{{ route('berkas.dokumen', [$d->berkas, 'unduh' => 1]) }}" class="px-2.5 py-1 rounded border border-line-200 bg-canvas hover:bg-hmi-50 text-xs text-ink-800">
                                    T{{ $d->tahap }}: {{ $d->labelJenis() }}
                                </a>
                            @endif
                        @endforeach
                        @foreach($p->sk as $sk)
                            @if($sk->pdfBerkas)
                                <a href="{{ route('berkas.dokumen', [$sk->pdfBerkas, 'unduh' => 1]) }}" class="px-2.5 py-1 rounded border border-hmi-200 bg-hmi-50 text-xs font-semibold text-hmi-900">
                                    {{ $sk->labelJenis() }} (PDF)
                                </a>
                            @endif
                            @if(in_array($peran, ['super_admin', 'admin_bpl'], true))
                                <a href="{{ route('workspace.editor', ['jenis' => $sk->jenis === 'mot' ? 'sk_mot' : 'sk_screener', 'sumber' => 'sk_lk1', 'id' => $sk->id]) }}" class="px-2.5 py-1 rounded border border-line-300 bg-white hover:bg-canvas text-xs font-semibold text-ink-800">
                                    {{ $sk->labelJenis() }} (Workspace)
                                </a>
                            @endif
                            @if($sk->docxBerkas)
                                <a href="{{ route('berkas.dokumen', [$sk->docxBerkas, 'unduh' => 1]) }}" class="px-2.5 py-1 rounded border border-line-300 bg-canvas text-xs text-ink-800">
                                    {{ $sk->labelJenis() }} (Word)
                                </a>
                            @endif
                        @endforeach
                        @if($p->skKelulusanBerkas)
                            <a href="{{ route('berkas.dokumen', [$p->skKelulusanBerkas, 'unduh' => 1]) }}" class="px-2.5 py-1 rounded border border-hmi-200 bg-hmi-50 text-xs font-semibold text-hmi-900">
                                SK Kelulusan LK I
                            </a>
                        @endif
                    </div>
                </div>
            @else
                @php($berkas = $item['berkas'])
                <div class="bg-white border border-line-200 rounded-lg px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-ink-950 truncate">{{ $item['judul'] }}</div>
                        <div class="text-xs text-ink-600 mt-0.5">{{ $item['sub'] }} &middot; <span class="font-mono">{{ $berkas?->ukuranTerbaca() }}</span></div>
                    </div>
                    @if($berkas)
                        <div class="flex flex-wrap gap-2 shrink-0">
                            @if(! empty($item['workspace_url']))
                                <a href="{{ $item['workspace_url'] }}" class="px-3 py-1.5 rounded border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold">Workspace</a>
                            @endif
                            @if($berkas->mime === 'application/pdf')
                                <a href="{{ route('berkas.dokumen', $berkas) }}" target="_blank" class="px-3 py-1.5 rounded border border-line-300 bg-canvas hover:bg-hmi-50 text-xs font-semibold">Lihat</a>
                            @endif
                            <a href="{{ route('berkas.dokumen', [$berkas, 'unduh' => 1]) }}" class="px-3 py-1.5 rounded bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">Unduh</a>
                        </div>
                    @endif
                </div>
            @endif
        @empty
            <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">
                Belum ada arsip dokumen pada kategori ini.
            </div>
        @endforelse
    </div>

    @if($paginated->hasPages())
        <div class="mt-5">{{ $paginated->links() }}</div>
    @endif
@endsection
