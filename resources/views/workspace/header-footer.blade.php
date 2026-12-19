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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #EAEEEC; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #141A17; }

        .ws-shell { display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .ws-header {
            background: #0B3B21; color: #FFFFFF; padding: 6px 14px 10px;
            border-bottom: 1px solid #082B18; flex-shrink: 0;
        }
        .ws-menubar {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            margin-bottom: 8px; flex-wrap: wrap;
        }
        .ws-menu-btn {
            background: transparent; border: 0; color: rgba(255,255,255,0.92);
            font-size: 12px; font-weight: 600; padding: 5px 8px; border-radius: 6px;
            cursor: pointer; display: inline-flex; align-items: center; gap: 4px;
            text-decoration: none;
        }
        .ws-menu-btn:hover:not(:disabled) { background: rgba(255,255,255,0.14); color: #FFFFFF; }
        .ws-menu-btn:disabled { opacity: 0.4; cursor: not-allowed; }
        .ws-menu-btn.aktif-top { background: rgba(255,255,255,0.22); color: #FFFFFF; }

        .ws-ribbon {
            background: #FFFFFF; color: #141A17; border-radius: 10px;
            padding: 5px 10px; display: flex; align-items: center; gap: 5px;
            flex-wrap: wrap; border: 1px solid #D8E0DC;
        }
        .ws-tbtn {
            height: 28px; padding: 0 8px; border-radius: 6px;
            border: 1px solid transparent; background: transparent; color: #24302A;
            font-size: 11.5px; font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        }
        .ws-tbtn:hover { background: #F0F4F2; border-color: #D8E0DC; }
        .ws-tbtn.aktif { background: #E4F2E9; border-color: #9CCBA9; color: #0B3B21; }
        .ws-tbtn.bahaya { color: #B42318; }
        .ws-tbtn.bahaya:hover { background: #FEF3F2; border-color: #F2B8B5; }
        .ws-select {
            height: 28px; border-radius: 6px; border: 1px solid #D5DDD8;
            background: #F7F9F8; color: #1E2923; font-size: 11.5px; font-weight: 600;
            padding: 0 6px; cursor: pointer; outline: none;
        }
        .ws-select:focus { border-color: #0F6A36; background: #FFFFFF; }
        .ws-sep { width: 1px; height: 20px; background: #DCE3DF; margin: 0 3px; flex-shrink: 0; }
        .ws-swatch {
            width: 18px; height: 18px; border-radius: 4px; border: 1px solid #C5CFC9;
            cursor: pointer; display: inline-block;
        }
        .ws-swatch:hover { transform: scale(1.1); border-color: #0B3B21; }

        /* Contextual Image Resize Bar */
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
            width: 56px; padding: 2px 5px; border-radius: 4px; border: 1px solid #B7D8C2;
            background: #FFFFFF; color: #141A17; font-family: 'IBM Plex Mono', monospace; font-size: 11px;
        }

        .ws-body { display: flex; flex: 1; min-height: 0; overflow: hidden; }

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

        /* Penggaris Horizontal (Ruler) */
        .ws-ruler-wrap {
            max-width: 720px; margin: 0 auto 8px; background: #FFFFFF;
            border: 1px solid #CFD8D3; border-radius: 5px; height: 26px;
            position: relative; user-select: none; overflow: hidden;
            font-family: 'IBM Plex Mono', monospace;
        }
        .ws-ruler-margin { position: absolute; top: 0; bottom: 0; background: #E3EAE6; pointer-events: none; z-index: 1; }
        .ws-ruler-tick { position: absolute; bottom: 0; width: 1px; background: #96A69D; z-index: 2; }
        .ws-ruler-num { position: absolute; top: 2px; transform: translateX(-50%); font-size: 9px; color: #526058; font-weight: 600; z-index: 2; }

        /* Center Pane: Kanvas Edit Langsung Header & Footer di Atas Kertas */
        .ws-word-pane {
            flex: 1 1 50%; background: #F5F7F6; border-right: 1px solid #D8E0DC;
            overflow-y: auto; padding: 20px 24px 60px; min-width: 0;
        }
        .ws-word-sheet {
            max-width: 720px; margin: 0 auto; background: #FFFFFF;
            border: 1px solid #D5DDD8; border-radius: 6px;
            padding: 34px 42px 38px; position: relative;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 12.5px; line-height: 1.5; color: #141A17;
        }
        .ws-inline-field {
            width: 100%; border: 1px dashed transparent; background: transparent;
            color: inherit; font: inherit; text-align: inherit;
            padding: 2px 6px; border-radius: 4px; outline: none;
            transition: border-color 0.12s, background 0.12s;
        }
        .ws-inline-field:hover { border-color: #B7D8C2; background: #F8FBF9; }
        .ws-inline-field:focus { border-color: #0F6A36; background: #F1F8F3; }

        .ws-drop-slot {
            border: 1px dashed #B9C8BF; border-radius: 6px; padding: 10px;
            background: #FAFBF9; transition: border-color 0.12s, background 0.12s;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            min-height: 64px; position: relative;
        }
        .ws-drop-slot:hover { border-color: #0F6A36; background: #F1F8F3; }
        .ws-resizable-img {
            cursor: pointer; user-select: none; -webkit-user-drag: none;
            display: block; object-fit: contain;
        }
        .ws-resizable-img:hover { outline: 1px dashed #0F6A36; outline-offset: 2px; }
        .ws-resizable-img.selected { outline: 2px solid #0F6A36 !important; outline-offset: 2px; }

        /* 6-Handle Kotak Resize Manual ala Studio Editor */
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
            margin: 22px 0; padding: 18px 16px; border: 1px dashed #C7D1CB;
            border-radius: 6px; background: #F8FAF9; text-align: center;
            font-family: 'Plus Jakarta Sans', sans-serif; color: #617068; font-size: 11.5px;
            user-select: none;
        }

        /* Right Pane: Live Legal/Custom Preview */
        .ws-preview-pane {
            flex: 1 1 50%; background: #E3E8E5; display: flex; flex-direction: column;
            min-width: 0; overflow: hidden;
        }
        .ws-preview-bar {
            background: #FFFFFF; border-bottom: 1px solid #D8E0DC;
            padding: 6px 14px; display: flex; align-items: center; justify-content: space-between;
            gap: 8px; flex-shrink: 0; flex-wrap: wrap;
        }
        .ws-preview-scroll {
            flex: 1; overflow: auto; padding: 18px;
            display: flex; flex-direction: column; align-items: center;
        }
        .a4-scale-wrap { transform-origin: top center; }
        .a4-page {
            width: 720px; min-height: 1186px; background: #FFFFFF;
            border: 1px solid #CBD4CF;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 12.2px; line-height: 1.5; color: #141A17;
            position: relative; margin-bottom: 20px;
        }
        .a4-kop {
            border-bottom: 3px double #0B3B21; padding-bottom: 10px; margin-bottom: 14px;
            display: flex; align-items: center; gap: 14px;
        }
        .a4-kop-title { font-size: 14px; font-weight: 800; color: #0B3B21; text-align: center; }
        .a4-kop-sub { font-size: 11px; font-weight: 700; text-align: center; }
        .a4-kop-addr { font-size: 9.5px; color: #526058; text-align: center; margin-top: 2px; }
        .a4-ttd-wrap { position: relative; margin-top: 8px; }

        /* Dark Mode Studio Chrome (Kertas tetap putih bersih) */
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
            .ws-word-sheet { padding: 18px; }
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
            kopAktif: @js($kopAktif ?? 'bpl'),
            urlSimpan: @js(route('workspace.header-footer')),
            csrf: @js(csrf_token()),
         })"
         x-init="initStudio()"
         @keydown.ctrl.s.prevent="simpanManual()"
         @keydown.meta.s.prevent="simpanManual()"
         @keydown="onShortcutKeyboard($event)"
         @click.away="menuAktif = ''">

        {{-- ================= HEADER STUDIO + RIBBON LENGKAP ALA STUDIO EDITOR ================= --}}
        <header class="ws-header">
            <div class="ws-menubar">
                <div class="flex items-center gap-1 min-w-0 flex-wrap">
                    <a href="{{ route('workspace.index') }}" class="ws-menu-btn" style="background: rgba(255,255,255,0.12);">
                        &larr; Workspace
                    </a>

                    <button type="button" class="ws-menu-btn" :disabled="!bisaUndo" title="Undo (Ctrl+Z)" @mousedown.prevent @click="undoAksi()">&#8630; Undo</button>
                    <button type="button" class="ws-menu-btn" :disabled="!bisaRedo" title="Redo (Ctrl+Y)" @mousedown.prevent @click="redoAksi()">&#8631; Redo</button>

                    {{-- Menu File --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="menuAktif = menuAktif === 'file' ? '' : 'file'">File &#9662;</button>
                        <div x-show="menuAktif === 'file'" x-cloak class="absolute left-0 mt-1 w-60 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg py-1 z-50 text-xs">
                            <button type="button" @click="simpanManual(); menuAktif = ''" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold flex justify-between cursor-pointer">
                                <span>Simpan &amp; Kunci Header</span><span class="font-mono text-ink-500">Ctrl+S</span>
                            </button>
                            <div class="border-t border-line-200 my-1"></div>
                            <a href="{{ route('workspace.index', ['tampilan' => 'kop_surat']) }}" class="block px-3.5 py-2 hover:bg-canvas text-hmi-800 font-semibold">Buka Tab Kop Surat (PA &amp; BPL) &rarr;</a>
                            <div class="border-t border-line-200 my-1"></div>
                            <a href="{{ route('workspace.editor', ['jenis' => 'sk_mot']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor SK MoT &rarr;</a>
                            <a href="{{ route('workspace.editor', ['jenis' => 'sk_screener']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor SK Screener &rarr;</a>
                            <a href="{{ route('workspace.editor', ['jenis' => 'surat_mandat']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor Surat Mandat &rarr;</a>
                            <a href="{{ route('workspace.editor', ['jenis' => 'berita_acara']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor Berita Acara &rarr;</a>
                        </div>
                    </div>

                    {{-- Switcher Kop Surat BPL / PA --}}
                    <div class="flex items-center rounded-md p-0.5 ml-1" style="background: rgba(255,255,255,0.12);">
                        <button type="button" @click="gantiKopAktif('bpl')"
                                :style="form.kop_aktif === 'bpl' ? 'background:#FFFFFF; color:#0B3B21;' : 'background:transparent; color:#FFFFFF;'"
                                class="px-2.5 py-1 rounded text-[11px] font-bold cursor-pointer border-0">Kop BPL</button>
                        <button type="button" @click="gantiKopAktif('pa')"
                                :style="form.kop_aktif === 'pa' ? 'background:#FFFFFF; color:#0B3B21;' : 'background:transparent; color:#FFFFFF;'"
                                class="px-2.5 py-1 rounded text-[11px] font-bold cursor-pointer border-0">Kop Bidang PA</button>
                    </div>

                    {{-- Layout & Margins Pratinjau (Page Setup) --}}
                    <button type="button" class="ws-menu-btn" @click="modalPageSetup = true; menuAktif = ''">Layout &amp; Margins</button>

                    {{-- Penggaris (Ruler) --}}
                    <button type="button" class="ws-menu-btn" :class="{ 'aktif-top': tampilRuler }" @click="tampilRuler = !tampilRuler">Penggaris</button>

                    {{-- Ukuran Aset Cepat --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="menuAktif = menuAktif === 'ukuran' ? '' : 'ukuran'">Ukuran Aset &#9662;</button>
                        <div x-show="menuAktif === 'ukuran'" x-cloak @click.stop class="absolute left-0 mt-1 w-72 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg p-3.5 z-50 text-xs space-y-3">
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
                            <div class="pt-1 text-[10.5px] text-ink-500">Tips: Anda juga dapat mengklik langsung gambar di kertas dan menyeret 6 kotak handle untuk memperbesar/memperkecil secara manual!</div>
                        </div>
                    </div>

                    <button type="button" class="ws-menu-btn" @click="modalPanduan = true; menuAktif = ''">Panduan</button>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="toggleDarkMode()" class="ws-menu-btn" style="background: rgba(255,255,255,0.12);">
                        <span x-text="darkMode ? 'Terang' : 'Gelap'"></span>
                    </button>

                    <button type="button"
                            @click="autoSave = !autoSave; if (!autoSave) clearTimeout(timerAutoSave)"
                            class="flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold cursor-pointer"
                            style="background: rgba(255,255,255,0.14); color: #FFFFFF; border: 0;">
                        <span>Auto Save</span>
                        <span class="ws-switch" :style="autoSave ? 'background:#19924B' : 'background:rgba(255,255,255,0.35)'">
                            <span class="ws-switch-knob" :style="autoSave ? 'left:18px' : 'left:2px'"></span>
                        </span>
                    </button>

                    <button type="button" @click="simpanManual()"
                            class="px-3.5 py-1.5 rounded-md text-xs font-bold cursor-pointer"
                            style="background: #FFFFFF; color: #0B3B21;">
                        Simpan Pengaturan
                    </button>
                </div>
            </div>

            {{-- RIBBON LENGKAP: TIPOGRAFI HEADER, KOP/BISMILLAH TOGGLE, & UNGGAH ASET --}}
            <div class="ws-ribbon">
                <select x-model="form.header_font_family" @change="catatRiwayat(); tandaiBerubah()" class="ws-select" title="Jenis Font Header / Kop Surat">
                    <option value="sans">Plus Jakarta Sans</option>
                    <option value="tahoma">Tahoma</option>
                    <option value="serif">Georgia</option>
                    <option value="times">Times New Roman</option>
                    <option value="arial">Arial</option>
                    <option value="calibri">Calibri</option>
                </select>

                <select x-model.number="form.header_font_size" @change="catatRiwayat(); tandaiBerubah()" class="ws-select font-mono" title="Ukuran Judul Kop Surat (px)">
                    <option :value="11">11 px</option>
                    <option :value="12">12 px</option>
                    <option :value="13">13 px</option>
                    <option :value="14">14 px</option>
                    <option :value="15">15 px</option>
                    <option :value="16">16 px</option>
                    <option :value="18">18 px</option>
                </select>

                {{-- Warna Judul Kop --}}
                <div class="relative">
                    <button type="button" class="ws-tbtn" title="Warna Judul Kop Surat" @click.stop="menuAktif = menuAktif === 'warnaHeader' ? '' : 'warnaHeader'">
                        <span :style="'border-bottom: 3px solid ' + form.header_color + '; line-height: 1; font-weight: 800;'">A</span> &#9662;
                    </button>
                    <div x-show="menuAktif === 'warnaHeader'" x-cloak @click.stop class="absolute left-0 mt-1 w-44 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg p-2.5 z-50 text-xs">
                        <div class="text-[10.5px] font-bold text-ink-600 mb-1.5">Warna Judul Kop</div>
                        <div class="flex flex-wrap gap-1.5 mb-2">
                            <template x-for="c in ['#0B3B21','#0F6A36','#141A17','#1D4ED8','#9A6B12','#B42318']" :key="c">
                                <button type="button" class="ws-swatch" :style="'background:' + c" @click="form.header_color = c; catatRiwayat(); tandaiBerubah(); menuAktif = ''"></button>
                            </template>
                        </div>
                        <label class="flex items-center justify-between text-[11px] text-ink-600">
                            <span>Kustom:</span>
                            <input type="color" x-model="form.header_color" @input="tandaiBerubah()" class="w-8 h-6 border-0 bg-transparent cursor-pointer">
                        </label>
                    </div>
                </div>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" :class="{ aktif: form.tampilkan_kop }"
                        @click="form.tampilkan_kop = !form.tampilkan_kop; catatRiwayat(); tandaiBerubah()">
                    Kop Surat: <span x-text="form.tampilkan_kop ? 'Aktif' : 'Nonaktif'"></span>
                </button>
                <button type="button" class="ws-tbtn" :class="{ aktif: form.tampilkan_bismillah }"
                        @click="form.tampilkan_bismillah = !form.tampilkan_bismillah; catatRiwayat(); tandaiBerubah()">
                    Bismillah: <span x-text="form.tampilkan_bismillah ? 'Aktif' : 'Nonaktif'"></span>
                </button>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" @click="$refs.fileLogo.click()">+ Logo (<span x-text="form.kop_aktif.toUpperCase()"></span>)</button>
                <button type="button" class="ws-tbtn" @click="$refs.fileBismillah.click()">+ Bismillah</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.bismillah" x-cloak @click="hapusGambar('bismillah')" title="Hapus Bismillah">&times;</button>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" @click="$refs.fileStempel.click()">+ Stempel</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.stempel" x-cloak @click="hapusGambar('stempel')" title="Hapus Stempel">&times;</button>
                <button type="button" class="ws-tbtn" @click="$refs.fileTtdKetua.click()">+ TTD Ketua</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.ttd_ketua" x-cloak @click="hapusGambar('ttd_ketua')" title="Hapus TTD Ketua">&times;</button>
                <button type="button" class="ws-tbtn" @click="$refs.fileTtdSekretaris.click()">+ TTD Sekretaris</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.ttd_sekretaris" x-cloak @click="hapusGambar('ttd_sekretaris')" title="Hapus TTD Sekretaris">&times;</button>
            </div>

            {{-- SUB-TOOLBAR KONTEKSTUAL ALAT GAMBAR (RESIZE MANUAL L x T PX SEPERTI STUDIO EDITOR) --}}
            <div x-show="asetTerpilih" x-cloak class="ws-ctx-bar">
                <span class="font-bold uppercase tracking-wider">Alat Gambar (<span x-text="labelAsetTerpilih"></span>):</span>
                <label class="flex items-center gap-1 font-semibold">
                    <span>L:</span>
                    <input type="number" min="28" max="520" x-model.number="dimAktifW" @input="ubahDimensiDariBar('w')" @change="catatRiwayat()" class="ws-ctx-input">
                    <input type="range" min="28" max="480" step="2" x-model.number="dimAktifW" @input="ubahDimensiDariBar('w')" @change="catatRiwayat()" style="width: 90px;">
                </label>
                <label class="flex items-center gap-1 font-semibold">
                    <span>T:</span>
                    <input type="number" min="24" max="320" x-model.number="dimAktifH" @input="ubahDimensiDariBar('h')" @change="catatRiwayat()" class="ws-ctx-input">
                </label>
                <button type="button" :class="{ 'aktif-ctx': kunciRasio }" @mousedown.prevent @click="kunciRasio = !kunciRasio">
                    <span x-text="kunciRasio ? 'Rasio: Terkunci' : 'Rasio: Bebas'"></span>
                </button>
                <button type="button" @mousedown.prevent @click="resetUkuranAset()">Reset Ukuran</button>
                <button type="button" @mousedown.prevent @click="triggerUnggahAsetTerpilih()">Ganti Gambar</button>
                <button type="button" x-show="asetTerpilih !== 'logo'" @mousedown.prevent @click="hapusGambar(asetTerpilih)" class="bahaya">Hapus</button>
                <button type="button" @mousedown.prevent @click="batalPilihAset()" title="Tutup pilihan gambar">Selesai</button>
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
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-70 px-2 mb-2">Header &amp; Preset Footer</div>

                    <div class="mb-2.5 px-2 py-1.5 rounded bg-hmi-50 border border-hmi-200 text-[10.5px] font-semibold text-hmi-900">
                        Sedang mengatur: <strong x-text="form.kop_aktif === 'pa' ? 'Kop Bidang PA' : 'Kop BPL'"></strong>
                    </div>

                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'kop' }" @click="bagianAktif = 'kop'; scrollKe('hf-kop')">
                        <span>1. KOP SURAT</span>
                        <span class="text-[10px] text-hmi-700" x-text="form.tampilkan_kop ? 'Aktif' : 'Off'"></span>
                    </button>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'bismillah' }" @click="bagianAktif = 'bismillah'; scrollKe('hf-bismillah')">
                        <span>2. BISMILLAH</span>
                        <span class="text-[10px] text-hmi-700" x-text="previewImg.bismillah ? 'PNG' : (form.tampilkan_bismillah ? 'Teks' : 'Off')"></span>
                    </button>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'salam' }" @click="bagianAktif = 'salam'; scrollKe('hf-salam')">
                        <span>3. SALAM &amp; KOTA</span>
                    </button>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'ttd' }" @click="bagianAktif = 'ttd'; scrollKe('hf-ttd')">
                        <span>4. STEMPEL &amp; TTD</span>
                        <span class="text-[10px] text-hmi-700" x-text="(previewImg.stempel ? 1 : 0) + (previewImg.ttd_ketua ? 1 : 0) + (previewImg.ttd_sekretaris ? 1 : 0) + '/3'"></span>
                    </button>

                    <div class="mt-3 pt-3 border-t border-line-200 space-y-1.5">
                        <div class="text-[10px] font-bold uppercase tracking-wider opacity-70 px-2">Buka Editor Dokumen</div>
                        @foreach(['sk_mot' => 'SK MoT', 'sk_screener' => 'SK Screener', 'surat_mandat' => 'Surat Mandat', 'berita_acara' => 'Berita Acara'] as $jk => $jl)
                            <a href="{{ route('workspace.editor', ['jenis' => $jk]) }}"
                               class="block px-2.5 py-1.5 rounded text-xs hover:bg-hmi-50 hover:text-hmi-900 font-semibold">
                                {{ $jl }} &rarr;
                            </a>
                        @endforeach
                        <a href="{{ route('workspace.index', ['tampilan' => 'kop_surat']) }}"
                           class="block px-2.5 py-1.5 rounded text-xs text-hmi-700 hover:bg-hmi-50 font-bold">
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

            {{-- PANE 2 (TENGAH): KANVAS EDIT LANGSUNG + 6-HANDLE MANUAL IMAGE RESIZE --}}
            <main class="ws-word-pane" x-show="pageView !== 'preview'" :style="pageView === 'editor' ? 'flex: 1 1 100%; border-right: 0;' : ''">
                <div x-show="pageView === 'editor'" x-cloak class="max-w-2xl mx-auto mb-3 flex items-center justify-between gap-2 text-xs">
                    <span class="font-semibold opacity-80">Mode Fokus Editor Header (<span x-text="form.kop_aktif === 'pa' ? 'Kop PA' : 'Kop BPL'"></span>)</span>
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
                <div x-show="pesanGalat" x-cloak class="max-w-2xl mx-auto mb-3 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-4 py-2 text-xs font-semibold" x-text="pesanGalat"></div>

                {{-- PENGGARIS HORIZONTAL (RULER) --}}
                <div x-show="tampilRuler" x-cloak class="ws-ruler-wrap" title="Penggaris Kertas (cm)">
                    <div class="ws-ruler-margin" style="left: 0;" :style="'width:' + rulerMarginPx.left + 'px;'"></div>
                    <div class="ws-ruler-margin" style="right: 0;" :style="'width:' + rulerMarginPx.right + 'px;'"></div>
                    <template x-for="tk in rulerTicks" :key="tk.id">
                        <div>
                            <span class="ws-ruler-tick" :style="'left:' + tk.leftPx + 'px; height:' + tk.h + 'px;'"></span>
                            <span x-show="tk.label !== ''" class="ws-ruler-num" :style="'left:' + tk.leftPx + 'px;'" x-text="tk.label"></span>
                        </div>
                    </template>
                </div>

                <div class="ws-word-sheet" x-ref="wordSheet" @click.self="batalPilihAset()">
                    {{-- 6-HANDLE KOTAK RESIZE GAMBAR MANUAL ALA STUDIO EDITOR --}}
                    <div x-show="asetTerpilih" x-cloak class="ws-resize-box"
                         :style="'left:' + kotakResize.left + 'px; top:' + kotakResize.top + 'px; width:' + kotakResize.width + 'px; height:' + kotakResize.height + 'px;'">
                        <span class="ws-rhandle nw" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeAset($event, 'nw')"></span>
                        <span class="ws-rhandle ne" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeAset($event, 'ne')"></span>
                        <span class="ws-rhandle sw" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeAset($event, 'sw')"></span>
                        <span class="ws-rhandle se" title="Tarik untuk ubah ukuran" @mousedown.prevent.stop="mulaiResizeAset($event, 'se')"></span>
                        <span class="ws-rhandle e"  title="Tarik lebar secara bebas" @mousedown.prevent.stop="mulaiResizeAset($event, 'e')"></span>
                        <span class="ws-rhandle s"  title="Tarik tinggi secara bebas" @mousedown.prevent.stop="mulaiResizeAset($event, 's')"></span>
                    </div>

                    {{-- BAGIAN 1: KOP SURAT (KLIK TEKS UNTUK EDIT, KLIK LOGO UNTUK RESIZE MANUAL!) --}}
                    <div id="hf-kop" @click="bagianAktif = 'kop'">
                        <div class="flex items-center justify-between mb-2" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-hmi-800">
                                Header 1 &mdash; Kop Surat <span x-text="form.kop_aktif === 'pa' ? 'Bidang PA' : 'BPL'"></span> (Klik Teks / Klik Logo untuk Resize)
                            </span>
                            <span class="text-[10px] font-semibold text-ink-500">Sinkron otomatis ke Tab Kop Surat</span>
                        </div>

                        <div x-show="form.tampilkan_kop" class="a4-kop" style="margin-bottom: 10px;" :style="'font-family:' + fontHeaderCss">
                            <div class="shrink-0 flex flex-col items-center">
                                <template x-if="previewImg.logo">
                                    <img :src="previewImg.logo" alt="Logo" x-ref="imgLogo"
                                         class="ws-resizable-img" :class="{ selected: asetTerpilih === 'logo' }"
                                         :style="'width:' + form.logo_width + 'px; height:' + form.logo_height + 'px;'"
                                         @click.stop="pilihAset('logo', $event.target)"
                                         title="Klik untuk memperbesar/memperkecil Logo secara manual">
                                </template>
                                <template x-if="!previewImg.logo">
                                    <button type="button" @click="$refs.fileLogo.click()" class="px-2 py-3 rounded border border-dashed border-line-300 text-[10px] text-hmi-700 font-semibold cursor-pointer">+ Logo</button>
                                </template>
                            </div>
                            <div style="flex: 1; text-align: center; min-width: 0;">
                                <input type="text" x-model="form.baris1" @input="tandaiBerubah()"
                                       class="ws-inline-field a4-kop-title"
                                       :style="'font-family:' + fontHeaderCss + '; font-size:' + form.header_font_size + 'px; color:' + form.header_color"
                                       placeholder="Baris 1 (Nama Organisasi)">
                                <input type="text" x-model="form.baris2" @input="tandaiBerubah()"
                                       class="ws-inline-field a4-kop-sub" :style="'font-family:' + fontHeaderCss" placeholder="Baris 2 (Cabang)">
                                <textarea rows="2" x-model="form.baris3" @input="tandaiBerubah()"
                                          class="ws-inline-field a4-kop-sub" :style="'font-family:' + fontHeaderCss + '; resize: none; line-height: 1.3;'" placeholder="Baris 3 (Bidang / Lembaga)"></textarea>
                                <input type="text" x-model="form.alamat" @input="tandaiBerubah()"
                                       class="ws-inline-field a4-kop-addr" :style="'font-family:' + fontHeaderCss" placeholder="Alamat Sekretariat">
                                <input type="text" x-model="form.kontak" @input="tandaiBerubah()"
                                       class="ws-inline-field a4-kop-addr" :style="'font-family:' + fontHeaderCss" placeholder="Kontak / Email">
                            </div>
                            <div :style="'width:' + Math.min(72, form.logo_width) + 'px; flex-shrink: 0;'"></div>
                        </div>

                        <div x-show="! form.tampilkan_kop" x-cloak class="p-3 rounded border border-dashed border-line-300 text-center text-xs text-ink-500 mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            Kop Surat sedang disembunyikan (aktifkan kembali lewat tombol <strong>Kop Surat</strong> di toolbar atas).
                        </div>
                    </div>

                    {{-- BAGIAN 2: KALIGRAFI BISMILLAH (KLIK GAMBAR UNTUK RESIZE MANUAL 6-HANDLE!) --}}
                    <div id="hf-bismillah" @click="bagianAktif = 'bismillah'" class="mt-3">
                        <div x-show="form.tampilkan_bismillah" class="ws-drop-slot">
                            <template x-if="previewImg.bismillah">
                                <div class="flex flex-col items-center">
                                    <img :src="previewImg.bismillah" alt="Bismillah" x-ref="imgBismillah"
                                         class="ws-resizable-img" :class="{ selected: asetTerpilih === 'bismillah' }"
                                         :style="'width:' + form.bismillah_width + 'px; height:' + (form.bismillah_height > 0 ? form.bismillah_height + 'px' : 'auto') + ';'"
                                         @click.stop="pilihAset('bismillah', $event.target)"
                                         title="Klik untuk memperbesar/memperkecil Kaligrafi Bismillah secara manual">
                                    <span class="text-[10px] text-ink-500 mt-1" style="font-family: 'Plus Jakarta Sans', sans-serif;">Klik gambar untuk menarik ukuran (<span x-text="form.bismillah_width + 'px'"></span>)</span>
                                </div>
                            </template>
                            <template x-if="! previewImg.bismillah">
                                <button type="button" @click="$refs.fileBismillah.click()" class="text-center cursor-pointer bg-transparent border-0">
                                    <div style="font-size: 13px; font-style: italic; font-weight: 700;">Bismillahirrahmanirrahim</div>
                                    <div class="text-[10.5px] text-hmi-700 mt-0.5" style="font-family: 'Plus Jakarta Sans', sans-serif;">Klik di sini untuk mengunggah gambar Kaligrafi Bismillah (PNG/JPG)</div>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- AREA ISI DOKUMEN (VISUAL PLACEHOLDER) --}}
                    <div class="ws-mid-placeholder">
                        <div class="font-bold text-ink-800">Area Isi Dokumen (SK MoT / SK Screener / Surat Mandat / Berita Acara)</div>
                        <div class="text-[11px] mt-0.5">Hanya <strong>Header (Kop &amp; Bismillah)</strong> di atas yang dikunci. Isi dokumen dan <strong>Footer (Stempel &amp; TTD)</strong> di bawah bersifat preset bawaan yang bebas diedit ulang pada kanvas Word.</div>
                    </div>

                    {{-- BAGIAN 3: SALAM PENUTUP, TEMPAT DEFAULT, & INSTANSI PENANDATANGAN --}}
                    <div id="hf-salam" @click="bagianAktif = 'salam'">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-hmi-800 mb-2" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            Preset Footer &mdash; Pengesahan, Stempel, &amp; TTD (Bebas Diedit Ulang di Kanvas Editor)
                        </div>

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

                    {{-- BAGIAN 4: STEMPEL & TTD PENGURUS (KLIK GAMBAR UNTUK RESIZE MANUAL 6-HANDLE!) --}}
                    <div id="hf-ttd" @click="bagianAktif = 'ttd'">
                        <div class="grid grid-cols-3 gap-3 items-end mb-2">
                            {{-- Slot TTD Kiri (Ketua Umum) --}}
                            <div class="ws-drop-slot">
                                <template x-if="previewImg.ttd_ketua">
                                    <img :src="previewImg.ttd_ketua" alt="TTD Ketua" x-ref="imgTtdKetua"
                                         class="ws-resizable-img" :class="{ selected: asetTerpilih === 'ttd_ketua' }"
                                         :style="'width:' + form.ttd_ketua_width + 'px; height:' + form.ttd_height + 'px;'"
                                         @click.stop="pilihAset('ttd_ketua', $event.target)"
                                         title="Klik untuk memperbesar/memperkecil TTD Ketua secara manual">
                                </template>
                                <template x-if="! previewImg.ttd_ketua">
                                    <button type="button" @click="$refs.fileTtdKetua.click()" class="text-[11px] font-semibold text-hmi-800 text-center bg-transparent border-0 cursor-pointer" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ Klik Unggah<br>TTD Ketua Umum</button>
                                </template>
                            </div>

                            {{-- Slot Stempel Tengah --}}
                            <div class="ws-drop-slot">
                                <template x-if="previewImg.stempel">
                                    <img :src="previewImg.stempel" alt="Stempel" x-ref="imgStempel"
                                         class="ws-resizable-img" :class="{ selected: asetTerpilih === 'stempel' }"
                                         :style="'width:' + form.stempel_width + 'px; height:' + (form.stempel_height > 0 ? form.stempel_height + 'px' : 'auto') + ';'"
                                         @click.stop="pilihAset('stempel', $event.target)"
                                         title="Klik untuk memperbesar/memperkecil Stempel secara manual">
                                </template>
                                <template x-if="! previewImg.stempel">
                                    <button type="button" @click="$refs.fileStempel.click()" class="text-[11px] font-semibold text-gold-700 text-center bg-transparent border-0 cursor-pointer" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ Klik Unggah<br>Stempel Resmi</button>
                                </template>
                            </div>

                            {{-- Slot TTD Kanan (Sekretaris Umum) --}}
                            <div class="ws-drop-slot">
                                <template x-if="previewImg.ttd_sekretaris">
                                    <img :src="previewImg.ttd_sekretaris" alt="TTD Sekretaris" x-ref="imgTtdSekretaris"
                                         class="ws-resizable-img" :class="{ selected: asetTerpilih === 'ttd_sekretaris' }"
                                         :style="'width:' + form.ttd_sekretaris_width + 'px; height:' + form.ttd_height + 'px;'"
                                         @click.stop="pilihAset('ttd_sekretaris', $event.target)"
                                         title="Klik untuk memperbesar/memperkecil TTD Sekretaris secara manual">
                                </template>
                                <template x-if="! previewImg.ttd_sekretaris">
                                    <button type="button" @click="$refs.fileTtdSekretaris.click()" class="text-[11px] font-semibold text-hmi-800 text-center bg-transparent border-0 cursor-pointer" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ Klik Unggah<br>TTD Sekretaris</button>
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
                        <span class="px-2 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800 text-[10.5px] font-bold" x-text="labelKertas"></span>
                        <button type="button" @click="zoom = Math.max(50, zoom - 10)" class="px-2 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-bold cursor-pointer">&minus;</button>
                        <span class="w-10 text-center font-semibold" x-text="zoom + '%'"></span>
                        <button type="button" @click="zoom = Math.min(130, zoom + 10)" class="px-2 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-bold cursor-pointer">+</button>
                        <button type="button" @click="zoom = 100" class="px-1.5 py-0.5 rounded border border-line-300 bg-white text-ink-950 font-semibold text-[10.5px] cursor-pointer">100%</button>
                    </div>
                </div>

                <div class="ws-preview-scroll">
                    <div class="a4-scale-wrap" :style="'transform: scale(' + (zoom / 100) + ');'">
                        <div class="a4-page" :style="gayaHalamanPratinjau">
                            {{-- LIVE HEADER --}}
                            <div x-show="form.tampilkan_kop" class="a4-kop" :style="'font-family:' + fontHeaderCss">
                                <template x-if="previewImg.logo">
                                    <img :src="previewImg.logo" alt="Logo"
                                         :style="'width:' + form.logo_width + 'px; height:' + form.logo_height + 'px; object-fit: contain; flex-shrink: 0;'">
                                </template>
                                <div style="flex: 1;">
                                    <div class="a4-kop-title" :style="'font-family:' + fontHeaderCss + '; font-size:' + form.header_font_size + 'px; color:' + form.header_color" x-text="form.baris1 || '-'"></div>
                                    <div class="a4-kop-sub" :style="'font-family:' + fontHeaderCss" x-text="form.baris2 || '-'"></div>
                                    <div class="a4-kop-sub" :style="'font-family:' + fontHeaderCss" x-text="form.baris3 || '-'"></div>
                                    <div class="a4-kop-addr" :style="'font-family:' + fontHeaderCss"><span x-text="form.alamat || '-'"></span> &middot; <span x-text="form.kontak || '-'"></span></div>
                                </div>
                                <div :style="'width:' + form.logo_width + 'px; flex-shrink: 0;'"></div>
                            </div>

                            <div x-show="form.tampilkan_bismillah && contoh !== 'ba'" style="text-align: center; margin: 6px 0 10px;">
                                <template x-if="previewImg.bismillah">
                                    <img :src="previewImg.bismillah" alt="Bismillah"
                                         :style="'width:' + form.bismillah_width + 'px; height:' + (form.bismillah_height > 0 ? form.bismillah_height + 'px' : 'auto') + '; margin: 0 auto; object-fit: contain;'">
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
                                        <p style="text-align: justify; margin: 6px 0;">Dengan senantiasa mengharap rahmat dan ridho Allah SWT, Pengurus HMI Cabang (P) Kabupaten Bekasi dengan ini memberikan mandat kepada kader yang namanya tercantum untuk mengikuti pelatihan dengan penuh amanah dan tanggung jawab...</p>
                                    </div>
                                </template>
                                <template x-if="contoh === 'ba'">
                                    <div>
                                        <p style="text-align: center; font-weight: 700; text-decoration: underline; letter-spacing: 1.5px; font-size: 13.5px; margin: 0 0 10px;">BERITA ACARA KEGIATAN</p>
                                        <p style="text-align: justify; margin: 6px 0;">Telah dilaksanakan kegiatan/rapat perkaderan HMI Cabang (P) Kabupaten Bekasi dengan ringkasan pembahasan, poin penting, dan tindak lanjut sebagaimana tercatat dalam dokumen ini...</p>
                                    </div>
                                </template>
                            </div>

                            {{-- LIVE FOOTER (TANPA GARIS HORIZONTAL CELL — HANYA UNDERLINE TEKS TANGGAL HIJRIAH!) --}}
                            <div style="font-style: italic; font-weight: 700; margin: 18px 0 10px;" x-text="form.salam_penutup || 'Billahittaufiq wal hidayah'"></div>

                            <div class="a4-ttd-wrap">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td style="width: 48%; text-align: left; vertical-align: bottom; padding: 0 12px 0 16px;">
                                            <div style="position: relative; width: 100%; padding-top: 6px;">
                                                <div :style="'min-height:' + (form.ttd_height + 12) + 'px; display:flex; align-items:flex-end; justify-content:flex-start;'">
                                                    <template x-if="previewImg.ttd_ketua">
                                                        <img :src="previewImg.ttd_ketua" alt="TTD Ketua"
                                                             :style="'position: relative; z-index: 2; width:' + form.ttd_ketua_width + 'px; height:' + form.ttd_height + 'px; object-fit: contain;'">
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
                                                         :style="'position: absolute; left: -24px; top: -20px; width:' + form.stempel_width + 'px; height:' + (form.stempel_height > 0 ? form.stempel_height + 'px' : 'auto') + '; opacity: 0.85; z-index: 1; pointer-events: none; object-fit: contain;'">
                                                </template>
                                                <div :style="'min-height:' + (form.ttd_height + 12) + 'px; display:flex; align-items:flex-end; justify-content:flex-start;'">
                                                    <template x-if="previewImg.ttd_sekretaris">
                                                        <img :src="previewImg.ttd_sekretaris" alt="TTD Sekretaris"
                                                             :style="'position: relative; z-index: 2; width:' + form.ttd_sekretaris_width + 'px; height:' + form.ttd_height + 'px; margin-left: 8px; object-fit: contain;'">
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
            </section>
        </div>

        {{-- MODAL LAYOUT & MARGINS PRATINJAU (PAGE SETUP) --}}
        <div x-show="modalPageSetup" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPageSetup = false">
            <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-line-200 pb-2">
                    <h3 class="text-sm font-bold text-ink-950">Layout &amp; Margin Pratinjau Kertas</h3>
                    <button type="button" @click="modalPageSetup = false" class="text-ink-500 font-bold cursor-pointer">&times;</button>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold mb-1">Ukuran Kertas</label>
                        <select x-model="previewLayout.paper_size" class="w-full rounded border border-line-300 px-2.5 py-1.5 text-xs">
                            <option value="legal">Legal (216 &times; 356 mm)</option>
                            <option value="a4">A4 (210 &times; 297 mm)</option>
                            <option value="folio">F4 / Folio (215 &times; 330 mm)</option>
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
                    <button type="button" @click="modalPageSetup = false" class="px-4 py-1.5 rounded-md bg-hmi-700 text-white font-semibold cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>

        {{-- MODAL PANDUAN --}}
        <div x-show="modalPanduan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPanduan = false">
            <div class="bg-white text-ink-950 rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs text-ink-600">
                <h3 class="text-sm font-bold text-ink-950">Panduan Studio Header Terkunci &amp; Preset Footer</h3>
                <ul class="space-y-1.5 list-disc pl-4 leading-relaxed">
                    <li>Gunakan tombol <strong>Kop BPL</strong> / <strong>Kop Bidang PA</strong> di bar atas untuk mengatur Kop Surat secara terpisah bagi dokumen BPL maupun Bidang PA.</li>
                    <li>Klik gambar <strong>Logo Kop</strong>, <strong>Bismillah</strong>, <strong>Stempel</strong>, atau <strong>TTD</strong> langsung di kanvas kertas, lalu <strong>tarik 6 kotak handle</strong> (atau atur angka L &times; T px pada bar <strong>Alat Gambar</strong>) untuk memperbesar/memperkecil secara manual seperti di Studio Editor.</li>
                    <li>Tersedia <strong>Undo/Redo</strong>, pengaturan <strong>Font (termasuk Tahoma) &amp; Warna Judul Kop</strong>, <strong>Layout &amp; Margins</strong>, <strong>Penggaris (Ruler)</strong>, <strong>Page View</strong>, dan <strong>Dark Mode</strong>.</li>
                    <li>Perubahan langsung tersinkron ke Tab <strong>Kop Surat</strong>, seluruh 4 editor <strong>Workspace</strong>, dan ekspor <strong>PDF Legal</strong>.</li>
                </ul>
                <div class="flex justify-end pt-2">
                    <button type="button" @click="modalPanduan = false" class="px-4 py-1.5 rounded-md bg-hmi-700 text-white text-xs font-semibold cursor-pointer">Mengerti</button>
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
                },
                form: {
                    kop_aktif: cfg.kopAktif === 'pa' ? 'pa' : 'bpl',
                    baris1: cfg.hf.baris1 || '',
                    baris2: cfg.hf.baris2 || '',
                    baris3: cfg.hf.baris3 || '',
                    alamat: cfg.hf.alamat || '',
                    kontak: cfg.hf.kontak || '',
                    logo_width: Number(cfg.hf.logo_width || 58),
                    logo_height: Number(cfg.hf.logo_height || 58),
                    tampilkan_kop: Boolean(cfg.hf.tampilkan_kop),
                    tampilkan_bismillah: Boolean(cfg.hf.tampilkan_bismillah),
                    bismillah_width: Number(cfg.hf.bismillah_width || 200),
                    bismillah_height: Number(cfg.hf.bismillah_height || 0),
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
                    ttd_ketua_width: Number(cfg.hf.ttd_ketua_width || 135),
                    ttd_sekretaris_width: Number(cfg.hf.ttd_sekretaris_width || 135),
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

                // Studio Controls: Undo/Redo, Dark Mode, Page View, Ruler, Manual Image Resize
                riwayat: [],
                posisiRiwayat: -1,
                darkMode: false,
                pageView: 'split',
                tampilRuler: true,
                zoom: 82,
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
                pesanGalat: '',

                get bisaUndo() { return this.posisiRiwayat > 0; },
                get bisaRedo() { return this.posisiRiwayat >= 0 && this.posisiRiwayat < (this.riwayat.length - 1); },
                get labelKertas() {
                    if (this.previewLayout.paper_size === 'a4') return 'A4';
                    if (this.previewLayout.paper_size === 'folio') return 'F4';
                    return 'Legal';
                },
                get fontHeaderCss() {
                    switch (this.form.header_font_family) {
                        case 'serif': return "Georgia, 'Times New Roman', serif";
                        case 'times': return "'Times New Roman', Times, serif";
                        case 'tahoma': return "Tahoma, Geneva, Verdana, sans-serif";
                        case 'arial': return "Arial, Helvetica, sans-serif";
                        case 'calibri': return "Calibri, 'Segoe UI', Arial, sans-serif";
                        default: return "'Plus Jakarta Sans', system-ui, sans-serif";
                    }
                },
                get labelAsetTerpilih() {
                    const map = {
                        logo: 'Logo Kop',
                        bismillah: 'Bismillah',
                        stempel: 'Stempel',
                        ttd_ketua: 'TTD Ketua',
                        ttd_sekretaris: 'TTD Sekretaris',
                    };
                    return map[this.asetTerpilih] || '';
                },
                get gayaHalamanPratinjau() {
                    let w = 720, h = 1186;
                    if (this.previewLayout.paper_size === 'a4') h = 1018;
                    else if (this.previewLayout.paper_size === 'folio') h = 1105;
                    if (this.previewLayout.orientation === 'landscape') { const t = w; w = Math.min(1040, h); h = t; }
                    const mt = Math.round(Math.max(2, Math.min(60, Number(this.previewLayout.margin_top || 18))) * 2.5);
                    const mr = Math.round(Math.max(2, Math.min(60, Number(this.previewLayout.margin_right || 20))) * 2.5);
                    const mb = Math.round(Math.max(2, Math.min(60, Number(this.previewLayout.margin_bottom || 18))) * 2.5);
                    const ml = Math.round(Math.max(2, Math.min(60, Number(this.previewLayout.margin_left || 20))) * 2.5);
                    return `width:${w}px; min-height:${h}px; padding:${mt}px ${mr}px ${mb}px ${ml}px;`;
                },
                get rulerMarginPx() {
                    const pxPerMm = 720 / 215.9;
                    return {
                        left: Math.round(Math.max(12, Math.min(200, Number(this.previewLayout.margin_left || 20) * pxPerMm))),
                        right: Math.round(Math.max(12, Math.min(200, Number(this.previewLayout.margin_right || 20) * pxPerMm))),
                    };
                },
                get rulerTicks() {
                    const pxPerMm = 720 / 215.9;
                    const out = [];
                    let idx = 0;
                    for (let mm = 5; mm < 214; mm += 5) {
                        idx++;
                        const major = idx % 2 === 0;
                        out.push({ id: idx, leftPx: Math.round(mm * pxPerMm), h: major ? 9 : 4, label: major ? String(idx / 2) : '' });
                    }
                    return out;
                },
                get labelStatusSimpan() {
                    if (this.statusSimpan === 'menyimpan') return 'Menyimpan...';
                    if (this.statusSimpan === 'belum') return 'Belum disimpan';
                    return this.waktuSimpan ? ('Tersimpan ' + this.waktuSimpan) : 'Sudah tersimpan';
                },

                initStudio() {
                    try { this.darkMode = localStorage.getItem('ws_dark_mode') === '1'; } catch (_) {}
                    this.catatRiwayat();
                    window.addEventListener('resize', () => this.updateKotakResize());
                },
                toggleDarkMode() {
                    this.darkMode = !this.darkMode;
                    try { localStorage.setItem('ws_dark_mode', this.darkMode ? '1' : '0'); } catch (_) {}
                },
                catatRiwayat() {
                    const snap = JSON.stringify(this.form);
                    if (this.riwayat[this.posisiRiwayat] === snap) return;
                    this.riwayat = this.riwayat.slice(0, this.posisiRiwayat + 1);
                    this.riwayat.push(snap);
                    if (this.riwayat.length > 35) this.riwayat.shift();
                    this.posisiRiwayat = this.riwayat.length - 1;
                },
                undoAksi() {
                    if (this.posisiRiwayat <= 0) return;
                    this.posisiRiwayat--;
                    Object.assign(this.form, JSON.parse(this.riwayat[this.posisiRiwayat]));
                    this.$nextTick(() => this.updateKotakResize());
                    this.tandaiBerubah();
                },
                redoAksi() {
                    if (this.posisiRiwayat >= this.riwayat.length - 1) return;
                    this.posisiRiwayat++;
                    Object.assign(this.form, JSON.parse(this.riwayat[this.posisiRiwayat]));
                    this.$nextTick(() => this.updateKotakResize());
                    this.tandaiBerubah();
                },
                onShortcutKeyboard(ev) {
                    if (ev.target && (ev.target.tagName === 'INPUT' || ev.target.tagName === 'TEXTAREA')) return;
                    const mod = ev.ctrlKey || ev.metaKey;
                    if (!mod) return;
                    const key = (ev.key || '').toLowerCase();
                    if (key === 'z' && !ev.shiftKey) { ev.preventDefault(); this.undoAksi(); }
                    else if (key === 'y' || (key === 'z' && ev.shiftKey)) { ev.preventDefault(); this.redoAksi(); }
                },

                // ---- Switcher Kop BPL / Kop PA ----
                gantiKopAktif(bidang) {
                    if (this.form.kop_aktif === bidang) return;
                    // Simpan perubahan sementara ke cache lokal bidang sebelumnya
                    const lama = this.form.kop_aktif;
                    this.kopCache[lama] = Object.assign({}, this.kopCache[lama], {
                        baris1: this.form.baris1,
                        baris2: this.form.baris2,
                        baris3: this.form.baris3,
                        alamat: this.form.alamat,
                        kontak: this.form.kontak,
                        logo_width: this.form.logo_width,
                        logo_height: this.form.logo_height,
                        logo_base64: this.previewImg.logo,
                    });
                    const baru = this.kopCache[bidang] || {};
                    this.form.kop_aktif = bidang;
                    this.form.baris1 = baru.baris1 || '';
                    this.form.baris2 = baru.baris2 || '';
                    this.form.baris3 = baru.baris3 || '';
                    this.form.alamat = baru.alamat || '';
                    this.form.kontak = baru.kontak || '';
                    this.form.logo_width = Number(baru.logo_width || 58);
                    this.form.logo_height = Number(baru.logo_height || 58);
                    this.previewImg.logo = baru.logo_base64 || null;
                    this.pendingFiles.logo = null;
                    this.hapusFlags.logo = false;
                    this.batalPilihAset();
                    this.catatRiwayat();
                },

                // ---- Manual 6-Handle Image Resize (Persis seperti Studio Editor!) ----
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
                pilihAset(kunci, imgEl) {
                    this.asetTerpilih = kunci;
                    this.elemenAsetAktif = imgEl;
                    const rect = imgEl.getBoundingClientRect();
                    const w = Math.max(28, Math.round(rect.width || 100));
                    const h = Math.max(24, Math.round(rect.height || 64));
                    this.dimAktifW = w;
                    this.dimAktifH = h;
                    this.rasioAset = w / Math.max(1, h);
                    this.$nextTick(() => this.updateKotakResize());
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
                        let newW = startW;
                        let newH = startH;
                        if (arah === 'e') {
                            newW = Math.max(28, Math.min(520, Math.round(startW + dx)));
                        } else if (arah === 's') {
                            newH = Math.max(24, Math.min(320, Math.round(startH + dy)));
                        } else {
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
                    if (sumbu === 'w' && this.kunciRasio) {
                        h = Math.max(24, Math.round(w / Math.max(0.1, this.rasioAset)));
                        this.dimAktifH = h;
                    } else if (sumbu === 'h' && this.kunciRasio) {
                        w = Math.max(28, Math.round(h * Math.max(0.1, this.rasioAset)));
                        this.dimAktifW = w;
                    }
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
                    const map = {
                        logo: this.$refs.fileLogo,
                        bismillah: this.$refs.fileBismillah,
                        stempel: this.$refs.fileStempel,
                        ttd_ketua: this.$refs.fileTtdKetua,
                        ttd_sekretaris: this.$refs.fileTtdSekretaris,
                    };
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
                            this.pesanGalat = 'Gagal menyimpan. Pastikan seluruh kolom teks utama terisi dan gambar berformat PNG/JPG/WEBP.';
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
