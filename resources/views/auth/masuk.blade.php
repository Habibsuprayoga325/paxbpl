@extends('layouts.auth')

@section('judul', 'Masuk — Sistem Integrasi Kaderisasi dan Administrasi Elektronik')

@section('konten')
    <h1>Masuk ke dashboard</h1>
    <p class="pb-pengantar">Gunakan akun yang diberikan pengurus cabang.</p>

    @if(session('sukses'))
        <div class="pb-kabar" role="status">{{ session('sukses') }}</div>
    @endif

    @if($errors->any())
        <div class="pb-kabar galat" role="alert" id="galat-masuk">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.proses') }}" class="pb-form" x-data="{ tampil: false }">
        @csrf
        <div class="pb-kolom">
            <label for="login">Username atau email</label>
            <input id="login" name="login" type="text" class="pb-isian" value="{{ old('login') }}" required autofocus
                   autocomplete="username" autocapitalize="none" spellcheck="false"
                   @if($errors->any()) aria-invalid="true" aria-describedby="galat-masuk" @endif>
        </div>
        <div class="pb-kolom">
            <label for="password">Kata sandi</label>
            <div class="pb-sandi">
                <input id="password" name="password" type="password" :type="tampil ? 'text' : 'password'" class="pb-isian" required autocomplete="current-password">
                <button type="button" @click="tampil = !tampil" :aria-pressed="tampil" aria-label="Tampilkan kata sandi" x-text="tampil ? 'Tutup' : 'Lihat'">Lihat</button>
            </div>
        </div>
        <button type="submit" class="pb-tombol utama penuh">Masuk</button>
    </form>

    <p class="pb-auth-bantuan">Lupa kata sandi atau akun terkunci? Hubungi Super Admin cabang untuk mendapat kata sandi sementara.</p>
    <p class="pb-auth-bantuan">Ingin ikut LK I? Anda tidak perlu akun. <a class="pb-tautan" href="{{ route('publik') }}#agenda-lk1">Lihat jadwal dan daftar</a></p>
@endsection
