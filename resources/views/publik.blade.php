@extends('layouts.publik')

@section('judul', 'Dashboard PA × BPL — HMI Cabang (P) Kabupaten Bekasi')

@section('konten')
    {{-- Garis identitas lembaga di tepi paling atas --}}
    <div class="h-1 bg-hmi-700 w-full"></div>

    {{-- Header Publik Bersih --}}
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

            <nav class="hidden lg:flex items-center gap-6 text-sm font-medium text-ink-600">
                <a href="#agenda-lk1" class="hover:text-hmi-700 transition">Pendaftaran LK I</a>
                <a href="#jadwal-kegiatan" class="hover:text-hmi-700 transition">Jadwal Kegiatan</a>
                <a href="#profil" class="hover:text-hmi-700 transition">Profil &amp; Struktur</a>
                <a href="#surat-permohonan" class="hover:text-hmi-700 transition">Surat Permohonan</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                @auth
                    <a href="{{ route('beranda') }}" class="inline-flex items-center px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold text-sm transition">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold text-sm transition">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero Editorial Institusional --}}
    <section class="bg-white border-b border-line-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16 grid lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-5">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-hmi-700">
                    HMI Cabang (Persiapan) Kabupaten Bekasi
                </p>

                <h1 class="text-3xl sm:text-4xl lg:text-[40px] font-extrabold tracking-tight text-ink-950 leading-[1.15]">
                    Portal Perkaderan Bidang PA &amp; Badan Pengelola Latihan
                </h1>

                <p class="text-ink-600 text-base leading-relaxed max-w-2xl">
                    Sistem administrasi terpadu untuk pendataan kader lintas komisariat, pendaftaran &amp; pengelolaan Latihan Kader I,
                    arsip sertifikat pelatihan terverifikasi, serta koordinasi instruktur BPL HMI Cabang (P) Kabupaten Bekasi.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @auth
                        <a href="{{ route('beranda') }}" class="inline-flex items-center px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold text-sm transition">
                            Masuk ke Beranda
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold text-sm transition">
                            Masuk ke Dashboard
                        </a>
                    @endauth
                    <a href="#agenda-lk1" class="inline-flex items-center px-5 py-2.5 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 font-semibold text-sm transition">
                        Pendaftaran LK I
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="border border-line-200 rounded-lg bg-canvas overflow-hidden">
                    <div class="bg-white px-6 py-7 flex flex-col items-center text-center border-b border-line-200">
                        <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Lambang BPL HMI Cabang (P) Kabupaten Bekasi" class="w-28 h-28 object-contain">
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

    <main class="flex-1" x-data="{
        modalDaftar: {{ old('_form') === 'daftar_lk1' && ($errors->any() || session('galat_publik')) ? 'true' : 'false' }},
        daftarPengajuanId: {{ (int) old('pengajuan_id', 0) }},
        daftarKomNama: @js(old('_daftar_kom_nama', '')),
        tabJadwal: 'daftar'
    }">
        {{-- AGENDA KEGIATAN LK I & CEK STATUS PENDAFTARAN (ALUR C2b) --}}
        <section id="agenda-lk1" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-12">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Pendaftaran Terbuka</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-ink-950 tracking-tight">Agenda Kegiatan Latihan Kader I (LK I)</h2>
                    <p class="text-sm text-ink-600 mt-1">Pendaftaran dibuka otomatis hingga tanggal mulai pelatihan dan diverifikasi oleh komisariat pelaksana.</p>
                </div>

                {{-- Cek Status Pendaftaran dengan NIM --}}
                <form method="GET" action="{{ route('publik') }}#agenda-lk1" class="flex gap-2">
                    <input name="cek_nim" type="text" value="{{ $cekNim }}" placeholder="Cek status pakai NIM..."
                           class="rounded-md border border-line-300 bg-white px-3 py-2 text-sm font-mono w-60 sm:w-64">
                    <button type="submit" class="px-3.5 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-xs font-semibold cursor-pointer">
                        Cek Status
                    </button>
                </form>
            </div>

            @if(session('sukses_publik'))
                <div class="mb-5 rounded-md bg-hmi-100 border border-hmi-200 text-hmi-900 px-4 py-3 text-sm font-medium">{{ session('sukses_publik') }}</div>
            @endif
            @if(session('galat_publik'))
                <div class="mb-5 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-4 py-3 text-sm font-medium">{{ session('galat_publik') }}</div>
            @endif

            @if($cekNim !== '')
                <div class="mb-6 bg-white border border-line-200 rounded-lg p-5">
                    <div class="text-xs font-bold uppercase tracking-wider text-ink-500 mb-3">Hasil Cek Status NIM: <span class="font-mono text-ink-950">{{ $cekNim }}</span></div>
                    @forelse($hasilCekNim as $h)
                        <div class="py-2.5 border-t border-line-200 first:border-t-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                            <div>
                                <div class="font-bold text-ink-950">{{ $h->nama }} &mdash; <span class="font-mono text-xs text-hmi-800">{{ $h->nomor }}</span></div>
                                <div class="text-xs text-ink-600">LK I {{ $h->pengajuan?->komisariat?->nama }} ({{ $h->pengajuan?->tanggal_mulai?->format('d/m/Y') }})</div>
                            </div>
                            <div class="text-right">
                                <span class="px-2.5 py-1 rounded border text-xs font-semibold
                                    {{ $h->status === 'diterima' ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : ($h->status === 'ditolak' ? 'bg-danger-50 border-danger-200 text-danger-700' : 'bg-gold-50 border-gold-200 text-gold-700') }}">
                                    {{ ucfirst($h->status) }}
                                </span>
                                @if($h->alasan_tolak)
                                    <div class="text-xs text-danger-700 mt-1">Alasan: {{ $h->alasan_tolak }}</div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-500">Tidak ditemukan pendaftaran LK I dengan NIM tersebut.</p>
                    @endforelse
                </div>
            @endif

            @if($agendaLk1Terbuka->isNotEmpty())
                <div class="grid md:grid-cols-2 gap-4">
                    @foreach($agendaLk1Terbuka as $lk1)
                        <div class="bg-white border border-line-200 rounded-lg p-5 flex flex-col justify-between gap-4">
                            <div>
                                <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">Pendaftaran Dibuka</span>
                                <h3 class="mt-2 font-bold text-base text-ink-950">Latihan Kader I — {{ $lk1->komisariat?->nama }}</h3>
                                <div class="mt-1.5 text-xs text-ink-600 space-y-0.5">
                                    <div>Tanggal: <strong class="font-mono">{{ $lk1->tanggal_mulai?->format('d/m/Y') }} – {{ $lk1->tanggal_selesai?->format('d/m/Y') }}</strong></div>
                                    <div>Tempat: <strong>{{ $lk1->tempat }}</strong></div>
                                </div>
                            </div>
                            <div>
                                <button type="button"
                                        @click="daftarPengajuanId = {{ $lk1->id }}; daftarKomNama = @js($lk1->komisariat?->nama); modalDaftar = true"
                                        class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                    Daftar LK I Sekarang
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white border border-line-200 rounded-lg p-6 text-sm text-ink-600">
                    Saat ini belum ada agenda pendaftaran LK I yang sedang dibuka. Pengumuman otomatis tampil di sini segera setelah hasil Rakor I komisariat disetujui Bidang PA.
                </div>
            @endif
        </section>

        {{-- JADWAL KEGIATAN PUBLIK (DAFTAR + KALENDER) --}}
        <section id="jadwal-kegiatan" class="scroll-mt-20 bg-white border-y border-line-200 py-12">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Agenda Cabang &amp; Instruktur</p>
                        <h2 class="mt-1 text-2xl font-extrabold text-ink-950 tracking-tight">Jadwal Kegiatan Mendatang</h2>
                        <p class="text-sm text-ink-600 mt-1">Pelatihan cabang dan agenda instruktur yang telah disetujui BPL (kegiatan selesai otomatis hilang).</p>
                    </div>
                    <div class="flex gap-1.5">
                        <button type="button" @click="tabJadwal = 'daftar'" :class="tabJadwal === 'daftar' ? 'bg-hmi-700 text-white' : 'bg-canvas border border-line-300 text-ink-700'" class="px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer">Daftar</button>
                        <button type="button" @click="tabJadwal = 'kalender'" :class="tabJadwal === 'kalender' ? 'bg-hmi-700 text-white' : 'bg-canvas border border-line-300 text-ink-700'" class="px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer">Kalender</button>
                    </div>
                </div>

                <div x-show="tabJadwal === 'daftar'">
                    @if($jadwalKegiatan->isNotEmpty())
                        <div class="border border-line-200 rounded-lg divide-y divide-line-200">
                            @foreach($jadwalKegiatan as $ag)
                                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold">{{ $ag->labelJenis() }}</span>
                                        <div class="font-bold text-sm text-ink-950 mt-1">{{ $ag->judul }}</div>
                                        <div class="text-xs text-ink-600">Tempat: {{ $ag->tempat }} &middot; Pemateri: {{ $ag->namaPemateri() }}</div>
                                    </div>
                                    <div class="font-mono text-xs text-ink-700 shrink-0">
                                        {{ $ag->tanggal?->format('d/m/Y') }} &middot; {{ $ag->jam_mulai }}–{{ $ag->jam_selesai }} WIB
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="border border-line-200 rounded-lg bg-canvas p-6 text-sm text-ink-600">
                            Belum ada jadwal kegiatan cabang atau agenda instruktur mendatang.
                        </div>
                    @endif
                </div>

                <div x-show="tabJadwal === 'kalender'" x-cloak class="border border-line-200 rounded-lg overflow-hidden">
                    @php
                        $awal = $bulanCarbon->copy()->startOfMonth();
                        $kosong = $awal->dayOfWeekIso - 1;
                    @endphp
                    <div class="px-4 py-2.5 bg-canvas border-b border-line-200 font-bold text-sm text-ink-950 text-center">
                        {{ $awal->translatedFormat('F Y') }}
                    </div>
                    <div class="grid grid-cols-7 border-b border-line-200 text-[11px] font-semibold text-ink-500 text-center py-2 bg-canvas/50">
                        @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $h)<div>{{ $h }}</div>@endforeach
                    </div>
                    <div class="grid grid-cols-7 divide-x divide-y divide-line-200">
                        @for($i = 0; $i < $kosong; $i++)<div class="min-h-[70px] bg-canvas/40"></div>@endfor
                        @for($d = 1; $d <= $awal->daysInMonth; $d++)
                            @php($tgl = $awal->copy()->day($d)->format('Y-m-d'))
                            <div class="min-h-[70px] p-1.5 bg-white">
                                <div class="font-mono text-[11px] text-ink-500">{{ $d }}</div>
                                @foreach($jadwalKalender->get($tgl, collect()) as $ag)
                                    <div class="mt-0.5 px-1 py-0.5 rounded bg-hmi-100 text-hmi-900 text-[10px] font-semibold truncate">{{ $ag->judul }}</div>
                                @endforeach
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </section>

        {{-- SAMBUTAN --}}
        <section id="sambutan" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-12">
            <div class="bg-white border border-line-200 rounded-lg p-6 sm:p-9 grid md:grid-cols-12 gap-8 items-start">
                <div class="md:col-span-4 md:border-r md:border-line-200 md:pr-6">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Sambutan Pengantar</p>
                    <h2 class="mt-2 text-xl font-bold text-ink-950 leading-snug">Tertib Data, Terukur Mutu Perkaderan</h2>
                    <div class="mt-4 pt-4 border-t border-line-200 text-xs text-ink-600">
                        <div class="font-semibold text-ink-950">{{ $kontakPublik['nama_ketum'] ?? 'Ketua Umum Cabang' }}</div>
                        <div>HMI Cabang (P) Kabupaten Bekasi</div>
                    </div>
                </div>
                <div class="md:col-span-8 space-y-3 text-sm sm:text-[15px] text-ink-600 leading-relaxed">
                    @if(! empty($kontakPublik['sambutan_ketum']))
                        <p class="whitespace-pre-line">{{ $kontakPublik['sambutan_ketum'] }}</p>
                    @else
                        <p>
                            <em>Assalamu'alaikum Warahmatullahi Wabarakatuh.</em> Kehadiran <strong>Dashboard Bidang PA × BPL</strong>
                            merupakan ikhtiar menata database kader secara terpusat, mendokumentasikan sertifikat jenjang pelatihan
                            secara digital dan terjaga privasinya, serta memperkuat alur koordinasi antara Pengurus Cabang, Badan
                            Pengelola Latihan (BPL), Komisariat, Instruktur, dan seluruh kader.
                        </p>
                        <p>
                            Semoga sistem ini mendorong pembinaan yang transparan, terukur, dan berkelanjutan menuju insan cita.
                            <em>Billahitaufiq wal hidayah, Wassalamu'alaikum Warahmatullahi Wabarakatuh.</em>
                        </p>
                    @endif
                </div>
            </div>
        </section>

        {{-- PROFIL & STRUKTUR PA & BPL --}}
        <section id="profil" class="scroll-mt-20 bg-white border-y border-line-200 py-12">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="max-w-2xl mb-8">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Profil Kelembagaan</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-ink-950 tracking-tight">Bidang PA &amp; Badan Pengelola Latihan</h2>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    @foreach([
                        ['kode' => 'PA', 'judul' => 'Bidang Pembinaan Anggota (PA)', 'profil' => $profilPa, 'pengurus' => $pengurusPa, 'tag' => 'border-hmi-200 bg-hmi-100 text-hmi-800'],
                        ['kode' => 'BPL', 'judul' => 'Badan Pengelola Latihan (BPL)', 'profil' => $profilBpl, 'pengurus' => $pengurusBpl, 'tag' => 'border-gold-200 bg-gold-100 text-gold-700'],
                    ] as $b)
                        <div class="border border-line-200 rounded-lg bg-canvas p-6 flex flex-col">
                            <div class="flex items-start justify-between gap-3 pb-4 border-b border-line-200">
                                <div>
                                    <h3 class="font-bold text-lg text-ink-950">{{ $b['judul'] }}</h3>
                                    <p class="text-xs text-ink-500 mt-0.5">Periode {{ $b['profil']?->periode ?? '2026–2027' }}</p>
                                </div>
                                <span class="px-2.5 py-1 rounded border {{ $b['tag'] }} font-mono text-xs font-semibold">{{ $b['kode'] }}</span>
                            </div>
                            <p class="mt-4 text-sm text-ink-600 leading-relaxed">{{ $b['profil']?->profil ?? '-' }}</p>

                            @if($b['pengurus']->isNotEmpty())
                                <div class="mt-6 pt-4 border-t border-line-200">
                                    <div class="text-xs font-semibold uppercase tracking-wider text-ink-500 mb-3">Struktur Kepengurusan</div>
                                    <div class="grid sm:grid-cols-2 gap-2.5">
                                        @foreach($b['pengurus'] as $p)
                                            <div class="bg-white border border-line-200 rounded-md p-3 flex items-center gap-3">
                                                @if($p->foto_berkas_id || $p->kader?->foto_berkas_id)
                                                    <img src="{{ route('publik.pengurus.foto', $p) }}" alt="{{ $p->namaTampil() }}" class="w-9 h-9 rounded object-cover border border-line-200 shrink-0">
                                                @else
                                                    <div class="w-9 h-9 rounded bg-hmi-100 text-hmi-800 font-bold text-xs flex items-center justify-center shrink-0">{{ $p->inisial() }}</div>
                                                @endif
                                                <div class="min-w-0">
                                                    <div class="font-semibold text-xs sm:text-sm text-ink-950 truncate">{{ $p->namaTampil() }}</div>
                                                    <div class="text-[11px] text-ink-500 truncate">{{ $p->jabatan }}</div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- SURAT PERMOHONAN & KONTAK --}}
        <section id="surat-permohonan" class="scroll-mt-20 max-w-6xl mx-auto px-4 sm:px-6 py-12">
            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 bg-white border border-line-200 rounded-lg p-6">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Layanan Persuratan</p>
                    <h2 class="mt-1 text-xl font-bold text-ink-950">Form Pengajuan Surat Permohonan</h2>
                    <p class="text-xs text-ink-600 mt-1">Ditujukan langsung ke Surat Masuk Bidang Pembinaan Anggota (Admin PA) HMI Cabang (P) Kabupaten Bekasi.</p>

                    @if(session('sukses_surat'))
                        <div class="mt-4 rounded-md bg-hmi-100 border border-hmi-200 text-hmi-900 px-3.5 py-2.5 text-sm font-medium">{{ session('sukses_surat') }}</div>
                    @endif
                    @if(old('_form') === 'surat_permohonan' && $errors->any())
                        <div class="mt-4 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-3.5 py-2.5 text-xs space-y-0.5">
                            @foreach($errors->all() as $err)<div>- {{ $err }}</div>@endforeach
                        </div>
                    @endif

                    <form id="form-surat-permohonan" method="POST" action="{{ route('publik.surat-permohonan') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5" data-refresh-csrf="1">
                        @csrf
                        <input type="hidden" name="_form" value="surat_permohonan">
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div><label class="block text-xs font-semibold mb-1">Nama / Instansi Pengirim *</label><input name="dari" type="text" required value="{{ old('_form') === 'surat_permohonan' ? old('dari') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-semibold mb-1">Kontak (No. WA / Email) *</label><input name="kontak" type="text" required value="{{ old('_form') === 'surat_permohonan' ? old('kontak') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        </div>
                        <div><label class="block text-xs font-semibold mb-1">Perihal Permohonan *</label><input name="perihal" type="text" required value="{{ old('_form') === 'surat_permohonan' ? old('perihal') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        <div><label class="block text-xs font-semibold mb-1">Isi Permohonan *</label><textarea name="isi" rows="3" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">{{ old('_form') === 'surat_permohonan' ? old('isi') : '' }}</textarea></div>
                        <div><label class="block text-xs font-semibold mb-1">Lampiran Surat PDF (Opsional, maks. 5 MB)</label><input name="berkas" type="file" accept="application/pdf,.pdf" class="w-full text-xs text-ink-600"></div>
                        <button type="submit" class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">Kirim Permohonan</button>
                    </form>
                </div>

                <div class="lg:col-span-5 bg-white border border-line-200 rounded-lg p-6 h-fit space-y-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.12em] text-hmi-700">Kontak &amp; Sekretariat</p>
                        <h3 class="mt-1 text-lg font-bold text-ink-950">HMI Cabang (P) Kabupaten Bekasi</h3>
                    </div>
                    <dl class="space-y-2.5 text-sm border-t border-line-200 pt-4">
                        <div><dt class="text-xs text-ink-500">Alamat Sekretariat</dt><dd class="font-medium text-ink-950">{{ $kontakPublik['alamat'] ?? 'Kabupaten Bekasi, Jawa Barat' }}</dd></div>
                        <div><dt class="text-xs text-ink-500">Email Resmi</dt><dd class="font-mono text-xs text-ink-950">{{ $kontakPublik['email'] ?? 'sekretariat@hmi-kabbekasi.or.id' }}</dd></div>
                        <div><dt class="text-xs text-ink-500">WhatsApp</dt><dd class="font-mono text-xs text-ink-950">{{ $kontakPublik['wa'] ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-ink-500">Media Sosial</dt><dd class="font-mono text-xs text-ink-950">{{ $kontakPublik['instagram'] ?? '@hmikabbekasi' }}</dd></div>
                    </dl>
                </div>
            </div>
        </section>

        {{-- MODAL PENDAFTARAN LK I PUBLIK --}}
        <div x-show="modalDaftar" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
            <div @click.outside="modalDaftar = false" class="bg-white rounded-lg border border-line-200 max-w-xl w-full p-6 shadow-xl my-8">
                <h2 class="text-lg font-bold text-ink-950">Formulir Pendaftaran LK I</h2>
                <p class="text-xs text-ink-600 mt-0.5" x-text="'Pelaksana: ' + daftarKomNama"></p>

                @if(old('_form') === 'daftar_lk1' && $errors->any())
                    <div class="mt-3 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-3.5 py-2.5 text-xs space-y-0.5">
                        @foreach($errors->all() as $err)<div>- {{ $err }}</div>@endforeach
                    </div>
                @endif

                <form id="form-daftar-lk1" method="POST" action="{{ route('publik.daftar-lk1') }}" class="mt-4 grid sm:grid-cols-2 gap-3" data-refresh-csrf="1">
                    @csrf
                    <input type="hidden" name="_form" value="daftar_lk1">
                    <input type="hidden" name="_daftar_kom_nama" :value="daftarKomNama">
                    <input type="hidden" name="pengajuan_id" :value="daftarPengajuanId">
                    <div><label class="block text-xs font-semibold mb-1">Nama Lengkap *</label><input name="nama" type="text" required value="{{ old('_form') === 'daftar_lk1' ? old('nama') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-semibold mb-1">NIM *</label><input name="nim" type="text" required value="{{ old('_form') === 'daftar_lk1' ? old('nim') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono"></div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Jenis Kelamin *</label>
                        <select name="jenis_kelamin" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                        </select>
                    </div>
                    <div><label class="block text-xs font-semibold mb-1">No. HP / WhatsApp *</label><input name="hp" type="text" required value="{{ old('_form') === 'daftar_lk1' ? old('hp') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-semibold mb-1">Kampus *</label><input name="kampus" type="text" required value="{{ old('_form') === 'daftar_lk1' ? old('kampus') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-semibold mb-1">Fakultas *</label><input name="fakultas" type="text" required value="{{ old('_form') === 'daftar_lk1' ? old('fakultas') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-semibold mb-1">Program Studi / Jurusan *</label><input name="jurusan" type="text" required value="{{ old('_form') === 'daftar_lk1' ? old('jurusan') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-semibold mb-1">Semester *</label><input name="semester" type="number" min="1" max="14" required value="{{ old('_form') === 'daftar_lk1' ? old('semester') : '' }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono"></div>
                    <div class="sm:col-span-2"><label class="block text-xs font-semibold mb-1">Alamat Domisili *</label><textarea name="alamat" rows="2" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">{{ old('_form') === 'daftar_lk1' ? old('alamat') : '' }}</textarea></div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalDaftar = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Kirim Pendaftaran</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    {{-- Sinkronisasi CSRF otomatis agar form publik tidak terkena 419 Page Expired saat tab lain login/logout atau idle lama --}}
    <script>
        (function () {
            async function segarkanCsrf() {
                try {
                    const res = await fetch('{{ route('csrf.token') }}', { credentials: 'same-origin', cache: 'no-store' });
                    if (!res.ok) return null;
                    const data = await res.json();
                    if (data && data.token) {
                        document.querySelectorAll('form[data-refresh-csrf] input[name="_token"]').forEach((el) => {
                            el.value = data.token;
                        });
                        return data.token;
                    }
                } catch (_) {}
                return null;
            }
            document.addEventListener('visibilitychange', () => { if (!document.hidden) segarkanCsrf(); });
            window.addEventListener('focus', segarkanCsrf);
            document.querySelectorAll('form[data-refresh-csrf]').forEach((form) => {
                form.addEventListener('submit', async (e) => {
                    if (form.dataset.csrfRefreshed === '1') return;
                    e.preventDefault();
                    await segarkanCsrf();
                    form.dataset.csrfRefreshed = '1';
                    form.submit();
                });
            });
        })();
    </script>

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
            <div class="text-xs text-white/60">&copy; {{ date('Y') }} HMI Cabang (P) Kabupaten Bekasi</div>
        </div>
    </footer>
@endsection
