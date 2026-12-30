{{-- TAB 2: PEDOMAN FORMAT ALA RUANG TULIS (BEBAS PILIH FONT & SPASI + KUNCI FORMAT + PRATINJAU 1:1 DRAG MARGIN & JOROK) --}}
@php
    $pedomanList = $pedoman['daftar'];
    $reqPedomanId = (string) request()->query('pedoman', $pedoman['standar_id']);
    $pedomanAwal = collect($pedomanList)->firstWhere('id', $reqPedomanId) ?? $pedomanList[0];

    // Peta pemakai tiap pedoman
    $pemakaiPerPedoman = [];
    foreach ($daftarJenis as $dj) {
        $pid = $dj['pedoman_id'] ?: $pedoman['standar_id'];
        $pemakaiPerPedoman[$pid][] = $dj['nama'];
    }

    $kopRowsPrv = app(\App\Services\WorkspaceService::class)->barisInstansiUntukJs(is_array($hf['baris_instansi'] ?? null) ? $hf['baris_instansi'] : []);

    $logoLeftSrcPrv = ! empty($hf['logo_berkas_id'])
        ? '/workspace/aset/'.((int) $hf['logo_berkas_id'])
        : ($hf['logo_base64'] ?? null);
    $logoRightSrcPrv = ! empty($hf['logo_kanan_berkas_id'])
        ? '/workspace/aset/'.((int) $hf['logo_kanan_berkas_id'])
        : ($hf['logo_kanan_base64'] ?? null);
    $bismSrcPrv = ! empty($hf['bismillah_berkas_id'])
        ? '/workspace/aset/'.((int) $hf['bismillah_berkas_id'])
        : ($hf['bismillah_base64'] ?? null);

    $kopPrvPed = [
        'rows' => $kopRowsPrv,
        'lines' => implode("\n", array_filter([
            (string) ($hf['baris1'] ?? ''),
            (string) ($hf['baris2'] ?? ''),
            (string) ($hf['baris3'] ?? ''),
        ])),
        'alamat' => (string) ($hf['alamat'] ?? ''),
        'kontak' => (string) ($hf['kontak'] ?? ''),
        'logoLeft' => $logoLeftSrcPrv ? array_merge(
            is_array($hf['logo_left_meta'] ?? null) ? $hf['logo_left_meta'] : ['w' => 1.6, 'h' => 0, 'x' => 0, 'y' => 0, 'wrap' => 'inline', 'crop' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0], 'lock' => true],
            ['data' => $logoLeftSrcPrv]
        ) : null,
        'logoRight' => $logoRightSrcPrv ? array_merge(
            is_array($hf['logo_right_meta'] ?? null) ? $hf['logo_right_meta'] : ['w' => 1.6, 'h' => 0, 'x' => 0, 'y' => 0, 'wrap' => 'inline', 'crop' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0], 'lock' => true],
            ['data' => $logoRightSrcPrv]
        ) : null,
        'bismillah' => [
            'show' => array_key_exists('bismillah_show', $hf) ? (bool) $hf['bismillah_show'] : ! empty($hf['tampilkan_bismillah']),
            'size' => (int) ($hf['bismillah_size_pt'] ?? 22),
            'w' => (float) ($hf['bismillah_width_cm'] ?? 5.5),
            'data' => $bismSrcPrv,
        ],
        'garis' => [
            'gaya' => (string) ($hf['garis_gaya'] ?? 'tebal_tipis'),
            'atas' => (int) ($hf['garis_atas_px'] ?? 3),
            'bawah' => (int) ($hf['garis_bawah_px'] ?? 1),
            'jarak' => (int) ($hf['garis_jarak_px'] ?? 2),
            'warna' => (string) ($hf['garis_warna'] ?? '#000000'),
            'kiri' => (int) ($hf['garis_kiri_px'] ?? 0),
            'lebar' => (int) ($hf['garis_lebar_pct'] ?? 100),
        ],
    ];

    $kotaPrv = trim((string) ($hf['kota'] ?? $hf['tempat_default'] ?? 'Kabupaten Bekasi'));
    $pejabat1 = $penandaTangan[0] ?? ['nama' => $hf['ketua_nama'] ?? 'Ketua Umum', 'jabatan' => $hf['ketua_jabatan'] ?? 'Ketua Umum'];
    $pejabat2 = $penandaTangan[1] ?? null;
    $pihakPrvRows = app(\App\Services\WorkspaceRuangTulisService::class)->pihakBerwenangUntukJs(
        is_array($pihakBerwenangUnit['baris'] ?? null) ? $pihakBerwenangUnit['baris'] : []
    );
    $instansiPrv = trim((string) ($hf['penandatangan_instansi'] ?? 'PENGURUS'));
    $masehiIsoPrv = now()->format('Y-m-d');
    $hijriOffsetPrv = (int) ($penomoran['koreksi_hijriah'] ?? 0);
@endphp

<div x-data="{
        daftar: @js($pedomanList),
        standarId: @js($pedoman['standar_id']),
        kopPrv: @js($kopPrvPed),
        kotaPrv: @js($kotaPrv),
        instansiPrv: @js($instansiPrv),
        pihakPrvRows: @js($pihakPrvRows),
        p1: @js(['nama' => (string) ($pejabat1['nama'] ?? 'Ketua Umum'), 'jabatan' => (string) ($pejabat1['jabatan'] ?? 'Ketua Umum')]),
        p2: @js($pejabat2 ? ['nama' => (string) ($pejabat2['nama'] ?? 'Sekretaris Umum'), 'jabatan' => (string) ($pejabat2['jabatan'] ?? 'Sekretaris Umum')] : null),
        tanggalIsoPrv: @js($masehiIsoPrv),
        hijriOffset: @js($hijriOffsetPrv),
        nomorContoh: @js('007/A/UND/'.($hijriahHariIni['bulan_romawi'] ?? 'VII').'/'.($hijriahHariIni['tahun'] ?? '1448')),
        form: @js($pedomanAwal),
        perbesar: false,
        zoomActual: false,
        previewScale: 0.45,
        dragState: null,
        dragInfo: '',
        init() {
            this.$nextTick(() => {
                this.renderPreviews();
                this.updateScale();
                if (window.ResizeObserver && this.$refs.pedViewport) {
                    new ResizeObserver(() => this.updateScale()).observe(this.$refs.pedViewport);
                }
            });
            window.addEventListener('pointermove', (e) => this.onPointerMove(e));
            window.addEventListener('pointerup', () => this.onPointerUp());
            window.addEventListener('pointercancel', () => this.onPointerUp());
        },
        pilih(item) {
            const jalankan = () => {
                this.form = JSON.parse(JSON.stringify(item));
                window.adminSuratResetDiubah?.();
                this.$nextTick(() => this.renderPreviews());
            };
            if (window.adminSuratCekPindah) { window.adminSuratCekPindah(jalankan); } else { jalankan(); }
        },
        buatBaru() {
            const jalankan = () => {
                this.form = {
                    id: '',
                    nama: 'Pedoman Baru',
                    font_family: 'bookman',
                    font_size: 11,
                    judul_size: 13,
                    line_height: 1.15,
                    align: 'justify',
                    indent_cm: 0,
                    gap_pt: 6,
                    paper_size: 'legal',
                    margin_top_cm: 1.8,
                    margin_right_cm: 2.0,
                    margin_bottom_cm: 1.8,
                    margin_left_cm: 2.0
                };
                window.adminSuratResetDiubah?.();
                this.$nextTick(() => this.renderPreviews());
            };
            if (window.adminSuratCekPindah) { window.adminSuratCekPindah(jalankan); } else { jalankan(); }
        },
        currentFormatObj() {
            const fontMap = { tahoma: 'Tahoma', bookman: 'Bookman Old Style', serif: 'Georgia', times: 'Times New Roman', arial: 'Arial', calibri: 'Calibri', sans: 'Tahoma' };
            const paperMap = { legal: 'Legal', a4: 'A4', f4: 'F4', folio: 'F4' };
            return {
                font: fontMap[this.form.font_family] || 'Tahoma',
                size: Number(this.form.font_size || 11),
                chapterSize: Number(this.form.judul_size || 13),
                line: Number(this.form.line_height || 1.15),
                align: this.form.align || 'justify',
                indent: Number(this.form.indent_cm || 0),
                gap: Number(this.form.gap_pt ?? 6),
                paper: paperMap[String(this.form.paper_size || 'legal').toLowerCase()] || 'Legal',
                top: Number(this.form.margin_top_cm || 1.8),
                right: Number(this.form.margin_right_cm || 2.0),
                bottom: Number(this.form.margin_bottom_cm || 1.8),
                left: Number(this.form.margin_left_cm || 2.0)
            };
        },
        buildPreviewHtml() {
            const F = window.RTFormatter;
            if (!F) return '';
            const fmt = this.currentFormatObj();
            const authLines = (Array.isArray(this.pihakPrvRows) && this.pihakPrvRows.length)
                ? this.pihakPrvRows
                : String(this.instansiPrv || 'PENGURUS').split(/\r?\n/).map(s => s.trim()).filter(Boolean)
                    .map(text => ({ text, bold: true, size: 0, color: '#000000' }));

            const docObj = {
                layout: 'naskah',
                salam: false,
                showKop: true,
                useTentang: false,
                typeLabel: 'CONTOH SURAT RESMI',
                judul: 'CONTOH SURAT RESMI',
                nomor: this.nomorContoh,
                tempat: this.kotaPrv,
                tanggal: this.tanggalIsoPrv,
                tanggalGaya: 'kota',
                body: 'Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan taufik-Nya kepada kita semua dalam menjalankan amanah perkaderan.\n\nPratinjau ini menampilkan kombinasi huruf, spasi baris, perataan, ukuran kertas (' + String(this.form.paper_size || 'legal').toUpperCase() + '), dan margin yang akan diterapkan pada seluruh surat baru.\n\nGeser garis hijau putus-putus pada tepi kertas untuk mengatur margin Atas, Kanan, Bawah, Kiri, serta titik jorok paragraf secara langsung.',
                signCount: this.p2 ? 2 : 1,
                jabatanPos: 'bawah',
                ttd: this.p1,
                ttd2: this.p2 || this.p1,
                authority: authLines,
                format: fmt
            };
            const settingsObj = {
                kop: this.kopPrv,
                numbering: { showHijri: true, hijriOffset: this.hijriOffset },
                template: {
                    signLayout: { rightStart: 9.8, leftIndent: 0, gap: 2.0 },
                    spacing: { bismKop: 2, judulBism: 6, nomorJudul: 4, tentangNomor: 6, garisTentang: 6, isiGaris: 6, isiNomor: 12 }
                }
            };
            return F.render(docObj, settingsObj);
        },
        applyCssVars(el) {
            const F = window.RTFormatter;
            if (!F || !el) return;
            const vars = F.cssVars(this.currentFormatObj());
            Object.keys(vars).forEach(k => el.style.setProperty(k, vars[k]));
        },
        renderPreviews() {
            if (this.dragState) return;
            const html = this.buildPreviewHtml();
            [this.$refs.pedPaper, this.$refs.pedModalPaper].forEach(el => {
                if (!el) return;
                this.applyCssVars(el);
                el.innerHTML = html;
                this.attachGuides(el);
            });
            this.$nextTick(() => this.updateScale());
        },
        attachGuides(host) {
            const page = host.querySelector('.f-page');
            if (!page) return;
            const isModal = host === this.$refs.pedModalPaper;
            const mkGuide = (side, label, styleText) => {
                const g = document.createElement('div');
                g.className = 'rt-margin-guide rt-margin-guide-' + side;
                g.setAttribute('data-margin-guide', side);
                g.setAttribute('style', styleText);
                g.title = 'Tarik untuk mengubah margin ' + label + ' (cm)';
                const pill = document.createElement('span');
                pill.className = 'rt-margin-pill';
                pill.textContent = label;
                g.appendChild(pill);
                g.addEventListener('pointerdown', (ev) => this.startGuideDrag(ev, side, isModal, page, g));
                page.appendChild(g);
            };
            const t = Number(this.form.margin_top_cm || 1.8);
            const r = Number(this.form.margin_right_cm || 2.0);
            const b = Number(this.form.margin_bottom_cm || 1.8);
            const l = Number(this.form.margin_left_cm || 2.0);
            mkGuide('top', 'Atas ' + t + ' cm', 'top:' + t + 'cm');
            mkGuide('bottom', 'Bawah ' + b + ' cm', 'bottom:' + b + 'cm;transform:translateY(50%)');
            mkGuide('left', 'Kiri ' + l + ' cm', 'left:' + l + 'cm');
            mkGuide('right', 'Kanan ' + r + ' cm', 'right:' + r + 'cm;transform:translateX(50%)');

            const firstP = page.querySelector('.l-body .f-p');
            if (firstP) {
                firstP.style.position = 'relative';
                const ind = document.createElement('span');
                ind.className = 'rt-indent-handle';
                ind.setAttribute('data-margin-guide', 'indent');
                ind.style.left = (Number(this.form.indent_cm || 0)) + 'cm';
                ind.textContent = '↔ Jorok ' + Number(this.form.indent_cm || 0) + ' cm';
                ind.title = 'Tarik kiri/kanan untuk mengatur jorok paragraf (' + Number(this.form.indent_cm || 0) + ' cm)';
                ind.addEventListener('pointerdown', (ev) => this.startGuideDrag(ev, 'indent', isModal, page, ind));
                firstP.appendChild(ind);

                const gapH = document.createElement('div');
                gapH.className = 'rt-v-handle';
                gapH.setAttribute('data-margin-guide', 'gap');
                gapH.title = 'Tarik atas/bawah untuk mengatur jarak antar paragraf (pt)';
                const gp = document.createElement('span');
                gp.className = 'rt-drag-pill';
                gp.textContent = '↕ Jarak ' + Number(this.form.gap_pt ?? 6) + ' pt';
                gapH.appendChild(gp);
                gapH.addEventListener('pointerdown', (ev) => this.startGuideDrag(ev, 'gap', isModal, page, gapH));
                firstP.insertAdjacentElement('afterend', gapH);
            }
        },
        startGuideDrag(ev, side, isModal, page, el) {
            ev.preventDefault();
            ev.stopPropagation();
            el.classList.add('aktif');
            const scale = isModal ? 1 : Math.max(0.2, this.previewScale || 0.45);
            this.dragState = {
                side,
                el,
                scale,
                startX: ev.clientX,
                startY: ev.clientY,
                origTop: Number(this.form.margin_top_cm || 1.8),
                origRight: Number(this.form.margin_right_cm || 2.0),
                origBottom: Number(this.form.margin_bottom_cm || 1.8),
                origLeft: Number(this.form.margin_left_cm || 2.0),
                origIndent: Number(this.form.indent_cm || 0),
                origGap: Number(this.form.gap_pt ?? 6)
            };
        },
        onPointerMove(ev) {
            if (!this.dragState) return;
            const st = this.dragState;
            const pxPerCm = 37.795 * st.scale;
            const dxCm = (ev.clientX - st.startX) / pxPerCm;
            const dyCm = (ev.clientY - st.startY) / pxPerCm;
            const clampM = v => Math.max(0.5, Math.min(6, Math.round(v * 10) / 10));
            const hosts = [this.$refs.pedPaper, this.$refs.pedModalPaper].filter(Boolean);

            if (st.side === 'top') {
                const v = clampM(st.origTop + dyCm);
                this.form.margin_top_cm = v;
                this.dragInfo = 'Margin atas: ' + v + ' cm';
                hosts.forEach(h => {
                    h.style.setProperty('--f-mt', v + 'cm');
                    const g = h.querySelector('[data-margin-guide=top]');
                    if (g) { g.style.top = v + 'cm'; const p = g.querySelector('.rt-margin-pill'); if (p) p.textContent = 'Atas ' + v + ' cm'; }
                });
            } else if (st.side === 'bottom') {
                const v = clampM(st.origBottom - dyCm);
                this.form.margin_bottom_cm = v;
                this.dragInfo = 'Margin bawah: ' + v + ' cm';
                hosts.forEach(h => {
                    h.style.setProperty('--f-mb', v + 'cm');
                    const g = h.querySelector('[data-margin-guide=bottom]');
                    if (g) { g.style.bottom = v + 'cm'; const p = g.querySelector('.rt-margin-pill'); if (p) p.textContent = 'Bawah ' + v + ' cm'; }
                });
            } else if (st.side === 'left') {
                const v = clampM(st.origLeft + dxCm);
                this.form.margin_left_cm = v;
                this.dragInfo = 'Margin kiri: ' + v + ' cm';
                hosts.forEach(h => {
                    h.style.setProperty('--f-ml', v + 'cm');
                    const g = h.querySelector('[data-margin-guide=left]');
                    if (g) { g.style.left = v + 'cm'; const p = g.querySelector('.rt-margin-pill'); if (p) p.textContent = 'Kiri ' + v + ' cm'; }
                });
            } else if (st.side === 'right') {
                const v = clampM(st.origRight - dxCm);
                this.form.margin_right_cm = v;
                this.dragInfo = 'Margin kanan: ' + v + ' cm';
                hosts.forEach(h => {
                    h.style.setProperty('--f-mr', v + 'cm');
                    const g = h.querySelector('[data-margin-guide=right]');
                    if (g) { g.style.right = v + 'cm'; const p = g.querySelector('.rt-margin-pill'); if (p) p.textContent = 'Kanan ' + v + ' cm'; }
                });
            } else if (st.side === 'indent') {
                const v = Math.max(0, Math.min(3, Math.round((st.origIndent + dxCm) * 10) / 10));
                this.form.indent_cm = v;
                this.dragInfo = 'Jorok paragraf: ' + v + ' cm';
                hosts.forEach(h => {
                    h.style.setProperty('--f-indent', v + 'cm');
                    const g = h.querySelector('[data-margin-guide=indent]');
                    if (g) { g.style.left = v + 'cm'; g.textContent = '↔ Jorok ' + v + ' cm'; }
                });
            } else if (st.side === 'gap') {
                const dyPt = (ev.clientY - st.startY) / (1.333 * st.scale);
                const v = Math.max(0, Math.min(24, Math.round(st.origGap + dyPt)));
                this.form.gap_pt = v;
                this.dragInfo = 'Jarak paragraf: ' + v + ' pt';
                hosts.forEach(h => {
                    h.style.setProperty('--f-gap', v + 'pt');
                    const g = h.querySelector('[data-margin-guide=gap] .rt-drag-pill');
                    if (g) g.textContent = '↕ Jarak ' + v + ' pt';
                });
            }
        },
        onPointerUp() {
            if (!this.dragState) return;
            this.dragState = null;
            this.dragInfo = '';
            this.renderPreviews();
            window.adminSuratTandaiDiubah?.();
        },
        updateScale() {
            const vp = this.$refs.pedViewport;
            const host = this.$refs.pedPaper;
            const box = this.$refs.pedScaleBox;
            if (!vp || !host || !box) return;
            const page = host.querySelector('.f-page');
            if (!page) return;
            const natW = page.offsetWidth || 816;
            const natH = host.scrollHeight || page.offsetHeight || 1344;
            const availW = Math.max(240, vp.clientWidth - 28);
            const scale = this.zoomActual ? 1 : Math.min(1, Math.max(0.28, availW / natW));
            this.previewScale = scale;
            host.style.width = natW + 'px';
            host.style.transform = 'scale(' + scale + ')';
            box.style.width = Math.round(natW * scale) + 'px';
            box.style.height = Math.round(natH * scale) + 'px';
        }
    }"
    x-effect="void JSON.stringify(form); $nextTick(() => renderPreviews())"
    class="space-y-4">

    {{-- Toggle Kunci Format untuk Semua Pengguna --}}
    <form method="POST" action="{{ route('workspace.pedoman.kunci') }}" class="rt-lock-card">
        @csrf
        <input type="hidden" name="kunci_format" value="{{ $pedoman['kunci_format'] ? '0' : '1' }}">
        <label class="rt-switch" title="Aktifkan/matikan kunci format">
            <input type="checkbox" @checked($pedoman['kunci_format']) onchange="this.form.submit()">
            <span class="rt-switch-track"></span>
        </label>
        <div class="min-w-0">
            <div class="font-bold text-sm text-ink-950">Kunci format untuk semua pengguna</div>
            <p class="text-xs text-ink-600 mt-0.5">
                @if($pedoman['kunci_format'])
                    <strong>Terkunci:</strong> Pengguna non-admin (Komisariat, Instruktur, Kader) otomatis mengikuti pedoman jenis suratnya dan tidak bisa mengubah ukuran kertas/margin/font sendiri.
                @else
                    Pengguna masih bisa mengubah format suratnya sendiri. Surat baru otomatis memakai pedoman jenisnya; jenis tanpa pedoman memakai pedoman berlabel <strong>Standar</strong>.
                @endif
            </p>
        </div>
    </form>

    {{-- Daftar Kartu Pedoman --}}
    <div class="rt-card">
        <div class="rt-card-head">
            <div>
                <span class="rt-card-title">Daftar pedoman</span>
                <span class="rt-card-hint">klik untuk mengubah</span>
            </div>
            <button type="button" @click="buatBaru()" class="rt-btn rt-btn-sm rt-btn-primary">+ Pedoman baru</button>
        </div>

        <div class="rt-item-grid">
            @foreach($pedomanList as $p)
                @php
                    $isStandar = $p['id'] === $pedoman['standar_id'];
                    $pemakai = $pemakaiPerPedoman[$p['id']] ?? [];
                    $labelFont = $pilihanFont[$p['font_family']] ?? ucfirst($p['font_family']);
                @endphp
                <div @click="pilih(daftar[{{ $loop->index }}])"
                     :class="form.id === '{{ $p['id'] }}' ? 'rt-item-card aktif' : 'rt-item-card'">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-bold text-xs text-ink-950 leading-snug">{{ $p['nama'] }}</div>
                        @if($isStandar)
                            <span class="rt-badge-standar shrink-0">Standar</span>
                        @endif
                    </div>
                    <div class="text-xs text-ink-600 leading-relaxed">
                        {{ $labelFont }} {{ $p['font_size'] }} pt &middot; spasi {{ str_replace('.', ',', (string) $p['line_height']) }} &middot;
                        {{ strtoupper($p['paper_size']) }} &middot; margin {{ $p['margin_top_cm'] }}-{{ $p['margin_right_cm'] }}-{{ $p['margin_bottom_cm'] }}-{{ $p['margin_left_cm'] }} cm
                    </div>
                    <div class="text-xs text-ink-500 mt-1">
                        Dipakai: {{ $pemakai !== [] ? implode(', ', $pemakai) : 'Belum ada jenis khusus' }}
                    </div>

                    <div class="mt-auto pt-2 flex items-center justify-between gap-2 border-t border-line-200" @click.stop>
                        @if(! $isStandar)
                            <form method="POST" action="{{ route('workspace.pedoman.standar', $p['id']) }}">
                                @csrf
                                <button type="submit" class="text-xs font-semibold text-hmi-700 hover:underline cursor-pointer bg-transparent border-0 p-0" style="white-space: nowrap;">Jadikan standar</button>
                            </form>
                        @else
                            <span class="text-xs text-ink-500">Standar jenis tanpa pedoman</span>
                        @endif
                        <div class="inline-flex items-center gap-1">
                            <form method="POST" action="{{ route('workspace.pedoman.duplikat', $p['id']) }}">
                                @csrf
                                <button type="submit" class="rt-btn rt-btn-sm" style="padding: 3px 7px; font-size: 12px;" title="Duplikat pedoman">Salin</button>
                            </form>
                            @if(count($pedomanList) > 1)
                                <form method="POST" action="{{ route('workspace.pedoman.hapus', $p['id']) }}"
                                      data-konfirmasi="Hapus pedoman format '{{ $p['nama'] }}'?"
                                      data-konfirmasi-judul="Hapus Pedoman Format"
                                      data-konfirmasi-tombol="Ya, Hapus"
                                      data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rt-icon-x" title="Hapus pedoman" aria-label="Hapus pedoman">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Form Ubah Pedoman (Kiri) + Pratinjau Sticky 1:1 dengan Drag Margin & Jorok (Kanan) --}}
    <div class="rt-admin-split">
        <form method="POST" action="{{ route('workspace.pedoman.simpan') }}" data-admin-simpan="Pedoman Format" class="rt-card">
            @csrf
            <input type="hidden" name="id" x-model="form.id">
            <div class="rt-card-head">
                <h2 class="rt-card-title" x-text="form.id ? 'Ubah pedoman' : 'Buat pedoman baru'"></h2>
            </div>

            <div class="rt-field">
                <label for="pedNama">Nama pedoman</label>
                <input id="pedNama" name="nama" type="text" required x-model="form.nama" class="rt-input" placeholder="Contoh: Tata Naskah Dinas 2026">
            </div>

            <fieldset class="rt-fieldset">
                <legend>Huruf (Bebas Pilih)</legend>
                <div class="rt-row rt-row-3">
                    <div class="rt-field">
                        <label for="pedFont">Jenis huruf</label>
                        <select id="pedFont" name="font_family" x-model="form.font_family" class="rt-select">
                            @foreach($pilihanFont as $kf => $lf)
                                <option value="{{ $kf }}">{{ $lf }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="pedSize">Ukuran isi (pt)</label>
                        <input id="pedSize" name="font_size" type="number" min="8" max="16" step="any" x-model.number="form.font_size" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedJudulSize">Judul naskah (pt)</label>
                        <input id="pedJudulSize" name="judul_size" type="number" min="10" max="20" step="any" x-model.number="form.judul_size" class="rt-input">
                    </div>
                </div>
            </fieldset>

            <fieldset class="rt-fieldset">
                <legend>Paragraf</legend>
                <div class="rt-row rt-row-4">
                    <div class="rt-field">
                        <label for="pedSpasi">Spasi baris</label>
                        <select id="pedSpasi" name="line_height" x-model="form.line_height" class="rt-select">
                            @foreach($pilihanSpasi as $sp)
                                <option value="{{ $sp }}">{{ str_replace('.', ',', (string) $sp) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="pedAlign">Perataan</label>
                        <select id="pedAlign" name="align" x-model="form.align" class="rt-select">
                            <option value="justify">Rata kiri-kanan</option>
                            <option value="left">Rata kiri</option>
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="pedIndent">Jorok (cm)</label>
                        <input id="pedIndent" name="indent_cm" type="number" min="0" max="3" step="any" x-model.number="form.indent_cm" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedGap">Jarak paragraf (pt)</label>
                        <input id="pedGap" name="gap_pt" type="number" min="0" max="24" step="1" x-model.number="form.gap_pt" class="rt-input">
                    </div>
                </div>
            </fieldset>

            <fieldset class="rt-fieldset">
                <legend>Kertas dan margin (cm)</legend>
                <div class="rt-field">
                    <label for="pedPaper">Ukuran kertas</label>
                    <select id="pedPaper" name="paper_size" x-model="form.paper_size" class="rt-select">
                        <option value="legal">Legal (21,59 × 35,56 cm / 8,5 × 14 inci)</option>
                        <option value="a4">A4 (21 × 29,7 cm)</option>
                        <option value="f4">F4 / Folio (21,5 × 33 cm)</option>
                    </select>
                </div>
                <div class="rt-row rt-row-4">
                    <div class="rt-field">
                        <label for="pedTop">Atas</label>
                        <input id="pedTop" name="margin_top_cm" type="number" min="0.5" max="6" step="any" x-model.number="form.margin_top_cm" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedRight">Kanan</label>
                        <input id="pedRight" name="margin_right_cm" type="number" min="0.5" max="6" step="any" x-model.number="form.margin_right_cm" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedBottom">Bawah</label>
                        <input id="pedBottom" name="margin_bottom_cm" type="number" min="0.5" max="6" step="any" x-model.number="form.margin_bottom_cm" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedLeft">Kiri</label>
                        <input id="pedLeft" name="margin_left_cm" type="number" min="0.5" max="6" step="any" x-model.number="form.margin_left_cm" class="rt-input">
                    </div>
                </div>
            </fieldset>

            <div class="rt-form-footer">
                <div>
                    <template x-if="form.id">
                        <button type="button"
                                @click="window.tampilKonfirmasi({ judul: 'Terapkan Pedoman Format', pesan: 'Timpa pengaturan kertas, margin, & huruf seluruh surat yang memakai pedoman ' + form.nama + '?', tombol: 'Ya, Terapkan', jenis: 'utama', aksi: () => { const f = document.getElementById('formTerapkanPedoman'); f.action = '/workspace/pedoman/' + form.id + '/terapkan'; f.submit(); } })"
                                class="rt-btn rt-btn-sm rt-btn-ghost">
                            Terapkan ke surat jenis ini
                        </button>
                    </template>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="pilih(daftar[0])" class="rt-btn rt-btn-sm">Batal</button>
                    <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Simpan Pedoman</button>
                </div>
            </div>
        </form>

        <form id="formTerapkanPedoman" method="POST" action="" class="hidden">@csrf</form>

        {{-- Pratinjau Sticky 1:1 (Dapat Digeser Manual: 4 Margin + Jorok Paragraf) --}}
        <div class="rt-card rt-sticky space-y-2.5">
            <div class="rt-card-head" style="margin-bottom: 0;">
                <div>
                    <span class="rt-card-title">Pratinjau 1:1</span>
                    <span class="rt-card-hint">geser garis margin di kertas</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="zoomActual = !zoomActual; $nextTick(() => updateScale())"
                            class="rt-btn rt-btn-sm" x-text="zoomActual ? 'Pas layar' : '100%'"></button>
                    <button type="button" @click="perbesar = true; $nextTick(() => renderPreviews())" class="rt-btn rt-btn-sm">Perbesar</button>
                </div>
            </div>

            <div class="rt-kop-hint-bar">
                <span>Seret garis hijau <strong>Atas / Kanan / Bawah / Kiri</strong> untuk margin, kotak hijau pada paragraf untuk <strong>Jorok</strong>, &amp; bilah <strong>↕ Jarak</strong> untuk spasi antar paragraf.</span>
                <span class="font-mono text-xs font-bold text-hmi-800" x-text="dragInfo || (String(form.paper_size).toUpperCase() + ' · ' + form.margin_top_cm + '-' + form.margin_right_cm + '-' + form.margin_bottom_cm + '-' + form.margin_left_cm + ' cm · Jarak ' + form.gap_pt + ' pt')"></span>
            </div>

            <div x-ref="pedViewport" :class="zoomActual ? 'rt-kop-viewport mode-actual' : 'rt-kop-viewport'" style="max-height: calc(100vh - 250px);">
                <div x-ref="pedScaleBox" class="rt-kop-scale-box">
                    <div x-ref="pedPaper" class="rt-paper-host" data-drag-preview="pedoman"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Perbesar Pratinjau (1:1 Penuh + Tetap Bisa Seret Margin & Jorok) --}}
    <div x-show="perbesar" x-cloak class="rt-modal-back" @click.self="perbesar = false" @keydown.escape.window="perbesar = false">
        <div class="rt-modal rt-modal-lg" style="max-width: 920px;">
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h3 class="font-bold text-base m-0" x-text="'Pratinjau Pedoman: ' + form.nama"></h3>
                    <p class="text-xs text-ink-500 mt-0.5">Skala penuh 1:1 — Seret garis margin, kotak jorok, atau bilah jarak paragraf langsung di kertas.</p>
                </div>
                <button type="button" @click="perbesar = false" class="rt-btn rt-btn-sm">&times; Tutup</button>
            </div>
            <div class="rt-kop-viewport mode-actual" style="max-height: 76vh; overflow-y: auto;">
                <div x-ref="pedModalPaper" class="rt-paper-host" data-drag-preview="pedoman-modal"></div>
            </div>
        </div>
    </div>
</div>
