@extends('layouts.app')

@section('judul', 'Workspace Dokumen Resmi')

@section('konten')
    {{-- Banner Header Workspace Institusional (Hijau HMI Solid) --}}
    <div class="rounded-lg bg-hmi-900 text-white p-6 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider" style="color: rgba(255,255,255,0.75);">Super Admin &middot; Studio Dokumen Terkunci</div>
            <h1 class="text-2xl font-bold tracking-tight mt-1">Workspace Dokumen</h1>
            <p class="text-xs sm:text-sm mt-1" style="color: rgba(255,255,255,0.85);">
                Atur format baku, kunci Header &amp; Footer resmi (Kop, Bismillah, Stempel, TTD), pratinjau kertas A4, dan ekspor PDF/CSV untuk SK MoT, SK Screener, Surat Mandat, dan Berita Acara.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
               class="px-4 py-2 rounded-md text-xs font-semibold {{ $tampilan === 'header_footer' ? 'bg-white text-hmi-900' : 'bg-hmi-800 hover:bg-hmi-700 text-white' }}"
               style="border: 1px solid rgba(255,255,255,0.28);">
                Atur Header &amp; Footer Terkunci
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
                    4 jenis dokumen utama (Header &amp; Footer otomatis dikunci di seluruh editor)
                @elseif($tampilan === 'indeks')
                    {{ $indeksDokumen->count() }} dokumen terbaru siap ditinjau, dirapikan, dan diekspor ke PDF/CSV
                @else
                    Tersinkron otomatis dengan menu Kop Surat resmi
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-1.5">
            @foreach(['cover' => 'Cover (4 Jenis)', 'indeks' => 'Indeks Dokumen ('.$indeksDokumen->count().')', 'header_footer' => 'Header & Footer Terkunci'] as $kodeT => $lblT)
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
                            <span class="px-2 py-0.5 rounded bg-canvas border border-line-200 text-ink-600">Header/Footer Kunci</span>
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

        {{-- Ringkasan Status Header & Footer Terkunci --}}
        <div class="mt-6 bg-white border border-line-200 rounded-lg p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="text-xs text-ink-600 space-y-1">
                <div class="font-bold text-ink-950 text-sm">Status Kunci Header &amp; Footer Dokumen</div>
                <div>
                    Kop Surat: <strong class="text-hmi-800">{{ $hf['tampilkan_kop'] ? 'Aktif' : 'Nonaktif' }}</strong> &middot;
                    Bismillah: <strong class="text-hmi-800">{{ $hf['bismillah_base64'] ? 'Gambar Kaligrafi Terpasang' : ($hf['tampilkan_bismillah'] ? 'Teks Standar' : 'Nonaktif') }}</strong> &middot;
                    Stempel: <strong class="{{ $hf['stempel_base64'] ? 'text-hmi-800' : 'text-gold-700' }}">{{ $hf['stempel_base64'] ? 'Terpasang' : 'Belum diunggah' }}</strong> &middot;
                    TTD Ketua &amp; Sekretaris: <strong class="{{ ($hf['ttd_ketua_base64'] && $hf['ttd_sekretaris_base64']) ? 'text-hmi-800' : 'text-gold-700' }}">{{ ($hf['ttd_ketua_base64'] ? '1' : '0') + ($hf['ttd_sekretaris_base64'] ? '1' : '0') }}/2 Terpasang</strong>
                </div>
            </div>
            <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
               class="px-4 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold shrink-0 w-fit">
                Kelola Header &amp; Footer &rarr;
            </a>
        </div>

    {{-- ================= MODE 2: INDEKS DOKUMEN NYATA ================= --}}
    @elseif($tampilan === 'indeks')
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

    {{-- ================= MODE 3: PENGATURAN HEADER & FOOTER TERKUNCI ================= --}}
    @else
        <form method="POST" action="{{ route('workspace.header-footer') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="grid lg:grid-cols-2 gap-6">
                {{-- Header Terkunci (Sinkron Kop Surat) --}}
                <div class="bg-white border border-line-200 rounded-lg p-5 space-y-4">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-hmi-900">1. Header Terkunci (Kop Surat &amp; Bismillah)</h2>
                        <p class="text-xs text-ink-600 mt-0.5">Otomatis tersinkron dua arah dengan menu <a href="{{ route('kop.index') }}" class="text-hmi-700 font-semibold underline">Kop Surat</a> dan terkunci di atas seluruh dokumen Workspace.</p>
                    </div>

                    <div class="flex flex-wrap gap-4 pt-1">
                        <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer">
                            <input type="checkbox" name="tampilkan_kop" value="1" @checked(old('tampilkan_kop', $hf['tampilkan_kop'])) class="rounded">
                            <span>Tampilkan Kop Surat Resmi</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer">
                            <input type="checkbox" name="tampilkan_bismillah" value="1" @checked(old('tampilkan_bismillah', $hf['tampilkan_bismillah'])) class="rounded">
                            <span>Tampilkan Kaligrafi Bismillah (SK &amp; Mandat)</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Baris 1 (Nama Organisasi) *</label>
                        <input name="baris1" type="text" required value="{{ old('baris1', $hf['baris1']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Baris 2 (Cabang) *</label>
                        <input name="baris2" type="text" required value="{{ old('baris2', $hf['baris2']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Baris 3 (Bidang / Lembaga) *</label>
                        <input name="baris3" type="text" required value="{{ old('baris3', $hf['baris3']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Alamat Sekretariat *</label>
                        <input name="alamat" type="text" required value="{{ old('alamat', $hf['alamat']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Kontak / Email *</label>
                        <input name="kontak" type="text" required value="{{ old('kontak', $hf['kontak']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>

                    <div class="pt-2 border-t border-line-200">
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Gambar Kaligrafi Bismillah (PNG/JPG transparan, Opsional)</label>
                        <input name="bismillah" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full text-xs text-ink-600 border border-line-300 rounded-md p-2">
                        @if($hf['bismillah_base64'])
                            <div class="mt-2 flex items-center justify-between gap-3 p-2.5 rounded border border-line-200 bg-canvas">
                                <img src="{{ $hf['bismillah_base64'] }}" alt="Bismillah" style="max-height: 36px;">
                                <label class="flex items-center gap-1.5 text-xs text-danger-700 font-semibold cursor-pointer">
                                    <input type="checkbox" name="hapus_bismillah" value="1">
                                    <span>Hapus gambar</span>
                                </label>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer Terkunci (Pengesahan, Stempel, & TTD Ketum/Sekum) --}}
                <div class="bg-white border border-line-200 rounded-lg p-5 space-y-4">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-hmi-900">2. Footer Terkunci (Stempel &amp; TTD Pengurus)</h2>
                        <p class="text-xs text-ink-600 mt-0.5">Terkunci di bagian bawah halaman utama seluruh dokumen Workspace agar tanda tangan &amp; stempel konsisten.</p>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Salam Penutup *</label>
                            <input name="salam_penutup" type="text" required value="{{ old('salam_penutup', $hf['salam_penutup']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Kota / Tempat Ditetapkan *</label>
                            <input name="tempat_default" type="text" required value="{{ old('tempat_default', $hf['tempat_default']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Instansi Penandatangan *</label>
                        <input name="penandatangan_instansi" type="text" required value="{{ old('penandatangan_instansi', $hf['penandatangan_instansi']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Ketua Umum *</label>
                            <input name="ketua_nama" type="text" required value="{{ old('ketua_nama', $hf['ketua_nama']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jabatan Kiri *</label>
                            <input name="ketua_jabatan" type="text" required value="{{ old('ketua_jabatan', $hf['ketua_jabatan']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Sekretaris Umum *</label>
                            <input name="sekretaris_nama" type="text" required value="{{ old('sekretaris_nama', $hf['sekretaris_nama']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jabatan Kanan *</label>
                            <input name="sekretaris_jabatan" type="text" required value="{{ old('sekretaris_jabatan', $hf['sekretaris_jabatan']) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    {{-- Upload Stempel & TTD --}}
                    <div class="pt-2 border-t border-line-200 space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Gambar Stempel Resmi (PNG transparan)</label>
                            <input name="stempel" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full text-xs text-ink-600 border border-line-300 rounded-md p-2">
                            @if($hf['stempel_base64'])
                                <div class="mt-2 flex items-center justify-between gap-3 p-2 rounded border border-line-200 bg-canvas">
                                    <img src="{{ $hf['stempel_base64'] }}" alt="Stempel" style="max-height: 46px;">
                                    <label class="flex items-center gap-1.5 text-xs text-danger-700 font-semibold cursor-pointer">
                                        <input type="checkbox" name="hapus_stempel" value="1">
                                        <span>Hapus stempel</span>
                                    </label>
                                </div>
                            @endif
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Gambar TTD Ketua Umum</label>
                                <input name="ttd_ketua" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full text-xs text-ink-600 border border-line-300 rounded-md p-2">
                                @if($hf['ttd_ketua_base64'])
                                    <div class="mt-2 flex items-center justify-between gap-2 p-2 rounded border border-line-200 bg-canvas">
                                        <img src="{{ $hf['ttd_ketua_base64'] }}" alt="TTD Ketua" style="max-height: 36px;">
                                        <label class="flex items-center gap-1 text-[11px] text-danger-700 font-semibold cursor-pointer">
                                            <input type="checkbox" name="hapus_ttd_ketua" value="1">
                                            <span>Hapus</span>
                                        </label>
                                    </div>
                                @endif
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Gambar TTD Sekretaris Umum</label>
                                <input name="ttd_sekretaris" type="file" accept=".png,.jpg,.jpeg,.webp" class="w-full text-xs text-ink-600 border border-line-300 rounded-md p-2">
                                @if($hf['ttd_sekretaris_base64'])
                                    <div class="mt-2 flex items-center justify-between gap-2 p-2 rounded border border-line-200 bg-canvas">
                                        <img src="{{ $hf['ttd_sekretaris_base64'] }}" alt="TTD Sekretaris" style="max-height: 36px;">
                                        <label class="flex items-center gap-1 text-[11px] text-danger-700 font-semibold cursor-pointer">
                                            <input type="checkbox" name="hapus_ttd_sekretaris" value="1">
                                            <span>Hapus</span>
                                        </label>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                    Simpan Header &amp; Footer Terkunci
                </button>
            </div>
        </form>
    @endif
@endsection
