@extends('layouts.auth')

@section('judul', 'Ganti Kata Sandi — Sistem Integrasi Kaderisasi dan Administrasi Elektronik')

@section('konten')
    <h1>{{ $wajib ? 'Buat kata sandi baru' : 'Ganti kata sandi' }}</h1>
    <p class="pb-pengantar">
        @if($wajib)
            Akun <strong>{{ auth()->user()->username }}</strong> masih memakai kata sandi sementara. Ganti dulu sebelum masuk ke dashboard.
        @else
            Perangkat lain yang masih masuk dengan akun ini akan otomatis keluar.
        @endif
    </p>

    @if(session('peringatan'))
        <div class="pb-kabar" role="status">{{ session('peringatan') }}</div>
    @endif

    <form method="POST" action="{{ route('sandi.update') }}" class="pb-form" x-data="{ tampil: false }">
        @csrf
        @foreach(array_filter([
            $wajib ? null : ['password_lama', 'Kata sandi saat ini', 'current-password', null],
            ['password_baru', 'Kata sandi baru', 'new-password', 'Minimal 8 karakter, berisi huruf dan angka.'],
            ['password_baru_confirmation', 'Ulangi kata sandi baru', 'new-password', null],
        ]) as [$nama, $label, $isiOtomatis, $bantuan])
            <div class="pb-kolom">
                <label for="{{ $nama }}">{{ $label }}</label>
                <div class="pb-sandi">
                    <input id="{{ $nama }}" name="{{ $nama }}" type="password" :type="tampil ? 'text' : 'password'" class="pb-isian" required autocomplete="{{ $isiOtomatis }}"
                           aria-describedby="{{ $nama }}-ket" @error($nama) aria-invalid="true" @enderror>
                    <button type="button" @click="tampil = !tampil" :aria-pressed="tampil" aria-label="Tampilkan kata sandi" x-text="tampil ? 'Tutup' : 'Lihat'">Lihat</button>
                </div>
                <div id="{{ $nama }}-ket">
                    @if($bantuan)<p class="pb-bantuan">{{ $bantuan }}</p>@endif
                    @foreach($errors->get($nama) as $pesan)<p class="pb-galat">{{ $pesan }}</p>@endforeach
                </div>
            </div>
        @endforeach
        <button type="submit" class="pb-tombol utama penuh">Simpan kata sandi baru</button>
    </form>

    <div class="pb-auth-kaki">
        @if(! $wajib)
            <a href="{{ route('beranda') }}" class="pb-tautan">Kembali ke Beranda</a>
        @else
            <span></span>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="pb-tautan">Keluar</button>
        </form>
    </div>
@endsection
