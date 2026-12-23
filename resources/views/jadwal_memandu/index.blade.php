@extends('layouts.app')

@section('judul', 'Jadwal Memandu')

@section('konten')
    <div class="mb-5">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/3d/kalender.webp') }}" alt="" class="fg-gambar-kepala">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Jadwal Memandu Instruktur</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">Menampilkan tugas LK I berdasarkan SK MoT / SK Screener BPL serta agenda di mana Anda ditunjuk sebagai pemateri.</p>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="fg-card overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line-200 bg-canvas">
                <h2 class="fg-card-title">Penugasan LK I (SK MoT &amp; SK Screener)</h2>
            </div>
            <div class="divide-y divide-line-200">
                @forelse($lk1Memandu as $item)
                    @php($p = $item['pengajuan'])
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap gap-1.5 mb-1">
                                @foreach($item['peran'] as $pr)
                                    <span class="fg-status khusus">{{ $pr }}</span>
                                @endforeach
                            </div>
                            <div class="font-bold text-ink-950">LK I — {{ $p->komisariat?->nama }}</div>
                            <div class="text-[13px] text-ink-600 mt-0.5">
                                <span class="tabular-nums">{{ $p->tanggal_mulai?->format('d/m/Y') }} – {{ $p->tanggal_selesai?->format('d/m/Y') }}</span> &middot; {{ $p->tempat }}
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($p->aksesMotAktif() && $p->peranInstrukturMot((int) auth()->user()->kader_id) !== null)
                                <a href="{{ route('peserta-lk1.index', ['pengajuan_id' => $p->id]) }}" class="fg-btn-primary">
                                    Buka Peserta LK I
                                </a>
                            @endif
                            @foreach($p->sk as $sk)
                                @if($sk->pdfBerkas)
                                    <a href="{{ route('berkas.dokumen', $sk->pdfBerkas) }}" data-pdf-preview data-pdf-judul="{{ $sk->labelJenis() }} — {{ $p->komisariat?->nama }}" class="fg-btn-secondary">Lihat {{ $sk->labelJenis() }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @empty
                    <x-ui.kosong gambar="papan-klip">Belum ada penugasan LK I dari SK BPL.</x-ui.kosong>
                @endforelse
            </div>
        </div>

        <div class="fg-card overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line-200 bg-canvas">
                <h2 class="fg-card-title">Agenda Sebagai Pemateri</h2>
            </div>
            <div class="divide-y divide-line-200">
                @forelse($agendaPemateri as $a)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-ink-950">{{ $a->judul }}</div>
                            <div class="text-[13px] text-ink-600">
                                <span class="tabular-nums">{{ $a->tanggal?->format('d/m/Y') }} ({{ $a->jam_mulai }}–{{ $a->jam_selesai }})</span> &middot; {{ $a->tempat }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="fg-status">{{ $a->labelStatus() }}</span>
                            @if($a->adalahFollowUpAtauUpgrading())
                                <a href="{{ route('absensi.index', ['agenda_id' => $a->id]) }}" class="fg-btn-primary fg-btn-sm">Absensi &amp; Nilai</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-ui.kosong gambar="kalender" class="sm:[&>img]:hidden">Belum ada jadwal agenda sebagai pemateri.</x-ui.kosong>
                @endforelse
            </div>
        </div>
    </div>
@endsection
