@extends('layouts.publik')

@section('judul', 'Dashboard PA × BPL — HMI Cabang (P) Kabupaten Bekasi')

@section('konten')
@php
    $formDaftarGagal = old('_form') === 'daftar_lk1' && ($errors->any() || session('galat_publik'));
    $formSuratGagal = old('_form') === 'surat_permohonan' && $errors->any();
    $lk1Terdekat = $agendaLk1Terbuka->first();

    // Nomor WA dari pengaturan bisa ditulis 08xx, 62xx, atau +62 xx
    $waTampil = trim((string) ($kontakPublik['wa'] ?? ''));
    $waAngka = preg_replace('/^0/', '62', preg_replace('/\D/', '', $waTampil));
    $waTautan = strlen($waAngka) >= 10 ? 'https://wa.me/'.$waAngka : null;
    $email = trim((string) ($kontakPublik['email'] ?? '')) ?: 'sekretariat@hmi-kabbekasi.or.id';
    $instagram = trim((string) ($kontakPublik['instagram'] ?? '')) ?: '@hmikabbekasi';

    // Tanggal rentang ringkas: "24–26 Januari 2027" atau "30 Januari – 1 Februari 2027"
    $rentang = function ($mulai, $selesai) {
        if (! $mulai) return '-';
        if (! $selesai || $mulai->isSameDay($selesai)) return $mulai->translatedFormat('j F Y');
        return $mulai->isSameMonth($selesai)
            ? $mulai->format('j').'–'.$selesai->translatedFormat('j F Y')
            : $mulai->translatedFormat('j F').' – '.$selesai->translatedFormat('j F Y');
    };

    // Teks profil bawaan sistem memuat rincian kerja internal, jadi di halaman publik diganti versi umum.
    // Teks yang ditulis sendiri lewat menu Profil Bidang tetap tampil apa adanya.
    $teksProfil = function ($profil) {
        $isi = trim((string) $profil?->profil);
        if (str_contains($isi, 'mengelola database kader, pengajuan dan pelaporan')) {
            return 'Membina anggota HMI sejak pertama bergabung hingga jenjang kaderisasi berikutnya.';
        }
        if (str_contains($isi, 'mengelola korps instruktur, spesialisasi materi')) {
            return 'Menyiapkan instruktur dan menjaga mutu latihan kader.';
        }
        return $isi;
    };

    $materiLk1 = [
        ['Nilai-Nilai Dasar Perjuangan (NDP)', 'Nilai keislaman yang menjadi pegangan setiap kader.'],
        ['Sejarah perjuangan', 'Sejarah peradaban Islam dan perjalanan HMI.'],
        ['Konstitusi HMI', 'Aturan dasar organisasi, hak, dan kewajiban anggota.'],
        ['Mission HMI', 'Tujuan HMI dan peran kadernya di masyarakat.'],
        ['Kepemimpinan dan Manajemen Organisasi (KMO)', 'Cara memimpin, bekerja dalam tim, dan mengelola kegiatan.'],
    ];

    $tanyaJawab = [
        ['Apakah saya perlu membuat akun?', 'Tidak. Pilih jadwal di halaman ini, lalu isi formulirnya. Akun hanya dipakai pengurus, instruktur, dan kader.'],
        ['Apa saja yang perlu disiapkan?', 'NIK (16 digit sesuai KTP), NIM, nama kampus, fakultas, program studi, semester, alamat domisili, dan nomor WhatsApp yang aktif.'],
        ['Kapan pendaftaran ditutup?', 'Setelah hari pertama pelatihan. Sebaiknya daftar lebih awal supaya panitia sempat memeriksa data Anda.'],
        ['Bagaimana saya tahu hasilnya?', 'Masukkan NIM di kolom Cek status. Jika pendaftaran ditolak, hubungi komisariat pelaksana untuk penjelasannya.'],
        ['Apakah data saya terlihat orang lain?', 'Tidak. Cek status hanya menampilkan hasil dan jadwal LK I, tanpa nama atau data pribadi Anda.'],
    ];

    $menu = [
        '#agenda-lk1' => 'Daftar LK I',
        '#cek-status' => 'Cek status',
        '#jadwal-kegiatan' => 'Jadwal',
        '#profil' => 'Profil',
        '#surat-permohonan' => 'Surat & kontak',
    ];
@endphp

<div x-data="halamanPublik()">
    <a href="#isi" class="pb-lompat">Lewati ke isi halaman</a>

    {{-- ================= KEPALA & MENU ================= --}}
    <header class="pb-kepala" x-data="{ menu: false }" @keydown.escape.window="menu = false" @click.outside="menu = false">
        <div class="pb-wadah">
            <a href="{{ route('publik') }}" class="pb-merek">
                <img src="{{ asset('images/ikon/ikon-terang.svg') }}" alt="" width="44" height="44">
                <span><strong>PA × BPL</strong><span>HMI Cabang (P) Kab. Bekasi</span></span>
            </a>
            <nav class="pb-menu" aria-label="Menu utama">
                @foreach($menu as $tujuan => $nama)<a href="{{ $tujuan }}">{{ $nama }}</a>@endforeach
            </nav>
            <a href="{{ auth()->check() ? route('beranda') : route('login') }}" class="pb-tombol garis ringkas pb-masuk">{{ auth()->check() ? 'Buka dashboard' : 'Masuk' }}</a>
            <button type="button" class="pb-buka-menu" @click="menu = !menu" :aria-expanded="menu" aria-expanded="false" aria-controls="menu-hp" aria-label="Menu">
                <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path x-show="!menu" d="M4 7h16M4 12h16M4 17h16"/><path x-show="menu" x-cloak d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <nav id="menu-hp" class="pb-menu-hp" aria-label="Menu utama" x-show="menu" x-cloak @click="menu = false">
            @foreach($menu as $tujuan => $nama)<a href="{{ $tujuan }}">{{ $nama }}</a>@endforeach
            <div>
                <a href="{{ auth()->check() ? route('beranda') : route('login') }}" class="pb-tombol garis penuh">{{ auth()->check() ? 'Buka dashboard' : 'Masuk untuk pengurus, instruktur, dan kader' }}</a>
            </div>
        </nav>
    </header>

    <main id="isi">
        {{-- ================= PEMBUKA ================= --}}
        <section class="pb-pembuka">
            <div class="pb-bendera" data-bendera data-lambang="{{ asset('images/lambang-hmi.png') }}" role="img" aria-label="Bendera HMI hijau hitam"></div>
            <div class="pb-wadah pb-pembuka-isi">
                <div class="pb-pembuka-teks">
                    <h1>Langkah pertama di HMI dimulai dari LK&nbsp;I</h1>
                    <p>Temukan jadwal Latihan Kader I di Kabupaten Bekasi dan daftar langsung dari sini, tanpa perlu membuat akun.</p>
                    <div class="pb-aksi">
                        <a href="#agenda-lk1" class="pb-tombol aksen">Daftar LK I</a>
                        <a href="#cek-status" class="pb-tombol garis-terang">Cek status pendaftaran</a>
                    </div>
                </div>

                <div class="pb-tiket">
                    @if($lk1Terdekat)
                        <p>LK I terdekat, pendaftaran dibuka</p>
                        <div class="pb-tiket-inti">
                            <div class="pb-tanggal"><b>{{ $lk1Terdekat->tanggal_mulai->format('j') }}</b><span>{{ $lk1Terdekat->tanggal_mulai->translatedFormat('M Y') }}</span></div>
                            <div>
                                <h3>{{ $lk1Terdekat->komisariat?->nama }}</h3>
                                <p class="pb-rincian">{{ $rentang($lk1Terdekat->tanggal_mulai, $lk1Terdekat->tanggal_selesai) }}<br>{{ $lk1Terdekat->tempat }}</p>
                            </div>
                        </div>
                        <button type="button" class="pb-tombol utama penuh" @click="bukaDaftar({{ $lk1Terdekat->id }}, @js($lk1Terdekat->komisariat?->nama))">Daftar LK I Sekarang</button>
                        @if($agendaLk1Terbuka->count() > 1)
                            <p class="pb-tiket-lain"><a href="#agenda-lk1" class="pb-tautan">Lihat {{ $agendaLk1Terbuka->count() - 1 }} jadwal LK I lainnya</a></p>
                        @endif
                    @else
                        <p>Pendaftaran LK I</p>
                        <h3 style="margin-top: 8px">Belum ada yang dibuka saat ini</h3>
                        <p class="pb-rincian">Jadwal berikutnya akan diumumkan di halaman ini.</p>
                        @if($waTautan)
                            <a href="{{ $waTautan }}" target="_blank" rel="noopener" class="pb-tombol utama penuh">Tanya lewat WhatsApp</a>
                        @else
                            <a href="#surat-permohonan" class="pb-tombol utama penuh">Lihat kontak sekretariat</a>
                        @endif
                    @endif
                </div>
            </div>
        </section>

        {{-- ================= PENDAFTARAN LK I & CEK STATUS ================= --}}
        <section id="agenda-lk1" class="pb-bagian scroll-mt-20">
            <div class="pb-wadah">
                @if(session('sukses_publik'))
                    <div class="pb-kabar" id="kabar-daftar" role="status">
                        <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.8"/></svg>
                        <div>{{ session('sukses_publik') }}</div>
                    </div>
                @endif
                @if(session('galat_publik') && ! $formDaftarGagal)
                    <div class="pb-kabar galat" id="kabar-daftar" role="alert">
                        <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16v.5"/></svg>
                        <div>{{ session('galat_publik') }}</div>
                    </div>
                @endif

                <div class="pb-dua">
                    <div>
                        <h2>Pendaftaran LK&nbsp;I yang dibuka</h2>
                        <p class="pb-pengantar">Pilih komisariat pelaksana. Pendaftaran ditutup setelah hari pertama pelatihan.</p>

                        @if($agendaLk1Terbuka->isNotEmpty())
                            <ul class="pb-agenda">
                                @foreach($agendaLk1Terbuka as $lk1)
                                    <li>
                                        <div class="pb-tanggal"><b>{{ $lk1->tanggal_mulai->format('j') }}</b><span>{{ $lk1->tanggal_mulai->translatedFormat('M Y') }}</span></div>
                                        <div>
                                            <h3>{{ $lk1->komisariat?->nama }}</h3>
                                            <p class="pb-rincian">{{ $rentang($lk1->tanggal_mulai, $lk1->tanggal_selesai) }}<br>{{ $lk1->tempat }}</p>
                                        </div>
                                        <button type="button" class="pb-tombol utama ringkas" aria-label="Daftar LK I {{ $lk1->komisariat?->nama }}"
                                                @click="bukaDaftar({{ $lk1->id }}, @js($lk1->komisariat?->nama))">Daftar</button>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="pb-kosong">
                                <h3>Belum ada pendaftaran yang dibuka</h3>
                                <p>Jadwal berikutnya akan diumumkan di halaman ini. Silakan kembali lagi nanti atau hubungi sekretariat.</p>
                            </div>
                        @endif
                    </div>

                    <div class="pb-cek" id="cek-status">
                        <h3>Sudah mendaftar? Cek statusnya</h3>
                        <form method="GET" action="{{ route('publik') }}#cek-status">
                            <div class="pb-kolom">
                                <label for="cek-nim">NIM yang dipakai saat mendaftar</label>
                                <input id="cek-nim" name="cek_nim" type="text" class="pb-isian" value="{{ $cekNim }}" required maxlength="50" autocomplete="off" autocapitalize="characters" spellcheck="false">
                            </div>
                            <button type="submit" class="pb-tombol utama penuh">Cek status</button>
                        </form>

                        @if($cekNim !== '')
                            <div class="pb-hasil" role="status">
                                {{-- Nama, nomor pendaftaran, dan alasan penolakan sengaja tidak ditampilkan: siapa pun bisa memasukkan NIM orang lain --}}
                                @forelse($hasilCekNim as $h)
                                    @php($status = in_array($h->status, ['diterima', 'ditolak'], true) ? $h->status : 'menunggu')
                                    <div>
                                        <p class="pb-status {{ $status }}">
                                            <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/>@if($status === 'diterima')<path d="M8 12.5l2.7 2.7L16 9.8"/>@elseif($status === 'ditolak')<path d="M9 9l6 6M15 9l-6 6"/>@else<path d="M12 7v5l3.2 2"/>@endif</svg>
                                            {{ ['diterima' => 'Diterima sebagai peserta', 'ditolak' => 'Pendaftaran ditolak', 'menunggu' => 'Menunggu verifikasi'][$status] }}
                                        </p>
                                        <dl>
                                            <dt>LK I</dt><dd>{{ $h->pengajuan?->komisariat?->nama }}, {{ $rentang($h->pengajuan?->tanggal_mulai, $h->pengajuan?->tanggal_selesai) }}</dd>
                                        </dl>
                                        @if($status === 'ditolak')<p class="pb-bantuan">Hubungi komisariat pelaksana untuk penjelasannya.</p>@endif
                                    </div>
                                @empty
                                    <p><strong>NIM {{ $cekNim }} belum terdaftar.</strong> Periksa lagi penulisannya, atau pilih jadwal LK I untuk mendaftar.</p>
                                @endforelse
                            </div>
                        @endif
                        {{-- Mengisi sisa tinggi kartu bila daftar jadwal di sebelahnya panjang; hilang sendiri bila pas --}}
                        <div class="pb-cek-gambar" aria-hidden="true"><img src="{{ asset('images/3d/kaca-pembesar.webp') }}" alt="" loading="lazy"></div>
                    </div>
                </div>

                <ol class="pb-alur" aria-label="Alur pendaftaran LK I">
                    <li><h3>Pilih jadwal</h3><p>Cari komisariat dan tanggal yang cocok untuk Anda.</p></li>
                    <li><h3>Isi formulir</h3><p>Siapkan NIK (16 digit), NIM, data kampus, dan nomor WhatsApp.</p></li>
                    <li><h3>Tunggu verifikasi</h3><p>Panitia memeriksa pendaftaran Anda.</p></li>
                    <li><h3>Cek hasilnya</h3><p>Masukkan NIM di halaman ini untuk melihat statusnya.</p></li>
                </ol>
            </div>
        </section>

        {{-- ================= TENTANG LK I ================= --}}
        <section id="tentang-lk1" class="pb-bagian pb-putih">
            <div class="pb-wadah">
                <h2>Kenalan dulu dengan LK&nbsp;I</h2>
                <p class="pb-pengantar">Latihan Kader I, atau Basic Training, adalah pelatihan pertama bagi mahasiswa yang ingin menjadi kader HMI.</p>

                <div class="pb-kenalan">
                    <div class="pb-kartu pb-materi">
                        <h3>Yang akan Anda pelajari</h3>
                        <ul>
                            @foreach($materiLk1 as [$nama, $isi])
                                <li>
                                    <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7"/></svg>
                                    <div><h4>{{ $nama }}</h4><p>{{ $isi }}</p></div>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="pb-bantu">
                        <img src="{{ asset('images/3d/roket.webp') }}" alt="" class="pb-roket" width="520" height="876" loading="lazy">
                        <img src="{{ asset('images/3d/awan.webp') }}" alt="" class="pb-awan" style="left: 18px; top: 150px; width: 84px" width="320" height="165" loading="lazy">
                        <img src="{{ asset('images/3d/awan.webp') }}" alt="" class="pb-awan lambat" style="right: 14px; top: 62px; width: 104px" width="320" height="165" loading="lazy">
                        <h3>Masih ragu ikut LK I?</h3>
                        <p>Tanyakan dulu kepada kami.</p>
                        <a href="#kontak" class="pb-tombol hitam">Hubungi sekretariat</a>
                    </div>
                </div>

                <div class="pb-jenjang">
                    <div class="pb-jenjang-kepala">
                        <div>
                            <h3>Setelah LK I, perjalanannya berlanjut</h3>
                            <p>Materi LK I diperdalam lewat Follow Up dan Upgrading sebelum naik ke jenjang berikutnya.</p>
                        </div>
                        <img src="{{ asset('images/3d/toga.webp') }}" alt="" width="460" height="323" loading="lazy">
                    </div>
                    <ol>
                        <li class="kini"><span>Mulai di sini</span><h4>LK I</h4><p>Basic Training, diadakan komisariat.</p></li>
                        <li><span>Jenjang menengah</span><h4>LK II</h4><p>Intermediate Training, diadakan cabang.</p></li>
                        <li><span>Jenjang lanjutan</span><h4>LK III</h4><p>Advance Training, diadakan Badko.</p></li>
                    </ol>
                    <p class="pb-jenjang-lain">Ada juga pelatihan khusus: <strong>Senior Course</strong> untuk calon instruktur, <strong>Latihan Khusus Kohati</strong> untuk kader perempuan, dan pelatihan <strong>lembaga pengembangan profesi</strong>.</p>
                </div>
            </div>
        </section>

        {{-- ================= JADWAL KEGIATAN ================= --}}
        <section id="jadwal-kegiatan" class="pb-bagian">
            <div class="pb-wadah">
                <div class="pb-panggung">
                    <div>
                        <h2>Jadwal kegiatan</h2>
                        <p class="pb-pengantar">Kegiatan perkaderan yang akan datang di Kabupaten Bekasi.</p>
                    </div>
                    <img src="{{ asset('images/3d/kalender.webp') }}" alt="" class="pb-tokoh" width="640" height="1017" loading="lazy">
                    <img src="{{ asset('images/3d/awan.webp') }}" alt="" class="pb-awan satu" width="320" height="165" loading="lazy">
                    <img src="{{ asset('images/3d/awan.webp') }}" alt="" class="pb-awan lambat dua" width="320" height="165" loading="lazy">
                </div>

                @if($jadwalKegiatan->isNotEmpty())
                    <div class="pb-jadwal-grid {{ $jadwalKegiatan->count() <= 2 ? 'sedikit' : ($jadwalKegiatan->count() >= 5 ? 'banyak' : '') }}">
                        <div>
                            <div class="pb-saring" x-show="tanggal" x-cloak>
                                <strong x-text="labelTanggal()"></strong>
                                <button type="button" class="pb-tautan" @click="tanggal = null">Tampilkan semua jadwal</button>
                            </div>
                            <ul class="pb-jadwal">
                                @foreach($jadwalKegiatan as $ag)
                                    @php($katPub = $ag->kategoriKalender())
                                    <li x-show="!tanggal || tanggal === '{{ $ag->tanggal?->format('Y-m-d') }}'">
                                        <div class="pb-tanggal"><b>{{ $ag->tanggal?->format('j') }}</b><span>{{ $ag->tanggal?->translatedFormat('M Y') }}</span></div>
                                        <div>
                                            <p class="pb-jenis">{{ $ag->labelJenis() }} &middot; {{ $katPub['label'] }}</p>
                                            <h3>{{ $ag->judul }}</h3>
                                            <p class="pb-rincian">
                                                {{ $ag->tanggal?->translatedFormat('l') }}, {{ substr((string) $ag->jam_mulai, 0, 5) }}–{{ substr((string) $ag->jam_selesai, 0, 5) }} WIB<br>
                                                {{ $ag->tempat }}@if($ag->namaPemateri() !== '-') &middot; Pemateri: {{ $ag->namaPemateri() }}@endif
                                            </p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="pb-kalender" x-cloak x-show="true">
                            <div class="pb-kalender-kepala">
                                <button type="button" @click="geser(-1)" :disabled="diBulanIni()" aria-label="Bulan sebelumnya"><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
                                <span x-text="namaBulan()" aria-live="polite"></span>
                                <button type="button" @click="geser(1)" aria-label="Bulan berikutnya"><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
                            </div>
                            <div class="pb-hari">
                                @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)<span>{{ $hari }}</span>@endforeach
                                <template x-for="k in kosong()" :key="'k' + k"><i></i></template>
                                <template x-for="h in hari()" :key="h.kunci">
                                    <button type="button" x-text="h.angka" :disabled="!h.jumlah" :class="{ ini: h.kunci === hariIni, ada: h.jumlah, dipilih: h.kunci === tanggal }"
                                            :aria-pressed="h.jumlah ? h.kunci === tanggal : null" :aria-label="h.jumlah ? h.angka + ' ' + namaBulan() + ', ' + h.jumlah + ' kegiatan' : null"
                                            @click="tanggal = tanggal === h.kunci ? null : h.kunci"></button>
                                </template>
                            </div>
                            <p class="pb-bantuan">Pilih tanggal berwarna untuk melihat kegiatannya.</p>
                        </div>

                        <x-publik.jenis-kegiatan />
                    </div>
                @else
                    <div class="pb-kosong">
                        <h3>Belum ada kegiatan mendatang</h3>
                        <p>Kegiatan berikutnya akan diumumkan di sini.</p>
                    </div>
                    <div style="margin-top: 20px"><x-publik.jenis-kegiatan /></div>
                @endif
            </div>
        </section>

        {{-- ================= SAMBUTAN ================= --}}
        <section id="sambutan" class="pb-sambutan pb-bagian">
            <div class="pb-wadah">
                <img src="{{ asset('images/lambang-hmi.png') }}" alt="Lambang HMI" width="150" height="406" loading="lazy">
                <figure>
                    <h2>Sambutan ketua umum</h2>
                    <blockquote>
                        @if(! empty($kontakPublik['sambutan_ketum']))
                            <p style="white-space: pre-line">{{ $kontakPublik['sambutan_ketum'] }}</p>
                        @else
                            <p><em>Assalamu'alaikum Warahmatullahi Wabarakatuh.</em> Selamat datang di ruang perkaderan HMI Cabang (P) Kabupaten Bekasi. Di sini Anda bisa mengikuti kegiatan kami dan mendaftar Latihan Kader I.</p>
                            <p>Semoga setiap prosesnya mengantar kita menjadi insan cita. <em>Billahitaufiq wal hidayah, Wassalamu'alaikum Warahmatullahi Wabarakatuh.</em></p>
                        @endif
                    </blockquote>
                    <figcaption><strong>{{ trim((string) ($kontakPublik['nama_ketum'] ?? '')) ?: 'Ketua Umum Cabang' }}</strong>HMI Cabang (P) Kabupaten Bekasi</figcaption>
                </figure>
            </div>
        </section>

        {{-- ================= PROFIL & STRUKTUR ================= --}}
        <section id="profil" class="pb-bagian">
            <div class="pb-wadah">
                <h2>Bidang PA dan Badan Pengelola Latihan</h2>

                <div class="pb-bidang-grid">
                @foreach([
                    ['judul' => 'Bidang Pembinaan Anggota (PA)', 'profil' => $profilPa, 'pengurus' => $pengurusPa],
                    ['judul' => 'Badan Pengelola Latihan (BPL)', 'profil' => $profilBpl, 'pengurus' => $pengurusBpl],
                ] as $b)
                    <article class="pb-bidang pb-kartu">
                        <div>
                            <h3>{{ $b['judul'] }}</h3>
                            <p class="pb-kecil">Periode {{ $b['profil']?->periode ?? '2026–2027' }}</p>
                            @if($teksProfil($b['profil']))<p>{{ $teksProfil($b['profil']) }}</p>@endif
                        </div>
                        @if($b['pengurus']->isNotEmpty())
                            <ul class="pb-pengurus" aria-label="Pengurus {{ $b['judul'] }}">
                                @foreach($b['pengurus'] as $p)
                                    <li>
                                        @if($p->foto_berkas_id || $p->kader?->foto_berkas_id)
                                            <img src="{{ route('publik.pengurus.foto', $p) }}" alt="" class="pb-foto" width="60" height="60" loading="lazy">
                                        @else
                                            <span class="pb-foto" aria-hidden="true">{{ $p->inisial() }}</span>
                                        @endif
                                        <span><strong>{{ $p->namaTampil() }}</strong><span>{{ $p->jabatan }}</span></span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
                </div>
            </div>
        </section>

        {{-- ================= SURAT PERMOHONAN & KONTAK ================= --}}
        <section id="surat-permohonan" class="pb-bagian pb-putih">
            <div class="pb-wadah pb-dua">
                <div class="pb-surat pb-kartu">
                    @if(session('sukses_surat'))
                        <div class="pb-kabar" role="status">
                            <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.8"/></svg>
                            <div>{{ session('sukses_surat') }}</div>
                        </div>
                    @endif
                    <h2>Kirim surat permohonan</h2>
                    <p class="pb-pengantar">Surat Anda langsung masuk ke Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi. Semua kolom wajib diisi kecuali lampiran.</p>

                    <form id="form-surat-permohonan" method="POST" action="{{ route('publik.surat-permohonan') }}" enctype="multipart/form-data" class="pb-form" data-refresh-csrf="1">
                        @csrf
                        <input type="hidden" name="_form" value="surat_permohonan">
                        @if($formSuratGagal)
                            <div class="pb-kabar galat lebar" role="alert"><div>Surat belum terkirim. Periksa kolom yang ditandai merah.</div></div>
                        @endif
                        <x-publik.kolom form="surat_permohonan" nama="dari" label="Nama atau instansi" maxlength="150" autocomplete="organization" />
                        <x-publik.kolom form="surat_permohonan" nama="kontak" label="Nomor WhatsApp atau email" maxlength="100" />
                        <x-publik.kolom form="surat_permohonan" nama="perihal" label="Perihal" maxlength="160" lebar />
                        <x-publik.kolom form="surat_permohonan" nama="isi" label="Isi permohonan" baris="5" minlength="10" maxlength="2000" lebar />
                        <x-publik.kolom form="surat_permohonan" nama="berkas" label="Lampiran surat" jenis="file" :wajib="false" bantuan="File PDF, maksimal 5 MB." accept="application/pdf,.pdf" lebar />
                        <div class="lebar"><button type="submit" class="pb-tombol utama">Kirim permohonan</button></div>
                    </form>
                </div>

                <div class="pb-samping">
                <aside class="pb-kontak" id="kontak" aria-labelledby="judul-kontak">
                    <h3 id="judul-kontak">Hubungi sekretariat</h3>
                    <dl>
                        <div><dt>Alamat</dt><dd>{{ trim((string) ($kontakPublik['alamat'] ?? '')) ?: 'Kabupaten Bekasi, Jawa Barat' }}</dd></div>
                        @if($waTampil !== '')<div><dt>WhatsApp</dt><dd>{{ $waTampil }}</dd></div>@endif
                        <div><dt>Email</dt><dd><a class="pb-tautan" href="mailto:{{ $email }}">{{ $email }}</a></dd></div>
                        <div><dt>Instagram</dt><dd>{{ $instagram }}</dd></div>
                    </dl>
                    @if($waTautan)
                        <a href="{{ $waTautan }}" target="_blank" rel="noopener" class="pb-tombol utama penuh">Chat WhatsApp</a>
                    @endif
                </aside>

                <div class="pb-tanya">
                    <h3>Yang sering ditanyakan</h3>
                    @foreach($tanyaJawab as [$tanya, $jawab])
                        <details name="tanya" @if($loop->first) open @endif>
                            <summary>{{ $tanya }}<svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
                            <p>{{ $jawab }}</p>
                        </details>
                    @endforeach
                </div>
                </div>
            </div>
        </section>
    </main>

    {{-- ================= KAKI HALAMAN ================= --}}
    <footer class="pb-kaki">
        <div class="pb-wadah">
            <a href="{{ route('publik') }}" class="pb-merek">
                <img src="{{ asset('images/ikon/ikon-gelap.svg') }}" alt="" width="44" height="44" loading="lazy">
                <span><strong>PA × BPL</strong><span>HMI Cabang (P) Kabupaten Bekasi</span></span>
            </a>
            <nav aria-label="Menu bawah">
                @foreach($menu as $tujuan => $nama)<a href="{{ $tujuan }}">{{ $nama }}</a>@endforeach
            </nav>
            <small>&copy; {{ date('Y') }} HMI Cabang (P) Kabupaten Bekasi. Yakin Usaha Sampai.</small>
        </div>
    </footer>

    {{-- ================= DIALOG PENDAFTARAN LK I ================= --}}
    <dialog class="pb-dialog" x-ref="daftar" aria-labelledby="judul-daftar" @click.self="$refs.daftar.close()">
        <div class="pb-dialog-kepala">
            <div>
                <h2 id="judul-daftar">Pendaftaran LK I</h2>
                <p class="pb-kecil" x-text="komisariat"></p>
            </div>
            <button type="button" @click="$refs.daftar.close()" aria-label="Tutup formulir"><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="pb-dialog-badan">
            <form id="form-daftar-lk1" method="POST" action="{{ route('publik.daftar-lk1') }}" class="pb-form" data-refresh-csrf="1">
                @csrf
                <input type="hidden" name="_form" value="daftar_lk1">
                <input type="hidden" name="_daftar_kom_nama" :value="komisariat">
                <input type="hidden" name="pengajuan_id" :value="pengajuanId">

                <div class="pb-kabar lebar" style="margin-bottom: 4px" role="note">
                    <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
                    <div>Pendaftaran ditujukan ke <strong x-text="komisariat || 'Komisariat Pelaksana'"></strong>. Data Anda akan langsung masuk ke panitia komisariat tersebut untuk diverifikasi.</div>
                </div>

                @if($formDaftarGagal)
                    <div class="pb-kabar galat lebar" role="alert" tabindex="-1">
                        <div>
                            @if(session('galat_publik'))
                                {{ session('galat_publik') }}
                                @if(old('nim'))<a class="pb-tautan" style="color: inherit" href="{{ route('publik', ['cek_nim' => old('nim')]) }}#cek-status">Cek status NIM {{ old('nim') }}</a>@endif
                            @else
                                Pendaftaran belum terkirim. Periksa kolom yang ditandai merah.
                                @error('pengajuan_id') {{ $message }} @enderror
                            @endif
                        </div>
                    </div>
                @endif

                <fieldset>
                    <legend class="judul">Data diri</legend>
                    <x-publik.kolom form="daftar_lk1" nama="nama" label="Nama lengkap" maxlength="150" autocomplete="name" lebar />
                    <x-publik.kolom form="daftar_lk1" nama="nik" label="NIK (16 digit sesuai KTP)" minlength="16" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" placeholder="Contoh: 321601xxxxxxxxxx" bantuan="Wajib 16 digit angka (tersimpan ke Data Kader apabila lulus LK I)." oninput="this.value=this.value.replace(/\D/g,'').slice(0,16)" lebar />
                    <div class="pb-kolom" role="radiogroup" aria-labelledby="label-jk">
                        <span class="label" id="label-jk">Jenis kelamin</span>
                        <div class="pb-pilihan">
                            @foreach(['L' => 'Laki-laki', 'P' => 'Perempuan'] as $kode => $nama)
                                <label><input type="radio" name="jenis_kelamin" value="{{ $kode }}" required @checked(old('_form') === 'daftar_lk1' && old('jenis_kelamin') === $kode)> {{ $nama }}</label>
                            @endforeach
                        </div>
                        @if(old('_form') === 'daftar_lk1') @error('jenis_kelamin')<p class="pb-galat">{{ $message }}</p>@enderror @endif
                    </div>
                    <x-publik.kolom form="daftar_lk1" nama="hp" label="Nomor WhatsApp" jenis="tel" maxlength="30" autocomplete="tel" placeholder="08…" />
                    <x-publik.kolom form="daftar_lk1" nama="alamat" label="Alamat domisili" baris="2" maxlength="400" autocomplete="street-address" lebar />
                </fieldset>

                <fieldset>
                    <legend class="judul">Data kuliah</legend>
                    <x-publik.kolom form="daftar_lk1" nama="nim" label="NIM" maxlength="50" autocomplete="off" spellcheck="false" bantuan="Dipakai untuk mengecek status." />
                    <x-publik.kolom form="daftar_lk1" nama="semester" label="Semester" jenis="text" inputmode="numeric" maxlength="2" pattern="([1-9]|1[0-4])" autocomplete="off" placeholder="Contoh: 3" bantuan="Angka 1–14 (terkunci dari perubahan saat layar digulir)." oninput="this.value=this.value.replace(/\D/g,'').slice(0,2); if (this.value === '0') this.value = ''; if (Number(this.value) > 14) this.value = '14';" onwheel="event.preventDefault(); this.blur();" onkeydown="if(event.key==='ArrowUp'||event.key==='ArrowDown')event.preventDefault()" />
                    <x-publik.kolom form="daftar_lk1" nama="kampus" label="Kampus" maxlength="150" lebar />
                    <x-publik.kolom form="daftar_lk1" nama="fakultas" label="Fakultas" maxlength="150" />
                    <x-publik.kolom form="daftar_lk1" nama="jurusan" label="Program studi" maxlength="150" />
                </fieldset>

                <div class="lebar pb-dialog-kaki">
                    <button type="button" class="pb-tombol garis" @click="$refs.daftar.close()">Batal</button>
                    <button type="submit" class="pb-tombol utama">Kirim pendaftaran</button>
                </div>
            </form>
        </div>
    </dialog>
</div>

<script>
    // Status halaman publik (dipakai Alpine lewat x-data="halamanPublik()")
    window.halamanPublik = () => {
        const dua = (n) => String(n).padStart(2, '0');
        const kunci = (t, b, h) => `${t}-${dua(b + 1)}-${dua(h)}`;
        const awal = new Date({{ $bulanCarbon->year }}, {{ $bulanCarbon->month - 1 }}, 1);

        return {
            pengajuanId: {{ (int) old('pengajuan_id', 0) }},
            komisariat: @js((string) old('_daftar_kom_nama', '')),
            jumlahPerTanggal: @js((object) $jadwalKalender->map->count()->all()),
            hariIni: '{{ now()->format('Y-m-d') }}',
            bulan: awal,
            tanggal: null,

            init() {
                // Formulir gagal: buka lagi dialognya. Selain itu, bawa pengunjung ke hasil atau pesan yang ditunggu.
                @if($formDaftarGagal)
                    this.$nextTick(() => {
                        this.$refs.daftar.showModal();
                        (this.$refs.daftar.querySelector('[aria-invalid="true"]') || this.$refs.daftar.querySelector('[role="alert"]'))?.focus();
                    });
                @elseif($formSuratGagal)
                    this.$nextTick(() => document.querySelector('#form-surat-permohonan [aria-invalid="true"]')?.focus());
                @elseif(session('sukses_publik') || session('galat_publik'))
                    this.$nextTick(() => document.getElementById('kabar-daftar')?.scrollIntoView({ block: 'center' }));
                @endif
            },
            bukaDaftar(id, nama) {
                this.pengajuanId = id;
                this.komisariat = nama;
                this.$refs.daftar.showModal();
                this.$nextTick(() => {
                    const badan = this.$refs.daftar.querySelector('.pb-dialog-badan');
                    if (badan) badan.scrollTop = 0;
                    const namaInput = this.$refs.daftar.querySelector('#daftar-lk1-nama');
                    if (namaInput) namaInput.focus({ preventScroll: true });
                });
            },

            geser(n) { this.bulan = new Date(this.bulan.getFullYear(), this.bulan.getMonth() + n, 1); },
            diBulanIni() { return this.bulan <= awal; },
            namaBulan() { return this.bulan.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }); },
            kosong() { return (this.bulan.getDay() + 6) % 7; },
            hari() {
                const t = this.bulan.getFullYear(), b = this.bulan.getMonth();
                return Array.from({ length: new Date(t, b + 1, 0).getDate() }, (_, i) => {
                    const k = kunci(t, b, i + 1);
                    return { angka: i + 1, kunci: k, jumlah: this.jumlahPerTanggal[k] || 0 };
                });
            },
            labelTanggal() {
                return this.tanggal ? new Date(this.tanggal + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' }) : '';
            },
        };
    };

    // Sinkronisasi CSRF agar formulir tidak terkena 419 saat tab lain login/logout atau halaman lama dibiarkan terbuka
    (function () {
        async function segarkanCsrf() {
            try {
                const res = await fetch('{{ route('csrf.token') }}', { credentials: 'same-origin', cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();
                if (data && data.token) {
                    document.querySelectorAll('form[data-refresh-csrf] input[name="_token"]').forEach((el) => { el.value = data.token; });
                }
            } catch (_) {}
        }
        document.addEventListener('visibilitychange', () => { if (!document.hidden) segarkanCsrf(); });
        window.addEventListener('focus', segarkanCsrf);
        document.querySelectorAll('form[data-refresh-csrf]').forEach((form) => {
            const tombol = form.querySelector('[type="submit"]');
            const teksAwal = tombol.textContent;
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (form.dataset.mengirim === '1') return; // cegah kirim ganda
                form.dataset.mengirim = '1';
                tombol.setAttribute('aria-disabled', 'true');
                tombol.textContent = 'Mengirim…';
                await segarkanCsrf();
                form.submit();
            });
            // Kembali lewat tombol Back: aktifkan lagi tombolnya
            window.addEventListener('pageshow', () => {
                delete form.dataset.mengirim;
                tombol.removeAttribute('aria-disabled');
                tombol.textContent = teksAwal;
            });
        });
    })();
</script>
@endsection
