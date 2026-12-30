@php
    $layout = is_array($konten['layout'] ?? null) ? $konten['layout'] : [];
    $rtStyle = is_array($konten['rt_style'] ?? null) ? $konten['rt_style'] : [];
    $isiStyle = is_array($rtStyle['isi'] ?? null) ? $rtStyle['isi'] : [];
    $fontSize = round(max(8.0, min(16.0, (float) ($layout['font_size'] ?? 11))), 1);
    $judulSize = round(max(10.0, min(20.0, (float) ($layout['judul_size'] ?? ($fontSize + 2)))), 1);
    $lineHeight = max(1.0, min(3.0, (float) ($layout['line_height'] ?? 1.5)));
    $paraAlign = in_array((string) ($layout['align'] ?? 'justify'), ['justify', 'left'], true) ? (string) ($layout['align'] ?? 'justify') : 'justify';
    $paraIndentCm = round(max(0.0, min(3.0, (float) ($layout['indent_cm'] ?? 0))), 2);
    $paraBeforePt = isset($isiStyle['before']) && is_numeric($isiStyle['before']) ? round(max(0.0, min(72.0, (float) $isiStyle['before'])) * 2) / 2 : 0.0;
    $paraGapPt = isset($isiStyle['after']) && is_numeric($isiStyle['after'])
        ? round(max(0.0, min(72.0, (float) $isiStyle['after'])) * 2) / 2
        : round(max(0.0, min(24.0, (float) ($layout['gap_pt'] ?? 6))) * 2) / 2;
    $isiFontSizePt = isset($isiStyle['size']) && is_numeric($isiStyle['size']) ? round(max(6.0, min(40.0, (float) $isiStyle['size'])), 1) : null;
    $isiColorHex = isset($isiStyle['color']) && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $isiStyle['color']) ? (string) $isiStyle['color'] : null;
    $bismTopPt = isset($jenisDef['jarak_naskah']['bismillah']) && is_numeric($jenisDef['jarak_naskah']['bismillah'])
        ? round(max(0.0, min(36.0, (float) $jenisDef['jarak_naskah']['bismillah'])) * 2) / 2
        : 2.0;
    $pakaiKopTampil = (isset($pakaiKop) ? (bool) $pakaiKop : true) && ! empty($hf['tampilkan_kop']);
    $bismSizePt = max(10, min(60, (int) ($hf['bismillah_size_pt'] ?? 22)));
    $gutter = round(max(0.0, min(30.0, (float) ($layout['gutter'] ?? 0))), 1);
    $gutterPos = ($layout['gutter_pos'] ?? 'left') === 'top' ? 'top' : 'left';
    $mUnit = strtolower((string) ($layout['margin_unit'] ?? 'mm'));
    $toMm = static function ($raw, float $defaultMm) use ($mUnit): float {
        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return $defaultMm;
        }
        $v = (float) $raw;
        // Lindungi dokumen lama yang menyimpan satuan cm (<= 6) agar tidak terbaca 2 mm
        if ($mUnit === 'cm' && $v > 0 && $v <= 6.0) {
            $v *= 10.0;
        }

        return round(max(5.0, min(60.0, $v)), 1);
    };
    $mTop = round($toMm($layout['margin_top'] ?? null, 18.0) + ($gutterPos === 'top' ? $gutter : 0), 1);
    $mRight = $toMm($layout['margin_right'] ?? null, 20.0);
    $mBottom = $toMm($layout['margin_bottom'] ?? null, 18.0);
    $mLeft = round($toMm($layout['margin_left'] ?? null, 20.0) + ($gutterPos === 'left' ? $gutter : 0), 1);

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
    $logoLeftMeta = is_array($hf['logo_left_meta'] ?? null) ? $hf['logo_left_meta'] : [];
    $logoRightMeta = is_array($hf['logo_right_meta'] ?? null) ? $hf['logo_right_meta'] : [];
    $logoWrapL = (string) ($logoLeftMeta['wrap'] ?? 'inline');
    $logoWrapR = (string) ($logoRightMeta['wrap'] ?? 'inline');
    $logoW = ! empty($logoLeftMeta['w'])
        ? max(12, min(380, (int) round(((float) $logoLeftMeta['w']) * 37.795)))
        : max(28, min(180, (int) ($hf['logo_width'] ?? 58)));
    $logoH = ! empty($logoLeftMeta['h'])
        ? max(12, min(380, (int) round(((float) $logoLeftMeta['h']) * 37.795)))
        : max(28, min(180, (int) ($hf['logo_height'] ?? 58)));
    $logoFit = is_array($hf['logo_fit'] ?? null) ? $hf['logo_fit'] : ['w' => $logoW, 'h' => $logoH, 'pad_x' => 0];
    $logoX = isset($logoLeftMeta['x'])
        ? max(-380, min(680, (int) round(((float) $logoLeftMeta['x']) * 37.795)))
        : max(-260, min(540, (int) ($hf['logo_x'] ?? 0)));
    $logoY = isset($logoLeftMeta['y'])
        ? max(-300, min(380, (int) round(((float) $logoLeftMeta['y']) * 37.795)))
        : max(-140, min(280, (int) ($hf['logo_y'] ?? 0)));
    $logoZ = $logoWrapL === 'behind' ? 0 : (((int) ($hf['logo_z'] ?? 10)) === 1 ? 1 : 10);

    $logoRW = ! empty($logoRightMeta['w'])
        ? max(12, min(380, (int) round(((float) $logoRightMeta['w']) * 37.795)))
        : max(28, min(180, (int) ($hf['logo_kanan_width'] ?? 58)));
    $logoRH = ! empty($logoRightMeta['h'])
        ? max(12, min(380, (int) round(((float) $logoRightMeta['h']) * 37.795)))
        : max(28, min(180, (int) ($hf['logo_kanan_height'] ?? 58)));
    $logoRFit = is_array($hf['logo_right_fit'] ?? null) ? $hf['logo_right_fit'] : ['w' => $logoRW, 'h' => $logoRH, 'pad_x' => 0];
    $logoRX = isset($logoRightMeta['x']) ? max(-380, min(680, (int) round(((float) $logoRightMeta['x']) * 37.795))) : 0;
    $logoRY = isset($logoRightMeta['y']) ? max(-300, min(380, (int) round(((float) $logoRightMeta['y']) * 37.795))) : 0;
    $logoRZ = $logoWrapR === 'behind' ? 0 : 10;

    $bismShow = array_key_exists('bismillah_show', $hf) ? (bool) $hf['bismillah_show'] : ! empty($hf['tampilkan_bismillah']);
    $bismillahW = ! empty($hf['bismillah_width_cm'])
        ? max(60, min(560, (int) round(((float) $hf['bismillah_width_cm']) * 37.795)))
        : max(60, min(520, (int) ($hf['bismillah_width'] ?? 200)));
    $bismillahH = max(0, min(260, (int) ($hf['bismillah_height'] ?? 0)));
    $bismillahFit = is_array($hf['bismillah_fit'] ?? null) ? $hf['bismillah_fit'] : ['w' => $bismillahW, 'h' => $bismillahH, 'pad_x' => 0];
    $bismillahX = max(-300, min(300, (int) ($hf['bismillah_x'] ?? 0)));
    $bismillahY = max(-160, min(260, (int) ($hf['bismillah_y'] ?? 0)));
    $bismillahZ = ((int) ($hf['bismillah_z'] ?? 10)) === 1 ? 1 : 10;
    $barisInstansi = is_array($hf['baris_instansi'] ?? null) ? $hf['baris_instansi'] : [];

    $garisGaya = (string) ($hf['garis_gaya'] ?? 'tebal_tipis');
    $garisAtasPx = max(1, min(8, (int) ($hf['garis_atas_px'] ?? 3)));
    $garisBawahPx = max(0, min(6, (int) ($hf['garis_bawah_px'] ?? 1)));
    $garisJarakPx = max(1, min(8, (int) ($hf['garis_jarak_px'] ?? 2)));
    $garisWarna = preg_match('/^#[0-9a-fA-F]{3,6}$/', (string) ($hf['garis_warna'] ?? ''))
        ? (string) $hf['garis_warna']
        : '#000000';
    $garisKiriPx = max(0, min(450, (int) ($hf['garis_kiri_px'] ?? 0)));
    $garisLebarPct = max(10, min(100, (int) ($hf['garis_lebar_pct'] ?? 100)));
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
            font-family: {!! $fontStack !!};
            font-size: {{ $fontSize }}pt;
            color: #000000;
            line-height: {{ $lineHeight }};
            margin: 0;
            padding: 0;
        }
        .kop {
            padding-bottom: 0;
            margin-bottom: 0;
        }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop table td { border: 0; padding: 0; }
        .kop-rich { font-family: {!! $headerFontStack !!}; position: relative; z-index: 5; line-height: 1; }
        .kop-rich p { margin: 0; line-height: 1; }
        .kop-title { font-family: {!! $headerFontStack !!}; font-size: {{ $headerTitleSize }}px; font-weight: bold; color: {{ $headerColor }}; text-align: center; line-height: 1.05; }
        .kop-sub { font-family: {!! $headerFontStack !!}; font-size: 10.5px; font-weight: bold; text-align: center; line-height: 1.05; }
        .kop-addr { font-family: {!! $headerFontStack !!}; font-size: 8.5px; color: #526058; text-align: center; margin-top: 1pt; line-height: 1.05; }
        .kop-divider { margin-top: 3pt; margin-bottom: 2pt; margin-left: {{ $garisKiriPx }}px; width: {{ $garisLebarPct }}%; }
        .kop-divider-top { border-top: {{ $garisAtasPx }}px solid {{ $garisWarna }}; height: 0; }
        .kop-divider-bot { border-top: {{ $garisBawahPx }}px solid {{ $garisWarna }}; margin-top: {{ $garisJarakPx }}px; height: 0; }

        .bismillah { text-align: center; margin: {{ $bismTopPt }}pt 0 0; padding: 0; line-height: 1; }
        .bismillah img {
            display: block;
            margin: 0 auto;
            position: relative;
            left: {{ $bismillahX }}px;
            top: {{ $bismillahY }}px;
            z-index: {{ $bismillahZ }};
            width: {{ $bismillahFit['w'] }}px;
            height: {{ $bismillahFit['h'] > 0 ? $bismillahFit['h'].'px' : 'auto' }};
            max-width: 100%;
        }
        .bismillah-teks { font-size: {{ max(10, min(28, (int) round($bismSizePt * 0.65))) }}pt; font-style: italic; font-weight: bold; color: #141A17; line-height: 1; margin: 0; padding: 0; }

        .ws-rich p { margin: 0; }
        .ws-rich u, .ws-rich b u, .ws-rich strong u { text-decoration: underline !important; }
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
        .ws-rich blockquote.f-quote {
            border: 0;
            background: transparent;
            padding: 0;
            margin: 6pt 1cm;
        }
        .ws-rich .f-figure { text-align: center; margin: 6pt 0; }
        .ws-rich .f-caption { text-align: center; font-size: 9pt; margin-top: 3pt; }
        .ws-rich img { max-width: 100%; height: auto; }
        .ws-rich table { width: 100%; border-collapse: collapse; margin: 0; }
        .ws-rich table.ws-diktum td, .ws-rich table.ws-meta td {
            border: none;
            padding: 1px 2px;
            vertical-align: top;
        }
        .ws-rich table.ws-meta img {
            max-height: 76px;
            width: auto !important;
        }
        .ws-rich table.ws-table th, .ws-rich table.ws-table td {
            border: 1px solid #9AA8A0;
            padding: 5px 7px;
            text-align: left;
            vertical-align: top;
        }
        .ws-rich table.ws-table th {
            background: #EAEFF6;
            color: #24344B;
            font-family: 'Tahoma', DejaVu Sans, sans-serif;
            font-weight: bold;
        }

        /* Sinkronisasi 1:1 Kelas Tata Letak Ruang Tulis pada DomPDF (Legal 21,59 x 35,56 cm / A4 / F4) */
        .ws-rich .l-body {
            @if($isiFontSizePt) font-size: {{ $isiFontSizePt }}pt; @endif
            @if($isiColorHex) color: {{ $isiColorHex }}; @endif
        }
        .ws-rich .l-meta, .ws-rich .f-detail, .ws-rich .f-items, .ws-rich .l-close, .ws-rich .l-penetapan, .ws-rich .l-lamp-head {
            border-collapse: collapse; margin-top: 0;
        }
        .ws-rich .l-meta td, .ws-rich .l-close td, .ws-rich .l-lamp-head td {
            border: 0; background: transparent; padding: 0; vertical-align: top;
        }
        .ws-rich .f-detail td {
            border: 0; background: transparent; padding: 0 6pt 0 0; vertical-align: top;
        }
        .ws-rich .f-items td {
            border: 0; background: transparent; padding: 0 4pt 0 0; vertical-align: top;
        }
        .ws-rich .l-meta { width: 100%; margin-bottom: 10pt; }
        .ws-rich .l-meta-salam { width: 100%; margin-bottom: 5.5em; line-height: 1.15; table-layout: auto; }
        .ws-rich .l-mk { width: 1.55cm; white-space: nowrap; padding-right: 2pt !important; }
        .ws-rich .l-mc { width: 0.35cm; text-align: center; white-space: nowrap; padding: 0 2pt !important; }
        .ws-rich .l-meta-salam td { padding: 0 !important; }
        .ws-rich .l-meta-salam td.l-mk { width: 1.8cm; white-space: nowrap; padding: 0 !important; }
        .ws-rich .l-meta-salam td.l-mc { width: 0.4cm; text-align: center; white-space: nowrap; padding: 0 !important; }
        .ws-rich .l-meta-salam td.l-mv { width: 7.6cm; padding: 0 !important; }
        .ws-rich .l-meta-salam td.l-mto { width: auto; padding: 0 !important; }
        .ws-rich .l-md { text-align: right; white-space: nowrap; }
        .ws-rich .l-to { margin: 0 0 10pt; }
        .ws-rich .l-to-place { padding-left: 1cm; }
        .ws-rich .l-salam p { font-weight: bold; font-style: italic; margin: 0; }
        .ws-rich .l-salam-buka { margin-bottom: 6pt; }
        .ws-rich .l-salam-tutup { margin-top: 6pt; }
        .ws-rich .l-title { margin-top: 0; }
        .ws-rich .l-title p { text-align: center; font-weight: bold; text-decoration: underline; font-size: {{ $judulSize }}pt; margin: 0; line-height: 1.12; }
        .ws-rich .l-title-sk p { text-decoration: none; }
        .ws-rich > .l-meta:first-child, .ws-rich > .l-meta-salam:first-child { margin-top: 0 !important; }
        .ws-rich .l-no { text-align: center; margin: 2pt 0 10pt; }
        .ws-rich .l-tentang-k, .ws-rich .l-tentang p { text-align: center; font-weight: bold; margin: 0; line-height: 1.12; }
        .ws-rich .l-sep { border-top: 1.5pt solid #000; height: 0; margin: 5pt 0 8pt; }
        .ws-rich .f-p { text-align: {{ $paraAlign }}; text-indent: {{ $paraIndentCm }}cm; margin: {{ $paraBeforePt }}pt 0 {{ $paraGapPt }}pt; }
        .ws-rich .f-center { text-align: center !important; text-indent: 0 !important; }
        .ws-rich .f-left { text-align: left !important; }
        .ws-rich .f-right { text-align: right !important; text-indent: 0 !important; }
        .ws-rich .f-justify { text-align: justify !important; }
        .ws-rich .f-h2 { font-weight: bold; margin: 6pt 0 4pt; }
        .ws-rich .f-detail { width: auto; margin: 0 0 6pt 1cm; }
        .ws-rich .l-body-salam .f-detail, .ws-rich .l-body-rata .f-detail, .ws-rich .f-detail.f-kons { margin-left: 0; }
        .ws-rich .f-detail.f-kons, .ws-rich .f-kons .f-items { width: 100%; }
        .ws-rich .f-dk { white-space: nowrap; }
        .ws-rich .f-dc { width: 8pt; }
        .ws-rich .f-dv { width: 100%; text-align: justify; }
        .ws-rich .f-im { width: 16pt; white-space: nowrap; }
        .ws-rich .f-it { text-align: justify; }
        .ws-rich .f-table { border-collapse: collapse; width: 100%; margin: 6pt 0 10pt; }
        .ws-rich .f-table th, .ws-rich .f-table td { border: 1px solid #000; padding: 3pt 6pt; vertical-align: top; }
        .ws-rich .f-table th { text-align: center; font-weight: bold; background: transparent; color: #000000; }
        .ws-rich .l-close { width: 100%; border-collapse: collapse; margin-top: 12pt; line-height: 1; page-break-inside: avoid; table-layout: auto; }
        .ws-rich .l-close td { padding: 0; vertical-align: top; text-align: left; position: relative; line-height: 1; }
        .ws-rich .l-close p, .ws-rich .l-close div { margin: 0; line-height: 1; }
        .ws-rich .l-close-salam { table-layout: auto; }
        .ws-rich .l-close-center .l-cr { text-align: center; }
        .ws-rich .l-penetapan { width: 100% !important; border-collapse: collapse; margin: 0 0 6pt; }
        .ws-rich .l-penetapan td { border: 0; background: transparent; padding: 0 3pt 0 0; white-space: nowrap; line-height: 1.05; vertical-align: top; }
        .ws-rich .l-penetapan td.l-pk { width: 1%; white-space: nowrap; padding-right: 4pt; }
        .ws-rich .l-penetapan td.l-pc { width: 1%; white-space: nowrap; padding-right: 5pt; }
        .ws-rich .l-penetapan td.l-pd { white-space: nowrap; padding-right: 3pt; }
        .ws-rich .l-penetapan td.l-py { text-align: right !important; white-space: nowrap; padding-right: 0; padding-left: 6pt; }
        .ws-rich table.l-penetapan td.l-pu { border-bottom: 1px solid #000 !important; padding-bottom: 1pt !important; }
        .ws-rich .l-auth { font-weight: bold; margin: 0; line-height: 1.08; text-align: left; }
        .ws-rich .l-close-center .l-auth { text-align: center; }
        .ws-rich .l-auth-wrap { margin-bottom: 2pt; }
        .ws-rich .l-sign-gap { height: 2.2cm; position: relative; display: block; overflow: visible; }
        .ws-rich .l-mark { position: absolute; max-width: none; height: auto; }
        .ws-rich .l-mark-stamp { z-index: 1; opacity: 0.85; }
        .ws-rich .l-mark-sig { z-index: 2; }
        .ws-rich .l-cc { margin-top: 14pt; }
        .ws-rich .l-lamp-head { width: 100%; margin-bottom: 12pt; text-align: left; }
        .ws-rich .l-lamp-head td { text-align: left !important; }
        .ws-rich .l-lk { width: 1%; white-space: nowrap; padding-right: 4pt !important; }
        .ws-rich .l-lc { width: 1%; white-space: nowrap; padding-right: 6pt !important; }
        .ws-rich .l-lv { width: 100%; text-align: left !important; }

        .page-break, .ws-rich hr.ws-page-break { page-break-before: always; border: 0; height: 0; margin: 0; }
    </style>
</head>
<body>
    {{-- HEADER TERKUNCI (KOP SURAT TERSTRUKTUR PAJAN: BARIS INSTANSI, WRAP/POSISI LOGO KIRI/KANAN, GARIS KOP & BISMILLAH) --}}
    @if($pakaiKopTampil)
        @php
            $leftAbs = in_array($logoWrapL, ['front', 'behind'], true);
            $rightAbs = in_array($logoWrapR, ['front', 'behind'], true);
            $leftTb = $logoWrapL === 'topBottom';
            $rightTb = $logoWrapR === 'topBottom';
            $leftFloat = in_array($logoWrapL, ['square', 'tight', 'through'], true);
            $rightFloat = in_array($logoWrapR, ['square', 'tight', 'through'], true);
            $sansFonts = ['tahoma', 'arial', 'calibri', 'verdana', 'arial black', 'century gothic'];
            $paperKeyKop = strtolower((string) ($layout['paper_size'] ?? 'legal'));
            $isLandKop = ($layout['orientation'] ?? 'portrait') === 'landscape';
            $paperWCmKop = $isLandKop
                ? match ($paperKeyKop) { 'a4' => 29.7, 'folio', 'f4' => 33.0, default => 35.56 }
                : match ($paperKeyKop) { 'a4' => 21.0, 'folio', 'f4' => 21.5, default => 21.59 };
            $contentWCmKop = max(8.0, $paperWCmKop - ($mLeft / 10.0) - ($mRight / 10.0));
            $kopMarkup = function () use ($hf, $leftAbs, $rightAbs, $leftTb, $rightTb, $leftFloat, $rightFloat, $logoWrapL, $logoWrapR, $logoW, $logoX, $logoY, $logoZ, $logoFit, $logoRW, $logoRX, $logoRY, $logoRZ, $logoRFit, $barisInstansi, $kopHtml, $garisGaya, $garisBawahPx, $garisAtasPx, $garisWarna, $sansFonts, $contentWCmKop) {
                $html = '<div class="kop" style="position: relative;">';
                if ($leftAbs && ! empty($hf['logo_base64'])) {
                    $html .= '<img src="'.$hf['logo_base64'].'" style="position: absolute; left: '.$logoX.'px; top: '.$logoY.'px; z-index: '.$logoZ.'; width: '.$logoFit['w'].'px; height: '.$logoFit['h'].'px;">';
                }
                if ($rightAbs && ! empty($hf['logo_kanan_base64'])) {
                    $html .= '<img src="'.$hf['logo_kanan_base64'].'" style="position: absolute; right: '.(-$logoRX).'px; top: '.$logoRY.'px; z-index: '.$logoRZ.'; width: '.$logoRFit['w'].'px; height: '.$logoRFit['h'].'px;">';
                }
                $hasLeftInline = ($logoWrapL === 'inline' && ! empty($hf['logo_base64']));
                $hasRightInline = ($logoWrapR === 'inline' && ! empty($hf['logo_kanan_base64']));
                $symInlinePx = ($hasLeftInline || $hasRightInline)
                    ? max($hasLeftInline ? ($logoFit['w'] + 6) : 0, $hasRightInline ? ($logoRFit['w'] + 6) : 0)
                    : 0;
                $sidePct = $symInlinePx > 0
                    ? round(max(4.0, min(28.0, (($symInlinePx / 37.795) / $contentWCmKop) * 100.0)), 2)
                    : 0.0;
                $midPct = $symInlinePx > 0 ? round(100.0 - ($sidePct * 2.0), 2) : 100.0;
                if ($symInlinePx > 0) {
                    $html .= '<table style="width: 100%; border-collapse: collapse; table-layout: fixed;">'
                        .'<colgroup><col style="width: '.$sidePct.'%"><col style="width: '.$midPct.'%"><col style="width: '.$sidePct.'%"></colgroup><tr>';
                    if ($hasLeftInline) {
                        $html .= '<td style="width: '.$sidePct.'%; vertical-align: middle; text-align: center;">'
                            .'<img src="'.$hf['logo_base64'].'" style="position: relative; left: '.$logoX.'px; top: '.$logoY.'px; z-index: '.$logoZ.'; width: '.$logoFit['w'].'px; height: '.$logoFit['h'].'px;">'
                            .'</td>';
                    } else {
                        $html .= '<td style="width: '.$sidePct.'%;">&nbsp;</td>';
                    }
                } else {
                    $html .= '<table style="width: 100%; border-collapse: collapse;"><tr>';
                }
                $html .= '<td style="width: '.$midPct.'%; vertical-align: middle; text-align: center; position: relative; z-index: 5;">';
                if ($leftTb && ! empty($hf['logo_base64'])) {
                    $html .= '<div style="text-align: left; margin-bottom: 4pt;"><img src="'.$hf['logo_base64'].'" style="position: relative; left: '.$logoX.'px; top: '.$logoY.'px; width: '.$logoFit['w'].'px; height: '.$logoFit['h'].'px;"></div>';
                }
                if ($rightTb && ! empty($hf['logo_kanan_base64'])) {
                    $html .= '<div style="text-align: right; margin-bottom: 4pt;"><img src="'.$hf['logo_kanan_base64'].'" style="position: relative; left: '.$logoRX.'px; top: '.$logoRY.'px; width: '.$logoRFit['w'].'px; height: '.$logoRFit['h'].'px;"></div>';
                }
                if ($leftFloat && ! empty($hf['logo_base64'])) {
                    $mr = $logoWrapL === 'through' ? '0' : '8px';
                    $html .= '<img src="'.$hf['logo_base64'].'" style="float: left; position: relative; left: '.$logoX.'px; top: '.$logoY.'px; margin-right: '.$mr.'; width: '.$logoFit['w'].'px; height: '.$logoFit['h'].'px;">';
                }
                if ($rightFloat && ! empty($hf['logo_kanan_base64'])) {
                    $ml = $logoWrapR === 'through' ? '0' : '8px';
                    $html .= '<img src="'.$hf['logo_kanan_base64'].'" style="float: right; position: relative; left: '.$logoRX.'px; top: '.$logoRY.'px; margin-left: '.$ml.'; width: '.$logoRFit['w'].'px; height: '.$logoRFit['h'].'px;">';
                }
                if ($barisInstansi !== []) {
                    $html .= '<div class="kop-rich">';
                    foreach ($barisInstansi as $bi) {
                        $teks = e((string) ($bi['teks'] ?? ''));
                        if ($teks === '') {
                            continue;
                        }
                        $bFont = e((string) ($bi['font'] ?? 'Bookman Old Style'));
                        $bFallback = in_array(strtolower((string) ($bi['font'] ?? '')), $sansFonts, true)
                            ? 'Tahoma, DejaVu Sans, sans-serif'
                            : 'Georgia, DejaVu Serif, serif';
                        $bSz = round(max(6.0, min(40.0, (float) ($bi['ukuran'] ?? 12))), 1);
                        $bClr = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($bi['warna'] ?? '')) === 1 ? (string) $bi['warna'] : '#141A17';
                        $lsPt = round(max(0.0, min(72.0, (float) ($bi['line_spacing_pt'] ?? 0))), 1);
                        $lsMult = round(max(0.0, min(4.0, (float) ($bi['line_spacing_mult'] ?? 0))), 2);
                        $lsMode = strtolower((string) ($bi['line_spacing_mode'] ?? ($lsMult >= 0.8 ? 'multiple' : ($lsPt >= 6.0 ? 'exact' : 'auto'))));
                        if ($lsMode === 'multiple' && $lsMult >= 0.8) {
                            $lineCss = (string) $lsMult;
                        } elseif ($lsMode === 'exact' && $lsPt >= 6.0) {
                            $lineCss = "{$lsPt}pt";
                        } elseif ($lsMode === 'at_least' && $lsPt >= 6.0) {
                            $effLs = max(round($bSz * 1.05, 1), $lsPt);
                            $lineCss = "{$effLs}pt";
                        } else {
                            $lineCss = '1.05';
                        }
                        $spBefore = round(max(0.0, min(36.0, (float) ($bi['space_before_pt'] ?? 0))), 1);
                        $spAfter = round(max(0.0, min(36.0, (float) ($bi['space_after_pt'] ?? 0))), 1);
                        $bSt = "text-align: center; margin: {$spBefore}pt 0 {$spAfter}pt 0; font-family: '{$bFont}', {$bFallback}; font-size: {$bSz}pt; color: {$bClr}; line-height: {$lineCss};";
                        $bSt .= (! array_key_exists('bold', $bi) || ! empty($bi['bold'])) ? ' font-weight: bold;' : ' font-weight: normal;';
                        if (! empty($bi['italic'])) {
                            $bSt .= ' font-style: italic;';
                        }
                        if (! empty($bi['underline'])) {
                            $bSt .= ' text-decoration: underline;';
                        }
                        $spMode = strtolower((string) ($bi['spacing_mode'] ?? 'normal'));
                        $spBy = round(max(0.0, min(30.0, (float) ($bi['spacing_by'] ?? 0))), 1);
                        if ($spMode === 'expanded' && $spBy > 0) {
                            $bSt .= " letter-spacing: {$spBy}pt; padding-left: {$spBy}pt;";
                        } elseif ($spMode === 'condensed' && $spBy > 0) {
                            $bSt .= " letter-spacing: -{$spBy}pt;";
                        }
                        $posMode = strtolower((string) ($bi['position_mode'] ?? 'normal'));
                        $posBy = round(max(0.0, min(20.0, (float) ($bi['position_by'] ?? 0))), 1);
                        if ($posMode === 'raised' && $posBy > 0) {
                            $bSt .= " position: relative; top: -{$posBy}pt;";
                        } elseif ($posMode === 'lowered' && $posBy > 0) {
                            $bSt .= " position: relative; top: {$posBy}pt;";
                        }
                        $scaleVal = max(50, min(200, (int) round((float) ($bi['scale'] ?? 100))));
                        $teksHtml = $teks;
                        if ($scaleVal !== 100) {
                            $sx = round($scaleVal / 100, 3);
                            $teksHtml = '<span style="display: inline-block; transform: scaleX('.$sx.'); transform-origin: center center;">'.$teks.'</span>';
                        }
                        $html .= '<p style="'.$bSt.'">'.$teksHtml.'</p>';
                    }
                    if (empty($hf['baris_terpadu'])) {
                        $existingRowsLower = array_map(static fn ($r): string => mb_strtolower(trim((string) ($r['teks'] ?? ''))), $barisInstansi);
                        foreach (['alamat', 'kontak'] as $metaKey) {
                            $metaLines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($hf[$metaKey] ?? '')) ?: []));
                            foreach ($metaLines as $mlText) {
                                if (in_array(mb_strtolower($mlText), $existingRowsLower, true)) {
                                    continue;
                                }
                                $html .= '<p style="text-align: center; margin: 1pt 0 0; font-size: 8.5pt; line-height: 1.05; color: #333333;">'.e($mlText).'</p>';
                            }
                        }
                    }
                    $html .= '</div>';
                } elseif ($kopHtml !== '') {
                    $html .= '<div class="kop-rich">'.$kopHtml.'</div>';
                } else {
                    $html .= '<div class="kop-title">'.e($hf['baris1']).'</div>'
                        .'<div class="kop-sub">'.e($hf['baris2']).'</div>'
                        .'<div class="kop-sub">'.e($hf['baris3']).'</div>'
                        .'<div class="kop-addr">'.e($hf['alamat']).'</div>'
                        .'<div class="kop-addr">'.e($hf['kontak']).'</div>';
                }
                if ($leftFloat || $rightFloat) {
                    $html .= '<div style="clear: both;"></div>';
                }
                $html .= '</td>';
                if ($symInlinePx > 0) {
                    if ($hasRightInline) {
                        $html .= '<td style="width: '.$sidePct.'%; vertical-align: middle; text-align: center;">'
                            .'<img src="'.$hf['logo_kanan_base64'].'" style="position: relative; left: '.$logoRX.'px; top: '.$logoRY.'px; z-index: '.$logoRZ.'; width: '.$logoRFit['w'].'px; height: '.$logoRFit['h'].'px;">'
                            .'</td>';
                    } else {
                        $html .= '<td style="width: '.$sidePct.'%;">&nbsp;</td>';
                    }
                }
                $html .= '</tr></table>';
                if ($garisGaya !== 'tanpa') {
                    $html .= '<div class="kop-divider">';
                    if ($garisGaya === 'tebal_tipis') {
                        $html .= '<div class="kop-divider-top"></div>';
                        if ($garisBawahPx > 0) {
                            $html .= '<div class="kop-divider-bot"></div>';
                        }
                    } elseif ($garisGaya === 'ganda') {
                        $html .= '<div style="border-top: '.max(1, $garisAtasPx).'px double '.$garisWarna.'; height: 0;"></div>';
                    } else {
                        $html .= '<div class="kop-divider-top"></div>';
                    }
                    $html .= '</div>';
                }
                $html .= '</div>';

                return $html;
            };
        @endphp
        {!! $kopMarkup() !!}
    @endif

    @if($bismShow)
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

        @if($pakaiKopTampil)
            {!! $kopMarkup() !!}
        @endif

        <div class="ws-rich">{!! $lampiranHtml !!}</div>
    @endif
</body>
</html>
