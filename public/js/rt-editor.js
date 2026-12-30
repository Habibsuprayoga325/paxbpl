// Kontroler Utama Workspace Editor Ruang Tulis — Terhubung Penuh ke Laravel PA x BPL
(() => {
  const payloadEl = document.getElementById('rtPayloadData');
  if (!payloadEl) return;

  const payload = JSON.parse(payloadEl.textContent || '{}');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const $ = s => document.querySelector(s);
  const F = window.RTFormatter;
  const doc = payload.doc;
  const settings = payload.settings;
  const routes = payload.routes;
  
  const editor = $('#editor');
  const mf = $('#metaForm');
  const previewBox = $('#preview');
  let saveTimer = null, previewTimer = null, currentScale = 1, fmtBefore = null;

  // ---------- Toast, Overlay Loading Pemblokir Layar, & Dialog Konfirmasi Sistem (NOL Chrome alert/confirm) ----------
  let loadingCount = 0;
  let loadingAutoTimer = null;
  function showLoading(pesan = 'Memproses permintaan…', sub = 'Mohon tunggu sebentar, jangan menutup halaman atau mengklik tombol lain.', opsi = {}) {
    const ov = $('#pabplLoadingOverlay');
    if (!ov) return;
    loadingCount += 1;
    clearTimeout(loadingAutoTimer);
    const jEl = $('#pabplLoadingJudul');
    const sEl = $('#pabplLoadingSub');
    if (jEl) jEl.textContent = String(pesan || 'Memproses permintaan…');
    if (sEl) sEl.textContent = String(sub || 'Mohon tunggu sebentar, jangan menutup halaman atau mengklik tombol lain.');
    ov.hidden = false;
    if (document.activeElement && typeof document.activeElement.blur === 'function') {
      document.activeElement.blur();
    }
    ov.focus({ preventScroll: true });
    if (opsi && Number(opsi.autoTutupMs) > 0) {
      loadingAutoTimer = setTimeout(() => hideLoading(true), Number(opsi.autoTutupMs));
    }
  }
  function hideLoading(paksa = false) {
    clearTimeout(loadingAutoTimer);
    loadingAutoTimer = null;
    loadingCount = paksa ? 0 : Math.max(0, loadingCount - 1);
    if (loadingCount > 0) return;
    const ov = $('#pabplLoadingOverlay');
    if (ov) ov.hidden = true;
  }
  window.tampilMemuat = showLoading;
  window.tutupMemuat = hideLoading;
  document.addEventListener('keydown', ev => {
    if (loadingCount > 0) {
      ev.preventDefault();
      ev.stopPropagation();
    }
  }, true);
  window.addEventListener('pageshow', () => hideLoading(true));

  function toast(msg) {
    const t = $('#toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => t.classList.remove('show'), 3500);
  }

  function askConfirm({ judul = 'Konfirmasi Tindakan', pesan = '', tombol = 'Ya, Lanjutkan', batal = 'Batal', alt = '', jenis = 'utama' }) {
    return new Promise(resolve => {
      const back = $('#sysConfirmModal');
      $('#sysConfirmBar').className = 'sys-dialog-bar' + (jenis === 'bahaya' ? ' bahaya' : '');
      $('#sysConfirmTitle').textContent = judul;
      $('#sysConfirmMsg').textContent = pesan;
      const btnOk = $('#sysConfirmOk');
      const btnCancel = $('#sysConfirmCancel');
      const btnAlt = $('#sysConfirmAlt');
      btnOk.textContent = tombol;
      btnCancel.textContent = batal;
      if (btnAlt) {
        btnAlt.hidden = !alt;
        if (alt) btnAlt.textContent = alt;
      }
      btnOk.className = 'btn ' + (jenis === 'bahaya' ? 'btn-danger' : 'btn-primary');
      if (jenis === 'bahaya') {
        btnOk.style.background = '#c62828';
        btnOk.style.borderColor = '#c62828';
        btnOk.style.color = '#fff';
      } else {
        btnOk.style.background = '';
        btnOk.style.borderColor = '';
        btnOk.style.color = '';
      }
      const close = val => {
        back.classList.remove('open');
        btnOk.onclick = null;
        btnCancel.onclick = null;
        if (btnAlt) btnAlt.onclick = null;
        back.onclick = null;
        resolve(val);
      };
      btnOk.onclick = () => close(true);
      btnCancel.onclick = () => close(false);
      if (btnAlt) btnAlt.onclick = () => close('alt');
      back.onclick = e => { if (e.target === back) close(false); };
      back.classList.add('open');
      btnOk.focus();
    });
  }

  function requiresNomor() {
    return doc.sumber_tipe !== 'template'
      && doc.jenis !== 'sk_kelulusan'
      && doc.sumber_tipe !== 'sk_kelulusan'
      && !doc.nomorOpsional;
  }

  function hasValidNomor() {
    const n = String(doc.nomor || '').trim();
    return n !== '' && n !== '-' && !/belum/i.test(n);
  }

  async function alertNomorWajib() {
    setSaveState('error', 'Nomor belum diambil');
    const bukaData = await askConfirm({
      judul: 'Nomor Surat Belum Ditentukan',
      pesan: 'Dokumen belum dapat disimpan karena Nomor Surat masih kosong. Klik "Buka Data Surat" lalu tekan tombol "Ambil nomor" untuk mengambil nomor surat resmi terlebih dahulu.',
      tombol: 'Buka Data Surat',
      batal: 'Tutup',
      jenis: 'bahaya',
    });
    if (bukaData) openData('nomor');
    return false;
  }

  function requiresLampiranGambar() {
    return doc.jenis === 'berita_acara' && doc.sumber_tipe !== 'template';
  }

  function hasLampiranGambar() {
    if (!doc.lampiranOn) return false;
    const teks = String(doc.lampiranIsi || '');
    const imgs = doc.images || {};
    const re = /\[gambar\s*:[^\]]*\]/gi;
    let m;
    while ((m = re.exec(teks)) !== null) {
      const raw = m[0].replace(/^\[gambar\s*:?|\]$/gi, '');
      const segs = raw.split('|').map(x => x.trim()).slice(1);
      for (const seg of segs) {
        if (!seg || /^(bingkai|garis|lebar|x|y)\s*:/i.test(seg)) continue;
        const src = String((imgs[seg] && imgs[seg].data) || '');
        if (/^(\/workspace\/aset\/\d+(\?trim=1)?|data:image\/)/i.test(src)) return true;
      }
    }
    return false;
  }

  async function alertLampiranGambarWajib() {
    setSaveState('error', 'Lampiran wajib ada gambar');
    const bukaLamp = await askConfirm({
      judul: 'Gambar Lampiran Wajib Diisi',
      pesan: 'Khusus surat Berita Acara, halaman Lampiran wajib memuat minimal 1 gambar dokumentasi sebelum dapat disimpan. Buka tab "Lampiran (Edit Bebas)" lalu klik ikon Sisipkan Gambar.',
      tombol: 'Buka Tab Lampiran',
      batal: 'Tutup',
      jenis: 'bahaya',
    });
    if (bukaLamp === true) {
      switchPane('lampiran');
      editor.focus();
    }
    return false;
  }

  // ---------- Simpan Otomatis ke Laravel (PostgreSQL + Sinkronisasi PDF 1:1) ----------
  const FONT_TO_CODE = {
    'Tahoma': 'tahoma',
    'Bookman Old Style': 'bookman',
    'Georgia': 'serif',
    'Times New Roman': 'times',
    'Arial': 'arial',
    'Calibri': 'calibri',
  };
  const PAPER_TO_CODE = { Legal: 'legal', A4: 'a4', F4: 'folio' };

  function buildKontenPayload() {
    const f = doc.format || {};
    const rendered = F.renderInnerParts(doc, settings, { plain: true });
    const paperCode = PAPER_TO_CODE[f.paper] || 'legal';
    const fontCode = FONT_TO_CODE[f.font] || f.font_code || 'tahoma';
    const N = settings.numbering || {};

    return {
      nomor: doc.nomor || '',
      kode_instansi: doc.tujuan || 'internal',
      perihal: doc.perihal || '',
      perihal_underline: doc.perihalUnderline !== false,
      tentang: doc.useTentang ? (doc.perihal || '') : '',
      kepada: doc.kepada || '',
      judul_dokumen: doc.judul || '',
      tempat_tetap: doc.tempat || '',
      tanggal_iso: doc.tanggal || F.todayIso(),
      tanggal_hijriah: F.tanggalH(doc.tanggal, N.hijriOffset) || '',
      tanggal_masehi: doc.tanggal ? (F.tanggal(doc.tanggal) + ' M') : '',
      penanda_tangan_nama: (doc.ttd && doc.ttd.nama) || '',
      baris_lampiran: doc.lampiran || '-',
      lampiran_ket: doc.lampiran || '-',
      body_text: doc.body || '',
      lampiran_text: doc.lampiranIsi || '',
      lampiran_on: Boolean(doc.lampiranOn),
      lampiran_fill: doc.lampiranFill || [],
      salam_gap: Number.isFinite(Number(doc.salamGap)) ? Math.max(0, Math.min(8, Math.round(Number(doc.salamGap) * 2) / 2)) : 5,
      rt_sign_layout: (settings.template && settings.template.signLayout) ? {
        rightStart: Math.max(4, Math.min(16, Math.round(Number(settings.template.signLayout.rightStart || 9.8) * 100) / 100)),
        leftIndent: Math.max(0, Math.min(8, Math.round(Number(settings.template.signLayout.leftIndent || 0) * 100) / 100)),
        gap: Math.max(1, Math.min(5, Math.round(Number(settings.template.signLayout.gap || 2.2) * 100) / 100)),
      } : {},
      rt_spacing: (settings.template && settings.template.spacing) ? {
        bismKop: Math.max(0, Math.min(36, Math.round(Number(settings.template.spacing.bismKop ?? 2) * 2) / 2)),
        judulBism: Math.max(0, Math.min(36, Math.round(Number(settings.template.spacing.judulBism ?? 0) * 2) / 2)),
        nomorJudul: Math.max(0, Math.min(36, Math.round(Number(settings.template.spacing.nomorJudul ?? 4) * 2) / 2)),
        tentangNomor: Math.max(0, Math.min(36, Math.round(Number(settings.template.spacing.tentangNomor ?? 6) * 2) / 2)),
        garisTentang: Math.max(0, Math.min(36, Math.round(Number(settings.template.spacing.garisTentang ?? 6) * 2) / 2)),
        isiGaris: Math.max(0, Math.min(36, Math.round(Number(settings.template.spacing.isiGaris ?? 6) * 2) / 2)),
        isiNomor: Math.max(0, Math.min(36, Math.round(Number(settings.template.spacing.isiNomor ?? 14) * 2) / 2)),
      } : {},
      rt_style: doc.style || {},
      rt_marks: doc.marks || {},
      rt_images: doc.images || {},
      pihak_berwenang_baris: (doc.authorityCustom && Array.isArray(doc.authority))
        ? doc.authority
            .filter(r => r && String(r.text || '').trim() !== '')
            .map(r => ({
              teks: String(r.text || '').trim(),
              ukuran: Number(r.size) > 0 ? Number(r.size) : 11,
              warna: /^#[0-9a-fA-F]{6}$/.test(String(r.color || '')) ? String(r.color) : '#000000',
              bold: r.bold !== false,
              italic: !!r.italic,
              underline: !!r.underline,
              line_spacing_mode: r.lineSpacingMode || r.line_spacing_mode || 'auto',
              line_spacing_mult: Number(r.lineSpacingMult ?? r.line_spacing_mult ?? 0) || 0,
              line_spacing_pt: Number(r.lineSpacingPt ?? r.line_spacing_pt ?? 0) || 0,
              space_before_pt: Number(r.spaceBeforePt ?? r.space_before_pt ?? 0) || 0,
              space_after_pt: Number(r.spaceAfterPt ?? r.space_after_pt ?? 0) || 0,
            }))
        : [],
      sumber_terhubung: doc.sumber_terhubung || null,
      body_html: rendered.bodyInner,
      lampiran_html: rendered.lampInner,
      layout: {
        paper_size: paperCode,
        orientation: 'portrait',
        font_family: fontCode,
        font_size: Number(f.size) || 11,
        judul_size: Number(f.chapterSize) || 13,
        line_height: Number(f.line) || 1.15,
        align: f.align || 'justify',
        indent_cm: Number(f.indent) || 0,
        gap_pt: Number.isFinite(Number(f.gap)) ? Number(f.gap) : 6,
        margin_top: Math.round((Number(f.top) || 1.8) * 100) / 10,
        margin_right: Math.round((Number(f.right) || 2.0) * 100) / 10,
        margin_bottom: Math.round((Number(f.bottom) || 1.8) * 100) / 10,
        margin_left: Math.round((Number(f.left) || 2.0) * 100) / 10,
        gutter: 0,
        gutter_pos: 'left',
        margin_unit: 'mm',
        kop_tipe: doc.unit || 'bpl',
      },
    };
  }

  function setSaveState(state, text) {
    const el = $('#saveState');
    if (!el) return;
    el.classList.toggle('saving', state === 'saving');
    el.classList.toggle('unsaved', state === 'unsaved');
    el.classList.toggle('error', state === 'error');
    el.querySelector('span').textContent = text || (state === 'saving' ? 'Menyimpan…' : state === 'unsaved' ? 'Belum disimpan' : state === 'error' ? 'Gagal simpan' : 'Tersimpan');
  }

  let saveInFlight = Promise.resolve();
  let hasPendingDirty = false;
  let hasUnsavedManual = false;

  function hasUnsavedChanges() {
    return Boolean(hasUnsavedManual || hasPendingDirty || saveTimer);
  }

  function markDirty() {
    hasPendingDirty = true;
    hasUnsavedManual = true;
    clearTimeout(saveTimer);
    if (requiresNomor() && !hasValidNomor()) {
      setSaveState('error', 'Ambil nomor di Data Surat');
      return;
    }
    if (requiresLampiranGambar() && !hasLampiranGambar()) {
      setSaveState('error', 'Lampiran wajib ada gambar');
      return;
    }
    setSaveState('unsaved', 'Belum disimpan');
    saveTimer = setTimeout(() => saveNow(false), 900);
  }

  function saveNow(manual = false, extraFlags = {}) {
    clearTimeout(saveTimer);
    saveTimer = null;
    const isExplicitSave = Boolean(manual || extraFlags.lampirkan || extraFlags.terbitkan_mandat || extraFlags.sinkron_pdf);
    if (requiresNomor() && !hasValidNomor()) {
      hasPendingDirty = true;
      hasUnsavedManual = true;
      if (manual || extraFlags.lampirkan || extraFlags.terbitkan_mandat) {
        return alertNomorWajib().then(() => null);
      }
      setSaveState('error', 'Ambil nomor di Data Surat');
      return Promise.resolve(null);
    }
    if (requiresLampiranGambar() && !hasLampiranGambar()) {
      hasPendingDirty = true;
      hasUnsavedManual = true;
      if (manual || extraFlags.lampirkan || extraFlags.terbitkan_mandat || extraFlags.sinkron_pdf) {
        return alertLampiranGambarWajib().then(() => null);
      }
      setSaveState('error', 'Lampiran wajib ada gambar');
      return Promise.resolve(null);
    }
    hasPendingDirty = false;
    const run = async () => {
      setSaveState('saving', extraFlags.lampirkan || extraFlags.terbitkan_mandat ? 'Membuat PDF…' : (isExplicitSave ? 'Menyimpan…' : 'Menyimpan draf…'));
      try {
        const res = await fetch(routes.simpan, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
          },
          body: JSON.stringify(Object.assign({
            sumber_tipe: doc.sumber_tipe,
            sumber_id: doc.sumber_id,
            judul_workspace: doc.title || doc.perihal || doc.typeLabel,
            kembali: routes.kembali || '',
            konten_json: JSON.stringify(buildKontenPayload()),
          }, extraFlags)),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          if (res.status === 422 && data.kode === 'nomor_kosong') {
            hasPendingDirty = true;
            hasUnsavedManual = true;
            if (manual || extraFlags.lampirkan || extraFlags.terbitkan_mandat) {
              await alertNomorWajib();
            } else {
              setSaveState('error', 'Ambil nomor di Data Surat');
            }
            return null;
          }
          if (res.status === 422 && data.kode === 'lampiran_gambar_kosong') {
            hasPendingDirty = true;
            hasUnsavedManual = true;
            if (manual || extraFlags.lampirkan || extraFlags.terbitkan_mandat || extraFlags.sinkron_pdf) {
              await alertLampiranGambarWajib();
            } else {
              setSaveState('error', 'Lampiran wajib ada gambar');
            }
            return null;
          }
          throw new Error(data.message || ('HTTP ' + res.status));
        }
        if (isExplicitSave) {
          hasUnsavedManual = false;
          setSaveState('saved', 'Tersimpan');
        } else {
          setSaveState('unsaved', 'Belum disimpan');
        }
        if (manual) toast(data.pesan || 'Surat tersimpan ke server');
        return data;
      } catch (err) {
        hasPendingDirty = true;
        setSaveState('error', 'Gagal menyimpan');
        if (manual) toast('Gagal menyimpan surat: ' + err.message);
        return null;
      }
    };
    const next = saveInFlight.then(run, run);
    saveInFlight = next.catch(() => null);
    return next;
  }

  window.addEventListener('beforeunload', e => {
    if (hasUnsavedChanges()) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  function schedulePreview() {
    clearTimeout(previewTimer);
    previewTimer = setTimeout(() => { renderPreview(); renderChecklist(); }, 180);
  }

  // ---------- Checklist Kelengkapan Data Surat ----------
  function checklistItems() {
    const items = [];
    if (requiresNomor()) {
      items.push({ label: 'Nomor surat sudah diambil', ok: Boolean((doc.nomor || '').trim()) });
    }
    items.push(
      { label: 'Tanggal & tempat surat terisi', ok: Boolean((doc.tanggal || '').trim() && (doc.tempat || '').trim()) },
      { label: doc.useTentang ? 'Pokok keputusan (Tentang) terisi' : 'Perihal surat terisi', ok: Boolean((doc.perihal || '').trim()) && !/\.{3,}/.test(doc.perihal || '') },
    );
    if (doc.layout !== 'naskah') {
      items.push({ label: 'Tujuan (Kepada Yth.) terisi', ok: Boolean((doc.kepada || '').trim()) && !/\.{3,}/.test(doc.kepada || '') });
    }
    const cleanBody = (doc.body || '').trim();
    items.push({ label: 'Isi surat tidak ada titik-titik kosong (...)', ok: cleanBody.length > 0 && !/\.{3,}/.test(cleanBody) });
    if (requiresLampiranGambar()) {
      items.push({ label: 'Lampiran memuat minimal 1 gambar dokumentasi', ok: hasLampiranGambar() });
    }
    if (doc.lampiranOn && !doc.lampiranBebas) {
      const slots = F.lampSlots(doc.lampiranIsi, doc.lampiranFill || []).labels;
      const kosong = slots.filter((_, i) => !String((doc.lampiranFill || [])[i] || '').trim()).length;
      if (slots.length) items.push({ label: `Semua ${slots.length} bagian lampiran diisi`, ok: kosong === 0 });
    }
    return items;
  }

  function renderChecklist() {
    const items = checklistItems();
    $('#checklist').innerHTML = items.map(i => `<li class="${i.ok ? 'ok' : ''}">${i.ok ? '✓' : '○'} ${F.escapeHtml(i.label)}</li>`).join('');
    const todo = items.filter(i => !i.ok).length;
    const b = $('#dataBadge');
    b.hidden = !todo;
    b.textContent = todo;
    b.title = todo ? `${todo} bagian belum lengkap` : '';
  }

  // ---------- Data Surat Modal ----------
  function fillMeta() {
    const e = mf.elements;
    e.nomor.value = doc.nomor || '';
    e.nomor.placeholder = requiresNomor() ? 'Belum bernomor (draf)' : 'Opsional — boleh dikosongkan';
    e.tempat.value = doc.tempat || '';
    e.tanggal.value = doc.tanggal || '';
    e.perihal.value = doc.perihal || '';
    e.perihal2.value = doc.perihal || '';
    e.kepada.value = doc.kepada || '';
    e.judul.value = doc.judul || '';
    if (e.pihak_berwenang) {
      e.pihak_berwenang.value = Array.isArray(doc.authority)
        ? doc.authority.map(r => String(r.text || '').trim()).filter(Boolean).join('\n')
        : '';
    }
    e.tujuan.value = doc.tujuan === 'eksternal' ? 'eksternal' : 'internal';
    document.querySelectorAll('[data-layout]').forEach(g => { g.hidden = g.dataset.layout !== (doc.layout || 'surat'); });
    $('#typeChip').textContent = doc.typeLabel || '';
    $('#unitChip').textContent = doc.unitLabel || '';
    $('#babLabel').textContent = 'ISI ' + (doc.typeLabel || 'SURAT').toUpperCase();
    const N = settings.numbering || {};
    if (e.perihal_underline) e.perihal_underline.checked = doc.perihalUnderline !== false;
    e.tujuan.options[0].textContent = `Internal (${N.internal || 'A'})`;
    e.tujuan.options[1].textContent = `Eksternal (${N.external || 'B'})`;
    $('#lblPerihal2').textContent = doc.useTentang ? 'Tentang (pokok keputusan, dicetak)' : 'Perihal (untuk daftar, tidak dicetak)';
    const anyMark = ['sig1', 'sig2', 'stamp'].some(k => F.markOf(doc, k).on);
    $('[data-mark-reset]').hidden = !anyMark;
    renderNomorHint();
  }

  function renderNomorHint() {
    const N = settings.numbering || {};
    const sample = F.nomor(N.pattern, {
      urut: 'urut',
      kode: doc.kode,
      instansi: doc.tujuan === 'eksternal' ? (N.external || 'B') : (N.internal || 'A'),
      unit: (settings.kop || {}).unit || '',
      iso: doc.tanggal,
      digits: N.digits || 3,
      hijriOffset: N.hijriOffset || 0,
    }).replace('urut', '…');
    $('#nomorHint').innerHTML = doc.nomor
      ? 'Surat sudah bernomor.'
      : (!requiresNomor()
        ? `Opsional untuk SK Kelulusan LK I (boleh langsung disimpan tanpa nomor, atau ambil nomor otomatis: <code>${F.escapeHtml(sample)}</code>).`
        : `Contoh: <code>${F.escapeHtml(sample)}</code>`);
    $('#btnNomor').textContent = doc.nomor ? 'Nomor baru' : 'Ambil nomor';
    $('#btnNomor').classList.toggle('btn-primary', !doc.nomor && requiresNomor());
  }

  function openData(focusName) {
    fillMeta();
    const selMateri = $('#mMateriLk1');
    if (selMateri) {
      const st = doc.sumber_terhubung || {};
      selMateri.value = (st.tipe === 'materi_konsep_lk1' && st.pengajuan_id && st.materi_key)
        ? `${st.pengajuan_id}:${st.materi_key}`
        : '';
    }
    renderChecklist();
    $('#dataModal').classList.add('open');
    const el = focusName && mf.elements[focusName];
    const target = (el && !el.closest('[hidden]')) ? el : mf.querySelector('input:not([type=hidden])');
    if (target) target.focus();
  }

  const selMateriLk1 = $('#mMateriLk1');
  if (selMateriLk1) {
    selMateriLk1.addEventListener('change', () => {
      const val = String(selMateriLk1.value || '').trim();
      if (!val) return;
      const list = Array.isArray(payload.materiKonsepLk1) ? payload.materiKonsepLk1 : [];
      const found = list.find(m => `${m.pengajuan_id}:${m.key}` === val);
      if (!found) return;
      doc.lampiranOn = true;
      doc.lampiran = found.baris_lampiran || '1 (Satu) Berkas Kerangka Acuan Materi';
      doc.lampiranIsi = found.lampiran_text || '';
      doc.lampiranFill = [];
      if (!doc.perihal || doc.perihal === 'Undangan Kegiatan') {
        doc.perihal = found.perihal || doc.perihal;
        if (mf.elements.perihal) mf.elements.perihal.value = doc.perihal;
      }
      doc.sumber_terhubung = {
        tipe: 'materi_konsep_lk1',
        pengajuan_id: Number(found.pengajuan_id),
        materi_key: String(found.key),
        judul: String(found.judul || ''),
        kategori: String(found.kategori || 'wajib'),
        label: 'Materi LK I: ' + String(found.judul || ''),
      };
      markDirty();
      updateLampBtn();
      renderPreview();
      toast('Lampiran materi "' + found.judul + '" disinkronkan dari Konsep Pelaksanaan LK I.');
    });
  }

  $('#btnData').addEventListener('click', () => openData());
  $('#dataModal').addEventListener('click', e => {
    if (e.target.id === 'dataModal' || e.target.closest('[data-close]')) $('#dataModal').classList.remove('open');
  });

  mf.addEventListener('input', e => {
    const el = e.target, k = el.name, v = el.value;
    if (!k) return;
    if (k === 'perihal_underline') {
      doc.perihalUnderline = Boolean(el.checked);
    } else if (k === 'perihal' || k === 'perihal2') {
      if (!doc.title || doc.title === doc.perihal) {
        doc.title = v.replace(/\n/g, ' ');
        $('#docTitle').value = doc.title;
      }
      doc.perihal = v;
      mf.elements[k === 'perihal' ? 'perihal2' : 'perihal'].value = v;
    } else if (k === 'nomor') {
      doc.nomor = v.trim();
      renderNomorHint();
    } else if (k === 'pihak_berwenang') {
      const prev = Array.isArray(doc.authority) ? doc.authority : [];
      const lines = String(v || '').replace(/\r/g, '').split('\n').map(s => s.trim()).filter(Boolean);
      if (lines.length === 0) {
        doc.authorityCustom = false;
        doc.authority = Array.isArray(doc.authorityDefault) ? JSON.parse(JSON.stringify(doc.authorityDefault)) : [];
      } else {
        doc.authorityCustom = true;
        doc.authority = lines.map((text, idx) => {
          const ref = prev[idx] || prev[prev.length - 1] || {};
          return {
            text,
            size: Number(ref.size) > 0 ? Number(ref.size) : 0,
            color: ref.color || '#000000',
            bold: ref.bold !== false,
            italic: !!ref.italic,
            underline: !!ref.underline,
            lineSpacingMode: ref.lineSpacingMode || 'auto',
            lineSpacingMult: Number(ref.lineSpacingMult || 0),
            lineSpacingPt: Number(ref.lineSpacingPt || 0),
            spaceBeforePt: Number(ref.spaceBeforePt || 0),
            spaceAfterPt: Number(ref.spaceAfterPt || 0),
          };
        });
      }
    } else if (['tempat', 'tanggal', 'kepada', 'judul', 'tujuan'].includes(k)) {
      doc[k] = v;
    } else return;
    if (k === 'tanggal' || k === 'tujuan') renderNomorHint();
    markDirty();
    schedulePreview();
  });
  mf.addEventListener('submit', e => e.preventDefault());

  $('#btnNomor').onclick = async () => {
    if (!doc.tanggal) return toast('Isi tanggal surat dulu');
    if (doc.nomor) {
      const ya = await askConfirm({
        judul: 'Ambil Nomor Surat Baru',
        pesan: `Surat ini sudah bernomor ${doc.nomor}. Ambil nomor urut baru? Nomor lama tidak dipakai lagi.`,
        tombol: 'Ya, Ambil Nomor Baru',
      });
      if (!ya) return;
    }
    const btn = $('#btnNomor');
    btn.disabled = true;
    showLoading('Mengambil nomor surat resmi…', 'Sedang mencatatkan nomor urut terbaru ke buku agenda.');
    try {
      const res = await fetch(routes.ambilNomor, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({
          unit: doc.unit,
          jenis: doc.jenis,
          instansi: doc.tujuan || 'internal',
          tanggal: doc.tanggal,
        }),
      });
      const json = await res.json();
      if (!res.ok || !json.nomor) throw new Error(json.message || 'Gagal mengambil nomor');
      doc.nomor = json.nomor;
      mf.elements.nomor.value = doc.nomor;
      renderNomorHint();
      renderPreview();
      renderChecklist();
      await saveNow(false);
      toast('Nomor surat: ' + doc.nomor);
    } catch (err) {
      toast('Gagal mengambil nomor: ' + err.message);
    } finally {
      btn.disabled = false;
      hideLoading();
    }
  };

  // ---------- Lampiran: Edit Bebas (Berita Acara) atau Isi Slot "...." (Surat Lain) ----------
  let activePane = 'body';
  const BODY_PLACEHOLDER = editor.getAttribute('placeholder') || '';
  const LAMP_PLACEHOLDER = doc.jenis === 'permohonan_sk_sc_oc'
    ? 'Tulis atau ubah isi lampiran Susunan Kepanitiaan SC & OC di sini (boleh tambah/ubah baris tabel atau keterangan lampiran).'
    : 'Tulis isi lampiran bebas di sini (daftar hadir, uraian dokumentasi, tabel, atau klik tombol Sisipkan Gambar di toolbar atas).\n\nContoh:\n[gambar: Dokumentasi kegiatan | img1 | lebar: 12]';

  function syncActivePaneToDoc() {
    if (doc.lampiranBebas && activePane === 'lampiran') doc.lampiranIsi = editor.value;
    else doc.body = editor.value;
  }

  function switchPane(pane) {
    if (!doc.lampiranBebas) return;
    const next = pane === 'lampiran' ? 'lampiran' : 'body';
    if (activePane !== next) {
      syncActivePaneToDoc();
      activePane = next;
      editor.value = activePane === 'lampiran' ? (doc.lampiranIsi || '') : (doc.body || '');
    }
    if (activePane === 'lampiran' && !doc.lampiranOn) {
      doc.lampiranOn = true;
      const tg = $('#lampFreeToggle');
      if (tg) tg.checked = true;
      markDirty();
      renderPreview();
    }
    document.querySelectorAll('#lampFreeTabs [data-pane-tab]').forEach(b => {
      const isOn = b.dataset.paneTab === activePane;
      b.classList.toggle('on', isOn);
      b.setAttribute('aria-selected', isOn ? 'true' : 'false');
    });
    editor.setAttribute('placeholder', activePane === 'lampiran' ? LAMP_PLACEHOLDER : BODY_PLACEHOLDER);
    editor.setAttribute('aria-label', activePane === 'lampiran' ? ('Isi lampiran ' + (doc.typeLabel || 'surat')) : 'Isi surat');
    updateCounts();
    const paneEl = $('#previewPane');
    if (paneEl && getComputedStyle(paneEl).display !== 'none') {
      if (activePane === 'lampiran') {
        const lampPg = previewBox.querySelector('.f-lamp');
        if (lampPg) lampPg.scrollIntoView({ behavior: 'smooth', block: 'start' });
      } else {
        paneEl.scrollTo({ top: 0, behavior: 'smooth' });
      }
    }
  }

  const lampFreeTabs = $('#lampFreeTabs');
  if (lampFreeTabs) {
    lampFreeTabs.addEventListener('click', e => {
      const b = e.target.closest('[data-pane-tab]');
      if (b) switchPane(b.dataset.paneTab);
    });
  }
  const lampFreeToggle = $('#lampFreeToggle');
  if (lampFreeToggle) {
    lampFreeToggle.addEventListener('change', () => {
      doc.lampiranOn = Boolean(lampFreeToggle.checked);
      if (!doc.lampiranOn && activePane === 'lampiran') {
        switchPane('body');
      }
      markDirty();
      updateCounts();
      renderPreview();
      toast(doc.lampiranOn ? 'Halaman Lampiran ditampilkan' : 'Halaman Lampiran disembunyikan');
    });
  }

  function lampInfo() { return F.lampSlots(doc.lampiranIsi, doc.lampiranFill || []); }
  function updateLampBtn() {
    const btn = $('#lampNote');
    const bab = $('#babLabel');
    const freeTabs = $('#lampFreeTabs');
    const freeToggleWrap = $('#lampFreeToggleWrap');
    const freeToggle = $('#lampFreeToggle');
    if (doc.lampiranBebas) {
      if (bab) bab.hidden = true;
      if (btn) btn.hidden = true;
      if (freeTabs) {
        freeTabs.hidden = false;
        const tabBody = freeTabs.querySelector('[data-pane-tab="body"]');
        if (tabBody) tabBody.textContent = doc.jenis === 'berita_acara' ? 'Isi Berita Acara' : ('Isi ' + (doc.typeLabel || 'Surat'));
      }
      if (freeToggleWrap) freeToggleWrap.hidden = false;
      if (freeToggle) freeToggle.checked = Boolean(doc.lampiranOn);
      return;
    }
    if (bab) bab.hidden = false;
    if (freeTabs) freeTabs.hidden = true;
    if (freeToggleWrap) freeToggleWrap.hidden = true;
    const n = doc.lampiranOn ? lampInfo().labels.length : 0;
    btn.hidden = !doc.lampiranOn;
    const empty = n ? lampInfo().labels.filter((_, i) => !String((doc.lampiranFill || [])[i] || '').trim()).length : 0;
    btn.firstChild.textContent = n ? 'Isi lampiran ' : 'Lampiran baku ';
    btn.disabled = !n;
    const b = $('#lampBadge');
    b.hidden = !empty;
    b.textContent = empty;
  }
  function openLamp(focusIdx) {
    if (doc.lampiranBebas) {
      switchPane('lampiran');
      editor.focus();
      return;
    }
    const labels = lampInfo().labels, fill = doc.lampiranFill || [];
    $('#lampFields').innerHTML = labels.length
      ? labels.map((l, i) => `<label class="lamp-slot"><span>${F.escapeHtml(l)}</span><input data-slot="${i}" value="${F.escapeHtml(fill[i] || '')}" placeholder="...."></label>`).join('')
      : '<p class="hint-small">Lampiran ini tidak punya bagian bertanda titik-titik.</p>';
    $('#lampModal').classList.add('open');
    const idx = Number.isInteger(focusIdx) ? focusIdx : fill.findIndex((v, i) => i < labels.length && !String(v || '').trim());
    const el = $(`#lampFields [data-slot="${idx >= 0 ? idx : 0}"]`) || $('#lampFields [data-slot]');
    if (el) { el.focus(); el.select(); }
  }
  $('#lampNote').addEventListener('click', () => openLamp());
  $('#lampModal').addEventListener('click', e => {
    if (e.target.id === 'lampModal' || e.target.closest('[data-close]')) $('#lampModal').classList.remove('open');
  });
  $('#lampFields').addEventListener('input', e => {
    const i = Number(e.target.dataset.slot);
    if (!Number.isInteger(i)) return;
    doc.lampiranFill = (doc.lampiranFill || []).slice();
    while (doc.lampiranFill.length < i) doc.lampiranFill.push('');
    doc.lampiranFill[i] = e.target.value;
    markDirty();
    schedulePreview();
    updateLampBtn();
  });
  previewBox.addEventListener('click', e => {
    const s = e.target.closest('.l-slot[data-slot]');
    if (s) openLamp(Number(s.dataset.slot));
  });


  // ---------- Editor Input, Word Count, Toolbar, StyleBar ----------
  function updateCounts() {
    const combined = (doc.body || '') + ((doc.lampiranBebas && doc.lampiranOn) ? (' ' + (doc.lampiranIsi || '')) : '');
    const words = combined.trim().split(/\s+/).filter(Boolean).length;
    $('#wcDoc').textContent = `${words.toLocaleString('id-ID')} kata`;
  }

  editor.addEventListener('input', () => {
    syncActivePaneToDoc();
    markDirty();
    updateCounts();
    schedulePreview();
  });

  $('#docTitle').addEventListener('input', e => {
    doc.title = e.target.value;
    document.title = (doc.title || 'Workspace') + ' — Workspace PA × BPL';
    markDirty();
  });

  async function uploadImage(file) {
    showLoading('Mengunggah gambar ke dokumen…', 'Mohon tunggu sebentar hingga gambar selesai tersimpan.');
    try {
      const fd = new FormData();
      fd.append('gambar', file);
      const res = await fetch(routes.unggahGambar, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: fd,
      });
      const json = await res.json();
      if (!res.ok || !json.url) throw new Error(json.message || 'Gagal mengunggah gambar');
      return { url: json.url, w: 600, h: 400 };
    } finally {
      hideLoading();
    }
  }

  const tools = window.RTToolbar.attach({
    editor,
    root: $('#toolbar'),
    getDoc: () => doc,
    toast,
    defaultAlign: () => (doc.format || {}).align || 'justify',
    uploadImage,
  });

  const setStyle = st => { doc.style = st; markDirty(); schedulePreview(); };
  window.RTStyleBar.attach({
    root: $('#sbIsi'),
    scopes: ['sel', 'isi'],
    getDoc: () => doc,
    isLocked: () => Boolean(settings.lockFormat),
    onChange: setStyle,
    editor,
    insertText: tools.insertText,
    toast,
  });
  window.RTStyleBar.attach({
    root: $('#sbKel'),
    scopes: ['kel'],
    getDoc: () => doc,
    isLocked: () => Boolean(settings.lockFormat),
    onChange: setStyle,
    toast,
  });

  // Lanjut otomatis daftar bernomor/berpoin saat tekan Enter
  editor.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey && !e.metaKey) {
      const s = editor.selectionStart, v = editor.value;
      const line = v.slice(v.lastIndexOf('\n', s - 1) + 1, s);
      let m;
      if ((m = line.match(/^(\s*)([-*•])\s+(.*)$/)) || (m = line.match(/^(\s*)(\d+)[.)]\s+(.*)$/))) {
        e.preventDefault();
        if (!m[3].trim()) editor.setRangeText('', s - line.length, s, 'end');
        else {
          const marker = /\d/.test(m[2]) ? `${Number(m[2]) + 1}. ` : `${m[2]} `;
          editor.setRangeText('\n' + m[1] + marker, s, editor.selectionEnd, 'end');
        }
        editor.dispatchEvent(new Event('input'));
      }
    }
  });

  // ---------- Pratinjau + Estimasi Halaman + Drag Kolom & TTD/Stempel ----------
  function applyFormat(f = doc.format) {
    Object.entries(F.cssVars(f)).forEach(([k, v]) => previewBox.style.setProperty(k, v));
    let st = document.getElementById('fmtPrint');
    if (!st) { st = document.createElement('style'); st.id = 'fmtPrint'; document.head.appendChild(st); }
    st.textContent = F.printCss(f);
  }

  const MM = 3.7795;
  function kopMetrics(page, scale) {
    const block = page.querySelector(':scope > .l-kop-block');
    if (!block) return { h: 0, gap: 0 };
    const b = block.getBoundingClientRect();
    const next = block.nextElementSibling;
    const h = b.height / scale;
    const gap = next ? Math.max(0, next.getBoundingClientRect().top - b.bottom) / scale : 0;
    return { h, gap };
  }
  function pagesOf(page, K) {
    const scale = currentScale || 1;
    const cs = getComputedStyle(page);
    const mt = parseFloat(cs.paddingTop) || 0, mb = parseFloat(cs.paddingBottom) || 0;
    const H = (parseFloat(cs.minHeight) || 355.6 * MM) - mt - mb;
    const top = page.getBoundingClientRect().top;
    const bottom = Math.max(top, ...[...page.children].filter(c => !c.classList.contains('pg-mark') && !c.classList.contains('rt-col-rail') && !c.classList.contains('rt-v-handle')).map(c => c.getBoundingClientRect().bottom));
    const used = (bottom - top) / scale - mt;
    const step = Math.max(H * 0.3, H - K);
    const n = used <= H + 0.5 ? 1 : 1 + Math.ceil((used - H - 0.5) / step);
    return { n, mt, H, step };
  }

  let handlesOn = true;
  let layoutDrag = null;
  const tplDefs = (settings.template && settings.template.defaults) || {
    signLayout: { ...((settings.template && settings.template.signLayout) || { rightStart: 9.8, leftIndent: 0, gap: 2.2 }) },
    spacing: { ...((settings.template && settings.template.spacing) || { bismKop: 2, judulBism: 0, nomorJudul: 4, tentangNomor: 6, garisTentang: 6, isiGaris: 6, isiNomor: 14 }) },
    salamGap: Number.isFinite(Number(doc.salamGap)) ? Number(doc.salamGap) : 5,
    spasiBefore: Number((doc.style && doc.style.isi && doc.style.isi.before) || 0),
    spasiAfter: Number.isFinite(Number(doc.style && doc.style.isi && doc.style.isi.after)) ? Number(doc.style.isi.after) : Number((doc.format && doc.format.gap) ?? 6),
  };

  function ensureLayoutObjs() {
    settings.template = settings.template || {};
    settings.template.signLayout = settings.template.signLayout || { rightStart: 9.8, leftIndent: 0, gap: 2.2 };
    settings.template.spacing = settings.template.spacing || { bismKop: 2, judulBism: 0, nomorJudul: 4, tentangNomor: 6, garisTentang: 6, isiGaris: 6, isiNomor: 14 };
    doc.style = doc.style || {};
    doc.style.isi = doc.style.isi || {};
  }

  function setLiveDragInfo(text) {
    const el = $('#dragLiveInfo');
    if (!el) return;
    if (text) {
      el.textContent = text;
      el.hidden = false;
    } else {
      el.hidden = true;
      el.textContent = '';
    }
  }

  const snapHalf = (v, min, max) => Math.max(min, Math.min(max, Math.round(Number(v) * 2) / 2));
  const fmtId = v => String(v).replace('.', ',');

  function bindLayoutHandles() {
    previewBox.classList.toggle('handles-on', handlesOn);
    if (!handlesOn) return;
    const page = previewBox.querySelector('.f-page');
    if (!page) return;
    ensureLayoutObjs();

    const fmt = doc.format || {};
    const marginLeft = Number(fmt.left ?? 2);
    const marginRight = Number(fmt.right ?? 2);
    const contentW = Math.max(8, (F.paperOf(fmt).w || 21.59) - marginLeft - marginRight);
    const maxRs = Math.min(14, Math.round((contentW - 3.5) * 10) / 10);
    const L = settings.template.signLayout;
    const SP = settings.template.spacing;
    const rs = Math.max(4, Math.min(maxRs, Math.round(Number(L.rightStart ?? 9.8) * 10) / 10));
    const li = Math.round(Number(L.leftIndent ?? 0) * 10) / 10;
    const gap = Math.round(Number(L.gap ?? 2.2) * 10) / 10;
    const salamGap = Number.isFinite(Number(doc.salamGap)) ? snapHalf(doc.salamGap, 0, 8) : 5;
    const spBefore = Number.isFinite(Number(doc.style.isi.before)) ? snapHalf(doc.style.isi.before, 0, 24) : 0;
    const spAfter = Number.isFinite(Number(doc.style.isi.after)) ? snapHalf(doc.style.isi.after, 0, 24) : snapHalf(fmt.gap ?? 6, 0, 24);
    const judulGap = snapHalf(SP.judulBism ?? 0, 0, 36);

    // 1. Garis vertikal penuh Blok Kanan (←→)
    const rail = document.createElement('div');
    rail.className = 'rt-col-rail';
    rail.setAttribute('data-rt-drag', 'right');
    rail.style.left = (marginLeft + rs) + 'cm';
    rail.title = 'Seret kiri/kanan untuk menggeser Blok Kanan (Kepada Yth., Tanggal, Pihak Berwenang, TTD Kanan)';
    const pill = document.createElement('span');
    pill.className = 'rt-drag-pill';
    pill.style.top = '58%';
    pill.textContent = '↔ Blok kanan ' + fmtId(rs) + ' cm';
    rail.appendChild(pill);
    page.appendChild(rail);

    // 2. Blok kanan juga bisa langsung diseret
    page.querySelectorAll('.l-mto, .l-close td.l-cr').forEach(el => {
      el.setAttribute('data-rt-drag', 'right');
      el.title = 'Seret kiri/kanan untuk menggeser Blok Kanan (' + fmtId(rs) + ' cm)';
    });

    // 3. Penanda tangan kiri (←→) jika 2 penanda tangan
    if (Number(doc.signCount ?? 2) === 2) {
      const clCells = page.querySelectorAll('.l-close td.l-cl');
      clCells.forEach((el, idx) => {
        el.setAttribute('data-rt-drag', 'left');
        el.title = 'Seret kiri/kanan untuk menggeser Penanda Tangan Kiri (' + fmtId(li) + ' cm)';
        if (idx === clCells.length - 1) {
          const badge = document.createElement('span');
          badge.className = 'rt-drag-pill';
          badge.setAttribute('data-left-pill', '1');
          badge.style.position = 'static';
          badge.style.display = 'inline-block';
          badge.style.transform = 'none';
          badge.style.marginTop = '4px';
          badge.style.fontSize = '11.5px';
          badge.textContent = '↔ TTD kiri ' + fmtId(li) + ' cm';
          el.appendChild(badge);
        }
      });
    }

    // 4. Handle tinggi ruang TTD (↑↓)
    const signGaps = page.querySelectorAll('.l-sign-gap');
    signGaps.forEach((el, idx) => {
      el.setAttribute('data-rt-drag', 'gap');
      el.title = 'Seret atas/bawah untuk mengubah Tinggi Ruang TTD (' + fmtId(gap) + ' cm)';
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
        gp.textContent = '↕ Ruang TTD ' + fmtId(gap) + ' cm';
        gBar.appendChild(gp);
        el.appendChild(gBar);
      }
    });

    // 5. Handle jarak Kepada Yth -> Salam (↑↓) untuk surat bersalam (kelipatan 0,5 baris)
    const metaSalam = page.querySelector('.l-meta-salam');
    if (metaSalam) {
      const sg = document.createElement('div');
      sg.className = 'rt-v-handle';
      sg.setAttribute('data-rt-drag', 'salamGap');
      sg.title = 'Seret atas/bawah untuk mengubah baris kosong antara Kepada Yth. & salam (kelipatan 0,5 baris)';
      const sp = document.createElement('span');
      sp.className = 'rt-drag-pill';
      sp.setAttribute('data-salamgap-pill', '1');
      sp.textContent = '↕ Jarak salam ' + fmtId(salamGap) + ' baris';
      sg.appendChild(sp);
      metaSalam.insertAdjacentElement('afterend', sg);
    }

    // 6. Handle jarak judul (↑↓) untuk naskah berjudul (SK / Berita Acara) (kelipatan 0,5 pt)
    const titleEl = page.querySelector('.l-title');
    if (titleEl && doc.layout === 'naskah') {
      const jh = document.createElement('div');
      jh.className = 'rt-v-handle';
      jh.setAttribute('data-rt-drag', 'jarak_judul');
      jh.title = 'Seret atas/bawah untuk mengubah jarak Judul dari Bismillah (kelipatan 0,5 pt)';
      const jp = document.createElement('span');
      jp.className = 'rt-drag-pill';
      jp.setAttribute('data-judulgap-pill', '1');
      jp.textContent = '↕ Jarak judul ' + fmtId(judulGap) + ' pt';
      jh.appendChild(jp);
      titleEl.insertAdjacentElement('beforebegin', jh);
    }

    // 7. Handle spasi sebelum & sesudah paragraf pada isi surat (↑↓) (kelipatan 0,5 pt)
    const bodyEl = page.querySelector('.l-body');
    if (bodyEl) {
      const sb = document.createElement('div');
      sb.className = 'rt-v-handle';
      sb.setAttribute('data-rt-drag', 'spasiBefore');
      sb.title = 'Seret atas/bawah untuk mengubah spasi sebelum paragraf (kelipatan 0,5 pt)';
      const sbp = document.createElement('span');
      sbp.className = 'rt-drag-pill';
      sbp.setAttribute('data-before-pill', '1');
      sbp.textContent = '↕ Sebelum ' + fmtId(spBefore) + ' pt';
      sb.appendChild(sbp);
      bodyEl.insertAdjacentElement('beforebegin', sb);

      const sa = document.createElement('div');
      sa.className = 'rt-v-handle';
      sa.setAttribute('data-rt-drag', 'spasiAfter');
      sa.title = 'Seret atas/bawah untuk mengubah spasi sesudah paragraf (kelipatan 0,5 pt)';
      const sap = document.createElement('span');
      sap.className = 'rt-drag-pill';
      sap.setAttribute('data-after-pill', '1');
      sap.textContent = '↕ Sesudah ' + fmtId(spAfter) + ' pt';
      sa.appendChild(sap);
      bodyEl.insertAdjacentElement('afterend', sa);
    }
  }

  previewBox.addEventListener('pointerdown', ev => {
    if (!handlesOn) return;
    if (ev.target.closest && (ev.target.closest('.rt-mark-wrap') || ev.target.closest('.l-mark') || ev.target.closest('.f-table'))) return;
    const target = ev.target.closest && ev.target.closest('[data-rt-drag]');
    if (!target) return;
    ev.preventDefault();
    ev.stopPropagation();
    ensureLayoutObjs();
    const kind = target.getAttribute('data-rt-drag');
    const fmt = doc.format || {};
    const marginLeft = Number(fmt.left ?? 2);
    const marginRight = Number(fmt.right ?? 2);
    const paperW = (F.paperOf(fmt).w || 21.59);
    const L = settings.template.signLayout;
    const SP = settings.template.spacing;
    target.classList.add('rt-dragging', 'aktif');
    document.body.classList.add('rt-layout-dragging');
    layoutDrag = {
      kind,
      target,
      moved: false,
      scale: Math.max(0.2, currentScale || 0.7),
      marginLeft,
      contentW: Math.max(8, paperW - marginLeft - marginRight),
      startX: ev.clientX,
      startY: ev.clientY,
      origRight: Number(L.rightStart ?? 9.8),
      origLeft: Number(L.leftIndent ?? 0),
      origGap: Number(L.gap ?? 2.2),
      origSalamGap: Number.isFinite(Number(doc.salamGap)) ? Number(doc.salamGap) : 5,
      origBefore: Number.isFinite(Number(doc.style.isi.before)) ? Number(doc.style.isi.before) : 0,
      origAfter: Number.isFinite(Number(doc.style.isi.after)) ? Number(doc.style.isi.after) : Number(fmt.gap ?? 6),
      origJarakJudul: Number(SP.judulBism ?? 0),
    };
  });

  window.addEventListener('pointermove', ev => {
    if (!layoutDrag) return;
    const st = layoutDrag;
    const dxPx = ev.clientX - st.startX;
    const dyPx = ev.clientY - st.startY;
    if (!st.moved && Math.hypot(dxPx, dyPx) < 2) return;
    st.moved = true;
    const pxPerCm = 37.795 * st.scale;
    const dxCm = dxPx / pxPerCm;
    const dyCm = dyPx / pxPerCm;
    const dyPt = dyPx / (1.333 * st.scale);
    const page = previewBox.querySelector('.f-page');
    if (!page) return;
    ensureLayoutObjs();

    if (st.kind === 'right') {
      const maxRs = Math.min(14, Math.round((st.contentW - 3.5) * 10) / 10);
      const val = Math.max(4, Math.min(maxRs, Math.round((st.origRight + dxCm) * 10) / 10));
      const rightW = Math.max(3.5, Math.round((st.contentW - val) * 100) / 100);
      settings.template.signLayout.rightStart = val;
      setLiveDragInfo('Blok kanan: ' + fmtId(val) + ' cm');
      const rail = page.querySelector('.rt-col-rail');
      if (rail) {
        rail.style.left = (st.marginLeft + val) + 'cm';
        const p = rail.querySelector('.rt-drag-pill');
        if (p) p.textContent = '↔ Blok kanan ' + fmtId(val) + ' cm';
      }
      const cols = page.querySelectorAll('.l-close colgroup col');
      if (cols[0]) cols[0].style.width = val + 'cm';
      if (cols[1]) cols[1].style.width = rightW + 'cm';
      page.querySelectorAll('.l-close td.l-cl').forEach(td => td.style.width = val + 'cm');
      page.querySelectorAll('.l-close td.l-cr').forEach(td => td.style.width = rightW + 'cm');
      const mCols = page.querySelectorAll('.l-meta-salam colgroup col');
      const vw = Math.max(2, Math.round((val - 2.2) * 100) / 100);
      if (mCols[2]) mCols[2].style.width = vw + 'cm';
      page.querySelectorAll('.l-meta-salam td.l-mv').forEach(td => td.style.width = vw + 'cm');
    } else if (st.kind === 'left') {
      const val = Math.max(0, Math.min(8, Math.round((st.origLeft + dxCm) * 10) / 10));
      settings.template.signLayout.leftIndent = val;
      setLiveDragInfo('TTD kiri: ' + fmtId(val) + ' cm');
      const baseOff = doc.salam ? 1.8 : 0;
      page.querySelectorAll('.l-close td.l-cl > div').forEach(div => div.style.paddingLeft = (val + baseOff) + 'cm');
      const p = page.querySelector('[data-left-pill]');
      if (p) p.textContent = '↔ TTD kiri ' + fmtId(val) + ' cm';
    } else if (st.kind === 'gap') {
      const val = Math.max(1, Math.min(5, Math.round((st.origGap + dyCm) * 10) / 10));
      settings.template.signLayout.gap = val;
      setLiveDragInfo('Ruang TTD: ' + fmtId(val) + ' cm');
      page.querySelectorAll('.l-sign-gap').forEach(g => g.style.height = val + 'cm');
      const p = page.querySelector('[data-gap-pill]');
      if (p) p.textContent = '↕ Ruang TTD ' + fmtId(val) + ' cm';
    } else if (st.kind === 'salamGap') {
      const val = snapHalf(st.origSalamGap + dyCm * 2, 0, 8);
      doc.salamGap = val;
      setLiveDragInfo('Jarak salam: ' + fmtId(val) + ' baris');
      const ms = page.querySelector('.l-meta-salam');
      if (ms) ms.style.marginBottom = (Math.round(val * 1.15 * 1000) / 1000) + 'em';
      const p = page.querySelector('[data-salamgap-pill]');
      if (p) p.textContent = '↕ Jarak salam ' + fmtId(val) + ' baris';
    } else if (st.kind === 'spasiBefore') {
      const val = snapHalf(st.origBefore + dyPt, 0, 24);
      doc.style.isi.before = val;
      setLiveDragInfo('Spasi sebelum: ' + fmtId(val) + ' pt');
      const b = page.querySelector('.l-body');
      if (b) b.style.setProperty('--f-before', val + 'pt');
      const p = page.querySelector('[data-before-pill]');
      if (p) p.textContent = '↕ Sebelum ' + fmtId(val) + ' pt';
    } else if (st.kind === 'spasiAfter') {
      const val = snapHalf(st.origAfter + dyPt, 0, 24);
      doc.style.isi.after = val;
      setLiveDragInfo('Spasi sesudah: ' + fmtId(val) + ' pt');
      const b = page.querySelector('.l-body');
      if (b) b.style.setProperty('--f-gap', val + 'pt');
      const p = page.querySelector('[data-after-pill]');
      if (p) p.textContent = '↕ Sesudah ' + fmtId(val) + ' pt';
    } else if (st.kind === 'jarak_judul') {
      const val = snapHalf(st.origJarakJudul + dyPt, 0, 36);
      settings.template.spacing.judulBism = val;
      setLiveDragInfo('Jarak judul: ' + fmtId(val) + ' pt');
      const t = page.querySelector('.l-title');
      if (t) t.style.marginTop = val + 'pt';
      const p = page.querySelector('[data-judulgap-pill]');
      if (p) p.textContent = '↕ Jarak judul ' + fmtId(val) + ' pt';
    }
  });

  function endLayoutDrag() {
    if (!layoutDrag) return;
    const st = layoutDrag;
    layoutDrag = null;
    st.target.classList.remove('rt-dragging', 'aktif');
    document.body.classList.remove('rt-layout-dragging');
    setLiveDragInfo('');
    if (st.moved) {
      markDirty();
      renderPreview();
    }
  }
  window.addEventListener('pointerup', endLayoutDrag);
  window.addEventListener('pointercancel', endLayoutDrag);

  const btnToggleHandles = $('#btnToggleHandles');
  if (btnToggleHandles) {
    btnToggleHandles.addEventListener('click', () => {
      handlesOn = !handlesOn;
      btnToggleHandles.classList.toggle('on', handlesOn);
      btnToggleHandles.setAttribute('aria-pressed', handlesOn ? 'true' : 'false');
      btnToggleHandles.textContent = handlesOn ? 'Handle Hijau' : 'Tampilkan Handle';
      renderPreview();
    });
  }

  const btnResetHandles = $('#btnResetHandles');
  if (btnResetHandles) {
    btnResetHandles.addEventListener('click', () => {
      ensureLayoutObjs();
      settings.template.signLayout = { ...tplDefs.signLayout };
      settings.template.spacing = { ...tplDefs.spacing };
      doc.salamGap = tplDefs.salamGap;
      doc.style.isi.before = tplDefs.spasiBefore;
      doc.style.isi.after = tplDefs.spasiAfter;
      markDirty();
      renderPreview();
      toast('Tata letak kertas dikembalikan ke bawaan jenis surat');
    });
  }

  function fitPreview() {
    const pane = $('#previewPane');
    if (!pane || getComputedStyle(pane).display === 'none') return;
    const pg = previewBox.querySelector('.f-page');
    const pageW = (pg ? pg.offsetWidth : F.paperOf(doc.format).w * 10 * 3.7795) + 4;
    const avail = Math.max(240, pane.clientWidth - 40);
    currentScale = Math.min(1, avail / pageW);
    previewBox.style.width = pageW + 'px';
    previewBox.style.transformOrigin = 'top left';
    previewBox.style.marginLeft = Math.max(0, (avail - pageW * currentScale) / 2) + 'px';
    previewBox.style.transform = `scale(${currentScale})`;
    previewBox.style.height = '0px';
    previewBox.style.marginBottom = (previewBox.scrollHeight * currentScale) + 'px';
  }

  function renderPreview(force = false, forPrint = false) {
    const pane = $('#previewPane');
    const visible = !!pane && getComputedStyle(pane).display !== 'none';
    if (!visible && !force) return;
    previewBox.innerHTML = F.render(doc, settings);
    if (!visible && !forPrint) return;
    if (!forPrint) {
      bindLayoutHandles();
      bindMarkControls();
      bindFigureControls();
    } else previewBox.classList.remove('handles-on');
    if (!visible) return;
    fitPreview();
    let total = 0, no = 0;
    const main = previewBox.querySelector('.f-page');
    const km = main ? kopMetrics(main, currentScale || 1) : { h: 0, gap: 0 };
    previewBox.style.setProperty('--kop-gap', km.gap + 'px');
    const K = km.h ? km.h + km.gap : 0;
    previewBox.querySelectorAll('.f-page').forEach(page => {
      const cs = getComputedStyle(page);
      const { n, mt, H, step } = pagesOf(page, K);
      total += n; no += 1;
      for (let j = 0; j < n - 1; j++) {
        no += 1;
        const mk = document.createElement('div');
        mk.className = 'pg-mark';
        mk.style.top = (mt + H + j * step) + 'px';
        mk.style.left = cs.paddingLeft;
        mk.style.right = cs.paddingRight;
        mk.innerHTML = `<span>Halaman ${no}${K ? ' · kop diulang' : ''}</span>`;
        page.appendChild(mk);
      }
    });
    const n = Math.max(1, total);
    $('#pageEst').textContent = n > 1 ? `± ${n} halaman` : '1 halaman';
    $('#pageEst').classList.toggle('warn', n > 1 && !doc.lampiranOn);
    previewBox.classList.add('marks-edit');
    fitPreview();
  }
  window.addEventListener('resize', fitPreview);

  // Seret lebar kolom tabel di pratinjau
  let colDrag = null;
  function columnEdge(e) {
    const sel = (doc.lampiranBebas && activePane === 'lampiran')
      ? '[data-src="lampiran"] .f-table td, [data-src="lampiran"] .f-table th'
      : '[data-src="body"] .f-table td, [data-src="body"] .f-table th';
    const cell = e.target.closest && e.target.closest(sel);
    if (!cell) return null;
    const table = cell.closest('.f-table');
    const r = cell.getBoundingClientRect();
    let idx = null;
    if (Math.abs(e.clientX - r.right) <= 5) idx = cell.cellIndex;
    else if (Math.abs(e.clientX - r.left) <= 5 && cell.cellIndex > 0) idx = cell.cellIndex - 1;
    if (idx == null || idx >= Number(table.dataset.cols) - 1) return null;
    return { table, idx };
  }
  previewBox.addEventListener('mousemove', e => {
    if (!colDrag) previewBox.style.cursor = columnEdge(e) ? 'col-resize' : '';
  });
  previewBox.addEventListener('mousedown', e => {
    const hit = columnEdge(e);
    if (!hit) return;
    const { table, idx } = hit;
    e.preventDefault();
    const C = Number(table.dataset.cols);
    const row = [...table.rows].find(r => r.cells.length === C) || table.rows[0];
    const tw = table.getBoundingClientRect().width;
    const widths = [...row.cells].map(c => c.getBoundingClientRect().width / tw * 100);
    let cg = table.querySelector('colgroup');
    if (!cg) { cg = document.createElement('colgroup'); widths.forEach(() => cg.appendChild(document.createElement('col'))); table.prepend(cg); }
    table.style.tableLayout = 'fixed';
    [...cg.children].forEach((c, i) => { c.style.width = widths[i] + '%'; });
    colDrag = { idx, widths, startX: e.clientX, tw, cg, line: Number(table.dataset.line) };
    document.body.classList.add('col-resizing');
  });
  window.addEventListener('mousemove', e => {
    if (!colDrag) return;
    const d = colDrag, a = d.widths[d.idx], b = d.widths[d.idx + 1];
    const na = Math.max(4, Math.min(a + b - 4, a + (e.clientX - d.startX) / d.tw * 100));
    d.cur = d.widths.slice(); d.cur[d.idx] = na; d.cur[d.idx + 1] = a + b - na;
    [...d.cg.children].forEach((c, i) => { c.style.width = d.cur[i] + '%'; });
  });
  window.addEventListener('mouseup', () => {
    if (!colDrag) return;
    const d = colDrag; colDrag = null;
    document.body.classList.remove('col-resizing');
    if (!d.cur) return;
    const r = d.cur.map(w => Math.max(1, Math.round(w)));
    r[r.length - 1] += 100 - r.reduce((x, y) => x + y, 0);
    tools.setTagOpts(d.line, { lebar: r.join(',') });
    toast('Lebar kolom: ' + r.join('% · ') + '%');
  });

  // ---------- Seret & Ubah Ukuran Tanda Tangan & Stempel (4 Sudut + Toolbar Mini + Auto-Tengah) ----------
  let markDrag = null;
  let selectedMarkKey = null;
  const MARK_LABEL = { sig1: 'TTD 1', sig2: 'TTD 2', stamp: 'Stempel' };
  const r2Mark = v => Math.round(v * 100) / 100;

  function computeCenteredMark(k, wrapEl) {
    const gapEl = wrapEl ? wrapEl.closest('.l-sign-gap') : null;
    const imgEl = wrapEl ? wrapEl.querySelector('.l-mark') : null;
    const autoDef = (doc.markAutoDefaults && doc.markAutoDefaults[k]) || F.MARK_DEF[k];
    if (gapEl && gapEl.offsetWidth > 20 && gapEl.offsetHeight > 12) {
      const boxW = gapEl.offsetWidth / 37.795;
      const boxH = gapEl.offsetHeight / 37.795;
      const isStamp = k === 'stamp';
      const natW = imgEl && imgEl.naturalWidth > 0 ? imgEl.naturalWidth : 0;
      const natH = imgEl && imgEl.naturalHeight > 0 ? imgEl.naturalHeight : 0;
      const ratio = (natW > 0 && natH > 0)
        ? Math.max(0.25, Math.min(6, natW / natH))
        : (Number(autoDef.ratio) > 0 ? Number(autoDef.ratio) : (isStamp ? 1.0 : 1.75));
      const inkCX = Number(autoDef.inkCenterX) > 0 ? Number(autoDef.inkCenterX) : 0.5;
      const inkCY = Number(autoDef.inkCenterY) > 0 ? Number(autoDef.inkCenterY) : 0.5;
      const inkWF = Number(autoDef.inkWFrac) > 0 ? Number(autoDef.inkWFrac) : 1.0;
      const inkHF = Number(autoDef.inkHFrac) > 0 ? Number(autoDef.inkHFrac) : 1.0;
      const maxH = isStamp ? Math.max(1.2, Math.min(2.35, boxH * 0.92)) : Math.max(1.0, Math.min(2.0, boxH * 0.84));
      const maxW = isStamp ? Math.max(1.4, Math.min(2.45, boxW * 0.44)) : Math.max(1.6, Math.min(3.4, boxW * 0.56));
      const w = r2Mark(Math.max(1.4, Math.min(isStamp ? 3.4 : 4.6, Math.min(maxW / inkWF, (maxH / inkHF) * ratio))));
      const h = w / ratio;
      let targetCX = boxW / 2;
      if (isStamp) {
        const two = Number(doc.signCount) === 2;
        const hasTtdSameBox = two
          ? (F.markOf(doc, 'sig2').on && doc.ttd2 && doc.ttd2.img)
          : (F.markOf(doc, 'sig1').on && doc.ttd && doc.ttd.img);
        if (hasTtdSameBox) targetCX = Math.max((maxW / 2) + 0.15, (boxW / 2) - 0.65);
      }
      return {
        x: r2Mark(targetCX - (w * inkCX)),
        y: r2Mark((boxH / 2) - (h * inkCY)),
        w,
      };
    }
    return { x: Number(autoDef.x || 0), y: Number(autoDef.y || 0), w: Number(autoDef.w || 2.8) };
  }

  function updateMarkSelectionUi() {
    previewBox.querySelectorAll('.rt-mark-wrap').forEach(w => {
      w.classList.toggle('aktif', w.dataset.markWrap === selectedMarkKey);
    });
  }

  function bindMarkControls() {
    previewBox.querySelectorAll('.l-sign-gap .l-mark').forEach(img => {
      if (img.parentElement && img.parentElement.classList.contains('rt-mark-wrap')) return;
      const k = img.dataset.mark || 'sig1';
      const m = F.markOf(doc, k);
      const wrap = document.createElement('div');
      wrap.className = 'rt-mark-wrap ' + (k === 'stamp' ? 'rt-mark-stamp' : 'rt-mark-sig') + (selectedMarkKey === k ? ' aktif' : '');
      wrap.dataset.markWrap = k;
      wrap.title = (MARK_LABEL[k] || 'Gambar') + ': seret untuk memindahkan, tarik 4 sudut untuk ubah ukuran';
      wrap.style.left = m.x + 'cm';
      wrap.style.top = m.y + 'cm';
      wrap.style.width = m.w + 'cm';

      img.parentNode.insertBefore(wrap, img);
      wrap.appendChild(img);

      ['nw', 'ne', 'sw', 'se'].forEach(pos => {
        const c = document.createElement('span');
        c.className = 'rt-mark-corner';
        c.setAttribute('data-corner', pos);
        c.title = 'Tarik sudut untuk memperbesar / memperkecil ' + (MARK_LABEL[k] || 'gambar');
        wrap.appendChild(c);
      });

      const bar = document.createElement('div');
      bar.className = 'rt-mark-bar';
      bar.innerHTML = `<span data-mark-size>${MARK_LABEL[k] || k} · ${fmtId(m.w)} cm</span>`
        + `<button type="button" class="rt-mark-bar-btn" data-mark-act="shrink" title="Perkecil (−0,25 cm)">&minus;</button>`
        + `<button type="button" class="rt-mark-bar-btn" data-mark-act="grow" title="Perbesar (+0,25 cm)">+</button>`
        + `<button type="button" class="rt-mark-bar-btn" data-mark-act="center" title="Pusatkan di tengah kotak">Tengah</button>`;
      wrap.appendChild(bar);
    });
  }

  previewBox.addEventListener('pointerdown', e => {
    const actBtn = e.target.closest && e.target.closest('[data-mark-act]');
    if (actBtn) {
      e.preventDefault();
      e.stopPropagation();
      const wrap = actBtn.closest('.rt-mark-wrap');
      if (!wrap) return;
      const k = wrap.dataset.markWrap;
      const act = actBtn.dataset.markAct;
      const cur = F.markOf(doc, k);
      doc.marks = doc.marks || {};
      selectedMarkKey = k;
      if (act === 'center') {
        const centered = computeCenteredMark(k, wrap);
        doc.marks[k] = { ...cur, x: centered.x, y: centered.y, w: centered.w, custom: false };
        toast((MARK_LABEL[k] || 'Gambar') + ' dipusatkan di tengah kotak');
      } else {
        const delta = act === 'grow' ? 0.25 : -0.25;
        const imgEl = wrap.querySelector('.l-mark');
        const ratio = (imgEl && imgEl.naturalWidth > 0 && imgEl.naturalHeight > 0)
          ? (imgEl.naturalWidth / imgEl.naturalHeight)
          : (k === 'stamp' ? 1.0 : 1.75);
        const newW = r2Mark(Math.max(0.8, Math.min(12, cur.w + delta)));
        const dw = newW - cur.w;
        const dh = dw / ratio;
        doc.marks[k] = { ...cur, x: r2Mark(cur.x - dw / 2), y: r2Mark(cur.y - dh / 2), w: newW, custom: true };
      }
      markDirty();
      renderPreview();
      return;
    }

    const wrap = e.target.closest && e.target.closest('.rt-mark-wrap');
    if (!wrap) return;
    e.preventDefault();
    e.stopPropagation();
    const k = wrap.dataset.markWrap;
    selectedMarkKey = k;
    updateMarkSelectionUi();
    const cornerEl = e.target.closest && e.target.closest('.rt-mark-corner');
    const corner = cornerEl ? cornerEl.getAttribute('data-corner') : null;
    const m = F.markOf(doc, k);
    const imgEl = wrap.querySelector('.l-mark');
    const rect = wrap.getBoundingClientRect();
    const ratio = (imgEl && imgEl.naturalWidth > 0 && imgEl.naturalHeight > 0)
      ? (imgEl.naturalWidth / imgEl.naturalHeight)
      : (rect.height > 4 ? (rect.width / rect.height) : (k === 'stamp' ? 1.0 : 1.75));
    markDrag = {
      k,
      wrap,
      m,
      corner,
      ratio: Math.max(0.25, Math.min(6, ratio)),
      x0: e.clientX,
      y0: e.clientY,
      moved: false,
      cur: { x: m.x, y: m.y, w: m.w },
    };
    wrap.classList.add('dragging');
    document.body.classList.add('rt-mark-dragging');
  });

  window.addEventListener('pointermove', e => {
    if (!markDrag) return;
    const d = markDrag;
    const dxPx = e.clientX - d.x0;
    const dyPx = e.clientY - d.y0;
    if (!d.moved && Math.hypot(dxPx, dyPx) < 2) return;
    d.moved = true;
    const px = 37.795 * Math.max(0.2, currentScale || 0.7);
    const dx = dxPx / px;
    const dy = dyPx / px;
    if (d.corner) {
      const signX = (d.corner === 'ne' || d.corner === 'se') ? 1 : -1;
      const signY = (d.corner === 'sw' || d.corner === 'se') ? 1 : -1;
      const deltaW = (Math.abs(dx) >= Math.abs(dy * d.ratio)) ? (signX * dx) : (signY * dy * d.ratio);
      const newW = r2Mark(Math.max(0.8, Math.min(12, d.m.w + deltaW)));
      const actualDw = newW - d.m.w;
      const actualDh = actualDw / d.ratio;
      d.cur.w = newW;
      d.cur.x = signX < 0 ? r2Mark(d.m.x - actualDw) : d.m.x;
      d.cur.y = signY < 0 ? r2Mark(d.m.y - actualDh) : d.m.y;
      d.wrap.style.width = d.cur.w + 'cm';
      d.wrap.style.left = d.cur.x + 'cm';
      d.wrap.style.top = d.cur.y + 'cm';
    } else {
      d.cur.x = r2Mark(d.m.x + dx);
      d.cur.y = r2Mark(d.m.y + dy);
      d.wrap.style.left = d.cur.x + 'cm';
      d.wrap.style.top = d.cur.y + 'cm';
    }
    const szEl = d.wrap.querySelector('[data-mark-size]');
    if (szEl) szEl.textContent = (MARK_LABEL[d.k] || d.k) + ' · ' + fmtId(d.cur.w) + ' cm';
    setLiveDragInfo((MARK_LABEL[d.k] || d.k) + ': ' + fmtId(d.cur.w) + ' cm (X ' + fmtId(d.cur.x) + ' · Y ' + fmtId(d.cur.y) + ' cm)');
  });

  function endMarkDrag() {
    if (!markDrag) return;
    const d = markDrag;
    markDrag = null;
    d.wrap.classList.remove('dragging');
    document.body.classList.remove('rt-mark-dragging');
    setLiveDragInfo('');
    if (!d.moved) return;
    doc.marks = doc.marks || {};
    doc.marks[d.k] = { ...F.markOf(doc, d.k), x: d.cur.x, y: d.cur.y, w: d.cur.w, custom: true };
    markDirty();
    renderPreview();
  }
  window.addEventListener('pointerup', endMarkDrag);
  window.addEventListener('pointercancel', endMarkDrag);
  document.addEventListener('pointerdown', e => {
    if (!selectedMarkKey) return;
    if (e.target.closest && e.target.closest('.rt-mark-wrap')) return;
    selectedMarkKey = null;
    updateMarkSelectionUi();
  });

  $('[data-mark-reset]').addEventListener('click', () => {
    ['sig1', 'sig2', 'stamp'].forEach(k => {
      const on = F.markOf(doc, k).on;
      const autoDef = (doc.markAutoDefaults && doc.markAutoDefaults[k]) || F.MARK_DEF[k];
      doc.marks = doc.marks || {};
      doc.marks[k] = { x: autoDef.x, y: autoDef.y, w: autoDef.w, on, custom: false };
    });
    markDirty();
    renderPreview();
    toast('Posisi tanda tangan & stempel dikembalikan ke pengaturan unit');
  });

  // ---------- Geser Bebas (X, Y) & Ubah Ukuran 4 Sudut Gambar Sisipan ([gambar:]) di Isi & Lampiran ----------
  let figDrag = null;
  let selectedFigId = null;
  const r1Fig = v => Math.round(Math.max(2, Math.min(17, v)) * 10) / 10;
  const r1FigX = v => Math.round(Math.max(-8, Math.min(8, v)) * 10) / 10;
  const r1FigY = v => Math.round(Math.max(-4, Math.min(12, v)) * 10) / 10;

  function updateFigureTag(srcPane, lineIdx, patch = {}) {
    const targetIsLamp = srcPane === 'lampiran' && Boolean(doc.lampiranBebas);
    const rawText = targetIsLamp ? (doc.lampiranIsi || '') : (doc.body || '');
    const linesArr = rawText.replace(/\r/g, '').split('\n');
    if (lineIdx < 0 || lineIdx >= linesArr.length) return;
    const m = linesArr[lineIdx].trim().match(/^\[gambar\s*:?\s*([^\]]*)\]$/i);
    if (!m) return;
    const parts = m[1].split('|').map(x => x.trim());
    const kept = [parts[0] || ''];
    const opts = {};
    for (let j = 1; j < parts.length; j++) {
      const om = parts[j].match(/^(bingkai|garis|lebar|x|y)\s*:\s*(.*)$/i);
      if (om) {
        opts[om[1].toLowerCase()] = om[2].trim();
      } else if (parts[j] !== '') {
        kept.push(parts[j]);
      }
    }
    if (patch.w != null) opts.lebar = String(r1Fig(patch.w));
    if (patch.x != null) {
      const xv = r1FigX(patch.x);
      if (Math.abs(xv) >= 0.05) opts.x = String(xv);
      else delete opts.x;
    }
    if (patch.y != null) {
      const yv = r1FigY(patch.y);
      if (Math.abs(yv) >= 0.05) opts.y = String(yv);
      else delete opts.y;
    }
    ['bingkai', 'garis', 'lebar', 'x', 'y'].forEach(k => {
      if (opts[k] != null && opts[k] !== '') kept.push(`${k}: ${opts[k]}`);
    });
    linesArr[lineIdx] = `[gambar: ${kept.join(' | ')}]`;
    const updated = linesArr.join('\n');
    if (targetIsLamp) {
      doc.lampiranIsi = updated;
      if (activePane === 'lampiran') editor.value = updated;
    } else {
      doc.body = updated;
      if (activePane === 'body') editor.value = updated;
    }
    markDirty();
    renderPreview();
  }

  function updateFigSelectionUi() {
    previewBox.querySelectorAll('.rt-fig-wrap').forEach(w => {
      const key = `${w.dataset.figSrc}:${w.dataset.figLine}`;
      w.classList.toggle('aktif', key === selectedFigId);
    });
  }

  function bindFigureControls() {
    previewBox.querySelectorAll('.f-figure > img.f-img').forEach(img => {
      const fig = img.closest('.f-figure');
      if (!fig || (img.parentElement && img.parentElement.classList.contains('rt-fig-wrap'))) return;
      const srcPane = fig.dataset.src || 'body';
      if (srcPane === 'lampiran' && !doc.lampiranBebas) return;
      const lineIdx = Number(fig.dataset.line);
      if (!Number.isInteger(lineIdx)) return;

      const wrap = document.createElement('div');
      wrap.className = 'rt-fig-wrap';
      wrap.dataset.figLine = String(lineIdx);
      wrap.dataset.figSrc = srcPane;

      const attrW = parseFloat(fig.dataset.imgW || '');
      const curW = Number.isFinite(attrW) && attrW >= 2 ? attrW : 10;
      const curX = parseFloat(fig.dataset.imgX || '0') || 0;
      const curY = parseFloat(fig.dataset.imgY || '0') || 0;
      wrap.dataset.figW = String(curW);
      wrap.dataset.figX = String(curX);
      wrap.dataset.figY = String(curY);
      wrap.title = 'Seret gambar untuk memindahkan posisi, atau tarik 4 sudut hijau untuk memperbesar/memperkecil';
      if (`${srcPane}:${lineIdx}` === selectedFigId) wrap.classList.add('aktif');

      fig.insertBefore(wrap, img);
      wrap.appendChild(img);

      const bar = document.createElement('div');
      bar.className = 'rt-fig-bar';
      bar.innerHTML = `<span data-fig-size>${fmtId(curW)} cm</span>`
        + `<button type="button" class="rt-fig-bar-btn" data-fig-act="smaller" title="Perkecil (−1 cm)">−</button>`
        + `<button type="button" class="rt-fig-bar-btn" data-fig-act="bigger" title="Perbesar (+1 cm)">+</button>`
        + `<button type="button" class="rt-fig-bar-btn" data-fig-act="center" title="Kembalikan ke tengah (X 0 · Y 0)">Tengah</button>`
        + `<button type="button" class="rt-fig-bar-btn" data-fig-act="full" title="Lebar penuh halaman (15,5 cm)">Penuh</button>`;
      wrap.appendChild(bar);

      ['nw', 'ne', 'sw', 'se'].forEach(c => {
        const h = document.createElement('span');
        h.className = 'rt-fig-corner';
        h.dataset.figCorner = c;
        h.title = 'Tarik sudut untuk ubah ukuran gambar';
        wrap.appendChild(h);
      });
    });
  }

  previewBox.addEventListener('pointerdown', e => {
    const btn = e.target.closest && e.target.closest('.rt-fig-bar-btn');
    if (btn) {
      e.preventDefault();
      e.stopPropagation();
      const wrap = btn.closest('.rt-fig-wrap');
      if (!wrap) return;
      const lineIdx = Number(wrap.dataset.figLine);
      const srcPane = wrap.dataset.figSrc || 'body';
      selectedFigId = `${srcPane}:${lineIdx}`;
      const img = wrap.querySelector('.f-img');
      const curAttr = parseFloat(wrap.dataset.figW || '');
      const curMeasured = img && img.offsetWidth > 20 ? (img.offsetWidth / 37.795) : 10;
      const curW = Number.isFinite(curAttr) && curAttr >= 2 ? curAttr : curMeasured;
      const act = btn.dataset.figAct;
      if (act === 'center') {
        updateFigureTag(srcPane, lineIdx, { x: 0, y: 0 });
        toast('Posisi gambar dikembalikan ke tengah');
      } else if (act === 'full') {
        updateFigureTag(srcPane, lineIdx, { w: 15.5, x: 0 });
        toast('Ukuran gambar: 15,5 cm (penuh)');
      } else {
        const nextW = act === 'smaller' ? r1Fig(curW - 1) : r1Fig(curW + 1);
        updateFigureTag(srcPane, lineIdx, { w: nextW });
        toast('Ukuran gambar: ' + fmtId(nextW) + ' cm');
      }
      return;
    }
    const wrap = e.target.closest && e.target.closest('.rt-fig-wrap');
    if (!wrap || (e.button && e.button !== 0)) return;
    const fig = wrap.closest('.f-figure');
    const img = wrap.querySelector('.f-img');
    if (!fig || !img) return;
    e.preventDefault();
    e.stopPropagation();
    const srcPane = wrap.dataset.figSrc || 'body';
    const lineIdx = Number(wrap.dataset.figLine);
    selectedFigId = `${srcPane}:${lineIdx}`;
    updateFigSelectionUi();
    const cornerEl = e.target.closest && e.target.closest('.rt-fig-corner');
    const corner = cornerEl ? cornerEl.dataset.figCorner : null;
    const origW = Math.max(2, Math.min(17, Math.round((img.offsetWidth / 37.795) * 10) / 10));
    const origX = parseFloat(wrap.dataset.figX || '0') || 0;
    const origY = parseFloat(wrap.dataset.figY || '0') || 0;
    figDrag = {
      fig,
      wrap,
      img,
      srcPane,
      lineIdx,
      mode: corner ? 'resize' : 'move',
      corner,
      signX: (corner === 'nw' || corner === 'sw') ? -1 : 1,
      signY: (corner === 'nw' || corner === 'ne') ? -1 : 1,
      ratio: (img.naturalWidth > 0 && img.naturalHeight > 0) ? (img.naturalWidth / img.naturalHeight) : 1.33,
      x0: e.clientX,
      y0: e.clientY,
      origW,
      origX,
      origY,
      curW: origW,
      curX: origX,
      curY: origY,
      moved: false,
    };
    wrap.classList.add('resizing');
    document.body.classList.add('rt-mark-dragging');
  });

  window.addEventListener('pointermove', e => {
    if (!figDrag) return;
    const d = figDrag;
    const dxPx = e.clientX - d.x0;
    const dyPx = e.clientY - d.y0;
    if (!d.moved && Math.hypot(dxPx, dyPx) < 2) return;
    d.moved = true;
    const pxPerCm = 37.795 * Math.max(0.2, currentScale || 0.7);
    const dxCm = dxPx / pxPerCm;
    const dyCm = dyPx / pxPerCm;
    if (d.mode === 'resize') {
      const delta = Math.abs(dxCm) >= Math.abs(dyCm * d.ratio)
        ? (d.signX * dxCm * 1.6)
        : (d.signY * dyCm * d.ratio);
      d.curW = r1Fig(d.origW + delta);
      d.img.style.width = d.curW + 'cm';
      d.img.style.maxWidth = '100%';
      d.img.style.height = 'auto';
      const sz = d.wrap.querySelector('[data-fig-size]');
      if (sz) sz.textContent = fmtId(d.curW) + ' cm';
      setLiveDragInfo('Ukuran gambar: ' + fmtId(d.curW) + ' cm');
    } else {
      d.curX = r1FigX(d.origX + dxCm);
      d.curY = r1FigY(d.origY + dyCm);
      d.fig.style.position = 'relative';
      d.fig.style.left = d.curX + 'cm';
      d.fig.style.top = d.curY + 'cm';
      setLiveDragInfo('Posisi gambar: X ' + fmtId(d.curX) + ' · Y ' + fmtId(d.curY) + ' cm');
    }
  });

  function endFigDrag() {
    if (!figDrag) return;
    const d = figDrag;
    figDrag = null;
    d.wrap.classList.remove('resizing');
    document.body.classList.remove('rt-mark-dragging');
    setLiveDragInfo('');
    if (!d.moved) return;
    if (d.mode === 'resize') {
      updateFigureTag(d.srcPane, d.lineIdx, { w: d.curW });
      toast('Ukuran gambar: ' + fmtId(d.curW) + ' cm');
    } else {
      updateFigureTag(d.srcPane, d.lineIdx, { x: d.curX, y: d.curY });
      toast('Posisi gambar: X ' + fmtId(d.curX) + ' · Y ' + fmtId(d.curY) + ' cm');
    }
  }
  window.addEventListener('pointerup', endFigDrag);
  window.addEventListener('pointercancel', endFigDrag);
  document.addEventListener('pointerdown', e => {
    if (!selectedFigId) return;
    if (e.target.closest && e.target.closest('.rt-fig-wrap')) return;
    selectedFigId = null;
    updateFigSelectionUi();
  });

  // ---------- Mode Tampilan & Fokus ----------
  function setMode(mode) {
    const body = $('#wsBody');
    body.classList.remove('mode-write', 'mode-preview');
    if (mode !== 'split') body.classList.add('mode-' + mode);
    document.querySelectorAll('#modeSeg button').forEach(b => b.classList.toggle('on', b.dataset.mode === mode));
    renderPreview();
  }
  $('#modeSeg').onclick = e => { const b = e.target.closest('[data-mode]'); if (b) setMode(b.dataset.mode); };

  function toggleFocus(force) {
    const body = $('#wsBody');
    const on = body.classList.toggle('focus', force);
    $('#btnFocus').classList.toggle('btn-primary', on);
    $('#btnFocus').textContent = on ? 'Keluar Fokus (Esc)' : 'Mode Fokus';
    if (on) { editor.focus(); toast('Mode fokus aktif — tekan Esc untuk keluar'); }
    else renderPreview();
  }
  $('#btnFocus').onclick = () => toggleFocus();

  // ---------- Modal Panduan (?) ----------
  $('#btnHelp').onclick = () => $('#helpModal').classList.add('open');
  $('#helpModal').addEventListener('click', e => {
    if (e.target.id === 'helpModal' || e.target.closest('[data-close]')) $('#helpModal').classList.remove('open');
  });

  // ---------- Drawer Pengaturan Format ----------
  const fmtForm = $('#fmtForm');
  const FMT_FIELDS = ['font', 'size', 'chapterSize', 'line', 'align', 'indent', 'gap', 'paper', 'top', 'right', 'bottom', 'left'];
  const NUM_FIELDS = ['size', 'chapterSize', 'line', 'indent', 'gap', 'top', 'right', 'bottom', 'left'];

  function fillFmt(f) {
    FMT_FIELDS.forEach(k => { if (fmtForm.elements[k]) fmtForm.elements[k].value = f[k] ?? ''; });
    F.sample($('#fmtSample'), f);
  }
  function readFmt() {
    const f = { ...doc.format };
    FMT_FIELDS.forEach(k => {
      const el = fmtForm.elements[k];
      if (!el) return;
      if (NUM_FIELDS.includes(k)) { const n = parseFloat(String(el.value).replace(',', '.')); if (!isNaN(n)) f[k] = n; }
      else f[k] = el.value;
    });
    return f;
  }
  function previewFmt() {
    const f = readFmt();
    F.sample($('#fmtSample'), f);
    applyFormat(f);
    renderPreview();
  }

  $('#btnFormat').onclick = () => {
    const locked = Boolean(settings.lockFormat);
    const formats = settings.formats || [];
    const pid = settings.pedomanJenisId;
    const def = formats.find(x => x.id === pid) || formats[0];
    $('#fmtPresets').innerHTML = locked ? '' : formats.map((p, i) =>
      `<button type="button" data-preset="${i}" title="${F.escapeHtml(F.describe(p))}">${F.escapeHtml(p.name)}${p.id === pid ? ' (jenis ini)' : ''}</button>`
    ).join('');
    $('#fmtLockNote').hidden = !locked;
    $('#fmtLockNote').innerHTML = locked ? `Format dikunci admin sesuai pedoman <b>${F.escapeHtml(def ? def.name : '')}</b>. Anda dapat melihatnya, tetapi tidak dapat mengubahnya.` : '';
    fmtForm.querySelectorAll('input, select').forEach(el => { el.disabled = locked; });
    $('#fmtReset').hidden = locked;
    $('#fmtSave').hidden = locked;
    $('#fmtCancel').textContent = locked ? 'Tutup' : 'Batal';
    fmtBefore = { ...doc.format };
    fillFmt(fmtBefore);
    if ($('#wsBody').classList.contains('focus')) toggleFocus(false);
    if ($('#wsBody').classList.contains('mode-write')) setMode('split');
    $('#fmtModal').classList.add('open');
  };
  fmtForm.addEventListener('input', previewFmt);
  fmtForm.addEventListener('change', previewFmt);
  $('#fmtPresets').onclick = e => {
    const b = e.target.closest('[data-preset]');
    if (!b) return;
    const p = (settings.formats || [])[Number(b.dataset.preset)];
    if (p) { fillFmt(p); previewFmt(); }
  };
  $('#fmtReset').onclick = () => {
    const def = (settings.formats || []).find(x => x.id === settings.pedomanJenisId) || (settings.formats || [])[0];
    if (def) { fillFmt(def); previewFmt(); }
  };
  function closeFmt(keep) {
    if (!keep && fmtBefore) { applyFormat(fmtBefore); renderPreview(); }
    fmtBefore = null;
    $('#fmtModal').classList.remove('open');
  }
  $('#fmtCancel').onclick = () => closeFmt(false);
  $('#fmtModal').addEventListener('click', e => { if (e.target.id === 'fmtModal') closeFmt(false); });
  fmtForm.onsubmit = async e => {
    e.preventDefault();
    if (settings.lockFormat) return closeFmt(false);
    doc.format = readFmt();
    showLoading('Menyimpan format surat…', 'Sedang memperbarui tata letak kertas dan margin.');
    try {
      await saveNow(false);
      applyFormat(doc.format);
      renderPreview();
      closeFmt(true);
      toast('Format surat disimpan');
    } finally {
      hideLoading();
    }
  };

  // ---------- Ekspor (Word .docx, PDF 1:1 Server, PDF Cetak Browser, CSV, Teks Polos) ----------
  function submitExportForm(actionUrl) {
    const f = document.createElement('form');
    f.method = 'POST';
    f.action = actionUrl;
    f.style.display = 'none';
    const add = (name, value) => {
      const inp = document.createElement('input');
      inp.type = 'hidden';
      inp.name = name;
      inp.value = value;
      f.appendChild(inp);
    };
    add('_token', csrf);
    add('sumber_tipe', doc.sumber_tipe);
    add('sumber_id', String(doc.sumber_id));
    add('konten_json', JSON.stringify(buildKontenPayload()));
    document.body.appendChild(f);
    f.submit();
    setTimeout(() => f.remove(), 2000);
  }

  $('#btnExport').onclick = e => {
    e.stopPropagation();
    $('#exportMenu').classList.toggle('open');
  };
  document.addEventListener('click', () => $('#exportMenu').classList.remove('open'));
  $('#exportMenu').onclick = async e => {
    const t = e.target.closest('[data-export]')?.dataset.export;
    if (!t) return;
    $('#exportMenu').classList.remove('open');
    if (t !== 'txt' && t !== 'csv' && requiresNomor() && !hasValidNomor()) {
      await alertNomorWajib();
      return;
    }
    await saveNow(false);
    const missing = checklistItems().filter(i => !i.ok).map(i => i.label);
    if (t !== 'txt' && t !== 'csv' && missing.length) {
      const lanjut = await askConfirm({
        judul: 'Surat Belum Lengkap',
        pesan: `Masih ada bagian belum lengkap: ${missing.join(', ')}. Tetap lanjutkan ekspor?`,
        tombol: 'Tetap Ekspor',
      });
      if (!lanjut) return;
    }
    if (t === 'docx') { showLoading('Menyiapkan berkas Word (.docx)…', 'Mohon tunggu sebentar hingga unduhan dimulai.', { autoTutupMs: 2800 }); submitExportForm(routes.docx); }
    else if (t === 'pdf') { showLoading('Menyiapkan dokumen PDF 1:1…', 'Mohon tunggu sebentar hingga unduhan dimulai.', { autoTutupMs: 3000 }); submitExportForm(routes.pdf); }
    else if (t === 'print') { renderPreview(true, true); window.print(); }
    else if (t === 'csv') { showLoading('Menyiapkan berkas CSV…', 'Mohon tunggu sebentar hingga unduhan dimulai.', { autoTutupMs: 2400 }); submitExportForm(routes.csv); }
    else if (t === 'txt') { showLoading('Menyiapkan berkas teks polos…', 'Mohon tunggu sebentar hingga unduhan dimulai.', { autoTutupMs: 2400 }); submitExportForm(routes.txt); }
  };

  const btnSaveManual = $('#btnSaveManual');
  if (btnSaveManual) {
    btnSaveManual.onclick = async () => {
      if (requiresNomor() && !hasValidNomor()) {
        await alertNomorWajib();
        return;
      }
      if (requiresLampiranGambar() && !hasLampiranGambar()) {
        await alertLampiranGambarWajib();
        return;
      }
      btnSaveManual.disabled = true;
      const oldText = btnSaveManual.textContent;
      btnSaveManual.textContent = 'Menyimpan…';
      showLoading('Menyimpan dokumen…', 'Sedang menyinkronkan isi surat dan PDF resmi ke server.');
      try {
        await saveNow(true, { sinkron_pdf: 1 });
      } finally {
        hideLoading();
        btnSaveManual.disabled = false;
        btnSaveManual.textContent = oldText;
      }
    };
  }

  const btnWorkflow = $('#btnWorkflowAction');
  if (btnWorkflow && payload.workflowAction) {
    btnWorkflow.onclick = async () => {
      if (requiresNomor() && !hasValidNomor()) {
        await alertNomorWajib();
        return;
      }
      if (requiresLampiranGambar() && !hasLampiranGambar()) {
        await alertLampiranGambarWajib();
        return;
      }
      const wf = payload.workflowAction;
      if (wf.mode === 'terbitkan_mandat') {
        const ok = await askConfirm({
          judul: 'Terbitkan Surat Mandat',
          pesan: 'Dokumen ini akan disimpan sebagai PDF resmi, status permohonan diubah menjadi Disetujui, dan notifikasi dikirim ke Kader. Lanjutkan?',
          tombol: 'Ya, Terbitkan',
        });
        if (!ok) return;
      }
      btnWorkflow.disabled = true;
      const oldText = btnWorkflow.textContent;
      btnWorkflow.textContent = 'Memproses PDF…';
      showLoading(
        wf.mode === 'terbitkan_mandat' ? 'Menerbitkan Surat Mandat & mengirim notifikasi…' : 'Menyimpan & melampirkan PDF resmi…',
        'Mohon tunggu sebentar, halaman akan dialihkan secara otomatis setelah selesai.'
      );
      const flags = wf.mode === 'terbitkan_mandat' ? { terbitkan_mandat: 1, lampirkan: 1 } : { lampirkan: 1 };
      const data = await saveNow(true, flags);
      if (data && data.ok) {
        toast(data.pesan || 'Berhasil disimpan.');
        const dest = data.redirect_url || wf.urlKembali;
        if (dest) {
          btnWorkflow.textContent = 'Mengalihkan…';
          setTimeout(() => { window.location.href = dest; }, 450);
          return;
        }
      }
      hideLoading();
      btnWorkflow.disabled = false;
      btnWorkflow.textContent = oldText;
    };
  }

  function exportBaseTitle() {
    const clean = s => String(s || '')
      .replace(/[\r\n\t]+/g, ' ')
      .replace(/[\/\\]+/g, '-')
      .replace(/[<>:"|?*;]+/g, '')
      .replace(/\s+/g, ' ')
      .replace(/^[ .-]+|[ .-]+$/g, '');
    const nomorRaw = String(doc.nomor || '').trim();
    const punyaNomor = nomorRaw !== '' && nomorRaw !== '-' && !/belum|draf|draft|^\.{2,}$|^…+$/i.test(nomorRaw);
    const nomorAman = punyaNomor ? clean(nomorRaw) : '';
    const perihalKandidat = [doc.perihal, doc.title, doc.judul, doc.typeLabel];
    let perihalAman = '';
    for (const k of perihalKandidat) {
      const t = String(k || '').trim();
      if (!t || t === '-' || /^[\.…\s]+$/.test(t)) continue;
      const c = clean(t);
      if (c) { perihalAman = c; break; }
    }
    const base = nomorAman && perihalAman ? `${nomorAman} - ${perihalAman}` : (perihalAman || nomorAman || 'Dokumen Workspace');
    return base.slice(0, 140).replace(/[ .-]+$/, '');
  }

  let savedDocTitle = null;
  window.addEventListener('beforeprint', () => {
    savedDocTitle = document.title;
    document.title = exportBaseTitle();
    renderPreview(true, true);
  });
  window.addEventListener('afterprint', () => {
    if (savedDocTitle !== null) {
      document.title = savedDocTitle;
      savedDocTitle = null;
    }
    renderPreview();
  });

  // Peringatan sistem resmi bila ada perubahan yang belum disimpan sebelum keluar Workspace
  const btnBack = $('#btnBack') || document.querySelector('.ws-top a[href]');
  if (btnBack) {
    btnBack.addEventListener('click', async e => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const dest = btnBack.getAttribute('href');
      if (!hasUnsavedChanges()) return;
      e.preventDefault();

      if (requiresNomor() && !hasValidNomor()) {
        const pilih = await askConfirm({
          judul: 'Perubahan Belum Disimpan',
          pesan: 'Dokumen ini memiliki perubahan yang belum disimpan karena Nomor Surat belum diambil. Ambil nomor di Data Surat sekarang, atau keluar tanpa menyimpan?',
          tombol: 'Buka Data Surat',
          alt: 'Keluar Tanpa Simpan',
          batal: 'Batal',
          jenis: 'bahaya',
        });
        if (pilih === true) {
          openData('nomor');
        } else if (pilih === 'alt' && dest) {
          clearTimeout(saveTimer);
          saveTimer = null;
          hasPendingDirty = false;
          hasUnsavedManual = false;
          window.location.href = dest;
        }
        return;
      }

      if (requiresLampiranGambar() && !hasLampiranGambar()) {
        const pilih = await askConfirm({
          judul: 'Gambar Lampiran Wajib Diisi',
          pesan: 'Khusus Berita Acara, perubahan belum dapat disimpan karena Lampiran belum memuat gambar dokumentasi. Buka tab Lampiran sekarang, atau keluar tanpa menyimpan?',
          tombol: 'Buka Tab Lampiran',
          alt: 'Keluar Tanpa Simpan',
          batal: 'Batal',
          jenis: 'bahaya',
        });
        if (pilih === true) {
          switchPane('lampiran');
          editor.focus();
        } else if (pilih === 'alt' && dest) {
          clearTimeout(saveTimer);
          saveTimer = null;
          hasPendingDirty = false;
          hasUnsavedManual = false;
          window.location.href = dest;
        }
        return;
      }

      const wf = payload.workflowAction || null;
      const pilih = await askConfirm({
        judul: 'Perubahan Belum Disimpan',
        pesan: wf
          ? `Anda telah melakukan perubahan pada dokumen ini yang belum disimpan lewat "${wf.label}". Simpan perubahan terlebih dahulu sebelum keluar?`
          : 'Anda telah melakukan perubahan pada dokumen ini yang belum disimpan. Simpan perubahan terlebih dahulu sebelum keluar dari Workspace?',
        tombol: wf ? wf.label : 'Simpan & Keluar',
        alt: 'Keluar Tanpa Simpan',
        batal: 'Batal',
      });
      if (pilih === true) {
        showLoading('Menyimpan perubahan…', 'Mohon tunggu sebentar sebelum kembali ke halaman sebelumnya.');
        const flags = wf
          ? (wf.mode === 'terbitkan_mandat' ? { terbitkan_mandat: 1, lampirkan: 1 } : { lampirkan: 1 })
          : { sinkron_pdf: 1 };
        const res = await saveNow(true, flags);
        if (res && res.ok) {
          window.location.href = res.redirect_url || dest || routes.kembali;
        } else {
          hideLoading();
        }
      } else if (pilih === 'alt' && dest) {
        clearTimeout(saveTimer);
        saveTimer = null;
        hasPendingDirty = false;
        hasUnsavedManual = false;
        window.location.href = dest;
      }
    });
  }

  // ---------- Pintasan Keyboard (Persis Ruang Tulis) ----------
  document.addEventListener('keydown', e => {
    const mod = e.ctrlKey || e.metaKey, k = (e.key || '').toLowerCase();
    if (mod && !e.shiftKey && !e.altKey && k === 's') {
      e.preventDefault();
      if (requiresNomor() && !hasValidNomor()) { alertNomorWajib(); return; }
      if (requiresLampiranGambar() && !hasLampiranGambar()) { alertLampiranGambarWajib(); return; }
      showLoading('Menyimpan dokumen…', 'Sedang menyinkronkan isi surat dan PDF resmi ke server.');
      saveNow(true, { sinkron_pdf: 1 }).finally(() => hideLoading());
    }
    else if (mod && !e.shiftKey && !e.altKey && k === 'p') {
      e.preventDefault();
      if (requiresNomor() && !hasValidNomor()) { alertNomorWajib(); return; }
      renderPreview(true, true);
      saveNow(false).then(() => window.print());
    }
    else if (mod && e.shiftKey && (k === 'f' || e.code === 'KeyF')) { e.preventDefault(); toggleFocus(); }
    else if (mod && e.shiftKey && (k === 'd' || e.code === 'KeyD')) { e.preventDefault(); openData(); }
    else if (e.key === 'Escape') {
      if ($('#fmtModal').classList.contains('open')) closeFmt(false);
      document.querySelectorAll('.modal-back.open').forEach(m => { if (m.id !== 'sysConfirmModal') m.classList.remove('open'); });
      if ($('#wsBody').classList.contains('focus')) toggleFocus(false);
      $('#exportMenu').classList.remove('open');
    }
  });

  // ---------- Inisialisasi Awal ----------
  $('#docTitle').value = doc.title || '';
  editor.value = doc.body || '';
  applyFormat(doc.format);
  fillMeta();
  updateLampBtn();
  updateCounts();
  renderChecklist();
  renderPreview();
  if (requiresNomor() && !hasValidNomor()) {
    setSaveState('error', 'Nomor belum diambil');
  } else if (requiresLampiranGambar() && !hasLampiranGambar()) {
    setSaveState('error', 'Lampiran wajib ada gambar');
  }
})();
