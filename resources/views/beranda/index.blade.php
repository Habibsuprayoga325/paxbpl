@extends('layouts.app')

@section('judul', 'Beranda')

@section('konten')
    @php
        $awalBulan = now()->startOfMonth();
        $jumlahHari = (int) now()->daysInMonth;
        $hariPertama = (int) $awalBulan->dayOfWeek; // 0 = Min .. 6 = Sab
        $hariIni = (int) now()->format('j');
        $agendaHariSet = $tanggalAgendaBulan ?? [];
        $warnaAvatar = ['#456086', '#844685', '#C45B3B', '#59A5A0', '#D46B6B'];
    @endphp

    <div class="fg-dash-layout">
        {{-- ================= KOLOM KIRI / UTAMA (ALA TEMPLATE FIGMA) ================= --}}
        <div class="space-y-6 min-w-0">
            {{-- Header Baris Beranda --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-ink-950 tracking-tight">Beranda</h1>
                    <p class="text-xs sm:text-sm text-ink-500 mt-0.5">
                        {{ \App\Models\User::labelPeran($peran) }} &middot; {{ now()->translatedFormat('l, d F Y') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($peran === 'admin_pa')
                        <a href="{{ route('tugas.index') }}" class="fg-btn-primary">Tugas ({{ $ringkasan['tugas']['total'] }})</a>
                        <a href="{{ route('kader.index') }}" class="fg-btn-secondary">Data Kader</a>
                    @elseif($peran === 'admin_bpl')
                        <a href="{{ route('tugas.index') }}" class="fg-btn-primary">Tugas ({{ $ringkasan['tugas']['total'] }})</a>
                        <a href="{{ route('instruktur.index') }}" class="fg-btn-secondary">Data Instruktur</a>
                    @elseif($peran === 'super_admin')
                        <a href="{{ route('akun.index') }}" class="fg-btn-primary">Kelola Akun</a>
                        <a href="{{ route('workspace.index') }}" class="fg-btn-secondary">Buka Workspace</a>
                    @elseif($peran === 'komisariat')
                        <a href="{{ route('lk1.index') }}" class="fg-btn-primary">Pengajuan LK I</a>
                    @elseif($peran === 'instruktur')
                        <a href="{{ route('absensi.index') }}" class="fg-btn-primary">Absensi &amp; Nilai</a>
                    @elseif($peran === 'kader')
                        <a href="{{ route('mandat.index') }}" class="fg-btn-primary">Ajukan Surat Mandat</a>
                    @endif
                </div>
            </div>

            {{-- Welcome Banner (Gradien Peach #F8BD8D → Taupe #CCC1BE → Slate #456086 ala Figma) --}}
            <div x-data="{ tampilHero: true }" x-show="tampilHero" x-transition class="fg-hero p-6">
                <button type="button" @click="tampilHero = false" aria-label="Tutup sambutan" class="fg-hero-close">
                    &times;
                </button>
                <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                    <div class="w-16 h-16 rounded-2xl bg-white p-2.5 shrink-0 flex items-center justify-center" style="box-shadow: 0 4px 14px rgba(69,96,134,0.12);">
                        <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo HMI" class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0 pr-6">
                        <div class="text-xs font-semibold text-ink-800">Halo, {{ auth()->user()->nama }}</div>
                        <h2 class="text-lg sm:text-xl font-bold text-ink-950 tracking-tight mt-0.5">
                            Selamat Datang di Dashboard PA × BPL
                        </h2>
                        <p class="text-xs text-ink-800 mt-1 leading-relaxed max-w-xl" style="opacity: 0.85;">
                            Seluruh data perkaderan, jadwal pelatihan, surat mandat, serta dokumen resmi HMI Cabang (P) Kabupaten Bekasi tersinkron langsung di sini.
                        </p>
                    </div>
                </div>
            </div>

            {{-- ================= SUPER ADMIN ================= --}}
            @if($peran === 'super_admin')
                <div class="fg-card p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-bold text-ink-950 text-sm">Ringkasan Sistem</h2>
                        <a href="{{ route('akun.index') }}" class="fg-link">Kelola Akun</a>
                    </div>
                    <div class="fg-kpi-4">
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Akun Aktif</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-hmi-700">{{ $ringkasan['akunAktif'] }}</div>
                            <div class="text-[11px] text-ink-500 mt-1">{{ $ringkasan['akunNonaktif'] }} nonaktif</div>
                        </div>
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Belum Ganti Sandi</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-gold-700">{{ $ringkasan['belumGantiSandi'] }}</div>
                            <div class="text-[11px] text-ink-500 mt-1">Sandi sementara</div>
                        </div>
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Instruktur Aktif</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $ringkasan['instrukturAktif'] }}</div>
                            <div class="text-[11px] text-ink-500 mt-1">Peran ganda SC</div>
                        </div>
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Kop Surat &amp; Backup</div>
                            <div class="mt-1 text-sm font-bold text-ink-950">{{ $ringkasan['adaKop'] ? 'Kop Tersedia' : 'Kop Default' }}</div>
                            <a href="{{ route('backup.index') }}" class="text-[11px] font-semibold text-hmi-700 hover:underline mt-1 inline-block">{{ $ringkasan['backupTerakhir'] }}</a>
                        </div>
                    </div>
                </div>

                <div class="fg-split-5-7">
                    <div class="fg-card p-5 min-w-0">
                        <h2 class="font-bold text-ink-950 text-sm mb-3">Akun Aktif per Peran</h2>
                        <div class="space-y-2">
                            @foreach($ringkasan['perRole'] as $row)
                                <div class="fg-row px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs sm:text-sm">
                                    <span class="font-medium text-ink-800 truncate">{{ $row['label'] }}</span>
                                    <span class="fg-pill-taupe font-mono tabular-nums font-bold shrink-0">{{ $row['jumlah'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="fg-card p-5 min-w-0">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="font-bold text-ink-950 text-sm">Log Aktivitas Sistem</h2>
                            <a href="{{ route('log.index') }}" class="fg-link">Lihat Semua</a>
                        </div>
                        <div class="space-y-2">
                            @forelse($ringkasan['logTerbaru'] as $log)
                                <div class="fg-tile px-3.5 py-2.5 flex items-start justify-between gap-3 text-xs">
                                    <div class="min-w-0">
                                        <span class="font-semibold text-ink-950">{{ $log->nama }}</span>
                                        <span class="font-mono text-[11px] text-ink-500">({{ $log->username }})</span> &mdash;
                                        <span class="text-ink-800">{{ $log->aksi }}</span>
                                    </div>
                                    <span class="text-[10.5px] font-mono text-ink-500 shrink-0">{{ $log->created_at?->format('H:i') }} WIB</span>
                                </div>
                            @empty
                                <p class="text-xs text-ink-500 py-4 text-center">Belum ada catatan aktivitas.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

            {{-- ================= ADMIN PA ================= --}}
            @elseif($peran === 'admin_pa')
                <div class="fg-card p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-bold text-ink-950 text-sm">Statistik Pembinaan Anggota</h2>
                        <a href="{{ route('kader.index') }}" class="fg-link">Lihat Semua</a>
                    </div>
                    <div class="fg-kpi-4">
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Tugas Menunggu</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-hmi-700">{{ $ringkasan['tugas']['total'] }}</div>
                            <div class="mt-1.5 space-y-0.5 text-[11px] text-ink-600">
                                @foreach($ringkasan['tugas']['kelompok'] as $k => $v)
                                    <div>{{ $k }}: <strong class="font-mono">{{ $v }}</strong></div>
                                @endforeach
                            </div>
                        </div>
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Kader Tercatat</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $ringkasan['totalKader'] }}</div>
                            <div class="mt-1 text-xs text-ink-500">L: {{ $ringkasan['kaderL'] }} &middot; P: {{ $ringkasan['kaderP'] }}</div>
                        </div>
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Surat Masuk Baru</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-gold-700">{{ $ringkasan['suratMasukBaru'] }}</div>
                            <a href="{{ route('surat-masuk.index') }}" class="mt-1 inline-block text-xs font-semibold text-hmi-700 hover:underline">Buka surat &rarr;</a>
                        </div>
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">LK I Selesai</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $ringkasan['lk1Selesai'] }}</div>
                            <div class="mt-1 text-[11px] text-ink-500">PDF sertifikat: {{ $ringkasan['totalSertifikatPdf'] }}</div>
                        </div>
                    </div>
                </div>

                @if($ringkasan['progresLk1']->isNotEmpty())
                    <div class="fg-card p-5">
                        <div class="flex items-center justify-between mb-3.5">
                            <h2 class="text-sm font-bold text-ink-950">Progres Pengajuan LK I Komisariat</h2>
                            <a href="{{ route('tugas.index') }}" class="fg-link">Lihat Semua</a>
                        </div>
                        <div class="space-y-2.5">
                            @foreach($ringkasan['progresLk1'] as $idx => $p)
                                @php
                                    $pct = min(100, max(12, round(($p->nomorTahap() / 9) * 100)));
                                    $ringCol = ['#456086', '#844685', '#C45B3B'][$idx % 3];
                                @endphp
                                <div class="fg-row px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-11 h-11 rounded-full flex items-center justify-center shrink-0 font-mono text-[11px] font-bold"
                                             style="background: conic-gradient({{ $ringCol }} {{ $pct }}%, #EFEAE8 0); padding: 3px;">
                                            <span class="w-full h-full rounded-full bg-white flex items-center justify-center text-ink-950">{{ $pct }}%</span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-sm text-ink-950 truncate">{{ $p->komisariat?->nama }}</div>
                                            <div class="text-xs text-ink-500 truncate">{{ $p->labelStatus() }}</div>
                                        </div>
                                    </div>
                                    <span class="fg-pill-taupe shrink-0">Tahap {{ $p->nomorTahap() }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="fg-split-2">
                    <div class="fg-card p-5 min-w-0">
                        <h2 class="font-bold text-ink-950 text-sm mb-4">Kader per Komisariat</h2>
                        @php $maksKom = max(1, collect($ringkasan['perKomisariat'])->max('jumlah') ?? 1); @endphp
                        <div class="space-y-3">
                            @foreach($ringkasan['perKomisariat'] as $idx => $item)
                                @php $barCol = ['#456086', '#844685', '#F8BD8D', '#59A5A0'][$idx % 4]; @endphp
                                <div>
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="font-medium text-ink-800">{{ $item['label'] }}</span>
                                        <span class="font-mono tabular-nums font-semibold text-ink-950">{{ $item['jumlah'] }}</span>
                                    </div>
                                    <div class="w-full h-2.5 rounded-full overflow-hidden" style="background: #F4F0EE;">
                                        <div class="h-full rounded-full" style="width: {{ round(($item['jumlah'] / $maksKom) * 100) }}%; background: {{ $barCol }};"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="fg-card p-5">
                        <h2 class="font-bold text-ink-950 text-sm mb-4">Kader per Jenjang Pelatihan</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            @foreach($ringkasan['perJenjang'] as $j)
                                <div class="fg-tile p-3.5 text-center">
                                    <div class="text-xs font-semibold text-hmi-700">{{ $j['label'] }}</div>
                                    <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $j['jumlah'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

            {{-- ================= ADMIN BPL ================= --}}
            @elseif($peran === 'admin_bpl')
                <div class="fg-card p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-bold text-ink-950 text-sm">Statistik Pengelolaan Latihan</h2>
                        <a href="{{ route('instruktur.index') }}" class="fg-link">Lihat Semua</a>
                    </div>
                    <div class="fg-kpi-3">
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Tugas Menunggu</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-hmi-700">{{ $ringkasan['tugas']['total'] }}</div>
                            <div class="mt-1.5 space-y-0.5 text-[11px] text-ink-600">
                                @foreach($ringkasan['tugas']['kelompok'] as $k => $v)
                                    <div>{{ $k }}: <strong class="font-mono">{{ $v }}</strong></div>
                                @endforeach
                            </div>
                        </div>
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Pelatihan Terjadwal</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $ringkasan['pelatihanTerjadwal'] }}</div>
                            <a href="{{ route('agenda.index', ['tampilan' => 'kalender']) }}" class="mt-1 inline-block text-xs font-semibold text-hmi-700 hover:underline">Buka kalender &rarr;</a>
                        </div>
                        <div class="fg-row p-4">
                            <div class="text-xs text-ink-500">Instruktur Aktif</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-bold text-gold-700">{{ $ringkasan['instrukturAktif'] }}</div>
                            <div class="mt-1 text-xs text-ink-500">{{ $ringkasan['instrukturNonaktif'] }} nonaktif</div>
                        </div>
                    </div>
                </div>

                @if($ringkasan['lk1MenujuSk']->isNotEmpty())
                    <div class="fg-card p-5">
                        <h2 class="text-sm font-bold text-ink-950 mb-3">Pengajuan LK I Menuju / Dalam Tahap SK</h2>
                        <div class="space-y-2">
                            @foreach($ringkasan['lk1MenujuSk'] as $p)
                                <div class="fg-row px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                                    <span class="font-semibold text-ink-950">{{ $p->komisariat?->nama }}</span>
                                    <span class="px-2.5 py-1 rounded-lg bg-gold-50 border border-gold-200 text-gold-700 text-xs font-semibold w-fit">{{ $p->labelStatus() }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="fg-card p-5">
                    <div class="flex items-center justify-between mb-3.5">
                        <h2 class="font-bold text-ink-950 text-sm">Korps Instruktur BPL</h2>
                        <a href="{{ route('instruktur.index') }}" class="fg-link">Kelola Semua</a>
                    </div>
                    <div class="space-y-2.5">
                        @foreach($ringkasan['daftarInstruktur'] as $idx => $ins)
                            <div class="fg-row px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="fg-avatar" style="background: {{ $warnaAvatar[$idx % count($warnaAvatar)] }};">
                                        {{ mb_strtoupper(mb_substr($ins->nama, 0, 2)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-sm text-ink-950 truncate">{{ $ins->nama }}</div>
                                        <div class="text-xs text-ink-500 truncate">{{ $ins->komisariat?->namaSingkat() }}</div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($ins->spesialisasi as $m)
                                        <span class="px-2.5 py-0.5 rounded-lg bg-gold-50 border border-gold-200 text-gold-700 text-[11px] font-semibold">{{ $m->nama }}</span>
                                    @empty
                                        <span class="text-xs text-ink-500">Spesialisasi belum diatur</span>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

            {{-- ================= KOMISARIAT ================= --}}
            @elseif($peran === 'komisariat')
                <div class="fg-card p-5">
                    <h2 class="font-bold text-ink-950 text-sm mb-4">Statistik Komisariat</h2>
                    <div class="fg-kpi-4">
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Kader Komisariat</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $ringkasan['totalKader'] }}</div><div class="mt-1 text-xs text-ink-500">L: {{ $ringkasan['kaderL'] }} &middot; P: {{ $ringkasan['kaderP'] }}</div></div>
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Sudah LK I</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-hmi-700">{{ $ringkasan['sudahLk1'] }}</div></div>
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Training Lanjutan</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-gold-700">{{ $ringkasan['lanjutan'] }}</div></div>
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">LK I Selesai</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $ringkasan['lk1Selesai'] }}</div></div>
                    </div>
                </div>

                <div class="fg-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-ink-500">Langkah Berikutnya Pengajuan LK I</div>
                        <div class="mt-1 font-bold text-ink-950 text-sm">
                            {{ $ringkasan['lk1Aktif'] ? 'Tahap '.$ringkasan['lk1Aktif']->nomorTahap().' — '.$ringkasan['lk1Aktif']->labelStatus() : 'Belum ada pengajuan LK I aktif saat ini.' }}
                        </div>
                    </div>
                    <a href="{{ route('lk1.index') }}" class="px-4 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold shrink-0">Buka Pengajuan LK I &rarr;</a>
                </div>

                <div class="fg-card p-5">
                    <h2 class="font-bold text-ink-950 text-sm mb-3">Jenjang Training Kader Komisariat</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-6 gap-2.5">
                        @foreach($ringkasan['perJenjang'] as $j)
                            <div class="fg-tile p-3 text-center">
                                <div class="text-xs font-semibold text-hmi-700">{{ $j['label'] }}</div>
                                <div class="mt-1 font-mono tabular-nums text-xl font-bold text-ink-950">{{ $j['jumlah'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

            {{-- ================= INSTRUKTUR ================= --}}
            @elseif($peran === 'instruktur')
                <div class="fg-card p-5">
                    <h2 class="font-bold text-ink-950 text-sm mb-4">Ringkasan Tugas Instruktur</h2>
                    <div class="fg-kpi-3">
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Absensi / Notulensi Belum Selesai</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-gold-700">{{ $ringkasan['absensiBelumSelesai'] }} / {{ $ringkasan['notulensiBelumSelesai'] }}</div></div>
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Jadwal Memandu</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-hmi-700">{{ $ringkasan['jadwalMemanduCount'] }}</div><a href="{{ route('jadwal-memandu.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Lihat jadwal &rarr;</a></div>
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Riwayat Pengelolaan Terverifikasi</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $ringkasan['riwayatTerverifikasi'] }}</div></div>
                    </div>
                </div>

                @if($ringkasan['kartuMot']->isNotEmpty())
                    <div class="rounded-2xl bg-gold-50 border border-gold-200 p-5 space-y-2.5">
                        <div class="text-xs font-bold uppercase tracking-wider text-gold-700">Penugasan MoT LK I Aktif</div>
                        @foreach($ringkasan['kartuMot'] as $p)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-gold-200 first:border-t-0">
                                <div class="text-sm font-bold text-ink-950">LK I {{ $p->komisariat?->nama }} ({{ $p->tanggal_mulai?->format('d/m/Y') }})</div>
                                <a href="{{ route('peserta-lk1.index', ['pengajuan_id' => $p->id]) }}" class="px-3.5 py-2 rounded-xl bg-hmi-700 text-white text-xs font-semibold w-fit">Buka Peserta &amp; Penilaian LK I &rarr;</a>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="fg-card p-5">
                    <h2 class="font-bold text-ink-950 text-sm mb-3">Spesialisasi Materi Anda</h2>
                    <div class="flex flex-wrap gap-2">
                        @forelse($ringkasan['kader']?->spesialisasi ?? [] as $m)
                            <span class="px-3 py-1 rounded-xl border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">{{ $m->nama }}</span>
                        @empty
                            <p class="text-xs text-ink-500">Spesialisasi materi belum ditetapkan oleh Admin BPL.</p>
                        @endforelse
                    </div>
                </div>

            {{-- ================= KADER ================= --}}
            @else
                @if(! empty($ringkasan['kartuMot']) && $ringkasan['kartuMot']->isNotEmpty())
                    <div class="rounded-2xl bg-gold-50 border border-gold-200 p-5 space-y-2.5">
                        <div class="text-xs font-bold uppercase tracking-wider text-gold-700">Penugasan MoT LK I Aktif (Mode Instruktur)</div>
                        <p class="text-xs text-ink-700">
                            Saat ini Anda masih berada di <strong>Mode Kader</strong>. Klik tombol di bawah untuk langsung masuk ke <strong>Mode Instruktur</strong> dan mengelola penilaian peserta serta SK Kelulusan LK I.
                        </p>
                        @foreach($ringkasan['kartuMot'] as $p)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2.5 border-t border-gold-200">
                                <div>
                                    <div class="text-sm font-bold text-ink-950">LK I {{ $p->komisariat?->nama }} ({{ $p->tanggal_mulai?->format('d/m/Y') ?? 'Jadwal menyusul' }})</div>
                                    <div class="text-xs text-ink-600 mt-0.5">
                                        Peserta terverifikasi: <strong class="font-mono">{{ $p->penilaian->count() }}</strong>
                                        &middot; Penilaian: <strong>{{ $p->penilaian_dikunci_at ? 'Sudah dikunci' : 'Belum dikunci' }}</strong>
                                        &middot; SK Kelulusan: <strong>{{ $p->sk_kelulusan_berkas_id ? 'Sudah diunggah' : 'Belum diunggah' }}</strong>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('peran.beralih') }}" class="shrink-0">
                                    @csrf
                                    <input type="hidden" name="ke" value="instruktur">
                                    <input type="hidden" name="tujuan" value="{{ route('peserta-lk1.index', ['pengajuan_id' => $p->id], false) }}">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                        Masuk Mode Instruktur &amp; Buka Penilaian &rarr;
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="fg-card p-5">
                    <h2 class="font-bold text-ink-950 text-sm mb-4">Statistik Perkaderan Saya</h2>
                    <div class="fg-kpi-3">
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Jumlah Sertifikat</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-hmi-700">{{ $ringkasan['sertifikat']->count() }}</div><a href="{{ route('sertifikat.saya') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Lihat sertifikat &rarr;</a></div>
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Follow Up / Upgrading (6 Bulan)</div><div class="mt-1 font-mono tabular-nums text-2xl font-bold text-ink-950">{{ $ringkasan['followUp6Bulan'] }}</div><a href="{{ route('follow-up.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Lihat grafik &rarr;</a></div>
                        <div class="fg-row p-4"><div class="text-xs text-ink-500">Status Surat Mandat Terakhir</div><div class="mt-1 text-sm font-bold text-ink-950">{{ $ringkasan['mandatTerakhir'] ? $ringkasan['mandatTerakhir']->jenjang.' — '.ucfirst($ringkasan['mandatTerakhir']->status) : 'Belum ada' }}</div></div>
                    </div>
                </div>

                <div class="fg-card p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                        <div>
                            <h2 class="font-bold text-ink-950 text-sm">Jalur Perkaderan Saya</h2>
                            <p class="text-xs text-ink-600 mt-0.5">
                                {{ $ringkasan['kader']?->komisariat?->nama ?? '-' }}
                                @if($ringkasan['berikutnya']) &middot; Jenjang berikutnya: <strong class="text-hmi-700">{{ $ringkasan['berikutnya'] }}</strong> @endif
                            </p>
                        </div>
                        <a href="{{ route('profil.show') }}" class="fg-link">Profil &amp; Biodata</a>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($ringkasan['jalur'] as $j)
                            @php $sudah = in_array($j, $ringkasan['jenjangDimiliki'], true); @endphp
                            <div class="px-3.5 py-1.5 rounded-xl border text-xs font-semibold {{ $sudah ? 'bg-hmi-100 border-hmi-200 text-hmi-900' : 'fg-tile border-line-200 text-ink-500' }}">
                                {{ $sudah ? 'Lulus:' : 'Belum:' }} {{ $j }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Agenda Terdekat (selain Super Admin — Gaya Kartu Events Figma) --}}
            @if(! empty($ringkasan['agendaTerdekat']) && $ringkasan['agendaTerdekat']->isNotEmpty())
                <div class="fg-card p-5">
                    <div class="flex items-center justify-between mb-3.5">
                        <h2 class="font-bold text-ink-950 text-sm">Agenda Terdekat</h2>
                        <a href="{{ route('agenda.index') }}" class="fg-link">Lihat Semua</a>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach($ringkasan['agendaTerdekat'] as $ag)
                            <a href="{{ route('agenda.index') }}" class="fg-tile p-3.5 hover:bg-line-200/70 transition block">
                                <div class="text-xs font-bold text-ink-950 truncate">{{ $ag->judul }}</div>
                                <div class="text-[11px] text-ink-600 mt-1 truncate">{{ $ag->tempat }}</div>
                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <span class="font-mono text-[10.5px] font-semibold text-hmi-700">{{ $ag->tanggal?->format('d/m/Y') }} {{ $ag->jam_mulai }}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-white text-[10px] font-semibold text-ink-700">{{ $ag->labelJenis() }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- ================= PANEL KANAN (KALENDER & NOTIFIKASI TERBARU ALA FIGMA) ================= --}}
        <aside class="fg-right-panel p-5 space-y-6 min-w-0">
            {{-- Widget Kalender Bulanan --}}
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-sm text-ink-950">Kalender</h2>
                    <span class="text-xs font-semibold text-hmi-700">{{ now()->translatedFormat('F Y') }}</span>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-semibold uppercase text-ink-500 mb-2">
                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                </div>
                <div class="grid grid-cols-7 gap-y-1.5 text-center">
                    @for($i = 0; $i < $hariPertama; $i++)
                        <span></span>
                    @endfor
                    @for($d = 1; $d <= $jumlahHari; $d++)
                        @php
                            $isToday = $d === $hariIni;
                            $hasAgenda = in_array($d, $agendaHariSet, true);
                            $cls = ($isToday && $hasAgenda) ? 'both' : ($isToday ? 'today' : ($hasAgenda ? 'event' : ''));
                            $tipKal = $hasAgenda ? 'Ada agenda terjadwal pada tanggal '.$d : '';
                        @endphp
                        <span class="fg-cal-day {{ $cls }}" title="{{ $tipKal }}">{{ $d }}</span>
                    @endfor
                </div>
                @if($peran !== 'super_admin')
                    <div class="mt-3 pt-2.5 border-t border-line-200 flex items-center justify-between text-[11px] text-ink-500">
                        <span>Hari ini &amp; jadwal bulan ini</span>
                        <a href="{{ route('agenda.index', ['tampilan' => 'kalender']) }}" class="fg-link">Kalender Penuh</a>
                    </div>
                @endif
            </div>

            {{-- Feed Notifikasi Terbaru (Gaya Activity Feed Figma dengan Avatar Berwarna) --}}
            <div class="pt-4 border-t border-line-200">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-sm text-ink-950">Notifikasi Terbaru</h2>
                    <a href="{{ route('notifikasi.index') }}" class="fg-link">Lihat Semua</a>
                </div>
                <div class="space-y-2.5">
                    @forelse($notifikasi as $idx => $n)
                        <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                            @csrf
                            <button type="submit"
                                    class="w-full text-left fg-activity-item flex items-start gap-3 cursor-pointer {{ $n->dibaca_at ? '' : 'unread' }}">
                                <span class="fg-avatar" style="background: {{ $warnaAvatar[$idx % count($warnaAvatar)] }};">
                                    {{ mb_strtoupper(mb_substr($n->pesan, 0, 2)) }}
                                </span>
                                <span class="min-w-0 flex-1 block">
                                    <span class="block text-xs leading-snug {{ $n->dibaca_at ? 'text-ink-800' : 'text-ink-950 font-semibold' }}">{{ $n->pesan }}</span>
                                    <span class="block text-[10.5px] font-mono text-ink-500 mt-1">{{ $n->created_at?->format('d/m H:i') }} WIB</span>
                                </span>
                            </button>
                        </form>
                    @empty
                        <p class="text-xs text-ink-500 py-4 text-center fg-tile">Belum ada notifikasi untuk Anda.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
