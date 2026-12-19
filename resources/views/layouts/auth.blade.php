<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Masuk — Dashboard PA × BPL')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bpl-hmi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-figma.css') }}">
</head>
<body class="bg-canvas text-ink-950 min-h-screen antialiased">
    <div class="min-h-screen grid lg:grid-cols-12">
        {{-- Panel Kiri Nuansa Figma (#456086 Slate Navy + Aksen Peach #F8BD8D) --}}
        <div class="hidden lg:flex lg:col-span-5 text-white flex-col justify-between p-10"
             style="background: linear-gradient(155deg, #334866 0%, #456086 58%, #5D7496 100%); border-right: 1px solid #ECE6E3;">
            <a href="{{ route('publik') }}" class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-white p-1.5 shrink-0" style="box-shadow: 0 2px 8px rgba(0,0,0,0.12);">
                    <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI" class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="font-bold text-base leading-tight">Dashboard PA × BPL</div>
                    <div class="text-xs text-white/75">HMI Cabang (P) Kabupaten Bekasi</div>
                </div>
            </a>

            <div class="space-y-4 max-w-sm">
                <div class="w-12 h-1 rounded-full" style="background: #F8BD8D;"></div>
                <h2 class="text-2xl font-bold leading-snug tracking-tight">
                    Sistem Informasi Perkaderan &amp; Pengelolaan Latihan
                </h2>
                <p class="text-sm text-white/80 leading-relaxed">
                    Akses terbatas untuk Pengurus Bidang PA, BPL, Pengurus Komisariat, Instruktur, dan Kader HMI Cabang (Persiapan) Kabupaten Bekasi.
                </p>
            </div>

            <div class="text-xs text-white/60 border-t border-white/15 pt-5">
                Yakin Usaha Sampai &middot; HMI Cabang (P) Kabupaten Bekasi
            </div>
        </div>

        {{-- Panel Kanan Form Autentikasi --}}
        <div class="lg:col-span-7 flex flex-col justify-center items-center p-6 sm:p-10" style="background: #FAF6F4;">
            <div class="w-full max-w-md">
                <div class="lg:hidden flex items-center gap-3 mb-6">
                    <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI" class="w-10 h-10 object-contain">
                    <div>
                        <div class="font-bold text-base text-ink-950 leading-tight">Dashboard PA × BPL</div>
                        <div class="text-xs text-ink-500">HMI Cabang (P) Kabupaten Bekasi</div>
                    </div>
                </div>

                <div class="fg-card p-6 sm:p-8">
                    @yield('konten')
                </div>

                <div class="mt-5 text-center">
                    <a href="{{ route('publik') }}" class="text-xs font-medium text-ink-600 hover:text-hmi-700 transition">
                        &larr; Kembali ke halaman publik
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
