@extends('layouts.publik')

@section('judul', 'Himpunan Mahasiswa Islam Cabang (P) Kab. Bekasi')

@section('konten')
@php
    $formDaftarGagal = old('_form') === 'daftar_lk1' && ($errors->any() || session('galat_publik'));
    $formSuratGagal = old('_form') === 'surat_permohonan' && $errors->any();
    $lk1Terdekat = $agendaLk1Terbuka->first();

    // Nomor WA dari pengaturan bisa ditulis 08xx, 62xx, atau +62 xx
    $waTampil = trim((string) ($kontakPublik['wa'] ?? ''));
    $waAngka = preg_replace('/^0/', '62', preg_replace('/\D/', '', $waTampil));
    $waTautan = strlen($waAngka) >= 10 ? 'https://wa.me/'.$waAngka : null;

    // Email resmi BPL mengambil dari konfigurasi .env (MAIL_FROM_ADDRESS)
    $emailEnv = trim((string) config('mail.from.address', ''));
    $email = ($emailEnv !== '' && $emailEnv !== 'hello@example.com') ? $emailEnv : 'bplkab.bekasisatu@gmail.com';

    // Dua akun Instagram resmi (Cabang Bekasi & BPL Cabang Bekasi)
    $instagramList = [
        [
            'label' => 'Cabang Bekasi',
            'handle' => '@hmikabupatenbekasi',
            'url' => 'https://www.instagram.com/hmikabupatenbekasi?utm_source=ig_web_button_share_sheet&fqnt=ZDNlZDc0MzIxNw==',
        ],
        [
            'label' => 'BPL Cabang Bekasi',
            'handle' => '@bplkabekasi',
            'url' => 'https://www.instagram.com/bplkabekasi?utm_source=ig_web_button_share_sheet&knvt=ZDNlZDc0MzIxNw==',
        ],
    ];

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
        [
            'Nilai-nilai Dasar Perjuangan (NDP)',
            'Kerangka nilai keislaman fundamental yang menjadi landasan teologis, etis, dan ideologis kader dalam membaca realitas sosial. NDP mengarahkan kader agar tetap moderat, berintegritas, dan relevan menghadapi transformasi digital serta tantangan kebangsaan.',
        ],
        [
            'Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)',
            'Kajian historis mengenai dinamika peradaban Islam dan perjalanan HMI sebagai organisasi mahasiswa Islam.',
        ],
        [
            'Konstitusi HMI',
            'Aturan dasar organisasi (Anggaran Dasar/Anggaran Rumah Tangga dan ketentuan turunannya) yang mengatur asas, tujuan, struktur, mekanisme permusyawaratan, serta hak dan kewajiban anggota.',
        ],
        [
            'Mission HMI',
            'Rumusan tujuan organisasi dan mandat perjuangan kader—yakni membina mahasiswa Islam menjadi insan akademis, pencipta, dan pengabdi yang bernafaskan Islam serta bertanggung jawab atas terwujudnya masyarakat adil makmur yang diridhoi Allah SWT.',
        ],
        [
            'Kepemimpinan, Manajemen, dan Organisasi (KMO)',
            'Pembekalan teknis dan strategis mengenai tata kelola organisasi, kerja tim, pengambilan keputusan, dan perancangan program kerja agar kader mampu mengelola lembaga secara efektif dan akuntabel.',
        ],
    ];

    $tanyaJawab = [
        ['Apakah Saya Perlu Membuat Akun?', 'Tidak. Pilih jadwal di halaman ini, lalu isi formulirnya. Akun hanya dipakai pengurus, instruktur, dan kader.'],
        ['Apa Saja yang Perlu Disiapkan?', 'NIK (16 digit sesuai KTP), NIM, angkatan kuliah, nama kampus, fakultas, program studi, semester, alamat domisili, email aktif, dan nomor WhatsApp yang aktif.'],
        ['Kapan Pendaftaran Ditutup?', 'Setelah hari pertama pelatihan. Sebaiknya daftar lebih awal supaya panitia sempat memeriksa data Anda.'],
        ['Bagaimana Saya Tahu Hasilnya?', 'Masukkan NIM di kolom Cek Status. Jika pendaftaran ditolak, hubungi komisariat pelaksana untuk penjelasannya.'],
        ['Apakah Data Saya Terlihat Orang Lain?', 'Tidak. Cek Status hanya menampilkan hasil dan jadwal LK I, tanpa nama atau data pribadi Anda.'],
    ];

    $menuTab = [
        'beranda' => 'Beranda',
        'tentang-lk1' => 'Tentang LK I',
        'bantuan-surat' => 'Bantuan & Surat',
    ];

    $halamanAwal = 'beranda';
    if ($cekNim !== '' || $formDaftarGagal || session('sukses_publik') || session('galat_publik')) {
        $halamanAwal = 'tentang-lk1';
    } elseif ($formSuratGagal || session('sukses_surat')) {
        $halamanAwal = 'bantuan-surat';
    }
@endphp

<div x-data="halamanPublik()">
    <a href="#isi" class="pb-lompat">Lewati ke isi halaman</a>

    {{-- ================= KEPALA & MENU ================= --}}
    <header class="pb-kepala" x-data="{ menu: false }" @keydown.escape.window="menu = false" @click.outside="menu = false">
        <div class="pb-wadah">
            <a href="{{ route('publik') }}" class="pb-merek" @click.prevent="pilihHalaman('beranda')">
                <img src="{{ asset('images/ikon/ikon-terang.svg') }}" alt="" width="44" height="44">
                <span><strong>Himpunan Mahasiswa Islam</strong><span>Cabang (P) Kab. Bekasi</span></span>
            </a>
            <nav class="pb-menu pb-menu-liquid" aria-label="Menu utama" x-ref="menuBar" :class="{ 'pb-menu-siap': thumbSiap }">
                <span class="pb-menu-thumb" x-ref="menuThumb" aria-hidden="true"></span>
                @foreach($menuTab as $kode => $nama)
                    <a href="#{{ $kode }}" @click.prevent="pilihHalaman('{{ $kode }}')" :aria-current="halamanAktif === '{{ $kode }}' ? 'page' : null">{{ $nama }}</a>
                @endforeach
            </nav>
            <a href="#agenda-lk1" class="pb-tombol utama ringkas pb-ajak pb-shimmer">{{ $lk1Terdekat ? 'Daftar LK I' : 'Jadwal LK I' }}</a>
            <button type="button" class="pb-buka-menu" @click="menu = !menu" :aria-expanded="menu" aria-expanded="false" aria-controls="menu-hp" aria-label="Menu">
                <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path x-show="!menu" d="M4 7h16M4 12h16M4 17h16"/><path x-show="menu" x-cloak d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <nav id="menu-hp" class="pb-menu-hp" aria-label="Menu utama" x-show="menu" x-cloak @click="menu = false">
            @foreach($menuTab as $kode => $nama)
                <a href="#{{ $kode }}" @click.prevent="pilihHalaman('{{ $kode }}')" :aria-current="halamanAktif === '{{ $kode }}' ? 'page' : null">{{ $nama }}</a>
            @endforeach
            <a href="#agenda-lk1">{{ $lk1Terdekat ? 'Daftar LK I' : 'Jadwal LK I' }}</a>
        </nav>
    </header>

    <main id="isi">
        {{-- ================= BANNER BENDERA HMI (TAB BERANDA) ================= --}}
        <section id="beranda" class="pb-banner-hmi" aria-labelledby="judul-organisasi" x-show="halamanAktif === 'beranda'" @if($halamanAwal !== 'beranda') x-cloak @endif>
            <div class="pb-bendera" data-bendera data-geser="240" data-tinggi=".74" data-tinggi-hp=".68" data-lambang="{{ asset('images/lambang-hmi.png') }}" role="img" aria-label="Bendera HMI hijau hitam"></div>
            <div class="pb-wadah pb-banner-hmi-isi">
                <div class="pb-banner-hmi-teks">
                    <h1 id="judul-organisasi">Himpunan Mahasiswa Islam Cabang (P) Kab. Bekasi</h1>
                    <p class="pb-banner-desc">Temukan jadwal dan pendaftaran Latihan Kader I, agenda kegiatan cabang, jajaran pengurus serta instruktur, hingga pengiriman surat permohonan dalam satu halaman.</p>
                    <div class="pb-banner-aksi">
                        <a href="#agenda-lk1" class="pb-tombol aksen">{{ $lk1Terdekat ? 'Daftar LK I' : 'Jadwal LK I' }}</a>
                        <a href="#cek-status" class="pb-tombol garis-terang">Cek Status Pendaftaran</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================= SAMBUTAN KETUA UMUM CABANG (TAB BERANDA) ================= --}}
        <section id="sambutan" class="pb-bagian pb-bagian-sambutan" aria-labelledby="judul-sambutan" x-show="halamanAktif === 'beranda'" @if($halamanAwal !== 'beranda') x-cloak @endif>
            <div class="pb-wadah">
                <figure class="pb-sambutan">
                    <img src="{{ asset('images/lambang-hmi.png') }}" alt="Lambang HMI" width="150" height="406">
                    <div>
                        <h2 id="judul-sambutan">Sambutan</h2>
                        <blockquote>
                            @if(! empty($kontakPublik['sambutan_ketum']))
                                <p style="white-space: pre-line">{{ $kontakPublik['sambutan_ketum'] }}</p>
                            @else
                                <p><em>Assalamu'alaikum Warahmatullahi Wabarakatuh.</em> Selamat datang di laman resmi Himpunan Mahasiswa Islam Cabang (P) Kabupaten Bekasi. Di sini Anda bisa mengikuti jadwal kegiatan perkaderan, mengenal para pengurus dan instruktur, serta mendaftar Latihan Kader I.</p>
                                <p>Semoga setiap langkah prosesnya mengantar kita menjadi insan cita. <em>Billahitaufiq wal hidayah, Wassalamu'alaikum Warahmatullahi Wabarakatuh.</em></p>
                            @endif
                        </blockquote>
                        <figcaption><strong>{{ trim((string) ($kontakPublik['nama_ketum'] ?? '')) ?: 'Ihsan Nur Hidayatullah' }}</strong>Ketua Umum HMI Cabang (P) Kabupaten Bekasi</figcaption>
                    </div>
                </figure>
            </div>
        </section>

        {{-- ================= HERO LK I & PANEL TUGAS (TAB TENTANG LK I) ================= --}}
        <section id="pendaftaran-lk1" class="pb-bagian pb-putih pb-lk1-hero" aria-labelledby="judul-lk1-hero" x-show="halamanAktif === 'tentang-lk1'" @if($halamanAwal !== 'tentang-lk1') x-cloak @endif>
            <div class="pb-wadah pb-lk1-hero-isi">
                <div class="pb-lk1-hero-teks pb-lk1-hero-box">
                    <h2 id="judul-lk1-hero">Langkah Pertama di HMI Dimulai dari LK&nbsp;I</h2>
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
                        <button type="button" role="tab" id="tab-cek" aria-controls="cek-status" :aria-selected="tab === 'cek'" :tabindex="tab === 'cek' ? 0 : -1" aria-selected="{{ $cekNim === '' ? 'false' : 'true' }}" @click="tab = 'cek'">Cek Status</button>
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

        {{-- ================= ALUR (TAB TENTANG LK I) ================= --}}
        <section class="pb-bagian pb-bagian-alur" aria-labelledby="judul-alur" x-show="halamanAktif === 'tentang-lk1'" @if($halamanAwal !== 'tentang-lk1') x-cloak @endif>
            <div class="pb-wadah">
                <div class="pb-kartu pb-alur-kartu">
                    <h2 id="judul-alur" class="pb-judul-kecil">Cara Mendaftar</h2>
                    <ol class="pb-alur">
                        <li><h3>Pilih Jadwal</h3><p>Cocokkan komisariat dan tanggalnya.</p></li>
                        <li><h3>Isi 3 Langkah</h3><p>Data diri, data kuliah, lalu NIK.</p></li>
                        <li><h3>Tunggu Verifikasi</h3><p>Panitia memeriksa data Anda.</p></li>
                        <li><h3>Cek Hasilnya</h3><p>Cukup masukkan NIM di halaman ini.</p></li>
                    </ol>
                </div>
            </div>
        </section>

        {{-- ================= TENTANG LK I (TAB TENTANG LK I) ================= --}}
        <section id="tentang-lk1" class="pb-bagian pb-putih" x-show="halamanAktif === 'tentang-lk1'" @if($halamanAwal !== 'tentang-lk1') x-cloak @endif>
            <div class="pb-wadah">
                <div class="pb-kepala-box">
                    <h2>Kenalan Dulu dengan LK&nbsp;I</h2>
                    <p class="pb-pengantar">Latihan Kader I, atau Basic Training, adalah pelatihan pertama bagi mahasiswa yang ingin menjadi kader HMI.</p>
                </div>

                <div class="pb-kenalan">
                    <div class="pb-kartu pb-materi">
                        <h3>Yang Akan Anda Pelajari</h3>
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
                        <h3>Yang Sering Ditanyakan</h3>
                        <div class="pb-tanya-daftar">
                            @foreach($tanyaJawab as [$tanya, $jawab])
                                <details name="tanya" @if($loop->first) open @endif>
                                    <summary>{{ $tanya }}<svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
                                    <p>{{ $jawab }}</p>
                                </details>
                            @endforeach
                        </div>

                        {{-- Kartu Interaktif "Arti di Balik Lambang HMI" pengisi ruang bawah FAQ --}}
                        <x-publik.lambang-hidup />
                    </div>
                </div>

                <div class="pb-jenjang">
                    <div class="pb-jenjang-kepala">
                        <div>
                            <h3>Setelah LK I, Perjalanannya Berlanjut</h3>
                            <p>Materi LK I diperdalam lewat Follow Up dan Upgrading sebelum naik ke jenjang berikutnya. Ketuk masing-masing kategori untuk melihat rincian jenjang pelatihan.</p>
                        </div>
                        <img src="{{ asset('images/3d/toga.webp') }}" alt="" width="460" height="323" loading="lazy">
                    </div>

                    <div class="pb-jenjang-grup">
                        <details class="pb-jenjang-lipat">
                            <summary>
                                <div>
                                    <strong>Training Formal</strong>
                                    <span class="pb-kecil">Jenjang berurutan: LK I, LK II, dan LK III</span>
                                </div>
                                <span class="pb-lipat-ikon" aria-hidden="true">
                                    <svg class="pb-ikon" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
                                </span>
                            </summary>
                            <div class="pb-jenjang-isi">
                                <ol>
                                    <li class="kini"><span>Mulai di Sini</span><h4>LK I</h4><p>Latihan Kader I (Basic Training) yang diadakan oleh Komisariat</p></li>
                                    <li><span>Jenjang Menengah</span><h4>LK II</h4><p>Latihan Kader II (Intermediate Training) yang diadakan oleh Cabang</p></li>
                                    <li><span>Jenjang Lanjutan</span><h4>LK III</h4><p>Latihan Kader III (Advance Training) yang diadakan oleh Badan Koordinasi (BADKO)</p></li>
                                </ol>
                            </div>
                        </details>

                        <details class="pb-jenjang-lipat">
                            <summary>
                                <div>
                                    <strong>Latihan Non-Formal</strong>
                                    <span class="pb-kecil">Pelatihan khusus: SC, LKK, dan LPP</span>
                                </div>
                                <span class="pb-lipat-ikon" aria-hidden="true">
                                    <svg class="pb-ikon" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
                                </span>
                            </summary>
                            <div class="pb-jenjang-isi">
                                <ol class="pb-nonformal">
                                    <li>
                                        <span>Senior Course</span>
                                        <h4>SC</h4>
                                        <p>Pelatihan untuk mencetak pengelola latihan dan pemateri agar mampu menyusun serta menyampaikan kurikulum perkaderan sesuai pedoman.</p>
                                    </li>
                                    <li>
                                        <span>Latihan Khusus Kohati</span>
                                        <h4>LKK</h4>
                                        <p>Training berjenjang khusus kader perempuan (HMI-Wati) yang berfokus pada kepemimpinan, analisis gender, dan peran keperempuanan.</p>
                                    </li>
                                    <li>
                                        <span>Lembaga Pengembangan Profesi</span>
                                        <h4>LPP</h4>
                                        <p>Badan khusus di dalam tubuh HMI yang berfungsi mewadahi serta mengembangkan minat, bakat, keilmuan, dan keahlian profesional kader sesuai bidang spesifiknya.</p>
                                    </li>
                                </ol>
                            </div>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================= JADWAL KEGIATAN (TAB BERANDA) ================= --}}
        <section id="jadwal-kegiatan" class="pb-bagian" x-show="halamanAktif === 'beranda'" @if($halamanAwal !== 'beranda') x-cloak @endif>
            <div class="pb-wadah">
                <div class="pb-panggung">
                    <div>
                        <h2>Jadwal Kegiatan</h2>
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
                                                {{ $ag->tempat }}
                                                @if($ag->namaPenyelenggara() !== '-')<br>Penyelenggara: {{ $ag->namaPenyelenggara() }}@endif
                                                @if($ag->namaPemateri() !== '-') &middot; Pemateri: {{ $ag->namaPemateri() }}@endif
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

        {{-- ================= PROFIL, BAGAN STRUKTURAL & PROFIL INSTRUKTUR (TAB BERANDA) ================= --}}
        <section id="profil" class="pb-bagian pb-putih" aria-labelledby="judul-profil" x-show="halamanAktif === 'beranda'" @if($halamanAwal !== 'beranda') x-cloak @endif>
            <div class="pb-wadah">
                <div class="pb-kepala-box">
                    <h2 id="judul-profil">Siapa yang Mendampingi Anda</h2>
                    <p class="pb-pengantar">Kenali jajaran pengurus Bidang Pembinaan Anggota, Badan Pengelola Latihan (BPL), serta para instruktur yang mendampingi proses pelatihan di HMI Cabang (P) Kabupaten Bekasi.</p>
                </div>

                {{-- Bagan Struktural Hierarki Bidang Pembinaan Anggota & BPL --}}
                <div id="section-struktural" class="pb-bagan-wrap">
                    <div class="pb-subkepala pb-subkepala-box">
                        <h3>Bagan Struktural Bidang Pembinaan Anggota &amp; BPL</h3>
                        <p class="pb-kecil">Ketuk kartu pengurus untuk melihat riwayat pelatihan dan spesialisasi sindikatnya.</p>
                    </div>

                    <div class="pb-org-stack">
                        {{-- BAGAN 1: BIDANG PEMBINAAN ANGGOTA --}}
                        @php($baganPa = $direktori['bagan_pa'])
                        <article class="pb-kartu pb-org-panel" aria-label="Bagan Struktural Bidang Pembinaan Anggota">
                            <div class="pb-org-header">
                                <div>
                                    <h3>Bidang Pembinaan Anggota</h3>
                                    <p class="pb-kecil">Periode {{ $profilPa?->periode ?? '2026–2027' }}</p>
                                </div>
                                @if($teksProfil($profilPa))<p class="pb-org-desc">{{ $teksProfil($profilPa) }}</p>@endif
                            </div>

                            @if($baganPa['ketua'] || ! empty($baganPa['inti']) || ! empty($baganPa['anggota']))
                                <div class="pb-org-tree pb-org-tree-pa">
                                    @if($baganPa['ketua'])
                                        <div class="pb-org-tier pb-org-tier-root">
                                            <x-publik.org-node :node="$baganPa['ketua']" puncak sub="Lihat profil & rekam jejak" />
                                        </div>
                                    @endif

                                    @if(! empty($baganPa['inti']))
                                        <div class="pb-org-stem" aria-hidden="true"></div>
                                        <div class="pb-org-branch-row {{ count($baganPa['inti']) === 1 ? 'tunggal' : '' }}">
                                            @foreach($baganPa['inti'] as $nodeInti)
                                                <div class="pb-org-branch-col">
                                                    <x-publik.org-node :node="$nodeInti" sub="Lihat profil & rekam jejak" />
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if(! empty($baganPa['anggota']))
                                        <div class="pb-org-stem" aria-hidden="true"></div>
                                        <div class="pb-org-branch-row {{ count($baganPa['anggota']) === 1 ? 'tunggal' : '' }}">
                                            @foreach($baganPa['anggota'] as $nodeAng)
                                                <div class="pb-org-branch-col">
                                                    <x-publik.org-node :node="$nodeAng" sub="Lihat profil & rekam jejak" />
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </article>

                        {{-- BAGAN 2: BADAN PENGELOLA LATIHAN (BPL) --}}
                        @php($baganBpl = $direktori['bagan_bpl'])
                        <article class="pb-kartu pb-org-panel" aria-label="Bagan Struktural Badan Pengelola Latihan (BPL)">
                            <div class="pb-org-header">
                                <div>
                                    <h3>Badan Pengelola Latihan (BPL)</h3>
                                    <p class="pb-kecil">Periode {{ $profilBpl?->periode ?? '2026–2027' }}</p>
                                </div>
                                @if($teksProfil($profilBpl))<p class="pb-org-desc">{{ $teksProfil($profilBpl) }}</p>@endif
                            </div>

                            @if($baganBpl['ketua'] || ! empty($baganBpl['inti']) || ! empty($baganBpl['cabang']))
                                <div class="pb-org-tree pb-org-tree-bpl">
                                    {{-- Tingkat 1: Ketua Umum BPL --}}
                                    @if($baganBpl['ketua'])
                                        <div class="pb-org-tier pb-org-tier-root">
                                            <x-publik.org-node :node="$baganBpl['ketua']" puncak />
                                        </div>
                                    @endif

                                    {{-- Tingkat 2: Pengurus Harian (Sekretaris Umum & Bendahara Umum) --}}
                                    @if(! empty($baganBpl['inti']))
                                        <div class="pb-org-stem" aria-hidden="true"></div>
                                        <div class="pb-org-branch-row pb-org-inti {{ count($baganBpl['inti']) === 1 ? 'tunggal' : '' }}">
                                            @foreach($baganBpl['inti'] as $nodeInti)
                                                <div class="pb-org-branch-col">
                                                    <x-publik.org-node :node="$nodeInti" />
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Tingkat 3 & 4: Cabang Bidang (Ketua Bidang -> Wakil Sekretaris Bidang) --}}
                                    @if(! empty($baganBpl['cabang']))
                                        <div class="pb-org-stem" aria-hidden="true"></div>
                                        <div class="pb-org-branch-row pb-org-cabang-row {{ count($baganBpl['cabang']) === 1 ? 'tunggal' : '' }}">
                                            @foreach($baganBpl['cabang'] as $cabang)
                                                <div class="pb-org-branch-col pb-org-cabang-col">
                                                    <div class="pb-org-bidang-pill">{{ $cabang['label'] }}</div>
                                                    @if($cabang['ketua'])
                                                        <x-publik.org-node :node="$cabang['ketua']" />
                                                    @endif
                                                    @if(! empty($cabang['wakil']))
                                                        <div class="pb-org-substem" aria-hidden="true"></div>
                                                        <div class="pb-org-sublist">
                                                            @foreach($cabang['wakil'] as $wasek)
                                                                <x-publik.org-node :node="$wasek" />
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </article>
                    </div>
                </div>

                {{-- Pencarian & Filter Profil Instruktur (kartu disembunyikan sampai filter diklik) --}}
                <div id="section-filter" class="pb-filter-box">
                    <div class="pb-subkepala">
                        <h3>Profil Instruktur</h3>
                        <p class="pb-kecil">Pilih jenjang pelatihan, spesialisasi sindikat, atau ketik nama untuk menampilkan profil instruktur.</p>
                    </div>

                    <div class="pb-filter-cari">
                        <label for="cari-instruktur" class="sr-only">Cari nama instruktur, asal cabang training, atau materi sindikat</label>
                        <input id="cari-instruktur" x-ref="cariInstruktur" type="search" x-model="cariIns" @input="if (cariIns.trim() !== '') tampilProfilIns = true" class="pb-isian"
                               placeholder="Cari nama instruktur, asal cabang training, atau materi sindikat...">
                        <button type="button" class="pb-tombol garis ringkas" x-show="tampilProfilIns || cariIns || filterJenjang || filterSindikat" x-cloak
                                @click="resetFilterIns()">Sembunyikan</button>
                    </div>

                    <div class="pb-filter-baris">
                        <span class="pb-filter-label">Jenjang Training:</span>
                        <div class="pb-pills" role="group" aria-label="Filter Jenjang Training">
                            <button type="button" class="pb-pill" :class="{ aktif: tampilProfilIns && filterJenjang === 'Semua' }" @click="pilihJenjang('Semua')">Semua</button>
                            @foreach(['LK III', 'LKK'] as $jj)
                                <button type="button" class="pb-pill" :class="{ aktif: tampilProfilIns && filterJenjang === '{{ $jj }}' }" @click="pilihJenjang('{{ $jj }}')">
                                    {{ $jj }} <span class="pb-pill-jml tabular-nums">{{ $direktori['statistik']['hitung_jenjang'][$jj] ?? 0 }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="pb-filter-baris">
                        <span class="pb-filter-label">Spesialisasi Sindikat</span>
                        <div class="pb-pills" role="group" aria-label="Filter Spesialisasi Sindikat">
                            <button type="button" class="pb-pill" :class="{ aktif: tampilProfilIns && filterSindikat === 'Semua' }" @click="pilihSindikat('Semua')">Semua Sindikat</button>
                            @foreach($direktori['daftar_sindikat'] as $sk)
                                <button type="button" class="pb-pill" :class="{ aktif: tampilProfilIns && filterSindikat === @js($sk) }" @click="pilihSindikat(@js($sk))">{{ $sk }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="pb-filter-meta" x-show="!tampilProfilIns">
                        <p class="pb-kecil">
                            Klik salah satu tombol filter di atas untuk menampilkan profil dari <strong class="tabular-nums">{{ count($direktori['instruktur']) }}</strong> instruktur.
                        </p>
                    </div>

                    <div class="pb-filter-meta" x-show="tampilProfilIns" x-cloak>
                        <p class="pb-kecil" aria-live="polite">
                            Menampilkan <strong class="tabular-nums" x-text="instrukturTersaring().length"></strong> dari <strong class="tabular-nums">{{ count($direktori['instruktur']) }}</strong> Instruktur
                        </p>
                        <div class="pb-filter-urut">
                            <label for="urut-instruktur" class="pb-kecil">Urutkan:</label>
                            <select id="urut-instruktur" x-model="urutIns" class="pb-select-kecil">
                                <option value="struktural">Urutan Struktural</option>
                                <option value="az">Nama (A–Z)</option>
                                <option value="za">Nama (Z–A)</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Grid Kartu Profil Instruktur (tersembunyi di awal hingga filter diklik) --}}
                <div id="section-direktori" class="pb-ins-grid" x-show="tampilProfilIns && instrukturTersaring().length > 0" x-cloak>
                    <template x-for="ins in instrukturTersaring()" :key="ins.id">
                        <article class="pb-ins-kartu">
                            <div class="pb-ins-kepala">
                                <template x-if="ins.foto">
                                    <img :src="ins.foto" :alt="'Foto ' + ins.nama" class="pb-ins-foto" width="68" height="68" loading="lazy">
                                </template>
                                <template x-if="!ins.foto">
                                    <span class="pb-ins-foto pb-ins-inisial" aria-hidden="true" x-text="ins.inisial"></span>
                                </template>
                                <div class="pb-ins-identitas">
                                    <span class="pb-ins-aktif" x-text="ins.status"></span>
                                    <h4 x-text="ins.nama"></h4>
                                    <p x-text="ins.jabatan"></p>
                                </div>
                            </div>

                            <div class="pb-ins-blok" x-show="ins.jenjang.length > 0">
                                <span class="pb-ins-sub">Jenjang Training</span>
                                <div class="pb-ins-tags">
                                    <template x-for="j in ins.jenjang" :key="ins.id + '-' + j.jenjang">
                                        <span class="pb-tag jenjang" x-text="j.jenjang + ': ' + j.pelaksana"></span>
                                    </template>
                                </div>
                            </div>

                            <div class="pb-ins-blok" x-show="ins.sindikat.length > 0">
                                <span class="pb-ins-sub">Spesialisasi Sindikat</span>
                                <div class="pb-ins-tags">
                                    <template x-for="s in ins.sindikat" :key="ins.id + '-' + s">
                                        <span class="pb-tag sindikat" x-text="s"></span>
                                    </template>
                                </div>
                            </div>

                            <div class="pb-ins-kaki">
                                <button type="button" class="pb-tombol utama ringkas penuh" @click="bukaProfil(ins.id)">
                                    Lihat Detail Profil <svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </button>
                            </div>
                        </article>
                    </template>
                </div>

                <div class="pb-ins-kosong" x-show="tampilProfilIns && instrukturTersaring().length === 0" x-cloak>
                    <p><strong>Tidak ada instruktur yang sesuai filter.</strong></p>
                    <button type="button" class="pb-tombol garis ringkas" @click="pilihJenjang('Semua'); filterSindikat = 'Semua'; cariIns = ''">Tampilkan Semua Instruktur</button>
                </div>
            </div>
        </section>

        {{-- ================= GALERI KEGIATAN (TAB BERANDA) ================= --}}
        @if(! empty($galeriPublik))
            <section id="galeri-kegiatan" class="pb-bagian" aria-labelledby="judul-galeri" x-show="halamanAktif === 'beranda'" @if($halamanAwal !== 'beranda') x-cloak @endif>
                <div class="pb-wadah">
                    <div class="pb-kepala-box">
                        <h2 id="judul-galeri">Galeri Kegiatan</h2>
                        <p class="pb-pengantar">Momen kegiatan pelatihan, kajian, dan pembinaan kader di HMI Cabang (P) Kabupaten Bekasi.</p>
                    </div>

                    <div class="pb-galeri-grid">
                        @foreach($galeriPublik as $media)
                            <figure class="pb-galeri-item">
                                @if($media['tipe'] === 'video' && ! empty($media['embed_url']))
                                    <div class="pb-galeri-bingkai">
                                        <iframe src="{{ $media['embed_url'] }}" title="{{ $media['judul'] }}" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                    </div>
                                @elseif($media['tipe'] === 'video' && ! empty($media['video_langsung']))
                                    <div class="pb-galeri-bingkai">
                                        <video src="{{ $media['url'] }}" controls preload="metadata"></video>
                                    </div>
                                @else
                                    <button type="button" class="pb-galeri-bingkai pb-galeri-tombol" @click="bukaGaleri(@js($media['url']), @js($media['judul']))" aria-label="Perbesar foto {{ $media['judul'] }}">
                                        <img src="{{ $media['url'] }}" alt="{{ $media['judul'] }}" loading="lazy">
                                    </button>
                                @endif
                                <figcaption>
                                    <span class="pb-galeri-tipe">{{ $media['tipe'] === 'video' ? 'Video' : 'Foto' }}</span>
                                    <strong>{{ $media['judul'] }}</strong>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ================= BANTUAN: KONTAK & SURAT (TAB BERANDA & TAB BANTUAN & SURAT) ================= --}}
        <section id="surat-permohonan" class="pb-bagian pb-putih" :class="{ 'pb-bantuan-tunggal': halamanAktif === 'bantuan-surat' }" x-show="halamanAktif === 'beranda' || halamanAktif === 'bantuan-surat'" @if($halamanAwal === 'tentang-lk1') x-cloak @endif>
            <div class="pb-wadah">
                <div class="pb-kepala-box">
                    <h2>Butuh Bantuan?</h2>
                    <p class="pb-pengantar">Hubungi sekretariat HMI Cabang (P) Kabupaten Bekasi atau kirim surat permohonan langsung kepada pengurus.</p>
                </div>
                <div class="pb-bantuan-grid">
                <aside class="pb-kontak" id="kontak" aria-labelledby="judul-kontak">
                    <h3 id="judul-kontak">Hubungi Sekretariat</h3>
                    <dl>
                        <div><dt>Alamat</dt><dd>{{ trim((string) ($kontakPublik['alamat'] ?? '')) ?: 'Kabupaten Bekasi, Jawa Barat' }}</dd></div>
                        @if($waTampil !== '')<div><dt>WhatsApp</dt><dd>@if($waTautan)<a class="pb-tautan" href="{{ $waTautan }}" target="_blank" rel="noopener">{{ $waTampil }}</a>@else{{ $waTampil }}@endif</dd></div>@endif
                        <div><dt>Email</dt><dd><a class="pb-tautan" href="mailto:{{ $email }}">{{ $email }}</a></dd></div>
                        <div class="pb-kontak-ig">
                            <dt>Instagram</dt>
                            <dd class="pb-ig-links">
                                @foreach($instagramList as $ig)
                                    <a class="pb-tautan pb-ig-item" href="{{ $ig['url'] }}" target="_blank" rel="noopener">
                                        <span>{{ $ig['handle'] }}</span>
                                        <small>({{ $ig['label'] }})</small>
                                    </a>
                                @endforeach
                            </dd>
                        </div>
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
                        <h3>Kirim Surat Permohonan</h3>
                        <p>Untuk instansi, kampus, atau komisariat. Surat langsung masuk ke Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi.</p>
                        <button type="button" class="pb-tombol garis" @click="$refs.surat.showModal()">Tulis Surat</button>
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
            <a href="{{ route('publik') }}" class="pb-merek" @click.prevent="pilihHalaman('beranda')">
                <img src="{{ asset('images/ikon/ikon-gelap.svg') }}" alt="" width="44" height="44" loading="lazy">
                <span><strong>Himpunan Mahasiswa Islam</strong><span>Cabang (P) Kab. Bekasi</span></span>
            </a>
            <nav aria-label="Menu bawah">
                @foreach($menuTab as $kode => $nama)
                    <a href="#{{ $kode }}" @click.prevent="pilihHalaman('{{ $kode }}')">{{ $nama }}</a>
                @endforeach
            </nav>
            <small>&copy; {{ date('Y') }} Himpunan Mahasiswa Islam Cabang (P) Kab. Bekasi. Yakin Usaha Sampai.</small>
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
                    <x-publik.kolom form="daftar_lk1" nama="hp" label="Nomor WhatsApp / HP" jenis="tel" maxlength="30" autocomplete="tel" inputmode="tel" bantuan="Wajib diisi. Contoh: 081234567890." />
                    <x-publik.kolom form="daftar_lk1" nama="email" label="Email aktif" jenis="email" maxlength="120" autocomplete="email" bantuan="Wajib diisi untuk data kader dan pemberitahuan." lebar />
                    <x-publik.kolom form="daftar_lk1" nama="alamat" label="Alamat domisili" baris="2" maxlength="400" autocomplete="street-address" lebar />
                </fieldset>

                <fieldset x-show="langkah === 2" x-cloak>
                    <legend class="judul">Data kuliah</legend>
                    <x-publik.kolom form="daftar_lk1" nama="kampus" label="Kampus" maxlength="150" list="daftar-kampus" autocomplete="organization" lebar />
                    <datalist id="daftar-kampus">@foreach($agendaLk1Terbuka->pluck('komisariat.kampus')->filter()->unique() as $kampus)<option value="{{ $kampus }}"></option>@endforeach</datalist>
                    <x-publik.kolom form="daftar_lk1" nama="fakultas" label="Fakultas" maxlength="150" />
                    <x-publik.kolom form="daftar_lk1" nama="jurusan" label="Program studi" maxlength="150" />
                    <x-publik.kolom form="daftar_lk1" nama="nim" label="NIM" maxlength="50" autocomplete="off" spellcheck="false" bantuan="Dipakai untuk mengecek status." />
                    <x-publik.kolom form="daftar_lk1" nama="angkatan" label="Angkatan (tahun masuk kuliah)" jenis="text" inputmode="numeric" maxlength="4" pattern="(199[0-9]|20[0-3][0-9])" autocomplete="off" bantuan="Wajib diisi (4 digit, contoh: 2024)." oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)" onwheel="event.preventDefault(); this.blur();" onkeydown="if(event.key==='ArrowUp'||event.key==='ArrowDown')event.preventDefault()" />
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
    {{-- ================= DIALOG DETAIL PROFIL INSTRUKTUR / PENGURUS ================= --}}
    <dialog class="pb-dialog pb-dialog-profil" x-ref="modalProfil" aria-labelledby="judul-modal-profil" @click.self="$refs.modalProfil.close()">
        <template x-if="profilAktif">
            <div>
                <div class="pb-dialog-kepala pb-profil-kepala">
                    <div class="pb-profil-ringkas">
                        <template x-if="profilAktif.foto">
                            <img :src="profilAktif.foto" :alt="'Foto ' + profilAktif.nama" class="pb-profil-foto" width="76" height="76">
                        </template>
                        <template x-if="!profilAktif.foto">
                            <span class="pb-profil-foto pb-ins-inisial" aria-hidden="true" x-text="profilAktif.inisial"></span>
                        </template>
                        <div>
                            <span class="pb-ins-aktif" x-text="profilAktif.status"></span>
                            <h2 id="judul-modal-profil" x-text="profilAktif.nama"></h2>
                            <p class="pb-kecil" x-text="profilAktif.jabatan"></p>
                        </div>
                    </div>
                    <button type="button" @click="$refs.modalProfil.close()" aria-label="Tutup profil"><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                </div>

                <div class="pb-dialog-badan pb-profil-badan">
                    <section class="pb-profil-seksi">
                        <h3>Jabatan Struktural &amp; Peran</h3>
                        <ul class="pb-profil-daftar">
                            <template x-for="pr in profilAktif.peran_lengkap" :key="pr">
                                <li x-text="pr"></li>
                            </template>
                        </ul>
                    </section>

                    <section class="pb-profil-seksi">
                        <h3>Riwayat Jenjang Training</h3>
                        <template x-if="profilAktif.jenjang.length > 0">
                            <ol class="pb-timeline">
                                <template x-for="j in profilAktif.jenjang" :key="'tl-' + j.jenjang">
                                    <li>
                                        <span class="pb-timeline-kode" x-text="j.jenjang"></span>
                                        <div class="pb-timeline-isi">
                                            <strong x-text="j.pelaksana"></strong>
                                            <span class="pb-kecil tabular-nums" x-show="j.tahun" x-text="'Tahun ' + j.tahun"></span>
                                        </div>
                                    </li>
                                </template>
                            </ol>
                        </template>
                        <p class="pb-kecil" x-show="profilAktif.jenjang.length === 0">Data riwayat jenjang training sedang diperbarui oleh pengurus.</p>
                    </section>

                    <section class="pb-profil-seksi" x-show="profilAktif.sindikat.length > 0">
                        <h3>Spesialisasi Sindikat (Materi Utama)</h3>
                        <div class="pb-ins-tags">
                            <template x-for="s in profilAktif.sindikat" :key="'sk-' + s">
                                <span class="pb-tag sindikat" x-text="s"></span>
                            </template>
                        </div>
                    </section>

                    <section class="pb-profil-seksi" x-show="profilAktif.riwayat && profilAktif.riwayat.length > 0">
                        <h3>Riwayat Kiprah &amp; Pengelolaan Training</h3>
                        <ul class="pb-profil-daftar">
                            <template x-for="rw in profilAktif.riwayat" :key="rw">
                                <li x-text="rw"></li>
                            </template>
                        </ul>
                    </section>

                    <div class="pb-dialog-kaki">
                        <button type="button" class="pb-tombol garis" @click="$refs.modalProfil.close()">Tutup Profil</button>
                    </div>
                </div>
            </div>
        </template>
    </dialog>

    {{-- ================= DIALOG PRATINJAU FOTO GALERI ================= --}}
    <dialog class="pb-dialog pb-dialog-galeri" x-ref="modalGaleri" aria-labelledby="judul-modal-galeri" @click.self="$refs.modalGaleri.close()">
        <div class="pb-dialog-kepala">
            <h2 id="judul-modal-galeri" x-text="galeriAktif.judul || 'Foto Kegiatan'"></h2>
            <button type="button" @click="$refs.modalGaleri.close()" aria-label="Tutup foto"><svg class="pb-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <div class="pb-dialog-badan pb-galeri-modal-badan">
            <img :src="galeriAktif.url" :alt="galeriAktif.judul" x-show="galeriAktif.url">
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
            direktoriInstruktur: @js($direktori['instruktur']),
            semuaProfil: @js($direktori['semua_profil']),
            halamanAktif: @js($halamanAwal),
            thumbSiap: false,
            tampilProfilIns: false,
            cariIns: '',
            filterJenjang: '',
            filterSindikat: '',
            urutIns: 'struktural',
            profilAktif: null,
            galeriAktif: { url: '', judul: '' },
            hariIni: '{{ now()->format('Y-m-d') }}',
            bulan: awal,
            tanggal: null,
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
                this.sinkronHashAwal();
                this.pantauGulir();
                this.pasangTautanPanel();
                this.$nextTick(() => this.posisikanThumbMenu());
                window.addEventListener('resize', () => this.posisikanThumbMenu());
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(() => this.posisikanThumbMenu());
                }
                this.nik = this.$refs.formDaftar.nik.value.length;
                this.$refs.formDaftar.addEventListener('input', (e) => this.bersihkan(e.target));
                this.$refs.formSurat.addEventListener('input', (e) => this.bersihkan(e.target));
                @if($formDaftarGagal)
                    this.halamanAktif = 'tentang-lk1';
                    this.$nextTick(() => {
                        const salah = this.$refs.formDaftar.querySelector('[aria-invalid="true"], .pb-galat');
                        const kolom = [...this.$refs.formDaftar.querySelectorAll('fieldset')];
                        this.langkah = salah ? kolom.indexOf(salah.closest('fieldset')) + 1 || 1 : 3;
                        this.susunRingkasan();
                        this.$refs.daftar.showModal();
                        this.$nextTick(() => (this.$refs.formDaftar.querySelector('[aria-invalid="true"]') || this.$refs.daftar.querySelector('[role="alert"]'))?.focus());
                    });
                @elseif($formSuratGagal)
                    this.halamanAktif = 'bantuan-surat';
                    this.$nextTick(() => {
                        this.$refs.surat.showModal();
                        this.$refs.formSurat.querySelector('[aria-invalid="true"]')?.focus();
                    });
                @elseif(session('sukses_publik') || session('galat_publik'))
                    this.halamanAktif = 'tentang-lk1';
                    this.$nextTick(() => document.getElementById('kabar-daftar')?.scrollIntoView({ block: 'center' }));
                @elseif(session('sukses_surat'))
                    this.halamanAktif = 'bantuan-surat';
                    this.$nextTick(() => document.getElementById('kabar-surat')?.scrollIntoView({ block: 'center' }));
                @endif
            },
            posisikanThumbMenu() {
                const bar = this.$refs.menuBar;
                const thumb = this.$refs.menuThumb;
                if (!bar || !thumb) return;
                const aktif = bar.querySelector('a[aria-current="page"]');
                if (!aktif) return;
                const rBar = bar.getBoundingClientRect();
                const rBtn = aktif.getBoundingClientRect();
                if (!rBtn.width) return;
                thumb.style.width = rBtn.width + 'px';
                thumb.style.transform = `translateX(${rBtn.left - rBar.left - 4}px)`;
                this.thumbSiap = true;
            },
            pilihHalaman(kode, gulirKeAtas = true, perbaruiHash = true) {
                if (!['beranda', 'tentang-lk1', 'bantuan-surat'].includes(kode)) kode = 'beranda';
                this.halamanAktif = kode;
                if (perbaruiHash) {
                    const hashBaru = kode === 'beranda' ? '' : '#' + kode;
                    history.replaceState(null, '', hashBaru || location.pathname + location.search);
                }
                this.$nextTick(() => {
                    this.posisikanThumbMenu();
                    window.dispatchEvent(new Event('resize'));
                    if (gulirKeAtas) window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            },
            sinkronHashAwal() {
                const terapkan = (hash) => {
                    if (['#agenda-lk1', '#cek-status', '#pendaftaran-lk1', '#tentang-lk1'].includes(hash)) {
                        this.halamanAktif = 'tentang-lk1';
                        if (hash === '#cek-status') this.tab = 'cek';
                        if (hash === '#agenda-lk1') this.tab = 'daftar';
                    } else if (['#bantuan-surat', '#surat-permohonan', '#kontak'].includes(hash)) {
                        this.halamanAktif = 'bantuan-surat';
                    } else if (hash === '#beranda') {
                        this.halamanAktif = 'beranda';
                    }
                };
                terapkan(location.hash);
                window.addEventListener('hashchange', () => {
                    terapkan(location.hash);
                    this.$nextTick(() => {
                        this.posisikanThumbMenu();
                        window.dispatchEvent(new Event('resize'));
                    });
                });
            },
            // Mengatur tombol cepat di HP saat bagian atas terlewati
            pantauGulir() {
                let menunggu = false;
                const hitung = () => {
                    menunggu = false;
                    const kotak = (id) => document.querySelector(id)?.getBoundingClientRect();
                    const kKaki = kotak('.pb-kaki');
                    const kakiTerlihat = kKaki ? (kKaki.top < innerHeight - 80 && kKaki.bottom > 80) : false;
                    if (this.halamanAktif === 'bantuan-surat') {
                        this.cepat = false;
                        return;
                    }
                    if (this.halamanAktif === 'tentang-lk1') {
                        const kPanel = kotak('.pb-panel');
                        const panelTerlewati = kPanel ? kPanel.bottom < 80 : false;
                        this.cepat = panelTerlewati && !kakiTerlihat;
                        return;
                    }
                    const kBanner = kotak('.pb-banner-hmi');
                    const bannerTerlewati = kBanner ? kBanner.bottom < 80 : scrollY > 360;
                    this.cepat = bannerTerlewati && !kakiTerlihat;
                };
                const jadwalkan = () => { if (!menunggu) { menunggu = true; requestAnimationFrame(hitung); } };
                addEventListener('scroll', jadwalkan, { passive: true });
                addEventListener('resize', jadwalkan);
                this.$nextTick(hitung);
            },
            // Tautan pendaftaran, cek status, dan kontak otomatis mengarahkan ke tab yang sesuai
            pasangTautanPanel() {
                const tujuan = { '#agenda-lk1': 'daftar', '#cek-status': 'cek' };
                const buka = (hash, fokus) => {
                    this.halamanAktif = 'tentang-lk1';
                    this.tab = tujuan[hash];
                    this.$nextTick(() => {
                        this.posisikanThumbMenu();
                        window.dispatchEvent(new Event('resize'));
                        this.$refs.panel?.scrollIntoView({ block: innerWidth >= 1100 ? 'center' : 'start', behavior: 'smooth' });
                        if (fokus) document.getElementById(this.tab === 'cek' ? 'cek-nim' : 'tab-daftar')?.focus({ preventScroll: true });
                    });
                };
                document.addEventListener('click', (e) => {
                    const aPanel = e.target.closest?.('a[href="#agenda-lk1"], a[href="#cek-status"]');
                    if (aPanel) {
                        e.preventDefault();
                        const href = aPanel.getAttribute('href');
                        history.replaceState(null, '', href);
                        buka(href, true);
                        return;
                    }
                    const aKontak = e.target.closest?.('a[href="#kontak"], a[href="#surat-permohonan"]');
                    if (aKontak) {
                        e.preventDefault();
                        if (this.halamanAktif === 'tentang-lk1') {
                            this.pilihHalaman('bantuan-surat', true, true);
                        } else {
                            document.getElementById('kontak')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }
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
                const daftar = [['nama', 'Nama', 1], ['jenis_kelamin', 'Jenis kelamin', 1], ['hp', 'WhatsApp / HP', 1], ['email', 'Email', 1], ['alamat', 'Alamat', 1], ['kampus', 'Kampus', 2], ['fakultas', 'Fakultas', 2], ['jurusan', 'Program studi', 2], ['nim', 'NIM', 2], ['angkatan', 'Angkatan', 2], ['semester', 'Semester', 2]];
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

            pilihJenjang(val) {
                if (val === 'Semua') {
                    this.filterJenjang = 'Semua';
                } else {
                    this.filterJenjang = this.filterJenjang === val ? 'Semua' : val;
                }
                this.tampilProfilIns = true;
            },
            pilihSindikat(val) {
                if (val === 'Semua') {
                    this.filterSindikat = 'Semua';
                } else {
                    this.filterSindikat = this.filterSindikat === val ? 'Semua' : val;
                }
                this.tampilProfilIns = true;
            },
            instrukturTersaring() {
                const q = this.cariIns.trim().toLowerCase();
                let daftar = this.direktoriInstruktur.filter((ins) => {
                    if (this.filterJenjang && this.filterJenjang !== 'Semua') {
                        const punyaJenjang = (ins.jenjang || []).some((j) => j.jenjang === this.filterJenjang);
                        if (!punyaJenjang) return false;
                    }
                    if (this.filterSindikat && this.filterSindikat !== 'Semua') {
                        const punyaSindikat = (ins.sindikat || []).includes(this.filterSindikat);
                        if (!punyaSindikat) return false;
                    }
                    if (q !== '') {
                        const gabung = [
                            ins.nama || '',
                            ins.jabatan || '',
                            ...(ins.jenjang || []).map((j) => j.jenjang + ' ' + j.pelaksana),
                            ...(ins.sindikat || []),
                        ].join(' ').toLowerCase();
                        if (!gabung.includes(q)) return false;
                    }
                    return true;
                });

                daftar = [...daftar];
                if (this.urutIns === 'az') {
                    daftar.sort((a, b) => (a.nama || '').localeCompare(b.nama || '', 'id'));
                } else if (this.urutIns === 'za') {
                    daftar.sort((a, b) => (b.nama || '').localeCompare(a.nama || '', 'id'));
                } else {
                    daftar.sort((a, b) => (a.urutan - b.urutan) || (a.nama || '').localeCompare(b.nama || '', 'id'));
                }
                return daftar;
            },
            resetFilterIns() {
                this.cariIns = '';
                this.filterJenjang = '';
                this.filterSindikat = '';
                this.urutIns = 'struktural';
                this.tampilProfilIns = false;
            },
            fokusFilterSindikat() {
                document.getElementById('section-filter')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                setTimeout(() => this.$refs.cariInstruktur?.focus({ preventScroll: true }), 320);
            },
            bukaProfil(id) {
                const ketemu = this.semuaProfil.find((p) => Number(p.id) === Number(id));
                if (!ketemu) return;
                this.profilAktif = ketemu;
                this.$nextTick(() => this.$refs.modalProfil?.showModal());
            },
            bukaGaleri(url, judul) {
                this.galeriAktif = { url, judul };
                this.$nextTick(() => this.$refs.modalGaleri?.showModal());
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

        // Efek klik/ketuk Bulan Bintang & spark kecil HMI di seluruh halaman publik (menghormati prefers-reduced-motion)
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const warnaSpark = ['#00753A', '#19A85B', '#12211A', '#2A9D5C', '#0B8446'];
            let terakhir = 0;
            document.addEventListener('pointerdown', (ev) => {
                if (ev.button !== 0 && ev.pointerType === 'mouse') return;
                const kini = performance.now();
                if (kini - terakhir < 90) return;
                terakhir = kini;

                const burst = document.createElement('span');
                burst.className = 'pb-spark-burst';
                burst.setAttribute('aria-hidden', 'true');
                burst.style.left = ev.clientX + 'px';
                burst.style.top = ev.clientY + 'px';

                // 1 ikon bulan sabit & bintang utama
                const bulan = document.createElement('span');
                bulan.className = 'pb-spark-moon';
                bulan.innerHTML = '<svg viewBox="0 0 28 28" width="22" height="22"><path d="M16.2 3.8C10.4 4.6 6.2 9.9 7 15.8c.7 5.8 6 10 11.9 9.3 2.2-.3 4.2-1.2 5.8-2.5-2 .6-4.1.5-6.1-.3-4.4-1.7-6.6-6.6-4.9-11 1-2.5 3-4.3 5.4-5.2-.9-1-1.9-1.8-2.9-2.3z" fill="#00753A" stroke="#ffffff" stroke-width="1"/><polygon points="20.8,6.5 21.8,9 24.4,9.2 22.4,11 23,13.6 20.8,12.2 18.6,13.6 19.2,11 17.2,9.2 19.8,9" fill="#12211A" stroke="#ffffff" stroke-width="0.6"/></svg>';
                burst.appendChild(bulan);

                // 8 spark bintang & titik kecil memancar keluar
                const jumlah = 8;
                for (let i = 0; i < jumlah; i++) {
                    const sudut = ((Math.PI * 2) / jumlah) * i + (Math.random() - 0.5) * 0.45;
                    const jarak = 22 + Math.random() * 26;
                    const dx = Math.round(Math.cos(sudut) * jarak);
                    const dy = Math.round(Math.sin(sudut) * jarak - 6);
                    const ukuran = 7 + Math.round(Math.random() * 5);
                    const warna = warnaSpark[i % warnaSpark.length];

                    const sp = document.createElement('span');
                    sp.className = 'pb-spark-star';
                    sp.style.setProperty('--dx', dx + 'px');
                    sp.style.setProperty('--dy', dy + 'px');
                    sp.style.setProperty('--rot', Math.round((Math.random() - 0.5) * 140) + 'deg');
                    sp.style.animationDelay = (i * 14) + 'ms';
                    if (i % 2 === 0) {
                        sp.innerHTML = `<svg viewBox="0 0 16 16" width="${ukuran}" height="${ukuran}"><polygon points="8,0.5 9.8,6.2 15.5,8 9.8,9.8 8,15.5 6.2,9.8 0.5,8 6.2,6.2" fill="${warna}"/></svg>`;
                    } else {
                        sp.innerHTML = `<svg viewBox="0 0 10 10" width="${Math.max(5, ukuran - 3)}" height="${Math.max(5, ukuran - 3)}"><circle cx="5" cy="5" r="4" fill="${warna}"/></svg>`;
                    }
                    burst.appendChild(sp);
                }

                document.body.appendChild(burst);
                setTimeout(() => burst.remove(), 850);
            }, { passive: true });
        }
    })();
</script>
@endsection
