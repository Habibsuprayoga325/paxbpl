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

        /* Top Dark Green Studio Header (ala SIMBA dengan warna HMI resmi) */
        .ws-header {
            background: #0B3B21; color: #FFFFFF; padding: 6px 14px 10px;
            border-bottom: 1px solid #082B18; flex-shrink: 0;
        }
        .ws-menubar {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            margin-bottom: 8px; flex-wrap: wrap;
        }
        .ws-menu-btn {
            background: transparent; border: 0; color: rgba(255,255,255,0.9);
            font-size: 12px; font-weight: 600; padding: 5px 9px; border-radius: 6px;
            cursor: pointer; display: inline-flex; align-items: center; gap: 5px;
        }
        .ws-menu-btn:hover { background: rgba(255,255,255,0.14); color: #FFFFFF; }

        /* Ribbon Toolbar Putih Membulat ala MS Word / SIMBA */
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
        .ws-sep { width: 1px; height: 20px; background: #DCE3DF; margin: 0 4px; flex-shrink: 0; }
        .ws-table-bar {
            margin-top: 6px; background: #EBF4EE; border: 1px solid #B7D8C2; border-radius: 8px;
            padding: 4px 10px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
            font-size: 11px; color: #0B3B21;
        }
        .ws-table-bar button {
            padding: 3px 8px; border-radius: 5px; border: 1px solid #B7D8C2; background: #FFFFFF;
            color: #0B3B21; font-size: 11px; font-weight: 600; cursor: pointer;
        }
        .ws-table-bar button:hover { background: #0F6A36; color: #FFFFFF; border-color: #0F6A36; }
        .ws-table-bar button.bahaya { color: #B42318; border-color: #F2B8B5; }
        .ws-table-bar button.bahaya:hover { background: #B42318; color: #FFFFFF; border-color: #B42318; }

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
            padding: 28px 38px 34px;
        }
        .ws-locked-band {
            background: #F8FAF8; border: 1px dashed #B9C8BF; border-radius: 6px;
            padding: 10px 14px; user-select: none;
        }
        .ws-editable {
            outline: none; min-height: 280px; padding: 14px 4px;
            color: #141A17;
        }
        .ws-editable:focus { background: #FCFDFC; }
        .ws-editable p { margin: 4px 0 8px; }
        .ws-editable h1 { font-size: 1.35em; font-weight: 700; margin: 10px 0 6px; }
        .ws-editable h2 { font-size: 1.18em; font-weight: 700; margin: 10px 0 5px; }
        .ws-editable h3 {
            font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1em; font-weight: 700;
            color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 12px 0 6px;
        }
        .ws-editable ul, .ws-editable ol { margin: 4px 0 8px 22px; padding: 0; }
        .ws-editable li { margin-bottom: 3px; }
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
        .ws-editable hr.ws-page-break {
            border: 0; border-top: 2px dashed #0F6A36; margin: 18px 0; position: relative;
        }
        .ws-inline-date {
            border: 0; border-bottom: 1px dashed #CBD4CF; background: transparent;
            font: inherit; color: inherit; padding: 1px 3px; width: 175px; outline: none;
        }
        .ws-inline-date:focus { border-bottom-color: #0F6A36; background: #F4F9F5; }

        /* Right Pane: Live A4 Preview + Search Bar + Zoom (ala SIMBA) */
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
            border: 1px solid #CBD4CF; padding: 44px 50px;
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
        .a4-rich h1 { font-size: 1.35em; font-weight: 700; margin: 10px 0 6px; }
        .a4-rich h2 { font-size: 1.18em; font-weight: 700; margin: 10px 0 5px; }
        .a4-rich h3 {
            font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1em; font-weight: 700;
            color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 12px 0 6px;
        }
        .a4-rich ul, .a4-rich ol { margin: 4px 0 8px 22px; padding: 0; }
        .a4-rich li { margin-bottom: 3px; }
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
        .a4-rich hr.ws-page-break { border: 0; border-top: 1px dashed #9AA8A0; margin: 16px 0; }
        .a4-rich mark.ws-hl { background: #FDE68A; color: #141A17; padding: 0 2px; border-radius: 2px; }
        .a4-ttd-wrap { position: relative; margin-top: 8px; }
        .a4-stempel { position: absolute; left: 50%; top: 2px; transform: translateX(-50%); width: 100px; opacity: 0.85; pointer-events: none; }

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
            .a4-page { width: 100%; min-height: auto; padding: 24px; }
        }
    </style>
</head>
<body>
    @php
        $isSk = in_array($jenis, ['sk_mot', 'sk_screener'], true);
        $isMandat = $jenis === 'surat_mandat';
        $isBa = $jenis === 'berita_acara';
        $labelJenis = \App\Models\WorkspaceDokumen::labelJenis($jenis);
        $bawaanReset = app(\App\Services\WorkspaceService::class)->pastikanHtmlTerisi($jenis, app(\App\Services\WorkspaceService::class)->kontenBawaan($jenis), true);
    @endphp

    <div class="ws-shell"
         x-data="workspaceWordStudio({
            jenis: @js($jenis),
            sumberTipe: @js($sumberTipe),
            sumberId: @js($sumberId),
            judul: @js($judulDok),
            konten: @js($konten),
            bawaan: @js($bawaanReset),
            urlSimpan: @js(route('workspace.editor.simpan', $jenis)),
            csrf: @js(csrf_token()),
         })"
         x-init="initStudio()"
         @keydown.ctrl.s.prevent="simpanManual()"
         @keydown.meta.s.prevent="simpanManual()"
         @click.away="tutupMenu()">

        {{-- ================= HEADER + RIBBON ALA MICROSOFT WORD & SIMBA ================= --}}
        <header class="ws-header">
            {{-- BARIS 1: MENU UTAMA --}}
            <div class="ws-menubar">
                <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                    <a href="{{ $urlKembali }}" class="ws-menu-btn" style="background: rgba(255,255,255,0.12);">
                        &larr; {{ $peran === 'super_admin' ? 'Workspace' : 'Kembali' }}
                    </a>

                    <button type="button" class="ws-menu-btn" title="Undo (Ctrl+Z)" @mousedown.prevent @click="exec('undo')">&#8630;</button>
                    <button type="button" class="ws-menu-btn" title="Redo (Ctrl+Y)" @mousedown.prevent @click="exec('redo')">&#8631;</button>

                    {{-- Menu File --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('file')">File &#9662;</button>
                        <div x-show="menuAktif === 'file'" x-cloak class="absolute left-0 mt-1 w-52 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg py-1 z-50 text-xs">
                            <button type="button" @click="simpanManual(); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold flex justify-between cursor-pointer">
                                <span>Simpan Dokumen</span><span class="font-mono text-ink-500">Ctrl+S</span>
                            </button>
                            <button type="button" @click="ekspor('formPdf'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold text-hmi-800 cursor-pointer">
                                Save As &rarr; Unduh PDF (A4)
                            </button>
                            <button type="button" @click="ekspor('formCsv'); tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold cursor-pointer">
                                Save As &rarr; Unduh CSV (Tabel)
                            </button>
                            <div class="border-t border-line-200 my-1"></div>
                            <button type="button" @click="konfirmasiReset = true; tutupMenu()" class="w-full text-left px-3.5 py-2 hover:bg-danger-50 text-danger-700 font-semibold cursor-pointer">
                                Reset ke Format Bawaan
                            </button>
                        </div>
                    </div>

                    {{-- Menu Layout --}}
                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="toggleMenu('layout')">Layout &#9662;</button>
                        <div x-show="menuAktif === 'layout'" x-cloak @click.stop class="absolute left-0 mt-1 w-64 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg p-3.5 z-50 text-xs space-y-3">
                            <div>
                                <label class="block font-semibold text-ink-800 mb-1">Jenis Huruf Dokumen</label>
                                <select x-model="layout.font_family" @change="tandaiBerubah()" class="w-full rounded border border-line-300 px-2.5 py-1.5 text-xs">
                                    <option value="serif">Serif Resmi (Georgia / Times)</option>
                                    <option value="sans">Sans-Serif Modern</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block font-semibold text-ink-800 mb-1">Ukuran Font</label>
                                    <select x-model.number="layout.font_size" @change="tandaiBerubah()" class="w-full rounded border border-line-300 px-2 py-1.5 text-xs font-mono">
                                        <option :value="10">10 pt</option>
                                        <option :value="11">11 pt</option>
                                        <option :value="12">12 pt</option>
                                        <option :value="13">13 pt</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-ink-800 mb-1">Spasi Baris</label>
                                    <select x-model.number="layout.line_height" @change="tandaiBerubah()" class="w-full rounded border border-line-300 px-2 py-1.5 text-xs font-mono">
                                        <option :value="1.3">1.3</option>
                                        <option :value="1.5">1.5</option>
                                        <option :value="1.75">1.75</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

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
                        {{ $labelJenis }} &middot; {{ \Illuminate\Support\Str::limit($judulDok, 42) }}
                    </span>
                </div>

                {{-- KANAN: AUTO SAVE + TOMBOL EKSPOR --}}
                <div class="flex items-center gap-2.5 shrink-0">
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

            {{-- BARIS 2: TOOLBAR FORMAT ALA MICROSOFT WORD --}}
            <div class="ws-ribbon">
                <select @change="terapkanBlok($event.target.value); $event.target.value='p'" class="rounded border border-line-200 px-2 py-1 text-xs font-semibold text-ink-800 bg-canvas cursor-pointer" title="Gaya Paragraf">
                    <option value="p">Paragraf</option>
                    <option value="h1">Judul Besar (H1)</option>
                    <option value="h2">Sub Judul (H2)</option>
                    <option value="h3">Bagian (H3)</option>
                </select>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" :class="{ aktif: fmt.bold }" title="Tebal (Ctrl+B)" @mousedown.prevent @click="exec('bold')"><strong>B</strong></button>
                <button type="button" class="ws-tbtn" :class="{ aktif: fmt.italic }" title="Miring (Ctrl+I)" @mousedown.prevent @click="exec('italic')"><em>I</em></button>
                <button type="button" class="ws-tbtn" :class="{ aktif: fmt.underline }" title="Garis Bawah (Ctrl+U)" @mousedown.prevent @click="exec('underline')"><span style="text-decoration: underline;">U</span></button>
                <button type="button" class="ws-tbtn" :class="{ aktif: fmt.strike }" title="Coret" @mousedown.prevent @click="exec('strikeThrough')"><span style="text-decoration: line-through;">S</span></button>

                <span class="ws-sep"></span>

                {{-- Daftar & Format Penomoran --}}
                <div class="relative">
                    <button type="button" class="ws-tbtn" :class="{ aktif: fmt.ol }" title="Penomoran (1., a., i.)" @mousedown.prevent @click.stop="toggleMenu('penomoran')">1. &#9662;</button>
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

                {{-- Sisipkan Tabel, Pemisah Halaman, Reset Paragraf, Bersihkan Format (Tx) --}}
                <button type="button" class="ws-tbtn" title="Sisipkan Tabel" @mousedown.prevent @click="sisipkanTabel()">+ Tabel</button>
                <button type="button" class="ws-tbtn" title="Sisipkan Pemisah Halaman (Page Break)" @mousedown.prevent @click="sisipkanPageBreak()">Page Break</button>
                <button type="button" class="ws-tbtn" title="Reset ke Paragraf Standar" @mousedown.prevent @click="resetParagraf()">&para; Reset</button>
                <button type="button" class="ws-tbtn" title="Bersihkan Format Teks (Tx)" @mousedown.prevent @click="bersihkanFormat()">T<sub>x</sub></button>
            </div>

            {{-- SUB-TOOLBAR KONTEKSTUAL TABEL (MUNCUL OTOMATIS SAAT KURSOR DI DALAM TABEL) --}}
            <div x-show="dalamTabel" x-cloak class="ws-table-bar" @mousedown.prevent>
                <span class="font-bold uppercase tracking-wider">Alat Tabel:</span>
                <button type="button" @click="tambahBarisTabel('bawah')">+ Baris Bawah</button>
                <button type="button" @click="tambahBarisTabel('atas')">+ Baris Atas</button>
                <button type="button" @click="tambahKolomTabel()">+ Kolom</button>
                <button type="button" @click="hapusBarisTabel()" class="bahaya">- Hapus Baris</button>
                <button type="button" @click="hapusKolomTabel()" class="bahaya">- Hapus Kolom</button>
                <button type="button" @click="hapusTabelAktif()" class="bahaya">Hapus Tabel</button>
            </div>
        </header>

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
                        <button type="button" class="ws-tree-item" style="font-weight: 500;" @click="fokusEditor('utama')">Isi &amp; Redaksi Dokumen</button>
                        <button type="button" class="ws-tree-item" style="font-weight: 500;" @click="scrollKe('word-tanggal')">Tanggal Penetapan</button>
                    </div>

                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'lampiran' }" @click="bukaLampiran()">
                        <span>LAMPIRAN</span>
                        <span class="text-[10px] text-hmi-700" x-text="punyaLampiran ? 'Aktif' : '+ Buat'"></span>
                    </button>

                    <button type="button" class="ws-tree-item mt-1" @click="scrollKe('word-footer')">
                        <span>FOOTER &amp; TTD</span>
                        <span class="text-[10px] text-gold-700">Kunci</span>
                    </button>

                    @if($peran === 'super_admin')
                        <div class="mt-4 pt-3 border-t border-line-200">
                            <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
                               class="block w-full text-center px-2.5 py-2 rounded-md border border-line-300 bg-canvas hover:bg-hmi-50 text-[11px] font-semibold text-hmi-900">
                                Atur Header &amp; Footer Kunci
                            </a>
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

            {{-- PANE 2 (TENGAH): EDITOR MENULIS LANGSUNG ALA MICROSOFT WORD (TANPA FORM BOX!) --}}
            <main class="ws-word-pane">
                @if(session('sukses'))
                    <div class="max-w-2xl mx-auto mb-3 rounded-md bg-hmi-50 border border-hmi-200 text-hmi-900 px-4 py-2 text-xs font-semibold">
                        {{ session('sukses') }}
                    </div>
                @endif

                <div class="ws-word-sheet" :style="gayaFontDokumen">
                    {{-- HEADER TERKUNCI (TIDAK BISA DIEDIT) --}}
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

                    {{-- KANVAS MENULIS LANGSUNG (PERSIS MICROSOFT WORD!) --}}
                    <div x-ref="editorBody"
                         contenteditable="true"
                         spellcheck="false"
                         class="ws-editable"
                         @focus="editorAktif = 'body'; bagianAktif = 'utama'"
                         @input="syncDariEditor()"
                         @keyup="cekKonteksKursor()"
                         @mouseup="cekKonteksKursor()"></div>

                    {{-- BARIS TANGGAL PENETAPAN (INLINE LANGSUNG DI KERTAS, BUKAN FORM CARD) --}}
                    <div id="word-tanggal" class="mt-4 pt-2 flex justify-end">
                        <table style="border-collapse: collapse; font-size: 0.94em;">
                            <tr>
                                <td style="padding: 1px 4px; width: 95px;">Ditetapkan di</td>
                                <td style="padding: 1px 4px;">:</td>
                                <td style="padding: 1px 4px;">
                                    <input type="text" x-model="tempatTetap" @input="tandaiBerubah()" class="ws-inline-date" placeholder="Bekasi">
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 1px 4px;">Pada Tanggal</td>
                                <td style="padding: 1px 4px;">:</td>
                                <td style="padding: 1px 4px;">
                                    <input type="text" x-model="tanggalHijriah" @input="tandaiBerubah()" class="ws-inline-date" style="border-bottom: 1px solid #141A17;" placeholder="24 Rajab 1446 H">
                                </td>
                            </tr>
                            <tr>
                                <td></td>
                                <td></td>
                                <td style="padding: 2px 4px 1px;">
                                    <input type="text" x-model="tanggalMasehi" @input="tandaiBerubah()" class="ws-inline-date" placeholder="24 Januari 2025 M">
                                </td>
                            </tr>
                        </table>
                    </div>

                    {{-- FOOTER TERKUNCI (TIDAK BISA DIEDIT) --}}
                    <div id="word-footer" class="ws-locked-band mt-5" contenteditable="false">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gold-700" style="font-family: 'Plus Jakarta Sans', sans-serif;">Footer, Stempel, &amp; TTD Pengurus (Terkunci)</span>
                            <span class="px-2 py-0.5 rounded bg-gold-50 border border-gold-200 text-gold-700 text-[10px] font-bold" style="font-family: 'Plus Jakarta Sans', sans-serif;">Terkunci</span>
                        </div>
                        <div class="text-xs italic font-bold mb-1">{{ $hf['salam_penutup'] }}</div>
                        <div class="text-center text-[11px] font-bold">{{ $hf['penandatangan_instansi'] }}</div>
                        <div class="mt-2 grid grid-cols-2 gap-4 text-center text-[11px]">
                            <div>
                                <div class="font-bold underline">{{ $hf['ketua_nama'] }}</div>
                                <div class="text-ink-600">{{ $hf['ketua_jabatan'] }}</div>
                            </div>
                            <div>
                                <div class="font-bold underline">{{ $hf['sekretaris_nama'] }}</div>
                                <div class="text-ink-600">{{ $hf['sekretaris_jabatan'] }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- PEMISAH HALAMAN 2: LAMPIRAN (BISA DIEDIT LANGSUNG ALA WORD!) --}}
                    <div id="word-lampiran" class="mt-8 pt-6" style="border-top: 2px dashed #B9C8BF;" x-show="punyaLampiran" x-cloak>
                        <div class="flex items-center justify-between gap-2 mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-hmi-800">Halaman 2 &mdash; Lampiran (Edit Langsung di Tabel / Teks)</span>
                            <button type="button" @click="hapusLampiran()" class="text-[11px] font-semibold text-danger-700 hover:underline cursor-pointer">
                                Kosongkan Lampiran
                            </button>
                        </div>

                        <div x-ref="editorLampiran"
                             contenteditable="true"
                             spellcheck="false"
                             class="ws-editable"
                             style="min-height: 160px;"
                             @focus="editorAktif = 'lampiran'; bagianAktif = 'lampiran'"
                             @input="syncDariEditor()"
                             @keyup="cekKonteksKursor()"
                             @mouseup="cekKonteksKursor()"></div>
                    </div>

                    <div class="mt-6 text-center" x-show="! punyaLampiran" x-cloak style="font-family: 'Plus Jakarta Sans', sans-serif;">
                        <button type="button" @click="bukaLampiran()"
                                class="px-4 py-2 rounded-md border border-line-300 bg-canvas hover:bg-hmi-50 text-xs font-semibold text-hmi-900 cursor-pointer">
                            + Tambah Halaman Lampiran (Tabel)
                        </button>
                    </div>
                </div>
            </main>

            {{-- PANE 3 (KANAN): LIVE A4 PREVIEW DENGAN PENCARIAN & ZOOM (PERSIS SIMBA!) --}}
            <section class="ws-preview-pane">
                {{-- Top Bar Preview: Cari di preview... + Zoom - 80% + --}}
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

                {{-- Kertas A4 Live Preview (Halaman 1 & Halaman 2) --}}
                <div class="ws-preview-scroll">
                    <div class="a4-scale-wrap" :style="'transform: scale(' + (zoom / 100) + ');'">
                        {{-- HALAMAN 1 --}}
                        <div class="a4-page" :style="gayaFontDokumen">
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

                            {{-- ISI LIVE DARI WORD EDITOR --}}
                            <div class="a4-rich" x-html="previewBodyHtml"></div>

                            {{-- FOOTER TERKUNCI --}}
                            <div style="font-style: italic; font-weight: 700; margin: 16px 0 10px;">{{ $hf['salam_penutup'] }}</div>

                            <table style="width: 260px; margin-left: auto; border-collapse: collapse; font-size: 0.94em; margin-bottom: 14px;">
                                <tr>
                                    <td style="width: 96px;">Ditetapkan di</td>
                                    <td style="width: 10px;">:</td>
                                    <td x-text="tempatTetap || '{{ $hf['tempat_default'] }}'"></td>
                                </tr>
                                <tr>
                                    <td>Pada Tanggal</td>
                                    <td>:</td>
                                    <td style="border-bottom: 1px solid #141A17; padding-bottom: 2px;" x-text="tanggalHijriah"></td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td></td>
                                    <td style="padding-top: 2px;" x-text="tanggalMasehi"></td>
                                </tr>
                            </table>

                            <div style="text-align: center; font-weight: 700; font-size: 0.94em; margin-bottom: 8px;">
                                PENGURUS<br>
                                {{ $hf['penandatangan_instansi'] }}
                            </div>

                            <div class="a4-ttd-wrap">
                                @if($hf['stempel_base64'])
                                    <img src="{{ $hf['stempel_base64'] }}" alt="Stempel" class="a4-stempel" style="width: {{ $hf['stempel_width'] ?? 96 }}px;">
                                @endif
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td style="width: 50%; text-align: center; vertical-align: bottom; padding: 0 12px;">
                                            <div style="height: {{ ($hf['ttd_height'] ?? 62) + 6 }}px; display: flex; align-items: center; justify-content: center;">
                                                @if($hf['ttd_ketua_base64'])
                                                    <img src="{{ $hf['ttd_ketua_base64'] }}" alt="TTD Ketua" style="max-height: {{ $hf['ttd_height'] ?? 62 }}px; max-width: 165px;">
                                                @endif
                                            </div>
                                            <div style="font-weight: 700; text-decoration: underline; font-size: 0.94em;">{{ $hf['ketua_nama'] }}</div>
                                            <div style="font-weight: 700; font-size: 0.9em;">{{ $hf['ketua_jabatan'] }}</div>
                                        </td>
                                        <td style="width: 50%; text-align: center; vertical-align: bottom; padding: 0 12px;">
                                            <div style="height: {{ ($hf['ttd_height'] ?? 62) + 6 }}px; display: flex; align-items: center; justify-content: center;">
                                                @if($hf['ttd_sekretaris_base64'])
                                                    <img src="{{ $hf['ttd_sekretaris_base64'] }}" alt="TTD Sekretaris" style="max-height: {{ $hf['ttd_height'] ?? 62 }}px; max-width: 165px;">
                                                @endif
                                            </div>
                                            <div style="font-weight: 700; text-decoration: underline; font-size: 0.94em;">{{ $hf['sekretaris_nama'] }}</div>
                                            <div style="font-weight: 700; font-size: 0.9em;">{{ $hf['sekretaris_jabatan'] }}</div>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        {{-- HALAMAN 2: LAMPIRAN LIVE --}}
                        <template x-if="punyaLampiran && lampiranHtml.trim() !== ''">
                            <div class="a4-page" style="min-height: 680px;" :style="gayaFontDokumen">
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

        {{-- ================= MODAL REPLACE TEXT (CARI & GANTI) ================= --}}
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

        {{-- ================= MODAL KONFIRMASI RESET FORMAT ================= --}}
        <div x-show="konfirmasiReset" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="konfirmasiReset = false">
            <div class="bg-white rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3">
                <h3 class="text-sm font-bold text-ink-950">Reset ke Format Bawaan?</h3>
                <p class="text-xs text-ink-600 leading-relaxed">Seluruh teks di kanvas editor akan dikembalikan ke format bawaan standar dokumen ini. Header &amp; Footer tetap terkunci.</p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="konfirmasiReset = false" class="px-3.5 py-1.5 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="button" @click="resetKeBawaan(); konfirmasiReset = false" class="px-4 py-1.5 rounded-md bg-danger-600 text-white text-xs font-semibold cursor-pointer">Ya, Reset</button>
                </div>
            </div>
        </div>

        {{-- ================= MODAL PANDUAN SINGKAT ================= --}}
        <div x-show="modalPanduan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPanduan = false">
            <div class="bg-white rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs text-ink-600">
                <h3 class="text-sm font-bold text-ink-950">Panduan Menulis di Workspace</h3>
                <ul class="space-y-1.5 list-disc pl-4 leading-relaxed">
                    <li>Klik langsung pada teks di panel tengah untuk menulis dan mengedit persis seperti di Microsoft Word.</li>
                    <li><strong>Header (Kop &amp; Bismillah)</strong> serta <strong>Footer (Stempel &amp; TTD)</strong> dikunci otomatis agar seluruh laporan &amp; SK selalu seragam.</li>
                    <li>Klik di dalam sel tabel mana pun untuk memunculkan <strong>Alat Tabel</strong> (+ Baris, + Kolom, Hapus Baris/Kolom).</li>
                    <li>Pratinjau kertas <strong>A4 di panel kanan</strong> langsung menyesuaikan setiap ketikan secara real-time.</li>
                    <li>Aktifkan <strong>Auto Save</strong> atau tekan <strong class="font-mono">Ctrl+S</strong> untuk menyimpan, lalu klik <strong>Unduh PDF</strong> atau <strong>CSV</strong>.</li>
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
                sumberTipe: cfg.sumberTipe,
                sumberId: cfg.sumberId,
                judulWorkspace: cfg.judul,
                konten: cfg.konten,
                bawaan: cfg.bawaan,
                urlSimpan: cfg.urlSimpan,
                csrf: cfg.csrf,

                bodyHtml: cfg.konten.body_html || '',
                lampiranHtml: cfg.konten.lampiran_html || '',
                tempatTetap: cfg.konten.tempat_tetap || 'Bekasi',
                tanggalHijriah: cfg.konten.tanggal_hijriah || '1448 H',
                tanggalMasehi: cfg.konten.tanggal_masehi || '',
                layout: Object.assign({ font_size: 11, line_height: 1.5, font_family: 'serif' }, cfg.konten.layout || {}),
                punyaLampiran: Boolean((cfg.konten.lampiran_html || '').trim() !== ''),

                zoom: 82,
                autoSave: true,
                statusSimpan: 'tersimpan',
                waktuSimpan: '',
                timerAutoSave: null,
                sidebarLipat: false,
                menuAktif: '',
                bagianAktif: 'utama',
                editorAktif: 'body',
                dalamTabel: false,
                selAktif: null,
                fmt: { bold: false, italic: false, underline: false, strike: false, ol: false, ul: false, left: false, center: false, right: false, justify: false },

                cariPreview: '',
                jumlahCocok: 0,
                modalReplace: false,
                replaceCari: '',
                replaceGanti: '',
                replacePesan: '',
                konfirmasiReset: false,
                modalPanduan: false,

                get gayaFontDokumen() {
                    const ff = this.layout.font_family === 'sans'
                        ? "'Plus Jakarta Sans', system-ui, sans-serif"
                        : "Georgia, 'Times New Roman', serif";
                    return `font-family: ${ff}; font-size: ${Number(this.layout.font_size) + 1.2}px; line-height: ${this.layout.line_height};`;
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
                scrollKe(id) {
                    const el = document.getElementById(id);
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
                            this.tandaiBerubah();
                        });
                    } else {
                        this.fokusEditor('lampiran');
                    }
                },
                hapusLampiran() {
                    this.lampiranHtml = '';
                    this.punyaLampiran = false;
                    if (this.$refs.editorLampiran) this.$refs.editorLampiran.innerHTML = '';
                    this.tandaiBerubah();
                },

                syncDariEditor() {
                    if (this.$refs.editorBody) {
                        this.bodyHtml = this.$refs.editorBody.innerHTML;
                    }
                    if (this.$refs.editorLampiran && this.punyaLampiran) {
                        this.lampiranHtml = this.$refs.editorLampiran.innerHTML;
                    }
                    this.cekKonteksKursor();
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

                // ---- Perintah Format ala Microsoft Word ----
                exec(cmd, val = null) {
                    const target = this.editorAktif === 'lampiran' && this.punyaLampiran
                        ? this.$refs.editorLampiran
                        : this.$refs.editorBody;
                    if (target && !target.contains(document.activeElement)) {
                        target.focus();
                    }
                    document.execCommand(cmd, false, val);
                    this.syncDariEditor();
                },
                terapkanBlok(tag) {
                    this.exec('formatBlock', '<' + tag + '>');
                },
                terapkanPenomoran(listType) {
                    this.exec('insertOrderedList');
                    const sel = window.getSelection();
                    let node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
                    const ol = node ? node.closest('ol') : null;
                    if (ol) {
                        ol.style.listStyleType = listType;
                        this.syncDariEditor();
                    }
                },
                sisipkanTabel() {
                    const html = '<table class="ws-table" style="width: 100%; border-collapse: collapse;"><thead><tr><th>Kolom 1</th><th>Kolom 2</th><th>Kolom 3</th></tr></thead><tbody><tr><td>Isi 1</td><td>Isi 2</td><td>Isi 3</td></tr></tbody></table><p><br></p>';
                    this.exec('insertHTML', html);
                },
                sisipkanPageBreak() {
                    this.exec('insertHTML', '<hr class="ws-page-break"><p><br></p>');
                },
                resetParagraf() {
                    this.exec('formatBlock', '<p>');
                    this.exec('removeFormat');
                    this.exec('justifyFull');
                },
                bersihkanFormat() {
                    this.exec('removeFormat');
                },

                // ---- Deteksi Konteks Kursor & Alat Tabel Kontekstual ----
                cekKonteksKursor() {
                    try {
                        this.fmt.bold = document.queryCommandState('bold');
                        this.fmt.italic = document.queryCommandState('italic');
                        this.fmt.underline = document.queryCommandState('underline');
                        this.fmt.strike = document.queryCommandState('strikeThrough');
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
                    this.dalamTabel = Boolean(dalamEd);
                    this.selAktif = dalamEd ? cell : null;
                },
                tambahBarisTabel(posisi) {
                    if (!this.selAktif) return;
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
                    this.syncDariEditor();
                },
                tambahKolomTabel() {
                    if (!this.selAktif) return;
                    const table = this.selAktif.closest('table');
                    if (!table) return;
                    table.querySelectorAll('tr').forEach((row) => {
                        const isHead = row.parentElement && row.parentElement.tagName === 'THEAD';
                        const cell = document.createElement(isHead ? 'th' : 'td');
                        cell.textContent = isHead ? 'Kolom Baru' : '';
                        row.appendChild(cell);
                    });
                    this.syncDariEditor();
                },
                hapusBarisTabel() {
                    if (!this.selAktif) return;
                    const tr = this.selAktif.closest('tr');
                    const table = this.selAktif.closest('table');
                    if (!tr || !table) return;
                    if (table.querySelectorAll('tr').length <= 1) {
                        table.remove();
                    } else {
                        tr.remove();
                    }
                    this.dalamTabel = false;
                    this.selAktif = null;
                    this.syncDariEditor();
                },
                hapusKolomTabel() {
                    if (!this.selAktif) return;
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
                    this.syncDariEditor();
                },
                hapusTabelAktif() {
                    if (!this.selAktif) return;
                    const table = this.selAktif.closest('table');
                    if (table) table.remove();
                    this.dalamTabel = false;
                    this.selAktif = null;
                    this.syncDariEditor();
                },

                // ---- Replace Text & Cari di Preview ----
                jalankanReplace() {
                    const cari = this.replaceCari;
                    if (!cari) return;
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
                    this.syncDariEditor();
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
                    this.bodyHtml = this.bawaan.body_html || '';
                    this.lampiranHtml = this.bawaan.lampiran_html || '';
                    this.tempatTetap = this.bawaan.tempat_tetap || 'Bekasi';
                    this.tanggalHijriah = this.bawaan.tanggal_hijriah || '1448 H';
                    this.tanggalMasehi = this.bawaan.tanggal_masehi || '';
                    this.punyaLampiran = Boolean(this.lampiranHtml.trim() !== '');
                    if (this.$refs.editorBody) this.$refs.editorBody.innerHTML = this.bodyHtml;
                    this.$nextTick(() => {
                        if (this.$refs.editorLampiran) this.$refs.editorLampiran.innerHTML = this.lampiranHtml;
                    });
                    this.tandaiBerubah();
                },
                bangunPayloadKonten() {
                    return Object.assign({}, this.konten, {
                        body_html: this.bodyHtml,
                        lampiran_html: this.punyaLampiran ? this.lampiranHtml : '',
                        tempat_tetap: this.tempatTetap,
                        tanggal_hijriah: this.tanggalHijriah,
                        tanggal_masehi: this.tanggalMasehi,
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
        }
    </script>
</body>
</html>
