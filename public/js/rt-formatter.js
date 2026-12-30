// Mesin Formatter Ruang Tulis untuk Dashboard PA x BPL (sinkron Legal 21,59x35,56 cm, A4, F4, Studio Header, & PDF 1:1)
window.RTFormatter = (() => {
  const escapeHtml = s => String(s == null ? '' : s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

  const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  const BULAN_H = ['Muharram', 'Safar', 'Rabiul Awal', 'Rabiul Akhir', 'Jumadil Awal', 'Jumadil Akhir', 'Rajab', 'Syaban', 'Ramadan', 'Syawal', 'Zulkaidah', 'Zulhijah'];
  const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const ROMAN = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

  const FONT_STACK = {
    'Tahoma': 'Tahoma, Verdana, sans-serif',
    'Bookman Old Style': '"Bookman Old Style", "URW Bookman", Bookman, Georgia, serif',
    'Georgia': 'Georgia, serif',
    'Times New Roman': '"Times New Roman", Times, serif',
    'Arial': 'Arial, Helvetica, sans-serif',
    'Calibri': 'Calibri, Carlito, "Segoe UI", sans-serif',
    'Cambria': 'Cambria, Caladea, Georgia, serif',
    'Verdana': 'Verdana, sans-serif',
    'Arial Black': '"Arial Black", Arial, sans-serif',
    'Century Gothic': '"Century Gothic", "URW Gothic", sans-serif',
    'Monotype Corsiva': '"Monotype Corsiva", "URW Chancery L", cursive',
    'Old English Text MT': '"Old English Text MT", "UnifrakturMaguntia", serif',
  };

  // Ukuran kertas presisi sesuai standar cetak & DomPDF (Legal 8.5 x 14 in = 21.59 x 35.56 cm)
  const PAPERS = {
    Legal: { w: 21.59, h: 35.56, label: 'Legal (21,59 × 35,56 cm)' },
    A4: { w: 21.0, h: 29.7, label: 'A4 (21 × 29,7 cm)' },
    F4: { w: 21.5, h: 33.0, label: 'F4 / Folio (21,5 × 33 cm)' },
  };

  const paperOf = f => PAPERS[(f && f.paper) || 'Legal'] || PAPERS.Legal;
  const cm = v => `${Math.round(Number(v || 0) * 1000) / 1000}cm`;
  const numOr = (v, d) => (v === '' || v == null || !Number.isFinite(Number(v))) ? d : Number(v);

  function parseDate(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
  }
  function tanggal(iso) {
    const d = parseDate(iso);
    return d ? `${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}` : '';
  }
  function hariTanggal(iso) {
    const d = parseDate(iso);
    return d ? `${HARI[d.getDay()]}, ${tanggal(iso)}` : '';
  }
  function todayIso() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  }

  // Kalender Hijriah Umm al-Qura / Tabular
  const hijriFmt = (() => {
    try { return new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', { day: 'numeric', month: 'numeric', year: 'numeric' }); }
    catch { return null; }
  })();
  function hijri(iso, offset = 0) {
    const d = parseDate(iso);
    if (!d || !hijriFmt) return null;
    d.setDate(d.getDate() + (Number(offset) || 0));
    const p = {};
    hijriFmt.formatToParts(d).forEach(x => { p[x.type] = x.value; });
    const day = parseInt(p.day, 10), month = parseInt(p.month, 10), year = parseInt(p.year, 10);
    return isNaN(day + month + year) ? null : { day, month, year, monthName: BULAN_H[month - 1] || 'Muharram' };
  }
  function tanggalH(iso, offset) {
    const h = hijri(iso, offset);
    return h ? `${h.day} ${h.monthName} ${h.year} H` : '';
  }

  function nomor(pattern, { urut, kode, instansi, unit, iso, digits = 3, hijriOffset = 0 }) {
    const d = parseDate(iso) || new Date();
    const h = hijri(iso || todayIso(), hijriOffset) || { month: d.getMonth() + 1, year: d.getFullYear() };
    return String(pattern || '{urut}/{kode}/{instansi}/{bulan}/{tahun}')
      .replace(/\{urut\}/g, String(urut).padStart(digits, '0'))
      .replace(/\{kode\}/g, kode || '')
      .replace(/\{instansi\}/g, instansi || '')
      .replace(/\{unit\}/g, unit || '')
      .replace(/\{bulan\}/g, ROMAN[h.month] || 'I')
      .replace(/\{bulanM\}/g, ROMAN[d.getMonth() + 1] || 'I')
      .replace(/\{blnH\}/g, String(h.month).padStart(2, '0'))
      .replace(/\{bln\}/g, String(d.getMonth() + 1).padStart(2, '0'))
      .replace(/\{tahunM\}/g, String(d.getFullYear()))
      .replace(/\{tahunH\}/g, String(h.year))
      .replace(/\{tahun\}/g, String(h.year))
      .replace(/\/{2,}/g, '/').replace(/^\/|\/$/g, '');
  }

  // ---------- Markup Inline ----------
  function gayaOpts(o) {
    const r = {};
    String(o || '').split(';').forEach(p => {
      const m = p.match(/^\s*(huruf|ukuran|warna)\s*=\s*(.+?)\s*$/i);
      if (!m) return;
      const k = m[1].toLowerCase(), v = m[2].replace(/&amp;/g, '&');
      if (k === 'ukuran' && Number(v) >= 6 && Number(v) <= 72) r.size = Number(v);
      if (k === 'warna' && /^#[0-9a-f]{6}$/i.test(v)) r.color = v;
    });
    return r;
  }
  function spanStyle(o) {
    const g = gayaOpts(o), st = [];
    if (g.size) st.push(`font-size:${g.size}pt`);
    if (g.color) st.push(`color:${g.color}`);
    return st.join(';');
  }
  function inline(text) {
    let s = escapeHtml(text);
    s = s.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    s = s.replace(/__(?!\s)(.+?)__/g, '<u>$1</u>');
    s = s.replace(/(^|[^*])\*(?!\s)(.+?)\*/g, '$1<em>$2</em>');
    s = s.replace(/\^([^\s^]{1,30})\^/g, '<sup>$1</sup>');
    s = s.replace(/~([^\s~]{1,30})~/g, '<sub>$1</sub>');
    s = s.replace(/(^|\s)_(?!\s)(.+?)_(?=\s|$|[.,;:])/g, '$1<em>$2</em>');
    for (let k = 0; k < 3 && s.includes('[gaya '); k++) {
      s = s.replace(/\[gaya ([^\]]{1,160})\]((?:(?!\[gaya )[\s\S])+?)\[\/gaya\]/g, (m, o, t) => {
        const st = spanStyle(o);
        return st ? `<span style="${st}">${t}</span>` : t;
      });
    }
    return s;
  }

  function scopeStyle(g, isi) {
    if (!g) return '';
    const st = [];
    if (Number(g.size) >= 6 && Number(g.size) <= 72) st.push(`font-size:${Number(g.size)}pt`);
    if (/^#[0-9a-f]{6}$/i.test(g.color || '') && g.color.toLowerCase() !== '#000000') st.push(`color:${g.color}`);
    const sp = v => v !== '' && v != null && Number(v) >= 0 && Number(v) <= 72;
    if (isi) {
      if (sp(g.before)) st.push(`--f-before:${Number(g.before)}pt`);
      if (sp(g.after)) st.push(`--f-gap:${Number(g.after)}pt`);
    } else {
      if (sp(g.before)) st.push(`margin-top:${Number(g.before)}pt`);
      if (sp(g.after)) st.push(`margin-bottom:${Number(g.after)}pt`);
    }
    return st.join(';');
  }

  const lines = s => String(s || '').replace(/\r/g, '').split('\n').map(l => l.trim()).filter(Boolean);
  const COLOR_OK = /^#[0-9a-f]{6}$/i;
  function rowStyle(r, kop) {
    const st = [];
    if (kop && r.font && FONT_STACK[r.font]) st.push(`font-family:${FONT_STACK[r.font].replace(/"/g, "'")}`);
    if (Number(r.size) > 0) st.push(`font-size:${Math.min(40, Number(r.size))}pt`);
    if (COLOR_OK.test(r.color || '') && r.color.toLowerCase() !== '#000000') st.push(`color:${r.color}`);
    st.push(`font-weight:${r.bold === false ? 'normal' : 'bold'}`);
    if (r.italic) st.push('font-style:italic');
    if (r.underline === true) st.push('text-decoration:underline');
    else if (r.underline === false) st.push('text-decoration:none');
    if (kop) {
      const spMode = String(r.spacingMode ?? r.spacing_mode ?? 'normal').toLowerCase();
      const spBy = Math.max(0, Math.min(30, Number(r.spacingBy ?? r.spacing_by ?? 0) || 0));
      if (spMode === 'expanded' && spBy > 0) st.push(`letter-spacing:${spBy}pt`, `padding-left:${spBy}pt`);
      else if (spMode === 'condensed' && spBy > 0) st.push(`letter-spacing:-${spBy}pt`);

      const posMode = String(r.positionMode ?? r.position_mode ?? 'normal').toLowerCase();
      const posBy = Math.max(0, Math.min(20, Number(r.positionBy ?? r.position_by ?? 0) || 0));
      if (posMode === 'raised' && posBy > 0) st.push(`position:relative;top:-${posBy}pt`);
      else if (posMode === 'lowered' && posBy > 0) st.push(`position:relative;top:${posBy}pt`);
    }
    const lsRaw = Number(r.lineSpacingPt ?? r.line_spacing_pt ?? 0) || 0;
    const lsMultRaw = Number(r.lineSpacingMult ?? r.line_spacing_mult ?? 0) || 0;
    const lsModeRaw = String(r.lineSpacingMode ?? r.line_spacing_mode ?? '').toLowerCase();
    const lsMode = ['auto', 'multiple', 'exact', 'at_least'].includes(lsModeRaw)
      ? lsModeRaw
      : (lsMultRaw >= 0.8 ? 'multiple' : (lsRaw >= 6 ? 'exact' : 'auto'));
    const lsPt = Math.max(6, Math.min(72, Math.round(lsRaw * 10) / 10));
    if (lsMode === 'multiple' && lsMultRaw >= 0.8) {
      const lm = Math.max(0.8, Math.min(4, Math.round(lsMultRaw * 100) / 100));
      st.push(`line-height:${lm}`);
    } else if (lsMode === 'exact' && lsRaw >= 6) {
      st.push(`line-height:${lsPt}pt`);
    } else if (lsMode === 'at_least' && lsRaw >= 6) {
      const minAuto = Math.round(((Number(r.size) || (kop ? 12 : 11)) * 1.05) * 10) / 10;
      st.push(`line-height:${Math.max(minAuto, lsPt)}pt`);
    }
    const spBefore = Math.max(0, Math.min(36, Math.round((Number(r.spaceBeforePt ?? r.space_before_pt ?? 0) || 0) * 10) / 10));
    const spAfter = Math.max(0, Math.min(36, Math.round((Number(r.spaceAfterPt ?? r.space_after_pt ?? 0) || 0) * 10) / 10));
    if (spBefore > 0 || spAfter > 0) {
      st.push(`margin-top:${spBefore}pt;margin-bottom:${spAfter}pt`);
    }
    return st.join(';');
  }
  const rowsHtml = (rows, cls, kop) => (rows || []).filter(r => r && String(r.text || '').trim())
    .map(r => {
      let inner = escapeHtml(r.text);
      if (kop) {
        const sc = Math.max(50, Math.min(200, Math.round(Number(r.scale || 100))));
        if (sc !== 100) {
          const sx = Math.round((sc / 100) * 1000) / 1000;
          inner = `<span style="display:inline-block;transform:scaleX(${sx});transform-origin:center center">${inner}</span>`;
        }
      }
      return `<p class="${cls}" style="${rowStyle(r, kop)}">${inner}</p>`;
    }).join('');

  // ---------- Blok Isi Surat ----------
  const ALIGN_TAG = /^\[(kiri|tengah|rata|kanan)\]\s*/i;
  const ALIGN_CLASS = { kiri: 'f-left', tengah: 'f-center', rata: 'f-justify', kanan: 'f-right' };
  const ALIGN_CSS = { kiri: 'left', tengah: 'center', rata: 'justify', kanan: 'right' };
  const IMG_SRC_OK = /^(\/workspace\/aset\/\d+(\?trim=1)?|data:image\/(png|jpeg|jpg|webp|gif);base64,[A-Za-z0-9+/=]+)$/;
  const DETAIL_RE = /^([^:|\[>#\s][^:]{0,34}?)(?:\s+:\s*(.*)|:\s+(\S.*))$/;
  const detailMatch = line => { const m = line.match(DETAIL_RE); return m ? [m[0], m[1], m[2] != null ? m[2] : m[3]] : null; };
  const MARKER = /^([a-z]|\d{1,2})[.)]\s+(.*)$/;
  const KONS = /^(menimbang|mengingat|memperhatikan|membaca|mendengar|menetapkan|kesatu|kedua|ketiga|keempat|kelima|keenam|ketujuh|kedelapan|kesembilan|kesepuluh|pertama)\b/i;

  const LINE = { tipis: '1px solid #000', tebal: '2.5px solid #000', ganda: '3px double #000', putus: '1px dashed #000' };
  const BINGKAI = ['semua', 'luar', 'dalam', 'horizontal', 'tanpa'];
  const OPT_RE = /^(bingkai|garis|lebar|x|y)\s*:\s*(.*)$/i;
  function parseOpts(parts) {
    const o = {}, rest = [];
    parts.forEach(p => { const m = p.match(OPT_RE); if (m) o[m[1].toLowerCase()] = m[2].trim().toLowerCase(); else rest.push(p); });
    return { o, rest };
  }
  function cellBorder(mode, line, r, c, R, C) {
    const L = LINE[line] || LINE.tipis, N = 'none';
    let t = N, b = N, l = N, rt = N;
    if (mode === 'semua') t = b = l = rt = L;
    else if (mode === 'luar') { if (r === 0) t = L; if (r === R - 1) b = L; if (c === 0) l = L; if (c === C - 1) rt = L; }
    else if (mode === 'dalam') { if (r > 0) t = L; if (c > 0) l = L; }
    else if (mode === 'horizontal') { if (r === 0) t = b = L; if (r === R - 1) b = L; }
    return `border-top:${t};border-right:${rt};border-bottom:${b};border-left:${l}`;
  }
  const isRow = raw => raw.trim().startsWith('|');
  const rowCells = raw => raw.trim().replace(/^\||\|$/g, '').split('|').map(c => c.trim());

  function renderBody(body, images = {}, opts = {}) {
    const out = [];
    const src = String(body || '').replace(/\r/g, '').split('\n');
    const dkStyle = opts.dkW ? ` style="min-width:${cm(opts.dkW)}"` : '';
    let para = [], list = null, quote = [], detail = [];

    const flushPara = () => {
      if (para.length) {
        let text = para.join(' '), cls = 'f-p';
        const m = text.match(ALIGN_TAG);
        if (m) { text = text.slice(m[0].length); cls += ' ' + ALIGN_CLASS[m[1].toLowerCase()]; }
        out.push(`<p class="${cls}">${inline(text)}</p>`);
      }
      para = [];
      if (quote.length) out.push(`<blockquote class="f-quote">${inline(quote.join(' '))}</blockquote>`);
      quote = [];
    };
    const flushList = () => {
      if (list) out.push(`<${list.tag} class="f-list">${list.items.map(i => `<li>${inline(i)}</li>`).join('')}</${list.tag}>`);
      list = null;
    };
    const valueHtml = d => d.items
      ? `<table class="f-items">${d.items.map(it => `<tr><td class="f-im">${escapeHtml(it.m)}</td><td class="f-it">${inline(it.t)}</td></tr>`).join('')}</table>`
      : inline(d.v);
    const flushDetail = () => {
      const kons = detail.some(d => d.items || KONS.test(d.k));
      const rows = detail.map(d => `<tr><td class="f-dk"${kons ? '' : dkStyle}>${inline(d.k)}</td><td class="f-dc">:</td><td class="f-dv">${valueHtml(d)}</td></tr>`).join('');
      if (detail.length) out.push(kons ? { kons: rows } : `<table class="f-detail">${rows}</table>`);
      detail = [];
    };
    const flush = () => { flushPara(); flushList(); flushDetail(); };

    for (let i = 0; i < src.length; i++) {
      const line = src[i].replace(/\t+/g, ' ').trim();
      let m;
      if (!line) { flush(); continue; }
      const last = detail[detail.length - 1];

      if (last && last.items && (m = line.match(MARKER))) {
        last.items.push({ m: line.slice(0, line.indexOf(m[2])).trim(), t: m[2] });
      } else if ((m = line.match(/^#{1,3}\s+(.+)/))) {
        flush();
        const am = m[1].match(ALIGN_TAG);
        out.push(`<p class="f-h2${am ? ' ' + ALIGN_CLASS[am[1].toLowerCase()] : ''}">${inline(am ? m[1].slice(am[0].length) : m[1])}</p>`);
      } else if ((m = line.match(/^\[gambar\s*:?\s*([^\]]*)\]/i))) {
        flush();
        const parts = m[1].split('|').map(x => x.trim());
        const { o, rest } = parseOpts(parts.slice(1));
        const cap = parts[0] || '', id = rest[0] || '';
        const img = id && images[id];
        const rawW = parseFloat(String(o.lebar || '').replace(',', '.'));
        const wCm = Number.isFinite(rawW) && rawW >= 2 && rawW <= 17 ? Math.round(rawW * 10) / 10 : 0;
        const rawX = parseFloat(String(o.x || '').replace(',', '.'));
        const xCm = Number.isFinite(rawX) ? Math.max(-8, Math.min(8, Math.round(rawX * 10) / 10)) : 0;
        const rawY = parseFloat(String(o.y || '').replace(',', '.'));
        const yCm = Number.isFinite(rawY) ? Math.max(-4, Math.min(12, Math.round(rawY * 10) / 10)) : 0;
        const figStyles = [];
        if (xCm !== 0 || yCm !== 0) {
          figStyles.push('position:relative');
          if (xCm !== 0) figStyles.push(`left:${cm(xCm)}`);
          if (yCm !== 0) figStyles.push(`top:${cm(yCm)}`);
        }
        const imgStyles = [];
        if (o.bingkai && o.bingkai !== 'tanpa') imgStyles.push(`border:${LINE[o.bingkai] || LINE.tipis}`, 'padding:2px');
        if (wCm > 0) imgStyles.push(`width:${cm(wCm)}`, 'max-width:100%', 'height:auto');
        const pic = img && IMG_SRC_OK.test(img.data || '')
          ? `<img class="f-img" src="${img.data}" data-img="${escapeHtml(id)}" alt="${escapeHtml(cap)}"${imgStyles.length ? ` style="${imgStyles.join(';')}"` : ''}>`
          : `<div class="f-figbox">${id ? '[ gambar tidak ditemukan ]' : '[ tempat gambar ]'}</div>`;
        out.push(`<div class="f-figure" data-line="${i}" data-src="${escapeHtml(opts.src || 'body')}"${wCm > 0 ? ` data-img-w="${wCm}"` : ''} data-img-x="${xCm}" data-img-y="${yCm}"${figStyles.length ? ` style="${figStyles.join(';')}"` : ''}>${pic}${cap ? `<p class="f-caption">${inline(cap)}</p>` : ''}</div>`);
      } else if ((m = line.match(/^>\s?(.*)/))) {
        flushList(); flushDetail();
        if (para.length) { const q = quote; quote = []; flushPara(); quote = q; }
        quote.push(m[1]);
      } else if ((m = line.match(/^\[tabel\s*:?\s*([^\]]*)\]/i)) || isRow(src[i])) {
        flush();
        const tagLine = i;
        const { o, rest } = parseOpts(m ? m[1].split('|').map(x => x.trim()) : []);
        const cap = rest.join(' | ').trim();
        const rows = [];
        if (!m) i--;
        while (i + 1 < src.length && isRow(src[i + 1])) {
          i++;
          const cells = rowCells(src[i]);
          if (cells.every(c => /^:?-{2,}:?$/.test(c))) continue;
          rows.push(cells);
        }
        const mode = BINGKAI.includes(o.bingkai) ? o.bingkai : 'semua';
        const C = Math.max(1, ...rows.map(r => r.length));
        const widths = (o.lebar || '').split(',').map(x => parseFloat(x)).filter(x => x > 0);
        const cols = widths.length === C ? `<colgroup>${widths.map(w => `<col style="width:${w}%">`).join('')}</colgroup>` : '';
        let t = cap ? `<p class="f-caption">${inline(cap)}</p>` : '';
        t += `<table class="f-table" data-line="${tagLine}" data-cols="${C}">${cols}`;
        rows.forEach((r, ri) => {
          const tag = ri === 0 ? 'th' : 'td';
          t += '<tr>' + r.map((c, ci) => {
            const am = c.match(ALIGN_TAG);
            return `<${tag} style="${cellBorder(mode, o.garis, ri, ci, rows.length, r.length)}${am ? ';text-align:' + ALIGN_CSS[am[1].toLowerCase()] : ''}">${inline(am ? c.slice(am[0].length) : c)}</${tag}>`;
          }).join('') + '</tr>';
        });
        if (!rows.length) t += '<tr><td>(isi tabel dengan baris diawali tanda | )</td></tr>';
        out.push(t + '</table>');
      } else if ((m = line.match(/^[-*•]\s+(.+)/))) {
        flushPara(); flushDetail();
        if (!list || list.tag !== 'ul') { flushList(); list = { tag: 'ul', items: [] }; }
        list.items.push(m[1]);
      } else if ((m = line.match(/^\d+[.)]\s+(.+)/))) {
        flushPara(); flushDetail();
        if (!list || list.tag !== 'ol') { flushList(); list = { tag: 'ol', items: [] }; }
        list.items.push(m[1]);
      } else if ((m = detailMatch(line)) && m[1].trim().split(/\s+/).length <= 5) {
        flushList(); flushPara();
        const v = m[2], mk = v.match(MARKER);
        detail.push(mk ? { k: m[1].trim(), items: [{ m: v.slice(0, v.indexOf(mk[2])).trim(), t: mk[2] }] } : { k: m[1].trim(), v });
      } else {
        flushList(); flushDetail();
        if (quote.length) flushPara();
        para.push(line);
      }
    }
    flush();

    const html = [];
    for (let i = 0; i < out.length; i++) {
      const o = out[i];
      if (typeof o === 'string') { html.push(o); continue; }
      let rows = o.kons;
      for (;;) {
        let j = i + 1;
        const mid = [];
        while (j < out.length && typeof out[j] === 'string' && /^<p class="f-(p|h2)\b/.test(out[j]) && mid.length < 3) mid.push(out[j++]);
        if (j < out.length && typeof out[j] !== 'string') {
          rows += mid.map(md => `<tr class="f-kons-mid"><td colspan="3">${md}</td></tr>`).join('') + out[j].kons;
          i = j;
        } else break;
      }
      html.push(`<table class="f-detail f-kons">${rows}</table>`);
    }
    return html.join('\n');
  }

  function lineKinds(body) {
    const kinds = [];
    let items = false;
    String(body || '').replace(/\r/g, '').split('\n').forEach(raw => {
      const line = raw.replace(/\t+/g, ' ').trim();
      let k, m;
      if (!line) k = 'blank';
      else if (items && MARKER.test(line)) k = 'detail';
      else if (/^#{1,3}\s+\S/.test(line)) k = 'h';
      else if (/^\[gambar/i.test(line)) k = 'img';
      else if (/^>/.test(line)) k = 'quote';
      else if (/^\[tabel/i.test(line)) k = 'tabletag';
      else if (line.startsWith('|')) k = 'row';
      else if (/^[-*•]\s+\S/.test(line) || /^\d+[.)]\s+\S/.test(line)) k = 'list';
      else if ((m = detailMatch(line)) && m[1].trim().split(/\s+/).length <= 5) { k = 'detail'; items = MARKER.test(m[2] || ''); }
      else k = 'p';
      if (k !== 'detail') items = false;
      kinds.push(k);
    });
    return kinds;
  }

  // ---------- Kop Surat (paritas penuh Ruang Tulis pajan: 7 Wrap Text, Crop %, Posisi cm, Garis Kop, & Bismillah) ----------
  const WRAP = ['inline', 'square', 'tight', 'through', 'topBottom', 'behind', 'front'];
  function kopRows(k) {
    if (Array.isArray(k.rows) && k.rows.length) return k.rows;
    const ls = lines(k.lines);
    return ls.map((text, i) => ({ text, font: '', size: i === 0 ? 14 : (i === ls.length - 1 ? 11 : 12), color: '#000000', bold: true }));
  }
  function logoOf(k, side) {
    const l = side === 'left' ? (k.logoLeft || (k.logo ? { data: k.logo } : null)) : k.logoRight;
    if (!l || !IMG_SRC_OK.test(l.data || '')) return null;
    const c = l.crop || {}, pc = v => Math.min(45, Math.max(0, Number(v) || 0));
    return {
      data: l.data,
      w: Math.min(10, Math.max(0.3, Number(l.w) || 1.8)),
      h: Number(l.h) > 0 ? Math.min(10, Math.max(0.3, Number(l.h))) : 0,
      x: Number(l.x) || 0,
      y: Number(l.y) || 0,
      wrap: WRAP.includes(l.wrap) ? l.wrap : 'inline',
      crop: { t: pc(c.t), r: pc(c.r), b: pc(c.b), l: pc(c.l) },
      lock: l.lock !== false,
      ratio: Number(l.ratio) || 0,
    };
  }
  function logoPic(l, side) {
    const { t, r, b } = l.crop, lc = l.crop.l;
    const hasCrop = !!(t || r || b || lc);
    const visW = Math.max(0.1, 1 - (lc + r) / 100);
    const visH = Math.max(0.1, 1 - (t + b) / 100);
    let inner;
    let boxH = l.h;
    if (boxH) {
      const iw = l.w / visW;
      const ih = boxH / visH;
      inner = `<img src="${l.data}" alt="Logo ${side}" draggable="false" style="width:${cm(iw)};height:${cm(ih)};margin-left:${cm(-iw * lc / 100)};margin-top:${cm(-ih * t / 100)}">`;
    } else if (hasCrop && l.ratio > 0) {
      const iw = l.w / visW;
      const ih = iw / l.ratio;
      boxH = ih * visH;
      inner = `<img src="${l.data}" alt="Logo ${side}" draggable="false" style="width:${cm(iw)};height:${cm(ih)};margin-left:${cm(-iw * lc / 100)};margin-top:${cm(-ih * t / 100)}">`;
    } else if (hasCrop) {
      const iw = 100 / visW;
      inner = `<img src="${l.data}" alt="Logo ${side}" draggable="false" style="width:${iw}%;height:auto;margin-left:${-iw * lc / 100}%;clip-path:inset(${t}% ${r}% ${b}% ${lc}%)">`;
    } else {
      inner = `<img src="${l.data}" alt="Logo ${side}" draggable="false" style="width:100%;height:auto">`;
    }
    const st = [`width:${cm(l.w)}`];
    if (boxH) st.push(`height:${cm(boxH)}`);
    const shape = l.wrap === 'tight' || l.wrap === 'through';
    if (l.wrap === 'front' || l.wrap === 'behind') {
      st.push('position:absolute', `top:${cm(l.y)}`, side === 'left' ? `left:${cm(l.x)}` : `right:${cm(-l.x)}`);
    } else if (l.wrap === 'inline' || l.wrap === 'topBottom') {
      st.push('position:relative', `left:${cm(l.x)}`, `top:${cm(l.y)}`);
    } else {
      st.push(`float:${side}`, 'position:relative', `left:${cm(l.x)}`, `top:${cm(l.y)}`,
        side === 'left' ? `margin-right:${l.wrap === 'through' ? '0' : '0.2cm'}` : `margin-left:${l.wrap === 'through' ? '0' : '0.2cm'}`);
      if (shape && !l.h) {
        st.push(`shape-outside:url(${l.data})`, 'shape-image-threshold:0.5', `shape-margin:${l.wrap === 'tight' ? '0.1cm' : '0'}`);
      }
    }
    return `<span class="l-kop-pic l-wrap-${l.wrap}" data-logo="${side}" style="${st.join(';')}">${inner}</span>`;
  }
  function kop(k) {
    k = k || {};
    const rows = kopRows(k);
    const L = logoOf(k, 'left'), R = logoOf(k, 'right');
    if (!rows.some(r => String(r.text || '').trim()) && !k.kop_html && !L && !R) return '';

    const rowTexts = new Set(rows.map(r => String(r && r.text || '').trim().toLowerCase()).filter(Boolean));
    const extraMeta = k.barisTerpadu
      ? []
      : lines(k.alamat).concat(lines(k.kontak)).filter(l => !rowTexts.has(l.toLowerCase()));
    const textHtml = rows.some(r => String(r.text || '').trim())
      ? rowsHtml(rows, 'l-kop-l', true) + extraMeta.map(l => `<p class="l-kop-addr">${inline(l)}</p>`).join('')
      : (k.kop_html || '');

    const logos = [[L, 'left'], [R, 'right']].filter(x => x[0]);
    const of = (...ws) => logos.filter(x => ws.includes(x[0].wrap));
    const abs = of('front', 'behind').map(([l, s]) => logoPic(l, s)).join('');
    const tb = of('topBottom').map(([l, s]) => `<div class="l-kop-tb l-kop-tb-${s}">${logoPic(l, s)}</div>`).join('');
    const floats = of('square', 'tight', 'through').map(([l, s]) => logoPic(l, s)).join('');
    const leftInline = logos.find(([l, side]) => side === 'left' && l.wrap === 'inline');
    const rightInline = logos.find(([l, side]) => side === 'right' && l.wrap === 'inline');
    const symInlineW = (leftInline || rightInline)
      ? Math.max(leftInline ? leftInline[0].w : 0, rightInline ? rightInline[0].w : 0) + 0.15
      : 0;
    const cell = s => {
      if (symInlineW <= 0) return '';
      const x = s === 'left' ? leftInline : rightInline;
      if (x) return `<td class="l-kop-logo" style="width:${cm(symInlineW)};vertical-align:middle">${logoPic(x[0], s)}</td>`;
      return `<td class="l-kop-logo l-kop-spacer" style="width:${cm(symInlineW)}" aria-hidden="true"><div style="width:${cm(symInlineW)};height:1px"></div></td>`;
    };

    const g = k.garis || { gaya: 'tebal_tipis', atas: 3, bawah: 1, jarak: 2, warna: '#000000', kiri: 0, lebar: 100 };
    let lineHtml = '';
    if (g.gaya !== 'tanpa') {
      const kiriPx = Math.max(0, Math.min(450, Number(g.kiri) || 0));
      const lebarPct = Math.max(10, Math.min(100, Number(g.lebar) || 100));
      const wStyle = `margin-left:${kiriPx}px;width:${lebarPct}%;margin-top:4pt;margin-bottom:3pt;box-sizing:border-box;`;
      if (g.gaya === 'ganda') {
        lineHtml = `<div class="l-kop-line" data-kop-line="1" style="${wStyle}"><div style="border-top:${Math.max(1, g.atas || 3)}px double ${g.warna || '#000'};height:0;"></div></div>`;
      } else if (g.gaya === 'tunggal') {
        lineHtml = `<div class="l-kop-line" data-kop-line="1" style="${wStyle}"><div style="border-top:${Math.max(1, g.atas || 2)}px solid ${g.warna || '#000'};height:0;"></div></div>`;
      } else {
        lineHtml = `<div class="l-kop-line" data-kop-line="1" style="${wStyle}"><div style="border-top:${Math.max(1, g.atas || 3)}px solid ${g.warna || '#000'};height:0;"></div>${(g.bawah ?? 1) > 0 ? `<div style="border-top:${g.bawah || 1}px solid ${g.warna || '#000'};margin-top:${g.jarak || 2}px;height:0;"></div>` : ''}</div>`;
      }
    }

    const tblStyle = symInlineW > 0 ? ' style="width:100%;table-layout:fixed"' : '';
    const colGroup = symInlineW > 0 ? `<colgroup><col style="width:${cm(symInlineW)}"><col><col style="width:${cm(symInlineW)}"></colgroup>` : '';
    return `<div class="l-kop-wrap">${abs}<table class="l-kop"${tblStyle}>${colGroup}<tr>${cell('left')}<td class="l-kop-text">${tb}${floats}${textHtml}<div class="l-kop-clear"></div></td>${cell('right')}</tr></table></div>${lineHtml}`;
  }

  function bismillah(k, sp) {
    const b = (k && k.bismillah) || { show: true, size: 22 };
    if (b.show === false) return '';
    const mtVal = sp && Number.isFinite(Number(sp.bismKop)) ? Math.max(0, Number(sp.bismKop)) : 2;
    const mt = `margin-top:${mtVal}pt;margin-bottom:0;line-height:1;`;
    if (b.data && IMG_SRC_OK.test(b.data)) {
      return `<p class="l-bismillah" style="${mt}"><img class="l-bism-img" src="${b.data}" alt="Bismillahirrahmanirrahim" style="width:${cm(Number(b.w) || 5.5)}"></p>`;
    }
    return `<p class="l-bismillah" lang="ar" dir="rtl" style="${mt}font-size:${Math.min(60, Math.max(10, Number(b.size) || 22))}pt">&#xFDFD;</p>`;
  }

  const ph = (text, plain) => plain ? '…………' : `<span class="l-ph">${escapeHtml(text)}</span>`;
  const MARK_DEF = { sig1: { x: 2.3, y: 0.2, w: 3.0 }, sig2: { x: 2.1, y: 0.2, w: 3.0 }, stamp: { x: 2.1, y: 0.05, w: 2.1 } };
  const SALAM_K = 1.8, SALAM_C = 0.4;

  let measureCtx = null;
  function textCm(txt, font, sizePt, bold) {
    if (typeof document === 'undefined') return 0;
    measureCtx = measureCtx || document.createElement('canvas').getContext('2d');
    measureCtx.font = `${bold ? 'bold ' : ''}${sizePt}pt ${FONT_STACK[font] || FONT_STACK.Tahoma}`;
    return measureCtx.measureText(txt).width / 37.795;
  }

  const PLACE_ABBR = [[/^kabupaten\s+/i, 'Kab. '], [/^kota administrasi\s+/i, 'Kota Adm. '], [/^provinsi\s+/i, 'Prov. ']];
  const abbrPlace = p => PLACE_ABBR.reduce((t, [re, to]) => t.replace(re, to), String(p || ''));

  function salamFit(doc, S) {
    const L = ((S.template || {}).signLayout) || { rightStart: 9.8 };
    const rs = Math.max(3, Math.min(14, numOr(L.rightStart, 9.8)));
    const full = doc.tempat || '';
    const f = doc.format || { font: 'Tahoma', size: 11, paper: 'Legal', left: 2, right: 2 };
    const d = parseDate(doc.tanggal);
    if (!d) return { rs, place: full, mode: 'inline', start: rs };
    const kel = (doc.style || {}).kel || {};
    const font = f.font || 'Tahoma', size = Number(kel.size) >= 6 ? Number(kel.size) : (f.size || 11);
    const N = S.numbering || {}, h = N.showHijri === false ? null : hijri(doc.tanggal, N.hijriOffset);
    const w = t => textCm(t, font, size);
    const pt = v => v * 0.03528;
    const dates = h ? Math.max(w(`${h.day} ${h.monthName}`) + w(`${h.year} H`), w(`${d.getDate()} ${BULAN[d.getMonth()]}`) + w(`${d.getFullYear()} M`)) + pt(9)
      : w(tanggal(doc.tanggal));
    const content = paperOf(f).w - (f.left || 2) - (f.right || 2);
    const need = place => (place ? w(place + ',') + pt(4) : 0) + dates + 0.1;
    const short = abbrPlace(full);
    if (need(full) <= content - rs) return { rs, place: full, mode: 'inline', start: rs };
    if (short !== full && need(short) <= content - rs) return { rs, place: short, mode: 'abbr', start: rs };
    const start = Math.max(0, Math.floor((content - need(short)) * 10) / 10);
    return { rs, place: short, mode: 'shift', start };
  }

  function markOf(doc, k) {
    const m = ((doc.marks || {})[k]) || {};
    const d = ((doc.markAutoDefaults || {})[k]) || MARK_DEF[k];
    return { on: !!m.on, x: numOr(m.x, d.x), y: numOr(m.y, d.y), w: Math.max(0.5, numOr(m.w, d.w)), custom: !!m.custom };
  }
  function markImg(doc, k) {
    const m = markOf(doc, k);
    const src = k === 'stamp' ? doc.stampImg : ((k === 'sig1' ? doc.ttd : doc.ttd2) || {}).img;
    if (!m.on || !src || !IMG_SRC_OK.test(src)) return '';
    return `<img class="l-mark l-mark-${k === 'stamp' ? 'stamp' : 'sig'}" data-mark="${k}" src="${src}" alt="${k === 'stamp' ? 'Stempel' : 'Tanda tangan'}" style="left:${cm(m.x)};top:${cm(m.y)};width:${cm(m.w)}">`;
  }

  function penetapan(doc, S, plain) {
    const N = S.numbering || {};
    const h = N.showHijri === false ? null : hijri(doc.tanggal, N.hijriOffset);
    const d = parseDate(doc.tanggal);
    const place = doc.tempat ? escapeHtml(doc.tempat) : ph('Tempat', plain);
    const puSt = 'border-bottom:1px solid #000;padding-bottom:1.5pt;white-space:nowrap';
    const pySt = 'text-align:right;white-space:nowrap';
    const rowsDate = !d ? `<tr><td class="l-pk">Pada Tanggal</td><td class="l-pc">:</td><td colspan="2">${ph('Tanggal', plain)}</td></tr>`
      : h ? `<tr><td class="l-pk">Pada Tanggal</td><td class="l-pc">:</td><td class="l-pd l-pu" style="${puSt}">${h.day} ${h.monthName}</td><td class="l-py l-pu" style="${puSt};${pySt}">${h.year} H</td></tr>
          <tr><td></td><td></td><td class="l-pd" style="white-space:nowrap">${d.getDate()} ${BULAN[d.getMonth()]}</td><td class="l-py" style="${pySt}">${d.getFullYear()} M</td></tr>`
      : `<tr><td class="l-pk">Pada Tanggal</td><td class="l-pc">:</td><td class="l-pd" style="white-space:nowrap">${d.getDate()} ${BULAN[d.getMonth()]}</td><td class="l-py" style="${pySt}">${d.getFullYear()}</td></tr>`;
    return `<table class="l-penetapan" style="width:100%"><tr><td class="l-pk">Ditetapkan di</td><td class="l-pc">:</td><td colspan="2">${place}</td></tr>${rowsDate}</table>`;
  }

  function closing(doc, S, plain) {
    const L = ((S.template || {}).signLayout) || { rightStart: 9.8, leftIndent: 0, gap: 2.2 };
    const pos = doc.jabatanPos === 'bawah' ? 'bawah' : 'atas';
    const two = Number(doc.signCount) === 2;
    const naskah = doc.layout === 'naskah';
    const jab = (t, comma) => t.jabatan ? lines(t.jabatan).map(inline).join('<br>') + (comma ? ',' : '') : ph('Jabatan', plain);
    const name = t => `<b style="font-weight:bold"><u style="text-decoration:underline">${t.nama ? escapeHtml(t.nama) : ph('Nama Lengkap', plain)}</u></b>`;
    const auth = rowsHtml(doc.authority, 'l-auth');
    const salam = !naskah && !!doc.salam;
    const kota = salam || (naskah && doc.tanggalGaya === 'kota');
    const date = tanggal(doc.tanggal);
    const N = S.numbering || {}, d = parseDate(doc.tanggal);
    const h = d && N.showHijri !== false ? hijri(doc.tanggal, N.hijriOffset) : null;
    const fit = kota ? salamFit(doc, S) : null;
    const spl = fit && fit.place ? escapeHtml(fit.place) + ',' : (doc.tempat ? escapeHtml(doc.tempat) + ',' : '');
    const puSt = 'border-bottom:1px solid #000;padding-bottom:1.5pt;white-space:nowrap';
    const pySt = 'text-align:right;white-space:nowrap';
    const sDate = !kota ? '' : h
      ? `<table class="l-penetapan l-sdate-t" style="width:100%"><tr><td class="l-pk" style="width:1%;white-space:nowrap">${spl}</td><td class="l-pd l-pu" style="${puSt}">${h.day} ${h.monthName}</td><td class="l-py l-pu" style="${puSt};${pySt}">${h.year} H</td></tr>
          <tr><td class="l-pk"></td><td class="l-pd" style="white-space:nowrap">${d.getDate()} ${BULAN[d.getMonth()]}</td><td class="l-py" style="${pySt}">${d.getFullYear()} M</td></tr></table>`
      : `<p class="l-sdate">${spl}${spl && date ? ' ' : ''}${date ? escapeHtml(date) : ph('Tanggal', plain)}</p>`;
    const pen = naskah && !kota ? penetapan(doc, S, plain) : sDate;
    const signers = two ? [doc.ttd || {}, doc.ttd2 || {}] : [doc.ttd || {}];
    const gap = i => `<div class="l-sign-gap" style="height:${cm(numOr(L.gap, 2.2))}">${markImg(doc, i ? 'sig2' : 'sig1')}${i === signers.length - 1 ? markImg(doc, 'stamp') : ''}</div>`;
    const rowsOf = cellsFor => {
      const r = [];
      if (pos === 'atas') r.push(cellsFor(t => jab(t, true)));
      r.push(cellsFor((t, i) => gap(i)));
      r.push(cellsFor(name));
      if (pos === 'bawah') r.push(cellsFor(t => jab(t, false)));
      return r;
    };
    const center = !two && !naskah && !salam;
    const f = doc.format || { paper: 'Legal', left: 2, right: 2 };
    const contentW = Math.max(8, paperOf(f).w - (Number(f.left) || 2) - (Number(f.right) || 2));
    const rs = Math.max(3, Math.min(contentW - 3.5, kota ? fit.rs : numOr(L.rightStart, 9.8)));
    const rightColW = Math.max(3.5, Math.round((contentW - rs) * 100) / 100);
    const li = numOr(L.leftIndent, 0) + (salam ? SALAM_K : 0);
    const ind = c => li ? `<div style="padding-left:${cm(li)}">${c}</div>` : c;
    const rows = [];
    if (pen && fit && fit.mode === 'shift') rows.push([null, `<div class="l-sdate-shift" style="margin-left:${cm(fit.start)}">${pen}</div>`]);
    else if (pen) rows.push(['', pen]);
    if (auth) rows.push(['', `<div class="l-auth-wrap">${auth}</div>`]);
    rowsOf(f => two ? [ind(f(signers[0], 0)), f(signers[1], 1)] : ['', f(signers[0], 0)]).forEach(c => rows.push(c));
    return `<table class="l-close${center ? ' l-close-center' : ''}${kota ? ' l-close-salam' : ''}" style="width:100%"><colgroup><col style="width:${cm(rs)}"><col style="width:${cm(rightColW)}"></colgroup>${rows.map(([a, b]) => a === null
      ? `<tr><td class="l-cr" colspan="2">${b}</td></tr>` : `<tr><td class="l-cl" style="width:${cm(rs)}">${a}</td><td class="l-cr" style="width:${cm(rightColW)}">${b}</td></tr>`).join('')}</table>`;
  }

  // ---------- Lampiran & Slot "...." ----------
  const SLOT = /\.{3,}|…+/g;
  function lampSlots(isi, fills = [], mark = false) {
    const labels = [], out = [];
    let n = 0, header = null, rowNo = 0;
    String(isi || '').replace(/\r/g, '').split('\n').forEach(raw => {
      const t = raw.trim();
      if (/^\[(tabel|gambar)/i.test(t)) { header = null; rowNo = 0; out.push(raw); return; }
      const row = isRow(raw);
      if (!row) { header = null; rowNo = 0; }
      let cells = null;
      if (row) { cells = rowCells(raw); if (cells.every(c => /^:?-{2,}:?$/.test(c))) { out.push(raw); return; } if (!header) header = cells; else rowNo++; }
      const dm = !row && detailMatch(t);
      const line = raw.replace(SLOT, (m0, off) => {
        const i = n++;
        let label;
        if (row) {
          const col = (raw.slice(0, off).match(/\|/g) || []).length - 1;
          const head = header && header !== cells ? header[col] : '';
          const first = cells[0] && !/\.{3,}|…/.test(cells[0]) ? cells[0] : String(rowNo || 1);
          label = header === cells ? `Judul kolom ${col + 1}` : `${head || 'Kolom ' + (col + 1)} · baris ${first}`;
        } else if (dm) label = dm[1].trim();
        else label = (raw.slice(Math.max(0, off - 36), off).trim() + ' [....] ' + raw.slice(off + m0.length, off + m0.length + 22).trim()).trim();
        labels.push(label.replace(/\*\*|__|\[\/?gaya[^\]]*\]|\[(kiri|tengah|rata|kanan)\]\s*/gi, ''));
        const v = String(fills[i] == null ? '' : fills[i]).replace(/[\r\n]+/g, ' ').trim();
        const val = v ? (row ? v.replace(/\|/g, '/') : v) : m0;
        return mark ? `\u0001${i}${v ? 'f' : ''}\u0002${val}\u0004` : val;
      });
      out.push(line);
    });
    return { labels, text: out.join('\n') };
  }

  function isOptionalNomorDoc(doc) {
    return doc && (doc.jenis === 'sk_kelulusan' || doc.sumber_tipe === 'sk_kelulusan' || Boolean(doc.nomorOpsional));
  }

  function lampHeadText(doc, plain, no) {
    const judul = doc.layout === 'naskah' ? lines(doc.judul || doc.typeLabel).join(' ') : (doc.typeLabel || 'Surat');
    const per = doc.perihal ? inline(lines(doc.perihal).join(' ')) : ph(doc.useTentang ? 'Tentang' : 'Perihal', plain);
    const tanpaNomor = !String(doc.nomor || '').trim() && isOptionalNomorDoc(doc);
    const authLines = Array.isArray(doc.authority)
      ? doc.authority.map(r => String((r && (r.text ?? r.teks)) || '').trim()).filter(Boolean)
      : lines(doc.authority);
    const pbSatuParagraf = authLines.join(' ').replace(/\s+/g, ' ').trim();
    const val = {
      judul: escapeHtml(judul),
      nomor: no,
      tentang: per,
      perihal: per,
      pihak_berwenang: escapeHtml(pbSatuParagraf),
      tanggal: escapeHtml(tanggal(doc.tanggal)) || ph('Tanggal', plain),
      jenis: escapeHtml(doc.typeLabel || 'Surat'),
    };
    const isBa = doc.jenis === 'berita_acara' || Boolean(doc.lampiranBebas);
    let t = String(doc.lampiranJudul || '').trim().replace(/^lampiran\s*:\s*/i, '');
    if (isBa && (!t || /\{(tentang|perihal)\}/i.test(t))) {
      t = '{judul} Nomor: {nomor} {pihak_berwenang}';
    } else if (!t) {
      t = `{judul} Nomor: {nomor} ${doc.useTentang ? 'Tentang {tentang}' : 'Perihal {perihal}'}`;
    }
    if (tanpaNomor) {
      t = t.replace(/\s*Nomor\s*:?\s*\{nomor\}\s*/gi, ' ').replace(/\s{2,}/g, ' ').trim();
    }
    const keys = Object.keys(val);
    keys.forEach((k, i) => { t = t.split(`{${k}}`).join(`\u0003${i}\u0003`); });
    return inline(t).replace(/\u0003(\d+)\u0003/g, (m, i) => val[keys[i]]).replace(/\s{2,}/g, ' ').trim();
  }

  function detailKeyW(body, doc) {
    if (typeof document === 'undefined') return 0;
    const f = doc.format || { font: 'Tahoma', size: 11 }, isi = (doc.style || {}).isi || {};
    const font = f.font || 'Tahoma', size = Number(isi.size) >= 6 ? Number(isi.size) : (f.size || 11);
    let w = 0;
    String(body || '').split('\n').forEach(l => {
      const m = detailMatch(l.trim());
      if (!m || m[1].trim().split(/\s+/).length > 5 || KONS.test(m[1]) || MARKER.test(m[2] || '')) return;
      const k = m[1].trim().replace(/\*\*|__|\[\/?gaya[^\]]*\]/g, '');
      w = Math.max(w, textCm(k, font, size, /\*\*/.test(m[1])));
    });
    return w ? Math.round((w + 0.24) * 100) / 100 : 0;
  }

  const sty2 = (ka, left) => ` style="${[(ka.match(/style="([^"]*)"/) || [])[1], `margin-left:${cm(left)}`].filter(Boolean).join(';')}"`;

  // ---------- Render Surat Utama & Lampiran ----------
  function renderInnerParts(doc, S, { plain = false } = {}) {
    const parts = [];
    const naskah = doc.layout === 'naskah';
    const SP = ((S.template || {}).spacing) || { bismKop: 2, judulBism: 0, nomorJudul: 4, tentangNomor: 6, garisTentang: 6, isiGaris: 6, isiNomor: 14 };
    const pt = v => `${Math.round(Number(v || 0) * 100) / 100}pt`;
    const no = doc.nomor ? escapeHtml(doc.nomor) : ph('(nomor belum diambil)', plain);
    const ks = scopeStyle((doc.style || {}).kel, false), ka = ks ? ` style="${ks}"` : '';
    const is = scopeStyle((doc.style || {}).isi, true);
    const place = escapeHtml(doc.tempat || '');
    const date = tanggal(doc.tanggal);

    if (naskah) {
      const tpl = S.template || {};
      const styled = (ls, st, defaultUnderline = false) => ls.map((l, i) => {
        const r = (st || [])[Math.min(i, (st || []).length - 1)];
        const eff = r ? Object.assign({}, r, (defaultUnderline && r.underline !== false) ? { underline: true } : {}) : (defaultUnderline ? { underline: true } : null);
        return `<p${eff ? ` style="${rowStyle(eff)}"` : ''}>${escapeHtml(l.toUpperCase())}</p>`;
      }).join('');
      const judul = lines(doc.judul || doc.typeLabel || 'SURAT');
      const sty = (base, m) => ` style="${[base, m].filter(Boolean).join(';')}"`;
      parts.push(`<div class="l-title${doc.useTentang ? ' l-title-sk' : ''}"${sty(ks, `margin-top:${pt(SP.judulBism)}`)}>${styled(judul, tpl.judulStyle || doc.judulStyle, !doc.useTentang)}</div>`);
      if (String(doc.nomor || '').trim() || !isOptionalNomorDoc(doc)) {
        parts.push(`<p class="l-no"${sty(ks, `margin:${pt(SP.nomorJudul)} 0 ${doc.useTentang ? 0 : pt(SP.isiNomor)}`)}>Nomor: ${no}</p>`);
      }
      if (doc.useTentang) {
        parts.push(`<p class="l-tentang-k"${sty(ks, `margin-top:${pt(SP.tentangNomor)}`)}>TENTANG</p><div class="l-tentang"${ka}>${styled(lines(doc.perihal), tpl.tentangStyle || doc.tentangStyle) || ph('POKOK KEPUTUSAN', plain)}</div>`);
        parts.push(`<div class="l-sep" style="margin:${pt(SP.garisTentang)} 0 ${pt(SP.isiGaris)}"></div>`);
      }
    } else if (doc.salam) {
      const vw = Math.max(2, Math.round((salamFit(doc, S).rs - SALAM_K - SALAM_C) * 100) / 100);
      const row = (k, v, right = '') => `<tr><td class="l-mk" style="width:${cm(SALAM_K)}">${k}</td><td class="l-mc" style="width:${cm(SALAM_C)}">:</td><td class="l-mv" style="width:${cm(vw)}"><div style="padding-right:8pt">${v}</div></td><td class="l-mto">${right}</td></tr>`;
      const to = lines(doc.kepada).map(l => l.replace(/^(kepada\s*)?yth\.?\s*/i, '')).filter(Boolean);
      const toHtml = to.map(l => /^tempat\.?$/i.test(l) ? `<span class="l-to-place"><b style="font-weight:bold"><u style="text-decoration:underline">${inline(l)}</u></b></span>` : /^di$/i.test(l) ? inline(l) : `<b style="font-weight:bold">${inline(l)}</b>`).join('<br>');
      const gapLines = numOr(doc.salamGap, 5);
      const mst = [(ka.match(/style="([^"]*)"/) || [])[1], `margin-bottom:${Math.round(gapLines * 1.15 * 1000) / 1000}em`].filter(Boolean).join(';');
      const perihalText = doc.perihal ? inline(doc.perihal) : ph('Perihal surat', plain);
      const perihalHtml = doc.perihalUnderline === false
        ? `<b style="font-weight:bold">${perihalText}</b>`
        : `<b style="font-weight:bold"><u style="text-decoration:underline">${perihalText}</u></b>`;
      parts.push(`<table class="l-meta l-meta-salam" style="${mst}"><colgroup><col style="width:${cm(SALAM_K)}"><col style="width:${cm(SALAM_C)}"><col style="width:${cm(vw)}"><col></colgroup>
        ${row('Nomor', no)}
        ${row('Lamp', escapeHtml(doc.lampiran || '-'))}
        ${row('Perihal', perihalHtml, `<p>Kepada Yth.<br>${to.length ? toHtml : ph('Nama/jabatan penerima', plain)}</p>`)}
      </table>`);
      const sb = lines(doc.salamBuka);
      if (sb.length) parts.push(`<div class="l-salam l-salam-buka"${sty2(ka, SALAM_K)}>${sb.map(l => `<p>${inline(l)}</p>`).join('')}</div>`);
    } else {
      const row = (k, v, right = '') => `<tr><td class="l-mk">${k}</td><td class="l-mc">:</td><td class="l-mv">${v}</td><td class="l-md">${right}</td></tr>`;
      const perihalText = doc.perihal ? inline(doc.perihal) : ph('Perihal surat', plain);
      const perihalHtml = doc.perihalUnderline === false
        ? `<b style="font-weight:bold">${perihalText}</b>`
        : `<b style="font-weight:bold"><u style="text-decoration:underline">${perihalText}</u></b>`;
      parts.push(`<table class="l-meta"${ka}>
        ${row('Nomor', no, `${place}${place && date ? ', ' : ''}${escapeHtml(date)}`)}
        ${doc.sifat && doc.sifat !== '-' ? row('Sifat', escapeHtml(doc.sifat)) : ''}
        ${row('Lampiran', escapeHtml(doc.lampiran || '-'))}
        ${row('Perihal', perihalHtml)}
      </table>`);
      const to = lines(doc.kepada).map(l => l.replace(/^(kepada\s*)?yth\.?\s*/i, '')).filter(Boolean);
      const toHtml = to.map(l => /^tempat\.?$/i.test(l) ? `<span class="l-to-place"><u style="text-decoration:underline">${inline(l)}</u></span>` : inline(l)).join('<br>');
      parts.push(`<div class="l-to"${ka}><p>Kepada Yth.<br>${to.length ? toHtml : ph('Nama/jabatan penerima', plain)}</p></div>`);
    }

    const salam = !naskah && !!doc.salam;
    const bs = [is, salam ? `margin-left:${cm(SALAM_K)}` : ''].filter(Boolean).join(';');
    const rata = salam || !!doc.rincianRata;
    parts.push(`<div class="l-body${salam ? ' l-body-salam' : ''}${rata ? ' l-body-rata' : ''}" data-src="body"${bs ? ` style="${bs}"` : ''}>${renderBody(doc.body, doc.images || {}, { dkW: detailKeyW(doc.body, doc), src: 'body' })}</div>`);
    if (salam) {
      const st = lines(doc.salamTutup);
      if (st.length) parts.push(`<div class="l-salam l-salam-tutup"${sty2(ka, SALAM_K)}>${st.map(l => `<p>${inline(l)}</p>`).join('')}</div>`);
    }
    const closeHtml = closing(doc, S, plain);
    parts.push(ks ? closeHtml.replace('style="width:100%"', `style="width:100%;${ks}"`) : closeHtml);
    const cc = lines(doc.tembusan);
    if (cc.length) parts.push(`<div class="l-cc"${salam ? sty2(ka, SALAM_K) : ka}><p>Tembusan:</p><ol>${cc.map(c => `<li>${inline(c.replace(/^\d+[.)]\s*/, ''))}</li>`).join('')}</ol></div>`);

    let lampInner = '';
    if (doc.lampiranOn) {
      const bold = doc.lampiranTebal !== false ? 'font-weight:bold;' : '';
      const head = `<table class="l-lamp-head" style="${bold}width:100%"><tr><td class="l-lk" style="white-space:nowrap;width:1%;padding-right:4pt">Lampiran</td><td class="l-lc" style="white-space:nowrap;width:1%;padding-right:6pt">:</td><td class="l-lv" style="text-align:left">${lampHeadText(doc, plain, no)}</td></tr></table>`;
      let lBody;
      if (doc.lampiranBebas) {
        lBody = String(doc.lampiranIsi || '').trim()
          ? renderBody(doc.lampiranIsi, doc.images || {}, { dkW: detailKeyW(doc.lampiranIsi, doc), src: 'lampiran' })
          : `<p class="f-p">${ph('Tulis isi lampiran atau sisipkan gambar/tabel di tab Lampiran (Edit Bebas).', plain)}</p>`;
      } else {
        const filled = lampSlots(doc.lampiranIsi, doc.lampiranFill || [], !plain).text;
        lBody = String(doc.lampiranIsi || '').trim()
          ? renderBody(filled, doc.images || {}, { src: 'lampiran' })
          : `<p class="f-p">${ph('Isi lampiran belum diisi (Admin Surat → Jenis Surat → Lampiran)', plain)}</p>`;
        lBody = lBody.replace(/\u0001(\d+)(f?)\u0002([^\u0004]*)\u0004/g, (m, i, f, t) => `<span class="l-slot${f ? ' l-slot-ok' : ''}" data-slot="${i}">${t}</span>`);
      }
      lampInner = `${head}<div class="l-body${doc.rincianRata ? ' l-body-rata' : ''}" data-src="lampiran"${is ? ` style="${is}"` : ''}>${lBody}</div>`;
    }

    return { bodyInner: parts.join('\n'), lampInner };
  }

  function render(doc, S, { plain = false } = {}) {
    const kopHtml = doc.showKop !== false ? kop(S.kop) : '';
    const bism = bismillah(S.kop, (S.template || {}).spacing);
    const { bodyInner, lampInner } = renderInnerParts(doc, S, { plain });
    const kopBlock = kopHtml ? `<div class="l-kop-block">${kopHtml}</div>` : '';
    const ghost = kopHtml ? `<div class="l-kop-block l-kop-ghost" aria-hidden="true">${kopHtml}</div>` : '';
    const lampPage = doc.lampiranOn ? `<section class="f-page f-letter f-lamp" data-src="lampiran">${ghost}${lampInner}</section>` : '';
    return `<section class="f-page f-letter">${kopBlock}${bism}${bodyInner}</section>${lampPage}`;
  }

  function cssVars(f) {
    const pp = paperOf(f);
    const fontKey = (f && f.font) || 'Tahoma';
    return {
      '--f-pw': pp.w + 'cm', '--f-ph': pp.h + 'cm',
      '--f-font': FONT_STACK[fontKey] || FONT_STACK.Tahoma,
      '--f-size': (f.size || 11) + 'pt', '--f-line': f.line || 1.15, '--f-chsize': (f.chapterSize || 13) + 'pt',
      '--f-mt': (f.top || 1.8) + 'cm', '--f-mr': (f.right || 2.0) + 'cm',
      '--f-mb': (f.bottom || 1.8) + 'cm', '--f-ml': (f.left || 2.0) + 'cm',
      '--f-indent': (f.indent || 0) + 'cm', '--f-gap': (f.gap ?? 6) + 'pt', '--f-align': f.align || 'justify',
    };
  }

  function printCss(f) {
    const pp = paperOf(f);
    return `@media print { @page { size: ${pp.w}cm ${pp.h}cm; margin: 0; } }`;
  }

  const num = v => String(v).replace('.', ',');
  function describe(f) {
    return `${f.paper || 'Legal'} · ${f.font || 'Tahoma'} ${num(f.size || 11)} pt · spasi ${num(f.line || 1.15)} · margin ${num(f.top || 1.8)}-${num(f.right || 2)}-${num(f.bottom || 1.8)}-${num(f.left || 2)} cm`;
  }
  function sample(el, f) {
    el.style.cssText = `font-family:${FONT_STACK[f.font] || FONT_STACK.Tahoma};font-size:${f.size || 11}pt;line-height:${f.line || 1.15}`;
    el.innerHTML = `<b style="font-size:${f.chapterSize || 13}pt;text-decoration:underline">CONTOH SURAT RESMI</b>
      <p style="margin:6px 0 0;text-align:${f.align || 'justify'};text-indent:${f.indent || 0}cm">Contoh paragraf: ${escapeHtml(describe(f))} (atas-kanan-bawah-kiri).</p>`;
  }

  return {
    escapeHtml, render, renderInnerParts, renderBody, lineKinds, lampSlots,
    kop, kopRows, bismillah, logoOf, WRAP, rowStyle, rowsHtml, salamFit,
    MARK_DEF, markOf, gayaOpts, scopeStyle, tanggal, tanggalH, hijri, hariTanggal, todayIso, nomor,
    PAPERS, paperOf, FONT_STACK, cssVars, printCss, describe, sample,
  };
})();
