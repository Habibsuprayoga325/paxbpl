@extends('layouts.app')

@section('judul', 'Follow Up & Upgrading')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Progres Follow Up &amp; Upgrading</h1>
        <p class="text-sm text-ink-600 mt-0.5">Rekap otomatis dari kehadiran <strong>Hadir</strong> yang telah disahkan oleh pemateri / pengurus.</p>
    </div>

    <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
        <div class="p-5">
            <div class="text-xs text-ink-500">Total Kehadiran Disahkan</div>
            <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $hadirList->count() }}</div>
        </div>
        <div class="p-5">
            <div class="text-xs text-ink-500">Kehadiran 6 Bulan Terakhir</div>
            <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $enamBulan }}</div>
        </div>
        <div class="p-5">
            <div class="text-xs text-ink-500">Materi Terpenuhi</div>
            <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-gold-700">
                {{ $materiFu->where('jumlah', '>', 0)->count() + $materiUg->where('jumlah', '>', 0)->count() }} / {{ $materiFu->count() + $materiUg->count() }}
            </div>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-6 mb-6">
        @foreach([
            ['judul' => 'Grafik Materi Follow Up', 'list' => $materiFu, 'bar' => 'bg-hmi-700'],
            ['judul' => 'Grafik Materi Upgrading', 'list' => $materiUg, 'bar' => 'bg-gold-600'],
        ] as $blok)
            @php($maks = max(1, $blok['list']->max('jumlah') ?? 1))
            <div class="bg-white border border-line-200 rounded-lg p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700 mb-4">{{ $blok['judul'] }}</h2>
                <div class="space-y-3">
                    @foreach($blok['list'] as $m)
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-ink-800">{{ $m['nama'] }}</span>
                                <span class="font-mono font-semibold text-ink-950">{{ $m['jumlah'] }} kali</span>
                            </div>
                            <div class="w-full h-2 bg-canvas border border-line-200 rounded-sm overflow-hidden">
                                <div class="h-full {{ $blok['bar'] }}" style="width: {{ $m['jumlah'] > 0 ? round(($m['jumlah'] / $maks) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-line-200 bg-canvas">
            <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700">Riwayat Absensi yang Telah Disahkan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-canvas/60 border-b border-line-200 text-xs uppercase text-ink-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Agenda &amp; Materi</th>
                        <th class="px-4 py-3 font-semibold">Hasil Absensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-200">
                    @forelse($riwayat as $r)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-ink-600 whitespace-nowrap">{{ $r->agenda?->tanggal?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-ink-950">{{ $r->agenda?->judul }}</div>
                                <div class="text-xs text-ink-500">{{ $r->agenda?->tempat }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if($r->status_verifikasi === 'hadir')
                                    <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">Hadir</span>
                                @else
                                    <span class="px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 text-xs font-semibold">{{ ucfirst(str_replace('_', ' ', $r->status_verifikasi ?? 'tidak hadir')) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-8 text-center text-ink-500">Belum ada riwayat absensi Follow Up / Upgrading yang disahkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
