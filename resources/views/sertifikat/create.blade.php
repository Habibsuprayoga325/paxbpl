@extends('layouts.app')

@section('judul', 'Tambah Sertifikat — '.$kaderTerpilih->nama)

@section('konten')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('kader.show', $kaderTerpilih) }}" class="text-xs sm:text-sm font-semibold text-hmi-700 hover:underline">&larr; Kembali ke Detail {{ $kaderTerpilih->nama }}</a>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight mt-1">Tambah Sertifikat Pelatihan</h1>
            <p class="text-sm text-ink-600 mt-0.5">Unggah dokumen PDF sertifikat untuk kader terpilih. Menambahkan sertifikat <strong>SC</strong> otomatis mengaktifkan peran ganda Instruktur.</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6"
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
        <div class="lg:col-span-7 bg-white rounded-lg border border-line-200 p-6">
            {{-- Ringkasan Kader Terpilih (terkunci dari Detail Kader) --}}
            <div class="mb-5 p-3.5 rounded-md bg-canvas border border-line-200 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Kader Terpilih</div>
                    <div class="text-sm font-bold text-ink-950 truncate mt-0.5">{{ $kaderTerpilih->nama }}</div>
                    <div class="text-xs text-ink-600 font-mono mt-0.5">
                        NIM: {{ $kaderTerpilih->nim ?? '-' }} &middot; {{ $kaderTerpilih->komisariat?->namaSingkat() ?? '-' }} &middot; {{ $kaderTerpilih->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold shrink-0">Terkunci</span>
            </div>

            <form method="POST" action="{{ route('sertifikat.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="kader_id" value="{{ $kaderTerpilih->id }}">

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Jenjang Pelatihan *</label>
                        <select name="jenjang" x-model="jenjang" required
                                class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
                            @foreach($pelatihanList as $p)
                                <option value="{{ $p->kode }}">{{ $p->kode }} — {{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Tahun Pelaksanaan *</label>
                        <input name="tahun" type="number" required min="1990" max="{{ date('Y') + 1 }}"
                               value="{{ old('tahun', date('Y')) }}"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>

                {{-- Peringatan aturan LKK khusus Perempuan --}}
                <div x-show="jenjang === 'LKK' && jk !== 'P'" x-cloak
                     class="rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-3.5 py-2.5 text-xs font-semibold">
                    Perhatian: LKK (Latihan Khusus Kohati) hanya berlaku untuk kader perempuan (P).
                </div>

                {{-- Info otomatis SC -> Instruktur --}}
                <div x-show="jenjang === 'SC'" x-cloak
                     class="rounded-md bg-gold-50 border border-gold-200 text-gold-700 px-3.5 py-2.5 text-xs font-semibold">
                    Info: Menyimpan sertifikat Senior Course (SC) otomatis mengaktifkan status Instruktur BPL bagi kader ini dan mengirim notifikasi ke Kader, Admin BPL, dan Super Admin.
                </div>

                {{-- Jenis LPP (muncul khusus jenjang LPP) --}}
                <div x-show="jenjang === 'LPP'" x-cloak>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Jenis Lembaga Pengembangan Profesi (LPP) *</label>
                    <input name="jenis_lpp" type="text" value="{{ old('jenis_lpp') }}" :required="jenjang === 'LPP'"
                           placeholder="contoh: LKBH, Lapmi, Lembaga Kesehatan, Lembaga Dakwah"
                           class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Pelaksana Latihan *</label>
                    <div class="flex rounded-md border border-line-300 overflow-hidden focus-within:border-hmi-700">
                        <span class="px-3.5 py-2 bg-hmi-100 text-hmi-900 font-bold text-sm border-r border-line-300 shrink-0 select-none"
                              x-text="prefiksPelaksana"></span>
                        <input name="pelaksana_nama" type="text" required value="{{ old('pelaksana_nama') }}"
                               :placeholder="contohPelaksana"
                               class="flex-1 px-3 py-2 text-sm outline-none">
                    </div>
                    <p class="text-[11px] text-ink-500 mt-1">Prefiks terkunci otomatis sesuai jenjang: LK I &rarr; <strong>Kom.</strong>, LK III &rarr; <strong>Badko</strong>, lainnya &rarr; <strong>Cab.</strong></p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">File PDF Sertifikat * (Maks. 5 MB, PDF asli)</label>
                    <input name="berkas" type="file" accept="application/pdf,.pdf" required
                           class="w-full rounded-md border border-line-300 p-2 text-xs text-ink-700">
                    <p class="text-[11px] text-ink-500 mt-1">File divalidasi header biner <code class="font-mono">%PDF-</code> dan disimpan privat di luar folder publik.</p>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold transition cursor-pointer">
                        Simpan Sertifikat &amp; Unggah PDF
                    </button>
                    <a href="{{ route('kader.show', $kaderTerpilih) }}"
                       class="px-4 py-2.5 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-700 text-sm font-semibold">
                        Batal
                    </a>
                </div>
            </form>
        </div>

        {{-- Daftar Sertifikat yang Sudah Dimiliki Kader Ini --}}
        <div class="lg:col-span-5 bg-white rounded-lg border border-line-200 p-5 h-fit">
            <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider mb-3">Sertifikat Tercatat ({{ $sertifikatKader->count() }})</h2>
            <div class="divide-y divide-line-200">
                @forelse($sertifikatKader as $s)
                    <div class="py-3 flex items-start justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-hmi-800">{{ $s->labelLengkap() }} &middot; {{ $s->tahun }}</div>
                            <div class="text-ink-700 mt-0.5">{{ $s->pelaksana }}</div>
                        </div>
                        @if($s->berkas)
                            <a href="{{ route('berkas.sertifikat', $s) }}" target="_blank"
                               class="px-2 py-1 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 font-semibold shrink-0">PDF</a>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-ink-500 py-4 text-center">Belum ada sertifikat tersimpan untuk kader ini.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
