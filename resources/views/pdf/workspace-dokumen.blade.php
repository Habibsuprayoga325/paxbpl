<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 18mm 20mm 18mm 20mm; }
        body {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 11px;
            color: #141A17;
            line-height: 1.5;
            margin: 0;
        }
        .kop {
            border-bottom: 3px double #0B3B21;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop-title { font-family: DejaVu Sans, sans-serif; font-size: 13px; font-weight: bold; color: #0B3B21; text-align: center; }
        .kop-sub { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; font-weight: bold; text-align: center; }
        .kop-addr { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #526058; text-align: center; margin-top: 2px; }

        .bismillah { text-align: center; margin: 4px 0 10px; }
        .bismillah img { max-height: 44px; max-width: 240px; }
        .bismillah-teks { font-size: 12px; font-style: italic; font-weight: bold; color: #141A17; }

        .judul-sk { text-align: center; font-size: 13px; font-weight: bold; letter-spacing: 2px; margin-bottom: 2px; }
        .sub-instansi { text-align: center; font-size: 10.5px; font-weight: bold; margin-bottom: 4px; }
        .nomor-dok { text-align: center; font-size: 10.5px; margin-bottom: 8px; }
        .tentang-lbl { text-align: center; font-size: 10.5px; margin-bottom: 2px; }
        .tentang-isi { text-align: center; font-size: 11px; font-weight: bold; margin: 0 auto 12px; width: 92%; }
        .paragraf { text-align: justify; margin: 6px 0 10px; }

        table.diktum { width: 100%; border-collapse: collapse; margin: 4px 0 8px; }
        table.diktum td { vertical-align: top; padding: 3px 2px; text-align: justify; }
        table.diktum td.lbl { width: 115px; font-weight: bold; text-align: left; }
        table.diktum td.colon { width: 14px; text-align: center; }

        .memutuskan { text-align: center; font-weight: bold; letter-spacing: 2px; margin: 10px 0 6px; font-size: 11.5px; }

        table.meta { width: 100%; border-collapse: collapse; margin: 8px 0 12px; }
        table.meta td, table.meta th { padding: 4px 6px; vertical-align: top; text-align: left; }
        table.meta.bordered th, table.meta.bordered td { border: 1px solid #CBD4CF; font-size: 10px; }
        table.meta.bordered th { background: #EBF4EE; color: #0B3B21; width: 165px; }

        h2.bagian { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 12px 0 6px; }

        .salam { font-style: italic; font-weight: bold; margin: 14px 0 10px; }
        table.tgl-box { width: 250px; margin-left: auto; border-collapse: collapse; font-size: 10.5px; margin-bottom: 12px; }
        table.tgl-box td { padding: 1px 3px; vertical-align: top; }
        .tgl-garis { border-bottom: 1px solid #141A17; padding-bottom: 2px; }

        .pengurus-ttd { text-align: center; font-weight: bold; font-size: 10.5px; margin-bottom: 6px; }
        .ttd-wrap { position: relative; width: 100%; margin-top: 6px; }
        .stempel-tengah { position: absolute; left: 50%; top: 2px; margin-left: -46px; width: 92px; opacity: 0.85; }
        table.ttd-grid { width: 100%; border-collapse: collapse; }
        table.ttd-grid td { width: 50%; text-align: center; vertical-align: bottom; padding: 0 12px; }
        .ttd-img-box { height: 64px; text-align: center; }
        .ttd-img-box img { max-height: 60px; max-width: 150px; }
        .ttd-nama { font-weight: bold; text-decoration: underline; font-size: 10.5px; }
        .ttd-jabatan { font-size: 10px; font-weight: bold; }

        .page-break { page-break-before: always; }
        table.lampiran { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 10px; }
        table.lampiran th, table.lampiran td { border: 1px solid #9AA8A0; padding: 5px 8px; text-align: left; vertical-align: top; }
        table.lampiran th { background: #EBF4EE; color: #0B3B21; font-family: DejaVu Sans, sans-serif; font-weight: bold; }
    </style>
</head>
<body>
    {{-- HEADER TERKUNCI --}}
    @if(! empty($hf['tampilkan_kop']))
        <div class="kop">
            <table>
                <tr>
                    <td style="width: 64px;">
                        @if(! empty($hf['logo_base64']))
                            <img src="{{ $hf['logo_base64'] }}" style="width: 56px; height: 56px;">
                        @endif
                    </td>
                    <td>
                        <div class="kop-title">{{ $hf['baris1'] }}</div>
                        <div class="kop-sub">{{ $hf['baris2'] }}</div>
                        <div class="kop-sub">{{ $hf['baris3'] }}</div>
                        <div class="kop-addr">{{ $hf['alamat'] }} &middot; {{ $hf['kontak'] }}</div>
                    </td>
                    <td style="width: 64px;"></td>
                </tr>
            </table>
        </div>
    @endif

    @if(! empty($hf['tampilkan_bismillah']) && in_array($jenis, ['sk_mot', 'sk_screener', 'surat_mandat'], true))
        <div class="bismillah">
            @if(! empty($hf['bismillah_base64']))
                <img src="{{ $hf['bismillah_base64'] }}" alt="Bismillahirrahmanirrahim">
            @else
                <div class="bismillah-teks">Bismillahirrahmanirrahim</div>
            @endif
        </div>
    @endif

    {{-- ISI DOKUMEN SESUAI JENIS --}}
    @if(in_array($jenis, ['sk_mot', 'sk_screener'], true))
        <div class="judul-sk">{{ $konten['judul_dokumen'] ?? 'SURAT KEPUTUSAN' }}</div>
        <div class="sub-instansi">{{ $konten['sub_instansi'] ?? '' }}</div>
        <div class="nomor-dok">Nomor : {{ $konten['nomor'] ?? '-' }}</div>
        <div class="tentang-lbl">Tentang:</div>
        <div class="tentang-isi">{{ $konten['tentang'] ?? '' }}</div>

        <p class="paragraf">{{ $konten['pembuka'] ?? '' }}</p>

        <table class="diktum">
            <tr>
                <td class="lbl">MENIMBANG</td>
                <td class="colon">:</td>
                <td>{!! nl2br(e($konten['menimbang'] ?? '-')) !!}</td>
            </tr>
            <tr>
                <td class="lbl">MENGINGAT</td>
                <td class="colon">:</td>
                <td>{!! nl2br(e($konten['mengingat'] ?? '-')) !!}</td>
            </tr>
            <tr>
                <td class="lbl">MEMPERHATIKAN</td>
                <td class="colon">:</td>
                <td>{!! nl2br(e($konten['memperhatikan'] ?? '-')) !!}</td>
            </tr>
        </table>

        <div class="memutuskan">MEMUTUSKAN</div>

        <table class="diktum">
            <tr>
                <td class="lbl">MENETAPKAN</td>
                <td class="colon">:</td>
                <td>{!! nl2br(e($konten['menetapkan'] ?? '-')) !!}</td>
            </tr>
        </table>
    @elseif($jenis === 'surat_mandat')
        <div class="judul-sk" style="text-decoration: underline;">{{ $konten['judul_dokumen'] ?? 'SURAT MANDAT' }}</div>
        <div class="sub-instansi">{{ $konten['sub_instansi'] ?? '' }}</div>
        <div class="nomor-dok">Nomor : {{ $konten['nomor'] ?? '-' }}</div>

        <p class="paragraf">{{ $konten['pembuka'] ?? '' }}</p>

        <table class="meta">
            <tr><td style="width: 155px;"><strong>Nama Lengkap</strong></td><td style="width: 14px;">:</td><td><strong>{{ $konten['nama_kader'] ?? '-' }}</strong></td></tr>
            <tr><td><strong>Komisariat</strong></td><td>:</td><td>{{ $konten['komisariat'] ?? '-' }}</td></tr>
            <tr><td><strong>Asal Kampus / NIM</strong></td><td>:</td><td>{{ $konten['kampus'] ?? '-' }}</td></tr>
            <tr><td><strong>Jenjang Pelatihan</strong></td><td>:</td><td>{{ $konten['jenjang'] ?? '-' }}</td></tr>
            <tr><td><strong>Penyelenggara</strong></td><td>:</td><td>{{ $konten['penyelenggara'] ?? '-' }}</td></tr>
            <tr><td><strong>Tanggal Pelaksanaan</strong></td><td>:</td><td>{{ $konten['tanggal_kegiatan'] ?? '-' }}</td></tr>
        </table>

        <p class="paragraf">{!! nl2br(e($konten['isi_mandat'] ?? '')) !!}</p>
        <p class="paragraf">{!! nl2br(e($konten['penutup'] ?? '')) !!}</p>
    @else
        {{-- BERITA ACARA --}}
        <div class="judul-sk" style="text-decoration: underline;">{{ $konten['judul_dokumen'] ?? 'BERITA ACARA' }}</div>
        <div class="sub-instansi">{{ $konten['sub_instansi'] ?? '' }}</div>
        @if(! empty($konten['nomor']) && $konten['nomor'] !== '-')
            <div class="nomor-dok">Nomor : {{ $konten['nomor'] }}</div>
        @endif

        <table class="meta bordered">
            <tr><th>Jenis Kegiatan</th><td>{{ $konten['jenis_kegiatan'] ?? '-' }}</td></tr>
            <tr><th>Nama Kegiatan</th><td><strong>{{ $konten['nama_kegiatan'] ?? '-' }}</strong></td></tr>
            <tr><th>Hari / Tanggal &amp; Waktu</th><td>{{ $konten['tanggal_waktu'] ?? '-' }}</td></tr>
            <tr><th>Tempat</th><td>{{ $konten['tempat'] ?? '-' }}</td></tr>
            <tr><th>Penyelenggara</th><td>{{ $konten['penyelenggara'] ?? '-' }}</td></tr>
            @if(! empty($konten['pemateri_pimpinan']) && $konten['pemateri_pimpinan'] !== '-')
                <tr><th>Pemateri / Pimpinan</th><td>{{ $konten['pemateri_pimpinan'] }}</td></tr>
            @endif
            @if(! empty($konten['notulis']) && $konten['notulis'] !== '-')
                <tr><th>Notulis</th><td>{{ $konten['notulis'] }}</td></tr>
            @endif
        </table>

        <h2 class="bagian">Ringkasan &amp; Pembahasan</h2>
        <p class="paragraf">{!! nl2br(e($konten['ringkasan'] ?? '-')) !!}</p>

        @if(! empty($konten['poin_penting']))
            <h2 class="bagian">Poin Penting</h2>
            <p class="paragraf">{!! nl2br(e($konten['poin_penting'])) !!}</p>
        @endif

        @if(! empty($konten['tindak_lanjut']))
            <h2 class="bagian">Tindak Lanjut</h2>
            <p class="paragraf">{!! nl2br(e($konten['tindak_lanjut'])) !!}</p>
        @endif

        @if(! empty($konten['hadir_lainnya']))
            <h2 class="bagian">Keterangan &amp; Peserta Lainnya</h2>
            <p class="paragraf">{!! nl2br(e($konten['hadir_lainnya'])) !!}</p>
        @endif
    @endif

    {{-- FOOTER TERKUNCI (PENGESAHAN, STEMPEL, & TANDA TANGAN) --}}
    <div class="salam">{{ $hf['salam_penutup'] ?? 'Billahittaufiq wal hidayah' }}</div>

    <table class="tgl-box">
        <tr>
            <td style="width: 92px;">Ditetapkan di</td>
            <td style="width: 10px;">:</td>
            <td>{{ $konten['tempat_tetap'] ?? $hf['tempat_default'] ?? 'Bekasi' }}</td>
        </tr>
        <tr>
            <td>Pada Tanggal</td>
            <td>:</td>
            <td class="tgl-garis">{{ $konten['tanggal_hijriah'] ?? '1448 H' }}</td>
        </tr>
        <tr>
            <td></td>
            <td></td>
            <td>{{ $konten['tanggal_masehi'] ?? now()->translatedFormat('d F Y').' M' }}</td>
        </tr>
    </table>

    <div class="pengurus-ttd">
        PENGURUS<br>
        {{ $hf['penandatangan_instansi'] ?? 'BADAN PENGELOLA LATIHAN HMI CABANG (P) KABUPATEN BEKASI' }}
    </div>

    <div class="ttd-wrap">
        @if(! empty($hf['stempel_base64']))
            <img src="{{ $hf['stempel_base64'] }}" class="stempel-tengah" alt="Stempel">
        @endif
        <table class="ttd-grid">
            <tr>
                <td>
                    <div class="ttd-img-box">
                        @if(! empty($hf['ttd_ketua_base64']))
                            <img src="{{ $hf['ttd_ketua_base64'] }}" alt="TTD Ketua Umum">
                        @endif
                    </div>
                    <div class="ttd-nama">{{ $hf['ketua_nama'] ?? 'KETUA UMUM' }}</div>
                    <div class="ttd-jabatan">{{ $hf['ketua_jabatan'] ?? 'KETUA UMUM' }}</div>
                </td>
                <td>
                    <div class="ttd-img-box">
                        @if(! empty($hf['ttd_sekretaris_base64']))
                            <img src="{{ $hf['ttd_sekretaris_base64'] }}" alt="TTD Sekretaris Umum">
                        @endif
                    </div>
                    <div class="ttd-nama">{{ $hf['sekretaris_nama'] ?? 'SEKRETARIS UMUM' }}</div>
                    <div class="ttd-jabatan">{{ $hf['sekretaris_jabatan'] ?? 'SEKRETARIS UMUM' }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- HALAMAN 2: LAMPIRAN TABEL (UNTUK SK MOT, SK SCREENER, & BERITA ACARA) --}}
    @php
        $lampiranRows = is_array($konten['lampiran_rows'] ?? null) ? $konten['lampiran_rows'] : [];
    @endphp
    @if(count($lampiranRows) > 0 && in_array($jenis, ['sk_mot', 'sk_screener', 'berita_acara'], true))
        <div class="page-break"></div>

        @if(! empty($hf['tampilkan_kop']))
            <div class="kop">
                <table>
                    <tr>
                        <td style="width: 58px;">
                            @if(! empty($hf['logo_base64']))
                                <img src="{{ $hf['logo_base64'] }}" style="width: 50px; height: 50px;">
                            @endif
                        </td>
                        <td>
                            <div class="kop-title">{{ $hf['baris1'] }}</div>
                            <div class="kop-sub">{{ $hf['baris2'] }}</div>
                            <div class="kop-sub">{{ $hf['baris3'] }}</div>
                            <div class="kop-addr">{{ $hf['alamat'] }} &middot; {{ $hf['kontak'] }}</div>
                        </td>
                        <td style="width: 58px;"></td>
                    </tr>
                </table>
            </div>
        @endif

        <p style="font-weight: bold; margin-bottom: 4px;">Lampiran</p>
        <p style="margin-top: 0; margin-bottom: 10px;">{{ $konten['lampiran_judul'] ?? 'Daftar Lampiran:' }}</p>

        @if(in_array($jenis, ['sk_mot', 'sk_screener'], true))
            <table class="lampiran">
                <thead>
                    <tr>
                        <th style="width: 38px;">No</th>
                        <th>Nama</th>
                        <th style="width: 190px;">Jabatan / Peran</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lampiranRows as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}.</td>
                            <td>{{ $row['nama'] ?? '-' }}</td>
                            <td>{{ $row['peran'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <table class="lampiran">
                <thead>
                    <tr>
                        <th style="width: 34px;">No</th>
                        <th>Nama</th>
                        <th style="width: 115px;">Konfirmasi / NIM</th>
                        <th style="width: 120px;">Status / Nilai</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lampiranRows as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}.</td>
                            <td>{{ $row['nama'] ?? '-' }}</td>
                            <td>{{ $row['kolom2'] ?? '-' }}</td>
                            <td>{{ $row['kolom3'] ?? '-' }}</td>
                            <td>{{ $row['catatan'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif
</body>
</html>
