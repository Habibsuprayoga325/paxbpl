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
        body { margin: 0; background: #EAEEEC; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #141A17; }

        .ws-shell { display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .ws-topbar {
            background: #0B3B21; color: #FFFFFF; height: 52px; padding: 0 16px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            border-bottom: 1px solid #082B18; flex-shrink: 0;
        }
        .ws-body { display: flex; flex: 1; min-height: 0; overflow: hidden; }
        .ws-outline {
            width: 224px; background: #FFFFFF; border-right: 1px solid #D8E0DC;
            overflow-y: auto; flex-shrink: 0; padding: 14px 12px;
        }
        .ws-editor-pane {
            flex: 1 1 46%; background: #F7F8F7; border-right: 1px solid #D8E0DC;
            overflow-y: auto; padding: 20px; min-width: 0;
        }
        .ws-preview-pane {
            flex: 1 1 54%; background: #E3E8E5; overflow: auto;
            padding: 20px; display: flex; flex-direction: column; align-items: center; gap: 20px;
        }
        .a4-scale-wrap { transform-origin: top center; }
        .a4-page {
            width: 720px; min-height: 1018px; background: #FFFFFF;
            border: 1px solid #CBD4CF; padding: 44px 50px;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 12.5px; line-height: 1.55; color: #141A17;
            box-sizing: border-box; position: relative;
        }
        .a4-kop { border-bottom: 3px double #0B3B21; padding-bottom: 10px; margin-bottom: 14px; display: flex; align-items: center; gap: 14px; }
        .a4-kop-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 800; color: #0B3B21; text-align: center; }
        .a4-kop-sub { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11px; font-weight: 700; text-align: center; }
        .a4-kop-addr { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 9.5px; color: #526058; text-align: center; margin-top: 2px; }
        .a4-judul-sk { text-align: center; font-size: 14.5px; font-weight: 700; letter-spacing: 2.5px; }
        .a4-sub { text-align: center; font-size: 11.5px; font-weight: 700; margin-top: 2px; }
        .a4-diktum { width: 100%; border-collapse: collapse; margin: 6px 0 8px; }
        .a4-diktum td { vertical-align: top; padding: 3px 2px; text-align: justify; }
        .a4-diktum td.lbl { width: 122px; font-weight: 700; text-align: left; }
        .a4-diktum td.col { width: 14px; text-align: center; }
        .a4-meta { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        .a4-meta td, .a4-meta th { padding: 4px 6px; vertical-align: top; text-align: left; }
        .a4-meta.bordered th, .a4-meta.bordered td { border: 1px solid #CBD4CF; font-size: 11.5px; }
        .a4-meta.bordered th { background: #EBF4EE; color: #0B3B21; width: 170px; font-family: 'Plus Jakarta Sans', sans-serif; }
        .a4-tbl { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11.5px; }
        .a4-tbl th, .a4-tbl td { border: 1px solid #9AA8A0; padding: 6px 8px; text-align: left; vertical-align: top; }
        .a4-tbl th { background: #EBF4EE; color: #0B3B21; font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700; }
        .a4-ttd-wrap { position: relative; margin-top: 8px; }
        .a4-stempel { position: absolute; left: 50%; top: 2px; transform: translateX(-50%); width: 100px; opacity: 0.85; pointer-events: none; }

        @media (max-width: 1100px) {
            .ws-shell { height: auto; overflow: visible; }
            .ws-body { flex-direction: column; overflow: visible; }
            .ws-outline { width: 100%; border-right: 0; border-bottom: 1px solid #D8E0DC; }
            .ws-editor-pane { border-right: 0; border-bottom: 1px solid #D8E0DC; }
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
    @endphp

    <div class="ws-shell"
         x-data="{
            jenis: @js($jenis),
            zoom: 88,
            judulWorkspace: @js($judulDok),
            konten: @js($konten),
            tambahBaris() {
                if (!Array.isArray(this.konten.lampiran_rows)) {
                    this.konten.lampiran_rows = [];
                }
                if (this.jenis === 'sk_mot' || this.jenis === 'sk_screener') {
                    this.konten.lampiran_rows.push({ nama: '', peran: this.jenis === 'sk_mot' ? 'Anggota' : 'Tim Screener' });
                } else {
                    this.konten.lampiran_rows.push({ nama: '', kolom2: 'Hadir', kolom3: 'Hadir', catatan: '-' });
                }
            },
            hapusBaris(idx) {
                this.konten.lampiran_rows.splice(idx, 1);
            },
            scrollKe(id) {
                const el = document.getElementById(id);
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            },
            kirimForm(refName) {
                const form = this.$refs[refName];
                if (!form) return;
                form.querySelector('input[name=konten_json]').value = JSON.stringify(this.konten);
                const jInput = form.querySelector('input[name=judul_workspace]');
                if (jInput) jInput.value = this.judulWorkspace;
                form.submit();
            }
         }">

        {{-- TOP STUDIO BAR (HIJAU HMI SOLID ALA SIMBA) --}}
        <header class="ws-topbar">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ $urlKembali }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold shrink-0"
                   style="background: rgba(255,255,255,0.12); color: #FFFFFF;">
                    &larr; {{ $peran === 'super_admin' ? 'Workspace' : 'Kembali' }}
                </a>
                <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo" class="w-7 h-7 rounded bg-white p-0.5 shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase shrink-0" style="background: rgba(255,255,255,0.18);">{{ $labelJenis }}</span>
                        <span class="text-xs sm:text-sm font-bold truncate" x-text="judulWorkspace"></span>
                    </div>
                    <div class="text-[11px] truncate" style="color: rgba(255,255,255,0.75);">
                        Header &amp; Footer Terkunci &middot; {{ $sumberTipe === 'template' ? 'Mode Format Baku Super Admin' : 'Pratinjau & Edit Isi Dokumen' }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <div class="flex items-center rounded-md overflow-hidden text-[11px] font-mono" style="border: 1px solid rgba(255,255,255,0.25);">
                    <button type="button" @click="zoom = 75" class="px-2 py-1 cursor-pointer" :style="zoom === 75 ? 'background:#FFFFFF;color:#0B3B21;font-weight:700' : 'color:#FFFFFF'">75%</button>
                    <button type="button" @click="zoom = 88" class="px-2 py-1 cursor-pointer" :style="zoom === 88 ? 'background:#FFFFFF;color:#0B3B21;font-weight:700' : 'color:#FFFFFF'">88%</button>
                    <button type="button" @click="zoom = 100" class="px-2 py-1 cursor-pointer" :style="zoom === 100 ? 'background:#FFFFFF;color:#0B3B21;font-weight:700' : 'color:#FFFFFF'">100%</button>
                </div>

                <button type="button" @click="kirimForm('formSimpan')"
                        class="px-3.5 py-1.5 rounded-md text-xs font-semibold cursor-pointer"
                        style="background: #FFFFFF; color: #0B3B21;">
                    Simpan Isi
                </button>
                <button type="button" @click="kirimForm('formPdf')"
                        class="px-3.5 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-600 text-white text-xs font-semibold cursor-pointer"
                        style="border: 1px solid rgba(255,255,255,0.28);">
                    Unduh PDF
                </button>
                <button type="button" @click="kirimForm('formCsv')"
                        class="px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer"
                        style="background: rgba(255,255,255,0.14); color: #FFFFFF; border: 1px solid rgba(255,255,255,0.25);">
                    Unduh CSV
                </button>
            </div>
        </header>

        {{-- FORM TERSEMBUNYI UNTUK SIMPAN, EKSPOR PDF, & EKSPOR CSV --}}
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

        {{-- 3-PANE SPLIT STUDIO BODY --}}
        <div class="ws-body">
            {{-- PANE 1 (KIRI): OUTLINE STRUKTUR DOKUMEN & PEMILIH SUMBER DATA --}}
            <aside class="ws-outline space-y-5">
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-ink-500 px-2 mb-2">Struktur Dokumen</div>
                    <nav class="space-y-1 text-xs">
                        <button type="button" @click="scrollKe('bag-header')" class="w-full text-left px-2.5 py-1.5 rounded hover:bg-canvas text-ink-600 flex items-center justify-between cursor-pointer">
                            <span>Header &amp; Kop</span>
                            <span class="text-[10px] font-semibold text-gold-700">Kunci</span>
                        </button>
                        <button type="button" @click="scrollKe('bag-identitas')" class="w-full text-left px-2.5 py-1.5 rounded hover:bg-hmi-50 text-ink-950 font-semibold cursor-pointer">
                            Identitas &amp; Nomor
                        </button>
                        <button type="button" @click="scrollKe('bag-isi')" class="w-full text-left px-2.5 py-1.5 rounded hover:bg-hmi-50 text-ink-950 font-semibold cursor-pointer">
                            {{ $isSk ? 'Diktum & Ketetapan' : ($isMandat ? 'Data Kader & Mandat' : 'Pembahasan & Notulensi') }}
                        </button>
                        @if($isSk || $isBa)
                            <button type="button" @click="scrollKe('bag-lampiran')" class="w-full text-left px-2.5 py-1.5 rounded hover:bg-hmi-50 text-ink-950 font-semibold cursor-pointer">
                                Lampiran / Tabel
                            </button>
                        @endif
                        <button type="button" @click="scrollKe('bag-footer')" class="w-full text-left px-2.5 py-1.5 rounded hover:bg-canvas text-ink-600 flex items-center justify-between cursor-pointer">
                            <span>Footer &amp; TTD</span>
                            <span class="text-[10px] font-semibold text-gold-700">Kunci</span>
                        </button>
                    </nav>
                </div>

                @if(count($daftarSumber) > 0)
                    <div class="pt-4 border-t border-line-200">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-ink-500 px-2 mb-2">Data Dokumen</div>
                        <div class="space-y-1">
                            @foreach($daftarSumber as $src)
                                <a href="{{ $src['url'] }}"
                                   class="block px-2.5 py-1.5 rounded text-xs truncate {{ $src['aktif'] ? 'bg-hmi-700 text-white font-semibold' : 'text-ink-800 hover:bg-canvas' }}"
                                   title="{{ $src['label'] }}">
                                    {{ $src['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($peran === 'super_admin')
                    <div class="pt-4 border-t border-line-200">
                        <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
                           class="block w-full text-center px-3 py-2 rounded-md border border-line-300 bg-canvas hover:bg-hmi-50 text-xs font-semibold text-hmi-900">
                            Atur Header &amp; Footer
                        </a>
                    </div>
                @endif
            </aside>

            {{-- PANE 2 (TENGAH): EDITOR ISI DOKUMEN (HEADER & FOOTER TERKUNCI) --}}
            <section class="ws-editor-pane space-y-4">
                @if(session('sukses'))
                    <div class="rounded-md bg-hmi-50 border border-hmi-200 text-hmi-900 px-4 py-2.5 text-xs font-semibold">
                        {{ session('sukses') }}
                    </div>
                @endif
                @if(session('galat'))
                    <div class="rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-4 py-2.5 text-xs font-semibold">
                        {{ session('galat') }}
                    </div>
                @endif

                {{-- Status Header Terkunci --}}
                <div id="bag-header" class="bg-white border border-line-200 rounded-lg p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-gold-700">Header Terkunci (Tidak Dapat Diubah di Editor)</div>
                        <div class="text-xs font-semibold text-ink-950 truncate mt-0.5">{{ $hf['baris1'] }} &mdash; {{ $hf['baris2'] }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[10px] font-bold uppercase shrink-0">Terkunci</span>
                </div>

                {{-- Bagian Identitas & Nomor --}}
                <div id="bag-identitas" class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-hmi-900">Identitas &amp; Nomor Dokumen</h2>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Judul Dokumen</label>
                            <input type="text" x-model="konten.judul_dokumen" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Nomor Dokumen</label>
                            <input type="text" x-model="konten.nomor" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Sub Instansi / Pengurus</label>
                        <input type="text" x-model="konten.sub_instansi" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                    </div>

                    @if($isSk)
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Tentang (Judul Pengesahan SK)</label>
                            <textarea rows="2" x-model="konten.tentang" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                    @endif
                </div>

                {{-- Bagian Isi Utama Sesuai Jenis --}}
                <div id="bag-isi" class="bg-white border border-line-200 rounded-lg p-5 space-y-3.5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-hmi-900">
                        {{ $isSk ? 'Isi Diktum & Ketetapan SK' : ($isMandat ? 'Identitas Kader & Isi Mandat' : 'Detail Kegiatan & Notulensi Berita Acara') }}
                    </h2>

                    @if($isSk)
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Kalimat Pembuka</label>
                            <textarea rows="2" x-model="konten.pembuka" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">MENIMBANG</label>
                            <textarea rows="3" x-model="konten.menimbang" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">MENGINGAT</label>
                            <textarea rows="3" x-model="konten.mengingat" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">MEMPERHATIKAN</label>
                            <textarea rows="3" x-model="konten.memperhatikan" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">MEMUTUSKAN / MENETAPKAN</label>
                            <textarea rows="4" x-model="konten.menetapkan" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                    @elseif($isMandat)
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Kalimat Pembuka</label>
                            <textarea rows="2" x-model="konten.pembuka" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Kader</label>
                                <input type="text" x-model="konten.nama_kader" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Komisariat</label>
                                <input type="text" x-model="konten.komisariat" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Asal Kampus / NIM</label>
                                <input type="text" x-model="konten.kampus" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Jenjang Pelatihan</label>
                                <input type="text" x-model="konten.jenjang" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Penyelenggara</label>
                                <input type="text" x-model="konten.penyelenggara" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Tanggal Pelaksanaan</label>
                                <input type="text" x-model="konten.tanggal_kegiatan" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Isi Mandat</label>
                            <textarea rows="3" x-model="konten.isi_mandat" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Penutup</label>
                            <textarea rows="2" x-model="konten.penutup" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                    @else
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Jenis Kegiatan</label>
                                <input type="text" x-model="konten.jenis_kegiatan" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Kegiatan</label>
                                <input type="text" x-model="konten.nama_kegiatan" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Hari / Tanggal &amp; Waktu (WIB)</label>
                                <input type="text" x-model="konten.tanggal_waktu" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Tempat</label>
                                <input type="text" x-model="konten.tempat" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Penyelenggara</label>
                                <input type="text" x-model="konten.penyelenggara" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Pemateri / Pimpinan</label>
                                <input type="text" x-model="konten.pemateri_pimpinan" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Notulis</label>
                            <input type="text" x-model="konten.notulis" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Ringkasan &amp; Pembahasan</label>
                            <textarea rows="3" x-model="konten.ringkasan" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Poin Penting</label>
                            <textarea rows="3" x-model="konten.poin_penting" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Tindak Lanjut</label>
                            <textarea rows="3" x-model="konten.tindak_lanjut" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Keterangan / Peserta Lainnya</label>
                            <textarea rows="2" x-model="konten.hadir_lainnya" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs"></textarea>
                        </div>
                    @endif

                    {{-- Tempat & Tanggal Penetapan --}}
                    <div class="pt-3 border-t border-line-200 grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Ditetapkan di</label>
                            <input type="text" x-model="konten.tempat_tetap" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Tanggal Hijriah</label>
                            <input type="text" x-model="konten.tanggal_hijriah" placeholder="24 Rajab 1446 H" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Tanggal Masehi</label>
                            <input type="text" x-model="konten.tanggal_masehi" placeholder="24 Januari 2025 M" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                        </div>
                    </div>
                </div>

                {{-- Bagian Lampiran / Tabel (SK & Berita Acara) --}}
                @if($isSk || $isBa)
                    <div id="bag-lampiran" class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-hmi-900">
                                {{ $isSk ? 'Lampiran — Daftar Susunan Tim' : 'Lampiran — Daftar Peserta & Kehadiran' }}
                            </h2>
                            <button type="button" @click="tambahBaris()"
                                    class="px-2.5 py-1 rounded bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                + Tambah Baris
                            </button>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Judul Lampiran</label>
                            <input type="text" x-model="konten.lampiran_judul" class="w-full rounded-md border border-line-300 px-3 py-1.5 text-xs">
                        </div>

                        <div class="space-y-2">
                            <template x-for="(row, idx) in (konten.lampiran_rows || [])" :key="idx">
                                <div class="p-2.5 rounded-md border border-line-200 bg-canvas flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs text-ink-500 w-6" x-text="(idx + 1) + '.'"></span>
                                    @if($isSk)
                                        <input type="text" x-model="row.nama" placeholder="Nama Instruktur" class="flex-1 rounded border border-line-300 bg-white px-2.5 py-1 text-xs" style="min-width: 150px;">
                                        <input type="text" x-model="row.peran" placeholder="Koordinator / Anggota" class="rounded border border-line-300 bg-white px-2.5 py-1 text-xs" style="width: 150px;">
                                    @else
                                        <input type="text" x-model="row.nama" placeholder="Nama Peserta" class="flex-1 rounded border border-line-300 bg-white px-2.5 py-1 text-xs" style="min-width: 130px;">
                                        <input type="text" x-model="row.kolom2" placeholder="Konfirmasi / NIM" class="rounded border border-line-300 bg-white px-2 py-1 text-xs" style="width: 105px;">
                                        <input type="text" x-model="row.kolom3" placeholder="Status / Nilai" class="rounded border border-line-300 bg-white px-2 py-1 text-xs" style="width: 105px;">
                                        <input type="text" x-model="row.catatan" placeholder="Catatan" class="flex-1 rounded border border-line-300 bg-white px-2 py-1 text-xs" style="min-width: 120px;">
                                    @endif
                                    <button type="button" @click="hapusBaris(idx)" class="px-2 py-1 rounded border border-danger-200 text-danger-700 bg-white text-[11px] font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                @endif

                {{-- Status Footer Terkunci --}}
                <div id="bag-footer" class="bg-white border border-line-200 rounded-lg p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-gold-700">Footer &amp; Pengesahan Terkunci</div>
                        <div class="text-xs text-ink-600 mt-0.5">
                            <strong>{{ $hf['ketua_nama'] }}</strong> ({{ $hf['ketua_jabatan'] }}) &amp;
                            <strong>{{ $hf['sekretaris_nama'] }}</strong> ({{ $hf['sekretaris_jabatan'] }})
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[10px] font-bold uppercase shrink-0">Terkunci</span>
                </div>
            </section>

            {{-- PANE 3 (KANAN): PRATINJAU LIVE KERTAS A4 (HALAMAN 1 & HALAMAN 2 LAMPIRAN) --}}
            <section class="ws-preview-pane">
                <div class="a4-scale-wrap space-y-6" :style="'transform: scale(' + (zoom / 100) + ');'">
                    {{-- LEMBAR A4 HALAMAN 1 --}}
                    <div class="a4-page">
                        {{-- HEADER TERKUNCI --}}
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
                                    <img src="{{ $hf['bismillah_base64'] }}" alt="Bismillah" style="max-height: 44px; max-width: 240px; margin: 0 auto;">
                                @else
                                    <div style="font-size: 13px; font-style: italic; font-weight: 700;">Bismillahirrahmanirrahim</div>
                                @endif
                            </div>
                        @endif

                        {{-- ISI DOKUMEN LIVE --}}
                        @if($isSk)
                            <div class="a4-judul-sk" x-text="konten.judul_dokumen || 'SURAT KEPUTUSAN'"></div>
                            <div class="a4-sub" x-text="konten.sub_instansi"></div>
                            <div style="text-align: center; font-size: 11.5px; margin: 4px 0 8px;">
                                Nomor : <span x-text="konten.nomor || '-'"></span>
                            </div>
                            <div style="text-align: center; font-size: 11.5px;">Tentang:</div>
                            <div style="text-align: center; font-size: 12px; font-weight: 700; margin: 2px auto 12px; width: 92%;" x-text="konten.tentang"></div>

                            <p style="text-align: justify; margin: 6px 0 10px;" x-text="konten.pembuka"></p>

                            <table class="a4-diktum">
                                <tr>
                                    <td class="lbl">MENIMBANG</td>
                                    <td class="col">:</td>
                                    <td style="white-space: pre-line;" x-text="konten.menimbang"></td>
                                </tr>
                                <tr>
                                    <td class="lbl">MENGINGAT</td>
                                    <td class="col">:</td>
                                    <td style="white-space: pre-line;" x-text="konten.mengingat"></td>
                                </tr>
                                <tr>
                                    <td class="lbl">MEMPERHATIKAN</td>
                                    <td class="col">:</td>
                                    <td style="white-space: pre-line;" x-text="konten.memperhatikan"></td>
                                </tr>
                            </table>

                            <div style="text-align: center; font-weight: 700; letter-spacing: 2.5px; margin: 12px 0 6px;">MEMUTUSKAN</div>

                            <table class="a4-diktum">
                                <tr>
                                    <td class="lbl">MENETAPKAN</td>
                                    <td class="col">:</td>
                                    <td style="white-space: pre-line;" x-text="konten.menetapkan"></td>
                                </tr>
                            </table>
                        @elseif($isMandat)
                            <div class="a4-judul-sk" style="text-decoration: underline;" x-text="konten.judul_dokumen || 'SURAT MANDAT'"></div>
                            <div class="a4-sub" x-text="konten.sub_instansi"></div>
                            <div style="text-align: center; font-size: 11.5px; margin: 4px 0 14px;">
                                Nomor : <span x-text="konten.nomor || '-'"></span>
                            </div>

                            <p style="text-align: justify; margin: 8px 0 10px;" x-text="konten.pembuka"></p>

                            <table class="a4-meta">
                                <tr><td style="width: 165px;"><strong>Nama Lengkap</strong></td><td style="width: 14px;">:</td><td><strong x-text="konten.nama_kader"></strong></td></tr>
                                <tr><td><strong>Komisariat</strong></td><td>:</td><td x-text="konten.komisariat"></td></tr>
                                <tr><td><strong>Asal Kampus / NIM</strong></td><td>:</td><td x-text="konten.kampus"></td></tr>
                                <tr><td><strong>Jenjang Pelatihan</strong></td><td>:</td><td x-text="konten.jenjang"></td></tr>
                                <tr><td><strong>Penyelenggara</strong></td><td>:</td><td x-text="konten.penyelenggara"></td></tr>
                                <tr><td><strong>Tanggal Pelaksanaan</strong></td><td>:</td><td x-text="konten.tanggal_kegiatan"></td></tr>
                            </table>

                            <p style="text-align: justify; white-space: pre-line; margin: 10px 0;" x-text="konten.isi_mandat"></p>
                            <p style="text-align: justify; white-space: pre-line; margin: 8px 0;" x-text="konten.penutup"></p>
                        @else
                            <div class="a4-judul-sk" style="text-decoration: underline;" x-text="konten.judul_dokumen || 'BERITA ACARA'"></div>
                            <div class="a4-sub" x-text="konten.sub_instansi"></div>
                            <div x-show="konten.nomor && konten.nomor !== '-'" style="text-align: center; font-size: 11.5px; margin: 4px 0 10px;">
                                Nomor : <span x-text="konten.nomor"></span>
                            </div>

                            <table class="a4-meta bordered">
                                <tr><th>Jenis Kegiatan</th><td x-text="konten.jenis_kegiatan"></td></tr>
                                <tr><th>Nama Kegiatan</th><td><strong x-text="konten.nama_kegiatan"></strong></td></tr>
                                <tr><th>Hari / Tanggal &amp; Waktu</th><td x-text="konten.tanggal_waktu"></td></tr>
                                <tr><th>Tempat</th><td x-text="konten.tempat"></td></tr>
                                <tr><th>Penyelenggara</th><td x-text="konten.penyelenggara"></td></tr>
                                <tr x-show="konten.pemateri_pimpinan && konten.pemateri_pimpinan !== '-'"><th>Pemateri / Pimpinan</th><td x-text="konten.pemateri_pimpinan"></td></tr>
                                <tr x-show="konten.notulis && konten.notulis !== '-'"><th>Notulis</th><td x-text="konten.notulis"></td></tr>
                            </table>

                            <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11.5px; font-weight: 700; color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 12px 0 6px;">Ringkasan &amp; Pembahasan</div>
                            <p style="text-align: justify; white-space: pre-line; margin: 0 0 8px;" x-text="konten.ringkasan"></p>

                            <template x-if="konten.poin_penting">
                                <div>
                                    <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11.5px; font-weight: 700; color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 10px 0 6px;">Poin Penting</div>
                                    <p style="text-align: justify; white-space: pre-line; margin: 0 0 8px;" x-text="konten.poin_penting"></p>
                                </div>
                            </template>

                            <template x-if="konten.tindak_lanjut">
                                <div>
                                    <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11.5px; font-weight: 700; color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 10px 0 6px;">Tindak Lanjut</div>
                                    <p style="text-align: justify; white-space: pre-line; margin: 0 0 8px;" x-text="konten.tindak_lanjut"></p>
                                </div>
                            </template>

                            <template x-if="konten.hadir_lainnya">
                                <div>
                                    <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 11.5px; font-weight: 700; color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin: 10px 0 6px;">Keterangan &amp; Peserta Lainnya</div>
                                    <p style="text-align: justify; white-space: pre-line; margin: 0 0 8px;" x-text="konten.hadir_lainnya"></p>
                                </div>
                            </template>
                        @endif

                        {{-- FOOTER TERKUNCI --}}
                        <div style="font-style: italic; font-weight: 700; margin: 16px 0 10px;">{{ $hf['salam_penutup'] }}</div>

                        <table style="width: 260px; margin-left: auto; border-collapse: collapse; font-size: 11.5px; margin-bottom: 14px;">
                            <tr>
                                <td style="width: 96px;">Ditetapkan di</td>
                                <td style="width: 10px;">:</td>
                                <td x-text="konten.tempat_tetap || '{{ $hf['tempat_default'] }}'"></td>
                            </tr>
                            <tr>
                                <td>Pada Tanggal</td>
                                <td>:</td>
                                <td style="border-bottom: 1px solid #141A17; padding-bottom: 2px;" x-text="konten.tanggal_hijriah"></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td></td>
                                <td style="padding-top: 2px;" x-text="konten.tanggal_masehi"></td>
                            </tr>
                        </table>

                        <div style="text-align: center; font-weight: 700; font-size: 11.5px; margin-bottom: 8px;">
                            PENGURUS<br>
                            {{ $hf['penandatangan_instansi'] }}
                        </div>

                        <div class="a4-ttd-wrap">
                            @if($hf['stempel_base64'])
                                <img src="{{ $hf['stempel_base64'] }}" alt="Stempel" class="a4-stempel">
                            @endif
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td style="width: 50%; text-align: center; vertical-align: bottom; padding: 0 12px;">
                                        <div style="height: 68px; display: flex; align-items: center; justify-content: center;">
                                            @if($hf['ttd_ketua_base64'])
                                                <img src="{{ $hf['ttd_ketua_base64'] }}" alt="TTD Ketua" style="max-height: 64px; max-width: 160px;">
                                            @endif
                                        </div>
                                        <div style="font-weight: 700; text-decoration: underline; font-size: 11.5px;">{{ $hf['ketua_nama'] }}</div>
                                        <div style="font-weight: 700; font-size: 11px;">{{ $hf['ketua_jabatan'] }}</div>
                                    </td>
                                    <td style="width: 50%; text-align: center; vertical-align: bottom; padding: 0 12px;">
                                        <div style="height: 68px; display: flex; align-items: center; justify-content: center;">
                                            @if($hf['ttd_sekretaris_base64'])
                                                <img src="{{ $hf['ttd_sekretaris_base64'] }}" alt="TTD Sekretaris" style="max-height: 64px; max-width: 160px;">
                                            @endif
                                        </div>
                                        <div style="font-weight: 700; text-decoration: underline; font-size: 11.5px;">{{ $hf['sekretaris_nama'] }}</div>
                                        <div style="font-weight: 700; font-size: 11px;">{{ $hf['sekretaris_jabatan'] }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- LEMBAR A4 HALAMAN 2 (LAMPIRAN TABEL LIVE) --}}
                    @if($isSk || $isBa)
                        <template x-if="(konten.lampiran_rows || []).length > 0">
                            <div class="a4-page" style="min-height: 680px;">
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

                                <div style="font-weight: 700; margin-bottom: 4px;">Lampiran</div>
                                <div style="margin-bottom: 10px;" x-text="konten.lampiran_judul"></div>

                                @if($isSk)
                                    <table class="a4-tbl">
                                        <thead>
                                            <tr>
                                                <th style="width: 40px;">No</th>
                                                <th>Nama</th>
                                                <th style="width: 190px;">Jabatan / Peran</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="(row, idx) in konten.lampiran_rows" :key="idx">
                                                <tr>
                                                    <td x-text="(idx + 1) + '.'"></td>
                                                    <td x-text="row.nama || '-'"></td>
                                                    <td x-text="row.peran || '-'"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                @else
                                    <table class="a4-tbl">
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
                                            <template x-for="(row, idx) in konten.lampiran_rows" :key="idx">
                                                <tr>
                                                    <td x-text="(idx + 1) + '.'"></td>
                                                    <td x-text="row.nama || '-'"></td>
                                                    <td x-text="row.kolom2 || '-'"></td>
                                                    <td x-text="row.kolom3 || '-'"></td>
                                                    <td x-text="row.catatan || '-'"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                @endif
                            </div>
                        </template>
                    @endif
                </div>
            </section>
        </div>
    </div>
</body>
</html>
