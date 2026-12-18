@extends('layouts.app')

@section('judul', 'Internship Course')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Internship Course</h1>
        <p class="text-sm text-ink-600 mt-0.5">{{ $pengaturan['catatan'] ?: 'Program Persiapan Senior Course dengan 3 Instruktur Pembimbing (BTQ, Pedoman Perkaderan, dan Sindikat Pilihan).' }}</p>
    </div>

    @if(! $pendaftaran)
        {{-- FORM PENDAFTARAN INTERNSHIP COURSE (MENARIK 3 INSTRUKTUR) --}}
        <div class="max-w-2xl bg-white border border-line-200 rounded-lg p-6"
             x-data="{
                materiList: @js($opsiMateriSindikat),
                materiId: '{{ old('sindikat_materi_id', '') }}',
                sindikatInsId: '{{ old('sindikat_instruktur_id', '') }}',
                get materiTerpilih() {
                    return this.materiList.find(m => String(m.id) === String(this.materiId)) || null;
                },
                get daftarInsMateri() {
                    return this.materiTerpilih ? this.materiTerpilih.instruktur : [];
                },
                pilihMateri() {
                    if (this.daftarInsMateri.length === 1) {
                        this.sindikatInsId = String(this.daftarInsMateri[0].id);
                    } else if (!this.daftarInsMateri.some(i => String(i.id) === String(this.sindikatInsId))) {
                        this.sindikatInsId = '';
                    }
                }
             }"
             x-init="pilihMateri()">
            <h2 class="text-base font-bold text-ink-950">Pendaftaran &amp; Pemilihan 3 Instruktur Pembimbing</h2>
            <p class="text-xs text-ink-600 mt-1 leading-relaxed">
                Pilih instruktur untuk <strong>BTQ</strong> dan <strong>Pedoman Perkaderan</strong> dari daftar yang ditetapkan BPL, serta pilih 1 materi <strong>Sindikat Pilihan / 5 Materi Wajib</strong> (instruktur pemegang spesialisasi akan otomatis ditampilkan). Setelah mendaftar, notifikasi otomatis dikirim ke ketiga instruktur Anda.
            </p>

            <form method="POST" action="{{ route('ic.kader.daftar') }}" class="mt-5 space-y-5"
                  data-konfirmasi="Daftarkan diri Anda ke Internship Course dengan 3 instruktur terpilih? Notifikasi bimbingan akan langsung dikirim ke masing-masing instruktur."
                  data-konfirmasi-judul="Daftar Internship Course"
                  data-konfirmasi-tombol="Ya, Daftar Sekarang"
                  data-konfirmasi-jenis="utama">
                @csrf

                {{-- 1. BTQ --}}
                <div class="p-4 rounded-md bg-canvas border border-line-200 space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-hmi-900">1. Bidang BTQ (Baca Tulis Al-Qur'an)</div>
                    <label class="block text-xs font-semibold text-ink-800">Pilih Instruktur BTQ *</label>
                    <select name="btq_instruktur_id" required class="w-full rounded-md border border-line-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- Pilih Instruktur BTQ --</option>
                        @foreach($opsiBtq as $ins)
                            <option value="{{ $ins->id }}" @selected(old('btq_instruktur_id') == $ins->id)>
                                {{ $ins->nama }} (Instruktur) — {{ $ins->komisariat?->namaSingkat() }}
                            </option>
                        @endforeach
                    </select>
                    @if($opsiBtq->isEmpty())
                        <p class="text-xs text-danger-600">Admin BPL belum menetapkan opsi instruktur BTQ.</p>
                    @endif
                </div>

                {{-- 2. Pedoman Perkaderan --}}
                <div class="p-4 rounded-md bg-canvas border border-line-200 space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-hmi-900">2. Bidang Pedoman Perkaderan</div>
                    <label class="block text-xs font-semibold text-ink-800">Pilih Instruktur Pedoman Perkaderan *</label>
                    <select name="pedoman_instruktur_id" required class="w-full rounded-md border border-line-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- Pilih Instruktur Pedoman Perkaderan --</option>
                        @foreach($opsiPedoman as $ins)
                            <option value="{{ $ins->id }}" @selected(old('pedoman_instruktur_id') == $ins->id)>
                                {{ $ins->nama }} (Instruktur) — {{ $ins->komisariat?->namaSingkat() }}
                            </option>
                        @endforeach
                    </select>
                    @if($opsiPedoman->isEmpty())
                        <p class="text-xs text-danger-600">Admin BPL belum menetapkan opsi instruktur Pedoman Perkaderan.</p>
                    @endif
                </div>

                {{-- 3. Sindikat Pilihan / 5 Materi Wajib --}}
                <div class="p-4 rounded-md bg-canvas border border-line-200 space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-hmi-900">3. Bidang Sindikat Pilihan / 5 Materi Wajib</div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Pilih Materi Sindikat / Spesialisasi *</label>
                        <select name="sindikat_materi_id" x-model="materiId" @change="pilihMateri()" required
                                class="w-full rounded-md border border-line-300 bg-white px-3 py-2 text-sm">
                            <option value="">-- Pilih Materi --</option>
                            <template x-for="m in materiList" :key="m.id">
                                <option :value="m.id" x-text="m.nama"></option>
                            </template>
                        </select>
                    </div>

                    {{-- Otomatis tampilkan instruktur pemegang spesialisasi --}}
                    <div x-show="materiTerpilih !== null" x-cloak>
                        <template x-if="daftarInsMateri.length === 1">
                            <div class="rounded-md bg-hmi-50 border border-hmi-200 px-3.5 py-2.5 text-xs text-hmi-900">
                                <input type="hidden" name="sindikat_instruktur_id" :value="daftarInsMateri[0].id">
                                Instruktur pemegang spesialisasi otomatis terpilih:
                                <strong x-text="daftarInsMateri[0].nama + ' (Instruktur)'"></strong>
                                <span class="text-ink-600" x-text="' — ' + daftarInsMateri[0].komisariat"></span>
                            </div>
                        </template>

                        <template x-if="daftarInsMateri.length > 1">
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Pilih Instruktur Pemegang Spesialisasi *</label>
                                <select name="sindikat_instruktur_id" x-model="sindikatInsId" required
                                        class="w-full rounded-md border border-line-300 bg-white px-3 py-2 text-sm">
                                    <option value="">-- Pilih Instruktur Spesialisasi --</option>
                                    <template x-for="ins in daftarInsMateri" :key="ins.id">
                                        <option :value="ins.id" x-text="ins.nama + ' (Instruktur) — ' + ins.komisariat"></option>
                                    </template>
                                </select>
                            </div>
                        </template>

                        <template x-if="daftarInsMateri.length === 0">
                            <div class="rounded-md bg-danger-50 border border-danger-200 px-3.5 py-2.5 text-xs text-danger-700 font-semibold">
                                Belum ada instruktur aktif yang memegang spesialisasi materi ini. Silakan pilih materi lain atau hubungi Admin BPL.
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-1 flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                        Daftar &amp; Mulai Internship Course
                    </button>
                </div>
            </form>
        </div>
    @else
        {{-- ================= DASHBOARD PROGRES ALA CISCO (SUDAH TERDAFTAR) ================= --}}
        @if(! $pengaturan['aktif'])
            <div class="mb-4 rounded-md border border-gold-200 bg-gold-50 px-4 py-3 text-xs text-gold-700">
                Pendaftaran baru Internship Course saat ini sedang dinonaktifkan oleh Admin BPL, namun Anda tetap dapat memantau seluruh progres karena sudah terdaftar.
            </div>
        @endif
        <div class="bg-white border border-line-200 rounded-lg p-5 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-ink-500">Progres Keseluruhan Internship Course</div>
                    <div class="mt-1 flex items-center gap-2.5">
                        <span class="font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $progres['persen'] }}%</span>
                        <span class="px-2.5 py-0.5 rounded border text-xs font-semibold
                            {{ $pendaftaran->status_keseluruhan === 'lulus' ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : ($pendaftaran->status_keseluruhan === 'proses' ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-canvas border-line-200 text-ink-600') }}">
                            Status Akhir: {{ \App\Models\IcPendaftaran::labelStatus($pendaftaran->status_keseluruhan) }}
                        </span>
                    </div>
                </div>
                <div class="text-xs text-ink-600 font-mono">
                    <strong class="text-hmi-700">{{ $progres['lulus'] }}</strong> Lulus &middot;
                    <strong class="text-gold-700">{{ $progres['proses'] }}</strong> Proses &middot;
                    <strong>{{ $progres['belum'] }}</strong> Belum (dari {{ $progres['total'] }} indikator)
                </div>
            </div>
            <div class="mt-3 w-full h-2 bg-canvas border border-line-200 rounded-sm overflow-hidden">
                <div class="h-full bg-hmi-700" style="width: {{ $progres['persen'] }}%"></div>
            </div>
        </div>

        {{-- 3 Kartu Modul Bidang (BTQ, Pedoman Perkaderan, Sindikat Pilihan) --}}
        @php
            $kartuBidang = [
                'btq' => [
                    'judul' => '1. BTQ',
                    'sub' => 'Baca Tulis Al-Qur\'an',
                    'ins' => $pendaftaran->btqInstruktur?->nama ?? '-',
                    'status' => $pendaftaran->status_btq,
                    'catatan' => $pendaftaran->catatan_btq,
                ],
                'pedoman' => [
                    'judul' => '2. Pedoman Perkaderan',
                    'sub' => 'Sistem Perkaderan HMI',
                    'ins' => $pendaftaran->pedomanInstruktur?->nama ?? '-',
                    'status' => $pendaftaran->status_pedoman,
                    'catatan' => $pendaftaran->catatan_pedoman,
                ],
                'sindikat' => [
                    'judul' => '3. Sindikat Pilihan',
                    'sub' => $pendaftaran->sindikatMateri?->nama ?? '-',
                    'ins' => $pendaftaran->sindikatInstruktur?->nama ?? '-',
                    'status' => $pendaftaran->status_sindikat,
                    'catatan' => $pendaftaran->catatan_sindikat,
                ],
            ];
        @endphp

        <div class="grid sm:grid-cols-3 gap-4 mb-6">
            @foreach($kartuBidang as $kode => $kb)
                @php
                    $prB = $progres['per_bidang'][$kode];
                    $aktifTab = $bidangTab === $kode;
                @endphp
                <a href="{{ route('ic.kader.index', ['bidang' => $kode]) }}"
                   class="block bg-white rounded-lg border p-4 transition {{ $aktifTab ? 'border-hmi-700 bg-hmi-50' : 'border-line-200 hover:bg-canvas' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-hmi-900">{{ $kb['judul'] }}</div>
                            <div class="text-xs text-ink-600 mt-0.5">{{ $kb['sub'] }}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded border text-[11px] font-semibold shrink-0
                            {{ $kb['status'] === 'lulus' ? 'bg-hmi-100 border-hmi-200 text-hmi-800' : ($kb['status'] === 'proses' ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-canvas border-line-200 text-ink-600') }}">
                            {{ \App\Models\IcPendaftaran::labelStatus($kb['status']) }}
                        </span>
                    </div>
                    <div class="mt-2.5 text-xs text-ink-700">
                        Instruktur: <strong class="text-ink-950">{{ $kb['ins'] }} (Instruktur)</strong>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between text-[11px] font-mono text-ink-600">
                        <span>{{ $prB['lulus'] }}/{{ $prB['total'] }} indikator lulus</span>
                        <strong class="text-hmi-800">{{ $prB['persen'] }}%</strong>
                    </div>
                    <div class="mt-1 w-full h-2 bg-canvas border border-line-200 rounded-sm overflow-hidden">
                        <div class="h-full bg-hmi-700" style="width: {{ $prB['persen'] }}%"></div>
                    </div>
                    @if($kb['catatan'])
                        <div class="mt-2.5 pt-2 border-t border-line-200 text-[11px] text-ink-700">
                            <strong>Catatan Instruktur:</strong> {{ $kb['catatan'] }}
                        </div>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Detail Indikator Modul Terpilih per Kategori --}}
        <div class="space-y-4">
            @forelse($indikatorTab as $kategori => $items)
                @php
                    $katTotal = $items->count();
                    $katLulus = $items->filter(fn ($i) => ($nilaiMap->get($i->id)?->status ?? 'belum') === 'lulus')->count();
                @endphp
                <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-hmi-900">{{ $kategori }}</h3>
                        <span class="font-mono text-xs font-semibold text-ink-700">{{ $katLulus }}/{{ $katTotal }} Lulus</span>
                    </div>
                    <div class="divide-y divide-line-200">
                        @foreach($items as $ind)
                            @php
                                $pen = $nilaiMap->get($ind->id);
                                $st = $pen?->status ?? 'belum';
                            @endphp
                            <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="font-semibold text-sm text-ink-950">{{ $ind->judul }}</div>
                                    @if($ind->rincian)
                                        <p class="text-xs text-ink-600 mt-1 leading-relaxed">{{ $ind->rincian }}</p>
                                    @endif
                                    @if($ind->metode_uji)
                                        <div class="text-[11px] text-ink-500 mt-1">Metode uji: <strong class="text-ink-700">{{ $ind->metode_uji }}</strong></div>
                                    @endif
                                    @if($pen?->catatan)
                                        <div class="mt-2 px-3 py-1.5 rounded bg-gold-50 border border-gold-200 text-xs text-gold-700">
                                            Catatan Instruktur: {{ $pen->catatan }}
                                        </div>
                                    @endif
                                </div>
                                <span class="px-2.5 py-1 rounded border text-xs font-semibold shrink-0 w-fit
                                    {{ $st === 'lulus' ? 'bg-hmi-100 border-hmi-200 text-hmi-900' : ($st === 'proses' ? 'bg-gold-100 border-gold-500 text-gold-700' : 'bg-canvas border-line-300 text-ink-600') }}">
                                    {{ \App\Models\IcPendaftaran::labelStatus($st) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">
                    Belum ada indikator capaian yang diatur oleh Admin BPL untuk bidang ini.
                </div>
            @endforelse
        </div>
    @endif
@endsection
