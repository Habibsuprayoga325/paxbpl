@extends('layouts.app')

@section('judul', 'Riwayat Pengelolaan Instruktur')

@section('konten')
    <div class="mb-5">
        <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Riwayat Pengelolaan Pelatihan</h1>
        <p class="mt-1 text-sm text-ink-600 max-w-3xl">Rekam jejak pengelolaan training Anda sebagai Koordinator MoT, Anggota MoT, Screener, atau Pemateri. Riwayat dari SK LK I BPL tercatat otomatis.</p>
    </div>

    <div class="grid grid-cols-3 gap-3 sm:gap-4 mb-6">
        <div class="fg-card fg-stat max-sm:p-3.5"><div class="fg-stat-label">Terverifikasi</div><div class="fg-stat-value mt-2">{{ $ringkasan['diverifikasi'] }}</div></div>
        <div class="fg-card fg-stat max-sm:p-3.5"><div class="fg-stat-label">Menunggu BPL</div><div class="fg-stat-value mt-2">{{ $ringkasan['menunggu'] }}</div></div>
        <div class="fg-card fg-stat max-sm:p-3.5"><div class="fg-stat-label">Ditolak</div><div class="fg-stat-value mt-2 {{ $ringkasan['ditolak'] > 0 ? 'text-danger-700' : '' }}">{{ $ringkasan['ditolak'] }}</div></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="fg-card lg:col-span-4 p-4 sm:p-5 h-fit"
             x-data="{
                jenjang: @js(old('jenjang', $jenjangList[0] ?? 'LK I')),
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
            <h2 class="fg-card-title mb-3">Tambah Riwayat Pengelolaan</h2>
            <form method="POST" action="{{ route('riwayat-pengelolaan.store') }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div>
                    <label for="riwayat_pengelolaan-jenjang" class="fg-label">Jenis Pelatihan *</label>
                    <select id="riwayat_pengelolaan-jenjang" name="jenjang" x-model="jenjang" required class="fg-input">
                        @foreach($jenjangList as $j)
                            <option value="{{ $j }}">{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="riwayat_pengelolaan-peran" class="fg-label">Peran Pengelolaan *</label>
                    <select id="riwayat_pengelolaan-peran" name="peran" required class="fg-input">
                        <option value="Koordinator" @selected(old('peran') === 'Koordinator')>Koordinator MoT</option>
                        <option value="Anggota" @selected(old('peran') === 'Anggota')>Anggota MoT</option>
                        <option value="Screener" @selected(old('peran') === 'Screener')>Screener</option>
                        <option value="Pemateri" @selected(old('peran') === 'Pemateri')>Pemateri</option>
                    </select>
                </div>
                <div>
                    <label for="riwayat_pengelolaan-pelaksana" class="fg-label">Pelaksana Latihan *</label>
                    <div class="flex rounded-xl border border-line-400 bg-white overflow-hidden focus-within:border-hmi-700 focus-within:ring-2 focus-within:ring-hmi-200">
                        <span class="inline-flex items-center px-3 bg-taupe-100 text-ink-800 font-semibold text-sm border-r border-line-300 shrink-0 select-none"
                              x-text="prefiksPelaksana"></span>
                        <input id="riwayat_pengelolaan-pelaksana" name="pelaksana" type="text" required value="{{ old('pelaksana') }}" :placeholder="contohPelaksana" class="flex-1 min-w-0 min-h-11 px-3 text-base sm:text-sm outline-none">
                    </div>
                    <p class="text-[13px] text-ink-500 mt-1">Prefiks otomatis: LK I &rarr; <strong>Kom.</strong>, LK III &rarr; <strong>Badko</strong>, lainnya &rarr; <strong>Cab.</strong></p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div><label for="riwayat_pengelolaan-tanggal_mulai" class="fg-label">Mulai *</label><input id="riwayat_pengelolaan-tanggal_mulai" name="tanggal_mulai" type="date" required value="{{ old('tanggal_mulai') }}" class="fg-input"></div>
                    <div><label for="riwayat_pengelolaan-tanggal_selesai" class="fg-label">Selesai</label><input id="riwayat_pengelolaan-tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai') }}" class="fg-input"></div>
                </div>
                <div>
                    <label for="riwayat_pengelolaan-sk_berkas" class="fg-label">Upload SK / Surat Tugas (PDF) *</label>
                    <input id="riwayat_pengelolaan-sk_berkas" name="sk_berkas" type="file" accept="application/pdf,.pdf" required class="fg-input">
                </div>
                <button type="submit" class="fg-btn-primary w-full">
                    Kirim untuk Verifikasi BPL
                </button>
            </form>
        </div>

        <div class="fg-card lg:col-span-8 p-3 sm:p-4">
            <div class="fg-table-wrap">
                <table class="fg-table bertumpuk">
                    <thead>
                        <tr>
                            <th scope="col">Pelatihan &amp; Pelaksana</th>
                            <th scope="col">Peran</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">SK</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatList as $r)
                            <tr>
                                <td>
                                    <div class="font-semibold text-ink-950">{{ $r->jenjang }} — {{ $r->pelaksana }}</div>
                                    <div class="text-[13px] tabular-nums text-ink-500">{{ $r->tanggal_mulai?->format('d/m/Y') }}{{ $r->tanggal_selesai ? ' – '.$r->tanggal_selesai->format('d/m/Y') : '' }}</div>
                                </td>
                                <td data-label="Peran" class="font-semibold"><div>{{ $r->peran }}</div></td>
                                <td data-label="Status"><div>
                                    @if($r->status === 'diverifikasi')
                                        <span class="fg-status berhasil">Terverifikasi</span>
                                    @elseif($r->status === 'ditolak')
                                        <span class="fg-status bahaya">Ditolak</span>
                                        @if($r->keterangan)<div class="text-[13px] text-ink-500 mt-1">{{ $r->keterangan }}</div>@endif
                                    @else
                                        <span class="fg-status menunggu">Menunggu BPL</span>
                                    @endif</div></td>
                                <td data-label="SK" class="sm:text-right"><div>
                                    @if($r->skBerkas)
                                        <a href="{{ route('berkas.dokumen', $r->skBerkas) }}" data-pdf-preview data-pdf-judul="SK / Surat Tugas — {{ $r->jenjang }} ({{ $r->pelaksana }})" class="fg-btn-secondary fg-btn-sm">Lihat PDF</a>
                                    @else
                                        <span class="text-xs text-ink-500">-</span>
                                    @endif</div></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">Belum ada riwayat pengelolaan pelatihan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
