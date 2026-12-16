<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Masuk — Dashboard PA × BPL')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bpl-hmi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="hero-sunburst min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <a href="{{ route('publik') }}" class="inline-flex flex-col items-center gap-3 group">
                <div class="w-20 h-20 rounded-full bg-white p-1.5 shadow-xl ring-4 ring-gold-500/30 group-hover:scale-105 transition">
                    <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI" class="w-full h-full object-contain">
                </div>
                <div class="text-white">
                    <div class="text-lg font-extrabold tracking-tight">Dashboard PA × BPL</div>
                    <div class="text-xs text-hmi-100/80">HMI Cabang (P) Kabupaten Bekasi</div>
                </div>
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl border border-white/20 p-6 sm:p-8">
            @yield('konten')
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('publik') }}" class="text-xs text-hmi-100/80 hover:text-white transition">
                &larr; Kembali ke halaman publik
            </a>
        </div>
    </div>
</body>
</html>
