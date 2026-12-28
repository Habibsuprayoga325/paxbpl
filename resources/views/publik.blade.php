@extends('layouts.publik')

@section('judul', 'Sistem Integrasi Kaderisasi dan Administrasi Elektronik — HMI Cabang (P) Kabupaten Bekasi')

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

    // Tautan Instagram hanya dibuat bila akunnya diisi pengurus dan bentuknya wajar
    $igAkun = ltrim(trim((string) ($kontakPublik['instagram'] ?? '')), '@');
    $igTautan = preg_match('/^[A-Za-z0-9._]{1,30}$/', $igAkun) ? 'https://www.instagram.com/'.$igAkun.'/' : null;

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
        '#sambutan' => 'Sambutan',
        '#cek-status' => 'Cek status',
        '#tentang-lk1' => 'Tentang LK I',
        '#jadwal-kegiatan' => 'Jadwal',
        '#profil' => 'Profil',
        '#surat-permohonan' => 'Bantuan & surat',
    ];
@endphp

<div x-data="halamanPublik()">
    <a href="#isi" class="pb-lompat">Lewati ke isi halaman</a>

    {{-- ================= KEPALA & MENU ================= --}}
    <header class="pb-kepala" x-data="{ menu: false }" @keydown.escape.window="menu = false" @click.outside="menu = false">
        <div class="pb-wadah">
            <a href="{{ route('publik') }}" class="pb-merek">
                <img src="{{ asset('images/ikon/ikon-terang.svg') }}" alt="" width="44" height="44">
                <span><strong>Sistem Integrasi Kaderisasi dan Administrasi Elektronik</strong><span>PA × BPL · HMI Cabang (P) Kab. Bekasi</span></span>
            </a>
            <nav class="pb-menu" aria-label="Menu utama">
                @foreach($menu as $tujuan => $nama)<a href="{{ $tujuan }}" :aria-current="bagian === '{{ $tujuan }}' ? 'location' : null">{{ $nama }}</a>@endforeach
            </nav>
            <a href="#agenda-lk1" class="pb-tombol {{ $lk1Terdekat ? 'utama' : 'garis' }} ringkas pb-ajak">{{ $lk1Terdekat ? 'Daftar LK I' : 'Jadwal LK I' }}</a>
            <button type="button" class="pb-buka-menu" @click="menu = !menu" :aria-expanded="menu" aria-expanded="false" aria-controls="menu-hp" aria-label="Menu">
                <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path x-show="!menu" d="M4 7h16M4 12h16M4 17h16"/><path x-show="menu" x-cloak d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <nav id="menu-hp" class="pb-menu-hp" aria-label="Menu utama" x-show="menu" x-cloak @click="menu = false">
            <a href="#agenda-lk1">Daftar LK I</a>
            @foreach($menu as $tujuan => $nama)<a href="{{ $tujuan }}" :aria-current="bagian === '{{ $tujuan }}' ? 'location' : null">{{ $nama }}</a>@endforeach
        </nav>
    </header>

    <main id="isi">
        {{-- ================= BANNER BENDERA HMI ================= --}}
        <section class="pb-banner-hmi" aria-labelledby="judul-sistem">
            <div class="pb-bendera" data-bendera data-geser="240" data-tinggi=".74" data-tinggi-hp=".68" data-lambang="{{ asset('images/lambang-hmi.png') }}" role="img" aria-label="Bendera HMI hijau hitam"></div>
            <div class="pb-wadah pb-banner-hmi-isi">
                <div class="pb-banner-hmi-teks">
                    <p class="pb-banner-organisasi">HMI Cabang (P) Kabupaten Bekasi &middot; Bidang PA &times; BPL</p>
                    <h1 id="judul-sistem">Sistem Integrasi Kaderisasi dan Administrasi Elektronik</h1>
                    <p class="pb-banner-desc">Portal resmi layanan kaderisasi, pendaftaran Latihan Kader I, jadwal kegiatan, dan persuratan Bidang Pembinaan Anggota (PA) serta Badan Pengelola Latihan (BPL).</p>
                    <div class="pb-banner-aksi">
                        <a href="#agenda-lk1" class="pb-tombol aksen">{{ $lk1Terdekat ? 'Daftar LK I' : 'Jadwal LK I' }}</a>
                        <a href="#cek-status" class="pb-tombol garis-terang">Cek status pendaftaran</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================= SAMBUTAN KETUA UMUM CABANG ================= --}}
        <section id="sambutan" class="pb-bagian pb-bagian-sambutan" aria-labelledby="judul-sambutan">
            <div class="pb-wadah">
                <figure class="pb-sambutan">
                    <img src="{{ asset('images/lambang-hmi.png') }}" alt="Lambang HMI" width="150" height="406">
                    <div>
                        <h2 id="judul-sambutan">Sambutan Ketua Umum Cabang</h2>
                        <blockquote>
                            @if(! empty($kontakPublik['sambutan_ketum']))
                                <p style="white-space: pre-line">{{ $kontakPublik['sambutan_ketum'] }}</p>
                            @else
                                <p><em>Assalamu'alaikum Warahmatullahi Wabarakatuh.</em> Selamat datang di Sistem Integrasi Kaderisasi dan Administrasi Elektronik HMI Cabang (P) Kabupaten Bekasi. Di sini Anda bisa mengikuti agenda perkaderan kami dan mendaftar Latihan Kader I.</p>
                                <p>Semoga setiap prosesnya mengantar kita menjadi insan cita. <em>Billahitaufiq wal hidayah, Wassalamu'alaikum Warahmatullahi Wabarakatuh.</em></p>
                            @endif
                        </blockquote>
                        <figcaption><strong>{{ trim((string) ($kontakPublik['nama_ketum'] ?? '')) ?: 'Ketua Umum Cabang' }}</strong>HMI Cabang (P) Kabupaten Bekasi</figcaption>
                    </div>
                </figure>
            </div>
        </section>

        {{-- ================= HERO LK I & PANEL TUGAS ================= --}}
        <section id="pendaftaran-lk1" class="pb-bagian pb-putih pb-lk1-hero" aria-labelledby="judul-lk1-hero">
            <div class="pb-wadah pb-lk1-hero-isi">
                <div class="pb-lk1-hero-teks">
                    <h2 id="judul-lk1-hero">Langkah pertama di HMI dimulai dari LK&nbsp;I</h2>
                    <p>{{ $lk1Terdekat ? 'Daftar Latihan Kader I di Kabupaten Bekasi langsung dari halaman ini. Tidak perlu membuat akun.' : 'Begitu Latihan Kader I dibuka, Anda bisa mendaftar langsung dari halaman ini. Tidak perlu membuat akun.' }}</p>
                    <a href="#tentang-lk1" class="pb-tautan pb-lk1-tautan">Apa itu LK I? <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg></a>
                </div>

                <div class="pb-panel scroll-mt-20" x-ref="panel">
                    @if(session('sukses_publik') || (session('galat_publik') && ! $formDaftarGagal))
                        <div class="pb-kabar {{ session('sukses_publik') ? '' : 'galat' }}" id="kabar-daftar" role="{{ session('sukses_publik') ? 'status' : 'alert' }}">
                            <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="{{ session('sukses_publik') ? 'M8 12.5l2.7 2.7L16 9.8' : 'M12 7.5v5M12 16v.5' }}"/></svg>
                            <div>{{ session('sukses_publik') ?: session('galat_publik') }}</div>
                        </div>
                    @endif

                    <div class="pb-tab" role="tablist" aria-label="Pendaftaran LK I" @keydown.left.prevent="pindahTab('daftar')" @keydown.right.prevent="pindahTab('cek')">
                        <button type="button" role="tab" id="tab-daftar" aria-controls="agenda-lk1" :aria-selected="tab === 'daftar'" :tabindex="tab === 'daftar' ? 0 : -1" aria-selected="{{ $cekNim === '' ? 'true' : 'false' }}" @click="tab = 'daftar'">Daftar LK I</button>
                        <button type="button" role="tab" id="tab-cek" aria-controls="cek-status" :aria-selected="tab === 'cek'" :tabindex="tab === 'cek' ? 0 : -1" aria-selected="{{ $cekNim === '' ? 'false' : 'true' }}" @click="tab = 'cek'">Cek status</button>
                    </div>

                    <div id="agenda-lk1" class="pb-panel-isi" role="tabpanel" aria-labelledby="tab-daftar" x-show="tab === 'daftar'" @if($cekNim !== '') x-cloak @endif>
                        @if($lk1Terdekat)
                            <h3>Daftar LK I Sekarang</h3>
                            <p class="pb-bantuan">Pilih jadwal yang cocok, lalu isi 3 langkah pendek.</p>
                            <ul class="pb-pilih">
                                @foreach($agendaLk1Terbuka as $lk1)
                                    <li @if($loop->index >= 3) x-show="semua" x-cloak @endif>
                                        <button type="button" aria-label="Daftar LK I {{ $lk1->komisariat?->nama }}, {{ $rentang($lk1->tanggal_mulai, $lk1->tanggal_selesai) }}"
                                                @click="bukaDaftar({{ $lk1->id }}, @js($lk1->komisariat?->nama))">
                                            <span class="pb-tanggal"><b>{{ $lk1->tanggal_mulai->format('j') }}</b><span>{{ $lk1->tanggal_mulai->translatedFormat('M Y') }}</span></span>
                                            <span class="pb-pilih-teks"><strong>{{ $lk1->komisariat?->nama }}</strong><span>{{ $rentang($lk1->tanggal_mulai, $lk1->tanggal_selesai) }}</span><span>{{ $lk1->tempat }}</span></span>
                                            <span class="pb-pilih-aksi"><span>Daftar</span><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                            @if($agendaLk1Terbuka->count() > 3)
                                <button type="button" class="pb-tautan" x-show="!semua" @click="semua = true">Tampilkan {{ $agendaLk1Terbuka->count() - 3 }} jadwal lainnya</button>
                            @endif
                            <p class="pb-bantuan">Pendaftaran ditutup setelah hari pertama pelatihan.</p>
                        @else
                            <h3>Belum ada pendaftaran yang dibuka</h3>
                            <p class="pb-bantuan">Jadwal berikutnya diumumkan di sini. Sambil menunggu, siapkan:</p>
                            <ul class="pb-siapkan">
                                @foreach(['NIK, 16 digit sesuai KTP', 'NIM dan semester', 'Kampus, fakultas, dan program studi', 'Alamat domisili dan nomor WhatsApp'] as $siap)
                                    <li><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7"/></svg>{{ $siap }}</li>
                                @endforeach
                            </ul>
                            @if($waTautan)
                                <a href="{{ $waTautan }}" target="_blank" rel="noopener" class="pb-tombol utama penuh">Tanya jadwal lewat WhatsApp</a>
                            @else
                                <a href="#kontak" class="pb-tombol utama penuh">Tanya jadwal ke sekretariat</a>
                            @endif
                        @endif
                    </div>

                    <div id="cek-status" class="pb-panel-isi" role="tabpanel" aria-labelledby="tab-cek" x-show="tab === 'cek'" @if($cekNim === '') x-cloak @endif>
                        <h3>Lihat hasil pendaftaran</h3>
                        <form method="GET" action="{{ route('publik') }}#cek-status">
                            <div class="pb-kolom">
                                <label for="cek-nim">NIM yang dipakai saat mendaftar</label>
                                <div class="pb-gabung">
                                    <input id="cek-nim" name="cek_nim" type="text" class="pb-isian" value="{{ $cekNim }}" required maxlength="50" autocomplete="off" autocapitalize="characters" spellcheck="false">
                                    <button type="submit" class="pb-tombol utama">Cek</button>
                                </div>
                            </div>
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
                                    <p><strong>NIM {{ $cekNim }} belum terdaftar.</strong> Periksa lagi penulisannya, atau <a href="#agenda-lk1" class="pb-tautan">pilih jadwal LK I</a> untuk mendaftar.</p>
                                @endforelse
                            </div>
                        @else
                            <p class="pb-bantuan">Yang tampil hanya hasil dan jadwalnya, tanpa nama atau data pribadi Anda.</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ================= ALUR ================= --}}
        <section class="pb-bagian pb-bagian-alur" aria-labelledby="judul-alur">
            <div class="pb-wadah">
                <h2 id="judul-alur" class="pb-judul-kecil">Cara mendaftar</h2>
                <ol class="pb-alur">
                    <li><h3>Pilih jadwal</h3><p>Cocokkan komisariat dan tanggalnya.</p></li>
                    <li><h3>Isi 3 langkah</h3><p>Data diri, data kuliah, lalu NIK.</p></li>
                    <li><h3>Tunggu verifikasi</h3><p>Panitia memeriksa data Anda.</p></li>
                    <li><h3>Cek hasilnya</h3><p>Cukup masukkan NIM di halaman ini.</p></li>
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

                    <div class="pb-tanya">
                        <img src="{{ asset('images/3d/roket.webp') }}" alt="" class="pb-roket" width="520" height="876" loading="lazy">
                        <h3>Yang sering ditanyakan</h3>
                        @foreach($tanyaJawab as [$tanya, $jawab])
                            <details name="tanya" @if($loop->first) open @endif>
                                <summary>{{ $tanya }}<svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
                                <p>{{ $jawab }}</p>
                            </details>
                        @endforeach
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
                        @if($jadwalKegiatan->isNotEmpty())
                            <p class="pb-pengantar">Kegiatan perkaderan yang akan datang di Kabupaten Bekasi.</p>
                        @else
                            <p class="pb-pengantar"><strong>Belum ada kegiatan mendatang.</strong> Kegiatan berikutnya akan diumumkan di sini.</p>
                        @endif
                    </div>
                    <img src="{{ asset('images/3d/kalender.webp') }}" alt="" class="pb-tokoh" width="640" height="1017" loading="lazy">
                    <img src="{{ asset('images/3d/awan.webp') }}" alt="" class="pb-awan satu" width="320" height="165" loading="lazy">
                    <img src="{{ asset('images/3d/awan.webp') }}" alt="" class="pb-awan lambat dua" width="320" height="165" loading="lazy">
                </div>

                @if($jadwalKegiatan->isNotEmpty())
                    <div class="pb-jadwal-grid {{ $jadwalKegiatan->count() <= 2 ? 'sedikit' : ($jadwalKegiatan->count() >= 5 ? 'banyak' : '') }} {{ $jadwalKegiatan->count() <= 3 ? 'ringkas' : '' }}">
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
                    <div style="margin-top: 20px"><x-publik.jenis-kegiatan /></div>
                @endif
            </div>
        </section>

        {{-- ================= PROFIL & STRUKTUR ================= --}}
        <section id="profil" class="pb-bagian pb-putih">
            <div class="pb-wadah">
                <h2>Siapa yang mendampingi Anda</h2>
                <p class="pb-pengantar">Pengurus Bidang Pembinaan Anggota (PA) dan Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi.</p>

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
                                        <span><strong>{{ $p->namaTampil() }}</strong>@if($p->namaTampil() !== $p->jabatan)<span>{{ $p->jabatan }}</span>@endif</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
                </div>
            </div>
        </section>

        {{-- ================= BANTUAN: KONTAK & SURAT ================= --}}
        <section id="surat-permohonan" class="pb-bagian">
            <div class="pb-wadah">
                <h2>Butuh bantuan?</h2>
                <div class="pb-bantuan-grid">
                <aside class="pb-kontak" id="kontak" aria-labelledby="judul-kontak">
                    <h3 id="judul-kontak">Hubungi sekretariat</h3>
                    <dl>
                        <div><dt>Alamat</dt><dd>{{ trim((string) ($kontakPublik['alamat'] ?? '')) ?: 'Kabupaten Bekasi, Jawa Barat' }}</dd></div>
                        @if($waTampil !== '')<div><dt>WhatsApp</dt><dd>@if($waTautan)<a class="pb-tautan" href="{{ $waTautan }}" target="_blank" rel="noopener">{{ $waTampil }}</a>@else{{ $waTampil }}@endif</dd></div>@endif
                        <div><dt>Email</dt><dd><a class="pb-tautan" href="mailto:{{ $email }}">{{ $email }}</a></dd></div>
                        <div><dt>Instagram</dt><dd>@if($igTautan)<a class="pb-tautan" href="{{ $igTautan }}" target="_blank" rel="noopener">{{ $instagram }}</a>@else{{ $instagram }}@endif</dd></div>
                    </dl>
                    @if($waTautan)
                        <a href="{{ $waTautan }}" target="_blank" rel="noopener" class="pb-tombol utama penuh">Chat WhatsApp</a>
                    @endif
                </aside>

                <div class="pb-kartu pb-surat">
                    <img src="{{ asset('images/3d/amplop.webp') }}" alt="" loading="lazy">
                    <div>
                        @if(session('sukses_surat'))
                            <div class="pb-kabar" id="kabar-surat" role="status">
                                <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.8"/></svg>
                                <div>{{ session('sukses_surat') }}</div>
                            </div>
                        @endif
                        <h3>Kirim surat permohonan</h3>
                        <p>Untuk instansi, kampus, atau komisariat. Surat langsung masuk ke Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi.</p>
                        <button type="button" class="pb-tombol garis" @click="$refs.surat.showModal()">Tulis surat</button>
                    </div>
                </div>
                </div>
            </div>
        </section>
    </main>

    {{-- ================= TOMBOL CEPAT DI HP ================= --}}
    {{-- Muncul setelah banner & panel terlewati; menyingkir saat panel pendaftaran atau kaki halaman sedang dibaca --}}
    <nav class="pb-cepat" aria-label="Tombol cepat" x-show="cepat" x-cloak x-transition.opacity>
        @if($lk1Terdekat)
            <a href="#agenda-lk1" class="pb-tombol utama ringkas">Daftar LK I</a>
        @elseif($waTautan)
            <a href="{{ $waTautan }}" target="_blank" rel="noopener" class="pb-tombol utama ringkas">Tanya via WhatsApp</a>
        @else
            <a href="#kontak" class="pb-tombol utama ringkas">Hubungi kami</a>
        @endif
        <a href="#cek-status" class="pb-tombol garis ringkas">Cek status</a>
    </nav>

    {{-- ================= KAKI HALAMAN ================= --}}
    <footer class="pb-kaki">
        <div class="pb-wadah">
            <a href="{{ route('publik') }}" class="pb-merek">
                <img src="{{ asset('images/ikon/ikon-gelap.svg') }}" alt="" width="44" height="44" loading="lazy">
                <span><strong>Sistem Integrasi Kaderisasi dan Administrasi Elektronik</strong><span>PA × BPL · HMI Cabang (P) Kabupaten Bekasi</span></span>
            </a>
            <nav aria-label="Menu bawah">
                @foreach($menu as $tujuan => $nama)<a href="{{ $tujuan }}">{{ $nama }}</a>@endforeach
            </nav>
            <small>&copy; {{ date('Y') }} Sistem Integrasi Kaderisasi dan Administrasi Elektronik &mdash; HMI Cabang (P) Kabupaten Bekasi. Yakin Usaha Sampai.</small>
        </div>
    </footer>

    {{-- ================= DIALOG PENDAFTARAN LK I ================= --}}
    <dialog class="pb-dialog" x-ref="daftar" aria-labelledby="judul-daftar" @click.self="$refs.daftar.close()">
        <div class="pb-dialog-kepala">
            <div>
                <h2 id="judul-daftar">Daftar LK I</h2>
                <p class="pb-kecil" x-text="komisariat"></p>
            </div>
            <button type="button" @click="$refs.daftar.close()" aria-label="Tutup formulir"><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="pb-dialog-badan">
            <form id="form-daftar-lk1" method="POST" action="{{ route('publik.daftar-lk1') }}" class="pb-form pb-langkah-form" data-refresh-csrf="1" x-ref="formDaftar">
                @csrf
                <input type="hidden" name="_form" value="daftar_lk1">
                <input type="hidden" name="_daftar_kom_nama" :value="komisariat">
                <input type="hidden" name="pengajuan_id" :value="pengajuanId">

                <div class="pb-langkah lebar">
                    <p aria-live="polite"><strong x-text="'Langkah ' + langkah + ' dari 3'"></strong> <span x-text="namaLangkah[langkah - 1]"></span></p>
                    <div aria-hidden="true"><i :class="{ isi: langkah >= 1 }"></i><i :class="{ isi: langkah >= 2 }"></i><i :class="{ isi: langkah >= 3 }"></i></div>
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

                <fieldset x-show="langkah === 1">
                    <legend class="judul">Data diri</legend>
                    <x-publik.kolom form="daftar_lk1" nama="nama" label="Nama lengkap" maxlength="150" autocomplete="name" lebar />
                    <div class="pb-kolom" role="radiogroup" aria-labelledby="label-jk">
                        <span class="label" id="label-jk">Jenis kelamin</span>
                        <div class="pb-pilihan">
                            @foreach(['L' => 'Laki-laki', 'P' => 'Perempuan'] as $kode => $nama)
                                <label><input type="radio" name="jenis_kelamin" value="{{ $kode }}" required @checked(old('_form') === 'daftar_lk1' && old('jenis_kelamin') === $kode)> {{ $nama }}</label>
                            @endforeach
                        </div>
                        @if(old('_form') === 'daftar_lk1') @error('jenis_kelamin')<p class="pb-galat">{{ $message }}</p>@enderror @endif
                    </div>
                    <x-publik.kolom form="daftar_lk1" nama="hp" label="Nomor WhatsApp" jenis="tel" maxlength="30" autocomplete="tel" inputmode="tel" bantuan="Panitia menghubungi Anda lewat nomor ini. Contoh: 081234567890." />
                    <x-publik.kolom form="daftar_lk1" nama="alamat" label="Alamat domisili" baris="2" maxlength="400" autocomplete="street-address" lebar />
                </fieldset>

                <fieldset x-show="langkah === 2" x-cloak>
                    <legend class="judul">Data kuliah</legend>
                    <x-publik.kolom form="daftar_lk1" nama="kampus" label="Kampus" maxlength="150" list="daftar-kampus" autocomplete="organization" lebar />
                    <datalist id="daftar-kampus">@foreach($agendaLk1Terbuka->pluck('komisariat.kampus')->filter()->unique() as $kampus)<option value="{{ $kampus }}"></option>@endforeach</datalist>
                    <x-publik.kolom form="daftar_lk1" nama="fakultas" label="Fakultas" maxlength="150" />
                    <x-publik.kolom form="daftar_lk1" nama="jurusan" label="Program studi" maxlength="150" />
                    <x-publik.kolom form="daftar_lk1" nama="nim" label="NIM" maxlength="50" autocomplete="off" spellcheck="false" bantuan="Dipakai untuk mengecek status." />
                    <x-publik.kolom form="daftar_lk1" nama="semester" label="Semester" jenis="text" inputmode="numeric" maxlength="2" pattern="([1-9]|1[0-4])" autocomplete="off" bantuan="Angka 1–14." oninput="this.value=this.value.replace(/\D/g,'').slice(0,2); if (this.value === '0') this.value = ''; if (Number(this.value) > 14) this.value = '14';" onwheel="event.preventDefault(); this.blur();" onkeydown="if(event.key==='ArrowUp'||event.key==='ArrowDown')event.preventDefault()" />
                </fieldset>

                <fieldset x-show="langkah === 3" x-cloak>
                    <legend class="judul">NIK dan periksa ulang</legend>
                    <x-publik.kolom form="daftar_lk1" nama="nik" label="NIK (16 digit sesuai KTP)" minlength="16" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" bantuan="Dipakai untuk Data Kader bila Anda lulus LK I." oninput="this.value=this.value.replace(/\D/g,'').slice(0,16)" x-on:input="nik = $el.value.length" lebar />
                    <p class="pb-hitung lebar" :class="{ pas: nik === 16 }" aria-hidden="true"><span x-text="nik"></span> dari 16 angka</p>
                    <div class="pb-ringkasan lebar">
                        <h3>Periksa jawaban Anda</h3>
                        <dl>
                            <template x-for="r in ringkasan" :key="r.nama">
                                <div><dt x-text="r.label"></dt><dd x-text="r.isi"></dd><button type="button" class="pb-tautan" @click="keLangkah(r.langkah, r.nama)" :aria-label="'Ubah ' + r.label">Ubah</button></div>
                            </template>
                        </dl>
                    </div>
                </fieldset>

                <div class="lebar pb-dialog-kaki">
                    <button type="button" class="pb-tombol garis" @click="langkah > 1 ? keLangkah(langkah - 1) : $refs.daftar.close()" x-text="langkah > 1 ? 'Kembali' : 'Batal'">Batal</button>
                    <button type="button" class="pb-tombol utama" x-show="langkah < 3" @click="lanjut()">Lanjut <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
                    <button type="submit" class="pb-tombol utama" x-show="langkah === 3" x-cloak @click="kirimDaftar($event)">Kirim pendaftaran</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- ================= DIALOG SURAT PERMOHONAN ================= --}}
    <dialog class="pb-dialog" x-ref="surat" aria-labelledby="judul-surat" @click.self="$refs.surat.close()">
        <div class="pb-dialog-kepala">
            <div>
                <h2 id="judul-surat">Kirim surat permohonan</h2>
                <p class="pb-kecil">Semua kolom wajib diisi kecuali lampiran.</p>
            </div>
            <button type="button" @click="$refs.surat.close()" aria-label="Tutup formulir"><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="pb-dialog-badan">
            <form id="form-surat-permohonan" method="POST" action="{{ route('publik.surat-permohonan') }}" enctype="multipart/form-data" class="pb-form" data-refresh-csrf="1" x-ref="formSurat">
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
                <div class="lebar pb-dialog-kaki">
                    <button type="button" class="pb-tombol garis" @click="$refs.surat.close()">Batal</button>
                    <button type="submit" class="pb-tombol utama" @click="periksa($refs.formSurat) || $event.preventDefault()">Kirim permohonan</button>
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
            bagian: '',
            cepat: false,
            tab: '{{ $cekNim === '' ? 'daftar' : 'cek' }}',
            semua: false,
            langkah: 1,
            namaLangkah: ['Data diri', 'Data kuliah', 'NIK dan periksa ulang'],
            ringkasan: [],
            nik: 0,

            init() {
                // Kalender langsung membuka bulan kegiatan terdekat, bukan bulan ini yang mungkin sudah kosong
                const berikut = Object.keys(this.jumlahPerTanggal).filter((k) => k >= this.hariIni).sort()[0];
                if (berikut) this.bulan = new Date(+berikut.slice(0, 4), +berikut.slice(5, 7) - 1, 1);
                this.pantauGulir();
                // Formulir gagal: buka lagi dialognya. Selain itu, bawa pengunjung ke hasil atau pesan yang ditunggu.
                this.pasangTautanPanel();
                this.nik = this.$refs.formDaftar.nik.value.length;
                this.$refs.formDaftar.addEventListener('input', (e) => this.bersihkan(e.target));
                this.$refs.formSurat.addEventListener('input', (e) => this.bersihkan(e.target));
                @if($formDaftarGagal)
                    this.$nextTick(() => {
                        const salah = this.$refs.formDaftar.querySelector('[aria-invalid="true"], .pb-galat');
                        const kolom = [...this.$refs.formDaftar.querySelectorAll('fieldset')];
                        this.langkah = salah ? kolom.indexOf(salah.closest('fieldset')) + 1 || 1 : 3;
                        this.susunRingkasan();
                        this.$refs.daftar.showModal();
                        this.$nextTick(() => (this.$refs.formDaftar.querySelector('[aria-invalid="true"]') || this.$refs.daftar.querySelector('[role="alert"]'))?.focus());
                    });
                @elseif($formSuratGagal)
                    this.$nextTick(() => {
                        this.$refs.surat.showModal();
                        this.$refs.formSurat.querySelector('[aria-invalid="true"]')?.focus();
                    });
                @elseif(session('sukses_publik') || session('galat_publik'))
                    this.$nextTick(() => document.getElementById('kabar-daftar')?.scrollIntoView({ block: 'center' }));
                @elseif(session('sukses_surat'))
                    this.$nextTick(() => document.getElementById('kabar-surat')?.scrollIntoView({ block: 'center' }));
                @endif
            },
            // Menandai menu bagian yang sedang dibaca dan mengatur tombol cepat di HP
            pantauGulir() {
                const tautan = [...document.querySelectorAll('.pb-menu a')].map((a) => a.getAttribute('href'));
                let menunggu = false;
                const hitung = () => {
                    menunggu = false;
                    const kotak = (id) => document.querySelector(id)?.getBoundingClientRect();
                    const garis = innerHeight * 0.35;
                    this.bagian = tautan.filter((id) => {
                        if (id === '#cek-status') return false; // berada di panel tugas, bukan bagian tersendiri
                        const k = kotak(id);
                        return k && k.top <= garis && k.bottom > 72;
                    }).pop() || '';
                    const kPanel = kotak('.pb-panel');
                    const kKaki = kotak('.pb-kaki');
                    const panelTerlewati = kPanel ? kPanel.bottom < 80 : false;
                    const kakiTerlihat = kKaki ? (kKaki.top < innerHeight - 80 && kKaki.bottom > 80) : false;
                    this.cepat = panelTerlewati && !kakiTerlihat;
                };
                const jadwalkan = () => { if (!menunggu) { menunggu = true; requestAnimationFrame(hitung); } };
                addEventListener('scroll', jadwalkan, { passive: true });
                addEventListener('resize', jadwalkan);
                this.$nextTick(hitung);
            },
            // Tautan ke pendaftaran dan cek status membuka tab yang sesuai di panel LK I
            pasangTautanPanel() {
                const tujuan = { '#agenda-lk1': 'daftar', '#cek-status': 'cek' };
                const buka = (hash, fokus) => {
                    this.tab = tujuan[hash];
                    this.$nextTick(() => {
                        this.$refs.panel.scrollIntoView({ block: innerWidth >= 1100 ? 'center' : 'start' });
                        if (fokus) document.getElementById(this.tab === 'cek' ? 'cek-nim' : 'tab-daftar')?.focus({ preventScroll: true });
                    });
                };
                document.addEventListener('click', (e) => {
                    const a = e.target.closest?.('a[href="#agenda-lk1"], a[href="#cek-status"]');
                    if (!a) return;
                    e.preventDefault();
                    history.replaceState(null, '', a.getAttribute('href'));
                    buka(a.getAttribute('href'), true);
                });
                if (tujuan[location.hash]) buka(location.hash, false);
            },
            pindahTab(nama) {
                this.tab = nama;
                this.$nextTick(() => document.getElementById('tab-' + nama).focus());
            },

            bukaDaftar(id, nama) {
                this.pengajuanId = id;
                this.komisariat = nama;
                this.$refs.daftar.showModal();
                this.keLangkah(1);
            },
            keLangkah(n, nama = null) {
                this.langkah = n;
                if (n === 3) this.susunRingkasan();
                this.$nextTick(() => {
                    this.$refs.daftar.querySelector('.pb-dialog-badan').scrollTop = 0;
                    const kolom = this.$refs.formDaftar.querySelectorAll('fieldset')[n - 1];
                    (nama ? kolom.querySelector(`[name="${nama}"]`) : kolom.querySelector('input'))?.focus({ preventScroll: !nama });
                });
            },
            lanjut() {
                if (this.periksa(this.$refs.formDaftar.querySelectorAll('fieldset')[this.langkah - 1])) this.keLangkah(this.langkah + 1);
            },
            // Tombol Enter di langkah 1 dan 2 juga sampai ke sini, jadi diarahkan ke langkah berikutnya
            kirimDaftar(e) {
                if (this.langkah < 3) { e.preventDefault(); this.lanjut(); return; }
                const salah = [...this.$refs.formDaftar.querySelectorAll('fieldset')].findIndex((k) => !this.periksa(k, false));
                if (salah >= 0) { e.preventDefault(); this.langkah = salah + 1; this.$nextTick(() => this.periksa(this.$refs.formDaftar.querySelectorAll('fieldset')[salah])); }
            },
            susunRingkasan() {
                const f = this.$refs.formDaftar;
                const daftar = [['nama', 'Nama', 1], ['jenis_kelamin', 'Jenis kelamin', 1], ['hp', 'WhatsApp', 1], ['alamat', 'Alamat', 1], ['kampus', 'Kampus', 2], ['fakultas', 'Fakultas', 2], ['jurusan', 'Program studi', 2], ['nim', 'NIM', 2], ['semester', 'Semester', 2]];
                this.ringkasan = daftar.map(([nama, label, langkah]) => {
                    const isi = f.elements[nama].value;
                    return { nama, label, langkah, isi: nama === 'jenis_kelamin' ? ({ L: 'Laki-laki', P: 'Perempuan' }[isi] || '') : isi };
                });
            },

            // Pesan galat ditulis tepat di bawah kolomnya, dengan kalimat yang menyebut cara memperbaikinya
            periksa(wadah, tampilkan = true) {
                const salah = [...wadah.querySelectorAll('input:not([type="hidden"]), textarea')].filter((el) => !el.checkValidity() || (el.required && el.type !== 'radio' && el.type !== 'file' && !el.value.trim()));
                if (tampilkan) {
                    salah.forEach((el) => this.tandai(el));
                    salah[0]?.focus();
                }
                return !salah.length;
            },
            pesan(el) {
                const label = el.closest('.pb-kolom').querySelector('label, .label').firstChild.textContent.trim();
                if (el.type === 'radio') return 'Pilih jenis kelamin.';
                if (!el.value.trim()) return label.replace(/ \(.*/, '') + ' belum diisi.';
                if (el.name === 'nik') return 'NIK harus 16 angka. Yang terisi baru ' + el.value.length + '.';
                if (el.name === 'isi') return 'Tulis isi permohonan sedikitnya 10 huruf.';
                return el.validationMessage || 'Periksa lagi isian ini.';
            },
            tandai(el) {
                const kolom = el.closest('.pb-kolom');
                kolom.querySelectorAll('.pb-galat').forEach((p) => p.remove());
                const p = document.createElement('p');
                p.className = 'pb-galat';
                p.id = (el.id || el.name) + '-galat';
                p.textContent = this.pesan(el);
                kolom.append(p);
                if (el.type === 'radio') return;
                el.setAttribute('aria-invalid', 'true');
                if (!(el.getAttribute('aria-describedby') || '').includes(p.id)) el.setAttribute('aria-describedby', ((el.getAttribute('aria-describedby') || '') + ' ' + p.id).trim());
            },
            bersihkan(el) {
                if (!el.checkValidity()) return;
                el.removeAttribute('aria-invalid');
                el.closest('.pb-kolom')?.querySelectorAll('.pb-galat').forEach((p) => p.remove());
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
