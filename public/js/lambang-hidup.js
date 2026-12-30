/*
 * Kartu "Arti lambang HMI": butir cahaya membentuk YAKIN USAHA SAMPAI, lalu menjadi lambang,
 * kemudian bagian lambang disorot satu per satu. Tanpa pustaka luar.
 * Berhenti saat tidak terlihat, dan diam bila pengunjung memilih "kurangi gerakan".
 */
(function () {
    function pasang(kartu) {
        const cari = (s) => kartu.querySelector(s), semua = (s) => [...kartu.querySelectorAll(s)];
        const langkah = semua('.pb-hidup-langkah'), arti = semua('.pb-hidup-arti > div'), sorot = semua('.pb-hidup-sorot g');
        const panggung = cari('.pb-hidup-panggung'), lambang = cari('.pb-hidup-lambang'), daftar = cari('.pb-hidup-arti');
        const tombolJeda = cari('.pb-hidup-jeda'), kanvas = cari('.pb-hidup-debu'), c = kanvas.getContext('2d');
        const tenang = matchMedia('(prefers-reduced-motion: reduce)');
        const SUDUT = [[-10, 16], [6, -24], [0, 26], [2, -16], [12, 22], [0, -28]];
        let kini = 0;

        function pilih(i) {
            kini = (i + langkah.length) % langkah.length;
            [arti, sorot, langkah].forEach((d) => d.forEach((e, n) => e.classList.toggle('aktif', n === kini)));
            langkah.forEach((e, n) => { e.classList.toggle('lewat', n < kini); e.setAttribute('aria-pressed', n === kini); });
        }
        langkah.forEach((e, n) => {
            e.addEventListener('click', () => { daftar.setAttribute('aria-live', 'polite'); pilih(n); });
            e.addEventListener('animationend', () => { daftar.setAttribute('aria-live', 'off'); pilih(kini + 1); });
        });
        let dijeda = false;
        const jeda = (ya) => kartu.classList.toggle('jeda', ya);
        tombolJeda.addEventListener('click', () => {
            dijeda = !dijeda; jeda(dijeda);
            tombolJeda.setAttribute('aria-label', dijeda ? 'Putar otomatis' : 'Jeda');
        });

        // ---- Butir cahaya ----
        const acak = (a, b) => a + Math.random() * (b - a);
        let L = 0, T = 0, pusat = { x: 0, y: 0, l: 0, t: 0 }, butir = [], debu = [], adegan = null, tampak = false, jalan = 0, lalu = 0, waktu = 0, ayun = 0;
        const arah = { x: 0, y: 0, tx: 0, ty: 0 }, miring = [0, 0];

        function ukur() {
            const k = kartu.getBoundingClientRect(), p = panggung.getBoundingClientRect(), d = Math.min(devicePixelRatio || 1, 2);
            L = k.width; T = k.height;
            kanvas.width = L * d; kanvas.height = T * d; c.setTransform(d, 0, 0, d, 0, 0);
            pusat = { x: p.left - k.left + p.width / 2, y: p.top - k.top + p.height / 2, l: lambang.offsetWidth, t: lambang.offsetHeight, lebar: p.width };
            if (!debu.length) debu = Array.from({ length: 54 }, () => ({ x: Math.random(), y: Math.random(), r: acak(.5, 1.5), v: acak(.006, .02), f: acak(0, 6.3) }));
        }

        // Titik-titik dari gambar atau tulisan, diacak lalu diambil sebanyak butir yang ada
        function titik(lebar, tinggi, lukis) {
            const k = document.createElement('canvas'); k.width = Math.ceil(lebar); k.height = Math.ceil(tinggi);
            const g = k.getContext('2d', { willReadFrequently: true }); lukis(g, k.width, k.height);
            const px = g.getImageData(0, 0, k.width, k.height).data, h = [];
            for (let y = 0; y < k.height; y++) for (let x = 0; x < k.width; x++) {
                const i = (y * k.width + x) * 4;
                if (px[i + 3] < 130) continue;
                const [r, gr, b] = [px[i], px[i + 1], px[i + 2]];
                h.push({ x: pusat.x - lebar / 2 + x, y: pusat.y - tinggi / 2 + y, w: r > 150 ? '#FFFFFF' : gr > 95 ? '#2FCB78' : '#3B6B50' });
            }
            for (let i = h.length - 1; i > 0; i--) { const j = Math.random() * (i + 1) | 0; [h[i], h[j]] = [h[j], h[i]]; }
            return h;
        }
        const titikTulisan = () => titik(Math.min(pusat.lebar - 16, 210), 150, (g, l, t) => {
            const kata = ['YAKIN', 'USAHA', 'SAMPAI'];
            g.textAlign = 'center'; g.textBaseline = 'middle';
            g.font = '700 40px Poppins, sans-serif';
            const u = Math.min(44, 40 * (l - 4) / g.measureText('SAMPAI').width);
            g.font = `700 ${u}px Poppins, sans-serif`;
            kata.forEach((s, i) => { g.fillStyle = i === 1 ? '#00c060' : '#fff'; g.fillText(s, l / 2, t / 2 + (i - 1) * u * 1.12); });
        });
        const titikLambang = () => titik(pusat.l, pusat.t, (g, l, t) => g.drawImage(lambang.querySelector('img'), 0, 0, l, t));

        function mulai(awal) {
            ukur();
            let a, b;
            try { a = titikTulisan(); b = titikLambang(); } catch (e) { return; }
            if (!a.length || !b.length) return;
            const n = L < 460 ? 2000 : 2600;
            butir = Array.from({ length: n }, (_, i) => {
                const s = Math.random() * 6.3, j = acak(.3, 1) * Math.max(L, T) * .7, k = b[(i * 7) % b.length];
                return { dari: awal ? { x: pusat.x + Math.cos(s) * j, y: pusat.y + Math.sin(s) * j, w: '#2FCB78' } : k,
                    tulis: a[i % a.length], jadi: b[i % b.length], tunda: Math.random() * .4, putar: acak(-1, 1) * (awal ? 90 : 130), r: acak(.9, 1.6) };
            });
            adegan = { t: 0 }; ayun = 0; kartu.classList.add('berhambur');
        }

        const lunak = (t) => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
        const A = 1.5, B = 1.2, C = 1.5, D = .5; // terbang ke tulisan, diam, menjadi lambang, memudar
        function lukisButir(dt) {
            const s = adegan.t += dt, kedua = s > A + B;
            if (s > A + B + C) kartu.classList.remove('berhambur');
            if (s > A + B + C + D) { adegan = null; return; }
            const alfa = s > A + B + C ? 1 - (s - A - B - C) / D : 1;
            for (const p of butir) {
                const dari = kedua ? p.tulis : p.dari, ke = kedua ? p.jadi : p.tulis;
                const q = Math.min(1, Math.max(0, ((kedua ? (s - A - B) / C : s / A) - p.tunda) / .6)), e = lunak(q);
                const dx = ke.x - dari.x, dy = ke.y - dari.y, j = Math.hypot(dx, dy) || 1, o = Math.sin(q * Math.PI) * p.putar;
                const g = q >= 1 ? Math.sin(waktu * 3 + p.putar) * .35 : 0;
                c.globalAlpha = alfa * (.55 + .45 * e);
                c.fillStyle = e > .5 ? ke.w : dari.w;
                c.fillRect(dari.x + dx * e - dy / j * o + g, dari.y + dy * e + dx / j * o + g, p.r * 1.25, p.r * 1.25);
            }
            c.globalAlpha = 1;
        }

        // Dua komet mengitari lambang; bagian yang lewat di belakang lambang disembunyikan
        function lukisKomet() {
            const kuat = Math.min(1, ayun);
            for (const [i, w] of [[0, '255,255,255'], [1, '90,235,150']]) {
                const rx = Math.min(pusat.lebar * .45, 96), ry = 24, m = i ? .42 : -.42;
                for (let k = 0; k < 46; k++) {
                    const s = waktu * (i ? -1.25 : 1.05) + i * 2 - k * .028 * (i ? -1 : 1);
                    const x0 = Math.cos(s) * rx, y0 = Math.sin(s) * ry, x = x0 * Math.cos(m) - y0 * Math.sin(m), y = x0 * Math.sin(m) + y0 * Math.cos(m);
                    if (Math.sin(s) < 0 && Math.abs(x) < pusat.l / 2 + 2) continue;
                    const f = 1 - k / 46;
                    c.fillStyle = `rgba(${w},${f * f * .9 * kuat})`;
                    c.beginPath(); c.arc(pusat.x + x, pusat.y + y, .5 + f * 1.7, 0, 6.3); c.fill();
                }
            }
        }

        function bingkai(kapan) {
            jalan = tampak ? requestAnimationFrame(bingkai) : 0;
            const dt = Math.min(.05, (kapan - lalu) / 1000 || 0); lalu = kapan; waktu += dt;
            c.clearRect(0, 0, L, T);
            for (const d of debu) {
                d.y -= d.v * dt; if (d.y < -.02) { d.y = 1.02; d.x = Math.random(); }
                c.fillStyle = `rgba(191,239,208,${.16 + .2 * Math.sin(waktu * 1.4 + d.f)})`;
                c.beginPath(); c.arc((d.x + Math.sin(waktu * .3 + d.f) * .01) * L, d.y * T, d.r, 0, 6.3); c.fill();
            }
            if (adegan) lukisButir(dt);
            if (!kartu.classList.contains('berhambur')) { ayun = Math.min(1, ayun + dt * .8); lukisKomet(); }
            const h = 1 - Math.exp(-dt * 3.2), [mx, my] = SUDUT[kini];
            arah.x += (arah.tx - arah.x) * h; arah.y += (arah.ty - arah.y) * h;
            miring[0] += (mx - miring[0]) * h; miring[1] += (my - miring[1]) * h;
            const e = ayun * ayun * (3 - 2 * ayun);
            lambang.style.transform = `translateY(${Math.sin(waktu * 1.2) * 4 * e}px) rotateX(${(miring[0] + arah.x + Math.sin(waktu * .9) * 2) * e}deg) rotateY(${(miring[1] + arah.y + Math.sin(waktu * .7) * 7) * e}deg)`;
        }

        kartu.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') jeda(true); });
        kartu.addEventListener('pointermove', (e) => {
            if (e.pointerType !== 'mouse') return;
            const k = kartu.getBoundingClientRect();
            arah.ty = ((e.clientX - k.left) / k.width - .5) * 34; arah.tx = -((e.clientY - k.top) / k.height - .5) * 22;
        });
        kartu.addEventListener('pointerleave', () => { arah.tx = arah.ty = 0; jeda(dijeda); });
        panggung.addEventListener('click', () => { if (!tenang.matches && !adegan) mulai(false); });

        pilih(0);
        if (tenang.matches) return;
        kartu.classList.add('diam', 'berhambur');
        let sudah = false;
        const gambar = lambang.querySelector('img');
        new IntersectionObserver(([e]) => {
            tampak = e.isIntersecting; kartu.classList.toggle('diam', !tampak);
            if (!tampak) return;
            if (!jalan) { lalu = performance.now(); jalan = requestAnimationFrame(bingkai); }
            if (sudah) return;
            sudah = true; ukur();
            Promise.all([gambar.decode(), document.fonts ? document.fonts.load('700 40px Poppins') : 0]).catch(() => {}).then(() => {
                mulai(true); if (!adegan) kartu.classList.remove('berhambur');
            });
        }, { threshold: .35 }).observe(kartu);
        new ResizeObserver(() => { if (!sudah) return; if (adegan) { adegan = null; kartu.classList.remove('berhambur'); } ukur(); }).observe(kartu);
    }
    const siap = () => document.querySelectorAll('[data-lambang-hidup]').forEach(pasang);
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', siap) : siap();
})();
