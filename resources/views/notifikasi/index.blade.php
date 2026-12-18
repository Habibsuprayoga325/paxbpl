@extends('layouts.app')

@section('judul', 'Notifikasi')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Notifikasi</h1>
            <p class="text-sm text-ink-600 mt-0.5">Pemberitahuan otomatis dari aktivitas perkaderan dan keamanan akun Anda.</p>
        </div>
        @if($belumDibaca > 0)
            <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-xs sm:text-sm font-semibold text-ink-800 cursor-pointer">
                    Tandai Semua Dibaca ({{ $belumDibaca }})
                </button>
            </form>
        @endif
    </div>

    <div class="bg-white rounded-lg border border-line-200 divide-y divide-line-200 overflow-hidden">
        @forelse($notifikasiList as $n)
            <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                @csrf
                <button type="submit"
                        class="w-full text-left px-5 py-4 flex items-start justify-between gap-4 hover:bg-canvas transition cursor-pointer
                        {{ $n->dibaca_at ? '' : 'border-l-2 border-hmi-700 bg-hmi-50/50' }}">
                    <div class="min-w-0">
                        <p class="text-sm {{ $n->dibaca_at ? 'text-ink-600' : 'text-ink-950 font-semibold' }}">{{ $n->pesan }}</p>
                        <div class="text-xs text-ink-500 mt-1 flex items-center gap-2">
                            <span class="font-mono">{{ $n->created_at?->format('d/m/Y H:i') }} WIB</span>
                            @if(! $n->dibaca_at)
                                <span class="px-1.5 py-0.5 rounded bg-hmi-100 text-hmi-800 text-[10px] font-semibold">Baru</span>
                            @endif
                            @if($n->tautan)
                                <span class="text-hmi-700 font-semibold">Buka &rarr;</span>
                            @endif
                        </div>
                    </div>
                </button>
            </form>
        @empty
            <div class="p-10 text-center text-sm text-ink-500">Belum ada notifikasi.</div>
        @endforelse
    </div>

    @if($notifikasiList->hasPages())
        <div class="mt-4">{{ $notifikasiList->links() }}</div>
    @endif
@endsection
