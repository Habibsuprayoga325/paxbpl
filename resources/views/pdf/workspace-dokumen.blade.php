@php
    $layout = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
    $fontSize = max(8, min(16, (int) ($layout['font_size'] ?? 11)));
    $lineHeight = max(1.0, min(3.0, (float) ($layout['line_height'] ?? 1.5)));
    $gutter = round(max(0.0, min(30.0, (float) ($layout['gutter'] ?? 0))), 1);
    $gutterPos = ($layout['gutter_pos'] ?? 'left') === 'top' ? 'top' : 'left';
    $mTop = round(max(2.0, min(60.0, (float) ($layout['margin_top'] ?? 18))) + ($gutterPos === 'top' ? $gutter : 0), 1);
    $mRight = round(max(2.0, min(60.0, (float) ($layout['margin_right'] ?? 20))), 1);
    $mBottom = round(max(2.0, min(60.0, (float) ($layout['margin_bottom'] ?? 18))), 1);
    $mLeft = round(max(2.0, min(60.0, (float) ($layout['margin_left'] ?? 20))) + ($gutterPos === 'left' ? $gutter : 0), 1);

    $fontStack = match ($layout['font_family'] ?? 'serif') {
        'bookman' => "'Bookman Old Style', Georgia, DejaVu Serif, serif",
        'times' => "Times-Roman, Georgia, DejaVu Serif, serif",
        'tahoma', 'sans', 'arial', 'calibri' => "'Tahoma', DejaVu Sans, sans-serif",
        'mono' => 'DejaVu Sans Mono, monospace',
        default => "'Georgia', DejaVu Serif, serif",
    };
    $headerFontStack = match ($hf['header_font_family'] ?? 'sans') {
        'bookman' => "'Bookman Old Style', Georgia, DejaVu Serif, serif",
        'serif' => "'Georgia', DejaVu Serif, serif",
        'times' => "Times-Roman, Georgia, DejaVu Serif, serif",
        default => "'Tahoma', DejaVu Sans, sans-serif",
    };

    $fontUrl = static fn (string $rel): string => 'file:///'.str_replace('\\', '/', public_path($rel));
    $punyaBookman = is_file(public_path('fonts/bookman/BOOKOS.TTF'));
    $punyaGeorgia = is_file(public_path('fonts/georgia/georgia.ttf'));
    $punyaTahoma = is_file(public_path('fonts/tahoma/tahoma.ttf'));

    $headerTitleSize = max(10, min(20, (int) ($hf['header_font_size'] ?? 14))) - 1;
    $headerColor = preg_match('/^#[0-9a-fA-F]{3,6}$/', (string) ($hf['header_color'] ?? ''))
        ? (string) $hf['header_color']
        : '#0B3B21';
    $logoW = max(28, min(180, (int) ($hf['logo_width'] ?? 58)));
    $logoH = max(28, min(180, (int) ($hf['logo_height'] ?? 58)));
    $logoFit = is_array($hf['logo_fit'] ?? null) ? $hf['logo_fit'] : ['w' => $logoW, 'h' => $logoH, 'pad_x' => 0];
    $logoX = max(-260, min(540, (int) ($hf['logo_x'] ?? 0)));
    $logoY = max(-140, min(280, (int) ($hf['logo_y'] ?? 0)));
    $logoZ = ((int) ($hf['logo_z'] ?? 10)) === 1 ? 1 : 10;

    $bismillahW = max(60, min(520, (int) ($hf['bismillah_width'] ?? 200)));
    $bismillahH = max(0, min(260, (int) ($hf['bismillah_height'] ?? 0)));
    $bismillahFit = is_array($hf['bismillah_fit'] ?? null) ? $hf['bismillah_fit'] : ['w' => $bismillahW, 'h' => $bismillahH, 'pad_x' => 0];
    $bismillahX = max(-300, min(300, (int) ($hf['bismillah_x'] ?? 0)));
    $bismillahY = max(-160, min(260, (int) ($hf['bismillah_y'] ?? 0)));
    $bismillahZ = ((int) ($hf['bismillah_z'] ?? 10)) === 1 ? 1 : 10;

    $garisGaya = (string) ($hf['garis_gaya'] ?? 'tebal_tipis');
    $garisAtasPx = max(1, min(8, (int) ($hf['garis_atas_px'] ?? 3)));
    $garisBawahPx = max(0, min(6, (int) ($hf['garis_bawah_px'] ?? 1)));
    $garisJarakPx = max(1, min(8, (int) ($hf['garis_jarak_px'] ?? 2)));
    $garisWarna = preg_match('/^#[0-9a-fA-F]{3,6}$/', (string) ($hf['garis_warna'] ?? ''))
        ? (string) $hf['garis_warna']
        : '#000000';
    $garisKiriPx = max(0, min(160, (int) ($hf['garis_kiri_px'] ?? 0)));
    $garisLebarPct = max(30, min(100, (int) ($hf['garis_lebar_pct'] ?? 100)));
    $kopHtml = trim((string) ($hf['kop_html'] ?? ''));
    $bodyHtml = (string) ($konten['body_html'] ?? '');
    $lampiranHtml = trim((string) ($konten['lampiran_html'] ?? ''));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @if($punyaBookman)
        @font-face { font-family: 'Bookman Old Style'; src: url('{{ $fontUrl('fonts/bookman/BOOKOS.TTF') }}') format('truetype'); font-weight: normal; font-style: normal; }
        @if(is_file(public_path('fonts/bookman/BOOKOSB.TTF')))
        @font-face { font-family: 'Bookman Old Style'; src: url('{{ $fontUrl('fonts/bookman/BOOKOSB.TTF') }}') format('truetype'); font-weight: bold; font-style: normal; }
        @endif
        @if(is_file(public_path('fonts/bookman/BOOKOSI.TTF')))
        @font-face { font-family: 'Bookman Old Style'; src: url('{{ $fontUrl('fonts/bookman/BOOKOSI.TTF') }}') format('truetype'); font-weight: normal; font-style: italic; }
        @endif
        @if(is_file(public_path('fonts/bookman/BOOKOSBI.TTF')))
        @font-face { font-family: 'Bookman Old Style'; src: url('{{ $fontUrl('fonts/bookman/BOOKOSBI.TTF') }}') format('truetype'); font-weight: bold; font-style: italic; }
        @endif
        @endif

        @if($punyaGeorgia)
        @font-face { font-family: 'Georgia'; src: url('{{ $fontUrl('fonts/georgia/georgia.ttf') }}') format('truetype'); font-weight: normal; font-style: normal; }
        @if(is_file(public_path('fonts/georgia/georgiab.ttf')))
        @font-face { font-family: 'Georgia'; src: url('{{ $fontUrl('fonts/georgia/georgiab.ttf') }}') format('truetype'); font-weight: bold; font-style: normal; }
        @endif
        @if(is_file(public_path('fonts/georgia/georgiai.ttf')))
        @font-face { font-family: 'Georgia'; src: url('{{ $fontUrl('fonts/georgia/georgiai.ttf') }}') format('truetype'); font-weight: normal; font-style: italic; }
        @endif
        @if(is_file(public_path('fonts/georgia/georgiaz.ttf')))
        @font-face { font-family: 'Georgia'; src: url('{{ $fontUrl('fonts/georgia/georgiaz.ttf') }}') format('truetype'); font-weight: bold; font-style: italic; }
        @endif
        @endif

        @if($punyaTahoma)
        @font-face { font-family: 'Tahoma'; src: url('{{ $fontUrl('fonts/tahoma/tahoma.ttf') }}') format('truetype'); font-weight: normal; font-style: normal; }
        @if(is_file(public_path('fonts/tahoma/tahomabd.ttf')))
        @font-face { font-family: 'Tahoma'; src: url('{{ $fontUrl('fonts/tahoma/tahomabd.ttf') }}') format('truetype'); font-weight: bold; font-style: normal; }
        @endif
        @endif

        @page { margin: {{ $mTop }}mm {{ $mRight }}mm {{ $mBottom }}mm {{ $mLeft }}mm; }
        * { box-sizing: border-box; }
        body {
            font-family: {{ $fontStack }};
            font-size: {{ $fontSize }}pt;
            color: #141A17;
            line-height: {{ $lineHeight }};
            margin: 0;
            padding: 0;
        }
        .kop {
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop table td { border: 0; padding: 0; }
        .kop-rich { font-family: {{ $headerFontStack }}; position: relative; z-index: 5; line-height: 1.35; }
        .kop-rich p { margin: 0 0 2px; }
        .kop-title { font-family: {{ $headerFontStack }}; font-size: {{ $headerTitleSize }}px; font-weight: bold; color: {{ $headerColor }}; text-align: center; }
        .kop-sub { font-family: {{ $headerFontStack }}; font-size: 10.5px; font-weight: bold; text-align: center; }
        .kop-addr { font-family: {{ $headerFontStack }}; font-size: 8.5px; color: #526058; text-align: center; margin-top: 2px; }
        .kop-divider { margin-top: 6px; margin-left: {{ $garisKiriPx }}px; width: {{ $garisLebarPct }}%; }
        .kop-divider-top { border-top: {{ $garisAtasPx }}px solid {{ $garisWarna }}; height: 0; }
        .kop-divider-bot { border-top: {{ $garisBawahPx }}px solid {{ $garisWarna }}; margin-top: {{ $garisJarakPx }}px; height: 0; }

        .bismillah { text-align: center; margin: 6px 0 10px; }
        .bismillah img {
            position: relative;
            left: {{ $bismillahX }}px;
            top: {{ $bismillahY }}px;
            z-index: {{ $bismillahZ }};
            width: {{ $bismillahFit['w'] }}px;
            height: {{ $bismillahFit['h'] > 0 ? $bismillahFit['h'].'px' : 'auto' }};
            max-width: 100%;
        }
        .bismillah-teks { font-size: 13px; font-style: italic; font-weight: bold; color: #141A17; }

        .ws-rich p { margin: 4px 0 6px; }
        .ws-rich h1 { font-size: {{ $fontSize + 4 }}pt; font-weight: bold; margin: 10px 0 6px; }
        .ws-rich h2 { font-size: {{ $fontSize + 2 }}pt; font-weight: bold; margin: 10px 0 5px; }
        .ws-rich h3 {
            font-family: 'Tahoma', DejaVu Sans, sans-serif;
            font-size: {{ $fontSize }}pt;
            color: #0B3B21;
            border-bottom: 1px solid #CBD4CF;
            padding-bottom: 3px;
            margin: 12px 0 6px;
        }
        .ws-rich blockquote, .ws-rich .ws-callout {
            border-left: 3px solid #456086;
            background: #F4F7FA;
            padding: 8px 12px;
            margin: 8px 0;
        }
        .ws-rich ul, .ws-rich ol { margin: 4px 0 8px 22px; padding: 0; }
        .ws-rich li { margin-bottom: 3px; font-family: inherit; }
        .ws-rich ol.ws-list-paren { list-style-type: none; counter-reset: wsparen; margin-left: 16px; }
        .ws-rich ol.ws-list-paren > li { counter-increment: wsparen; }
        .ws-rich ol.ws-list-paren > li::before { content: counter(wsparen) ") "; font-weight: normal; font-family: inherit; margin-right: 4px; }
        .ws-rich ul.ws-list-dash { list-style-type: none; margin-left: 16px; }
        .ws-rich ul.ws-list-dash > li::before { content: "\2014  "; font-family: inherit; }
        .ws-rich .ws-eq {
            font-family: 'Georgia', DejaVu Serif, serif; font-style: italic;
            padding: 1px 4px; background: #F7FAF8; border-radius: 3px; display: inline-block;
        }
        .ws-rich .ws-eq-frac { display: inline-block; vertical-align: middle; text-align: center; font-style: normal; margin: 0 2px; }
        .ws-rich .ws-eq-num { display: block; border-bottom: 1px solid #141A17; padding: 0 3px; font-size: 0.88em; line-height: 1.1; }
        .ws-rich .ws-eq-den { display: block; padding: 1px 3px 0; font-size: 0.88em; line-height: 1.1; }
        .ws-rich .ws-toc {
            border: 1px solid #CBD4CF; background: #FAFCFB; padding: 10px 14px; margin: 8px 0 12px;
        }
        .ws-rich .ws-cover {
            text-align: center; padding: 48px 24px 36px; border: 2px double #0B3B21; margin: 8px 0 12px;
        }
        .ws-rich img { max-width: 100%; height: auto; }
        .ws-rich table { width: 100%; border-collapse: collapse; margin: 4px 0 8px; }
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
            background: #EAEFF6;
            color: #24344B;
            font-family: 'Tahoma', DejaVu Sans, sans-serif;
            font-weight: bold;
        }

        .page-break, .ws-rich hr.ws-page-break { page-break-before: always; border: 0; height: 0; margin: 0; }
    </style>
</head>
<body>
    {{-- HEADER TERKUNCI (KOP SURAT RICH-TEXT + LOGO RASIO PROPORSI ASLI + GARIS KOP & BISMILLAH) --}}
    @if(! empty($hf['tampilkan_kop']))
        <div class="kop">
            <table>
                <tr>
                    <td style="width: {{ $logoW + 14 }}px; vertical-align: middle;">
                        @if(! empty($hf['logo_base64']))
                            <img src="{{ $hf['logo_base64'] }}"
                                 style="position: relative; left: {{ $logoX }}px; top: {{ $logoY }}px; z-index: {{ $logoZ }}; margin-left: {{ $logoFit['pad_x'] }}px; width: {{ $logoFit['w'] }}px; height: {{ $logoFit['h'] }}px;">
                        @endif
                    </td>
                    <td style="vertical-align: middle;">
                        @if($kopHtml !== '')
                            <div class="kop-rich">{!! $kopHtml !!}</div>
                        @else
                            <div class="kop-title">{{ $hf['baris1'] }}</div>
                            <div class="kop-sub">{{ $hf['baris2'] }}</div>
                            <div class="kop-sub">{{ $hf['baris3'] }}</div>
                            <div class="kop-addr">{{ $hf['alamat'] }} &middot; {{ $hf['kontak'] }}</div>
                        @endif
                    </td>
                    <td style="width: {{ ! empty($hf['logo_kanan_base64']) ? ((int) ($hf['logo_kanan_width'] ?? 58) + 8) : min(24, $logoW) }}px; vertical-align: middle; text-align: right;">
                        @if(! empty($hf['logo_kanan_base64']))
                            <img src="{{ $hf['logo_kanan_base64'] }}" alt="Logo Kanan" style="width: {{ (int) ($hf['logo_kanan_width'] ?? 58) }}px; height: auto; max-height: {{ (int) ($hf['logo_kanan_height'] ?? 58) }}px;">
                        @endif
                    </td>
                </tr>
            </table>
            @if($garisGaya !== 'tanpa')
                <div class="kop-divider">
                    @if($garisGaya === 'tebal_tipis')
                        <div class="kop-divider-top"></div>
                        @if($garisBawahPx > 0)<div class="kop-divider-bot"></div>@endif
                    @elseif($garisGaya === 'ganda')
                        <div style="border-top: {{ max(1, $garisAtasPx) }}px double {{ $garisWarna }}; height: 0;"></div>
                    @else
                        <div class="kop-divider-top"></div>
                    @endif
                </div>
            @endif
        </div>
    @endif

    @if(! empty($hf['tampilkan_bismillah']) && in_array($jenis, ['sk_mot', 'sk_screener', 'surat_keputusan', 'surat_mandat', 'undangan', 'permohonan', 'pemberitahuan'], true))
        <div class="bismillah">
            @if(! empty($hf['bismillah_base64']))
                <img src="{{ $hf['bismillah_base64'] }}" alt="Bismillahirrahmanirrahim">
            @else
                <div class="bismillah-teks">Bismillahirrahmanirrahim</div>
            @endif
        </div>
    @endif

    {{-- ISI & FOOTER BEBAS DARI KANVAS WORD (TERMASUK TANGGAL, STEMPEL, & TTD) --}}
    <div class="ws-rich">{!! $bodyHtml !!}</div>

    {{-- HALAMAN LAMPIRAN DARI KANVAS WORD (BILA ADA) --}}
    @if($lampiranHtml !== '')
        <div class="page-break"></div>

        @if(! empty($hf['tampilkan_kop']))
            <div class="kop">
                <table>
                    <tr>
                        <td style="width: {{ $logoW + 14 }}px; vertical-align: middle;">
                            @if(! empty($hf['logo_base64']))
                                <img src="{{ $hf['logo_base64'] }}"
                                     style="position: relative; left: {{ $logoX }}px; top: {{ $logoY }}px; z-index: {{ $logoZ }}; margin-left: {{ $logoFit['pad_x'] }}px; width: {{ $logoFit['w'] }}px; height: {{ $logoFit['h'] }}px;">
                            @endif
                        </td>
                        <td style="vertical-align: middle;">
                            @if($kopHtml !== '')
                                <div class="kop-rich">{!! $kopHtml !!}</div>
                            @else
                                <div class="kop-title">{{ $hf['baris1'] }}</div>
                                <div class="kop-sub">{{ $hf['baris2'] }}</div>
                                <div class="kop-sub">{{ $hf['baris3'] }}</div>
                                <div class="kop-addr">{{ $hf['alamat'] }} &middot; {{ $hf['kontak'] }}</div>
                            @endif
                        </td>
                        <td style="width: {{ min(24, $logoW) }}px;"></td>
                    </tr>
                </table>
                @if($garisGaya !== 'tanpa')
                    <div class="kop-divider">
                        @if($garisGaya === 'tebal_tipis')
                            <div class="kop-divider-top"></div>
                            @if($garisBawahPx > 0)<div class="kop-divider-bot"></div>@endif
                        @elseif($garisGaya === 'ganda')
                            <div style="border-top: {{ max(1, $garisAtasPx) }}px double {{ $garisWarna }}; height: 0;"></div>
                        @else
                            <div class="kop-divider-top"></div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <div class="ws-rich">{!! $lampiranHtml !!}</div>
    @endif
</body>
</html>
