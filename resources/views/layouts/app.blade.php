<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') — Sistem Integrasi Kaderisasi dan Administrasi Elektronik</title>
    <link rel="icon" href="{{ asset('images/ikon/favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/ikon/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bookman-font.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-figma.css') }}">
    <script src="{{ asset('js/pdf-modal-viewer.js') }}?v={{ @filemtime(public_path('js/pdf-modal-viewer.js')) ?: '3' }}" defer></script>
</head>
<body class="bg-canvas text-ink-950 antialiased min-h-screen flex" x-data="{ menuMobile: false }"
      @keydown.escape.window="menuMobile = false" :class="menuMobile && 'max-lg:overflow-hidden'">
    @php
        $ikonMenu = function (string $r): string {
            return match (true) {
                $r === 'beranda' => 'beranda',
                str_contains($r, 'wa-notifikasi') => 'lonceng',
                $r === 'workspace.index' => 'tulis',
                $r === 'workspace.admin' => 'pengaturan',
                $r === 'log.index' => 'jam',
                $r === 'follow-up.index' => 'grafik',
                str_contains($r, 'agenda'), str_contains($r, 'jadwal') => 'kalender',
                str_contains($r, 'tugas'), str_contains($r, 'absensi') => 'centang-bulat',
                str_contains($r, 'akun') => 'kunci',
                str_contains($r, 'surat-masuk') => 'surat',
                str_contains($r, 'kader.index') && ! str_contains($r, 'ic.'), str_contains($r, 'instruktur.index') && ! str_contains($r, 'ic.'), str_contains($r, 'peserta'), str_contains($r, 'pendaftar'), str_contains($r, 'profil') => 'orang',
                str_contains($r, 'mandat'), str_contains($r, 'lk1') => 'dokumen',
                str_contains($r, 'ic.'), str_contains($r, 'sertifikat') => 'toga',
                str_contains($r, 'arsip'), str_contains($r, 'backup'), str_contains($r, 'riwayat') => 'arsip',
                default => 'pengaturan',
            };
        };
        $menuTampil = collect($menuSidebar)->map(fn ($m) => [
            'label' => $m['label'],
            'url' => route($m['route']),
            'ikon' => $ikonMenu((string) $m['route']),
            'aktif' => request()->routeIs(...array_values(array_filter(explode('|', (string) ($m['pattern'] ?? $m['route']))))),
            'badge' => ($m['badge'] ?? '') === 'tugas' ? (int) ($tugasMenunggu ?? 0) : 0,
        ]);

        // Navigasi bawah di HP: empat menu yang paling sering dibuka tiap peran, sisanya lewat "Menu".
        $prioritasHp = [
            'super_admin' => ['beranda' => 'Beranda', 'akun.index' => 'Akun', 'master.index' => 'Master', 'log.index' => 'Log'],
            'admin_pa' => ['beranda' => 'Beranda', 'tugas.index' => 'Tugas', 'kader.index' => 'Kader', 'agenda.index' => 'Agenda'],
            'admin_bpl' => ['beranda' => 'Beranda', 'tugas.index' => 'Tugas', 'instruktur.index' => 'Instruktur', 'agenda.index' => 'Agenda'],
            'komisariat' => ['beranda' => 'Beranda', 'lk1.index' => 'LK I', 'pendaftar-lk1.index' => 'Pendaftar', 'agenda.index' => 'Agenda'],
            'instruktur' => ['beranda' => 'Beranda', 'absensi.index' => 'Absensi', 'jadwal-memandu.index' => 'Jadwal', 'agenda.index' => 'Agenda'],
            'kader' => ['beranda' => 'Beranda', 'agenda.index' => 'Agenda', 'sertifikat.saya' => 'Sertifikat', 'mandat.index' => 'Mandat'],
        ][$peranAktif] ?? ['beranda' => 'Beranda'];
        $menuBawah = collect($prioritasHp)
            ->map(fn ($label, $r) => ($m = $menuTampil->firstWhere('url', route($r))) ? [...$m, 'label' => $label] : null)
            ->filter();
    @endphp

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 fg-btn-primary">Langsung ke isi</a>

    {{-- Latar gelap saat menu HP terbuka --}}
    <div x-show="menuMobile" x-cloak x-transition.opacity @click="menuMobile = false"
         class="fixed inset-0 bg-hmi-950/50 z-30 lg:hidden"></div>

    {{-- ================= SIDEBAR ================= --}}
    <aside id="menu-samping" :class="{ 'max-lg:invisible max-lg:-translate-x-full': !menuMobile }"
           class="max-lg:invisible max-lg:-translate-x-full fixed lg:sticky top-0 inset-y-0 left-0 z-40 h-dvh fg-sidebar flex flex-col transition-[translate,visibility] duration-200 shrink-0">
        <div class="min-h-[72px] px-4 py-3 flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route('beranda') }}" class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('images/ikon/ikon-terang.svg') }}" alt="" width="40" height="40" class="w-10 h-10 shrink-0">
                <span class="min-w-0">
                    <span class="block font-semibold text-xs leading-snug text-ink-950">Sistem Integrasi Kaderisasi dan Administrasi Elektronik</span>
                    <span class="block text-xs text-ink-500 truncate mt-0.5">HMI Cabang (P) Kab. Bekasi</span>
                </span>
            </a>
            <button type="button" @click="menuMobile = false" class="lg:hidden fg-bell-btn" aria-label="Tutup menu">
                <x-ui.ikon nama="tutup" />
            </button>
        </div>

        <nav class="flex-1 py-2 space-y-0.5 overflow-y-auto" aria-label="Menu utama">
            @foreach($menuTampil as $item)
                <x-ui.navigasi :href="$item['url']" :ikon="$item['ikon']" :aktif="$item['aktif']" :badge="$item['badge']">{{ $item['label'] }}</x-ui.navigasi>
            @endforeach
        </nav>

        <div class="px-4 pt-3 pb-3 shrink-0">
            <div class="fg-promo-card">
                <img src="{{ asset('images/3d/roket.webp') }}" alt="" class="roket" width="520" height="876">
                <div class="pr-14 text-sm font-semibold text-ink-950 truncate">{{ $pengguna->nama }}</div>
                <div class="pr-14 text-xs text-ink-700 truncate">{{ $labelPeranAktif }}</div>
                @if($bisaBeralihInstruktur)
                    <form method="POST" action="{{ route('peran.beralih') }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="ke" value="{{ $peranAktif === 'instruktur' ? 'kader' : 'instruktur' }}">
                        <x-ui.tombol type="submit" varian="hitam" kecil class="w-full">{{ $peranAktif === 'instruktur' ? 'Beralih ke Kader' : 'Beralih ke Instruktur' }}</x-ui.tombol>
                    </form>
                @else
                    <x-ui.tombol :href="route('publik')" varian="hitam" kecil class="w-full mt-3">Halaman publik</x-ui.tombol>
                @endif
            </div>
        </div>

        <div class="px-4 py-3 border-t border-line-200 shrink-0">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="fg-logout-btn">
                    <span class="fg-logout-icon"><x-ui.ikon nama="keluar" class="w-4 h-4" /></span>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- ================= TOPBAR + KONTEN ================= --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="sticky top-0 z-30 fg-topbar px-4 sm:px-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <button type="button" @click="menuMobile = true" class="hidden sm:inline-flex lg:hidden fg-bell-btn shrink-0"
                        aria-label="Buka menu" aria-controls="menu-samping" :aria-expanded="menuMobile">
                    <x-ui.ikon nama="menu" />
                </button>
                <a href="{{ route('beranda') }}" class="sm:hidden shrink-0" aria-label="Beranda">
                    <img src="{{ asset('images/ikon/ikon-terang.svg') }}" alt="" width="36" height="36" class="w-9 h-9">
                </a>

                <div class="fg-topbar-search"
                     x-data="{
                        kata: '',
                        daftar: @js($menuTampil->map(fn ($m) => ['label' => $m['label'], 'url' => $m['url']])->values()),
                        get hasil() {
                            const q = this.kata.trim().toLowerCase();
                            if (!q) return [];
                            return this.daftar.filter(i => i.label.toLowerCase().includes(q));
                        }
                     }"
                     @click.outside="kata = ''" @keydown.escape="kata = ''">
                    <x-ui.ikon nama="cari" class="w-4.5 h-4.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-500 pointer-events-none" />
                    <input type="search" x-model="kata" placeholder="Cari menu" aria-label="Cari menu" class="fg-search-input" autocomplete="off"
                           @keydown.enter.prevent="hasil.length && (window.location = hasil[0].url)">
                    <div x-show="kata.trim().length > 0" x-cloak class="absolute left-0 right-0 mt-2 fg-menu py-1.5 z-50">
                        <template x-for="item in hasil" :key="item.url">
                            <a :href="item.url" class="fg-menu-item" x-text="item.label"></a>
                        </template>
                        <div x-show="hasil.length === 0" class="px-4 py-2.5 text-sm text-ink-600">Menu tidak ditemukan.</div>
                    </div>
                </div>

                <div class="fg-mobile-title min-w-0 text-base font-semibold truncate">@yield('judul', 'Dashboard')</div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <x-ui.status :nada="$peranAktif === 'instruktur' ? 'khusus' : 'netral'" class="hidden md:inline-flex">{{ $labelPeranAktif }}</x-ui.status>

                {{-- Notifikasi --}}
                <div class="relative" x-data="{ bukaNotif: false }" @click.outside="bukaNotif = false" @keydown.escape="bukaNotif = false">
                    <button type="button" @click="bukaNotif = !bukaNotif" class="fg-bell-btn" :aria-expanded="bukaNotif"
                            aria-label="Notifikasi{{ $notifBelumDibaca > 0 ? ', '.$notifBelumDibaca.' belum dibaca' : '' }}">
                        <x-ui.ikon nama="lonceng" />
                        @if($notifBelumDibaca > 0)
                            <span class="fg-bell-badge">{{ $notifBelumDibaca > 99 ? '99+' : $notifBelumDibaca }}</span>
                        @endif
                    </button>

                    <div x-show="bukaNotif" x-cloak x-transition
                         class="fg-menu z-50 max-sm:fixed max-sm:inset-x-3 max-sm:top-[74px] sm:absolute sm:right-0 sm:mt-2 sm:w-96">
                        <div class="px-4 py-3 border-b border-line-200 flex items-center justify-between gap-2">
                            <span class="text-base font-semibold">Notifikasi</span>
                            @if($notifBelumDibaca > 0)
                                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                                    @csrf
                                    <button type="submit" class="fg-link cursor-pointer">Tandai semua dibaca</button>
                                </form>
                            @endif
                        </div>
                        <div class="overflow-y-auto divide-y divide-line-200 max-h-80">
                            @forelse($notifDropdown ?? [] as $n)
                                <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-3 cursor-pointer {{ $n->dibaca_at ? 'hover:bg-canvas' : 'bg-hmi-50 hover:bg-hmi-100' }}">
                                        <span class="block text-sm leading-snug {{ $n->dibaca_at ? 'text-ink-700' : 'text-ink-950 font-medium' }}">{{ $n->pesan }}</span>
                                        <span class="mt-1 flex items-center justify-between text-xs text-ink-500">
                                            <span>{{ $n->created_at?->format('d/m/Y H:i') }} WIB</span>
                                            @if($n->tautan)<span class="text-hmi-700 font-semibold">Lihat detail &rarr;</span>@endif
                                        </span>
                                    </button>
                                </form>
                            @empty
                                <x-ui.kosong gambar="lonceng">Belum ada notifikasi.</x-ui.kosong>
                            @endforelse
                        </div>
                        <a href="{{ route('notifikasi.index') }}" class="fg-menu-item justify-center border-t border-line-200 text-hmi-700">Lihat semua riwayat notifikasi</a>
                    </div>
                </div>

                {{-- Akun --}}
                <div class="relative" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape="buka = false">
                    <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-label="Menu akun {{ $pengguna->nama }}"
                            class="flex items-center gap-2 p-0.5 sm:pr-3 rounded-full border border-line-200 bg-white hover:bg-canvas cursor-pointer">
                        @if($pengguna->kader?->foto_berkas_id)
                            <img src="{{ route('berkas.foto', $pengguna->kader) }}?v={{ $pengguna->kader->foto_berkas_id }}"
                                 alt="Foto profil {{ $pengguna->nama }}"
                                 class="fg-avatar object-cover border border-line-200 bg-canvas">
                        @else
                            <span class="fg-avatar">{{ mb_strtoupper(mb_substr($pengguna->nama, 0, 1)) }}</span>
                        @endif
                        <span class="hidden md:block text-sm font-medium text-ink-800 max-w-36 truncate">{{ $pengguna->nama }}</span>
                        <x-ui.ikon nama="bawah" class="w-3.5 h-3.5 text-ink-500 max-sm:hidden" />
                    </button>
                    <div x-show="buka" x-cloak x-transition class="absolute right-0 mt-2 w-60 fg-menu z-50">
                        <div class="px-4 py-3 border-b border-line-200">
                            <div class="text-sm font-semibold truncate">{{ $pengguna->nama }}</div>
                            <div class="text-[13px] text-ink-500 truncate">{{ $pengguna->username }} &middot; {{ $labelPeranAktif }}</div>
                        </div>
                        <a href="{{ route('sandi.edit') }}" class="fg-menu-item">Ganti kata sandi</a>
                        <a href="{{ route('publik') }}" class="fg-menu-item">Halaman publik</a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-line-200">
                            @csrf
                            <button type="submit" class="fg-menu-item text-danger-700">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Area Konten Utama --}}
        <main id="konten" tabindex="-1" class="flex-1 p-4 sm:p-6 lg:p-7 max-sm:pb-24 max-w-[1440px] w-full mx-auto outline-none">
            {{-- Banner Kata Sandi Sementara (tampil satu kali) --}}
            @if(session('sandi_sementara'))
                @php($tmp = session('sandi_sementara'))
                <div class="mb-5 rounded-2xl bg-peach-50 border border-peach-200 p-4 sm:p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="text-base font-semibold text-peach-700">{{ $tmp['judul'] }}</div>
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
                                class="fg-btn-primary shrink-0">
                            Salin Kredensial
                        </button>
                    </div>
                </div>
            @endif

            @if(session('sukses'))
                <x-ui.pemberitahuan class="mb-5">{{ session('sukses') }}</x-ui.pemberitahuan>
            @endif

            @if(session('galat'))
                <x-ui.pemberitahuan nada="bahaya" class="mb-5">{{ session('galat') }}</x-ui.pemberitahuan>
            @endif

            @if($errors->any())
                <x-ui.pemberitahuan nada="bahaya" class="mb-5">
                    <div class="font-semibold">Periksa kembali isian formulir:</div>
                    <ul class="mt-1 list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                    </ul>
                </x-ui.pemberitahuan>
            @endif

            @yield('konten')
        </main>
    </div>

    {{-- ================= NAVIGASI BAWAH (HP) ================= --}}
    <nav class="fg-bottom-nav sm:hidden" aria-label="Menu cepat">
        @foreach($menuBawah as $item)
            <a href="{{ $item['url'] }}" class="fg-bottom-item {{ $item['aktif'] ? 'aktif' : '' }}" @if($item['aktif']) aria-current="page" @endif>
                <span class="ikon"><x-ui.ikon :nama="$item['ikon']" /></span>
                <span class="teks">{{ $item['label'] }}</span>
                @if($item['badge'] > 0)<span class="fg-bell-badge" style="top: 0; right: calc(50% - 24px)">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>@endif
            </a>
        @endforeach
        <button type="button" class="fg-bottom-item" @click="menuMobile = true" aria-controls="menu-samping" :aria-expanded="menuMobile">
            <span class="ikon"><x-ui.ikon nama="menu" /></span>
            <span class="teks">Menu</span>
        </button>
    </nav>

    {{-- Modal Pratinjau PDF Global (semua PDF dibuka di dalam sistem, tidak keluar ke tab baru) --}}
    {{-- Modal Pratinjau PDF Global (PDF.js kanvas — lancar di HP Android, iOS, & Desktop) --}}
    <div x-data="{
            buka: false,
            url: '',
            unduhUrl: '',
            judul: 'Pratinjau Dokumen PDF',
            memuat: false,
            galat: '',
            totalHalaman: 0,
            skala: 1,
            tampil(d) {
                const rawUrl = String((d && d.url) || '').trim();
                if (!rawUrl) return;
                this.url = rawUrl;
                this.unduhUrl = String((d && d.unduhUrl) || (rawUrl + (rawUrl.includes('?') ? '&' : '?') + 'unduh=1'));
                this.judul = String((d && d.judul) || 'Pratinjau Dokumen PDF').trim() || 'Pratinjau Dokumen PDF';
                this.skala = 1;
                this.galat = '';
                this.totalHalaman = 0;
                this.buka = true;
                this.$nextTick(() => this.muatUlang());
            },
            muatUlang() {
                if (!this.url || !this.$refs.kanvasPdf || typeof window.renderPratinjauPdf !== 'function') return;
                window.renderPratinjauPdf({
                    container: this.$refs.kanvasPdf,
                    url: this.url,
                    skala: this.skala,
                    onStatus: (st) => {
                        this.memuat = Boolean(st.memuat);
                        this.galat = st.galat || '';
                        this.totalHalaman = Number(st.totalHalaman || 0);
                    }
                });
            },
            ubahSkala(delta) {
                const baru = Math.max(0.7, Math.min(2.2, Math.round((this.skala + delta) * 10) / 10));
                if (baru === this.skala) return;
                this.skala = baru;
                this.muatUlang();
            },
            tutup() {
                if (typeof window.batalPratinjauPdf === 'function') window.batalPratinjauPdf();
                this.buka = false;
                this.url = '';
                this.unduhUrl = '';
                this.galat = '';
                this.totalHalaman = 0;
                if (this.$refs.kanvasPdf) this.$refs.kanvasPdf.innerHTML = '';
            }
        }"
         @pabpl:pdf-preview.window="tampil($event.detail)"
         @keydown.escape.window="if (buka) tutup()"
         x-show="buka" x-cloak
         class="fixed inset-0 z-[95] bg-ink-950/60 flex items-center justify-center p-2 sm:p-5"
         @click.self="tutup()">
        <div role="dialog" aria-modal="true" :aria-label="judul"
             class="fg-modal-box max-w-5xl w-full h-[90vh] flex flex-col overflow-hidden bg-white rounded-2xl border border-line-200 shadow-2xl">
            <div class="px-3.5 sm:px-5 py-3 bg-hmi-900 text-white flex flex-wrap items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <svg class="w-4 h-4 shrink-0 text-hmi-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                    </svg>
                    <div class="min-w-0">
                        <div class="font-semibold text-sm truncate" x-text="judul"></div>
                        <div x-show="totalHalaman > 0" x-cloak class="text-xs text-hmi-200 tabular-nums" x-text="totalHalaman + ' halaman · Zoom ' + Math.round(skala * 100) + '%'"></div>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="ubahSkala(-0.2)" aria-label="Perkecil" class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold cursor-pointer">−</button>
                    <button type="button" @click="ubahSkala(0.2)" aria-label="Perbesar" class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold cursor-pointer">+</button>
                    <a :href="unduhUrl" data-no-pdf-preview class="fg-btn-secondary fg-btn-sm">Unduh PDF</a>
                    <button type="button" @click="tutup()" class="fg-btn-secondary fg-btn-sm">Tutup</button>
                </div>
            </div>
            <div class="flex-1 overflow-auto bg-taupe-200 p-3 sm:p-4 relative">
                <div x-show="memuat" class="flex flex-col items-center justify-center py-16 text-ink-700 gap-3">
                    <svg class="w-7 h-7 animate-spin text-hmi-700" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity=".25"/>
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                    </svg>
                    <p class="text-sm font-medium">Memuat dokumen PDF…</p>
                </div>
                <div x-show="galat" x-cloak class="max-w-md mx-auto my-10 bg-white rounded-2xl border border-line-200 p-5 text-center space-y-3">
                    <p class="text-sm font-semibold text-danger-700" x-text="galat"></p>
                    <p class="text-xs text-ink-600">Anda tetap dapat mengunduh file PDF langsung ke perangkat.</p>
                    <div class="flex items-center justify-center gap-2 pt-1">
                        <button type="button" @click="muatUlang()" class="fg-btn-secondary fg-btn-sm">Coba Lagi</button>
                        <a :href="unduhUrl" data-no-pdf-preview class="fg-btn-primary fg-btn-sm">Unduh PDF</a>
                    </div>
                </div>
                <div x-ref="kanvasPdf" x-show="!galat" class="w-full"></div>
            </div>
        </div>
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
                const fn = typeof d.aksi === 'function'
                    ? d.aksi
                    : (typeof d.onConfirm === 'function'
                        ? d.onConfirm
                        : (typeof window.__pabplDialogAksi === 'function' ? window.__pabplDialogAksi : null));
                window.__pabplDialogAksi = fn;
                this.aksi = fn;
                this.buka = true;
                this.$nextTick(() => this.$refs.tombolUtama?.focus());
            },
            tutup() {
                this.buka = false;
                this.aksi = null;
                window.__pabplDialogAksi = null;
            },
            lanjutkan() {
                const fn = (typeof window.__pabplDialogAksi === 'function' ? window.__pabplDialogAksi : null)
                    || (typeof this.aksi === 'function' ? this.aksi : null);
                this.buka = false;
                this.aksi = null;
                window.__pabplDialogAksi = null;
                if (typeof fn === 'function') fn();
            }
        }"
         @pabpl:dialog.window="tampil($event.detail)"
         @keydown.escape.window="if (buka) tutup()"
         x-show="buka" x-cloak
         class="fixed inset-0 z-[100] bg-ink-950/55 flex items-center justify-center p-4"
         @click.self="tutup()">
        <div role="dialog" aria-modal="true" :aria-label="judul"
             class="bg-white rounded-2xl border border-line-200 shadow-xl max-w-md w-full overflow-hidden">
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

    <script>
        window.bukaPratinjauPdf = function (url, judul, unduhUrl) {
            if (!url) return;
            window.dispatchEvent(new CustomEvent('pabpl:pdf-preview', {
                detail: { url: url, judul: judul || 'Pratinjau Dokumen PDF', unduhUrl: unduhUrl || '' }
            }));
        };
        document.addEventListener('click', function (ev) {
            if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
            var link = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
            if (!link || link.hasAttribute('data-no-pdf-preview')) return;
            var href = link.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
            var eksplisit = link.hasAttribute('data-pdf-preview');
            var berkasInline = /\/berkas\/(dokumen|sertifikat)\//.test(href) && !/[?&]unduh=1(&|$)/.test(href);
            if (!eksplisit && !berkasInline) return;
            ev.preventDefault();
            var judul = link.getAttribute('data-pdf-judul') || link.getAttribute('title') || (link.textContent || '').trim() || 'Pratinjau Dokumen PDF';
            window.bukaPratinjauPdf(link.href, judul);
        });
    </script>
    <x-ui.loading-blocker />
</body>
</html>
