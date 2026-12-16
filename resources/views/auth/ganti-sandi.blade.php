@extends('layouts.auth')

@section('judul', 'Ganti Kata Sandi — Dashboard PA × BPL')

@section('konten')
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950">
                {{ $wajib ? 'Buat Kata Sandi Baru' : 'Ganti Kata Sandi' }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-ink-600">
                @if($wajib)
                    Demi keamanan akun <strong>{{ auth()->user()->username }}</strong>, Anda wajib mengganti kata sandi sementara sebelum masuk ke dashboard.
                @else
                    Perbarui kata sandi akun Anda secara berkala. Minimal 8 karakter kombinasi huruf dan angka.
                @endif
            </p>
        </div>
    </div>

    @if(session('peringatan'))
        <div class="mt-4 rounded-xl bg-gold-100 border border-gold-500/40 text-gold-700 px-3.5 py-2.5 text-xs sm:text-sm font-medium">
            {{ session('peringatan') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mt-4 rounded-xl bg-danger-50 border border-danger-600/30 text-danger-700 px-3.5 py-2.5 text-xs sm:text-sm space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('sandi.update') }}" class="mt-5 space-y-4">
        @csrf

        @if(! $wajib)
            <div>
                <label for="password_lama" class="block text-xs font-semibold text-ink-800 mb-1.5">Kata Sandi Saat Ini</label>
                <input id="password_lama" name="password_lama" type="password" required autocomplete="current-password"
                       class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm focus:border-hmi-700 focus:ring-2 focus:ring-hmi-700/20 outline-none">
            </div>
        @endif

        <div>
            <label for="password_baru" class="block text-xs font-semibold text-ink-800 mb-1.5">Kata Sandi Baru</label>
            <input id="password_baru" name="password_baru" type="password" required autocomplete="new-password"
                   placeholder="Minimal 8 karakter (huruf & angka)"
                   class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm focus:border-hmi-700 focus:ring-2 focus:ring-hmi-700/20 outline-none">
        </div>

        <div>
            <label for="password_baru_confirmation" class="block text-xs font-semibold text-ink-800 mb-1.5">Ulangi Kata Sandi Baru</label>
            <input id="password_baru_confirmation" name="password_baru_confirmation" type="password" required autocomplete="new-password"
                   placeholder="Ketik ulang kata sandi baru"
                   class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm focus:border-hmi-700 focus:ring-2 focus:ring-hmi-700/20 outline-none">
        </div>

        <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white font-bold text-sm transition cursor-pointer">
            Simpan Kata Sandi Baru
        </button>
    </form>

    <div class="mt-5 pt-4 border-t border-ink-200 flex items-center justify-between text-xs">
        @if(! $wajib)
            <a href="{{ route('beranda') }}" class="text-hmi-700 font-semibold hover:underline">&larr; Kembali ke Beranda</a>
        @else
            <span class="text-ink-500">Langkah wajib keamanan awal</span>
        @endif

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-danger-600 font-semibold hover:underline cursor-pointer">Keluar</button>
        </form>
    </div>
@endsection
