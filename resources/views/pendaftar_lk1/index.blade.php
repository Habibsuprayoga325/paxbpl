@extends('layouts.app')

@section('judul', 'Pendaftar LK I')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Pendaftar LK I</h1>
            <p class="text-sm text-ink-600 mt-0.5">Verifikasi calon peserta dari halaman publik. Pendaftar yang diterima otomatis masuk daftar Peserta Penilaian MoT.</p>
        </div>
    </div>

    <div class="bg-white border border-line-200 rounded-lg grid grid-cols-3 divide-x divide-line-200 mb-5">
        <div class="p-4"><div class="text-xs text-ink-500">Menunggu</div><div class="font-mono tabular-nums text-2xl font-semibold text-gold-700 mt-1">{{ $ringkasan['menunggu'] }}</div></div>
        <div class="p-4"><div class="text-xs text-ink-500">Diterima</div><div class="font-mono tabular-nums text-2xl font-semibold text-hmi-700 mt-1">{{ $ringkasan['diterima'] }}</div></div>
        <div class="p-4"><div class="text-xs text-ink-500">Ditolak</div><div class="font-mono tabular-nums text-2xl font-semibold text-danger-600 mt-1">{{ $ringkasan['ditolak'] }}</div></div>
    </div>

    <div class="flex gap-2 mb-4">
        @foreach(['' => 'Semua', 'menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $k => $lbl)
            <a href="{{ route('pendaftar-lk1.index', $k ? ['status' => $k] : []) }}"
               class="px-3 py-1.5 rounded-md text-xs font-semibold {{ $status === $k ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-lg border border-line-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">No. Daftar &amp; Nama</th>
                        <th class="px-4 py-3 font-semibold">Kampus &amp; Prodi</th>
                        <th class="px-4 py-3 font-semibold">Kontak</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-200">
                    @forelse($pendaftarList as $p)
                        <tr class="hover:bg-canvas/70">
                            <td class="px-4 py-3">
                                <div class="font-mono text-[11px] text-ink-500">{{ $p->nomor }}</div>
                                <div class="font-semibold text-ink-950">{{ $p->nama }} ({{ $p->jenis_kelamin }})</div>
                                <div class="text-xs font-mono text-ink-600">NIM: {{ $p->nim }} &middot; Sem. {{ $p->semester }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-semibold text-ink-800">{{ $p->kampus }}</div>
                                <div class="text-ink-500">{{ $p->fakultas }} / {{ $p->jurusan }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono text-ink-700">{{ $p->hp }}</td>
                            <td class="px-4 py-3">
                                @if($p->status === 'diterima')
                                    <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">Diterima</span>
                                @elseif($p->status === 'ditolak')
                                    <span class="px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 text-xs font-semibold">Ditolak</span>
                                    @if($p->alasan_tolak)<div class="text-[11px] text-ink-500 mt-1">{{ $p->alasan_tolak }}</div>@endif
                                @else
                                    <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">Menunggu</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('pendaftar-lk1.verifikasi', $p) }}" class="inline-flex flex-wrap justify-end items-center gap-1.5" x-data="{ tolak: false }">
                                    @csrf
                                    <button type="submit" name="keputusan" value="diterima" class="px-2.5 py-1 rounded bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Terima</button>
                                    <button type="button" @click="tolak = !tolak" class="px-2.5 py-1 rounded border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">Tolak</button>
                                    <div x-show="tolak" x-cloak class="w-full mt-2 flex gap-1.5">
                                        <input name="alasan_tolak" type="text" placeholder="Alasan penolakan..." class="flex-1 rounded border border-line-300 px-2 py-1 text-xs">
                                        <button type="submit" name="keputusan" value="ditolak" class="px-2.5 py-1 rounded bg-danger-600 text-white text-xs font-semibold cursor-pointer">Kirim Tolak</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-ink-500">Belum ada pendaftar LK I.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pendaftarList->hasPages())
            <div class="px-4 py-3 border-t border-line-200">{{ $pendaftarList->links() }}</div>
        @endif
    </div>
@endsection
