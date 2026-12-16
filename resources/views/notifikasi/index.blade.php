@extends('layouts.app')

@section('judul', 'Notifikasi')

@section('konten')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-ink-950">Notifikasi</h1>
            <p class="text-sm text-ink-600 mt-0.5">Pemberitahuan otomatis dari aktivitas perkaderan dan keamanan akun Anda.</p>
        </div>
        @if($belumDibaca > 0)
            <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl border border-ink-200 bg-white hover:bg-hmi-50 text-xs sm:text-sm font-bold text-hmi-800 cursor-pointer">
                    Tandai Semua Sudah Dibaca ({{ $belumDibaca }})
                </button>
            </form>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-ink-200 divide-y divide-ink-200/70 overflow-hidden">
        @forelse($notifikasiList as $n)
            <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                @csrf
                <button type="submit"
                        class="w-full text-left px-5 py-4 flex items-start justify-between gap-4 hover:bg-hmi-50/70 transition cursor-pointer {{ $n->dibaca_at ? '' : 'bg-gold-50/50' }}">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ $n->dibaca_at ? 'bg-ink-200' : 'bg-gold-500' }}"></span>
                        <div>
                            <p class="text-sm {{ $n->dibaca_at ? 'text-ink-600' : 'text-ink-950 font-semibold' }}">{{ $n->pesan }}</p>
                            <div class="text-xs text-ink-500 mt-1">
                                {{ $n->created_at?->format('d/m/Y H:i') }} &middot; {{ $n->created_at?->diffForHumans() }}
                                @if($n->tautan)
                                    <span class="text-hmi-700 font-semibold ml-1">Buka &rarr;</span>
                                @endif
                            </div>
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
