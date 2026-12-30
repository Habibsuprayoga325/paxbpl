<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judulDok }} — Workspace · Sistem Integrasi Kaderisasi dan Administrasi Elektronik</title>
    <link rel="icon" href="{{ asset('images/ikon/favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/ikon/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bookman-font.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workspace-rt-editor.css') }}?v={{ @filemtime(public_path('css/workspace-rt-editor.css')) ?: '1' }}">
</head>
<body>
<div class="ws">
    {{-- BILAH ATAS RUANG TULIS (1 BARIS BERSIH — PERSIS GAMBAR 2) --}}
    <header class="ws-top">
        <a class="btn btn-ghost btn-sm" href="{{ $urlKembali }}" title="Kembali ke {{ $labelKembali ?? 'halaman sebelumnya' }}">&larr; {{ $labelKembali ?? 'Workspace' }}</a>
        <span class="unit-chip" id="unitChip" title="Unit: kop surat, penanda tangan, dan penomoran surat ini">{{ \App\Models\WorkspaceDokumen::labelUnit($kopTipe) }}</span>
        <input class="ws-title" id="docTitle" value="{{ $judulDok }}" aria-label="Nama surat di daftar" title="Nama surat di daftar Buku Agenda">
        <span class="save-state" id="saveState"><i></i><span>Tersimpan</span></span>
        <div class="spacer"></div>
        <div class="seg" id="modeSeg" role="group" aria-label="Mode tampilan">
            <button type="button" data-mode="write">Tulis</button>
            <button type="button" data-mode="split" class="on">Tulis + Pratinjau</button>
            <button type="button" data-mode="preview">Pratinjau<span class="seg-x"> Saja</span></button>
        </div>
        <button type="button" class="btn btn-sm data-btn" id="btnData" title="Nomor, tanggal, perihal, tujuan (Ctrl+Shift+D)">
            Data Surat <span class="data-badge" id="dataBadge" hidden></span>
        </button>
        <button type="button" class="btn btn-sm" id="btnFocus" title="Ctrl+Shift+F">Mode Fokus</button>
        <button type="button" class="btn btn-sm" id="btnFormat" title="Huruf, ukuran, spasi, kertas & margin">Format</button>
        <button type="button" class="btn btn-sm btn-ghost" id="btnHelp" title="Panduan menulis">?</button>
        @if(! empty($rtPayload['workflowAction']))
            <button type="button" class="btn btn-sm btn-primary" id="btnWorkflowAction"
                    data-wf-mode="{{ $rtPayload['workflowAction']['mode'] }}"
                    title="{{ $rtPayload['workflowAction']['hint'] }}">
                {{ $rtPayload['workflowAction']['label'] }}
            </button>
        @else
            <button type="button" class="btn btn-sm btn-primary" id="btnSaveManual" title="Simpan perubahan surat ke server (Ctrl+S)">
                Simpan
            </button>
        @endif
        <div style="position:relative">
            <button type="button" class="btn btn-sm" id="btnExport">Ekspor &#9662;</button>
            <div class="export-menu" id="exportMenu">
                <button type="button" class="btn btn-ghost btn-sm" data-export="docx">Word (.docx)</button>
                <button type="button" class="btn btn-ghost btn-sm" data-export="pdf">PDF Resmi (Unduh 1:1)</button>
                <button type="button" class="btn btn-ghost btn-sm" data-export="print" title="Ctrl+P">PDF (Cetak Browser)</button>
                <button type="button" class="btn btn-ghost btn-sm" data-export="csv">Rekap / Lampiran (.csv)</button>
                <button type="button" class="btn btn-ghost btn-sm" data-export="txt">Teks polos (.txt)</button>
            </div>
        </div>
    </header>

    {{-- KANVAS 2 KOLOM 50/50 BERSIH (TULIS KIRI | PRATINJAU KANAN — PERSIS GAMBAR 2) --}}
    <div class="ws-body" id="wsBody">
        <section class="editor-pane">
            <div class="editor-head">
                <div class="src-row">
                    <div class="bab" id="babLabel">ISI {{ strtoupper($jenisDef['nama'] ?? \App\Models\WorkspaceDokumen::labelJenis($jenis)) }}</div>
                    <div class="lamp-free-tabs" id="lampFreeTabs" hidden role="tablist" aria-label="Bagian dokumen Berita Acara">
                        <button type="button" class="lamp-free-tab on" data-pane-tab="body" role="tab" aria-selected="true">Isi Berita Acara</button>
                        <button type="button" class="lamp-free-tab" data-pane-tab="lampiran" role="tab" aria-selected="false">Lampiran (Edit Bebas)</button>
                    </div>
                    <div class="src-actions">
                        <label class="lamp-free-toggle" id="lampFreeToggleWrap" hidden title="Aktifkan atau sembunyikan halaman Lampiran">
                            <input type="checkbox" id="lampFreeToggle">
                            <span>Tampilkan Lampiran</span>
                        </label>
                        <button type="button" class="lamp-note" id="lampNote" hidden title="Format lampiran dibakukan admin; di sini bagian bertanda .... yang diisi">
                            Isi lampiran <span class="data-badge" id="lampBadge" hidden></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- TOOLBAR 2 BARIS RINGKAS RUANG TULIS --}}
            <div class="toolbar" id="toolbar" role="toolbar" aria-label="Format teks">
                <div class="tb-row">
                    <select data-tb="style" aria-label="Gaya teks" title="Gaya baris">
                        <option value="p">Paragraf</option>
                        <option value="h2">Judul bagian</option>
                        <option value="quote">Kutipan</option>
                    </select>
                    <span class="tb-sep"></span>
                    <button type="button" data-tb="bold" title="Tebal (Ctrl+B)" aria-label="Tebal"><b>B</b></button>
                    <button type="button" data-tb="italic" title="Miring (Ctrl+I)" aria-label="Miring"><i style="font-family:Georgia,serif">I</i></button>
                    <button type="button" data-tb="underline" title="Garis bawah (Ctrl+U)" aria-label="Garis bawah"><u>U</u></button>
                    <span class="tb-sep"></span>
                    <span class="sb-wrap" id="sbIsi" role="group" aria-label="Warna, ukuran, dan jarak paragraf"></span>
                </div>
                <div class="tb-row">
                    <button type="button" data-tb="ul" title="Daftar berpoin" aria-label="Daftar berpoin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/></svg></button>
                    <button type="button" data-tb="ol" title="Daftar bernomor" aria-label="Daftar bernomor"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="10" y1="6" x2="20" y2="6"/><line x1="10" y1="12" x2="20" y2="12"/><line x1="10" y1="18" x2="20" y2="18"/><path d="M4 4h1v4"/><path d="M4 10.5h2l-2 3h2"/><path d="M4 16h2v4H4m0-2h2"/></svg></button>
                    <span class="tb-sep"></span>
                    <button type="button" data-tb="left" title="Rata kiri" aria-label="Rata kiri"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="10" x2="14" y2="10"/><line x1="4" y1="14" x2="20" y2="14"/><line x1="4" y1="18" x2="14" y2="18"/></svg></button>
                    <button type="button" data-tb="center" title="Rata tengah" aria-label="Rata tengah"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="7" y1="10" x2="17" y2="10"/><line x1="4" y1="14" x2="20" y2="14"/><line x1="7" y1="18" x2="17" y2="18"/></svg></button>
                    <button type="button" data-tb="justify" title="Rata kiri-kanan" aria-label="Rata kiri-kanan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="10" x2="20" y2="10"/><line x1="4" y1="14" x2="20" y2="14"/><line x1="4" y1="18" x2="20" y2="18"/></svg></button>
                    <span class="tb-sep"></span>
                    <button type="button" data-tb="table" title="Sisipkan tabel" aria-label="Sisipkan tabel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="4" x2="9" y2="20"/><line x1="15" y1="4" x2="15" y2="20"/></svg></button>
                    <button type="button" data-tb="borders" title="Bingkai tabel atau gambar (borders)" aria-label="Bingkai"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="18" height="18" rx="1"/><line x1="3" y1="12" x2="21" y2="12" stroke-dasharray="2 3"/><line x1="12" y1="3" x2="12" y2="21" stroke-dasharray="2 3"/></svg></button>
                    <button type="button" data-tb="image" title="Sisipkan gambar" aria-label="Sisipkan gambar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg></button>
                    <span class="tb-sep"></span>
                    <button type="button" data-tb="detail" class="tb-text" title="Rincian titik dua sejajar">&#8801; Rincian</button>
                    <button type="button" data-tb="phrase" class="tb-text" title="Kalimat pembuka dan penutup surat">&#10077; Kalimat baku</button>
                </div>
            </div>

            <div class="editor-wrap" id="editorWrap">
                <textarea id="editor" aria-label="Isi surat" spellcheck="true" placeholder="Dengan hormat,&#10;&#10;Tulis isi surat di sini. Tidak perlu memikirkan kop, margin, atau letak tanda tangan.&#10;Ketik  Nama : Budi  untuk rincian yang titik duanya sejajar."></textarea>
            </div>

            <div class="editor-foot">
                <span id="wcDoc">0 kata</span>
                <span id="pageEst">1 halaman</span>
                <span class="hint" title="Ctrl+B tebal · Ctrl+I miring · Ctrl+U garis bawah · Ctrl+S simpan · Ctrl+P PDF · Ctrl+Shift+F fokus">Ctrl+S simpan &middot; Ctrl+P PDF</span>
            </div>
        </section>

        {{-- PRATINJAU KANAN + HANDLE TATA LETAK HIJAU LANGSUNG DI KERTAS --}}
        <section class="preview-pane" id="previewPane">
            <div class="preview-layout-bar" id="previewLayoutBar">
                <div class="plb-hint">
                    <span class="plb-dot" aria-hidden="true"></span>
                    <span>Tarik handle hijau langsung di kertas: <b>Blok kanan (&larr;&rarr;)</b>, <b>TTD kiri (&larr;&rarr;)</b>, <b>Ruang TTD (&uarr;&darr;)</b>, &amp; <b>Jarak paragraf/salam (&uarr;&darr;)</b> &middot; klik &amp; <b>tarik sudut TTD/Stempel</b> untuk geser/ubah ukuran.</span>
                    <span class="plb-live" id="dragLiveInfo" hidden></span>
                </div>
                <div class="plb-actions">
                    <button type="button" class="btn btn-sm on" id="btnToggleHandles" aria-pressed="true" title="Tampilkan atau sembunyikan handle hijau tata letak pada kertas pratinjau">Handle Hijau</button>
                    <button type="button" class="btn btn-sm btn-ghost" id="btnResetHandles" title="Kembalikan posisi blok kanan, TTD kiri, ruang TTD, dan jarak ke bawaan jenis surat">Reset Tata Letak</button>
                </div>
            </div>
            <div class="preview-scale" id="preview"></div>
        </section>
    </div>
</div>

{{-- MODAL ISI LAMPIRAN (BAGIAN BERTANDA ....) --}}
<div class="modal-back" id="lampModal">
    <div class="modal lamp-modal" role="dialog" aria-labelledby="lampTitle">
        <div class="data-head">
            <div>
                <h2 id="lampTitle">Isi lampiran</h2>
                <p class="sub">Format lampiran dibakukan admin. Isi bagian bertanda <b>....</b> saja; yang dikosongkan tetap dicetak titik-titik.</p>
            </div>
            <button type="button" class="btn btn-sm" data-close>Tutup</button>
        </div>
        <div class="lamp-fields" id="lampFields"></div>
        <div class="modal-actions"><button type="button" class="btn btn-primary" data-close>Selesai</button></div>
    </div>
</div>

{{-- MODAL DATA SURAT (NOMOR, TANGGAL, PERIHAL, TUJUAN, CHECKLIST, KELENGKAPAN) --}}
<div class="modal-back" id="dataModal">
    <div class="modal data-modal" role="dialog" aria-labelledby="dataTitle">
        <form id="metaForm" autocomplete="off">
            <div class="data-head">
                <div>
                    <h2 id="dataTitle">Data Surat <span class="type-chip" id="typeChip"></span></h2>
                    <p class="sub">Isian yang berbeda tiap surat. Sifat, lampiran, tembusan, kop, penanda tangan, tanda tangan dan stempel diatur admin per jenis surat.</p>
                </div>
                <div style="display:flex;gap:6px">
                    <button type="button" class="btn btn-sm" data-close>Tutup</button>
                </div>
            </div>
            <div class="data-grid">
                <div class="data-col">
                    <div class="lp-title">Nomor &amp; tanggal</div>
                    <div class="field">
                        <label for="mNomor">Nomor surat</label>
                        <div class="nomor-row">
                            <input id="mNomor" name="nomor" placeholder="Belum bernomor (draf)">
                            <button type="button" class="btn btn-sm btn-primary" id="btnNomor" title="Ambil nomor urut berikutnya">Ambil nomor</button>
                        </div>
                        <span class="hint-small" id="nomorHint"></span>
                    </div>
                    <div class="field">
                        <label for="mTujuan">Kode instansi pada nomor</label>
                        <select id="mTujuan" name="tujuan">
                            <option value="internal">Internal (A)</option>
                            <option value="eksternal">Eksternal (B)</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="field"><label for="mTempat">Tempat</label><input id="mTempat" name="tempat"></div>
                        <div class="field"><label for="mTanggal">Tanggal</label><input id="mTanggal" name="tanggal" type="date"></div>
                    </div>
                    <div class="lp-title" style="margin-top:6px">Periksa sebelum dicetak</div>
                    <ul class="checklist" id="checklist"></ul>
                </div>
                <div class="data-col">
                    <div data-layout="surat">
                        <div class="lp-title">Perihal &amp; tujuan</div>
                        <div class="field">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                <label for="mPerihal" style="margin:0">Perihal</label>
                                <label style="display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:500;color:#37433c;cursor:pointer;margin:0">
                                    <input type="checkbox" id="mPerihalUnderline" name="perihal_underline" style="width:auto;margin:0;accent-color:#00753a" checked>
                                    <span><u>Garis bawah</u></span>
                                </label>
                            </div>
                            <input id="mPerihal" name="perihal">
                        </div>
                        <div class="field">
                            <label for="mKepada">Kepada Yth.</label>
                            <textarea id="mKepada" name="kepada" rows="4" placeholder="Ketua Umum ...&#10;di&#10;Tempat"></textarea>
                        </div>
                        @if($jenis === \App\Models\WorkspaceDokumen::JENIS_UNDANGAN && ! empty($rtPayload['materiKonsepLk1']))
                            <div class="field" style="margin-top:8px;padding-top:8px;border-top:1px solid #e2e8e4">
                                <label for="mMateriLk1">Lampiran Materi Konsep Pelaksanaan LK I</label>
                                <select id="mMateriLk1" name="materi_lk1_lampiran">
                                    <option value="">— Pilih materi untuk dijadikan Lampiran (TOR) —</option>
                                    @foreach($rtPayload['materiKonsepLk1'] as $mk)
                                        <option value="{{ $mk['pengajuan_id'] }}:{{ $mk['key'] }}">
                                            [{{ $mk['kategori_label'] }}] {{ $mk['judul'] }} ({{ $mk['komisariat'] }})
                                        </option>
                                    @endforeach
                                </select>
                                <span class="hint-small">Memilih materi langsung mengisi halaman Lampiran (TOR) &amp; baris Lampiran surat ini dari Konsep Pelaksanaan LK I.</span>
                            </div>
                        @endif
                    </div>
                    <div data-layout="naskah">
                        <div class="lp-title">Judul naskah</div>
                        <div class="field"><label for="mJudul">Judul naskah</label><textarea id="mJudul" name="judul" rows="2" placeholder="SURAT KETERANGAN"></textarea></div>
                        <div class="field"><label for="mPerihal2" id="lblPerihal2">Perihal (untuk daftar, tidak dicetak)</label><textarea id="mPerihal2" name="perihal2" rows="2"></textarea></div>
                    </div>
                    <div class="field" style="margin-top:8px;padding-top:8px;border-top:1px solid #e2e8e4">
                        <label for="mPihakBerwenang">Pihak berwenang (di bawah tanggal, di atas tanda tangan)</label>
                        <textarea id="mPihakBerwenang" name="pihak_berwenang" rows="2" placeholder="PENGURUS KOMISARIAT ...&#10;HMI CABANG (P) KABUPATEN BEKASI"></textarea>
                        <span class="hint-small">Satu baris per tingkat. Kosongkan untuk mengikuti bawaan unit di Admin Surat &rarr; Penanda Tangan &amp; Pihak Berwenang.</span>
                    </div>
                    <div class="lp-style">
                        <span>Huruf &amp; spasi kelengkapan surat</span>
                        <div class="sb-wrap" id="sbKel" role="toolbar" aria-label="Gaya huruf dan spasi kelengkapan surat"></div>
                    </div>
                    <button type="button" class="btn btn-sm btn-ghost" data-mark-reset hidden>Kembalikan posisi tanda tangan &amp; stempel</button>
                </div>
            </div>
            <div class="modal-actions"><button type="button" class="btn btn-primary" data-close>Selesai</button></div>
        </form>
    </div>
</div>

{{-- MODAL PANDUAN MENULIS (?) — PERSIS RUANG TULIS (PERBAIKAN GAMBAR 7) --}}
<div class="modal-back" id="helpModal">
    <div class="modal help-modal" role="dialog" aria-labelledby="helpTitle">
        <h2 id="helpTitle">Panduan Menulis</h2>
        <p class="sub">Tulis teks polos. Format surat (kop, letak nomor, tanggal, tujuan, tanda tangan, huruf, margin) diatur otomatis. Ubah ukuran huruf, spasi, kertas (Legal / A4 / F4), dan margin lewat tombol <b>Format</b>.</p>
        <table class="help-table">
            <tr><td>Pintasan</td><td>Ctrl+B / Ctrl+I / Ctrl+U tebal, miring, garis bawah &middot; Ctrl+Z / Ctrl+Y batal, ulang &middot; Ctrl+S simpan &middot; Ctrl+P PDF &middot; Ctrl+Shift+F mode fokus &middot; Ctrl+Shift+D Data Surat &middot; Esc tutup</td></tr>
            <tr><td>Lampiran</td><td>Halaman lampiran dan isinya dibakukan admin per jenis surat (Admin Surat &rarr; Jenis Surat &rarr; Lampiran). Kepala lampiran (Nomor, Tanggal, Perihal) mengikuti data surat ini.</td></tr>
            <tr><td>Tanda tangan &amp; stempel</td><td>Dibubuhkan sesuai pengaturan admin. Seret gambarnya di pratinjau untuk memindahkan, tarik sudut kanan bawah untuk mengubah ukuran.</td></tr>
            <tr><td>Tombol <b>Data Surat</b></td><td>Nomor, tanggal, tempat, perihal, dan Kepada Yth. (Ctrl+Shift+D). Sifat, lampiran, tembusan, kop, dan penanda tangan diatur admin per jenis surat.</td></tr>
            <tr><td>Tombol <b>Ambil nomor</b></td><td>Nomor urut berikutnya sesuai pola admin unit aktif, contoh 007/UND/A/VII/1448</td></tr>
            <tr><td>Baris kosong</td><td>Paragraf baru</td></tr>
            <tr><td><code>Nama : Budi</code><br><code>Jabatan : Sekretaris</code></td><td>Rincian: titik dua otomatis sejajar (beri spasi sebelum titik dua)</td></tr>
            <tr><td><code>- butir</code> / <code>1. butir</code></td><td>Daftar berpoin / bernomor</td></tr>
            <tr><td><code>## Peserta</code></td><td>Judul bagian (tebal), misalnya di berita acara</td></tr>
            <tr><td><code>**tebal**</code> <code>*miring*</code> <code>__garis__</code></td><td>Tebal / miring / garis bawah</td></tr>
            <tr><td><code>[tengah] teks</code></td><td>Perataan paragraf: <code>[kiri]</code>, <code>[tengah]</code>, <code>[rata]</code>, <code>[kanan]</code></td></tr>
            <tr><td><code>&gt; kutipan</code></td><td>Kutipan (menjorok)</td></tr>
            <tr><td><code>[tabel]</code><br><code>| No | Nama |</code><br><code>| 1 | Budi |</code></td><td>Tabel, baris pertama jadi judul kolom</td></tr>
            <tr><td><code>[gambar: Denah]</code></td><td>Gambar. Pakai tombol gambar, tempel (Ctrl+V), atau seret berkas ke editor.</td></tr>
            <tr><td><code>[gaya ukuran=14; warna=#c00000]teks[/gaya]</code></td><td>Ukuran dan warna untuk teks terpilih. Blok teksnya lalu klik ikon warna atau ukuran.</td></tr>
            <tr><td>Tombol bingkai</td><td>Garis tabel/gambar: semua, luar, dalam, atas-bawah, tanpa; tipis, tebal, ganda, putus-putus</td></tr>
            <tr><td>Garis kolom di pratinjau</td><td>Arahkan ke batas kolom tabel (kursor &harr;) lalu seret untuk mengatur lebar kolom</td></tr>
            <tr><td><code>Menimbang : a. bahwa ...</code><br><code>b. bahwa ...</code></td><td>Konsideran SK: butir a., b. (atau 1., 2.) menjorok rapi di bawah titik dua</td></tr>
        </table>
        <div class="modal-actions"><button type="button" class="btn btn-primary" data-close>Mengerti</button></div>
    </div>
</div>

{{-- DRAWER PENGATURAN FORMAT (DI KIRI AGAR PRATINJAU KANAN TETAP TERLIHAT) --}}
<div class="modal-back" id="fmtModal">
    <form class="modal fmt-modal" id="fmtForm">
        <h2>Pengaturan Format</h2>
        <p class="sub">Berlaku untuk surat ini: pratinjau, PDF 1:1, dan Word. Pilih pedoman dari admin atau atur sendiri.</p>
        <p class="fmt-lock" id="fmtLockNote" hidden></p>
        <div class="fmt-presets" id="fmtPresets"></div>

        <fieldset class="fmt-group">
            <legend>Huruf</legend>
            <div class="row">
                <div class="field" style="flex:1.6">
                    <label for="fFont">Jenis huruf</label>
                    <select id="fFont" name="font">
                        <option value="Tahoma">Tahoma</option>
                        <option value="Bookman Old Style">Bookman Old Style</option>
                        <option value="Georgia">Georgia</option>
                        <option value="Times New Roman">Times New Roman</option>
                        <option value="Arial">Arial</option>
                        <option value="Calibri">Calibri</option>
                    </select>
                </div>
                <div class="field"><label for="fSize">Ukuran isi (pt)</label><input id="fSize" name="size" type="number" min="8" max="16" step="0.5"></div>
                <div class="field"><label for="fChapterSize">Judul naskah (pt)</label><input id="fChapterSize" name="chapterSize" type="number" min="10" max="20" step="0.5"></div>
            </div>
        </fieldset>

        <fieldset class="fmt-group">
            <legend>Paragraf</legend>
            <div class="row">
                <div class="field">
                    <label for="fLine">Spasi baris</label>
                    <select id="fLine" name="line">
                        <option value="1">1,0</option>
                        <option value="1.15">1,15</option>
                        <option value="1.25">1,25</option>
                        <option value="1.5">1,5</option>
                        <option value="1.75">1,75</option>
                        <option value="2">2,0</option>
                    </select>
                </div>
                <div class="field">
                    <label for="fAlign">Perataan</label>
                    <select id="fAlign" name="align">
                        <option value="justify">Rata kiri-kanan</option>
                        <option value="left">Rata kiri</option>
                    </select>
                </div>
                <div class="field"><label for="fIndent">Jorok (cm)</label><input id="fIndent" name="indent" type="number" min="0" max="3" step="0.25"></div>
                <div class="field"><label for="fGap">Jarak paragraf (pt)</label><input id="fGap" name="gap" type="number" min="0" max="24" step="1"></div>
            </div>
        </fieldset>

        <fieldset class="fmt-group">
            <legend>Kertas dan margin (cm)</legend>
            <div class="field">
                <label for="fPaper">Ukuran kertas</label>
                <select id="fPaper" name="paper">
                    <option value="Legal">Legal (21,59 &times; 35,56 cm / 8,5 &times; 14 inci)</option>
                    <option value="A4">A4 (21 &times; 29,7 cm)</option>
                    <option value="F4">F4 / Folio (21,5 &times; 33 cm)</option>
                </select>
            </div>
            <div class="fmt-margin">
                <div class="field"><label for="fTop">Atas</label><input id="fTop" name="top" type="number" min="0.5" max="6" step="0.1"></div>
                <div class="field"><label for="fRight">Kanan</label><input id="fRight" name="right" type="number" min="0.5" max="6" step="0.1"></div>
                <div class="field"><label for="fBottom">Bawah</label><input id="fBottom" name="bottom" type="number" min="0.5" max="6" step="0.1"></div>
                <div class="field"><label for="fLeft">Kiri</label><input id="fLeft" name="left" type="number" min="0.5" max="6" step="0.1"></div>
            </div>
        </fieldset>

        <div class="fmt-sample" id="fmtSample"></div>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" id="fmtReset" style="margin-right:auto">Kembalikan ke pedoman</button>
            <button type="button" class="btn" id="fmtCancel">Batal</button>
            <button type="submit" class="btn btn-primary" id="fmtSave">Simpan Format</button>
        </div>
    </form>
</div>

{{-- DIALOG KONFIRMASI RESMI SISTEM (NOL CONFIRM/ALERT BROWSER) --}}
<div class="modal-back" id="sysConfirmModal">
    <div class="sys-dialog-card" role="dialog" aria-modal="true" aria-labelledby="sysConfirmTitle">
        <div class="sys-dialog-bar" id="sysConfirmBar"></div>
        <div class="sys-dialog-body">
            <h3 id="sysConfirmTitle">Konfirmasi Tindakan</h3>
            <p id="sysConfirmMsg"></p>
        </div>
        <div class="sys-dialog-foot">
            <button type="button" class="btn" id="sysConfirmCancel">Batal</button>
            <button type="button" class="btn btn-danger" id="sysConfirmAlt" hidden>Keluar Tanpa Simpan</button>
            <button type="button" class="btn btn-primary" id="sysConfirmOk">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

{{-- OVERLAY PEMBLOKIR LAYAR SAAT WORKSPACE MENYIMPAN / MENGUNGGAH / EKSPOR --}}
<div id="pabplLoadingOverlay"
     class="rt-loading-overlay"
     role="alertdialog"
     aria-modal="true"
     aria-live="assertive"
     aria-busy="true"
     aria-labelledby="pabplLoadingJudul"
     aria-describedby="pabplLoadingSub"
     tabindex="-1"
     hidden>
    <div class="rt-loading-card">
        <div class="rt-loading-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity="0.22"/>
                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
        </div>
        <h2 id="pabplLoadingJudul">Memproses permintaan…</h2>
        <p id="pabplLoadingSub">Mohon tunggu sebentar, jangan menutup halaman atau mengklik tombol lain.</p>
    </div>
</div>

<script id="rtPayloadData" type="application/json">{!! json_encode($rtPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<script src="{{ asset('js/rt-formatter.js') }}?v={{ @filemtime(public_path('js/rt-formatter.js')) ?: '1' }}"></script>
<script src="{{ asset('js/rt-stylebar.js') }}?v={{ @filemtime(public_path('js/rt-stylebar.js')) ?: '1' }}"></script>
<script src="{{ asset('js/rt-toolbar.js') }}?v={{ @filemtime(public_path('js/rt-toolbar.js')) ?: '1' }}"></script>
<script src="{{ asset('js/rt-editor.js') }}?v={{ @filemtime(public_path('js/rt-editor.js')) ?: '1' }}"></script>
</body>
</html>
