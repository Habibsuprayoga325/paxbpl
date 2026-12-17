@extends('layouts.app')

@section('judul', 'Template SK BPL')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Template SK Master of Training &amp; Screener</h1>
        <p class="text-sm text-ink-600 mt-0.5">Unggah file Microsoft Word (<code class="font-mono">.docx</code>) sebagai dasar penerbitan SK otomatis saat Admin BPL memproses LK I di menu Tugas.</p>
    </div>

    <div class="grid md:grid-cols-2 gap-6 mb-6">
        @foreach([
            ['jenis' => 'mot', 'judul' => 'Template SK MoT (.docx)', 'berkas' => $berkasMot],
            ['jenis' => 'screener', 'judul' => 'Template SK Screener (.docx)', 'berkas' => $berkasScr],
        ] as $card)
            <div class="bg-white border border-line-200 rounded-lg p-6 space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-base text-ink-950">{{ $card['judul'] }}</h2>
                        <p class="text-xs text-ink-500 mt-0.5">
                            @if($card['berkas'])
                                Terpasang: <span class="font-mono text-hmi-800">{{ $card['berkas']->nama_asli }}</span> ({{ $card['berkas']->ukuranTerbaca() }})
                            @else
                                Belum ada template khusus — sistem memakai format baku BPL otomatis.
                            @endif
                        </p>
                    </div>
                    @if($card['berkas'])
                        <a href="{{ route('berkas.dokumen', [$card['berkas'], 'unduh' => 1]) }}" class="px-3 py-1 rounded border border-line-300 text-xs font-semibold shrink-0">Unduh</a>
                    @endif
                </div>

                <form method="POST" action="{{ route('template-sk.simpan') }}" enctype="multipart/form-data" class="space-y-3 pt-3 border-t border-line-200">
                    @csrf
                    <input type="hidden" name="jenis" value="{{ $card['jenis'] }}">
                    <input name="template" type="file" accept=".docx" required class="w-full text-xs text-ink-700 border border-line-300 rounded-md p-2">
                    <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                        Simpan Template Word
                    </button>
                </form>
            </div>
        @endforeach
    </div>

    <div class="bg-white border border-line-200 rounded-lg p-5">
        <h3 class="text-sm font-bold text-ink-950">Variabel Placeholder yang Didukung di Template Word (.docx)</h3>
        <p class="text-xs text-ink-600 mt-1">Tulis penanda berikut di dalam file <code class="font-mono">.docx</code> agar terisi otomatis saat SK diterbitkan:</p>
        <div class="mt-3 flex flex-wrap gap-2 font-mono text-xs">
            @foreach(['${NOMOR_SK}', '${KOMISARIAT}', '${TANGGAL_MULAI}', '${TANGGAL_SELESAI}', '${TEMPAT}', '${KOORDINATOR}', '${DAFTAR_TIM}', '${TANGGAL_TERBIT}'] as $ph)
                <span class="px-2.5 py-1 rounded bg-canvas border border-line-200 text-hmi-900">{{ $ph }}</span>
            @endforeach
        </div>
    </div>
@endsection
