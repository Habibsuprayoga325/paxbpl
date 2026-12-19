@extends('layouts.app')

@section('judul', 'Beranda')

@section('konten')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">{{ auth()->user()->nama }}</h1>
            <p class="text-sm text-ink-600 mt-0.5">
                {{ \App\Models\User::labelPeran($peran) }} &middot; {{ now()->translatedFormat('l, d F Y') }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($peran === 'admin_pa')
                <a href="{{ route('tugas.index') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold">Tugas ({{ $ringkasan['tugas']['total'] }})</a>
                <a href="{{ route('kader.index') }}" class="px-3.5 py-2 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 text-xs sm:text-sm font-semibold">Data Kader</a>
            @elseif($peran === 'admin_bpl')
                <a href="{{ route('tugas.index') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold">Tugas ({{ $ringkasan['tugas']['total'] }})</a>
                <a href="{{ route('instruktur.index') }}" class="px-3.5 py-2 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 text-xs sm:text-sm font-semibold">Data Instruktur</a>
            @elseif($peran === 'super_admin')
                <a href="{{ route('akun.index') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold">Kelola Akun</a>
                <a href="{{ route('backup.index') }}" class="px-3.5 py-2 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 text-xs sm:text-sm font-semibold">Backup Data</a>
            @elseif($peran === 'komisariat')
                <a href="{{ route('lk1.index') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold">Pengajuan LK I</a>
            @elseif($peran === 'instruktur')
                <a href="{{ route('absensi.index') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold">Absensi &amp; Nilai</a>
            @elseif($peran === 'kader')
                <a href="{{ route('mandat.index') }}" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold">Ajukan Surat Mandat</a>
            @endif
        </div>
    </div>

    {{-- ================= SUPER ADMIN ================= --}}
    @if($peran === 'super_admin')
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-2 lg:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-4"><div class="text-xs text-ink-500">Akun Aktif</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['akunAktif'] }}</div><div class="text-[11px] text-ink-500 mt-0.5">{{ $ringkasan['akunNonaktif'] }} nonaktif</div></div>
            <div class="p-4"><div class="text-xs text-ink-500">Belum Ganti Sandi</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['belumGantiSandi'] }}</div><div class="text-[11px] text-ink-500 mt-0.5">Sandi sementara</div></div>
            <div class="p-4"><div class="text-xs text-ink-500">Instruktur Aktif</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['instrukturAktif'] }}</div><div class="text-[11px] text-ink-500 mt-0.5">Peran ganda SC</div></div>
            <div class="p-4"><div class="text-xs text-ink-500">Kop Surat (PA &amp; BPL)</div><div class="mt-1 text-base font-bold text-ink-950">{{ $ringkasan['adaKop'] ? 'Tersedia' : 'Default' }}</div><a href="{{ route('workspace.index', ['tampilan' => 'kop_surat']) }}" class="text-[11px] text-hmi-700 hover:underline">Atur di Workspace &rarr;</a></div>
            <div class="p-4"><div class="text-xs text-ink-500">Cadangan Terakhir</div><div class="mt-1 font-mono text-xs font-semibold text-ink-950">{{ $ringkasan['backupTerakhir'] }}</div><a href="{{ route('backup.index') }}" class="text-[11px] text-hmi-700 hover:underline">Backup &rarr;</a></div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 bg-white rounded-lg border border-line-200 p-5">
                <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider mb-3">Akun Aktif per Peran</h2>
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
                    <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider">Aktivitas Terbaru</h2>
                    <a href="{{ route('log.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Lihat semua &rarr;</a>
                </div>
                <div class="divide-y divide-line-200">
                    @forelse($ringkasan['logTerbaru'] as $log)
                        <div class="py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
                            <div class="min-w-0">
                                <span class="font-semibold text-ink-950">{{ $log->nama }}</span>
                                <span class="font-mono text-xs text-ink-500">({{ $log->username }})</span> &mdash;
                                <span class="text-ink-800">{{ $log->aksi }}</span>
                            </div>
                            <span class="text-[11px] font-mono text-ink-500 shrink-0">{{ $log->created_at?->format('H:i') }} WIB</span>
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
                <div class="text-xs text-ink-500">Tugas Menunggu</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['tugas']['total'] }}</div>
                <div class="mt-1.5 space-y-0.5 text-[11px] text-ink-600">
                    @foreach($ringkasan['tugas']['kelompok'] as $k => $v)
                        <div>{{ $k }}: <strong class="font-mono">{{ $v }}</strong></div>
                    @endforeach
                </div>
            </div>
            <div class="p-5">
                <div class="text-xs text-ink-500">Kader Tercatat</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['totalKader'] }}</div>
                <div class="mt-1 text-xs text-ink-500">L: {{ $ringkasan['kaderL'] }} &middot; P: {{ $ringkasan['kaderP'] }}</div>
            </div>
            <div class="p-5">
                <div class="text-xs text-ink-500">Surat Masuk Baru</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['suratMasukBaru'] }}</div>
                <a href="{{ route('surat-masuk.index') }}" class="mt-1 inline-block text-xs text-hmi-700 hover:underline">Buka surat masuk &rarr;</a>
            </div>
            <div class="p-5">
                <div class="text-xs text-ink-500">LK I Selesai</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['lk1Selesai'] }}</div>
                <div class="mt-1 text-xs text-ink-500">Arsip PDF sertifikat: {{ $ringkasan['totalSertifikatPdf'] }}</div>
            </div>
        </div>

        @if($ringkasan['progresLk1']->isNotEmpty())
            <div class="bg-white border border-line-200 rounded-lg p-5 mb-6">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700">Progres Pengajuan LK I Komisariat</h2>
                    <a href="{{ route('tugas.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Tinjau di Tugas &rarr;</a>
                </div>
                <div class="divide-y divide-line-200">
                    @foreach($ringkasan['progresLk1'] as $p)
                        <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                            <span class="font-semibold text-ink-950">{{ $p->komisariat?->nama }}</span>
                            <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-medium w-fit">Tahap {{ $p->nomorTahap() }}: {{ $p->labelStatus() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg border border-line-200 p-5">
                <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider mb-4">Kader per Komisariat</h2>
                @php($maksKom = max(1, collect($ringkasan['perKomisariat'])->max('jumlah') ?? 1))
                <div class="space-y-3">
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
                <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider mb-4">Kader per Jenjang Pelatihan</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($ringkasan['perJenjang'] as $j)
                        <div class="rounded-md border border-line-200 bg-canvas p-3">
                            <div class="text-xs font-bold text-hmi-800">{{ $j['label'] }}</div>
                            <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $j['jumlah'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    {{-- ================= ADMIN BPL ================= --}}
    @elseif($peran === 'admin_bpl')
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-5">
                <div class="text-xs text-ink-500">Tugas Menunggu</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['tugas']['total'] }}</div>
                <div class="mt-1.5 space-y-0.5 text-[11px] text-ink-600">
                    @foreach($ringkasan['tugas']['kelompok'] as $k => $v)
                        <div>{{ $k }}: <strong class="font-mono">{{ $v }}</strong></div>
                    @endforeach
                </div>
            </div>
            <div class="p-5">
                <div class="text-xs text-ink-500">Pelatihan Terjadwal</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['pelatihanTerjadwal'] }}</div>
                <a href="{{ route('agenda.index', ['tampilan' => 'kalender']) }}" class="mt-1 inline-block text-xs text-hmi-700 hover:underline">Buka kalender agenda &rarr;</a>
            </div>
            <div class="p-5">
                <div class="text-xs text-ink-500">Instruktur Aktif</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['instrukturAktif'] }}</div>
                <div class="mt-1 text-xs text-ink-500">{{ $ringkasan['instrukturNonaktif'] }} nonaktif</div>
            </div>
        </div>

        @if($ringkasan['lk1MenujuSk']->isNotEmpty())
            <div class="bg-white border border-line-200 rounded-lg p-5 mb-6">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700 mb-3">Pengajuan LK I Menuju / Dalam Tahap SK</h2>
                <div class="divide-y divide-line-200">
                    @foreach($ringkasan['lk1MenujuSk'] as $p)
                        <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                            <span class="font-semibold text-ink-950">{{ $p->komisariat?->nama }}</span>
                            <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold w-fit">{{ $p->labelStatus() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="bg-white rounded-lg border border-line-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider">Korps Instruktur BPL</h2>
                <a href="{{ route('instruktur.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Kelola semua &rarr;</a>
            </div>
            <div class="divide-y divide-line-200">
                @foreach($ringkasan['daftarInstruktur'] as $ins)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-sm text-ink-950">{{ $ins->nama }}</div>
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
                @endforeach
            </div>
        </div>

    {{-- ================= KOMISARIAT ================= --}}
    @elseif($peran === 'komisariat')
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-5"><div class="text-xs text-ink-500">Kader Komisariat</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['totalKader'] }}</div><div class="mt-1 text-xs text-ink-500">L: {{ $ringkasan['kaderL'] }} &middot; P: {{ $ringkasan['kaderP'] }}</div></div>
            <div class="p-5"><div class="text-xs text-ink-500">Sudah LK I</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['sudahLk1'] }}</div></div>
            <div class="p-5"><div class="text-xs text-ink-500">Training Lanjutan</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['lanjutan'] }}</div></div>
            <div class="p-5"><div class="text-xs text-ink-500">LK I Selesai</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['lk1Selesai'] }}</div></div>
        </div>

        <div class="bg-white border border-line-200 rounded-lg p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-ink-500">Langkah Berikutnya Pengajuan LK I</div>
                <div class="mt-1 font-bold text-ink-950">
                    {{ $ringkasan['lk1Aktif'] ? 'Tahap '.$ringkasan['lk1Aktif']->nomorTahap().' — '.$ringkasan['lk1Aktif']->labelStatus() : 'Belum ada pengajuan LK I aktif saat ini.' }}
                </div>
            </div>
            <a href="{{ route('lk1.index') }}" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold shrink-0">Buka Pengajuan LK I &rarr;</a>
        </div>

        <div class="bg-white rounded-lg border border-line-200 p-5">
            <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider mb-3">Jenjang Training Kader Komisariat</h2>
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
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-5"><div class="text-xs text-ink-500">Absensi / Notulensi Belum Selesai</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['absensiBelumSelesai'] }} / {{ $ringkasan['notulensiBelumSelesai'] }}</div></div>
            <div class="p-5"><div class="text-xs text-ink-500">Jadwal Memandu</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['jadwalMemanduCount'] }}</div><a href="{{ route('jadwal-memandu.index') }}" class="text-xs text-hmi-700 hover:underline">Lihat jadwal &rarr;</a></div>
            <div class="p-5"><div class="text-xs text-ink-500">Riwayat Pengelolaan Terverifikasi</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['riwayatTerverifikasi'] }}</div></div>
        </div>

        @if($ringkasan['kartuMot']->isNotEmpty())
            <div class="bg-gold-50 border border-gold-200 rounded-lg p-5 mb-6 space-y-2">
                <div class="text-xs font-bold uppercase tracking-wider text-gold-700">Penugasan MoT LK I Aktif</div>
                @foreach($ringkasan['kartuMot'] as $p)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-gold-200 first:border-t-0">
                        <div class="text-sm font-bold text-ink-950">LK I {{ $p->komisariat?->nama }} ({{ $p->tanggal_mulai?->format('d/m/Y') }})</div>
                        <a href="{{ route('peserta-lk1.index', ['pengajuan_id' => $p->id]) }}" class="px-3.5 py-1.5 rounded-md bg-hmi-700 text-white text-xs font-semibold w-fit">Buka Peserta &amp; Penilaian LK I &rarr;</a>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="bg-white rounded-lg border border-line-200 p-5">
            <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider mb-3">Spesialisasi Materi Anda</h2>
            <div class="flex flex-wrap gap-2">
                @forelse($ringkasan['kader']?->spesialisasi ?? [] as $m)
                    <span class="px-2.5 py-1 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">{{ $m->nama }}</span>
                @empty
                    <p class="text-sm text-ink-500">Spesialisasi materi belum ditetapkan oleh Admin BPL.</p>
                @endforelse
            </div>
        </div>

    {{-- ================= KADER ================= --}}
    @else
        @if(! empty($ringkasan['kartuMot']) && $ringkasan['kartuMot']->isNotEmpty())
            <div class="bg-gold-50 border border-gold-200 rounded-lg p-5 mb-6 space-y-2.5">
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
                            <button type="submit" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                Masuk Mode Instruktur &amp; Buka Penilaian &rarr;
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-5"><div class="text-xs text-ink-500">Jumlah Sertifikat</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['sertifikat']->count() }}</div><a href="{{ route('sertifikat.saya') }}" class="text-xs text-hmi-700 hover:underline">Lihat sertifikat &rarr;</a></div>
            <div class="p-5"><div class="text-xs text-ink-500">Follow Up / Upgrading (6 Bulan)</div><div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['followUp6Bulan'] }}</div><a href="{{ route('follow-up.index') }}" class="text-xs text-hmi-700 hover:underline">Lihat grafik &rarr;</a></div>
            <div class="p-5"><div class="text-xs text-ink-500">Status Surat Mandat Terakhir</div><div class="mt-1 text-base font-bold text-ink-950">{{ $ringkasan['mandatTerakhir'] ? $ringkasan['mandatTerakhir']->jenjang.' — '.ucfirst($ringkasan['mandatTerakhir']->status) : 'Belum ada' }}</div></div>
        </div>

        <div class="bg-white rounded-lg border border-line-200 p-5 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider">Jalur Perkaderan Saya</h2>
                    <p class="text-xs text-ink-600 mt-1">
                        {{ $ringkasan['kader']?->komisariat?->nama ?? '-' }}
                        @if($ringkasan['berikutnya']) &middot; Jenjang berikutnya: <strong class="text-hmi-700">{{ $ringkasan['berikutnya'] }}</strong> @endif
                    </p>
                </div>
                <a href="{{ route('profil.show') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Profil &amp; Biodata &rarr;</a>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($ringkasan['jalur'] as $j)
                    @php($sudah = in_array($j, $ringkasan['jenjangDimiliki'], true))
                    <div class="px-3 py-1.5 rounded border text-xs font-semibold {{ $sudah ? 'bg-hmi-100 border-hmi-200 text-hmi-900' : 'bg-canvas border-line-200 text-ink-500' }}">
                        {{ $sudah ? 'Lulus:' : 'Belum:' }} {{ $j }}
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Agenda Terdekat (selain Super Admin) --}}
    @if(! empty($ringkasan['agendaTerdekat']) && $ringkasan['agendaTerdekat']->isNotEmpty())
        <div class="mt-6 bg-white rounded-lg border border-line-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider">Agenda Terdekat</h2>
                <a href="{{ route('agenda.index') }}" class="text-xs font-semibold text-hmi-700 hover:underline">Buka Agenda &rarr;</a>
            </div>
            <div class="divide-y divide-line-200">
                @foreach($ringkasan['agendaTerdekat'] as $ag)
                    <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs sm:text-sm">
                        <div>
                            <span class="font-semibold text-ink-950">{{ $ag->judul }}</span>
                            <span class="text-ink-500"> &middot; {{ $ag->tempat }}</span>
                        </div>
                        <span class="font-mono text-xs text-ink-600 shrink-0">{{ $ag->tanggal?->format('d/m/Y') }} {{ $ag->jam_mulai }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Notifikasi Terbaru --}}
    <div class="mt-6 bg-white rounded-lg border border-line-200 p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-ink-950 text-xs uppercase tracking-wider">Notifikasi Terbaru</h2>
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
                        <span class="text-[11px] font-mono text-ink-500 shrink-0">{{ $n->created_at?->format('d/m H:i') }} WIB</span>
                    </button>
                </form>
            @empty
                <p class="text-sm text-ink-500 py-3">Belum ada notifikasi untuk Anda.</p>
            @endforelse
        </div>
    </div>
@endsection
