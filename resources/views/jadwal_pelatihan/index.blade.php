@extends('layouts.app')

@section('judul', 'Jadwal Pelatihan')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Jadwal Pelatihan Cabang &amp; Komisariat</h1>
        <p class="text-sm text-ink-600 mt-0.5">Rekap jadwal Latihan Kader I dari pengajuan komisariat serta jadwal Latihan Kader II tingkat cabang.</p>
    </div>

    <div class="space-y-6">
        <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line-200 bg-canvas">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700">Latihan Kader I (LK I) Komisariat</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-canvas/60 border-b border-line-200 text-xs uppercase text-ink-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Komisariat</th>
                            <th class="px-4 py-3 font-semibold">Tanggal &amp; Tempat</th>
                            <th class="px-4 py-3 font-semibold">Status Tahap</th>
                            <th class="px-4 py-3 font-semibold">Tim Pengelola (SK BPL)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200">
                        @forelse($lk1List as $p)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink-950">{{ $p->komisariat?->nama }}</td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-mono font-semibold">{{ $p->tanggal_mulai?->format('d/m/Y') }} – {{ $p->tanggal_selesai?->format('d/m/Y') }}</div>
                                    <div class="text-ink-500">{{ $p->tempat }}</div>
                                </td>
                                <td class="px-4 py-3"><span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-medium">{{ $p->labelStatus() }}</span></td>
                                <td class="px-4 py-3 text-xs text-ink-700">
                                    @if($p->skMot())
                                        Koord. MoT: <strong>{{ $p->skMot()->anggota['koordinator_nama'] ?? '-' }}</strong>
                                    @else
                                        <span class="text-ink-500">SK belum diterbitkan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-ink-500">Belum ada jadwal LK I yang ditetapkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line-200 bg-canvas flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700">Latihan Kader II (LK II) Cabang</h2>
                <a href="{{ route('agenda.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Kelola di Menu Agenda &rarr;</a>
            </div>
            <div class="divide-y divide-line-200">
                @forelse($lk2List as $a)
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-ink-950">{{ $a->judul }}</div>
                            <div class="text-xs text-ink-600"><span class="font-mono">{{ $a->tanggal?->format('d/m/Y') }} ({{ $a->jam_mulai }}–{{ $a->jam_selesai }})</span> &middot; {{ $a->tempat }}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded border border-line-200 bg-canvas text-xs font-semibold w-fit">{{ $a->labelStatus() }}</span>
                    </div>
                @empty
                    <div class="p-6 text-center text-sm text-ink-500">Belum ada jadwal LK II cabang. Buat melalui menu Agenda dengan jenis LK II.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
