@extends('layouts.app')

@section('judul', 'Workspace Dokumen Resmi')

@section('konten')
    {{-- Header Halaman Institusional Bersih (Anti-AI-Slop) --}}
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Workspace Dokumen</h1>
            <p class="text-sm text-ink-600 mt-0.5">
                Pengaturan Kop Surat (PA &amp; BPL), Header Terkunci &amp; Preset Footer, serta editor dokumen resmi kertas Legal (SK MoT, SK Screener, Surat Mandat, &amp; Berita Acara).
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
               class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">
                Buka Studio Header &amp; Footer
            </a>
        </div>
    </div>

    {{-- Tab Navigasi Datar --}}
    <div class="border-b border-line-200 mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1 -mb-px">
            @foreach([
                'cover' => 'Format Baku (4 Jenis)',
                'indeks' => 'Indeks Dokumen ('.$indeksDokumen->count().')',
                'kop_surat' => 'Kop Surat (PA & BPL)',
                'header_footer' => 'Header Kunci & Preset Footer',
            ] as $kodeT => $lblT)
                <a href="{{ route('workspace.index', ['tampilan' => $kodeT]) }}"
                   class="px-3.5 py-2.5 text-xs font-semibold border-b-2 {{ $tampilan === $kodeT ? 'border-hmi-700 text-hmi-800' : 'border-transparent text-ink-600 hover:text-ink-950 hover:border-line-300' }}">
                    {{ $lblT }}
                </a>
            @endforeach
        </div>
        <span class="text-xs text-ink-500 pb-2 hidden md:inline">
            @if($tampilan === 'cover')
                Header terkunci · editor penuh aktif untuk Super Admin, Admin PA, &amp; Admin BPL
            @elseif($tampilan === 'indeks')
                {{ $indeksDokumen->count() }} dokumen nyata siap ditinjau &amp; diekspor PDF/CSV
            @elseif($tampilan === 'kop_surat')
                Konfigurasi terpisah Bidang PA dan BPL
            @endif
        </span>
    </div>

    {{-- ================= MODE 1: COVER (4 KARTU MINIATUR KERTAS) ================= --}}
    @if($tampilan === 'cover')
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($kartuDokumen as $kd)
                @php
                    $isPaDefault = $kd['jenis'] === 'surat_mandat';
                    $kopCard = $isPaDefault ? $kopPa : $kopBpl;
                @endphp
                <div class="bg-white border border-line-200 rounded-lg overflow-hidden flex flex-col">
                    <div class="p-5 flex-1 flex flex-col items-center text-center bg-white border-b border-line-200" style="min-height: 290px;">
                        <div class="w-full flex items-center justify-between text-[10px] font-bold uppercase tracking-wider mb-3">
                            <span class="px-2 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800">{{ $kd['label'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-canvas border border-line-200 text-ink-600">{{ $isPaDefault ? 'Kop PA' : 'Kop BPL' }}</span>
                        </div>

                        <div class="font-bold text-xs text-ink-950 uppercase leading-snug mt-1" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                            {{ $kd['judul_cover'] }}
                        </div>

                        <div class="my-5">
                            @if(! empty($kopCard['logo_base64']))
                                <img src="{{ $kopCard['logo_base64'] }}" alt="Logo" class="object-contain mx-auto" style="width: 64px; height: 64px;">
                            @else
                                <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo HMI BPL" class="object-contain mx-auto" style="width: 64px; height: 64px;">
                            @endif
                        </div>

                        <div class="text-[11px] font-mono text-ink-600">{{ $kd['nomor'] }}</div>
                        <div class="mt-auto pt-4 text-[10px] text-ink-500 uppercase leading-tight">
                            {{ $kopCard['baris1'] ?? $hf['baris1'] }}<br>
                            {{ $kopCard['baris2'] ?? $hf['baris2'] }}
                        </div>
                    </div>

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

        {{-- Ringkasan Status Kop Surat PA & BPL + Header Terkunci --}}
        <div class="mt-6 bg-white border border-line-200 rounded-lg p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="text-xs text-ink-600 space-y-1">
                <div class="font-bold text-ink-950 text-sm">Status Kop Surat (PA &amp; BPL), Header Terkunci, &amp; Preset Footer</div>
                <div>
                    Kop PA: <strong class="text-hmi-800">{{ $kopPa['baris3'] ?? 'Bidang PA' }}</strong> &middot;
                    Kop BPL: <strong class="text-hmi-800">{{ $kopBpl['baris3'] ?? 'BPL' }}</strong>
                </div>
                <div>
                    Kop Surat: <strong class="text-hmi-800">{{ $hf['tampilkan_kop'] ? 'Aktif' : 'Nonaktif' }}</strong> &middot;
                    Bismillah: <strong class="text-hmi-800">{{ $hf['bismillah_base64'] ? 'Gambar Kaligrafi Terpasang' : ($hf['tampilkan_bismillah'] ? 'Teks Standar' : 'Nonaktif') }}</strong> &middot;
                    Preset Stempel: <strong class="{{ $hf['stempel_base64'] ? 'text-hmi-800' : 'text-gold-700' }}">{{ $hf['stempel_base64'] ? 'Terpasang' : 'Belum diunggah' }}</strong> &middot;
                    Preset TTD: <strong class="{{ ($hf['ttd_ketua_base64'] && $hf['ttd_sekretaris_base64']) ? 'text-hmi-800' : 'text-gold-700' }}">{{ ($hf['ttd_ketua_base64'] ? '1' : '0') + ($hf['ttd_sekretaris_base64'] ? '1' : '0') }}/2 Terpasang</strong>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="{{ route('workspace.index', ['tampilan' => 'kop_surat']) }}"
                   class="px-4 py-2 rounded-md border border-hmi-200 bg-hmi-50 hover:bg-hmi-100 text-hmi-900 text-xs font-semibold">
                    Kelola Kop Surat (PA &amp; BPL) &rarr;
                </a>
                <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
                   class="px-4 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold">
                    Studio Header &amp; Preset Footer &rarr;
                </a>
            </div>
        </div>

    {{-- ================= MODE 2: KOP SURAT (BIDANG PA & BPL) ================= --}}
    @elseif($tampilan === 'kop_surat')
        @php
            $daftarBidangKop = [
                'pa' => [
                    'kode' => 'pa',
                    'judul' => 'Kop Surat Bidang PA',
                    'sub' => 'Digunakan otomatis pada Surat Mandat LK II / LK III & Berita Acara agenda Bidang Pembinaan Anggota.',
                    'data' => $kopPa,
                    'berkas' => $berkasKopPa,
                ],
                'bpl' => [
                    'kode' => 'bpl',
                    'judul' => 'Kop Surat BPL',
                    'sub' => 'Digunakan otomatis pada SK MoT, SK Screener, Surat Mandat SC, Berita Acara LK I, & agenda BPL.',
                    'data' => $kopBpl,
                    'berkas' => $berkasKopBpl,
                ],
            ];
        @endphp

        <div class="grid lg:grid-cols-2 gap-6">
            @foreach($daftarBidangKop as $bk)
                @php
                    $k = $bk['data'];
                    $berkasDocx = $bk['berkas'];
                @endphp
                <div class="bg-white border border-line-200 rounded-lg overflow-hidden flex flex-col">
                    <div class="px-5 py-4 bg-canvas border-b border-line-200 flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-bold text-ink-950">{{ $bk['judul'] }}</h2>
                                <span class="px-2 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800 text-[10.5px] font-bold uppercase">{{ strtoupper($bk['kode']) }}</span>
                            </div>
                            <p class="text-xs text-ink-600 mt-0.5">{{ $bk['sub'] }}</p>
                        </div>
                        <a href="{{ route('workspace.index', ['tampilan' => 'header_footer', 'kop' => $bk['kode']]) }}"
                           class="px-2.5 py-1.5 rounded-md border border-line-300 bg-white hover:bg-hmi-50 text-hmi-900 text-[11px] font-semibold shrink-0">
                            Buka di Studio Header &rarr;
                        </a>
                    </div>

                    <div class="p-5 space-y-4 flex-1">
                        {{-- Live Preview Miniatur Kop Surat --}}
                        <div class="rounded-md border border-line-200 bg-white p-4">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-ink-500 mb-2">Pratinjau Kop {{ strtoupper($bk['kode']) }}</div>
                            <div class="flex items-center gap-3 pb-2">
                                @if(! empty($k['logo_base64']))
                                    <img src="{{ $k['logo_base64'] }}" alt="Logo {{ strtoupper($bk['kode']) }}"
                                         style="position: relative; left: {{ round(((int) ($k['logo_x'] ?? 0)) * 0.6) }}px; top: {{ round(((int) ($k['logo_y'] ?? 0)) * 0.6) }}px; z-index: {{ ((int) ($k['logo_z'] ?? 10)) === 1 ? 1 : 10 }}; width: {{ min(72, (int) ($k['logo_width'] ?? 58)) }}px; height: {{ min(72, (int) ($k['logo_height'] ?? 58)) }}px; object-fit: contain; flex-shrink: 0;">
                                @endif
                                <div class="flex-1 text-center min-w-0" style="position: relative; z-index: 5;">
                                    @if(! empty($k['kop_html']))
                                        <div class="text-xs leading-snug">{!! $k['kop_html'] !!}</div>
                                    @else
                                        <div class="text-xs font-extrabold text-hmi-900 leading-tight">{{ $k['baris1'] ?? '-' }}</div>
                                        <div class="text-[11px] font-bold text-ink-950 leading-tight mt-0.5">{{ $k['baris2'] ?? '-' }}</div>
                                        <div class="text-[10.5px] font-bold text-ink-800 leading-tight mt-0.5">{{ $k['baris3'] ?? '-' }}</div>
                                        <div class="text-[9.5px] text-ink-500 mt-1">{{ $k['alamat'] ?? '-' }} &middot; {{ $k['kontak'] ?? '-' }}</div>
                                    @endif
                                </div>
                                <div style="width: {{ min(20, (int) ($k['logo_width'] ?? 58)) }}px; flex-shrink: 0;"></div>
                            </div>
                            @php
                                $gGaya = $k['garis_gaya'] ?? 'tebal_tipis';
                                $gWarna = $k['garis_warna'] ?? '#000000';
                                $gAtas = (int) ($k['garis_atas_px'] ?? 3);
                                $gBawah = (int) ($k['garis_bawah_px'] ?? 1);
                                $gJarak = (int) ($k['garis_jarak_px'] ?? 2);
                                $gKiri = (int) ($k['garis_kiri_px'] ?? 0);
                                $gLebar = (int) ($k['garis_lebar_pct'] ?? 100);
                            @endphp
                            @if($gGaya !== 'tanpa')
                                <div style="margin-top: 4px; margin-left: {{ $gKiri }}px; width: {{ $gLebar }}%;">
                                    @if($gGaya === 'tebal_tipis')
                                        <div style="border-top: {{ $gAtas }}px solid {{ $gWarna }}; height: 0;"></div>
                                        @if($gBawah > 0)<div style="border-top: {{ $gBawah }}px solid {{ $gWarna }}; margin-top: {{ $gJarak }}px; height: 0;"></div>@endif
                                    @elseif($gGaya === 'ganda')
                                        <div style="border-top: {{ max(3, $gAtas) }}px double {{ $gWarna }}; height: 0;"></div>
                                    @else
                                        <div style="border-top: {{ $gAtas }}px solid {{ $gWarna }}; height: 0;"></div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Form Edit Kop Surat --}}
                        <form method="POST" action="{{ route('workspace.kop-surat') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                            @csrf
                            <input type="hidden" name="bidang" value="{{ $bk['kode'] }}">

                            <div>
                                <label class="block font-semibold text-ink-800 mb-1">Baris 1 (Nama Organisasi)</label>
                                <input type="text" name="baris1" value="{{ $k['baris1'] ?? '' }}" required
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-xs text-ink-950 focus:border-hmi-700 outline-none">
                            </div>
                            <div>
                                <label class="block font-semibold text-ink-800 mb-1">Baris 2 (Tingkat Cabang)</label>
                                <input type="text" name="baris2" value="{{ $k['baris2'] ?? '' }}" required
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-xs text-ink-950 focus:border-hmi-700 outline-none">
                            </div>
                            <div>
                                <label class="block font-semibold text-ink-800 mb-1">Baris 3 (Bidang / Lembaga)</label>
                                <input type="text" name="baris3" value="{{ $k['baris3'] ?? '' }}" required
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-xs text-ink-950 focus:border-hmi-700 outline-none">
                            </div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-ink-800 mb-1">Alamat Sekretariat</label>
                                    <input type="text" name="alamat" value="{{ $k['alamat'] ?? '' }}" required
                                           class="w-full rounded-md border border-line-300 px-3 py-2 text-xs text-ink-950 focus:border-hmi-700 outline-none">
                                </div>
                                <div>
                                    <label class="block font-semibold text-ink-800 mb-1">Kontak / Email</label>
                                    <input type="text" name="kontak" value="{{ $k['kontak'] ?? '' }}" required
                                           class="w-full rounded-md border border-line-300 px-3 py-2 text-xs text-ink-950 focus:border-hmi-700 outline-none">
                                </div>
                            </div>

                            <div class="grid sm:grid-cols-3 gap-3 pt-2 border-t border-line-200">
                                <div class="sm:col-span-1">
                                    <label class="block font-semibold text-ink-800 mb-1">Logo Kop (PNG/JPG)</label>
                                    <input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp"
                                           class="w-full text-[11px] text-ink-600 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border file:border-line-300 file:bg-canvas file:text-ink-800 file:font-semibold">
                                    @if(! empty($k['logo_berkas_id']))
                                        <label class="inline-flex items-center gap-1.5 mt-1.5 text-[11px] text-danger-700 cursor-pointer">
                                            <input type="checkbox" name="hapus_logo" value="1">
                                            <span>Kembalikan logo bawaan</span>
                                        </label>
                                    @endif
                                </div>
                                <div>
                                    <label class="block font-semibold text-ink-800 mb-1">Lebar Logo (px)</label>
                                    <input type="number" name="logo_width" min="28" max="180" value="{{ (int) ($k['logo_width'] ?? 58) }}"
                                           class="w-full rounded-md border border-line-300 px-2.5 py-1.5 font-mono text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-ink-800 mb-1">Tinggi Logo (px)</label>
                                    <input type="number" name="logo_height" min="28" max="180" value="{{ (int) ($k['logo_height'] ?? 58) }}"
                                           class="w-full rounded-md border border-line-300 px-2.5 py-1.5 font-mono text-xs">
                                </div>
                            </div>

                            <div class="pt-2 border-t border-line-200">
                                <label class="block font-semibold text-ink-800 mb-1">File Kop Surat Resmi (.docx, opsional)</label>
                                <input type="file" name="berkas_kop" accept=".docx"
                                       class="w-full text-[11px] text-ink-600 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border file:border-line-300 file:bg-canvas file:text-ink-800 file:font-semibold">
                                @if($berkasDocx)
                                    <div class="mt-1.5 flex items-center justify-between text-[11px] text-hmi-800 bg-hmi-50 border border-hmi-200 rounded px-2.5 py-1">
                                        <span class="truncate">Terpasang: <strong>{{ $berkasDocx->nama_asli }}</strong></span>
                                        <a href="{{ route('berkas.unduh', $berkasDocx) }}" class="underline font-semibold shrink-0 ml-2">Unduh .docx</a>
                                    </div>
                                @endif
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                    Simpan {{ $bk['judul'] }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

    {{-- ================= MODE 3: INDEKS DOKUMEN NYATA ================= --}}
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
