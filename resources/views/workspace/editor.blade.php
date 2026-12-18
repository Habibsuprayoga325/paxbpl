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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #EAEEEC; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #141A17; }

        .ws-shell { display: flex; flex-direction: column; height: 100vh; overflow: hidden; }

        /* Top Dark Green Studio Header (Institusional HMI + ala SIMBA) */
        .ws-header {
            background: #0B3B21; color: #FFFFFF; padding: 6px 14px 10px;
            border-bottom: 1px solid #082B18; flex-shrink: 0;
        }
        .ws-menubar {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            margin-bottom: 8px; flex-wrap: wrap;
        }
        .ws-menu-btn {
            background: transparent; border: 0; color: rgba(255,255,255,0.92);
            font-size: 12px; font-weight: 600; padding: 5px 9px; border-radius: 6px;
            cursor: pointer; display: inline-flex; align-items: center; gap: 5px;
            text-decoration: none;
        }
        .ws-menu-btn:hover:not(:disabled) { background: rgba(255,255,255,0.14); color: #FFFFFF; }
        .ws-menu-btn:disabled { opacity: 0.4; cursor: not-allowed; }

        /* Ribbon Toolbar Putih Membulat ala Microsoft Word */
        .ws-ribbon {
            background: #FFFFFF; color: #141A17; border-radius: 10px;
            padding: 5px 10px; display: flex; align-items: center; gap: 4px;
            flex-wrap: wrap; border: 1px solid #D8E0DC;
        }
        .ws-tbtn {
            height: 28px; min-width: 28px; padding: 0 7px; border-radius: 6px;
            border: 1px solid transparent; background: transparent; color: #24302A;
            font-size: 12px; font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        }
        .ws-tbtn:hover { background: #F0F4F2; border-color: #D8E0DC; }
        .ws-tbtn.aktif { background: #E4F2E9; border-color: #9CCBA9; color: #0B3B21; }
        .ws-select {
            height: 28px; border-radius: 6px; border: 1px solid #D5DDD8;
            background: #F7F9F8; color: #1E2923; font-size: 11.5px; font-weight: 600;
            padding: 0 6px; cursor: pointer; outline: none;
        }
        .ws-select:focus { border-color: #0F6A36; background: #FFFFFF; }
        .ws-sep { width: 1px; height: 20px; background: #DCE3DF; margin: 0 3px; flex-shrink: 0; }

        /* Sub-Toolbar Kontekstual (Tabel / Gambar) */
        .ws-ctx-bar {
            margin-top: 6px; background: #EBF4EE; border: 1px solid #B7D8C2; border-radius: 8px;
            padding: 4px 10px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
            font-size: 11px; color: #0B3B21;
        }
        .ws-ctx-bar button {
            padding: 3px 8px; border-radius: 5px; border: 1px solid #B7D8C2; background: #FFFFFF;
            color: #0B3B21; font-size: 11px; font-weight: 600; cursor: pointer;
        }
        .ws-ctx-bar button:hover { background: #0F6A36; color: #FFFFFF; border-color: #0F6A36; }
        .ws-ctx-bar button.aktif-ctx { background: #0F6A36; color: #FFFFFF; border-color: #0F6A36; }
        .ws-ctx-bar button.bahaya { color: #B42318; border-color: #F2B8B5; }
        .ws-ctx-bar button.bahaya:hover { background: #B42318; color: #FFFFFF; border-color: #B42318; }
        .ws-ctx-input {
            width: 54px; padding: 2px 5px; border-radius: 4px; border: 1px solid #B7D8C2;
            background: #FFFFFF; color: #141A17; font-family: 'IBM Plex Mono', monospace; font-size: 11px;
        }

        /* Color Swatches */
        .ws-swatch {
            width: 20px; height: 20px; border-radius: 4px; border: 1px solid #C5CFC9;
            cursor: pointer; display: inline-block;
        }
        .ws-swatch:hover { transform: scale(1.1); border-color: #0B3B21; }

        /* 3-Pane Body */
        .ws-body { display: flex; flex: 1; min-height: 0; overflow: hidden; }

        /* Left Collapsible Outline */
        .ws-outline {
            width: 224px; background: #FFFFFF; border-right: 1px solid #D8E0DC;
            display: flex; flex-direction: column; flex-shrink: 0; transition: width 0.15s ease;
        }
        .ws-outline.collapsed { width: 42px; }
        .ws-outline-scroll { flex: 1; overflow-y: auto; padding: 12px 10px; }
        .ws-outline-footer {
            border-top: 1px solid #E2E7E4; padding: 8px 10px;
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
            font-size: 11.5px; font-weight: 600;
        }
        .ws-tree-item {
            width: 100%; text-align: left; padding: 6px 10px; border-radius: 6px;
            border: 0; background: transparent; font-size: 11.5px; font-weight: 600;
            color: #36453E; cursor: pointer; display: flex; align-items: center; justify-content: space-between;
        }
        .ws-tree-item:hover { background: #F4F7F5; color: #0B3B21; }
        .ws-tree-item.aktif { background: #EBF4EE; color: #0B3B21; font-weight: 700; }
        .ws-tree-sub {
            margin-left: 12px; padding-left: 10px; border-left: 1px solid #DCE3DF;
            display: flex; flex-direction: column; gap: 2px; margin-top: 2px; margin-bottom: 6px;
        }

        /* Center Pane: Kanvas Menulis Langsung ala Microsoft Word */
        .ws-word-pane {
            flex: 1 1 50%; background: #F5F7F6; border-right: 1px solid #D8E0DC;
            overflow-y: auto; padding: 20px 24px 60px; min-width: 0;
        }
        .ws-word-sheet {
            max-width: 720px; margin: 0 auto; background: #FFFFFF;
            border: 1px solid #D5DDD8; border-radius: 6px;
            padding: 28px 38px 42px; position: relative;
        }
        .ws-word-sheet.drag-file-over {
            border: 2px dashed #0F6A36; background: #F6FBF8;
        }
        .ws-drop-overlay {
            position: absolute; inset: 10px; background: rgba(235, 244, 238, 0.92);
            border: 2px dashed #0F6A36; border-radius: 8px; z-index: 30;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #0B3B21; font-family: 'Plus Jakarta Sans', sans-serif; pointer-events: none;
        }
        .ws-locked-band {
            background: #F8FAF8; border: 1px dashed #B9C8BF; border-radius: 6px;
            padding: 10px 14px; user-select: none;
        }
        .ws-editable {
            outline: none; min-height: 360px; padding: 14px 4px;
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
        .ws-editable img {
            max-width: 100%; height: auto; user-select: none;
            -webkit-user-drag: none;
        }
        .ws-editable.ws-can-drag-img img { cursor: move; }
        .ws-editable.ws-can-drag-img img:hover {
            outline: 1px dashed #0F6A36; outline-offset: 2px;
        }
        .ws-editable img.ws-img-selected {
            outline: 2px solid #0F6A36 !important; outline-offset: 2px;
        }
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
        .ws-editable hr { border: 0; border-top: 1px solid #9AA8A0; margin: 12px 0; }
        .ws-editable hr.ws-page-break {
            border: 0; border-top: 2px dashed #0F6A36; margin: 18px 0;
        }

        /* Right Pane: Live A4 Preview + Search Bar + Zoom */
        .ws-preview-pane {
            flex: 1 1 50%; background: #E3E8E5; display: flex; flex-direction: column;
            min-width: 0; overflow: hidden;
        }
        .ws-preview-bar {
            background: #FFFFFF; border-bottom: 1px solid #D8E0DC;
            padding: 6px 14px; display: flex; align-items: center; justify-content: space-between;
            gap: 10px; flex-shrink: 0;
        }
        .ws-preview-scroll {
            flex: 1; overflow: auto; padding: 18px;
            display: flex; flex-direction: column; align-items: center;
        }
        .a4-scale-wrap { transform-origin: top center; }
        .a4-page {
            width: 720px; min-height: 1018px; background: #FFFFFF;
            border: 1px solid #CBD4CF;
            color: #141A17; position: relative; margin-bottom: 20px;
        }
        .a4-kop {
            border-bottom: 3px double #0B3B21; padding-bottom: 10px; margin-bottom: 14px;
            display: flex; align-items: center; gap: 14px;
        }
        .a4-kop-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 800; color: #0B3B21; text-align: center; }
        .a4-kop-sub { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11px; font-weight: 700; text-align: center; }
        .a4-kop-addr { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 9.5px; color: #526058; text-align: center; margin-top: 2px; }

        .a4-rich p { margin: 4px 0 8px; }
        .a4-rich h1 { font-size: 1.38em; font-weight: 700; margin: 10px 0 6px; }
        .a4-rich h2 { font-size: 1.18em; font-weight: 700; margin: 10px 0 5px; }
        .a4-rich h3 {
            font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1em; font-weight: 700;
            color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 12px 0 6px;
        }
        .a4-rich blockquote, .a4-rich .ws-callout {
            border-left: 3px solid #0F6A36; background: #F4F9F5;
            padding: 8px 12px; margin: 8px 0;
        }
        .a4-rich ul, .a4-rich ol { margin: 4px 0 8px 22px; padding: 0; }
        .a4-rich li { margin-bottom: 3px; }
        .a4-rich img { max-width: 100%; height: auto; }
        .a4-rich table { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
        .a4-rich table.ws-diktum td, .a4-rich table.ws-meta td {
            border: none; padding: 3px 3px; vertical-align: top;
        }
        .a4-rich table.ws-table th, .a4-rich table.ws-table td,
        .a4-rich table:not(.ws-diktum):not(.ws-meta) th,
        .a4-rich table:not(.ws-diktum):not(.ws-meta) td {
            border: 1px solid #9AA8A0; padding: 5px 8px; text-align: left; vertical-align: top;
        }
        .a4-rich table.ws-table th,
        .a4-rich table:not(.ws-diktum):not(.ws-meta) th {
            background: #EBF4EE; color: #0B3B21; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700;
        }
        .a4-rich hr { border: 0; border-top: 1px solid #9AA8A0; margin: 12px 0; }
        .a4-rich hr.ws-page-break { border: 0; border-top: 1px dashed #9AA8A0; margin: 16px 0; }
        .a4-rich mark.ws-hl { background: #FDE68A; color: #141A17; padding: 0 2px; border-radius: 2px; }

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
            .a4-page { width: 100%; min-height: auto; padding: 24px !important; }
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
         x-data="workspaceWordStudio({
            jenis: @js($jenis),
            bolehEditKanvas: @js($bolehEditKanvas),
            sumberTipe: @js($sumberTipe),
            sumberId: @js($sumberId),
            judul: @js($judulDok),
            konten: @js($konten),
            bawaan: @js($bawaanReset),
            footerPresetHtml: @js($footerPresetHtml),
            urlSimpan: @js(route('workspace.editor.simpan', $jenis)),
            urlUnggahGambar: @js($bolehEditKanvas ? route('workspace.unggah-gambar') : ''),
            csrf: @js(csrf_token()),
         })"
         x-init="initStudio()"
         @keydown.ctrl.s.prevent="simpanManual()"
         @keydown.meta.s.prevent="simpanManual()"
         @keydown="onShortcutKeyboard($event)"
         @click.away="tutupMenu()">

        {{-- ================= HEADER + RIBBON ALA MICROSOFT WORD ================= --}}
        <header class="ws-header">
            {{-- BARIS 1: MENU UTAMA --}}
            <div class="ws-menubar">
                <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                    <a href="{{ $urlKembali }}" class="ws-menu-btn" style="background: rgba(255,255,255,0.12);">
                        &larr; {{ $bolehEditKanvas ? 'Workspace' : 'Kembali' }}
                    </a>

                    <button type="button" class="ws-menu-btn" :disabled="!bisaUndo" title="Undo (Ctrl+Z)" @mousedown.prevent @click="undoAksi()">&#8630; Undo</button>
                    <button type="button" class="ws-menu-btn" :disabled="!bisaRedo" title="Redo (Ctrl+Y)" @mousedown.prevent @click="redoAksi()">&#8631; Redo</button>

                    {{-- Menu File --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('file')">File &#9662;</button>
                        <div x-show="menuAktif === 'file'" x-cloak class="absolute left-0 mt-1 w-56 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg py-1 z-50 text-xs">
                            <button type="button" @click="simpanManual(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold flex justify-between cursor-pointer">
                                <span>Simpan Dokumen</span><span class="font-mono text-ink-500">Ctrl+S</span>
                            </button>
                            <button type="button" @click="ekspor('formPdf'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold text-hmi-800 cursor-pointer">
                                Save As &rarr; Unduh PDF (A4)
                            </button>
                            <button type="button" @click="ekspor('formCsv'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">
                                Save As &rarr; Unduh CSV (Tabel)
                            </button>
                            @if($bolehEditKanvas)
                                <div class="border-t border-line-200 my-1"></div>
                                <button type="button" @click="konfirmasiReset = true; tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-danger-50 text-danger-700 font-semibold cursor-pointer">
                                    Reset ke Format Bawaan
                                </button>
                            @endif
                        </div>
                    </div>

                    @if($bolehEditKanvas)
                        {{-- Menu Layout & Margin Kertas A4 (Khusus Super Admin) --}}
                        <div class="relative">
                            <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('layout')">Layout &#9662;</button>
                            <div x-show="menuAktif === 'layout'" x-cloak @click.stop class="absolute left-0 mt-1 w-72 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg p-3.5 z-50 text-xs space-y-3">
                                <div>
                                    <label class="block font-semibold text-ink-800 mb-1">Font Utama Dokumen</label>
                                    <select x-model="layout.font_family" @change="tandaiBerubah()" class="w-full rounded border border-line-300 px-2.5 py-1.5 text-xs">
                                        <option value="serif">Georgia (Serif Resmi)</option>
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
                                        <select x-model.number="layout.font_size" @change="tandaiBerubah()" class="w-full rounded border border-line-300 px-2 py-1.5 text-xs font-mono">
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
                                        <select x-model.number="layout.line_height" @change="tandaiBerubah()" class="w-full rounded border border-line-300 px-2 py-1.5 text-xs font-mono">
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
                                        <span class="font-semibold text-ink-800">Margin Kertas A4 (mm)</span>
                                        <div class="flex gap-1">
                                            <button type="button" @click="setPresetMargin(12,14,12,14)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">Sempit</button>
                                            <button type="button" @click="setPresetMargin(18,20,18,20)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">Standar</button>
                                            <button type="button" @click="setPresetMargin(25,25,25,25)" class="px-1.5 py-0.5 rounded bg-canvas border border-line-200 text-[10px] hover:bg-hmi-50 cursor-pointer">Lebar</button>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="text-[11px] text-ink-600">Atas
                                            <input type="number" min="8" max="40" x-model.number="layout.margin_top" @input="tandaiBerubah()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 text-xs font-mono">
                                        </label>
                                        <label class="text-[11px] text-ink-600">Bawah
                                            <input type="number" min="8" max="40" x-model.number="layout.margin_bottom" @input="tandaiBerubah()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 text-xs font-mono">
                                        </label>
                                        <label class="text-[11px] text-ink-600">Kiri
                                            <input type="number" min="8" max="40" x-model.number="layout.margin_left" @input="tandaiBerubah()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 text-xs font-mono">
                                        </label>
                                        <label class="text-[11px] text-ink-600">Kanan
                                            <input type="number" min="8" max="40" x-model.number="layout.margin_right" @input="tandaiBerubah()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 text-xs font-mono">
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Menu Sisipkan (Khusus Super Admin) --}}
                        <div class="relative">
                            <button type="button" class="ws-menu-btn" @click.stop="simpanSeleksi(); toggleMenu('sisipkan')">Sisipkan &#9662;</button>
                            <div x-show="menuAktif === 'sisipkan'" x-cloak class="absolute left-0 mt-1 w-60 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg py-1 z-50 text-xs">
                                <button type="button" @click="modalTabel = true; tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">+ Tabel Kustom (Baris &times; Kolom)</button>
                                <button type="button" @click="tutupMenu(); $refs.inputUnggahGambar.click()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">+ Unggah Gambar (PNG / JPG / WEBP)</button>
                                <div class="border-t border-line-200 my-1"></div>
                                <button type="button" @click="sisipkanBlokTtd('preset'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold text-hmi-800 cursor-pointer">+ Blok Footer &amp; TTD Resmi (Preset)</button>
                                <button type="button" @click="sisipkanBlokTtd('1kolom'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Blok TTD 1 Kolom (Tunggal)</button>
                                <button type="button" @click="sisipkanBlokTtd('3kolom'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Blok TTD 3 Kolom (Mengetahui)</button>
                                <div class="border-t border-line-200 my-1"></div>
                                <button type="button" @click="sisipkanCallout(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Kotak Sorotan (Callout)</button>
                                <button type="button" @click="sisipkanGaris(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Garis Pemisah (HR)</button>
                                <button type="button" @click="sisipkanPageBreak(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas cursor-pointer">+ Pemisah Halaman (Page Break)</button>
                            </div>
                        </div>
                    @endif

                    {{-- Replace Text --}}
                    <button type="button" class="ws-menu-btn" @click="modalReplace = true; tutupMenu()">Replace Text</button>

                    {{-- Data Dokumen --}}
                    @if(count($daftarSumber) > 0)
                        <div class="relative">
                            <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('data')">Data Dokumen &#9662;</button>
                            <div x-show="menuAktif === 'data'" x-cloak class="absolute left-0 mt-1 w-72 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg py-1 z-50 text-xs" style="max-height: 300px; overflow-y: auto;">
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

                    <span class="hidden lg:inline-block px-2 py-0.5 rounded text-[11px] font-semibold" style="background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.88);">
                        {{ $labelJenis }} &middot; {{ \Illuminate\Support\Str::limit($judulDok, 38) }}
                    </span>
                </div>

                {{-- KANAN: AUTO SAVE + TOMBOL EKSPOR --}}
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            @click="autoSave = !autoSave; if (!autoSave) clearTimeout(timerAutoSave)"
                            class="flex items-center gap-2 px-2.5 py-1 rounded-md text-xs font-semibold cursor-pointer"
                            style="background: rgba(255,255,255,0.14); color: #FFFFFF; border: 0;">
                        <span>Auto Save</span>
                        <span class="ws-switch" :style="autoSave ? 'background:#19924B' : 'background:rgba(255,255,255,0.35)'">
                            <span class="ws-switch-knob" :style="autoSave ? 'left:18px' : 'left:2px'"></span>
                        </span>
                    </button>

                    <button type="button" @click="simpanManual()"
                            class="px-3 py-1.5 rounded-md text-xs font-bold cursor-pointer"
                            style="background: #FFFFFF; color: #0B3B21;">
                        Simpan
                    </button>
                    <button type="button" @click="ekspor('formPdf')"
                            class="px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-600 text-white text-xs font-semibold cursor-pointer"
                            style="border: 1px solid rgba(255,255,255,0.28);">
                        Unduh PDF
                    </button>
                    <button type="button" @click="ekspor('formCsv')"
                            class="px-2.5 py-1.5 rounded-md text-xs font-semibold cursor-pointer"
                            style="background: rgba(255,255,255,0.14); color: #FFFFFF; border: 1px solid rgba(255,255,255,0.25);">
                        CSV
                    </button>
                </div>
            </div>

            {{-- BARIS 2: TOOLBAR FORMAT --}}
            @if($bolehEditKanvas)
                {{-- RIBBON LENGKAP MICROSOFT WORD (KHUSUS SUPER ADMIN) --}}
                <div class="ws-ribbon">
                    <select @focus="simpanSeleksi()" @change="terapkanBlok($event.target.value); $event.target.value='p'" class="ws-select" title="Gaya Paragraf">
                        <option value="p">Paragraf</option>
                        <option value="h1">Judul Besar (H1)</option>
                        <option value="h2">Sub Judul (H2)</option>
                        <option value="h3">Bagian (H3)</option>
                        <option value="blockquote">Kutipan</option>
                    </select>

                    <select @focus="simpanSeleksi()" @change="terapkanFontTeks($event.target.value); $event.target.value=''" class="ws-select" style="max-width: 124px;" title="Jenis Huruf Teks Terpilih">
                        <option value="">Jenis Font</option>
                        <option value="Georgia, serif">Georgia</option>
                        <option value="'Times New Roman', serif">Times New Roman</option>
                        <option value="Tahoma, Geneva, sans-serif">Tahoma</option>
                        <option value="'Plus Jakarta Sans', sans-serif">Plus Jakarta Sans</option>
                        <option value="Arial, sans-serif">Arial</option>
                        <option value="Calibri, sans-serif">Calibri</option>
                        <option value="'Courier New', monospace">Courier New</option>
                    </select>

                    <select @focus="simpanSeleksi()" @change="terapkanUkuranTeks($event.target.value); $event.target.value=''" class="ws-select font-mono" title="Ukuran Huruf Teks Terpilih">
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

                    {{-- Ubah Kapitalisasi (Change Case) --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" title="Ubah Huruf Besar/Kecil (Change Case)" @mousedown.prevent @click.stop="simpanSeleksi(); toggleMenu('case')">Aa &#9662;</button>
                        <div x-show="menuAktif === 'case'" x-cloak @mousedown.prevent class="absolute left-0 mt-1 w-48 bg-white rounded-lg border border-line-200 shadow-lg py-1 z-50 text-xs">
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
                        <div x-show="menuAktif === 'warnaTeks'" x-cloak @click.stop class="absolute left-0 mt-1 w-44 bg-white rounded-lg border border-line-200 shadow-lg p-2.5 z-50 text-xs">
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

                    {{-- Highlight / Sorotan --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" title="Sorotan / Highlight Teks" @mousedown.prevent @click.stop="simpanSeleksi(); toggleMenu('highlight')">
                            <span style="background: #FEF08A; padding: 0 3px; border-radius: 2px;">ab</span> &#9662;
                        </button>
                        <div x-show="menuAktif === 'highlight'" x-cloak @click.stop class="absolute left-0 mt-1 w-44 bg-white rounded-lg border border-line-200 shadow-lg p-2.5 z-50 text-xs">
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

                    {{-- Daftar & Format Penomoran --}}
                    <div class="relative">
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.ol }" title="Penomoran (1., a., A., i.)" @mousedown.prevent @click.stop="toggleMenu('penomoran')">1. &#9662;</button>
                        <div x-show="menuAktif === 'penomoran'" x-cloak @mousedown.prevent class="absolute left-0 mt-1 w-44 bg-white rounded-lg border border-line-200 shadow-lg py-1 z-50 text-xs">
                            <button type="button" @click="terapkanPenomoran('decimal'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">1. Angka (1, 2, 3)</button>
                            <button type="button" @click="terapkanPenomoran('lower-alpha'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">a. Huruf kecil (a, b, c)</button>
                            <button type="button" @click="terapkanPenomoran('upper-alpha'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">A. Huruf besar (A, B, C)</button>
                            <button type="button" @click="terapkanPenomoran('lower-roman'); tutupMenu()" class="w-full text-left px-3 py-1.5 hover:bg-canvas cursor-pointer">i. Romawi (i, ii, iii)</button>
                        </div>
                    </div>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.ul }" title="Daftar Poin" @mousedown.prevent @click="exec('insertUnorderedList')">&#8226; Daftar</button>
                    <button type="button" class="ws-tbtn" title="Kurangi Indent" @mousedown.prevent @click="exec('outdent')">&larr;|</button>
                    <button type="button" class="ws-tbtn" title="Tambah Indent" @mousedown.prevent @click="exec('indent')">|&rarr;</button>

                    <span class="ws-sep"></span>

                    {{-- Perataan Teks --}}
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.left }" title="Rata Kiri" @mousedown.prevent @click="exec('justifyLeft')">Kiri</button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.center }" title="Rata Tengah" @mousedown.prevent @click="exec('justifyCenter')">Tengah</button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.right }" title="Rata Kanan" @mousedown.prevent @click="exec('justifyRight')">Kanan</button>
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.justify }" title="Rata Kanan-Kiri (Justify)" @mousedown.prevent @click="exec('justifyFull')">Justify</button>

                    <span class="ws-sep"></span>

                    {{-- Sisipkan Cepat & Pembersih Format --}}
                    <button type="button" class="ws-tbtn" title="Sisipkan Tabel Kustom" @mousedown.prevent @click="simpanSeleksi(); modalTabel = true">+ Tabel</button>
                    <button type="button" class="ws-tbtn" title="Unggah & Sisipkan Gambar (atau seret gambar langsung ke kertas)" @mousedown.prevent @click="simpanSeleksi(); $refs.inputUnggahGambar.click()">+ Gambar</button>
                    <button type="button" class="ws-tbtn" title="Sisipkan Blok TTD Resmi (Stempel di belakang TTD Sekretaris)" @mousedown.prevent @click="sisipkanBlokTtd('preset')">+ Blok TTD</button>
                    <button type="button" class="ws-tbtn" title="Sisipkan Pemisah Halaman (Page Break)" @mousedown.prevent @click="sisipkanPageBreak()">Page Break</button>
                    <button type="button" class="ws-tbtn" title="Reset ke Paragraf Standar" @mousedown.prevent @click="resetParagraf()">&para; Reset</button>
                    <button type="button" class="ws-tbtn" title="Bersihkan Format Teks (Tx)" @mousedown.prevent @click="bersihkanFormat()">T<sub>x</sub></button>
                </div>

                {{-- SUB-TOOLBAR KONTEKSTUAL TABEL (KHUSUS SUPER ADMIN) --}}
                <div x-show="dalamTabel" x-cloak class="ws-ctx-bar" @mousedown.prevent>
                    <span class="font-bold uppercase tracking-wider">Alat Tabel:</span>
                    <button type="button" @click="tambahBarisTabel('bawah')">+ Baris Bawah</button>
                    <button type="button" @click="tambahBarisTabel('atas')">+ Baris Atas</button>
                    <button type="button" @click="tambahKolomTabel()">+ Kolom</button>
                    <button type="button" @click="toggleBorderTabel()">Border ON/OFF</button>
                    <span class="mx-1 text-ink-500">Warna Sel:</span>
                    <button type="button" @click="warnaiSelTabel('')">Putih</button>
                    <button type="button" @click="warnaiSelTabel('#EBF4EE')">Hijau</button>
                    <button type="button" @click="warnaiSelTabel('#F3F5F4')">Abu</button>
                    <button type="button" @click="warnaiSelTabel('#FEF9C3')">Kuning</button>
                    <button type="button" @click="hapusBarisTabel()" class="bahaya">- Baris</button>
                    <button type="button" @click="hapusKolomTabel()" class="bahaya">- Kolom</button>
                    <button type="button" @click="hapusTabelAktif()" class="bahaya">Hapus Tabel</button>
                </div>

                {{-- SUB-TOOLBAR KONTEKSTUAL GAMBAR (DRAG BEBAS X/Y + UBAH UKURAN BEBAS L×T + LAYER) --}}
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
                    <button type="button" :class="{ 'aktif-ctx': kunciRasio }" @mousedown.prevent @click="kunciRasio = !kunciRasio" title="Kunci perbandingan lebar &amp; tinggi saat ubah ukuran">
                        <span x-text="kunciRasio ? 'Rasio: Terkunci' : 'Rasio: Bebas'"></span>
                    </button>
                    <label class="flex items-center gap-1 font-semibold" title="Geser horizontal (px)">
                        <span>X:</span>
                        <input type="number" x-model.number="posGambarX" @input="terapkanKoordinatGambar()" @change="catatRiwayatSekarang()" class="ws-ctx-input">
                    </label>
                    <label class="flex items-center gap-1 font-semibold" title="Geser vertikal (px)">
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
                {{-- BAR RINGKAS MODE ISI & TINJAU (ADMIN PA / ADMIN BPL — FORMAT KANVAS DIKUNCI OLEH SUPER ADMIN) --}}
                <div class="ws-ribbon justify-between">
                    <div class="flex items-center gap-1">
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.bold }" title="Tebal (Ctrl+B)" @mousedown.prevent @click="exec('bold')"><strong>B</strong></button>
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.italic }" title="Miring (Ctrl+I)" @mousedown.prevent @click="exec('italic')"><em>I</em></button>
                        <button type="button" class="ws-tbtn" :class="{ aktif: fmt.underline }" title="Garis Bawah (Ctrl+U)" @mousedown.prevent @click="exec('underline')"><span style="text-decoration: underline;">U</span></button>
                        <span class="ws-sep"></span>
                        <span class="text-xs text-ink-600 px-1.5">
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

        {{-- ================= 3-PANE STUDIO BODY ================= --}}
        <div class="ws-body">
            {{-- PANE 1 (KIRI): OUTLINE STRUKTUR DOKUMEN & STATUS TERSIMPAN --}}
            <aside class="ws-outline" :class="{ collapsed: sidebarLipat }">
                <div class="ws-outline-scroll" x-show="! sidebarLipat">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-ink-500 px-2 mb-2">Struktur Dokumen</div>

                    <button type="button" class="ws-tree-item" @click="scrollKe('word-header')">
                        <span>HEADER &amp; KOP</span>
                        <span class="text-[10px] text-gold-700">Kunci</span>
                    </button>

                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'utama' }" @click="fokusEditor('utama')">
                        <span>HALAMAN UTAMA</span>
                    </button>
                    <div class="ws-tree-sub">
                        <button type="button" class="ws-tree-item" style="font-weight: 500;" @click="fokusEditor('utama')">Isi Dokumen</button>
                        <button type="button" class="ws-tree-item" style="font-weight: 500;" @click="scrollBawahEditor()">Footer, Stempel &amp; TTD</button>
                    </div>

                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'lampiran' }" @click="bukaLampiran()">
                        <span>LAMPIRAN</span>
                        <span class="text-[10px] text-hmi-700" x-text="punyaLampiran ? 'Aktif' : '+ Buat'"></span>
                    </button>

                    @if($bolehEditKanvas)
                        <div class="mt-4 pt-3 border-t border-line-200 space-y-2">
                            <div class="px-2 text-[10.5px] text-ink-500 leading-relaxed">
                                Hanya <strong>Header</strong> yang dikunci. Isi, <strong>Footer</strong>, gambar, <strong>Stempel &amp; TTD</strong> bebas digeser langsung dengan mouse.
                            </div>
                            <button type="button" @click="pilihStempelKanvas()" x-show="adaStempelDiKanvas" x-cloak
                                    class="block w-full text-center px-2.5 py-1.5 rounded-md border border-hmi-200 bg-hmi-50 hover:bg-hmi-100 text-[11px] font-semibold text-hmi-900 cursor-pointer">
                                Pilih &amp; Geser Stempel
                            </button>
                            <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
                               class="block w-full text-center px-2.5 py-2 rounded-md border border-line-300 bg-canvas hover:bg-hmi-50 text-[11px] font-semibold text-hmi-900">
                                Atur Header &amp; Preset Footer
                            </a>
                        </div>
                    @else
                        <div class="mt-4 pt-3 border-t border-line-200 px-2 text-[11px] text-ink-500 leading-relaxed">
                            Format tata letak kanvas dikelola oleh <strong>Super Admin</strong> agar laporan seluruh bidang tetap seragam.
                        </div>
                    @endif
                </div>

                <div class="ws-outline-footer">
                    <span x-show="! sidebarLipat" class="truncate"
                          :class="statusSimpan === 'tersimpan' ? 'text-hmi-700' : (statusSimpan === 'menyimpan' ? 'text-gold-700' : 'text-ink-600')"
                          x-text="labelStatusSimpan"></span>
                    <button type="button" @click="sidebarLipat = !sidebarLipat"
                            class="px-1.5 py-0.5 rounded hover:bg-canvas text-ink-600 cursor-pointer"
                            :title="sidebarLipat ? 'Buka Outline' : 'Lipat Outline'"
                            x-text="sidebarLipat ? '&rsaquo;' : '&lsaquo;'"></button>
                </div>
            </aside>

            {{-- PANE 2 (TENGAH): KANVAS MENULIS LANGSUNG ALA MICROSOFT WORD + DRAG GAMBAR BEBAS --}}
            <main class="ws-word-pane">
                @if(session('sukses'))
                    <div class="max-w-2xl mx-auto mb-3 rounded-md bg-hmi-50 border border-hmi-200 text-hmi-900 px-4 py-2 text-xs font-semibold">
                        {{ session('sukses') }}
                    </div>
                @endif
                <div x-show="pesanInfo" x-cloak class="max-w-2xl mx-auto mb-3 rounded-md bg-hmi-50 border border-hmi-200 text-hmi-900 px-4 py-2 text-xs font-semibold flex items-center justify-between gap-2">
                    <span x-text="pesanInfo"></span>
                    <button type="button" @click="pesanInfo = ''" class="text-hmi-800 font-bold cursor-pointer">&times;</button>
                </div>

                <div class="ws-word-sheet"
                     x-ref="wordSheet"
                     :class="{ 'drag-file-over': sedangSeretFile }"
                     :style="gayaFontDokumen"
                     @dragover.prevent="onSheetDragOver($event)"
                     @dragleave.prevent="onSheetDragLeave($event)"
                     @drop.prevent="onSheetDrop($event)">

                    {{-- KOTAK HANDLE TARIK UBAH UKURAN GAMBAR ALA MICROSOFT WORD (KHUSUS SUPER ADMIN) --}}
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

                    {{-- OVERLAY DROP FILE GAMBAR (KHUSUS SUPER ADMIN) --}}
                    @if($bolehEditKanvas)
                        <div x-show="sedangSeretFile" x-cloak class="ws-drop-overlay">
                            <div class="text-sm font-bold">Lepaskan Gambar di Sini (PNG / JPG / WEBP)</div>
                            <div class="text-xs mt-1 text-ink-600">Gambar akan diunggah aman dan disisipkan langsung ke kanvas dokumen.</div>
                        </div>
                    @endif

                    {{-- HEADER TERKUNCI (HANYA HEADER YANG DIKUNCI) --}}
                    <div id="word-header" class="ws-locked-band mb-4" contenteditable="false">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gold-700" style="font-family: 'Plus Jakarta Sans', sans-serif;">Header &amp; Kop Surat (Terkunci)</span>
                            <span class="px-2 py-0.5 rounded bg-gold-50 border border-gold-200 text-gold-700 text-[10px] font-bold" style="font-family: 'Plus Jakarta Sans', sans-serif;">Terkunci</span>
                        </div>
                        @if($hf['tampilkan_kop'])
                            <div class="flex items-center gap-3 pb-2 border-b-2 border-hmi-900">
                                @if($hf['logo_base64'])
                                    <img src="{{ $hf['logo_base64'] }}" alt="Logo" style="width: 44px; height: 44px; object-fit: contain;">
                                @endif
                                <div class="flex-1 text-center" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                                    <div class="text-xs font-extrabold text-hmi-900">{{ $hf['baris1'] }}</div>
                                    <div class="text-[11px] font-bold text-ink-950">{{ $hf['baris2'] }}</div>
                                    <div class="text-[10px] font-semibold text-ink-800">{{ $hf['baris3'] }}</div>
                                </div>
                                <div style="width: 44px;"></div>
                            </div>
                        @endif
                        @if($hf['tampilkan_bismillah'] && ($isSk || $isMandat))
                            <div class="text-center pt-2">
                                @if($hf['bismillah_base64'])
                                    <img src="{{ $hf['bismillah_base64'] }}" alt="Bismillah" style="max-height: 30px; margin: 0 auto;">
                                @else
                                    <span class="text-xs italic font-bold">Bismillahirrahmanirrahim</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- KANVAS MENULIS LANGSUNG (ISI + FOOTER + STEMPEL DI BELAKANG TTD SEKRETARIS BEBAS DIEDIT & DIGESER!) --}}
                    <div x-ref="editorBody"
                         contenteditable="true"
                         spellcheck="false"
                         class="ws-editable {{ $bolehEditKanvas ? 'ws-can-drag-img' : '' }}"
                         @focus="editorAktif = 'body'; bagianAktif = 'utama'"
                         @input="onKetikEditor()"
                         @keyup="cekKonteksKursor()"
                         @mouseup="cekKonteksKursor()"
                         @mousedown="onMouseDownKanvas($event)"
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

            {{-- PANE 3 (KANAN): LIVE A4 PREVIEW DENGAN PENCARIAN & ZOOM (IDENTIK DENGAN PDF A4!) --}}
            <section class="ws-preview-pane">
                <div class="ws-preview-bar">
                    <div class="flex items-center gap-2 flex-1 min-w-0">
                        <input type="text" x-model="cariPreview" @input="updateCariPreview()"
                               placeholder="Cari di preview..."
                               class="w-full rounded-md border border-line-300 px-3 py-1 text-xs outline-none focus:border-hmi-700"
                               style="max-width: 240px;">
                        <span x-show="cariPreview.trim() !== ''" x-cloak class="font-mono text-[11px] text-ink-600 shrink-0" x-text="jumlahCocok + ' cocok'"></span>
                        <button type="button" x-show="cariPreview.trim() !== ''" x-cloak @click="cariPreview = ''; updateCariPreview()" class="px-1.5 py-0.5 text-xs text-ink-500 hover:text-ink-950 cursor-pointer">&times;</button>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0 font-mono text-xs">
                        <button type="button" @click="ubahZoom(-10)" class="px-2 py-1 rounded border border-line-300 bg-canvas hover:bg-hmi-50 cursor-pointer">&minus;</button>
                        <span class="w-11 text-center font-semibold text-ink-800" x-text="zoom + '%'"></span>
                        <button type="button" @click="ubahZoom(10)" class="px-2 py-1 rounded border border-line-300 bg-canvas hover:bg-hmi-50 cursor-pointer">+</button>
                    </div>
                </div>

                {{-- Kertas A4 Live Preview (Header Terkunci + Isi & Footer Bebas dari Kanvas Word) --}}
                <div class="ws-preview-scroll">
                    <div class="a4-scale-wrap" :style="'transform: scale(' + (zoom / 100) + ');'">
                        {{-- HALAMAN 1 --}}
                        <div class="a4-page" :style="gayaHalamanA4">
                            @if($hf['tampilkan_kop'])
                                <div class="a4-kop">
                                    @if($hf['logo_base64'])
                                        <img src="{{ $hf['logo_base64'] }}" alt="Logo" style="width: 58px; height: 58px; object-fit: contain; flex-shrink: 0;">
                                    @endif
                                    <div style="flex: 1;">
                                        <div class="a4-kop-title">{{ $hf['baris1'] }}</div>
                                        <div class="a4-kop-sub">{{ $hf['baris2'] }}</div>
                                        <div class="a4-kop-sub">{{ $hf['baris3'] }}</div>
                                        <div class="a4-kop-addr">{{ $hf['alamat'] }} &middot; {{ $hf['kontak'] }}</div>
                                    </div>
                                    <div style="width: 58px; flex-shrink: 0;"></div>
                                </div>
                            @endif

                            @if($hf['tampilkan_bismillah'] && ($isSk || $isMandat))
                                <div style="text-align: center; margin: 6px 0 10px;">
                                    @if($hf['bismillah_base64'])
                                        <img src="{{ $hf['bismillah_base64'] }}" alt="Bismillah" style="max-height: 54px; max-width: {{ $hf['bismillah_width'] ?? 200 }}px; margin: 0 auto; object-fit: contain;">
                                    @else
                                        <div style="font-size: 13px; font-style: italic; font-weight: 700;">Bismillahirrahmanirrahim</div>
                                    @endif
                                </div>
                            @endif

                            {{-- ISI + FOOTER BEBAS LIVE DARI WORD EDITOR --}}
                            <div class="a4-rich" x-html="previewBodyHtml"></div>
                        </div>

                        {{-- HALAMAN 2: LAMPIRAN LIVE --}}
                        <template x-if="punyaLampiran && lampiranHtml.trim() !== ''">
                            <div class="a4-page" style="min-height: 680px;" :style="gayaHalamanA4">
                                @if($hf['tampilkan_kop'])
                                    <div class="a4-kop">
                                        @if($hf['logo_base64'])
                                            <img src="{{ $hf['logo_base64'] }}" alt="Logo" style="width: 50px; height: 50px; object-fit: contain; flex-shrink: 0;">
                                        @endif
                                        <div style="flex: 1;">
                                            <div class="a4-kop-title">{{ $hf['baris1'] }}</div>
                                            <div class="a4-kop-sub">{{ $hf['baris2'] }}</div>
                                            <div class="a4-kop-sub">{{ $hf['baris3'] }}</div>
                                            <div class="a4-kop-addr">{{ $hf['alamat'] }} &middot; {{ $hf['kontak'] }}</div>
                                        </div>
                                        <div style="width: 50px; flex-shrink: 0;"></div>
                                    </div>
                                @endif
                                <div class="a4-rich" x-html="previewLampiranHtml"></div>
                            </div>
                        </template>
                    </div>
                </div>
            </section>
        </div>

        {{-- ================= MODAL SISIPKAN TABEL KUSTOM (KHUSUS SUPER ADMIN) ================= --}}
        @if($bolehEditKanvas)
            <div x-show="modalTabel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalTabel = false">
                <div class="bg-white rounded-lg border border-line-200 max-w-sm w-full p-5 space-y-3">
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
                        <span>Tampilkan garis tabel &amp; judul kolom (nonaktifkan untuk tata letak bebas/TTD)</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTabel = false" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="button" @click="sisipkanTabelKustom(); modalTabel = false" class="px-4 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Sisipkan Tabel</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- ================= MODAL REPLACE TEXT ================= --}}
        <div x-show="modalReplace" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalReplace = false">
            <div class="bg-white rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3">
                <h3 class="text-sm font-bold text-ink-950">Replace Text (Cari &amp; Ganti di Dokumen)</h3>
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

        {{-- ================= MODAL KONFIRMASI RESET FORMAT (KHUSUS SUPER ADMIN) ================= --}}
        @if($bolehEditKanvas)
            <div x-show="konfirmasiReset" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="konfirmasiReset = false">
                <div class="bg-white rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3">
                    <h3 class="text-sm font-bold text-ink-950">Reset ke Format Bawaan?</h3>
                    <p class="text-xs text-ink-600 leading-relaxed">Seluruh teks dan blok Footer (termasuk posisi Stempel di belakang TTD Sekretaris) akan dikembalikan ke format standar bawaan dokumen ini. Anda tetap bisa menekan Undo bila berubah pikiran.</p>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="konfirmasiReset = false" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="button" @click="resetKeBawaan(); konfirmasiReset = false" class="px-4 py-1.5 rounded-md bg-danger-600 text-white text-xs font-semibold cursor-pointer">Ya, Reset</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- ================= MODAL PANDUAN SINGKAT ================= --}}
        <div x-show="modalPanduan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPanduan = false">
            <div class="bg-white rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs text-ink-600">
                <h3 class="text-sm font-bold text-ink-950">Panduan Studio Workspace</h3>
                <ul class="space-y-1.5 list-disc pl-4 leading-relaxed">
                    <li><strong>Header (Kop &amp; Bismillah)</strong> dikunci otomatis agar identitas cabang seragam, sementara <strong>Isi &amp; Footer (Tanggal, Stempel, TTD)</strong> bebas diedit langsung di kanvas.</li>
                    <li>Tombol <strong>Undo (Ctrl+Z)</strong> &amp; <strong>Redo (Ctrl+Y)</strong> menyimpan hingga 60 langkah penuh (termasuk pembatalan hapus kolom/baris tabel, geser gambar, dan ubah teks).</li>
                    @if($bolehEditKanvas)
                        <li><strong>Drag &amp; Drop Gambar:</strong> Klik dan tahan langsung pada gambar <strong>Stempel</strong>, <strong>TTD</strong>, atau gambar lainnya di kertas lalu seret dengan mouse ke posisi mana pun; gunakan <em>Di Belakang Teks</em> / <em>Di Depan Teks</em> pada Alat Gambar.</li>
                        <li>Seret file gambar (PNG/JPG/WEBP) dari komputer langsung ke kertas tengah untuk mengunggah dan menyisipkannya.</li>
                        <li>Format tata letak &amp; margin yang disimpan Super Admin otomatis menjadi acuan bagi Admin Bidang PA &amp; Admin BPL.</li>
                    @else
                        <li>Format tata letak, margin, &amp; desain kanvas dikelola oleh <strong>Super Admin</strong>; Anda cukup mengisi teks, meninjau kertas A4 di kanan, lalu klik <strong>Simpan</strong> atau <strong>Unduh PDF/CSV</strong>.</li>
                    @endif
                </ul>
                <div class="flex justify-end pt-2">
                    <button type="button" @click="modalPanduan = false" class="px-4 py-1.5 rounded-md bg-hmi-700 text-white text-xs font-semibold cursor-pointer">Mengerti</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.workspaceWordStudio = function (cfg) {
            return {
                jenis: cfg.jenis,
                bolehEditKanvas: Boolean(cfg.bolehEditKanvas),
                sumberTipe: cfg.sumberTipe,
                sumberId: cfg.sumberId,
                judulWorkspace: cfg.judul,
                konten: cfg.konten,
                bawaan: cfg.bawaan,
                footerPresetHtml: cfg.footerPresetHtml || '',
                urlSimpan: cfg.urlSimpan,
                urlUnggahGambar: cfg.urlUnggahGambar || '',
                csrf: cfg.csrf,

                bodyHtml: cfg.konten.body_html || '',
                lampiranHtml: cfg.konten.lampiran_html || '',
                layout: Object.assign({
                    font_size: 11,
                    line_height: 1.5,
                    font_family: 'serif',
                    margin_top: 18,
                    margin_right: 20,
                    margin_bottom: 18,
                    margin_left: 20,
                }, cfg.konten.layout || {}),
                punyaLampiran: Boolean((cfg.konten.lampiran_html || '').trim() !== ''),

                // Riwayat Undo / Redo penuh (menangani ketikan, hapus kolom/baris tabel, drag gambar, replace, reset)
                riwayat: [],
                posisiRiwayat: -1,
                timerRiwayat: null,

                zoom: 82,
                autoSave: true,
                statusSimpan: 'tersimpan',
                waktuSimpan: '',
                timerAutoSave: null,
                sidebarLipat: false,
                menuAktif: '',
                bagianAktif: 'utama',
                editorAktif: 'body',
                pesanInfo: '',

                // Format, Tabel, & Gambar Bebas Geser / Ubah Ukuran (Mouse Drag + Handles)
                seleksiTersimpan: null,
                dalamTabel: false,
                selAktif: null,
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

                // Modal & Pencarian
                cariPreview: '',
                jumlahCocok: 0,
                modalTabel: false,
                tabelBaris: 3,
                tabelKolom: 3,
                tabelDenganGaris: true,
                modalReplace: false,
                replaceCari: '',
                replaceGanti: '',
                replacePesan: '',
                konfirmasiReset: false,
                modalPanduan: false,

                get bisaUndo() {
                    return this.posisiRiwayat > 0;
                },
                get bisaRedo() {
                    return this.posisiRiwayat >= 0 && this.posisiRiwayat < (this.riwayat.length - 1);
                },
                get fontStackCss() {
                    switch (this.layout.font_family) {
                        case 'times': return "'Times New Roman', Times, Georgia, serif";
                        case 'tahoma': return "Tahoma, Geneva, Verdana, sans-serif";
                        case 'sans': return "'Plus Jakarta Sans', system-ui, sans-serif";
                        case 'arial': return "Arial, Helvetica, sans-serif";
                        case 'calibri': return "Calibri, 'Segoe UI', Arial, sans-serif";
                        case 'mono': return "'IBM Plex Mono', 'Courier New', monospace";
                        default: return "Georgia, 'Times New Roman', serif";
                    }
                },
                get gayaFontDokumen() {
                    return `font-family: ${this.fontStackCss}; font-size: ${Number(this.layout.font_size) + 1.2}px; line-height: ${this.layout.line_height};`;
                },
                get gayaHalamanA4() {
                    const mt = Math.round(Math.max(8, Math.min(40, Number(this.layout.margin_top || 18))) * 2.5);
                    const mr = Math.round(Math.max(8, Math.min(40, Number(this.layout.margin_right || 20))) * 2.5);
                    const mb = Math.round(Math.max(8, Math.min(40, Number(this.layout.margin_bottom || 18))) * 2.5);
                    const ml = Math.round(Math.max(8, Math.min(40, Number(this.layout.margin_left || 20))) * 2.5);
                    return `${this.gayaFontDokumen} padding: ${mt}px ${mr}px ${mb}px ${ml}px;`;
                },
                get labelStatusSimpan() {
                    if (this.statusSimpan === 'menyimpan') return 'Menyimpan...';
                    if (this.statusSimpan === 'belum') return 'Belum disimpan';
                    return this.waktuSimpan ? ('Tersimpan ' + this.waktuSimpan) : 'Sudah tersimpan';
                },
                get previewBodyHtml() {
                    return this.highlightHtml(this.bodyHtml);
                },
                get previewLampiranHtml() {
                    return this.highlightHtml(this.lampiranHtml);
                },

                initStudio() {
                    if (this.$refs.editorBody) {
                        this.$refs.editorBody.innerHTML = this.bodyHtml;
                    }
                    if (this.$refs.editorLampiran) {
                        this.$refs.editorLampiran.innerHTML = this.lampiranHtml;
                    }
                    this.perbaruiStatusStempel();
                    this.catatRiwayatSekarang();
                    window.addEventListener('resize', () => this.updateKotakResize());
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

                // ---- Sistem Riwayat Undo / Redo Penuh (60 Langkah) ----
                ambilHtmlBersih(el) {
                    if (!el) return '';
                    const clone = el.cloneNode(true);
                    clone.querySelectorAll('.ws-img-selected').forEach((n) => n.classList.remove('ws-img-selected'));
                    return clone.innerHTML;
                },
                catatRiwayatSekarang() {
                    clearTimeout(this.timerRiwayat);
                    const snap = {
                        body: this.bodyHtml,
                        lampiran: this.lampiranHtml,
                        punyaLampiran: this.punyaLampiran,
                    };
                    const cur = this.riwayat[this.posisiRiwayat];
                    if (cur && cur.body === snap.body && cur.lampiran === snap.lampiran && cur.punyaLampiran === snap.punyaLampiran) {
                        return;
                    }
                    this.riwayat = this.riwayat.slice(0, this.posisiRiwayat + 1);
                    this.riwayat.push(snap);
                    if (this.riwayat.length > 60) {
                        this.riwayat.shift();
                    }
                    this.posisiRiwayat = this.riwayat.length - 1;
                },
                terapkanSnapshot(snap) {
                    if (!snap) return;
                    this.hapusSorotanGambar();
                    this.dalamTabel = false;
                    this.selAktif = null;
                    this.bodyHtml = snap.body;
                    this.lampiranHtml = snap.lampiran;
                    this.punyaLampiran = Boolean(snap.punyaLampiran);
                    if (this.$refs.editorBody) this.$refs.editorBody.innerHTML = this.bodyHtml;
                    this.$nextTick(() => {
                        if (this.$refs.editorLampiran) this.$refs.editorLampiran.innerHTML = this.lampiranHtml;
                        this.perbaruiStatusStempel();
                        this.tandaiBerubah();
                    });
                },
                undoAksi() {
                    clearTimeout(this.timerRiwayat);
                    // Pastikan perubahan ketikan terakhir yang belum masuk riwayat terekam sebelum mundur 1 langkah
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
                    // Jangan bajak Ctrl+Z/Y saat mengetik di kolom input modal / pencarian
                    if (ev.target && (ev.target.tagName === 'INPUT' || ev.target.tagName === 'TEXTAREA')) {
                        return;
                    }
                    const mod = ev.ctrlKey || ev.metaKey;
                    if (!mod) return;
                    const key = (ev.key || '').toLowerCase();
                    if (key === 'z' && !ev.shiftKey) {
                        ev.preventDefault();
                        this.undoAksi();
                    } else if (key === 'y' || (key === 'z' && ev.shiftKey)) {
                        ev.preventDefault();
                        this.redoAksi();
                    }
                },

                toggleMenu(nama) {
                    this.menuAktif = this.menuAktif === nama ? '' : nama;
                },
                tutupMenu() {
                    this.menuAktif = '';
                },
                ubahZoom(delta) {
                    this.zoom = Math.max(60, Math.min(120, this.zoom + delta));
                },
                setPresetMargin(t, r, b, l) {
                    this.layout.margin_top = t;
                    this.layout.margin_right = r;
                    this.layout.margin_bottom = b;
                    this.layout.margin_left = l;
                    this.tandaiBerubah();
                },
                scrollKe(id) {
                    const el = document.getElementById(id);
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                },
                scrollBawahEditor() {
                    if (this.$refs.editorBody) {
                        this.$refs.editorBody.scrollIntoView({ behavior: 'smooth', block: 'end' });
                    }
                },
                fokusEditor(bagian) {
                    this.bagianAktif = bagian;
                    const ref = bagian === 'lampiran' ? this.$refs.editorLampiran : this.$refs.editorBody;
                    if (ref) {
                        ref.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        ref.focus();
                    }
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
                    this.catatRiwayatSekarang();
                    this.tandaiBerubah();
                },

                onKetikEditor() {
                    this.syncDariEditor(false);
                    clearTimeout(this.timerRiwayat);
                    this.timerRiwayat = setTimeout(() => this.catatRiwayatSekarang(), 350);
                },
                syncDariEditor(catatLangsung = true) {
                    if (this.$refs.editorBody) {
                        this.bodyHtml = this.ambilHtmlBersih(this.$refs.editorBody);
                    }
                    if (this.$refs.editorLampiran && this.punyaLampiran) {
                        this.lampiranHtml = this.ambilHtmlBersih(this.$refs.editorLampiran);
                    }
                    this.perbaruiStatusStempel();
                    this.cekKonteksKursor();
                    if (catatLangsung) {
                        this.catatRiwayatSekarang();
                    }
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

                // ---- Simpan & Pulihkan Seleksi ----
                simpanSeleksi() {
                    const sel = window.getSelection();
                    if (sel && sel.rangeCount > 0) {
                        this.seleksiTersimpan = sel.getRangeAt(0).cloneRange();
                    }
                },
                pulihkanSeleksi() {
                    const target = this.editorAktif === 'lampiran' && this.punyaLampiran
                        ? this.$refs.editorLampiran
                        : this.$refs.editorBody;
                    if (target) target.focus();
                    if (this.seleksiTersimpan) {
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(this.seleksiTersimpan);
                    }
                },

                // ---- Perintah Format Microsoft Word ----
                exec(cmd, val = null) {
                    this.catatRiwayatSekarang();
                    const target = this.editorAktif === 'lampiran' && this.punyaLampiran
                        ? this.$refs.editorLampiran
                        : this.$refs.editorBody;
                    if (target && !target.contains(document.activeElement)) {
                        target.focus();
                    }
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
                terapkanFontTeks(fontName) {
                    if (!fontName || !this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    document.execCommand('fontName', false, fontName);
                    this.syncDariEditor(true);
                },
                terapkanUkuranTeks(pt) {
                    if (!pt || !this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    const sel = window.getSelection();
                    if (!sel || sel.isCollapsed) return;
                    const px = Math.round(Number(pt) * 1.33);
                    const teks = sel.toString();
                    const esc = teks.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    document.execCommand('insertHTML', false, `<span style="font-size: ${px}px;">${esc}</span>`);
                    this.syncDariEditor(true);
                },
                terapkanWarnaTeks(warna) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    document.execCommand('foreColor', false, warna);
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
                terapkanPenomoran(listType) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.exec('insertOrderedList');
                    const sel = window.getSelection();
                    const node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
                    const ol = node ? node.closest('ol') : null;
                    if (ol) {
                        ol.style.listStyleType = listType;
                        this.syncDariEditor(true);
                    }
                },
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
                    this.pulihkanSeleksi();
                    document.execCommand('insertHTML', false, html);
                    this.syncDariEditor(true);
                },
                sisipkanBlokTtd(tipe) {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    let html = '';
                    if (tipe === 'preset' && this.footerPresetHtml) {
                        html = this.footerPresetHtml + '<p><br></p>';
                    } else if (tipe === '1kolom') {
                        html = '<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 12px;"><tbody><tr><td style="width: 55%;"></td><td style="width: 45%; text-align: center;"><p style="margin: 0;">Bekasi, ' + new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) + '</p><p style="font-weight: bold; margin: 2px 0 46px;">KETUA UMUM,</p><p style="font-weight: bold; text-decoration: underline; margin: 0;">NAMA PEJABAT</p></td></tr></tbody></table><p><br></p>';
                    } else {
                        html = '<table class="ws-meta" style="width: 100%; border-collapse: collapse; margin-top: 12px;"><tbody><tr><td style="width: 33%; text-align: center;"><p style="font-weight: bold; margin: 0 0 46px;">KETUA UMUM</p><p style="font-weight: bold; text-decoration: underline; margin: 0;">NAMA KETUA</p></td><td style="width: 34%; text-align: center;"><p style="font-weight: bold; margin: 0 0 46px;">MENGETAHUI</p><p style="font-weight: bold; text-decoration: underline; margin: 0;">NAMA PENANGGUNG JAWAB</p></td><td style="width: 33%; text-align: center;"><p style="font-weight: bold; margin: 0 0 46px;">SEKRETARIS UMUM</p><p style="font-weight: bold; text-decoration: underline; margin: 0;">NAMA SEKRETARIS</p></td></tr></tbody></table><p><br></p>';
                    }
                    this.pulihkanSeleksi();
                    document.execCommand('insertHTML', false, html);
                    this.syncDariEditor(true);
                },
                sisipkanCallout() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    document.execCommand('insertHTML', false, '<blockquote class="ws-callout"><p><strong>Catatan Penting:</strong> Tuliskan informasi sorotan di sini.</p></blockquote><p><br></p>');
                    this.syncDariEditor(true);
                },
                sisipkanGaris() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    document.execCommand('insertHTML', false, '<hr><p><br></p>');
                    this.syncDariEditor(true);
                },
                sisipkanPageBreak() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    this.pulihkanSeleksi();
                    document.execCommand('insertHTML', false, '<hr class="ws-page-break"><p><br></p>');
                    this.syncDariEditor(true);
                },
                resetParagraf() {
                    if (!this.bolehEditKanvas) return;
                    this.catatRiwayatSekarang();
                    document.execCommand('formatBlock', false, '<p>');
                    document.execCommand('removeFormat', false, null);
                    document.execCommand('justifyFull', false, null);
                    this.syncDariEditor(true);
                },
                bersihkanFormat() {
                    if (!this.bolehEditKanvas) return;
                    this.exec('removeFormat');
                },

                // ---- Unggah & Drag-Drop File Gambar dari Komputer (Khusus Super Admin) ----
                onSheetDragOver(ev) {
                    if (!this.bolehEditKanvas) return;
                    if (ev.dataTransfer && Array.from(ev.dataTransfer.types || []).includes('Files')) {
                        this.sedangSeretFile = true;
                    }
                },
                onSheetDragLeave(ev) {
                    if (!ev.currentTarget.contains(ev.relatedTarget)) {
                        this.sedangSeretFile = false;
                    }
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
                async unggahFileGambar(fileList) {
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
                                const altSafe = String(data.nama || 'Gambar').replace(/"/g, '');
                                const html = `<p style="text-align: center;"><img src="${data.url}" alt="${altSafe}" style="position: relative; left: 0px; top: 0px; width: 220px; display: block; margin: 6px auto; z-index: 2;"></p><p><br></p>`;
                                this.pulihkanSeleksi();
                                document.execCommand('insertHTML', false, html);
                                this.syncDariEditor(true);
                                this.pesanInfo = 'Gambar berhasil disisipkan. Klik dan seret gambar langsung dengan mouse untuk memindahkannya.';
                            }
                        } catch (_) {
                            this.pesanInfo = 'Gangguan jaringan saat mengunggah gambar.';
                        }
                    }
                },

                // ---- DRAG & DROP + UBAH UKURAN BEBAS GAMBAR (HANDLE SUDUT/SISI + L×T — KHUSUS SUPER ADMIN) ----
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
                onMouseDownKanvas(ev) {
                    if (!this.bolehEditKanvas) return;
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
                            if (img.style.position !== 'absolute' && img.style.position !== 'relative') {
                                img.style.position = 'relative';
                            }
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
                        if (sudahGeser) {
                            this.syncDariEditor(true);
                        }
                    };
                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onUp);
                },
                mulaiResizeGambar(ev, arah) {
                    if (!this.bolehEditKanvas || !this.gambarAktif) return;
                    const img = this.gambarAktif;
                    this.catatRiwayatSekarang();

                    // Lepas seluruh batas max-width / max-height agar ukuran gambar 100% bebas!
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

                        if (arah === 'e') {
                            newW = Math.max(20, Math.min(680, Math.round(startW + dx)));
                        } else if (arah === 's') {
                            newH = Math.max(20, Math.min(680, Math.round(startH + dy)));
                        } else {
                            const deltaX = (arah === 'nw' || arah === 'sw') ? -dx : dx;
                            const deltaY = (arah === 'nw' || arah === 'ne') ? -dy : dy;
                            newW = Math.max(20, Math.min(680, Math.round(startW + deltaX)));
                            if (proporsional) {
                                newH = Math.max(20, Math.min(680, Math.round(newW / ratio)));
                            } else {
                                newH = Math.max(20, Math.min(680, Math.round(startH + deltaY)));
                            }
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
                    if (this.gambarAktif.style.position !== 'absolute' && this.gambarAktif.style.position !== 'relative') {
                        this.gambarAktif.style.position = 'relative';
                    }
                    this.gambarAktif.style.left = (Number(this.posGambarX) || 0) + 'px';
                    this.gambarAktif.style.top = (Number(this.posGambarY) || 0) + 'px';
                    this.$nextTick(() => this.updateKotakResize());
                    this.syncDariEditor(false);
                },
                aturLapisanGambar(layer) {
                    if (!this.gambarAktif) return;
                    this.catatRiwayatSekarang();
                    if (this.gambarAktif.style.position !== 'absolute' && this.gambarAktif.style.position !== 'relative') {
                        this.gambarAktif.style.position = 'relative';
                    }
                    if (layer === 'belakang') {
                        this.gambarAktif.style.zIndex = '1';
                        this.gambarAktif.style.opacity = '0.85';
                    } else {
                        this.gambarAktif.style.zIndex = '10';
                        this.gambarAktif.style.opacity = '1';
                    }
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

                // ---- Deteksi Konteks Kursor & Alat Tabel Kontekstual (SEMUA TERCATAT DI UNDO/REDO!) ----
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
                    this.dalamTabel = Boolean(dalamEd && this.bolehEditKanvas);
                    this.selAktif = (dalamEd && this.bolehEditKanvas) ? cell : null;
                },
                tambahBarisTabel(posisi) {
                    if (!this.selAktif) return;
                    this.catatRiwayatSekarang();
                    const tr = this.selAktif.closest('tr');
                    const table = this.selAktif.closest('table');
                    if (!tr || !table) return;
                    const jmlKol = tr.children.length;
                    const newTr = document.createElement('tr');
                    for (let i = 0; i < jmlKol; i++) {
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
                    if (tr.children.length <= 1) {
                        table.remove();
                    } else {
                        table.querySelectorAll('tr').forEach((row) => {
                            if (row.children[idx]) row.children[idx].remove();
                        });
                    }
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

                // ---- Replace Text & Cari di Preview ----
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
                    if (!q) {
                        this.jumlahCocok = 0;
                        return;
                    }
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
                    this.bodyHtml = this.bawaan.body_html || '';
                    this.lampiranHtml = this.bawaan.lampiran_html || '';
                    this.layout = Object.assign({
                        font_size: 11,
                        line_height: 1.5,
                        font_family: 'serif',
                        margin_top: 18,
                        margin_right: 20,
                        margin_bottom: 18,
                        margin_left: 20,
                    }, this.bawaan.layout || {});
                    this.punyaLampiran = Boolean(this.lampiranHtml.trim() !== '');
                    if (this.$refs.editorBody) this.$refs.editorBody.innerHTML = this.bodyHtml;
                    this.$nextTick(() => {
                        if (this.$refs.editorLampiran) this.$refs.editorLampiran.innerHTML = this.lampiranHtml;
                        this.perbaruiStatusStempel();
                        this.catatRiwayatSekarang();
                    });
                    this.tandaiBerubah();
                },
                bangunPayloadKonten() {
                    return Object.assign({}, this.konten, {
                        body_html: this.bodyHtml,
                        lampiran_html: this.punyaLampiran ? this.lampiranHtml : '',
                        footer_di_kanvas: true,
                        layout: this.layout,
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
