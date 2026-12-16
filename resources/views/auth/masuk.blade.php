@extends('layouts.auth')

@section('judul', 'Masuk — Dashboard PA × BPL')

@section('konten')
    <h1 class="text-xl font-bold text-ink-950">Masuk ke Dashboard</h1>
    <p class="mt-1 text-xs sm:text-sm text-ink-600">Gunakan username atau email yang diberikan oleh pengurus cabang.</p>

    @if(session('sukses'))
        <div class="mt-4 rounded-xl bg-hmi-100 border border-hmi-600/30 text-hmi-900 px-3.5 py-2.5 text-xs sm:text-sm font-medium">
            {{ session('sukses') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mt-4 rounded-xl bg-danger-50 border border-danger-600/30 text-danger-700 px-3.5 py-2.5 text-xs sm:text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.proses') }}" class="mt-5 space-y-4" x-data="{ tampilSandi: false }">
        @csrf

        <div>
            <label for="login" class="block text-xs font-semibold text-ink-800 mb-1.5">Username atau Email</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username"
                   placeholder="contoh: admin.pa atau kom1.bekasi"
                   class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm text-ink-950 focus:border-hmi-700 focus:ring-2 focus:ring-hmi-700/20 outline-none transition">
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold text-ink-800 mb-1.5">Kata Sandi</label>
            <div class="relative">
                <input id="password" name="password" :type="tampilSandi ? 'text' : 'password'" required autocomplete="current-password"
                       placeholder="Masukkan kata sandi"
                       class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 pr-16 text-sm text-ink-950 focus:border-hmi-700 focus:ring-2 focus:ring-hmi-700/20 outline-none transition">
                <button type="button" @click="tampilSandi = !tampilSandi"
                        class="absolute inset-y-0 right-2 px-2 text-xs font-semibold text-ink-500 hover:text-hmi-700">
                    <span x-text="tampilSandi ? 'Tutup' : 'Lihat'"></span>
                </button>
            </div>
        </div>

        <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white font-bold text-sm transition shadow-sm cursor-pointer">
            Masuk
        </button>
    </form>

    <div class="mt-5 pt-4 border-t border-ink-200 text-xs text-ink-500 leading-relaxed">
        Lupa kata sandi atau akun terkunci? Hubungi <strong>Super Admin</strong> cabang untuk reset kata sandi sementara.
    </div>
@endsection
