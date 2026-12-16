@extends('layouts.app')

@section('judul', 'Input Sertifikat Pelatihan')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Input Sertifikat Pelatihan</h1>
        <p class="text-sm text-ink-600 mt-0.5">Unggah dokumen PDF sertifikat pelatihan kader. Menambahkan sertifikat <strong>SC</strong> otomatis mengaktifkan peran ganda Instruktur.</p>
    </div>

    <div class="grid lg:grid-cols-12 gap-6"
         x-data="{
            semuaKader: @js($kaderList),
            cariKader: '',
            kaderId: '{{ old('kader_id', $selectedKaderId ?: '') }}',
            jenjang: '{{ old('jenjang', 'LK I') }}',
            get kaderTerpilih() {
                return this.semuaKader.find(k => String(k.id) === String(this.kaderId)) || null;
            },
            get daftarTersaring() {
                const q = this.cariKader.trim().toLowerCase();
                if (!q) return this.semuaKader;
                return this.semuaKader.filter(k =>
                    k.nama.toLowerCase().includes(q) ||
                    k.nim.toLowerCase().includes(q) ||
                    k.komisariat.toLowerCase().includes(q)
                );
            },
            get prefiksPelaksana() {
                if (this.jenjang === 'LK I') return 'Kom.';
                if (this.jenjang === 'LK III') return 'Badko';
                return 'Cab.';
            }
         }">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-ink-200 p-6">
            <form method="POST" action="{{ route('sertifikat.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Cari & Pilih Kader *</label>
                    <input type="text" x-model="cariKader" placeholder="Ketik nama, NIM, atau komisariat untuk menyaring..."
                           class="w-full rounded-xl border border-ink-200 px-3.5 py-2 text-sm mb-2 focus:border-hmi-700 outline-none">
                    <select name="kader_id" x-model="kaderId" required
                            class="w-full rounded-xl border border-ink-200 px-3 py-2.5 text-sm focus:border-hmi-700 outline-none">
                        <option value="">-- Pilih Kader --</option>
                        <template x-for="k in daftarTersaring" :key="k.id">
                            <option :value="k.id" x-text="k.nama + ' (' + k.nim + ' — ' + k.komisariat + ' | ' + k.jk + ')'"></option>
                        </template>
                    </select>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Jenjang Pelatihan *</label>
                        <select name="jenjang" x-model="jenjang" required
                                class="w-full rounded-xl border border-ink-200 px-3 py-2.5 text-sm focus:border-hmi-700 outline-none">
                            @foreach($pelatihanList as $p)
                                <option value="{{ $p->kode }}">{{ $p->kode }} — {{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Tahun Pelaksanaan *</label>
                        <input name="tahun" type="number" required min="1990" max="{{ date('Y') + 1 }}"
                               value="{{ old('tahun', date('Y')) }}"
                               class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                {{-- Peringatan aturan LKK khusus Perempuan --}}
                <div x-show="jenjang === 'LKK' && kaderTerpilih && kaderTerpilih.jk !== 'P'" x-cloak
                     class="rounded-xl bg-danger-50 border border-danger-600/30 text-danger-700 px-3.5 py-2.5 text-xs font-semibold">
                    Perhatian: LKK (Latihan Khusus Kohati) hanya berlaku untuk kader perempuan (P).
                </div>

                {{-- Info otomatis SC -> Instruktur --}}
                <div x-show="jenjang === 'SC'" x-cloak
                     class="rounded-xl bg-gold-50 border border-gold-500/40 text-gold-700 px-3.5 py-2.5 text-xs font-semibold">
                    Info: Menyimpan sertifikat Senior Course (SC) otomatis mengaktifkan status Instruktur BPL bagi kader ini dan mengirim notifikasi ke Kader, Admin BPL, dan Super Admin.
                </div>

                {{-- Jenis LPP (muncul khusus jenjang LPP) --}}
                <div x-show="jenjang === 'LPP'" x-cloak>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Jenis Lembaga Pengembangan Profesi (LPP) *</label>
                    <input name="jenis_lpp" type="text" value="{{ old('jenis_lpp') }}" :required="jenjang === 'LPP'"
                           placeholder="contoh: LKBH, Lapmi, Lembaga Kesehatan, Lembaga Dakwah"
                           class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Pelaksana Pelatihan *</label>
                    <div class="flex rounded-xl border border-ink-200 overflow-hidden focus-within:border-hmi-700">
                        <span class="px-3.5 py-2.5 bg-hmi-100 text-hmi-900 font-bold text-sm border-r border-ink-200 shrink-0"
                              x-text="prefiksPelaksana"></span>
                        <input name="pelaksana_nama" type="text" required value="{{ old('pelaksana_nama') }}"
                               placeholder="contoh: Kab. Bekasi / HUMTEK UPB / Jabodetabeka-Banten"
                               class="flex-1 px-3.5 py-2.5 text-sm outline-none">
                    </div>
                    <p class="text-[11px] text-ink-500 mt-1">Prefiks otomatis menyesuaikan jenjang (LK I: Kom., LK III: Badko, lainnya: Cab.).</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">File PDF Sertifikat * (Maks. 5 MB, PDF asli)</label>
                    <input name="berkas" type="file" accept="application/pdf,.pdf" required
                           class="w-full rounded-xl border border-ink-200 p-2.5 text-xs text-ink-700">
                    <p class="text-[11px] text-ink-500 mt-1">File divalidasi header biner <code class="font-mono">%PDF-</code> dan disimpan privat di luar folder publik.</p>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                        Simpan Sertifikat & Unggah PDF
                    </button>
                </div>
            </form>
        </div>

        {{-- Riwayat Input Terbaru --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-ink-200 p-5 h-fit">
            <h2 class="font-bold text-ink-950 text-base mb-3">Sertifikat Terbaru Ditambahkan</h2>
            <div class="divide-y divide-ink-200/70">
                @forelse($terbaru as $s)
                    <div class="py-3 flex items-start justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <a href="{{ route('kader.show', $s->kader_id) }}" class="font-bold text-ink-950 hover:text-hmi-700">
                                {{ $s->kader?->nama }}
                            </a>
                            <div class="text-ink-600 mt-0.5">
                                <span class="font-bold text-hmi-800">{{ $s->labelLengkap() }}</span> &middot; {{ $s->pelaksana }} ({{ $s->tahun }})
                            </div>
                        </div>
                        @if($s->berkas)
                            <a href="{{ route('berkas.sertifikat', $s) }}" target="_blank"
                               class="px-2 py-1 rounded bg-hmi-100 text-hmi-800 font-bold shrink-0">PDF</a>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-ink-500 py-4 text-center">Belum ada sertifikat tersimpan.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
