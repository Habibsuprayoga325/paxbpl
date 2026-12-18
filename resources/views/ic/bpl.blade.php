@extends('layouts.app')

@section('judul', 'Internship Course — Konfigurasi BPL')

@section('konten')
    <div x-data="{
        modalEditBab: false,
        editBab: { id: 0, nama: '', urutan: 1 },
        bukaEditBab(b) { this.editBab = b; this.modalEditBab = true; },
        modalEditPokok: false,
        editPokok: { id: 0, judul: '', urutan: 1 },
        bukaEditPokok(p) { this.editPokok = p; this.modalEditPokok = true; }
    }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-950 tracking-tight">Internship Course (Persiapan Senior Course)</h1>
                <p class="text-sm text-ink-600 mt-0.5">Kelola status fitur, daftar instruktur BTQ &amp; Pedoman Perkaderan, opsi materi Sindikat Pilihan, kurikulum indikator bertingkat, dan progres peserta.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span class="px-3 py-1.5 rounded-md border text-xs font-semibold {{ $pengaturan['aktif'] ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : 'bg-danger-50 border-danger-200 text-danger-700' }}">
                    Status Fitur: {{ $pengaturan['aktif'] ? 'Aktif di Dashboard Kader' : 'Nonaktif' }}
                </span>
                <form method="POST" action="{{ route('ic.bpl.toggle') }}"
                      data-konfirmasi="{{ $pengaturan['aktif'] ? 'Nonaktifkan fitur Internship Course sekarang? Menu akan disembunyikan bagi kader yang belum mendaftar, sementara kader yang sudah terdaftar tetap bisa memantau progresnya.' : 'Aktifkan kembali fitur Internship Course di dashboard kader (khusus lulus LK II & LK III)?' }}"
                      data-konfirmasi-judul="{{ $pengaturan['aktif'] ? 'Nonaktifkan Internship Course' : 'Aktifkan Internship Course' }}"
                      data-konfirmasi-tombol="{{ $pengaturan['aktif'] ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                      data-konfirmasi-jenis="{{ $pengaturan['aktif'] ? 'bahaya' : 'utama' }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer {{ $pengaturan['aktif'] ? 'border border-danger-200 bg-white text-danger-700 hover:bg-danger-50' : 'bg-hmi-700 hover:bg-hmi-800 text-white' }}">
                        {{ $pengaturan['aktif'] ? 'Nonaktifkan Fitur' : 'Aktifkan Fitur' }}
                    </button>
                </form>
            </div>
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

        {{-- ================= TAB 2: KELOLA INDIKATOR PENILAIAN (BERTINGKAT) ================= --}}
        @elseif($tab === 'indikator')
            @php
                $isSindikat = $bidangAktif === 'sindikat';
                $totalTahap = $isSindikat ? 5 : 4;
                $offsetTahap = $isSindikat ? 1 : 0;
                $paramBase = array_filter([
                    'tab' => 'indikator',
                    'bidang' => $bidangAktif,
                    'materi_id' => $isSindikat ? $materiAktif?->id : null,
                ]);
                $urutanTahap = match ($tahapAktif) {
                    'materi' => 1,
                    'bab' => 1 + $offsetTahap,
                    'pokok' => 2 + $offsetTahap,
                    'rincian' => 3 + $offsetTahap,
                    'metode' => 4 + $offsetTahap,
                    default => 1,
                };
                $bisaKeMetode = $indikatorAktif && trim((string) $indikatorAktif->rincian) !== '';

                $daftarTahap = [];
                if ($isSindikat) {
                    $daftarTahap[] = [
                        'no' => 1,
                        'judul' => '5 Materi Wajib',
                        'sub' => $materiAktif ? $materiAktif->nama : 'Pilih materi sindikat',
                        'url' => $urutanTahap > 1 ? route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat']) : null,
                    ];
                }
                $daftarTahap[] = [
                    'no' => 1 + $offsetTahap,
                    'judul' => 'Bab',
                    'sub' => $babAktif ? $babAktif->nama : ($isSindikat && ! $materiAktif ? 'Pilih materi dahulu' : 'Buat & pilih Bab'),
                    'url' => ((! $isSindikat || $materiAktif) && $urutanTahap > (1 + $offsetTahap))
                        ? route('ic.bpl.index', $paramBase)
                        : null,
                ];
                $daftarTahap[] = [
                    'no' => 2 + $offsetTahap,
                    'judul' => 'Judul / Pokok Bahasan',
                    'sub' => $indikatorAktif ? $indikatorAktif->judul : ($babAktif ? 'Isi pokok bahasan Bab' : 'Pilih Bab dahulu'),
                    'url' => ($babAktif && $urutanTahap > (2 + $offsetTahap))
                        ? route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id]))
                        : null,
                ];
                $daftarTahap[] = [
                    'no' => 3 + $offsetTahap,
                    'judul' => 'Rincian & Indikator Capaian',
                    'sub' => $indikatorAktif ? (trim((string) $indikatorAktif->rincian) !== '' ? 'Sudah terisi' : 'Sedang dilengkapi') : 'Pilih pokok bahasan',
                    'url' => ($babAktif && $indikatorAktif && $urutanTahap !== (3 + $offsetTahap))
                        ? route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian']))
                        : null,
                ];
                $daftarTahap[] = [
                    'no' => 4 + $offsetTahap,
                    'judul' => 'Metode Uji',
                    'sub' => $indikatorAktif ? (trim((string) $indikatorAktif->metode_uji) !== '' ? 'Sudah terisi' : ($bisaKeMetode ? 'Siap diisi' : 'Selesaikan rincian dahulu')) : 'Tahap akhir',
                    'url' => ($babAktif && $indikatorAktif && $bisaKeMetode && $urutanTahap !== (4 + $offsetTahap))
                        ? route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'metode']))
                        : null,
                ];
            @endphp

            {{-- Pilih Bidang --}}
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach(['btq' => 'BTQ', 'pedoman' => 'Pedoman Perkaderan', 'sindikat' => 'Sindikat Pilihan / 5 Materi Wajib'] as $kb => $lb)
                    @php
                        $infoJml = $kb === 'sindikat'
                            ? $jumlahMateriSindikat.' Materi'
                            : ((int) ($jumlahBabPerBidang[$kb] ?? 0)).' Bab';
                    @endphp
                    <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $kb]) }}"
                       class="px-3.5 py-1.5 rounded-md text-xs font-semibold {{ $bidangAktif === $kb ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-800 hover:bg-canvas' }}">
                        {{ $lb }} <span class="font-mono text-[11px]">({{ $infoJml }})</span>
                    </a>
                @endforeach
            </div>

            {{-- Stepper Bertingkat dengan Kontras Hijau HMI Kuat untuk Tahap Aktif --}}
            <div class="bg-white border border-line-200 rounded-lg grid {{ $isSindikat ? 'sm:grid-cols-5' : 'sm:grid-cols-4' }} divide-y sm:divide-y-0 sm:divide-x divide-line-200 overflow-hidden mb-5">
                @foreach($daftarTahap as $st)
                    @php
                        $sedang = $st['no'] === $urutanTahap;
                        $selesai = $st['no'] < $urutanTahap;
                        $kelasBox = $sedang
                            ? 'bg-hmi-700 text-white'
                            : ($selesai ? 'bg-hmi-100 text-hmi-900 hover:bg-hmi-50' : ($st['url'] ? 'bg-white text-ink-800 hover:bg-hmi-50' : 'bg-canvas text-ink-500'));
                        $kelasLabel = $sedang
                            ? 'text-white'
                            : ($selesai ? 'text-hmi-800' : 'text-ink-500');
                        $kelasTag = $sedang
                            ? 'bg-hmi-900 text-white px-2 py-0.5 rounded'
                            : ($selesai ? 'bg-white border border-hmi-200 text-hmi-800 px-2 py-0.5 rounded' : 'text-ink-500');
                    @endphp
                    @if($st['url'])
                        <a href="{{ $st['url'] }}" class="block px-4 py-3.5 transition {{ $kelasBox }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-bold uppercase {{ $kelasLabel }}">
                                    Tahap {{ $st['no'] }}
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider {{ $kelasTag }}">
                                    {{ $sedang ? 'Aktif' : ($selesai ? 'Selesai' : 'Buka') }}
                                </span>
                            </div>
                            <div class="text-xs font-bold mt-1.5 truncate">{{ $st['judul'] }}</div>
                            <div class="text-[11px] mt-0.5 truncate {{ $sedang ? 'text-white' : ($selesai ? 'text-hmi-800' : 'text-ink-500') }}" @if($sedang) style="color: rgba(255,255,255,0.88);" @endif>{{ $st['sub'] }}</div>
                        </a>
                    @else
                        <div class="px-4 py-3.5 {{ $kelasBox }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-bold uppercase {{ $kelasLabel }}">
                                    Tahap {{ $st['no'] }}
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider {{ $kelasTag }}">
                                    {{ $sedang ? 'Aktif' : 'Menunggu' }}
                                </span>
                            </div>
                            <div class="text-xs font-bold mt-1.5 truncate">{{ $st['judul'] }}</div>
                            <div class="text-[11px] mt-0.5 truncate {{ $sedang ? 'text-white' : 'text-ink-500' }}" @if($sedang) style="color: rgba(255,255,255,0.88);" @endif>{{ $st['sub'] }}</div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- ==================== TAHAP 1 KHUSUS SINDIKAT: PILIH 5 MATERI WAJIB / SINDIKAT ==================== --}}
            @if($tahapAktif === 'materi' && $isSindikat)
                <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-4 bg-canvas border-b border-line-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-hmi-900">
                                Tahap 1 dari 5 &mdash; Daftar 5 Materi Wajib / Sindikat Pilihan
                            </h2>
                            <p class="text-xs text-ink-600 mt-0.5">Pilih salah satu materi di bawah lalu klik <strong>Detail &rarr;</strong> untuk mulai membuat Bab per Bab, Pokok Bahasan, Rincian Capaian, dan Metode Uji.</p>
                        </div>
                        <span class="font-mono text-xs font-semibold text-ink-600 shrink-0">{{ $materiSindikatList->count() }} Materi Aktif</span>
                    </div>

                    <div class="divide-y divide-line-200">
                        @forelse($materiSindikatList as $idx => $m)
                            @php
                                $rk = $ringkasanMateriSindikat[$m->id] ?? ['bab' => 0, 'pokok' => 0, 'lengkap' => 0];
                                $pemegang = $m->instruktur->pluck('nama')->all();
                                $labelKat = $m->kategori === \App\Models\Materi::KATEGORI_FOLLOW_UP ? '5 Materi Wajib' : 'Materi Spesialisasi';
                            @endphp
                            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-canvas transition">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-canvas border border-line-200 font-mono text-[11px] font-semibold text-ink-600">
                                            Materi #{{ $idx + 1 }}
                                        </span>
                                        <span class="font-bold text-sm text-ink-950">{{ $m->nama }}</span>
                                        <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[10px] font-semibold">
                                            {{ $labelKat }}
                                        </span>
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-ink-600">
                                        <span>
                                            Instruktur:
                                            @if(count($pemegang) > 0)
                                                <strong class="text-ink-950">{{ implode(', ', $pemegang) }}</strong>
                                            @else
                                                <span class="text-gold-700 font-semibold">Belum ditetapkan</span>
                                            @endif
                                        </span>
                                        <span class="text-ink-500">&middot;</span>
                                        <span class="font-mono">{{ $rk['bab'] }} Bab &middot; {{ $rk['pokok'] }} Pokok Bahasan</span>
                                        @if($rk['bab'] === 0)
                                            <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[11px] font-semibold">
                                                Belum ada Bab khusus
                                            </span>
                                        @elseif($rk['pokok'] > 0 && $rk['lengkap'] === $rk['pokok'])
                                            <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold">
                                                Lengkap ({{ $rk['lengkap'] }}/{{ $rk['pokok'] }})
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[11px] font-semibold">
                                                {{ $rk['lengkap'] }}/{{ $rk['pokok'] }} pokok lengkap
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat', 'materi_id' => $m->id]) }}"
                                       class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">
                                        Detail &rarr;
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="p-10 text-center text-sm text-ink-500">
                                Belum ada materi Sindikat Pilihan yang diaktifkan. Aktifkan materi terlebih dahulu pada tab <strong>Pengaturan &amp; Opsi Instruktur</strong>.
                            </div>
                        @endforelse
                    </div>

                    <div class="px-5 py-3 bg-canvas border-t border-line-200 text-xs text-ink-600">
                        Daftar materi mengikuti opsi aktif di tab <a href="{{ route('ic.bpl.index', ['tab' => 'pengaturan']) }}" class="text-hmi-700 font-semibold underline">Pengaturan &amp; Opsi Instruktur</a>. Materi yang belum memiliki Bab khusus sementara memakai 5 indikator standar umum hingga Admin BPL menambahkan Bab pada materi tersebut.
                    </div>
                </div>

            {{-- ==================== TAHAP BAB (TAHAP 1 BTQ/PEDOMAN | TAHAP 2 SINDIKAT) ==================== --}}
            @elseif($tahapAktif === 'bab')
                @if($isSindikat && $materiAktif)
                    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-line-200 rounded-lg px-4 py-3">
                        <div class="text-xs text-ink-600 flex flex-wrap items-center gap-2">
                            <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat']) }}" class="text-hmi-700 font-semibold hover:underline">
                                Daftar Materi Sindikat
                            </a>
                            <span class="text-ink-500">/</span>
                            <span class="font-bold text-ink-950">{{ $materiAktif->nama }}</span>
                        </div>
                        <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat']) }}"
                           class="px-3 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold w-fit">
                            &larr; Kembali ke Daftar Materi
                        </a>
                    </div>
                @endif

                <div class="grid lg:grid-cols-12 gap-6">
                    {{-- Form Tambah Bab --}}
                    <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">Tahap {{ 1 + $offsetTahap }}: Buat Bab Baru</h2>
                        <p class="text-xs text-ink-600 mt-1 mb-4">
                            Buat Bab per Bab terlebih dahulu untuk
                            <strong>{{ $isSindikat && $materiAktif ? $materiAktif->nama : \App\Models\IcIndikator::labelBidang($bidangAktif) }}</strong>,
                            lalu klik <strong>Detail</strong> pada Bab untuk mengisi Judul / Pokok Bahasan.
                        </p>

                        <form method="POST" action="{{ route('ic.bpl.bab.store') }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="bidang" value="{{ $bidangAktif }}">
                            @if($isSindikat && $materiAktif)
                                <input type="hidden" name="materi_id" value="{{ $materiAktif->id }}">
                            @endif

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Bab *</label>
                                <input name="nama" type="text" required value="{{ old('nama') }}"
                                       placeholder="{{ $isSindikat ? 'contoh: Bab I: Kerangka Dasar & Sejarah Materi' : 'contoh: Bagian I: Makharijul Huruf' }}"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Urutan Bab</label>
                                <input name="urutan" type="number" min="1" max="999" value="{{ old('urutan', $babList->count() + 1) }}"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-xs font-mono">
                                <p class="text-[11px] text-ink-500 mt-1">Bila diisi urutan yang sudah ada, Bab di posisi tersebut dan seterusnya otomatis bergeser ke bawah.</p>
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
                                    Daftar Bab &mdash; {{ $isSindikat && $materiAktif ? $materiAktif->nama : \App\Models\IcIndikator::labelBidang($bidangAktif) }}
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
                                        <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $bab->id])) }}"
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
                                    Belum ada Bab pada {{ $isSindikat && $materiAktif ? 'materi '.$materiAktif->nama : 'bidang ini' }}. Buat Bab pertama melalui formulir di samping.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

            {{-- ==================== TAHAP JUDUL / POKOK BAHASAN ==================== --}}
            @elseif($tahapAktif === 'pokok' && $babAktif)
                <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-line-200 rounded-lg px-4 py-3">
                    <div class="text-xs text-ink-600 flex flex-wrap items-center gap-2">
                        @if($isSindikat && $materiAktif)
                            <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat']) }}" class="text-hmi-700 font-semibold hover:underline">
                                Daftar Materi Sindikat
                            </a>
                            <span class="text-ink-500">/</span>
                            <a href="{{ route('ic.bpl.index', $paramBase) }}" class="text-hmi-700 font-semibold hover:underline">
                                {{ $materiAktif->nama }}
                            </a>
                        @else
                            <a href="{{ route('ic.bpl.index', $paramBase) }}" class="text-hmi-700 font-semibold hover:underline">
                                Daftar Bab ({{ \App\Models\IcIndikator::labelBidang($bidangAktif) }})
                            </a>
                        @endif
                        <span class="text-ink-500">/</span>
                        <span class="font-bold text-ink-950">{{ $babAktif->nama }}</span>
                    </div>
                    <a href="{{ route('ic.bpl.index', $paramBase) }}"
                       class="px-3 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold w-fit">
                        &larr; Kembali ke Daftar Bab
                    </a>
                </div>

                <div class="grid lg:grid-cols-12 gap-6">
                    {{-- Form Tambah Judul / Pokok Bahasan --}}
                    <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">Tahap {{ 2 + $offsetTahap }}: Judul / Pokok Bahasan</h2>
                        <p class="text-xs text-ink-600 mt-1 mb-4">
                            Bab aktif: <strong>{{ $babAktif->nama }}</strong>. Setelah mengisi Judul / Pokok Bahasan, lanjutkan ke Tahap {{ 3 + $offsetTahap }} (Rincian &amp; Indikator Capaian).
                        </p>

                        <form method="POST" action="{{ route('ic.bpl.pokok.store', $babAktif) }}" class="space-y-3">
                            @csrf

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Judul / Pokok Bahasan *</label>
                                <input name="judul" type="text" required value="{{ old('judul') }}"
                                       placeholder="contoh: 1. Pengertian & Pokok Bahasan Utama"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Urutan dalam Bab</label>
                                <input name="urutan" type="number" min="1" max="999" value="{{ old('urutan', $babAktif->indikator->count() + 1) }}"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-xs font-mono">
                                <p class="text-[11px] text-ink-500 mt-1">Urutan otomatis menggeser pokok bahasan lain bila ditempatkan di posisi yang sudah terisi.</p>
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
                                        </div>

                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $adaRincian ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : 'bg-gold-50 border-gold-200 text-gold-700' }}">
                                                Rincian: {{ $adaRincian ? 'Terisi' : 'Belum diisi' }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $adaMetode ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : 'bg-gold-50 border-gold-200 text-gold-700' }}">
                                                Metode Uji: {{ $adaMetode ? 'Terisi' : 'Belum diisi' }}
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
                                        <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id, 'indikator_id' => $ind->id, 'tahap' => $tahapTujuan])) }}"
                                           class="px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">
                                            {{ $labelAksi }} &rarr;
                                        </a>
                                        <button type="button"
                                                @click="bukaEditPokok({
                                                    id: {{ $ind->id }},
                                                    judul: @js($ind->judul),
                                                    urutan: {{ $ind->urutan }}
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

            {{-- ==================== TAHAP RINCIAN & INDIKATOR CAPAIAN ==================== --}}
            @elseif($tahapAktif === 'rincian' && $babAktif && $indikatorAktif)
                <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-line-200 rounded-lg px-4 py-3">
                    <div class="text-xs text-ink-600 flex flex-wrap items-center gap-2">
                        @if($isSindikat && $materiAktif)
                            <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat']) }}" class="text-hmi-700 font-semibold hover:underline">
                                Daftar Materi
                            </a>
                            <span class="text-ink-500">/</span>
                            <a href="{{ route('ic.bpl.index', $paramBase) }}" class="text-hmi-700 font-semibold hover:underline">
                                {{ $materiAktif->nama }}
                            </a>
                        @else
                            <a href="{{ route('ic.bpl.index', $paramBase) }}" class="text-hmi-700 font-semibold hover:underline">
                                Daftar Bab
                            </a>
                        @endif
                        <span class="text-ink-500">/</span>
                        <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id])) }}" class="text-hmi-700 font-semibold hover:underline">
                            {{ $babAktif->nama }}
                        </a>
                        <span class="text-ink-500">/</span>
                        <span class="font-bold text-ink-950">{{ $indikatorAktif->judul }}</span>
                    </div>
                    <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id])) }}"
                       class="px-3 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold w-fit">
                        &larr; Kembali ke Pokok Bahasan
                    </a>
                </div>

                <div class="grid lg:grid-cols-12 gap-6">
                    {{-- Ringkasan Konteks --}}
                    <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit space-y-3 text-xs">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-ink-600">Konteks Indikator</h2>
                        @if($isSindikat && $materiAktif)
                            <div class="p-3 rounded-md bg-canvas border border-line-200">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap 1 &middot; Materi Sindikat</div>
                                <div class="font-bold text-ink-950 mt-0.5">{{ $materiAktif->nama }}</div>
                            </div>
                        @endif
                        <div class="p-3 rounded-md bg-canvas border border-line-200">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap {{ 1 + $offsetTahap }} &middot; Bab</div>
                            <div class="font-bold text-ink-950 mt-0.5">{{ $babAktif->nama }}</div>
                        </div>
                        <div class="p-3 rounded-md bg-canvas border border-line-200">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap {{ 2 + $offsetTahap }} &middot; Judul / Pokok Bahasan</div>
                            <div class="font-bold text-ink-950 mt-0.5">{{ $indikatorAktif->judul }}</div>
                        </div>
                        <div class="p-3 rounded-md border {{ trim((string) $indikatorAktif->metode_uji) !== '' ? 'bg-hmi-50 border-hmi-200' : 'bg-canvas border-line-200' }}">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap {{ 4 + $offsetTahap }} &middot; Metode Uji</div>
                            <div class="mt-0.5 {{ trim((string) $indikatorAktif->metode_uji) !== '' ? 'font-semibold text-hmi-900' : 'text-ink-500' }}">
                                {{ $indikatorAktif->metode_uji ?: 'Akan diisi setelah Rincian tersimpan' }}
                            </div>
                        </div>
                    </div>

                    {{-- Form Rincian & Indikator Capaian --}}
                    <div class="lg:col-span-8 bg-white border border-line-200 rounded-lg p-6 h-fit">
                        <div class="mb-4">
                            <span class="px-2.5 py-0.5 rounded bg-hmi-700 text-white text-[11px] font-semibold uppercase">Tahap {{ 3 + $offsetTahap }} dari {{ $totalTahap }}</span>
                            <h2 class="text-base font-bold text-ink-950 mt-2">Isi Rincian &amp; Indikator Capaian</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Uraikan standar capaian konkret yang harus dikuasai peserta pada pokok bahasan <strong>{{ $indikatorAktif->judul }}</strong>. Setelah disimpan, Anda akan langsung masuk ke tahap Metode Uji.</p>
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
                                <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id])) }}"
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

            {{-- ==================== TAHAP AKHIR: METODE UJI ==================== --}}
            @elseif($tahapAktif === 'metode' && $babAktif && $indikatorAktif)
                <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-line-200 rounded-lg px-4 py-3">
                    <div class="text-xs text-ink-600 flex flex-wrap items-center gap-2">
                        @if($isSindikat && $materiAktif)
                            <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat']) }}" class="text-hmi-700 font-semibold hover:underline">
                                Daftar Materi
                            </a>
                            <span class="text-ink-500">/</span>
                            <a href="{{ route('ic.bpl.index', $paramBase) }}" class="text-hmi-700 font-semibold hover:underline">
                                {{ $materiAktif->nama }}
                            </a>
                        @else
                            <a href="{{ route('ic.bpl.index', $paramBase) }}" class="text-hmi-700 font-semibold hover:underline">
                                Daftar Bab
                            </a>
                        @endif
                        <span class="text-ink-500">/</span>
                        <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id])) }}" class="text-hmi-700 font-semibold hover:underline">
                            {{ $babAktif->nama }}
                        </a>
                        <span class="text-ink-500">/</span>
                        <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian'])) }}" class="text-hmi-700 font-semibold hover:underline">
                            {{ $indikatorAktif->judul }}
                        </a>
                        <span class="text-ink-500">/</span>
                        <span class="font-bold text-ink-950">Metode Uji</span>
                    </div>
                    <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian'])) }}"
                       class="px-3 py-1.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold w-fit">
                        &larr; Kembali ke Rincian
                    </a>
                </div>

                <div class="grid lg:grid-cols-12 gap-6">
                    {{-- Ringkasan Tahap Sebelumnya --}}
                    <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit space-y-3 text-xs">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-ink-600">Ringkasan Tahap Sebelumnya</h2>
                        @if($isSindikat && $materiAktif)
                            <div class="p-3 rounded-md bg-canvas border border-line-200">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap 1 &middot; Materi Sindikat</div>
                                <div class="font-bold text-ink-950 mt-0.5">{{ $materiAktif->nama }}</div>
                            </div>
                        @endif
                        <div class="p-3 rounded-md bg-canvas border border-line-200">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap {{ 1 + $offsetTahap }} &middot; Bab</div>
                            <div class="font-bold text-ink-950 mt-0.5">{{ $babAktif->nama }}</div>
                        </div>
                        <div class="p-3 rounded-md bg-canvas border border-line-200">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Tahap {{ 2 + $offsetTahap }} &middot; Judul / Pokok Bahasan</div>
                            <div class="font-bold text-ink-950 mt-0.5">{{ $indikatorAktif->judul }}</div>
                        </div>
                        <div class="p-3 rounded-md bg-hmi-50 border border-hmi-200">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-hmi-800">Tahap {{ 3 + $offsetTahap }} &middot; Rincian Capaian</span>
                                <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian'])) }}"
                                   class="text-[11px] font-semibold text-hmi-700 underline">Ubah</a>
                            </div>
                            <p class="text-xs text-ink-800 mt-1.5 leading-relaxed">{{ $indikatorAktif->rincian }}</p>
                        </div>
                    </div>

                    {{-- Form Metode Uji --}}
                    <div class="lg:col-span-8 bg-white border border-line-200 rounded-lg p-6 h-fit"
                         x-data="{ metodeInput: @js(old('metode_uji', $indikatorAktif->metode_uji ?? '')) }">
                        <div class="mb-4">
                            <span class="px-2.5 py-0.5 rounded bg-hmi-700 text-white text-[11px] font-semibold uppercase">Tahap {{ 4 + $offsetTahap }} dari {{ $totalTahap }} (Akhir)</span>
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
                                <a href="{{ route('ic.bpl.index', array_merge($paramBase, ['bab_id' => $babAktif->id, 'indikator_id' => $indikatorAktif->id, 'tahap' => 'rincian'])) }}"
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

        {{-- MODAL UBAH BAB --}}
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
                        <p class="text-[11px] text-ink-500 mt-1">Mengubah nomor urutan otomatis menggeser Bab lainnya secara berurutan tanpa nomor ganda.</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEditBab = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL UBAH JUDUL / POKOK BAHASAN --}}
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
                        <p class="text-[11px] text-ink-500 mt-1">Mengubah nomor urutan otomatis menggeser pokok bahasan lainnya secara berurutan.</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEditPokok = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
