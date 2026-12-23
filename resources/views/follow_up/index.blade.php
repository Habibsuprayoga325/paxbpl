@extends('layouts.app')

@section('judul', 'Follow Up & Upgrading')

@section('konten')
    <div class="mb-5">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/3d/papan-klip.webp') }}" alt="" class="fg-gambar-kepala">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Progres Follow Up &amp; Upgrading</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">Rekap otomatis dari kehadiran <strong>Hadir</strong> yang telah disahkan oleh pemateri / pengurus.</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-6">
        <div class="fg-card fg-stat max-sm:p-3.5">
            <div class="fg-stat-label">Total Kehadiran Disahkan</div>
            <div class="fg-stat-value mt-2">{{ $hadirList->count() }}</div>
        </div>
        <div class="fg-card fg-stat max-sm:p-3.5">
            <div class="fg-stat-label">Kehadiran 6 Bulan Terakhir</div>
            <div class="fg-stat-value mt-2">{{ $enamBulan }}</div>
        </div>
        <div class="fg-card fg-stat max-sm:p-3.5">
            <div class="fg-stat-label">Materi Terpenuhi</div>
            <div class="fg-stat-value mt-2">
                {{ $materiFu->where('jumlah', '>', 0)->count() + $materiUg->where('jumlah', '>', 0)->count() }} / {{ $materiFu->count() + $materiUg->count() }}
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        @foreach([
            ['judul' => 'Grafik Materi Follow Up', 'list' => $materiFu, 'bar' => 'bg-hmi-700'],
            ['judul' => 'Grafik Materi Upgrading', 'list' => $materiUg, 'bar' => 'bg-peach-500'],
        ] as $blok)
            @php($maks = max(1, $blok['list']->max('jumlah') ?? 1))
            <div class="fg-card p-4 sm:p-5">
                <h2 class="fg-card-title mb-4">{{ $blok['judul'] }}</h2>
                <div class="space-y-3">
                    @foreach($blok['list'] as $m)
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-ink-800">{{ $m['nama'] }}</span>
                                <span class="tabular-nums font-semibold text-ink-950">{{ $m['jumlah'] }} kali</span>
                            </div>
                            <div class="fg-bar">
                                <div class="h-full rounded-full {{ $blok['bar'] }}" style="width: {{ $m['jumlah'] > 0 ? round(($m['jumlah'] / $maks) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="fg-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-line-200 bg-canvas">
            <h2 class="fg-card-title">Riwayat Absensi yang Telah Disahkan</h2>
        </div>
        <div class="fg-table-wrap p-3 sm:p-4">
            <table class="fg-table bertumpuk">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Agenda &amp; Materi</th>
                        <th scope="col">Hasil Absensi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayat as $r)
                        <tr>
                            <td class="whitespace-nowrap tabular-nums">{{ $r->agenda?->tanggal?->format('d/m/Y') }}</td>
                            <td data-label="Agenda &amp; Materi"><div>
                                <div class="font-semibold text-ink-950">{{ $r->agenda?->judul }}</div>
                                <div class="text-[13px] text-ink-500">{{ $r->agenda?->tempat }}</div></div></td>
                            <td data-label="Hasil Absensi"><div>
                                @if($r->status_verifikasi === 'hadir')
                                    <span class="fg-status berhasil">Hadir</span>
                                @else
                                    <span class="fg-status bahaya">{{ ucfirst(str_replace('_', ' ', $r->status_verifikasi ?? 'tidak hadir')) }}</span>
                                @endif</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" ><x-ui.kosong gambar="papan-klip" class="sm:[&>img]:hidden">Belum ada riwayat absensi Follow Up / Upgrading yang disahkan.</x-ui.kosong></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
