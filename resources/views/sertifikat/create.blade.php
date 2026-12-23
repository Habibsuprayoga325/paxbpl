@extends('layouts.app')

@section('judul', 'Tambah Sertifikat — '.$kaderTerpilih->nama)

@section('konten')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('kader.show', $kaderTerpilih) }}" class="text-xs sm:text-sm font-semibold text-hmi-700 hover:underline">&larr; Kembali ke Detail {{ $kaderTerpilih->nama }}</a>
            <h1 class="text-2xl font-semibold tracking-tight text-ink-950 mt-1">Tambah Sertifikat Pelatihan</h1>
            <p class="mt-1 text-sm text-ink-600 max-w-3xl">Unggah dokumen PDF sertifikat untuk kader terpilih. Menambahkan sertifikat <strong>SC</strong> otomatis mengaktifkan peran ganda Instruktur.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6"
         x-data="{
            jenjang: '{{ old('jenjang', 'LK I') }}',
            jk: @js($kaderTerpilih->jenis_kelamin),
            get prefiksPelaksana() {
                if (this.jenjang === 'LK I') return 'Kom.';
                if (this.jenjang === 'LK III') return 'Badko';
                return 'Cab.';
            },
            get contohPelaksana() {
                if (this.jenjang === 'LK I') return 'contoh: HUMTEK UPB / Pelita Bangsa';
                if (this.jenjang === 'LK III') return 'contoh: Jabodetabeka-Banten / Jawa Barat';
                return 'contoh: Kab. Bekasi / Bogor';
            }
         }">
        <div class="fg-card lg:col-span-7 p-4 sm:p-6">
            {{-- Ringkasan Kader Terpilih (terkunci dari Detail Kader) --}}
            <div class="mb-5 p-3.5 rounded-xl bg-canvas border border-line-200 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-ink-800">Kader Terpilih</div>
                    <div class="text-sm font-bold text-ink-950 truncate mt-0.5">{{ $kaderTerpilih->nama }}</div>
                    <div class="text-[13px] text-ink-600 tabular-nums mt-0.5">
                        NIM: {{ $kaderTerpilih->nim ?? '-' }} &middot; {{ $kaderTerpilih->komisariat?->namaSingkat() ?? '-' }} &middot; {{ $kaderTerpilih->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}
                    </div>
                </div>
                <span class="fg-status berhasil shrink-0">Terkunci</span>
            </div>

            <form method="POST" action="{{ route('sertifikat.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="kader_id" value="{{ $kaderTerpilih->id }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="sertifikat-create-jenjang" class="fg-label">Jenjang Pelatihan *</label>
                        <select id="sertifikat-create-jenjang" name="jenjang" x-model="jenjang" required
                                class="fg-input">
                            @foreach($pelatihanList as $p)
                                <option value="{{ $p->kode }}">{{ $p->kode }} — {{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sertifikat-create-tahun" class="fg-label">Tahun Pelaksanaan *</label>
                        <input id="sertifikat-create-tahun" name="tahun" type="number" required min="1990" max="{{ date('Y') + 1 }}"
                               value="{{ old('tahun', date('Y')) }}"
                               class="fg-input">
                    </div>
                </div>

                {{-- Peringatan aturan LKK khusus Perempuan --}}
                <div x-show="jenjang === 'LKK' && jk !== 'P'" x-cloak
                     class="fg-alert block bahaya">
                    Perhatian: LKK (Latihan Khusus Kohati) hanya berlaku untuk kader perempuan (P).
                </div>

                {{-- Info otomatis SC -> Instruktur --}}
                <div x-show="jenjang === 'SC'" x-cloak
                     class="fg-alert block menunggu">
                    Info: Menyimpan sertifikat Senior Course (SC) otomatis mengaktifkan status Instruktur BPL bagi kader ini dan mengirim notifikasi ke Kader, Admin BPL, dan Super Admin.
                </div>

                {{-- Jenis LPP (muncul khusus jenjang LPP) --}}
                <div x-show="jenjang === 'LPP'" x-cloak>
                    <label for="sertifikat-create-jenis_lpp" class="fg-label">Jenis Lembaga Pengembangan Profesi (LPP) *</label>
                    <input id="sertifikat-create-jenis_lpp" name="jenis_lpp" type="text" value="{{ old('jenis_lpp') }}" :required="jenjang === 'LPP'"
                           placeholder="contoh: LKBH, Lapmi, Lembaga Kesehatan, Lembaga Dakwah"
                           class="fg-input">
                </div>

                <div>
                    <label for="sertifikat-create-pelaksana_nama" class="fg-label">Pelaksana Latihan *</label>
                    <div class="flex rounded-xl border border-line-400 bg-white overflow-hidden focus-within:border-hmi-700 focus-within:ring-2 focus-within:ring-hmi-200">
                        <span class="inline-flex items-center px-3 bg-taupe-100 text-ink-800 font-semibold text-sm border-r border-line-300 shrink-0 select-none"
                              x-text="prefiksPelaksana"></span>
                        <input id="sertifikat-create-pelaksana_nama" name="pelaksana_nama" type="text" required value="{{ old('pelaksana_nama') }}"
                               :placeholder="contohPelaksana"
                               class="flex-1 min-w-0 min-h-11 px-3 text-base sm:text-sm outline-none">
                    </div>
                    <p class="text-[13px] text-ink-500 mt-1">Prefiks terkunci otomatis sesuai jenjang: LK I &rarr; <strong>Kom.</strong>, LK III &rarr; <strong>Badko</strong>, lainnya &rarr; <strong>Cab.</strong></p>
                </div>

                <div>
                    <label for="sertifikat-create-berkas" class="fg-label">File PDF Sertifikat * (Maks. 5 MB, PDF asli)</label>
                    <input id="sertifikat-create-berkas" name="berkas" type="file" accept="application/pdf,.pdf" required
                           class="fg-input">
                    <p class="text-[13px] text-ink-500 mt-1">File divalidasi header biner <code class="font-mono">%PDF-</code> dan disimpan privat di luar folder publik.</p>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="submit"
                            class="fg-btn-primary">
                        Simpan Sertifikat &amp; Unggah PDF
                    </button>
                    <a href="{{ route('kader.show', $kaderTerpilih) }}"
                       class="fg-btn-secondary">
                        Batal
                    </a>
                </div>
            </form>
        </div>

        {{-- Daftar Sertifikat yang Sudah Dimiliki Kader Ini --}}
        <div class="fg-card lg:col-span-5 p-4 sm:p-5 h-fit">
            <h2 class="fg-card-title mb-3">Sertifikat Tercatat ({{ $sertifikatKader->count() }})</h2>
            <div class="divide-y divide-line-200">
                @forelse($sertifikatKader as $s)
                    <div class="py-3 flex items-start justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-hmi-800">{{ $s->labelLengkap() }} &middot; {{ $s->tahun }}</div>
                            <div class="text-ink-700 mt-0.5">{{ $s->pelaksana }}</div>
                        </div>
                        @if($s->berkas)
                            <a href="{{ route('berkas.sertifikat', $s) }}" data-pdf-preview data-pdf-judul="Sertifikat {{ $s->labelLengkap() }} — {{ $s->pelaksana }}"
                               class="fg-btn-secondary text-hmi-800 shrink-0">Lihat PDF</a>
                        @endif
                    </div>
                @empty
                    <p class="text-[13px] text-ink-500 py-4 text-center">Belum ada sertifikat tersimpan untuk kader ini.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
