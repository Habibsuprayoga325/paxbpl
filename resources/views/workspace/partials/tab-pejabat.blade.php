{{-- TAB 5: PENANDA TANGAN PER UNIT (BPL, BIDANG PEMBINAAN ANGGOTA, KOMISARIAT) ALA RUANG TULIS --}}
@php
    $labelUnit = \App\Models\WorkspaceDokumen::labelUnit($unitAktif);
    $reqPejabatId = (string) request()->query('pejabat', $penandaTangan[0]['id'] ?? '');
    $pejabatAwal = collect($penandaTangan)->firstWhere('id', $reqPejabatId) ?? ($penandaTangan[0] ?? ['id' => '', 'nama' => '', 'jabatan' => '', 'ttd_base64' => null]);
@endphp

<div x-data="{
        daftar: @js($penandaTangan),
        form: @js($pejabatAwal),
        hapusTtd: false,
        pilih(item) {
            const jalankan = () => {
                this.form = JSON.parse(JSON.stringify(item));
                this.hapusTtd = false;
                const inp = document.getElementById('ptTtd');
                if (inp) inp.value = '';
                window.adminSuratResetDiubah?.();
            };
            if (window.adminSuratCekPindah) { window.adminSuratCekPindah(jalankan); } else { jalankan(); }
        },
        tambahBaru() {
            const jalankan = () => {
                this.form = { id: '', nama: '', jabatan: '', ttd_berkas_id: null, ttd_base64: null };
                this.hapusTtd = false;
                const inp = document.getElementById('ptTtd');
                if (inp) inp.value = '';
                window.adminSuratResetDiubah?.();
            };
            if (window.adminSuratCekPindah) { window.adminSuratCekPindah(jalankan); } else { jalankan(); }
        }
    }" class="rt-grid-2">

    {{-- KIRI: DAFTAR PEJABAT PENANDA TANGAN --}}
    <div class="rt-card">
        <div class="rt-card-head">
            <div>
                <h2 class="rt-card-title">Pejabat penanda tangan — {{ $labelUnit }}</h2>
                <span class="text-xs text-ink-500">Urutan pertama dipakai otomatis sebagai penanda tangan kiri / utama</span>
            </div>
            <button type="button" @click="tambahBaru()" class="rt-btn rt-btn-sm rt-btn-primary">+ Tambah</button>
        </div>

        <div class="space-y-2.5">
            @forelse($penandaTangan as $idx => $pt)
                <div @click="pilih(daftar[{{ $loop->index }}])"
                     :class="form.id === '{{ $pt['id'] }}' ? 'rt-item-card aktif' : 'rt-item-card'"
                     style="flex-direction: row; align-items: center; justify-content: space-between;">
                    <div class="flex items-center gap-3 min-w-0">
                        @if(! empty($pt['ttd_base64']))
                            <img src="{{ $pt['ttd_base64'] }}" alt="TTD" style="width: 52px; height: 32px; object-fit: contain; background: #FFF; border: 1px solid var(--color-line-200); border-radius: 6px; padding: 2px; flex-shrink: 0;">
                        @else
                            <div style="width: 52px; height: 32px; border-radius: 6px; background: var(--color-taupe-100); display: flex; align-items: center; justify-content: center; font-size: 12px; color: var(--color-ink-500); flex-shrink: 0;">TTD</div>
                        @endif
                        <div class="min-w-0">
                            <div class="font-bold text-xs text-ink-950 truncate">{{ $pt['nama'] }}</div>
                            <div class="text-xs text-ink-500 truncate">{{ $pt['jabatan'] }}</div>
                        </div>
                    </div>

                    @if($idx > 0)
                        <form method="POST" action="{{ route('workspace.pejabat.naik', $pt['id']) }}" @click.stop>
                            @csrf
                            <input type="hidden" name="unit" value="{{ $unitAktif }}">
                            <button type="submit" class="rt-btn rt-btn-sm" title="Naikkan urutan">&uarr;</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-xs text-ink-500 py-6 text-center">Belum ada pejabat penanda tangan untuk unit {{ $labelUnit }}.</p>
            @endforelse
        </div>
    </div>

    {{-- KANAN: FORM UBAH / TAMBAH PENANDA TANGAN --}}
    <form method="POST" action="{{ route('workspace.pejabat.simpan') }}" enctype="multipart/form-data" data-admin-simpan="Penanda Tangan" class="rt-card">
        @csrf
        <input type="hidden" name="unit" value="{{ $unitAktif }}">
        <input type="hidden" name="id" x-model="form.id">

        <div class="rt-card-head">
            <h2 class="rt-card-title" x-text="form.id ? 'Ubah penanda tangan' : 'Tambah penanda tangan baru'"></h2>
        </div>

        @if(! empty($kandidatPejabat))
            <div class="rt-field">
                <label for="partials-tab-pejabat-isian">Tarik cepat dari Data Pengurus / Struktur</label>
                <select id="partials-tab-pejabat-isian" class="rt-select"
                        @change="if ($event.target.value !== '') { const k = JSON.parse($event.target.value); form.nama = k.nama; form.jabatan = k.jabatan; $event.target.value = ''; }">
                    <option value="">-- Pilih pengurus terdaftar untuk mengisi otomatis --</option>
                    @foreach($kandidatPejabat as $kp)
                        <option value="{{ json_encode($kp) }}">{{ $kp['nama'] }} — {{ $kp['jabatan'] }} ({{ $kp['sumber'] }})</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="rt-field">
            <label for="ptNama">Nama Lengkap</label>
            <input id="ptNama" type="text" name="nama" required x-model="form.nama" class="rt-input" placeholder="Contoh: Faris Muammar">
        </div>

        <div class="rt-field">
            <label for="ptJabatan">Jabatan</label>
            <textarea id="ptJabatan" name="jabatan" rows="2" required x-model="form.jabatan" class="rt-textarea" placeholder="Contoh: Ketua Umum BPL HMI Cabang (P) Kabupaten Bekasi"></textarea>
        </div>

        <div class="rt-field">
            <label for="ptTtd">Gambar tanda tangan (boleh kosong · PNG transparan disarankan)</label>
            <template x-if="form.ttd_base64">
                <div class="flex items-center gap-3 mb-2">
                    <img :src="form.ttd_base64" alt="Pratinjau TTD" style="max-height: 60px; max-width: 160px; object-fit: contain; background: #FFF; border: 1px solid var(--color-line-200); border-radius: 8px; padding: 4px;">
                    <label class="text-xs text-danger-600 font-semibold flex items-center gap-1 cursor-pointer">
                        <input type="checkbox" name="hapus_ttd" value="1" x-model="hapusTtd"> Hapus gambar TTD
                    </label>
                </div>
            </template>
            <input id="ptTtd" type="file" name="ttd" accept="image/png,image/jpeg,image/webp" class="rt-input text-xs">
            <span class="text-xs text-ink-500">Gambar tanda tangan dapat langsung dibubuhkan otomatis di kanvas Workspace sesuai pengaturan Jenis Surat.</span>
        </div>

        <div class="rt-form-footer">
            <div>
                <template x-if="form.id">
                    <button type="button"
                            @click="window.tampilKonfirmasi({ judul: 'Hapus Penanda Tangan', pesan: 'Hapus pejabat ' + form.nama + ' dari daftar penanda tangan?', tombol: 'Ya, Hapus', jenis: 'bahaya', aksi: () => { const f = document.getElementById('formHapusPejabat'); f.action = '/workspace/penanda-tangan/' + form.id; f.submit(); } })"
                            class="rt-btn rt-btn-sm rt-btn-danger">
                        Hapus
                    </button>
                </template>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="tambahBaru()" class="rt-btn rt-btn-sm">Batal</button>
                <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Simpan</button>
            </div>
        </div>
    </form>

    <form id="formHapusPejabat" method="POST" action="" class="hidden">
        @csrf
        @method('DELETE')
        <input type="hidden" name="unit" value="{{ $unitAktif }}">
    </form>
</div>

{{-- BAGIAN 2: PIHAK BERWENANG + PRATINJAU INTERAKTIF POSISI TANDA TANGAN & STEMPEL PER UNIT --}}
@php
    $pbData = $pihakBerwenangUnit ?? ['baris' => [], 'kustom' => false];
    $pbBarisAwal = $pbData['baris'] ?? [];
    $pbKustom = (bool) ($pbData['kustom'] ?? false);
    $p1Prv = $penandaTangan[0] ?? ['nama' => 'KETUA UMUM', 'jabatan' => 'KETUA UMUM', 'ttd_base64' => null];
    $p2Prv = $penandaTangan[1] ?? ['nama' => 'SEKRETARIS UMUM', 'jabatan' => 'SEKRETARIS UMUM', 'ttd_base64' => null];
    $stempelPrv = $stempelPrvUri ?? ($hf['stempel_base64'] ?? null);
    $posAutoAwal = $posisiTtdAuto ?? [
        'sig1' => ['x' => 3.2, 'y' => 0.15, 'w' => 3.2, 'ratio' => 1.75],
        'sig2' => ['x' => 2.2, 'y' => 0.15, 'w' => 3.2, 'ratio' => 1.75],
        'stamp' => ['x' => 1.4, 'y' => 0.05, 'w' => 2.1, 'ratio' => 1.0],
    ];
    $posUnitAwal = $posisiTtdUnit ?? array_merge(['kustom' => false], $posAutoAwal);
    $posKustom = (bool) ($posUnitAwal['kustom'] ?? false);
@endphp

<script>
window.pabplPejabatPihakStage = function (cfg) {
    const r2 = n => Math.round(Number(n || 0) * 100) / 100;
    const clamp = (n, mn, mx) => Math.max(mn, Math.min(mx, n));
    const normMark = (m, fb) => ({
        x: r2(clamp(Number(m?.x ?? fb.x ?? 0), -6, 14)),
        y: r2(clamp(Number(m?.y ?? fb.y ?? 0), -4, 6)),
        w: r2(clamp(Number(m?.w ?? fb.w ?? 2.6), 0.8, 12)),
    });
    const autoDef = {
        sig1: normMark(cfg?.marksAuto?.sig1, { x: 3.2, y: 0.15, w: 3.2 }),
        sig2: normMark(cfg?.marksAuto?.sig2, { x: 2.2, y: 0.15, w: 3.2 }),
        stamp: normMark(cfg?.marksAuto?.stamp, { x: 1.4, y: 0.05, w: 2.1 }),
    };

    return {
        baris: Array.isArray(cfg?.barisAwal) ? cfg.barisAwal : [],
        openSpacingIdx: null,
        marks: {
            sig1: normMark(cfg?.marksAwal?.sig1, autoDef.sig1),
            sig2: normMark(cfg?.marksAwal?.sig2, autoDef.sig2),
            stamp: normMark(cfg?.marksAwal?.stamp, autoDef.stamp),
        },
        marksAuto: autoDef,
        ratios: {
            sig1: Math.max(0.25, Math.min(6, Number(cfg?.ratios?.sig1) || 1.75)),
            sig2: Math.max(0.25, Math.min(6, Number(cfg?.ratios?.sig2) || 1.75)),
            stamp: Math.max(0.25, Math.min(6, Number(cfg?.ratios?.stamp) || 1.0)),
        },
        aktifMark: 'sig1',
        stageScale: 0.72,
        stageHeight: 280,
        dragState: null,
        dragInfo: '',
        _ro: null,
        _onMove: null,
        _onUp: null,

        normalisasiBaris(r) {
            const sz = Number(r?.ukuran) > 0 ? clamp(Number(r.ukuran), 6, 40) : 11;
            const lsRaw = Number(r?.line_spacing_pt ?? r?.lineSpacingPt ?? 0);
            const lsMultRaw = Number(r?.line_spacing_mult ?? r?.lineSpacingMult ?? 0);
            const lsModeIn = String(r?.line_spacing_mode ?? r?.lineSpacingMode ?? '').toLowerCase();
            const lsMode = ['auto', 'multiple', 'exact', 'at_least'].includes(lsModeIn)
                ? lsModeIn
                : (lsMultRaw >= 0.8 ? 'multiple' : (lsRaw >= 6 ? 'exact' : 'auto'));
            const lsMult = lsMode === 'multiple'
                ? clamp(Math.round((lsMultRaw >= 0.8 ? lsMultRaw : 1.15) * 100) / 100, 0.8, 4)
                : 0;
            const lsPt = (lsMode === 'exact' || lsMode === 'at_least')
                ? clamp(Math.round((lsRaw >= 6 ? lsRaw : Math.round(sz * 1.2 * 2) / 2) * 10) / 10, 6, 72)
                : 0;
            return {
                teks: String(r?.teks || ''),
                ukuran: sz,
                warna: /^#[0-9a-fA-F]{6}$/.test(String(r?.warna || '')) ? String(r.warna) : '#000000',
                bold: r?.bold !== false,
                italic: Boolean(r?.italic),
                underline: Boolean(r?.underline),
                line_spacing_mode: lsMode,
                line_spacing_mult: lsMult,
                line_spacing_pt: lsPt,
                space_before_pt: clamp(Math.round((Number(r?.space_before_pt ?? r?.spaceBeforePt ?? 0) || 0) * 10) / 10, 0, 36),
                space_after_pt: clamp(Math.round((Number(r?.space_after_pt ?? r?.spaceAfterPt ?? 0) || 0) * 10) / 10, 0, 36),
            };
        },
        init() {
            if (!Array.isArray(this.baris) || !this.baris.length) {
                this.baris = [this.normalisasiBaris({ teks: 'PENGURUS' })];
            } else {
                this.baris = this.baris.map(r => this.normalisasiBaris(r));
            }
            this._onMove = e => this.onPointerMove(e);
            this._onUp = () => this.endDrag();
            window.addEventListener('pointermove', this._onMove);
            window.addEventListener('pointerup', this._onUp);
            window.addEventListener('pointercancel', this._onUp);
            this.$nextTick(() => {
                this.fitStage();
                if (typeof ResizeObserver !== 'undefined' && this.$refs.stageViewport) {
                    this._ro = new ResizeObserver(() => this.fitStage());
                    this._ro.observe(this.$refs.stageViewport);
                }
            });
        },
        destroy() {
            if (this._onMove) window.removeEventListener('pointermove', this._onMove);
            if (this._onUp) {
                window.removeEventListener('pointerup', this._onUp);
                window.removeEventListener('pointercancel', this._onUp);
            }
            if (this._ro) this._ro.disconnect();
        },
        fitStage() {
            const vp = this.$refs.stageViewport;
            const paper = this.$refs.stagePaper;
            if (!vp || !paper) return;
            const avail = Math.max(240, vp.clientWidth);
            const pw = Math.max(300, paper.offsetWidth || 718);
            const sc = Math.min(1, avail / pw);
            this.stageScale = Math.round(sc * 10000) / 10000;
            const ph = Math.max(220, paper.offsetHeight || 320);
            this.stageHeight = Math.ceil(ph * this.stageScale) + 6;
        },
        updateRatio(k, imgEl) {
            if (imgEl && imgEl.naturalWidth > 0 && imgEl.naturalHeight > 0) {
                this.ratios[k] = clamp(imgEl.naturalWidth / imgEl.naturalHeight, 0.25, 6);
            }
            this.$nextTick(() => this.fitStage());
        },
        markStyle(k) {
            const m = this.marks[k] || { x: 0, y: 0, w: 2.5 };
            return `left:${m.x}cm;top:${m.y}cm;width:${m.w}cm;`;
        },
        placeholderStyle(k) {
            const ratio = this.ratios[k] || (k === 'stamp' ? 1.0 : 1.75);
            const h = r2(Math.max(0.8, (this.marks[k]?.w || 2.5) / ratio));
            return `height:${h}cm;`;
        },
        startDrag(e, k, corner) {
            if (e.button && e.button !== 0) return;
            e.preventDefault();
            e.stopPropagation();
            this.aktifMark = k;
            const cur = this.marks[k];
            this.dragState = {
                k,
                corner: corner || null,
                x0: e.clientX,
                y0: e.clientY,
                orig: { x: cur.x, y: cur.y, w: cur.w },
                ratio: this.ratios[k] || (k === 'stamp' ? 1.0 : 1.75),
                moved: false,
            };
            document.body.style.userSelect = 'none';
        },
        onPointerMove(e) {
            const d = this.dragState;
            if (!d) return;
            const dxPx = e.clientX - d.x0;
            const dyPx = e.clientY - d.y0;
            if (!d.moved && Math.hypot(dxPx, dyPx) < 2) return;
            d.moved = true;
            const pxPerCm = 37.795 * Math.max(0.2, this.stageScale || 0.72);
            const dx = dxPx / pxPerCm;
            const dy = dyPx / pxPerCm;
            const m = this.marks[d.k];
            if (d.corner) {
                const signX = (d.corner === 'ne' || d.corner === 'se') ? 1 : -1;
                const signY = (d.corner === 'sw' || d.corner === 'se') ? 1 : -1;
                const deltaW = (Math.abs(dx) >= Math.abs(dy * d.ratio)) ? (signX * dx) : (signY * dy * d.ratio);
                const newW = r2(clamp(d.orig.w + deltaW, 0.8, 12));
                const actualDw = newW - d.orig.w;
                const actualDh = actualDw / d.ratio;
                m.w = newW;
                m.x = signX < 0 ? r2(clamp(d.orig.x - actualDw, -6, 14)) : d.orig.x;
                m.y = signY < 0 ? r2(clamp(d.orig.y - actualDh, -4, 6)) : d.orig.y;
            } else {
                m.x = r2(clamp(d.orig.x + dx, -6, 14));
                m.y = r2(clamp(d.orig.y + dy, -4, 6));
            }
            const lbl = d.k === 'sig1' ? 'TTD 1' : (d.k === 'sig2' ? 'TTD 2' : 'Stempel');
            this.dragInfo = `${lbl}: Lebar ${String(m.w).replace('.', ',')} cm (X ${String(m.x).replace('.', ',')} · Y ${String(m.y).replace('.', ',')} cm)`;
        },
        endDrag() {
            const d = this.dragState;
            if (!d) return;
            this.dragState = null;
            document.body.style.userSelect = '';
            this.dragInfo = '';
            if (d.moved) {
                window.adminSuratTandaiDiubah?.();
                this.$nextTick(() => this.fitStage());
            }
        },
        ubahKoord(k, field, val) {
            const n = Number(String(val ?? '').replace(',', '.'));
            if (!Number.isFinite(n)) return;
            if (field === 'w') this.marks[k].w = r2(clamp(n, 0.8, 12));
            else if (field === 'x') this.marks[k].x = r2(clamp(n, -6, 14));
            else if (field === 'y') this.marks[k].y = r2(clamp(n, -4, 6));
            window.adminSuratTandaiDiubah?.();
        },
        pusatkanSemua() {
            ['sig1', 'sig2', 'stamp'].forEach(k => {
                this.marks[k] = { ...this.marksAuto[k] };
            });
            window.adminSuratTandaiDiubah?.();
            this.$nextTick(() => this.fitStage());
        },
        tambahBaris() {
            this.baris.push(this.normalisasiBaris({ teks: '' }));
            this.$nextTick(() => this.fitStage());
        },
        hapusBaris(idx) {
            if (this.baris.length <= 1) {
                this.baris[0].teks = '';
            } else {
                this.baris.splice(idx, 1);
            }
            this.$nextTick(() => this.fitStage());
        },
        geserBaris(idx, arah) {
            const target = idx + arah;
            if (target < 0 || target >= this.baris.length) return;
            const tmp = this.baris[target];
            this.baris[target] = this.baris[idx];
            this.baris[idx] = tmp;
        },
        ubahLineSpacingMode(pb, mode) {
            pb.line_spacing_mode = mode;
            if (mode === 'auto') {
                pb.line_spacing_mult = 0;
                pb.line_spacing_pt = 0;
            } else if (mode === 'multiple') {
                pb.line_spacing_pt = 0;
                if (!Number(pb.line_spacing_mult) || Number(pb.line_spacing_mult) < 0.8) pb.line_spacing_mult = 1.15;
            } else {
                pb.line_spacing_mult = 0;
                if (!Number(pb.line_spacing_pt) || Number(pb.line_spacing_pt) < 6) {
                    const sz = clamp(Number(pb.ukuran) || 11, 6, 40);
                    pb.line_spacing_pt = Math.max(6, Math.round(sz * 1.2 * 2) / 2);
                }
            }
            this.$nextTick(() => this.fitStage());
        },
        pilihLineSpacingMult(pb, mult) {
            pb.line_spacing_mode = 'multiple';
            pb.line_spacing_mult = mult;
            pb.line_spacing_pt = 0;
            this.openSpacingIdx = null;
            this.$nextTick(() => this.fitStage());
        },
        onLineSpacingInput(pb, el, commit = false) {
            const s = String(el?.value ?? '').trim();
            if (!commit && (s === '' || s.endsWith('.'))) return;
            const n = Number(s);
            if (!Number.isFinite(n) || (!commit && n < 6)) {
                if (commit && el) el.value = String(pb.line_spacing_pt);
                return;
            }
            pb.line_spacing_pt = clamp(Math.round(n * 10) / 10, 6, 72);
            if (commit && el) el.value = String(pb.line_spacing_pt);
            this.$nextTick(() => this.fitStage());
        },
        toggleSpaceBefore(pb) {
            pb.space_before_pt = Number(pb.space_before_pt) > 0 ? 0 : 6;
            this.openSpacingIdx = null;
            this.$nextTick(() => this.fitStage());
        },
        toggleSpaceAfter(pb) {
            pb.space_after_pt = Number(pb.space_after_pt) > 0 ? 0 : 6;
            this.openSpacingIdx = null;
            this.$nextTick(() => this.fitStage());
        },
        labelLineSpacing(pb) {
            if (pb.line_spacing_mode === 'multiple' && Number(pb.line_spacing_mult) >= 0.8) {
                const n = Number(pb.line_spacing_mult);
                return Number.isInteger(n) ? n.toFixed(1) : String(n);
            }
            if (pb.line_spacing_mode === 'exact') return 'Tepat ' + (pb.line_spacing_pt || 12) + ' pt';
            if (pb.line_spacing_mode === 'at_least') return 'Min ' + (pb.line_spacing_pt || 12) + ' pt';
            return '1.05 (Oto)';
        },
        gayaBaris(pb) {
            const sz = clamp(Number(pb.ukuran) || 11, 6, 40);
            const spBefore = clamp(Number(pb.space_before_pt) || 0, 0, 36);
            const spAfter = clamp(Number(pb.space_after_pt) || 0, 0, 36);
            let lh = '1.25';
            if (pb.line_spacing_mode === 'multiple' && Number(pb.line_spacing_mult) >= 0.8) {
                lh = String(Number(pb.line_spacing_mult));
            } else if (pb.line_spacing_mode === 'exact' && Number(pb.line_spacing_pt) >= 6) {
                lh = Number(pb.line_spacing_pt) + 'pt';
            } else if (pb.line_spacing_mode === 'at_least' && Number(pb.line_spacing_pt) >= 6) {
                lh = Math.max(Math.round(sz * 1.05 * 10) / 10, Number(pb.line_spacing_pt)) + 'pt';
            }
            let st = 'margin:' + spBefore + 'pt 0 ' + spAfter + 'pt 0;line-height:' + lh + ';';
            st += 'font-size:' + sz + 'pt;';
            st += 'color:' + (/^#[0-9a-fA-F]{6}$/.test(String(pb.warna || '')) ? pb.warna : '#000000') + ';';
            st += 'font-weight:' + (pb.bold === false ? 'normal' : 'bold') + ';';
            if (pb.italic) st += 'font-style:italic;';
            if (pb.underline) st += 'text-decoration:underline;';
            return st;
        },
    };
};
</script>

<div x-data="window.pabplPejabatPihakStage({
        barisAwal: @js($pbBarisAwal),
        marksAwal: @js([
            'sig1' => $posUnitAwal['sig1'] ?? $posAutoAwal['sig1'],
            'sig2' => $posUnitAwal['sig2'] ?? $posAutoAwal['sig2'],
            'stamp' => $posUnitAwal['stamp'] ?? $posAutoAwal['stamp'],
        ]),
        marksAuto: @js($posAutoAwal),
        ratios: @js([
            'sig1' => (float) ($posAutoAwal['sig1']['ratio'] ?? 1.75),
            'sig2' => (float) ($posAutoAwal['sig2']['ratio'] ?? 1.75),
            'stamp' => (float) ($posAutoAwal['stamp']['ratio'] ?? 1.0),
        ]),
    })" class="rt-grid-2 mt-4">

    {{-- KIRI: EDITOR BARIS PIHAK BERWENANG --}}
    <form method="POST" action="{{ route('workspace.pihak-berwenang.simpan') }}" data-admin-simpan="Pihak Berwenang" class="rt-card space-y-3" novalidate
          @submit="if (!baris.some(r => String(r.teks || '').trim() !== '')) { $event.preventDefault(); window.tampilPesan?.({ judul: 'Isi Pihak Berwenang', pesan: 'Isi minimal satu baris teks Pihak Berwenang sebelum menyimpan.', tombol: 'Mengerti' }); } else { const btn = $event.submitter; if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan…'; } }">
        @csrf
        <input type="hidden" name="unit" value="{{ $unitAktif }}">
        <input type="hidden" name="pihak_berwenang_baris_json" :value="JSON.stringify(baris)">

        <div class="rt-card-head" style="margin-bottom: 0;">
            <div>
                <h2 class="rt-card-title">Pihak berwenang — {{ $labelUnit }}</h2>
                <span class="text-xs text-ink-500">Tampil di bawah tanggal surat dan di atas tanda tangan pada seluruh dokumen, PDF, &amp; Word unit {{ $labelUnit }}.</span>
            </div>
            @if($pbKustom)
                <span class="fg-status berhasil">Kustom unit</span>
            @else
                <span class="fg-status menunggu">Bawaan unit</span>
            @endif
        </div>

        <div class="space-y-2">
            <template x-for="(pb, idx) in baris" :key="idx">
                <div class="rt-line-row">
                    <div class="flex items-center gap-2">
                        <input aria-label="Teks baris pihak berwenang unit" type="text"
                               x-model="pb.teks"
                               class="rt-input font-semibold"
                               placeholder="Contoh: PENGURUS KOMISARIAT / PANITIA PELAKSANA">
                        <div class="rt-line-move-btns">
                            <button type="button" @click="geserBaris(idx, -1)" :disabled="idx === 0" class="rt-mini-icon-btn" title="Naikkan baris" aria-label="Naikkan baris pihak berwenang">&uarr;</button>
                            <button type="button" @click="geserBaris(idx, 1)" :disabled="idx === baris.length - 1" class="rt-mini-icon-btn" title="Turunkan baris" aria-label="Turunkan baris pihak berwenang">&darr;</button>
                        </div>
                        <button type="button" @click="hapusBaris(idx)" class="rt-icon-x" title="Hapus baris" aria-label="Hapus baris pihak berwenang">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <label class="inline-flex items-center gap-1 text-ink-600 font-medium" title="Ukuran huruf (pt)">
                            <input aria-label="Ukuran huruf pihak berwenang (pt)" type="number"
                                   x-model.number="pb.ukuran" min="6" max="40" step="0.5" @wheel.prevent
                                   class="rt-input tabular-nums" style="width: 66px; padding: 5px 7px;">
                            <span>pt</span>
                        </label>
                        <input aria-label="Warna teks pihak berwenang" type="color"
                               x-model="pb.warna"
                               style="width: 34px; height: 32px; border: 1px solid var(--color-line-300); border-radius: 6px; padding: 1px; cursor: pointer;">
                        <button type="button" @click="pb.bold = !pb.bold" :class="pb.bold ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Tebal"><strong>B</strong></button>
                        <button type="button" @click="pb.italic = !pb.italic" :class="pb.italic ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Miring"><em>I</em></button>
                        <button type="button" @click="pb.underline = !pb.underline" :class="pb.underline ? 'rt-style-toggle aktif' : 'rt-style-toggle'" title="Garis bawah"><u>U</u></button>
                    </div>
                    {{-- Line & Paragraph Spacing ala Microsoft Word (1.0–3.0, Tepat/Minimal pt, Add/Remove Space Before & After Paragraph) --}}
                    <div class="pt-2 mt-1 border-t border-line-200 flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-semibold text-ink-700 shrink-0">Line &amp; Paragraph Spacing</span>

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
                                <span class="tabular-nums" x-text="labelLineSpacing(pb)"></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 12px; height: 12px; opacity: 0.7;">
                                    <path d="m6 9 6 6 6-6"/>
                                </svg>
                            </button>

                            <div x-show="openSpacingIdx === idx" x-cloak role="menu" class="rt-ls-menu">
                                <template x-for="mVal in [1.0, 1.15, 1.5, 2.0, 2.5, 3.0]" :key="mVal">
                                    <button type="button" role="menuitem"
                                            @click="pilihLineSpacingMult(pb, mVal)"
                                            :class="pb.line_spacing_mode === 'multiple' && Number(pb.line_spacing_mult) === mVal ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                        <span class="rt-ls-check" aria-hidden="true">
                                            <svg x-show="pb.line_spacing_mode === 'multiple' && Number(pb.line_spacing_mult) === mVal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                        </span>
                                        <span class="tabular-nums" x-text="Number.isInteger(mVal) ? mVal.toFixed(1) : String(mVal)"></span>
                                    </button>
                                </template>

                                <div class="rt-ls-sep"></div>
                                <div class="rt-ls-group-label">Line Spacing Options (pt)</div>
                                <button type="button" role="menuitem"
                                        @click="ubahLineSpacingMode(pb, 'auto'); openSpacingIdx = null"
                                        :class="pb.line_spacing_mode === 'auto' ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                    <span class="rt-ls-check" aria-hidden="true">
                                        <svg x-show="pb.line_spacing_mode === 'auto'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    </span>
                                    <span>Otomatis (1.05)</span>
                                </button>
                                <button type="button" role="menuitem"
                                        @click="ubahLineSpacingMode(pb, 'exact'); openSpacingIdx = null"
                                        :class="pb.line_spacing_mode === 'exact' ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                    <span class="rt-ls-check" aria-hidden="true">
                                        <svg x-show="pb.line_spacing_mode === 'exact'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    </span>
                                    <span>Tepat (pt)</span>
                                </button>
                                <button type="button" role="menuitem"
                                        @click="ubahLineSpacingMode(pb, 'at_least'); openSpacingIdx = null"
                                        :class="pb.line_spacing_mode === 'at_least' ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                    <span class="rt-ls-check" aria-hidden="true">
                                        <svg x-show="pb.line_spacing_mode === 'at_least'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    </span>
                                    <span>Minimal (pt)</span>
                                </button>

                                <div class="rt-ls-sep"></div>
                                <div class="rt-ls-group-label">Paragraph Spacing</div>
                                <button type="button" role="menuitem"
                                        @click="toggleSpaceBefore(pb)"
                                        :class="Number(pb.space_before_pt) > 0 ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                    <span class="rt-ls-check" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v6M9 7l3 3 3-3M5 14h14M5 18h14"/></svg>
                                    </span>
                                    <span x-text="Number(pb.space_before_pt) > 0 ? 'Remove Space Before Paragraph' : 'Add Space Before Paragraph'"></span>
                                </button>
                                <button type="button" role="menuitem"
                                        @click="toggleSpaceAfter(pb)"
                                        :class="Number(pb.space_after_pt) > 0 ? 'rt-ls-item aktif' : 'rt-ls-item'">
                                    <span class="rt-ls-check" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 6h14M5 10h14M12 14v6M9 17l3 3 3-3"/></svg>
                                    </span>
                                    <span x-text="Number(pb.space_after_pt) > 0 ? 'Remove Space After Paragraph' : 'Add Space After Paragraph'"></span>
                                </button>
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-1 text-ink-600 font-medium" x-show="pb.line_spacing_mode === 'exact' || pb.line_spacing_mode === 'at_least'" title="Tinggi spasi baris dalam satuan point (6–72 pt)">
                            <span>At</span>
                            <input aria-label="Nilai spasi vertikal pihak berwenang (pt)" type="number" step="0.5" min="6" max="72" :disabled="!(pb.line_spacing_mode === 'exact' || pb.line_spacing_mode === 'at_least')" :value="pb.line_spacing_pt" @wheel.prevent @input="onLineSpacingInput(pb, $event.target, false)" @change="onLineSpacingInput(pb, $event.target, true)" class="rt-input tabular-nums" style="width: 64px; padding: 4px 6px;">
                            <span>pt</span>
                        </label>
                        <label class="inline-flex items-center gap-1 text-ink-600 font-medium" title="Paragraph Spacing: jarak sebelum baris ini (pt)">
                            <span>Before</span>
                            <input aria-label="Paragraph Spacing Before pihak berwenang (pt)" type="number" step="0.5" min="0" max="36" x-model.number="pb.space_before_pt" @wheel.prevent class="rt-input tabular-nums" style="width: 58px; padding: 4px 6px;">
                            <span>pt</span>
                        </label>
                        <label class="inline-flex items-center gap-1 text-ink-600 font-medium" title="Paragraph Spacing: jarak sesudah baris ini (pt)">
                            <span>After</span>
                            <input aria-label="Paragraph Spacing After pihak berwenang (pt)" type="number" step="0.5" min="0" max="36" x-model.number="pb.space_after_pt" @wheel.prevent class="rt-input tabular-nums" style="width: 58px; padding: 4px 6px;">
                            <span>pt</span>
                        </label>
                    </div>
                </div>
            </template>
        </div>

        <button type="button" @click="tambahBaris()" class="rt-btn rt-btn-sm">+ Tambah baris</button>

        <div class="rt-form-footer">
            <div>
                @if($pbKustom)
                    <button type="button"
                            @click="window.tampilKonfirmasi({ judul: 'Kembalikan Pihak Berwenang', pesan: 'Kembalikan teks Pihak Berwenang unit {{ $labelUnit }} ke format bawaan?', tombol: 'Ya, Kembalikan', aksi: () => document.getElementById('formResetPihakBerwenang').submit() })"
                            class="rt-btn rt-btn-sm">
                        Kembalikan Bawaan
                    </button>
                @endif
            </div>
            <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Simpan Pihak Berwenang</button>
        </div>
    </form>

    {{-- KANAN: PRATINJAU INTERAKTIF & ATUR POSISI + UKURAN TANDA TANGAN & STEMPEL --}}
    <form method="POST" action="{{ route('workspace.posisi-ttd.simpan') }}" data-admin-simpan="Posisi Tanda Tangan & Stempel" class="rt-card space-y-3" novalidate
          @submit="const btn = $event.submitter; if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan…'; }">
        @csrf
        <input type="hidden" name="unit" value="{{ $unitAktif }}">
        <input type="hidden" name="posisi_ttd_json" :value="JSON.stringify(marks)">

        <div class="rt-card-head" style="margin-bottom: 0;">
            <div>
                <h2 class="rt-card-title">Pratinjau &amp; Atur Posisi TTD / Stempel</h2>
                <span class="text-xs text-ink-500">Seret langsung gambar TTD/Stempel atau tarik 4 sudutnya untuk memperbesar/memperkecil. Otomatis dipakai di seluruh surat unit {{ $labelUnit }}.</span>
            </div>
            @if($posKustom)
                <span class="fg-status berhasil">Posisi tersimpan</span>
            @else
                <span class="fg-status menunggu">Rata tengah otomatis</span>
            @endif
        </div>

        <div class="rt-kop-hint-bar">
            <span>Geser gambar di dalam kotak putus-putus, atau tarik kotak hijau di 4 sudut untuk ubah ukuran.</span>
            <span class="font-semibold text-hmi-800 tabular-nums" x-show="dragInfo" x-text="dragInfo"></span>
        </div>

        {{-- KANVAS SKALA 1:1 (LEBAR KONTEN LEGAL 17,59 CM — IDENTIK WORKSPACE & PDF) --}}
        <div class="rt-ttd-stage-wrap">
            <div class="rt-ttd-stage-viewport" x-ref="stageViewport" :style="'height:' + stageHeight + 'px'">
                <div class="rt-ttd-stage-paper" x-ref="stagePaper" :style="'transform:scale(' + stageScale + ')'">
                    <table style="width: 17.59cm; border-collapse: collapse; table-layout: fixed;">
                        <colgroup>
                            <col style="width: 9.8cm;">
                            <col style="width: 7.79cm;">
                        </colgroup>
                        <tr>
                            <td style="width: 9.8cm;"></td>
                            <td style="width: 7.79cm; vertical-align: top;">
                                <table style="width: 100%; border-collapse: collapse; margin-bottom: 6pt;">
                                    <tr>
                                        <td style="white-space: nowrap; padding-right: 4pt; width: 1%;">{{ $hf['kota'] ?? 'Kabupaten Bekasi' }},</td>
                                        <td style="border-bottom: 1px solid #000; padding-bottom: 1.5pt; white-space: nowrap;">{{ $hijriahHariIni['hari'] }} {{ $hijriahHariIni['bulan_nama'] }}</td>
                                        <td style="border-bottom: 1px solid #000; padding-bottom: 1.5pt; text-align: right; white-space: nowrap;">{{ $hijriahHariIni['tahun'] }} H</td>
                                    </tr>
                                    <tr>
                                        <td></td>
                                        <td style="padding-top: 2pt; white-space: nowrap;">{{ now()->translatedFormat('j F') }}</td>
                                        <td style="padding-top: 2pt; text-align: right; white-space: nowrap;">{{ now()->format('Y') }} M</td>
                                    </tr>
                                </table>
                                <div style="margin: 4pt 0 4pt;">
                                    <template x-for="(pb, idx) in baris" :key="'prv-' + idx">
                                        <p x-show="String(pb.teks || '').trim() !== ''" :style="gayaBaris(pb)" x-text="pb.teks"></p>
                                    </template>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            {{-- KOTAK TTD 1 (KIRI — LEBAR 9,8 CM × TINGGI 2,2 CM) --}}
                            <td style="width: 9.8cm; vertical-align: top; padding-right: 0.2cm;">
                                <div class="rt-ttd-sign-box">
                                    <span class="rt-ttd-sign-box-label">Kotak TTD 1 (2,2 cm)</span>
                                    <div class="rt-ttd-mark is-sig"
                                         :class="{ aktif: aktifMark === 'sig1', dragging: dragState && dragState.k === 'sig1' }"
                                         :style="markStyle('sig1')"
                                         @pointerdown="startDrag($event, 'sig1', null)"
                                         title="Seret untuk memindahkan TTD 1, tarik sudut untuk ubah ukuran">
                                        @if(! empty($p1Prv['ttd_base64']))
                                            <img src="{{ $p1Prv['ttd_base64'] }}" alt="TTD 1" @load="updateRatio('sig1', $event.target)">
                                        @else
                                            <div class="rt-ttd-placeholder" :style="placeholderStyle('sig1')">TTD 1<br>(belum diunggah)</div>
                                        @endif
                                        <span class="rt-ttd-corner" data-corner="nw" @pointerdown.stop="startDrag($event, 'sig1', 'nw')"></span>
                                        <span class="rt-ttd-corner" data-corner="ne" @pointerdown.stop="startDrag($event, 'sig1', 'ne')"></span>
                                        <span class="rt-ttd-corner" data-corner="sw" @pointerdown.stop="startDrag($event, 'sig1', 'sw')"></span>
                                        <span class="rt-ttd-corner" data-corner="se" @pointerdown.stop="startDrag($event, 'sig1', 'se')"></span>
                                    </div>
                                </div>
                            </td>

                            {{-- KOTAK TTD 2 & STEMPEL (KANAN — LEBAR 7,79 CM × TINGGI 2,2 CM) --}}
                            <td style="width: 7.79cm; vertical-align: top;">
                                <div class="rt-ttd-sign-box">
                                    <span class="rt-ttd-sign-box-label">Kotak TTD 2 &amp; Stempel</span>
                                    <div class="rt-ttd-mark is-sig"
                                         :class="{ aktif: aktifMark === 'sig2', dragging: dragState && dragState.k === 'sig2' }"
                                         :style="markStyle('sig2')"
                                         @pointerdown="startDrag($event, 'sig2', null)"
                                         title="Seret untuk memindahkan TTD 2, tarik sudut untuk ubah ukuran">
                                        @if(! empty($p2Prv['ttd_base64']))
                                            <img src="{{ $p2Prv['ttd_base64'] }}" alt="TTD 2" @load="updateRatio('sig2', $event.target)">
                                        @else
                                            <div class="rt-ttd-placeholder" :style="placeholderStyle('sig2')">TTD 2<br>(belum diunggah)</div>
                                        @endif
                                        <span class="rt-ttd-corner" data-corner="nw" @pointerdown.stop="startDrag($event, 'sig2', 'nw')"></span>
                                        <span class="rt-ttd-corner" data-corner="ne" @pointerdown.stop="startDrag($event, 'sig2', 'ne')"></span>
                                        <span class="rt-ttd-corner" data-corner="sw" @pointerdown.stop="startDrag($event, 'sig2', 'sw')"></span>
                                        <span class="rt-ttd-corner" data-corner="se" @pointerdown.stop="startDrag($event, 'sig2', 'se')"></span>
                                    </div>

                                    <div class="rt-ttd-mark is-stamp"
                                         :class="{ aktif: aktifMark === 'stamp', dragging: dragState && dragState.k === 'stamp' }"
                                         :style="markStyle('stamp')"
                                         @pointerdown="startDrag($event, 'stamp', null)"
                                         title="Seret untuk memindahkan Stempel, tarik sudut untuk ubah ukuran">
                                        @if(! empty($stempelPrv))
                                            <img src="{{ $stempelPrv }}" alt="Stempel Unit" @load="updateRatio('stamp', $event.target)">
                                        @else
                                            <div class="rt-ttd-placeholder" :style="placeholderStyle('stamp')">Stempel<br>(di tab Kop Surat)</div>
                                        @endif
                                        <span class="rt-ttd-corner" data-corner="nw" @pointerdown.stop="startDrag($event, 'stamp', 'nw')"></span>
                                        <span class="rt-ttd-corner" data-corner="ne" @pointerdown.stop="startDrag($event, 'stamp', 'ne')"></span>
                                        <span class="rt-ttd-corner" data-corner="sw" @pointerdown.stop="startDrag($event, 'stamp', 'sw')"></span>
                                        <span class="rt-ttd-corner" data-corner="se" @pointerdown.stop="startDrag($event, 'stamp', 'se')"></span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-top: 4pt; vertical-align: top;">
                                <div style="font-weight: bold; text-decoration: underline;">{{ $p1Prv['nama'] }}</div>
                                <div>{{ $p1Prv['jabatan'] }}</div>
                            </td>
                            <td style="padding-top: 4pt; vertical-align: top;">
                                <div style="font-weight: bold; text-decoration: underline;">{{ $p2Prv['nama'] }}</div>
                                <div>{{ $p2Prv['jabatan'] }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- KONTROL PRESISI KOORDINAT & UKURAN (CM) --}}
        <div class="space-y-2.5 pt-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="rt-ttd-pill-tabs" role="tablist" aria-label="Pilih elemen yang diatur">
                    <button type="button" @click="aktifMark = 'sig1'" :class="aktifMark === 'sig1' ? 'rt-ttd-pill-tab aktif' : 'rt-ttd-pill-tab'">TTD 1 ({{ \Illuminate\Support\Str::limit($p1Prv['nama'] ?? 'Kiri', 14) }})</button>
                    <button type="button" @click="aktifMark = 'sig2'" :class="aktifMark === 'sig2' ? 'rt-ttd-pill-tab aktif' : 'rt-ttd-pill-tab'">TTD 2 ({{ \Illuminate\Support\Str::limit($p2Prv['nama'] ?? 'Kanan', 14) }})</button>
                    <button type="button" @click="aktifMark = 'stamp'" :class="aktifMark === 'stamp' ? 'rt-ttd-pill-tab aktif' : 'rt-ttd-pill-tab'">Stempel Unit</button>
                </div>
                <button type="button" @click="pusatkanSemua()" class="rt-btn rt-btn-sm" title="Letakkan TTD 1, TTD 2, dan Stempel tepat di tengah kotak">
                    Pusatkan di Tengah Kotak
                </button>
            </div>

            <div class="rt-ttd-coord-grid">
                <label>
                    <span>Posisi Kiri / X (cm)</span>
                    <input type="number" step="0.1" min="-6" max="14" @wheel.prevent
                           :value="marks[aktifMark].x"
                           @input="ubahKoord(aktifMark, 'x', $event.target.value)"
                           class="rt-input tabular-nums">
                </label>
                <label>
                    <span>Posisi Atas / Y (cm)</span>
                    <input type="number" step="0.1" min="-4" max="6" @wheel.prevent
                           :value="marks[aktifMark].y"
                           @input="ubahKoord(aktifMark, 'y', $event.target.value)"
                           class="rt-input tabular-nums">
                </label>
                <label>
                    <span>Lebar Gambar (cm)</span>
                    <input type="number" step="0.1" min="0.8" max="12" @wheel.prevent
                           :value="marks[aktifMark].w"
                           @input="ubahKoord(aktifMark, 'w', $event.target.value)"
                           class="rt-input tabular-nums">
                </label>
            </div>
        </div>

        <div class="rt-form-footer">
            <div>
                @if($posKustom)
                    <button type="button"
                            @click="window.tampilKonfirmasi({ judul: 'Kembalikan Posisi TTD & Stempel', pesan: 'Kembalikan posisi tanda tangan dan stempel unit {{ $labelUnit }} ke posisi rata tengah otomatis?', tombol: 'Ya, Kembalikan', aksi: () => document.getElementById('formResetPosisiTtd').submit() })"
                            class="rt-btn rt-btn-sm">
                        Kembalikan Bawaan
                    </button>
                @endif
            </div>
            <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Simpan Posisi TTD &amp; Stempel</button>
        </div>
    </form>

    <form id="formResetPihakBerwenang" method="POST" action="{{ route('workspace.pihak-berwenang.reset') }}" class="hidden">
        @csrf
        <input type="hidden" name="unit" value="{{ $unitAktif }}">
    </form>
    <form id="formResetPosisiTtd" method="POST" action="{{ route('workspace.posisi-ttd.reset') }}" class="hidden">
        @csrf
        <input type="hidden" name="unit" value="{{ $unitAktif }}">
    </form>
</div>
