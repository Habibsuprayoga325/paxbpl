<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Sistem Integrasi Kaderisasi dan Administrasi Elektronik — HMI Cabang (P) Kabupaten Bekasi')</title>
    <meta name="description" content="@yield('deskripsi', 'Sistem Integrasi Kaderisasi dan Administrasi Elektronik — Pendaftaran Latihan Kader I, jadwal kegiatan, direktori instruktur, dan layanan surat Bidang Pembinaan Anggota dan BPL HMI Cabang (P) Kabupaten Bekasi.')">
    <meta name="theme-color" content="#12211A">
    <link rel="icon" href="{{ asset('images/ikon/favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/ikon/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-figma.css') }}">
    <link rel="stylesheet" href="{{ asset('css/publik.css') }}?v=11">
    <script src="{{ asset('js/bendera-hmi.js') }}?v=3" defer></script>
</head>
<body class="pb">
    @yield('konten')
</body>
</html>
