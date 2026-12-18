@php
    $layout = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
    $fontSize = (int) ($layout['font_size'] ?? 11);
    $lineHeight = (float) ($layout['line_height'] ?? 1.5);
    $fontStack = ($layout['font_family'] ?? 'serif') === 'sans'
        ? 'DejaVu Sans, sans-serif'
        : 'DejaVu Serif, Georgia, serif';
    $bodyHtml = (string) ($konten['body_html'] ?? '');
    $lampiranHtml = trim((string) ($konten['lampiran_html'] ?? ''));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 18mm 20mm 18mm 20mm; }
        body {
            font-family: {{ $fontStack }};
            font-size: {{ $fontSize }}px;
            color: #141A17;
            line-height: {{ $lineHeight }};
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
        .bismillah img { max-height: 54px; max-width: {{ $hf['bismillah_width'] ?? 200 }}px; }
        .bismillah-teks { font-size: 12px; font-style: italic; font-weight: bold; color: #141A17; }

        .ws-rich p { margin: 4px 0 7px; }
        .ws-rich h1 { font-size: {{ $fontSize + 4 }}px; font-weight: bold; margin: 10px 0 6px; }
        .ws-rich h2 { font-size: {{ $fontSize + 2 }}px; font-weight: bold; margin: 10px 0 5px; }
        .ws-rich h3 {
            font-family: DejaVu Sans, sans-serif;
            font-size: {{ $fontSize }}px;
            color: #0B3B21;
            border-bottom: 1px solid #CBD4CF;
            padding-bottom: 3px;
            margin: 12px 0 6px;
        }
        .ws-rich ul, .ws-rich ol { margin: 4px 0 8px 20px; padding: 0; }
        .ws-rich li { margin-bottom: 3px; }
        .ws-rich table { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
        .ws-rich table.ws-diktum td, .ws-rich table.ws-meta td {
            border: none;
            padding: 3px 3px;
            vertical-align: top;
        }
        .ws-rich table.ws-table th, .ws-rich table.ws-table td,
        .ws-rich table:not(.ws-diktum):not(.ws-meta) th,
        .ws-rich table:not(.ws-diktum):not(.ws-meta) td {
            border: 1px solid #9AA8A0;
            padding: 5px 7px;
            text-align: left;
            vertical-align: top;
        }
        .ws-rich table.ws-table th,
        .ws-rich table:not(.ws-diktum):not(.ws-meta) th {
            background: #EBF4EE;
            color: #0B3B21;
            font-family: DejaVu Sans, sans-serif;
            font-weight: bold;
        }

        .salam { font-style: italic; font-weight: bold; margin: 14px 0 10px; }
        table.tgl-box { width: 255px; margin-left: auto; border-collapse: collapse; font-size: {{ max(10, $fontSize - 0.5) }}px; margin-bottom: 12px; }
        table.tgl-box td { padding: 1px 3px; vertical-align: top; }
        .tgl-garis { border-bottom: 1px solid #141A17; padding-bottom: 2px; }

        .pengurus-ttd { text-align: center; font-weight: bold; font-size: 10.5px; margin-bottom: 6px; }
        .ttd-wrap { position: relative; width: 100%; margin-top: 6px; }
        .stempel-tengah { position: absolute; left: 50%; top: 2px; margin-left: -{{ (int) round(($hf['stempel_width'] ?? 96) / 2) }}px; width: {{ $hf['stempel_width'] ?? 96 }}px; opacity: 0.85; }
        table.ttd-grid { width: 100%; border-collapse: collapse; }
        table.ttd-grid td { width: 50%; text-align: center; vertical-align: bottom; padding: 0 12px; }
        .ttd-img-box { height: {{ ($hf['ttd_height'] ?? 62) + 4 }}px; text-align: center; }
        .ttd-img-box img { max-height: {{ $hf['ttd_height'] ?? 62 }}px; max-width: 165px; }
        .ttd-nama { font-weight: bold; text-decoration: underline; font-size: 10.5px; }
        .ttd-jabatan { font-size: 10px; font-weight: bold; }

        .page-break, .ws-rich hr.ws-page-break { page-break-before: always; border: 0; height: 0; margin: 0; }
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

    {{-- ISI DOKUMEN DARI EDITOR ALA WORD (SUDAH DISANITASI) --}}
    <div class="ws-rich">{!! $bodyHtml !!}</div>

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

    {{-- HALAMAN 2: LAMPIRAN DARI EDITOR WORD (BILA ADA) --}}
    @if($lampiranHtml !== '')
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

        <div class="ws-rich">{!! $lampiranHtml !!}</div>
    @endif
</body>
</html>
