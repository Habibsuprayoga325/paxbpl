<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Workspace — Header Terkunci &amp; Preset Footer</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bpl-hmi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bookman-font.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-figma.css') }}">
    <style>
        [x-cloak] { display: none !important; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #FAF6F4; font-family: 'Poppins', system-ui, sans-serif; color: #000000; }

        .ws-shell { display: flex; flex-direction: column; height: 100vh; overflow: hidden; }

        /* Header & Ribbon Datar — Palet Figma (#334866 / #456086 Slate Navy) */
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

        .ws-ribbon {
            background: #FFFFFF; color: #000000; border-radius: 0;
            padding: 5px 12px; display: flex; align-items: center; gap: 3px;
            flex-wrap: wrap; border: 0;
        }
        .ws-tbtn {
            height: 27px; min-width: 27px; padding: 0 7px; border-radius: 6px;
            border: 1px solid transparent; background: transparent; color: #292727;
            font-size: 11.5px; font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        }
        .ws-tbtn:hover { background: #F4F0EE; border-color: #ECE6E3; }
        .ws-tbtn.aktif { background: #EAEFF6; border-color: #CBD5E3; color: #334866; }
        .ws-tbtn.bahaya { color: #C45B3B; }
        .ws-tbtn.bahaya:hover { background: #FDF3F0; border-color: #F5C9BC; }
        .ws-select {
            height: 27px; border-radius: 6px; border: 1px solid #D7CECA;
            background: #FFFFFF; color: #292727; font-size: 11.5px; font-weight: 600;
            padding: 0 6px; cursor: pointer; outline: none;
        }
        .ws-select:focus { border-color: #456086; }
        .ws-sep { width: 1px; height: 18px; background: #ECE6E3; margin: 0 3px; flex-shrink: 0; }
        .ws-swatch {
            width: 18px; height: 18px; border-radius: 5px; border: 1px solid #D7CECA;
            cursor: pointer; display: inline-block;
        }
        .ws-swatch:hover { transform: scale(1.1); border-color: #456086; }
        .ws-dropdown {
            box-shadow: 0 4px 16px rgba(69, 96, 134, 0.10);
            border: 1px solid #ECE6E3; border-radius: 10px;
        }

        /* Sub-Toolbar Kontekstual Alat Gambar */
        .ws-ctx-bar {
            background: #F4F7FA; border-top: 1px solid #CBD5E3; border-radius: 0;
            padding: 4px 12px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
            font-size: 11px; color: #334866;
        }
        .ws-ctx-bar button {
            padding: 3px 8px; border-radius: 6px; border: 1px solid #CBD5E3; background: #FFFFFF;
            color: #334866; font-size: 11px; font-weight: 600; cursor: pointer;
        }
        .ws-ctx-bar button:hover { background: #456086; color: #FFFFFF; border-color: #456086; }
        .ws-ctx-bar button.aktif-ctx { background: #456086; color: #FFFFFF; border-color: #456086; }
        .ws-ctx-bar button.bahaya { color: #C45B3B; border-color: #F5C9BC; }
        .ws-ctx-bar button.bahaya:hover { background: #C45B3B; color: #FFFFFF; border-color: #C45B3B; }
        .ws-ctx-input {
            width: 56px; padding: 2px 5px; border-radius: 6px; border: 1px solid #CBD5E3;
            background: #FFFFFF; color: #000000; font-family: 'IBM Plex Mono', monospace; font-size: 11px;
        }

        .ws-body { display: flex; flex: 1; min-height: 0; overflow: hidden; }

        .ws-outline {
            width: 216px; background: #FFFFFF; border-right: 1px solid #ECE6E3;
            display: flex; flex-direction: column; flex-shrink: 0; transition: width 0.15s ease;
        }
        .ws-outline.collapsed { width: 40px; }
        .ws-outline-scroll { flex: 1; overflow-y: auto; padding: 10px 8px; }
        .ws-outline-footer {
            border-top: 1px solid #ECE6E3; padding: 8px 10px;
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
            font-size: 11px; font-weight: 600;
        }
        .ws-tree-item {
            width: 100%; text-align: left; padding: 6px 8px; border-radius: 8px;
            border: 0; background: transparent; font-size: 11.5px; font-weight: 500;
            color: #6E6A69; cursor: pointer; display: flex; align-items: center; justify-content: space-between;
        }
        .ws-tree-item:hover { background: #F4F0EE; color: #000000; }
        .ws-tree-item.aktif { background: #EFEAE8; color: #000000; font-weight: 600; }

        /* Penggaris Horizontal Interaktif (Ruler) */
        .ws-ruler-wrap {
            max-width: 720px; margin: 0 auto 8px; background: #FFFFFF;
            border: 1px solid #CFD8D3; border-radius: 4px; height: 28px;
            position: relative; user-select: none; overflow: visible;
            font-family: 'IBM Plex Mono', monospace;
        }
        .ws-ruler-margin { position: absolute; top: 0; bottom: 0; background: #E3EAE6; pointer-events: none; z-index: 1; }
        .ws-ruler-tick { position: absolute; bottom: 0; width: 1px; background: #96A69D; z-index: 2; }
        .ws-ruler-num { position: absolute; top: 2px; transform: translateX(-50%); font-size: 9px; color: #526058; font-weight: 600; z-index: 2; }
        .ws-ruler-marker {
            position: absolute; width: 14px; height: 13px; margin-left: -7px;
            cursor: ew-resize; z-index: 6; display: flex; align-items: center; justify-content: center;
        }
        .ws-ruler-marker.first-line { top: 0; }
        .ws-ruler-marker.first-line::after { content: ''; width: 0; height: 0; border-left: 5px solid transparent; border-right: 5px solid transparent; border-top: 7px solid #0F6A36; }
        .ws-ruler-marker.left-indent { bottom: 0; }
        .ws-ruler-marker.left-indent::after { content: ''; width: 0; height: 0; border-left: 5px solid transparent; border-right: 5px solid transparent; border-bottom: 7px solid #0B3B21; }
        .ws-ruler-marker.right-indent { bottom: 0; }
        .ws-ruler-marker.right-indent::after { content: ''; width: 0; height: 0; border-left: 5px solid transparent; border-right: 5px solid transparent; border-bottom: 7px solid #9A6B12; }

        /* Center Pane: Kanvas Edit Langsung Bebas Kotak/Tabel */
        .ws-word-pane {
            flex: 1 1 50%; background: #FAF6F4; border-right: 1px solid #ECE6E3;
            overflow-y: auto; padding: 18px 22px 60px; min-width: 0;
        }
        .ws-word-sheet {
            max-width: 720px; margin: 0 auto; background: #FFFFFF;
            border: 1px solid #D5DDD8; border-radius: 4px;
            position: relative;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 12.5px; line-height: 1.5; color: #141A17;
        }
        .ws-kop-editor {
            outline: none !important; min-height: 68px; padding: 2px 0;
            border: 0 !important; border-radius: 0; background: transparent !important;
            position: relative; z-index: 5;
        }
        .ws-kop-editor:hover, .ws-kop-editor:focus {
            border: 0 !important; outline: none !important; background: transparent !important;
        }
        .ws-kop-editor p { margin: 0 0 2px; }
        .ws-kop-editor table { width: 100%; border-collapse: collapse; }
        .ws-kop-editor td, .ws-kop-editor th { border: 0; padding: 2px 4px; }

        .ws-garis-kop-click {
            cursor: pointer; padding: 4px 0; border-radius: 3px;
            transition: background 0.12s;
        }
        .ws-garis-kop-click:hover { background: #F2F7F4; }

        .ws-inline-field {
            width: 100%; border: 0; background: transparent;
            color: inherit; font: inherit; text-align: inherit;
            padding: 2px 4px; border-radius: 0; outline: none;
        }
        .ws-inline-field:hover { background: rgba(15, 106, 54, 0.03); }
        .ws-inline-field:focus { background: rgba(15, 106, 54, 0.05); }

        .ws-drop-slot {
            border: 0; border-radius: 0; padding: 4px;
            background: transparent;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            min-height: 54px; position: relative;
        }
        .ws-drop-slot.kosong {
            border: 1px dashed #CBD4CF; border-radius: 4px; padding: 8px;
            background: #FAFBFA;
        }
        .ws-drop-slot.kosong:hover { border-color: #0F6A36; }
        .ws-resizable-img {
            cursor: grab; user-select: none; -webkit-user-drag: none;
            display: block; object-fit: contain;
        }
        .ws-resizable-img:active { cursor: grabbing; }
        .ws-resizable-img:hover { outline: 1px dashed #0F6A36; outline-offset: 2px; }
        .ws-resizable-img.selected { outline: 2px solid #0F6A36 !important; outline-offset: 2px; }

        /* 6-Handle Kotak Resize Gambar Manual */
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

        .ws-mid-placeholder {
            margin: 18px 0; padding: 14px 16px; border: 1px dashed #CFD8D3;
            border-radius: 4px; background: #F8FAF9; text-align: center;
            font-family: 'Plus Jakarta Sans', sans-serif; color: #617068; font-size: 11px;
            user-select: none;
        }

        /* Right Pane: Live Legal/Custom Preview (1:1 96-DPI Identik dengan PDF) */
        .ws-preview-pane {
            flex: 1 1 50%; background: #EFEAE8; display: flex; flex-direction: column;
            min-width: 0; overflow: hidden;
        }
        .ws-preview-bar {
            background: #FFFFFF; border-bottom: 1px solid #ECE6E3;
            padding: 6px 12px; display: flex; align-items: center; justify-content: space-between;
            gap: 8px; flex-shrink: 0; flex-wrap: wrap;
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
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 11pt; line-height: 1.5; color: #141A17;
            position: relative; margin-bottom: 24px;
            box-sizing: border-box;
        }
        .a4-kop { padding-bottom: 6px; margin-bottom: 10px; }
        .a4-kop-row { display: flex; align-items: center; gap: 14px; }
        .a4-kop-rich { line-height: 1.35; }
        .a4-kop-rich p { margin: 0 0 2px; }
        .a4-ttd-wrap { position: relative; margin-top: 8px; }

        /* Dark Mode Studio Chrome (Kertas tetap putih bersih) */
        .ws-shell.ws-dark { background: #0E1511; color: #E4ECE7; }
        .ws-shell.ws-dark .ws-header { background: #16221B; border-bottom-color: #273B30; }
        .ws-shell.ws-dark .ws-menubar { background: #082415; border-bottom-color: #163324; }
        .ws-shell.ws-dark .ws-ribbon { background: #16221B; color: #E4ECE7; }
        .ws-shell.ws-dark .ws-tbtn { color: #DCE6E0; }
        .ws-shell.ws-dark .ws-tbtn:hover { background: #22352A; border-color: #345242; }
        .ws-shell.ws-dark .ws-tbtn.aktif { background: #0F6A36; border-color: #19924B; color: #FFFFFF; }
        .ws-shell.ws-dark .ws-select { background: #1C2C23; border-color: #2E4739; color: #E4ECE7; }
        .ws-shell.ws-dark .ws-sep { background: #2D4538; }
        .ws-shell.ws-dark .ws-ctx-bar { background: #142B1E; border-top-color: #27523A; color: #D7F0E0; }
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
        .ws-shell.ws-dark .ws-ruler-wrap { background: #18251E; border-color: #2B4235; }
        .ws-shell.ws-dark .ws-ruler-margin { background: #0E1813; }
        .ws-shell.ws-dark .ws-ruler-num { color: #9BB0A3; }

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
            .a4-page { width: 100% !important; min-height: auto !important; padding: 24px !important; }
        }
    </style>
</head>
<body>
    <div class="ws-shell"
         :class="{ 'ws-dark': darkMode }"
         x-data="workspaceHeaderFooterStudio({
            hf: @js($hf),
            kopPa: @js($kopPa ?? ($hf['kop_pa'] ?? [])),
            kopBpl: @js($kopBpl ?? ($hf['kop_bpl'] ?? [])),
            kopKom: @js($kopKom ?? ($hf['kop_komisariat'] ?? [])),
            kopAktif: @js($kopAktif ?? 'bpl'),
            urlSimpan: @js(route('workspace.header-footer')),
            csrf: @js(csrf_token()),
         })"
         x-init="initStudio()"
         @keydown.ctrl.s.prevent="simpanManual()"
         @keydown.meta.s.prevent="simpanManual()"
         @keydown.escape.window="menuAktif = ''"
         @keydown="onShortcutKeyboard($event)"
         @click="menuAktif = ''">

        {{-- ================= HEADER STUDIO + RIBBON RICH-TEXT BEBAS KOTAK ================= --}}
        <header class="ws-header">
            <div class="ws-menubar">
                <div class="flex items-center gap-1 min-w-0 flex-wrap">
                    <a href="{{ route('workspace.admin', ['tab' => 'kop_surat', 'unit' => $kopAktif ?? 'bpl']) }}" class="ws-menu-btn" style="background: #456086; border-color: #56739C;">
                        &larr; Admin Surat
                    </a>

                    <button type="button" class="ws-menu-btn" :disabled="!bisaUndo" title="Undo (Ctrl+Z)" @mousedown.prevent @click="undoAksi()">&#8630; Undo</button>
                    <button type="button" class="ws-menu-btn" :disabled="!bisaRedo" title="Redo (Ctrl+Y)" @mousedown.prevent @click="redoAksi()">&#8631; Redo</button>

                    {{-- Menu File --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('file')">File &#9662;</button>
                        <div x-show="menuAktif === 'file'" x-cloak class="absolute left-0 mt-1 w-60 bg-white text-ink-950 ws-dropdown py-1 z-50 text-xs">
                            <button type="button" @click="simpanManual(); menuAktif = ''" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold flex justify-between cursor-pointer">
                                <span>Simpan &amp; Kunci Header</span><span class="font-mono text-ink-500">Ctrl+S</span>
                            </button>
                            <div class="border-t border-line-200 my-1"></div>
                            <a href="{{ route('workspace.admin', ['tab' => 'kop_surat', 'unit' => $kopAktif ?? 'bpl']) }}" class="block px-3.5 py-2 hover:bg-canvas text-hmi-800 font-semibold">Buka Tab Kop Surat &rarr;</a>
                            @if($bolehAdminWs)
                                <div class="border-t border-line-200 my-1"></div>
                                <a href="{{ route('workspace.editor', ['jenis' => 'sk_mot']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor SK MoT &rarr;</a>
                                <a href="{{ route('workspace.editor', ['jenis' => 'sk_screener']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor SK Screener &rarr;</a>
                                <a href="{{ route('workspace.editor', ['jenis' => 'surat_mandat']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor Surat Mandat &rarr;</a>
                                <a href="{{ route('workspace.editor', ['jenis' => 'berita_acara']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor Berita Acara &rarr;</a>
                            @endif
                        </div>
                    </div>

                    {{-- Switcher Kop Surat 3 Unit (Super Admin/PA/BPL: 3 Unit; Komisariat: khusus Kop Komisariat) --}}
                    <div class="flex items-center rounded p-0.5 ml-1" style="background: #456086; border: 1px solid #56739C;">
                        @if($bolehAdminWs)
                            <button type="button" @click.stop="gantiKopAktif('bpl')"
                                    :style="form.kop_aktif === 'bpl' ? 'background:#FFFFFF; color:#334866;' : 'background:transparent; color:#FFFFFF;'"
                                    class="px-2.5 py-0.5 rounded text-[11px] font-bold cursor-pointer border-0">Kop BPL</button>
                            <button type="button" @click.stop="gantiKopAktif('pa')"
                                    :style="form.kop_aktif === 'pa' ? 'background:#FFFFFF; color:#334866;' : 'background:transparent; color:#FFFFFF;'"
                                    class="px-2.5 py-0.5 rounded text-[11px] font-bold cursor-pointer border-0">Kop Bidang PA</button>
                        @endif
                        <button type="button" @click.stop="gantiKopAktif('komisariat')"
                                :style="form.kop_aktif === 'komisariat' ? 'background:#FFFFFF; color:#334866;' : 'background:transparent; color:#FFFFFF;'"
                                class="px-2.5 py-0.5 rounded text-[11px] font-bold cursor-pointer border-0">Kop Komisariat</button>
                    </div>

                    {{-- Layout & Margins Pratinjau --}}
                    <button type="button" class="ws-menu-btn" @click.stop="modalPageSetup = true; menuAktif = ''">Layout &amp; Margins</button>

                    {{-- Penggaris (Ruler) --}}
                    <button type="button" class="ws-menu-btn" :class="{ 'aktif-top': tampilRuler }" @click.stop="tampilRuler = !tampilRuler">Penggaris</button>

                    {{-- Garis Kop Manual (Edit Gaya, Tebal Atas/Bawah, Warna, Offset Kiri, & Lebar) --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" :class="{ 'aktif-top': menuAktif === 'garisKop' }" @click.stop="toggleMenu('garisKop')">Garis Kop &#9662;</button>
                        <div x-show="menuAktif === 'garisKop'" x-cloak @click.stop class="absolute left-0 mt-1 w-80 bg-white text-ink-950 ws-dropdown p-3.5 z-50 text-xs space-y-3">
                            <div class="flex items-center justify-between border-b border-line-200 pb-2">
                                <span class="font-bold text-ink-950">Atur Garis Pembatas Kop (<span x-text="form.kop_aktif.toUpperCase()"></span>)</span>
                                <button type="button" @click="setPresetGarisWord()" class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[10.5px] font-semibold cursor-pointer">Standar Word</button>
                            </div>
                            <div>
                                <label class="block font-semibold text-ink-800 mb-1">Gaya Garis</label>
                                <select x-model="form.garis_gaya" @change="catatRiwayat(); tandaiBerubah()" class="w-full rounded border border-line-300 px-2.5 py-1.5 text-xs">
                                    <option value="tebal_tipis">Tebal &ndash; Tipis Resmi (Word)</option>
                                    <option value="ganda">Garis Ganda Rata (Double)</option>
                                    <option value="tunggal">Garis Tunggal (Solid)</option>
                                    <option value="tanpa">Tanpa Garis (Hapus)</option>
                                </select>
                            </div>
                            <div x-show="form.garis_gaya !== 'tanpa'" class="space-y-2.5">
                                <div class="grid grid-cols-3 gap-2">
                                    <label class="text-[11px] text-ink-700">Tebal Atas (px)
                                        <input type="number" min="1" max="8" x-model.number="form.garis_atas_px" @input="tandaiBerubah()" @change="catatRiwayat()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                    </label>
                                    <label x-show="form.garis_gaya === 'tebal_tipis'" class="text-[11px] text-ink-700">Tebal Bawah (px)
                                        <input type="number" min="0" max="6" x-model.number="form.garis_bawah_px" @input="tandaiBerubah()" @change="catatRiwayat()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                    </label>
                                    <label x-show="form.garis_gaya === 'tebal_tipis'" class="text-[11px] text-ink-700">Jarak (px)
                                        <input type="number" min="1" max="8" x-model.number="form.garis_jarak_px" @input="tandaiBerubah()" @change="catatRiwayat()" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs">
                                    </label>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="text-[11px] text-ink-700">Mulai Kiri (<span class="font-mono" x-text="form.garis_kiri_px + 'px'"></span>)
                                        <input type="range" min="0" max="160" step="2" x-model.number="form.garis_kiri_px" @input="tandaiBerubah()" @change="catatRiwayat()" class="w-full mt-1">
                                    </label>
                                    <label class="text-[11px] text-ink-700">Panjang Garis (<span class="font-mono" x-text="form.garis_lebar_pct + '%'"></span>)
                                        <input type="range" min="30" max="100" step="2" x-model.number="form.garis_lebar_pct" @input="tandaiBerubah()" @change="catatRiwayat()" class="w-full mt-1">
                                    </label>
                                </div>
                                <div>
                                    <div class="text-[11px] font-semibold text-ink-700 mb-1">Warna Garis</div>
                                    <div class="flex items-center gap-1.5">
                                        <template x-for="cg in ['#000000','#141A17','#0B3B21','#0F6A36','#526058']" :key="cg">
                                            <button type="button" class="ws-swatch" :style="'background:' + cg" @click="form.garis_warna = cg; catatRiwayat(); tandaiBerubah()"></button>
                                        </template>
                                        <input type="color" x-model="form.garis_warna" @input="tandaiBerubah()" @change="catatRiwayat()" class="w-8 h-6 border-0 bg-transparent cursor-pointer ml-auto">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Ukuran Aset Cepat --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('ukuran')">Ukuran Aset &#9662;</button>
                        <div x-show="menuAktif === 'ukuran'" x-cloak @click.stop class="absolute left-0 mt-1 w-72 bg-white text-ink-950 ws-dropdown p-3.5 z-50 text-xs space-y-3">
                            <div>
                                <div class="flex justify-between font-semibold mb-1"><span>Logo Kop (<span x-text="form.kop_aktif.toUpperCase()"></span>)</span><span class="font-mono" x-text="form.logo_width + '×' + form.logo_height + ' px'"></span></div>
                                <input type="range" min="28" max="160" step="2" x-model.number="form.logo_width" @input="form.logo_height = form.logo_width; tandaiBerubah(); updateKotakResize()" class="w-full">
                            </div>
                            <div>
                                <div class="flex justify-between font-semibold mb-1"><span>Lebar Bismillah</span><span class="font-mono" x-text="form.bismillah_width + ' px'"></span></div>
                                <input type="range" min="60" max="480" step="5" x-model.number="form.bismillah_width" @input="tandaiBerubah(); updateKotakResize()" class="w-full">
                            </div>
                            <div>
                                <div class="flex justify-between font-semibold mb-1"><span>Lebar Stempel</span><span class="font-mono" x-text="form.stempel_width + ' px'"></span></div>
                                <input type="range" min="40" max="280" step="4" x-model.number="form.stempel_width" @input="tandaiBerubah(); updateKotakResize()" class="w-full">
                            </div>
                            <div>
                                <div class="flex justify-between font-semibold mb-1"><span>Tinggi TTD</span><span class="font-mono" x-text="form.ttd_height + ' px'"></span></div>
                                <input type="range" min="24" max="200" step="2" x-model.number="form.ttd_height" @input="tandaiBerubah(); updateKotakResize()" class="w-full">
                            </div>
                        </div>
                    </div>

                    <button type="button" class="ws-menu-btn" @click.stop="modalPanduan = true; menuAktif = ''">Panduan</button>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="toggleDarkMode()" class="ws-menu-btn" style="background: #456086; border-color: #56739C;">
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
                            style="background: #FFFFFF; color: #0B3B21; border: 1px solid #FFFFFF;">
                        Simpan Pengaturan
                    </button>
                </div>
            </div>

            {{-- RIBBON FORMAT TEKS RICH-TEXT (BEREFEK LANGSUNG PADA TEKS TERPILIH DI HEADER!) --}}
            <div class="ws-ribbon">
                <select @mousedown="simpanSeleksiKop()" @focus="simpanSeleksiKop()" @change="terapkanFontTeksKop($event.target.value); $event.target.value=''" class="ws-select" style="max-width: 140px;" title="Jenis Font Teks Terpilih di Header">
                    <option value="">Jenis Font</option>
                    <option value="'Bookman Old Style', Georgia, serif">Bookman Old Style</option>
                    <option value="Tahoma, Geneva, sans-serif">Tahoma</option>
                    <option value="'Plus Jakarta Sans', sans-serif">Plus Jakarta Sans</option>
                    <option value="Georgia, serif">Georgia</option>
                    <option value="'Times New Roman', serif">Times New Roman</option>
                    <option value="Arial, sans-serif">Arial</option>
                    <option value="Calibri, sans-serif">Calibri</option>
                </select>

                <select @mousedown="simpanSeleksiKop()" @focus="simpanSeleksiKop()" @change="terapkanUkuranTeksKop($event.target.value); $event.target.value=''" class="ws-select font-mono" title="Ukuran Huruf Teks Terpilih (px)">
                    <option value="">Ukuran (px)</option>
                    <option value="8">8 px</option>
                    <option value="9">9 px</option>
                    <option value="10">10 px</option>
                    <option value="11">11 px</option>
                    <option value="12">12 px</option>
                    <option value="13">13 px</option>
                    <option value="14">14 px</option>
                    <option value="15">15 px</option>
                    <option value="16">16 px</option>
                    <option value="18">18 px</option>
                    <option value="20">20 px</option>
                    <option value="24">24 px</option>
                </select>

                <button type="button" class="ws-tbtn" title="Tebal (Ctrl+B)" @mousedown.prevent @click="execKop('bold')"><strong>B</strong></button>
                <button type="button" class="ws-tbtn" title="Miring (Ctrl+I)" @mousedown.prevent @click="execKop('italic')"><em>I</em></button>
                <button type="button" class="ws-tbtn" title="Garis Bawah (Ctrl+U)" @mousedown.prevent @click="execKop('underline')"><span style="text-decoration: underline;">U</span></button>

                {{-- Warna Teks Terpilih --}}
                <div class="relative">
                    <button type="button" class="ws-tbtn" title="Warna Teks Terpilih" @mousedown.prevent @click.stop="simpanSeleksiKop(); toggleMenu('warnaHeader')">
                        <span :style="'border-bottom: 3px solid ' + warnaTeksTerpilih + '; line-height: 1; font-weight: 800;'">A</span> &#9662;
                    </button>
                    <div x-show="menuAktif === 'warnaHeader'" x-cloak @click.stop class="absolute left-0 mt-1 w-44 bg-white text-ink-950 ws-dropdown p-2.5 z-50 text-xs">
                        <div class="text-[10.5px] font-bold text-ink-600 mb-1.5">Warna Teks Terpilih</div>
                        <div class="flex flex-wrap gap-1.5 mb-2">
                            <template x-for="c in ['#0B3B21','#0F6A36','#000000','#141A17','#526058','#1D4ED8','#9A6B12','#B42318']" :key="c">
                                <button type="button" class="ws-swatch" :style="'background:' + c" @mousedown.prevent @click="terapkanWarnaTeksKop(c)"></button>
                            </template>
                        </div>
                        <label class="flex items-center justify-between text-[11px] text-ink-600">
                            <span>Kustom:</span>
                            <input type="color" x-model="warnaTeksTerpilih" @input="terapkanWarnaTeksKop($event.target.value)" class="w-8 h-6 border-0 bg-transparent cursor-pointer">
                        </label>
                    </div>
                </div>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" title="Rata Kiri" @mousedown.prevent @click="execKop('justifyLeft')">Kiri</button>
                <button type="button" class="ws-tbtn" title="Rata Tengah" @mousedown.prevent @click="execKop('justifyCenter')">Tengah</button>
                <button type="button" class="ws-tbtn" title="Rata Kanan" @mousedown.prevent @click="execKop('justifyRight')">Kanan</button>

                <button type="button" class="ws-tbtn bahaya" title="Hapus seluruh kotak atau tabel tempelan di dalam area Kop" @mousedown.prevent @click="hapusKotakTabelKop()">Hapus Kotak/Tabel</button>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" :class="{ aktif: form.tampilkan_kop }"
                        @click="form.tampilkan_kop = !form.tampilkan_kop; catatRiwayat(); tandaiBerubah()">
                    Kop: <span x-text="form.tampilkan_kop ? 'Aktif' : 'Off'"></span>
                </button>
                <button type="button" class="ws-tbtn" :class="{ aktif: form.tampilkan_bismillah }"
                        @click="form.tampilkan_bismillah = !form.tampilkan_bismillah; catatRiwayat(); tandaiBerubah()">
                    Bismillah: <span x-text="form.tampilkan_bismillah ? 'Aktif' : 'Off'"></span>
                </button>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" @click="$refs.fileLogo.click()">+ Logo (<span x-text="form.kop_aktif.toUpperCase()"></span>)</button>
                <button type="button" class="ws-tbtn" @click="$refs.fileBismillah.click()">+ Bismillah</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.bismillah" x-cloak @click="hapusGambar('bismillah')" title="Hapus Bismillah">&times;</button>
                <button type="button" class="ws-tbtn" @click="$refs.fileStempel.click()">+ Stempel</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.stempel" x-cloak @click="hapusGambar('stempel')" title="Hapus Stempel">&times;</button>
                <button type="button" class="ws-tbtn" @click="$refs.fileTtdKetua.click()">+ TTD Ketua</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.ttd_ketua" x-cloak @click="hapusGambar('ttd_ketua')" title="Hapus TTD Ketua">&times;</button>
                <button type="button" class="ws-tbtn" @click="$refs.fileTtdSekretaris.click()">+ TTD Sekretaris</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.ttd_sekretaris" x-cloak @click="hapusGambar('ttd_sekretaris')" title="Hapus TTD Sekretaris">&times;</button>
            </div>

            {{-- SUB-TOOLBAR KONTEKSTUAL ALAT GAMBAR (GESER BEBAS X/Y + LAYER + RESIZE MANUAL L x T PX) --}}
            <div x-show="asetTerpilih" x-cloak class="ws-ctx-bar">
                <span class="font-bold uppercase tracking-wider">Alat Gambar (<span x-text="labelAsetTerpilih"></span>):</span>
                <label class="flex items-center gap-1 font-semibold">
                    <span>L:</span>
                    <input type="number" min="28" max="520" x-model.number="dimAktifW" @input="ubahDimensiDariBar('w')" @change="catatRiwayat()" class="ws-ctx-input">
                    <input type="range" min="28" max="480" step="2" x-model.number="dimAktifW" @input="ubahDimensiDariBar('w')" @change="catatRiwayat()" style="width: 78px;">
                </label>
                <label class="flex items-center gap-1 font-semibold">
                    <span>T:</span>
                    <input type="number" min="24" max="320" x-model.number="dimAktifH" @input="ubahDimensiDariBar('h')" @change="catatRiwayat()" class="ws-ctx-input">
                </label>
                <span class="ws-sep"></span>
                <label class="flex items-center gap-1 font-semibold" title="Geser horizontal (tarik langsung dengan mouse atau ubah angka X)">
                    <span>X:</span>
                    <input type="number" min="-300" max="540" x-model.number="posAktifX" @input="ubahPosisiDariBar()" @change="catatRiwayat()" class="ws-ctx-input">
                </label>
                <label class="flex items-center gap-1 font-semibold" title="Geser vertikal (tarik langsung dengan mouse atau ubah angka Y)">
                    <span>Y:</span>
                    <input type="number" min="-160" max="280" x-model.number="posAktifY" @input="ubahPosisiDariBar()" @change="catatRiwayat()" class="ws-ctx-input">
                </label>
                <button type="button" x-show="asetTerpilih === 'logo' || asetTerpilih === 'bismillah'" :class="{ 'aktif-ctx': posAktifZ === 1 }" @mousedown.prevent @click="toggleLayerAset()" title="Letakkan gambar di belakang atau di depan teks Kop">
                    <span x-text="posAktifZ === 1 ? 'Di Belakang Teks' : 'Di Depan Teks'"></span>
                </button>
                <button type="button" @mousedown.prevent @click="resetPosisiAset()">Reset Posisi</button>
                <span class="ws-sep"></span>
                <button type="button" :class="{ 'aktif-ctx': kunciRasio }" @mousedown.prevent @click="kunciRasio = !kunciRasio">
                    <span x-text="kunciRasio ? 'Rasio: Terkunci' : 'Rasio: Bebas'"></span>
                </button>
                <button type="button" @mousedown.prevent @click="resetUkuranAset()">Reset Ukuran</button>
                <button type="button" @mousedown.prevent @click="triggerUnggahAsetTerpilih()">Ganti Gambar</button>
                <button type="button" x-show="asetTerpilih !== 'logo'" @mousedown.prevent @click="hapusGambar(asetTerpilih)" class="bahaya">Hapus</button>
                <button type="button" @mousedown.prevent @click="batalPilihAset()">Selesai</button>
            </div>
        </header>

        {{-- INPUT FILE TERSEMBUNYI UNTUK UPLOAD ASET GAMBAR --}}
        <input type="file" x-ref="fileLogo" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('logo', $event)">
        <input type="file" x-ref="fileBismillah" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('bismillah', $event)">
        <input type="file" x-ref="fileStempel" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('stempel', $event)">
        <input type="file" x-ref="fileTtdKetua" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('ttd_ketua', $event)">
        <input type="file" x-ref="fileTtdSekretaris" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('ttd_sekretaris', $event)">

        {{-- ================= 3-PANE STUDIO BODY ================= --}}
        <div class="ws-body">
            {{-- PANE 1 (KIRI): OUTLINE HEADER & FOOTER --}}
            <aside class="ws-outline" :class="{ collapsed: sidebarLipat }">
                <div class="ws-outline-scroll" x-show="! sidebarLipat">
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-70 px-2 mb-2">Struktur Header</div>

                    <div class="mb-2 px-2 py-1.5 rounded bg-canvas border border-line-200 text-[11px] font-semibold">
                        Kop aktif: <strong class="text-hmi-800" x-text="form.kop_aktif === 'pa' ? 'Bidang PA' : 'BPL'"></strong>
                    </div>

                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'kop' }" @click="bagianAktif = 'kop'; scrollKe('hf-kop')">
                        <span>1. Kop Surat</span>
                        <span class="text-[10px] text-hmi-700" x-text="form.tampilkan_kop ? 'Aktif' : 'Off'"></span>
                    </button>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'bismillah' }" @click="bagianAktif = 'bismillah'; scrollKe('hf-bismillah')">
                        <span>2. Bismillah</span>
                        <span class="text-[10px] text-hmi-700" x-text="previewImg.bismillah ? 'PNG' : (form.tampilkan_bismillah ? 'Teks' : 'Off')"></span>
                    </button>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'salam' }" @click="bagianAktif = 'salam'; scrollKe('hf-salam')">
                        <span>3. Salam &amp; Kota</span>
                    </button>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'ttd' }" @click="bagianAktif = 'ttd'; scrollKe('hf-ttd')">
                        <span>4. Stempel &amp; TTD</span>
                        <span class="text-[10px] text-hmi-700" x-text="(previewImg.stempel ? 1 : 0) + (previewImg.ttd_ketua ? 1 : 0) + (previewImg.ttd_sekretaris ? 1 : 0) + '/3'"></span>
                    </button>

                    <div class="mt-3 pt-3 border-t border-line-200 space-y-1">
                        <div class="text-[10px] font-bold uppercase tracking-wider opacity-70 px-2 mb-1">Editor Dokumen</div>
                        @foreach(['sk_mot' => 'SK MoT', 'sk_screener' => 'SK Screener', 'surat_mandat' => 'Surat Mandat', 'berita_acara' => 'Berita Acara'] as $jk => $jl)
                            <a href="{{ route('workspace.editor', ['jenis' => $jk]) }}"
                               class="block px-2 py-1.5 rounded text-xs hover:bg-hmi-50 hover:text-hmi-900 font-semibold">
                                {{ $jl }} &rarr;
                            </a>
                        @endforeach
                        <a href="{{ route('workspace.index', ['tampilan' => 'kop_surat']) }}"
                           class="block px-2 py-1.5 rounded text-xs text-hmi-700 hover:bg-hmi-50 font-semibold">
                            Tab Kop Surat (PA &amp; BPL) &rarr;
                        </a>
                    </div>
                </div>

                <div class="ws-outline-footer">
                    <span x-show="! sidebarLipat" class="truncate"
                          :class="statusSimpan === 'tersimpan' ? 'text-hmi-700' : (statusSimpan === 'menyimpan' ? 'text-gold-700' : 'opacity-75')"
                          x-text="labelStatusSimpan"></span>
                    <button type="button" @click="sidebarLipat = !sidebarLipat"
                            class="px-1.5 py-0.5 rounded hover:bg-canvas cursor-pointer"
                            x-text="sidebarLipat ? '&rsaquo;' : '&lsaquo;'"></button>
                </div>
            </aside>

            {{-- PANE 2 (TENGAH): KANVAS RICH-TEXT BEBAS KOTAK + GARIS KOP MANUAL + 6-HANDLE RESIZE --}}
            <main class="ws-word-pane" x-show="pageView !== 'preview'" :style="pageView === 'editor' ? 'flex: 1 1 100%; border-right: 0;' : ''">
                <div x-show="pageView === 'editor'" x-cloak class="max-w-2xl mx-auto mb-3 flex items-center justify-between gap-2 text-xs">
                    <span class="font-semibold opacity-80">Mode Editor Header (<span x-text="form.kop_aktif === 'pa' ? 'Kop PA' : 'Kop BPL'"></span>)</span>
                    <div class="flex gap-1">
                        <button type="button" @click="pageView = 'split'" class="px-2.5 py-1 rounded border border-line-300 bg-white text-ink-950 font-semibold cursor-pointer">Split View</button>
                        <button type="button" @click="pageView = 'preview'" class="px-2.5 py-1 rounded border border-line-300 bg-white text-ink-950 font-semibold cursor-pointer">Pratinjau Penuh</button>
                    </div>
                </div>

                @if(session('sukses'))
                    <div class="max-w-2xl mx-auto mb-3 rounded bg-hmi-50 border border-hmi-200 text-hmi-900 px-3.5 py-2 text-xs font-semibold">
                        {{ session('sukses') }}
                    </div>
                @endif
                <div x-show="pesanInfo" x-cloak class="max-w-2xl mx-auto mb-3 rounded bg-hmi-50 border border-hmi-200 text-hmi-900 px-3.5 py-2 text-xs font-semibold flex items-center justify-between gap-2">
                    <span x-text="pesanInfo"></span>
                    <button type="button" @click="pesanInfo = ''" class="font-bold cursor-pointer">&times;</button>
                </div>
                <div x-show="pesanGalat" x-cloak class="max-w-2xl mx-auto mb-3 rounded bg-danger-50 border border-danger-200 text-danger-700 px-3.5 py-2 text-xs font-semibold" x-text="pesanGalat"></div>

                {{-- PENGGARIS HORIZONTAL INTERAKTIF (RULER) --}}
                <div x-show="tampilRuler" x-cloak class="ws-ruler-wrap" x-ref="rulerBar" title="Penggaris Kertas: seret segitiga untuk menggeser indent baris teks Kop yang dipilih">
                    <div class="ws-ruler-margin" style="left: 0;" :style="'width:' + rulerMetrics.leftMarginPx + 'px;'"></div>
                    <div class="ws-ruler-margin" style="right: 0;" :style="'width:' + rulerMetrics.rightMarginPx + 'px;'"></div>
                    <template x-for="tk in rulerTicks" :key="tk.id">
                        <div>
                            <span class="ws-ruler-tick" :style="'left:' + tk.leftPx + 'px; height:' + tk.h + 'px;'"></span>
                            <span x-show="tk.label !== ''" class="ws-ruler-num" :style="'left:' + tk.leftPx + 'px;'" x-text="tk.label"></span>
                        </div>
                    </template>
                    <div class="ws-ruler-marker first-line" :style="'left:' + rulerMetrics.firstLinePx + 'px;'" title="First Line Indent" @mousedown.prevent.stop="mulaiSeretRuler($event, 'firstLine')"></div>
                    <div class="ws-ruler-marker left-indent" :style="'left:' + rulerMetrics.leftIndentPx + 'px;'" title="Left Indent" @mousedown.prevent.stop="mulaiSeretRuler($event, 'left')"></div>
                    <div class="ws-ruler-marker right-indent" :style="'left:' + rulerMetrics.rightIndentPx + 'px;'" title="Right Indent" @mousedown.prevent.stop="mulaiSeretRuler($event, 'right')"></div>
                </div>

                <div class="ws-word-sheet" x-ref="wordSheet" :style="gayaKanvasSheet" @click.self="batalPilihAset()">
                    {{-- 6-HANDLE KOTAK RESIZE GAMBAR MANUAL --}}
                    <div x-show="asetTerpilih" x-cloak class="ws-resize-box"
                         :style="'left:' + kotakResize.left + 'px; top:' + kotakResize.top + 'px; width:' + kotakResize.width + 'px; height:' + kotakResize.height + 'px;'">
                        <span class="ws-rhandle nw" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeAset($event, 'nw')"></span>
                        <span class="ws-rhandle ne" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeAset($event, 'ne')"></span>
                        <span class="ws-rhandle sw" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeAset($event, 'sw')"></span>
                        <span class="ws-rhandle se" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeAset($event, 'se')"></span>
                        <span class="ws-rhandle e"  title="Tarik lebar secara bebas" @mousedown.prevent.stop="mulaiResizeAset($event, 'e')"></span>
                        <span class="ws-rhandle s"  title="Tarik tinggi secara bebas" @mousedown.prevent.stop="mulaiResizeAset($event, 's')"></span>
                    </div>

                    {{-- BAGIAN 1: KOP SURAT POLOSAN TANPA KOTAK + LOGO BEBAS GESER + GARIS KOP MANUAL --}}
                    <div id="hf-kop" @click="bagianAktif = 'kop'">
                        <div x-show="form.tampilkan_kop" class="a4-kop" style="margin-bottom: 10px;">
                            <div class="a4-kop-row">
                                <div class="shrink-0 flex flex-col items-center">
                                    <template x-if="previewImg.logo">
                                        <img :src="previewImg.logo" alt="Logo" x-ref="imgLogo"
                                             class="ws-resizable-img" :class="{ selected: asetTerpilih === 'logo' }"
                                             :style="'position: relative; left:' + form.logo_x + 'px; top:' + form.logo_y + 'px; z-index:' + form.logo_z + '; width:' + form.logo_width + 'px; height:' + form.logo_height + 'px;'"
                                             @mousedown.prevent.stop="mulaiGeserAset($event, 'logo', $event.target)"
                                             @click.stop="pilihAset('logo', $event.target)"
                                             title="Tarik untuk memindahkan posisi Logo secara bebas, atau klik untuk mengatur ukuran">
                                    </template>
                                    <template x-if="!previewImg.logo">
                                        <button type="button" @click="$refs.fileLogo.click()" class="px-2 py-3 rounded border border-dashed border-line-300 text-[10px] text-hmi-700 font-semibold cursor-pointer">+ Logo</button>
                                    </template>
                                </div>

                                {{-- KANVAS RICH-TEXT POLOSAN TANPA KOTAK (BLOK KATA/BARIS MANA SAJA UNTUK UBAH UKURAN/FONT/WARNA!) --}}
                                <div class="flex-1 min-w-0">
                                    <div x-ref="kopEditor"
                                         contenteditable="true"
                                         spellcheck="false"
                                         class="ws-kop-editor"
                                         :style="'font-family:' + fontHeaderCss"
                                         @input="onKetikKop()"
                                         @keyup="simpanSeleksiKop()"
                                         @mouseup="simpanSeleksiKop()"></div>
                                </div>
                                <div :style="'width:' + Math.min(20, form.logo_width) + 'px; flex-shrink: 0;'"></div>
                            </div>

                            {{-- GARIS PEMBATAS KOP (KLIK LANGSUNG UNTUK MEMBUKA PANEL PENGATURAN GARIS MANUAL!) --}}
                            <div class="ws-garis-kop-click" @click.stop="menuAktif = 'garisKop'" title="Klik garis ini untuk mengubah gaya, ketebalan, warna, posisi kiri, atau panjang garis kop">
                                <div x-show="form.garis_gaya !== 'tanpa'" x-html="garisKopHtml"></div>
                                <div x-show="form.garis_gaya === 'tanpa'" x-cloak class="text-center text-[10px] text-ink-500 border border-dashed border-line-300 py-0.5 rounded" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                                    Garis Kop disembunyikan &mdash; klik untuk mengaktifkan kembali
                                </div>
                            </div>
                        </div>

                        <div x-show="! form.tampilkan_kop" x-cloak class="p-3 rounded border border-dashed border-line-300 text-center text-xs text-ink-500 mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            Kop Surat disembunyikan (aktifkan kembali lewat tombol <strong>Kop</strong> di toolbar atas).
                        </div>
                    </div>

                    {{-- BAGIAN 2: KALIGRAFI BISMILLAH (BEBAS GESER & RESIZE MANUAL TANPA KOTAK) --}}
                    <div id="hf-bismillah" @click="bagianAktif = 'bismillah'" class="mt-2">
                        <div x-show="form.tampilkan_bismillah" class="ws-drop-slot" :class="{ kosong: !previewImg.bismillah }">
                            <template x-if="previewImg.bismillah">
                                <img :src="previewImg.bismillah" alt="Bismillah" x-ref="imgBismillah"
                                     class="ws-resizable-img" :class="{ selected: asetTerpilih === 'bismillah' }"
                                     :style="'position: relative; left:' + form.bismillah_x + 'px; top:' + form.bismillah_y + 'px; z-index:' + form.bismillah_z + '; width:' + form.bismillah_width + 'px; height:' + (form.bismillah_height > 0 ? form.bismillah_height + 'px' : 'auto') + ';'"
                                     @mousedown.prevent.stop="mulaiGeserAset($event, 'bismillah', $event.target)"
                                     @click.stop="pilihAset('bismillah', $event.target)"
                                     title="Tarik untuk memindahkan posisi Bismillah secara bebas, atau klik untuk mengubah ukuran">
                            </template>
                            <template x-if="! previewImg.bismillah">
                                <button type="button" @click="$refs.fileBismillah.click()" class="text-center cursor-pointer bg-transparent border-0">
                                    <div style="font-size: 13px; font-style: italic; font-weight: 700;">Bismillahirrahmanirrahim</div>
                                    <div class="text-[10.5px] text-hmi-700 mt-0.5" style="font-family: 'Plus Jakarta Sans', sans-serif;">Unggah Kaligrafi Bismillah (PNG/JPG)</div>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- AREA ISI DOKUMEN --}}
                    <div class="ws-mid-placeholder">
                        Isi Dokumen (SK MoT / SK Screener / Surat Mandat / Berita Acara) diedit pada masing-masing editor. Hanya Header di atas yang terkunci.
                    </div>

                    {{-- BAGIAN 3: SALAM PENUTUP, TEMPAT DEFAULT, & INSTANSI PENANDATANGAN --}}
                    <div id="hf-salam" @click="bagianAktif = 'salam'">
                        <div class="mb-2">
                            <input type="text" x-model="form.salam_penutup" @input="tandaiBerubah()"
                                   class="ws-inline-field" style="font-style: italic; font-weight: 700; width: 260px;" placeholder="Billahittaufiq wal hidayah">
                        </div>

                        <div class="flex justify-end mb-3">
                            <table style="border-collapse: collapse; font-size: 11.5px; width: 270px;">
                                <tr>
                                    <td style="width: 96px;">Ditetapkan di</td>
                                    <td style="width: 10px;">:</td>
                                    <td>
                                        <input type="text" x-model="form.tempat_default" @input="tandaiBerubah()"
                                               class="ws-inline-field" style="padding: 1px 4px;" placeholder="Bekasi">
                                    </td>
                                </tr>
                                <tr>
                                    <td>Pada Tanggal</td>
                                    <td>:</td>
                                    <td style="color: #617068; padding: 1px 4px;"><u>[Tanggal Hijriah per dokumen]</u></td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td></td>
                                    <td style="color: #617068; padding: 2px 4px 0;">[Tanggal Masehi per dokumen]</td>
                                </tr>
                            </table>
                        </div>

                        <div class="text-center mb-3">
                            <div style="font-weight: 700; font-size: 11.5px;">PENGURUS</div>
                            <textarea rows="2" x-model="form.penandatangan_instansi" @input="tandaiBerubah()"
                                      class="ws-inline-field" style="text-align: center; font-weight: 700; font-size: 11.5px; resize: none; line-height: 1.35;" placeholder="BADAN PENGELOLA LATIHAN HMI CABANG (P) KABUPATEN BEKASI"></textarea>
                        </div>
                    </div>

                    {{-- BAGIAN 4: STEMPEL & TTD PENGURUS (BEBAS GESER & RESIZE MANUAL TANPA KOTAK) --}}
                    <div id="hf-ttd" @click="bagianAktif = 'ttd'">
                        <div class="grid grid-cols-3 gap-3 items-end mb-2">
                            <div class="ws-drop-slot" :class="{ kosong: !previewImg.ttd_ketua }">
                                <template x-if="previewImg.ttd_ketua">
                                    <img :src="previewImg.ttd_ketua" alt="TTD Ketua" x-ref="imgTtdKetua"
                                         class="ws-resizable-img" :class="{ selected: asetTerpilih === 'ttd_ketua' }"
                                         :style="'position: relative; left:' + form.ttd_ketua_x + 'px; top:' + form.ttd_ketua_y + 'px; z-index: 6; width:' + form.ttd_ketua_width + 'px; height:' + form.ttd_height + 'px;'"
                                         @mousedown.prevent.stop="mulaiGeserAset($event, 'ttd_ketua', $event.target)"
                                         @click.stop="pilihAset('ttd_ketua', $event.target)"
                                         title="Tarik untuk memindahkan posisi TTD Ketua secara bebas">
                                </template>
                                <template x-if="! previewImg.ttd_ketua">
                                    <button type="button" @click="$refs.fileTtdKetua.click()" class="text-[11px] font-semibold text-hmi-800 text-center bg-transparent border-0 cursor-pointer" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ TTD Ketua</button>
                                </template>
                            </div>

                            <div class="ws-drop-slot" :class="{ kosong: !previewImg.stempel }">
                                <template x-if="previewImg.stempel">
                                    <img :src="previewImg.stempel" alt="Stempel" x-ref="imgStempel"
                                         class="ws-resizable-img" :class="{ selected: asetTerpilih === 'stempel' }"
                                         :style="'position: relative; left:' + form.stempel_x + 'px; top:' + form.stempel_y + 'px; z-index: 6; width:' + form.stempel_width + 'px; height:' + (form.stempel_height > 0 ? form.stempel_height + 'px' : 'auto') + ';'"
                                         @mousedown.prevent.stop="mulaiGeserAset($event, 'stempel', $event.target)"
                                         @click.stop="pilihAset('stempel', $event.target)"
                                         title="Tarik untuk memindahkan posisi Stempel secara bebas">
                                </template>
                                <template x-if="! previewImg.stempel">
                                    <button type="button" @click="$refs.fileStempel.click()" class="text-[11px] font-semibold text-gold-700 text-center bg-transparent border-0 cursor-pointer" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ Stempel</button>
                                </template>
                            </div>

                            <div class="ws-drop-slot" :class="{ kosong: !previewImg.ttd_sekretaris }">
                                <template x-if="previewImg.ttd_sekretaris">
                                    <img :src="previewImg.ttd_sekretaris" alt="TTD Sekretaris" x-ref="imgTtdSekretaris"
                                         class="ws-resizable-img" :class="{ selected: asetTerpilih === 'ttd_sekretaris' }"
                                         :style="'position: relative; left:' + form.ttd_sekretaris_x + 'px; top:' + form.ttd_sekretaris_y + 'px; z-index: 6; width:' + form.ttd_sekretaris_width + 'px; height:' + form.ttd_height + 'px;'"
                                         @mousedown.prevent.stop="mulaiGeserAset($event, 'ttd_sekretaris', $event.target)"
                                         @click.stop="pilihAset('ttd_sekretaris', $event.target)"
                                         title="Tarik untuk memindahkan posisi TTD Sekretaris secara bebas">
                                </template>
                                <template x-if="! previewImg.ttd_sekretaris">
                                    <button type="button" @click="$refs.fileTtdSekretaris.click()" class="text-[11px] font-semibold text-hmi-800 text-center bg-transparent border-0 cursor-pointer" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ TTD Sekretaris</button>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-6 text-center">
                            <div>
                                <input type="text" x-model="form.ketua_nama" @input="tandaiBerubah()"
                                       class="ws-inline-field" style="text-align: center; font-weight: 700; text-decoration: underline; font-size: 12px;" placeholder="Nama Ketua Umum">
                                <input type="text" x-model="form.ketua_jabatan" @input="tandaiBerubah()"
                                       class="ws-inline-field" style="text-align: center; font-weight: 700; font-size: 11px;" placeholder="KETUA UMUM">
                            </div>
                            <div>
                                <input type="text" x-model="form.sekretaris_nama" @input="tandaiBerubah()"
                                       class="ws-inline-field" style="text-align: center; font-weight: 700; text-decoration: underline; font-size: 12px;" placeholder="Nama Sekretaris Umum">
                                <input type="text" x-model="form.sekretaris_jabatan" @input="tandaiBerubah()"
                                       class="ws-inline-field" style="text-align: center; font-weight: 700; font-size: 11px;" placeholder="SEKRETARIS UMUM">
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            {{-- PANE 3 (KANAN): LIVE LEGAL / CUSTOM PREVIEW + PAGE VIEW + ZOOM --}}
            <section class="ws-preview-pane" x-show="pageView !== 'editor'" :style="pageView === 'preview' ? 'flex: 1 1 100%;' : ''">
                <div class="ws-preview-bar">
                    <div class="flex items-center gap-1.5 text-xs flex-wrap">
                        <span class="font-semibold opacity-75 mr-0.5">Pratinjau:</span>
                        <button type="button" @click="contoh = 'sk'" class="px-2 py-0.5 rounded text-[11px] font-semibold cursor-pointer"
                                :class="contoh === 'sk' ? 'bg-hmi-700 text-white' : 'border border-line-300 bg-white text-ink-800'">SK MoT</button>
                        <button type="button" @click="contoh = 'mandat'" class="px-2 py-0.5 rounded text-[11px] font-semibold cursor-pointer"
                                :class="contoh === 'mandat' ? 'bg-hmi-700 text-white' : 'border border-line-300 bg-white text-ink-800'">Mandat</button>
                        <button type="button" @click="contoh = 'ba'" class="px-2 py-0.5 rounded text-[11px] font-semibold cursor-pointer"
                                :class="contoh === 'ba' ? 'bg-hmi-700 text-white' : 'border border-line-300 bg-white text-ink-800'">BA</button>

                        <span class="mx-1 opacity-40">|</span>
                        <button type="button" @click="pageView = 'split'" class="px-2 py-0.5 rounded text-[11px] font-semibold cursor-pointer"
                                :class="pageView === 'split' ? 'bg-hmi-700 text-white' : 'border border-line-300 bg-white text-ink-800'">Split</button>
                        <button type="button" @click="pageView = 'editor'" class="px-2 py-0.5 rounded text-[11px] font-semibold cursor-pointer"
                                :class="pageView === 'editor' ? 'bg-hmi-700 text-white' : 'border border-line-300 bg-white text-ink-800'">Editor</button>
                        <button type="button" @click="pageView = 'preview'" class="px-2 py-0.5 rounded text-[11px] font-semibold cursor-pointer"
                                :class="pageView === 'preview' ? 'bg-hmi-700 text-white' : 'border border-line-300 bg-white text-ink-800'">Pratinjau</button>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0 font-mono text-xs">
                        <span class="px-2 py-0.5 rounded bg-canvas border border-line-300 text-ink-800 text-[10.5px] font-bold" x-text="labelKertas"></span>
                        <button type="button" @click="zoom = Math.max(50, zoom - 10)" class="px-2 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-bold cursor-pointer">&minus;</button>
                        <span class="w-10 text-center font-semibold" x-text="zoom + '%'"></span>
                        <button type="button" @click="zoom = Math.min(130, zoom + 10)" class="px-2 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-bold cursor-pointer">+</button>
                        <button type="button" @click="zoom = 100" class="px-1.5 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-semibold text-[10.5px] cursor-pointer">100%</button>
                    </div>
                </div>

                <div class="ws-preview-scroll">
                    <div :style="'width:' + Math.round(dimensiPratinjau.w * zoom / 100) + 'px; min-height:' + Math.round(dimensiPratinjau.h * zoom / 100) + 'px;'">
                    <div class="a4-scale-wrap" :style="'width:' + dimensiPratinjau.w + 'px; transform: scale(' + (zoom / 100) + ');'">
                        <div class="a4-page" :style="gayaHalamanPratinjau">
                            {{-- LIVE HEADER RICH-TEXT + LOGO BEBAS POSISI + GARIS KOP MANUAL --}}
                            <div x-show="form.tampilkan_kop" class="a4-kop" :style="'font-family:' + fontHeaderCss">
                                <div class="a4-kop-row">
                                    <template x-if="previewImg.logo">
                                        <img :src="previewImg.logo" alt="Logo"
                                             :style="'position: relative; left:' + form.logo_x + 'px; top:' + form.logo_y + 'px; z-index:' + form.logo_z + '; width:' + form.logo_width + 'px; height:' + form.logo_height + 'px; object-fit: contain; flex-shrink: 0;'">
                                    </template>
                                    <div class="flex-1 a4-kop-rich" style="position: relative; z-index: 5;" :style="'font-family:' + fontHeaderCss" x-html="form.kop_html"></div>
                                    <div :style="'width:' + Math.min(20, form.logo_width) + 'px; flex-shrink: 0;'"></div>
                                </div>
                                <div x-show="form.garis_gaya !== 'tanpa'" x-html="garisKopHtml"></div>
                            </div>

                            <div x-show="form.tampilkan_bismillah && contoh !== 'ba'" style="text-align: center; margin: 6px 0 10px;">
                                <template x-if="previewImg.bismillah">
                                    <img :src="previewImg.bismillah" alt="Bismillah"
                                         :style="'position: relative; left:' + form.bismillah_x + 'px; top:' + form.bismillah_y + 'px; z-index:' + form.bismillah_z + '; width:' + form.bismillah_width + 'px; height:' + (form.bismillah_height > 0 ? form.bismillah_height + 'px' : 'auto') + '; margin: 0 auto; object-fit: contain;'">
                                </template>
                                <template x-if="! previewImg.bismillah">
                                    <div style="font-size: 13px; font-style: italic; font-weight: 700;">Bismillahirrahmanirrahim</div>
                                </template>
                            </div>

                            {{-- CONTOH ISI TENGAH --}}
                            <div style="opacity: 0.72;">
                                <template x-if="contoh === 'sk'">
                                    <div>
                                        <p style="text-align: center; font-weight: 700; letter-spacing: 2px; font-size: 13.5px; margin: 0 0 2px;">SURAT KEPUTUSAN</p>
                                        <p style="text-align: center; font-weight: 700; margin: 0 0 4px;" x-text="'PENGURUS ' + (form.penandatangan_instansi || '')"></p>
                                        <p style="text-align: center; margin: 0 0 8px;">Nomor : 009/KPTS/A/VII/1446</p>
                                        <p style="text-align: center; margin: 0 0 2px;">Tentang:</p>
                                        <p style="text-align: center; font-weight: 700; margin: 0 0 12px;">PENGESAHAN SUSUNAN MASTER OF TRAINING (MoT) LATIHAN KADER I (LK I)</p>
                                        <p style="text-align: justify; margin: 6px 0;">Dengan senantiasa mengharap rahmat dan ridho Allah SWT, setelah menimbang, mengingat, dan memperhatikan hasil rapat koordinasi, maka diputuskan susunan tim sebagaimana terlampir...</p>
                                    </div>
                                </template>
                                <template x-if="contoh === 'mandat'">
                                    <div>
                                        <p style="text-align: center; font-weight: 700; text-decoration: underline; letter-spacing: 2px; font-size: 13.5px; margin: 0 0 2px;">SURAT MANDAT</p>
                                        <p style="text-align: center; margin: 0 0 12px;">Nomor : 001/A/Sek/I/1448</p>
                                        <p style="text-align: justify; margin: 6px 0;">Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Pengurus HMI Cabang (P) Kabupaten Bekasi dengan ini memberikan mandat kepada kader yang namanya tercantum untuk mengikuti pelatihan...</p>
                                    </div>
                                </template>
                                <template x-if="contoh === 'ba'">
                                    <div>
                                        <p style="text-align: center; font-weight: 700; text-decoration: underline; letter-spacing: 1.5px; font-size: 13.5px; margin: 0 0 10px;">BERITA ACARA KEGIATAN</p>
                                        <p style="text-align: justify; margin: 6px 0;">Telah dilaksanakan kegiatan/rapat perkaderan HMI Cabang (P) Kabupaten Bekasi dengan ringkasan pembahasan, poin penting, dan tindak lanjut sebagaimana tercatat dalam dokumen ini...</p>
                                    </div>
                                </template>
                            </div>

                            {{-- LIVE FOOTER --}}
                            <div style="font-style: italic; font-weight: 700; margin: 18px 0 10px;" x-text="form.salam_penutup || 'Billahittaufiq wal hidayah'"></div>

                            <div class="a4-ttd-wrap">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td style="width: 48%; text-align: left; vertical-align: bottom; padding: 0 12px 0 16px;">
                                            <div style="position: relative; width: 100%; padding-top: 6px;">
                                                <div :style="'min-height:' + (form.ttd_height + 12) + 'px; display:flex; align-items:flex-end; justify-content:flex-start;'">
                                                    <template x-if="previewImg.ttd_ketua">
                                                        <img :src="previewImg.ttd_ketua" alt="TTD Ketua"
                                                             :style="'position: relative; left:' + form.ttd_ketua_x + 'px; top:' + form.ttd_ketua_y + 'px; z-index: 2; width:' + form.ttd_ketua_width + 'px; height:' + form.ttd_height + 'px; object-fit: contain;'">
                                                    </template>
                                                </div>
                                                <div style="position: relative; z-index: 2; font-weight: 700; text-decoration: underline; font-size: 11.5px; margin-top: 4px;" x-text="form.ketua_nama"></div>
                                                <div style="position: relative; z-index: 2; font-weight: 700; font-size: 11px;" x-text="form.ketua_jabatan"></div>
                                            </div>
                                        </td>
                                        <td style="width: 52%; text-align: left; vertical-align: top; padding: 0 6px;">
                                            <table style="width: 100%; border-collapse: collapse; font-size: 11.5px; margin-bottom: 10px;">
                                                <tr>
                                                    <td style="width: 96px;">Ditetapkan di</td>
                                                    <td style="width: 10px;">:</td>
                                                    <td x-text="form.tempat_default || 'Bekasi'"></td>
                                                </tr>
                                                <tr>
                                                    <td>Pada Tanggal</td>
                                                    <td>:</td>
                                                    <td style="padding-bottom: 2px;"><u>24 Rajab 1446 H</u></td>
                                                </tr>
                                                <tr>
                                                    <td></td>
                                                    <td></td>
                                                    <td style="padding-top: 2px;">24 Januari 2025 M</td>
                                                </tr>
                                            </table>

                                            <div style="text-align: left; font-weight: 700; font-size: 11.5px; line-height: 1.35; margin-bottom: 8px;">
                                                PENGURUS<br>
                                                <span x-text="form.penandatangan_instansi"></span>
                                            </div>

                                            <div style="position: relative; width: 100%; padding-top: 6px;">
                                                <template x-if="previewImg.stempel">
                                                    <img :src="previewImg.stempel" alt="Stempel"
                                                         :style="'position: absolute; left:' + (-24 + Number(form.stempel_x || 0)) + 'px; top:' + (-20 + Number(form.stempel_y || 0)) + 'px; width:' + form.stempel_width + 'px; height:' + (form.stempel_height > 0 ? form.stempel_height + 'px' : 'auto') + '; opacity: 0.85; z-index: 1; pointer-events: none; object-fit: contain;'">
                                                </template>
                                                <div :style="'min-height:' + (form.ttd_height + 12) + 'px; display:flex; align-items:flex-end; justify-content:flex-start;'">
                                                    <template x-if="previewImg.ttd_sekretaris">
                                                        <img :src="previewImg.ttd_sekretaris" alt="TTD Sekretaris"
                                                             :style="'position: relative; left:' + form.ttd_sekretaris_x + 'px; top:' + form.ttd_sekretaris_y + 'px; z-index: 2; width:' + form.ttd_sekretaris_width + 'px; height:' + form.ttd_height + 'px; margin-left: 8px; object-fit: contain;'">
                                                    </template>
                                                </div>
                                                <div style="position: relative; z-index: 2; font-weight: 700; text-decoration: underline; font-size: 11.5px; margin-top: 4px;" x-text="form.sekretaris_nama"></div>
                                                <div style="position: relative; z-index: 2; font-weight: 700; font-size: 11px;" x-text="form.sekretaris_jabatan"></div>
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- MODAL LAYOUT & MARGINS PRATINJAU --}}
        <div x-show="modalPageSetup" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPageSetup = false">
            <div @click.stop class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-line-200 pb-2">
                    <h3 class="text-sm font-bold text-ink-950">Layout &amp; Margin Kertas Pratinjau</h3>
                    <button type="button" @click="modalPageSetup = false" class="text-ink-500 font-bold cursor-pointer">&times;</button>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold mb-1">Ukuran Kertas</label>
                        <select x-model="previewLayout.paper_size" class="w-full rounded border border-line-300 px-2.5 py-1.5 text-xs">
                            <option value="legal">Legal (21,59 &times; 35,56 cm / 8,5 &times; 14 in)</option>
                            <option value="a4">A4 (21,0 &times; 29,7 cm)</option>
                            <option value="folio">F4 / Folio (21,5 &times; 33,0 cm)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Orientasi</label>
                        <select x-model="previewLayout.orientation" class="w-full rounded border border-line-300 px-2.5 py-1.5 text-xs">
                            <option value="portrait">Portrait</option>
                            <option value="landscape">Landscape</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <label>Top (mm)<input type="number" step="0.5" min="2" max="60" x-model.number="previewLayout.margin_top" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs"></label>
                    <label>Bottom (mm)<input type="number" step="0.5" min="2" max="60" x-model.number="previewLayout.margin_bottom" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs"></label>
                    <label>Left (mm)<input type="number" step="0.5" min="2" max="60" x-model.number="previewLayout.margin_left" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs"></label>
                    <label>Right (mm)<input type="number" step="0.5" min="2" max="60" x-model.number="previewLayout.margin_right" class="w-full mt-0.5 rounded border border-line-300 px-2 py-1 font-mono text-xs"></label>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-line-200">
                    <button type="button" @click="modalPageSetup = false" class="px-4 py-1.5 rounded bg-hmi-700 text-white font-semibold cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>

        {{-- MODAL PANDUAN --}}
        <div x-show="modalPanduan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPanduan = false">
            <div @click.stop class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs text-ink-600">
                <h3 class="text-sm font-bold text-ink-950">Panduan Studio Header &amp; Preset Footer</h3>
                <ul class="space-y-1.5 list-disc pl-4 leading-relaxed">
                    <li>Area teks Kop Surat bersifat <strong>bebas tanpa kotak/tabel kaku</strong>: blok kata atau baris mana saja (mis. <em>(HMI)</em> atau <em>BADAN PENGELOLA LATIHAN</em>) lalu ubah <strong>Jenis Font</strong>, <strong>Ukuran (px)</strong>, <strong>B/I/U</strong>, <strong>Warna</strong>, atau <strong>Perataan</strong> tanpa memengaruhi baris lain.</li>
                    <li>Klik <strong>Hapus Kotak/Tabel</strong> bila menempelkan teks bertabel dari Word agar bersih kembali.</li>
                    <li>Klik langsung <strong>Garis Kop</strong> di bawah Kop Surat (atau menu <strong>Garis Kop ▾</strong>) untuk mengatur gaya garis <em>Tebal&ndash;Tipis Resmi</em>, ketebalan atas/bawah, warna, posisi kiri, dan panjang garis secara manual.</li>
                    <li>Klik <strong>Logo Kop</strong>, <strong>Bismillah</strong>, <strong>Stempel</strong>, atau <strong>TTD</strong> untuk menarik 6 handle ukuran secara manual.</li>
                </ul>
                <div class="flex justify-end pt-2">
                    <button type="button" @click="modalPanduan = false" class="px-4 py-1.5 rounded bg-hmi-700 text-white text-xs font-semibold cursor-pointer">Mengerti</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.workspaceHeaderFooterStudio = function (cfg) {
            return {
                urlSimpan: cfg.urlSimpan,
                csrf: cfg.csrf,
                kopCache: {
                    bpl: Object.assign({}, cfg.kopBpl || {}),
                    pa: Object.assign({}, cfg.kopPa || {}),
                    komisariat: Object.assign({}, cfg.kopKom || {}),
                },
                form: {
                    kop_aktif: ['pa', 'bpl', 'komisariat'].includes(cfg.kopAktif) ? cfg.kopAktif : 'bpl',
                    kop_html: cfg.hf.kop_html || '',
                    logo_width: Number(cfg.hf.logo_width || 58),
                    logo_height: Number(cfg.hf.logo_height || 58),
                    logo_x: Number(cfg.hf.logo_x ?? 0),
                    logo_y: Number(cfg.hf.logo_y ?? 0),
                    logo_z: Number(cfg.hf.logo_z ?? 10) === 1 ? 1 : 10,
                    garis_gaya: cfg.hf.garis_gaya || 'tebal_tipis',
                    garis_atas_px: Number(cfg.hf.garis_atas_px ?? 3),
                    garis_bawah_px: Number(cfg.hf.garis_bawah_px ?? 1),
                    garis_jarak_px: Number(cfg.hf.garis_jarak_px ?? 2),
                    garis_warna: cfg.hf.garis_warna || '#000000',
                    garis_kiri_px: Number(cfg.hf.garis_kiri_px ?? 0),
                    garis_lebar_pct: Number(cfg.hf.garis_lebar_pct ?? 100),
                    tampilkan_kop: Boolean(cfg.hf.tampilkan_kop),
                    tampilkan_bismillah: Boolean(cfg.hf.tampilkan_bismillah),
                    bismillah_width: Number(cfg.hf.bismillah_width || 200),
                    bismillah_height: Number(cfg.hf.bismillah_height || 0),
                    bismillah_x: Number(cfg.hf.bismillah_x ?? 0),
                    bismillah_y: Number(cfg.hf.bismillah_y ?? 0),
                    bismillah_z: Number(cfg.hf.bismillah_z ?? 10) === 1 ? 1 : 10,
                    header_font_family: cfg.hf.header_font_family || 'sans',
                    header_font_size: Number(cfg.hf.header_font_size || 14),
                    header_color: cfg.hf.header_color || '#0B3B21',
                    salam_penutup: cfg.hf.salam_penutup || 'Billahittaufiq wal hidayah',
                    tempat_default: cfg.hf.tempat_default || 'Kabupaten Bekasi',
                    penandatangan_instansi: cfg.hf.penandatangan_instansi || '',
                    ketua_nama: cfg.hf.ketua_nama || 'KETUA UMUM',
                    ketua_jabatan: cfg.hf.ketua_jabatan || 'KETUA UMUM',
                    sekretaris_nama: cfg.hf.sekretaris_nama || 'SEKRETARIS UMUM',
                    sekretaris_jabatan: cfg.hf.sekretaris_jabatan || 'SEKRETARIS UMUM',
                    stempel_width: Number(cfg.hf.stempel_width || 96),
                    stempel_height: Number(cfg.hf.stempel_height || 0),
                    stempel_x: Number(cfg.hf.stempel_x ?? 0),
                    stempel_y: Number(cfg.hf.stempel_y ?? 0),
                    ttd_ketua_width: Number(cfg.hf.ttd_ketua_width || 135),
                    ttd_ketua_x: Number(cfg.hf.ttd_ketua_x ?? 0),
                    ttd_ketua_y: Number(cfg.hf.ttd_ketua_y ?? 0),
                    ttd_sekretaris_width: Number(cfg.hf.ttd_sekretaris_width || 135),
                    ttd_sekretaris_x: Number(cfg.hf.ttd_sekretaris_x ?? 0),
                    ttd_sekretaris_y: Number(cfg.hf.ttd_sekretaris_y ?? 0),
                    ttd_height: Number(cfg.hf.ttd_height || 62),
                },
                previewImg: {
                    logo: cfg.hf.logo_base64 || null,
                    bismillah: cfg.hf.bismillah_base64 || null,
                    stempel: cfg.hf.stempel_base64 || null,
                    ttd_ketua: cfg.hf.ttd_ketua_base64 || null,
                    ttd_sekretaris: cfg.hf.ttd_sekretaris_base64 || null,
                },
                pendingFiles: { logo: null, bismillah: null, stempel: null, ttd_ketua: null, ttd_sekretaris: null },
                hapusFlags: { logo: false, bismillah: false, stempel: false, ttd_ketua: false, ttd_sekretaris: false },

                // Seleksi Rich-Text Kop & Ruler
                seleksiKop: null,
                blokKopAktif: null,
                warnaTeksTerpilih: '#0B3B21',
                paraKop: { leftPx: 0, rightPx: 0, firstLinePx: 0 },

                riwayat: [],
                posisiRiwayat: -1,
                darkMode: false,
                pageView: 'split',
                tampilRuler: true,
                zoom: 64,
                contoh: 'sk',
                previewLayout: {
                    paper_size: 'legal',
                    orientation: 'portrait',
                    margin_top: 18,
                    margin_right: 20,
                    margin_bottom: 18,
                    margin_left: 20,
                },
                asetTerpilih: '',
                elemenAsetAktif: null,
                dimAktifW: 100,
                dimAktifH: 64,
                posAktifX: 0,
                posAktifY: 0,
                posAktifZ: 10,
                rasioAset: 1,
                kunciRasio: true,
                kotakResize: { left: 0, top: 0, width: 0, height: 0 },

                autoSave: true,
                statusSimpan: 'tersimpan',
                waktuSimpan: '',
                timerAutoSave: null,
                sidebarLipat: false,
                menuAktif: '',
                bagianAktif: 'kop',
                modalPageSetup: false,
                modalPanduan: false,
                pesanInfo: '',
                pesanGalat: '',

                get bisaUndo() { return this.posisiRiwayat > 0; },
                get bisaRedo() { return this.posisiRiwayat >= 0 && this.posisiRiwayat < (this.riwayat.length - 1); },
                get labelKertas() {
                    const d = this.dimensiPratinjau;
                    const nama = this.previewLayout.paper_size === 'a4' ? 'A4' : (this.previewLayout.paper_size === 'folio' ? 'F4' : 'Legal');
                    const wCm = (d.wMm / 10).toFixed(2).replace('.', ',');
                    const hCm = (d.hMm / 10).toFixed(2).replace('.', ',');
                    return `${nama} (${wCm}×${hCm} cm)`;
                },
                get fontHeaderCss() {
                    switch (this.form.header_font_family) {
                        case 'bookman': return "'Bookman Old Style', Georgia, serif";
                        case 'serif': return "Georgia, 'Times New Roman', serif";
                        case 'times': return "'Times New Roman', Times, serif";
                        case 'tahoma': return "Tahoma, Geneva, Verdana, sans-serif";
                        case 'arial': return "Arial, Helvetica, sans-serif";
                        case 'calibri': return "Calibri, 'Segoe UI', Arial, sans-serif";
                        default: return "'Plus Jakarta Sans', system-ui, sans-serif";
                    }
                },
                get garisKopHtml() {
                    const gaya = this.form.garis_gaya || 'tebal_tipis';
                    if (gaya === 'tanpa') return '';
                    const atas = Math.max(1, Math.min(8, Number(this.form.garis_atas_px ?? 3)));
                    const bawah = Math.max(0, Math.min(6, Number(this.form.garis_bawah_px ?? 1)));
                    const jarak = Math.max(1, Math.min(8, Number(this.form.garis_jarak_px ?? 2)));
                    const warna = /^#[0-9a-fA-F]{6}$/.test(String(this.form.garis_warna || '')) ? this.form.garis_warna : '#000000';
                    const kiri = Math.max(0, Math.min(160, Number(this.form.garis_kiri_px ?? 0)));
                    const lebar = Math.max(30, Math.min(100, Number(this.form.garis_lebar_pct ?? 100)));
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
                get labelAsetTerpilih() {
                    const map = { logo: 'Logo Kop', bismillah: 'Bismillah', stempel: 'Stempel', ttd_ketua: 'TTD Ketua', ttd_sekretaris: 'TTD Sekretaris' };
                    return map[this.asetTerpilih] || '';
                },
                get rulerMetrics() {
                    const totalW = 720;
                    const paperWidthMm = this.previewLayout.paper_size === 'a4' ? 210 : (this.previewLayout.paper_size === 'folio' ? 215 : 215.9);
                    const pxPerMm = totalW / paperWidthMm;
                    const leftMarginPx = Math.max(14, Math.min(200, Math.round(Number(this.previewLayout.margin_left || 20) * pxPerMm)));
                    const rightMarginPx = Math.max(14, Math.min(200, Math.round(Number(this.previewLayout.margin_right || 20) * pxPerMm)));
                    const minX = leftMarginPx;
                    const maxX = totalW - rightMarginPx;
                    const leftIndentPx = Math.max(minX, Math.min(maxX - 40, Math.round(minX + this.paraKop.leftPx)));
                    const firstLinePx = Math.max(minX, Math.min(maxX - 40, Math.round(minX + this.paraKop.leftPx + this.paraKop.firstLinePx)));
                    const rightIndentPx = Math.max(leftIndentPx + 40, Math.min(maxX, Math.round(maxX - this.paraKop.rightPx)));
                    return { totalW, pxPerMm, leftMarginPx, rightMarginPx, leftIndentPx, firstLinePx, rightIndentPx };
                },
                get rulerTicks() {
                    const m = this.rulerMetrics;
                    const out = [];
                    const totalMm = m.totalW / m.pxPerMm;
                    let idx = 0;
                    for (let mm = 5; mm < totalMm - 2; mm += 5) {
                        idx++;
                        const major = idx % 2 === 0;
                        out.push({ id: idx, leftPx: Math.round(mm * m.pxPerMm), h: major ? 9 : 4, label: major ? String(idx / 2) : '' });
                    }
                    return out;
                },
                get gayaKanvasSheet() {
                    const m = this.rulerMetrics;
                    const mt = Math.max(18, Math.min(80, Math.round(Number(this.previewLayout.margin_top || 18) * 1.5)));
                    const mb = Math.max(24, Math.min(80, Math.round(Number(this.previewLayout.margin_bottom || 18) * 1.6)));
                    return `padding: ${mt}px ${m.rightMarginPx}px ${mb}px ${m.leftMarginPx}px;`;
                },
                get dimensiPratinjau() {
                    const PX_PER_MM = 96 / 25.4; // 3.7795275591 px/mm (exact 96 DPI = DomPDF)
                    let wMm = 215.9, hMm = 355.6; // Legal: 21,59 x 35,56 cm (8,5 x 14 in)
                    if (this.previewLayout.paper_size === 'a4') { wMm = 210; hMm = 297; }
                    else if (this.previewLayout.paper_size === 'folio') { wMm = 215; hMm = 330; }
                    if (this.previewLayout.orientation === 'landscape') { const t = wMm; wMm = hMm; hMm = t; }
                    return { w: Math.round(wMm * PX_PER_MM), h: Math.round(hMm * PX_PER_MM), wMm, hMm };
                },
                get gayaHalamanPratinjau() {
                    const PX_PER_MM = 96 / 25.4;
                    const d = this.dimensiPratinjau;
                    const mt = Math.round(Math.max(2, Math.min(60, Number(this.previewLayout.margin_top || 18))) * PX_PER_MM);
                    const mr = Math.round(Math.max(2, Math.min(60, Number(this.previewLayout.margin_right || 20))) * PX_PER_MM);
                    const mb = Math.round(Math.max(2, Math.min(60, Number(this.previewLayout.margin_bottom || 18))) * PX_PER_MM);
                    const ml = Math.round(Math.max(2, Math.min(60, Number(this.previewLayout.margin_left || 20))) * PX_PER_MM);
                    return `width:${d.w}px; min-height:${d.h}px; padding:${mt}px ${mr}px ${mb}px ${ml}px;`;
                },
                get labelStatusSimpan() {
                    if (this.statusSimpan === 'menyimpan') return 'Menyimpan...';
                    if (this.statusSimpan === 'belum') return 'Belum disimpan';
                    return this.waktuSimpan ? ('Tersimpan ' + this.waktuSimpan) : 'Sudah tersimpan';
                },

                initStudio() {
                    try { this.darkMode = localStorage.getItem('ws_dark_mode') === '1'; } catch (_) {}
                    if (this.$refs.kopEditor) this.$refs.kopEditor.innerHTML = this.form.kop_html;
                    this.catatRiwayat();
                    window.addEventListener('resize', () => this.updateKotakResize());
                    document.addEventListener('selectionchange', () => this.simpanSeleksiKop());
                },
                toggleMenu(nama) {
                    this.menuAktif = this.menuAktif === nama ? '' : nama;
                },
                toggleDarkMode() {
                    this.darkMode = !this.darkMode;
                    try { localStorage.setItem('ws_dark_mode', this.darkMode ? '1' : '0'); } catch (_) {}
                },

                // ---- Rich-Text Kop Surat (Bebas Kotak/Tabel — Format Tepat pada Teks Terpilih!) ----
                simpanSeleksiKop() {
                    const ed = this.$refs.kopEditor;
                    if (!ed) return;
                    const sel = window.getSelection();
                    if (!sel || sel.rangeCount === 0) return;
                    const r = sel.getRangeAt(0);
                    if (!ed.contains(r.commonAncestorContainer)) return;
                    this.seleksiKop = r.cloneRange();
                    const n = r.startContainer.nodeType === 1 ? r.startContainer : r.startContainer.parentElement;
                    const blk = n ? n.closest('p, div, h1, h2, h3, h4, li') : null;
                    if (blk && blk !== ed && ed.contains(blk)) {
                        this.blokKopAktif = blk;
                        const cs = window.getComputedStyle(blk);
                        this.paraKop.leftPx = Math.max(0, Math.round(parseFloat(cs.marginLeft) || 0));
                        this.paraKop.rightPx = Math.max(0, Math.round(parseFloat(cs.marginRight) || 0));
                        this.paraKop.firstLinePx = Math.round(parseFloat(cs.textIndent) || 0);
                    }
                },
                pulihkanSeleksiKop() {
                    const ed = this.$refs.kopEditor;
                    if (!ed) return false;
                    ed.focus();
                    if (this.seleksiKop && ed.contains(this.seleksiKop.commonAncestorContainer)) {
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(this.seleksiKop);
                        return true;
                    }
                    return false;
                },
                onKetikKop() {
                    if (this.$refs.kopEditor) this.form.kop_html = this.$refs.kopEditor.innerHTML;
                    this.tandaiBerubah();
                },
                execKop(cmd, val = null) {
                    this.catatRiwayat();
                    this.pulihkanSeleksiKop();
                    document.execCommand(cmd, false, val);
                    this.onKetikKop();
                    this.catatRiwayat();
                },
                terapkanFontTeksKop(fontName) {
                    if (!fontName) return;
                    this.catatRiwayat();
                    this.pulihkanSeleksiKop();
                    const sel = window.getSelection();
                    if (!sel || sel.isCollapsed) {
                        if (this.blokKopAktif && this.$refs.kopEditor?.contains(this.blokKopAktif)) {
                            this.blokKopAktif.style.fontFamily = fontName;
                        }
                    } else {
                        document.execCommand('fontName', false, fontName);
                    }
                    this.onKetikKop();
                    this.catatRiwayat();
                },
                terapkanUkuranTeksKop(pxVal) {
                    const px = Number(pxVal);
                    if (!px) return;
                    this.catatRiwayat();
                    this.pulihkanSeleksiKop();
                    const ed = this.$refs.kopEditor;
                    const sel = window.getSelection();
                    if (!sel || sel.isCollapsed) {
                        if (this.blokKopAktif && ed?.contains(this.blokKopAktif)) {
                            this.blokKopAktif.style.fontSize = px + 'px';
                        } else {
                            this.pesanInfo = 'Blok atau klik baris teks pada Kop Surat terlebih dahulu untuk mengubah ukurannya.';
                        }
                        this.onKetikKop();
                        this.catatRiwayat();
                        return;
                    }
                    // Ubah tepat teks terpilih saja (tidak memengaruhi baris lain!)
                    document.execCommand('fontSize', false, '7');
                    if (ed) {
                        ed.querySelectorAll('font[size="7"]').forEach((f) => {
                            const sp = document.createElement('span');
                            sp.style.fontSize = px + 'px';
                            sp.innerHTML = f.innerHTML;
                            f.replaceWith(sp);
                        });
                    }
                    this.onKetikKop();
                    this.catatRiwayat();
                },
                terapkanWarnaTeksKop(warna) {
                    this.warnaTeksTerpilih = warna;
                    this.catatRiwayat();
                    this.pulihkanSeleksiKop();
                    const sel = window.getSelection();
                    if (!sel || sel.isCollapsed) {
                        if (this.blokKopAktif && this.$refs.kopEditor?.contains(this.blokKopAktif)) {
                            this.blokKopAktif.style.color = warna;
                        }
                    } else {
                        document.execCommand('foreColor', false, warna);
                    }
                    this.menuAktif = '';
                    this.onKetikKop();
                    this.catatRiwayat();
                },
                hapusKotakTabelKop() {
                    const ed = this.$refs.kopEditor;
                    if (!ed) return;
                    this.catatRiwayat();
                    let dihapus = 0;
                    // Ubah seluruh table / td / th menjadi paragraf bebas tanpa kotak
                    ed.querySelectorAll('table').forEach((tbl) => {
                        const frag = document.createDocumentFragment();
                        tbl.querySelectorAll('tr').forEach((tr) => {
                            const teks = tr.innerText.trim();
                            if (teks !== '') {
                                const p = document.createElement('p');
                                p.style.textAlign = 'center';
                                p.style.margin = '0 0 2px';
                                p.textContent = teks;
                                frag.appendChild(p);
                            }
                        });
                        tbl.replaceWith(frag);
                        dihapus++;
                    });
                    ed.querySelectorAll('[style*="border"]').forEach((el) => {
                        el.style.border = '';
                        el.style.borderTop = '';
                        el.style.borderBottom = '';
                        el.style.borderLeft = '';
                        el.style.borderRight = '';
                        dihapus++;
                    });
                    this.onKetikKop();
                    this.catatRiwayat();
                    this.pesanInfo = dihapus > 0
                        ? 'Seluruh kotak/tabel pada Kop Surat berhasil dihapus menjadi teks bebas.'
                        : 'Tidak ada kotak atau tabel di dalam area teks Kop Surat.';
                },
                setPresetGarisWord() {
                    this.catatRiwayat();
                    this.form.garis_gaya = 'tebal_tipis';
                    this.form.garis_atas_px = 3;
                    this.form.garis_bawah_px = 1;
                    this.form.garis_jarak_px = 2;
                    this.form.garis_warna = '#000000';
                    this.form.garis_kiri_px = 0;
                    this.form.garis_lebar_pct = 100;
                    this.catatRiwayat();
                    this.tandaiBerubah();
                },
                mulaiSeretRuler(ev, tipe) {
                    const ed = this.$refs.kopEditor;
                    if (!this.$refs.rulerBar || !ed) return;
                    const blk = this.blokKopAktif && ed.contains(this.blokKopAktif) ? this.blokKopAktif : null;
                    if (!blk) {
                        this.pesanInfo = 'Klik terlebih dahulu baris teks Kop Surat yang ingin digeser dengan Penggaris.';
                        return;
                    }
                    this.catatRiwayat();
                    const rect = this.$refs.rulerBar.getBoundingClientRect();
                    const scale = 720 / Math.max(1, rect.width);
                    const onMove = (mEv) => {
                        const x = (mEv.clientX - rect.left) * scale;
                        const m = this.rulerMetrics;
                        const minX = m.leftMarginPx;
                        const maxX = m.totalW - m.rightMarginPx;
                        if (tipe === 'left') {
                            this.paraKop.leftPx = Math.max(0, Math.min(maxX - minX - 60, Math.round(x - minX)));
                            blk.style.marginLeft = this.paraKop.leftPx + 'px';
                        } else if (tipe === 'firstLine') {
                            this.paraKop.firstLinePx = Math.max(-this.paraKop.leftPx, Math.min(maxX - minX - this.paraKop.leftPx - 40, Math.round(x - minX - this.paraKop.leftPx)));
                            blk.style.textIndent = this.paraKop.firstLinePx + 'px';
                        } else if (tipe === 'right') {
                            this.paraKop.rightPx = Math.max(0, Math.min(maxX - minX - 60, Math.round(maxX - x)));
                            blk.style.marginRight = this.paraKop.rightPx + 'px';
                        }
                        this.onKetikKop();
                    };
                    const onUp = () => {
                        window.removeEventListener('mousemove', onMove);
                        window.removeEventListener('mouseup', onUp);
                        this.catatRiwayat();
                    };
                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onUp);
                },

                // ---- Undo / Redo ----
                catatRiwayat() {
                    const snap = JSON.stringify(this.form);
                    if (this.riwayat[this.posisiRiwayat] === snap) return;
                    this.riwayat = this.riwayat.slice(0, this.posisiRiwayat + 1);
                    this.riwayat.push(snap);
                    if (this.riwayat.length > 40) this.riwayat.shift();
                    this.posisiRiwayat = this.riwayat.length - 1;
                },
                undoAksi() {
                    if (this.posisiRiwayat <= 0) return;
                    this.posisiRiwayat--;
                    Object.assign(this.form, JSON.parse(this.riwayat[this.posisiRiwayat]));
                    if (this.$refs.kopEditor) this.$refs.kopEditor.innerHTML = this.form.kop_html;
                    if (this.asetTerpilih) {
                        const pos = this.ambilPosisiAset(this.asetTerpilih);
                        this.posAktifX = pos.x; this.posAktifY = pos.y; this.posAktifZ = pos.z;
                    }
                    this.$nextTick(() => this.updateKotakResize());
                    this.tandaiBerubah();
                },
                redoAksi() {
                    if (this.posisiRiwayat >= this.riwayat.length - 1) return;
                    this.posisiRiwayat++;
                    Object.assign(this.form, JSON.parse(this.riwayat[this.posisiRiwayat]));
                    if (this.$refs.kopEditor) this.$refs.kopEditor.innerHTML = this.form.kop_html;
                    if (this.asetTerpilih) {
                        const pos = this.ambilPosisiAset(this.asetTerpilih);
                        this.posAktifX = pos.x; this.posAktifY = pos.y; this.posAktifZ = pos.z;
                    }
                    this.$nextTick(() => this.updateKotakResize());
                    this.tandaiBerubah();
                },
                onShortcutKeyboard(ev) {
                    const tag = ev.target ? ev.target.tagName : '';
                    const diTeks = tag === 'INPUT' || tag === 'TEXTAREA' || (ev.target && ev.target.isContentEditable);
                    if (!diTeks && this.asetTerpilih && ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(ev.key)) {
                        ev.preventDefault();
                        const step = ev.shiftKey ? 10 : 1;
                        let dx = 0, dy = 0;
                        if (ev.key === 'ArrowLeft') dx = -step;
                        else if (ev.key === 'ArrowRight') dx = step;
                        else if (ev.key === 'ArrowUp') dy = -step;
                        else if (ev.key === 'ArrowDown') dy = step;
                        this.catatRiwayat();
                        this.posAktifX = Number(this.posAktifX || 0) + dx;
                        this.posAktifY = Number(this.posAktifY || 0) + dy;
                        this.terapkanPosisiKeForm(this.asetTerpilih, this.posAktifX, this.posAktifY);
                        return;
                    }
                    if (tag === 'INPUT' || tag === 'TEXTAREA') return;
                    const mod = ev.ctrlKey || ev.metaKey;
                    if (!mod) return;
                    const key = (ev.key || '').toLowerCase();
                    if (key === 'z' && !ev.shiftKey) { ev.preventDefault(); this.undoAksi(); }
                    else if (key === 'y' || (key === 'z' && ev.shiftKey)) { ev.preventDefault(); this.redoAksi(); }
                },

                // ---- Switcher Kop BPL / Kop PA ----
                gantiKopAktif(bidang) {
                    if (this.form.kop_aktif === bidang) return;
                    const lama = this.form.kop_aktif;
                    this.kopCache[lama] = Object.assign({}, this.kopCache[lama], {
                        kop_html: this.form.kop_html,
                        logo_width: this.form.logo_width,
                        logo_height: this.form.logo_height,
                        logo_x: this.form.logo_x,
                        logo_y: this.form.logo_y,
                        logo_z: this.form.logo_z,
                        logo_base64: this.previewImg.logo,
                        garis_gaya: this.form.garis_gaya,
                        garis_atas_px: this.form.garis_atas_px,
                        garis_bawah_px: this.form.garis_bawah_px,
                        garis_jarak_px: this.form.garis_jarak_px,
                        garis_warna: this.form.garis_warna,
                        garis_kiri_px: this.form.garis_kiri_px,
                        garis_lebar_pct: this.form.garis_lebar_pct,
                    });
                    const baru = this.kopCache[bidang] || {};
                    this.form.kop_aktif = bidang;
                    this.form.kop_html = baru.kop_html || '';
                    this.form.logo_width = Number(baru.logo_width || 58);
                    this.form.logo_height = Number(baru.logo_height || 58);
                    this.form.logo_x = Number(baru.logo_x ?? 0);
                    this.form.logo_y = Number(baru.logo_y ?? 0);
                    this.form.logo_z = Number(baru.logo_z ?? 10) === 1 ? 1 : 10;
                    this.form.garis_gaya = baru.garis_gaya || 'tebal_tipis';
                    this.form.garis_atas_px = Number(baru.garis_atas_px ?? 3);
                    this.form.garis_bawah_px = Number(baru.garis_bawah_px ?? 1);
                    this.form.garis_jarak_px = Number(baru.garis_jarak_px ?? 2);
                    this.form.garis_warna = baru.garis_warna || '#000000';
                    this.form.garis_kiri_px = Number(baru.garis_kiri_px ?? 0);
                    this.form.garis_lebar_pct = Number(baru.garis_lebar_pct ?? 100);
                    this.previewImg.logo = baru.logo_base64 || null;
                    this.pendingFiles.logo = null;
                    this.hapusFlags.logo = false;
                    this.seleksiKop = null;
                    this.blokKopAktif = null;
                    if (this.$refs.kopEditor) this.$refs.kopEditor.innerHTML = this.form.kop_html;
                    this.batalPilihAset();
                    this.catatRiwayat();
                },

                // ---- Manual 6-Handle Image Resize & Free Drag Positioning ----
                updateKotakResize() {
                    if (!this.asetTerpilih || !this.elemenAsetAktif || !this.$refs.wordSheet) return;
                    const imgRect = this.elemenAsetAktif.getBoundingClientRect();
                    const sheetRect = this.$refs.wordSheet.getBoundingClientRect();
                    this.kotakResize = {
                        left: Math.round(imgRect.left - sheetRect.left),
                        top: Math.round(imgRect.top - sheetRect.top),
                        width: Math.round(imgRect.width),
                        height: Math.round(imgRect.height),
                    };
                },
                ambilPosisiAset(kunci) {
                    if (kunci === 'logo') return { x: Number(this.form.logo_x || 0), y: Number(this.form.logo_y || 0), z: Number(this.form.logo_z || 10) };
                    if (kunci === 'bismillah') return { x: Number(this.form.bismillah_x || 0), y: Number(this.form.bismillah_y || 0), z: Number(this.form.bismillah_z || 10) };
                    if (kunci === 'stempel') return { x: Number(this.form.stempel_x || 0), y: Number(this.form.stempel_y || 0), z: 6 };
                    if (kunci === 'ttd_ketua') return { x: Number(this.form.ttd_ketua_x || 0), y: Number(this.form.ttd_ketua_y || 0), z: 6 };
                    if (kunci === 'ttd_sekretaris') return { x: Number(this.form.ttd_sekretaris_x || 0), y: Number(this.form.ttd_sekretaris_y || 0), z: 6 };
                    return { x: 0, y: 0, z: 10 };
                },
                terapkanPosisiKeForm(kunci, x, y) {
                    if (kunci === 'logo') {
                        this.form.logo_x = Math.max(-260, Math.min(540, Math.round(x)));
                        this.form.logo_y = Math.max(-140, Math.min(280, Math.round(y)));
                        this.posAktifX = this.form.logo_x;
                        this.posAktifY = this.form.logo_y;
                    } else if (kunci === 'bismillah') {
                        this.form.bismillah_x = Math.max(-300, Math.min(300, Math.round(x)));
                        this.form.bismillah_y = Math.max(-160, Math.min(260, Math.round(y)));
                        this.posAktifX = this.form.bismillah_x;
                        this.posAktifY = this.form.bismillah_y;
                    } else if (kunci === 'stempel') {
                        this.form.stempel_x = Math.max(-260, Math.min(260, Math.round(x)));
                        this.form.stempel_y = Math.max(-160, Math.min(160, Math.round(y)));
                        this.posAktifX = this.form.stempel_x;
                        this.posAktifY = this.form.stempel_y;
                    } else if (kunci === 'ttd_ketua') {
                        this.form.ttd_ketua_x = Math.max(-220, Math.min(220, Math.round(x)));
                        this.form.ttd_ketua_y = Math.max(-140, Math.min(140, Math.round(y)));
                        this.posAktifX = this.form.ttd_ketua_x;
                        this.posAktifY = this.form.ttd_ketua_y;
                    } else if (kunci === 'ttd_sekretaris') {
                        this.form.ttd_sekretaris_x = Math.max(-220, Math.min(220, Math.round(x)));
                        this.form.ttd_sekretaris_y = Math.max(-140, Math.min(140, Math.round(y)));
                        this.posAktifX = this.form.ttd_sekretaris_x;
                        this.posAktifY = this.form.ttd_sekretaris_y;
                    }
                    this.$nextTick(() => this.updateKotakResize());
                    this.tandaiBerubah();
                },
                pilihAset(kunci, imgEl) {
                    this.asetTerpilih = kunci;
                    this.elemenAsetAktif = imgEl;
                    const rect = imgEl.getBoundingClientRect();
                    const w = Math.max(28, Math.round(rect.width || 100));
                    const h = Math.max(24, Math.round(rect.height || 64));
                    this.dimAktifW = w;
                    this.dimAktifH = h;
                    this.rasioAset = w / Math.max(1, h);
                    const pos = this.ambilPosisiAset(kunci);
                    this.posAktifX = pos.x;
                    this.posAktifY = pos.y;
                    this.posAktifZ = pos.z;
                    this.$nextTick(() => this.updateKotakResize());
                },
                mulaiGeserAset(ev, kunci, imgEl) {
                    this.pilihAset(kunci, imgEl);
                    const awal = this.ambilPosisiAset(kunci);
                    const startX = ev.clientX;
                    const startY = ev.clientY;
                    let bergerak = false;

                    const onMove = (mEv) => {
                        const dx = mEv.clientX - startX;
                        const dy = mEv.clientY - startY;
                        if (!bergerak && Math.abs(dx) < 2 && Math.abs(dy) < 2) return;
                        if (!bergerak) {
                            bergerak = true;
                            this.catatRiwayat();
                        }
                        this.terapkanPosisiKeForm(kunci, awal.x + dx, awal.y + dy);
                    };
                    const onUp = () => {
                        window.removeEventListener('mousemove', onMove);
                        window.removeEventListener('mouseup', onUp);
                        if (bergerak) {
                            this.catatRiwayat();
                            this.$nextTick(() => this.updateKotakResize());
                        }
                    };
                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onUp);
                },
                ubahPosisiDariBar() {
                    if (!this.asetTerpilih) return;
                    this.terapkanPosisiKeForm(this.asetTerpilih, Number(this.posAktifX || 0), Number(this.posAktifY || 0));
                },
                toggleLayerAset() {
                    if (this.asetTerpilih !== 'logo' && this.asetTerpilih !== 'bismillah') return;
                    this.catatRiwayat();
                    const nextZ = this.posAktifZ === 1 ? 10 : 1;
                    this.posAktifZ = nextZ;
                    if (this.asetTerpilih === 'logo') this.form.logo_z = nextZ;
                    else if (this.asetTerpilih === 'bismillah') this.form.bismillah_z = nextZ;
                    this.catatRiwayat();
                    this.tandaiBerubah();
                },
                resetPosisiAset() {
                    if (!this.asetTerpilih) return;
                    this.catatRiwayat();
                    this.terapkanPosisiKeForm(this.asetTerpilih, 0, 0);
                    if (this.asetTerpilih === 'logo') { this.form.logo_z = 10; this.posAktifZ = 10; }
                    else if (this.asetTerpilih === 'bismillah') { this.form.bismillah_z = 10; this.posAktifZ = 10; }
                    this.catatRiwayat();
                },
                batalPilihAset() {
                    this.asetTerpilih = '';
                    this.elemenAsetAktif = null;
                },
                terapkanDimensiKeForm(kunci, w, h) {
                    if (kunci === 'logo') {
                        this.form.logo_width = Math.max(28, Math.min(180, Math.round(w)));
                        this.form.logo_height = Math.max(28, Math.min(180, Math.round(h)));
                    } else if (kunci === 'bismillah') {
                        this.form.bismillah_width = Math.max(60, Math.min(520, Math.round(w)));
                        this.form.bismillah_height = Math.max(24, Math.min(260, Math.round(h)));
                    } else if (kunci === 'stempel') {
                        this.form.stempel_width = Math.max(40, Math.min(320, Math.round(w)));
                        this.form.stempel_height = Math.max(40, Math.min(320, Math.round(h)));
                    } else if (kunci === 'ttd_ketua') {
                        this.form.ttd_ketua_width = Math.max(40, Math.min(360, Math.round(w)));
                        this.form.ttd_height = Math.max(24, Math.min(240, Math.round(h)));
                    } else if (kunci === 'ttd_sekretaris') {
                        this.form.ttd_sekretaris_width = Math.max(40, Math.min(360, Math.round(w)));
                        this.form.ttd_height = Math.max(24, Math.min(240, Math.round(h)));
                    }
                    this.$nextTick(() => this.updateKotakResize());
                    this.tandaiBerubah();
                },
                mulaiResizeAset(ev, arah) {
                    if (!this.asetTerpilih || !this.elemenAsetAktif) return;
                    this.catatRiwayat();
                    const rect = this.elemenAsetAktif.getBoundingClientRect();
                    const startX = ev.clientX;
                    const startY = ev.clientY;
                    const startW = Math.max(28, Math.round(rect.width));
                    const startH = Math.max(24, Math.round(rect.height));
                    const ratio = startW / Math.max(1, startH);
                    const proporsional = this.kunciRasio && !ev.shiftKey && arah !== 'e' && arah !== 's';

                    const onMove = (mEv) => {
                        const dx = mEv.clientX - startX;
                        const dy = mEv.clientY - startY;
                        let newW = startW, newH = startH;
                        if (arah === 'e') newW = Math.max(28, Math.min(520, Math.round(startW + dx)));
                        else if (arah === 's') newH = Math.max(24, Math.min(320, Math.round(startH + dy)));
                        else {
                            const dX = (arah === 'nw' || arah === 'sw') ? -dx : dx;
                            const dY = (arah === 'nw' || arah === 'ne') ? -dy : dy;
                            newW = Math.max(28, Math.min(520, Math.round(startW + dX)));
                            newH = proporsional
                                ? Math.max(24, Math.min(320, Math.round(newW / ratio)))
                                : Math.max(24, Math.min(320, Math.round(startH + dY)));
                        }
                        this.dimAktifW = newW;
                        this.dimAktifH = newH;
                        this.rasioAset = newW / Math.max(1, newH);
                        this.terapkanDimensiKeForm(this.asetTerpilih, newW, newH);
                    };
                    const onUp = () => {
                        window.removeEventListener('mousemove', onMove);
                        window.removeEventListener('mouseup', onUp);
                        this.catatRiwayat();
                        this.$nextTick(() => this.updateKotakResize());
                    };
                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onUp);
                },
                ubahDimensiDariBar(sumbu) {
                    if (!this.asetTerpilih) return;
                    let w = Number(this.dimAktifW) || 100;
                    let h = Number(this.dimAktifH) || 64;
                    if (sumbu === 'w' && this.kunciRasio) { h = Math.max(24, Math.round(w / Math.max(0.1, this.rasioAset))); this.dimAktifH = h; }
                    else if (sumbu === 'h' && this.kunciRasio) { w = Math.max(28, Math.round(h * Math.max(0.1, this.rasioAset))); this.dimAktifW = w; }
                    this.terapkanDimensiKeForm(this.asetTerpilih, w, h);
                },
                resetUkuranAset() {
                    if (!this.asetTerpilih) return;
                    this.catatRiwayat();
                    if (this.asetTerpilih === 'logo') { this.form.logo_width = 58; this.form.logo_height = 58; this.dimAktifW = 58; this.dimAktifH = 58; }
                    else if (this.asetTerpilih === 'bismillah') { this.form.bismillah_width = 200; this.form.bismillah_height = 0; this.dimAktifW = 200; this.dimAktifH = 54; }
                    else if (this.asetTerpilih === 'stempel') { this.form.stempel_width = 96; this.form.stempel_height = 0; this.dimAktifW = 96; this.dimAktifH = 96; }
                    else if (this.asetTerpilih === 'ttd_ketua') { this.form.ttd_ketua_width = 135; this.form.ttd_height = 62; this.dimAktifW = 135; this.dimAktifH = 62; }
                    else if (this.asetTerpilih === 'ttd_sekretaris') { this.form.ttd_sekretaris_width = 135; this.form.ttd_height = 62; this.dimAktifW = 135; this.dimAktifH = 62; }
                    this.$nextTick(() => this.updateKotakResize());
                    this.tandaiBerubah();
                },
                triggerUnggahAsetTerpilih() {
                    const map = { logo: this.$refs.fileLogo, bismillah: this.$refs.fileBismillah, stempel: this.$refs.fileStempel, ttd_ketua: this.$refs.fileTtdKetua, ttd_sekretaris: this.$refs.fileTtdSekretaris };
                    if (map[this.asetTerpilih]) map[this.asetTerpilih].click();
                },

                scrollKe(id) {
                    const el = document.getElementById(id);
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                },
                pilihGambar(kunci, ev) {
                    const file = ev.target.files && ev.target.files[0];
                    if (!file) return;
                    this.pendingFiles[kunci] = file;
                    this.hapusFlags[kunci] = false;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.previewImg[kunci] = e.target.result;
                        this.$nextTick(() => this.updateKotakResize());
                    };
                    reader.readAsDataURL(file);
                    this.tandaiBerubah();
                },
                hapusGambar(kunci) {
                    this.previewImg[kunci] = null;
                    this.pendingFiles[kunci] = null;
                    this.hapusFlags[kunci] = true;
                    if (this.asetTerpilih === kunci) this.batalPilihAset();
                    this.tandaiBerubah();
                },
                tandaiBerubah() {
                    this.statusSimpan = 'belum';
                    this.pesanGalat = '';
                    if (this.autoSave) {
                        clearTimeout(this.timerAutoSave);
                        this.timerAutoSave = setTimeout(() => this.simpanAjax(), 1200);
                    }
                },
                async simpanAjax() {
                    this.statusSimpan = 'menyimpan';
                    this.pesanGalat = '';
                    if (this.$refs.kopEditor) this.form.kop_html = this.$refs.kopEditor.innerHTML;
                    try {
                        const fd = new FormData();
                        fd.append('_token', this.csrf);
                        Object.entries(this.form).forEach(([k, v]) => {
                            if (typeof v === 'boolean') fd.append(k, v ? '1' : '0');
                            else fd.append(k, String(v ?? ''));
                        });
                        ['logo', 'bismillah', 'stempel', 'ttd_ketua', 'ttd_sekretaris'].forEach((k) => {
                            if (this.pendingFiles[k]) fd.append(k, this.pendingFiles[k]);
                            if (this.hapusFlags[k]) fd.append('hapus_' + k, '1');
                        });

                        const res = await fetch(this.urlSimpan, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: fd,
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.statusSimpan = 'tersimpan';
                            this.waktuSimpan = data.saved_at || '';
                            this.pendingFiles = { logo: null, bismillah: null, stempel: null, ttd_ketua: null, ttd_sekretaris: null };
                            this.hapusFlags = { logo: false, bismillah: false, stempel: false, ttd_ketua: false, ttd_sekretaris: false };
                        } else {
                            this.statusSimpan = 'belum';
                            this.pesanGalat = 'Gagal menyimpan pengaturan Header. Pastikan data lengkap dan gambar berformat PNG/JPG/WEBP.';
                        }
                    } catch (_) {
                        this.statusSimpan = 'belum';
                        this.pesanGalat = 'Terjadi gangguan koneksi saat menyimpan.';
                    }
                },
                simpanManual() {
                    clearTimeout(this.timerAutoSave);
                    this.simpanAjax();
                },
            };
        };
    </script>
</body>
</html>
