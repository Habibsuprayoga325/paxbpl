@extends('layouts.app')

@section('judul', 'Beranda')

@section('konten')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">
                {{ auth()->user()->nama }}
            </h1>
            <p class="text-sm text-ink-600 mt-0.5">
                Ringkasan {{ \App\Models\User::labelPeran($peran) }} &middot; HMI Cabang (P) Kabupaten Bekasi
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($peran === 'admin_pa')
                <a href="{{ route('sertifikat.create') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold transition">Input Sertifikat</a>
                <a href="{{ route('kader.index') }}" class="px-3.5 py-2 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 text-xs sm:text-sm font-semibold transition">Data Kader</a>
            @elseif($peran === 'admin_bpl')
                <a href="{{ route('instruktur.index') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold transition">Kelola Instruktur</a>
            @elseif($peran === 'super_admin')
                <a href="{{ route('akun.index') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold transition">Kelola Akun</a>
                <a href="{{ route('master.index') }}" class="px-3.5 py-2 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 text-xs sm:text-sm font-semibold transition">Master Data</a>
            @elseif($peran === 'kader')
                <a href="{{ route('sertifikat.saya') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold transition">Sertifikat Saya</a>
            @endif
        </div>
    </div>

    {{-- ================= SUPER ADMIN ================= --}}
    @if($peran === 'super_admin')
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Akun Aktif</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['akunAktif'] }}</div>
                <div class="mt-1 text-xs text-ink-500">{{ $ringkasan['akunNonaktif'] }} nonaktif</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Belum Ganti Sandi Awal</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['belumGantiSandi'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Wajib ganti saat login pertama</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Kader + Instruktur Aktif</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['instrukturAktif'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Pemegang peran ganda SC</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Akun Komisariat</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['komTanpaAkun'] === 0 ? 'Lengkap' : $ringkasan['komTanpaAkun'].' Kurang' }}</div>
                <div class="mt-1 text-xs text-ink-500">Seluruh komisariat aktif</div>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 bg-white rounded-lg border border-line-200 p-5">
                <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider mb-3">Sebaran Akun Aktif per Peran</h2>
                <div class="divide-y divide-line-200">
                    @foreach($ringkasan['perRole'] as $row)
                        <div class="flex items-center justify-between py-2.5 text-sm">
                            <span class="text-ink-800">{{ $row['label'] }}</span>
                            <span class="font-mono tabular-nums font-semibold text-hmi-800">{{ $row['jumlah'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-7 bg-white rounded-lg border border-line-200 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider">Aktivitas Terbaru</h2>
                    <a href="{{ route('log.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Lihat semua log &rarr;</a>
                </div>
                <div class="divide-y divide-line-200">
                    @forelse($ringkasan['logTerbaru'] as $log)
                        <div class="py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
                            <div class="min-w-0">
                                <span class="font-semibold text-ink-950">{{ $log->nama }}</span>
                                <span class="font-mono text-xs text-ink-500">({{ $log->username }})</span> &mdash;
                                <span class="text-ink-800">{{ $log->aksi }}</span>
                                @if($log->detail)
                                    <div class="text-xs text-ink-500 truncate mt-0.5">{{ $log->detail }}</div>
                                @endif
                            </div>
                            <span class="text-[11px] font-mono text-ink-500 shrink-0">{{ $log->created_at?->format('H:i') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-ink-500 py-4 text-center">Belum ada catatan aktivitas.</p>
                    @endforelse
                </div>
            </div>
        </div>

    {{-- ================= ADMIN PA ================= --}}
    @elseif($peran === 'admin_pa')
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Total Kader Terdaftar</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['totalKader'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Seluruh komisariat cabang</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Kader Laki-laki</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['kaderL'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Anggota putra</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Kader Perempuan (Kohati)</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['kaderP'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Memenuhi syarat LKK</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Arsip PDF Sertifikat</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['totalSertifikatPdf'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Dokumen terverifikasi</div>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg border border-line-200 p-5">
                <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider mb-4">Sebaran Kader per Komisariat</h2>
                @php($maksKom = max(1, collect($ringkasan['perKomisariat'])->max('jumlah') ?? 1))
                <div class="space-y-3.5">
                    @foreach($ringkasan['perKomisariat'] as $item)
                        <div>
                            <div class="flex justify-between text-xs sm:text-sm mb-1">
                                <span class="font-medium text-ink-800">{{ $item['label'] }}</span>
                                <span class="font-mono tabular-nums font-semibold text-hmi-800">{{ $item['jumlah'] }}</span>
                            </div>
                            <div class="w-full h-2 bg-canvas border border-line-200 rounded-sm overflow-hidden">
                                <div class="h-full bg-hmi-700" style="width: {{ round(($item['jumlah'] / $maksKom) * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-lg border border-line-200 p-5">
                <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider mb-4">Rekap Jenjang Pelatihan</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($ringkasan['perJenjang'] as $j)
                        <div class="rounded-md border border-line-200 bg-canvas p-3.5">
                            <div class="text-xs font-bold text-hmi-800">{{ $j['label'] }}</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $j['jumlah'] }}</div>
                            <div class="text-[11px] text-ink-500">kader</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    {{-- ================= ADMIN BPL ================= --}}
    @elseif($peran === 'admin_bpl')
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Instruktur Aktif</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['instrukturAktif'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Siap memandu pelatihan</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Instruktur Nonaktif</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['instrukturNonaktif'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Dinonaktifkan sementara oleh BPL</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Total Kader Cabang</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['totalKader'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Akses lihat data kader</div>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-line-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider">Korps Instruktur BPL</h2>
                <a href="{{ route('instruktur.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Kelola semua &rarr;</a>
            </div>
            <div class="divide-y divide-line-200">
                @forelse($ringkasan['daftarInstruktur'] as $ins)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-sm text-ink-950">
                                {{ $ins->nama }}
                                @if(! $ins->instruktur_aktif)
                                    <span class="ml-1.5 px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 text-[11px] font-semibold">Nonaktif</span>
                                @endif
                            </div>
                            <div class="text-xs text-ink-500">{{ $ins->komisariat?->namaSingkat() }}</div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse($ins->spesialisasi as $m)
                                <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-medium">{{ $m->nama }}</span>
                            @empty
                                <span class="text-xs text-ink-500">Spesialisasi belum diatur</span>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-ink-500 py-4 text-center">Belum ada kader lulus SC.</p>
                @endforelse
            </div>
        </div>

    {{-- ================= KOMISARIAT ================= --}}
    @elseif($peran === 'komisariat')
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Kader Komisariat</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['totalKader'] }}</div>
                <div class="mt-1 text-xs text-ink-500">{{ auth()->user()->komisariat?->namaSingkat() }}</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Putra / Putri</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['kaderL'] }} / {{ $ringkasan['kaderP'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Laki-laki &middot; Perempuan</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Sudah LK I</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['sudahLk1'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Bersertifikat LK I</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Training Lanjutan</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['lanjutan'] }}</div>
                <div class="mt-1 text-xs text-ink-500">LK II / LK III / LKK / SC / LPP</div>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-line-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider">Sebaran Jenjang Training Kader</h2>
                <a href="{{ route('kader.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Buka Data Kader &rarr;</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
                @foreach($ringkasan['perJenjang'] as $j)
                    <div class="rounded-md border border-line-200 bg-canvas p-3 text-center">
                        <div class="text-xs font-bold text-hmi-800">{{ $j['label'] }}</div>
                        <div class="mt-1 font-mono tabular-nums text-xl font-semibold text-ink-950">{{ $j['jumlah'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>

    {{-- ================= INSTRUKTUR ================= --}}
    @elseif($peran === 'instruktur')
        <div class="bg-white border border-line-200 rounded-lg grid md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-line-200 mb-6">
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Status Instruktur BPL</div>
                <div class="mt-1.5 text-2xl font-bold text-hmi-700">Aktif</div>
                <div class="mt-1 text-xs text-ink-500">{{ $ringkasan['kader']?->komisariat?->namaSingkat() }}</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Spesialisasi Materi</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['kader']?->spesialisasi?->count() ?? 0 }}</div>
                <div class="mt-1 text-xs text-ink-500">Ditetapkan oleh Admin BPL</div>
            </div>
            <div class="p-5">
                <div class="text-xs font-medium text-ink-500">Total Kader Cabang</div>
                <div class="mt-1.5 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['totalKader'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Tersedia di menu Data Kader</div>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-line-200 p-5">
            <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider mb-3">Spesialisasi Materi Anda</h2>
            <div class="flex flex-wrap gap-2">
                @forelse($ringkasan['kader']?->spesialisasi ?? [] as $m)
                    <span class="px-3 py-1 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">
                        {{ $m->nama }}
                    </span>
                @empty
                    <p class="text-sm text-ink-500">Spesialisasi materi belum ditetapkan oleh Admin BPL.</p>
                @endforelse
            </div>
        </div>

    {{-- ================= KADER ================= --}}
    @else
        <div class="bg-white rounded-lg border border-line-200 p-5 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider">Jalur Perkaderan Anda</h2>
                    <p class="text-xs text-ink-600 mt-1">
                        {{ $ringkasan['kader']?->komisariat?->nama ?? '-' }}
                        @if($ringkasan['berikutnya'])
                            &middot; Tahap berikutnya: <strong class="text-hmi-700">{{ $ringkasan['berikutnya'] }}</strong>
                        @endif
                    </p>
                </div>
                <a href="{{ route('profil.show') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Lihat Profil &amp; Biodata &rarr;</a>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach($ringkasan['jalur'] as $j)
                    @php($sudah = in_array($j, $ringkasan['jenjangDimiliki'], true))
                    <div class="px-3 py-1.5 rounded border text-xs font-semibold
                        {{ $sudah ? 'bg-hmi-100 border-hmi-200 text-hmi-900' : 'bg-canvas border-line-200 text-ink-500' }}">
                        {{ $sudah ? 'Lulus:' : 'Belum:' }} {{ $j }}
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Notifikasi Terbaru --}}
    <div class="mt-6 bg-white rounded-lg border border-line-200 p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-ink-950 text-sm uppercase tracking-wider">Notifikasi Terbaru</h2>
            <a href="{{ route('notifikasi.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Lihat semua &rarr;</a>
        </div>
        <div class="divide-y divide-line-200">
            @forelse($notifikasi as $n)
                <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                    @csrf
                    <button type="submit"
                            class="w-full text-left py-2.5 px-3 -mx-3 flex items-start justify-between gap-3 hover:bg-canvas transition cursor-pointer
                            {{ $n->dibaca_at ? '' : 'border-l-2 border-hmi-700 bg-hmi-50/60' }}">
                        <span class="text-xs sm:text-sm {{ $n->dibaca_at ? 'text-ink-600' : 'text-ink-950 font-semibold' }}">{{ $n->pesan }}</span>
                        <span class="text-[11px] font-mono text-ink-500 shrink-0">{{ $n->created_at?->format('d/m H:i') }}</span>
                    </button>
                </form>
            @empty
                <p class="text-sm text-ink-500 py-3">Belum ada notifikasi untuk Anda.</p>
            @endforelse
        </div>
    </div>
@endsection
