@extends('layouts.app')

@section('judul', 'Jadwal Memandu')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Jadwal Memandu Instruktur</h1>
        <p class="text-sm text-ink-600 mt-0.5">Menampilkan tugas LK I berdasarkan SK MoT / SK Screener BPL serta agenda di mana Anda ditunjuk sebagai pemateri.</p>
    </div>

    <div class="space-y-6">
        <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line-200 bg-canvas">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700">Penugasan LK I (SK MoT &amp; SK Screener)</h2>
            </div>
            <div class="divide-y divide-line-200">
                @forelse($lk1Memandu as $item)
                    @php($p = $item['pengajuan'])
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap gap-1.5 mb-1">
                                @foreach($item['peran'] as $pr)
                                    <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">{{ $pr }}</span>
                                @endforeach
                            </div>
                            <div class="font-bold text-ink-950">LK I — {{ $p->komisariat?->nama }}</div>
                            <div class="text-xs text-ink-600 mt-0.5">
                                <span class="font-mono">{{ $p->tanggal_mulai?->format('d/m/Y') }} – {{ $p->tanggal_selesai?->format('d/m/Y') }}</span> &middot; {{ $p->tempat }}
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($p->aksesMotAktif() && $p->peranInstrukturMot((int) auth()->user()->kader_id) !== null)
                                <a href="{{ route('peserta-lk1.index', ['pengajuan_id' => $p->id]) }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold">
                                    Buka Peserta LK I
                                </a>
                            @endif
                            @foreach($p->sk as $sk)
                                @if($sk->pdfBerkas)
                                    <a href="{{ route('berkas.dokumen', [$sk->pdfBerkas, 'unduh' => 1]) }}" class="px-3 py-2 rounded-md border border-line-300 text-xs font-semibold">Unduh {{ $sk->labelJenis() }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-ink-500">Belum ada penugasan LK I dari SK BPL.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line-200 bg-canvas">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700">Agenda Sebagai Pemateri</h2>
            </div>
            <div class="divide-y divide-line-200">
                @forelse($agendaPemateri as $a)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-ink-950">{{ $a->judul }}</div>
                            <div class="text-xs text-ink-600">
                                <span class="font-mono">{{ $a->tanggal?->format('d/m/Y') }} ({{ $a->jam_mulai }}–{{ $a->jam_selesai }})</span> &middot; {{ $a->tempat }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded border border-line-200 bg-canvas text-xs font-medium">{{ $a->labelStatus() }}</span>
                            @if($a->adalahFollowUpAtauUpgrading())
                                <a href="{{ route('absensi.index', ['agenda_id' => $a->id]) }}" class="px-3 py-1.5 rounded bg-hmi-700 text-white text-xs font-semibold">Absensi &amp; Nilai</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-ink-500">Belum ada jadwal agenda sebagai pemateri.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
