{{-- TAB 3: JENIS SURAT ALA RUANG TULIS (10 STANDAR + SK MoT & SK SCREENER + 5 SUB-TAB + PIHAK BERWENANG PER BARIS + PRATINJAU DRAG 1:1) --}}
@php
    $reqJenisId = (string) request()->query('pilih', $daftarJenis[0]['id'] ?? 'surat_keputusan');
    $jenisAwal = collect($daftarJenis)->firstWhere('id', $reqJenisId) ?? $daftarJenis[0];
    $judulTeksAwal = implode("\n", array_column($jenisAwal['judul_baris'] ?? [], 'teks'));
    $tentangTeksAwal = implode("\n", array_column($jenisAwal['tentang_baris'] ?? [], 'teks'));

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
    $stempelSrcPrv = ! empty($hf['stempel_berkas_id'])
        ? '/workspace/aset/'.((int) $hf['stempel_berkas_id'])
        : ($hf['stempel_base64'] ?? null);

    $kopPrvPayload = [
        'rows' => $kopRowsPrv,
        'barisTerpadu' => ! empty($hf['baris_terpadu']),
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

    $pejabatPrv = array_map(static function (array $p): array {
        $img = ! empty($p['ttd_berkas_id']) ? '/workspace/aset/'.((int) $p['ttd_berkas_id']) : ($p['ttd_base64'] ?? null);

        return [
            'id' => (string) ($p['id'] ?? ''),
            'nama' => (string) ($p['nama'] ?? ''),
            'jabatan' => (string) ($p['jabatan'] ?? ''),
            'img' => $img,
        ];
    }, $penandaTangan);

    $kotaPrv = (string) ($hf['kota'] ?? $hf['tempat_default'] ?? 'Kabupaten Bekasi');
    $masehiIsoPrv = now()->format('Y-m-d');
    $masehiLabelPrv = now()->translatedFormat('j F Y').' M';
    $hijriOffsetPrv = (int) ($penomoran['koreksi_hijriah'] ?? 0);
@endphp

<div x-data="{
        daftar: @js($daftarJenis),
        pejabat: @js($pejabatPrv),
        pedomanList: @js($pedoman['daftar']),
        pedomanStandarId: @js($pedoman['standar_id']),
        kopPrv: @js($kopPrvPayload),
        stempelSrc: @js($stempelSrcPrv),
        kotaPrv: @js($kotaPrv),
        tanggalIsoPrv: @js($masehiIsoPrv),
        hijriOffset: @js($hijriOffsetPrv),
        penomoranPola: @js((string) ($penomoran['pola'] ?? '{urut}/{kode}/{instansi}/{bulan}/{tahun}')),
        kodeInternal: @js((string) ($penomoran['kode_internal'] ?? 'A')),
        kodeEksternal: @js((string) ($penomoran['kode_eksternal'] ?? 'B')),
        kodeUnitPrv: @js((string) ($hf['kode_unit'] ?? '')),
        subtab: 'umum',
        perbesar: false,
        zoomActual: false,
        previewMode: 'drag',
        isEditingInline: false,
        previewScale: 0.45,
        dragState: null,
        dragInfo: '',
        form: Object.assign(@js($jenisAwal), {
            judul_teks: @js($judulTeksAwal),
            tentang_teks: @js($tentangTeksAwal)
        }),
        init() {
            this.ensurePihakBaris(this.form);
            this.$nextTick(() => {
                this.renderPreviews();
                this.updateScale();
                if (window.ResizeObserver && this.$refs.jenisViewport) {
                    new ResizeObserver(() => this.updateScale()).observe(this.$refs.jenisViewport);
                }
            });
            window.addEventListener('pointermove', (e) => this.onPointerMove(e));
            window.addEventListener('pointerup', () => this.onPointerUp());
            window.addEventListener('pointercancel', () => this.onPointerUp());
        },
        ensurePihakBaris(obj) {
            if (!Array.isArray(obj.pihak_berwenang_baris) || !obj.pihak_berwenang_baris.length) {
                const lines = String(obj.pihak_berwenang || 'PENGURUS').split(/\r?\n/).map(s => s.trim()).filter(Boolean);
                obj.pihak_berwenang_baris = (lines.length ? lines : ['PENGURUS']).map(t => ({
                    teks: t,
                    ukuran: 11,
                    warna: '#000000',
                    bold: true,
                    italic: false,
                    underline: false
                }));
            } else {
                obj.pihak_berwenang_baris = obj.pihak_berwenang_baris.map(r => ({
                    teks: String(r.teks || ''),
                    ukuran: Number(r.ukuran) > 0 ? Number(r.ukuran) : 11,
                    warna: /^#[0-9a-fA-F]{6}$/.test(String(r.warna || '')) ? String(r.warna) : '#000000',
                    bold: r.bold !== false,
                    italic: Boolean(r.italic),
                    underline: Boolean(r.underline)
                }));
            }
            if (!obj.jarak_naskah) obj.jarak_naskah = { bismillah: 6, judul: 6, nomor: 6, tentang: 8, garis: 6, isi: 6 };
        },
        syncPihakPlain() {
            const rows = this.form.pihak_berwenang_baris || [];
            this.form.pihak_berwenang = rows.map(r => String(r.teks || '').trim()).filter(Boolean).join('\n') || 'PENGURUS';
        },
        tambahBarisPihak() {
            this.ensurePihakBaris(this.form);
            this.form.pihak_berwenang_baris.push({
                teks: '',
                ukuran: 11,
                warna: '#000000',
                bold: true,
                italic: false,
                underline: false
            });
            this.syncPihakPlain();
        },
        hapusBarisPihak(idx) {
            if (!Array.isArray(this.form.pihak_berwenang_baris)) return;
            if (this.form.pihak_berwenang_baris.length <= 1) {
                this.form.pihak_berwenang_baris[0].teks = '';
            } else {
                this.form.pihak_berwenang_baris.splice(idx, 1);
            }
            this.syncPihakPlain();
        },
        naikBarisPihak(idx) {
            if (idx <= 0 || !Array.isArray(this.form.pihak_berwenang_baris)) return;
            const tmp = this.form.pihak_berwenang_baris[idx - 1];
            this.form.pihak_berwenang_baris[idx - 1] = this.form.pihak_berwenang_baris[idx];
            this.form.pihak_berwenang_baris[idx] = tmp;
            this.syncPihakPlain();
        },
        pejabatById(id, idxFallback) {
            return (this.pejabat || []).find(p => String(p.id) === String(id)) || (this.pejabat || [])[idxFallback] || (this.pejabat || [])[0] || { nama: idxFallback === 0 ? 'KETUA UMUM' : 'SEKRETARIS UMUM', jabatan: idxFallback === 0 ? 'KETUA UMUM' : 'SEKRETARIS UMUM', img: null };
        },
        get p1() { return this.pejabatById(this.form.penanda_tangan_1_id, 0); },
        get p2() { return this.pejabatById(this.form.penanda_tangan_2_id, 1); },
        pilih(item) {
            const jalankan = () => {
                const c = JSON.parse(JSON.stringify(item));
                c.judul_teks = (c.judul_baris || []).map(b => b.teks).join('\n');
                c.tentang_teks = (c.tentang_baris || []).map(b => b.teks).join('\n');
                this.ensurePihakBaris(c);
                this.form = c;
                this.subtab = 'umum';
                window.adminSuratResetDiubah?.();
                this.$nextTick(() => this.renderPreviews());
            };
            if (window.adminSuratCekPindah) { window.adminSuratCekPindah(jalankan); } else { jalankan(); }
        },
        buatBaru() {
            const jalankan = () => {
                const c = {
                    id: '',
                    nama: 'Jenis Surat Baru',
                    kode: 'SRT',
                    keterangan: 'Keterangan singkat jenis surat',
                    bentuk: 'surat_bersalam',
                    pakai_kop: true,
                    sifat: 'Biasa',
                    instansi_bawaan: 'internal',
                    pedoman_id: this.pedomanStandarId,
                    pakai_tentang: false,
                    sistem_inti: false,
                    judul_teks: 'JUDUL SURAT',
                    tentang_teks: '',
                    perihal_bawaan: '',
                    kepada_bawaan: 'Yth. ...\ndi\nTempat',
                    salam_pembuka: 'Assalamu\'alaikum Wr. Wb.',
                    salam_penutup: 'Billahittaufiq Wal Hidayah',
                    salam_akhir: 'Wassalamu\'alaikum Wr. Wb.',
                    baris_kosong_kepada: 2,
                    rincian_sejajar: true,
                    isi_baku: 'Tulis isi baku surat di sini...',
                    tembusan_bawaan: '',
                    jumlah_ttd: 2,
                    letak_jabatan: 'bawah',
                    penanda_tangan_1_id: 'ketua',
                    penanda_tangan_2_id: 'sekretaris',
                    bubuhkan_ttd_1: true,
                    bubuhkan_ttd_2: true,
                    bubuhkan_stempel: true,
                    pihak_berwenang: 'PENGURUS',
                    pihak_berwenang_baris: [{ teks: 'PENGURUS', ukuran: 11, warna: '#000000', bold: true, italic: false, underline: false }],
                    blok_kanan_cm: 9.8,
                    jorok_kiri_cm: 0,
                    tinggi_ttd_cm: 2.2,
                    spasi_sebelum_pt: 0,
                    spasi_sesudah_pt: 6,
                    gaya_tanggal: 'kota',
                    jarak_naskah: { bismillah: 6, judul: 6, nomor: 6, tentang: 8, garis: 6, isi: 6 },
                    pakai_lampiran: false,
                    kepala_lampiran: '{judul} Nomor: {nomor} Tentang {tentang}',
                    tebal_kepala: true,
                    baris_lampiran: '-',
                    isi_lampiran: ''
                };
                this.form = c;
                this.subtab = 'umum';
                window.adminSuratResetDiubah?.();
                this.$nextTick(() => this.renderPreviews());
            };
            if (window.adminSuratCekPindah) { window.adminSuratCekPindah(jalankan); } else { jalankan(); }
        },
        geserBlok(delta) {
            this.form.blok_kanan_cm = Math.max(4, Math.min(16, Math.round((Number(this.form.blok_kanan_cm || 9.8) + delta) * 10) / 10));
            window.adminSuratTandaiDiubah?.();
        },
        ubahSpasi(key, delta) {
            this.form[key] = Math.max(0, Math.min(24, Math.round((Number(this.form[key] || 0) + delta) * 2) / 2));
            window.adminSuratTandaiDiubah?.();
        },
        activePedoman() {
            return (this.pedomanList || []).find(p => p.id === this.form.pedoman_id)
                || (this.pedomanList || []).find(p => p.id === this.pedomanStandarId)
                || (this.pedomanList || [])[0]
                || { font_family: 'tahoma', font_size: 11, judul_size: 13, line_height: 1.15, align: 'justify', indent_cm: 0, gap_pt: 6, paper_size: 'legal', margin_top_cm: 1.8, margin_right_cm: 2, margin_bottom_cm: 1.8, margin_left_cm: 2 };
        },
        currentFormatObj() {
            const ped = this.activePedoman();
            const fontMap = { tahoma: 'Tahoma', bookman: 'Bookman Old Style', serif: 'Georgia', times: 'Times New Roman', arial: 'Arial', calibri: 'Calibri', sans: 'Tahoma' };
            const paperMap = { legal: 'Legal', a4: 'A4', f4: 'F4', folio: 'F4' };
            return {
                font: fontMap[ped.font_family] || 'Tahoma',
                size: Number(ped.font_size || 11),
                chapterSize: Number(ped.judul_size || 13),
                line: Number(ped.line_height || 1.15),
                align: ped.align || 'justify',
                indent: Number(ped.indent_cm || 0),
                gap: Number(ped.gap_pt ?? 6),
                paper: paperMap[String(ped.paper_size || 'legal').toLowerCase()] || 'Legal',
                top: Number(ped.margin_top_cm || 1.8),
                right: Number(ped.margin_right_cm || 2.0),
                bottom: Number(ped.margin_bottom_cm || 1.8),
                left: Number(ped.margin_left_cm || 2.0)
            };
        },
        buildPreviewHtml() {
            const F = window.RTFormatter;
            if (!F) return '';
            const fmt = this.currentFormatObj();
            const inst = this.form.instansi_bawaan === 'eksternal' ? this.kodeEksternal : this.kodeInternal;
            const nomorContoh = F.nomor(this.penomoranPola, {
                urut: 1,
                kode: this.form.kode || 'SRT',
                instansi: inst,
                unit: this.kodeUnitPrv,
                iso: this.tanggalIsoPrv,
                hijriOffset: this.hijriOffset
            });
            const authority = (this.form.pihak_berwenang_baris || [])
                .filter(r => String(r.teks || '').trim() !== '')
                .map(r => ({
                    text: String(r.teks || '').trim(),
                    size: Number(r.ukuran) > 0 ? Number(r.ukuran) : 0,
                    color: r.warna || '#000000',
                    bold: r.bold !== false,
                    italic: Boolean(r.italic),
                    underline: Boolean(r.underline)
                }));
            const jn = this.form.jarak_naskah || {};
            const naskah = this.form.bentuk === 'naskah';
            const salam = this.form.bentuk === 'surat_bersalam';
            const salamTutup = [this.form.salam_penutup, this.form.salam_akhir].map(s => String(s || '').trim()).filter(Boolean).join('\n');

            const docObj = {
                layout: naskah ? 'naskah' : 'surat',
                salam: salam,
                showKop: Boolean(this.form.pakai_kop),
                useTentang: Boolean(this.form.pakai_tentang),
                typeLabel: String(this.form.nama || 'SURAT').toUpperCase(),
                judul: this.form.judul_teks || String(this.form.nama || 'SURAT').toUpperCase(),
                nomor: nomorContoh,
                sifat: this.form.sifat || 'Biasa',
                lampiran: this.form.baris_lampiran || '-',
                perihal: this.form.pakai_tentang ? (this.form.tentang_teks || 'PENETAPAN ...') : (this.form.perihal_bawaan || this.form.nama || ''),
                kepada: this.form.kepada_bawaan || 'Yth. ...\ndi\nTempat',
                salamBuka: this.form.salam_pembuka || '',
                salamTutup: salamTutup,
                salamGap: Number(this.form.baris_kosong_kepada ?? 2),
                rincianRata: Boolean(this.form.rincian_sejajar),
                tempat: this.kotaPrv,
                tanggal: this.tanggalIsoPrv,
                tanggalGaya: this.form.gaya_tanggal === 'ditetapkan' ? 'ditetapkan' : 'kota',
                body: this.form.isi_baku || 'Tulis isi surat di sini...',
                tembusan: this.form.tembusan_bawaan || '',
                signCount: Number(this.form.jumlah_ttd) === 1 ? 1 : 2,
                jabatanPos: this.form.letak_jabatan === 'atas' ? 'atas' : 'bawah',
                ttd: this.p1,
                ttd2: this.p2,
                stampImg: this.stempelSrc,
                marks: {
                    sig1: { on: Boolean(this.form.bubuhkan_ttd_1), x: 0.3, y: 0, w: 3.4 },
                    sig2: { on: Boolean(this.form.bubuhkan_ttd_2), x: 0.3, y: 0, w: 3.4 },
                    stamp: { on: Boolean(this.form.bubuhkan_stempel), x: -1.4, y: -0.1, w: 3.0 }
                },
                authority: authority,
                jenis: this.form.id || '',
                lampiranBebas: ['berita_acara', 'permohonan_sk_sc_oc'].includes(this.form.id || ''),
                lampiranOn: Boolean(this.form.pakai_lampiran),
                lampiranJudul: this.form.kepala_lampiran || '{judul} Nomor: {nomor} Tentang {tentang}',
                lampiranHead: this.form.kepala_lampiran || '{judul} Nomor: {nomor} Tentang {tentang}',
                lampiranTebal: this.form.tebal_kepala !== false,
                lampiranIsi: this.form.isi_lampiran || '',
                style: {
                    isi: {
                        before: Number(this.form.spasi_sebelum_pt || 0),
                        after: Number(this.form.spasi_sesudah_pt ?? 6)
                    }
                },
                format: fmt
            };
            const settingsObj = {
                kop: this.kopPrv,
                numbering: { showHijri: true, hijriOffset: this.hijriOffset },
                template: {
                    signLayout: {
                        rightStart: Number(this.form.blok_kanan_cm || 9.8),
                        leftIndent: Number(this.form.jorok_kiri_cm || 0),
                        gap: Number(this.form.tinggi_ttd_cm || 2.2)
                    },
                    spacing: {
                        bismKop: Number(jn.bismillah ?? 6),
                        judulBism: Number(jn.judul ?? 6),
                        nomorJudul: Number(jn.nomor ?? 6),
                        tentangNomor: Number(jn.tentang ?? 8),
                        garisTentang: Number(jn.garis ?? 6),
                        isiGaris: Number(jn.isi ?? 6),
                        isiNomor: 14
                    }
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
        setPreviewMode(mode) {
            this.previewMode = mode;
            this.isEditingInline = false;
            this.dragState = null;
            this.dragInfo = '';
            this.$nextTick(() => this.renderPreviews());
        },
        renderPreviews() {
            if (this.dragState || this.isEditingInline) return;
            const html = this.buildPreviewHtml();
            [this.$refs.jenisPaper, this.$refs.jenisModalPaper].forEach(el => {
                if (!el) return;
                el.classList.toggle('mode-edit', this.previewMode === 'edit');
                this.applyCssVars(el);
                el.innerHTML = html;
                if (this.previewMode === 'edit') {
                    this.bindInlineEdit(el);
                } else {
                    this.bindInteractive(el);
                }
            });
            this.$nextTick(() => this.updateScale());
        },
        bindInlineEdit(host) {
            host.onpointerdown = null;
            const attach = (sel, key, handler) => {
                const el = host.querySelector(sel);
                if (!el) return;
                el.setAttribute('contenteditable', 'true');
                el.setAttribute('data-rt-edit', key);
                el.title = 'Klik untuk mengedit teks langsung pada pratinjau';
                el.addEventListener('focus', () => { this.isEditingInline = true; });
                el.addEventListener('blur', () => {
                    const txt = (el.innerText || '').replace(/\r/g, '').trim();
                    handler(txt);
                    this.isEditingInline = false;
                    this.$nextTick(() => this.renderPreviews());
                });
            };
            attach('.l-title', 'judul', (t) => { if (t) this.form.judul_teks = t; });
            attach('.l-tentang', 'tentang', (t) => { this.form.tentang_teks = t; });
            attach('.l-meta-salam td.l-mv b, .l-meta td.l-mv b', 'perihal', (t) => { this.form.perihal_bawaan = t; });
            attach('.l-mto p, .l-to p', 'kepada', (t) => {
                const cleaned = t.replace(/^kepada\s*yth\.?\s*/i, '').trim();
                this.form.kepada_bawaan = cleaned;
            });
            attach('.l-salam-buka', 'salam_buka', (t) => { this.form.salam_pembuka = t; });
            attach('.l-body', 'isi_baku', (t) => { this.form.isi_baku = t; });
            attach('.l-salam-tutup', 'salam_tutup', (t) => {
                const ls = t.split('\n').map(s => s.trim()).filter(Boolean);
                this.form.salam_penutup = ls[0] || '';
                this.form.salam_akhir = ls.slice(1).join(' ') || '';
            });
            attach('.l-auth-wrap', 'pihak_berwenang', (t) => {
                const ls = t.split('\n').map(s => s.trim()).filter(Boolean);
                if (!ls.length) return;
                const prev = this.form.pihak_berwenang_baris || [];
                this.form.pihak_berwenang_baris = ls.map((teks, i) => ({
                    teks,
                    ukuran: prev[i]?.ukuran || 11,
                    warna: prev[i]?.warna || '#000000',
                    bold: prev[i] ? prev[i].bold !== false : true,
                    italic: Boolean(prev[i]?.italic),
                    underline: Boolean(prev[i]?.underline)
                }));
                this.syncPihakPlain();
            });
        },
        bindInteractive(host) {
            const isModal = host === this.$refs.jenisModalPaper;
            const page = host.querySelector('.f-page');
            const fmt = this.currentFormatObj();
            const rs = Number(this.form.blok_kanan_cm || 9.8);
            const li = Number(this.form.jorok_kiri_cm || 0);
            const gap = Number(this.form.tinggi_ttd_cm || 2.2);

            if (page) {
                // 1. Garis vertikal penuh Blok Kanan (terlihat jelas & sangat mudah digeser!)
                const rail = document.createElement('div');
                rail.className = 'rt-col-rail';
                rail.setAttribute('data-rt-drag', 'right');
                rail.style.left = (fmt.left + rs) + 'cm';
                rail.title = 'Seret kiri/kanan untuk menggeser Blok Kanan (Kepada Yth., Tanggal, Pihak Berwenang, TTD Kanan)';
                const pill = document.createElement('span');
                pill.className = 'rt-drag-pill';
                pill.style.top = '58%';
                pill.textContent = '↔ Blok kanan ' + rs + ' cm';
                rail.appendChild(pill);
                page.appendChild(rail);
            }

            // 2. Blok kanan juga bisa langsung diseret tanpa harus membidik garis
            host.querySelectorAll('.l-mto, .l-close td.l-cr').forEach(el => {
                el.setAttribute('data-rt-drag', 'right');
                el.title = 'Seret kiri/kanan untuk menggeser Blok Kanan (' + rs + ' cm)';
            });

            // 3. Penanda tangan kiri (jika 2 penanda tangan)
            if (Number(this.form.jumlah_ttd) === 2) {
                const clCells = host.querySelectorAll('.l-close td.l-cl');
                clCells.forEach((el, idx) => {
                    el.setAttribute('data-rt-drag', 'left');
                    el.title = 'Seret kiri/kanan untuk menggeser Penanda Tangan Kiri (' + li + ' cm)';
                    if (idx === clCells.length - 1) {
                        const badge = document.createElement('span');
                        badge.className = 'rt-drag-pill';
                        badge.setAttribute('data-left-pill', '1');
                        badge.style.position = 'static';
                        badge.style.display = 'inline-block';
                        badge.style.transform = 'none';
                        badge.style.marginTop = '4px';
                        badge.style.fontSize = '12px';
                        badge.textContent = '↔ TTD kiri ' + li + ' cm';
                        el.appendChild(badge);
                    }
                });
            }

            // 4. Handle tinggi ruang TTD (↕)
            const signGaps = host.querySelectorAll('.l-sign-gap');
            signGaps.forEach((el, idx) => {
                el.setAttribute('data-rt-drag', 'gap');
                el.title = 'Seret atas/bawah untuk mengubah Tinggi Ruang TTD (' + gap + ' cm)';
                if (idx === signGaps.length - 1) {
                    const gBar = document.createElement('div');
                    gBar.className = 'rt-v-handle';
                    gBar.setAttribute('data-rt-drag', 'gap');
                    gBar.style.position = 'absolute';
                    gBar.style.left = '0';
                    gBar.style.right = '0';
                    gBar.style.bottom = '-8px';
                    const gp = document.createElement('span');
                    gp.className = 'rt-drag-pill';
                    gp.setAttribute('data-gap-pill', '1');
                    gp.textContent = '↕ Ruang TTD ' + gap + ' cm';
                    gBar.appendChild(gp);
                    el.appendChild(gBar);
                }
            });

            // 5. Handle jarak Kepada Yth -> Salam (untuk surat bersalam)
            const fmtKoma = v => String(v).replace('.', ',');
            const metaSalam = host.querySelector('.l-meta-salam');
            if (metaSalam) {
                const sg = document.createElement('div');
                sg.className = 'rt-v-handle';
                sg.setAttribute('data-rt-drag', 'salamGap');
                sg.title = 'Seret atas/bawah untuk mengubah baris kosong antara Kepada Yth. & salam (kelipatan 0,5)';
                const sp = document.createElement('span');
                sp.className = 'rt-drag-pill';
                sp.setAttribute('data-salamgap-pill', '1');
                sp.textContent = '↕ Jarak salam ' + fmtKoma(Number(this.form.baris_kosong_kepada ?? 2)) + ' baris';
                sg.appendChild(sp);
                metaSalam.insertAdjacentElement('afterend', sg);
            }

            // 6. Handle jarak judul (untuk naskah)
            const titleEl = host.querySelector('.l-title');
            if (titleEl && this.form.bentuk === 'naskah') {
                const jh = document.createElement('div');
                jh.className = 'rt-v-handle';
                jh.setAttribute('data-rt-drag', 'jarak_judul');
                jh.title = 'Seret atas/bawah untuk mengubah jarak Judul dari Bismillah (kelipatan 0,5 pt)';
                const jp = document.createElement('span');
                jp.className = 'rt-drag-pill';
                jp.setAttribute('data-judulgap-pill', '1');
                jp.textContent = '↕ Jarak judul ' + fmtKoma(Number((this.form.jarak_naskah || {}).judul ?? 6)) + ' pt';
                jh.appendChild(jp);
                titleEl.insertAdjacentElement('beforebegin', jh);
            }

            // 7. Handle spasi sebelum & sesudah paragraf pada isi surat
            const bodyEl = host.querySelector('.l-body');
            if (bodyEl) {
                const sb = document.createElement('div');
                sb.className = 'rt-v-handle';
                sb.setAttribute('data-rt-drag', 'spasiBefore');
                sb.title = 'Seret atas/bawah untuk mengubah spasi sebelum paragraf (kelipatan 0,5 pt)';
                const sbp = document.createElement('span');
                sbp.className = 'rt-drag-pill';
                sbp.setAttribute('data-before-pill', '1');
                sbp.textContent = '↕ Sebelum ' + fmtKoma(Number(this.form.spasi_sebelum_pt || 0)) + ' pt';
                sb.appendChild(sbp);
                bodyEl.insertAdjacentElement('beforebegin', sb);

                const sa = document.createElement('div');
                sa.className = 'rt-v-handle';
                sa.setAttribute('data-rt-drag', 'spasiAfter');
                sa.title = 'Seret atas/bawah untuk mengubah spasi sesudah paragraf (kelipatan 0,5 pt)';
                const sap = document.createElement('span');
                sap.className = 'rt-drag-pill';
                sap.setAttribute('data-after-pill', '1');
                sap.textContent = '↕ Sesudah ' + fmtKoma(Number(this.form.spasi_sesudah_pt ?? 6)) + ' pt';
                sa.appendChild(sap);
                bodyEl.insertAdjacentElement('afterend', sa);
            }

            host.onpointerdown = (ev) => {
                const target = ev.target.closest('[data-rt-drag]');
                if (!target) return;
                ev.preventDefault();
                ev.stopPropagation();
                const kind = target.getAttribute('data-rt-drag');
                const scale = isModal ? 1 : Math.max(0.2, this.previewScale || 0.45);
                target.classList.add('rt-dragging', 'aktif');
                this.dragState = {
                    kind,
                    target,
                    scale,
                    marginLeft: fmt.left,
                    contentW: Math.max(8, (window.RTFormatter.paperOf(fmt).w || 21.59) - fmt.left - fmt.right),
                    startX: ev.clientX,
                    startY: ev.clientY,
                    origRight: Number(this.form.blok_kanan_cm || 9.8),
                    origLeft: Number(this.form.jorok_kiri_cm || 0),
                    origGap: Number(this.form.tinggi_ttd_cm || 2.2),
                    origSalamGap: Number(this.form.baris_kosong_kepada ?? 2),
                    origBefore: Number(this.form.spasi_sebelum_pt || 0),
                    origAfter: Number(this.form.spasi_sesudah_pt ?? 6),
                    origJarakJudul: Number((this.form.jarak_naskah || {}).judul ?? 6)
                };
            };
        },
        onPointerMove(ev) {
            if (!this.dragState) return;
            const st = this.dragState;
            const pxPerCm = 37.795 * st.scale;
            const dxCm = (ev.clientX - st.startX) / pxPerCm;
            const dyCm = (ev.clientY - st.startY) / pxPerCm;
            const dyPt = (ev.clientY - st.startY) / (1.333 * st.scale);
            const hosts = [this.$refs.jenisPaper, this.$refs.jenisModalPaper].filter(Boolean);

            if (st.kind === 'right') {
                const val = Math.max(4, Math.min(16, Math.round((st.origRight + dxCm) * 10) / 10));
                const rightW = Math.max(3.5, Math.round((st.contentW - val) * 100) / 100);
                this.form.blok_kanan_cm = val;
                this.dragInfo = 'Blok kanan: ' + val + ' cm';
                hosts.forEach(h => {
                    const rail = h.querySelector('.rt-col-rail');
                    if (rail) {
                        rail.style.left = (st.marginLeft + val) + 'cm';
                        const p = rail.querySelector('.rt-drag-pill');
                        if (p) p.textContent = '↔ Blok kanan ' + val + ' cm';
                    }
                    const cols = h.querySelectorAll('.l-close colgroup col');
                    if (cols[0]) cols[0].style.width = val + 'cm';
                    if (cols[1]) cols[1].style.width = rightW + 'cm';
                    h.querySelectorAll('.l-close td.l-cl').forEach(td => td.style.width = val + 'cm');
                    h.querySelectorAll('.l-close td.l-cr').forEach(td => td.style.width = rightW + 'cm');
                    const mCols = h.querySelectorAll('.l-meta-salam colgroup col');
                    const vw = Math.max(2, Math.round((val - 2.2) * 100) / 100);
                    if (mCols[2]) mCols[2].style.width = vw + 'cm';
                    h.querySelectorAll('.l-meta-salam td.l-mv').forEach(td => td.style.width = vw + 'cm');
                });
            } else if (st.kind === 'left') {
                const val = Math.max(0, Math.min(8, Math.round((st.origLeft + dxCm) * 10) / 10));
                this.form.jorok_kiri_cm = val;
                this.dragInfo = 'TTD kiri: ' + val + ' cm';
                const baseOff = this.form.bentuk === 'surat_bersalam' ? 1.8 : 0;
                hosts.forEach(h => {
                    h.querySelectorAll('.l-close td.l-cl > div').forEach(div => div.style.paddingLeft = (val + baseOff) + 'cm');
                    const p = h.querySelector('[data-left-pill]');
                    if (p) p.textContent = '↔ TTD kiri ' + val + ' cm';
                });
            } else if (st.kind === 'gap') {
                const val = Math.max(1, Math.min(5, Math.round((st.origGap + dyCm) * 10) / 10));
                this.form.tinggi_ttd_cm = val;
                this.dragInfo = 'Ruang TTD: ' + val + ' cm';
                hosts.forEach(h => {
                    h.querySelectorAll('.l-sign-gap').forEach(g => g.style.height = val + 'cm');
                    const p = h.querySelector('[data-gap-pill]');
                    if (p) p.textContent = '↕ Ruang TTD ' + val + ' cm';
                });
            } else if (st.kind === 'salamGap') {
                const val = Math.max(0, Math.min(8, Math.round((st.origSalamGap + dyCm * 2) * 2) / 2));
                this.form.baris_kosong_kepada = val;
                const valLabel = String(val).replace('.', ',');
                this.dragInfo = 'Jarak salam: ' + valLabel + ' baris';
                hosts.forEach(h => {
                    const ms = h.querySelector('.l-meta-salam');
                    if (ms) ms.style.marginBottom = (Math.round(val * 1.15 * 1000) / 1000) + 'em';
                    const p = h.querySelector('[data-salamgap-pill]');
                    if (p) p.textContent = '↕ Jarak salam ' + valLabel + ' baris';
                });
            } else if (st.kind === 'spasiBefore') {
                const val = Math.max(0, Math.min(24, Math.round((st.origBefore + dyPt) * 2) / 2));
                this.form.spasi_sebelum_pt = val;
                const valLabel = String(val).replace('.', ',');
                this.dragInfo = 'Spasi sebelum: ' + valLabel + ' pt';
                hosts.forEach(h => {
                    const b = h.querySelector('.l-body');
                    if (b) b.style.setProperty('--f-before', val + 'pt');
                    const p = h.querySelector('[data-before-pill]');
                    if (p) p.textContent = '↕ Sebelum ' + valLabel + ' pt';
                });
            } else if (st.kind === 'spasiAfter') {
                const val = Math.max(0, Math.min(24, Math.round((st.origAfter + dyPt) * 2) / 2));
                this.form.spasi_sesudah_pt = val;
                const valLabel = String(val).replace('.', ',');
                this.dragInfo = 'Spasi sesudah: ' + valLabel + ' pt';
                hosts.forEach(h => {
                    const b = h.querySelector('.l-body');
                    if (b) b.style.setProperty('--f-gap', val + 'pt');
                    const p = h.querySelector('[data-after-pill]');
                    if (p) p.textContent = '↕ Sesudah ' + valLabel + ' pt';
                });
            } else if (st.kind === 'jarak_judul') {
                const val = Math.max(0, Math.min(36, Math.round((st.origJarakJudul + dyPt) * 2) / 2));
                if (!this.form.jarak_naskah) this.form.jarak_naskah = { bismillah: 6, judul: 6, nomor: 6, tentang: 8, garis: 6, isi: 6 };
                this.form.jarak_naskah.judul = val;
                this.dragInfo = 'Jarak judul: ' + String(val).replace('.', ',') + ' pt';
                hosts.forEach(h => {
                    const t = h.querySelector('.l-title');
                    if (t) t.style.marginTop = val + 'pt';
                    const p = h.querySelector('[data-judulgap-pill]');
                    if (p) p.textContent = '↕ Jarak judul ' + val + ' pt';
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
            const vp = this.$refs.jenisViewport;
            const host = this.$refs.jenisPaper;
            const box = this.$refs.jenisScaleBox;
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

    {{-- Daftar 10+2 Jenis Surat (Grid 4 Kolom) --}}
    <div class="rt-card">
        <div class="rt-card-head">
            <div>
                <span class="rt-card-title">Daftar jenis surat</span>
                <span class="rt-card-hint">klik untuk mengubah ({{ count($daftarJenis) }} jenis)</span>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('workspace.jenis.reset') }}"
                      data-konfirmasi="Kembalikan daftar jenis surat ke bawaan sistem? Perubahan kustom pada jenis bawaan akan diatur ulang."
                      data-konfirmasi-judul="Kembalikan Jenis Surat Bawaan"
                      data-konfirmasi-tombol="Ya, Kembalikan"
                      data-konfirmasi-jenis="bahaya">
                    @csrf
                    <button type="submit" class="rt-btn rt-btn-sm">Kembalikan jenis bawaan</button>
                </form>
                <button type="button" @click="buatBaru()" class="rt-btn rt-btn-sm rt-btn-primary">+ Jenis baru</button>
            </div>
        </div>

        <div class="rt-item-grid">
            @foreach($daftarJenis as $dj)
                <div @click="pilih(daftar[{{ $loop->index }}])"
                     :class="form.id === '{{ $dj['id'] }}' ? 'rt-item-card aktif' : 'rt-item-card'">
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-bold text-xs text-ink-950">{{ $dj['nama'] }}</span>
                        <span class="rt-code-chip">{{ $dj['kode'] }}</span>
                    </div>
                    <div class="text-xs text-ink-500 leading-snug">
                        {{ $dj['bentuk'] === 'surat_bersalam' ? 'Surat dinas bersalam' : ($dj['bentuk'] === 'surat_dinas' ? 'Surat dinas' : 'Naskah berjudul') }}
                        &middot; {{ \Illuminate\Support\Str::limit($dj['keterangan'] ?: '-', 38) }}
                    </div>
                    <div class="mt-auto pt-1 flex items-center justify-between text-xs">
                        @if(! empty($dj['sistem_inti']))
                            <span class="text-hmi-700 font-semibold">Terhubung Sistem</span>
                        @else
                            <span class="text-ink-500">Ruang Tulis</span>
                            <form method="POST" action="{{ route('workspace.jenis.hapus', $dj['id']) }}" @click.stop
                                  data-konfirmasi="Hapus jenis surat '{{ $dj['nama'] }}'?"
                                  data-konfirmasi-judul="Hapus Jenis Surat"
                                  data-konfirmasi-tombol="Ya, Hapus"
                                  data-konfirmasi-jenis="bahaya">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rt-icon-x" title="Hapus jenis surat" aria-label="Hapus jenis surat">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Form Ubah Jenis Surat (5 Sub-Tab) + Pratinjau Sticky 1:1 dengan Drag Langsung --}}
    <div class="rt-admin-split">
        <form method="POST" action="{{ route('workspace.jenis.simpan') }}" data-admin-simpan="Jenis Surat" class="rt-card" novalidate
              @submit="syncPihakPlain(); if (!String(form.nama || '').trim() || !String(form.kode || '').trim()) { $event.preventDefault(); subtab = 'umum'; window.tampilPesan?.({ judul: 'Lengkapi Identitas Jenis Surat', pesan: 'Nama jenis surat dan kode nomor pada sub-tab Umum wajib diisi.', tombol: 'Mengerti' }); }">
            @csrf
            <input type="hidden" name="id" x-model="form.id">
            <input type="hidden" name="pihak_berwenang_baris_json" :value="JSON.stringify(form.pihak_berwenang_baris || [])">
            <input type="hidden" name="pihak_berwenang" :value="(form.pihak_berwenang_baris || []).map(r => String(r.teks || '').trim()).filter(Boolean).join('\n') || 'PENGURUS'">

            <div class="rt-card-head" style="margin-bottom: 10px;">
                <h2 class="rt-card-title" x-text="form.id ? 'Ubah jenis surat: ' + form.nama : 'Tambah jenis surat baru'"></h2>
            </div>

            {{-- 5 Sub-Tab Pill Ruang Tulis --}}
            <div class="rt-subtabs" role="tablist">
                <button type="button" @click="subtab = 'umum'" :class="subtab === 'umum' ? 'rt-subtab aktif' : 'rt-subtab'">Umum</button>
                <button type="button" @click="subtab = 'isi'" :class="subtab === 'isi' ? 'rt-subtab aktif' : 'rt-subtab'">Isi surat</button>
                <button type="button" @click="subtab = 'ttd'" :class="subtab === 'ttd' ? 'rt-subtab aktif' : 'rt-subtab'">Tanda tangan</button>
                <button type="button" @click="subtab = 'letak'" :class="subtab === 'letak' ? 'rt-subtab aktif' : 'rt-subtab'">Tata letak</button>
                <button type="button" @click="subtab = 'lampiran'" :class="subtab === 'lampiran' ? 'rt-subtab aktif' : 'rt-subtab'">Lampiran</button>
            </div>

            {{-- SUB-TAB 1: UMUM --}}
            <div x-show="subtab === 'umum'" class="space-y-3">
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-nama">Nama jenis surat</label>
                        <input id="partials-tab-jenis-nama" type="text" name="nama" required x-model="form.nama" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-kode">Kode nomor</label>
                        <input id="partials-tab-jenis-kode" type="text" name="kode" required x-model="form.kode" class="rt-input font-mono uppercase">
                    </div>
                </div>
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-keterangan">Keterangan singkat</label>
                        <input id="partials-tab-jenis-keterangan" type="text" name="keterangan" x-model="form.keterangan" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-bentuk">Bentuk</label>
                        <select id="partials-tab-jenis-bentuk" name="bentuk" x-model="form.bentuk" class="rt-select">
                            <option value="surat_bersalam">Surat dinas bersalam (Nomor kiri, Kepada kanan)</option>
                            <option value="naskah">Naskah berjudul (Judul tengah, SK / Mandat / BA)</option>
                            <option value="surat_dinas">Surat dinas umum / Kosong</option>
                        </select>
                    </div>
                </div>
                <div class="rt-row rt-row-3">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-pakai_kop">Kop surat</label>
                        <select id="partials-tab-jenis-pakai_kop" name="pakai_kop" :value="form.pakai_kop ? '1' : '0'" @change="form.pakai_kop = $event.target.value === '1'" class="rt-select">
                            <option value="1">Pakai kop surat</option>
                            <option value="0">Tanpa kop surat</option>
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-sifat">Sifat</label>
                        <input id="partials-tab-jenis-sifat" type="text" name="sifat" x-model="form.sifat" class="rt-input" placeholder="Biasa / Penting">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-instansi_bawaan">Kode instansi bawaan</label>
                        <select id="partials-tab-jenis-instansi_bawaan" name="instansi_bawaan" x-model="form.instansi_bawaan" class="rt-select">
                            <option value="internal">Internal ({{ $penomoran['kode_internal'] }})</option>
                            <option value="eksternal">Eksternal ({{ $penomoran['kode_eksternal'] }})</option>
                        </select>
                    </div>
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-pedoman_id">Pedoman format</label>
                    <select id="partials-tab-jenis-pedoman_id" name="pedoman_id" x-model="form.pedoman_id" class="rt-select">
                        @foreach($pedoman['daftar'] as $pd)
                            <option value="{{ $pd['id'] }}">{{ $pd['nama'] }}</option>
                        @endforeach
                    </select>
                    <span class="text-xs text-ink-500">Kertas, margin, huruf, dan spasi bawaan diambil dari pedoman ini.</span>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer">
                    <input type="checkbox" name="pakai_tentang" value="1" x-model="form.pakai_tentang">
                    <span>Pakai "TENTANG" dan garis pembatas (gaya Surat Keputusan)</span>
                </label>
            </div>

            {{-- SUB-TAB 2: ISI SURAT --}}
            <div x-show="subtab === 'isi'" x-cloak class="space-y-3">
                <div class="rt-row rt-row-2" x-show="form.bentuk === 'naskah'">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-judul_teks">Judul naskah (satu baris per tingkat)</label>
                        <textarea id="partials-tab-jenis-judul_teks" name="judul_teks" rows="3" x-model="form.judul_teks" class="rt-textarea font-semibold"></textarea>
                    </div>
                    <div class="rt-field" x-show="form.pakai_tentang">
                        <label for="partials-tab-jenis-tentang_teks">Tentang / pokok keputusan bawaan</label>
                        <textarea id="partials-tab-jenis-tentang_teks" name="tentang_teks" rows="3" x-model="form.tentang_teks" class="rt-textarea"></textarea>
                    </div>
                </div>
                <div class="rt-row rt-row-2" x-show="form.bentuk !== 'naskah'">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-perihal_bawaan">Perihal bawaan</label>
                        <input id="partials-tab-jenis-perihal_bawaan" type="text" name="perihal_bawaan" x-model="form.perihal_bawaan" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-baris_kosong_kepada">Baris kosong antara Kepada Yth. &amp; salam</label>
                        <input id="partials-tab-jenis-baris_kosong_kepada" type="number" step="0.5" name="baris_kosong_kepada" min="0" max="8" x-model.number="form.baris_kosong_kepada" class="rt-input">
                    </div>
                </div>
                <div class="rt-field" x-show="form.bentuk !== 'naskah'">
                    <label for="partials-tab-jenis-kepada_bawaan">Kepada Yth. bawaan</label>
                    <textarea id="partials-tab-jenis-kepada_bawaan" name="kepada_bawaan" rows="3" x-model="form.kepada_bawaan" class="rt-textarea"></textarea>
                </div>
                <div class="rt-row rt-row-3">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-salam_pembuka">Salam pembuka</label>
                        <input id="partials-tab-jenis-salam_pembuka" type="text" name="salam_pembuka" x-model="form.salam_pembuka" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-salam_penutup">Salam penutup</label>
                        <input id="partials-tab-jenis-salam_penutup" type="text" name="salam_penutup" x-model="form.salam_penutup" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-salam_akhir">Salam akhir</label>
                        <input id="partials-tab-jenis-salam_akhir" type="text" name="salam_akhir" x-model="form.salam_akhir" class="rt-input">
                    </div>
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-isi_baku">Isi baku surat (rincian <code>Label : Nilai</code> otomatis sejajar titik duanya)</label>
                    <textarea id="partials-tab-jenis-isi_baku" name="isi_baku" rows="7" x-model="form.isi_baku" class="rt-textarea font-mono text-xs"></textarea>
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-tembusan_bawaan">Tembusan bawaan (opsional)</label>
                    <textarea id="partials-tab-jenis-tembusan_bawaan" name="tembusan_bawaan" rows="2" x-model="form.tembusan_bawaan" class="rt-textarea" placeholder="1. Arsip"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer">
                    <input type="checkbox" name="rincian_sejajar" value="1" x-model="form.rincian_sejajar">
                    <span>Rincian sejajar kalimat pembuka</span>
                </label>
            </div>

            {{-- SUB-TAB 3: TANDA TANGAN + PIHAK BERWENANG PER BARIS (PARITAS PAJAN) --}}
            <div x-show="subtab === 'ttd'" x-cloak class="space-y-3">
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-jumlah_ttd">Jumlah penanda tangan</label>
                        <select id="partials-tab-jenis-jumlah_ttd" name="jumlah_ttd" x-model="form.jumlah_ttd" class="rt-select">
                            <option value="2">2 orang (kiri dan kanan)</option>
                            <option value="1">1 orang (kanan saja)</option>
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-letak_jabatan">Letak jabatan</label>
                        <select id="partials-tab-jenis-letak_jabatan" name="letak_jabatan" x-model="form.letak_jabatan" class="rt-select">
                            <option value="bawah">Di bawah nama</option>
                            <option value="atas">Di atas ruang tanda tangan</option>
                        </select>
                    </div>
                </div>
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-penanda_tangan_1_id">Penanda tangan pertama (kiri)</label>
                        <select id="partials-tab-jenis-penanda_tangan_1_id" name="penanda_tangan_1_id" x-model="form.penanda_tangan_1_id" class="rt-select">
                            @foreach($penandaTangan as $pt)
                                <option value="{{ $pt['id'] }}">{{ $pt['nama'] }} ({{ $pt['jabatan'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rt-field" x-show="Number(form.jumlah_ttd) === 2">
                        <label for="partials-tab-jenis-penanda_tangan_2_id">Penanda tangan kedua (kanan)</label>
                        <select id="partials-tab-jenis-penanda_tangan_2_id" name="penanda_tangan_2_id" x-model="form.penanda_tangan_2_id" class="rt-select">
                            @foreach($penandaTangan as $pt)
                                <option value="{{ $pt['id'] }}">{{ $pt['nama'] }} ({{ $pt['jabatan'] }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <fieldset class="rt-fieldset">
                    <legend>Bubuhkan gambar</legend>
                    <div class="flex flex-wrap gap-4 text-xs font-semibold text-ink-800">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="bubuhkan_ttd_1" value="1" x-model="form.bubuhkan_ttd_1"> Tanda tangan pertama
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="bubuhkan_ttd_2" value="1" x-model="form.bubuhkan_ttd_2"> Tanda tangan kedua
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="bubuhkan_stempel" value="1" x-model="form.bubuhkan_stempel"> Stempel instansi
                        </label>
                    </div>
                    <p class="text-xs text-ink-500 mt-1.5">Gambar tanda tangan diambil dari tab Penanda Tangan, stempel dari tab Kop Surat.</p>
                </fieldset>

                {{-- PIHAK BERWENANG — DI ATAS TANDA TANGAN, PER BARIS (PERSIS REFERENSI PAJAN) --}}
                <div class="rt-field">
                    <div class="flex items-baseline gap-1.5 mb-1">
                        <span class="text-xs font-bold text-ink-900">Pihak berwenang</span>
                        <span class="text-xs text-ink-500">&middot; di bawah tanggal, di atas tanda tangan, per baris</span>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(pb, idx) in (form.pihak_berwenang_baris || [])" :key="idx">
                            <div class="rt-line-row">
                                <input aria-label="Teks baris pihak berwenang" type="text"
                                       x-model="pb.teks" @input="syncPihakPlain()"
                                       class="rt-input font-semibold"
                                       placeholder="Contoh: PENGURUS BADAN PENGELOLA LATIHAN">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <label class="inline-flex items-center gap-1 text-ink-600 font-medium" title="Ukuran huruf (pt)">
                                        <input aria-label="Ukuran huruf pihak berwenang (pt)" type="number"
                                               x-model.number="pb.ukuran" min="8" max="24" step="any"
                                               class="rt-input" style="width: 66px; padding: 5px 7px;">
                                        <span>pt</span>
                                    </label>
                                    <input aria-label="Warna teks pihak berwenang" type="color"
                                           x-model="pb.warna"
                                           style="width: 34px; height: 32px; border: 1px solid var(--color-line-300); border-radius: 6px; padding: 1px; cursor: pointer;">
                                    <button type="button" @click="pb.bold = !pb.bold"
                                            :class="pb.bold ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Tebal">
                                        <strong>B</strong>
                                    </button>
                                    <button type="button" @click="pb.italic = !pb.italic"
                                            :class="pb.italic ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Miring">
                                        <em>I</em>
                                    </button>
                                    <button type="button" @click="pb.underline = !pb.underline"
                                            :class="pb.underline ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Garis bawah">
                                        <u>U</u>
                                    </button>
                                    <button type="button" @click="naikBarisPihak(idx)"
                                            class="rt-mini-icon-btn" title="Naikkan baris" aria-label="Naikkan baris pihak berwenang"
                                            :disabled="idx === 0">&uarr;</button>
                                    <button type="button" @click="hapusBarisPihak(idx)"
                                            class="rt-icon-x" title="Hapus baris" aria-label="Hapus baris pihak berwenang">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="mt-2">
                        <button type="button" @click="tambahBarisPihak()" class="rt-btn rt-btn-sm">+ Tambah baris</button>
                    </div>
                </div>
            </div>

            {{-- SUB-TAB 4: TATA LETAK --}}
            <div x-show="subtab === 'letak'" x-cloak class="space-y-3">
                <fieldset class="rt-fieldset">
                    <legend>Letak blok kanan &amp; tanda tangan (cm)</legend>
                    <div class="rt-row rt-row-3">
                        <div class="rt-field">
                            <label for="partials-tab-jenis-blok_kanan_cm">Blok kanan mulai di</label>
                            <input id="partials-tab-jenis-blok_kanan_cm" type="number" name="blok_kanan_cm" step="any" min="4" max="16" x-model.number="form.blok_kanan_cm" class="rt-input">
                        </div>
                        <div class="rt-field">
                            <label for="partials-tab-jenis-jorok_kiri_cm">Tab penanda tangan kiri</label>
                            <input id="partials-tab-jenis-jorok_kiri_cm" type="number" name="jorok_kiri_cm" step="any" min="0" max="8" x-model.number="form.jorok_kiri_cm" class="rt-input">
                        </div>
                        <div class="rt-field">
                            <label for="partials-tab-jenis-tinggi_ttd_cm">Tinggi ruang TTD</label>
                            <input id="partials-tab-jenis-tinggi_ttd_cm" type="number" name="tinggi_ttd_cm" step="any" min="1" max="5" x-model.number="form.tinggi_ttd_cm" class="rt-input">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                        <span class="text-xs text-ink-500 mr-1">Geser blok kanan:</span>
                        <button type="button" @click="geserBlok(-1)" class="rt-btn rt-btn-sm">&larr; 1 cm</button>
                        <button type="button" @click="geserBlok(-0.5)" class="rt-btn rt-btn-sm">&larr; 0,5</button>
                        <button type="button" @click="geserBlok(0.5)" class="rt-btn rt-btn-sm">0,5 &rarr;</button>
                        <button type="button" @click="geserBlok(1)" class="rt-btn rt-btn-sm">1 cm &rarr;</button>
                    </div>
                </fieldset>

                <fieldset class="rt-fieldset">
                    <legend>Jarak paragraf &amp; gaya tanggal</legend>
                    <div class="rt-row rt-row-3">
                        <div class="rt-field">
                            <label for="partials-tab-jenis-spasi_sebelum_pt">Sebelum paragraf (pt)</label>
                            <input id="partials-tab-jenis-spasi_sebelum_pt" type="number" step="0.5" name="spasi_sebelum_pt" min="0" max="24" x-model.number="form.spasi_sebelum_pt" class="rt-input">
                        </div>
                        <div class="rt-field">
                            <label for="partials-tab-jenis-spasi_sesudah_pt">Sesudah paragraf (pt)</label>
                            <input id="partials-tab-jenis-spasi_sesudah_pt" type="number" step="0.5" name="spasi_sesudah_pt" min="0" max="24" x-model.number="form.spasi_sesudah_pt" class="rt-input">
                        </div>
                        <div class="rt-field">
                            <label for="partials-tab-jenis-gaya_tanggal">Tempat &amp; tanggal surat</label>
                            <select id="partials-tab-jenis-gaya_tanggal" name="gaya_tanggal" x-model="form.gaya_tanggal" class="rt-select">
                                <option value="kota">Kota, tanggal Hijriah / Masehi</option>
                                <option value="ditetapkan">Ditetapkan di / Pada Tanggal (Hijriah &amp; Masehi)</option>
                            </select>
                            <span class="text-xs text-ink-500 mt-0.5">
                                Contoh: {{ $hijriahHariIni['teks'] }} / {{ $masehiLabelPrv }}
                            </span>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="rt-fieldset">
                    <legend>Jarak antarbagian naskah (pt)</legend>
                    <div class="rt-row rt-row-3">
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_bismillah">Bismillah dari kop</label><input id="partials-tab-jenis-jarak_bismillah" type="number" name="jarak_bismillah" min="0" max="36" x-model.number="form.jarak_naskah.bismillah" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_judul">Judul dari Bismillah</label><input id="partials-tab-jenis-jarak_judul" type="number" name="jarak_judul" min="0" max="36" x-model.number="form.jarak_naskah.judul" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_nomor">Nomor dari judul</label><input id="partials-tab-jenis-jarak_nomor" type="number" name="jarak_nomor" min="0" max="36" x-model.number="form.jarak_naskah.nomor" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_tentang">TENTANG dari nomor</label><input id="partials-tab-jenis-jarak_tentang" type="number" name="jarak_tentang" min="0" max="36" x-model.number="form.jarak_naskah.tentang" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_garis">Garis dari Tentang</label><input id="partials-tab-jenis-jarak_garis" type="number" name="jarak_garis" min="0" max="36" x-model.number="form.jarak_naskah.garis" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_isi">Isi dari garis</label><input id="partials-tab-jenis-jarak_isi" type="number" name="jarak_isi" min="0" max="36" x-model.number="form.jarak_naskah.isi" class="rt-input"></div>
                    </div>
                </fieldset>
            </div>

            {{-- SUB-TAB 5: LAMPIRAN --}}
            <div x-show="subtab === 'lampiran'" x-cloak class="space-y-3">
                <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer">
                    <input type="checkbox" name="pakai_lampiran" value="1" x-model="form.pakai_lampiran">
                    <span>Jenis surat ini memakai halaman lampiran</span>
                </label>
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-baris_lampiran">Tulisan baris Lampiran (mis. 1 berkas)</label>
                        <input id="partials-tab-jenis-baris_lampiran" type="text" name="baris_lampiran" x-model="form.baris_lampiran" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label class="flex items-center gap-2 mt-5 cursor-pointer">
                            <input type="checkbox" name="tebal_kepala" value="1" x-model="form.tebal_kepala">
                            <span>Kepala lampiran dicetak tebal</span>
                        </label>
                    </div>
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-kepala_lampiran">Kalimat kepala lampiran (token: <code>{judul}</code>, <code>{nomor}</code>, <code>{perihal}</code>, <code>{tentang}</code>, <code>{pihak_berwenang}</code>, <code>{tanggal}</code>)</label>
                    <input id="partials-tab-jenis-kepala_lampiran" type="text" name="kepala_lampiran" x-model="form.kepala_lampiran" class="rt-input">
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-isi_lampiran">Isi baku lampiran (gunakan <code>....</code> untuk bagian yang diisi penulis)</label>
                    <textarea id="partials-tab-jenis-isi_lampiran" name="isi_lampiran" rows="5" x-model="form.isi_lampiran" class="rt-textarea font-mono text-xs"></textarea>
                </div>
            </div>

            <div class="rt-form-footer">
                <div>
                    <template x-if="form.id && !form.sistem_inti">
                        <button type="button"
                                @click="window.tampilKonfirmasi({ judul: 'Hapus Jenis Surat', pesan: 'Hapus jenis surat ' + form.nama + '?', tombol: 'Ya, Hapus', jenis: 'bahaya', aksi: () => { const f = document.getElementById('formHapusJenis'); f.action = '/workspace/jenis-surat/' + form.id; f.submit(); } })"
                                class="rt-btn rt-btn-sm rt-btn-danger">
                            Hapus jenis
                        </button>
                    </template>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="pilih(daftar[0])" class="rt-btn rt-btn-sm">Batal</button>
                    <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Simpan Jenis Surat</button>
                </div>
            </div>
        </form>

        <form id="formHapusJenis" method="POST" action="" class="hidden">@csrf @method('DELETE')</form>

        {{-- Pratinjau Sticky 1:1 (RTFormatter + Geser Manual 60fps + Edit Teks Langsung) --}}
        <div class="rt-card rt-sticky space-y-2.5">
            <div class="rt-card-head" style="margin-bottom: 0;">
                <div>
                    <span class="rt-card-title">Pratinjau 1:1</span>
                    <span class="rt-card-hint" x-text="previewMode === 'edit' ? 'klik teks di kertas untuk edit' : 'geser handle hijau di kertas'"></span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <div class="rt-ws-seg" role="group" aria-label="Mode pratinjau Jenis Surat">
                        <button type="button" @click="setPreviewMode('drag')" :class="previewMode === 'drag' ? 'aktif' : ''">Geser</button>
                        <button type="button" @click="setPreviewMode('edit')" :class="previewMode === 'edit' ? 'aktif' : ''">Edit Teks</button>
                    </div>
                    <button type="button" @click="zoomActual = !zoomActual; $nextTick(() => updateScale())"
                            class="rt-btn rt-btn-sm" x-text="zoomActual ? 'Pas layar' : '100%'"></button>
                    <button type="button" @click="perbesar = true; $nextTick(() => renderPreviews())" class="rt-btn rt-btn-sm">Perbesar</button>
                </div>
            </div>

            <div class="rt-atur-box">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-xs font-bold text-hmi-700">Atur Langsung</span>
                    <span class="text-xs font-mono font-semibold text-hmi-700" x-show="dragInfo" x-text="dragInfo"></span>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="text-ink-600 font-medium">Blok kanan</span>
                        <span class="rt-stepper">
                            <button type="button" @click="geserBlok(-0.5)">&minus;</button>
                            <span class="px-1.5 font-mono text-xs font-bold" x-text="form.blok_kanan_cm + ' cm'"></span>
                            <button type="button" @click="geserBlok(0.5)">+</button>
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-ink-600 font-medium">Sebelum</span>
                        <span class="rt-stepper">
                            <button type="button" @click="ubahSpasi('spasi_sebelum_pt', -0.5)">&minus;</button>
                            <span class="px-1.5 font-mono text-xs font-bold" x-text="String(form.spasi_sebelum_pt).replace('.', ',') + ' pt'"></span>
                            <button type="button" @click="ubahSpasi('spasi_sebelum_pt', 0.5)">+</button>
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-ink-600 font-medium">Sesudah</span>
                        <span class="rt-stepper">
                            <button type="button" @click="ubahSpasi('spasi_sesudah_pt', -0.5)">&minus;</button>
                            <span class="px-1.5 font-mono text-xs font-bold" x-text="String(form.spasi_sesudah_pt).replace('.', ',') + ' pt'"></span>
                            <button type="button" @click="ubahSpasi('spasi_sesudah_pt', 0.5)">+</button>
                        </span>
                    </div>
                </div>
            </div>

            <div class="rt-kop-hint-bar">
                <span x-show="previewMode === 'drag'">Tarik handle hijau langsung di kertas: <strong>Blok kanan</strong> (&larr;&rarr;), <strong>TTD kiri</strong> (&larr;&rarr;), <strong>Ruang TTD</strong> (&uarr;&darr;), &amp; <strong>Jarak paragraf/salam</strong> (&uarr;&darr;).</span>
                <span x-show="previewMode === 'edit'" x-cloak>Klik langsung teks <strong>Judul, Perihal, Kepada Yth., Salam, Isi,</strong> atau <strong>Pihak Berwenang</strong> pada kertas untuk mengedit bebas.</span>
                <span class="font-mono text-xs text-hmi-800">{{ $hijriahHariIni['teks'] }} &middot; {{ $masehiLabelPrv }}</span>
            </div>

            <div x-ref="jenisViewport" :class="zoomActual ? 'rt-kop-viewport mode-actual' : 'rt-kop-viewport'" style="max-height: calc(100vh - 280px);">
                <div x-ref="jenisScaleBox" class="rt-kop-scale-box">
                    <div x-ref="jenisPaper" class="rt-paper-host" data-drag-preview="jenis"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Perbesar Pratinjau Jenis Surat (Skala 100% + Tetap Bisa Geser & Edit Teks) --}}
    <div x-show="perbesar" x-cloak class="rt-modal-back" @click.self="perbesar = false" @keydown.escape.window="perbesar = false">
        <div class="rt-modal rt-modal-lg" style="max-width: 920px;">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <div>
                    <h3 class="font-bold text-base m-0" x-text="'Pratinjau Jenis Surat: ' + form.nama"></h3>
                    <p class="text-xs text-ink-500 mt-0.5">Skala penuh 1:1 — Geser handle hijau atau pilih "Edit Teks" untuk mengubah langsung di kertas.</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="rt-ws-seg" role="group" aria-label="Mode pratinjau layar penuh">
                        <button type="button" @click="setPreviewMode('drag')" :class="previewMode === 'drag' ? 'aktif' : ''">Geser</button>
                        <button type="button" @click="setPreviewMode('edit')" :class="previewMode === 'edit' ? 'aktif' : ''">Edit Teks</button>
                    </div>
                    <button type="button" @click="perbesar = false" class="rt-btn rt-btn-sm">&times; Tutup</button>
                </div>
            </div>
            <div class="rt-kop-viewport mode-actual" style="max-height: 76vh;">
                <div x-ref="jenisModalPaper" class="rt-paper-host" data-drag-preview="jenis-modal"></div>
            </div>
        </div>
    </div>
</div>
