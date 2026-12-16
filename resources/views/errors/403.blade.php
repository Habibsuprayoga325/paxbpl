@extends('layouts.publik')

@section('judul', '403 — Akses Ditolak')

@section('konten')
    <div class="flex-1 flex items-center justify-center p-6">
        <div class="max-w-md w-full bg-white rounded-2xl border border-ink-200 p-8 text-center shadow-sm">
            <div class="mx-auto w-14 h-14 rounded-2xl bg-danger-50 text-danger-600 font-extrabold text-xl flex items-center justify-center">403</div>
            <h1 class="mt-4 text-xl font-bold text-ink-950">Akses Tidak Diizinkan</h1>
            <p class="mt-2 text-sm text-ink-600">
                {{ $exception->getMessage() ?: 'Peran akun Anda tidak memiliki hak akses untuk membuka halaman atau berkas ini.' }}
            </p>
            <div class="mt-6 flex justify-center gap-3">
                @auth
                    <a href="{{ route('beranda') }}" class="px-4 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-sm font-semibold">Ke Beranda</a>
                @else
                    <a href="{{ route('publik') }}" class="px-4 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-sm font-semibold">Ke Halaman Utama</a>
                @endauth
            </div>
        </div>
    </div>
@endsection
