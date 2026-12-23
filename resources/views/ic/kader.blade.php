@extends('layouts.app')

@section('judul', 'Internship Course')

@section('konten')
    <div class="mb-5">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/3d/toga.webp') }}" alt="" class="fg-gambar-kepala">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Internship Course</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">{{ $pengaturan['catatan'] ?: 'Program Persiapan Senior Course dengan 3 Instruktur Pembimbing (BTQ, Pedoman Perkaderan, dan Sindikat Pilihan).' }}</p>
            </div>
        </div>
    </div>

    @if(! $pendaftaran)
        {{-- FORM PENDAFTARAN INTERNSHIP COURSE (MENARIK 3 INSTRUKTUR) --}}
        <div class="fg-card max-w-2xl p-4 sm:p-6"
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
            <h2 class="fg-card-title">Pendaftaran &amp; Pemilihan 3 Instruktur Pembimbing</h2>
            <p class="text-[13px] text-ink-600 mt-1 leading-relaxed">
                Pilih instruktur untuk <strong>BTQ</strong> dan <strong>Pedoman Perkaderan</strong> dari daftar yang ditetapkan BPL, serta pilih 1 materi <strong>Sindikat Pilihan / 5 Materi Wajib</strong> (instruktur pemegang spesialisasi akan otomatis ditampilkan). Setelah mendaftar, notifikasi otomatis dikirim ke ketiga instruktur Anda.
            </p>

            <form method="POST" action="{{ route('ic.kader.daftar') }}" class="mt-5 space-y-5"
                  data-konfirmasi="Daftarkan diri Anda ke Internship Course dengan 3 instruktur terpilih? Notifikasi bimbingan akan langsung dikirim ke masing-masing instruktur."
                  data-konfirmasi-judul="Daftar Internship Course"
                  data-konfirmasi-tombol="Ya, Daftar Sekarang"
                  data-konfirmasi-jenis="utama">
                @csrf

                {{-- 1. BTQ --}}
                <div class="p-4 rounded-xl bg-canvas border border-line-200 space-y-2">
                    <div class="text-sm font-semibold text-hmi-900">1. Bidang BTQ (Baca Tulis Al-Qur'an)</div>
                    <label for="ic-kader-btq_instruktur_id" class="fg-label">Pilih Instruktur BTQ *</label>
                    <select id="ic-kader-btq_instruktur_id" name="btq_instruktur_id" required class="fg-input">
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
                <div class="p-4 rounded-xl bg-canvas border border-line-200 space-y-2">
                    <div class="text-sm font-semibold text-hmi-900">2. Bidang Pedoman Perkaderan</div>
                    <label for="ic-kader-pedoman_instruktur_id" class="fg-label">Pilih Instruktur Pedoman Perkaderan *</label>
                    <select id="ic-kader-pedoman_instruktur_id" name="pedoman_instruktur_id" required class="fg-input">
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
                <div class="p-4 rounded-xl bg-canvas border border-line-200 space-y-3">
                    <div class="text-sm font-semibold text-hmi-900">3. Bidang Sindikat Pilihan / 5 Materi Wajib</div>
                    <div>
                        <label for="ic-kader-sindikat_materi_id" class="fg-label">Pilih Materi Sindikat / Spesialisasi *</label>
                        <select id="ic-kader-sindikat_materi_id" name="sindikat_materi_id" x-model="materiId" @change="pilihMateri()" required
                                class="fg-input">
                            <option value="">-- Pilih Materi --</option>
                            <template x-for="m in materiList" :key="m.id">
                                <option :value="m.id" :selected="String(m.id) === String(materiId)" x-text="m.nama"></option>
                            </template>
                        </select>
                    </div>

                    {{-- Otomatis tampilkan instruktur pemegang spesialisasi --}}
                    <div x-show="materiTerpilih !== null" x-cloak>
                        <template x-if="daftarInsMateri.length === 1">
                            <div class="fg-alert block">
                                <input type="hidden" name="sindikat_instruktur_id" :value="daftarInsMateri[0].id">
                                Instruktur pemegang spesialisasi otomatis terpilih:
                                <strong x-text="daftarInsMateri[0].nama + ' (Instruktur)'"></strong>
                                <span class="text-ink-600" x-text="' — ' + daftarInsMateri[0].komisariat"></span>
                            </div>
                        </template>

                        <template x-if="daftarInsMateri.length > 1">
                            <div>
                                <label for="ic-kader-sindikat_instruktur_id" class="fg-label">Pilih Instruktur Pemegang Spesialisasi *</label>
                                <select id="ic-kader-sindikat_instruktur_id" name="sindikat_instruktur_id" x-model="sindikatInsId" required
                                        class="fg-input">
                                    <option value="">-- Pilih Instruktur Spesialisasi --</option>
                                    <template x-for="ins in daftarInsMateri" :key="ins.id">
                                        <option :value="ins.id" :selected="String(ins.id) === String(sindikatInsId)" x-text="ins.nama + ' (Instruktur) — ' + ins.komisariat"></option>
                                    </template>
                                </select>
                            </div>
                        </template>

                        <template x-if="daftarInsMateri.length === 0">
                            <div class="fg-alert block bahaya">
                                Belum ada instruktur aktif yang memegang spesialisasi materi ini. Silakan pilih materi lain atau hubungi Admin BPL.
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-1 flex justify-end">
                    <button type="submit"
                            class="fg-btn-primary">
                        Daftar &amp; Mulai Internship Course
                    </button>
                </div>
            </form>
        </div>
    @else
        {{-- ================= DASHBOARD PROGRES ALA CISCO (SUDAH TERDAFTAR) ================= --}}
        @if(! $pengaturan['aktif'])
            <div class="fg-alert block menunggu mb-4">
                Pendaftaran baru Internship Course saat ini sedang dinonaktifkan oleh Admin BPL, namun Anda tetap dapat memantau seluruh progres karena sudah terdaftar.
            </div>
        @endif
        <div class="fg-card p-4 sm:p-5 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="text-sm font-semibold text-ink-800">Progres Keseluruhan Internship Course</div>
                    <div class="mt-1 flex items-center gap-2.5">
                        <span class="tabular-nums text-2xl font-bold text-ink-950">{{ $progres['persen'] }}%</span>
                        <span class="fg-status {{ $pendaftaran->status_keseluruhan === 'lulus' ? 'berhasil' : ($pendaftaran->status_keseluruhan === 'proses' ? 'menunggu' : '') }}">
                            Status Akhir: {{ \App\Models\IcPendaftaran::labelStatus($pendaftaran->status_keseluruhan) }}
                        </span>
                    </div>
                </div>
                <div class="text-[13px] text-ink-600 tabular-nums">
                    <strong class="text-hmi-700">{{ $progres['lulus'] }}</strong> Lulus &middot;
                    <strong class="text-peach-700">{{ $progres['proses'] }}</strong> Proses &middot;
                    <strong>{{ $progres['belum'] }}</strong> Belum (dari {{ $progres['total'] }} indikator)
                </div>
            </div>
            <div class="fg-bar mt-3">
                <div class="h-full rounded-full bg-hmi-700" style="width: {{ $progres['persen'] }}%"></div>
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

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            @foreach($kartuBidang as $kode => $kb)
                @php
                    $prB = $progres['per_bidang'][$kode];
                    $aktifTab = $bidangTab === $kode;
                @endphp
                <a href="{{ route('ic.kader.index', ['bidang' => $kode]) }}"
                   class="fg-card block p-4 {{ $aktifTab ? 'border-hmi-700 ring-1 ring-hmi-700 bg-hmi-50' : 'hover:border-taupe-400' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-sm font-semibold text-hmi-900">{{ $kb['judul'] }}</div>
                            <div class="text-[13px] text-ink-600 mt-0.5">{{ $kb['sub'] }}</div>
                        </div>
                        <span class="fg-status shrink-0 {{ $kb['status'] === 'lulus' ? 'berhasil' : ($kb['status'] === 'proses' ? 'menunggu' : '') }}">
                            {{ \App\Models\IcPendaftaran::labelStatus($kb['status']) }}
                        </span>
                    </div>
                    <div class="mt-2.5 text-[13px] text-ink-700">
                        Instruktur: <strong class="text-ink-950">{{ $kb['ins'] }} (Instruktur)</strong>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between text-[13px] tabular-nums text-ink-600">
                        <span>{{ $prB['lulus'] }}/{{ $prB['total'] }} indikator lulus</span>
                        <strong class="text-hmi-800">{{ $prB['persen'] }}%</strong>
                    </div>
                    <div class="fg-bar mt-1">
                        <div class="h-full rounded-full bg-hmi-700" style="width: {{ $prB['persen'] }}%"></div>
                    </div>
                    @if($kb['catatan'])
                        <div class="mt-2.5 pt-2 border-t border-line-200 text-[13px] text-ink-700">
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
                <div class="fg-card overflow-hidden">
                    <div class="px-5 py-3 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
                        <h3 class="fg-card-title">{{ $kategori }}</h3>
                        <span class="tabular-nums text-xs font-semibold text-ink-700">{{ $katLulus }}/{{ $katTotal }} Lulus</span>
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
                                        <p class="text-[13px] text-ink-600 mt-1 leading-relaxed">{{ $ind->rincian }}</p>
                                    @endif
                                    @if($ind->metode_uji)
                                        <div class="text-[13px] text-ink-500 mt-1">Metode uji: <strong class="text-ink-700">{{ $ind->metode_uji }}</strong></div>
                                    @endif
                                    @if($pen?->catatan)
                                        <div class="fg-alert block menunggu mt-2">
                                            Catatan Instruktur: {{ $pen->catatan }}
                                        </div>
                                    @endif
                                </div>
                                <span class="fg-status shrink-0 w-fit {{ $st === 'lulus' ? 'berhasil' : ($st === 'proses' ? 'menunggu' : '') }}">
                                    {{ \App\Models\IcPendaftaran::labelStatus($st) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="fg-card fg-empty">
                    Belum ada indikator capaian yang diatur oleh Admin BPL untuk bidang ini.
                </div>
            @endforelse
        </div>
    @endif
@endsection
