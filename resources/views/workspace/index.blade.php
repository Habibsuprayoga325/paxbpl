@extends('layouts.app')

@section('judul', 'Workspace Dokumen Resmi')

@section('konten')
    {{-- Banner Header Workspace Institusional (Hijau HMI Solid) --}}
    <div class="rounded-lg bg-hmi-900 text-white p-6 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider" style="color: rgba(255,255,255,0.75);">Super Admin &middot; Studio Dokumen Resmi</div>
            <h1 class="text-2xl font-bold tracking-tight mt-1">Workspace Dokumen</h1>
            <p class="text-xs sm:text-sm mt-1" style="color: rgba(255,255,255,0.85);">
                Atur format baku kanvas ala Microsoft Word (kertas Legal, font Tahoma, margin, tabel, gambar, grafik, rumus, referensi, &amp; revisi), kunci Header Kop Surat, pratinjau kertas Legal, dan ekspor PDF/CSV untuk SK MoT, SK Screener, Surat Mandat, dan Berita Acara.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
               class="px-4 py-2 rounded-md text-xs font-semibold {{ $tampilan === 'header_footer' ? 'bg-white text-hmi-900' : 'bg-hmi-800 hover:bg-hmi-700 text-white' }}"
               style="border: 1px solid rgba(255,255,255,0.28);">
                Header Kunci &amp; Preset Footer
            </a>
        </div>
    </div>

    {{-- Bar Navigasi Mode (Cover | Indeks | Header & Footer) --}}
    <div class="bg-white border border-line-200 rounded-lg px-5 py-3.5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="font-bold text-sm text-ink-950">
                @if($tampilan === 'cover')
                    Dokumen Resmi Organisasi
                @elseif($tampilan === 'indeks')
                    Indeks Dokumen Nyata Sistem
                @else
                    Pengaturan Header &amp; Footer Terkunci
                @endif
            </div>
            <div class="text-xs text-ink-500">
                @if($tampilan === 'cover')
                    4 jenis dokumen utama (Header terkunci; isi, Footer, &amp; tata letak bebas diatur Super Admin)
                @elseif($tampilan === 'indeks')
                    {{ $indeksDokumen->count() }} dokumen terbaru siap ditinjau, dirapikan, dan diekspor ke PDF/CSV
                @else
                    Tersinkron otomatis dengan menu Kop Surat resmi
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-1.5">
            @foreach(['cover' => 'Cover (4 Jenis)', 'indeks' => 'Indeks Dokumen ('.$indeksDokumen->count().')', 'header_footer' => 'Header Kunci & Preset Footer'] as $kodeT => $lblT)
                <a href="{{ route('workspace.index', ['tampilan' => $kodeT]) }}"
                   class="px-3.5 py-1.5 rounded-md text-xs font-semibold {{ $tampilan === $kodeT ? 'bg-hmi-700 text-white' : 'bg-canvas border border-line-200 text-ink-800 hover:bg-hmi-50' }}">
                    {{ $lblT }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- ================= MODE 1: COVER (4 KARTU MINIATUR KERTAS ALA SIMBA) ================= --}}
    @if($tampilan === 'cover')
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($kartuDokumen as $kd)
                <div class="bg-white border border-line-200 rounded-lg overflow-hidden flex flex-col">
                    {{-- Pratinjau Miniatur Lembar A4 --}}
                    <div class="p-5 flex-1 flex flex-col items-center text-center bg-white border-b border-line-200" style="min-height: 290px;">
                        <div class="w-full flex items-center justify-between text-[10px] font-bold uppercase tracking-wider mb-3">
                            <span class="px-2 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800">{{ $kd['label'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-canvas border border-line-200 text-ink-600">Header Kunci &middot; Footer Bebas</span>
                        </div>

                        <div class="font-bold text-xs text-ink-950 uppercase leading-snug mt-1" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                            {{ $kd['judul_cover'] }}
                        </div>

                        <div class="my-5">
                            <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo HMI BPL" class="object-contain mx-auto" style="width: 64px; height: 64px;">
                        </div>

                        <div class="text-[11px] font-mono text-ink-600">{{ $kd['nomor'] }}</div>
                        <div class="mt-auto pt-4 text-[10px] text-ink-500 uppercase leading-tight">
                            {{ $hf['baris1'] }}<br>
                            {{ $hf['baris2'] }}
                        </div>
                    </div>

                    {{-- Footer Kartu Cover --}}
                    <div class="px-4 py-3 bg-canvas flex items-center justify-between gap-2">
                        <div class="text-[11px] text-ink-600 min-w-0 truncate">
                            @if($kd['updated_at'])
                                Diubah {{ $kd['updated_at']->diffForHumans() }}
                            @else
                                Format bawaan siap pakai
                            @endif
                        </div>
                        <a href="{{ route('workspace.editor', ['jenis' => $kd['jenis']]) }}"
                           class="px-3.5 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold shrink-0">
                            Buka &rarr;
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Ringkasan Status Header Terkunci & Preset Footer --}}
        <div class="mt-6 bg-white border border-line-200 rounded-lg p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="text-xs text-ink-600 space-y-1">
                <div class="font-bold text-ink-950 text-sm">Status Header Terkunci &amp; Preset Footer Dokumen</div>
                <div>
                    Kop Surat: <strong class="text-hmi-800">{{ $hf['tampilkan_kop'] ? 'Aktif' : 'Nonaktif' }}</strong> &middot;
                    Bismillah: <strong class="text-hmi-800">{{ $hf['bismillah_base64'] ? 'Gambar Kaligrafi Terpasang' : ($hf['tampilkan_bismillah'] ? 'Teks Standar' : 'Nonaktif') }}</strong> &middot;
                    Preset Stempel: <strong class="{{ $hf['stempel_base64'] ? 'text-hmi-800' : 'text-gold-700' }}">{{ $hf['stempel_base64'] ? 'Terpasang' : 'Belum diunggah' }}</strong> &middot;
                    Preset TTD Ketua &amp; Sekretaris: <strong class="{{ ($hf['ttd_ketua_base64'] && $hf['ttd_sekretaris_base64']) ? 'text-hmi-800' : 'text-gold-700' }}">{{ ($hf['ttd_ketua_base64'] ? '1' : '0') + ($hf['ttd_sekretaris_base64'] ? '1' : '0') }}/2 Terpasang</strong>
                </div>
            </div>
            <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
               class="px-4 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold shrink-0 w-fit">
                Kelola Header &amp; Preset Footer &rarr;
            </a>
        </div>

    {{-- ================= MODE 2: INDEKS DOKUMEN NYATA ================= --}}
    @else
        <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Jenis</th>
                            <th class="px-4 py-3 font-semibold">Dokumen</th>
                            <th class="px-4 py-3 font-semibold">Tanggal</th>
                            <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200 text-xs">
                        @forelse($indeksDokumen as $item)
                            <tr class="hover:bg-canvas">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold">
                                        {{ $item['label_jenis'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-sm text-ink-950">{{ $item['judul'] }}</div>
                                    <div class="text-ink-500 mt-0.5">{{ $item['sub'] }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-ink-600 whitespace-nowrap">
                                    {{ $item['tanggal']?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ $item['url'] }}"
                                       class="inline-block px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">
                                        Buka di Workspace &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-ink-500">
                                    Belum ada dokumen nyata (SK, Surat Mandat, atau Berita Acara) di sistem. Anda tetap dapat mengatur 4 format baku melalui tab <strong>Cover</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
