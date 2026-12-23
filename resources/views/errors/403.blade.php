@extends('layouts.publik')

@section('judul', '403 — Akses Ditolak')

@section('konten')
    <div class="min-h-dvh flex items-center justify-center p-6">
        <div class="fg-card max-w-md w-full p-8 text-center">
            <img src="{{ asset('images/3d/perisai.webp') }}" alt="" class="fg-gambar-kosong mx-auto">
            <div class="text-sm font-semibold text-hmi-700">403</div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink-950 mt-4">Akses Tidak Diizinkan</h1>
            <p class="mt-2 text-sm text-ink-600">
                {{ $exception->getMessage() ?: 'Peran akun Anda tidak memiliki hak akses untuk membuka halaman atau berkas ini.' }}
            </p>
            <div class="mt-6 flex justify-center gap-3">
                @auth
                    <a href="{{ route('beranda') }}" class="fg-btn-primary">Ke Beranda</a>
                @else
                    <a href="{{ route('publik') }}" class="fg-btn-primary">Ke Halaman Utama</a>
                @endauth
            </div>
        </div>
    </div>
@endsection
