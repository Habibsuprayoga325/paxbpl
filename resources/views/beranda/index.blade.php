@extends('layouts.app')

@section('judul', 'Beranda')

@section('konten')
    @php
        $awalBulan = now()->startOfMonth();
        $jumlahHari = (int) now()->daysInMonth;
        $hariPertama = (int) $awalBulan->dayOfWeek; // 0 = Min .. 6 = Sab
        $hariIni = (int) now()->format('j');
        $agendaHariSet = $tanggalAgendaBulan ?? [];
        $totalTahapLk1 = 8; // nilai tertinggi PengajuanLk1::nomorTahap()

        // Ilustrasi 3D sambutan tiap peran: [berkas di public/images/3d, tokoh (terpotong di bawah) atau benda (utuh)]
        $gambarSambutan = [
            'super_admin' => ['perisai', 'benda'],
            'admin_pa' => ['kalender', 'tokoh'],
            'admin_bpl' => ['pemuda', 'tokoh'],
            'komisariat' => ['megafon', 'benda'],
            'instruktur' => ['toga', 'benda'],
        ][$peran] ?? ['wisudawati', 'tokoh'];

        // Satu kalimat keadaan terkini di sambutan, sesuai peran
        $kabar = match ($peran) {
            'admin_pa', 'admin_bpl' => $ringkasan['tugas']['total'] > 0
                ? 'Ada '.$ringkasan['tugas']['total'].' tugas yang menunggu keputusan Anda.'
                : 'Tidak ada tugas yang menunggu keputusan Anda.',
            'super_admin' => $ringkasan['belumGantiSandi'] > 0
                ? $ringkasan['belumGantiSandi'].' akun masih memakai kata sandi sementara.'
                : 'Semua akun aktif sudah mengganti kata sandi sementara.',
            'komisariat' => $ringkasan['lk1Aktif']
                ? 'Pengajuan LK I Anda berada di tahap '.$ringkasan['lk1Aktif']->nomorTahap().' dari '.$totalTahapLk1.'.'
                : 'Belum ada pengajuan LK I yang berjalan.',
            'instruktur' => ($ringkasan['absensiBelumSelesai'] + $ringkasan['notulensiBelumSelesai']) > 0
                ? $ringkasan['absensiBelumSelesai'].' absensi dan '.$ringkasan['notulensiBelumSelesai'].' notulensi belum selesai.'
                : 'Semua absensi dan notulensi Anda sudah selesai.',
            default => $ringkasan['berikutnya']
                ? 'Jenjang perkaderan Anda berikutnya: '.$ringkasan['berikutnya'].'.'
                : 'Anda sudah menyelesaikan seluruh jenjang di jalur perkaderan.',
        };
    @endphp

    <div class="fg-dash-layout">
        <div class="space-y-5 min-w-0">
            {{-- ================= SAMBUTAN ================= --}}
            <section class="fg-hero p-5 sm:p-7 flex items-center justify-between gap-6">
                <div class="min-w-0">
                    <p class="text-sm text-ink-800">{{ \App\Models\User::labelPeran($peran) }} &middot; {{ now()->translatedFormat('l, d F Y') }}</p>
                    <h1 class="mt-1.5 text-2xl sm:text-3xl font-semibold tracking-tight text-ink-950 text-balance">Halo, {{ auth()->user()->nama }}</h1>
                    <p class="mt-2 text-base text-ink-900 text-pretty">{{ $kabar }}</p>
                    <div class="mt-5 flex flex-wrap gap-2 max-sm:pr-28">
                        @if($peran === 'admin_pa')
                            <x-ui.tombol :href="route('tugas.index')">Buka tugas</x-ui.tombol>
                            <x-ui.tombol :href="route('kader.index')" varian="sekunder">Data kader</x-ui.tombol>
                        @elseif($peran === 'admin_bpl')
                            <x-ui.tombol :href="route('tugas.index')">Buka tugas</x-ui.tombol>
                            <x-ui.tombol :href="route('instruktur.index')" varian="sekunder">Data instruktur</x-ui.tombol>
                        @elseif($peran === 'super_admin')
                            <x-ui.tombol :href="route('akun.index')">Kelola akun</x-ui.tombol>
                            <x-ui.tombol :href="route('workspace.index')" varian="sekunder">Buka Workspace</x-ui.tombol>
                        @elseif($peran === 'komisariat')
                            <x-ui.tombol :href="route('lk1.index')">Buka pengajuan LK I</x-ui.tombol>
                            <x-ui.tombol :href="route('kader.index')" varian="sekunder">Data kader</x-ui.tombol>
                        @elseif($peran === 'instruktur')
                            <x-ui.tombol :href="route('absensi.index')">Absensi &amp; nilai</x-ui.tombol>
                            <x-ui.tombol :href="route('jadwal-memandu.index')" varian="sekunder">Jadwal memandu</x-ui.tombol>
                        @else
                            <x-ui.tombol :href="route('mandat.index')">Ajukan surat mandat</x-ui.tombol>
                            <x-ui.tombol :href="route('sertifikat.saya')" varian="sekunder">Sertifikat saya</x-ui.tombol>
                        @endif
                    </div>
                </div>
                <div class="fg-hero-gambar {{ $gambarSambutan[1] }}" aria-hidden="true">
                    <img src="{{ asset('images/3d/awan.webp') }}" alt="" class="awan" width="320" height="165">
                    <img src="{{ asset('images/3d/'.$gambarSambutan[0].'.webp') }}" alt="" class="utama">
                </div>
            </section>

            {{-- ================= SUPER ADMIN ================= --}}
            @if($peran === 'super_admin')
                <div class="fg-kpi-4">
                    <x-ui.statistik label="Akun aktif" :nilai="$ringkasan['akunAktif']" ikon="orang" warna="navy">{{ $ringkasan['akunNonaktif'] }} nonaktif</x-ui.statistik>
                    <x-ui.statistik label="Belum ganti sandi" :nilai="$ringkasan['belumGantiSandi']" ikon="kunci" warna="peach">Masih memakai sandi sementara</x-ui.statistik>
                    <x-ui.statistik label="Instruktur aktif" :nilai="$ringkasan['instrukturAktif']" ikon="toga" warna="plum">Kader lulus SC</x-ui.statistik>
                    <x-ui.statistik label="Komisariat tanpa akun" :nilai="$ringkasan['komTanpaAkun']" ikon="peringatan" />
                </div>

                <x-ui.kartu judul="Kesiapan sistem">
                    <div class="fg-list">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-ink-800">Kop surat</span>
                            <x-ui.status :nada="$ringkasan['adaKop'] ? 'berhasil' : 'menunggu'">{{ $ringkasan['adaKop'] ? 'Tersedia' : 'Masih bawaan' }}</x-ui.status>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-ink-800">
                                Input &amp; impor kader Komisariat:
                                <x-ui.status :nada="$ringkasan['komisariatBolehKelolaKader'] ? 'berhasil' : 'netral'" class="ml-1">{{ $ringkasan['komisariatBolehKelolaKader'] ? 'Aktif' : 'Dikunci' }}</x-ui.status>
                            </span>
                            <a href="{{ route('master.index', ['tab' => 'komisariat']) }}" class="fg-link shrink-0">Atur kunci</a>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-ink-800">Backup terakhir: <strong class="font-medium text-ink-950">{{ $ringkasan['backupTerakhir'] }}</strong></span>
                            <a href="{{ route('backup.index') }}" class="fg-link shrink-0">Buka backup</a>
                        </div>
                    </div>
                </x-ui.kartu>

                <div class="fg-split-5-7">
                    <x-ui.kartu judul="Akun aktif per peran" :tautan="route('akun.index')" teksTautan="Kelola">
                        <div class="fg-list">
                            @foreach($ringkasan['perRole'] as $row)
                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <span class="text-ink-800 truncate">{{ $row['label'] }}</span>
                                    <span class="font-semibold tabular-nums">{{ $row['jumlah'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </x-ui.kartu>

                    <x-ui.kartu judul="Log aktivitas" :tautan="route('log.index')">
                        <div class="fg-list">
                            @forelse($ringkasan['logTerbaru'] as $log)
                                <div class="flex items-start justify-between gap-3 text-sm">
                                    <div class="min-w-0">
                                        <div class="text-ink-950 break-words">{{ $log->aksi }}</div>
                                        <div class="text-[13px] text-ink-500 truncate">{{ $log->nama }} ({{ $log->username }})</div>
                                    </div>
                                    <time class="text-[13px] text-ink-500 shrink-0">{{ $log->created_at?->format('d/m H:i') }}</time>
                                </div>
                            @empty
                                <x-ui.kosong>Belum ada catatan aktivitas.</x-ui.kosong>
                            @endforelse
                        </div>
                    </x-ui.kartu>
                </div>

            {{-- ================= ADMIN PA ================= --}}
            @elseif($peran === 'admin_pa')
                <div class="fg-kpi-4">
                    <x-ui.statistik label="Tugas menunggu" :nilai="$ringkasan['tugas']['total']" ikon="centang-bulat" warna="peach" :href="route('tugas.index')" teksTautan="Buka tugas" />
                    <x-ui.statistik label="Kader tercatat" :nilai="$ringkasan['totalKader']" ikon="orang" warna="navy">{{ $ringkasan['kaderL'] }} laki-laki, {{ $ringkasan['kaderP'] }} perempuan</x-ui.statistik>
                    <x-ui.statistik label="Pengajuan LK I aktif" :nilai="$ringkasan['lk1AktifCount']" ikon="dokumen" warna="plum" :href="route('tugas.index')" teksTautan="Pantau progres" />
                    <x-ui.statistik label="LK I selesai" :nilai="$ringkasan['lk1Selesai']" ikon="toga">{{ $ringkasan['totalSertifikatPdf'] }} sertifikat PDF</x-ui.statistik>
                </div>

                <x-ui.kartu judul="Menunggu keputusan Anda" :tautan="route('tugas.index')" teksTautan="Buka tugas">
                    <div class="fg-list">
                        @foreach($ringkasan['tugas']['kelompok'] as $k => $v)
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="text-ink-800">{{ $k }}</span>
                                <x-ui.status :nada="$v > 0 ? 'menunggu' : 'netral'">{{ $v > 0 ? $v.' menunggu' : 'Tidak ada' }}</x-ui.status>
                            </div>
                        @endforeach
                    </div>
                </x-ui.kartu>

                <x-ui.kartu judul="Progres pengajuan LK I" keterangan="Tahap tiap komisariat, dari ajuan sampai laporan." :tautan="route('tugas.index')">
                    <div class="fg-list">
                        @forelse($ringkasan['progresLk1'] as $p)
                            @include('beranda._progres-lk1', ['p' => $p, 'total' => $totalTahapLk1])
                        @empty
                            <x-ui.kosong gambar="map">Belum ada pengajuan LK I yang berjalan.</x-ui.kosong>
                        @endforelse
                    </div>
                </x-ui.kartu>

                <div class="fg-split-2">
                    <x-ui.kartu judul="Kader per komisariat">
                        @include('beranda._batang', ['data' => $ringkasan['perKomisariat']])
                    </x-ui.kartu>
                    <x-ui.kartu judul="Kader per jenjang pelatihan">
                        @include('beranda._batang', ['data' => $ringkasan['perJenjang']])
                    </x-ui.kartu>
                </div>

            {{-- ================= ADMIN BPL ================= --}}
            @elseif($peran === 'admin_bpl')
                <div class="fg-kpi-4">
                    <x-ui.statistik label="Tugas menunggu" :nilai="$ringkasan['tugas']['total']" ikon="centang-bulat" warna="peach" :href="route('tugas.index')" teksTautan="Buka tugas" />
                    <x-ui.statistik label="Surat masuk baru" :nilai="$ringkasan['suratMasukBaru']" ikon="surat" warna="plum" :href="route('surat-masuk.index')" teksTautan="Buka surat" />
                    <x-ui.statistik label="Pelatihan terjadwal" :nilai="$ringkasan['pelatihanTerjadwal']" ikon="kalender" warna="navy" :href="route('agenda.index', ['tampilan' => 'kalender'])" teksTautan="Buka kalender" />
                    <x-ui.statistik label="Instruktur aktif" :nilai="$ringkasan['instrukturAktif']" ikon="toga">{{ $ringkasan['instrukturNonaktif'] }} nonaktif</x-ui.statistik>
                </div>

                <x-ui.kartu judul="Menunggu keputusan Anda" :tautan="route('tugas.index')" teksTautan="Buka tugas">
                    <div class="fg-list">
                        @foreach($ringkasan['tugas']['kelompok'] as $k => $v)
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="text-ink-800">{{ $k }}</span>
                                <x-ui.status :nada="$v > 0 ? 'menunggu' : 'netral'">{{ $v > 0 ? $v.' menunggu' : 'Tidak ada' }}</x-ui.status>
                            </div>
                        @endforeach
                    </div>
                </x-ui.kartu>

                @if($ringkasan['lk1MenujuSk']->isNotEmpty())
                    <x-ui.kartu judul="LK I menuju atau dalam tahap SK">
                        <div class="fg-list">
                            @foreach($ringkasan['lk1MenujuSk'] as $p)
                                @include('beranda._progres-lk1', ['p' => $p, 'total' => $totalTahapLk1])
                            @endforeach
                        </div>
                    </x-ui.kartu>
                @endif

                <x-ui.kartu judul="Korps instruktur" :tautan="route('instruktur.index')" teksTautan="Kelola semua">
                    @if($ringkasan['daftarInstruktur']->isEmpty())
                        <x-ui.kosong gambar="toga">Belum ada instruktur. Kader yang lulus SC tercatat di sini.</x-ui.kosong>
                    @else
                        <x-ui.tabel :kolom="['Instruktur', 'Spesialisasi', 'Status']" keterangan="Daftar instruktur BPL">
                            @foreach($ringkasan['daftarInstruktur'] as $ins)
                                <tr>
                                    <td>
                                        <span class="flex items-center gap-3 min-w-0">
                                            <span class="fg-avatar" aria-hidden="true">{{ collect(explode(' ', $ins->nama))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('') }}</span>
                                            <span class="min-w-0">
                                                <span class="block font-semibold text-ink-950">{{ $ins->nama }}</span>
                                                <span class="block text-[13px] font-normal text-ink-500">{{ $ins->komisariat?->namaSingkat() }}</span>
                                            </span>
                                        </span>
                                    </td>
                                    <td data-label="Spesialisasi">{{ $ins->spesialisasi->pluck('nama')->implode(', ') ?: 'Belum diatur' }}</td>
                                    <td data-label="Status"><x-ui.status :nada="$ins->instruktur_aktif ? 'berhasil' : 'netral'">{{ $ins->instruktur_aktif ? 'Aktif' : 'Nonaktif' }}</x-ui.status></td>
                                </tr>
                            @endforeach
                        </x-ui.tabel>
                    @endif
                </x-ui.kartu>

            {{-- ================= KOMISARIAT ================= --}}
            @elseif($peran === 'komisariat')
                <x-ui.kartu judul="Pengajuan LK I" :tautan="route('lk1.index')" teksTautan="Buka pengajuan">
                    @if($ringkasan['lk1Aktif'])
                        @include('beranda._progres-lk1', ['p' => $ringkasan['lk1Aktif'], 'total' => $totalTahapLk1])
                    @else
                        <x-ui.kosong gambar="map" judul="Belum ada pengajuan yang berjalan">
                            Mulai dari ajuan, lalu Rakor I, Rakor II, SK, pelaksanaan, dan laporan.
                            <x-slot:aksi><x-ui.tombol :href="route('lk1.index')" kecil>Ajukan LK I</x-ui.tombol></x-slot:aksi>
                        </x-ui.kosong>
                    @endif
                </x-ui.kartu>

                <div class="fg-kpi-4">
                    <x-ui.statistik label="Kader komisariat" :nilai="$ringkasan['totalKader']" ikon="orang" warna="navy">{{ $ringkasan['kaderL'] }} laki-laki, {{ $ringkasan['kaderP'] }} perempuan</x-ui.statistik>
                    <x-ui.statistik label="Sudah LK I" :nilai="$ringkasan['sudahLk1']" ikon="centang-bulat" warna="peach">dari {{ $ringkasan['totalKader'] }} kader</x-ui.statistik>
                    <x-ui.statistik label="Training lanjutan" :nilai="$ringkasan['lanjutan']" ikon="toga" warna="plum" />
                    <x-ui.statistik label="LK I selesai" :nilai="$ringkasan['lk1Selesai']" ikon="dokumen" />
                </div>

                <x-ui.kartu judul="Jenjang training kader komisariat">
                    @include('beranda._batang', ['data' => $ringkasan['perJenjang']])
                </x-ui.kartu>

            {{-- ================= INSTRUKTUR ================= --}}
            @elseif($peran === 'instruktur')
                @if($ringkasan['kartuMot']->isNotEmpty())
                    <x-ui.kartu judul="Penugasan MoT LK I Aktif" keterangan="Isi kehadiran dan penilaian peserta dari sini.">
                        <div class="fg-list">
                            @foreach($ringkasan['kartuMot'] as $p)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-ink-950">LK I {{ $p->komisariat?->nama }}</div>
                                        <div class="text-[13px] text-ink-500">Mulai {{ $p->tanggal_mulai?->translatedFormat('d F Y') ?? 'menyusul' }}</div>
                                    </div>
                                    <x-ui.tombol :href="route('peserta-lk1.index', ['pengajuan_id' => $p->id])" kecil class="shrink-0">Buka peserta &amp; penilaian</x-ui.tombol>
                                </div>
                            @endforeach
                        </div>
                    </x-ui.kartu>
                @endif

                <div class="fg-kpi-4">
                    <x-ui.statistik label="Absensi belum selesai" :nilai="$ringkasan['absensiBelumSelesai']" ikon="centang-bulat" warna="peach" :href="route('absensi.index')" teksTautan="Isi absensi" />
                    <x-ui.statistik label="Notulensi belum selesai" :nilai="$ringkasan['notulensiBelumSelesai']" ikon="tulis" warna="peach" />
                    <x-ui.statistik label="Jadwal memandu" :nilai="$ringkasan['jadwalMemanduCount']" ikon="kalender" warna="navy" :href="route('jadwal-memandu.index')" teksTautan="Lihat jadwal" />
                    <x-ui.statistik label="Riwayat terverifikasi" :nilai="$ringkasan['riwayatTerverifikasi']" ikon="arsip" warna="plum" :href="route('riwayat-pengelolaan.index')" teksTautan="Lihat riwayat" />
                </div>

                <x-ui.kartu judul="Spesialisasi materi Anda">
                    <div class="flex flex-wrap gap-2">
                        @forelse($ringkasan['kader']?->spesialisasi ?? [] as $m)
                            <x-ui.status nada="khusus">{{ $m->nama }}</x-ui.status>
                        @empty
                            <p class="text-sm text-ink-600">Spesialisasi materi belum ditetapkan oleh Admin BPL.</p>
                        @endforelse
                    </div>
                </x-ui.kartu>

            {{-- ================= KADER ================= --}}
            @else
                @if(! empty($ringkasan['kartuMot']) && $ringkasan['kartuMot']->isNotEmpty())
                    <x-ui.kartu judul="Penugasan MoT LK I Aktif" keterangan="Anda sedang di mode Kader. Masuk ke mode Instruktur untuk mengelola penilaian peserta dan SK Kelulusan.">
                        <div class="fg-list">
                            @foreach($ringkasan['kartuMot'] as $p)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-ink-950">LK I {{ $p->komisariat?->nama }} ({{ $p->tanggal_mulai?->format('d/m/Y') ?? 'Jadwal menyusul' }})</div>
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            <x-ui.status>{{ $p->penilaian->count() }} peserta terverifikasi</x-ui.status>
                                            <x-ui.status :nada="$p->penilaian_dikunci_at ? 'berhasil' : 'menunggu'">Penilaian {{ $p->penilaian_dikunci_at ? 'sudah dikunci' : 'belum dikunci' }}</x-ui.status>
                                            <x-ui.status :nada="$p->sk_kelulusan_berkas_id ? 'berhasil' : 'menunggu'">SK Kelulusan {{ $p->sk_kelulusan_berkas_id ? 'sudah diunggah' : 'belum diunggah' }}</x-ui.status>
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('peran.beralih') }}" class="shrink-0">
                                        @csrf
                                        <input type="hidden" name="ke" value="instruktur">
                                        <input type="hidden" name="tujuan" value="{{ route('peserta-lk1.index', ['pengajuan_id' => $p->id], false) }}">
                                        <x-ui.tombol type="submit" kecil>Masuk Mode Instruktur &amp; buka penilaian</x-ui.tombol>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </x-ui.kartu>
                @endif

                <x-ui.kartu judul="Jalur perkaderan saya" :keterangan="$ringkasan['kader']?->komisariat?->nama" :tautan="route('profil.show')" teksTautan="Profil & biodata">
                    <ol class="fg-path pt-1">
                        @foreach($ringkasan['jalur'] as $j)
                            @php
                                $lulus = in_array($j, $ringkasan['jenjangDimiliki'], true);
                                $berikut = ! $lulus && $j === $ringkasan['berikutnya'];
                            @endphp
                            <li class="{{ $lulus ? 'lulus' : ($berikut ? 'berikut' : '') }}">
                                <span class="titik">@if($lulus)<x-ui.ikon nama="centang" class="w-4 h-4" :tebal="2.6" />@else<span class="text-[13px] font-semibold" aria-hidden="true">{{ $loop->iteration }}</span>@endif</span>
                                <span class="font-semibold">{{ $j }}</span>
                                <span class="text-xs {{ $lulus || $berikut ? 'text-ink-700' : 'text-ink-500' }}">{{ $lulus ? 'Lulus' : ($berikut ? 'Berikutnya' : 'Belum') }}</span>
                            </li>
                        @endforeach
                    </ol>
                </x-ui.kartu>

                <div class="fg-kpi-3">
                    <x-ui.statistik label="Status surat mandat terakhir" :nilai="$ringkasan['mandatTerakhir'] ? ucfirst($ringkasan['mandatTerakhir']->status) : 'Belum ada'" ikon="dokumen" warna="peach" :href="route('mandat.index')" teksTautan="Buka surat mandat">{{ $ringkasan['mandatTerakhir']?->jenjang }}</x-ui.statistik>
                    <x-ui.statistik label="Sertifikat" :nilai="$ringkasan['sertifikat']->count()" ikon="toga" warna="navy" :href="route('sertifikat.saya')" teksTautan="Lihat sertifikat" />
                    <x-ui.statistik label="Follow up & upgrading" :nilai="$ringkasan['followUp6Bulan']" ikon="grafik" warna="plum" :href="route('follow-up.index')" teksTautan="Lihat grafik">6 bulan terakhir</x-ui.statistik>
                </div>
            @endif

            {{-- ================= AGENDA TERDEKAT (selain Super Admin) ================= --}}
            @if(isset($ringkasan['agendaTerdekat']))
                <x-ui.kartu judul="Agenda terdekat" :tautan="route('agenda.index')">
                    @if($ringkasan['agendaTerdekat']->isEmpty())
                        <x-ui.kosong gambar="kalender">Belum ada agenda terdekat.</x-ui.kosong>
                    @else
                        <div class="grid sm:grid-cols-2 gap-3">
                            @foreach($ringkasan['agendaTerdekat'] as $ag)
                                @php
                                    $katAg = $ag->kategoriKalender();
                                    $nadaAg = ['terlaksana' => 'berhasil', 'proses' => 'kuning', 'batal' => 'bahaya', 'terjadwal' => 'netral'][$katAg['kode']] ?? 'netral';
                                @endphp
                                <a href="{{ route('agenda.index', ['tampilan' => $katAg['kode'] === 'terlaksana' ? 'kalender' : 'daftar']) }}" class="fg-tile p-3 flex items-center gap-3.5 min-w-0 hover:bg-hmi-50/60 transition-colors">
                                    <span class="w-13 py-1.5 rounded-xl bg-white text-center shrink-0">
                                        <span class="block text-lg font-semibold leading-tight tabular-nums">{{ $ag->tanggal?->format('d') }}</span>
                                        <span class="block text-xs text-ink-600">{{ $ag->tanggal?->translatedFormat('M') }}</span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="line-clamp-2 text-sm font-semibold leading-snug text-ink-950">{{ $ag->judul }}</span>
                                        <span class="block text-[13px] text-ink-600 truncate">{{ collect([$ag->jam_mulai ? substr((string) $ag->jam_mulai, 0, 5).' WIB' : null, $ag->tempat])->filter()->implode(' · ') }}</span>
                                        @if($ag->namaPenyelenggara() !== '-')
                                            <span class="block text-xs font-medium text-ink-700 truncate">Penyelenggara: {{ $ag->namaPenyelenggara() }}</span>
                                        @endif
                                        <span class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="text-xs font-medium text-hmi-700">{{ $ag->labelJenis() }}</span>
                                            <x-ui.status :nada="$nadaAg" class="text-[11px]! py-0.5! px-2!">{{ $katAg['label'] }}</x-ui.status>
                                        </span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </x-ui.kartu>
            @endif
        </div>

        {{-- ================= PANEL KANAN: KALENDER & NOTIFIKASI ================= --}}
        <aside class="fg-right-panel p-4 sm:p-5 min-w-0 grid gap-6 md:max-[1179px]:grid-cols-2" aria-label="Kalender dan notifikasi">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="fg-card-title">{{ now()->translatedFormat('F Y') }}</h2>
                    @if($peran !== 'super_admin')
                        <a href="{{ route('agenda.index', ['tampilan' => 'kalender']) }}" class="fg-link">Kalender penuh</a>
                    @endif
                </div>
                <div class="grid grid-cols-7 text-center text-xs font-medium text-ink-500 mb-2" aria-hidden="true">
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
                        @endphp
                        @if($hasAgenda && $peran !== 'super_admin')
                            <a href="{{ route('agenda.index', ['tampilan' => 'kalender', 'bulan' => now()->format('Y-m')]) }}" class="fg-cal-day {{ $cls }}" @if($isToday) aria-current="date" @endif title="Lihat agenda di kalender">{{ $d }}<span class="sr-only">, ada agenda</span></a>
                        @else
                            <span class="fg-cal-day {{ $cls }}" @if($isToday) aria-current="date" @endif @if($hasAgenda) title="Ada agenda" @endif>{{ $d }}@if($hasAgenda)<span class="sr-only">, ada agenda</span>@endif</span>
                        @endif
                    @endfor
                </div>
                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-hmi-700"></span>Hari ini</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-hmi-200"></span>Ada agenda</span>
                </div>
            </div>

            <div class="min-w-0">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="fg-card-title">Notifikasi terbaru</h2>
                    <a href="{{ route('notifikasi.index') }}" class="fg-link">Lihat semua</a>
                </div>
                <div class="space-y-2">
                    @forelse($notifikasi as $n)
                        <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                            @csrf
                            <button type="submit" class="w-full text-left fg-activity-item cursor-pointer {{ $n->dibaca_at ? '' : 'unread' }}">
                                <span class="line-clamp-3 text-sm leading-snug {{ $n->dibaca_at ? 'text-ink-700' : 'text-ink-950 font-medium' }}">{{ $n->pesan }}</span>
                                <span class="block text-xs text-ink-600 mt-1.5">{{ $n->created_at?->format('d/m H:i') }} WIB{{ $n->dibaca_at ? '' : ' · Belum dibaca' }}</span>
                            </button>
                        </form>
                    @empty
                        <x-ui.kosong gambar="lonceng">Belum ada notifikasi untuk Anda.</x-ui.kosong>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
