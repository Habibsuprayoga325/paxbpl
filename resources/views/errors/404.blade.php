@extends('layouts.publik')

@section('judul', '404 — Halaman Tidak Ditemukan')

@section('konten')
    <div class="min-h-dvh flex items-center justify-center p-6">
        <div class="fg-card max-w-md w-full p-8 text-center">
            <img src="{{ asset('images/3d/kaca-pembesar.webp') }}" alt="" class="fg-gambar-kosong mx-auto">
            <div class="text-sm font-semibold text-hmi-700">404</div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink-950 mt-4">Halaman Tidak Ditemukan</h1>
            <p class="mt-2 text-sm text-ink-600">Alamat yang Anda buka tidak tersedia atau data telah dipindahkan.</p>
            <div class="mt-6 flex justify-center">
                <a href="{{ auth()->check() ? route('beranda') : route('publik') }}"
                   class="fg-btn-primary">
                    Kembali
                </a>
            </div>
        </div>
    </div>
@endsection
