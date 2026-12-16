@extends('layouts.publik')

@section('judul', 'Dashboard PA × BPL — HMI Cabang (P) Kabupaten Bekasi')

@section('konten')
    {{-- Garis identitas lembaga 3px di tepi paling atas --}}
    <div class="h-1 bg-hmi-700 w-full"></div>

    {{-- Header Publik Bersih (Putih + Garis Tepi Tipis) --}}
    <header class="sticky top-0 z-30 bg-white border-b border-line-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('publik') }}" class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI"
                     class="h-10 w-10 object-contain shrink-0">
                <div class="min-w-0">
                    <div class="font-bold text-sm sm:text-base text-ink-950 leading-tight truncate">Dashboard PA × BPL</div>
                    <div class="text-xs text-ink-500 truncate">HMI Cabang (P) Kabupaten Bekasi</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-ink-600">
                <a href="#sambutan" class="hover:text-hmi-700 transition">Sambutan</a>
                <a href="#profil" class="hover:text-hmi-700 transition">Profil & Struktur</a>
                <a href="#ruang-lingkup" class="hover:text-hmi-700 transition">Ruang Lingkup</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                @auth
                    <a href="{{ route('beranda') }}"
                       class="inline-flex items-center px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold text-sm transition">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold text-sm transition">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero Editorial Institusional (Bersih di atas permukaan putih, tanpa gradasi/sunburst) --}}
    <section class="bg-white border-b border-line-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 lg:py-20 grid lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <div class="lg:col-span-7 space-y-5">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-hmi-700">
                    HMI Cabang (Persiapan) Kabupaten Bekasi
                </p>

                <h1 class="text-3xl sm:text-4xl lg:text-[40px] font-extrabold tracking-tight text-ink-950 leading-[1.15]">
                    Portal Perkaderan Bidang PA &amp; Badan Pengelola Latihan
                </h1>

                <p class="text-ink-600 text-base leading-relaxed max-w-2xl">
                    Sistem administrasi terpadu untuk pendataan kader lintas komisariat, pengarsipan sertifikat
                    jenjang pelatihan secara aman, pengelolaan korps instruktur BPL, serta pemantauan kegiatan
                    perkaderan di lingkungan HMI Cabang (P) Kabupaten Bekasi.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @auth
                        <a href="{{ route('beranda') }}"
                           class="inline-flex items-center px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold text-sm transition">
                            Masuk ke Beranda
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold text-sm transition">
                            Masuk ke Dashboard
                        </a>
                    @endauth
                    <a href="#profil"
                       class="inline-flex items-center px-5 py-2.5 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 font-semibold text-sm transition">
                        Lihat Profil &amp; Struktur
                    </a>
                </div>
            </div>

            {{-- Panel Identitas & Rekap Data Real-Time --}}
            <div class="lg:col-span-5">
                <div class="border border-line-200 rounded-lg bg-canvas overflow-hidden">
                    <div class="bg-white px-6 py-7 flex flex-col items-center text-center border-b border-line-200">
                        <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Lambang BPL HMI Cabang (P) Kabupaten Bekasi"
                             class="w-28 h-28 object-contain">
                        <div class="mt-4 text-sm font-bold text-ink-950">Bidang PA × BPL</div>
                        <div class="text-xs text-ink-500 mt-0.5">HMI Cabang (Persiapan) Kabupaten Bekasi</div>
                    </div>

                    <div class="grid grid-cols-3 divide-x divide-line-200 bg-canvas">
                        <div class="px-4 py-4 text-center">
                            <div class="font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ number_format($totalKader) }}</div>
                            <div class="text-xs text-ink-600 mt-0.5">Kader Aktif</div>
                        </div>
                        <div class="px-4 py-4 text-center">
                            <div class="font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ number_format($totalInstruktur) }}</div>
                            <div class="text-xs text-ink-600 mt-0.5">Instruktur</div>
                        </div>
                        <div class="px-4 py-4 text-center">
                            <div class="font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ number_format($totalKomisariat) }}</div>
                            <div class="text-xs text-ink-600 mt-0.5">Komisariat</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <main class="flex-1">
        {{-- Sambutan Pengantar --}}
        <section id="sambutan" class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
            <div class="bg-white border border-line-200 rounded-lg p-6 sm:p-9 grid md:grid-cols-12 gap-8 items-start">
                <div class="md:col-span-4 md:border-r md:border-line-200 md:pr-6">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Sambutan Pengantar</p>
                    <h2 class="mt-2 text-xl font-bold text-ink-950 leading-snug">Tertib Data, Terukur Mutu Perkaderan</h2>
                    <div class="mt-4 pt-4 border-t border-line-200 text-xs text-ink-600">
                        <div class="font-semibold text-ink-950">Ketua Umum Cabang</div>
                        <div>HMI Cabang (P) Kabupaten Bekasi</div>
                    </div>
                </div>
                <div class="md:col-span-8 space-y-3 text-sm sm:text-[15px] text-ink-600 leading-relaxed">
                    <p>
                        <em>Assalamu'alaikum Warahmatullahi Wabarakatuh.</em> Kehadiran <strong>Dashboard Bidang PA × BPL</strong>
                        merupakan ikhtiar menata database kader secara terpusat, mendokumentasikan sertifikat jenjang pelatihan
                        secara digital dan terjaga privasinya, serta memperkuat alur koordinasi antara Pengurus Cabang, Badan
                        Pengelola Latihan (BPL), Komisariat, Instruktur, dan seluruh kader.
                    </p>
                    <p>
                        Dengan dokumentasi yang rapi dan hak akses sesuai kewenangan masing-masing bidang, proses pembinaan
                        diharapkan berjalan lebih transparan, berkesinambungan, dan mudah dipertanggungjawabkan lintas periode.
                        <em>Billahitaufiq wal hidayah, Wassalamu'alaikum Warahmatullahi Wabarakatuh.</em>
                    </p>
                </div>
            </div>
        </section>

        {{-- Profil & Struktur Bidang PA dan BPL --}}
        <section id="profil" class="bg-white border-y border-line-200 py-14">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="max-w-2xl mb-8">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Profil Kelembagaan</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-ink-950 tracking-tight">Bidang PA &amp; Badan Pengelola Latihan</h2>
                    <p class="mt-1.5 text-sm text-ink-600">Pembagian peran dan struktur pengurus aktif pada periode berjalan.</p>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    {{-- Bidang PA --}}
                    <div class="border border-line-200 rounded-lg bg-canvas p-6 flex flex-col">
                        <div class="flex items-start justify-between gap-3 pb-4 border-b border-line-200">
                            <div>
                                <h3 class="font-bold text-lg text-ink-950">Bidang Pembinaan Anggota (PA)</h3>
                                <p class="text-xs text-ink-500 mt-0.5">Periode {{ $profilPa?->periode ?? '2026–2027' }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded border border-hmi-200 bg-hmi-100 text-hmi-800 font-mono text-xs font-semibold">PA</span>
                        </div>
                        <p class="mt-4 text-sm text-ink-600 leading-relaxed">
                            {{ $profilPa?->profil ?? 'Bertanggung jawab atas pendataan kader lintas komisariat, verifikasi sertifikat jenjang latihan, dan koordinasi kaderisasi cabang.' }}
                        </p>

                        @if($pengurusPa->isNotEmpty())
                            <div class="mt-6 pt-4 border-t border-line-200">
                                <div class="text-xs font-semibold uppercase tracking-wider text-ink-500 mb-3">Struktur Pengurus PA</div>
                                <div class="divide-y divide-line-200 border border-line-200 rounded-md bg-white">
                                    @foreach($pengurusPa as $p)
                                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                            <span class="font-semibold text-sm text-ink-950">{{ $p->namaTampil() }}</span>
                                            <span class="text-xs text-ink-500 text-right">{{ $p->jabatan }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- BPL --}}
                    <div class="border border-line-200 rounded-lg bg-canvas p-6 flex flex-col">
                        <div class="flex items-start justify-between gap-3 pb-4 border-b border-line-200">
                            <div>
                                <h3 class="font-bold text-lg text-ink-950">Badan Pengelola Latihan (BPL)</h3>
                                <p class="text-xs text-ink-500 mt-0.5">Periode {{ $profilBpl?->periode ?? '2026–2027' }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded border border-gold-200 bg-gold-100 text-gold-700 font-mono text-xs font-semibold">BPL</span>
                        </div>
                        <p class="mt-4 text-sm text-ink-600 leading-relaxed">
                            {{ $profilBpl?->profil ?? 'Lembaga kekaryaan khusus pengelolaan latihan HMI yang menaungi para instruktur lulusan Senior Course dan menjamin mutu perkaderan.' }}
                        </p>

                        @if($pengurusBpl->isNotEmpty())
                            <div class="mt-6 pt-4 border-t border-line-200">
                                <div class="text-xs font-semibold uppercase tracking-wider text-ink-500 mb-3">Struktur Pengurus BPL</div>
                                <div class="divide-y divide-line-200 border border-line-200 rounded-md bg-white">
                                    @foreach($pengurusBpl as $p)
                                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                                            <span class="font-semibold text-sm text-ink-950">{{ $p->namaTampil() }}</span>
                                            <span class="text-xs text-ink-500 text-right">{{ $p->jabatan }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- Ruang Lingkup Sistem (Matriks 2x2 datar berbatas garis, tanpa kartu bernomor generik) --}}
        <section id="ruang-lingkup" class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
            <div class="max-w-2xl mb-8">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Ruang Lingkup Pengelolaan</p>
                <h2 class="mt-1 text-2xl font-extrabold text-ink-950 tracking-tight">Fungsi Utama Dashboard</h2>
            </div>

            <div class="bg-white border border-line-200 rounded-lg grid md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-line-200">
                <div class="divide-y divide-line-200">
                    <div class="p-6">
                        <h3 class="font-bold text-base text-ink-950">Database Kader Lintas Komisariat</h3>
                        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed">
                            Pendataan biodata anggota secara terstruktur lengkap dengan impor dan ekspor Excel tervalidasi serta pembatasan privasi NIM sesuai kewenangan peran.
                        </p>
                    </div>
                    <div class="p-6">
                        <h3 class="font-bold text-base text-ink-950">Pengelolaan Instruktur &amp; Spesialisasi</h3>
                        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed">
                            Kader lulus Senior Course otomatis terdaftar sebagai instruktur BPL dengan akses beralih peran dan pemetaan spesialisasi materi Follow Up maupun Upgrading.
                        </p>
                    </div>
                </div>
                <div class="divide-y divide-line-200">
                    <div class="p-6">
                        <h3 class="font-bold text-base text-ink-950">Arsip Digital Sertifikat PDF Privat</h3>
                        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed">
                            Dokumen PDF LK I, LK II, LK III, LKK, SC, dan LPP disimpan di ruang penyimpanan privat di luar folder publik dengan verifikasi keaslian berkas.
                        </p>
                    </div>
                    <div class="p-6">
                        <h3 class="font-bold text-base text-ink-950">Hak Akses Ketat &amp; Audit Aktivitas</h3>
                        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed">
                            Pemisahan menu ketat bagi Super Admin, Admin PA, Admin BPL, Komisariat, Instruktur, dan Kader disertai pencatatan log aktivitas setiap perubahan penting.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer Datar Institusional --}}
    <footer class="bg-hmi-900 text-white/80 py-7 border-t border-hmi-950">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs sm:text-sm">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded bg-white p-0.5 shrink-0">
                    <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo BPL HMI" class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="font-semibold text-white">Dashboard PA × BPL — HMI Cabang (P) Kabupaten Bekasi</div>
                    <div class="text-xs text-white/60">Bidang Pembinaan Anggota &amp; Badan Pengelola Latihan</div>
                </div>
            </div>
            <div class="text-xs text-white/60">
                &copy; {{ date('Y') }} HMI Cabang (P) Kabupaten Bekasi
            </div>
        </div>
    </footer>
@endsection
