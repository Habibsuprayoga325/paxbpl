/**
 * WorkspaceTools — Utilitas luring (offline, tanpa CDN) untuk Studio Workspace PA × BPL:
 * 1. Parser Rumus / LaTeX -> HTML matematika bersih (kompatibel Browser & DomPDF)
 * 2. Renderer Grafik (Batang / Garis / Lingkaran) Retina 2x PNG
 * 3. Smart Cleanup (merapikan spasi ganda, paragraf kosong, & sisa tempel Word)
 * 4. Generator Daftar Isi (TOC) & Daftar Tabel/Gambar otomatis
 */
window.WorkspaceTools = (function () {
    'use strict';

    function escHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // =========================================================================
    // 1. EQUATIONS / LATEX -> CLEAN HTML (KOMPATIBEL BROWSER & DOMPDF)
    // =========================================================================
    const LATEX_SYMBOLS = {
        '\\alpha': '&alpha;', '\\beta': '&beta;', '\\gamma': '&gamma;', '\\delta': '&delta;',
        '\\Delta': '&Delta;', '\\epsilon': '&epsilon;', '\\theta': '&theta;', '\\lambda': '&lambda;',
        '\\mu': '&mu;', '\\pi': '&pi;', '\\sigma': '&sigma;', '\\Sigma': '&Sigma;',
        '\\tau': '&tau;', '\\phi': '&phi;', '\\omega': '&omega;', '\\Omega': '&Omega;',
        '\\sum': '&sum;', '\\prod': '&prod;', '\\int': '&int;', '\\infty': '&infin;',
        '\\pm': '&plusmn;', '\\mp': '&#8723;', '\\times': '&times;', '\\div': '&divide;',
        '\\cdot': '&middot;', '\\leq': '&le;', '\\le': '&le;', '\\geq': '&ge;', '\\ge': '&ge;',
        '\\neq': '&ne;', '\\ne': '&ne;', '\\approx': '&asymp;', '\\equiv': '&equiv;',
        '\\rightarrow': '&rarr;', '\\to': '&rarr;', '\\Rightarrow': '&rArr;',
        '\\leftarrow': '&larr;', '\\leftrightarrow': '&harr;',
        '\\in': '&isin;', '\\notin': '&notin;', '\\subset': '&sub;', '\\cup': '&cup;',
        '\\cap': '&cap;', '\\forall': '&forall;', '\\exists': '&exist;',
        '\\degree': '&deg;', '\\dots': '&hellip;', '\\ldots': '&hellip;',
    };

    function parseLatexToHtml(rawTex) {
        let s = escHtml((rawTex || '').trim());
        if (!s) return '';

        // Pecahan \frac{a}{b} (dukungan hingga 2 tingkat)
        for (let pass = 0; pass < 3; pass++) {
            s = s.replace(/\\frac\{([^{}]+)\}\{([^{}]+)\}/g,
                '<span class="ws-eq-frac"><span class="ws-eq-num">$1</span><span class="ws-eq-den">$2</span></span>'
            );
        }

        // Akar kuadrat \sqrt{x} & aksen \bar{x} / \overline{x}
        s = s.replace(/\\sqrt\{([^{}]+)\}/g, '&radic;<span style="border-top: 1px solid #141A17; padding: 0 2px;">$1</span>');
        s = s.replace(/\\(?:bar|overline)\{([^{}]+)\}/g, '<span style="text-decoration: overline;">$1</span>');
        s = s.replace(/\\hat\{([^{}]+)\}/g, '$1&#770;');
        s = s.replace(/\\vec\{([^{}]+)\}/g, '$1&#8407;');

        // Pangkat ^{...} & ^x, Indeks _{...} & _x
        s = s.replace(/\^\{([^{}]+)\}/g, '<sup>$1</sup>');
        s = s.replace(/_\{([^{}]+)\}/g, '<sub>$1</sub>');
        s = s.replace(/\^([A-Za-z0-9+\-])/g, '<sup>$1</sup>');
        s = s.replace(/_([A-Za-z0-9+\-])/g, '<sub>$1</sub>');

        // Simbol Yunani & Operator Matematika (urutkan dari terpanjang agar \neq tidak tertimpa \ne)
        const keys = Object.keys(LATEX_SYMBOLS).sort((a, b) => b.length - a.length);
        keys.forEach((k) => {
            const re = new RegExp(k.replace(/\\/g, '\\\\') + '(?![A-Za-z])', 'g');
            s = s.replace(re, LATEX_SYMBOLS[k]);
        });

        // Bersihkan perintah spasi ringan \, \; \quad
        s = s.replace(/\\,|\\;|\\quad/g, '&nbsp;');

        return '<span class="ws-eq">' + s + '</span>';
    }

    // =========================================================================
    // 2. RENDERER GRAFIK (BAR / LINE / PIE) RETINA 2X PNG
    // =========================================================================
    const PALET_HMI = ['#0B3B21', '#0F6A36', '#2D8A56', '#9A6B12', '#1D4ED8', '#B42318', '#526058', '#0D9488'];

    function renderChartToCanvas(canvas, cfg) {
        if (!canvas) return;
        const dpr = 2;
        const cssW = 540;
        const cssH = 310;
        canvas.width = cssW * dpr;
        canvas.height = cssH * dpr;
        canvas.style.width = cssW + 'px';
        canvas.style.height = cssH + 'px';

        const ctx = canvas.getContext('2d');
        ctx.scale(dpr, dpr);

        // Latar kertas putih bersih + border halus 1px
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, cssW, cssH);
        ctx.strokeStyle = '#DCE3DF';
        ctx.lineWidth = 1;
        ctx.strokeRect(0.5, 0.5, cssW - 1, cssH - 1);

        const judul = (cfg.judul || 'Grafik Data').trim();
        const tipe = cfg.tipe || 'bar';
        const items = (Array.isArray(cfg.rows) ? cfg.rows : [])
            .map((r) => ({ label: String(r.label || '').trim(), nilai: Number(r.nilai) || 0 }))
            .filter((r) => r.label !== '');

        // Judul grafik
        ctx.fillStyle = '#0B3B21';
        ctx.font = 'bold 14px "Plus Jakarta Sans", Tahoma, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(judul, cssW / 2, 26);

        if (items.length === 0) {
            ctx.fillStyle = '#617068';
            ctx.font = '12px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('Tambahkan minimal 1 baris data grafik.', cssW / 2, cssH / 2);
            return;
        }

        if (tipe === 'pie') {
            const total = items.reduce((acc, it) => acc + Math.max(0, it.nilai), 0) || 1;
            const cx = 165;
            const cy = 172;
            const radius = 98;
            let startAng = -Math.PI / 2;

            items.forEach((it, idx) => {
                const val = Math.max(0, it.nilai);
                const slice = (val / total) * Math.PI * 2;
                ctx.beginPath();
                ctx.moveTo(cx, cy);
                ctx.arc(cx, cy, radius, startAng, startAng + slice);
                ctx.closePath();
                ctx.fillStyle = PALET_HMI[idx % PALET_HMI.length];
                ctx.fill();
                ctx.strokeStyle = '#FFFFFF';
                ctx.lineWidth = 2;
                ctx.stroke();

                // Legenda rapi di kanan
                const ly = 72 + idx * 24;
                if (ly < cssH - 16) {
                    ctx.fillStyle = PALET_HMI[idx % PALET_HMI.length];
                    ctx.fillRect(300, ly - 10, 12, 12);
                    const pct = Math.round((val / total) * 100);
                    ctx.fillStyle = '#141A17';
                    ctx.font = '600 11px "Plus Jakarta Sans", Tahoma, sans-serif';
                    ctx.textAlign = 'left';
                    const lblShort = it.label.length > 20 ? it.label.slice(0, 19) + '…' : it.label;
                    ctx.fillText(`${lblShort}: ${val} (${pct}%)`, 318, ly);
                }
                startAng += slice;
            });
            return;
        }

        // Bar & Line Chart
        const padL = 52;
        const padR = 24;
        const padT = 50;
        const padB = 56;
        const chartW = cssW - padL - padR;
        const chartH = cssH - padT - padB;
        const maxVal = Math.max(1, ...items.map((it) => it.nilai));
        const niceMax = Math.ceil(maxVal * 1.15);

        // Garis bantu horizontal & angka sumbu Y
        const ticks = 4;
        ctx.font = '10px "IBM Plex Mono", monospace';
        ctx.textAlign = 'right';
        for (let i = 0; i <= ticks; i++) {
            const y = padT + chartH - (chartH * (i / ticks));
            const tickVal = Math.round((niceMax * i) / ticks);
            ctx.strokeStyle = i === 0 ? '#8E9C94' : '#E7ECE9';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(padL, y);
            ctx.lineTo(padL + chartW, y);
            ctx.stroke();
            ctx.fillStyle = '#526058';
            ctx.fillText(String(tickVal), padL - 8, y + 3);
        }

        const slotW = chartW / items.length;

        if (tipe === 'bar') {
            const barW = Math.min(52, Math.max(16, slotW * 0.56));
            items.forEach((it, idx) => {
                const h = (Math.max(0, it.nilai) / niceMax) * chartH;
                const x = padL + idx * slotW + (slotW - barW) / 2;
                const y = padT + chartH - h;

                ctx.fillStyle = PALET_HMI[idx % PALET_HMI.length];
                ctx.fillRect(x, y, barW, h);

                // Nilai di atas batang
                ctx.fillStyle = '#141A17';
                ctx.font = 'bold 10.5px "IBM Plex Mono", monospace';
                ctx.textAlign = 'center';
                ctx.fillText(String(it.nilai), x + barW / 2, y - 5);

                // Label sumbu X
                ctx.fillStyle = '#36453E';
                ctx.font = '600 10.5px "Plus Jakarta Sans", Tahoma, sans-serif';
                const lbl = it.label.length > 14 ? it.label.slice(0, 13) + '…' : it.label;
                ctx.fillText(lbl, x + barW / 2, padT + chartH + 18);
            });
        } else {
            // Line Chart
            const pts = items.map((it, idx) => ({
                x: padL + idx * slotW + slotW / 2,
                y: padT + chartH - (Math.max(0, it.nilai) / niceMax) * chartH,
                label: it.label,
                nilai: it.nilai,
            }));

            // Area arsiran tipis di bawah garis
            ctx.beginPath();
            ctx.moveTo(pts[0].x, padT + chartH);
            pts.forEach((p) => ctx.lineTo(p.x, p.y));
            ctx.lineTo(pts[pts.length - 1].x, padT + chartH);
            ctx.closePath();
            ctx.fillStyle = 'rgba(15, 106, 54, 0.10)';
            ctx.fill();

            // Garis utama
            ctx.beginPath();
            pts.forEach((p, idx) => {
                if (idx === 0) ctx.moveTo(p.x, p.y);
                else ctx.lineTo(p.x, p.y);
            });
            ctx.strokeStyle = '#0F6A36';
            ctx.lineWidth = 2.5;
            ctx.stroke();

            // Titik + nilai + label sumbu X
            pts.forEach((p) => {
                ctx.beginPath();
                ctx.arc(p.x, p.y, 4.5, 0, Math.PI * 2);
                ctx.fillStyle = '#0B3B21';
                ctx.fill();
                ctx.strokeStyle = '#FFFFFF';
                ctx.lineWidth = 1.5;
                ctx.stroke();

                ctx.fillStyle = '#141A17';
                ctx.font = 'bold 10.5px "IBM Plex Mono", monospace';
                ctx.textAlign = 'center';
                ctx.fillText(String(p.nilai), p.x, p.y - 9);

                ctx.fillStyle = '#36453E';
                ctx.font = '600 10.5px "Plus Jakarta Sans", Tahoma, sans-serif';
                const lbl = p.label.length > 14 ? p.label.slice(0, 13) + '…' : p.label;
                ctx.fillText(lbl, p.x, padT + chartH + 18);
            });
        }
    }

    function canvasToPngFile(canvas, filename) {
        return new Promise((resolve) => {
            canvas.toBlob((blob) => {
                if (!blob) return resolve(null);
                resolve(new File([blob], filename || 'grafik-workspace.png', { type: 'image/png' }));
            }, 'image/png');
        });
    }

    // =========================================================================
    // 3. SMART CLEANUP (RAPIKAN SPASI GANDA, PARAGRAF KOSONG, SISA COPY-PASTE)
    // =========================================================================
    function smartCleanup(roots) {
        let spasiGanda = 0;
        let paragrafKosong = 0;
        let tagKosong = 0;

        (roots || []).forEach((root) => {
            if (!root) return;

            // 1. Rapikan spasi ganda & &nbsp; berlebih di seluruh text node
            const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
            const textNodes = [];
            while (walker.nextNode()) textNodes.push(walker.currentNode);
            textNodes.forEach((tn) => {
                if (!tn.nodeValue) return;
                const orig = tn.nodeValue;
                const cleaned = orig.replace(/[\u00A0 ]{2,}/g, ' ');
                if (cleaned !== orig) {
                    spasiGanda++;
                    tn.nodeValue = cleaned;
                }
            });

            // 2. Hapus <span> atau <font> kosong tanpa gambar
            root.querySelectorAll('span, font').forEach((el) => {
                if (el.classList.contains('ws-eq') || el.classList.contains('ws-eq-frac') || el.classList.contains('ws-eq-num') || el.classList.contains('ws-eq-den')) {
                    return;
                }
                if (el.querySelector('img, table, br')) return;
                if ((el.textContent || '').trim() === '') {
                    el.remove();
                    tagKosong++;
                }
            });

            // 3. Hapus paragraf kosong beruntun (sisa copy-paste Word)
            const blocks = Array.from(root.querySelectorAll('p'));
            let prevKosong = false;
            blocks.forEach((p) => {
                if (p.closest('td, th')) return;
                const adaMedia = p.querySelector('img, table, hr');
                const kosong = !adaMedia && (p.textContent || '').replace(/\u00A0/g, '').trim() === '';
                if (kosong && prevKosong) {
                    p.remove();
                    paragrafKosong++;
                } else {
                    prevKosong = kosong;
                }
            });
        });

        return { spasiGanda, paragrafKosong, tagKosong };
    }

    // =========================================================================
    // 4. TABLE OF CONTENTS (DAFTAR ISI) & DAFTAR TABEL / GAMBAR
    // =========================================================================
    function pindaiHeading(roots) {
        const hasil = [];
        (roots || []).forEach((root, rIdx) => {
            if (!root) return;
            root.querySelectorAll('h1, h2, h3, h4').forEach((h, hIdx) => {
                const teks = (h.textContent || '').trim();
                if (!teks) return;
                const level = parseInt(h.tagName.substring(1), 10) || 1;
                hasil.push({ level, text: teks, rootIdx: rIdx, idx: hIdx });
            });
        });
        return hasil;
    }

    function bangunHtmlDaftarIsi(roots) {
        const headings = pindaiHeading(roots);
        if (headings.length === 0) {
            return '<div class="ws-toc"><p style="font-weight: bold; margin: 0 0 6px;">DAFTAR ISI</p><p style="margin: 0; color: #526058;"><em>(Belum ada judul H1/H2/H3 di dokumen. Tandai judul bagian dengan Gaya Paragraf H1/H2/H3 lalu perbarui Daftar Isi.)</em></p></div><p><br></p>';
        }
        let rows = '';
        headings.forEach((h, i) => {
            const indent = Math.max(0, (h.level - 1) * 16);
            const fw = h.level === 1 ? 'bold' : 'normal';
            rows += `<p style="margin: 2px 0; padding-left: ${indent}px; font-weight: ${fw};">${i + 1}. ${escHtml(h.text)}</p>`;
        });
        return `<div class="ws-toc"><p style="font-weight: bold; text-align: center; letter-spacing: 1px; margin: 0 0 8px;">DAFTAR ISI</p>${rows}</div><p><br></p>`;
    }

    function bangunHtmlDaftarTabelGambar(roots) {
        const tabel = [];
        const gambar = [];
        (roots || []).forEach((root) => {
            if (!root) return;
            root.querySelectorAll('table.ws-table').forEach((tbl, i) => {
                const firstTh = tbl.querySelector('th');
                const cap = firstTh ? (firstTh.textContent || '').trim() : ('Tabel ' + (i + 1));
                tabel.push(`Tabel ${tabel.length + 1}: ${cap} (${tbl.querySelectorAll('tr').length} baris)`);
            });
            root.querySelectorAll('img').forEach((img) => {
                const alt = (img.getAttribute('alt') || 'Gambar').trim();
                if (/^(stempel|ttd)/i.test(alt)) return;
                gambar.push(`Gambar ${gambar.length + 1}: ${alt}`);
            });
        });

        let isi = '<div class="ws-toc"><p style="font-weight: bold; text-align: center; letter-spacing: 1px; margin: 0 0 8px;">DAFTAR TABEL &amp; GAMBAR</p>';
        if (tabel.length === 0 && gambar.length === 0) {
            isi += '<p style="margin: 0; color: #526058;"><em>(Belum ada tabel data atau gambar/grafik pada dokumen.)</em></p>';
        } else {
            if (tabel.length > 0) {
                isi += '<p style="font-weight: bold; margin: 4px 0 2px;">Daftar Tabel</p>';
                tabel.forEach((t) => { isi += `<p style="margin: 2px 0; padding-left: 12px;">${escHtml(t)}</p>`; });
            }
            if (gambar.length > 0) {
                isi += '<p style="font-weight: bold; margin: 6px 0 2px;">Daftar Gambar &amp; Grafik</p>';
                gambar.forEach((g) => { isi += `<p style="margin: 2px 0; padding-left: 12px;">${escHtml(g)}</p>`; });
            }
        }
        isi += '</div><p><br></p>';
        return isi;
    }

    return {
        escHtml,
        parseLatexToHtml,
        renderChartToCanvas,
        canvasToPngFile,
        smartCleanup,
        pindaiHeading,
        bangunHtmlDaftarIsi,
        bangunHtmlDaftarTabelGambar,
    };
})();
