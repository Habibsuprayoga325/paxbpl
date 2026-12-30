{{-- TAB KOP SURAT PER UNIT (PARITAS PENUH RUANG TULIS PAJAN: 7 WRAP TEXT, CROP %, DRAG/RESIZE LOGO, GARIS KOP, BISMILLAH, STEMPEL) --}}
@php
    $kopData = match ($unitAktif) {
        'pa' => $kopPa,
        'komisariat' => $kopKom,
        default => $kopBpl,
    };
    $labelUnit = \App\Models\WorkspaceDokumen::labelUnit($unitAktif);
    $fontKopList = [
        'Bookman Old Style',
        'Tahoma',
        'Georgia',
        'Times New Roman',
        'Arial',
        'Calibri',
        'Cambria',
        'Verdana',
        'Arial Black',
        'Century Gothic',
    ];
    $wrapModes = [
        ['id' => 'inline', 'label' => 'Sejajar', 'svg' => '<rect x="3" y="4" width="18" height="2" rx="1" fill="currentColor" opacity=".35"/><rect x="3" y="9" width="5" height="6" rx="1" fill="currentColor"/><rect x="10" y="10" width="11" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="10" y="13" width="8" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="3" y="18" width="18" height="2" rx="1" fill="currentColor" opacity=".35"/>'],
        ['id' => 'square', 'label' => 'Persegi', 'svg' => '<rect x="3" y="4" width="7" height="7" rx="1" fill="currentColor"/><rect x="12" y="4" width="9" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="12" y="8" width="9" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="3" y="14" width="18" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="3" y="18" width="14" height="2" rx="1" fill="currentColor" opacity=".45"/>'],
        ['id' => 'tight', 'label' => 'Rapat', 'svg' => '<circle cx="6.5" cy="8.5" r="3.5" fill="currentColor"/><rect x="12" y="5" width="9" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="11" y="9" width="10" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="3" y="14" width="18" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="3" y="18" width="15" height="2" rx="1" fill="currentColor" opacity=".45"/>'],
        ['id' => 'through', 'label' => 'Tembus', 'svg' => '<circle cx="12" cy="11" r="4" fill="currentColor"/><rect x="3" y="5" width="18" height="2" rx="1" fill="currentColor" opacity=".4"/><rect x="3" y="10" width="5" height="2" rx="1" fill="currentColor" opacity=".4"/><rect x="16" y="10" width="5" height="2" rx="1" fill="currentColor" opacity=".4"/><rect x="3" y="17" width="18" height="2" rx="1" fill="currentColor" opacity=".4"/>'],
        ['id' => 'topBottom', 'label' => 'Atas & Bawah', 'svg' => '<rect x="3" y="4" width="18" height="2" rx="1" fill="currentColor" opacity=".45"/><rect x="8" y="8" width="8" height="7" rx="1" fill="currentColor"/><rect x="3" y="17" width="18" height="2" rx="1" fill="currentColor" opacity=".45"/>'],
        ['id' => 'behind', 'label' => 'Di Belakang', 'svg' => '<rect x="7" y="6" width="10" height="11" rx="1.5" fill="currentColor" opacity=".28"/><rect x="3" y="8" width="18" height="2" rx="1" fill="currentColor"/><rect x="3" y="12" width="18" height="2" rx="1" fill="currentColor"/>'],
        ['id' => 'front', 'label' => 'Di Depan', 'svg' => '<rect x="3" y="8" width="18" height="2" rx="1" fill="currentColor" opacity=".35"/><rect x="3" y="12" width="18" height="2" rx="1" fill="currentColor" opacity=".35"/><rect x="7" y="6" width="10" height="11" rx="1.5" fill="currentColor"/>'],
    ];
    $defaultLeftMeta = $kopData['logo_left_meta'] ?? ['wrap' => 'inline', 'w' => 1.6, 'h' => 0, 'x' => 0, 'y' => 0, 'lock' => true, 'crop' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0], 'ratio' => 0];
    $defaultRightMeta = $kopData['logo_right_meta'] ?? ['wrap' => 'inline', 'w' => 1.6, 'h' => 0, 'x' => 0, 'y' => 0, 'lock' => true, 'crop' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0], 'ratio' => 0];
@endphp

<div x-data="{
        unit: @js($unitAktif),
        baris: @js($kopData['baris_instansi'] ?? []),
        alamat: @js($kopData['alamat'] ?? ''),
        kontak: @js($kopData['kontak'] ?? ''),
        kota: @js($kopData['kota'] ?? 'Kabupaten Bekasi'),
        kodeUnit: @js($kopData['kode_unit'] ?? strtoupper($unitAktif)),
        logoLeftMeta: @js($defaultLeftMeta),
        logoRightMeta: @js($defaultRightMeta),
        logoLeftSrc: @js($kopData['logo_base64'] ?? ''),
        logoDefaultSrc: @js(asset('images/logo-bpl-hmi.png')),
        logoRightSrc: @js($kopData['logo_kanan_base64'] ?? ''),
        hapusLogoLeft: false,
        hapusLogoRight: false,
        bismillahShow: @js((bool) ($kopData['bismillah_show'] ?? true)),
        bismillahSizePt: @js((int) ($kopData['bismillah_size_pt'] ?? 22)),
        bismillahWidthCm: @js((float) ($kopData['bismillah_width_cm'] ?? 5.5)),
        bismillahSrc: @js($kopData['bismillah_base64'] ?? ''),
        hapusBismillah: false,
        stempelSrc: @js($kopData['stempel_base64'] ?? ''),
        stempelRawSrc: '',
        stempelDataUrl: '',
        hapusStempel: false,
        autoTransparan: true,
        garis: {
            gaya: @js($kopData['garis_gaya'] ?? 'tebal_tipis'),
            atas: @js((int) ($kopData['garis_atas_px'] ?? 3)),
            bawah: @js((int) ($kopData['garis_bawah_px'] ?? 1)),
            jarak: @js((int) ($kopData['garis_jarak_px'] ?? 2)),
            warna: @js($kopData['garis_warna'] ?? '#000000'),
            kiri: @js((int) ($kopData['garis_kiri_px'] ?? 0)),
            lebar: @js((int) ($kopData['garis_lebar_pct'] ?? 100)),
        },
        selectedLogo: null,
        openSpacingIdx: null,
        dragState: null,
        previewMode: 'drag',
        isEditingInline: false,
        perbesar: false,
        zoomMode: 'fit',
        previewScale: 0.72,
        paperPxW: 816,
        paperPxH: 460,
        ukurRasio(src, meta) {
            if (!src || (meta && Number(meta.ratio) > 0)) return;
            const im = new Image();
            im.onload = () => {
                if (im.naturalHeight > 0) meta.ratio = Math.round((im.naturalWidth / im.naturalHeight) * 10000) / 10000;
            };
            im.src = src;
        },
        updateScale() {
            const vp = this.$refs.kopViewport;
            const sheet = this.$refs.kopSheet;
            if (!vp || !sheet) return;
            const naturalW = sheet.offsetWidth || (21.59 * 37.795);
            const naturalH = sheet.offsetHeight || 460;
            this.paperPxW = naturalW;
            this.paperPxH = naturalH;
            if (this.zoomMode === 'actual') {
                this.previewScale = 1;
            } else {
                const avail = Math.max(240, vp.clientWidth - 30);
                this.previewScale = Math.min(1, Math.round((avail / naturalW) * 1000) / 1000);
            }
        },
        normalisasiBaris(b) {
            const spMode = ['normal', 'expanded', 'condensed'].includes(String(b?.spacing_mode || 'normal')) ? String(b.spacing_mode) : 'normal';
            const posMode = ['normal', 'raised', 'lowered'].includes(String(b?.position_mode || 'normal')) ? String(b.position_mode) : 'normal';
            const scRaw = Math.round(Number(b?.scale || 100));
            const ukuranNorm = Math.max(9, Math.min(40, Number(b?.ukuran) || 12));
            const lsRaw = Number(b?.line_spacing_pt ?? b?.lineSpacingPt ?? 0);
            const lsMultRaw = Number(b?.line_spacing_mult ?? b?.lineSpacingMult ?? 0);
            const lsModeIn = String(b?.line_spacing_mode ?? b?.lineSpacingMode ?? '').toLowerCase();
            const lsMode = ['auto', 'multiple', 'exact', 'at_least'].includes(lsModeIn)
                ? lsModeIn
                : (lsMultRaw > 0 ? 'multiple' : (lsRaw >= 6 ? 'exact' : 'auto'));
            const lsMult = lsMode === 'multiple'
                ? Math.max(0.8, Math.min(4, Math.round((lsMultRaw > 0 ? lsMultRaw : 1.15) * 100) / 100))
                : 0;
            const lsPt = (lsMode === 'exact' || lsMode === 'at_least')
                ? Math.max(6, Math.min(72, Math.round((lsRaw >= 6 ? lsRaw : Math.round(ukuranNorm * 1.2 * 2) / 2) * 10) / 10))
                : 0;
            const spBefore = Math.max(0, Math.min(36, Math.round((Number(b?.space_before_pt ?? b?.spaceBeforePt ?? 0) || 0) * 10) / 10));
            const spAfter = Math.max(0, Math.min(36, Math.round((Number(b?.space_after_pt ?? b?.spaceAfterPt ?? 0) || 0) * 10) / 10));
            return {
                teks: String(b?.teks || ''),
                font: String(b?.font || 'Bookman Old Style'),
                ukuran: ukuranNorm,
                warna: /^#[0-9a-fA-F]{6}$/.test(String(b?.warna || '')) ? String(b.warna) : '#141A17',
                bold: b?.bold !== false,
                italic: !!b?.italic,
                underline: !!b?.underline,
                scale: Math.max(50, Math.min(200, Number.isFinite(scRaw) && scRaw > 0 ? scRaw : 100)),
                spacing_mode: spMode,
                spacing_by: spMode === 'normal' ? 0 : Math.max(0, Math.min(30, Math.round((Number(b?.spacing_by) || 0) * 10) / 10)),
                position_mode: posMode,
                position_by: posMode === 'normal' ? 0 : Math.max(0, Math.min(20, Math.round((Number(b?.position_by) || 0) * 10) / 10)),
                line_spacing_mode: lsMode,
                line_spacing_mult: lsMult,
                line_spacing_pt: lsPt,
                space_before_pt: spBefore,
                space_after_pt: spAfter,
            };
        },
        ubahSpacingMode(b) {
            if (b.spacing_mode === 'normal') {
                b.spacing_by = 0;
            } else if (!Number(b.spacing_by) || Number(b.spacing_by) <= 0) {
                b.spacing_by = 1;
            }
            this.renderPreviews();
        },
        ubahPositionMode(b) {
            if (b.position_mode === 'normal') {
                b.position_by = 0;
            } else if (!Number(b.position_by) || Number(b.position_by) <= 0) {
                b.position_by = 1;
            }
            this.renderPreviews();
        },
        ubahLineSpacingMode(b, mode = null) {
            if (mode) b.line_spacing_mode = mode;
            if (b.line_spacing_mode === 'auto') {
                b.line_spacing_mult = 0;
                b.line_spacing_pt = 0;
            } else if (b.line_spacing_mode === 'multiple') {
                b.line_spacing_pt = 0;
                if (!Number(b.line_spacing_mult) || Number(b.line_spacing_mult) < 0.8) {
                    b.line_spacing_mult = 1.15;
                }
            } else {
                b.line_spacing_mult = 0;
                if (!Number(b.line_spacing_pt) || Number(b.line_spacing_pt) < 6) {
                    const sz = Math.max(9, Math.min(40, Number(b.ukuran) || 12));
                    b.line_spacing_pt = Math.max(6, Math.round(sz * 1.2 * 2) / 2);
                }
            }
            this.renderPreviews();
        },
        pilihLineSpacingMult(b, mult) {
            b.line_spacing_mode = 'multiple';
            b.line_spacing_mult = mult;
            b.line_spacing_pt = 0;
            this.openSpacingIdx = null;
            this.renderPreviews();
        },
        toggleSpaceBefore(b) {
            b.space_before_pt = Number(b.space_before_pt) > 0 ? 0 : 6;
            this.openSpacingIdx = null;
            this.renderPreviews();
        },
        toggleSpaceAfter(b) {
            b.space_after_pt = Number(b.space_after_pt) > 0 ? 0 : 6;
            this.openSpacingIdx = null;
            this.renderPreviews();
        },
        labelLineSpacing(b) {
            if (b.line_spacing_mode === 'multiple' && Number(b.line_spacing_mult) >= 0.8) {
                const n = Number(b.line_spacing_mult);
                return Number.isInteger(n) ? n.toFixed(1) : String(n);
            }
            if (b.line_spacing_mode === 'exact') return 'Tepat ' + (b.line_spacing_pt || 12) + ' pt';
            if (b.line_spacing_mode === 'at_least') return 'Min ' + (b.line_spacing_pt || 12) + ' pt';
            return '1.05 (Oto)';
        },
        onLineSpacingInput(b, el, commit = false) {
            const s = String(el?.value ?? '').trim();
            if (!commit && (s === '' || s.endsWith('.'))) return;
            const n = Number(s);
            if (!Number.isFinite(n) || (!commit && n < 6)) {
                if (commit && el) el.value = String(b.line_spacing_pt);
                return;
            }
            b.line_spacing_pt = Math.max(6, Math.min(72, Math.round(n * 10) / 10));
            if (commit && el) el.value = String(b.line_spacing_pt);
            this.renderPreviews();
        },
        init() {
            if (!Array.isArray(this.baris) || !this.baris.length) {
                this.baris = [this.normalisasiBaris({ teks: 'HIMPUNAN MAHASISWA ISLAM (HMI)', font: 'Bookman Old Style', ukuran: 14, warna: '#0B3B21', bold: true })];
            } else {
                this.baris = this.baris.map(b => this.normalisasiBaris(b));
            }
            this.ukurRasio(this.logoLeftSrc, this.logoLeftMeta);
            this.ukurRasio(this.logoRightSrc, this.logoRightMeta);
            this.renderPreviews();
            if (typeof ResizeObserver !== 'undefined' && this.$refs.kopViewport) {
                const ro = new ResizeObserver(() => this.updateScale());
                ro.observe(this.$refs.kopViewport);
            }
            window.addEventListener('resize', () => this.updateScale());
            window.addEventListener('pointermove', e => this.onPointerMove(e));
            window.addEventListener('pointerup', () => this.onPointerUp());
            window.addEventListener('pointercancel', () => this.onPointerUp());
            this.$watch('baris', () => this.renderPreviews());
            this.$watch('alamat', () => this.renderPreviews());
            this.$watch('kontak', () => this.renderPreviews());
            this.$watch('logoLeftMeta', () => { if (!this.dragState) this.renderPreviews(); });
            this.$watch('logoRightMeta', () => { if (!this.dragState) this.renderPreviews(); });
            this.$watch('garis', () => { if (!this.dragState) this.renderPreviews(); });
            this.$watch('bismillahShow', () => this.renderPreviews());
            this.$watch('bismillahSizePt', () => this.renderPreviews());
            this.$watch('bismillahWidthCm', () => this.renderPreviews());
            this.$watch('bismillahSrc', () => this.renderPreviews());
            this.$watch('hapusLogoLeft', () => this.renderPreviews());
            this.$watch('hapusLogoRight', () => this.renderPreviews());
            this.$watch('hapusBismillah', () => this.renderPreviews());
            this.$watch('selectedLogo', () => this.markSelected());
            this.$watch('zoomMode', () => this.$nextTick(() => this.updateScale()));
            this.$watch('perbesar', () => this.$nextTick(() => this.renderPreviews()));
        },
        tambahBaris() {
            this.baris.push(this.normalisasiBaris({ teks: 'BARIS BARU', font: 'Bookman Old Style', ukuran: 11, warna: '#141A17', bold: true }));
        },
        hapusBaris(i) {
            if (this.baris.length > 1) this.baris.splice(i, 1);
        },
        pindahBaris(i, arah) {
            const j = i + arah;
            if (j < 0 || j >= this.baris.length) return;
            const tmp = this.baris[i];
            this.baris[i] = this.baris[j];
            this.baris[j] = tmp;
        },
        metaOf(side) { return side === 'left' ? this.logoLeftMeta : this.logoRightMeta; },
        setWrap(side, wrap) {
            const m = this.metaOf(side);
            m.wrap = wrap;
            this.selectedLogo = side;
            this.renderPreviews();
        },
        onSizeInput(side, axis, val, commit = false) {
            const rawStr = String(val ?? '').trim();
            if (!commit && (rawStr === '' || rawStr.endsWith('.') || rawStr === '0')) return;
            const m = this.metaOf(side);
            if (axis === 'w') {
                const parsed = Number(rawStr);
                if (!Number.isFinite(parsed)) return;
                const num = Math.max(0.3, Math.min(10, parsed));
                if (m.lock && m.h > 0 && m.ratio > 0) m.h = Math.round((num / m.ratio) * 100) / 100;
                m.w = Math.round(num * 100) / 100;
            } else {
                const rawH = Number(rawStr);
                if (!rawH || rawH <= 0) {
                    m.h = 0;
                } else {
                    const hh = Math.max(0.3, Math.min(10, rawH));
                    if (m.lock && m.ratio > 0) m.w = Math.round(Math.min(10, Math.max(0.3, hh * m.ratio)) * 100) / 100;
                    m.h = Math.round(hh * 100) / 100;
                }
            }
            this.renderPreviews();
        },
        toggleAutoTransparan() {
            if (!this.stempelRawSrc) return;
            if (this.autoTransparan) {
                const im = new Image();
                im.onload = () => this.transparankanPutih(im, out => {
                    this.stempelSrc = out;
                    this.stempelDataUrl = out;
                });
                im.src = this.stempelRawSrc;
            } else {
                this.stempelSrc = this.stempelRawSrc;
                this.stempelDataUrl = '';
            }
        },
        resetLogo(side) {
            const m = this.metaOf(side);
            m.wrap = 'inline';
            m.w = 1.6;
            m.h = 0;
            m.x = 0;
            m.y = 0;
            m.crop = { t: 0, r: 0, b: 0, l: 0 };
            this.renderPreviews();
        },
        bacaGambar(ev, target) {
            const file = ev.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                const dataUrl = String(reader.result || '');
                const img = new Image();
                img.onload = () => {
                    const ratio = img.naturalHeight > 0 ? (img.naturalWidth / img.naturalHeight) : 1;
                    if (target === 'left') {
                        this.logoLeftSrc = dataUrl;
                        this.hapusLogoLeft = false;
                        this.logoLeftMeta.ratio = Math.round(ratio * 10000) / 10000;
                    } else if (target === 'right') {
                        this.logoRightSrc = dataUrl;
                        this.hapusLogoRight = false;
                        this.logoRightMeta.ratio = Math.round(ratio * 10000) / 10000;
                    } else if (target === 'bismillah') {
                        this.bismillahSrc = dataUrl;
                        this.hapusBismillah = false;
                    } else if (target === 'stempel') {
                        this.hapusStempel = false;
                        this.stempelRawSrc = dataUrl;
                        if (this.autoTransparan) {
                            this.transparankanPutih(img, out => {
                                this.stempelSrc = out;
                                this.stempelDataUrl = out;
                                this.renderPreviews();
                            });
                            return;
                        }
                        this.stempelSrc = dataUrl;
                        this.stempelDataUrl = '';
                    }
                    this.renderPreviews();
                };
                img.src = dataUrl;
            };
            reader.readAsDataURL(file);
        },
        transparankanPutih(img, cb) {
            const maxDim = 640;
            const scale = Math.min(1, maxDim / Math.max(img.naturalWidth || 1, img.naturalHeight || 1));
            const c = document.createElement('canvas');
            c.width = Math.max(1, Math.round(img.naturalWidth * scale));
            c.height = Math.max(1, Math.round(img.naturalHeight * scale));
            const ctx = c.getContext('2d');
            ctx.drawImage(img, 0, 0, c.width, c.height);
            const id = ctx.getImageData(0, 0, c.width, c.height);
            const d = id.data;
            for (let i = 0; i < d.length; i += 4) {
                const r = d[i], g = d[i + 1], b = d[i + 2];
                const lum = 0.299 * r + 0.587 * g + 0.114 * b;
                if (lum > 238) d[i + 3] = 0;
                else if (lum > 205) d[i + 3] = Math.round(d[i + 3] * (238 - lum) / 33);
            }
            ctx.putImageData(id, 0, 0);
            cb(c.toDataURL('image/png'));
        },
        buildKopObj() {
            const rows = (this.baris || []).map(b => ({
                text: b.teks || '',
                font: b.font || 'Bookman Old Style',
                size: Number(b.ukuran) || 12,
                color: b.warna || '#141A17',
                bold: b.bold !== false,
                italic: !!b.italic,
                underline: !!b.underline,
                scale: Math.max(50, Math.min(200, Math.round(Number(b.scale || 100)))),
                spacingMode: b.spacing_mode || 'normal',
                spacingBy: Number(b.spacing_by) || 0,
                positionMode: b.position_mode || 'normal',
                positionBy: Number(b.position_by) || 0,
                lineSpacingMode: b.line_spacing_mode || 'auto',
                lineSpacingMult: Number(b.line_spacing_mult) || 0,
                lineSpacingPt: Number(b.line_spacing_pt) || 0,
                spaceBeforePt: Number(b.space_before_pt) || 0,
                spaceAfterPt: Number(b.space_after_pt) || 0,
            }));
            const leftSrc = this.hapusLogoLeft ? this.logoDefaultSrc : this.logoLeftSrc;
            const left = leftSrc ? Object.assign({}, this.logoLeftMeta, { data: leftSrc }) : null;
            const right = (!this.hapusLogoRight && this.logoRightSrc) ? Object.assign({}, this.logoRightMeta, { data: this.logoRightSrc }) : null;
            const bism = {
                show: !!this.bismillahShow,
                size: Number(this.bismillahSizePt) || 22,
                w: Number(this.bismillahWidthCm) || 5.5,
                data: (!this.hapusBismillah && this.bismillahSrc) ? this.bismillahSrc : '',
            };
            return { rows, alamat: this.alamat, kontak: this.kontak, logoLeft: left, logoRight: right, garis: this.garis, bismillah: bism };
        },
        setPreviewMode(mode) {
            this.previewMode = mode;
            this.isEditingInline = false;
            this.dragState = null;
            this.$nextTick(() => this.renderPreviews());
        },
        renderPreviews() {
            if (!window.RTFormatter || this.isEditingInline || this.dragState) return;
            const k = this.buildKopObj();
            const html = window.RTFormatter.kop(k) + window.RTFormatter.bismillah(k, { bismKop: 2 });
            [this.$refs.previewKop, this.$refs.previewKopModal].forEach(el => {
                if (!el) return;
                const paper = el.closest('.rt-kop-stage-paper');
                if (paper) paper.classList.toggle('mode-edit', this.previewMode === 'edit');
                el.innerHTML = html;
                if (this.previewMode === 'edit') {
                    const barisEls = el.querySelectorAll('.l-kop-l');
                    barisEls.forEach((p, idx) => {
                        p.setAttribute('contenteditable', 'true');
                        p.setAttribute('data-rt-edit', 'baris-' + idx);
                        p.title = 'Klik untuk mengedit baris nama instansi langsung';
                        p.addEventListener('focus', () => { this.isEditingInline = true; });
                        p.addEventListener('blur', () => {
                            if (this.baris[idx]) this.baris[idx].teks = (p.innerText || '').trim();
                            this.isEditingInline = false;
                            this.$nextTick(() => this.renderPreviews());
                        });
                    });
                    const addrEls = el.querySelectorAll('.l-kop-addr');
                    const alamatCount = String(this.alamat || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean).length || 1;
                    addrEls.forEach((p, idx) => {
                        p.setAttribute('contenteditable', 'true');
                        p.setAttribute('data-rt-edit', idx < alamatCount ? 'alamat' : 'kontak');
                        p.title = idx < alamatCount ? 'Klik untuk mengedit alamat sekretariat' : 'Klik untuk mengedit kontak';
                        p.addEventListener('focus', () => { this.isEditingInline = true; });
                        p.addEventListener('blur', () => {
                            const allAddr = Array.from(el.querySelectorAll('.l-kop-addr')).map(x => (x.innerText || '').trim());
                            this.alamat = allAddr.slice(0, alamatCount).filter(Boolean).join('\n');
                            this.kontak = allAddr.slice(alamatCount).filter(Boolean).join('\n');
                            this.isEditingInline = false;
                            this.$nextTick(() => this.renderPreviews());
                        });
                    });
                    return;
                }
                el.querySelectorAll('.l-kop-pic').forEach(pic => {
                    const side = pic.getAttribute('data-logo');
                    const h = document.createElement('span');
                    h.className = 'rt-logo-resize-handle';
                    h.setAttribute('data-resize-logo', side);
                    pic.appendChild(h);
                    pic.addEventListener('pointerdown', ev => this.startLogoPointer(ev, side));
                });
                const lineEl = el.querySelector('.l-kop-line');
                if (lineEl) {
                    const hl = document.createElement('span');
                    hl.className = 'rt-line-handle rt-line-handle-l';
                    hl.setAttribute('data-line-handle', 'left');
                    hl.title = 'Tarik untuk mengatur titik mulai garis kiri';
                    const hr = document.createElement('span');
                    hr.className = 'rt-line-handle rt-line-handle-r';
                    hr.setAttribute('data-line-handle', 'right');
                    hr.title = 'Tarik untuk mengatur titik akhir garis kanan';
                    lineEl.appendChild(hl);
                    lineEl.appendChild(hr);
                    lineEl.addEventListener('pointerdown', ev => this.startLinePointer(ev, lineEl));
                }
                const bismEl = el.querySelector('.l-bismillah');
                if (bismEl) {
                    const wrap = document.createElement('div');
                    wrap.className = 'rt-bism-center-wrap';
                    bismEl.parentNode.insertBefore(wrap, bismEl);
                    wrap.appendChild(bismEl);
                    bismEl.classList.add('rt-bism-interactive');
                    bismEl.title = 'Tarik kiri/kanan untuk mengatur ukuran Bismillah';
                    bismEl.addEventListener('pointerdown', ev => this.startBismPointer(ev, bismEl));
                }
            });
            this.markSelected();
            this.$nextTick(() => this.updateScale());
        },
        startBismPointer(ev, bismEl) {
            ev.preventDefault();
            ev.stopPropagation();
            const paper = bismEl.closest('.rt-kop-stage-paper');
            const isModal = paper && paper.classList.contains('modal-paper');
            const scale = isModal ? 1 : Math.max(0.25, this.previewScale || 1);
            bismEl.classList.add('aktif');
            this.dragState = {
                kind: 'bism',
                bismEl,
                hasImg: !!bismEl.querySelector('img'),
                scale,
                startX: ev.clientX,
                origW: Number(this.bismillahWidthCm) || 5.5,
                origPt: Number(this.bismillahSizePt) || 22,
            };
        },
        resetGaris() {
            this.garis.kiri = 0;
            this.garis.lebar = 100;
            this.renderPreviews();
        },
        startLinePointer(ev, lineEl) {
            ev.preventDefault();
            ev.stopPropagation();
            const handle = ev.target.closest('[data-line-handle]')?.getAttribute('data-line-handle');
            const paper = lineEl.closest('.rt-kop-stage-paper');
            const isModal = paper && paper.classList.contains('modal-paper');
            const scale = isModal ? 1 : Math.max(0.25, this.previewScale || 1);
            const containerW = Math.max(200, lineEl.parentElement?.clientWidth || 665);
            lineEl.classList.add('aktif');
            this.dragState = {
                kind: 'line',
                mode: handle === 'left' ? 'line-left' : (handle === 'right' ? 'line-right' : 'line-move'),
                lineEl,
                scale,
                containerW,
                startX: ev.clientX,
                origKiri: Number(this.garis.kiri) || 0,
                origLebar: Number(this.garis.lebar) || 100,
            };
        },
        markSelected() {
            [this.$refs.previewKop, this.$refs.previewKopModal].forEach(el => {
                if (!el) return;
                el.querySelectorAll('.l-kop-pic').forEach(pic => {
                    pic.classList.toggle('dipilih', pic.getAttribute('data-logo') === this.selectedLogo);
                });
            });
        },
        startLogoPointer(ev, side) {
            ev.preventDefault();
            ev.stopPropagation();
            this.selectedLogo = side;
            const isResize = !!ev.target.closest('[data-resize-logo]');
            const m = this.metaOf(side);
            const pic = ev.currentTarget;
            const rect = pic.getBoundingClientRect();
            const paper = pic.closest('.rt-kop-stage-paper');
            const isModal = paper && paper.classList.contains('modal-paper');
            const scale = isModal ? 1 : Math.max(0.25, this.previewScale || 1);
            const ratio = m.ratio > 0 ? m.ratio : (rect.height > 0 ? rect.width / rect.height : 1);
            const curH = Number(m.h) > 0 ? Number(m.h) : Math.round((rect.height / (37.795 * scale)) * 100) / 100;
            this.dragState = {
                side,
                pic,
                scale,
                mode: isResize ? 'resize' : 'move',
                startX: ev.clientX,
                startY: ev.clientY,
                origX: Number(m.x) || 0,
                origY: Number(m.y) || 0,
                origW: Number(m.w) || 1.6,
                origH: Number(m.h) || 0,
                measuredH: curH,
                ratio,
            };
        },
        onPointerMove(ev) {
            if (!this.dragState) return;
            const st = this.dragState;
            if (st.kind === 'bism') {
                const dxPx = (ev.clientX - st.startX) / (st.scale || 1);
                if (st.hasImg) {
                    const newW = Math.round(Math.max(2.0, Math.min(14.0, st.origW + (dxPx / 37.795) * 2)) * 10) / 10;
                    this.bismillahWidthCm = newW;
                    const img = st.bismEl?.querySelector('img');
                    if (img) img.style.width = newW + 'cm';
                } else {
                    const newPt = Math.round(Math.max(10, Math.min(60, st.origPt + dxPx / 4)));
                    this.bismillahSizePt = newPt;
                    if (st.bismEl) st.bismEl.style.fontSize = newPt + 'pt';
                }
                return;
            }
            if (st.kind === 'line') {
                const dxPx = (ev.clientX - st.startX) / (st.scale || 1);
                const origW = (st.origLebar / 100) * st.containerW;
                const origRight = Math.min(st.containerW, st.origKiri + origW);
                const minW = st.containerW * 0.1;
                if (st.mode === 'line-left') {
                    const maxKiri = Math.min(450, Math.max(0, origRight - minW));
                    const newKiri = Math.round(Math.max(0, Math.min(maxKiri, st.origKiri + dxPx)));
                    const newW = Math.max(minW, origRight - newKiri);
                    const newPct = Math.round(Math.max(10, Math.min(100, (newW / st.containerW) * 100)));
                    this.garis.kiri = newKiri;
                    this.garis.lebar = newPct;
                } else if (st.mode === 'line-right') {
                    const maxW = Math.max(minW, st.containerW - st.origKiri);
                    const newW = Math.max(minW, Math.min(maxW, origW + dxPx));
                    const newPct = Math.round(Math.max(10, Math.min(100, (newW / st.containerW) * 100)));
                    this.garis.lebar = newPct;
                } else {
                    const maxKiri = Math.min(450, Math.max(0, Math.round(st.containerW - origW)));
                    this.garis.kiri = Math.round(Math.max(0, Math.min(maxKiri, st.origKiri + dxPx)));
                }
                if (st.lineEl) {
                    st.lineEl.style.marginLeft = this.garis.kiri + 'px';
                    st.lineEl.style.width = this.garis.lebar + '%';
                }
                return;
            }
            const pxPerCm = 37.795 * (st.scale || 1);
            const dxCm = (ev.clientX - st.startX) / pxPerCm;
            const dyCm = (ev.clientY - st.startY) / pxPerCm;
            const m = this.metaOf(st.side);
            if (st.mode === 'move') {
                m.x = Math.round(Math.max(-10, Math.min(18, st.origX + dxCm)) * 100) / 100;
                m.y = Math.round(Math.max(-8, Math.min(10, st.origY + dyCm)) * 100) / 100;
                if (st.pic) {
                    if (m.wrap === 'front' || m.wrap === 'behind') {
                        st.pic.style.top = m.y + 'cm';
                        if (st.side === 'left') st.pic.style.left = m.x + 'cm';
                        else st.pic.style.right = (-m.x) + 'cm';
                    } else {
                        st.pic.style.left = m.x + 'cm';
                        st.pic.style.top = m.y + 'cm';
                    }
                }
            } else {
                const newW = Math.round(Math.max(0.3, Math.min(10, st.origW + dxCm)) * 100) / 100;
                m.w = newW;
                if (m.lock) {
                    if (st.origH > 0) m.h = Math.round((newW / st.ratio) * 100) / 100;
                } else {
                    const baseH = st.origH > 0 ? st.origH : st.measuredH;
                    m.h = Math.round(Math.max(0.3, Math.min(10, baseH + dyCm)) * 100) / 100;
                }
                m.ratio = Math.round(st.ratio * 10000) / 10000;
                if (st.pic) {
                    st.pic.style.width = m.w + 'cm';
                    if (m.h > 0) st.pic.style.height = m.h + 'cm';
                }
            }
        },
        onPointerUp() {
            if (!this.dragState) return;
            this.dragState = null;
            this.renderPreviews();
            window.adminSuratTandaiDiubah?.();
        }
    }" class="rt-admin-split rt-kop-split">

    {{-- FORM KOP SURAT KIRI --}}
    <form method="POST" action="{{ route('workspace.kop-surat') }}" enctype="multipart/form-data" data-admin-simpan="Kop Surat" class="rt-card space-y-4" novalidate
          @submit="if (!alamat.trim() || !kontak.trim()) { $event.preventDefault(); window.tampilPesan?.({ judul: 'Lengkapi Data Kop Surat', pesan: 'Alamat sekretariat dan kontak wajib diisi sebelum menyimpan Kop Surat.', tombol: 'Mengerti' }); } else { const btn = $event.submitter; if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan…'; } }">
        @csrf
        <input type="hidden" name="bidang" value="{{ $unitAktif }}">
        <input type="hidden" name="baris_instansi_json" :value="JSON.stringify(baris)">
        <input type="hidden" name="baris1" :value="baris[0]?.teks || 'HIMPUNAN MAHASISWA ISLAM (HMI)'">
        <input type="hidden" name="baris2" :value="baris[1]?.teks || 'CABANG (P) KABUPATEN BEKASI'">
        <input type="hidden" name="baris3" :value="baris[2]?.teks || '{{ $labelUnit }}'">
        <input type="hidden" name="logo_left_meta_json" :value="JSON.stringify(logoLeftMeta)">
        <input type="hidden" name="logo_right_meta_json" :value="JSON.stringify(logoRightMeta)">
        <input type="hidden" name="bismillah_show" :value="bismillahShow ? '1' : '0'">
        <input type="hidden" name="bismillah_size_pt" :value="bismillahSizePt">
        <input type="hidden" name="bismillah_width_cm" :value="bismillahWidthCm">
        <input type="hidden" name="stempel_transparent_data" :value="stempelDataUrl">
        <input type="hidden" name="garis_gaya" :value="garis.gaya">
        <input type="hidden" name="garis_atas_px" :value="garis.atas">
        <input type="hidden" name="garis_bawah_px" :value="garis.bawah">
        <input type="hidden" name="garis_jarak_px" :value="garis.jarak">
        <input type="hidden" name="garis_warna" :value="garis.warna">
        <input type="hidden" name="garis_kiri_px" :value="garis.kiri">
        <input type="hidden" name="garis_lebar_pct" :value="garis.lebar">

        <div class="rt-card-head" style="margin-bottom: 0;">
            <div>
                <h2 class="rt-card-title">Kop Surat — {{ $labelUnit }}</h2>
                <span class="text-xs text-ink-500">Berlaku otomatis untuk seluruh surat, pratinjau, PDF, &amp; Word unit {{ $labelUnit }}.</span>
            </div>
        </div>

        {{-- 1. NAMA INSTANSI PER BARIS --}}
        <fieldset class="rt-fieldset">
            <legend>Nama instansi (satu baris satu tingkat)</legend>
            <div class="space-y-2">
                <template x-for="(b, idx) in baris" :key="idx">
                    <div class="rt-line-row">
                        <div class="flex items-center gap-2">
                            <input aria-label="Teks baris kop" type="text" x-model="b.teks" @input="renderPreviews()" class="rt-input font-semibold" placeholder="Nama instansi / lembaga">
                            <div class="rt-line-move-btns">
                                <button type="button" @click="pindahBaris(idx, -1)" class="rt-mini-icon-btn" title="Naikkan" aria-label="Naikkan baris">&uarr;</button>
                                <button type="button" @click="pindahBaris(idx, 1)" class="rt-mini-icon-btn" title="Turunkan" aria-label="Turunkan baris">&darr;</button>
                            </div>
                            <button type="button" @click="hapusBaris(idx)" class="rt-icon-x" title="Hapus baris" aria-label="Hapus baris">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <select aria-label="Jenis huruf baris" x-model="b.font" @change="renderPreviews()" class="rt-select" style="width: auto; min-width: 145px; padding: 5px 8px;">
                                @foreach($fontKopList as $fk)
                                    <option value="{{ $fk }}">{{ $fk }}</option>
                                @endforeach
                            </select>
                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium">
                                <span>pt</span>
                                <input aria-label="Ukuran huruf baris (pt)" type="number" x-model.number="b.ukuran" @input="renderPreviews()" min="9" max="40" class="rt-input" style="width: 64px; padding: 5px 7px;">
                            </label>
                            <input aria-label="Warna huruf baris" type="color" x-model="b.warna" @input="renderPreviews()" style="width: 34px; height: 32px; border: 1px solid var(--color-line-300); border-radius: 6px; padding: 1px; cursor: pointer;">
                            <button type="button" @click="b.bold = !b.bold; renderPreviews()" :class="b.bold ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Tebal"><strong>B</strong></button>
                            <button type="button" @click="b.italic = !b.italic; renderPreviews()" :class="b.italic ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Miring"><em>I</em></button>
                            <button type="button" @click="b.underline = !b.underline; renderPreviews()" :class="b.underline ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Garis bawah"><u>U</u></button>
                        </div>
                        {{-- Character Spacing ala Microsoft Word (Spacing: Normal/Expanded/Condensed, Scale %, Position: Normal/Raised/Lowered) --}}
                        <div class="pt-2 mt-1 border-t border-line-200 flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-semibold text-ink-700 shrink-0">Character Spacing</span>
                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium">
                                <span>Spacing</span>
                                <select aria-label="Mode jarak antar huruf (Character Spacing)" x-model="b.spacing_mode" @change="ubahSpacingMode(b)" class="rt-select" style="width: auto; min-width: 108px; padding: 4px 7px;">
                                    <option value="normal">Normal</option>
                                    <option value="expanded">Expanded</option>
                                    <option value="condensed">Condensed</option>
                                </select>
                            </label>
                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium" x-show="b.spacing_mode !== 'normal'">
                                <span>By</span>
                                <input aria-label="Besar jarak huruf (pt)" type="number" step="0.5" min="0" max="30" :disabled="b.spacing_mode === 'normal'" x-model.number="b.spacing_by" @wheel.prevent @input="renderPreviews()" class="rt-input tabular-nums" style="width: 62px; padding: 4px 6px;">
                                <span>pt</span>
                            </label>
                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium">
                                <span>Scale</span>
                                <input aria-label="Skala lebar huruf (%)" type="number" step="5" min="50" max="200" x-model.number="b.scale" @wheel.prevent @input="renderPreviews()" class="rt-input tabular-nums" style="width: 66px; padding: 4px 6px;">
                                <span>%</span>
                            </label>
                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium">
                                <span>Position</span>
                                <select aria-label="Posisi vertikal huruf" x-model="b.position_mode" @change="ubahPositionMode(b)" class="rt-select" style="width: auto; min-width: 96px; padding: 4px 7px;">
                                    <option value="normal">Normal</option>
                                    <option value="raised">Raised</option>
                                    <option value="lowered">Lowered</option>
                                </select>
                            </label>
                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium" x-show="b.position_mode !== 'normal'">
                                <span>By</span>
                                <input aria-label="Besar posisi vertikal huruf (pt)" type="number" step="0.5" min="0" max="20" :disabled="b.position_mode === 'normal'" x-model.number="b.position_by" @wheel.prevent @input="renderPreviews()" class="rt-input tabular-nums" style="width: 62px; padding: 4px 6px;">
                                <span>pt</span>
                            </label>
                        </div>
                        {{-- Line & Paragraph Spacing ala Microsoft Word (1.0–3.0, Tepat/Minimal pt, Add/Remove Space Before & After Paragraph) --}}
                        <div class="pt-2 mt-1 border-t border-line-200 flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-semibold text-ink-700 shrink-0">Line &amp; Paragraph Spacing</span>

                            {{-- Menu Dropdown ala Microsoft Word (klik di luar otomatis menutup) --}}
                            <div class="relative" @click.outside="if (openSpacingIdx === idx) openSpacingIdx = null" @keydown.escape.window="if (openSpacingIdx === idx) openSpacingIdx = null">
                                <button type="button"
                                        @click="openSpacingIdx = (openSpacingIdx === idx ? null : idx)"
                                        :aria-expanded="openSpacingIdx === idx ? 'true' : 'false'"
                                        aria-haspopup="menu"
                                        class="rt-ls-trigger"
                                        title="Line and Paragraph Spacing (1.0–3.0, Tepat/Minimal pt, Add/Remove Space Before/After Paragraph)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 15px; height: 15px;">
                                        <path d="M5 7v10M3 9l2-2 2 2M3 15l2 2 2-2"/>
                                        <path d="M11 7h10M11 12h10M11 17h10"/>
                                    </svg>
                                    <span class="tabular-nums" x-text="labelLineSpacing(b)"></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 12px; height: 12px; opacity: 0.7;">
                                        <path d="m6 9 6 6 6-6"/>
                                    </svg>
                                </button>

                                <div x-show="openSpacingIdx === idx" x-cloak role="menu" class="rt-ls-menu">
                                    <template x-for="mVal in [1.0, 1.15, 1.5, 2.0, 2.5, 3.0]" :key="mVal">
                                        <button type="button" role="menuitem"
                                                @click="pilihLineSpacingMult(b, mVal)"
                                                :class="b.line_spacing_mode === 'multiple' && Number(b.line_spacing_mult) === mVal ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                            <span class="rt-ls-check" aria-hidden="true">
                                                <svg x-show="b.line_spacing_mode === 'multiple' && Number(b.line_spacing_mult) === mVal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                            </span>
                                            <span class="tabular-nums" x-text="Number.isInteger(mVal) ? mVal.toFixed(1) : String(mVal)"></span>
                                        </button>
                                    </template>

                                    <div class="rt-ls-sep"></div>
                                    <div class="rt-ls-group-label">Line Spacing Options (pt)</div>
                                    <button type="button" role="menuitem"
                                            @click="ubahLineSpacingMode(b, 'auto'); openSpacingIdx = null"
                                            :class="b.line_spacing_mode === 'auto' ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                        <span class="rt-ls-check" aria-hidden="true">
                                            <svg x-show="b.line_spacing_mode === 'auto'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                        </span>
                                        <span>Otomatis (1.05)</span>
                                    </button>
                                    <button type="button" role="menuitem"
                                            @click="ubahLineSpacingMode(b, 'exact'); openSpacingIdx = null"
                                            :class="b.line_spacing_mode === 'exact' ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                        <span class="rt-ls-check" aria-hidden="true">
                                            <svg x-show="b.line_spacing_mode === 'exact'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                        </span>
                                        <span>Tepat (pt)</span>
                                    </button>
                                    <button type="button" role="menuitem"
                                            @click="ubahLineSpacingMode(b, 'at_least'); openSpacingIdx = null"
                                            :class="b.line_spacing_mode === 'at_least' ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                        <span class="rt-ls-check" aria-hidden="true">
                                            <svg x-show="b.line_spacing_mode === 'at_least'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                        </span>
                                        <span>Minimal (pt)</span>
                                    </button>

                                    <div class="rt-ls-sep"></div>
                                    <div class="rt-ls-group-label">Paragraph Spacing</div>
                                    <button type="button" role="menuitem"
                                            @click="toggleSpaceBefore(b)"
                                            :class="Number(b.space_before_pt) > 0 ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                        <span class="rt-ls-check" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v6M9 7l3 3 3-3M5 14h14M5 18h14"/></svg>
                                        </span>
                                        <span x-text="Number(b.space_before_pt) > 0 ? 'Remove Space Before Paragraph' : 'Add Space Before Paragraph'"></span>
                                    </button>
                                    <button type="button" role="menuitem"
                                            @click="toggleSpaceAfter(b)"
                                            :class="Number(b.space_after_pt) > 0 ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                        <span class="rt-ls-check" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 6h14M5 10h14M12 14v6M9 17l3 3 3-3"/></svg>
                                        </span>
                                        <span x-text="Number(b.space_after_pt) > 0 ? 'Remove Space After Paragraph' : 'Add Space After Paragraph'"></span>
                                    </button>
                                </div>
                            </div>

                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium" x-show="b.line_spacing_mode === 'exact' || b.line_spacing_mode === 'at_least'" title="Tinggi spasi baris dalam satuan point (6–72 pt)">
                                <span>At</span>
                                <input aria-label="Nilai spasi vertikal / Line Spacing (pt)" type="number" step="0.5" min="6" max="72" :disabled="!(b.line_spacing_mode === 'exact' || b.line_spacing_mode === 'at_least')" :value="b.line_spacing_pt" @wheel.prevent @input="onLineSpacingInput(b, $event.target, false)" @change="onLineSpacingInput(b, $event.target, true)" class="rt-input tabular-nums" style="width: 66px; padding: 4px 6px;">
                                <span>pt</span>
                            </label>
                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium" title="Paragraph Spacing: jarak sebelum baris ini (pt)">
                                <span>Before</span>
                                <input aria-label="Paragraph Spacing Before (pt)" type="number" step="0.5" min="0" max="36" x-model.number="b.space_before_pt" @wheel.prevent @input="renderPreviews()" class="rt-input tabular-nums" style="width: 60px; padding: 4px 6px;">
                                <span>pt</span>
                            </label>
                            <label class="inline-flex items-center gap-1 text-ink-600 font-medium" title="Paragraph Spacing: jarak sesudah baris ini (pt)">
                                <span>After</span>
                                <input aria-label="Paragraph Spacing After (pt)" type="number" step="0.5" min="0" max="36" x-model.number="b.space_after_pt" @wheel.prevent @input="renderPreviews()" class="rt-input tabular-nums" style="width: 60px; padding: 4px 6px;">
                                <span>pt</span>
                            </label>
                        </div>
                    </div>
                </template>
            </div>
            <button type="button" @click="tambahBaris()" class="rt-btn rt-btn-sm mt-2.5">+ Tambah baris</button>
        </fieldset>

        {{-- 2. ALAMAT, KONTAK, KOTA, & KODE UNIT --}}
        <div class="rt-field">
            <label for="kop-alamat">Alamat sekretariat</label>
            <textarea id="kop-alamat" name="alamat" rows="2" required x-model="alamat" class="rt-textarea"></textarea>
        </div>
        <div class="rt-field">
            <label for="kop-kontak">Telepon, email, &amp; kontak</label>
            <input id="kop-kontak" type="text" name="kontak" required x-model="kontak" class="rt-input">
        </div>
        <div class="rt-row rt-row-2">
            <div class="rt-field">
                <label for="kop-kota">Kota (tempat surat)</label>
                <input id="kop-kota" type="text" name="kota" x-model="kota" class="rt-input" placeholder="Kabupaten Bekasi">
            </div>
            <div class="rt-field">
                <label for="kop-kode-unit">Kode unit <code>{unit}</code> (opsional)</label>
                <input id="kop-kode-unit" type="text" name="kode_unit" x-model="kodeUnit" class="rt-input font-mono uppercase" placeholder="BPL / PA / KOM">
            </div>
        </div>

        {{-- 3. LOGO KIRI & KANAN DENGAN FORMAT GAMBAR (7 WRAP TEXT, CROP %, SIZE & POSITION CM) --}}
        <fieldset class="rt-fieldset">
            <legend>Logo kiri &amp; kanan (drag &amp; tarik sudut di pratinjau)</legend>
            <div class="rt-logo-grid">
                {{-- LOGO KIRI --}}
                <div class="rt-logo-slot">
                    <div class="rt-logo-slot-head">
                        <span class="text-xs font-bold text-ink-900">Logo kiri</span>
                        <button type="button" @click="resetLogo('left')" class="text-xs font-semibold text-hmi-700 hover:underline cursor-pointer">Reset posisi</button>
                    </div>
                    <div class="rt-logo-thumb-wrap">
                        <template x-if="!hapusLogoLeft && logoLeftSrc">
                            <img :src="logoLeftSrc" alt="Logo Kiri" class="rt-logo-thumb">
                        </template>
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <input aria-label="Unggah logo kiri" type="file" name="logo" accept="image/png,image/jpeg,image/webp" @change="bacaGambar($event, 'left')" class="rt-input text-xs" style="padding: 5px 7px;">
                            @if(! empty($kopData['logo_berkas_id']))
                                <label class="text-xs text-danger-700 font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="hapus_logo" value="1" x-model="hapusLogoLeft"> Kembalikan logo bawaan
                                </label>
                            @endif
                        </div>
                    </div>

                    <details class="rt-pf">
                        <summary>
                            <span>Format Gambar (Wrap, Pangkas, Ukuran)</span>
                            <span class="font-mono text-ink-500" x-text="logoLeftMeta.w + ' cm'"></span>
                        </summary>
                        <div class="rt-pf-body">
                            <div>
                                <span class="rt-pf-label">Wrap Text (7 mode ala Word)</span>
                                <div class="rt-pf-wraps">
                                    @foreach($wrapModes as $wm)
                                        <button type="button" @click="setWrap('left', '{{ $wm['id'] }}')"
                                                :class="logoLeftMeta.wrap === '{{ $wm['id'] }}' ? 'rt-pf-wrap-btn aktif' : 'rt-pf-wrap-btn'">
                                            <svg viewBox="0 0 24 24">{!! $wm['svg'] !!}</svg>
                                            <span>{{ $wm['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="rt-row rt-row-2">
                                <label class="text-xs text-ink-600 font-semibold">
                                    Lebar (cm)
                                    <input type="number" step="any" min="0.3" max="10" :value="logoLeftMeta.w" @input="onSizeInput('left', 'w', $event.target.value, false)" @change="onSizeInput('left', 'w', $event.target.value, true)" class="rt-input mt-1" style="padding: 5px 7px;">
                                </label>
                                <label class="text-xs text-ink-600 font-semibold">
                                    Tinggi (cm, 0=oto)
                                    <input type="number" step="any" min="0" max="10" :value="logoLeftMeta.h" @input="onSizeInput('left', 'h', $event.target.value, false)" @change="onSizeInput('left', 'h', $event.target.value, true)" class="rt-input mt-1" style="padding: 5px 7px;">
                                </label>
                            </div>
                            <label class="text-xs font-semibold text-ink-700 inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" x-model="logoLeftMeta.lock"> Kunci rasio aspek (tidak gepeng)
                            </label>
                            <div class="rt-row rt-row-2">
                                <label class="text-xs text-ink-600 font-semibold">
                                    Geser X (cm)
                                    <input type="number" step="any" min="-10" max="18" x-model.number="logoLeftMeta.x" @input="renderPreviews()" class="rt-input mt-1" style="padding: 5px 7px;">
                                </label>
                                <label class="text-xs text-ink-600 font-semibold">
                                    Geser Y (cm)
                                    <input type="number" step="any" min="-8" max="10" x-model.number="logoLeftMeta.y" @input="renderPreviews()" class="rt-input mt-1" style="padding: 5px 7px;">
                                </label>
                            </div>
                            <div>
                                <span class="rt-pf-label">Pangkas / Crop (%)</span>
                                <div class="rt-crop-grid">
                                    <label class="text-xs text-ink-600">Atas <input type="number" min="0" max="45" step="any" x-model.number="logoLeftMeta.crop.t" @input="renderPreviews()" class="rt-input mt-0.5" style="padding: 4px 6px;"></label>
                                    <label class="text-xs text-ink-600">Kanan <input type="number" min="0" max="45" step="any" x-model.number="logoLeftMeta.crop.r" @input="renderPreviews()" class="rt-input mt-0.5" style="padding: 4px 6px;"></label>
                                    <label class="text-xs text-ink-600">Bawah <input type="number" min="0" max="45" step="any" x-model.number="logoLeftMeta.crop.b" @input="renderPreviews()" class="rt-input mt-0.5" style="padding: 4px 6px;"></label>
                                    <label class="text-xs text-ink-600">Kiri <input type="number" min="0" max="45" step="any" x-model.number="logoLeftMeta.crop.l" @input="renderPreviews()" class="rt-input mt-0.5" style="padding: 4px 6px;"></label>
                                </div>
                            </div>
                        </div>
                    </details>
                </div>

                {{-- LOGO KANAN --}}
                <div class="rt-logo-slot">
                    <div class="rt-logo-slot-head">
                        <span class="text-xs font-bold text-ink-900">Logo kanan (opsional)</span>
                        <button type="button" @click="resetLogo('right')" class="text-xs font-semibold text-hmi-700 hover:underline cursor-pointer">Reset posisi</button>
                    </div>
                    <div class="rt-logo-thumb-wrap">
                        <template x-if="!hapusLogoRight && logoRightSrc">
                            <img :src="logoRightSrc" alt="Logo Kanan" class="rt-logo-thumb">
                        </template>
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <input aria-label="Unggah logo kanan" type="file" name="logo_kanan" accept="image/png,image/jpeg,image/webp" @change="bacaGambar($event, 'right')" class="rt-input text-xs" style="padding: 5px 7px;">
                            @if(! empty($kopData['logo_kanan_berkas_id']))
                                <label class="text-xs text-danger-700 font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="hapus_logo_kanan" value="1" x-model="hapusLogoRight"> Hapus logo kanan
                                </label>
                            @endif
                        </div>
                    </div>

                    <details class="rt-pf">
                        <summary>
                            <span>Format Gambar (Wrap, Pangkas, Ukuran)</span>
                            <span class="font-mono text-ink-500" x-text="logoRightMeta.w + ' cm'"></span>
                        </summary>
                        <div class="rt-pf-body">
                            <div>
                                <span class="rt-pf-label">Wrap Text (7 mode ala Word)</span>
                                <div class="rt-pf-wraps">
                                    @foreach($wrapModes as $wm)
                                        <button type="button" @click="setWrap('right', '{{ $wm['id'] }}')"
                                                :class="logoRightMeta.wrap === '{{ $wm['id'] }}' ? 'rt-pf-wrap-btn aktif' : 'rt-pf-wrap-btn'">
                                            <svg viewBox="0 0 24 24">{!! $wm['svg'] !!}</svg>
                                            <span>{{ $wm['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="rt-row rt-row-2">
                                <label class="text-xs text-ink-600 font-semibold">
                                    Lebar (cm)
                                    <input type="number" step="any" min="0.3" max="10" :value="logoRightMeta.w" @input="onSizeInput('right', 'w', $event.target.value, false)" @change="onSizeInput('right', 'w', $event.target.value, true)" class="rt-input mt-1" style="padding: 5px 7px;">
                                </label>
                                <label class="text-xs text-ink-600 font-semibold">
                                    Tinggi (cm, 0=oto)
                                    <input type="number" step="any" min="0" max="10" :value="logoRightMeta.h" @input="onSizeInput('right', 'h', $event.target.value, false)" @change="onSizeInput('right', 'h', $event.target.value, true)" class="rt-input mt-1" style="padding: 5px 7px;">
                                </label>
                            </div>
                            <label class="text-xs font-semibold text-ink-700 inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" x-model="logoRightMeta.lock"> Kunci rasio aspek (tidak gepeng)
                            </label>
                            <div class="rt-row rt-row-2">
                                <label class="text-xs text-ink-600 font-semibold">
                                    Geser X (cm)
                                    <input type="number" step="any" min="-10" max="18" x-model.number="logoRightMeta.x" @input="renderPreviews()" class="rt-input mt-1" style="padding: 5px 7px;">
                                </label>
                                <label class="text-xs text-ink-600 font-semibold">
                                    Geser Y (cm)
                                    <input type="number" step="any" min="-8" max="10" x-model.number="logoRightMeta.y" @input="renderPreviews()" class="rt-input mt-1" style="padding: 5px 7px;">
                                </label>
                            </div>
                            <div>
                                <span class="rt-pf-label">Pangkas / Crop (%)</span>
                                <div class="rt-crop-grid">
                                    <label class="text-xs text-ink-600">Atas <input type="number" min="0" max="45" step="any" x-model.number="logoRightMeta.crop.t" @input="renderPreviews()" class="rt-input mt-0.5" style="padding: 4px 6px;"></label>
                                    <label class="text-xs text-ink-600">Kanan <input type="number" min="0" max="45" step="any" x-model.number="logoRightMeta.crop.r" @input="renderPreviews()" class="rt-input mt-0.5" style="padding: 4px 6px;"></label>
                                    <label class="text-xs text-ink-600">Bawah <input type="number" min="0" max="45" step="any" x-model.number="logoRightMeta.crop.b" @input="renderPreviews()" class="rt-input mt-0.5" style="padding: 4px 6px;"></label>
                                    <label class="text-xs text-ink-600">Kiri <input type="number" min="0" max="45" step="any" x-model.number="logoRightMeta.crop.l" @input="renderPreviews()" class="rt-input mt-0.5" style="padding: 4px 6px;"></label>
                                </div>
                            </div>
                        </div>
                    </details>
                </div>
            </div>
        </fieldset>

        {{-- 4. GARIS PEMBATAS KOP --}}
        <fieldset class="rt-fieldset">
            <legend>Garis pembatas kop</legend>
            <div class="rt-row rt-row-3">
                <div class="rt-field">
                    <label for="kop-garis-gaya">Gaya garis</label>
                    <select id="kop-garis-gaya" x-model="garis.gaya" @change="renderPreviews()" class="rt-select">
                        <option value="tebal_tipis">Tebal &amp; tipis</option>
                        <option value="ganda">Garis ganda</option>
                        <option value="tunggal">Garis tunggal</option>
                        <option value="tanpa">Tanpa garis</option>
                    </select>
                </div>
                <div class="rt-field">
                    <label for="kop-garis-atas">Tebal atas (px)</label>
                    <input id="kop-garis-atas" type="number" min="1" max="8" x-model.number="garis.atas" @input="renderPreviews()" class="rt-input">
                </div>
                <div class="rt-field">
                    <label for="kop-garis-bawah">Tebal bawah (px)</label>
                    <input id="kop-garis-bawah" type="number" min="0" max="6" x-model.number="garis.bawah" @input="renderPreviews()" class="rt-input">
                </div>
            </div>
            <div class="rt-row rt-row-2 mt-2.5">
                <div class="rt-field" style="margin-bottom: 0;">
                    <label for="kop-garis-jarak">Jarak antar garis (px)</label>
                    <input id="kop-garis-jarak" type="number" min="1" max="8" x-model.number="garis.jarak" @input="renderPreviews()" class="rt-input">
                </div>
                <div class="rt-field" style="margin-bottom: 0;">
                    <label for="kop-garis-warna">Warna garis</label>
                    <div class="flex items-center gap-2">
                        <input id="kop-garis-warna" type="color" x-model="garis.warna" @input="renderPreviews()" class="shrink-0" style="width: 48px; height: 38px; border: 1px solid var(--color-line-300); border-radius: 8px; padding: 2px; cursor: pointer;">
                        <input type="text" aria-label="Kode warna garis" x-model="garis.warna" @input="renderPreviews()" maxlength="7" class="rt-input font-mono text-xs uppercase min-w-0 flex-1">
                    </div>
                </div>
            </div>
            <div class="mt-3 space-y-2.5">
                <div class="rt-field" style="margin-bottom: 0;">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="kop-garis-lebar" style="margin: 0;">Panjang garis</label>
                        <span class="text-xs font-mono font-semibold text-hmi-800" x-text="garis.lebar + '%'"></span>
                    </div>
                    <div class="flex items-center gap-3">
                        <input id="kop-garis-lebar-range" aria-label="Geser panjang garis" type="range" min="10" max="100" step="1" x-model.number="garis.lebar" @input="renderPreviews()" class="min-w-0 flex-1 accent-hmi-700 cursor-pointer">
                        <input id="kop-garis-lebar" type="number" min="10" max="100" x-model.number="garis.lebar" @input="renderPreviews()" class="rt-input shrink-0 text-center tabular-nums" style="width: 72px;">
                    </div>
                </div>
                <div class="rt-field" style="margin-bottom: 0;">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="kop-garis-kiri" style="margin: 0;">Mulai dari kiri</label>
                        <span class="text-xs font-mono font-semibold text-hmi-800" x-text="garis.kiri + ' px'"></span>
                    </div>
                    <div class="flex items-center gap-3">
                        <input id="kop-garis-kiri-range" aria-label="Geser posisi mulai garis dari kiri" type="range" min="0" max="450" step="2" x-model.number="garis.kiri" @input="renderPreviews()" class="min-w-0 flex-1 accent-hmi-700 cursor-pointer">
                        <input id="kop-garis-kiri" type="number" min="0" max="450" x-model.number="garis.kiri" @input="renderPreviews()" class="rt-input shrink-0 text-center tabular-nums" style="width: 72px;">
                    </div>
                </div>
            </div>
            <div class="mt-3 pt-2.5 border-t border-line-200 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-600">
                <span class="min-w-0 flex-1">Atau tarik langsung ujung kiri/kanan garis pada pratinjau kertas di samping.</span>
                <button type="button" @click="resetGaris()" class="rt-btn rt-btn-sm shrink-0">Reset Garis</button>
            </div>
        </fieldset>

        {{-- 5. LAFAZ BISMILLAH --}}
        <fieldset class="rt-fieldset">
            <legend>Lafaz Bismillah di bawah garis kop</legend>
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer mb-2.5">
                <input type="checkbox" x-model="bismillahShow" @change="renderPreviews()">
                <span>Tampilkan Lafaz Bismillah pada dokumen resmi</span>
            </label>
            <div x-show="bismillahShow" class="space-y-2.5">
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="kop-bism-size">Ukuran kaligrafi teks (pt)</label>
                        <input id="kop-bism-size" type="number" min="10" max="60" x-model.number="bismillahSizePt" @input="renderPreviews()" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="kop-bism-width">Lebar jika pakai gambar (cm)</label>
                        <input id="kop-bism-width" type="number" step="any" min="1.5" max="16" x-model.number="bismillahWidthCm" @input="renderPreviews()" class="rt-input">
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <template x-if="!hapusBismillah && bismillahSrc">
                        <img :src="bismillahSrc" alt="Bismillah" style="height: 36px; width: auto; background: #FFF; border: 1px solid var(--color-line-200); border-radius: 6px; padding: 3px;">
                    </template>
                    <input aria-label="Unggah gambar Bismillah" type="file" name="bismillah" accept="image/png,image/jpeg,image/webp" @change="bacaGambar($event, 'bismillah')" class="rt-input text-xs" style="max-width: 280px; padding: 5px 7px;">
                    @if(! empty($kopData['bismillah_berkas_id']))
                        <label class="text-xs text-danger-700 font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="hapus_bismillah" value="1" x-model="hapusBismillah"> Pakai teks Amiri
                        </label>
                    @endif
                </div>
                <p class="text-xs text-ink-500">Tanpa gambar unggahan, editor memakai kaligrafi Amiri asli (&#xFDFD;). Untuk hasil PDF terbaik, unggah PNG transparan.</p>
            </div>
        </fieldset>

        {{-- 6. STEMPEL INSTANSI (AUTO HAPUS LATAR PUTIH) --}}
        <fieldset class="rt-fieldset">
            <legend>Stempel instansi — {{ $labelUnit }}</legend>
            <div class="flex flex-wrap items-start gap-3">
                <template x-if="!hapusStempel && stempelSrc">
                    <img :src="stempelSrc" alt="Stempel Unit" class="rt-stamp-thumb">
                </template>
                <div class="min-w-0 flex-1 space-y-2">
                    <input aria-label="Unggah stempel unit" type="file" name="stempel_unit" accept="image/png,image/jpeg,image/webp" @change="bacaGambar($event, 'stempel')" class="rt-input text-xs" style="padding: 5px 7px;">
                    <label class="text-xs font-semibold text-ink-700 inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" x-model="autoTransparan" @change="toggleAutoTransparan()"> Otomatis transparan latar putih (PNG jernih)
                    </label>
                    @if(! empty($kopData['stempel_berkas_id']))
                        <div>
                            <label class="text-xs text-danger-700 font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="hapus_stempel_unit" value="1" x-model="hapusStempel"> Hapus stempel unit
                            </label>
                        </div>
                    @endif
                </div>
            </div>
        </fieldset>

        <div class="rt-form-footer">
            <span class="text-xs text-ink-500">Seluruh perubahan langsung tersinkron ke Editor Workspace &amp; ekspor PDF.</span>
            <button type="submit" class="rt-btn rt-btn-primary">Simpan Kop Surat</button>
        </div>
    </form>

    {{-- PRATINJAU STICKY KANAN (SKALA KERTAS AKTUAL 21,59 cm LEGAL 1:1 SEPERTI WORKSPACE — LANGSUNG SINKRON TANPA KLIK PERBESAR) --}}
    <div class="rt-card rt-sticky space-y-3">
        <div class="rt-card-head" style="margin-bottom: 0;">
            <div>
                <span class="rt-card-title">Pratinjau Aktual (Legal 21,59 cm) — {{ $labelUnit }}</span>
                <span class="rt-card-hint" x-text="'Skala ' + Math.round(previewScale * 100) + '%'"></span>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <div class="rt-ws-seg" role="group" aria-label="Mode pratinjau Kop Surat">
                    <button type="button" @click="setPreviewMode('drag')" :class="previewMode === 'drag' ? 'aktif' : ''">Geser</button>
                    <button type="button" @click="setPreviewMode('edit')" :class="previewMode === 'edit' ? 'aktif' : ''">Edit Teks</button>
                </div>
                <div class="rt-ws-seg" role="group" aria-label="Skala pratinjau">
                    <button type="button" @click="zoomMode = 'fit'" :class="zoomMode === 'fit' ? 'aktif' : ''">Pas Layar</button>
                    <button type="button" @click="zoomMode = 'actual'" :class="zoomMode === 'actual' ? 'aktif' : ''">100%</button>
                </div>
                <button type="button" @click="perbesar = true" class="rt-btn rt-btn-sm">Layar Penuh</button>
            </div>
        </div>

        <div class="rt-kop-hint-bar">
            <span x-show="previewMode === 'drag'">Geser langsung pada kertas: <strong>Logo</strong> (geser &amp; sudut), <strong>Garis kop</strong> (ujung kiri/kanan), &amp; <strong>Bismillah</strong> (tarik kiri/kanan).</span>
            <span x-show="previewMode === 'edit'" x-cloak>Klik langsung baris <strong>Nama Instansi, Alamat,</strong> atau <strong>Kontak</strong> pada kertas untuk mengedit teks.</span>
            <span class="font-mono text-hmi-800 font-semibold" x-text="'Garis: ' + garis.kiri + 'px · ' + garis.lebar + '%' + (selectedLogo ? ' · Logo: ' + metaOf(selectedLogo).w + ' cm' : '')"></span>
        </div>

        <div class="rt-kop-viewport" :class="zoomMode === 'actual' ? 'mode-actual' : ''" x-ref="kopViewport">
            <div class="rt-kop-scale-box" :style="'width:' + Math.round(paperPxW * previewScale) + 'px;height:' + Math.round(paperPxH * previewScale) + 'px;'">
                <div class="rt-kop-stage-paper" x-ref="kopSheet" :style="'transform:scale(' + previewScale + ')'">
                    <div x-ref="previewKop"></div>
                    <div style="text-align: center; font-weight: 700; text-decoration: underline; font-size: 13pt; margin: 0; line-height: 1.15;">SURAT MANDAT</div>
                    <div style="text-align: center; font-size: 11pt; margin: 4pt 0 12pt;">Nomor: 001/A/SM/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}</div>
                    <p style="text-align: justify; font-size: 11pt; color: #141A17; margin: 0;">
                        Contoh naskah resmi unit <strong>{{ $labelUnit }}</strong> pada ukuran kertas Legal asli (21,59 &times; 35,56 cm, margin 2 cm). Setiap perubahan teks, font, logo, garis kop, dan Bismillah langsung terlihat 1:1 sesuai hasil Workspace dan PDF.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Layar Penuh Pratinjau Kop --}}
    <div x-show="perbesar" x-cloak class="rt-modal-back" @click.self="perbesar = false">
        <div class="rt-modal" style="max-width: 920px;">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h3 class="font-bold text-base m-0">Pratinjau Kop Surat 100% — {{ $labelUnit }}</h3>
                <div class="flex items-center gap-2">
                    <div class="rt-ws-seg" role="group" aria-label="Mode layar penuh Kop Surat">
                        <button type="button" @click="setPreviewMode('drag')" :class="previewMode === 'drag' ? 'aktif' : ''">Geser</button>
                        <button type="button" @click="setPreviewMode('edit')" :class="previewMode === 'edit' ? 'aktif' : ''">Edit Teks</button>
                    </div>
                    <button type="button" @click="perbesar = false" class="rt-btn rt-btn-sm">&times; Tutup</button>
                </div>
            </div>
            <div class="rt-kop-viewport mode-actual" style="max-height: 78vh; justify-content: center;">
                <div class="rt-kop-stage-paper modal-paper">
                    <div x-ref="previewKopModal"></div>
                    <div style="text-align: center; font-weight: 700; text-decoration: underline; font-size: 13pt; margin: 0; line-height: 1.15;">SURAT MANDAT</div>
                    <div style="text-align: center; font-size: 11pt; margin: 4pt 0 12pt;">Nomor: 001/A/SM/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}</div>
                    <p style="text-align: justify; font-size: 11pt; color: #141A17; margin: 0;">
                        Contoh naskah resmi unit <strong>{{ $labelUnit }}</strong> pada skala 100% (21,59 cm).
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
