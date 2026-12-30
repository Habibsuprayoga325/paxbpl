<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Masuk — Sistem Integrasi Kaderisasi dan Administrasi Elektronik')</title>
    <meta name="theme-color" content="#12211A">
    <link rel="icon" href="{{ asset('images/ikon/favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/ikon/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-figma.css') }}">
    <link rel="stylesheet" href="{{ asset('css/publik.css') }}?v=9">
</head>
<body class="pb pb-auth">
    <div class="pb-auth-sisi">
        <a href="{{ route('publik') }}" class="pb-auth-merek">
            <img src="{{ asset('images/ikon/ikon-gelap.svg') }}" alt="" width="220" height="220">
            <span><strong>Sistem Integrasi Kaderisasi dan Administrasi Elektronik</strong><span>HMI Cabang (P) Kab. Bekasi</span></span>
        </a>
    </div>

    <main class="pb-auth-utama">
        <div class="pb-auth-atas">
            <a href="{{ route('publik') }}" class="pb-tautan" aria-label="Kembali ke halaman publik">Kembali</a>
        </div>
        <div class="pb-auth-isi">
            @yield('konten')
        </div>
    </main>
    <x-ui.loading-blocker />
</body>
</html>
