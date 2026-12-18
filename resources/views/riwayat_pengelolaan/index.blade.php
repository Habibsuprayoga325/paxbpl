@extends('layouts.app')

@section('judul', 'Riwayat Pengelolaan Instruktur')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Riwayat Pengelolaan Pelatihan</h1>
        <p class="text-sm text-ink-600 mt-0.5">Rekam jejak pengelolaan training Anda sebagai Koordinator MoT, Anggota MoT, Screener, atau Pemateri. Riwayat dari SK LK I BPL tercatat otomatis.</p>
    </div>

    <div class="bg-white border border-line-200 rounded-lg grid grid-cols-3 divide-x divide-line-200 mb-6">
        <div class="p-4"><div class="text-xs text-ink-500">Terverifikasi</div><div class="font-mono tabular-nums text-2xl font-semibold text-hmi-700 mt-1">{{ $ringkasan['diverifikasi'] }}</div></div>
        <div class="p-4"><div class="text-xs text-ink-500">Menunggu BPL</div><div class="font-mono tabular-nums text-2xl font-semibold text-gold-700 mt-1">{{ $ringkasan['menunggu'] }}</div></div>
        <div class="p-4"><div class="text-xs text-ink-500">Ditolak</div><div class="font-mono tabular-nums text-2xl font-semibold text-danger-600 mt-1">{{ $ringkasan['ditolak'] }}</div></div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit"
             x-data="{
                jenjang: '{{ old('jenjang', $jenjangList[0] ?? 'LK I') }}',
                get prefiksPelaksana() {
                    if (this.jenjang === 'LK I') return 'Kom.';
                    if (this.jenjang === 'LK III') return 'Badko';
                    return 'Cab.';
                },
                get contohPelaksana() {
                    if (this.jenjang === 'LK I') return 'contoh: HUMTEK UPB';
                    if (this.jenjang === 'LK III') return 'contoh: Jabodetabeka-Banten';
                    return 'contoh: Kab. Bekasi / Bogor';
                }
             }">
            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700 mb-3">Tambah Riwayat Pengelolaan</h2>
            <form method="POST" action="{{ route('riwayat-pengelolaan.store') }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Jenis Pelatihan *</label>
                    <select name="jenjang" x-model="jenjang" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        @foreach($jenjangList as $j)
                            <option value="{{ $j }}">{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Peran Pengelolaan *</label>
                    <select name="peran" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        <option value="Koordinator">Koordinator MoT</option>
                        <option value="Anggota">Anggota MoT</option>
                        <option value="Screener">Screener</option>
                        <option value="Pemateri">Pemateri</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Pelaksana Latihan *</label>
                    <div class="flex rounded-md border border-line-300 overflow-hidden focus-within:border-hmi-700">
                        <span class="px-3 py-2 bg-hmi-100 text-hmi-900 font-bold text-sm border-r border-line-300 shrink-0 select-none"
                              x-text="prefiksPelaksana"></span>
                        <input name="pelaksana" type="text" required value="{{ old('pelaksana') }}" :placeholder="contohPelaksana" class="flex-1 px-3 py-2 text-sm outline-none">
                    </div>
                    <p class="text-[11px] text-ink-500 mt-1">Prefiks otomatis: LK I &rarr; <strong>Kom.</strong>, LK III &rarr; <strong>Badko</strong>, lainnya &rarr; <strong>Cab.</strong></p>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div><label class="block text-xs font-semibold mb-1">Mulai *</label><input name="tanggal_mulai" type="date" required class="w-full rounded-md border border-line-300 px-2.5 py-2 text-xs"></div>
                    <div><label class="block text-xs font-semibold mb-1">Selesai</label><input name="tanggal_selesai" type="date" class="w-full rounded-md border border-line-300 px-2.5 py-2 text-xs"></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Upload SK / Surat Tugas (PDF) *</label>
                    <input name="sk_berkas" type="file" accept="application/pdf,.pdf" required class="w-full text-xs text-ink-600 border border-line-300 rounded-md p-2">
                </div>
                <button type="submit" class="w-full py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                    Kirim untuk Verifikasi BPL
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white border border-line-200 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Pelatihan &amp; Pelaksana</th>
                            <th class="px-4 py-3 font-semibold">Peran</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">SK</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200">
                        @forelse($riwayatList as $r)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-ink-950">{{ $r->jenjang }} — {{ $r->pelaksana }}</div>
                                    <div class="text-xs font-mono text-ink-500">{{ $r->tanggal_mulai?->format('d/m/Y') }}{{ $r->tanggal_selesai ? ' – '.$r->tanggal_selesai->format('d/m/Y') : '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-ink-800">{{ $r->peran }}</td>
                                <td class="px-4 py-3">
                                    @if($r->status === 'diverifikasi')
                                        <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">Terverifikasi</span>
                                    @elseif($r->status === 'ditolak')
                                        <span class="px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 text-xs font-semibold">Ditolak</span>
                                        @if($r->keterangan)<div class="text-[11px] text-ink-500 mt-1">{{ $r->keterangan }}</div>@endif
                                    @else
                                        <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">Menunggu BPL</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($r->skBerkas)
                                        <a href="{{ route('berkas.dokumen', [$r->skBerkas, 'unduh' => 1]) }}" class="px-2.5 py-1 rounded border border-line-300 text-xs font-semibold">Unduh PDF</a>
                                    @else
                                        <span class="text-xs text-ink-500">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-ink-500">Belum ada riwayat pengelolaan pelatihan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
