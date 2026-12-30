<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Himpunan Mahasiswa Islam Cabang (P) Kab. Bekasi')</title>
    <meta name="description" content="@yield('deskripsi', 'Laman resmi Himpunan Mahasiswa Islam (HMI) Cabang (P) Kabupaten Bekasi — jadwal kegiatan, pendaftaran Latihan Kader I, profil pengurus dan instruktur, serta layanan surat.')">
    <meta name="theme-color" content="#12211A">
    <link rel="icon" href="{{ asset('images/ikon/favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/ikon/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-figma.css') }}">
    <link rel="stylesheet" href="{{ asset('css/publik.css') }}?v=16">
    <script src="{{ asset('js/bendera-hmi.js') }}?v=3" defer></script>
</head>
<body class="pb">
    @yield('konten')
    <x-ui.loading-blocker />
</body>
</html>
