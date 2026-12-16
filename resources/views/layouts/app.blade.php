<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Dashboard') — Dashboard PA × BPL</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bpl-hmi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-hmi-50 text-ink-950 antialiased min-h-screen flex flex-col" x-data="{ menuMobile: false }">
    {{-- Topbar Hijau HMI Gelap --}}
    <header class="sticky top-0 z-30 bg-hmi-900 text-white border-b border-hmi-800 shadow-xs">
        <div class="px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="menuMobile = !menuMobile"
                        class="lg:hidden p-2 rounded-lg text-hmi-100 hover:bg-hmi-800 cursor-pointer" aria-label="Buka menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>
                <a href="{{ route('beranda') }}" class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI"
                         class="w-9 h-9 rounded-full bg-white p-0.5 object-contain shrink-0">
                    <div class="min-w-0">
                        <div class="font-bold text-sm leading-tight truncate">Dashboard PA × BPL</div>
                        <div class="text-[11px] text-hmi-100/75 truncate hidden sm:block">HMI Cabang (P) Kabupaten Bekasi</div>
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                {{-- Tombol Beralih Peran (khusus Kader lulus SC aktif) --}}
                @if($bisaBeralihInstruktur)
                    <form method="POST" action="{{ route('peran.beralih') }}">
                        @csrf
                        <input type="hidden" name="ke" value="{{ $peranAktif === 'instruktur' ? 'kader' : 'instruktur' }}">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer
                                {{ $peranAktif === 'instruktur'
                                    ? 'bg-white/15 hover:bg-white/25 text-white border border-white/25'
                                    : 'bg-gold-500 hover:bg-gold-600 text-ink-950 shadow-xs' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                            <span>{{ $peranAktif === 'instruktur' ? 'Ke Mode Kader' : 'Ke Mode Instruktur' }}</span>
                        </button>
                    </form>
                @endif

                {{-- Chip Peran Aktif --}}
                <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold
                    {{ $peranAktif === 'instruktur' ? 'bg-gold-500/20 text-gold-100 border border-gold-500/40' : 'bg-white/10 text-hmi-100 border border-white/15' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $peranAktif === 'instruktur' ? 'bg-gold-500' : 'bg-hmi-500' }}"></span>
                    {{ $labelPeranAktif }}
                </span>

                {{-- Notifikasi --}}
                <a href="{{ route('notifikasi.index') }}"
                   class="relative p-2 rounded-lg text-hmi-100 hover:bg-hmi-800 transition" title="Notifikasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                    @if($notifBelumDibaca > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-gold-500 text-ink-950 text-[10px] font-extrabold flex items-center justify-center">
                            {{ $notifBelumDibaca > 99 ? '99+' : $notifBelumDibaca }}
                        </span>
                    @endif
                </a>

                {{-- Dropdown Akun --}}
                <div class="relative" x-data="{ buka: false }" @click.outside="buka = false">
                    <button type="button" @click="buka = !buka"
                            class="flex items-center gap-2 pl-2 pr-2.5 py-1.5 rounded-lg hover:bg-hmi-800 transition cursor-pointer">
                        <div class="w-7 h-7 rounded-full bg-gold-500 text-ink-950 font-extrabold text-xs flex items-center justify-center">
                            {{ mb_strtoupper(mb_substr($pengguna->nama, 0, 1)) }}
                        </div>
                        <span class="hidden sm:block text-xs font-semibold max-w-[120px] truncate">{{ $pengguna->nama }}</span>
                        <svg class="w-3.5 h-3.5 text-hmi-100/70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                    </button>

                    <div x-show="buka" x-cloak x-transition
                         class="absolute right-0 mt-2 w-56 rounded-xl bg-white text-ink-950 shadow-xl border border-ink-200 py-1.5 z-50">
                        <div class="px-3.5 py-2 border-b border-ink-200">
                            <div class="text-xs font-bold truncate">{{ $pengguna->nama }}</div>
                            <div class="text-[11px] text-ink-500 truncate">{{ $pengguna->username }} &middot; {{ $labelPeranAktif }}</div>
                        </div>
                        <a href="{{ route('sandi.edit') }}" class="block px-3.5 py-2 text-xs font-medium text-ink-800 hover:bg-hmi-50">
                            Ganti Kata Sandi
                        </a>
                        <a href="{{ route('publik') }}" class="block px-3.5 py-2 text-xs font-medium text-ink-800 hover:bg-hmi-50">
                            Lihat Halaman Publik
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-ink-200 mt-1 pt-1">
                            @csrf
                            <button type="submit" class="w-full text-left px-3.5 py-2 text-xs font-semibold text-danger-600 hover:bg-danger-50 cursor-pointer">
                                Keluar dari Akun
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="flex-1 flex">
        {{-- Overlay Mobile --}}
        <div x-show="menuMobile" x-cloak @click="menuMobile = false"
             class="fixed inset-0 bg-ink-950/50 z-30 lg:hidden"></div>

        {{-- Sidebar Navigasi --}}
        <aside :class="menuMobile ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:static inset-y-0 left-0 z-40 w-64 bg-white border-r border-ink-200 flex flex-col transition-transform duration-200 pt-16 lg:pt-0">
            <div class="p-4 border-b border-ink-200 lg:hidden flex items-center justify-between">
                <span class="font-bold text-sm text-hmi-900">Menu {{ $labelPeranAktif }}</span>
                <button type="button" @click="menuMobile = false" class="text-xs text-ink-500 font-semibold">Tutup</button>
            </div>

            <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
                <div class="px-3 pt-1 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-ink-500">
                    Menu Aktif (Tahap 1)
                </div>

                @foreach($menuSidebar as $item)
                    @if(isset($item['route']))
                        @php
                            $aktif = request()->routeIs($item['pattern'] ?? $item['route']);
                        @endphp
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition
                           {{ $aktif
                               ? 'bg-hmi-700 text-white shadow-xs font-semibold'
                               : 'text-ink-800 hover:bg-hmi-50 hover:text-hmi-800' }}">
                            <span class="truncate">{{ $item['label'] }}</span>
                            @if(($item['route'] ?? '') === 'notifikasi.index' && $notifBelumDibaca > 0)
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $aktif ? 'bg-gold-500 text-ink-950' : 'bg-gold-100 text-gold-700' }}">
                                    {{ $notifBelumDibaca }}
                                </span>
                            @endif
                        </a>
                    @endif
                @endforeach

                @php
                    $menuTahapBerikut = collect($menuSidebar)->filter(fn ($m) => isset($m['tahap']));
                @endphp
                @if($menuTahapBerikut->isNotEmpty())
                    <div class="px-3 pt-5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-ink-500">
                        Peta Fitur Berikutnya
                    </div>
                    @foreach($menuTahapBerikut as $item)
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs text-ink-500/80 select-none">
                            <span class="truncate">{{ $item['label'] }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-ink-200/70 text-ink-600 text-[10px] font-semibold shrink-0">
                                Tahap {{ $item['tahap'] }}
                            </span>
                        </div>
                    @endforeach
                @endif
            </nav>

            <div class="p-3 border-t border-ink-200 bg-hmi-50/60 text-[11px] text-ink-500">
                <div class="font-semibold text-ink-800 truncate">{{ $pengguna->nama }}</div>
                <div class="truncate">Peran: {{ $labelPeranAktif }}</div>
            </div>
        </aside>

        {{-- Konten Utama --}}
        <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            {{-- Banner Kata Sandi Sementara (tampil sekali saja, tidak disimpan plain di DB) --}}
            @if(session('sandi_sementara'))
                @php($tmp = session('sandi_sementara'))
                <div class="mb-5 rounded-2xl bg-gold-50 border-2 border-gold-500/50 p-4 sm:p-5 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-extrabold uppercase tracking-wider text-gold-700">{{ $tmp['judul'] }}</div>
                            <p class="mt-1 text-sm text-ink-950">
                                Catat dan serahkan kredensial ini ke <strong>{{ $tmp['nama'] }}</strong>. Kata sandi hanya ditampilkan <strong>satu kali</strong> ini dan wajib diganti saat login pertama.
                            </p>
                            <div class="mt-2.5 flex flex-wrap items-center gap-3 text-sm">
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-ink-200">
                                    Username: <strong class="font-mono text-hmi-900">{{ $tmp['username'] }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-ink-200">
                                    Sandi Sementara: <strong class="font-mono text-hmi-900">{{ $tmp['sandi'] }}</strong>
                                </span>
                            </div>
                        </div>
                        <button type="button"
                                onclick="window.salinTeks('Username: {{ $tmp['username'] }} | Sandi Sementara: {{ $tmp['sandi'] }}', this)"
                                class="px-4 py-2 rounded-xl bg-hmi-900 hover:bg-hmi-800 text-white text-xs font-bold shrink-0 cursor-pointer">
                            Salin Kredensial
                        </button>
                    </div>
                </div>
            @endif

            {{-- Flash Pesan Sukses / Galat / Validasi --}}
            @if(session('sukses'))
                <div class="mb-5 rounded-xl bg-hmi-100 border border-hmi-600/30 text-hmi-900 px-4 py-3 text-sm font-medium flex items-center justify-between gap-3">
                    <span>{{ session('sukses') }}</span>
                </div>
            @endif

            @if(session('galat'))
                <div class="mb-5 rounded-xl bg-danger-50 border border-danger-600/30 text-danger-700 px-4 py-3 text-sm font-medium">
                    {{ session('galat') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-danger-50 border border-danger-600/30 text-danger-700 px-4 py-3 text-sm space-y-1">
                    <div class="font-bold">Periksa kembali input Anda:</div>
                    @foreach($errors->all() as $err)
                        <div>• {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @yield('konten')
        </main>
    </div>
</body>
</html>
