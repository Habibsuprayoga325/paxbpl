<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Workspace — {{ $judulDok }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bpl-hmi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bookman-font.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-figma.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workspace-rt.css') }}">
    <script src="{{ asset('js/workspace-tools.js') }}"></script>
    <style>
        [x-cloak] { display: none !important; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #FAF6F4; font-family: 'Poppins', system-ui, sans-serif; color: #000000; }

        .ws-shell { display: flex; flex-direction: column; height: 100vh; overflow: hidden; }

        /* Header & Ribbon Institusional Datar — Palet Figma (#456086 Slate Navy + #FAF6F4 Warm Canvas) */
        .ws-header {
            background: #FFFFFF; color: #000000; padding: 0;
            border-bottom: 1px solid #ECE6E3; flex-shrink: 0;
        }
        .ws-menubar {
            background: #334866; color: #FFFFFF; padding: 5px 12px;
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
            flex-wrap: wrap; border-bottom: 1px solid #24344B;
        }
        .ws-menu-btn {
            background: transparent; border: 1px solid transparent; color: rgba(255,255,255,0.92);
            font-size: 12px; font-weight: 600; padding: 4px 8px; border-radius: 6px;
            cursor: pointer; display: inline-flex; align-items: center; gap: 4px;
            text-decoration: none;
        }
        .ws-menu-btn:hover:not(:disabled) { background: #456086; color: #FFFFFF; }
        .ws-menu-btn:disabled { opacity: 0.4; cursor: not-allowed; }
        .ws-menu-btn.aktif-top { background: #456086; border-color: #6B88B1; color: #FFFFFF; }

        /* Ribbon Toolbar Datar Penuh */
        .ws-ribbon {
            background: #FFFFFF; color: #000000; border-radius: 0;
            padding: 5px 12px; display: flex; align-items: center; gap: 3px;
            flex-wrap: wrap; border: 0;
        }
        .ws-tbtn {
            height: 27px; min-width: 27px; padding: 0 7px; border-radius: 6px;
            border: 1px solid transparent; background: transparent; color: #292727;
            font-size: 12px; font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        }
        .ws-tbtn:hover { background: #F4F0EE; border-color: #ECE6E3; }
        .ws-tbtn.aktif { background: #EAEFF6; border-color: #CBD5E3; color: #334866; }
        .ws-select {
            height: 27px; border-radius: 6px; border: 1px solid #D7CECA;
            background: #FFFFFF; color: #292727; font-size: 11.5px; font-weight: 600;
            padding: 0 6px; cursor: pointer; outline: none;
        }
        .ws-select:focus { border-color: #456086; }
        .ws-sep { width: 1px; height: 18px; background: #ECE6E3; margin: 0 3px; flex-shrink: 0; }

        /* Dropdown Panel Bersih */
        .ws-dropdown {
            box-shadow: 0 4px 16px rgba(69, 96, 134, 0.10);
            border: 1px solid #ECE6E3;
            border-radius: 10px;
        }

        /* Numbering & Bullet Library Visual Grid */
        .ws-num-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
        .ws-num-card {
            border: 1px solid #ECE6E3; border-radius: 6px; padding: 6px; background: #FAF6F4;
            text-align: left; font-size: 10.5px; line-height: 1.35; cursor: pointer; color: #000000;
        }
        .ws-num-card:hover { border-color: #456086; background: #EAEFF6; }

        /* Sub-Toolbar Kontekstual (Tabel / Gambar) */
        .ws-ctx-bar {
            background: #F4F7FA; border-top: 1px solid #CBD5E3; border-radius: 0;
            padding: 4px 12px; display: flex; align-items: center; gap: 5px; flex-wrap: wrap;
            font-size: 11px; color: #334866;
        }
        .ws-ctx-bar button {
            padding: 3px 7px; border-radius: 6px; border: 1px solid #CBD5E3; background: #FFFFFF;
            color: #334866; font-size: 11px; font-weight: 600; cursor: pointer;
        }
        .ws-ctx-bar button:hover { background: #456086; color: #FFFFFF; border-color: #456086; }
        .ws-ctx-bar button.aktif-ctx { background: #456086; color: #FFFFFF; border-color: #456086; }
        .ws-ctx-bar button.bahaya { color: #C45B3B; border-color: #F5C9BC; }
        .ws-ctx-bar button.bahaya:hover { background: #C45B3B; color: #FFFFFF; border-color: #C45B3B; }
        .ws-ctx-input {
            width: 52px; padding: 2px 5px; border-radius: 6px; border: 1px solid #CBD5E3;
            background: #FFFFFF; color: #000000; font-family: 'IBM Plex Mono', monospace; font-size: 11px;
        }

        /* Color Swatches */
        .ws-swatch {
            width: 20px; height: 20px; border-radius: 5px; border: 1px solid #D7CECA;
            cursor: pointer; display: inline-block;
        }
        .ws-swatch:hover { transform: scale(1.1); border-color: #456086; }

        /* 3-Pane Body */
        .ws-body { display: flex; flex: 1; min-height: 0; overflow: hidden; }

        /* Left Collapsible Outline */
        .ws-outline {
            width: 224px; background: #FFFFFF; border-right: 1px solid #ECE6E3;
            display: flex; flex-direction: column; flex-shrink: 0; transition: width 0.15s ease;
        }
        .ws-outline.collapsed { width: 42px; }
        .ws-outline-scroll { flex: 1; overflow-y: auto; padding: 12px 10px; }
        .ws-outline-footer {
            border-top: 1px solid #ECE6E3; padding: 8px 10px;
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
            font-size: 11px; font-weight: 600;
        }
        .ws-tree-item {
            width: 100%; text-align: left; padding: 6px 10px; border-radius: 8px;
            border: 0; background: transparent; font-size: 11.5px; font-weight: 500;
            color: #6E6A69; cursor: pointer; display: flex; align-items: center; justify-content: space-between;
        }
        .ws-tree-item:hover { background: #F4F0EE; color: #000000; }
        .ws-tree-item.aktif { background: #EFEAE8; color: #000000; font-weight: 600; }
        .ws-tree-sub {
            margin-left: 12px; padding-left: 10px; border-left: 1px solid #ECE6E3;
            display: flex; flex-direction: column; gap: 2px; margin-top: 2px; margin-bottom: 6px;
        }

        /* Center Pane: Kanvas Menulis Langsung ala Microsoft Word */
        .ws-word-pane {
            flex: 1 1 50%; background: #FAF6F4; border-right: 1px solid #ECE6E3;
            overflow: auto; padding: 20px 24px 60px; min-width: 0;
        }
        .ws-word-sheet {
            max-width: 816px; margin: 0 auto; background: #FFFFFF;
            border: 1px solid #E5DFDC; border-radius: 8px;
            padding: 28px 38px 42px; position: relative; color: #141A17;
        }
        .ws-word-sheet.drag-file-over {
            border: 2px dashed #456086; background: #F4F7FA;
        }
        .ws-drop-overlay {
            position: absolute; inset: 10px; background: rgba(235, 244, 238, 0.92);
            border: 2px dashed #0F6A36; border-radius: 8px; z-index: 30;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #0B3B21; font-family: 'Plus Jakarta Sans', sans-serif; pointer-events: none;
        }
        .ws-locked-band {
            background: #F8FAF8; border: 1px dashed #B9C8BF; border-radius: 6px;
            padding: 10px 14px; user-select: none; color: #141A17;
        }
        .ws-editable {
            outline: none; min-height: 420px; padding: 14px 4px;
            color: #141A17; position: relative;
        }
        .ws-editable:focus { background: #FCFDFC; }
        .ws-editable p { margin: 4px 0 8px; }
        .ws-editable h1 { font-size: 1.38em; font-weight: 700; margin: 10px 0 6px; }
        .ws-editable h2 { font-size: 1.18em; font-weight: 700; margin: 10px 0 5px; }
        .ws-editable h3 {
            font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1em; font-weight: 700;
            color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 12px 0 6px;
        }
        .ws-editable blockquote, .ws-editable .ws-callout {
            border-left: 3px solid #0F6A36; background: #F4F9F5;
            padding: 8px 12px; margin: 8px 0;
        }
        .ws-editable ul, .ws-editable ol { margin: 4px 0 8px 22px; padding: 0; }
        .ws-editable li { margin-bottom: 3px; }
        .ws-editable li::marker, .a4-rich li::marker { font-family: inherit; font-size: inherit; color: inherit; font-weight: inherit; }
        .ws-editable ol.ws-list-paren, .a4-rich ol.ws-list-paren { list-style-type: none; counter-reset: wsparen; margin-left: 16px; }
        .ws-editable ol.ws-list-paren > li, .a4-rich ol.ws-list-paren > li { counter-increment: wsparen; }
        .ws-editable ol.ws-list-paren > li::before, .a4-rich ol.ws-list-paren > li::before { content: counter(wsparen) ") "; margin-right: 4px; font-family: inherit; font-size: inherit; color: inherit; }
        .ws-editable ul.ws-list-dash, .a4-rich ul.ws-list-dash { list-style-type: none; margin-left: 16px; }
        .ws-editable ul.ws-list-dash > li::before, .a4-rich ul.ws-list-dash > li::before { content: "\2014  "; font-family: inherit; font-size: inherit; color: inherit; }

        /* Penggaris Horizontal Interaktif (Ruler ala MS Word) */
        .ws-ruler-wrap {
            max-width: 720px; margin: 0 auto 8px; background: #FFFFFF;
            border: 1px solid #CFD8D3; border-radius: 5px; height: 28px;
            position: relative; user-select: none; overflow: visible;
            font-family: 'IBM Plex Mono', monospace;
        }
        .ws-ruler-margin {
            position: absolute; top: 0; bottom: 0; background: #E3EAE6;
            pointer-events: none; z-index: 1;
        }
        .ws-ruler-ticks {
            position: absolute; inset: 0; pointer-events: none; z-index: 2;
        }
        .ws-ruler-tick {
            position: absolute; bottom: 0; width: 1px; background: #96A69D;
        }
        .ws-ruler-num {
            position: absolute; top: 2px; transform: translateX(-50%);
            font-size: 9px; color: #526058; font-weight: 600; line-height: 1;
        }
        .ws-ruler-marker {
            position: absolute; width: 14px; height: 13px; margin-left: -7px;
            cursor: ew-resize; z-index: 6; display: flex; align-items: center; justify-content: center;
        }
        .ws-ruler-marker.first-line { top: 0; }
        .ws-ruler-marker.first-line::after {
            content: ''; width: 0; height: 0;
            border-left: 5px solid transparent; border-right: 5px solid transparent;
            border-top: 7px solid #0F6A36;
        }
        .ws-ruler-marker.left-indent { bottom: 0; }
        .ws-ruler-marker.left-indent::after {
            content: ''; width: 0; height: 0;
            border-left: 5px solid transparent; border-right: 5px solid transparent;
            border-bottom: 7px solid #0B3B21;
        }
        .ws-ruler-marker.right-indent { bottom: 0; }
        .ws-ruler-marker.right-indent::after {
            content: ''; width: 0; height: 0;
            border-left: 5px solid transparent; border-right: 5px solid transparent;
            border-bottom: 7px solid #9A6B12;
        }
        .ws-ruler-marker:hover::after { filter: brightness(1.25); }
        .ws-shell.ws-dark .ws-ruler-wrap { background: #18251E; border-color: #2B4235; }
        .ws-shell.ws-dark .ws-ruler-margin { background: #0E1813; }
        .ws-shell.ws-dark .ws-ruler-num { color: #9BB0A3; }
        .ws-shell.ws-dark .ws-ruler-tick { background: #4C6657; }

        /* Equations / LaTeX, TOC, & Cover Styles */
        .ws-eq {
            font-family: Georgia, 'Times New Roman', serif; font-style: italic;
            padding: 1px 5px; background: #F4F9F5; border: 1px solid #D8E6DD;
            border-radius: 4px; display: inline-block;
        }
        .ws-eq-frac { display: inline-block; vertical-align: middle; text-align: center; font-style: normal; margin: 0 2px; }
        .ws-eq-num { display: block; border-bottom: 1px solid #141A17; padding: 0 3px; font-size: 0.88em; line-height: 1.1; }
        .ws-eq-den { display: block; padding: 1px 3px 0; font-size: 0.88em; line-height: 1.1; }
        .ws-toc { border: 1px solid #CBD4CF; background: #FAFCFB; padding: 10px 14px; margin: 8px 0 12px; border-radius: 4px; }
        .ws-cover { text-align: center; padding: 48px 24px 36px; border: 2px double #0B3B21; margin: 8px 0 12px; }

        .ws-editable img {
            max-width: 100%; height: auto; user-select: none; -webkit-user-drag: none;
        }
        .ws-editable.ws-can-drag-img img { cursor: move; }
        .ws-editable.ws-can-drag-img img:hover { outline: 1px dashed #0F6A36; outline-offset: 2px; }
        .ws-editable img.ws-img-selected { outline: 2px solid #0F6A36 !important; outline-offset: 2px; }

        /* Kotak & Handle Ubah Ukuran Gambar Bebas ala Microsoft Word */
        .ws-resize-box {
            position: absolute; pointer-events: none; z-index: 40;
            border: 1.5px solid #0F6A36;
        }
        .ws-rhandle {
            position: absolute; width: 10px; height: 10px;
            background: #FFFFFF; border: 2px solid #0F6A36; border-radius: 2px;
            pointer-events: auto; z-index: 41;
        }
        .ws-rhandle.nw { top: -5px; left: -5px; cursor: nwse-resize; }
        .ws-rhandle.ne { top: -5px; right: -5px; cursor: nesw-resize; }
        .ws-rhandle.sw { bottom: -5px; left: -5px; cursor: nesw-resize; }
        .ws-rhandle.se { bottom: -5px; right: -5px; cursor: nwse-resize; }
        .ws-rhandle.e  { top: 50%; right: -5px; transform: translateY(-50%); cursor: ew-resize; }
        .ws-rhandle.s  { bottom: -5px; left: 50%; transform: translateX(-50%); cursor: ns-resize; }

        .ws-editable table { width: 100%; border-collapse: collapse; margin: 8px 0 12px; }
        .ws-editable table.ws-diktum td, .ws-editable table.ws-meta td {
            border: 1px dashed #E4EAE6; padding: 4px 5px; vertical-align: top;
        }
        .ws-editable table.ws-table th, .ws-editable table.ws-table td,
        .ws-editable table:not(.ws-diktum):not(.ws-meta) th,
        .ws-editable table:not(.ws-diktum):not(.ws-meta) td {
            border: 1px solid #9AA8A0; padding: 6px 8px; text-align: left; vertical-align: top;
        }
        .ws-editable table.ws-table th,
        .ws-editable table:not(.ws-diktum):not(.ws-meta) th {
            background: #EBF4EE; color: #0B3B21; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700;
        }
        /* Mode Geser Sel Tabel Manual (Drag & Drop Sel) */
        .ws-cell-draggable { cursor: grab !important; outline: 1px dashed #0F6A36 !important; background: #F5FBF7 !important; }
        .ws-cell-drop-hover { background: #D1F0DC !important; outline: 2px solid #0B3B21 !important; }

        .ws-editable hr { border: 0; border-top: 1px solid #9AA8A0; margin: 12px 0; }
        .ws-editable hr.ws-page-break { border: 0; border-top: 2px dashed #0F6A36; margin: 18px 0; }

        /* Right Pane: Live Legal/Custom Paper Preview (1:1 96-DPI Identik dengan PDF) */
        .ws-preview-pane {
            flex: 1 1 50%; background: #EFEAE8; display: flex; flex-direction: column;
            min-width: 0; overflow: hidden;
        }
        .ws-preview-bar {
            background: #FFFFFF; border-bottom: 1px solid #ECE6E3;
            padding: 6px 14px; display: flex; align-items: center; justify-content: space-between;
            gap: 10px; flex-shrink: 0; flex-wrap: wrap;
        }
        .ws-preview-scroll {
            flex: 1; overflow: auto; padding: 18px 18px 40px;
            display: flex; flex-direction: column; align-items: center;
        }
        .a4-scale-wrap { transform-origin: top left; position: relative; }
        .a4-page {
            width: 816px; min-height: 1344px; background: #FFFFFF;
            border: 1px solid #D7CECA;
            box-shadow: 0 4px 16px rgba(69, 96, 134, 0.08);
            color: #141A17; position: relative; margin-bottom: 24px;
            box-sizing: border-box;
        }
        .ws-page-break-guide {
            position: absolute; left: 0; right: 0; height: 0;
            border-top: 2px dashed #C45B3B; z-index: 25; pointer-events: none;
            display: flex; justify-content: flex-end; padding-right: 12px;
        }
        .ws-page-break-guide span {
            transform: translateY(-50%);
            background: #FDF3F0; color: #991B1B; border: 1px solid #F5C9BC;
            padding: 1px 10px; border-radius: 9999px;
            font-family: 'Poppins', sans-serif; font-size: 10px; font-weight: 600;
            white-space: nowrap;
        }
        .a4-kop {
            padding-bottom: 6px; margin-bottom: 10px;
        }
        .a4-kop-row {
            display: flex; align-items: center; gap: 14px;
        }
        .a4-kop-rich { line-height: 1.35; }
        .a4-kop-rich p { margin: 0 0 2px; }
        .a4-kop-title { font-family: 'Tahoma', sans-serif; font-size: 14px; font-weight: 700; color: #0B3B21; text-align: center; }
        .a4-kop-sub { font-family: 'Tahoma', sans-serif; font-size: 10.5px; font-weight: 700; text-align: center; }
        .a4-kop-addr { font-family: 'Tahoma', sans-serif; font-size: 8.5px; color: #526058; text-align: center; margin-top: 2px; }

        .a4-rich p { margin: 4px 0 6px; }
        .a4-rich h1 { font-size: 1.36em; font-weight: 700; margin: 10px 0 6px; }
        .a4-rich h2 { font-size: 1.18em; font-weight: 700; margin: 10px 0 5px; }
        .a4-rich h3 {
            font-family: 'Tahoma', sans-serif; font-size: 1em; font-weight: 700;
            color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 12px 0 6px;
        }
        .a4-rich blockquote, .a4-rich .ws-callout {
            border-left: 3px solid #456086; background: #F4F7FA; padding: 8px 12px; margin: 8px 0;
        }
        .a4-rich ul, .a4-rich ol { margin: 4px 0 8px 22px; padding: 0; }
        .a4-rich li { margin-bottom: 3px; font-family: inherit; }
        .a4-rich img { max-width: 100%; height: auto; }
        .a4-rich table { width: 100%; border-collapse: collapse; margin: 4px 0 8px; }
        .a4-rich table.ws-diktum td, .a4-rich table.ws-meta td {
            border: none; padding: 3px 3px; vertical-align: top;
        }
        .a4-rich table.ws-table th, .a4-rich table.ws-table td,
        .a4-rich table:not(.ws-diktum):not(.ws-meta) th,
        .a4-rich table:not(.ws-diktum):not(.ws-meta) td {
            border: 1px solid #9AA8A0; padding: 5px 7px; text-align: left; vertical-align: top;
        }
        .a4-rich table.ws-table th,
        .a4-rich table:not(.ws-diktum):not(.ws-meta) th {
            background: #EAEFF6; color: #24344B; font-family: 'Tahoma', sans-serif; font-weight: 700;
        }
        .a4-rich hr { border: 0; border-top: 1px solid #9AA8A0; margin: 12px 0; }
        .a4-rich hr.ws-page-break { border: 0; border-top: 1px dashed #9AA8A0; margin: 16px 0; }
        .a4-rich mark.ws-hl { background: #FDE68A; color: #141A17; padding: 0 2px; border-radius: 2px; }

        /* Dark Mode Studio Chrome (Kertas cetak tetap putih agar warna tinta/Stempel/TTD 100% akurat) */
        .ws-shell.ws-dark { background: #0E1511; color: #E4ECE7; }
        .ws-shell.ws-dark .ws-header { background: #082415; border-bottom-color: #163324; }
        .ws-shell.ws-dark .ws-ribbon { background: #16221B; border-color: #273B30; color: #E4ECE7; }
        .ws-shell.ws-dark .ws-tbtn { color: #DCE6E0; }
        .ws-shell.ws-dark .ws-tbtn:hover { background: #22352A; border-color: #345242; }
        .ws-shell.ws-dark .ws-tbtn.aktif { background: #0F6A36; border-color: #19924B; color: #FFFFFF; }
        .ws-shell.ws-dark .ws-select { background: #1C2C23; border-color: #2E4739; color: #E4ECE7; }
        .ws-shell.ws-dark .ws-sep { background: #2D4538; }
        .ws-shell.ws-dark .ws-ctx-bar { background: #142B1E; border-color: #27523A; color: #D7F0E0; }
        .ws-shell.ws-dark .ws-ctx-bar button { background: #1C3828; border-color: #326347; color: #E8F5ED; }
        .ws-shell.ws-dark .ws-ctx-bar button.aktif-ctx { background: #19924B; border-color: #19924B; color: #FFFFFF; }
        .ws-shell.ws-dark .ws-outline { background: #131D17; border-right-color: #24362C; color: #DCE6E0; }
        .ws-shell.ws-dark .ws-outline-footer { border-top-color: #24362C; }
        .ws-shell.ws-dark .ws-tree-item { color: #C6D5CC; }
        .ws-shell.ws-dark .ws-tree-item:hover { background: #1D2D24; color: #FFFFFF; }
        .ws-shell.ws-dark .ws-tree-item.aktif { background: #193826; color: #FFFFFF; }
        .ws-shell.ws-dark .ws-word-pane { background: #101914; border-right-color: #24362C; }
        .ws-shell.ws-dark .ws-preview-pane { background: #0B120E; }
        .ws-shell.ws-dark .ws-preview-bar { background: #131D17; border-bottom-color: #24362C; color: #DCE6E0; }

        /* Switch Auto Save */
        .ws-switch {
            width: 34px; height: 18px; border-radius: 999px; position: relative;
            transition: background 0.15s; cursor: pointer; display: inline-block; flex-shrink: 0;
        }
        .ws-switch-knob {
            width: 14px; height: 14px; border-radius: 999px; background: #FFFFFF;
            position: absolute; top: 2px; transition: left 0.15s;
        }

        @media (max-width: 1100px) {
            .ws-shell { height: auto; overflow: visible; }
            .ws-body { flex-direction: column; overflow: visible; }
            .ws-outline { width: 100%; border-right: 0; border-bottom: 1px solid #D8E0DC; }
            .ws-word-pane { border-right: 0; border-bottom: 1px solid #D8E0DC; padding: 14px; }
            .ws-word-sheet { padding: 18px; }
            .a4-page { width: 100% !important; min-height: auto !important; padding: 24px !important; }
        }
    </style>
</head>
<body>
    @php
        $isSk = in_array($jenis, ['sk_mot', 'sk_screener'], true);
        $isMandat = $jenis === 'surat_mandat';
        $labelJenis = \App\Models\WorkspaceDokumen::labelJenis($jenis);
        $wsService = app(\App\Services\WorkspaceService::class);
        $bawaanReset = $wsService->pastikanHtmlTerisi($jenis, $wsService->kontenBawaan($jenis), true);
    @endphp

    <div class="ws-shell"
         :class="{ 'ws-dark': darkMode }"
         x-data="workspaceWordStudio({
            jenis: @js($jenis),
            peran: @js($peran),
            namaPengguna: @js($namaPengguna ?? 'Pengurus'),
            bolehEditKanvas: @js($bolehEditKanvas),
            bolehAturHeader: @js($bolehAturHeader ?? false),
            sumberTipe: @js($sumberTipe),
            sumberId: @js($sumberId),
            judul: @js($judulDok),
            konten: @js($konten),
            bawaan: @js($bawaanReset),
            footerPresetHtml: @js($footerPresetHtml),
            logoUrl: @js(asset('images/logo-bpl-hmi.png')),
            kopBaris1: @js($hf['baris1'] ?? 'HIMPUNAN MAHASISWA ISLAM (HMI)'),
            kopBaris2: @js($hf['baris2'] ?? 'CABANG (PERSIAPAN) KABUPATEN BEKASI'),
            hfCfg: @js([
                'tampilkan_kop' => $hf['tampilkan_kop'] ?? true,
                'tampilkan_bismillah' => $hf['tampilkan_bismillah'] ?? true,
                'bismillah_base64' => $hf['bismillah_base64'] ?? null,
                'bismillah_width' => $hf['bismillah_width'] ?? 200,
                'bismillah_height' => $hf['bismillah_height'] ?? 0,
                'bismillah_x' => $hf['bismillah_x'] ?? 0,
                'bismillah_y' => $hf['bismillah_y'] ?? 0,
                'bismillah_z' => $hf['bismillah_z'] ?? 10,
                'header_font_family' => $hf['header_font_family'] ?? 'sans',
                'header_font_size' => $hf['header_font_size'] ?? 14,
                'header_color' => $hf['header_color'] ?? '#0B3B21',
                'kop_bpl' => $hf['kop_bpl'] ?? [],
                'kop_pa' => $hf['kop_pa'] ?? [],
                'kop_komisariat' => $hf['kop_komisariat'] ?? [],
            ]),
            rtCfg: @js([
                'unit' => $kopTipe ?? 'bpl',
                'labelUnit' => \App\Models\WorkspaceDokumen::labelUnit($kopTipe ?? 'bpl'),
                'labelJenis' => $jenisDef['nama'] ?? \App\Models\WorkspaceDokumen::labelJenis($jenis),
                'bentuk' => $jenisDef['bentuk'] ?? 'naskah',
                'pakaiTentang' => (bool) ($jenisDef['pakai_tentang'] ?? in_array($jenis, ['sk_mot', 'sk_screener', 'surat_keputusan'], true)),
                'formatTerkunci' => (bool) ($formatTerkunci ?? false),
                'pedomanDaftar' => $pedomanCfg['daftar'] ?? [],
                'pedomanJenis' => $pedomanJenis ?? null,
                'pejabatUnit' => $pejabatUnit ?? [],
                'kodeInternal' => $penomoranUnit['kode_internal'] ?? 'A',
                'kodeEksternal' => $penomoranUnit['kode_eksternal'] ?? 'B',
                'contohNomor' => $contohNomor ?? '001/A/UND/I/1448',
                'hijriahSekarang' => $hijriahSekarang['teks'] ?? '1448 H',
                'urlAmbilNomor' => route('workspace.ambil-nomor'),
            ]),
            urlSimpan: @js(route('workspace.editor.simpan', $jenis)),
            urlUnggahGambar: @js($bolehEditKanvas ? route('workspace.unggah-gambar') : ''),
            csrf: @js(csrf_token()),
         })"
         x-init="initStudio()"
         @keydown.ctrl.s.prevent="simpanManual()"
         @keydown.meta.s.prevent="simpanManual()"
         @keydown.escape.window="tutupMenu()"
         @keydown="onShortcutKeyboard($event)"
         @click="tutupMenu()">

        {{-- ================= HEADER HYBRID: TOP BAR RUANG TULIS + ALAT LENGKAP MS WORD ================= --}}
        <header class="ws-header">
            {{-- BARIS UTAMA RUANG TULIS (RINGKAS, BERSIH, & ERGONOMIS) --}}
            <div class="rt-ws-top">
                <a href="{{ $urlKembali }}" class="rt-btn rt-btn-sm" title="Kembali ke Workspace">
                    &larr; Workspace
                </a>
                <span class="rt-ws-unit-chip" x-text="labelUnitAktif" title="Unit aktif (kop surat, penanda tangan, &amp; penomoran)"></span>
                <input type="text" x-model="judulWorkspace" @input="tandaiBerubah()" class="rt-ws-title-input" aria-label="Judul surat" title="Judul surat di Buku Agenda">
                <span class="rt-ws-save">
                    <span class="rt-ws-save-dot" :class="{ busy: statusSimpan === 'menyimpan' }"></span>
                    <span x-text="labelStatusSimpan"></span>
                </span>

                <div style="flex: 1;"></div>

                {{-- Segmented Mode Switcher Ruang Tulis --}}
                <div class="rt-ws-seg" role="group" aria-label="Mode tampilan">
                    <button type="button" :class="{ aktif: pageView === 'editor' }" @click="pageView = 'editor'">Tulis</button>
                    <button type="button" :class="{ aktif: pageView === 'split' }" @click="pageView = 'split'">Tulis + Pratinjau</button>
                    <button type="button" :class="{ aktif: pageView === 'preview' }" @click="pageView = 'preview'">Pratinjau</button>
                </div>

                {{-- Tombol Data Surat + Badge Merah --}}
                <button type="button" @click.stop="modalDataSurat = true; tutupMenu()" class="rt-btn rt-btn-sm" title="Nomor, tanggal, perihal, tujuan (Ctrl+Shift+D)">
                    <span>Data Surat</span>
                    <span x-show="jumlahKurangData > 0" x-cloak class="rt-badge-merah" x-text="jumlahKurangData"></span>
                </button>

                {{-- Tombol Mode Fokus --}}
                <button type="button" @click="toggleModeFokus()" class="rt-btn rt-btn-sm" :class="{ 'rt-btn-primary': modeFokus }" title="Mode Fokus bebas gangguan (Ctrl+Shift+F)">
                    <span x-text="modeFokus ? 'Keluar Fokus' : 'Mode Fokus'"></span>
                </button>

                {{-- Tombol Pengaturan Format (Drawer Kiri agar Pratinjau tetap terlihat) --}}
                <button type="button" @click.stop="modalFormatRt = true; tutupMenu()" class="rt-btn rt-btn-sm" title="Pedoman format, huruf, spasi, kertas &amp; margin">
                    Format
                </button>

                {{-- Tombol Toggle Bar Alat Word Lanjutan --}}
                <button type="button" @click="tampilAlatWord = !tampilAlatWord" class="rt-btn rt-btn-sm" :class="{ 'rt-btn-primary': tampilAlatWord }" title="Tampilkan / sembunyikan menu alat Word lanjutan">
                    Alat Word &#9662;
                </button>

                {{-- Panduan --}}
                <button type="button" @click="modalPanduan = true; tutupMenu()" class="rt-btn rt-btn-sm" title="Panduan menulis &amp; pintasan">?</button>

                {{-- Dropdown Ekspor Ruang Tulis (PDF / Word .docx / CSV / Teks .txt) --}}
                <div class="relative">
                    <button type="button" @click.stop="toggleMenu('eksporRt')" class="rt-btn rt-btn-sm rt-btn-primary">
                        Ekspor &#9662;
                    </button>
                    <div x-show="menuAktif === 'eksporRt'" x-cloak @click.stop style="width: 215px;" class="absolute right-0 mt-1.5 bg-white text-ink-950 ws-dropdown py-1.5 z-50 text-xs">
                        <button type="button" @click="ekspor('formPdf'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold text-hmi-800 cursor-pointer flex justify-between">
                            <span>PDF (1:1 Presisi)</span><span class="font-mono text-[10px] text-ink-500">Ctrl+P</span>
                        </button>
                        <button type="button" @click="ekspor('formDocx'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">
                            Word (.docx)
                        </button>
                        <button type="button" @click="ekspor('formCsv'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">
                            CSV Tabel (.csv)
                        </button>
                        <button type="button" @click="ekspor('formTxt'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">
                            Teks Polos (.txt)
                        </button>
                    </div>
                </div>
            </div>

            {{-- BARIS ALAT LANJUTAN MS WORD (DAPAT DILIPAT AGAR TENANG ALA RUANG TULIS) --}}
            <div class="ws-menubar" x-show="tampilAlatWord && !modeFokus" x-cloak>
                <div class="flex items-center gap-1 min-w-0 flex-wrap">
                    <button type="button" class="ws-menu-btn" :disabled="!bisaUndo" title="Undo (Ctrl+Z)" @mousedown.prevent @click="undoAksi()">&#8630; Undo</button>
                    <button type="button" class="ws-menu-btn" :disabled="!bisaRedo" title="Redo (Ctrl+Y)" @mousedown.prevent @click="redoAksi()">&#8631; Redo</button>

                    {{-- Menu File --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('file')">File &#9662;</button>
                        <div x-show="menuAktif === 'file'" x-cloak class="absolute left-0 mt-1 w-60 bg-white text-ink-950 ws-dropdown py-1 z-50 text-xs">
                            <button type="button" @click="simpanManual(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold flex justify-between cursor-pointer">
                                <span>Simpan Dokumen</span><span class="font-mono text-ink-500">Ctrl+S</span>
                            </button>
                            <button type="button" @click="ekspor('formPdf'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold text-hmi-800 cursor-pointer">
                                Save As &rarr; Unduh PDF (<span x-text="labelKertas"></span>)
                            </button>
                            <button type="button" @click="ekspor('formDocx'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">
                                Save As &rarr; Unduh Word (.docx)
                            </button>
                            <button type="button" @click="ekspor('formCsv'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">
                                Save As &rarr; Unduh CSV (Tabel)
                            </button>
                            @if($bolehEditKanvas)
                                <div class="border-t border-line-200 my-1"></div>
                                <button type="button" @click="jalankanSmartCleanup(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold text-hmi-800 cursor-pointer">
                                    Smart Cleanup (Rapikan Dokumen)
                                </button>
                                <button type="button" @click="konfirmasiReset = true; tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-danger-50 text-danger-700 font-semibold cursor-pointer">
                                    Reset ke Format Bawaan
                                </button>
                            @endif
                        </div>
                    </div>

                    @if($bolehEditKanvas)
                        {{-- Menu Custom Page Layout (Default: Legal Portrait + Custom Margins Word + 3 Unit Kop) --}}
                        <div class="relative">
                            <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('layout')">Layout &#9662;</button>
                            <div x-show="menuAktif === 'layout'" x-cloak @click.stop class="absolute left-0 mt-1 w-80 bg-white text-ink-950 ws-dropdown p-3.5 z-50 text-xs space-y-3">
                                {{-- Pilihan Kop Surat Aktif (BPL / PA / Komisariat) --}}
                                <div class="pb-2.5 border-b border-line-200">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="font-semibold text-ink-800">Kop Surat Aktif</span>
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800" x-text="labelUnitAktif"></span>
                                    </div>
                                    @if($bolehAturHeader)
                                        <div class="grid grid-cols-3 gap-1">
                                            <button type="button" @click="layout.kop_tipe = 'bpl'; tandaiBerubah()"
                                                    :class="layout.kop_tipe === 'bpl' ? 'bg-hmi-700 text-white border-hmi-700' : 'bg-canvas text-ink-800 border-line-300'"
                                                    class="px-2 py-1 rounded border text-[11px] font-semibold cursor-pointer">BPL</button>
                                            <button type="button" @click="layout.kop_tipe = 'pa'; tandaiBerubah()"
                                                    :class="layout.kop_tipe === 'pa' ? 'bg-hmi-700 text-white border-hmi-700' : 'bg-canvas text-ink-800 border-line-300'"
                                                    class="px-2 py-1 rounded border text-[11px] font-semibold cursor-pointer">Bidang PA</button>
                                            <button type="button" @click="layout.kop_tipe = 'komisariat'; tandaiBerubah()"
                                                    :class="layout.kop_tipe === 'komisariat' ? 'bg-hmi-700 text-white border-hmi-700' : 'bg-canvas text-ink-800 border-line-300'"
                                                    class="px-2 py-1 rounded border text-[11px] font-semibold cursor-pointer">Komisariat</button>
                                        </div>
                                    @else
                                        <div class="text-[10.5px] text-ink-500">Header &amp; Kop Surat terkunci dan disinkronkan otomatis oleh pengelola Workspace.</div>
                                    @endif
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block font-semibold text-ink-800 mb-1">Ukuran Kertas</label>
                                        <select x-model="layout.paper_size" @change="tandaiBerubah(); hitungBatasHalaman()" class="w-full rounded border border-line-300 px-2 py-1.5 text-xs">
                                            <option value="legal">Legal (21,59 &times; 35,56 cm / 8,5 &times; 14 in)</option>
                                            <option value="a4">A4 (21,0 &times; 29,7 cm)</option>
                                            <option value="folio">F4 / Folio (21,5 &times; 33,0 cm)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-ink-800 mb-1">Orientasi</label>
                                        <select x-model="layout.orientation" @change="tandaiBerubah()" class="w-full rounded border border-line-300 px-2 py-1.5 text-xs">
                                            <option value="portrait">Portrait (Tegak)</option>
                                            <option value="landscape">Landscape (Mendatar)</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-semibold text-ink-800 mb-1">Font Utama Dokumen</label>
                                    <select x-model="layout.font_family" @change="terapkanLayoutGlobal('font')" class="w-full rounded border border-line-300 px-2.5 py-1.5 text-xs">
                                        <option value="serif">Georgia (Serif Resmi)</option>
                                        <option value="bookman">Bookman Old Style</option>
                                        <option value="times">Times New Roman</option>
                                        <option value="tahoma">Tahoma</option>
                                        <option value="sans">Plus Jakarta Sans (Modern)</option>
                                        <option value="arial">Arial</option>
                                        <option value="calibri">Calibri</option>
                                        <option value="mono">Courier New / Mono</option>
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block font-semibold text-ink-800 mb-1">Ukuran Font</label>
                                        <select x-model.number="layout.font_size" @change="terapkanLayoutGlobal('size')" class="w-full rounded border border-line-300 px-2 py-1.5 text-xs font-mono">
                                            <option :value="9">9 pt</option>
                                            <option :value="10">10 pt</option>
                                            <option :value="11">11 pt</option>
                                            <option :value="12">12 pt</option>
                                            <option :value="13">13 pt</option>
                                            <option :value="14">14 pt</option>
                                            <option :value="15">15 pt</option>
                                            <option :value="16">16 pt</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-ink-800 mb-1">Spasi Baris</label>
                                        <select x-model.number="layout.line_height" @change="terapkanLayoutGlobal('line_height')" class="w-full rounded border border-line-300 px-2 py-1.5 text-xs font-mono">
                                            <option :value="1.0">1.0</option>
                                            <option :value="1.15">1.15</option>
                                            <option :value="1.3">1.3</option>
                                            <option :value="1.5">1.5</option>
                                            <option :value="1.75">1.75</option>
                                            <option :value="2.0">2.0</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="pt-2 border-t border-line-200">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="font-semibold text-ink-800">Margin Kertas (mm)</span>
                                        <div class="flex gap-1">
                                            <button type="button" @click="setPresetMargin(12,14,12,14)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">Sempit</button>
                                            <button type="button" @click="setPresetMargin(18,20,18,20)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">Standar</button>
                                            <button type="button" @click="setPresetMargin(25.4,25.4,25.4,25.4)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">Normal 1&quot;</button>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="text-[11px] text-ink-600">Atas
                                            <input type="number" step="0.1" min="2" max="60" x-model.number="layout.margin_top" @input="tandaiBerubah()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 text-xs font-mono">
                                        </label>
                                        <label class="text-[11px] text-ink-600">Bawah
                                            <input type="number" step="0.1" min="2" max="60" x-model.number="layout.margin_bottom" @input="tandaiBerubah()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 text-xs font-mono">
                                        </label>
                                        <label class="text-[11px] text-ink-600">Kiri
                                            <input type="number" step="0.1" min="2" max="60" x-model.number="layout.margin_left" @input="tandaiBerubah()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 text-xs font-mono">
                                        </label>
                                        <label class="text-[11px] text-ink-600">Kanan
                                            <input type="number" step="0.1" min="2" max="60" x-model.number="layout.margin_right" @input="tandaiBerubah()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 text-xs font-mono">
                                        </label>
                                    </div>
                                    <button type="button" @click="bukaPageSetup(); tutupMenu()"
                                            class="mt-2.5 w-full py-1.5 rounded-md bg-hmi-50 hover:bg-hmi-100 border border-hmi-200 text-hmi-900 font-bold text-xs cursor-pointer">
                                        Custom Margins &amp; Page Setup...
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Tombol Cepat Custom Margins / Page Setup & Penggaris (Ruler) --}}
                        <button type="button" class="ws-menu-btn" @click="bukaPageSetup(); tutupMenu()" title="Custom Margins &amp; Page Setup (Inci / cm / mm + Gutter)">
                            Margins
                        </button>
                        <button type="button" class="ws-menu-btn" :class="{ 'aktif-top': tampilRuler }" @click="tampilRuler = !tampilRuler" title="Tampilkan / Sembunyikan Penggaris (Ruler)">
                            Penggaris
                        </button>

                        {{-- Menu Sisipkan (Lengkap: Tabel, Gambar, Grafik, LaTeX, TTD, TOC, Cover, Callout, HR, Page Break) --}}
                        <div class="relative">
                            <button type="button" class="ws-menu-btn" @click.stop="simpanSeleksi(); toggleMenu('sisipkan')">Sisipkan &#9662;</button>
                            <div x-show="menuAktif === 'sisipkan'" x-cloak class="absolute left-0 mt-1 w-64 bg-white text-ink-950 ws-dropdown py-1 z-50 text-xs">
                                <button type="button" @click="modalTabel = true; tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">+ Tabel Kustom (Baris &times; Kolom)</button>
                                <button type="button" @click="tutupMenu(); $refs.inputUnggahGambar.click()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">+ Unggah Gambar (PNG / JPG / WEBP)</button>
                                <button type="button" @click="bukaModalGrafik(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold text-hmi-800 cursor-pointer">+ Grafik / Chart (Batang, Garis, Pie)</button>
                                <button type="button" @click="modalRumus = true; tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">+ Rumus / Equations (LaTeX)</button>
                                <div class="border-t border-line-200 my-1"></div>
                                <button type="button" @click="sisipkanBlokTtd('preset'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold text-hmi-800 cursor-pointer">+ Blok Footer &amp; TTD Resmi (Preset)</button>
                                <button type="button" @click="sisipkanBlokTtd('1kolom'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Blok TTD 1 Kolom (Tunggal)</button>
                                <button type="button" @click="sisipkanBlokTtd('3kolom'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Blok TTD 3 Kolom (Mengetahui)</button>
                                <div class="border-t border-line-200 my-1"></div>
                                <button type="button" @click="sisipkanDaftarIsi(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Daftar Isi (Table of Contents)</button>
                                <button type="button" @click="sisipkanDaftarTabelGambar(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Daftar Tabel &amp; Gambar</button>
                                <button type="button" @click="modalCover = true; tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">+ Halaman Sampul (Cover Title)</button>
                                <div class="border-t border-line-200 my-1"></div>
                                <button type="button" @click="sisipkanCallout(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Kotak Sorotan (Callout)</button>
                                <button type="button" @click="sisipkanGaris(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Garis Pemisah (HR)</button>
                                <button type="button" @click="sisipkanPageBreak(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Pemisah Halaman (Page Break)</button>
                            </div>
                        </div>

                        {{-- Reference Manager (Referensi & Sitasi) --}}
                        <button type="button" class="ws-menu-btn" @click="simpanSeleksi(); modalReferensi = true; tutupMenu()">
                            Referensi
                            <span x-show="referensi.length > 0" x-cloak class="px-1.5 rounded font-mono text-[10px]" style="background: rgba(255,255,255,0.2);" x-text="referensi.length"></span>
                        </button>
                    @endif

                    {{-- Replace Text --}}
                    <button type="button" class="ws-menu-btn" @click="modalReplace = true; tutupMenu()">Replace</button>

                    {{-- Catatan Revisi (Lecturer / Pengurus Revisions — Semua Peran Akses Workspace) --}}
                    <button type="button" class="ws-menu-btn" @click="modalRevisi = true; tutupMenu()">
                        Revisi
                        <span x-show="jumlahRevisiAktif > 0" x-cloak class="px-1.5 rounded font-mono text-[10px] font-bold" style="background: #D97706; color: #FFFFFF;" x-text="jumlahRevisiAktif"></span>
                    </button>

                    {{-- Data Dokumen (Selecting Documents) --}}
                    @if(count($daftarSumber) > 0)
                        <div class="relative">
                            <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('data')">Dokumen &#9662;</button>
                            <div x-show="menuAktif === 'data'" x-cloak class="absolute left-0 mt-1 w-72 bg-white text-ink-950 ws-dropdown py-1 z-50 text-xs" style="max-height: 300px; overflow-y: auto;">
                                @foreach($daftarSumber as $src)
                                    <a href="{{ $src['url'] }}"
                                       class="block px-3.5 py-2 truncate {{ $src['aktif'] ? 'bg-hmi-50 text-hmi-900 font-bold' : 'hover:bg-canvas text-ink-800' }}">
                                        {{ $src['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Panduan --}}
                    <button type="button" class="ws-menu-btn" @click="modalPanduan = true; tutupMenu()">Panduan</button>
                </div>

                {{-- KANAN: DARK MODE + AUTO SAVE + SIMPAN + EKSPOR --}}
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="toggleDarkMode()" class="ws-menu-btn" style="background: #456086; border-color: #56739C;" :title="darkMode ? 'Beralih ke Tema Terang' : 'Beralih ke Tema Gelap'">
                        <span x-text="darkMode ? 'Terang' : 'Gelap'"></span>
                    </button>

                    <button type="button"
                            @click="autoSave = !autoSave; if (!autoSave) clearTimeout(timerAutoSave)"
                            class="flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-semibold cursor-pointer"
                            style="background: #456086; color: #FFFFFF; border: 1px solid #56739C;">
                        <span>Auto Save</span>
                        <span class="ws-switch" :style="autoSave ? 'background:#F8BD8D' : 'background:#24344B'">
                            <span class="ws-switch-knob" :style="autoSave ? 'left:18px' : 'left:2px'"></span>
                        </span>
                    </button>

                    <button type="button" @click="simpanManual()"
                            class="px-3 py-1 rounded text-xs font-bold cursor-pointer"
                            style="background: #FFFFFF; color: #334866; border: 1px solid #FFFFFF;">
                        Simpan
                    </button>
                    <button type="button" @click="ekspor('formPdf')"
                            class="px-3 py-1 rounded bg-hmi-700 hover:bg-hmi-600 text-white text-xs font-semibold cursor-pointer"
                            style="border: 1px solid #6B88B1;">
                        Unduh PDF
                    </button>
                    <button type="button" @click="ekspor('formCsv')"
                            class="px-2.5 py-1 rounded text-xs font-semibold cursor-pointer"
                            style="background: #456086; color: #FFFFFF; border: 1px solid #56739C;">
                        CSV
                    </button>
                </div>
            </div>

            {{-- BARIS 2: TOOLBAR FORMAT --}}
            @if($bolehEditKanvas)
                {{-- RIBBON LENGKAP MICROSOFT WORD (SINKRON UNTUK SUPER ADMIN, ADMIN PA, & ADMIN BPL) --}}
                <div class="ws-ribbon">
                    <select @mousedown="simpanSeleksi()" @focus="simpanSeleksi()" @change="terapkanBlok($event.target.value); $event.target.value='p'" class="ws-select" title="Gaya Paragraf">
                        <option value="p">Paragraf</option>
                        <option value="h1">Judul Besar (H1)</option>
                        <option value="h2">Sub Judul (H2)</option>
                        <option value="h3">Bagian (H3)</option>
                        <option value="blockquote">Kutipan</option>
                    </select>

                    <select @mousedown="simpanSeleksi()" @focus="simpanSeleksi()" @change="terapkanFontTeks($event.target.value); $event.target.value=''" class="ws-select" style="max-width: 132px;" title="Jenis Huruf Teks Terpilih">
                        <option value="">Jenis Font</option>
                        <option value="'Bookman Old Style', Georgia, serif">Bookman Old Style</option>
                        <option value="Georgia, serif">Georgia</option>
                        <option value="'Times New Roman', serif">Times New Roman</option>
                        <option value="Tahoma, Geneva, sans-serif">Tahoma</option>
                        <option value="'Plus Jakarta Sans', sans-serif">Plus Jakarta Sans</option>
                        <option value="Arial, sans-serif">Arial</option>
                        <option value="Calibri, sans-serif">Calibri</option>
                        <option value="'Courier New', monospace">Courier New</option>
                    </select>

                    <select @mousedown="simpanSeleksi()" @focus="simpanSeleksi()" @change="terapkanUkuranTeks($event.target.value); $event.target.value=''" class="ws-select font-mono" title="Ukuran Huruf Teks Terpilih">
                        <option value="">Ukuran</option>
                        <option value="9">9 pt</option>
                        <option value="10">10 pt</option>
                        <option value="11">11 pt</option>
                        <option value="12">12 pt</option>
                        <option value="14">14 pt</option>
                        <option value="16">16 pt</option>
                        <option value="18">18 pt</option>
                        <option value="22">22 pt</option>
                    </select>

                    <span class="ws-sep"></span>

                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.bold }" title="Tebal (Ctrl+B)" @mousedown.prevent @click="exec('bold')"><strong>B</strong></button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.italic }" title="Miring (Ctrl+I)" @mousedown.prevent @click="exec('italic')"><em>I</em></button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.underline }" title="Garis Bawah (Ctrl+U)" @mousedown.prevent @click="exec('underline')"><span style="text-decoration: underline;">U</span></button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.strike }" title="Coret" @mousedown.prevent @click="exec('strikeThrough')"><span style="text-decoration: line-through;">S</span></button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.sub }" title="Subscript" @mousedown.prevent @click="exec('subscript')">X<sub>2</sub></button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.sup }" title="Superscript" @mousedown.prevent @click="exec('superscript')">X<sup>2</sup></button>

                    {{-- Change Case --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" title="Ubah Huruf Besar/Kecil" @mousedown.prevent @click.stop="simpanSeleksi(); toggleMenu('case')">Aa &#9662;</button>
                        <div x-show="menuAktif === 'case'" x-cloak @mousedown.prevent class="absolute left-0 mt-1 w-48 bg-white text-ink-950 ws-dropdown py-1 z-50 text-xs">
                            <button type="button" @click="ubahKasus('upper'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">HURUF BESAR (UPPERCASE)</button>
                            <button type="button" @click="ubahKasus('lower'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">huruf kecil (lowercase)</button>
                            <button type="button" @click="ubahKasus('title'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">Kapital Setiap Kata</button>
                        </div>
                    </div>

                    {{-- Warna Teks --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" title="Warna Teks" @mousedown.prevent @click.stop="simpanSeleksi(); toggleMenu('warnaTeks')">
                            <span style="border-bottom: 3px solid #0B3B21; line-height: 1;">A</span> &#9662;
                        </button>
                        <div x-show="menuAktif === 'warnaTeks'" x-cloak @click.stop class="absolute left-0 mt-1 w-44 bg-white text-ink-950 ws-dropdown p-2.5 z-50 text-xs">
                            <div class="text-[10.5px] font-bold text-ink-600 mb-1.5">Warna Teks</div>
                            <div class="flex flex-wrap gap-1.5 mb-2">
                                <button type="button" class="ws-swatch" style="background:#141A17" title="Hitam" @mousedown.prevent @click="terapkanWarnaTeks('#141A17')"></button>
                                <button type="button" class="ws-swatch" style="background:#0B3B21" title="Hijau HMI Tua" @mousedown.prevent @click="terapkanWarnaTeks('#0B3B21')"></button>
                                <button type="button" class="ws-swatch" style="background:#0F6A36" title="Hijau HMI" @mousedown.prevent @click="terapkanWarnaTeks('#0F6A36')"></button>
                                <button type="button" class="ws-swatch" style="background:#526058" title="Abu Gelap" @mousedown.prevent @click="terapkanWarnaTeks('#526058')"></button>
                                <button type="button" class="ws-swatch" style="background:#B42318" title="Merah" @mousedown.prevent @click="terapkanWarnaTeks('#B42318')"></button>
                                <button type="button" class="ws-swatch" style="background:#9A6B12" title="Emas" @mousedown.prevent @click="terapkanWarnaTeks('#9A6B12')"></button>
                                <button type="button" class="ws-swatch" style="background:#1D4ED8" title="Biru" @mousedown.prevent @click="terapkanWarnaTeks('#1D4ED8')"></button>
                            </div>
                            <label class="flex items-center justify-between text-[11px] text-ink-600">
                                <span>Kustom:</span>
                                <input type="color" value="#0B3B21" @input="terapkanWarnaTeks($event.target.value)" class="w-8 h-6 border-0 bg-transparent cursor-pointer">
                            </label>
                        </div>
                    </div>

                    {{-- Highlight --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" title="Sorotan Teks" @mousedown.prevent @click.stop="simpanSeleksi(); toggleMenu('highlight')">
                            <span style="background: #FEF08A; color: #141A17; padding: 0 3px; border-radius: 2px;">ab</span> &#9662;
                        </button>
                        <div x-show="menuAktif === 'highlight'" x-cloak @click.stop class="absolute left-0 mt-1 w-44 bg-white text-ink-950 ws-dropdown p-2.5 z-50 text-xs">
                            <div class="text-[10.5px] font-bold text-ink-600 mb-1.5">Warna Sorotan</div>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" class="ws-swatch" style="background:#FFFFFF" title="Tanpa Sorotan" @mousedown.prevent @click="terapkanSorotan('transparent')"></button>
                                <button type="button" class="ws-swatch" style="background:#FEF08A" title="Kuning" @mousedown.prevent @click="terapkanSorotan('#FEF08A')"></button>
                                <button type="button" class="ws-swatch" style="background:#DCFCE7" title="Hijau Muda" @mousedown.prevent @click="terapkanSorotan('#DCFCE7')"></button>
                                <button type="button" class="ws-swatch" style="background:#DBEAFE" title="Biru Muda" @mousedown.prevent @click="terapkanSorotan('#DBEAFE')"></button>
                                <button type="button" class="ws-swatch" style="background:#FEE2E2" title="Merah Muda" @mousedown.prevent @click="terapkanSorotan('#FEE2E2')"></button>
                                <button type="button" class="ws-swatch" style="background:#F3F4F6" title="Abu Muda" @mousedown.prevent @click="terapkanSorotan('#F3F4F6')"></button>
                            </div>
                        </div>
                    </div>

                    <span class="ws-sep"></span>

                    {{-- NUMBERING LIBRARY (GALERI PENOMORAN ALA MS WORD) --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.ol }" title="Numbering Library (Galeri Penomoran)" @mousedown.prevent @click.stop="simpanSeleksi(); toggleMenu('penomoran')">1. &#9662;</button>
                        <div x-show="menuAktif === 'penomoran'" x-cloak @click.stop class="absolute left-0 mt-1 w-72 bg-white text-ink-950 ws-dropdown p-3 z-50 text-xs">
                            <div class="font-bold text-ink-800 mb-2">Numbering Library</div>
                            <div class="ws-num-grid mb-2.5">
                                <button type="button" class="ws-num-card" @mousedown.prevent @click="terapkanPenomoran('none'); tutupMenu()">
                                    <div class="font-bold text-ink-600">None</div>
                                    <div class="text-[9.5px] text-ink-500">Hapus nomor</div>
                                </button>
                                <button type="button" class="ws-num-card font-mono" @mousedown.prevent @click="terapkanPenomoran('decimal'); tutupMenu()">
                                    <div>1. &mdash;</div><div>2. &mdash;</div><div>3. &mdash;</div>
                                </button>
                                <button type="button" class="ws-num-card font-mono" @mousedown.prevent @click="terapkanPenomoran('paren'); tutupMenu()">
                                    <div>1) &mdash;</div><div>2) &mdash;</div><div>3) &mdash;</div>
                                </button>
                                <button type="button" class="ws-num-card font-mono" @mousedown.prevent @click="terapkanPenomoran('lower-alpha'); tutupMenu()">
                                    <div>a. &mdash;</div><div>b. &mdash;</div><div>c. &mdash;</div>
                                </button>
                                <button type="button" class="ws-num-card font-mono" @mousedown.prevent @click="terapkanPenomoran('upper-alpha'); tutupMenu()">
                                    <div>A. &mdash;</div><div>B. &mdash;</div><div>C. &mdash;</div>
                                </button>
                                <button type="button" class="ws-num-card font-mono" @mousedown.prevent @click="terapkanPenomoran('lower-roman'); tutupMenu()">
                                    <div>i. &mdash;</div><div>ii. &mdash;</div><div>iii. &mdash;</div>
                                </button>
                                <button type="button" class="ws-num-card font-mono" @mousedown.prevent @click="terapkanPenomoran('upper-roman'); tutupMenu()">
                                    <div>I. &mdash;</div><div>II. &mdash;</div><div>III. &mdash;</div>
                                </button>
                            </div>
                            <div class="pt-2 border-t border-line-200 flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold text-ink-700">Mulai dari angka:</span>
                                <div class="flex items-center gap-1">
                                    <input type="number" min="1" max="999" x-model.number="nomorMulai" class="w-16 rounded border border-line-300 px-2 py-0.5 text-xs font-mono">
                                    <button type="button" @click="terapkanNomorMulai(); tutupMenu()" class="px-2 py-0.5 rounded bg-hmi-700 text-white text-[11px] font-semibold cursor-pointer">Atur</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- BULLET LIBRARY --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.ul }" title="Bullet Library (Daftar Poin)" @mousedown.prevent @click.stop="simpanSeleksi(); toggleMenu('bullet')">&#8226; &#9662;</button>
                        <div x-show="menuAktif === 'bullet'" x-cloak @click.stop class="absolute left-0 mt-1 w-56 bg-white text-ink-950 ws-dropdown p-2.5 z-50 text-xs">
                            <div class="font-bold text-ink-800 mb-2">Bullet Library</div>
                            <div class="grid grid-cols-2 gap-1.5">
                                <button type="button" class="ws-num-card" @mousedown.prevent @click="terapkanBullet('none'); tutupMenu()">None (Hapus)</button>
                                <button type="button" class="ws-num-card" @mousedown.prevent @click="terapkanBullet('disc'); tutupMenu()">&bull; Bulat Penuh</button>
                                <button type="button" class="ws-num-card" @mousedown.prevent @click="terapkanBullet('circle'); tutupMenu()">&#9675; Lingkaran</button>
                                <button type="button" class="ws-num-card" @mousedown.prevent @click="terapkanBullet('square'); tutupMenu()">&#9642; Kotak</button>
                                <button type="button" class="ws-num-card" @mousedown.prevent @click="terapkanBullet('dash'); tutupMenu()">&mdash; Garis</button>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="ws-tbtn" title="Kurangi Indent Paragraf (-0.25 in)" @mousedown.prevent @click="ubahIndentCepat(-0.25)">&larr;|</button>
                    <button type="button" class="ws-tbtn" title="Tambah Indent Paragraf (+0.25 in)" @mousedown.prevent @click="ubahIndentCepat(0.25)">|&rarr;</button>

                    <span class="ws-sep"></span>

                    {{-- Perataan Teks --}}
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.left }" title="Rata Kiri" @mousedown.prevent @click="exec('justifyLeft')">Kiri</button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.center }" title="Rata Tengah" @mousedown.prevent @click="exec('justifyCenter')">Tengah</button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.right }" title="Rata Kanan" @mousedown.prevent @click="exec('justifyRight')">Kanan</button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.justify }" title="Rata Kanan-Kiri (Justify)" @mousedown.prevent @click="exec('justifyFull')">Justify</button>

                    {{-- Line & Paragraph Spacing (Spasi Baris & Paragraf ala MS Word) --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" title="Line &amp; Paragraph Spacing (Spasi Baris &amp; Paragraf)" @mousedown.prevent @click.stop="simpanSeleksi(); muatPropertiParagraf(); toggleMenu('spasi')">&#8597; Spasi &#9662;</button>
                        <div x-show="menuAktif === 'spasi'" x-cloak @click.stop class="absolute left-0 mt-1 w-60 bg-white text-ink-950 ws-dropdown py-1.5 z-50 text-xs">
                            <div class="px-3 py-1 text-[10.5px] font-bold uppercase tracking-wider text-ink-500">Line Spacing (Spasi Baris)</div>
                            <template x-for="lh in [1.0, 1.15, 1.3, 1.5, 1.75, 2.0, 2.5]" :key="lh">
                                <button type="button" @mousedown.prevent @click="terapkanSpasiBarisParagraf(lh); tutupMenu()"
                                        class="w-full text-left px-3.5 py-1.5 hover:bg-canvas flex items-center justify-between cursor-pointer">
                                    <span class="font-mono font-semibold" x-text="lh.toFixed(lh === 1 || lh === 2 ? 1 : (lh === 1.15 || lh === 1.75 ? 2 : 1))"></span>
                                    <span x-show="Math.abs(Number(para.lineHeight) - lh) < 0.04" class="text-hmi-700 font-bold">&#10003;</span>
                                </button>
                            </template>
                            <div class="border-t border-line-200 my-1"></div>
                            <button type="button" @mousedown.prevent @click="para.before = Number(para.before) > 0 ? 0 : 6; terapkanPropertiParagraf(true); tutupMenu()" class="w-full text-left px-3.5 py-1.5 hover:bg-canvas cursor-pointer">
                                <span x-text="Number(para.before) > 0 ? 'Hapus Spasi Sebelum Paragraf (0 pt)' : 'Tambah Spasi Sebelum Paragraf (6 pt)'"></span>
                            </button>
                            <button type="button" @mousedown.prevent @click="para.after = Number(para.after) > 0 ? 0 : 8; terapkanPropertiParagraf(true); tutupMenu()" class="w-full text-left px-3.5 py-1.5 hover:bg-canvas cursor-pointer">
                                <span x-text="Number(para.after) > 0 ? 'Hapus Spasi Sesudah Paragraf (0 pt)' : 'Tambah Spasi Sesudah Paragraf (8 pt)'"></span>
                            </button>
                            <div class="border-t border-line-200 my-1"></div>
                            <button type="button" @mousedown.prevent @click="menuAktif = 'paragraf'" class="w-full text-left px-3.5 py-1.5 hover:bg-hmi-50 font-semibold text-hmi-800 cursor-pointer">
                                Opsi Indent &amp; Spacing Lengkap...
                            </button>
                        </div>
                    </div>

                    {{-- Paragraph Indent & Spacing ala MS Word (Left, Right, First Line, Before pt, After pt) --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" title="Paragraph Indent &amp; Spacing (Left, Right, First Line, Before, After)" @mousedown.prevent @click.stop="simpanSeleksi(); muatPropertiParagraf(); toggleMenu('paragraf')">Paragraf &#9662;</button>
                        <div x-show="menuAktif === 'paragraf'" x-cloak @click.stop class="absolute left-0 mt-1 w-80 bg-white text-ink-950 ws-dropdown p-3.5 z-50 text-xs space-y-3">
                            <div class="flex items-center justify-between border-b border-line-200 pb-2">
                                <span class="font-bold text-ink-950">Paragraph &mdash; Indent &amp; Spacing</span>
                                <div class="flex rounded border border-line-300 overflow-hidden text-[10px] font-semibold">
                                    <button type="button" @click="ubahSatuanPara('in')" :class="para.unit === 'in' ? 'bg-hmi-700 text-white' : 'bg-canvas text-ink-700'" class="px-1.5 py-0.5 cursor-pointer">Inci (&quot;)</button>
                                    <button type="button" @click="ubahSatuanPara('cm')" :class="para.unit === 'cm' ? 'bg-hmi-700 text-white' : 'bg-canvas text-ink-700'" class="px-1.5 py-0.5 cursor-pointer">cm</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-2">
                                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-ink-500">Indent (<span x-text="para.unit === 'in' ? '&quot;' : 'cm'"></span>)</div>
                                    <label class="block text-[11px] text-ink-700">Left:
                                        <input type="number" step="0.1" min="0" max="6" x-model.number="para.left" @input="terapkanPropertiParagraf(false)" @change="catatRiwayatSekarang()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                    </label>
                                    <label class="block text-[11px] text-ink-700">Right:
                                        <input type="number" step="0.1" min="0" max="6" x-model.number="para.right" @input="terapkanPropertiParagraf(false)" @change="catatRiwayatSekarang()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                    </label>
                                    <label class="block text-[11px] text-ink-700">First Line:
                                        <input type="number" step="0.1" min="-3" max="4" x-model.number="para.firstLine" @input="terapkanPropertiParagraf(false)" @change="catatRiwayatSekarang()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                    </label>
                                </div>
                                <div class="space-y-2">
                                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-ink-500">Spacing (pt)</div>
                                    <label class="block text-[11px] text-ink-700">Before (pt):
                                        <input type="number" step="0.2" min="0" max="72" x-model.number="para.before" @input="terapkanPropertiParagraf(false)" @change="catatRiwayatSekarang()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                    </label>
                                    <label class="block text-[11px] text-ink-700">After (pt):
                                        <input type="number" step="0.2" min="0" max="72" x-model.number="para.after" @input="terapkanPropertiParagraf(false)" @change="catatRiwayatSekarang()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                    </label>
                                    <label class="block text-[11px] text-ink-700">Line Spacing:
                                        <select x-model.number="para.lineHeight" @change="terapkanPropertiParagraf(true)" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                            <option :value="1.0">1.0 (Single)</option>
                                            <option :value="1.15">1.15</option>
                                            <option :value="1.3">1.3</option>
                                            <option :value="1.5">1.5</option>
                                            <option :value="1.75">1.75</option>
                                            <option :value="2.0">2.0 (Double)</option>
                                            <option :value="2.5">2.5</option>
                                        </select>
                                    </label>
                                </div>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-line-200">
                                <button type="button" @mousedown.prevent @click="resetIndentSpacing()" class="px-2.5 py-1 rounded border border-line-300 text-[11px] font-semibold cursor-pointer">Reset ke 0</button>
                                <button type="button" @click="terapkanPropertiParagraf(true); tutupMenu()" class="px-3 py-1 rounded bg-hmi-700 text-white text-[11px] font-semibold cursor-pointer">Terapkan</button>
                            </div>
                        </div>
                    </div>

                    <span class="ws-sep"></span>

                    {{-- Sisipkan Cepat, Smart Cleanup, Reset Paragraf, Bersihkan Format --}}
                    <button type="button" class="ws-tbtn" title="Sisipkan Tabel Kustom" @mousedown.prevent @click="simpanSeleksi(); modalTabel = true">+ Tabel</button>
                    <button type="button" class="ws-tbtn" title="Unggah Gambar" @mousedown.prevent @click="simpanSeleksi(); $refs.inputUnggahGambar.click()">+ Gambar</button>
                    <button type="button" class="ws-tbtn" title="Sisipkan Grafik (Chart)" @mousedown.prevent @click="simpanSeleksi(); bukaModalGrafik()">+ Grafik</button>
                    <button type="button" class="ws-tbtn" title="Sisipkan Rumus / LaTeX" @mousedown.prevent @click="simpanSeleksi(); modalRumus = true">&Sigma; Rumus</button>
                    <button type="button" class="ws-tbtn" title="Sisipkan Blok TTD Resmi" @mousedown.prevent @click="sisipkanBlokTtd('preset')">+ TTD</button>
                    <button type="button" class="ws-tbtn" title="Pemisah Halaman (Page Break)" @mousedown.prevent @click="sisipkanPageBreak()">Page Break</button>
                    <button type="button" class="ws-tbtn" title="Sisipkan rincian dengan titik dua sejajar (Nama : ..., Waktu : ...)" @mousedown.prevent @click="sisipkanRincianSejajar()">&equiv; Rincian</button>
                    <div class="relative">
                        <button type="button" class="ws-tbtn" title="Sisipkan kalimat pembuka / penutup baku HMI" @mousedown.prevent @click.stop="simpanSeleksi(); toggleMenu('kalimatBaku')">&#10077; Kalimat baku</button>
                        <div x-show="menuAktif === 'kalimatBaku'" x-cloak @click.stop class="absolute right-0 mt-1 w-80 bg-white text-ink-950 ws-dropdown py-1.5 z-50 text-xs">
                            <div class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-ink-500">Kalimat Baku Surat Resmi &amp; HMI</div>
                            <button type="button" @click="sisipkanKalimatBaku('Assalamu\'alaikum Wr. Wb.', true); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas font-semibold italic cursor-pointer">Assalamu'alaikum Wr. Wb.</button>
                            <button type="button" @click="sisipkanKalimatBaku('Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan hidayah-Nya kepada kita semua dalam menjalankan aktivitas keseharian. Aamiin.'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">Pembuka: Teriring salam dan doa...</button>
                            <button type="button" @click="sisipkanKalimatBaku('Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Pengurus HMI Cabang (P) Kabupaten Bekasi dengan ini menyampaikan:'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">Pembuka SK/Mandat: Dengan senantiasa mengharap...</button>
                            <button type="button" @click="sisipkanKalimatBaku('Demikian surat ini kami sampaikan, atas perhatian dan kerja sama yang baik kami ucapkan terima kasih.'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">Penutup: Demikian surat ini kami sampaikan...</button>
                            <button type="button" @click="sisipkanKalimatBaku('Billahittaufiq Wal Hidayah', true); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas font-semibold italic cursor-pointer">Billahittaufiq Wal Hidayah</button>
                            <button type="button" @click="sisipkanKalimatBaku('Wassalamu\'alaikum Wr. Wb.', true); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas font-semibold italic cursor-pointer">Wassalamu'alaikum Wr. Wb.</button>
                        </div>
                    </div>
                    <button type="button" class="ws-tbtn" title="Smart Cleanup (rapikan spasi ganda &amp; paragraf kosong)" @mousedown.prevent @click="jalankanSmartCleanup()">Smart Cleanup</button>
                    <button type="button" class="ws-tbtn" title="Reset Paragraf" @mousedown.prevent @click="resetParagraf()">&para; Reset</button>
                    <button type="button" class="ws-tbtn" title="Bersihkan Format Teks (Tx)" @mousedown.prevent @click="bersihkanFormat()">T<sub>x</sub></button>
                </div>

                {{-- SUB-TOOLBAR KONTEKSTUAL TABEL (PINDAH SEL/BARIS/KOLOM MANUAL, LEBAR KOLOM, MERGE/SPLIT, WARNA, BORDER) --}}
                <div x-show="dalamTabel" x-cloak class="ws-ctx-bar">
                    <span class="font-bold uppercase tracking-wider">Tabel:</span>
                    <button type="button" @mousedown.prevent @click="tambahBarisTabel('atas')" title="Sisip baris di atas">+Brs Atas</button>
                    <button type="button" @mousedown.prevent @click="tambahBarisTabel('bawah')" title="Sisip baris di bawah">+Brs Bawah</button>
                    <button type="button" @mousedown.prevent @click="pindahBarisTabel(-1)" title="Pindahkan baris ini ke atas">&uarr; Baris</button>
                    <button type="button" @mousedown.prevent @click="pindahBarisTabel(1)" title="Pindahkan baris ini ke bawah">&darr; Baris</button>
                    <button type="button" @mousedown.prevent @click="tambahKolomTabel()" title="Tambah kolom baru">+Kolom</button>
                    <button type="button" @mousedown.prevent @click="pindahKolomTabel(-1)" title="Pindahkan kolom ini ke kiri">&larr; Kolom</button>
                    <button type="button" @mousedown.prevent @click="pindahKolomTabel(1)" title="Pindahkan kolom ini ke kanan">&rarr; Kolom</button>
                    <span class="mx-0.5 opacity-60">|</span>
                    <button type="button" :class="{ 'aktif-ctx': modeGeserSel }" @mousedown.prevent @click="toggleModeGeserSel()" title="Aktifkan drag &amp; drop sel tabel secara manual dengan mouse">
                        <span x-text="modeGeserSel ? 'Geser Sel: ON' : 'Geser Sel (Drag)'"></span>
                    </button>
                    <button type="button" @mousedown.prevent @click="tukarSelArah('kiri')" title="Tukar isi sel ini dengan sel di kirinya">Sel &larr;</button>
                    <button type="button" @mousedown.prevent @click="tukarSelArah('kanan')" title="Tukar isi sel ini dengan sel di kanannya">Sel &rarr;</button>
                    <button type="button" @mousedown.prevent @click="tukarSelArah('atas')" title="Tukar isi sel ini dengan sel di atasnya">Sel &uarr;</button>
                    <button type="button" @mousedown.prevent @click="tukarSelArah('bawah')" title="Tukar isi sel ini dengan sel di bawahnya">Sel &darr;</button>
                    <span class="mx-0.5 opacity-60">|</span>
                    <label class="flex items-center gap-1 font-semibold" title="Atur lebar kolom sel aktif (px) — atau seret garis kanan sel">
                        <span>Lebar:</span>
                        <input type="number" min="20" max="640" x-model.number="lebarSelAktif" @input="ubahLebarKolomSel()" @change="catatRiwayatSekarang()" class="ws-ctx-input">
                    </label>
                    <button type="button" @mousedown.prevent @click="gabungSelKanan()" title="Gabung sel dengan kolom kanan">Gabung &rarr;</button>
                    <button type="button" @mousedown.prevent @click="gabungSelBawah()" title="Gabung sel dengan baris bawah">Gabung &darr;</button>
                    <button type="button" @mousedown.prevent @click="pisahSelAktif()" title="Pisahkan sel yang digabung">Pisah</button>
                    <button type="button" @mousedown.prevent @click="toggleBorderTabel()">Border</button>
                    <button type="button" @mousedown.prevent @click="warnaiSelTabel('')" title="Warna sel putih">Putih</button>
                    <button type="button" @mousedown.prevent @click="warnaiSelTabel('#EBF4EE')" title="Warna sel hijau">Hijau</button>
                    <button type="button" @mousedown.prevent @click="warnaiSelTabel('#FEF9C3')" title="Warna sel kuning">Kuning</button>
                    <button type="button" @mousedown.prevent @click="hapusBarisTabel()" class="bahaya">-Baris</button>
                    <button type="button" @mousedown.prevent @click="hapusKolomTabel()" class="bahaya">-Kolom</button>
                    <button type="button" @mousedown.prevent @click="hapusTabelAktif()" class="bahaya">Hapus Tabel</button>
                </div>

                {{-- SUB-TOOLBAR KONTEKSTUAL GAMBAR --}}
                <div x-show="gambarAktif" x-cloak class="ws-ctx-bar">
                    <span class="font-bold uppercase tracking-wider">Alat Gambar:</span>
                    <label class="flex items-center gap-1 font-semibold" title="Lebar gambar (px)">
                        <span>L:</span>
                        <input type="number" min="20" max="680" x-model.number="lebarGambarAktif" @input="ubahUkuranGambar('lebar')" @change="catatRiwayatSekarang()" class="ws-ctx-input">
                        <input type="range" min="20" max="650" step="2" x-model.number="lebarGambarAktif" @input="ubahUkuranGambar('lebar')" @change="catatRiwayatSekarang()" style="width: 78px;">
                    </label>
                    <label class="flex items-center gap-1 font-semibold" title="Tinggi gambar (px)">
                        <span>T:</span>
                        <input type="number" min="20" max="680" x-model.number="tinggiGambarAktif" @input="ubahUkuranGambar('tinggi')" @change="catatRiwayatSekarang()" class="ws-ctx-input">
                    </label>
                    <button type="button" :class="{ 'aktif-ctx': kunciRasio }" @mousedown.prevent @click="kunciRasio = !kunciRasio">
                        <span x-text="kunciRasio ? 'Rasio: Terkunci' : 'Rasio: Bebas'"></span>
                    </button>
                    <label class="flex items-center gap-1 font-semibold">
                        <span>X:</span>
                        <input type="number" x-model.number="posGambarX" @input="terapkanKoordinatGambar()" @change="catatRiwayatSekarang()" class="ws-ctx-input">
                    </label>
                    <label class="flex items-center gap-1 font-semibold">
                        <span>Y:</span>
                        <input type="number" x-model.number="posGambarY" @input="terapkanKoordinatGambar()" @change="catatRiwayatSekarang()" class="ws-ctx-input">
                    </label>
                    <button type="button" :class="{ 'aktif-ctx': lapisanGambar === 'belakang' }" @mousedown.prevent @click="aturLapisanGambar('belakang')">Di Belakang Teks</button>
                    <button type="button" :class="{ 'aktif-ctx': lapisanGambar === 'depan' }" @mousedown.prevent @click="aturLapisanGambar('depan')">Di Depan Teks</button>
                    <button type="button" @mousedown.prevent @click="resetPosisiGambar()">Reset Posisi</button>
                    <button type="button" x-show="adaStempelDiKanvas" @mousedown.prevent @click="pilihStempelKanvas()">Pilih Stempel</button>
                    <button type="button" @mousedown.prevent @click="hapusGambarAktif()" class="bahaya">Hapus</button>
                </div>
            @else
                {{-- BAR RINGKAS MODE ISI & TINJAU (ADMIN PA / ADMIN BPL) --}}
                <div class="ws-ribbon justify-between">
                    <div class="flex items-center gap-1">
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.bold }" title="Tebal (Ctrl+B)" @mousedown.prevent @click="exec('bold')"><strong>B</strong></button>
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.italic }" title="Miring (Ctrl+I)" @mousedown.prevent @click="exec('italic')"><em>I</em></button>
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.underline }" title="Garis Bawah (Ctrl+U)" @mousedown.prevent @click="exec('underline')"><span style="text-decoration: underline;">U</span></button>
                        <span class="ws-sep"></span>
                        <span class="text-xs px-1.5" :class="darkMode ? 'text-white/80' : 'text-ink-600'">
                            <strong>Mode Isi &amp; Tinjau</strong> &mdash; Format tata letak, margin, &amp; desain kanvas dikelola oleh Super Admin.
                        </span>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800 text-[11px] font-semibold">
                        Siap Isi &amp; Ekspor PDF/CSV
                    </span>
                </div>
            @endif
        </header>

        {{-- INPUT FILE UNGGAH GAMBAR (KHUSUS SUPER ADMIN) --}}
        @if($bolehEditKanvas)
            <input type="file" x-ref="inputUnggahGambar" accept=".png,.jpg,.jpeg,.webp" multiple class="hidden" @change="unggahFileGambar($event.target.files); $event.target.value = ''">
        @endif

        {{-- FORM TERSEMBUNYI UNTUK SIMPAN / EKSPOR PDF / EKSPOR CSV --}}
        <form x-ref="formSimpan" method="POST" action="{{ route('workspace.editor.simpan', $jenis) }}" class="hidden">
            @csrf
            <input type="hidden" name="sumber_tipe" value="{{ $sumberTipe }}">
            <input type="hidden" name="sumber_id" value="{{ $sumberId }}">
            <input type="hidden" name="judul_workspace" value="">
            <input type="hidden" name="konten_json" value="">
        </form>
        <form x-ref="formPdf" method="POST" action="{{ route('workspace.editor.pdf', $jenis) }}" class="hidden">
            @csrf
            <input type="hidden" name="sumber_tipe" value="{{ $sumberTipe }}">
            <input type="hidden" name="sumber_id" value="{{ $sumberId }}">
            <input type="hidden" name="konten_json" value="">
        </form>
        <form x-ref="formCsv" method="POST" action="{{ route('workspace.editor.csv', $jenis) }}" class="hidden">
            @csrf
            <input type="hidden" name="sumber_tipe" value="{{ $sumberTipe }}">
            <input type="hidden" name="sumber_id" value="{{ $sumberId }}">
            <input type="hidden" name="konten_json" value="">
        </form>
        <form x-ref="formDocx" method="POST" action="{{ route('workspace.editor.docx', $jenis) }}" class="hidden">
            @csrf
            <input type="hidden" name="sumber_tipe" value="{{ $sumberTipe }}">
            <input type="hidden" name="sumber_id" value="{{ $sumberId }}">
            <input type="hidden" name="konten_json" value="">
        </form>
        <form x-ref="formTxt" method="POST" action="{{ route('workspace.editor.txt', $jenis) }}" class="hidden">
            @csrf
            <input type="hidden" name="sumber_tipe" value="{{ $sumberTipe }}">
            <input type="hidden" name="sumber_id" value="{{ $sumberId }}">
            <input type="hidden" name="konten_json" value="">
        </form>

        {{-- ================= 3-PANE STUDIO BODY ================= --}}
        <div class="ws-body">
            {{-- PANE 1 (KIRI): OUTLINE STRUKTUR DOKUMEN + DAFTAR HEADING DINAMIS + STATUS --}}
            <aside class="ws-outline" x-show="!modeFokus" :class="{ collapsed: sidebarLipat }">
                <div class="ws-outline-scroll" x-show="! sidebarLipat">
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-70 px-2 mb-2">Struktur Dokumen</div>

                    <button type="button" class="ws-tree-item" @click="scrollKe('word-header')">
                        <span>HEADER &amp; KOP</span>
                        <span class="text-[10px] text-gold-700">Kunci</span>
                    </button>

                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'utama' }" @click="fokusEditor('utama')">
                        <span>HALAMAN UTAMA</span>
                    </button>
                    <div class="ws-tree-sub">
                        <button type="button" class="ws-tree-item" style="font-weight: 500;" @click="fokusEditor('utama')">Isi Dokumen</button>
                        <template x-for="(hd, hi) in daftarHeading" :key="hi">
                            <button type="button" class="ws-tree-item truncate" style="font-weight: 500; font-size: 11px;"
                                    :style="'padding-left:' + (6 + (hd.level - 1) * 8) + 'px;'"
                                    @click="lompatKeHeading(hd)" x-text="hd.text"></button>
                        </template>
                        <button type="button" class="ws-tree-item" style="font-weight: 500;" @click="scrollBawahEditor()">Footer, Stempel &amp; TTD</button>
                    </div>

                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'lampiran' }" @click="bukaLampiran()">
                        <span>LAMPIRAN</span>
                        <span class="text-[10px] text-hmi-700" x-text="punyaLampiran ? 'Aktif' : '+ Buat'"></span>
                    </button>

                    <div class="mt-3 pt-3 border-t border-line-200 px-2 text-[10.5px] opacity-80 space-y-1">
                        <div class="flex justify-between"><span>Kertas:</span><strong x-text="labelKertas + ' (' + (layout.orientation === 'landscape' ? 'L' : 'P') + ')'"></strong></div>
                        <div class="flex justify-between"><span>Kop Surat:</span><strong x-text="layout.kop_tipe === 'pa' ? 'Bidang PA' : 'BPL'"></strong></div>
                        <div class="flex justify-between"><span>Jumlah Kata:</span><strong class="font-mono" x-text="jumlahKata"></strong></div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-line-200 space-y-2">
                        <button type="button" @click="pilihStempelKanvas()" x-show="adaStempelDiKanvas" x-cloak
                                class="block w-full text-center px-2.5 py-1.5 rounded-md border border-hmi-200 bg-hmi-50 hover:bg-hmi-100 text-[11px] font-semibold text-hmi-900 cursor-pointer">
                            Pilih &amp; Geser Stempel
                        </button>
                        @if($bolehAturHeader)
                            <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
                               class="block w-full text-center px-2.5 py-2 rounded-md border border-line-300 bg-canvas hover:bg-hmi-50 text-[11px] font-semibold text-hmi-900">
                                Atur Header &amp; Preset Footer
                            </a>
                        @endif
                    </div>
                </div>

                <div class="ws-outline-footer">
                    <span x-show="! sidebarLipat" class="truncate"
                          :class="statusSimpan === 'tersimpan' ? 'text-hmi-700' : (statusSimpan === 'menyimpan' ? 'text-gold-700' : 'opacity-75')"
                          x-text="labelStatusSimpan"></span>
                    <button type="button" @click="sidebarLipat = !sidebarLipat"
                            class="px-1.5 py-0.5 rounded hover:bg-canvas cursor-pointer"
                            :title="sidebarLipat ? 'Buka Outline' : 'Lipat Outline'"
                            x-text="sidebarLipat ? '&rsaquo;' : '&lsaquo;'"></button>
                </div>
            </aside>

            {{-- PANE 2 (TENGAH): KANVAS MENULIS LANGSUNG ALA MICROSOFT WORD --}}
            <main class="ws-word-pane" x-show="pageView !== 'preview'" :style="pageView === 'editor' ? 'flex: 1 1 100%; border-right: 0;' : ''">
                {{-- Bar mini Page View saat pratinjau disembunyikan --}}
                <div x-show="pageView === 'editor'" x-cloak class="max-w-2xl mx-auto mb-3 flex items-center justify-between gap-2 text-xs">
                    <span class="font-semibold opacity-80">Mode Fokus Menulis (<span x-text="labelKertas"></span>)</span>
                    <div class="flex gap-1">
                        <button type="button" @click="pageView = 'split'" class="px-2.5 py-1 rounded border border-line-300 bg-white text-ink-950 font-semibold cursor-pointer">Split View</button>
                        <button type="button" @click="pageView = 'preview'" class="px-2.5 py-1 rounded border border-line-300 bg-white text-ink-950 font-semibold cursor-pointer">Pratinjau Penuh</button>
                    </div>
                </div>

                @if(session('sukses'))
                    <div class="max-w-2xl mx-auto mb-3 rounded-md bg-hmi-50 border border-hmi-200 text-hmi-900 px-4 py-2 text-xs font-semibold">
                        {{ session('sukses') }}
                    </div>
                @endif
                <div x-show="pesanInfo" x-cloak class="max-w-2xl mx-auto mb-3 rounded-md bg-hmi-50 border border-hmi-200 text-hmi-900 px-4 py-2 text-xs font-semibold flex items-center justify-between gap-2">
                    <span x-text="pesanInfo"></span>
                    <button type="button" @click="pesanInfo = ''" class="text-hmi-800 font-bold cursor-pointer">&times;</button>
                </div>

                {{-- PENGGARIS HORIZONTAL INTERAKTIF ALA MICROSOFT WORD (RULER) --}}
                <div x-show="tampilRuler" x-cloak class="ws-ruler-wrap" x-ref="rulerBar" title="Penggaris (Ruler): seret segitiga hijau untuk First Line Indent, hijau tua untuk Left Indent, emas untuk Right Indent">
                    {{-- Zona Margin Kiri (+ Gutter jika Left) --}}
                    <div class="ws-ruler-margin" style="left: 0;" :style="'width:' + rulerMetrics.leftMarginPx + 'px;'"></div>
                    {{-- Zona Margin Kanan --}}
                    <div class="ws-ruler-margin" style="right: 0;" :style="'width:' + rulerMetrics.rightMarginPx + 'px;'"></div>
                    {{-- Skala & Angka cm --}}
                    <div class="ws-ruler-ticks">
                        <template x-for="tk in rulerTicks" :key="tk.id">
                            <div>
                                <span class="ws-ruler-tick" :style="'left:' + tk.leftPx + 'px; height:' + tk.h + 'px;'"></span>
                                <span x-show="tk.label !== ''" class="ws-ruler-num" :style="'left:' + tk.leftPx + 'px;'" x-text="tk.label"></span>
                            </div>
                        </template>
                    </div>
                    {{-- Marker 1: First Line Indent (Segitiga Atas) --}}
                    <div class="ws-ruler-marker first-line"
                         :style="'left:' + rulerMetrics.firstLinePx + 'px;'"
                         title="First Line Indent (seret kiri/kanan)"
                         @mousedown.prevent.stop="mulaiSeretRuler($event, 'firstLine')"></div>
                    {{-- Marker 2: Left Indent (Segitiga Bawah Kiri) --}}
                    <div class="ws-ruler-marker left-indent"
                         :style="'left:' + rulerMetrics.leftIndentPx + 'px;'"
                         title="Left Indent (seret kiri/kanan)"
                         @mousedown.prevent.stop="mulaiSeretRuler($event, 'left')"></div>
                    {{-- Marker 3: Right Indent (Segitiga Bawah Kanan) --}}
                    <div class="ws-ruler-marker right-indent"
                         :style="'left:' + rulerMetrics.rightIndentPx + 'px;'"
                         title="Right Indent (seret kiri/kanan)"
                         @mousedown.prevent.stop="mulaiSeretRuler($event, 'right')"></div>
                </div>

                <div class="ws-word-sheet"
                     x-ref="wordSheet"
                     :class="{ 'drag-file-over': sedangSeretFile }"
                     :style="gayaKanvasSheet"
                     @dragover.prevent="onSheetDragOver($event)"
                     @dragleave.prevent="onSheetDragLeave($event)"
                     @drop.prevent="onSheetDrop($event)">

                    {{-- KOTAK HANDLE TARIK UBAH UKURAN GAMBAR ALA MICROSOFT WORD --}}
                    @if($bolehEditKanvas)
                        <div x-show="gambarAktif" x-cloak class="ws-resize-box"
                             :style="'left:' + kotakResize.left + 'px; top:' + kotakResize.top + 'px; width:' + kotakResize.width + 'px; height:' + kotakResize.height + 'px;'">
                            <span class="ws-rhandle nw" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeGambar($event, 'nw')"></span>
                            <span class="ws-rhandle ne" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeGambar($event, 'ne')"></span>
                            <span class="ws-rhandle sw" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeGambar($event, 'sw')"></span>
                            <span class="ws-rhandle se" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeGambar($event, 'se')"></span>
                            <span class="ws-rhandle e"  title="Tarik lebar secara bebas" @mousedown.prevent.stop="mulaiResizeGambar($event, 'e')"></span>
                            <span class="ws-rhandle s"  title="Tarik tinggi secara bebas" @mousedown.prevent.stop="mulaiResizeGambar($event, 's')"></span>
                        </div>
                    @endif

                    {{-- OVERLAY DROP FILE GAMBAR --}}
                    @if($bolehEditKanvas)
                        <div x-show="sedangSeretFile" x-cloak class="ws-drop-overlay">
                            <div class="text-sm font-bold">Lepaskan Gambar di Sini (PNG / JPG / WEBP)</div>
                            <div class="text-xs mt-1 text-ink-600">Gambar akan diunggah aman dan disisipkan langsung ke kanvas dokumen.</div>
                        </div>
                    @endif

                    {{-- HEADER TERKUNCI (KOP RICH-TEXT + GARIS KOP MANUAL — TANPA KOTAK BISING) --}}
                    <div id="word-header" class="mb-4 pb-1" style="user-select: none;" contenteditable="false">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-ink-500" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                                Header Kop <span x-text="layout.kop_tipe === 'pa' ? 'Bidang PA' : 'BPL'"></span>
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-ink-600 text-[10px] font-semibold" style="font-family: 'Plus Jakarta Sans', sans-serif;">Terkunci</span>
                        </div>
                        <template x-if="hfCfg.tampilkan_kop">
                            <div class="a4-kop" style="margin-bottom: 6px;">
                                <div class="a4-kop-row">
                                    <template x-if="kopAktifData.logo_base64">
                                        <img :src="kopAktifData.logo_base64" alt="Logo"
                                             :style="'position: relative; left:' + (kopAktifData.logo_x || 0) + 'px; top:' + (kopAktifData.logo_y || 0) + 'px; z-index:' + (kopAktifData.logo_z || 10) + '; width:' + (kopAktifData.logo_width || 58) + 'px; height:' + (kopAktifData.logo_height || 58) + 'px; object-fit: contain; flex-shrink: 0;'">
                                    </template>
                                    <div class="flex-1 a4-kop-rich" style="position: relative; z-index: 5;" :style="'font-family:' + fontHeaderCss" x-html="kopAktifHtml"></div>
                                    <div :style="'width:' + Math.min(24, kopAktifData.logo_width || 58) + 'px; flex-shrink: 0;'"></div>
                                </div>
                                <div x-html="garisKopHtml"></div>
                            </div>
                        </template>
                        @if($isSk || $isMandat)
                            <template x-if="hfCfg.tampilkan_bismillah">
                                <div class="text-center pt-1">
                                    <template x-if="hfCfg.bismillah_base64">
                                        <img :src="hfCfg.bismillah_base64" alt="Bismillah"
                                             :style="'position: relative; left:' + (hfCfg.bismillah_x || 0) + 'px; top:' + (hfCfg.bismillah_y || 0) + 'px; z-index:' + (hfCfg.bismillah_z || 10) + '; width:' + Math.min(340, hfCfg.bismillah_width || 200) + 'px; height:' + (hfCfg.bismillah_height > 0 ? hfCfg.bismillah_height + 'px' : 'auto') + '; margin: 0 auto; object-fit: contain;'">
                                    </template>
                                    <template x-if="!hfCfg.bismillah_base64">
                                        <span class="text-xs italic font-bold">Bismillahirrahmanirrahim</span>
                                    </template>
                                </div>
                            </template>
                        @endif
                    </div>

                    {{-- KANVAS MENULIS LANGSUNG --}}
                    <div x-ref="editorBody"
                         contenteditable="true"
                         spellcheck="false"
                         class="ws-editable {{ $bolehEditKanvas ? 'ws-can-drag-img' : '' }}"
                         @focus="editorAktif = 'body'; bagianAktif = 'utama'"
                         @input="onKetikEditor()"
                         @keyup="cekKonteksKursor()"
                         @mouseup="cekKonteksKursor()"
                         @mousedown="onMouseDownKanvas($event)"
                         @mousemove="onMouseMoveKanvas($event)"
                         @dragstart="onSelDragStart($event)"
                         @dragover="onSelDragOver($event)"
                         @dragleave="onSelDragLeave($event)"
                         @drop="onSelDrop($event)"
                         @dragend="onSelDragEnd()"
                         @paste="onPasteKanvas($event)"></div>

                    {{-- PEMISAH HALAMAN 2: LAMPIRAN --}}
                    <div id="word-lampiran" class="mt-8 pt-6" style="border-top: 2px dashed #B9C8BF;" x-show="punyaLampiran" x-cloak>
                        <div class="flex items-center justify-between gap-2 mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-hmi-800">Halaman 2 &mdash; Lampiran (Edit Langsung di Tabel / Teks)</span>
                            @if($bolehEditKanvas)
                                <button type="button" @click="hapusLampiran()" class="text-[11px] font-semibold text-danger-700 hover:underline cursor-pointer">
                                    Kosongkan Lampiran
                                </button>
                            @endif
                        </div>

                        <div x-ref="editorLampiran"
                             contenteditable="true"
                             spellcheck="false"
                             class="ws-editable {{ $bolehEditKanvas ? 'ws-can-drag-img' : '' }}"
                             style="min-height: 160px;"
                             @focus="editorAktif = 'lampiran'; bagianAktif = 'lampiran'"
                             @input="onKetikEditor()"
                             @keyup="cekKonteksKursor()"
                             @mouseup="cekKonteksKursor()"
                             @mousedown="onMouseDownKanvas($event)"
                             @mousemove="onMouseMoveKanvas($event)"
                             @dragstart="onSelDragStart($event)"
                             @dragover="onSelDragOver($event)"
                             @dragleave="onSelDragLeave($event)"
                             @drop="onSelDrop($event)"
                             @dragend="onSelDragEnd()"
                             @paste="onPasteKanvas($event)"></div>
                    </div>

                    @if($bolehEditKanvas)
                        <div class="mt-6 text-center" x-show="! punyaLampiran" x-cloak style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            <button type="button" @click="bukaLampiran()"
                                    class="px-4 py-2 rounded-md border border-line-300 bg-canvas hover:bg-hmi-50 text-xs font-semibold text-hmi-900 cursor-pointer">
                                + Tambah Halaman Lampiran (Tabel)
                            </button>
                        </div>
                    @endif
                </div>
            </main>

            {{-- PANE 3 (KANAN): LIVE LEGAL / CUSTOM PAPER PREVIEW + PAGE VIEW + SEARCH + ZOOM --}}
            <section class="ws-preview-pane" x-show="pageView !== 'editor'" :style="pageView === 'preview' ? 'flex: 1 1 100%;' : ''">
                <div class="ws-preview-bar">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <input type="text" x-model="cariPreview" @input="updateCariPreview()"
                               placeholder="Cari di preview..."
                               class="rounded-md border border-line-300 px-2.5 py-1 text-xs text-ink-950 bg-white outline-none focus:border-hmi-700"
                               style="width: 156px;">
                        <span x-show="cariPreview.trim() !== ''" x-cloak class="font-mono text-[11px] shrink-0" x-text="jumlahCocok + ' cocok'"></span>
                        <button type="button" x-show="cariPreview.trim() !== ''" x-cloak @click="cariPreview = ''; updateCariPreview()" class="px-1 text-xs cursor-pointer">&times;</button>
                    </div>

                    <div class="flex items-center gap-1.5 flex-wrap font-mono text-xs">
                        <span class="px-2 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800 text-[10.5px] font-bold" x-text="labelDimensiKertas + ' · ' + jumlahTotalHalaman + ' Hal.'"></span>
                        <button type="button" @click="ubahZoom(-10)" class="px-2 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-bold cursor-pointer">&minus;</button>
                        <span class="w-10 text-center font-semibold" x-text="zoom + '%'"></span>
                        <button type="button" @click="ubahZoom(10)" class="px-2 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-bold cursor-pointer">+</button>
                        <button type="button" @click="zoom = 64" class="px-1.5 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-semibold text-[10.5px] cursor-pointer">Fit</button>
                        <button type="button" @click="zoom = 100" class="px-1.5 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-semibold text-[10.5px] cursor-pointer">100%</button>
                    </div>
                </div>

                {{-- Kertas Legal (21,59 x 35,56 cm / 8,5 x 14 in) / Custom Live Preview — 1:1 96-DPI dengan PDF --}}
                <div class="ws-preview-scroll">
                    <div :style="'width:' + Math.round(dimensiKertas.w * zoom / 100) + 'px; min-height:' + Math.round(tinggiTotalPratinjau * zoom / 100) + 'px;'">
                        <div class="a4-scale-wrap" :style="'width:' + dimensiKertas.w + 'px; transform: scale(' + (zoom / 100) + ');'">
                            {{-- HALAMAN UTAMA (DENGAN PENANDA BATAS HALAMAN EXACT 1:1 PDF) --}}
                            <div class="a4-page" x-ref="previewPage1" :style="gayaHalamanKertas">
                                <template x-for="b in batasHalamanList" :key="b.num">
                                    <div class="ws-page-break-guide" :style="'top:' + b.topPx + 'px;'">
                                        <span x-text="'Batas Halaman ' + b.num + ' (' + labelDimensiKertas + ') — Konten di bawah masuk Halaman ' + (b.num + 1) + ' PDF'"></span>
                                    </div>
                                </template>

                                <template x-if="hfCfg.tampilkan_kop">
                                    <div class="a4-kop" :style="'font-family:' + fontHeaderCss">
                                        <div class="a4-kop-row">
                                            <template x-if="kopAktifData.logo_base64">
                                                <img :src="kopAktifData.logo_base64" alt="Logo"
                                                     :style="'position: relative; left:' + (kopAktifData.logo_x || 0) + 'px; top:' + (kopAktifData.logo_y || 0) + 'px; z-index:' + (kopAktifData.logo_z || 10) + '; width:' + (kopAktifData.logo_width || 58) + 'px; height:' + (kopAktifData.logo_height || 58) + 'px; object-fit: contain; flex-shrink: 0;'">
                                            </template>
                                            <div class="flex-1 a4-kop-rich" style="position: relative; z-index: 5;" :style="'font-family:' + fontHeaderCss" x-html="kopAktifHtml"></div>
                                            <div :style="'width:' + Math.min(24, kopAktifData.logo_width || 58) + 'px; flex-shrink: 0;'"></div>
                                        </div>
                                        <div x-html="garisKopHtml"></div>
                                    </div>
                                </template>

                                @if($isSk || $isMandat)
                                    <template x-if="hfCfg.tampilkan_bismillah">
                                        <div style="text-align: center; margin: 6px 0 10px;">
                                            <template x-if="hfCfg.bismillah_base64">
                                                <img :src="hfCfg.bismillah_base64" alt="Bismillah"
                                                     :style="'position: relative; left:' + (hfCfg.bismillah_x || 0) + 'px; top:' + (hfCfg.bismillah_y || 0) + 'px; z-index:' + (hfCfg.bismillah_z || 10) + '; width:' + (hfCfg.bismillah_width || 200) + 'px; height:' + (hfCfg.bismillah_height > 0 ? hfCfg.bismillah_height + 'px' : 'auto') + '; margin: 0 auto; object-fit: contain;'">
                                            </template>
                                            <template x-if="!hfCfg.bismillah_base64">
                                                <div style="font-size: 13px; font-style: italic; font-weight: 700;">Bismillahirrahmanirrahim</div>
                                            </template>
                                        </div>
                                    </template>
                                @endif

                                <div class="a4-rich" x-html="previewBodyHtml"></div>
                            </div>

                            {{-- HALAMAN LAMPIRAN LIVE (KOP & LOGO 1:1 DENGAN PDF) --}}
                            <template x-if="punyaLampiran && lampiranHtml.trim() !== ''">
                                <div class="a4-page" x-ref="previewPageLampiran" :style="gayaHalamanKertas">
                                    <template x-if="hfCfg.tampilkan_kop">
                                        <div class="a4-kop" :style="'font-family:' + fontHeaderCss">
                                            <div class="a4-kop-row">
                                                <template x-if="kopAktifData.logo_base64">
                                                    <img :src="kopAktifData.logo_base64" alt="Logo"
                                                         :style="'position: relative; left:' + (kopAktifData.logo_x || 0) + 'px; top:' + (kopAktifData.logo_y || 0) + 'px; z-index:' + (kopAktifData.logo_z || 10) + '; width:' + (kopAktifData.logo_width || 58) + 'px; height:' + (kopAktifData.logo_height || 58) + 'px; object-fit: contain; flex-shrink: 0;'">
                                                </template>
                                                <div class="flex-1 a4-kop-rich" style="position: relative; z-index: 5;" :style="'font-family:' + fontHeaderCss" x-html="kopAktifHtml"></div>
                                                <div :style="'width:' + Math.min(24, kopAktifData.logo_width || 58) + 'px; flex-shrink: 0;'"></div>
                                            </div>
                                            <div x-html="garisKopHtml"></div>
                                        </div>
                                    </template>
                                    <div class="a4-rich" x-html="previewLampiranHtml"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- ================= MODAL-MODAL FITUR LENGKAP ================= --}}
        @if($bolehEditKanvas)
            {{-- 1. MODAL TABEL KUSTOM --}}
            <div x-show="modalTabel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalTabel = false">
                <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-sm w-full p-5 space-y-3">
                    <h3 class="text-sm font-bold text-ink-950">Sisipkan Tabel Kustom</h3>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jumlah Baris</label>
                            <input type="number" min="1" max="20" x-model.number="tabelBaris" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jumlah Kolom</label>
                            <input type="number" min="1" max="10" x-model.number="tabelKolom" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-sm font-mono">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-ink-700 cursor-pointer">
                        <input type="checkbox" x-model="tabelDenganGaris" class="rounded border-line-300">
                        <span>Tampilkan garis tabel &amp; judul kolom</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTabel = false" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="button" @click="sisipkanTabelKustom(); modalTabel = false" class="px-4 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Sisipkan Tabel</button>
                    </div>
                </div>
            </div>

            {{-- 2. MODAL GRAFIK / CHARTS BUILDER --}}
            <div x-show="modalGrafik" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalGrafik = false">
                <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-2xl w-full p-5 space-y-3" style="max-height: 92vh; overflow-y: auto;">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-ink-950">Pembuat Grafik (Charts)</h3>
                        <button type="button" @click="modalGrafik = false" class="text-ink-500 font-bold cursor-pointer">&times;</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                        <div class="sm:col-span-2">
                            <label class="block font-semibold mb-1">Judul Grafik</label>
                            <input type="text" x-model="chartCfg.judul" @input="gambarPratinjauChart()" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Jenis Grafik</label>
                            <select x-model="chartCfg.tipe" @change="gambarPratinjauChart()" class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs">
                                <option value="bar">Batang (Bar Chart)</option>
                                <option value="line">Garis (Line Chart)</option>
                                <option value="pie">Lingkaran (Pie Chart)</option>
                            </select>
                        </div>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold">Data Grafik</span>
                            <button type="button" @click="chartCfg.rows.push({ label: 'Kategori ' + (chartCfg.rows.length + 1), nilai: 10 }); gambarPratinjauChart()" class="px-2 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800 font-semibold cursor-pointer">+ Tambah Data</button>
                        </div>
                        <template x-for="(row, idx) in chartCfg.rows" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="text" x-model="row.label" @input="gambarPratinjauChart()" placeholder="Label" class="flex-1 rounded border border-line-300 px-2.5 py-1 text-xs">
                                <input type="number" x-model.number="row.nilai" @input="gambarPratinjauChart()" placeholder="Nilai" class="w-24 rounded border border-line-300 px-2.5 py-1 text-xs font-mono">
                                <button type="button" @click="chartCfg.rows.splice(idx, 1); gambarPratinjauChart()" class="px-2 py-1 rounded border border-danger-200 text-danger-700 cursor-pointer">&times;</button>
                            </div>
                        </template>
                    </div>
                    <div class="border border-line-200 rounded-md p-2 bg-canvas flex justify-center overflow-x-auto">
                        <canvas x-ref="chartCanvas"></canvas>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="modalGrafik = false" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="button" @click="sisipkanGrafikKeKanvas()" :disabled="sedangUnggahChart" class="px-4 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                            <span x-text="sedangUnggahChart ? 'Menyisipkan...' : 'Sisipkan Grafik ke Dokumen'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- 3. MODAL RUMUS / EQUATIONS (LATEX) --}}
            <div x-show="modalRumus" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalRumus = false">
                <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-lg w-full p-5 space-y-3 text-xs">
                    <h3 class="text-sm font-bold text-ink-950">Editor Rumus &amp; LaTeX (Equations)</h3>
                    <div class="flex flex-wrap gap-1">
                        <template x-for="sym in ['\\frac{a}{b}', '\\sqrt{x}', 'x^2', 'x_i', '\\sum_{i=1}^{n}', '\\int', '\\pm', '\\times', '\\leq', '\\geq', '\\neq', '\\approx', '\\pi', '\\alpha', '\\beta', '\\Delta', '\\rightarrow']" :key="sym">
                            <button type="button" @click="rumusLatex = (rumusLatex ? rumusLatex + ' ' : '') + sym" class="px-2 py-1 rounded border border-line-200 bg-canvas hover:bg-hmi-50 font-mono text-[11px] cursor-pointer" x-text="sym"></button>
                        </template>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Ekspresi LaTeX / Rumus</label>
                        <input type="text" x-model="rumusLatex" placeholder="contoh: \bar{x} = \frac{\sum x_i}{n}" class="w-full rounded-md border border-line-300 px-3 py-2 font-mono text-xs">
                    </div>
                    <div>
                        <div class="font-semibold text-ink-600 mb-1">Pratinjau Hasil:</div>
                        <div class="p-3 rounded-md border border-line-200 bg-canvas text-base text-center min-h-[44px]" x-html="previewRumusHtml || '<span class=\'text-xs text-ink-500\'>Ketik rumus LaTeX di atas...</span>'"></div>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="modalRumus = false" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="button" @click="sisipkanRumusKeKanvas()" class="px-4 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Sisipkan Rumus</button>
                    </div>
                </div>
            </div>

            {{-- 4. MODAL REFERENSI & SITASI (REFERENCE MANAGER) --}}
            <div x-show="modalReferensi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalReferensi = false">
                <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-2xl w-full p-5 space-y-3 text-xs" style="max-height: 90vh; overflow-y: auto;">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-ink-950">Manajer Referensi &amp; Sitasi (Dasar Hukum / Pustaka)</h3>
                        <button type="button" @click="modalReferensi = false" class="text-ink-500 font-bold cursor-pointer">&times;</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 bg-canvas p-3 rounded-md border border-line-200">
                        <div>
                            <label class="block font-semibold mb-1">Jenis</label>
                            <select x-model="refBaru.tipe" class="w-full rounded border border-line-300 bg-white px-2 py-1.5 text-xs">
                                <option value="AD/ART HMI">AD/ART HMI</option>
                                <option value="Pedoman Perkaderan">Pedoman Perkaderan</option>
                                <option value="SK / Rapat">SK / Keputusan Rapat</option>
                                <option value="Buku">Buku</option>
                                <option value="Jurnal">Jurnal / Artikel</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Penulis / Instansi</label>
                            <input type="text" x-model="refBaru.penulis" placeholder="PB HMI / Pengurus Cabang" class="w-full rounded border border-line-300 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Tahun / Pasal</label>
                            <input type="text" x-model="refBaru.tahun" placeholder="2024 / Pasal 4" class="w-full rounded border border-line-300 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold mb-1">Judul Referensi *</label>
                            <input type="text" x-model="refBaru.judul" placeholder="Anggaran Dasar &amp; Anggaran Rumah Tangga HMI" class="w-full rounded border border-line-300 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Penerbit / Keterangan</label>
                            <input type="text" x-model="refBaru.sumber" placeholder="Kongres HMI XXXII" class="w-full rounded border border-line-300 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div class="sm:col-span-3 flex justify-end">
                            <button type="button" @click="tambahReferensi()" class="px-3.5 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold cursor-pointer">+ Simpan ke Daftar Referensi</button>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <template x-if="referensi.length === 0">
                            <div class="p-4 text-center text-ink-500 border border-dashed border-line-300 rounded-md">Belum ada referensi. Tambahkan dasar hukum atau pustaka di atas.</div>
                        </template>
                        <template x-for="(r, idx) in referensi" :key="r.id || idx">
                            <div class="p-2.5 rounded-md border border-line-200 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-bold text-ink-950"><span x-text="r.penulis"></span> (<span x-text="r.tahun || '-'"></span>). <em x-text="r.judul"></em>.</div>
                                    <div class="text-[11px] text-ink-500"><span x-text="r.tipe"></span> &middot; <span x-text="r.sumber || '-'"></span></div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="sisipkanSitasi(r); modalReferensi = false" class="px-2.5 py-1 rounded bg-hmi-50 border border-hmi-200 text-hmi-800 font-semibold cursor-pointer">+ Sitasi</button>
                                    <button type="button" @click="hapusReferensi(idx)" class="px-2 py-1 rounded border border-danger-200 text-danger-700 cursor-pointer">&times;</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-line-200">
                        <button type="button" @click="sisipkanDaftarPustaka(); modalReferensi = false" :disabled="referensi.length === 0" class="px-3.5 py-1.5 rounded-md bg-hmi-800 text-white font-semibold cursor-pointer disabled:opacity-40">
                            Sisipkan Daftar Referensi ke Dokumen
                        </button>
                        <button type="button" @click="modalReferensi = false" class="px-3.5 py-1.5 rounded-md border border-line-300 font-semibold cursor-pointer">Tutup</button>
                    </div>
                </div>
            </div>

            {{-- 5. MODAL HALAMAN SAMPUL (COVER TITLE) --}}
            <div x-show="modalCover" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalCover = false">
                <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs">
                    <h3 class="text-sm font-bold text-ink-950">Sisipkan Halaman Sampul (Cover Title)</h3>
                    <div>
                        <label class="block font-semibold mb-1">Judul Utama Sampul</label>
                        <input type="text" x-model="coverForm.judul" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Subjudul / Kegiatan</label>
                        <input type="text" x-model="coverForm.subjudul" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold mb-1">Instansi / Pelaksana</label>
                            <input type="text" x-model="coverForm.instansi" class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Periode / Tahun</label>
                            <input type="text" x-model="coverForm.tahun" class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalCover = false" class="px-3.5 py-1.5 rounded-md border border-line-300 font-semibold cursor-pointer">Batal</button>
                        <button type="button" @click="sisipkanCoverTitle(); modalCover = false" class="px-4 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold cursor-pointer">Sisipkan Cover + Page Break</button>
                    </div>
                </div>
            </div>

            {{-- 6. MODAL KONFIRMASI RESET FORMAT --}}
            <div x-show="konfirmasiReset" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="konfirmasiReset = false">
                <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3">
                    <h3 class="text-sm font-bold text-ink-950">Reset ke Format Bawaan?</h3>
                    <p class="text-xs text-ink-600 leading-relaxed">Seluruh teks dan blok Footer akan dikembalikan ke format standar bawaan kertas Legal. Anda tetap bisa menekan Undo bila berubah pikiran.</p>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="konfirmasiReset = false" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="button" @click="resetKeBawaan(); konfirmasiReset = false" class="px-4 py-1.5 rounded-md bg-danger-600 text-white text-xs font-semibold cursor-pointer">Ya, Reset</button>
                    </div>
                </div>
            </div>

            {{-- 6B. MODAL PAGE SETUP & CUSTOM MARGINS ALA MICROSOFT WORD --}}
            <div x-show="modalPageSetup" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPageSetup = false">
                <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-lg w-full p-5 space-y-4 text-xs" style="max-height: 92vh; overflow-y: auto;">
                    <div class="flex items-center justify-between border-b border-line-200 pb-2.5">
                        <h3 class="text-sm font-bold text-ink-950">Page Setup &mdash; Custom Margins</h3>
                        <button type="button" @click="modalPageSetup = false" class="text-ink-500 font-bold text-base cursor-pointer">&times;</button>
                    </div>

                    {{-- Tab Margins / Paper + Pengalih Satuan (Inci / cm / mm) --}}
                    <div class="flex items-center justify-between gap-2 border-b border-line-200 pb-2">
                        <div class="flex gap-1">
                            <button type="button" @click="pageSetupTab = 'margins'"
                                    :class="pageSetupTab === 'margins' ? 'bg-hmi-700 text-white border-hmi-700' : 'bg-canvas text-ink-800 border-line-300'"
                                    class="px-3 py-1 rounded border text-xs font-semibold cursor-pointer">Margins</button>
                            <button type="button" @click="pageSetupTab = 'paper'"
                                    :class="pageSetupTab === 'paper' ? 'bg-hmi-700 text-white border-hmi-700' : 'bg-canvas text-ink-800 border-line-300'"
                                    class="px-3 py-1 rounded border text-xs font-semibold cursor-pointer">Paper</button>
                        </div>
                        <div class="flex items-center gap-1 text-[11px]">
                            <span class="text-ink-600 font-semibold">Satuan:</span>
                            <div class="flex rounded border border-line-300 overflow-hidden font-semibold">
                                <button type="button" @click="ubahSatuanPageSetup('in')" :class="pageSetupForm.unit === 'in' ? 'bg-hmi-700 text-white' : 'bg-canvas text-ink-700'" class="px-2 py-0.5 cursor-pointer">Inci (&quot;)</button>
                                <button type="button" @click="ubahSatuanPageSetup('cm')" :class="pageSetupForm.unit === 'cm' ? 'bg-hmi-700 text-white' : 'bg-canvas text-ink-700'" class="px-2 py-0.5 cursor-pointer">cm</button>
                                <button type="button" @click="ubahSatuanPageSetup('mm')" :class="pageSetupForm.unit === 'mm' ? 'bg-hmi-700 text-white' : 'bg-canvas text-ink-700'" class="px-2 py-0.5 cursor-pointer">mm</button>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 1: MARGINS (MENIRU DIALOG PAGE SETUP MICROSOFT WORD) --}}
                    <div x-show="pageSetupTab === 'margins'" class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-bold text-ink-800">Margins (<span x-text="pageSetupForm.unit === 'in' ? 'Inci (&quot;)' : pageSetupForm.unit"></span>)</span>
                                <div class="flex gap-1">
                                    <button type="button" @click="setPresetPageSetup(25.4, 25.4, 25.4, 25.4, 0)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">Normal (1&quot;)</button>
                                    <button type="button" @click="setPresetPageSetup(12.7, 12.7, 12.7, 12.7, 0)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">Narrow (0.5&quot;)</button>
                                    <button type="button" @click="setPresetPageSetup(37.8, 23.6, 4.8, 23.6, 0)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">SK (1.49&quot; / 0.19&quot;)</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-x-4 gap-y-2.5">
                                <label class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink-700 w-24">Top:</span>
                                    <input type="number" :step="pageSetupStep" min="0.08" max="60" x-model.number="pageSetupForm.top" class="flex-1 rounded border border-line-300 px-2.5 py-1 font-mono text-xs">
                                </label>
                                <label class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink-700 w-24">Bottom:</span>
                                    <input type="number" :step="pageSetupStep" min="0.08" max="60" x-model.number="pageSetupForm.bottom" class="flex-1 rounded border border-line-300 px-2.5 py-1 font-mono text-xs">
                                </label>
                                <label class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink-700 w-24">Left:</span>
                                    <input type="number" :step="pageSetupStep" min="0.08" max="60" x-model.number="pageSetupForm.left" class="flex-1 rounded border border-line-300 px-2.5 py-1 font-mono text-xs">
                                </label>
                                <label class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink-700 w-24">Right:</span>
                                    <input type="number" :step="pageSetupStep" min="0.08" max="60" x-model.number="pageSetupForm.right" class="flex-1 rounded border border-line-300 px-2.5 py-1 font-mono text-xs">
                                </label>
                                <label class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink-700 w-24">Gutter:</span>
                                    <input type="number" :step="pageSetupStep" min="0" max="30" x-model.number="pageSetupForm.gutter" class="flex-1 rounded border border-line-300 px-2.5 py-1 font-mono text-xs">
                                </label>
                                <label class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink-700 w-24">Gutter pos:</span>
                                    <select x-model="pageSetupForm.gutter_pos" class="flex-1 rounded border border-line-300 px-2 py-1 text-xs">
                                        <option value="left">Left</option>
                                        <option value="top">Top</option>
                                    </select>
                                </label>
                            </div>
                        </div>

                        {{-- Orientation Cards + Live Mini Page Preview --}}
                        <div class="grid grid-cols-2 gap-4 pt-2 border-t border-line-200 items-start">
                            <div>
                                <div class="font-bold text-ink-800 mb-2">Orientation</div>
                                <div class="flex gap-2.5">
                                    <button type="button" @click="pageSetupForm.orientation = 'portrait'"
                                            :class="pageSetupForm.orientation === 'portrait' ? 'border-hmi-700 bg-hmi-50 text-hmi-900' : 'border-line-300 bg-white text-ink-700'"
                                            class="flex flex-col items-center justify-center w-20 py-2.5 rounded border-2 cursor-pointer">
                                        <span class="block w-6 h-8 border-2 border-current rounded-sm mb-1"></span>
                                        <span class="text-[11px] font-semibold">Portrait</span>
                                    </button>
                                    <button type="button" @click="pageSetupForm.orientation = 'landscape'"
                                            :class="pageSetupForm.orientation === 'landscape' ? 'border-hmi-700 bg-hmi-50 text-hmi-900' : 'border-line-300 bg-white text-ink-700'"
                                            class="flex flex-col items-center justify-center w-20 py-2.5 rounded border-2 cursor-pointer">
                                        <span class="block w-8 h-6 border-2 border-current rounded-sm my-1"></span>
                                        <span class="text-[11px] font-semibold">Landscape</span>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <div class="font-bold text-ink-800 mb-2">Preview</div>
                                <div class="flex items-center justify-center p-3 rounded bg-canvas border border-line-200">
                                    <div class="bg-white border border-ink-800 shadow-sm relative"
                                         :style="pageSetupPreviewStyle">
                                        <div class="w-full h-full flex flex-col justify-between opacity-45">
                                            <div class="h-0.5 bg-ink-800 w-full"></div>
                                            <div class="h-0.5 bg-ink-800 w-5/6"></div>
                                            <div class="h-0.5 bg-ink-800 w-full"></div>
                                            <div class="h-0.5 bg-ink-800 w-4/5"></div>
                                            <div class="h-0.5 bg-ink-800 w-full"></div>
                                            <div class="h-0.5 bg-ink-800 w-3/4"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: PAPER --}}
                    <div x-show="pageSetupTab === 'paper'" class="space-y-3">
                        <div>
                            <label class="block font-bold text-ink-800 mb-1.5">Paper size:</label>
                            <select x-model="pageSetupForm.paper_size" class="w-full rounded border border-line-300 px-3 py-2 text-xs font-semibold">
                                <option value="legal">Legal (215.9 &times; 355.6 mm / 8.5&quot; &times; 14&quot;)</option>
                                <option value="a4">A4 (210 &times; 297 mm / 8.27&quot; &times; 11.69&quot;)</option>
                                <option value="folio">F4 / Folio (215 &times; 330 mm / 8.46&quot; &times; 13&quot;)</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3 p-3 rounded bg-canvas border border-line-200 font-mono text-xs">
                            <div>
                                <div class="text-[10.5px] text-ink-500">Width</div>
                                <div class="font-bold text-ink-950" x-text="pageSetupPaperDim.w"></div>
                            </div>
                            <div>
                                <div class="text-[10.5px] text-ink-500">Height</div>
                                <div class="font-bold text-ink-950" x-text="pageSetupPaperDim.h"></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-line-200">
                        <button type="button" @click="setPresetPageSetup(18, 20, 18, 20, 0)" class="px-3 py-1.5 rounded border border-line-300 text-xs font-semibold cursor-pointer">Set Standar</button>
                        <div class="flex gap-2">
                            <button type="button" @click="modalPageSetup = false" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="button" @click="terapkanPageSetup()" class="px-5 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-bold cursor-pointer">OK</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- 7. MODAL CATATAN REVISI (LECTURER / PENGURUS REVISIONS — KOLABORATIF SA / PA / BPL) --}}
        <div x-show="modalRevisi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalRevisi = false">
            <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-lg w-full p-5 space-y-3 text-xs" style="max-height: 88vh; overflow-y: auto;">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-ink-950">Catatan Revisi &amp; Review Pengurus</h3>
                    <button type="button" @click="modalRevisi = false" class="text-ink-500 font-bold cursor-pointer">&times;</button>
                </div>
                <div class="bg-canvas p-3 rounded-md border border-line-200 space-y-2">
                    <div>
                        <label class="block font-semibold mb-1">Bagian Dokumen</label>
                        <input type="text" x-model="revisiBaru.bagian" placeholder="contoh: Diktum Memperhatikan / Tabel Lampiran / TTD" class="w-full rounded border border-line-300 bg-white px-2.5 py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Catatan Revisi *</label>
                        <textarea rows="2" x-model="revisiBaru.catatan" placeholder="Tuliskan catatan perbaikan atau arahan revisi..." class="w-full rounded border border-line-300 bg-white px-2.5 py-1.5 text-xs"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="button" @click="tambahRevisi()" class="px-3.5 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold cursor-pointer">+ Tambah Catatan Revisi</button>
                    </div>
                </div>
                <div class="space-y-2">
                    <template x-if="revisi.length === 0">
                        <div class="p-4 text-center text-ink-500 border border-dashed border-line-300 rounded-md">Belum ada catatan revisi pada dokumen ini.</div>
                    </template>
                    <template x-for="(rv, idx) in revisi" :key="rv.id || idx">
                        <div class="p-3 rounded-md border" :class="rv.selesai ? 'border-hmi-200 bg-hmi-50/50' : 'border-gold-200 bg-gold-50/40'">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-bold text-ink-950" x-text="rv.bagian || 'Umum'"></span>
                                    <span class="text-[10.5px] text-ink-500 ml-1">&middot; <span x-text="rv.penulis"></span> (<span x-text="rv.waktu"></span>)</span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="toggleSelesaiRevisi(idx)" class="px-2 py-0.5 rounded text-[11px] font-semibold cursor-pointer"
                                            :class="rv.selesai ? 'bg-hmi-700 text-white' : 'border border-line-300 bg-white text-ink-800'"
                                            x-text="rv.selesai ? 'Selesai' : 'Tandai Selesai'"></button>
                                    <button type="button" @click="hapusRevisi(idx)" class="px-1.5 py-0.5 rounded border border-danger-200 text-danger-700 cursor-pointer">&times;</button>
                                </div>
                            </div>
                            <p class="mt-1.5 text-ink-800 leading-relaxed" :class="{ 'line-through opacity-65': rv.selesai }" x-text="rv.catatan"></p>
                        </div>
                    </template>
                </div>
                <div class="flex justify-end pt-1">
                    <button type="button" @click="modalRevisi = false" class="px-3.5 py-1.5 rounded-md border border-line-300 font-semibold cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>

        {{-- 8. MODAL REPLACE TEXT --}}
        <div x-show="modalReplace" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalReplace = false">
            <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3">
                <h3 class="text-sm font-bold text-ink-950">Find &amp; Replace (Cari &amp; Ganti di Dokumen)</h3>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Teks yang dicari</label>
                    <input type="text" x-model="replaceCari" placeholder="contoh: Cabang Bekasi" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Ganti menjadi</label>
                    <input type="text" x-model="replaceGanti" placeholder="contoh: Cabang (P) Kabupaten Bekasi" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>
                <div x-show="replacePesan" class="text-xs font-semibold text-hmi-800" x-text="replacePesan"></div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalReplace = false; replacePesan = ''" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Tutup</button>
                    <button type="button" @click="jalankanReplace()" class="px-4 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Ganti Semua</button>
                </div>
            </div>
        </div>

        {{-- 9. MODAL PANDUAN SINGKAT --}}
        <div x-show="modalPanduan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPanduan = false">
            <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs text-ink-600">
                <h3 class="text-sm font-bold text-ink-950">Panduan Studio Workspace (Kertas Legal)</h3>
                <ul class="space-y-1.5 list-disc pl-4 leading-relaxed">
                    <li>Standar kertas dokumen adalah <strong>Legal (216 &times; 356 mm)</strong>. <strong>Header &amp; Kop Surat</strong> terkunci dan disinkronkan oleh Super Admin.</li>
                    <li><strong>Undo (Ctrl+Z) &amp; Redo (Ctrl+Y)</strong> menyimpan 60 langkah penuh, disertai <strong>Custom Margins / Page Setup</strong> (Inci/cm/mm + Gutter), <strong>Penggaris (Ruler)</strong>, serta <strong>Indent &amp; Spacing Paragraf</strong>.</li>
                    <li>Gunakan menu <strong>Layout</strong> (Legal/A4/F4, Portrait/Landscape, Font termasuk <strong>Tahoma</strong>) dan klik sel tabel untuk <strong>Alat Tabel</strong> (pindah baris/kolom, <strong>Geser Sel</strong>, tarik lebar kolom, Gabung/Pisah sel).</li>
                    <li>Tersedia <strong>Numbering &amp; Bullet Library</strong>, <strong>Grafik (Charts)</strong>, <strong>Rumus/LaTeX</strong>, <strong>Referensi &amp; Sitasi</strong>, <strong>Daftar Isi (TOC)</strong>, <strong>Halaman Sampul</strong>, <strong>Smart Cleanup</strong>, <strong>Dark Mode</strong>, dan <strong>Catatan Revisi</strong>.</li>
                </ul>
                <div class="flex justify-end pt-2">
                    <button type="button" @click="modalPanduan = false" class="px-4 py-1.5 rounded-md bg-hmi-700 text-white text-xs font-semibold cursor-pointer">Mengerti</button>
                </div>
            </div>
        </div>
        {{-- 10. MODAL DATA SURAT ALA RUANG TULIS (2 KOLOM: NOMOR + AMBIL NOMOR + CHECKLIST | JUDUL / PERIHAL / TUJUAN) --}}
        <div x-show="modalDataSurat" x-cloak class="rt-modal-back" @click.self="modalDataSurat = false">
            <div class="rt-modal rt-modal-lg" role="dialog" aria-labelledby="rtDataSuratTitle">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h2 id="rtDataSuratTitle" class="text-lg font-bold text-ink-950 m-0 flex items-center gap-2">
                            <span>Data Surat</span>
                            <span class="rt-ws-unit-chip" x-text="rtCfg.labelJenis || jenis"></span>
                        </h2>
                        <p class="text-xs text-ink-500 mt-0.5">
                            Isian yang berbeda tiap surat. Kop surat, pedoman format, tanda tangan, &amp; stempel mengikuti pengaturan unit <strong x-text="labelUnitAktif"></strong>.
                        </p>
                    </div>
                    <button type="button" @click="modalDataSurat = false" class="rt-btn rt-btn-sm">Tutup</button>
                </div>

                <div class="rt-grid-2">
                    {{-- KOLOM KIRI: NOMOR, TANGGAL, & CHECKLIST --}}
                    <div class="space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-hmi-700">Nomor &amp; Tanggal</div>

                        <div class="rt-field">
                            <label>Nomor surat</label>
                            <div class="flex gap-2">
                                <input type="text" x-model="dataForm.nomor" class="rt-input font-mono" placeholder="Belum bernomor (draf)">
                                <button type="button" @click="ambilNomorOtomatis()" :disabled="sedangAmbilNomor" class="rt-btn rt-btn-sm rt-btn-primary shrink-0">
                                    <span x-text="sedangAmbilNomor ? 'Mengambil...' : 'Ambil nomor'"></span>
                                </button>
                            </div>
                            <span class="text-[11px] text-ink-500">Contoh pola: <code x-text="rtCfg.contohNomor"></code></span>
                        </div>

                        <div class="rt-field">
                            <label>Kode instansi pada nomor</label>
                            <select x-model="dataForm.kode_instansi" class="rt-select">
                                <option value="internal" x-text="'Internal (' + (rtCfg.kodeInternal || 'A') + ')'"></option>
                                <option value="eksternal" x-text="'Eksternal (' + (rtCfg.kodeEksternal || 'B') + ')'"></option>
                            </select>
                        </div>

                        <div class="rt-row rt-row-2">
                            <div class="rt-field">
                                <label>Tempat</label>
                                <input type="text" x-model="dataForm.tempat_tetap" class="rt-input" placeholder="Kabupaten Bekasi">
                            </div>
                            <div class="rt-field">
                                <label>Tanggal surat</label>
                                <input type="date" x-model="dataForm.tanggal_iso" class="rt-input">
                            </div>
                        </div>

                        <div class="rt-field">
                            <label>Tanggal Hijriah</label>
                            <input type="text" x-model="dataForm.tanggal_hijriah" class="rt-input" placeholder="12 Rajab 1448 H">
                        </div>

                        <div class="pt-2 border-t border-line-200">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-hmi-700">Periksa sebelum dicetak</div>
                            <ul class="rt-checklist">
                                <template x-for="ck in ceklistData" :key="ck.label">
                                    <li :class="ck.ok ? 'ok' : 'warn'">
                                        <span x-text="ck.ok ? '✓' : '○'"></span>
                                        <span x-text="ck.label"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    {{-- KOLOM KANAN: PERIHAL / JUDUL / TUJUAN / PENANDA TANGAN --}}
                    <div class="space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-hmi-700"
                             x-text="rtCfg.bentuk === 'naskah' ? 'Judul Naskah &amp; Penanda Tangan' : 'Perihal, Tujuan, &amp; Penanda Tangan'"></div>

                        <div class="rt-field" x-show="rtCfg.bentuk === 'naskah'">
                            <label>Judul naskah</label>
                            <input type="text" x-model="dataForm.judul_dokumen" class="rt-input font-semibold" placeholder="SURAT KEPUTUSAN">
                        </div>

                        <div class="rt-field" x-show="rtCfg.pakaiTentang">
                            <label>Tentang (pokok keputusan)</label>
                            <textarea rows="2" x-model="dataForm.tentang" class="rt-textarea" placeholder="PENETAPAN ..."></textarea>
                        </div>

                        <div class="rt-field">
                            <label>Perihal / Nama di Buku Agenda</label>
                            <input type="text" x-model="dataForm.perihal" class="rt-input" placeholder="Perihal surat">
                        </div>

                        <div class="rt-field" x-show="rtCfg.bentuk !== 'naskah'">
                            <label>Kepada Yth.</label>
                            <textarea rows="3" x-model="dataForm.kepada" class="rt-textarea" placeholder="Ketua Umum Komisariat ...&#10;di&#10;Tempat"></textarea>
                        </div>

                        <div class="rt-field">
                            <label>Penanda tangan utama</label>
                            <select x-model="dataForm.penanda_tangan_nama" class="rt-select">
                                <template x-for="pt in (rtCfg.pejabatUnit || [])" :key="pt.id">
                                    <option :value="pt.nama" x-text="pt.nama + ' — ' + pt.jabatan"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="rt-form-footer">
                    <span class="text-xs text-ink-500">Nomor &amp; metadata otomatis disinkronkan ke isi dokumen dan Buku Agenda.</span>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="modalDataSurat = false" class="rt-btn rt-btn-sm">Tutup</button>
                        <button type="button" @click="terapkanDataSurat()" class="rt-btn rt-btn-sm rt-btn-primary">Terapkan &amp; Selesai</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- 11. DRAWER KIRI PENGATURAN FORMAT ALA RUANG TULIS (PRATINJAU KANAN TETAP TERLIHAT!) --}}
        <div x-show="modalFormatRt" x-cloak class="rt-modal-drawer-left" @click.self="modalFormatRt = false">
            <div class="rt-drawer-panel" role="dialog" aria-labelledby="rtFormatTitle">
                <div class="flex items-start justify-between gap-2 mb-3">
                    <div>
                        <h2 id="rtFormatTitle" class="text-base font-bold text-ink-950 m-0">Pengaturan Format</h2>
                        <p class="text-xs text-ink-500 mt-0.5">Berlaku langsung untuk pratinjau, PDF, dan Word (.docx). Pilih pedoman atau atur bebas.</p>
                    </div>
                    <button type="button" @click="modalFormatRt = false" class="rt-btn rt-btn-sm">&times;</button>
                </div>

                <div x-show="rtCfg.formatTerkunci" x-cloak class="mb-3 p-3 rounded-xl bg-gold-50 border border-gold-200 text-xs text-gold-700 font-semibold">
                    Format sedang dikunci oleh Admin melalui Pedoman Format. Anda dapat melihat pengaturan aktif di bawah ini.
                </div>

                {{-- Tombol Preset Pedoman Format --}}
                <div class="flex flex-wrap gap-1.5 mb-4" x-show="(rtCfg.pedomanDaftar || []).length > 0">
                    <template x-for="p in (rtCfg.pedomanDaftar || [])" :key="p.id">
                        <button type="button"
                                :disabled="rtCfg.formatTerkunci"
                                @click="terapkanPedomanPreset(p)"
                                class="rt-btn rt-btn-sm"
                                :class="rtCfg.pedomanJenis && rtCfg.pedomanJenis.id === p.id ? 'rt-btn-primary' : ''"
                                x-text="p.nama + (rtCfg.pedomanJenis && rtCfg.pedomanJenis.id === p.id ? ' (jenis ini)' : '')"></button>
                    </template>
                </div>

                <fieldset class="rt-fieldset" :disabled="rtCfg.formatTerkunci">
                    <legend>Huruf (Bebas Pilih)</legend>
                    <div class="rt-row rt-row-2">
                        <div class="rt-field">
                            <label>Jenis huruf</label>
                            <select x-model="layout.font_family" @change="terapkanLayoutGlobal('font')" class="rt-select">
                                <option value="bookman">Bookman Old Style</option>
                                <option value="tahoma">Tahoma</option>
                                <option value="serif">Georgia (Serif Resmi)</option>
                                <option value="times">Times New Roman</option>
                                <option value="arial">Arial</option>
                                <option value="calibri">Calibri</option>
                                <option value="sans">Plus Jakarta Sans</option>
                            </select>
                        </div>
                        <div class="rt-field">
                            <label>Ukuran isi (pt)</label>
                            <input type="number" min="8" max="16" step="0.5" x-model.number="layout.font_size" @input="terapkanLayoutGlobal('size')" class="rt-input font-mono">
                        </div>
                    </div>
                </fieldset>

                <fieldset class="rt-fieldset" :disabled="rtCfg.formatTerkunci">
                    <legend>Paragraf</legend>
                    <div class="rt-row rt-row-2">
                        <div class="rt-field">
                            <label>Spasi baris</label>
                            <select x-model.number="layout.line_height" @change="terapkanLayoutGlobal('line_height')" class="rt-select font-mono">
                                <option :value="1.0">1,0</option>
                                <option :value="1.15">1,15</option>
                                <option :value="1.25">1,25</option>
                                <option :value="1.5">1,5</option>
                                <option :value="1.75">1,75</option>
                                <option :value="2.0">2,0</option>
                            </select>
                        </div>
                        <div class="rt-field">
                            <label>Orientasi</label>
                            <select x-model="layout.orientation" @change="tandaiBerubah(); hitungBatasHalaman()" class="rt-select">
                                <option value="portrait">Portrait (Tegak)</option>
                                <option value="landscape">Landscape (Mendatar)</option>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="rt-fieldset" :disabled="rtCfg.formatTerkunci">
                    <legend>Kertas dan margin (mm)</legend>
                    <div class="rt-field">
                        <label>Ukuran kertas</label>
                        <select x-model="layout.paper_size" @change="tandaiBerubah(); hitungBatasHalaman()" class="rt-select">
                            <option value="legal">Legal (21,59 × 35,56 cm / 8,5 × 14 in)</option>
                            <option value="a4">A4 (21 × 29,7 cm)</option>
                            <option value="folio">F4 / Folio (21,5 × 33 cm)</option>
                        </select>
                    </div>
                    <div class="rt-row rt-row-4">
                        <div class="rt-field"><label>Atas</label><input type="number" step="0.5" min="2" max="60" x-model.number="layout.margin_top" @input="tandaiBerubah(); hitungBatasHalaman()" class="rt-input font-mono"></div>
                        <div class="rt-field"><label>Kanan</label><input type="number" step="0.5" min="2" max="60" x-model.number="layout.margin_right" @input="tandaiBerubah(); hitungBatasHalaman()" class="rt-input font-mono"></div>
                        <div class="rt-field"><label>Bawah</label><input type="number" step="0.5" min="2" max="60" x-model.number="layout.margin_bottom" @input="tandaiBerubah(); hitungBatasHalaman()" class="rt-input font-mono"></div>
                        <div class="rt-field"><label>Kiri</label><input type="number" step="0.5" min="2" max="60" x-model.number="layout.margin_left" @input="tandaiBerubah(); hitungBatasHalaman()" class="rt-input font-mono"></div>
                    </div>
                    <button type="button" @click="modalFormatRt = false; bukaPageSetup()" :disabled="rtCfg.formatTerkunci" class="rt-btn rt-btn-sm w-full mt-1">
                        Custom Margins &amp; Gutter (Inci / cm / mm)...
                    </button>
                </fieldset>

                <div class="rt-form-footer">
                    <button type="button" @click="kembalikanKePedoman()" :disabled="rtCfg.formatTerkunci" class="rt-btn rt-btn-sm rt-btn-ghost">Kembalikan ke pedoman</button>
                    <button type="button" @click="modalFormatRt = false; simpanManual()" class="rt-btn rt-btn-sm rt-btn-primary">Simpan Format</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.workspaceWordStudio = function (cfg) {
            return {
                jenis: cfg.jenis,
                peran: cfg.peran,
                namaPengguna: cfg.namaPengguna || 'Pengurus',
                bolehEditKanvas: Boolean(cfg.bolehEditKanvas),
                bolehAturHeader: Boolean(cfg.bolehAturHeader),
                hfCfg: cfg.hfCfg || {},
                rtCfg: cfg.rtCfg || {},
                modalDataSurat: false,
                modalFormatRt: false,
                modeFokus: false,
                tampilAlatWord: false,
                sedangAmbilNomor: false,
                dataForm: {
                    nomor: (cfg.konten && cfg.konten.nomor && cfg.konten.nomor !== '-') ? String(cfg.konten.nomor) : '',
                    kode_instansi: (cfg.konten && cfg.konten.kode_instansi) || 'internal',
                    tempat_tetap: (cfg.konten && cfg.konten.tempat_tetap) || 'Kabupaten Bekasi',
                    tanggal_iso: (cfg.konten && cfg.konten.tanggal_iso) || new Date().toISOString().slice(0, 10),
                    tanggal_hijriah: (cfg.konten && cfg.konten.tanggal_hijriah) || ((cfg.rtCfg && cfg.rtCfg.hijriahSekarang) || '1448 H'),
                    tanggal_masehi: (cfg.konten && cfg.konten.tanggal_masehi) || '',
                    judul_dokumen: (cfg.konten && cfg.konten.judul_dokumen) || '',
                    tentang: (cfg.konten && cfg.konten.tentang) || '',
                    perihal: (cfg.konten && cfg.konten.perihal) || cfg.judul || '',
                    kepada: (cfg.konten && cfg.konten.kepada) || '',
                    penanda_tangan_nama: (cfg.konten && cfg.konten.penanda_tangan_nama) || ((cfg.rtCfg && cfg.rtCfg.pejabatUnit && cfg.rtCfg.pejabatUnit[0]) ? cfg.rtCfg.pejabatUnit[0].nama : ''),
                },
                sumberTipe: cfg.sumberTipe,
                sumberId: cfg.sumberId,
                judulWorkspace: cfg.judul,
                konten: cfg.konten,
                bawaan: cfg.bawaan,
                footerPresetHtml: cfg.footerPresetHtml || '',
                logoUrl: cfg.logoUrl || '',
                urlSimpan: cfg.urlSimpan,
                urlUnggahGambar: cfg.urlUnggahGambar || '',
                csrf: cfg.csrf,

                bodyHtml: cfg.konten.body_html || '',
                lampiranHtml: cfg.konten.lampiran_html || '',
                referensi: Array.isArray(cfg.konten.referensi) ? cfg.konten.referensi : [],
                revisi: Array.isArray(cfg.konten.revisi) ? cfg.konten.revisi : [],
                layout: Object.assign({
                    paper_size: 'legal',
                    orientation: 'portrait',
                    font_size: 11,
                    line_height: 1.5,
                    font_family: 'serif',
                    margin_top: 18,
                    margin_right: 20,
                    margin_bottom: 18,
                    margin_left: 20,
                    gutter: 0,
                    gutter_pos: 'left',
                    margin_unit: 'mm',
                    kop_tipe: 'bpl',
                }, cfg.konten.layout || {}),
                punyaLampiran: Boolean((cfg.konten.lampiran_html || '').trim() !== ''),

                // Penggaris (Ruler), Custom Margins / Page Setup, & Paragraph Indent/Spacing
                tampilRuler: true,
                modalPageSetup: false,
                pageSetupTab: 'margins',
                pageSetupForm: {
                    unit: (cfg.konten.layout && cfg.konten.layout.margin_unit) || 'in',
                    top: 0.71, bottom: 0.71, left: 0.79, right: 0.79,
                    gutter: 0, gutter_pos: 'left', orientation: 'portrait', paper_size: 'legal',
                },
                para: {
                    unit: 'in',
                    left: 0,
                    right: 0,
                    firstLine: 0,
                    before: 0,
                    after: 4,
                    lineHeight: Number((cfg.konten.layout && cfg.konten.layout.line_height) || 1.5),
                },

                // Riwayat Undo / Redo Penuh (60 Langkah)
                riwayat: [],
                posisiRiwayat: -1,
                timerRiwayat: null,

                // Tampilan Studio: Page View, Dark Mode, Zoom, Outline Dinamis, & Paginasi 1:1 PDF
                pageView: 'split',
                darkMode: false,
                zoom: 64,
                batasHalamanList: [],
                jumlahHalamanUtama: 1,
                tinggiHalamanUtamaPx: 1344,
                autoSave: true,
                statusSimpan: 'tersimpan',
                waktuSimpan: '',
                timerAutoSave: null,
                sidebarLipat: false,
                menuAktif: '',
                bagianAktif: 'utama',
                editorAktif: 'body',
                pesanInfo: '',
                daftarHeading: [],
                jumlahKata: 0,

                // Format, daftar, tabel, & gambar
                seleksiTersimpan: null,
                blokAktifTerakhir: null,
                nomorMulai: 1,
                dalamTabel: false,
                selAktif: null,
                lebarSelAktif: 120,
                modeGeserSel: false,
                selDiseret: null,
                gambarAktif: null,
                lebarGambarAktif: 96,
                tinggiGambarAktif: 96,
                rasioGambarAktif: 1,
                kunciRasio: true,
                kotakResize: { left: 0, top: 0, width: 0, height: 0 },
                posGambarX: 0,
                posGambarY: 0,
                lapisanGambar: 'depan',
                adaStempelDiKanvas: false,
                sedangSeretFile: false,
                fmt: { bold: false, italic: false, underline: false, strike: false, sub: false, sup: false, ol: false, ul: false, left: false, center: false, right: false, justify: false },

                // Modal-Modal
                cariPreview: '',
                jumlahCocok: 0,
                modalTabel: false,
                tabelBaris: 3,
                tabelKolom: 3,
                tabelDenganGaris: true,
                modalGrafik: false,
                sedangUnggahChart: false,
                chartCfg: {
                    judul: 'Statistik Perkaderan HMI Cabang (P) Kab. Bekasi',
                    tipe: 'bar',
                    rows: [
                        { label: 'LK I', nilai: 42 },
                        { label: 'LK II', nilai: 18 },
                        { label: 'SC', nilai: 12 },
                        { label: 'LK III', nilai: 6 },
                    ],
                },
                modalRumus: false,
                rumusLatex: '\\bar{x} = \\frac{\\sum x_i}{n}',
                modalReferensi: false,
                refBaru: { tipe: 'AD/ART HMI', penulis: 'PB HMI', tahun: '2024', judul: '', sumber: '' },
                modalCover: false,
                coverForm: {
                    judul: cfg.judul || 'DOKUMEN RESMI ORGANISASI',
                    subjudul: 'BADAN PENGELOLA LATIHAN × BIDANG PEMBINAAN ANGGOTA',
                    instansi: (cfg.kopBaris1 || '') + ' — ' + (cfg.kopBaris2 || ''),
                    tahun: String(new Date().getFullYear()),
                },
                modalRevisi: false,
                revisiBaru: { bagian: '', catatan: '' },
                modalReplace: false,
                replaceCari: '',
                replaceGanti: '',
                replacePesan: '',
                konfirmasiReset: false,
                modalPanduan: false,

                get bisaUndo() { return this.posisiRiwayat > 0; },
                get bisaRedo() { return this.posisiRiwayat >= 0 && this.posisiRiwayat < (this.riwayat.length - 1); },
                get jumlahRevisiAktif() { return this.revisi.filter((r) => !r.selesai).length; },
                get labelKertas() {
                    if (this.layout.paper_size === 'a4') return 'A4';
                    if (this.layout.paper_size === 'folio') return 'F4';
                    return 'Legal';
                },
                get previewRumusHtml() {
                    return window.WorkspaceTools ? window.WorkspaceTools.parseLatexToHtml(this.rumusLatex) : '';
                },
                get fontStackCss() {
                    switch (this.layout.font_family) {
                        case 'bookman': return "'Bookman Old Style', Georgia, 'Times New Roman', serif";
                        case 'times': return "'Times New Roman', Times, Georgia, serif";
                        case 'tahoma': return "Tahoma, Geneva, Verdana, sans-serif";
                        case 'sans': return "'Plus Jakarta Sans', system-ui, sans-serif";
                        case 'arial': return "Arial, Helvetica, sans-serif";
                        case 'calibri': return "Calibri, 'Segoe UI', Arial, sans-serif";
                        case 'mono': return "'IBM Plex Mono', 'Courier New', monospace";
                        default: return "Georgia, 'Times New Roman', serif";
                    }
                },
                get labelUnitAktif() {
                    if (this.layout.kop_tipe === 'pa') return 'Bidang PA';
                    if (this.layout.kop_tipe === 'komisariat') return 'Komisariat';
                    return 'BPL';
                },
                get kopAktifData() {
                    if (this.layout.kop_tipe === 'pa') return this.hfCfg.kop_pa || {};
                    if (this.layout.kop_tipe === 'komisariat') return this.hfCfg.kop_komisariat || {};
                    return this.hfCfg.kop_bpl || {};
                },
                get ceklistData() {
                    const plain = String(this.bodyHtml || '').replace(/<[^>]+>/g, ' ');
                    return [
                        { label: 'Nomor surat sudah diisi', ok: Boolean(this.dataForm.nomor && this.dataForm.nomor.trim() !== '' && this.dataForm.nomor.trim() !== '-') },
                        { label: 'Tanggal surat terisi', ok: Boolean(this.dataForm.tanggal_iso) },
                        { label: 'Judul / Perihal terisi', ok: Boolean((this.dataForm.perihal || this.dataForm.judul_dokumen || '').trim()) },
                        { label: 'Isi surat tanpa titik-titik (....)', ok: !plain.includes('....') },
                        { label: 'Penanda tangan dipilih', ok: Boolean((this.dataForm.penanda_tangan_nama || '').trim()) },
                    ];
                },
                get jumlahKurangData() {
                    return this.ceklistData.filter(c => !c.ok).length;
                },
                get kopAktifHtml() {
                    const k = this.kopAktifData;
                    if (k.kop_html && String(k.kop_html).trim() !== '') return k.kop_html;
                    const esc = (s) => String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    return `<p style="text-align:center;margin:0 0 2px;font-weight:bold;font-size:${this.hfCfg.header_font_size || 14}px;color:${this.hfCfg.header_color || '#0B3B21'};">${esc(k.baris1)}</p>`
                        + `<p style="text-align:center;margin:0 0 2px;font-weight:bold;font-size:12px;">${esc(k.baris2)}</p>`
                        + `<p style="text-align:center;margin:0 0 3px;font-weight:bold;font-size:11px;">${esc(k.baris3)}</p>`
                        + `<p style="text-align:center;margin:0;font-size:9.5px;color:#526058;">${esc(k.alamat)} &middot; ${esc(k.kontak)}</p>`;
                },
                get garisKopHtml() {
                    const k = this.kopAktifData;
                    const gaya = k.garis_gaya || 'tebal_tipis';
                    if (gaya === 'tanpa') return '';
                    const atas = Math.max(1, Math.min(8, Number(k.garis_atas_px ?? 3)));
                    const bawah = Math.max(0, Math.min(6, Number(k.garis_bawah_px ?? 1)));
                    const jarak = Math.max(1, Math.min(8, Number(k.garis_jarak_px ?? 2)));
                    const warna = /^#[0-9a-fA-F]{6}$/.test(String(k.garis_warna || '')) ? k.garis_warna : '#000000';
                    const kiri = Math.max(0, Math.min(160, Number(k.garis_kiri_px ?? 0)));
                    const lebar = Math.max(30, Math.min(100, Number(k.garis_lebar_pct ?? 100)));
                    let isi = '';
                    if (gaya === 'tebal_tipis') {
                        isi = `<div style="border-top:${atas}px solid ${warna};height:0;"></div>`
                            + (bawah > 0 ? `<div style="border-top:${bawah}px solid ${warna};margin-top:${jarak}px;height:0;"></div>` : '');
                    } else if (gaya === 'ganda') {
                        isi = `<div style="border-top:${Math.max(3, atas)}px double ${warna};height:0;"></div>`;
                    } else {
                        isi = `<div style="border-top:${atas}px solid ${warna};height:0;"></div>`;
                    }
                    return `<div style="margin-top:6px;margin-left:${kiri}px;width:${lebar}%;">${isi}</div>`;
                },
                get fontHeaderCss() {
                    switch (this.hfCfg.header_font_family) {
                        case 'bookman': return "'Bookman Old Style', Georgia, serif";
                        case 'serif': return "Georgia, 'Times New Roman', serif";
                        case 'times': return "'Times New Roman', Times, serif";
                        case 'tahoma': return "Tahoma, Geneva, Verdana, sans-serif";
                        case 'arial': return "Arial, Helvetica, sans-serif";
                        case 'calibri': return "Calibri, 'Segoe UI', Arial, sans-serif";
                        default: return "'Plus Jakarta Sans', system-ui, sans-serif";
                    }
                },
                get gayaFontDokumen() {
                    return `font-family: ${this.fontStackCss}; font-size: ${Number(this.layout.font_size || 11)}pt; line-height: ${this.layout.line_height};`;
                },
                get dimensiKertas() {
                    const PX_PER_MM = 96 / 25.4; // 3.7795275591 px/mm (tepat 96 DPI = DomPDF)
                    let wMm = 215.9, hMm = 355.6; // Legal: 21,59 x 35,56 cm (8,5 x 14 in)
                    if (this.layout.paper_size === 'a4') { wMm = 210; hMm = 297; }
                    else if (this.layout.paper_size === 'folio') { wMm = 215; hMm = 330; }
                    if (this.layout.orientation === 'landscape') {
                        const tmp = wMm; wMm = hMm; hMm = tmp;
                    }
                    return {
                        w: Math.round(wMm * PX_PER_MM),
                        h: Math.round(hMm * PX_PER_MM),
                        wMm,
                        hMm,
                    };
                },
                get labelDimensiKertas() {
                    const d = this.dimensiKertas;
                    const nama = this.labelKertas;
                    const wCm = (d.wMm / 10).toFixed(2).replace('.', ',');
                    const hCm = (d.hMm / 10).toFixed(2).replace('.', ',');
                    return `${nama} (${wCm}×${hCm} cm)`;
                },
                get jumlahTotalHalaman() {
                    const lamp = (this.punyaLampiran && (this.lampiranHtml || '').trim() !== '') ? 1 : 0;
                    return Math.max(1, Number(this.jumlahHalamanUtama || 1)) + lamp;
                },
                get tinggiTotalPratinjau() {
                    const d = this.dimensiKertas;
                    const hUtama = Math.max(d.h, Number(this.tinggiHalamanUtamaPx || d.h));
                    const hLamp = (this.punyaLampiran && (this.lampiranHtml || '').trim() !== '') ? (d.h + 24) : 0;
                    return hUtama + hLamp + 24;
                },
                get gayaKanvasSheet() {
                    const m = this.rulerMetrics;
                    const mt = Math.max(18, Math.min(90, Math.round(Number(this.layout.margin_top ?? 18) * 1.6)));
                    const mb = Math.max(24, Math.min(90, Math.round(Number(this.layout.margin_bottom ?? 18) * 1.8)));
                    return `${this.gayaFontDokumen} padding: ${mt}px ${m.rightMarginPx}px ${mb}px ${m.leftMarginPx}px;`;
                },
                get gayaHalamanKertas() {
                    const PX_PER_MM = 96 / 25.4;
                    const d = this.dimensiKertas;
                    const gutterMm = Math.max(0, Math.min(30, Number(this.layout.gutter || 0)));
                    const gPos = this.layout.gutter_pos === 'top' ? 'top' : 'left';
                    const mtMm = Math.max(2, Math.min(60, Number(this.layout.margin_top ?? 18))) + (gPos === 'top' ? gutterMm : 0);
                    const mrMm = Math.max(2, Math.min(60, Number(this.layout.margin_right ?? 20)));
                    const mbMm = Math.max(2, Math.min(60, Number(this.layout.margin_bottom ?? 18)));
                    const mlMm = Math.max(2, Math.min(60, Number(this.layout.margin_left ?? 20))) + (gPos === 'left' ? gutterMm : 0);
                    const mt = Math.round(mtMm * PX_PER_MM);
                    const mr = Math.round(mrMm * PX_PER_MM);
                    const mb = Math.round(mbMm * PX_PER_MM);
                    const ml = Math.round(mlMm * PX_PER_MM);
                    return `width: ${d.w}px; min-height: ${d.h}px; ${this.gayaFontDokumen} padding: ${mt}px ${mr}px ${mb}px ${ml}px;`;
                },
                get pageSetupStep() {
                    if (this.pageSetupForm.unit === 'in') return '0.01';
                    if (this.pageSetupForm.unit === 'cm') return '0.1';
                    return '0.5';
                },
                get pageSetupPaperDim() {
                    let wMm = 215.9, hMm = 355.6;
                    if (this.pageSetupForm.paper_size === 'a4') { wMm = 210; hMm = 297; }
                    else if (this.pageSetupForm.paper_size === 'folio') { wMm = 215; hMm = 330; }
                    if (this.pageSetupForm.orientation === 'landscape') { const t = wMm; wMm = hMm; hMm = t; }
                    const u = this.pageSetupForm.unit;
                    const suf = u === 'in' ? '"' : (' ' + u);
                    return {
                        w: this.mmKeUnit(wMm, u) + suf,
                        h: this.mmKeUnit(hMm, u) + suf,
                    };
                },
                get pageSetupPreviewStyle() {
                    const isLand = this.pageSetupForm.orientation === 'landscape';
                    const bw = isLand ? 84 : 58;
                    const bh = isLand ? 58 : 88;
                    const u = this.pageSetupForm.unit;
                    const tMm = this.unitKeMm(this.pageSetupForm.top, u);
                    const rMm = this.unitKeMm(this.pageSetupForm.right, u);
                    const bMm = this.unitKeMm(this.pageSetupForm.bottom, u);
                    const lMm = this.unitKeMm(this.pageSetupForm.left, u);
                    const gMm = this.unitKeMm(this.pageSetupForm.gutter, u);
                    const gPos = this.pageSetupForm.gutter_pos === 'top' ? 'top' : 'left';
                    const pt = Math.max(2, Math.min(22, Math.round((tMm + (gPos === 'top' ? gMm : 0)) * 0.25)));
                    const pr = Math.max(2, Math.min(20, Math.round(rMm * 0.25)));
                    const pb = Math.max(2, Math.min(22, Math.round(bMm * 0.25)));
                    const pl = Math.max(2, Math.min(20, Math.round((lMm + (gPos === 'left' ? gMm : 0)) * 0.25)));
                    const gBar = gMm > 0
                        ? (gPos === 'top' ? `border-top: ${Math.max(2, Math.round(gMm * 0.25))}px solid #0F6A36;` : `border-left: ${Math.max(2, Math.round(gMm * 0.25))}px solid #0F6A36;`)
                        : '';
                    return `width:${bw}px; height:${bh}px; padding:${pt}px ${pr}px ${pb}px ${pl}px; ${gBar}`;
                },
                get rulerMetrics() {
                    const totalW = 720;
                    const paperWidthMm = this.layout.paper_size === 'a4' ? 210 : (this.layout.paper_size === 'folio' ? 215 : 215.9);
                    const pxPerMm = totalW / paperWidthMm;
                    const gutterMm = this.layout.gutter_pos === 'left' ? Math.max(0, Number(this.layout.gutter || 0)) : 0;
                    const leftMarginPx = Math.max(12, Math.min(220, Math.round((Number(this.layout.margin_left ?? 20) + gutterMm) * pxPerMm)));
                    const rightMarginPx = Math.max(12, Math.min(220, Math.round(Number(this.layout.margin_right ?? 20) * pxPerMm)));
                    const leftIndentPxVal = this.unitParaKePx(this.para.left);
                    const firstLinePxVal = this.unitParaKePx(this.para.firstLine);
                    const rightIndentPxVal = this.unitParaKePx(this.para.right);
                    const minX = leftMarginPx;
                    const maxX = totalW - rightMarginPx;
                    const leftIndentPx = Math.max(minX, Math.min(maxX - 40, Math.round(minX + leftIndentPxVal)));
                    const firstLinePx = Math.max(minX, Math.min(maxX - 40, Math.round(minX + leftIndentPxVal + firstLinePxVal)));
                    const rightIndentPx = Math.max(leftIndentPx + 40, Math.min(maxX, Math.round(maxX - rightIndentPxVal)));
                    return { totalW, pxPerMm, leftMarginPx, rightMarginPx, leftIndentPx, firstLinePx, rightIndentPx };
                },
                get rulerTicks() {
                    const m = this.rulerMetrics;
                    const ticks = [];
                    const isInch = this.para.unit === 'in';
                    const stepMm = isInch ? 6.35 : 5; // 1/4 inch or 0.5 cm
                    const majorEvery = isInch ? 4 : 2;
                    const totalMm = m.totalW / m.pxPerMm;
                    let idx = 0;
                    for (let mm = stepMm; mm < totalMm - 2; mm += stepMm) {
                        idx++;
                        const isMajor = (idx % majorEvery) === 0;
                        ticks.push({
                            id: idx,
                            leftPx: Math.round(mm * m.pxPerMm),
                            h: isMajor ? 10 : 5,
                            label: isMajor ? String(idx / majorEvery) : '',
                        });
                    }
                    return ticks;
                },
                get labelStatusSimpan() {
                    if (this.statusSimpan === 'menyimpan') return 'Menyimpan...';
                    if (this.statusSimpan === 'belum') return 'Belum disimpan';
                    return this.waktuSimpan ? ('Tersimpan ' + this.waktuSimpan) : 'Sudah tersimpan';
                },
                get previewBodyHtml() { return this.highlightHtml(this.bodyHtml); },
                get previewLampiranHtml() { return this.highlightHtml(this.lampiranHtml); },

                initStudio() {
                    try { this.darkMode = localStorage.getItem('ws_dark_mode') === '1'; } catch (_) {}
                    if (this.$refs.editorBody) this.$refs.editorBody.innerHTML = this.bodyHtml;
                    if (this.$refs.editorLampiran) this.$refs.editorLampiran.innerHTML = this.lampiranHtml;
                    this.perbaruiStatusStempel();
                    this.perbaruiOutlineDanStatistik();
                    this.catatRiwayatSekarang();
                    this.hitungBatasHalaman();
                    if (typeof ResizeObserver !== 'undefined' && this.$refs.previewPage1) {
                        const ro = new ResizeObserver(() => this.hitungBatasHalaman());
                        ro.observe(this.$refs.previewPage1);
                    }
                    window.addEventListener('resize', () => {
                        this.updateKotakResize();
                        this.hitungBatasHalaman();
                    });
                    document.addEventListener('selectionchange', () => {
                        const sel = window.getSelection();
                        if (!sel || sel.rangeCount === 0) return;
                        const r = sel.getRangeAt(0);
                        const inBody = this.$refs.editorBody && this.$refs.editorBody.contains(r.commonAncestorContainer);
                        const inLamp = this.$refs.editorLampiran && this.$refs.editorLampiran.contains(r.commonAncestorContainer);
                        if (!inBody && !inLamp) return;
                        this.editorAktif = inLamp ? 'lampiran' : 'body';
                        this.seleksiTersimpan = r.cloneRange();
                        const root = inLamp ? this.$refs.editorLampiran : this.$refs.editorBody;
                        const startEl = r.startContainer.nodeType === 1 ? r.startContainer : r.startContainer.parentElement;
                        const blk = startEl ? startEl.closest('p, li, h1, h2, h3, h4, blockquote, td, th, div') : null;
                        if (blk && blk !== root && root.contains(blk)) {
                            this.blokAktifTerakhir = blk;
                        }
                    });
                },
                hitungBatasHalaman() {
                    this.$nextTick(() => {
                        const el = this.$refs.previewPage1;
                        const d = this.dimensiKertas;
                        if (!el) return;
                        const PX_PER_MM = 96 / 25.4;
                        const gutterMm = Math.max(0, Math.min(30, Number(this.layout.gutter || 0)));
                        const gPos = this.layout.gutter_pos === 'top' ? 'top' : 'left';
                        const mt = Math.round((Math.max(2, Math.min(60, Number(this.layout.margin_top ?? 18))) + (gPos === 'top' ? gutterMm : 0)) * PX_PER_MM);
                        const mb = Math.round(Math.max(2, Math.min(60, Number(this.layout.margin_bottom ?? 18))) * PX_PER_MM);
                        const usableH = Math.max(200, d.h - mt - mb);
                        const totalH = Math.max(d.h, el.scrollHeight || d.h);
                        const contentH = Math.max(0, totalH - mt - mb);
                        this.tinggiHalamanUtamaPx = totalH;
                        const count = Math.max(1, Math.ceil((contentH - 6) / usableH));
                        const lines = [];
                        for (let i = 1; i < count; i++) {
                            lines.push({ num: i, topPx: mt + (i * usableH) });
                        }
                        this.batasHalamanList = lines;
                        this.jumlahHalamanUtama = count;
                    });
                },
                toggleDarkMode() {
                    this.darkMode = !this.darkMode;
                    try { localStorage.setItem('ws_dark_mode', this.darkMode ? '1' : '0'); } catch (_) {}
                },
                perbaruiOutlineDanStatistik() {
                    if (window.WorkspaceTools) {
                        this.daftarHeading = window.WorkspaceTools.pindaiHeading([this.$refs.editorBody, this.punyaLampiran ? this.$refs.editorLampiran : null]);
                    }
                    const teks = ((this.$refs.editorBody?.textContent || '') + ' ' + (this.punyaLampiran ? (this.$refs.editorLampiran?.textContent || '') : '')).trim();
                    this.jumlahKata = teks ? teks.split(/\s+/).length : 0;
                },
                lompatKeHeading(hd) {
                    const root = hd.rootIdx === 1 ? this.$refs.editorLampiran : this.$refs.editorBody;
                    if (!root) return;
                    const all = root.querySelectorAll('h1, h2, h3, h4');
                    if (all[hd.idx]) all[hd.idx].scrollIntoView({ behavior: 'smooth', block: 'center' });
                },
                perbaruiStatusStempel() {
                    this.adaStempelDiKanvas = Boolean(this.cariElemenStempel());
                },
                cariElemenStempel() {
                    for (const ed of [this.$refs.editorBody, this.$refs.editorLampiran]) {
                        if (!ed) continue;
                        const img = ed.querySelector('img[alt="Stempel"], img[alt*="stempel" i]');
                        if (img) return img;
                    }
                    return null;
                },
                pilihStempelKanvas() {
                    const img = this.cariElemenStempel();
                    if (!img) return;
                    img.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    this.pilihGambar(img);
                },

                // ---- Riwayat Undo / Redo Penuh ----
                ambilHtmlBersih(el) {
                    if (!el) return '';
                    const clone = el.cloneNode(true);
                    clone.querySelectorAll('.ws-img-selected, .ws-cell-draggable, .ws-cell-drop-hover').forEach((n) => {
                        n.classList.remove('ws-img-selected', 'ws-cell-draggable', 'ws-cell-drop-hover');
                    });
                    clone.querySelectorAll('[draggable]').forEach((n) => n.removeAttribute('draggable'));
                    return clone.innerHTML;
                },
                catatRiwayatSekarang() {
                    clearTimeout(this.timerRiwayat);
                    const snap = { body: this.bodyHtml, lampiran: this.lampiranHtml, punyaLampiran: this.punyaLampiran };
                    const cur = this.riwayat[this.posisiRiwayat];
                    if (cur && cur.body === snap.body && cur.lampiran === snap.lampiran && cur.punyaLampiran === snap.punyaLampiran) return;
                    this.riwayat = this.riwayat.slice(0, this.posisiRiwayat + 1);
                    this.riwayat.push(snap);
                    if (this.riwayat.length > 60) this.riwayat.shift();
                    this.posisiRiwayat = this.riwayat.length - 1;
                },
                terapkanSnapshot(snap) {
                    if (!snap) return;
                    this.hapusSorotanGambar();
                    this.matikanModeGeserSel();
                    this.dalamTabel = false;
                    this.selAktif = null;
                    this.bodyHtml = snap.body;
                    this.lampiranHtml = snap.lampiran;
                    this.punyaLampiran = Boolean(snap.punyaLampiran);
                    if (this.$refs.editorBody) this.$refs.editorBody.innerHTML = this.bodyHtml;
                    this.$nextTick(() => {
                        if (this.$refs.editorLampiran) this.$refs.editorLampiran.innerHTML = this.lampiranHtml;
                        this.perbaruiStatusStempel();
                        this.perbaruiOutlineDanStatistik();
                        this.tandaiBerubah();
                    });
                },
                undoAksi() {
                    clearTimeout(this.timerRiwayat);
                    const curBody = this.ambilHtmlBersih(this.$refs.editorBody);
                    const curLamp = this.punyaLampiran ? this.ambilHtmlBersih(this.$refs.editorLampiran) : '';
                    const curSnap = this.riwayat[this.posisiRiwayat];
                    if (curSnap && (curSnap.body !== curBody || curSnap.lampiran !== curLamp)) {
                        this.bodyHtml = curBody;
                        this.lampiranHtml = curLamp;
                        this.catatRiwayatSekarang();
                    }
                    if (this.posisiRiwayat <= 0) return;
                    this.posisiRiwayat--;
                    this.terapkanSnapshot(this.riwayat[this.posisiRiwayat]);
                },
                redoAksi() {
                    clearTimeout(this.timerRiwayat);
                    if (this.posisiRiwayat >= this.riwayat.length - 1) return;
                    this.posisiRiwayat++;
                    this.terapkanSnapshot(this.riwayat[this.posisiRiwayat]);
                },
                onShortcutKeyboard(ev) {
                    const mod = ev.ctrlKey || ev.metaKey;
                    const key = (ev.key || '').toLowerCase();
                    if (mod && ev.shiftKey && key === 'd') { ev.preventDefault(); this.modalDataSurat = !this.modalDataSurat; return; }
                    if (mod && ev.shiftKey && key === 'f') { ev.preventDefault(); this.toggleModeFokus(); return; }
                    if (mod && key === 'p') { ev.preventDefault(); this.ekspor('formPdf'); return; }
                    if (ev.target && (ev.target.tagName === 'INPUT' || ev.target.tagName === 'TEXTAREA')) return;
                    if (!mod) return;
                    if (key === 'z' && !ev.shiftKey) { ev.preventDefault(); this.undoAksi(); }
                    else if (key === 'y' || (key === 'z' && ev.shiftKey)) { ev.preventDefault(); this.redoAksi(); }
                },
                toggleModeFokus() {
                    this.modeFokus = !this.modeFokus;
                    if (this.modeFokus) {
                        this.tampilAlatWord = false;
                        this.tutupMenu();
                    }
                },
                async ambilNomorOtomatis() {
                    if (!this.rtCfg.urlAmbilNomor || this.sedangAmbilNomor) return;
                    this.sedangAmbilNomor = true;
                    try {
                        const res = await fetch(this.rtCfg.urlAmbilNomor, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({
                                unit: this.layout.kop_tipe || 'bpl',
                                jenis: this.jenis,
                                instansi: this.dataForm.kode_instansi || 'internal',
                                tanggal: this.dataForm.tanggal_iso || null,
                            }),
                        });
                        if (res.ok) {
                            const d = await res.json();
                            if (d.nomor) {
                                this.dataForm.nomor = d.nomor;
                                if (d.tanggal_hijriah) this.dataForm.tanggal_hijriah = d.tanggal_hijriah;
                                this.pesanInfo = 'Nomor surat otomatis berhasil diambil: ' + d.nomor;
                            }
                        }
                    } catch (_) {
                        this.pesanInfo = 'Gagal mengambil nomor otomatis dari server.';
                    } finally {
                        this.sedangAmbilNomor = false;
                    }
                },
                terapkanDataSurat() {
                    const nomorBaru = (this.dataForm.nomor || '').trim();
                    if (this.dataForm.perihal && this.dataForm.perihal.trim() !== '') {
                        this.judulWorkspace = this.dataForm.perihal.trim();
                    }
                    // Sinkronkan nomor surat ke dalam teks kanvas bila masih bertanda placeholder atau baris "Nomor :"
                    if (nomorBaru !== '' && this.$refs.editorBody) {
                        let html = this.ambilHtmlBersih(this.$refs.editorBody);
                        if (html.includes('(nomor belum diambil)')) {
                            html = html.replaceAll('(nomor belum diambil)', nomorBaru);
                        } else {
                            html = html.replace(/(Nomor\s*:\s*)([^<\n]+)/i, '$1' + nomorBaru);
                        }
                        this.$refs.editorBody.innerHTML = html;
                        this.bodyHtml = html;
                    }
                    this.modalDataSurat = false;
                    this.catatRiwayatSekarang();
                    this.tandaiBerubah();
                    this.simpanManual();
                },
                terapkanPedomanPreset(p) {
                    if (this.rtCfg.formatTerkunci || !p) return;
                    this.layout.paper_size = p.paper_size === 'f4' ? 'folio' : (p.paper_size || 'legal');
                    this.layout.font_family = p.font_family || 'tahoma';
                    this.layout.font_size = Number(p.font_size || 11);
                    this.layout.line_height = Number(p.line_height || 1.15);
                    this.layout.margin_top = Math.round(Number(p.margin_top_cm || 1.8) * 10 * 10) / 10;
                    this.layout.margin_right = Math.round(Number(p.margin_right_cm || 2.0) * 10 * 10) / 10;
                    this.layout.margin_bottom = Math.round(Number(p.margin_bottom_cm || 1.8) * 10 * 10) / 10;
                    this.layout.margin_left = Math.round(Number(p.margin_left_cm || 2.0) * 10 * 10) / 10;
                    this.terapkanLayoutGlobal('font');
                    this.terapkanLayoutGlobal('size');
                    this.terapkanLayoutGlobal('line_height');
                    this.hitungBatasHalaman();
                    this.pesanInfo = 'Pedoman "' + p.nama + '" diterapkan ke dokumen ini.';
                },
                kembalikanKePedoman() {
                    if (this.rtCfg.pedomanJenis) {
                        this.terapkanPedomanPreset(this.rtCfg.pedomanJenis);
                    }
                },
                sisipkanRincianSejajar() {
                    const html = '<table class="ws-diktum" style="width: 100%; border-collapse: collapse; margin: 6px 0 10px;"><tbody>'
                        + '<tr><td style="width: 145px; font-weight: bold; padding: 2px 4px 2px 0;">Hari / Tanggal</td><td style="width: 14px; text-align: center;">:</td><td>....</td></tr>'
                        + '<tr><td style="width: 145px; font-weight: bold; padding: 2px 4px 2px 0;">Waktu</td><td style="width: 14px; text-align: center;">:</td><td>.... WIB</td></tr>'
                        + '<tr><td style="width: 145px; font-weight: bold; padding: 2px 4px 2px 0;">Tempat</td><td style="width: 14px; text-align: center;">:</td><td>....</td></tr>'
                        + '</tbody></table><p><br></p>';
                    this.sisipkanHtmlAman(html);
                },
                sisipkanKalimatBaku(teks, miringTebal = false) {
                    const esc = String(teks || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    const html = miringTebal
                        ? '<p style="font-style: italic; font-weight: bold; margin: 8px 0;">' + esc + '</p>'
                        : '<p style="text-align: justify; margin: 6px 0;">' + esc + '</p>';
                    this.sisipkanHtmlAman(html);
                },

                toggleMenu(nama) { this.menuAktif = this.menuAktif === nama ? '' : nama; },
                tutupMenu() { this.menuAktif = ''; },
                ubahZoom(delta) { this.zoom = Math.max(40, Math.min(130, this.zoom + delta)); },
                setPresetMargin(t, r, b, l) {
                    this.layout.margin_top = t; this.layout.margin_right = r;
                    this.layout.margin_bottom = b; this.layout.margin_left = l;
                    this.tandaiBerubah();
                },
                scrollKe(id) { const el = document.getElementById(id); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); },
                scrollBawahEditor() { if (this.$refs.editorBody) this.$refs.editorBody.scrollIntoView({ behavior: 'smooth', block: 'end' }); },
                fokusEditor(bagian) {
                    this.bagianAktif = bagian;
                    const ref = bagian === 'lampiran' ? this.$refs.editorLampiran : this.$refs.editorBody;
                    if (ref) { ref.scrollIntoView({ behavior: 'smooth', block: 'start' }); ref.focus(); }
                },
                bukaLampiran() {
                    if (!this.punyaLampiran) {
                        if (!this.bolehEditKanvas) return;
                        this.catatRiwayatSekarang();
                        this.punyaLampiran = true;
                        if (!this.lampiranHtml.trim()) {
                            const tpl = (this.jenis === 'sk_mot' || this.jenis === 'sk_screener')
                                ? '<p style="font-weight: bold; margin: 0 0 6px;">Lampiran</p><p style="margin: 0 0 10px;">Daftar Susunan Tim:</p><table class="ws-table" style="width: 100%; border-collapse: collapse;"><thead><tr><th style="width: 40px;">No</th><th>Nama</th><th style="width: 185px;">Jabatan / Peran</th></tr></thead><tbody><tr><td>1.</td><td>Nama Instruktur</td><td>Koordinator</td></tr></tbody></table>'
                                : '<p style="font-weight: bold; margin: 0 0 6px;">Lampiran</p><p style="margin: 0 0 10px;">Daftar Peserta:</p><table class="ws-table" style="width: 100%; border-collapse: collapse;"><thead><tr><th style="width: 34px;">No</th><th>Nama</th><th>Konfirmasi / NIM</th><th>Status / Nilai</th><th>Catatan</th></tr></thead><tbody><tr><td>1.</td><td>Nama Peserta</td><td>Hadir</td><td>Hadir</td><td>-</td></tr></tbody></table>';
                            this.lampiranHtml = tpl;
                        }
                        this.$nextTick(() => {
                            if (this.$refs.editorLampiran) {
                                this.$refs.editorLampiran.innerHTML = this.lampiranHtml;
                                this.$refs.editorLampiran.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                this.$refs.editorLampiran.focus();
                            }
                            this.perbaruiOutlineDanStatistik();
                            this.catatRiwayatSekarang();
                            this.tandaiBerubah();
                        });
                    } else {
                        this.fokusEditor('lampiran');
                    }
                },
                hapusLampiran() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.lampiranHtml = '';
                    this.punyaLampiran = false;
                    if (this.$refs.editorLampiran) this.$refs.editorLampiran.innerHTML = '';
                    this.perbaruiOutlineDanStatistik();
                    this.catatRiwayatSekarang();
                    this.tandaiBerubah();
                },

                onKetikEditor() {
                    this.syncDariEditor(false);
                    clearTimeout(this.timerRiwayat);
                    this.timerRiwayat = setTimeout(() => this.catatRiwayatSekarang(), 350);
                },
                syncDariEditor(catatLangsung = true) {
                    if (this.$refs.editorBody) this.bodyHtml = this.ambilHtmlBersih(this.$refs.editorBody);
                    if (this.$refs.editorLampiran && this.punyaLampiran) this.lampiranHtml = this.ambilHtmlBersih(this.$refs.editorLampiran);
                    this.perbaruiStatusStempel();
                    this.perbaruiOutlineDanStatistik();
                    this.cekKonteksKursor();
                    if (catatLangsung) this.catatRiwayatSekarang();
                    this.tandaiBerubah();
                },
                tandaiBerubah() {
                    this.statusSimpan = 'belum';
                    this.updateCariPreview();
                    if (this.autoSave) {
                        clearTimeout(this.timerAutoSave);
                        this.timerAutoSave = setTimeout(() => this.simpanAjax(), 1400);
                    }
                },

                // ---- Seleksi & Perintah Format Word ----
                simpanSeleksi() {
                    const sel = window.getSelection();
                    if (sel && sel.rangeCount > 0) this.seleksiTersimpan = sel.getRangeAt(0).cloneRange();
                },
                pulihkanSeleksi() {
                    const target = this.editorAktif === 'lampiran' && this.punyaLampiran ? this.$refs.editorLampiran : this.$refs.editorBody;
                    if (target) target.focus();
                    if (this.seleksiTersimpan && target && target.contains(this.seleksiTersimpan.commonAncestorContainer)) {
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(this.seleksiTersimpan);
                    }
                },
                sisipkanHtmlAman(html) {
                    const target = this.editorAktif === 'lampiran' && this.punyaLampiran ? this.$refs.editorLampiran : this.$refs.editorBody;
                    if (!target) return;
                    target.focus();
                    const sel = window.getSelection();
                    let inserted = false;

                    if (this.seleksiTersimpan && target.contains(this.seleksiTersimpan.commonAncestorContainer)) {
                        try {
                            sel.removeAllRanges();
                            sel.addRange(this.seleksiTersimpan);
                            inserted = document.execCommand('insertHTML', false, html);
                        } catch (_) {}
                    }
                    if (!inserted) {
                        try {
                            const range = document.createRange();
                            range.selectNodeContents(target);
                            range.collapse(false);
                            sel.removeAllRanges();
                            sel.addRange(range);
                            inserted = document.execCommand('insertHTML', false, html);
                        } catch (_) {}
                    }
                    if (!inserted) {
                        target.insertAdjacentHTML('beforeend', html);
                    }
                },
                exec(cmd, val = null) {
                    this.catatRiwayatSekarang();
                    const target = this.editorAktif === 'lampiran' && this.punyaLampiran ? this.$refs.editorLampiran : this.$refs.editorBody;
                    if (target && !target.contains(document.activeElement)) target.focus();
                    document.execCommand(cmd, false, val);
                    this.syncDariEditor(true);
                },
                terapkanBlok(tag) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    document.execCommand('formatBlock', false, '<' + tag + '>');
                    this.syncDariEditor(true);
                },
                // ---- Custom Margins & Page Setup (ala MS Word) ----
                mmKeUnit(mm, unit) {
                    const v = Number(mm) || 0;
                    if (unit === 'in') return Number((v / 25.4).toFixed(2));
                    if (unit === 'cm') return Number((v / 10).toFixed(2));
                    return Number(v.toFixed(1));
                },
                unitKeMm(val, unit) {
                    const v = Number(val) || 0;
                    if (unit === 'in') return v * 25.4;
                    if (unit === 'cm') return v * 10;
                    return v;
                },
                bukaPageSetup() {
                    const u = this.layout.margin_unit || 'in';
                    this.pageSetupForm = {
                        unit: u,
                        top: this.mmKeUnit(this.layout.margin_top ?? 18, u),
                        bottom: this.mmKeUnit(this.layout.margin_bottom ?? 18, u),
                        left: this.mmKeUnit(this.layout.margin_left ?? 20, u),
                        right: this.mmKeUnit(this.layout.margin_right ?? 20, u),
                        gutter: this.mmKeUnit(this.layout.gutter ?? 0, u),
                        gutter_pos: this.layout.gutter_pos === 'top' ? 'top' : 'left',
                        orientation: this.layout.orientation === 'landscape' ? 'landscape' : 'portrait',
                        paper_size: this.layout.paper_size || 'legal',
                    };
                    this.pageSetupTab = 'margins';
                    this.modalPageSetup = true;
                },
                ubahSatuanPageSetup(unitBaru) {
                    const lama = this.pageSetupForm.unit || 'mm';
                    if (lama === unitBaru) return;
                    const tMm = this.unitKeMm(this.pageSetupForm.top, lama);
                    const bMm = this.unitKeMm(this.pageSetupForm.bottom, lama);
                    const lMm = this.unitKeMm(this.pageSetupForm.left, lama);
                    const rMm = this.unitKeMm(this.pageSetupForm.right, lama);
                    const gMm = this.unitKeMm(this.pageSetupForm.gutter, lama);
                    this.pageSetupForm.unit = unitBaru;
                    this.pageSetupForm.top = this.mmKeUnit(tMm, unitBaru);
                    this.pageSetupForm.bottom = this.mmKeUnit(bMm, unitBaru);
                    this.pageSetupForm.left = this.mmKeUnit(lMm, unitBaru);
                    this.pageSetupForm.right = this.mmKeUnit(rMm, unitBaru);
                    this.pageSetupForm.gutter = this.mmKeUnit(gMm, unitBaru);
                },
                setPresetPageSetup(tMm, rMm, bMm, lMm, gMm = 0) {
                    const u = this.pageSetupForm.unit || 'mm';
                    this.pageSetupForm.top = this.mmKeUnit(tMm, u);
                    this.pageSetupForm.right = this.mmKeUnit(rMm, u);
                    this.pageSetupForm.bottom = this.mmKeUnit(bMm, u);
                    this.pageSetupForm.left = this.mmKeUnit(lMm, u);
                    this.pageSetupForm.gutter = this.mmKeUnit(gMm, u);
                },
                terapkanPageSetup() {
                    const u = this.pageSetupForm.unit || 'mm';
                    const clampM = (v) => Math.round(Math.max(2, Math.min(60, this.unitKeMm(v, u))) * 10) / 10;
                    const clampG = (v) => Math.round(Math.max(0, Math.min(30, this.unitKeMm(v, u))) * 10) / 10;
                    this.layout.margin_top = clampM(this.pageSetupForm.top);
                    this.layout.margin_bottom = clampM(this.pageSetupForm.bottom);
                    this.layout.margin_left = clampM(this.pageSetupForm.left);
                    this.layout.margin_right = clampM(this.pageSetupForm.right);
                    this.layout.gutter = clampG(this.pageSetupForm.gutter);
                    this.layout.gutter_pos = this.pageSetupForm.gutter_pos === 'top' ? 'top' : 'left';
                    this.layout.margin_unit = u;
                    this.layout.orientation = this.pageSetupForm.orientation === 'landscape' ? 'landscape' : 'portrait';
                    this.layout.paper_size = this.pageSetupForm.paper_size || 'legal';
                    this.modalPageSetup = false;
                    this.tandaiBerubah();
                },

                // ---- Paragraph Indent & Spacing + Penggaris (Ruler) ----
                unitParaKePx(val) {
                    const v = Number(val) || 0;
                    // 96 px per inch, 37.8 px per cm
                    return this.para.unit === 'in' ? Math.round(v * 96) : Math.round(v * 37.8);
                },
                pxKeUnitPara(px) {
                    const v = Number(px) || 0;
                    return this.para.unit === 'in'
                        ? Number((v / 96).toFixed(2))
                        : Number((v / 37.8).toFixed(2));
                },
                ubahSatuanPara(unitBaru) {
                    if (this.para.unit === unitBaru) return;
                    const lPx = this.unitParaKePx(this.para.left);
                    const rPx = this.unitParaKePx(this.para.right);
                    const fPx = this.unitParaKePx(this.para.firstLine);
                    this.para.unit = unitBaru;
                    this.para.left = this.pxKeUnitPara(lPx);
                    this.para.right = this.pxKeUnitPara(rPx);
                    this.para.firstLine = this.pxKeUnitPara(fPx);
                },
                ambilBlokParagrafAktif(tampilkanPeringatan = false) {
                    const root = this.editorAktif === 'lampiran' && this.punyaLampiran ? this.$refs.editorLampiran : this.$refs.editorBody;
                    if (!root) return [];
                    const sel = window.getSelection();
                    let range = (sel && sel.rangeCount > 0 && root.contains(sel.getRangeAt(0).commonAncestorContainer))
                        ? sel.getRangeAt(0)
                        : (this.seleksiTersimpan && root.contains(this.seleksiTersimpan.commonAncestorContainer) ? this.seleksiTersimpan : null);
                    const hasil = [];
                    const tambahUnik = (el) => {
                        if (el && el !== root && root.contains(el) && !hasil.includes(el)) hasil.push(el);
                    };
                    if (range) {
                        if (range.collapsed) {
                            const n = range.startContainer.nodeType === 1 ? range.startContainer : range.startContainer.parentElement;
                            const blk = n ? n.closest('p, li, h1, h2, h3, h4, blockquote, td, th, div') : null;
                            if (blk && blk !== root && root.contains(blk)) tambahUnik(blk);
                        } else {
                            const kandidat = root.querySelectorAll('p, li, h1, h2, h3, h4, blockquote');
                            kandidat.forEach((el) => {
                                try {
                                    if (range.intersectsNode(el)) tambahUnik(el);
                                } catch (_) {}
                            });
                            if (hasil.length === 0) {
                                const kandidatSel = root.querySelectorAll('td, th, div');
                                kandidatSel.forEach((el) => {
                                    if (el === root || el.querySelector('p, li, h1, h2, h3, h4, table')) return;
                                    try {
                                        if (range.intersectsNode(el)) tambahUnik(el);
                                    } catch (_) {}
                                });
                            }
                            if (hasil.length === 0) {
                                const n = range.startContainer.nodeType === 1 ? range.startContainer : range.startContainer.parentElement;
                                const blk = n ? n.closest('p, li, h1, h2, h3, h4, blockquote, td, th, div') : null;
                                if (blk && blk !== root && root.contains(blk)) tambahUnik(blk);
                            }
                        }
                    }
                    if (hasil.length === 0 && this.blokAktifTerakhir && root.contains(this.blokAktifTerakhir) && this.blokAktifTerakhir !== root) {
                        tambahUnik(this.blokAktifTerakhir);
                    }
                    if (hasil.length === 0 && tampilkanPeringatan) {
                        this.pesanInfo = 'Klik terlebih dahulu paragraf atau teks di kanvas yang ingin digeser indentasinya.';
                    }
                    return hasil;
                },
                muatPropertiParagraf() {
                    const blocks = this.ambilBlokParagrafAktif(false);
                    if (blocks.length === 0) return;
                    const el = blocks[0];
                    const cs = window.getComputedStyle(el);
                    const bacaPt = (inlineVal, compPx) => {
                        const raw = (inlineVal || '').trim();
                        if (raw.endsWith('pt')) return Number((parseFloat(raw) || 0).toFixed(1));
                        return Number(((parseFloat(compPx) || 0) * 0.75).toFixed(1));
                    };
                    const adalahSel = el.tagName === 'TD' || el.tagName === 'TH';
                    const ml = parseFloat(adalahSel ? (el.style.paddingLeft || '0') : cs.marginLeft) || 0;
                    const mr = parseFloat(adalahSel ? (el.style.paddingRight || '0') : cs.marginRight) || 0;
                    const ti = parseFloat(cs.textIndent) || 0;
                    const lhRaw = parseFloat(el.style.lineHeight);
                    this.para.left = this.pxKeUnitPara(Math.max(0, ml));
                    this.para.right = this.pxKeUnitPara(Math.max(0, mr));
                    this.para.firstLine = this.pxKeUnitPara(ti);
                    this.para.before = bacaPt(el.style.marginTop, cs.marginTop);
                    this.para.after = bacaPt(el.style.marginBottom, cs.marginBottom);
                    if (!Number.isNaN(lhRaw) && lhRaw > 0.5 && lhRaw <= 4) {
                        this.para.lineHeight = Number(lhRaw.toFixed(2));
                    } else {
                        this.para.lineHeight = Number(this.layout.line_height || 1.5);
                    }
                },
                terapkanSpasiBarisParagraf(lh) {
                    if (!this.bolehEditKanvas) return;
                    this.para.lineHeight = Number(lh);
                    this.terapkanPropertiParagraf(true);
                },
                ubahIndentCepat(deltaInch) {
                    if (!this.bolehEditKanvas) return;
                    const blocks = this.ambilBlokParagrafAktif(true);
                    if (blocks.length === 0) return;
                    this.muatPropertiParagraf();
                    const stepUnit = this.para.unit === 'in' ? deltaInch : Number((deltaInch * 2.54).toFixed(2));
                    this.para.left = Math.max(0, Number((Number(this.para.left || 0) + stepUnit).toFixed(2)));
                    this.terapkanPropertiParagraf(true);
                },
                terapkanPropertiParagraf(catat = true) {
                    if (!this.bolehEditKanvas) return;
                    const blocks = this.ambilBlokParagrafAktif(true);
                    if (blocks.length === 0) return;
                    if (catat) this.catatRiwayatSekarang();
                    const lPx = Math.max(0, this.unitParaKePx(this.para.left));
                    const rPx = Math.max(0, this.unitParaKePx(this.para.right));
                    const fPx = this.unitParaKePx(this.para.firstLine);
                    const beforePt = Math.max(0, Math.min(72, Number(this.para.before) || 0));
                    const afterPt = Math.max(0, Math.min(72, Number(this.para.after) || 0));
                    const lh = Math.max(0.8, Math.min(3.5, Number(this.para.lineHeight) || 1.5));
                    blocks.forEach((el) => {
                        const adalahSel = el.tagName === 'TD' || el.tagName === 'TH';
                        if (adalahSel) {
                            el.style.paddingLeft = (lPx + 6) + 'px';
                            el.style.paddingRight = (rPx + 6) + 'px';
                        } else {
                            el.style.marginLeft = lPx > 0 ? (lPx + 'px') : '0px';
                            el.style.marginRight = rPx > 0 ? (rPx + 'px') : '0px';
                            el.style.marginTop = beforePt + 'pt';
                            el.style.marginBottom = afterPt + 'pt';
                        }
                        el.style.textIndent = fPx !== 0 ? (fPx + 'px') : '0px';
                        el.style.lineHeight = String(lh);
                    });
                    this.syncDariEditor(catat);
                },
                resetIndentSpacing() {
                    this.para.left = 0;
                    this.para.right = 0;
                    this.para.firstLine = 0;
                    this.para.before = 0;
                    this.para.after = 4;
                    this.para.lineHeight = Number(this.layout.line_height || 1.5);
                    this.terapkanPropertiParagraf(true);
                },
                mulaiSeretRuler(ev, tipe) {
                    if (!this.bolehEditKanvas || !this.$refs.rulerBar) return;
                    const targetBlocks = this.ambilBlokParagrafAktif(true);
                    if (targetBlocks.length === 0) return;
                    this.catatRiwayatSekarang();
                    const rect = this.$refs.rulerBar.getBoundingClientRect();
                    const scale = 720 / Math.max(1, rect.width);
                    const onMove = (mEv) => {
                        const x = (mEv.clientX - rect.left) * scale;
                        const m = this.rulerMetrics;
                        const minX = m.leftMarginPx;
                        const maxX = m.totalW - m.rightMarginPx;
                        if (tipe === 'left') {
                            const px = Math.max(0, Math.min(maxX - minX - 60, x - minX));
                            this.para.left = this.pxKeUnitPara(px);
                        } else if (tipe === 'firstLine') {
                            const leftBase = this.unitParaKePx(this.para.left);
                            const px = Math.max(-leftBase, Math.min(maxX - minX - leftBase - 40, x - minX - leftBase));
                            this.para.firstLine = this.pxKeUnitPara(px);
                        } else if (tipe === 'right') {
                            const px = Math.max(0, Math.min(maxX - minX - 60, maxX - x));
                            this.para.right = this.pxKeUnitPara(px);
                        }
                        this.terapkanPropertiParagraf(false);
                    };
                    const onUp = () => {
                        window.removeEventListener('mousemove', onMove);
                        window.removeEventListener('mouseup', onUp);
                        this.syncDariEditor(true);
                    };
                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onUp);
                },
                terapkanLayoutGlobal(jenisProp) {
                    this.catatRiwayatSekarang();
                    const editors = [this.$refs.editorBody, this.punyaLampiran ? this.$refs.editorLampiran : null].filter(Boolean);
                    editors.forEach((ed) => {
                        if (jenisProp === 'font') {
                            // Hapus override font-family inline lama agar Font Utama Dokumen langsung terasa ke seluruh naskah
                            ed.querySelectorAll('font[face]').forEach((f) => f.removeAttribute('face'));
                            ed.querySelectorAll('[style*="font-family"]').forEach((el) => { el.style.fontFamily = ''; });
                        } else if (jenisProp === 'line_height') {
                            ed.querySelectorAll('[style*="line-height"]').forEach((el) => { el.style.lineHeight = ''; });
                        }
                    });
                    this.syncDariEditor(true);
                },

                // ---- Pewarisan Gaya Penomoran (Numbering Library ::marker) ----
                terapkanGayaKeListTerpilih(prop, nilai) {
                    const root = this.editorAktif === 'lampiran' && this.punyaLampiran ? this.$refs.editorLampiran : this.$refs.editorBody;
                    if (!root || !nilai) return;
                    const sel = window.getSelection();
                    let range = (sel && sel.rangeCount > 0 && root.contains(sel.getRangeAt(0).commonAncestorContainer))
                        ? sel.getRangeAt(0)
                        : (this.seleksiTersimpan && root.contains(this.seleksiTersimpan.commonAncestorContainer) ? this.seleksiTersimpan : null);
                    if (!range) return;

                    const daftarLi = new Set();
                    root.querySelectorAll('li').forEach((li) => {
                        try {
                            if (range.intersectsNode(li)) daftarLi.add(li);
                        } catch (_) {}
                    });
                    [range.startContainer, range.endContainer].forEach((n) => {
                        const el = n && n.nodeType === 1 ? n : (n ? n.parentElement : null);
                        const li = el ? el.closest('li') : null;
                        if (li && root.contains(li)) daftarLi.add(li);
                    });

                    const daftarList = new Set();
                    daftarLi.forEach((li) => {
                        li.style[prop] = nilai;
                        const parentList = li.closest('ol, ul');
                        if (parentList && root.contains(parentList)) daftarList.add(parentList);
                    });
                    daftarList.forEach((listEl) => {
                        const semuaLi = Array.from(listEl.children).filter((c) => c.tagName === 'LI');
                        if (semuaLi.length > 0 && semuaLi.every((c) => daftarLi.has(c))) {
                            listEl.style[prop] = nilai;
                        }
                    });
                },
                sinkronGayaMarkerList(listEl) {
                    if (!listEl) return;
                    listEl.querySelectorAll('li').forEach((li) => {
                        const innerFont = li.querySelector('font[face], span[style*="font-family"]');
                        if (innerFont) {
                            const ff = innerFont.getAttribute('face') || innerFont.style.fontFamily;
                            if (ff && !li.style.fontFamily) li.style.fontFamily = ff;
                        }
                        const innerSize = li.querySelector('span[style*="font-size"]');
                        if (innerSize && innerSize.style.fontSize && !li.style.fontSize) {
                            li.style.fontSize = innerSize.style.fontSize;
                        }
                        const innerColor = li.querySelector('font[color], span[style*="color"]');
                        if (innerColor) {
                            const col = innerColor.getAttribute('color') || innerColor.style.color;
                            if (col && !li.style.color) li.style.color = col;
                        }
                    });
                },

                terapkanFontTeks(fontName) {
                    if (!fontName || !this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const sel = window.getSelection();
                    if (!sel || sel.isCollapsed) {
                        const blocks = this.ambilBlokParagrafAktif(true);
                        blocks.forEach((b) => { b.style.fontFamily = fontName; });
                    } else {
                        document.execCommand('fontName', false, fontName);
                    }
                    this.terapkanGayaKeListTerpilih('fontFamily', fontName);
                    this.syncDariEditor(true);
                },
                terapkanUkuranTeks(pt) {
                    if (!pt || !this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const px = Math.round(Number(pt) * 1.33);
                    const sel = window.getSelection();
                    if (!sel || sel.isCollapsed) {
                        const blocks = this.ambilBlokParagrafAktif(true);
                        blocks.forEach((b) => { b.style.fontSize = px + 'px'; });
                        this.terapkanGayaKeListTerpilih('fontSize', px + 'px');
                        this.syncDariEditor(true);
                        return;
                    }
                    const root = this.editorAktif === 'lampiran' && this.punyaLampiran ? this.$refs.editorLampiran : this.$refs.editorBody;
                    document.execCommand('fontSize', false, '7');
                    if (root) {
                        root.querySelectorAll('font[size="7"]').forEach((f) => {
                            const sp = document.createElement('span');
                            sp.style.fontSize = px + 'px';
                            sp.innerHTML = f.innerHTML;
                            f.replaceWith(sp);
                        });
                    }
                    this.terapkanGayaKeListTerpilih('fontSize', px + 'px');
                    this.syncDariEditor(true);
                },
                terapkanWarnaTeks(warna) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const sel = window.getSelection();
                    if (!sel || sel.isCollapsed) {
                        const blocks = this.ambilBlokParagrafAktif(true);
                        blocks.forEach((b) => { b.style.color = warna; });
                    } else {
                        document.execCommand('foreColor', false, warna);
                    }
                    this.terapkanGayaKeListTerpilih('color', warna);
                    this.tutupMenu();
                    this.syncDariEditor(true);
                },
                terapkanSorotan(warna) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    document.execCommand('hiliteColor', false, warna);
                    this.tutupMenu();
                    this.syncDariEditor(true);
                },
                ubahKasus(mode) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const sel = window.getSelection();
                    if (!sel || sel.isCollapsed) return;
                    let t = sel.toString();
                    if (mode === 'upper') t = t.toUpperCase();
                    else if (mode === 'lower') t = t.toLowerCase();
                    else if (mode === 'title') t = t.toLowerCase().replace(/\b\w/g, (c) => c.toUpperCase());
                    document.execCommand('insertText', false, t);
                    this.syncDariEditor(true);
                },

                // ---- Galeri Penomoran & Poin ----
                terapkanPenomoran(tipe) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const sel = window.getSelection();
                    let node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
                    let ol = node ? node.closest('ol') : null;
                    if (tipe === 'none') {
                        if (ol) document.execCommand('insertOrderedList', false, null);
                        this.syncDariEditor(true);
                        return;
                    }
                    if (!ol) {
                        document.execCommand('insertOrderedList', false, null);
                        const s2 = window.getSelection();
                        node = s2 && s2.anchorNode ? (s2.anchorNode.nodeType === 1 ? s2.anchorNode : s2.anchorNode.parentElement) : null;
                        ol = node ? node.closest('ol') : null;
                    }
                    if (ol) {
                        ol.classList.remove('ws-list-paren');
                        if (tipe === 'paren') {
                            ol.style.listStyleType = '';
                            ol.classList.add('ws-list-paren');
                        } else {
                            ol.style.listStyleType = tipe;
                        }
                        this.sinkronGayaMarkerList(ol);
                    }
                    this.syncDariEditor(true);
                },
                terapkanNomorMulai() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const sel = window.getSelection();
                    const node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
                    let ol = node ? node.closest('ol') : null;
                    if (!ol) {
                        document.execCommand('insertOrderedList', false, null);
                        const s2 = window.getSelection();
                        const n2 = s2 && s2.anchorNode ? (s2.anchorNode.nodeType === 1 ? s2.anchorNode : s2.anchorNode.parentElement) : null;
                        ol = n2 ? n2.closest('ol') : null;
                    }
                    if (ol) {
                        const start = Math.max(1, Math.min(999, Number(this.nomorMulai) || 1));
                        ol.setAttribute('start', String(start));
                        this.sinkronGayaMarkerList(ol);
                    }
                    this.syncDariEditor(true);
                },
                terapkanBullet(tipe) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const sel = window.getSelection();
                    let node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
                    let ul = node ? node.closest('ul') : null;
                    if (tipe === 'none') {
                        if (ul) document.execCommand('insertUnorderedList', false, null);
                        this.syncDariEditor(true);
                        return;
                    }
                    if (!ul) {
                        document.execCommand('insertUnorderedList', false, null);
                        const s2 = window.getSelection();
                        node = s2 && s2.anchorNode ? (s2.anchorNode.nodeType === 1 ? s2.anchorNode : s2.anchorNode.parentElement) : null;
                        ul = node ? node.closest('ul') : null;
                    }
                    if (ul) {
                        ul.classList.remove('ws-list-dash');
                        if (tipe === 'dash') {
                            ul.style.listStyleType = '';
                            ul.classList.add('ws-list-dash');
                        } else {
                            ul.style.listStyleType = tipe;
                        }
                        this.sinkronGayaMarkerList(ul);
                    }
                    this.syncDariEditor(true);
                },

                // ---- CHARTS, EQUATIONS/LATEX, REFERENSI, TOC, COVER, SMART CLEANUP, REVISI ----
                bukaModalGrafik() {
                    this.modalGrafik = true;
                    this.$nextTick(() => this.gambarPratinjauChart());
                },
                gambarPratinjauChart() {
                    if (window.WorkspaceTools && this.$refs.chartCanvas) {
                        window.WorkspaceTools.renderChartToCanvas(this.$refs.chartCanvas, this.chartCfg);
                    }
                },
                async sisipkanGrafikKeKanvas() {
                    if (!this.bolehEditKanvas || !window.WorkspaceTools || !this.$refs.chartCanvas) return;
                    this.sedangUnggahChart = true;
                    try {
                        this.gambarPratinjauChart();
                        const file = await window.WorkspaceTools.canvasToPngFile(this.$refs.chartCanvas, 'grafik-workspace.png');
                        if (file) {
                            await this.unggahFileGambar([file], this.chartCfg.judul || 'Grafik Data', 460);
                            this.modalGrafik = false;
                        }
                    } finally {
                        this.sedangUnggahChart = false;
                    }
                },
                sisipkanRumusKeKanvas() {
                    if (!this.bolehEditKanvas || !window.WorkspaceTools) return;
                    const html = window.WorkspaceTools.parseLatexToHtml(this.rumusLatex);
                    if (!html) return;
                    this.catatRiwayatSekarang();
                    this.modalRumus = false;
                    this.$nextTick(() => {
                        this.sisipkanHtmlAman(html + '&nbsp;');
                        this.syncDariEditor(true);
                    });
                },
                tambahReferensi() {
                    if (!this.refBaru.judul.trim()) return;
                    this.referensi.push({
                        id: 'ref_' + Date.now(),
                        tipe: this.refBaru.tipe || 'Dokumen',
                        penulis: this.refBaru.penulis.trim() || 'Pengurus',
                        tahun: this.refBaru.tahun.trim() || '-',
                        judul: this.refBaru.judul.trim(),
                        sumber: this.refBaru.sumber.trim(),
                    });
                    this.refBaru.judul = '';
                    this.refBaru.sumber = '';
                    this.tandaiBerubah();
                },
                hapusReferensi(idx) {
                    this.referensi.splice(idx, 1);
                    this.tandaiBerubah();
                },
                sisipkanSitasi(r) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    const esc = window.WorkspaceTools.escHtml;
                    this.$nextTick(() => {
                        this.sisipkanHtmlAman(`<span>(${esc(r.penulis)}, ${esc(r.tahun || '-')})</span>&nbsp;`);
                        this.syncDariEditor(true);
                    });
                },
                sisipkanDaftarPustaka() {
                    if (!this.bolehEditKanvas || this.referensi.length === 0) return;
                    this.catatRiwayatSekarang();
                    const esc = window.WorkspaceTools.escHtml;
                    let html = '<h3>Daftar Referensi &amp; Dasar Hukum</h3><ol>';
                    this.referensi.forEach((r) => {
                        html += `<li>${esc(r.penulis)} (${esc(r.tahun || '-')}). <em>${esc(r.judul)}</em>.${r.sumber ? ' ' + esc(r.sumber) + '.' : ''}</li>`;
                    });
                    html += '</ol><p><br></p>';
                    this.$nextTick(() => {
                        this.sisipkanHtmlAman(html);
                        this.syncDariEditor(true);
                    });
                },
                sisipkanDaftarIsi() {
                    if (!this.bolehEditKanvas || !window.WorkspaceTools) return;
                    this.catatRiwayatSekarang();
                    const html = window.WorkspaceTools.bangunHtmlDaftarIsi([this.$refs.editorBody, this.punyaLampiran ? this.$refs.editorLampiran : null]);
                    this.sisipkanHtmlAman(html);
                    this.syncDariEditor(true);
                },
                sisipkanDaftarTabelGambar() {
                    if (!this.bolehEditKanvas || !window.WorkspaceTools) return;
                    this.catatRiwayatSekarang();
                    const html = window.WorkspaceTools.bangunHtmlDaftarTabelGambar([this.$refs.editorBody, this.punyaLampiran ? this.$refs.editorLampiran : null]);
                    this.sisipkanHtmlAman(html);
                    this.syncDariEditor(true);
                },
                sisipkanCoverTitle() {
                    if (!this.bolehEditKanvas || !this.$refs.editorBody) return;
                    this.catatRiwayatSekarang();
                    const esc = window.WorkspaceTools.escHtml;
                    const coverHtml = `<div class="ws-cover"><p style="font-weight: bold; letter-spacing: 2px; font-size: 16px; margin: 12px 0 8px;">${esc(this.coverForm.judul)}</p><p style="font-weight: bold; font-size: 12px; color: #0B3B21; margin: 0 0 28px;">${esc(this.coverForm.subjudul)}</p><p style="font-weight: bold; margin: 28px 0 4px;">${esc(this.coverForm.instansi)}</p><p style="font-weight: bold; margin: 0;">${esc(this.coverForm.tahun)}</p></div><hr class="ws-page-break">`;
                    this.$refs.editorBody.insertAdjacentHTML('afterbegin', coverHtml);
                    this.$refs.editorBody.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    this.syncDariEditor(true);
                },
                jalankanSmartCleanup() {
                    if (!this.bolehEditKanvas || !window.WorkspaceTools) return;
                    this.catatRiwayatSekarang();
                    const stat = window.WorkspaceTools.smartCleanup([this.$refs.editorBody, this.punyaLampiran ? this.$refs.editorLampiran : null]);
                    this.syncDariEditor(true);
                    this.pesanInfo = `Smart Cleanup selesai: ${stat.spasiGanda} spasi ganda, ${stat.paragrafKosong} paragraf kosong, & ${stat.tagKosong} tag kosong dirapikan (bisa dibatalkan via Undo).`;
                },
                tambahRevisi() {
                    if (!this.revisiBaru.catatan.trim()) return;
                    const now = new Date();
                    const waktu = now.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' }) + ' ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }) + ' WIB';
                    this.revisi.unshift({
                        id: 'rev_' + Date.now(),
                        bagian: this.revisiBaru.bagian.trim() || 'Umum',
                        catatan: this.revisiBaru.catatan.trim(),
                        penulis: this.namaPengguna,
                        peran: this.peran,
                        waktu,
                        selesai: false,
                    });
                    this.revisiBaru.bagian = '';
                    this.revisiBaru.catatan = '';
                    this.tandaiBerubah();
                },
                toggleSelesaiRevisi(idx) {
                    if (!this.revisi[idx]) return;
                    this.revisi[idx].selesai = !this.revisi[idx].selesai;
                    this.tandaiBerubah();
                },
                hapusRevisi(idx) {
                    this.revisi.splice(idx, 1);
                    this.tandaiBerubah();
                },

                // ---- Sisipkan Tabel, TTD, Callout, Garis, Page Break, Reset ----
                sisipkanTabelKustom() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    const r = Math.max(1, Math.min(20, Number(this.tabelBaris || 3)));
                    const c = Math.max(1, Math.min(10, Number(this.tabelKolom || 3)));
                    const cls = this.tabelDenganGaris ? 'ws-table' : 'ws-meta';
                    let html = `<table class="${cls}" style="width: 100%; border-collapse: collapse;">`;
                    if (this.tabelDenganGaris) {
                        html += '<thead><tr>';
                        for (let j = 1; j <= c; j++) html += `<th>Kolom ${j}</th>`;
                        html += '</tr></thead>';
                    }
                    html += '<tbody>';
                    const bodyRows = this.tabelDenganGaris ? Math.max(1, r - 1) : r;
                    for (let i = 1; i <= bodyRows; i++) {
                        html += '<tr>';
                        for (let j = 1; j <= c; j++) html += `<td>Isi ${i}.${j}</td>`;
                        html += '</tr>';
                    }
                    html += '</tbody></table><p><br></p>';
                    this.$nextTick(() => {
                        this.sisipkanHtmlAman(html);
                        this.syncDariEditor(true);
                    });
                },
                sisipkanBlokTtd(tipe) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    let html = '';
                    if (tipe === 'preset' && this.footerPresetHtml) html = this.footerPresetHtml + '<p><br></p>';
                    else if (tipe === '1kolom') html = '<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 12px;"><tbody><tr><td style="width: 55%;"></td><td style="width: 45%; text-align: left;"><p style="margin: 0;">Bekasi, ' + new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) + '</p><p style="font-weight: bold; margin: 2px 0 46px;">KETUA UMUM,</p><p style="font-weight: bold; text-decoration: underline; margin: 0;">NAMA PEJABAT</p></td></tr></tbody></table><p><br></p>';
                    else html = '<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 12px;"><tbody><tr><td style="width: 33%; text-align: center;"><p style="font-weight: bold; margin: 0 0 46px;">KETUA UMUM</p><p style="font-weight: bold; text-decoration: underline; margin: 0;">NAMA KETUA</p></td><td style="width: 34%; text-align: center;"><p style="font-weight: bold; margin: 0 0 46px;">MENGETAHUI</p><p style="font-weight: bold; text-decoration: underline; margin: 0;">NAMA PENANGGUNG JAWAB</p></td><td style="width: 33%; text-align: center;"><p style="font-weight: bold; margin: 0 0 46px;">SEKRETARIS UMUM</p><p style="font-weight: bold; text-decoration: underline; margin: 0;">NAMA SEKRETARIS</p></td></tr></tbody></table><p><br></p>';
                    this.sisipkanHtmlAman(html);
                    this.syncDariEditor(true);
                },
                sisipkanCallout() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.sisipkanHtmlAman('<blockquote class="ws-callout"><p><strong>Catatan Penting:</strong> Tuliskan informasi sorotan di sini.</p></blockquote><p><br></p>');
                    this.syncDariEditor(true);
                },
                sisipkanGaris() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.sisipkanHtmlAman('<hr><p><br></p>');
                    this.syncDariEditor(true);
                },
                sisipkanPageBreak() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.sisipkanHtmlAman('<hr class="ws-page-break"><p><br></p>');
                    this.syncDariEditor(true);
                },
                resetParagraf() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const blocks = this.ambilBlokParagrafAktif(false);
                    blocks.forEach((el) => {
                        el.style.marginLeft = '';
                        el.style.marginRight = '';
                        el.style.textIndent = '';
                        el.style.marginTop = '';
                        el.style.marginBottom = '';
                        el.style.lineHeight = '';
                        el.style.fontFamily = '';
                        el.style.fontSize = '';
                    });
                    document.execCommand('removeFormat', false, null);
                    this.para.left = 0;
                    this.para.right = 0;
                    this.para.firstLine = 0;
                    this.para.before = 0;
                    this.para.after = 4;
                    this.para.lineHeight = Number(this.layout.line_height || 1.5);
                    this.syncDariEditor(true);
                },
                bersihkanFormat() {
                    if (!this.bolehEditKanvas) return;
                    this.exec('removeFormat');
                },

                // ---- Unggah & Drag-Drop File Gambar / Grafik ----
                onSheetDragOver(ev) {
                    if (!this.bolehEditKanvas) return;
                    if (ev.dataTransfer && Array.from(ev.dataTransfer.types || []).includes('Files')) this.sedangSeretFile = true;
                },
                onSheetDragLeave(ev) {
                    if (!ev.currentTarget.contains(ev.relatedTarget)) this.sedangSeretFile = false;
                },
                onSheetDrop(ev) {
                    const isFiles = ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files.length > 0;
                    this.sedangSeretFile = false;
                    if (!this.bolehEditKanvas || !isFiles) return;
                    this.unggahFileGambar(ev.dataTransfer.files);
                },
                onPasteKanvas(ev) {
                    if (!this.bolehEditKanvas) return;
                    const items = ev.clipboardData && ev.clipboardData.items ? Array.from(ev.clipboardData.items) : [];
                    const imgFiles = items.filter((i) => i.type && i.type.startsWith('image/')).map((i) => i.getAsFile()).filter(Boolean);
                    if (imgFiles.length > 0) {
                        ev.preventDefault();
                        this.unggahFileGambar(imgFiles);
                    }
                },
                async unggahFileGambar(fileList, customAlt = '', defaultWidth = 220) {
                    if (!this.bolehEditKanvas || !this.urlUnggahGambar || !fileList || fileList.length === 0) return;
                    for (const file of Array.from(fileList)) {
                        if (!file.type || !file.type.startsWith('image/')) {
                            this.pesanInfo = 'Hanya file gambar (PNG, JPG, WEBP) yang dapat disisipkan ke kanvas.';
                            continue;
                        }
                        try {
                            const fd = new FormData();
                            fd.append('_token', this.csrf);
                            fd.append('gambar', file);
                            const res = await fetch(this.urlUnggahGambar, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: fd,
                            });
                            if (!res.ok) {
                                this.pesanInfo = 'Gagal mengunggah gambar (maksimal 2 MB, format PNG/JPG/WEBP).';
                                continue;
                            }
                            const data = await res.json();
                            if (data.ok && data.url) {
                                this.catatRiwayatSekarang();
                                const altSafe = String(customAlt || data.nama || 'Gambar').replace(/"/g, '');
                                const html = `<p style="text-align: center;"><img src="${data.url}" alt="${altSafe}" style="position: relative; left: 0px; top: 0px; width: ${defaultWidth}px; height: auto; display: block; margin: 6px auto; z-index: 2;"></p><p><br></p>`;
                                this.sisipkanHtmlAman(html);
                                this.syncDariEditor(true);
                                this.pesanInfo = 'Gambar/grafik berhasil disisipkan. Klik untuk mengubah ukuran atau seret langsung dengan mouse.';
                            }
                        } catch (_) {
                            this.pesanInfo = 'Gangguan jaringan saat mengunggah gambar.';
                        }
                    }
                },

                // ---- DRAG & RESIZE BEBAS GAMBAR + DRAG TEPI KOLOM TABEL ----
                updateKotakResize() {
                    if (!this.gambarAktif || !this.$refs.wordSheet) return;
                    const imgRect = this.gambarAktif.getBoundingClientRect();
                    const sheetRect = this.$refs.wordSheet.getBoundingClientRect();
                    this.kotakResize = {
                        left: Math.round(imgRect.left - sheetRect.left),
                        top: Math.round(imgRect.top - sheetRect.top),
                        width: Math.round(imgRect.width),
                        height: Math.round(imgRect.height),
                    };
                },
                pilihGambar(img) {
                    this.hapusSorotanGambar();
                    this.gambarAktif = img;
                    img.classList.add('ws-img-selected');
                    const rect = img.getBoundingClientRect();
                    const w = Math.max(20, Math.min(680, Math.round(rect.width || parseFloat(img.style.width) || 96)));
                    const h = Math.max(20, Math.min(680, Math.round(rect.height || parseFloat(img.style.height) || 64)));
                    this.lebarGambarAktif = w;
                    this.tinggiGambarAktif = h;
                    this.rasioGambarAktif = w / Math.max(1, h);
                    this.posGambarX = Math.round(parseFloat(img.style.left) || 0);
                    this.posGambarY = Math.round(parseFloat(img.style.top) || 0);
                    const zVal = parseInt(img.style.zIndex || '2', 10);
                    this.lapisanGambar = zVal <= 1 ? 'belakang' : 'depan';
                    this.$nextTick(() => this.updateKotakResize());
                },
                hapusSorotanGambar() {
                    if (this.gambarAktif) {
                        this.gambarAktif.classList.remove('ws-img-selected');
                        this.gambarAktif = null;
                    }
                },
                onMouseMoveKanvas(ev) {
                    if (!this.bolehEditKanvas || this.modeGeserSel) return;
                    const cell = ev.target && ev.target.closest ? ev.target.closest('td, th') : null;
                    if (cell) {
                        const rect = cell.getBoundingClientRect();
                        cell.style.cursor = (rect.right - ev.clientX <= 7 && rect.right - ev.clientX >= 0) ? 'col-resize' : '';
                    }
                },
                onMouseDownKanvas(ev) {
                    if (!this.bolehEditKanvas) return;

                    // 1. Cek apakah user menarik tepi kanan sel tabel (resize lebar kolom manual ala MS Word!)
                    const cellEdge = !this.modeGeserSel && ev.target && ev.target.closest ? ev.target.closest('td, th') : null;
                    if (cellEdge && ev.target.tagName !== 'IMG') {
                        const rect = cellEdge.getBoundingClientRect();
                        if (rect.right - ev.clientX <= 7 && rect.right - ev.clientX >= 0) {
                            ev.preventDefault();
                            this.catatRiwayatSekarang();
                            const startX = ev.clientX;
                            const startW = Math.max(24, Math.round(rect.width));
                            const tr = cellEdge.closest('tr');
                            const table = cellEdge.closest('table');
                            const colIdx = tr ? Array.from(tr.children).indexOf(cellEdge) : -1;
                            const onColMove = (mEv) => {
                                const newW = Math.max(24, Math.min(620, Math.round(startW + (mEv.clientX - startX))));
                                if (table && colIdx >= 0) {
                                    table.querySelectorAll('tr').forEach((row) => {
                                        if (row.children[colIdx]) row.children[colIdx].style.width = newW + 'px';
                                    });
                                } else {
                                    cellEdge.style.width = newW + 'px';
                                }
                                this.lebarSelAktif = newW;
                            };
                            const onColUp = () => {
                                window.removeEventListener('mousemove', onColMove);
                                window.removeEventListener('mouseup', onColUp);
                                this.syncDariEditor(true);
                            };
                            window.addEventListener('mousemove', onColMove);
                            window.addEventListener('mouseup', onColUp);
                            return;
                        }
                    }

                    // 2. Drag bebas gambar dengan mouse
                    if (!ev.target || ev.target.tagName !== 'IMG') {
                        this.hapusSorotanGambar();
                        return;
                    }
                    ev.preventDefault();
                    const img = ev.target;
                    this.pilihGambar(img);

                    const startX = ev.clientX;
                    const startY = ev.clientY;
                    const baseLeft = parseFloat(img.style.left) || 0;
                    const baseTop = parseFloat(img.style.top) || 0;
                    let sudahGeser = false;

                    const onMove = (moveEv) => {
                        const dx = Math.round(moveEv.clientX - startX);
                        const dy = Math.round(moveEv.clientY - startY);
                        if (!sudahGeser && (Math.abs(dx) > 3 || Math.abs(dy) > 3)) {
                            this.catatRiwayatSekarang();
                            if (img.style.position !== 'absolute' && img.style.position !== 'relative') img.style.position = 'relative';
                            sudahGeser = true;
                        }
                        if (sudahGeser) {
                            const newX = Math.round(baseLeft + dx);
                            const newY = Math.round(baseTop + dy);
                            img.style.left = newX + 'px';
                            img.style.top = newY + 'px';
                            this.posGambarX = newX;
                            this.posGambarY = newY;
                            this.updateKotakResize();
                        }
                    };
                    const onUp = () => {
                        window.removeEventListener('mousemove', onMove);
                        window.removeEventListener('mouseup', onUp);
                        if (sudahGeser) this.syncDariEditor(true);
                    };
                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onUp);
                },
                mulaiResizeGambar(ev, arah) {
                    if (!this.bolehEditKanvas || !this.gambarAktif) return;
                    const img = this.gambarAktif;
                    this.catatRiwayatSekarang();
                    img.style.maxWidth = 'none';
                    img.style.maxHeight = 'none';

                    const rect = img.getBoundingClientRect();
                    const startX = ev.clientX;
                    const startY = ev.clientY;
                    const startW = Math.max(20, Math.round(rect.width));
                    const startH = Math.max(20, Math.round(rect.height));
                    const ratio = startW / Math.max(1, startH);
                    const proporsional = this.kunciRasio && !ev.shiftKey && arah !== 'e' && arah !== 's';

                    const onMove = (moveEv) => {
                        const dx = moveEv.clientX - startX;
                        const dy = moveEv.clientY - startY;
                        let newW = startW;
                        let newH = startH;

                        if (arah === 'e') newW = Math.max(20, Math.min(680, Math.round(startW + dx)));
                        else if (arah === 's') newH = Math.max(20, Math.min(680, Math.round(startH + dy)));
                        else {
                            const deltaX = (arah === 'nw' || arah === 'sw') ? -dx : dx;
                            const deltaY = (arah === 'nw' || arah === 'ne') ? -dy : dy;
                            newW = Math.max(20, Math.min(680, Math.round(startW + deltaX)));
                            newH = proporsional
                                ? Math.max(20, Math.min(680, Math.round(newW / ratio)))
                                : Math.max(20, Math.min(680, Math.round(startH + deltaY)));
                        }

                        img.style.width = newW + 'px';
                        img.style.height = newH + 'px';
                        this.lebarGambarAktif = newW;
                        this.tinggiGambarAktif = newH;
                        this.rasioGambarAktif = newW / Math.max(1, newH);
                        this.updateKotakResize();
                    };
                    const onUp = () => {
                        window.removeEventListener('mousemove', onMove);
                        window.removeEventListener('mouseup', onUp);
                        this.syncDariEditor(true);
                        this.updateKotakResize();
                    };
                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onUp);
                },
                ubahUkuranGambar(sumbu) {
                    if (!this.gambarAktif) return;
                    const img = this.gambarAktif;
                    img.style.maxWidth = 'none';
                    img.style.maxHeight = 'none';
                    if (sumbu === 'lebar') {
                        const w = Math.max(20, Math.min(680, Number(this.lebarGambarAktif) || 96));
                        img.style.width = w + 'px';
                        if (this.kunciRasio) {
                            const h = Math.max(20, Math.min(680, Math.round(w / Math.max(0.1, this.rasioGambarAktif))));
                            img.style.height = h + 'px';
                            this.tinggiGambarAktif = h;
                        } else {
                            img.style.height = Math.max(20, Math.min(680, Number(this.tinggiGambarAktif) || 64)) + 'px';
                        }
                    } else {
                        const h = Math.max(20, Math.min(680, Number(this.tinggiGambarAktif) || 64));
                        img.style.height = h + 'px';
                        if (this.kunciRasio) {
                            const w = Math.max(20, Math.min(680, Math.round(h * Math.max(0.1, this.rasioGambarAktif))));
                            img.style.width = w + 'px';
                            this.lebarGambarAktif = w;
                        } else {
                            img.style.width = Math.max(20, Math.min(680, Number(this.lebarGambarAktif) || 96)) + 'px';
                        }
                    }
                    this.$nextTick(() => this.updateKotakResize());
                    this.syncDariEditor(false);
                },
                terapkanKoordinatGambar() {
                    if (!this.gambarAktif) return;
                    if (this.gambarAktif.style.position !== 'absolute' && this.gambarAktif.style.position !== 'relative') this.gambarAktif.style.position = 'relative';
                    this.gambarAktif.style.left = (Number(this.posGambarX) || 0) + 'px';
                    this.gambarAktif.style.top = (Number(this.posGambarY) || 0) + 'px';
                    this.$nextTick(() => this.updateKotakResize());
                    this.syncDariEditor(false);
                },
                aturLapisanGambar(layer) {
                    if (!this.gambarAktif) return;
                    this.catatRiwayatSekarang();
                    if (this.gambarAktif.style.position !== 'absolute' && this.gambarAktif.style.position !== 'relative') this.gambarAktif.style.position = 'relative';
                    if (layer === 'belakang') { this.gambarAktif.style.zIndex = '1'; this.gambarAktif.style.opacity = '0.85'; }
                    else { this.gambarAktif.style.zIndex = '10'; this.gambarAktif.style.opacity = '1'; }
                    this.lapisanGambar = layer;
                    this.syncDariEditor(true);
                },
                resetPosisiGambar() {
                    if (!this.gambarAktif) return;
                    this.catatRiwayatSekarang();
                    if ((this.gambarAktif.alt || '').toLowerCase().includes('stempel')) {
                        this.gambarAktif.style.position = 'absolute';
                        this.gambarAktif.style.left = '-24px';
                        this.gambarAktif.style.top = '-20px';
                        this.gambarAktif.style.zIndex = '1';
                        this.gambarAktif.style.opacity = '0.85';
                        this.posGambarX = -24;
                        this.posGambarY = -20;
                        this.lapisanGambar = 'belakang';
                    } else {
                        this.gambarAktif.style.left = '0px';
                        this.gambarAktif.style.top = '0px';
                        this.posGambarX = 0;
                        this.posGambarY = 0;
                    }
                    this.$nextTick(() => this.updateKotakResize());
                    this.syncDariEditor(true);
                },
                hapusGambarAktif() {
                    if (!this.gambarAktif) return;
                    this.catatRiwayatSekarang();
                    this.gambarAktif.remove();
                    this.gambarAktif = null;
                    this.syncDariEditor(true);
                },

                // ---- ALAT TABEL LENGKAP: PINDAH SEL/BARIS/KOLOM MANUAL, DRAG SEL, MERGE/SPLIT, LEBAR KOLOM ----
                cekKonteksKursor() {
                    try {
                        this.fmt.bold = document.queryCommandState('bold');
                        this.fmt.italic = document.queryCommandState('italic');
                        this.fmt.underline = document.queryCommandState('underline');
                        this.fmt.strike = document.queryCommandState('strikeThrough');
                        this.fmt.sub = document.queryCommandState('subscript');
                        this.fmt.sup = document.queryCommandState('superscript');
                        this.fmt.ol = document.queryCommandState('insertOrderedList');
                        this.fmt.ul = document.queryCommandState('insertUnorderedList');
                        this.fmt.left = document.queryCommandState('justifyLeft');
                        this.fmt.center = document.queryCommandState('justifyCenter');
                        this.fmt.right = document.queryCommandState('justifyRight');
                        this.fmt.justify = document.queryCommandState('justifyFull');
                    } catch (_) {}

                    const sel = window.getSelection();
                    const node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
                    const cell = node ? node.closest('td, th') : null;
                    const dalamEd = cell && ((this.$refs.editorBody && this.$refs.editorBody.contains(cell)) || (this.$refs.editorLampiran && this.$refs.editorLampiran.contains(cell)));
                    if (!dalamEd && this.modeGeserSel) this.matikanModeGeserSel();
                    this.dalamTabel = Boolean(dalamEd && this.bolehEditKanvas);
                    this.selAktif = (dalamEd && this.bolehEditKanvas) ? cell : null;
                    if (this.selAktif) {
                        this.lebarSelAktif = Math.max(20, Math.round(this.selAktif.getBoundingClientRect().width || 120));
                    }
                    if (this.menuAktif !== 'paragraf') this.muatPropertiParagraf();
                },
                toggleModeGeserSel() {
                    if (!this.selAktif) return;
                    const table = this.selAktif.closest('table');
                    if (!table) return;
                    this.modeGeserSel = !this.modeGeserSel;
                    table.querySelectorAll('td, th').forEach((c) => {
                        if (this.modeGeserSel) {
                            c.setAttribute('draggable', 'true');
                            c.classList.add('ws-cell-draggable');
                        } else {
                            c.removeAttribute('draggable');
                            c.classList.remove('ws-cell-draggable', 'ws-cell-drop-hover');
                        }
                    });
                    if (this.modeGeserSel) {
                        this.pesanInfo = 'Mode Geser Sel aktif: seret sel tabel mana pun dan lepaskan ke sel tujuan untuk memindahkan/menukar isinya.';
                    }
                },
                matikanModeGeserSel() {
                    this.modeGeserSel = false;
                    [this.$refs.editorBody, this.$refs.editorLampiran].forEach((ed) => {
                        if (!ed) return;
                        ed.querySelectorAll('.ws-cell-draggable, .ws-cell-drop-hover').forEach((c) => {
                            c.removeAttribute('draggable');
                            c.classList.remove('ws-cell-draggable', 'ws-cell-drop-hover');
                        });
                    });
                },
                onSelDragStart(ev) {
                    if (!this.modeGeserSel) return;
                    const cell = ev.target && ev.target.closest ? ev.target.closest('td, th') : null;
                    if (!cell || !cell.classList.contains('ws-cell-draggable')) return;
                    this.selDiseret = cell;
                    if (ev.dataTransfer) {
                        ev.dataTransfer.effectAllowed = 'move';
                        ev.dataTransfer.setData('text/plain', 'ws-cell');
                    }
                },
                onSelDragOver(ev) {
                    if (!this.modeGeserSel || !this.selDiseret) return;
                    const cell = ev.target && ev.target.closest ? ev.target.closest('td, th') : null;
                    if (!cell || cell === this.selDiseret || cell.closest('table') !== this.selDiseret.closest('table')) return;
                    ev.preventDefault();
                    cell.classList.add('ws-cell-drop-hover');
                },
                onSelDragLeave(ev) {
                    if (!this.modeGeserSel) return;
                    const cell = ev.target && ev.target.closest ? ev.target.closest('td, th') : null;
                    if (cell) cell.classList.remove('ws-cell-drop-hover');
                },
                onSelDrop(ev) {
                    if (!this.modeGeserSel || !this.selDiseret) return;
                    const target = ev.target && ev.target.closest ? ev.target.closest('td, th') : null;
                    if (!target || target === this.selDiseret || target.closest('table') !== this.selDiseret.closest('table')) return;
                    ev.preventDefault();
                    ev.stopPropagation();
                    target.classList.remove('ws-cell-drop-hover');
                    this.catatRiwayatSekarang();
                    const tmp = this.selDiseret.innerHTML;
                    this.selDiseret.innerHTML = target.innerHTML;
                    target.innerHTML = tmp;
                    this.selAktif = target;
                    this.selDiseret = null;
                    this.syncDariEditor(true);
                },
                onSelDragEnd() {
                    this.selDiseret = null;
                    [this.$refs.editorBody, this.$refs.editorLampiran].forEach((ed) => {
                        if (!ed) return;
                        ed.querySelectorAll('.ws-cell-drop-hover').forEach((c) => c.classList.remove('ws-cell-drop-hover'));
                    });
                },
                tukarSelArah(arah) {
                    if (!this.selAktif) return;
                    const tr = this.selAktif.closest('tr');
                    const table = this.selAktif.closest('table');
                    if (!tr || !table) return;
                    const rows = Array.from(table.querySelectorAll('tr'));
                    const rIdx = rows.indexOf(tr);
                    const cIdx = Array.from(tr.children).indexOf(this.selAktif);
                    let target = null;
                    if (arah === 'kiri' && cIdx > 0) target = tr.children[cIdx - 1];
                    else if (arah === 'kanan' && cIdx < tr.children.length - 1) target = tr.children[cIdx + 1];
                    else if (arah === 'atas' && rIdx > 0 && rows[rIdx - 1].children[cIdx]) target = rows[rIdx - 1].children[cIdx];
                    else if (arah === 'bawah' && rIdx < rows.length - 1 && rows[rIdx + 1].children[cIdx]) target = rows[rIdx + 1].children[cIdx];
                    if (!target) return;
                    this.catatRiwayatSekarang();
                    const tmp = this.selAktif.innerHTML;
                    this.selAktif.innerHTML = target.innerHTML;
                    target.innerHTML = tmp;
                    this.selAktif = target;
                    this.syncDariEditor(true);
                },
                pindahBarisTabel(delta) {
                    if (!this.selAktif) return;
                    const tr = this.selAktif.closest('tr');
                    if (!tr || !tr.parentElement) return;
                    const sibling = delta < 0 ? tr.previousElementSibling : tr.nextElementSibling;
                    if (!sibling) return;
                    this.catatRiwayatSekarang();
                    if (delta < 0) tr.parentElement.insertBefore(tr, sibling);
                    else tr.parentElement.insertBefore(sibling, tr);
                    this.syncDariEditor(true);
                },
                pindahKolomTabel(delta) {
                    if (!this.selAktif) return;
                    const tr = this.selAktif.closest('tr');
                    const table = this.selAktif.closest('table');
                    if (!tr || !table) return;
                    const idx = Array.from(tr.children).indexOf(this.selAktif);
                    const targetIdx = idx + delta;
                    if (targetIdx < 0 || targetIdx >= tr.children.length) return;
                    this.catatRiwayatSekarang();
                    table.querySelectorAll('tr').forEach((row) => {
                        const a = row.children[idx];
                        const b = row.children[targetIdx];
                        if (!a || !b) return;
                        if (delta < 0) row.insertBefore(a, b);
                        else row.insertBefore(b, a);
                    });
                    this.syncDariEditor(true);
                },
                ubahLebarKolomSel() {
                    if (!this.selAktif) return;
                    const w = Math.max(20, Math.min(640, Number(this.lebarSelAktif) || 100));
                    const tr = this.selAktif.closest('tr');
                    const table = this.selAktif.closest('table');
                    const idx = tr ? Array.from(tr.children).indexOf(this.selAktif) : -1;
                    if (table && idx >= 0) {
                        table.querySelectorAll('tr').forEach((row) => {
                            if (row.children[idx]) row.children[idx].style.width = w + 'px';
                        });
                    } else {
                        this.selAktif.style.width = w + 'px';
                    }
                    this.syncDariEditor(false);
                },
                gabungSelKanan() {
                    if (!this.selAktif || !this.selAktif.nextElementSibling) return;
                    this.catatRiwayatSekarang();
                    const next = this.selAktif.nextElementSibling;
                    const cs1 = parseInt(this.selAktif.getAttribute('colspan') || '1', 10);
                    const cs2 = parseInt(next.getAttribute('colspan') || '1', 10);
                    const isi2 = next.innerHTML.trim();
                    if (isi2) this.selAktif.innerHTML = this.selAktif.innerHTML + ' ' + isi2;
                    this.selAktif.setAttribute('colspan', String(cs1 + cs2));
                    next.remove();
                    this.syncDariEditor(true);
                },
                gabungSelBawah() {
                    if (!this.selAktif) return;
                    const tr = this.selAktif.closest('tr');
                    const nextTr = tr ? tr.nextElementSibling : null;
                    if (!nextTr) return;
                    const idx = Array.from(tr.children).indexOf(this.selAktif);
                    const bawah = nextTr.children[idx];
                    if (!bawah) return;
                    this.catatRiwayatSekarang();
                    const rs1 = parseInt(this.selAktif.getAttribute('rowspan') || '1', 10);
                    const rs2 = parseInt(bawah.getAttribute('rowspan') || '1', 10);
                    const isi2 = bawah.innerHTML.trim();
                    if (isi2) this.selAktif.innerHTML = this.selAktif.innerHTML + '<br>' + isi2;
                    this.selAktif.setAttribute('rowspan', String(rs1 + rs2));
                    bawah.remove();
                    this.syncDariEditor(true);
                },
                pisahSelAktif() {
                    if (!this.selAktif) return;
                    const cs = parseInt(this.selAktif.getAttribute('colspan') || '1', 10);
                    const rs = parseInt(this.selAktif.getAttribute('rowspan') || '1', 10);
                    if (cs <= 1 && rs <= 1) return;
                    this.catatRiwayatSekarang();
                    this.selAktif.removeAttribute('colspan');
                    this.selAktif.removeAttribute('rowspan');
                    for (let i = 1; i < cs; i++) {
                        const td = document.createElement(this.selAktif.tagName.toLowerCase());
                        this.selAktif.parentElement.insertBefore(td, this.selAktif.nextSibling);
                    }
                    this.syncDariEditor(true);
                },
                tambahBarisTabel(posisi) {
                    if (!this.selAktif) return;
                    this.catatRiwayatSekarang();
                    const tr = this.selAktif.closest('tr');
                    const table = this.selAktif.closest('table');
                    if (!tr || !table) return;
                    const newTr = document.createElement('tr');
                    for (let i = 0; i < tr.children.length; i++) {
                        const td = document.createElement('td');
                        td.textContent = i === 0 && table.classList.contains('ws-table') ? (table.querySelectorAll('tbody tr').length + 1) + '.' : '';
                        newTr.appendChild(td);
                    }
                    if (posisi === 'atas') tr.parentNode.insertBefore(newTr, tr);
                    else tr.parentNode.insertBefore(newTr, tr.nextSibling);
                    this.syncDariEditor(true);
                },
                tambahKolomTabel() {
                    if (!this.selAktif) return;
                    this.catatRiwayatSekarang();
                    const table = this.selAktif.closest('table');
                    if (!table) return;
                    table.querySelectorAll('tr').forEach((row) => {
                        const isHead = row.parentElement && row.parentElement.tagName === 'THEAD';
                        const cell = document.createElement(isHead ? 'th' : 'td');
                        cell.textContent = isHead ? 'Kolom Baru' : '';
                        row.appendChild(cell);
                    });
                    this.syncDariEditor(true);
                },
                toggleBorderTabel() {
                    if (!this.selAktif) return;
                    this.catatRiwayatSekarang();
                    const table = this.selAktif.closest('table');
                    if (!table) return;
                    if (table.classList.contains('ws-meta') || table.classList.contains('ws-diktum')) {
                        table.classList.remove('ws-meta', 'ws-diktum');
                        table.classList.add('ws-table');
                    } else {
                        table.classList.remove('ws-table');
                        table.classList.add('ws-meta');
                    }
                    this.syncDariEditor(true);
                },
                warnaiSelTabel(warna) {
                    if (!this.selAktif) return;
                    this.catatRiwayatSekarang();
                    this.selAktif.style.backgroundColor = warna;
                    this.syncDariEditor(true);
                },
                hapusBarisTabel() {
                    if (!this.selAktif) return;
                    this.catatRiwayatSekarang();
                    const tr = this.selAktif.closest('tr');
                    const table = this.selAktif.closest('table');
                    if (!tr || !table) return;
                    if (table.querySelectorAll('tr').length <= 1) table.remove();
                    else tr.remove();
                    this.dalamTabel = false;
                    this.selAktif = null;
                    this.syncDariEditor(true);
                },
                hapusKolomTabel() {
                    if (!this.selAktif) return;
                    this.catatRiwayatSekarang();
                    const tr = this.selAktif.closest('tr');
                    const table = this.selAktif.closest('table');
                    if (!tr || !table) return;
                    const idx = Array.from(tr.children).indexOf(this.selAktif);
                    if (tr.children.length <= 1) table.remove();
                    else table.querySelectorAll('tr').forEach((row) => { if (row.children[idx]) row.children[idx].remove(); });
                    this.dalamTabel = false;
                    this.selAktif = null;
                    this.syncDariEditor(true);
                },
                hapusTabelAktif() {
                    if (!this.selAktif) return;
                    this.catatRiwayatSekarang();
                    const table = this.selAktif.closest('table');
                    if (table) table.remove();
                    this.dalamTabel = false;
                    this.selAktif = null;
                    this.syncDariEditor(true);
                },

                // ---- Find & Replace & Highlight Preview ----
                jalankanReplace() {
                    const cari = this.replaceCari;
                    if (!cari) return;
                    this.catatRiwayatSekarang();
                    const ganti = this.replaceGanti;
                    let total = 0;
                    const prosesEl = (el) => {
                        if (!el) return;
                        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
                        const nodes = [];
                        while (walker.nextNode()) nodes.push(walker.currentNode);
                        nodes.forEach((tn) => {
                            if (tn.nodeValue && tn.nodeValue.includes(cari)) {
                                const bagian = tn.nodeValue.split(cari);
                                total += bagian.length - 1;
                                tn.nodeValue = bagian.join(ganti);
                            }
                        });
                    };
                    prosesEl(this.$refs.editorBody);
                    if (this.punyaLampiran) prosesEl(this.$refs.editorLampiran);
                    this.syncDariEditor(true);
                    this.replacePesan = total > 0 ? (`Berhasil mengganti ${total} kemunculan.`) : 'Teks tidak ditemukan.';
                },
                highlightHtml(html) {
                    const q = this.cariPreview.trim();
                    if (!q || !html) return html;
                    const esc = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    const re = new RegExp(`(${esc})(?![^<]*>)`, 'gi');
                    return html.replace(re, '<mark class="ws-hl">$1</mark>');
                },
                updateCariPreview() {
                    const q = this.cariPreview.trim();
                    if (!q) { this.jumlahCocok = 0; return; }
                    const esc = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    const re = new RegExp(esc, 'gi');
                    const plain = (this.bodyHtml + ' ' + (this.punyaLampiran ? this.lampiranHtml : '')).replace(/<[^>]+>/g, ' ');
                    const m = plain.match(re);
                    this.jumlahCocok = m ? m.length : 0;
                },

                // ---- Reset, Payload, Auto Save AJAX, & Ekspor PDF/CSV ----
                resetKeBawaan() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.hapusSorotanGambar();
                    this.matikanModeGeserSel();
                    this.bodyHtml = this.bawaan.body_html || '';
                    this.lampiranHtml = this.bawaan.lampiran_html || '';
                    this.layout = Object.assign({
                        paper_size: 'legal',
                        orientation: 'portrait',
                        font_size: 11,
                        line_height: 1.5,
                        font_family: 'serif',
                        margin_top: 18,
                        margin_right: 20,
                        margin_bottom: 18,
                        margin_left: 20,
                        gutter: 0,
                        gutter_pos: 'left',
                        margin_unit: 'mm',
                        kop_tipe: this.layout.kop_tipe || 'bpl',
                    }, this.bawaan.layout || {});
                    this.punyaLampiran = Boolean(this.lampiranHtml.trim() !== '');
                    if (this.$refs.editorBody) this.$refs.editorBody.innerHTML = this.bodyHtml;
                    this.$nextTick(() => {
                        if (this.$refs.editorLampiran) this.$refs.editorLampiran.innerHTML = this.lampiranHtml;
                        this.perbaruiStatusStempel();
                        this.perbaruiOutlineDanStatistik();
                        this.catatRiwayatSekarang();
                    });
                    this.tandaiBerubah();
                },
                bangunPayloadKonten() {
                    return Object.assign({}, this.konten, this.dataForm, {
                        body_html: this.bodyHtml,
                        lampiran_html: this.punyaLampiran ? this.lampiranHtml : '',
                        footer_di_kanvas: true,
                        layout: this.layout,
                        referensi: this.referensi,
                        revisi: this.revisi,
                    });
                },
                async simpanAjax() {
                    this.statusSimpan = 'menyimpan';
                    try {
                        const fd = new FormData();
                        fd.append('_token', this.csrf);
                        fd.append('sumber_tipe', this.sumberTipe);
                        fd.append('sumber_id', String(this.sumberId));
                        fd.append('judul_workspace', this.judulWorkspace);
                        fd.append('konten_json', JSON.stringify(this.bangunPayloadKonten()));

                        const res = await fetch(this.urlSimpan, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: fd,
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.statusSimpan = 'tersimpan';
                            this.waktuSimpan = data.saved_at || '';
                        } else {
                            this.statusSimpan = 'belum';
                        }
                    } catch (_) {
                        this.statusSimpan = 'belum';
                    }
                },
                simpanManual() {
                    clearTimeout(this.timerAutoSave);
                    this.simpanAjax();
                },
                ekspor(refName) {
                    const form = this.$refs[refName];
                    if (!form) return;
                    form.querySelector('input[name=konten_json]').value = JSON.stringify(this.bangunPayloadKonten());
                    form.submit();
                },
            };
        };
    </script>
</body>
</html>
