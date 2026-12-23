@extends('layouts.app')

@section('judul', 'Notifikasi')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/3d/lonceng.webp') }}" alt="" class="fg-gambar-kepala">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Notifikasi</h1>
                    <p class="mt-1 text-sm text-ink-600 max-w-3xl">Pemberitahuan otomatis dari aktivitas perkaderan dan keamanan akun Anda.</p>
                </div>
            </div>
        </div>
        @if($belumDibaca > 0)
            <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                @csrf
                <button type="submit" class="fg-btn-secondary">
                    Tandai Semua Dibaca ({{ $belumDibaca }})
                </button>
            </form>
        @endif
    </div>

    <div class="fg-card divide-y divide-line-200 overflow-hidden">
        @forelse($notifikasiList as $n)
            <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                @csrf
                <button type="submit"
                        class="w-full text-left px-5 py-4 flex items-start justify-between gap-4 hover:bg-canvas transition cursor-pointer {{ $n->dibaca_at ? '' : 'border-l-2 border-hmi-700 bg-hmi-50/50' }}">
                    <div class="min-w-0">
                        <p class="text-sm {{ $n->dibaca_at ? 'text-ink-600' : 'text-ink-950 font-semibold' }}">{{ $n->pesan }}</p>
                        <div class="text-[13px] text-ink-500 mt-1 flex items-center gap-2">
                            <span class="tabular-nums">{{ $n->created_at?->format('d/m/Y H:i') }} WIB</span>
                            @if(! $n->dibaca_at)
                                <span class="fg-status berhasil">Baru</span>
                            @endif
                            @if($n->tautan)
                                <span class="text-hmi-700 font-semibold">Buka &rarr;</span>
                            @endif
                        </div>
                    </div>
                </button>
            </form>
        @empty
            <x-ui.kosong gambar="lonceng" class="sm:[&>img]:hidden">Belum ada notifikasi.</x-ui.kosong>
        @endforelse
    </div>

    @if($notifikasiList->hasPages())
        <div class="mt-4">{{ $notifikasiList->links() }}</div>
    @endif
@endsection
