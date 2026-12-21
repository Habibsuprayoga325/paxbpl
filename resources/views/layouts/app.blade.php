<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Dashboard') — Dashboard PA × BPL</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bpl-hmi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bookman-font.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-figma.css') }}">
</head>
<body class="bg-canvas text-ink-950 antialiased min-h-screen flex" x-data="{ menuMobile: false }">
    {{-- Overlay Mobile --}}
    <div x-show="menuMobile" x-cloak @click="menuMobile = false"
         class="fixed inset-0 bg-ink-950/50 z-30 lg:hidden"></div>

    {{-- Sidebar Vertikal Terang ala Template Figma (#FFFFFF + Pill Aktif #EFEAE8 + Ikon Panah Bulat) --}}
    <aside :class="menuMobile ? 'translate-x-0' : 'max-lg:-translate-x-full'"
           class="fixed lg:sticky top-0 inset-y-0 left-0 z-40 h-screen fg-sidebar flex flex-col transition-transform duration-150 shrink-0">
        {{-- Identitas Lembaga --}}
        <div class="h-[70px] px-5 flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl p-1 shrink-0" style="background: #F4F0EE; border: 1px solid #ECE6E3;">
                    <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <div class="font-bold text-[15px] text-ink-950 leading-tight truncate">PA × BPL</div>
                    <div class="text-[11px] text-ink-500 truncate">HMI Kab. Bekasi</div>
                </div>
            </a>
            <button type="button" @click="menuMobile = false" class="lg:hidden text-xs font-semibold text-ink-500 hover:text-ink-950 cursor-pointer">Tutup</button>
        </div>

        {{-- Daftar Navigasi dengan Ikon Bersih & Pill Aktif Taupe --}}
        <nav class="flex-1 py-2 space-y-1 overflow-y-auto">
            @foreach($menuSidebar as $item)
                @php
                    $polaList = array_filter(explode('|', (string) ($item['pattern'] ?? $item['route'])));
                    $aktif = false;
                    foreach ($polaList as $pola) {
                        if (request()->routeIs($pola)) {
                            $aktif = true;
                            break;
                        }
                    }
                    $r = (string) ($item['route'] ?? '');
                @endphp
                <a href="{{ route($item['route']) }}" class="fg-nav-item {{ $aktif ? 'aktif' : '' }}">
                    <span class="flex items-center gap-3 min-w-0">
                        @if($r === 'beranda')
                            <svg class="fg-nav-icon" viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="3" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="2"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2"/></svg>
                        @elseif($r === 'workspace.index')
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        @elseif($r === 'workspace.admin')
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/></svg>
                        @elseif(str_contains($r, 'agenda') || str_contains($r, 'jadwal'))
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                        @elseif(str_contains($r, 'tugas') || str_contains($r, 'absensi'))
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        @elseif(str_contains($r, 'kader') || str_contains($r, 'instruktur') || str_contains($r, 'peserta') || str_contains($r, 'pendaftar') || str_contains($r, 'akun'))
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                        @elseif(str_contains($r, 'mandat') || str_contains($r, 'surat') || str_contains($r, 'lk1'))
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                        @elseif(str_contains($r, 'ic.') || str_contains($r, 'sertifikat') || str_contains($r, 'follow'))
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342"/></svg>
                        @elseif(str_contains($r, 'arsip') || str_contains($r, 'backup') || str_contains($r, 'riwayat'))
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
                        @else
                            <svg class="fg-nav-icon" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                        @endif
                        <span class="truncate">{{ $item['label'] }}</span>
                    </span>

                    @if(($item['badge'] ?? '') === 'tugas' && ($tugasMenunggu ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-white font-mono text-[10px] font-bold shrink-0" style="background: #844685;">
                            {{ $tugasMenunggu > 99 ? '99+' : $tugasMenunggu }}
                        </span>
                    @elseif($aktif)
                        <span class="fg-nav-arrow" aria-hidden="true">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Kartu Ringkas Peran & Akun (Gaya Kartu Peach-Taupe Figma) --}}
        <div class="px-4 pb-3 shrink-0">
            <div class="fg-promo-card text-center space-y-2">
                <div class="text-[11px] font-semibold uppercase tracking-wider" style="color: #456086;">{{ $labelPeranAktif }}</div>
                <div class="text-xs font-bold text-ink-950 truncate">{{ $pengguna->nama }}</div>
                <div class="text-[10.5px] font-mono text-ink-600 truncate">{{ $pengguna->username }}</div>
                @if($bisaBeralihInstruktur)
                    <form method="POST" action="{{ route('peran.beralih') }}" class="pt-1">
                        @csrf
                        <input type="hidden" name="ke" value="{{ $peranAktif === 'instruktur' ? 'kader' : 'instruktur' }}">
                        <button type="submit" class="w-full py-1.5 px-3 text-[11.5px] fg-btn-black cursor-pointer">
                            {{ $peranAktif === 'instruktur' ? 'Beralih ke Kader' : 'Beralih ke Instruktur' }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('publik') }}" class="inline-block w-full py-1.5 px-3 text-[11.5px] fg-btn-black mt-1">
                        Portal Publik
                    </a>
                @endif
            </div>
        </div>

        {{-- Tombol Keluar (Logout) ala Figma dengan Ikon Lingkaran Hitam --}}
        <div class="px-5 py-3.5 border-t border-line-200 shrink-0">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="fg-logout-btn">
                    <span class="fg-logout-icon">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                    </span>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Kolom Kanan: Topbar Putih Bersih + Area Konten Kanvas Hangat (#FAF6F4) --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="sticky top-0 z-20 fg-topbar px-4 sm:px-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <button type="button" @click="menuMobile = !menuMobile"
                        class="lg:hidden p-2 rounded-lg border border-line-200 text-ink-800 hover:bg-canvas cursor-pointer shrink-0" aria-label="Buka menu">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                {{-- Kolom Pencarian Cepat Menu ala Template Figma --}}
                @php
                    $menuCariJson = collect($menuSidebar)->map(fn ($m) => [
                        'label' => $m['label'],
                        'url' => route($m['route']),
                    ])->values();
                @endphp
                <div class="fg-topbar-search"
                     x-data="{
                        kata: '',
                        daftar: @js($menuCariJson),
                        get hasil() {
                            const q = this.kata.trim().toLowerCase();
                            if (!q) return [];
                            return this.daftar.filter(i => i.label.toLowerCase().includes(q));
                        }
                     }"
                     @click.outside="kata = ''">
                    <svg class="w-4 h-4 text-ink-500 pointer-events-none" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                    <input type="text" x-model="kata" placeholder="Cari menu atau fitur di sini..." class="fg-search-input" autocomplete="off">
                    <div x-show="kata.trim().length > 0" x-cloak
                         class="absolute left-0 right-0 mt-1.5 bg-white border border-line-200 rounded-xl shadow-lg py-1.5 z-50">
                        <template x-for="item in hasil" :key="item.url">
                            <a :href="item.url" class="block px-3.5 py-2 text-xs font-medium text-ink-800 hover:bg-canvas" x-text="item.label"></a>
                        </template>
                        <div x-show="hasil.length === 0" class="px-3.5 py-2 text-xs text-ink-500">Menu tidak ditemukan.</div>
                    </div>
                </div>

                <div class="fg-mobile-title min-w-0">
                    <div class="text-sm font-bold text-ink-950 truncate">@yield('judul', 'Dashboard')</div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                {{-- Tombol Beralih Peran (Kader lulus SC aktif) --}}
                @if($bisaBeralihInstruktur)
                    <form method="POST" action="{{ route('peran.beralih') }}" class="hidden md:block">
                        @csrf
                        <input type="hidden" name="ke" value="{{ $peranAktif === 'instruktur' ? 'kader' : 'instruktur' }}">
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition cursor-pointer
                                {{ $peranAktif === 'instruktur'
                                    ? 'bg-white border-line-300 text-ink-800 hover:bg-canvas'
                                    : 'bg-gold-50 border-gold-200 text-gold-700 hover:bg-gold-100' }}">
                            {{ $peranAktif === 'instruktur' ? 'Beralih ke Kader' : 'Beralih ke Instruktur' }}
                        </button>
                    </form>
                @endif

                {{-- Label Peran Aktif Polos --}}
                <span class="hidden sm:inline-flex px-3 py-1 rounded-lg text-xs font-semibold border
                    {{ $peranAktif === 'instruktur'
                        ? 'bg-gold-50 border-gold-200 text-gold-700'
                        : 'border-line-200 text-ink-800' }}"
                      @if($peranAktif !== 'instruktur') style="background: #F4F0EE;" @endif>
                    {{ $labelPeranAktif }}
                </span>

                {{-- Ikon Lonceng Notifikasi (Gaya Figma) --}}
                <div class="relative" x-data="{ bukaNotif: false }" @click.outside="bukaNotif = false">
                    <button type="button" @click="bukaNotif = !bukaNotif"
                            class="fg-bell-btn"
                            title="Notifikasi" aria-label="Buka notifikasi">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M5.25 9a6.75 6.75 0 0 1 13.5 0v.75c0 2.123.8 4.057 2.118 5.52a.75.75 0 0 1-.297 1.206c-1.544.57-3.16.99-4.831 1.243a3.75 3.75 0 1 1-7.48 0 24.585 24.585 0 0 1-4.831-1.244.75.75 0 0 1-.298-1.205A8.217 8.217 0 0 0 5.25 9.75V9Zm4.502 8.9a2.25 2.25 0 1 0 4.496 0 25.057 25.057 0 0 1-4.496 0Z" clip-rule="evenodd"/></svg>
                        @if($notifBelumDibaca > 0)
                            <span class="fg-bell-badge">
                                {{ $notifBelumDibaca > 99 ? '99+' : $notifBelumDibaca }}
                            </span>
                        @endif
                    </button>

                    <div x-show="bukaNotif" x-cloak x-transition
                         style="width: 22rem; max-width: calc(100vw - 2rem);"
                         class="absolute right-0 mt-2 rounded-2xl bg-white text-ink-950 shadow-lg border border-line-200 overflow-hidden z-50">
                        <div class="px-4 py-2.5 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-ink-800">Notifikasi ({{ $notifBelumDibaca }})</span>
                            @if($notifBelumDibaca > 0)
                                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-hmi-700 hover:underline cursor-pointer">Tandai dibaca</button>
                                </form>
                            @endif
                        </div>

                        <div class="overflow-y-auto divide-y divide-line-200" style="max-height: 20rem;">
                            @forelse($notifDropdown ?? [] as $n)
                                <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full text-left px-4 py-2.5 hover:bg-canvas transition cursor-pointer {{ $n->dibaca_at ? '' : 'bg-hmi-50 border-l-2 border-hmi-700' }}">
                                        <div class="text-xs leading-snug {{ $n->dibaca_at ? 'text-ink-600' : 'text-ink-950 font-semibold' }}">{{ $n->pesan }}</div>
                                        <div class="mt-1 flex items-center justify-between text-[10px] text-ink-500">
                                            <span class="font-mono">{{ $n->created_at?->format('d/m/Y H:i') }} WIB</span>
                                            @if($n->tautan)
                                                <span class="text-hmi-700 font-semibold">Lihat detail &rarr;</span>
                                            @endif
                                        </div>
                                    </button>
                                </form>
                            @empty
                                <div class="px-4 py-6 text-center text-xs text-ink-500">Belum ada notifikasi.</div>
                            @endforelse
                        </div>

                        <div class="px-4 py-2.5 bg-canvas border-t border-line-200 text-center">
                            <a href="{{ route('notifikasi.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">
                                Lihat semua riwayat notifikasi &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Avatar & Dropdown Akun (Bulat ala Figma) --}}
                <div class="relative" x-data="{ buka: false }" @click.outside="buka = false">
                    <button type="button" @click="buka = !buka"
                            class="flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-full border border-line-200 bg-white hover:bg-canvas transition cursor-pointer">
                        <span class="w-8 h-8 rounded-full text-white font-semibold text-xs flex items-center justify-center shrink-0"
                              style="background: #456086;">
                            {{ mb_strtoupper(mb_substr($pengguna->nama, 0, 1)) }}
                        </span>
                        <span class="hidden md:block text-xs font-semibold text-ink-800 max-w-[130px] truncate">{{ $pengguna->nama }}</span>
                        <svg class="w-3.5 h-3.5 text-ink-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                    </button>

                    <div x-show="buka" x-cloak x-transition
                         class="absolute right-0 mt-2 w-56 rounded-2xl bg-white text-ink-950 shadow-lg border border-line-200 py-1.5 z-50">
                        <div class="px-4 py-2 border-b border-line-200">
                            <div class="text-xs font-bold truncate">{{ $pengguna->nama }}</div>
                            <div class="text-[11px] text-ink-500 font-mono truncate">{{ $pengguna->username }}</div>
                        </div>
                        <a href="{{ route('sandi.edit') }}" class="block px-4 py-2 text-xs font-medium text-ink-800 hover:bg-canvas">
                            Ganti Kata Sandi
                        </a>
                        <a href="{{ route('publik') }}" class="block px-4 py-2 text-xs font-medium text-ink-800 hover:bg-canvas">
                            Halaman Publik
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-line-200 mt-1 pt-1">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-xs font-semibold text-danger-600 hover:bg-danger-50 cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Area Konten Utama --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-7 max-w-[1440px] w-full mx-auto">
            {{-- Banner Kata Sandi Sementara (tampil satu kali) --}}
            @if(session('sandi_sementara'))
                @php($tmp = session('sandi_sementara'))
                <div class="mb-5 rounded-2xl bg-gold-50 border border-gold-200 p-4 sm:p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-gold-700">{{ $tmp['judul'] }}</div>
                            <p class="mt-1 text-sm text-ink-950">
                                Catat dan serahkan kredensial ini ke <strong>{{ $tmp['nama'] }}</strong>. Kata sandi hanya ditampilkan satu kali ini dan wajib diganti saat login pertama.
                            </p>
                            <div class="mt-2.5 flex flex-wrap items-center gap-2.5 text-xs sm:text-sm">
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-line-200">
                                    Username: <strong class="font-mono text-hmi-900">{{ $tmp['username'] }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-line-200">
                                    Sandi Sementara: <strong class="font-mono text-hmi-900">{{ $tmp['sandi'] }}</strong>
                                </span>
                            </div>
                        </div>
                        <button type="button"
                                onclick="window.salinTeks('Username: {{ $tmp['username'] }} | Sandi Sementara: {{ $tmp['sandi'] }}', this)"
                                class="px-4 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold shrink-0 cursor-pointer">
                            Salin Kredensial
                        </button>
                    </div>
                </div>
            @endif

            @if(session('sukses'))
                <div class="mb-5 rounded-xl bg-hmi-100 border border-hmi-200 text-hmi-900 px-4 py-3 text-sm font-medium">
                    {{ session('sukses') }}
                </div>
            @endif

            @if(session('galat'))
                <div class="mb-5 rounded-xl bg-danger-50 border border-danger-200 text-danger-700 px-4 py-3 text-sm font-medium">
                    {{ session('galat') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-danger-50 border border-danger-200 text-danger-700 px-4 py-3 text-sm space-y-1">
                    <div class="font-bold">Periksa kembali isian formulir:</div>
                    @foreach($errors->all() as $err)
                        <div>- {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @yield('konten')
        </main>
    </div>

    {{-- Dialog Konfirmasi & Pemberitahuan Resmi Sistem (pengganti confirm/alert bawaan browser) --}}
    <div x-data="{
            buka: false,
            mode: 'konfirmasi',
            judul: '',
            pesan: '',
            tombol: 'Ya, Lanjutkan',
            jenis: 'utama',
            aksi: null,
            tampil(d) {
                this.mode = d.mode || 'konfirmasi';
                this.judul = d.judul || 'Konfirmasi Tindakan';
                this.pesan = d.pesan || '';
                this.tombol = d.tombol || (this.mode === 'konfirmasi' ? 'Ya, Lanjutkan' : 'Tutup');
                this.jenis = d.jenis || 'utama';
                this.aksi = d.aksi || null;
                this.buka = true;
                this.$nextTick(() => this.$refs.tombolUtama?.focus());
            },
            tutup() {
                this.buka = false;
                this.aksi = null;
            },
            lanjutkan() {
                const fn = this.aksi;
                this.buka = false;
                this.aksi = null;
                if (typeof fn === 'function') fn();
            }
        }"
         @pabpl:dialog.window="tampil($event.detail)"
         @keydown.escape.window="if (buka) tutup()"
         x-show="buka" x-cloak
         class="fixed inset-0 z-50 bg-ink-950/55 flex items-center justify-center p-4"
         @click.self="tutup()">
        <div role="dialog" aria-modal="true" :aria-label="judul"
             class="bg-white rounded-2xl border border-line-200 shadow-xl max-w-md w-full overflow-hidden">
            <div class="h-1 w-full" :class="jenis === 'bahaya' ? 'bg-danger-600' : 'bg-hmi-700'"></div>
            <div class="p-5 flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0"
                     :class="jenis === 'bahaya'
                        ? 'bg-danger-50 border-danger-200 text-danger-700'
                        : 'bg-hmi-50 border-hmi-200 text-hmi-700'">
                    <svg x-show="jenis === 'bahaya'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                    </svg>
                    <svg x-show="jenis !== 'bahaya'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-ink-950 leading-snug" x-text="judul"></h3>
                    <p class="mt-1.5 text-sm text-ink-600 leading-relaxed break-words" x-text="pesan"></p>
                </div>
            </div>
            <div class="px-5 py-3.5 bg-canvas border-t border-line-200 flex items-center justify-end gap-2">
                <button type="button" x-show="mode === 'konfirmasi'" @click="tutup()"
                        class="px-4 py-2 rounded-xl border border-line-300 bg-white hover:bg-canvas text-ink-700 text-xs sm:text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="button" x-ref="tombolUtama" @click="lanjutkan()"
                        class="px-4 py-2 rounded-xl text-white text-xs sm:text-sm font-semibold cursor-pointer"
                        :class="jenis === 'bahaya' ? 'bg-danger-600 hover:bg-danger-700' : 'bg-hmi-700 hover:bg-hmi-800'"
                        x-text="tombol">
                </button>
            </div>
        </div>
    </div>
</body>
</html>
