@extends('layouts.publik')

@section('judul', 'Dashboard PA × BPL — HMI Cabang (P) Kabupaten Bekasi')

@section('konten')
    {{-- Header Publik --}}
    <header class="sticky top-0 z-30 bg-hmi-900/95 backdrop-blur border-b border-hmi-800 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('publik') }}" class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI"
                     class="h-10 w-10 rounded-full bg-white p-0.5 object-contain shadow-sm shrink-0">
                <div class="min-w-0">
                    <div class="font-bold text-sm sm:text-base leading-tight truncate">Dashboard PA × BPL</div>
                    <div class="text-[11px] sm:text-xs text-hmi-100/80 truncate">HMI Cabang (P) Kabupaten Bekasi</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm text-hmi-100/90">
                <a href="#sambutan" class="hover:text-white transition">Sambutan</a>
                <a href="#profil" class="hover:text-white transition">Profil & Struktur</a>
                <a href="#fungsi" class="hover:text-white transition">Fungsi Sistem</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                @auth
                    <a href="{{ route('beranda') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gold-500 hover:bg-gold-600 text-ink-950 font-semibold text-sm transition shadow-sm">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white hover:bg-hmi-100 text-hmi-900 font-semibold text-sm transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero Sunburst terinspirasi dari Logo BPL HMI --}}
    <section class="hero-sunburst text-white relative overflow-hidden">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-20 grid lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-gold-500/40 text-gold-100 text-xs font-semibold tracking-wide">
                    <span class="h-2 w-2 rounded-full bg-gold-500"></span>
                    SISTEM MANAJEMEN PERKADERAN TERPADU
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight">
                    Bidang Pembinaan Anggota <span class="text-gold-500">×</span> Badan Pengelola Latihan
                </h1>

                <p class="text-hmi-100/90 text-base sm:text-lg leading-relaxed max-w-2xl">
                    Pusat data kader, arsip sertifikat pelatihan terverifikasi, pengelolaan instruktur BPL, dan administrasi perkaderan
                    <strong class="text-white">HMI Cabang (Persiapan) Kabupaten Bekasi</strong> dalam satu portal aman dan terstruktur.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @auth
                        <a href="{{ route('beranda') }}"
                           class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-gold-500 hover:bg-gold-600 text-ink-950 font-bold text-sm transition shadow-lg">
                            Masuk ke Beranda
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-gold-500 hover:bg-gold-600 text-ink-950 font-bold text-sm transition shadow-lg">
                            Masuk ke Dashboard
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                    @endauth
                    <a href="#profil"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold text-sm transition">
                        Profil Bidang PA & BPL
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col items-center">
                <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-3xl p-6 sm:p-8 w-full max-w-sm text-center shadow-2xl">
                    <div class="mx-auto w-28 h-28 sm:w-32 sm:h-32 rounded-full bg-white p-2 shadow-lg flex items-center justify-center">
                        <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI Cabang (P) Kabupaten Bekasi"
                             class="w-full h-full object-contain">
                    </div>
                    <p class="mt-4 text-xs uppercase tracking-widest text-gold-100 font-semibold">Yakin Usaha Sampai</p>
                    <p class="mt-1 text-sm text-hmi-100/90">HMI Cabang (P) Kabupaten Bekasi</p>

                    <div class="mt-6 grid grid-cols-3 gap-2 pt-5 border-t border-white/15">
                        <div>
                            <div class="text-2xl font-extrabold text-white">{{ number_format($totalKader) }}</div>
                            <div class="text-[11px] text-hmi-100/80 mt-0.5">Kader Aktif</div>
                        </div>
                        <div class="border-x border-white/15">
                            <div class="text-2xl font-extrabold text-gold-500">{{ number_format($totalInstruktur) }}</div>
                            <div class="text-[11px] text-hmi-100/80 mt-0.5">Instruktur</div>
                        </div>
                        <div>
                            <div class="text-2xl font-extrabold text-white">{{ number_format($totalKomisariat) }}</div>
                            <div class="text-[11px] text-hmi-100/80 mt-0.5">Komisariat</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <main class="flex-1">
        {{-- Sambutan Ketua Umum --}}
        <section id="sambutan" class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
            <div class="bg-white rounded-2xl border border-ink-200 shadow-sm p-6 sm:p-10 grid md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-4 flex flex-col items-center text-center">
                    <div class="w-24 h-24 rounded-2xl bg-hmi-100 border-2 border-hmi-700/20 flex items-center justify-center text-hmi-800 font-extrabold text-2xl">
                        PA×BPL
                    </div>
                    <div class="mt-3 font-bold text-ink-950">Ketua Umum Cabang</div>
                    <div class="text-xs text-ink-500">HMI Cabang (P) Kabupaten Bekasi</div>
                </div>
                <div class="md:col-span-8 space-y-3">
                    <span class="inline-block text-xs font-bold uppercase tracking-wider text-hmi-700">Sambutan Pengantar</span>
                    <h2 class="text-2xl font-bold text-ink-950">Sinergi Tertib Data dan Mutu Perkaderan</h2>
                    <p class="text-ink-600 leading-relaxed text-sm sm:text-base">
                        <em>Assalamu'alaikum Warahmatullahi Wabarakatuh.</em> Kehadiran <strong>Dashboard Bidang PA × BPL</strong>
                        menjadi langkah konkret dalam menata database kader, mendokumentasikan sertifikat jenjang pelatihan secara
                        digital dan aman, serta memperkuat koordinasi antara Cabang, Badan Pengelola Latihan (BPL), Komisariat,
                        Instruktur, dan seluruh kader di lingkungan HMI Cabang (Persiapan) Kabupaten Bekasi.
                    </p>
                    <p class="text-ink-600 leading-relaxed text-sm sm:text-base">
                        Semoga sistem ini memudahkan proses pembinaan yang terukur, transparan, dan berkelanjutan menuju insan cita.
                        <em>Billahitaufiq wal hidayah, Wassalamu'alaikum Warahmatullahi Wabarakatuh.</em>
                    </p>
                </div>
            </div>
        </section>

        {{-- Profil & Struktur PA & BPL --}}
        <section id="profil" class="bg-white border-y border-ink-200 py-14">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto mb-10">
                    <span class="text-xs font-bold uppercase tracking-wider text-hmi-700">Profil Kelembagaan</span>
                    <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold text-ink-950">Bidang PA & Badan Pengelola Latihan</h2>
                    <p class="mt-2 text-sm text-ink-600">Dua pilar utama perkaderan yang bekerja saling melengkapi di tingkat cabang.</p>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    {{-- Kartu Bidang PA --}}
                    <div class="rounded-2xl border border-ink-200 bg-hmi-50/50 p-6 sm:p-7 flex flex-col">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-hmi-700 text-white font-extrabold flex items-center justify-center text-sm shrink-0">PA</div>
                            <div>
                                <h3 class="font-bold text-lg text-ink-950">Bidang Pembinaan Anggota (PA)</h3>
                                <p class="text-xs text-hmi-700 font-medium">Periode {{ $profilPa?->periode ?? '2026–2027' }} &middot; Data Kader & Jenjang Training</p>
                            </div>
                        </div>
                        <p class="mt-4 text-sm text-ink-600 leading-relaxed">
                            {{ $profilPa?->profil ?? 'Bertanggung jawab atas pendataan kader lintas komisariat, verifikasi sertifikat jenjang latihan, dan koordinasi kaderisasi cabang.' }}
                        </p>

                        @if($pengurusPa->isNotEmpty())
                            <div class="mt-6 pt-5 border-t border-ink-200">
                                <div class="text-xs font-bold uppercase tracking-wider text-ink-500 mb-3">Struktur Pengurus PA</div>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    @foreach($pengurusPa as $p)
                                        <div class="bg-white rounded-xl border border-ink-200 p-3 flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-hmi-100 text-hmi-800 font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ $p->inisial() }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-sm text-ink-950 truncate">{{ $p->namaTampil() }}</div>
                                                <div class="text-xs text-ink-500 truncate">{{ $p->jabatan }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Kartu BPL --}}
                    <div class="rounded-2xl border border-ink-200 bg-gold-50/60 p-6 sm:p-7 flex flex-col">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-hmi-900 text-gold-500 font-extrabold flex items-center justify-center text-sm shrink-0 border border-gold-500/40">BPL</div>
                            <div>
                                <h3 class="font-bold text-lg text-ink-950">Badan Pengelola Latihan (BPL)</h3>
                                <p class="text-xs text-gold-700 font-medium">Periode {{ $profilBpl?->periode ?? '2026–2027' }} &middot; Instruktur & Mutu Latihan</p>
                            </div>
                        </div>
                        <p class="mt-4 text-sm text-ink-600 leading-relaxed">
                            {{ $profilBpl?->profil ?? 'Lembaga kekaryaan khusus pengelolaan latihan HMI yang menaungi para instruktur lulusan Senior Course dan menjamin mutu perkaderan.' }}
                        </p>

                        @if($pengurusBpl->isNotEmpty())
                            <div class="mt-6 pt-5 border-t border-ink-200">
                                <div class="text-xs font-bold uppercase tracking-wider text-ink-500 mb-3">Struktur Pengurus BPL</div>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    @foreach($pengurusBpl as $p)
                                        <div class="bg-white rounded-xl border border-ink-200 p-3 flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-gold-100 text-gold-700 font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ $p->inisial() }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-sm text-ink-950 truncate">{{ $p->namaTampil() }}</div>
                                                <div class="text-xs text-ink-500 truncate">{{ $p->jabatan }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- Fungsi Utama Dashboard --}}
        <section id="fungsi" class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-hmi-700">Fungsi & Keamanan</span>
                <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold text-ink-950">Dirancang Khusus untuk Alur Kerja PA × BPL</h2>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @php
                    $fitur = [
                        ['judul' => 'Database Kader Terpusat', 'desc' => 'Biodata kader seluruh komisariat dengan impor & ekspor Excel tervalidasi serta pembatasan privasi NIM per peran.'],
                        ['judul' => 'Arsip PDF Sertifikat Aman', 'desc' => 'Dokumen PDF LK I, LK II, LK III, LKK, SC, hingga LPP disimpan privat di luar folder publik dengan validasi file asli.'],
                        ['judul' => 'Peran Ganda Instruktur BPL', 'desc' => 'Kader lulus Senior Course otomatis mendapat akses beralih peran Instruktur lengkap dengan spesialisasi materi BPL.'],
                        ['judul' => 'Audit Log & Hak Akses Ketat', 'desc' => 'Setiap peran memiliki menu khusus sesuai kewenangan, dilindungi proteksi brute-force dan pencatatan aktivitas lengkap.'],
                    ];
                @endphp
                @foreach($fitur as $i => $f)
                    <div class="bg-white rounded-2xl border border-ink-200 p-5 shadow-xs hover:border-hmi-600/40 transition">
                        <div class="w-9 h-9 rounded-lg bg-hmi-100 text-hmi-800 font-extrabold text-sm flex items-center justify-center mb-3">
                            0{{ $i + 1 }}
                        </div>
                        <h3 class="font-bold text-ink-950 text-base">{{ $f['judul'] }}</h3>
                        <p class="mt-2 text-xs sm:text-sm text-ink-600 leading-relaxed">{{ $f['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="bg-ink-950 text-hmi-100/80 py-8 border-t border-hmi-900">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs sm:text-sm">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI" class="w-8 h-8 rounded-full bg-white p-0.5">
                <div>
                    <div class="font-semibold text-white">Dashboard PA × BPL — HMI Cabang (P) Kabupaten Bekasi</div>
                    <div class="text-xs text-hmi-100/60">Sistem Manajemen Kaderisasi & Pengelolaan Latihan</div>
                </div>
            </div>
            <div class="text-xs text-hmi-100/60">
                &copy; {{ date('Y') }} Bidang PA × BPL HMI Cabang (P) Kabupaten Bekasi
            </div>
        </div>
    </footer>
@endsection
