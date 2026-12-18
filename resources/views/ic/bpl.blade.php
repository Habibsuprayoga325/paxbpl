@extends('layouts.app')

@section('judul', 'Internship Course — Konfigurasi BPL')

@section('konten')
    <div x-data="{
        modalEditBab: false,
        editBab: { id: 0, nama: '', urutan: 1 },
        bukaEditBab(b) { this.editBab = b; this.modalEditBab = true; },
        modalEditPokok: false,
        editPokok: { id: 0, judul: '', urutan: 1, materi_id: '' },
        bukaEditPokok(p) { this.editPokok = p; this.modalEditPokok = true; }
    }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-950 tracking-tight">Internship Course (Persiapan Senior Course)</h1>
                <p class="text-sm text-ink-600 mt-0.5">Kelola status fitur, daftar instruktur BTQ &amp; Pedoman Perkaderan, opsi materi Sindikat Pilihan, kurikulum indikator bertingkat, dan progres peserta.</p>
            </div>
            <span class="px-3 py-1.5 rounded-md border text-xs font-semibold w-fit {{ $pengaturan['aktif'] ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : 'bg-danger-50 border-danger-200 text-danger-700' }}">
                Status Fitur: {{ $pengaturan['aktif'] ? 'Aktif di Dashboard Kader' : 'Nonaktif' }}
            </span>
        </div>

        {{-- Ringkasan KPI --}}
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-4">
                <div class="text-xs text-ink-500">Status di Dashboard Kader</div>
                <div class="mt-1 text-base font-bold {{ $pengaturan['aktif'] ? 'text-hmi-700' : 'text-danger-600' }}">{{ $pengaturan['aktif'] ? 'Aktif (LK II & LK III)' : 'Dinonaktifkan' }}</div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Total Peserta Terdaftar</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['peserta'] }}</div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Status Lulus / Proses</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['lulus'] }} <span class="text-sm font-normal text-ink-500">/ {{ $ringkasan['proses'] }} proses</span></div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Total Bab / Indikator Aktif</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['bab'] }} <span class="text-sm font-normal text-ink-500">Bab &middot; {{ $ringkasan['indikator'] }} indikator</span></div>
            </div>
        </div>

        {{-- Tab Utama BPL --}}
        <div class="flex flex-wrap gap-2 mb-6 border-b border-line-200 pb-3">
            @foreach(['pengaturan' => 'Pengaturan & Opsi Instruktur', 'indikator' => 'Indikator Penilaian', 'peserta' => 'Monitoring Progres Peserta ('.$ringkasan['peserta'].')'] as $k => $lbl)
                <a href="{{ route('ic.bpl.index', ['tab' => $k]) }}"
                   class="px-3.5 py-2 rounded-md text-xs sm:text-sm font-semibold {{ $tab === $k ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-800 hover:bg-canvas' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        {{-- ================= TAB 1: PENGATURAN & OPSI INSTRUKTUR ================= --}}
        @if($tab === 'pengaturan')
            <form method="POST" action="{{ route('ic.bpl.pengaturan') }}" class="space-y-6">
                @csrf

                <div class="bg-white border border-line-200 rounded-lg p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">Aktivasi Fitur &amp; Informasi Umum</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Bila dinonaktifkan, menu Internship Course otomatis disembunyikan dari seluruh dashboard Kader. Menu hanya tampil bagi kader yang sudah lulus <strong>LK II</strong> atau <strong>LK III</strong>.</p>
                        </div>
                        <label class="flex items-center gap-2 px-3.5 py-2 rounded-md border border-line-300 bg-canvas text-xs font-semibold text-ink-950 cursor-pointer shrink-0">
                            <input type="checkbox" name="aktif" value="1" @checked($pengaturan['aktif']) class="rounded">
                            <span>Aktifkan Fitur Internship Course</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Deskripsi / Catatan Program (tampil di Dashboard Kader)</label>
                        <input name="catatan" type="text" value="{{ old('catatan', $pengaturan['catatan']) }}"
                               placeholder="Program Persiapan Senior Course HMI Cabang (P) Kabupaten Bekasi"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid lg:grid-cols-2 gap-6">
                    {{-- Opsi Instruktur BTQ --}}
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">1. Opsi Instruktur BTQ</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Centang instruktur aktif yang dapat dipilih kader pada bidang BTQ.</p>
                        </div>
                        <div class="divide-y divide-line-200 border border-line-200 rounded-md">
                            @forelse($instrukturAktif as $ins)
                                <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs hover:bg-canvas cursor-pointer">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <input type="checkbox" name="instruktur_btq_ids[]" value="{{ $ins->id }}"
                                               @checked(in_array($ins->id, $pengaturan['instruktur_btq_ids'], true)) class="rounded">
                                        <span class="font-semibold text-ink-950 truncate">{{ $ins->nama }}</span>
                                    </span>
                                    <span class="text-ink-500 shrink-0">{{ $ins->komisariat?->namaSingkat() }}</span>
                                </label>
                            @empty
                                <div class="p-4 text-xs text-ink-500 text-center">Belum ada instruktur aktif.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Opsi Instruktur Pedoman Perkaderan --}}
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">2. Opsi Instruktur Pedoman Perkaderan</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Centang instruktur aktif yang dapat dipilih kader pada bidang Pedoman Perkaderan.</p>
                        </div>
                        <div class="divide-y divide-line-200 border border-line-200 rounded-md">
                            @forelse($instrukturAktif as $ins)
                                <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs hover:bg-canvas cursor-pointer">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <input type="checkbox" name="instruktur_pedoman_ids[]" value="{{ $ins->id }}"
                                               @checked(in_array($ins->id, $pengaturan['instruktur_pedoman_ids'], true)) class="rounded">
                                        <span class="font-semibold text-ink-950 truncate">{{ $ins->nama }}</span>
                                    </span>
                                    <span class="text-ink-500 shrink-0">{{ $ins->komisariat?->namaSingkat() }}</span>
                                </label>
                            @empty
                                <div class="p-4 text-xs text-ink-500 text-center">Belum ada instruktur aktif.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Opsi Materi Sindikat Pilihan / 5 Materi Wajib --}}
                <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">3. Opsi Materi Sindikat Pilihan / 5 Materi Wajib</h2>
                        <p class="text-xs text-ink-600 mt-0.5">
                            Saat kader memilih materi di bawah, sistem otomatis menarik instruktur aktif yang memegang spesialisasi materi tersebut (diatur di menu <a href="{{ route('instruktur.index') }}" class="text-hmi-700 font-semibold underline">Data Instruktur</a>).
                        </p>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-2.5">
                        @foreach($semuaMateri as $m)
                            @php
                                $pemegang = $m->instruktur->pluck('nama')->all();
                            @endphp
                            <label class="p-3 rounded-md border border-line-200 hover:bg-canvas flex items-start gap-2.5 text-xs cursor-pointer">
                                <input type="checkbox" name="materi_sindikat_ids[]" value="{{ $m->id }}"
                                       @checked(in_array($m->id, $pengaturan['materi_sindikat_ids'], true)) class="rounded mt-0.5">
                                <div class="min-w-0">
                                    <div class="font-semibold text-ink-950">{{ $m->nama }}</div>
                                    <div class="text-[11px] text-ink-500 mt-0.5">
                                        @if(count($pemegang) > 0)
                                            Pemegang: <strong class="text-hmi-800">{{ implode(', ', $pemegang) }}</strong>
                                        @else
                                            <span class="text-gold-700">Belum ada instruktur spesialisasi</span>
                                        @endif
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                        Simpan Pengaturan Internship Course
                    </button>
                </div>
            </form>

        {{-- ================= TAB 2: KELOLA INDIKATOR PENILAIAN (BERTINGKAT 4 TAHAP) ================= --}}
        @elseif($tab === 'indikator')
            {{-- Pilih Bidang --}}
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach(['btq' => 'BTQ', 'pedoman' => 'Pedoman Perkaderan', 'sindikat' => 'Sindikat Pilihan / 5 Materi Wajib'] as $kb => $lb)
                    @php
                        $jmlBab = (int) ($jumlahBabPerBidang[$kb] ?? 0);
                    @endphp
                    <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $kb]) }}"
                       class="px-3.5 py-1.5 rounded-md text-xs font-semibold {{ $bidangAktif === $kb ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-800 hover:bg-canvas' }}">
                        {{ $lb }} <span class="font-mono text-[11px]">({{ $jmlBab }} Bab)</span>
                    </a>
                @endforeach
            </div>

            {{-- Stepper 4 Tahap Bertingkat: 1. Bab -> 2. Judul / Pokok Bahasan -> 3. Rincian & Indikator Capaian -> 4. Metode Uji --}}
            @php
                $urutanTahap = match ($tahapAktif) {
                    'bab' => 1,
                    'pokok' => 2,
                    'rincian' => 3,
                    'metode' => 4,
                    default => 1,
                };
                $bisaKeMetode = $indikatorAktif && trim((string) $indikatorAktif->rincian) !== '';
                $daftarTahap = [
                    [
                        'no' => 1,
                        'judul' => 'Bab',
                        'sub' => $babAktif ? $babAktif->nama : 'Buat & pilih Bab',
                        'url' => $urutanTahap > 1 ? route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif]) : null,
                    ],
                    [
                        'no' => 2,
                        'judul' => 'Judul / Pokok Bahasan',
                        'sub' => $indikatorAktif ? $indikatorAktif->judul : ($babAktif ? 'Isi pokok bahasan Bab' : 'Pilih Bab terlebih dahulu'),
                        'url' => ($babAktif && $urutanTahap > 2) ? route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id]) : null,
                    ],
                    [
                        'no' => 3,
                        'judul' => 'Rincian & Indikator Capaian',
                        'sub' => $indikatorAktif ? (trim((string) $indikatorAktif->rincian) !== '' ? 'Sudah terisi' : 'Sedang dilengkapi') : 'Pilih pokok bahasan',
                        'url' => ($babAktif && $indikatorAktif && $urutanTahap !== 3) ? route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian']) : null,
                    ],
                    [
                        'no' => 4,
                        'judul' => 'Metode Uji',
                        'sub' => $indikatorAktif ? (trim((string) $indikatorAktif->metode_uji) !== '' ? 'Sudah terisi' : ($bisaKeMetode ? 'Siap diisi' : 'Selesaikan tahap 3 dahulu')) : 'Tahap akhir',
                        'url' => ($babAktif && $indikatorAktif && $bisaKeMetode && $urutanTahap !== 4) ? route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'metode']) : null,
                    ],
                ];
            @endphp

            <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-line-200 overflow-hidden mb-5">
                @foreach($daftarTahap as $st)
                    @php
                        $sedang = $st['no'] === $urutanTahap;
                        $selesai = $st['no'] < $urutanTahap;
                        $kelasBox = $sedang
                            ? 'bg-hmi-50 text-hmi-900'
                            : ($selesai ? 'bg-white text-ink-950 hover:bg-canvas' : 'bg-canvas text-ink-500');
                    @endphp
                    @if($st['url'])
                        <a href="{{ $st['url'] }}" class="block px-4 py-3 transition {{ $kelasBox }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-bold uppercase {{ $sedang ? 'text-hmi-700' : ($selesai ? 'text-hmi-800' : 'text-ink-500') }}">
                                    Tahap {{ $st['no'] }}
                                </span>
                                <span class="text-[10px] font-semibold uppercase tracking-wider {{ $sedang ? 'text-hmi-700' : ($selesai ? 'text-hmi-700' : 'text-ink-500') }}">
                                    {{ $sedang ? 'Aktif' : ($selesai ? 'Selesai' : 'Buka') }}
                                </span>
                            </div>
                            <div class="text-xs font-bold mt-1 truncate">{{ $st['judul'] }}</div>
                            <div class="text-[11px] text-ink-500 mt-0.5 truncate">{{ $st['sub'] }}</div>
                        </a>
                    @else
                        <div class="px-4 py-3 {{ $kelasBox }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-bold uppercase {{ $sedang ? 'text-hmi-700' : 'text-ink-500' }}">
                                    Tahap {{ $st['no'] }}
                                </span>
                                <span class="text-[10px] font-semibold uppercase tracking-wider {{ $sedang ? 'text-hmi-700' : 'text-ink-500' }}">
                                    {{ $sedang ? 'Aktif' : 'Menunggu' }}
                                </span>
                            </div>
                            <div class="text-xs font-bold mt-1 truncate">{{ $st['judul'] }}</div>
                            <div class="text-[11px] text-ink-500 mt-0.5 truncate">{{ $st['sub'] }}</div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- ==================== TAHAP 1: DAFTAR BAB PER BIDANG ==================== --}}
            @if($tahapAktif === 'bab')
                <div class="grid lg:grid-cols-12 gap-6">
                    {{-- Form Tambah Bab --}}
                    <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">Tahap 1: Buat Bab Baru</h2>
                        <p class="text-xs text-ink-600 mt-1 mb-4">Buat Bab per Bab terlebih dahulu untuk bidang <strong>{{ \App\Models\IcIndikator::labelBidang($bidangAktif) }}</strong>, lalu klik <strong>Detail</strong> pada Bab untuk mengisi Judul / Pokok Bahasan.</p>

                        <form method="POST" action="{{ route('ic.bpl.bab.store') }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="bidang" value="{{ $bidangAktif }}">

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Bab *</label>
                                <input name="nama" type="text" required value="{{ old('nama') }}"
                                       placeholder="contoh: Bagian I: Makharijul Huruf"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Urutan Bab</label>
                                <input name="urutan" type="number" min="1" max="999" value="{{ old('urutan', ($babList->max('urutan') ?? 0) + 1) }}"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-xs font-mono">
                            </div>

                            <div class="pt-1 space-y-2">
                                <button type="submit" name="aksi" value="simpan"
                                        class="w-full py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                                    + Simpan Bab
                                </button>
                                <button type="submit" name="aksi" value="lanjut"
                                        class="w-full py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold cursor-pointer">
                                    Simpan &amp; Langsung Isi Pokok Bahasan &rarr;
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Daftar Bab --}}
                    <div class="lg:col-span-8 bg-white border border-line-200 rounded-lg overflow-hidden h-fit">
                        <div class="px-5 py-3.5 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-hmi-900">
                                    Daftar Bab &mdash; {{ \App\Models\IcIndikator::labelBidang($bidangAktif) }}
                                </h2>
                                <p class="text-[11px] text-ink-500 mt-0.5">Klik <strong>Detail</strong> pada salah satu Bab untuk mengelola Judul / Pokok Bahasan di dalamnya.</p>
                            </div>
                            <span class="font-mono text-xs font-semibold text-ink-600 shrink-0">{{ $babList->count() }} Bab</span>
                        </div>

                        <div class="divide-y divide-line-200">
                            @forelse($babList as $bab)
                                @php
                                    $totPokok = $bab->indikator->count();
                                    $lengkapPokok = $bab->indikator->filter(fn ($i) => $i->sudahLengkap())->count();
                                    $belumLengkap = $totPokok - $lengkapPokok;
                                @endphp
                                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-canvas transition">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-canvas border border-line-200 font-mono text-[11px] font-semibold text-ink-600">
                                                Bab #{{ $bab->urutan }}
                                            </span>
                                            <span class="font-bold text-sm text-ink-950">{{ $bab->nama }}</span>
                                        </div>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-ink-600">
                                            <span class="font-mono">{{ $totPokok }} Pokok Bahasan</span>
                                            @if($totPokok === 0)
                                                <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[11px] font-semibold">
                                                    Belum ada pokok bahasan
                                                </span>
                                            @elseif($belumLengkap > 0)
                                                <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[11px] font-semibold">
                                                    {{ $lengkapPokok }}/{{ $totPokok }} lengkap &middot; {{ $belumLengkap }} belum selesai
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold">
                                                    Lengkap ({{ $lengkapPokok }}/{{ $totPokok }})
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $bab->id]) }}"
                                           class="px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">
                                            Detail &rarr;
                                        </a>
                                        <button type="button"
                                                @click="bukaEditBab({ id: {{ $bab->id }}, nama: @js($bab->nama), urutan: {{ $bab->urutan }} })"
                                                class="px-2.5 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold cursor-pointer">
                                            Ubah
                                        </button>
                                        <form method="POST" action="{{ route('ic.bpl.bab.destroy', $bab) }}"
                                              data-konfirmasi="Hapus Bab '{{ $bab->nama }}' beserta seluruh {{ $totPokok }} pokok bahasan dan data penilaian terkait?"
                                              data-konfirmasi-judul="Hapus Bab"
                                              data-konfirmasi-tombol="Ya, Hapus Bab"
                                              data-konfirmasi-jenis="bahaya">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-md border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="p-10 text-center text-sm text-ink-500">
                                    Belum ada Bab pada bidang ini. Buat Bab pertama melalui formulir di samping.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

            {{-- ==================== TAHAP 2: DETAIL BAB -> JUDUL / POKOK BAHASAN ==================== --}}
            @elseif($tahapAktif === 'pokok' && $babAktif)
                <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-line-200 rounded-lg px-4 py-3">
                    <div class="text-xs text-ink-600 flex flex-wrap items-center gap-2">
                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif]) }}" class="text-hmi-700 font-semibold hover:underline">
                            Daftar Bab ({{ \App\Models\IcIndikator::labelBidang($bidangAktif) }})
                        </a>
                        <span class="text-ink-500">/</span>
                        <span class="font-bold text-ink-950">{{ $babAktif->nama }}</span>
                    </div>
                    <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif]) }}"
                       class="px-3 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold w-fit">
                        &larr; Kembali ke Daftar Bab
                    </a>
                </div>

                <div class="grid lg:grid-cols-12 gap-6">
                    {{-- Form Tambah Judul / Pokok Bahasan --}}
                    <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">Tahap 2: Judul / Pokok Bahasan</h2>
                        <p class="text-xs text-ink-600 mt-1 mb-4">
                            Bab aktif: <strong>{{ $babAktif->nama }}</strong>. Setelah mengisi Judul / Pokok Bahasan, lanjutkan ke Tahap 3 (Rincian &amp; Indikator Capaian).
                        </p>

                        <form method="POST" action="{{ route('ic.bpl.pokok.store', $babAktif) }}" class="space-y-3">
                            @csrf

                            @if($bidangAktif === 'sindikat')
                                <div>
                                    <label class="block text-xs font-semibold text-ink-800 mb-1">Berlaku untuk Materi (Opsional)</label>
                                    <select name="materi_id" class="w-full rounded-md border border-line-300 px-3 py-2 text-xs">
                                        <option value="">Semua Materi Sindikat (Umum)</option>
                                        @foreach($semuaMateri as $m)
                                            <option value="{{ $m->id }}" @selected(old('materi_id') == $m->id)>{{ $m->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Judul / Pokok Bahasan *</label>
                                <input name="judul" type="text" required value="{{ old('judul') }}"
                                       placeholder="contoh: 1. Al-Jauf (Rongga Mulut & Tenggorokan)"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Urutan dalam Bab</label>
                                <input name="urutan" type="number" min="1" max="999" value="{{ old('urutan', ($babAktif->indikator->max('urutan') ?? 0) + 1) }}"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-xs font-mono">
                            </div>

                            <div class="pt-1 space-y-2">
                                <button type="submit" name="aksi" value="lanjut"
                                        class="w-full py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                                    Simpan &amp; Lanjut ke Rincian &rarr;
                                </button>
                                <button type="submit" name="aksi" value="tetap"
                                        class="w-full py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold cursor-pointer">
                                    Simpan &amp; Tambah Judul Lain
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Daftar Pokok Bahasan dalam Bab --}}
                    <div class="lg:col-span-8 bg-white border border-line-200 rounded-lg overflow-hidden h-fit">
                        <div class="px-5 py-3.5 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-hmi-900">
                                    Daftar Pokok Bahasan &mdash; {{ $babAktif->nama }}
                                </h2>
                                <p class="text-[11px] text-ink-500 mt-0.5">Pilih pokok bahasan untuk melengkapi atau memperbarui Rincian Capaian dan Metode Uji.</p>
                            </div>
                            <span class="font-mono text-xs font-semibold text-ink-600 shrink-0">{{ $babAktif->indikator->count() }} pokok</span>
                        </div>

                        <div class="divide-y divide-line-200">
                            @forelse($babAktif->indikator as $ind)
                                @php
                                    $adaRincian = trim((string) $ind->rincian) !== '';
                                    $adaMetode = trim((string) $ind->metode_uji) !== '';
                                    $tahapTujuan = ! $adaRincian ? 'rincian' : (! $adaMetode ? 'metode' : 'rincian');
                                    $labelAksi = ! $adaRincian ? 'Isi Rincian' : (! $adaMetode ? 'Isi Metode Uji' : 'Detail');
                                @endphp
                                <div class="p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-[11px] text-ink-500">#{{ $ind->urutan }}</span>
                                            <span class="font-bold text-sm text-ink-950">{{ $ind->judul }}</span>
                                            @if($ind->materi)
                                                <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[10px] font-semibold">Khusus: {{ $ind->materi->nama }}</span>
                                            @endif
                                        </div>

                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $adaRincian ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : 'bg-gold-50 border-gold-200 text-gold-700' }}">
                                                Tahap 3 Rincian: {{ $adaRincian ? 'Terisi' : 'Belum diisi' }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $adaMetode ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : 'bg-gold-50 border-gold-200 text-gold-700' }}">
                                                Tahap 4 Metode Uji: {{ $adaMetode ? 'Terisi' : 'Belum diisi' }}
                                            </span>
                                        </div>

                                        @if($adaRincian)
                                            <p class="text-xs text-ink-600 mt-2 leading-relaxed">{{ $ind->rincian }}</p>
                                        @endif
                                        @if($adaMetode)
                                            <div class="text-[11px] text-hmi-800 mt-1">Metode uji: <strong>{{ $ind->metode_uji }}</strong></div>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id, 'indikator_id' => $ind->id, 'tahap' => $tahapTujuan]) }}"
                                           class="px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">
                                            {{ $labelAksi }} &rarr;
                                        </a>
                                        <button type="button"
                                                @click="bukaEditPokok({
                                                    id: {{ $ind->id }},
                                                    judul: @js($ind->judul),
                                                    urutan: {{ $ind->urutan }},
                                                    materi_id: '{{ $ind->materi_id ?? '' }}'
                                                })"
                                                class="px-2.5 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold cursor-pointer">
                                            Ubah
                                        </button>
                                        <form method="POST" action="{{ route('ic.bpl.indikator.destroy', $ind) }}"
                                              data-konfirmasi="Hapus Pokok Bahasan '{{ $ind->judul }}'? Data penilaian terkait pada peserta juga akan ikut terhapus."
                                              data-konfirmasi-judul="Hapus Pokok Bahasan"
                                              data-konfirmasi-tombol="Ya, Hapus"
                                              data-konfirmasi-jenis="bahaya">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-md border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="p-10 text-center text-sm text-ink-500">
                                    Bab ini belum memiliki Judul / Pokok Bahasan. Tambahkan pokok bahasan pertama di formulir sebelah kiri.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

            {{-- ==================== TAHAP 3: MENGISI RINCIAN & INDIKATOR CAPAIAN ==================== --}}
            @elseif($tahapAktif === 'rincian' && $babAktif && $indikatorAktif)
                <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-line-200 rounded-lg px-4 py-3">
                    <div class="text-xs text-ink-600 flex flex-wrap items-center gap-2">
                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif]) }}" class="text-hmi-700 font-semibold hover:underline">
                            Daftar Bab
                        </a>
                        <span class="text-ink-500">/</span>
                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id]) }}" class="text-hmi-700 font-semibold hover:underline">
                            {{ $babAktif->nama }}
                        </a>
                        <span class="text-ink-500">/</span>
                        <span class="font-bold text-ink-950">{{ $indikatorAktif->judul }}</span>
                    </div>
                    <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id]) }}"
                       class="px-3 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold w-fit">
                        &larr; Kembali ke Pokok Bahasan
                    </a>
                </div>

                <div class="grid lg:grid-cols-12 gap-6">
                    {{-- Ringkasan Tahap 1 & 2 --}}
                    <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit space-y-4">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-ink-600">Konteks Indikator</h2>
                        <div class="space-y-3 text-xs">
                            <div class="p-3 rounded-md bg-canvas border border-line-200">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap 1 &middot; Bab</div>
                                <div class="font-bold text-ink-950 mt-0.5">{{ $babAktif->nama }}</div>
                            </div>
                            <div class="p-3 rounded-md bg-canvas border border-line-200">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap 2 &middot; Judul / Pokok Bahasan</div>
                                <div class="font-bold text-ink-950 mt-0.5">{{ $indikatorAktif->judul }}</div>
                                @if($indikatorAktif->materi)
                                    <div class="text-[11px] text-gold-700 font-semibold mt-1">Khusus Materi: {{ $indikatorAktif->materi->nama }}</div>
                                @endif
                            </div>
                            <div class="p-3 rounded-md border {{ trim((string) $indikatorAktif->metode_uji) !== '' ? 'bg-hmi-50 border-hmi-200' : 'bg-canvas border-line-200' }}">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap 4 &middot; Metode Uji</div>
                                <div class="mt-0.5 {{ trim((string) $indikatorAktif->metode_uji) !== '' ? 'font-semibold text-hmi-900' : 'text-ink-500' }}">
                                    {{ $indikatorAktif->metode_uji ?: 'Akan diisi setelah Rincian tersimpan' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Form Tahap 3: Rincian & Indikator Capaian --}}
                    <div class="lg:col-span-8 bg-white border border-line-200 rounded-lg p-6 h-fit">
                        <div class="mb-4">
                            <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold uppercase">Tahap 3 dari 4</span>
                            <h2 class="text-base font-bold text-ink-950 mt-2">Isi Rincian &amp; Indikator Capaian</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Uraikan standar capaian konkret yang harus dikuasai peserta pada pokok bahasan <strong>{{ $indikatorAktif->judul }}</strong>. Setelah disimpan, Anda akan langsung masuk ke Tahap 4 (Metode Uji).</p>
                        </div>

                        <form method="POST" action="{{ route('ic.bpl.indikator.rincian', $indikatorAktif) }}" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1.5">Rincian &amp; Indikator Capaian *</label>
                                <textarea name="rincian" rows="6" required
                                          placeholder="Contoh: Mampu menjelaskan asal kata dan definisi terminologis, serta mempraktikkan pelafalan huruf dengan tepat..."
                                          class="w-full rounded-md border border-line-300 px-3.5 py-2.5 text-sm leading-relaxed">{{ old('rincian', $indikatorAktif->rincian) }}</textarea>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-line-200">
                                <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id]) }}"
                                   class="px-4 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold text-center">
                                    &larr; Kembali ke Pokok Bahasan
                                </a>
                                <button type="submit" class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                                    Simpan &amp; Lanjut ke Metode Uji &rarr;
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            {{-- ==================== TAHAP 4: MENGISI METODE UJI ==================== --}}
            @elseif($tahapAktif === 'metode' && $babAktif && $indikatorAktif)
                <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-line-200 rounded-lg px-4 py-3">
                    <div class="text-xs text-ink-600 flex flex-wrap items-center gap-2">
                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif]) }}" class="text-hmi-700 font-semibold hover:underline">
                            Daftar Bab
                        </a>
                        <span class="text-ink-500">/</span>
                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id]) }}" class="text-hmi-700 font-semibold hover:underline">
                            {{ $babAktif->nama }}
                        </a>
                        <span class="text-ink-500">/</span>
                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian']) }}" class="text-hmi-700 font-semibold hover:underline">
                            {{ $indikatorAktif->judul }}
                        </a>
                        <span class="text-ink-500">/</span>
                        <span class="font-bold text-ink-950">Metode Uji</span>
                    </div>
                    <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian']) }}"
                       class="px-3 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold w-fit">
                        &larr; Kembali ke Rincian
                    </a>
                </div>

                <div class="grid lg:grid-cols-12 gap-6">
                    {{-- Ringkasan Tahap 1–3 --}}
                    <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit space-y-3 text-xs">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-ink-600">Ringkasan Tahap 1&ndash;3</h2>
                        <div class="p-3 rounded-md bg-canvas border border-line-200">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap 1 &middot; Bab</div>
                            <div class="font-bold text-ink-950 mt-0.5">{{ $babAktif->nama }}</div>
                        </div>
                        <div class="p-3 rounded-md bg-canvas border border-line-200">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap 2 &middot; Judul / Pokok Bahasan</div>
                            <div class="font-bold text-ink-950 mt-0.5">{{ $indikatorAktif->judul }}</div>
                        </div>
                        <div class="p-3 rounded-md bg-hmi-50 border border-hmi-200">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-hmi-800">Tahap 3 &middot; Rincian Capaian</span>
                                <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian']) }}"
                                   class="text-[11px] font-semibold text-hmi-700 underline">Ubah</a>
                            </div>
                            <p class="text-xs text-ink-800 mt-1.5 leading-relaxed">{{ $indikatorAktif->rincian }}</p>
                        </div>
                    </div>

                    {{-- Form Tahap 4: Metode Uji --}}
                    <div class="lg:col-span-8 bg-white border border-line-200 rounded-lg p-6 h-fit"
                         x-data="{ metodeInput: @js(old('metode_uji', $indikatorAktif->metode_uji ?? '')) }">
                        <div class="mb-4">
                            <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold uppercase">Tahap 4 dari 4 (Akhir)</span>
                            <h2 class="text-base font-bold text-ink-950 mt-2">Isi Metode Uji</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Tetapkan cara instruktur menguji capaian peserta untuk pokok bahasan <strong>{{ $indikatorAktif->judul }}</strong>.</p>
                        </div>

                        <form method="POST" action="{{ route('ic.bpl.indikator.metode', $indikatorAktif) }}" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1.5">Metode Uji *</label>
                                <input name="metode_uji" type="text" required x-model="metodeInput"
                                       placeholder="Contoh: Tanya jawab lisan / setoran bacaan & talaqqi langsung"
                                       class="w-full rounded-md border border-line-300 px-3.5 py-2.5 text-sm">
                            </div>

                            <div>
                                <div class="text-[11px] font-semibold text-ink-500 mb-2">Pilihan cepat metode uji umum (klik untuk mengisi):</div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach([
                                        'Tanya jawab lisan / tes pemahaman konsep singkat',
                                        'Setoran bacaan & uji talaqqi langsung',
                                        'Uji pelafalan per huruf / ayat pilihan',
                                        'Diskusi terarah & bedah dokumen',
                                        'Simulasi micro-teaching bersama instruktur',
                                    ] as $saran)
                                        <button type="button" @click="metodeInput = @js($saran)"
                                                class="px-2.5 py-1 rounded border border-line-300 bg-canvas hover:bg-hmi-50 hover:border-hmi-700 text-xs text-ink-800 cursor-pointer">
                                            {{ $saran }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-line-200">
                                <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $bidangAktif, 'bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian']) }}"
                                   class="px-4 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold text-center">
                                    &larr; Kembali ke Rincian
                                </a>
                                <button type="submit" class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                                    Simpan Metode Uji &amp; Selesai
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

        {{-- ================= TAB 3: MONITORING PROGRES PESERTA ================= --}}
        @else
            <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Kader Peserta</th>
                                <th class="px-4 py-3 font-semibold">BTQ</th>
                                <th class="px-4 py-3 font-semibold">Pedoman Perkaderan</th>
                                <th class="px-4 py-3 font-semibold">Sindikat Pilihan</th>
                                <th class="px-4 py-3 font-semibold text-right">Progres &amp; Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line-200 text-xs">
                            @forelse($pendaftaranList as $pd)
                                @php
                                    $pr = $progresMap[$pd->id];
                                @endphp
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-sm text-ink-950">{{ $pd->kader?->nama }}</div>
                                        <div class="text-ink-500">{{ $pd->kader?->komisariat?->namaSingkat() }} &middot; Daftar {{ $pd->created_at?->format('d/m/Y') }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-ink-950">{{ $pd->btqInstruktur?->nama }}</div>
                                        <div class="font-mono text-[11px] text-ink-600">{{ $pr['per_bidang']['btq']['persen'] }}% &middot; {{ \App\Models\IcPendaftaran::labelStatus($pd->status_btq) }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-ink-950">{{ $pd->pedomanInstruktur?->nama }}</div>
                                        <div class="font-mono text-[11px] text-ink-600">{{ $pr['per_bidang']['pedoman']['persen'] }}% &middot; {{ \App\Models\IcPendaftaran::labelStatus($pd->status_pedoman) }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-hmi-800">{{ $pd->sindikatMateri?->nama }}</div>
                                        <div class="text-ink-800">{{ $pd->sindikatInstruktur?->nama }}</div>
                                        <div class="font-mono text-[11px] text-ink-600">{{ $pr['per_bidang']['sindikat']['persen'] }}% &middot; {{ \App\Models\IcPendaftaran::labelStatus($pd->status_sindikat) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="font-mono font-bold text-sm text-ink-950">{{ $pr['persen'] }}%</div>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded border text-[11px] font-semibold
                                            {{ $pd->status_keseluruhan === 'lulus' ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : ($pd->status_keseluruhan === 'proses' ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-canvas border-line-200 text-ink-600') }}">
                                            {{ \App\Models\IcPendaftaran::labelStatus($pd->status_keseluruhan) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-ink-500">Belum ada kader yang mendaftar Internship Course.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- MODAL UBAH BAB (TAHAP 1) --}}
        <div x-show="modalEditBab" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto" @click.self="modalEditBab = false">
            <div class="bg-white rounded-lg border border-line-200 max-w-xl w-full p-6 my-8">
                <h2 class="text-base font-bold text-ink-950">Ubah Nama &amp; Urutan Bab</h2>
                <form method="POST" :action="'/bpl/internship-course/bab/' + editBab.id" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Nama Bab *</label>
                        <input name="nama" type="text" required x-model="editBab.nama" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Urutan Bab *</label>
                        <input name="urutan" type="number" min="1" max="999" required x-model="editBab.urutan" class="w-full rounded-md border border-line-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEditBab = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL UBAH JUDUL / POKOK BAHASAN (TAHAP 2) --}}
        <div x-show="modalEditPokok" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto" @click.self="modalEditPokok = false">
            <div class="bg-white rounded-lg border border-line-200 max-w-xl w-full p-6 my-8">
                <h2 class="text-base font-bold text-ink-950">Ubah Judul / Pokok Bahasan</h2>
                <form method="POST" :action="'/bpl/internship-course/indikator/' + editPokok.id + '/pokok'" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Judul / Pokok Bahasan *</label>
                        <input name="judul" type="text" required x-model="editPokok.judul" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Urutan dalam Bab *</label>
                        <input name="urutan" type="number" min="1" max="999" required x-model="editPokok.urutan" class="w-full rounded-md border border-line-300 px-3 py-2 text-xs font-mono">
                    </div>
                    @if($bidangAktif === 'sindikat')
                        <div>
                            <label class="block text-xs font-semibold mb-1">Berlaku untuk Materi</label>
                            <select name="materi_id" x-model="editPokok.materi_id" class="w-full rounded-md border border-line-300 px-3 py-2 text-xs">
                                <option value="">Semua Materi Sindikat (Umum)</option>
                                @foreach($semuaMateri as $m)
                                    <option value="{{ $m->id }}">{{ $m->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEditPokok = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
