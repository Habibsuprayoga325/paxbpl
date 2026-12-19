<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Dashboard') — Dashboard PA × BPL</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bpl-hmi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bookman-font.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink-950 antialiased min-h-screen flex" x-data="{ menuMobile: false }">
    {{-- Overlay Mobile --}}
    <div x-show="menuMobile" x-cloak @click="menuMobile = false"
         class="fixed inset-0 bg-ink-950/50 z-30 lg:hidden"></div>

    {{-- Sidebar Vertikal Institusional (Solid Hijau Pine Datar) --}}
    <aside :class="menuMobile ? 'translate-x-0' : 'max-lg:-translate-x-full'"
           class="fixed lg:sticky top-0 inset-y-0 left-0 z-40 w-64 h-screen bg-hmi-900 text-white flex flex-col transition-transform duration-150 shrink-0 border-r border-hmi-950">
        {{-- Identitas Lembaga --}}
        <div class="h-16 px-4 flex items-center justify-between gap-2 border-b border-white/10 shrink-0">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded bg-white p-0.5 shrink-0">
                    <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <div class="font-bold text-sm leading-tight truncate">PA × BPL</div>
                    <div class="text-[11px] text-white/65 truncate">HMI Kab. Bekasi</div>
                </div>
            </a>
            <button type="button" @click="menuMobile = false" class="lg:hidden text-xs text-white/75 hover:text-white cursor-pointer">Tutup</button>
        </div>

        {{-- Daftar Navigasi --}}
        <nav class="flex-1 p-3 space-y-0.5 overflow-y-auto">
            <div class="px-2.5 pt-1 pb-2 text-[10px] font-semibold uppercase tracking-[0.12em] text-white/50">
                Menu Utama
            </div>

            @foreach($menuSidebar as $item)
                @php($aktif = request()->routeIs($item['pattern'] ?? $item['route']))
                <a href="{{ route($item['route']) }}"
                   class="flex items-center justify-between gap-2 px-3 py-2 rounded-md text-sm transition
                   {{ $aktif
                       ? 'bg-white/12 text-white font-semibold border-l-2 border-gold-500 rounded-l-none'
                       : 'text-white/80 hover:bg-white/8 hover:text-white font-medium' }}">
                    <span class="truncate">{{ $item['label'] }}</span>
                    @if(($item['badge'] ?? '') === 'tugas' && ($tugasMenunggu ?? 0) > 0)
                        <span class="px-1.5 py-0.5 rounded bg-gold-500 text-ink-950 font-mono text-[10px] font-bold">
                            {{ $tugasMenunggu > 99 ? '99+' : $tugasMenunggu }}
                        </span>
                    @elseif(($item['route'] ?? '') === 'notifikasi.index' && $notifBelumDibaca > 0)
                        <span class="px-1.5 py-0.5 rounded bg-gold-500 text-ink-950 font-mono text-[10px] font-bold">
                            {{ $notifBelumDibaca > 99 ? '99+' : $notifBelumDibaca }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Ringkasan Akun di Dasar Sidebar --}}
        <div class="p-3.5 border-t border-white/10 bg-hmi-950/50 text-xs">
            <div class="font-semibold text-white truncate">{{ $pengguna->nama }}</div>
            <div class="text-white/60 font-mono text-[11px] truncate mt-0.5">{{ $pengguna->username }}</div>
        </div>
    </aside>

    {{-- Kolom Kanan: Topbar Putih Bersih + Area Konten --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="sticky top-0 z-20 h-16 bg-white border-b border-line-200 px-4 sm:px-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="menuMobile = !menuMobile"
                        class="lg:hidden p-2 rounded-md border border-line-200 text-ink-800 hover:bg-canvas cursor-pointer" aria-label="Buka menu">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>
                <div class="min-w-0">
                    <div class="text-sm font-bold text-ink-950 truncate">@yield('judul', 'Dashboard')</div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                {{-- Tombol Beralih Peran (Kader lulus SC aktif) --}}
                @if($bisaBeralihInstruktur)
                    <form method="POST" action="{{ route('peran.beralih') }}">
                        @csrf
                        <input type="hidden" name="ke" value="{{ $peranAktif === 'instruktur' ? 'kader' : 'instruktur' }}">
                        <button type="submit"
                                class="px-3 py-1.5 rounded-md text-xs font-semibold border transition cursor-pointer
                                {{ $peranAktif === 'instruktur'
                                    ? 'bg-white border-line-300 text-ink-800 hover:bg-canvas'
                                    : 'bg-gold-50 border-gold-200 text-gold-700 hover:bg-gold-100' }}">
                            {{ $peranAktif === 'instruktur' ? 'Beralih ke Kader' : 'Beralih ke Instruktur' }}
                        </button>
                    </form>
                @endif

                {{-- Label Peran Aktif Polos (Persegi Panjang Tipis, TANPA Titik/Dot) --}}
                <span class="hidden sm:inline-block px-2.5 py-1 rounded text-xs font-semibold border
                    {{ $peranAktif === 'instruktur'
                        ? 'bg-gold-50 border-gold-200 text-gold-700'
                        : 'bg-canvas border-line-200 text-ink-800' }}">
                    {{ $labelPeranAktif }}
                </span>

                {{-- Ikon Lonceng Notifikasi (Dropdown Detail Interaktif — menu sidebar Notifikasi dihapus) --}}
                <div class="relative" x-data="{ bukaNotif: false }" @click.outside="bukaNotif = false">
                    <button type="button" @click="bukaNotif = !bukaNotif"
                            class="relative p-2 rounded-md border border-line-200 text-ink-600 hover:bg-canvas hover:text-ink-950 transition cursor-pointer"
                            title="Notifikasi" aria-label="Buka notifikasi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                        @if($notifBelumDibaca > 0)
                            <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded bg-hmi-700 text-white font-mono text-[10px] font-bold flex items-center justify-center">
                                {{ $notifBelumDibaca > 99 ? '99+' : $notifBelumDibaca }}
                            </span>
                        @endif
                    </button>

                    <div x-show="bukaNotif" x-cloak x-transition
                         style="width: 22rem; max-width: calc(100vw - 2rem);"
                         class="absolute right-0 mt-1.5 rounded-lg bg-white text-ink-950 shadow-lg border border-line-200 overflow-hidden z-50">
                        <div class="px-4 py-2 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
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
                                            class="w-full text-left px-4 py-2 hover:bg-canvas transition cursor-pointer {{ $n->dibaca_at ? '' : 'bg-hmi-50 border-l-2 border-hmi-700' }}">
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

                        <div class="px-4 py-2 bg-canvas border-t border-line-200 text-center">
                            <a href="{{ route('notifikasi.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">
                                Lihat semua riwayat notifikasi &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Dropdown Akun --}}
                <div class="relative" x-data="{ buka: false }" @click.outside="buka = false">
                    <button type="button" @click="buka = !buka"
                            class="flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-md border border-line-200 hover:bg-canvas transition cursor-pointer">
                        <span class="w-7 h-7 rounded bg-hmi-700 text-white font-bold text-xs flex items-center justify-center">
                            {{ mb_strtoupper(mb_substr($pengguna->nama, 0, 1)) }}
                        </span>
                        <span class="hidden md:block text-xs font-semibold text-ink-800 max-w-[130px] truncate">{{ $pengguna->nama }}</span>
                        <svg class="w-3.5 h-3.5 text-ink-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                    </button>

                    <div x-show="buka" x-cloak x-transition
                         class="absolute right-0 mt-1.5 w-56 rounded-lg bg-white text-ink-950 shadow-md border border-line-200 py-1 z-50">
                        <div class="px-3.5 py-2 border-b border-line-200">
                            <div class="text-xs font-bold truncate">{{ $pengguna->nama }}</div>
                            <div class="text-[11px] text-ink-500 font-mono truncate">{{ $pengguna->username }}</div>
                        </div>
                        <a href="{{ route('sandi.edit') }}" class="block px-3.5 py-2 text-xs font-medium text-ink-800 hover:bg-canvas">
                            Ganti Kata Sandi
                        </a>
                        <a href="{{ route('publik') }}" class="block px-3.5 py-2 text-xs font-medium text-ink-800 hover:bg-canvas">
                            Halaman Publik
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-line-200 mt-1 pt-1">
                            @csrf
                            <button type="submit" class="w-full text-left px-3.5 py-2 text-xs font-semibold text-danger-600 hover:bg-danger-50 cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Area Konten Utama --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            {{-- Banner Kata Sandi Sementara (tampil satu kali) --}}
            @if(session('sandi_sementara'))
                @php($tmp = session('sandi_sementara'))
                <div class="mb-5 rounded-lg bg-gold-50 border border-gold-200 p-4 sm:p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-gold-700">{{ $tmp['judul'] }}</div>
                            <p class="mt-1 text-sm text-ink-950">
                                Catat dan serahkan kredensial ini ke <strong>{{ $tmp['nama'] }}</strong>. Kata sandi hanya ditampilkan satu kali ini dan wajib diganti saat login pertama.
                            </p>
                            <div class="mt-2.5 flex flex-wrap items-center gap-2.5 text-xs sm:text-sm">
                                <span class="px-2.5 py-1 rounded bg-white border border-line-200">
                                    Username: <strong class="font-mono text-hmi-900">{{ $tmp['username'] }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded bg-white border border-line-200">
                                    Sandi Sementara: <strong class="font-mono text-hmi-900">{{ $tmp['sandi'] }}</strong>
                                </span>
                            </div>
                        </div>
                        <button type="button"
                                onclick="window.salinTeks('Username: {{ $tmp['username'] }} | Sandi Sementara: {{ $tmp['sandi'] }}', this)"
                                class="px-3.5 py-2 rounded-md bg-hmi-900 hover:bg-hmi-800 text-white text-xs font-semibold shrink-0 cursor-pointer">
                            Salin Kredensial
                        </button>
                    </div>
                </div>
            @endif

            @if(session('sukses'))
                <div class="mb-5 rounded-md bg-hmi-100 border border-hmi-200 text-hmi-900 px-4 py-3 text-sm font-medium">
                    {{ session('sukses') }}
                </div>
            @endif

            @if(session('galat'))
                <div class="mb-5 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-4 py-3 text-sm font-medium">
                    {{ session('galat') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-4 py-3 text-sm space-y-1">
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
             class="bg-white rounded-lg border border-line-200 shadow-lg max-w-md w-full overflow-hidden">
            <div class="h-1 w-full" :class="jenis === 'bahaya' ? 'bg-danger-600' : 'bg-hmi-700'"></div>
            <div class="p-5 flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-md border flex items-center justify-center shrink-0"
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
                        class="px-3.5 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-700 text-xs sm:text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="button" x-ref="tombolUtama" @click="lanjutkan()"
                        class="px-4 py-2 rounded-md text-white text-xs sm:text-sm font-semibold cursor-pointer"
                        :class="jenis === 'bahaya' ? 'bg-danger-600 hover:bg-danger-700' : 'bg-hmi-700 hover:bg-hmi-800'"
                        x-text="tombol">
                </button>
            </div>
        </div>
    </div>
</body>
</html>
