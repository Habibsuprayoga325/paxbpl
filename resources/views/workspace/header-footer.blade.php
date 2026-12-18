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
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            margin-bottom: 8px; flex-wrap: wrap;
        }
        .ws-menu-btn {
            background: transparent; border: 0; color: rgba(255,255,255,0.9);
            font-size: 12px; font-weight: 600; padding: 5px 9px; border-radius: 6px;
            cursor: pointer; display: inline-flex; align-items: center; gap: 5px;
        }
        .ws-menu-btn:hover { background: rgba(255,255,255,0.14); color: #FFFFFF; }

        .ws-ribbon {
            background: #FFFFFF; color: #141A17; border-radius: 10px;
            padding: 5px 10px; display: flex; align-items: center; gap: 6px;
            flex-wrap: wrap; border: 1px solid #D8E0DC;
        }
        .ws-tbtn {
            height: 28px; padding: 0 9px; border-radius: 6px;
            border: 1px solid transparent; background: transparent; color: #24302A;
            font-size: 11.5px; font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        }
        .ws-tbtn:hover { background: #F0F4F2; border-color: #D8E0DC; }
        .ws-tbtn.aktif { background: #E4F2E9; border-color: #9CCBA9; color: #0B3B21; }
        .ws-tbtn.bahaya { color: #B42318; }
        .ws-tbtn.bahaya:hover { background: #FEF3F2; border-color: #F2B8B5; }
        .ws-sep { width: 1px; height: 20px; background: #DCE3DF; margin: 0 3px; flex-shrink: 0; }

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

        /* Center Pane: Kanvas Edit Langsung Header & Footer di Atas Kertas */
        .ws-word-pane {
            flex: 1 1 50%; background: #F5F7F6; border-right: 1px solid #D8E0DC;
            overflow-y: auto; padding: 20px 24px 60px; min-width: 0;
        }
        .ws-word-sheet {
            max-width: 720px; margin: 0 auto; background: #FFFFFF;
            border: 1px solid #D5DDD8; border-radius: 6px;
            padding: 34px 42px 38px;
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
            border: 1px dashed #B9C8BF; border-radius: 6px; padding: 8px 10px;
            background: #FAFBF9; cursor: pointer; transition: border-color 0.12s, background 0.12s;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            min-height: 62px; position: relative;
        }
        .ws-drop-slot:hover { border-color: #0F6A36; background: #F1F8F3; }

        .ws-mid-placeholder {
            margin: 22px 0; padding: 20px 16px; border: 1px dashed #C7D1CB;
            border-radius: 6px; background: #F8FAF9; text-align: center;
            font-family: 'Plus Jakarta Sans', sans-serif; color: #617068; font-size: 11.5px;
            user-select: none;
        }

        /* Right Pane: Live A4 Preview */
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
            width: 720px; min-height: 1186px; background: #FFFFFF;
            border: 1px solid #CBD4CF; padding: 44px 50px;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 12.2px; line-height: 1.5; color: #141A17;
            position: relative; margin-bottom: 20px;
        }
        .a4-kop {
            border-bottom: 3px double #0B3B21; padding-bottom: 10px; margin-bottom: 14px;
            display: flex; align-items: center; gap: 14px;
        }
        .a4-kop-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 800; color: #0B3B21; text-align: center; }
        .a4-kop-sub { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11px; font-weight: 700; text-align: center; }
        .a4-kop-addr { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 9.5px; color: #526058; text-align: center; margin-top: 2px; }
        .a4-ttd-wrap { position: relative; margin-top: 8px; }
        .a4-stempel { position: absolute; left: 50%; top: 2px; transform: translateX(-50%); opacity: 0.85; pointer-events: none; }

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
    <div class="ws-shell"
         x-data="workspaceHeaderFooterStudio({
            hf: @js($hf),
            urlSimpan: @js(route('workspace.header-footer')),
            csrf: @js(csrf_token()),
         })"
         @keydown.ctrl.s.prevent="simpanManual()"
         @keydown.meta.s.prevent="simpanManual()"
         @click.away="menuAktif = ''">

        {{-- ================= HEADER STUDIO + RIBBON ALA MS WORD & SIMBA ================= --}}
        <header class="ws-header">
            <div class="ws-menubar">
                <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                    <a href="{{ route('workspace.index') }}" class="ws-menu-btn" style="background: rgba(255,255,255,0.12);">
                        &larr; Workspace
                    </a>

                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="menuAktif = menuAktif === 'file' ? '' : 'file'">File &#9662;</button>
                        <div x-show="menuAktif === 'file'" x-cloak class="absolute left-0 mt-1 w-56 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg py-1 z-50 text-xs">
                            <button type="button" @click="simpanManual(); menuAktif = ''" class="w-full text-left px-3.5 py-2 hover:bg-canvas font-semibold flex justify-between cursor-pointer">
                                <span>Simpan &amp; Kunci</span><span class="font-mono text-ink-500">Ctrl+S</span>
                            </button>
                            <div class="border-t border-line-200 my-1"></div>
                            <a href="{{ route('workspace.editor', ['jenis' => 'sk_mot']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor SK MoT &rarr;</a>
                            <a href="{{ route('workspace.editor', ['jenis' => 'sk_screener']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor SK Screener &rarr;</a>
                            <a href="{{ route('workspace.editor', ['jenis' => 'surat_mandat']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor Surat Mandat &rarr;</a>
                            <a href="{{ route('workspace.editor', ['jenis' => 'berita_acara']) }}" class="block px-3.5 py-2 hover:bg-canvas text-ink-800">Buka Editor Berita Acara &rarr;</a>
                            <div class="border-t border-line-200 my-1"></div>
                            <a href="{{ route('kop.index') }}" class="block px-3.5 py-2 hover:bg-canvas text-hmi-800 font-semibold">Lihat Menu Kop Surat</a>
                        </div>
                    </div>

                    <div class="relative">
                        <button type="button" class="ws-menu-btn" @click.stop="menuAktif = menuAktif === 'ukuran' ? '' : 'ukuran'">Ukuran Aset &#9662;</button>
                        <div x-show="menuAktif === 'ukuran'" x-cloak @click.stop class="absolute left-0 mt-1 w-64 bg-white text-ink-950 rounded-lg border border-line-200 shadow-lg p-3.5 z-50 text-xs space-y-3">
                            <div>
                                <div class="flex justify-between font-semibold mb-1"><span>Lebar Bismillah</span><span class="font-mono" x-text="form.bismillah_width + 'px'"></span></div>
                                <input type="range" min="100" max="300" step="10" x-model.number="form.bismillah_width" @input="tandaiBerubah()" class="w-full">
                            </div>
                            <div>
                                <div class="flex justify-between font-semibold mb-1"><span>Lebar Stempel</span><span class="font-mono" x-text="form.stempel_width + 'px'"></span></div>
                                <input type="range" min="65" max="150" step="5" x-model.number="form.stempel_width" @input="tandaiBerubah()" class="w-full">
                            </div>
                            <div>
                                <div class="flex justify-between font-semibold mb-1"><span>Tinggi TTD</span><span class="font-mono" x-text="form.ttd_height + 'px'"></span></div>
                                <input type="range" min="44" max="96" step="4" x-model.number="form.ttd_height" @input="tandaiBerubah()" class="w-full">
                            </div>
                        </div>
                    </div>

                    <button type="button" class="ws-menu-btn" @click="modalPanduan = true; menuAktif = ''">Panduan</button>

                    <span class="hidden lg:inline-block px-2 py-0.5 rounded text-[11px] font-semibold" style="background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.88);">
                        Header Terkunci &amp; Preset Footer &middot; Sinkron Kop Surat
                    </span>
                </div>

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
                            class="px-3.5 py-1.5 rounded-md text-xs font-bold cursor-pointer"
                            style="background: #FFFFFF; color: #0B3B21;">
                        Simpan Pengaturan
                    </button>
                </div>
            </div>

            {{-- RIBBON KONTROL CEPAT HEADER, FOOTER, & ASET GAMBAR --}}
            <div class="ws-ribbon">
                <button type="button" class="ws-tbtn" :class="{ aktif: form.tampilkan_kop }"
                        @click="form.tampilkan_kop = !form.tampilkan_kop; tandaiBerubah()">
                    Kop Surat: <span x-text="form.tampilkan_kop ? 'Aktif' : 'Nonaktif'"></span>
                </button>
                <button type="button" class="ws-tbtn" :class="{ aktif: form.tampilkan_bismillah }"
                        @click="form.tampilkan_bismillah = !form.tampilkan_bismillah; tandaiBerubah()">
                    Bismillah: <span x-text="form.tampilkan_bismillah ? 'Aktif' : 'Nonaktif'"></span>
                </button>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" @click="$refs.fileBismillah.click()">+ Unggah Bismillah</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.bismillah" x-cloak @click="hapusGambar('bismillah')">&times;</button>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" @click="$refs.fileStempel.click()">+ Unggah Stempel</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.stempel" x-cloak @click="hapusGambar('stempel')">&times;</button>

                <span class="ws-sep"></span>

                <button type="button" class="ws-tbtn" @click="$refs.fileTtdKetua.click()">+ TTD Ketua</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.ttd_ketua" x-cloak @click="hapusGambar('ttd_ketua')">&times;</button>

                <button type="button" class="ws-tbtn" @click="$refs.fileTtdSekretaris.click()">+ TTD Sekretaris</button>
                <button type="button" class="ws-tbtn bahaya" x-show="previewImg.ttd_sekretaris" x-cloak @click="hapusGambar('ttd_sekretaris')">&times;</button>
            </div>
        </header>

        {{-- INPUT FILE TERSEMBUNYI UNTUK UPLOAD ASET GAMBAR (LANGSUNG PREVIEW LIVE) --}}
        <input type="file" x-ref="fileBismillah" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('bismillah', $event)">
        <input type="file" x-ref="fileStempel" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('stempel', $event)">
        <input type="file" x-ref="fileTtdKetua" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('ttd_ketua', $event)">
        <input type="file" x-ref="fileTtdSekretaris" accept=".png,.jpg,.jpeg,.webp" class="hidden" @change="pilihGambar('ttd_sekretaris', $event)">

        {{-- ================= 3-PANE STUDIO BODY ================= --}}
        <div class="ws-body">
            {{-- PANE 1 (KIRI): OUTLINE HEADER & FOOTER TERKUNCI --}}
            <aside class="ws-outline" :class="{ collapsed: sidebarLipat }">
                <div class="ws-outline-scroll" x-show="! sidebarLipat">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-ink-500 px-2 mb-2">Header &amp; Preset Footer</div>

                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'kop' }" @click="bagianAktif = 'kop'; scrollKe('hf-kop')">
                        <span>1. KOP SURAT</span>
                        <span class="text-[10px] text-hmi-700" x-text="form.tampilkan_kop ? 'Aktif' : 'Off'"></span>
                    </button>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'bismillah' }" @click="bagianAktif = 'bismillah'; scrollKe('hf-bismillah')">
                        <span>2. BISMILLAH</span>
                        <span class="text-[10px] text-hmi-700" x-text="previewImg.bismillah ? 'PNG' : (form.tampilkan_bismillah ? 'Teks' : 'Off')"></span>
                    </button>
                    <div class="my-2 px-2 py-1.5 rounded bg-canvas border border-line-200 text-[10.5px] text-ink-500">
                        Isi Dokumen (SK / Mandat / BA) diedit pada masing-masing editor.
                    </div>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'salam' }" @click="bagianAktif = 'salam'; scrollKe('hf-salam')">
                        <span>3. SALAM &amp; KOTA</span>
                    </button>
                    <button type="button" class="ws-tree-item" :class="{ aktif: bagianAktif === 'ttd' }" @click="bagianAktif = 'ttd'; scrollKe('hf-ttd')">
                        <span>4. STEMPEL &amp; TTD</span>
                        <span class="text-[10px] text-hmi-700" x-text="(previewImg.stempel ? 1 : 0) + (previewImg.ttd_ketua ? 1 : 0) + (previewImg.ttd_sekretaris ? 1 : 0) + '/3'"></span>
                    </button>

                    <div class="mt-4 pt-3 border-t border-line-200 space-y-1.5">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-ink-500 px-2">Buka Editor Dokumen</div>
                        @foreach(['sk_mot' => 'SK MoT', 'sk_screener' => 'SK Screener', 'surat_mandat' => 'Surat Mandat', 'berita_acara' => 'Berita Acara'] as $jk => $jl)
                            <a href="{{ route('workspace.editor', ['jenis' => $jk]) }}"
                               class="block px-2.5 py-1.5 rounded text-xs text-ink-800 hover:bg-hmi-50 hover:text-hmi-900 font-semibold">
                                {{ $jl }} &rarr;
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="ws-outline-footer">
                    <span x-show="! sidebarLipat" class="truncate"
                          :class="statusSimpan === 'tersimpan' ? 'text-hmi-700' : (statusSimpan === 'menyimpan' ? 'text-gold-700' : 'text-ink-600')"
                          x-text="labelStatusSimpan"></span>
                    <button type="button" @click="sidebarLipat = !sidebarLipat"
                            class="px-1.5 py-0.5 rounded hover:bg-canvas text-ink-600 cursor-pointer"
                            x-text="sidebarLipat ? '&rsaquo;' : '&lsaquo;'"></button>
                </div>
            </aside>

            {{-- PANE 2 (TENGAH): KANVAS EDIT LANGSUNG HEADER & FOOTER DI ATAS KERTAS (TANPA FORM BOX!) --}}
            <main class="ws-word-pane">
                @if(session('sukses'))
                    <div class="max-w-2xl mx-auto mb-3 rounded-md bg-hmi-50 border border-hmi-200 text-hmi-900 px-4 py-2 text-xs font-semibold">
                        {{ session('sukses') }}
                    </div>
                @endif
                <div x-show="pesanGalat" x-cloak class="max-w-2xl mx-auto mb-3 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-4 py-2 text-xs font-semibold" x-text="pesanGalat"></div>

                <div class="ws-word-sheet">
                    {{-- BAGIAN 1: KOP SURAT (KLIK LANGSUNG DI TEKS UNTUK MENGUBAH!) --}}
                    <div id="hf-kop" @click="bagianAktif = 'kop'">
                        <div class="flex items-center justify-between mb-2" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-hmi-800">Header 1 &mdash; Kop Surat Resmi (Klik Teks Langsung untuk Mengubah)</span>
                            <span class="text-[10px] font-semibold text-ink-500">Sinkron otomatis ke menu Kop Surat</span>
                        </div>

                        <div x-show="form.tampilkan_kop" class="a4-kop" style="margin-bottom: 10px;">
                            @if($hf['logo_base64'])
                                <img src="{{ $hf['logo_base64'] }}" alt="Logo" style="width: 58px; height: 58px; object-fit: contain; flex-shrink: 0;">
                            @endif
                            <div style="flex: 1; text-align: center; min-width: 0;">
                                <input type="text" x-model="form.baris1" @input="tandaiBerubah()"
                                       class="ws-inline-field a4-kop-title" style="font-size: 13px;" placeholder="Baris 1 (Nama Organisasi)">
                                <input type="text" x-model="form.baris2" @input="tandaiBerubah()"
                                       class="ws-inline-field a4-kop-sub" placeholder="Baris 2 (Cabang)">
                                <textarea rows="2" x-model="form.baris3" @input="tandaiBerubah()"
                                          class="ws-inline-field a4-kop-sub" style="resize: none; line-height: 1.3;" placeholder="Baris 3 (Bidang / Lembaga)"></textarea>
                                <input type="text" x-model="form.alamat" @input="tandaiBerubah()"
                                       class="ws-inline-field a4-kop-addr" placeholder="Alamat Sekretariat">
                                <input type="text" x-model="form.kontak" @input="tandaiBerubah()"
                                       class="ws-inline-field a4-kop-addr" placeholder="Kontak / Email">
                            </div>
                            <div style="width: 58px; flex-shrink: 0;"></div>
                        </div>

                        <div x-show="! form.tampilkan_kop" x-cloak class="p-3 rounded border border-dashed border-line-300 text-center text-xs text-ink-500 mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            Kop Surat sedang disembunyikan (aktifkan kembali lewat tombol <strong>Kop Surat</strong> di toolbar atas).
                        </div>
                    </div>

                    {{-- BAGIAN 2: KALIGRAFI BISMILLAH (KLIK UNTUK UNGGAH PNG/JPG) --}}
                    <div id="hf-bismillah" @click="bagianAktif = 'bismillah'" class="mt-3">
                        <div x-show="form.tampilkan_bismillah" class="ws-drop-slot" @click="$refs.fileBismillah.click()" title="Klik untuk mengunggah gambar kaligrafi Bismillah (PNG transparan)">
                            <template x-if="previewImg.bismillah">
                                <img :src="previewImg.bismillah" alt="Bismillah" :style="'max-width:' + form.bismillah_width + 'px; max-height: 54px; object-fit: contain;'">
                            </template>
                            <template x-if="! previewImg.bismillah">
                                <div class="text-center">
                                    <div style="font-size: 13px; font-style: italic; font-weight: 700;">Bismillahirrahmanirrahim</div>
                                    <div class="text-[10.5px] text-hmi-700 mt-0.5" style="font-family: 'Plus Jakarta Sans', sans-serif;">Klik di sini untuk mengunggah gambar Kaligrafi Bismillah (PNG/JPG)</div>
                                </div>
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
                                    <td style="border-bottom: 1px solid #141A17; color: #617068; padding: 1px 4px;">[Tanggal Hijriah per dokumen]</td>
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

                    {{-- BAGIAN 4: STEMPEL & TTD PENGURUS (KLIK LANGSUNG DI KERTAS!) --}}
                    <div id="hf-ttd" @click="bagianAktif = 'ttd'">
                        <div class="grid grid-cols-3 gap-3 items-end mb-2">
                            {{-- Slot TTD Kiri (Ketua Umum) --}}
                            <div class="ws-drop-slot" @click="$refs.fileTtdKetua.click()" title="Klik untuk mengunggah gambar TTD Ketua Umum">
                                <template x-if="previewImg.ttd_ketua">
                                    <img :src="previewImg.ttd_ketua" alt="TTD Ketua" :style="'max-height:' + form.ttd_height + 'px; max-width: 100%; object-fit: contain;'">
                                </template>
                                <template x-if="! previewImg.ttd_ketua">
                                    <span class="text-[11px] font-semibold text-hmi-800 text-center" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ Klik Unggah<br>TTD Ketua Umum</span>
                                </template>
                            </div>

                            {{-- Slot Stempel Tengah --}}
                            <div class="ws-drop-slot" @click="$refs.fileStempel.click()" title="Klik untuk mengunggah gambar Stempel Resmi">
                                <template x-if="previewImg.stempel">
                                    <img :src="previewImg.stempel" alt="Stempel" :style="'width:' + Math.min(form.stempel_width, 96) + 'px; object-fit: contain;'">
                                </template>
                                <template x-if="! previewImg.stempel">
                                    <span class="text-[11px] font-semibold text-gold-700 text-center" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ Klik Unggah<br>Stempel Resmi</span>
                                </template>
                            </div>

                            {{-- Slot TTD Kanan (Sekretaris Umum) --}}
                            <div class="ws-drop-slot" @click="$refs.fileTtdSekretaris.click()" title="Klik untuk mengunggah gambar TTD Sekretaris Umum">
                                <template x-if="previewImg.ttd_sekretaris">
                                    <img :src="previewImg.ttd_sekretaris" alt="TTD Sekretaris" :style="'max-height:' + form.ttd_height + 'px; max-width: 100%; object-fit: contain;'">
                                </template>
                                <template x-if="! previewImg.ttd_sekretaris">
                                    <span class="text-[11px] font-semibold text-hmi-800 text-center" style="font-family: 'Plus Jakarta Sans', sans-serif;">+ Klik Unggah<br>TTD Sekretaris</span>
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

            {{-- PANE 3 (KANAN): LIVE A4 PREVIEW LENGKAP DENGAN HEADER & FOOTER TERKUNCI --}}
            <section class="ws-preview-pane">
                <div class="ws-preview-bar">
                    <div class="flex items-center gap-1.5 text-xs">
                        <span class="font-semibold text-ink-600 mr-1">Pratinjau pada:</span>
                        <button type="button" @click="contoh = 'sk'" class="px-2.5 py-1 rounded text-xs font-semibold cursor-pointer"
                                :class="contoh === 'sk' ? 'bg-hmi-700 text-white' : 'bg-canvas border border-line-200 text-ink-800'">SK MoT</button>
                        <button type="button" @click="contoh = 'mandat'" class="px-2.5 py-1 rounded text-xs font-semibold cursor-pointer"
                                :class="contoh === 'mandat' ? 'bg-hmi-700 text-white' : 'bg-canvas border border-line-200 text-ink-800'">Surat Mandat</button>
                        <button type="button" @click="contoh = 'ba'" class="px-2.5 py-1 rounded text-xs font-semibold cursor-pointer"
                                :class="contoh === 'ba' ? 'bg-hmi-700 text-white' : 'bg-canvas border border-line-200 text-ink-800'">Berita Acara</button>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0 font-mono text-xs">
                        <button type="button" @click="zoom = Math.max(60, zoom - 10)" class="px-2 py-1 rounded border border-line-300 bg-canvas hover:bg-hmi-50 cursor-pointer">&minus;</button>
                        <span class="w-11 text-center font-semibold text-ink-800" x-text="zoom + '%'"></span>
                        <button type="button" @click="zoom = Math.min(120, zoom + 10)" class="px-2 py-1 rounded border border-line-300 bg-canvas hover:bg-hmi-50 cursor-pointer">+</button>
                    </div>
                </div>

                <div class="ws-preview-scroll">
                    <div class="a4-scale-wrap" :style="'transform: scale(' + (zoom / 100) + ');'">
                        <div class="a4-page">
                            {{-- LIVE HEADER --}}
                            <div x-show="form.tampilkan_kop" class="a4-kop">
                                @if($hf['logo_base64'])
                                    <img src="{{ $hf['logo_base64'] }}" alt="Logo" style="width: 58px; height: 58px; object-fit: contain; flex-shrink: 0;">
                                @endif
                                <div style="flex: 1;">
                                    <div class="a4-kop-title" x-text="form.baris1 || '-'"></div>
                                    <div class="a4-kop-sub" x-text="form.baris2 || '-'"></div>
                                    <div class="a4-kop-sub" x-text="form.baris3 || '-'"></div>
                                    <div class="a4-kop-addr"><span x-text="form.alamat || '-'"></span> &middot; <span x-text="form.kontak || '-'"></span></div>
                                </div>
                                <div style="width: 58px; flex-shrink: 0;"></div>
                            </div>

                            <div x-show="form.tampilkan_bismillah && contoh !== 'ba'" style="text-align: center; margin: 6px 0 10px;">
                                <template x-if="previewImg.bismillah">
                                    <img :src="previewImg.bismillah" alt="Bismillah" :style="'max-width:' + form.bismillah_width + 'px; max-height: 54px; margin: 0 auto; object-fit: contain;'">
                                </template>
                                <template x-if="! previewImg.bismillah">
                                    <div style="font-size: 13px; font-style: italic; font-weight: 700;">Bismillahirrahmanirrahim</div>
                                </template>
                            </div>

                            {{-- CONTOH ISI TENGAH (KONTEKS REALISTIS) --}}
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

                            {{-- LIVE FOOTER (SEJAJAR KIRI DI KOLOM KANAN: TANGGAL, PENGURUS, STEMPEL, TTD & NAMA SEKRETARIS) --}}
                            <div style="font-style: italic; font-weight: 700; margin: 18px 0 10px;" x-text="form.salam_penutup || 'Billahittaufiq wal hidayah'"></div>

                            <div class="a4-ttd-wrap">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td style="width: 48%; text-align: left; vertical-align: bottom; padding: 0 12px 0 16px;">
                                            <div style="position: relative; width: 100%; padding-top: 6px;">
                                                <div :style="'min-height:' + (form.ttd_height + 12) + 'px; display:flex; align-items:flex-end; justify-content:flex-start;'">
                                                    <template x-if="previewImg.ttd_ketua">
                                                        <img :src="previewImg.ttd_ketua" alt="TTD Ketua" :style="'position: relative; z-index: 2; max-height:' + form.ttd_height + 'px; max-width: 165px;'">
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
                                                    <td style="border-bottom: 1px solid #141A17; padding-bottom: 2px;">24 Rajab 1446 H</td>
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
                                                    <img :src="previewImg.stempel" alt="Stempel" :style="'position: absolute; left: -24px; top: -20px; width:' + form.stempel_width + 'px; opacity: 0.85; z-index: 1; pointer-events: none;'">
                                                </template>
                                                <div :style="'min-height:' + (form.ttd_height + 12) + 'px; display:flex; align-items:flex-end; justify-content:flex-start;'">
                                                    <template x-if="previewImg.ttd_sekretaris">
                                                        <img :src="previewImg.ttd_sekretaris" alt="TTD Sekretaris" :style="'position: relative; z-index: 2; max-height:' + form.ttd_height + 'px; max-width: 165px; margin-left: 8px;'">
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

        {{-- MODAL PANDUAN --}}
        <div x-show="modalPanduan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalPanduan = false">
            <div class="bg-white rounded-lg border border-line-200 max-w-md w-full p-5 space-y-3 text-xs text-ink-600">
                <h3 class="text-sm font-bold text-ink-950">Panduan Header &amp; Footer Terkunci</h3>
                <ul class="space-y-1.5 list-disc pl-4 leading-relaxed">
                    <li>Klik langsung teks pada Kop Surat, Salam Penutup, Tempat, Nama Instansi, Ketua Umum, atau Sekretaris Umum di lembar kertas tengah untuk mengubahnya.</li>
                    <li>Klik langsung kotak <strong>Bismillah</strong>, <strong>Stempel</strong>, atau <strong>TTD</strong> (atau tombol di toolbar atas) untuk mengunggah gambar PNG transparan.</li>
                    <li>Gunakan menu <strong>Ukuran Aset</strong> di bar atas untuk menyesuaikan lebar Bismillah, lebar Stempel, dan tinggi TTD secara live di pratinjau Legal kanan.</li>
                    <li>Seluruh perubahan otomatis tersinkron ke <strong>Kop Surat</strong>, seluruh 4 editor <strong>Workspace</strong>, dan <strong>PDF Legal</strong> yang diterbitkan sistem.</li>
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
                form: {
                    baris1: cfg.hf.baris1 || '',
                    baris2: cfg.hf.baris2 || '',
                    baris3: cfg.hf.baris3 || '',
                    alamat: cfg.hf.alamat || '',
                    kontak: cfg.hf.kontak || '',
                    tampilkan_kop: Boolean(cfg.hf.tampilkan_kop),
                    tampilkan_bismillah: Boolean(cfg.hf.tampilkan_bismillah),
                    bismillah_width: Number(cfg.hf.bismillah_width || 200),
                    salam_penutup: cfg.hf.salam_penutup || 'Billahittaufiq wal hidayah',
                    tempat_default: cfg.hf.tempat_default || 'Kabupaten Bekasi',
                    penandatangan_instansi: cfg.hf.penandatangan_instansi || '',
                    ketua_nama: cfg.hf.ketua_nama || 'KETUA UMUM',
                    ketua_jabatan: cfg.hf.ketua_jabatan || 'KETUA UMUM',
                    sekretaris_nama: cfg.hf.sekretaris_nama || 'SEKRETARIS UMUM',
                    sekretaris_jabatan: cfg.hf.sekretaris_jabatan || 'SEKRETARIS UMUM',
                    stempel_width: Number(cfg.hf.stempel_width || 96),
                    ttd_height: Number(cfg.hf.ttd_height || 62),
                },
                previewImg: {
                    bismillah: cfg.hf.bismillah_base64 || null,
                    stempel: cfg.hf.stempel_base64 || null,
                    ttd_ketua: cfg.hf.ttd_ketua_base64 || null,
                    ttd_sekretaris: cfg.hf.ttd_sekretaris_base64 || null,
                },
                pendingFiles: { bismillah: null, stempel: null, ttd_ketua: null, ttd_sekretaris: null },
                hapusFlags: { bismillah: false, stempel: false, ttd_ketua: false, ttd_sekretaris: false },

                zoom: 82,
                contoh: 'sk',
                autoSave: true,
                statusSimpan: 'tersimpan',
                waktuSimpan: '',
                timerAutoSave: null,
                sidebarLipat: false,
                menuAktif: '',
                bagianAktif: 'kop',
                modalPanduan: false,
                pesanGalat: '',

                get labelStatusSimpan() {
                    if (this.statusSimpan === 'menyimpan') return 'Menyimpan...';
                    if (this.statusSimpan === 'belum') return 'Belum disimpan';
                    return this.waktuSimpan ? ('Tersimpan ' + this.waktuSimpan) : 'Sudah tersimpan';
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
                    };
                    reader.readAsDataURL(file);
                    this.tandaiBerubah();
                },
                hapusGambar(kunci) {
                    this.previewImg[kunci] = null;
                    this.pendingFiles[kunci] = null;
                    this.hapusFlags[kunci] = true;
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
                            if (typeof v === 'boolean') {
                                fd.append(k, v ? '1' : '0');
                            } else {
                                fd.append(k, String(v ?? ''));
                            }
                        });
                        ['bismillah', 'stempel', 'ttd_ketua', 'ttd_sekretaris'].forEach((k) => {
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
                            this.pendingFiles = { bismillah: null, stempel: null, ttd_ketua: null, ttd_sekretaris: null };
                            this.hapusFlags = { bismillah: false, stempel: false, ttd_ketua: false, ttd_sekretaris: false };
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
