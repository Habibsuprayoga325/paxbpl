/*
 * Bendera HMI berkibar (WebGL, tanpa pustaka luar).
 * Pasang pada elemen: <div data-bendera data-lambang="/images/lambang-hmi.png"></div>
 * Bila WebGL tidak ada, foto bendera di CSS tetap tampil. Berhenti saat tidak terlihat,
 * dan diam bila pengunjung memilih "kurangi gerakan" di perangkatnya.
 */
(function () {
    const VERTEKS = 'attribute vec2 p;varying vec2 v;void main(){v=p*.5+.5;gl_Position=vec4(p,0.,1.);}';
    const FRAGMEN = `
        precision highp float;
        varying vec2 v; uniform sampler2D kain; uniform float t; uniform float rasio;
        // Tinggi permukaan kain: gelombang besar ke kanan ditambah lipatan kecil
        float tinggi(vec2 q){
            float a = .35 + .65 * smoothstep(0., .9, v.x);
            float b = q.y * 1.1 + .35 * sin(q.x * 1.7 - t * .6);
            return a * (.060 * sin(q.x * 4.2 + b - t * 1.9)
                      + .026 * sin(q.x * 8.3 - q.y * 2.6 - t * 2.7 + 1.3)
                      + .010 * sin(q.x * 15. + q.y * 6. - t * 3.8));
        }
        void main(){
            vec2 q = vec2(v.x * rasio, v.y);
            float e = .004, h = tinggi(q);
            vec2 g = vec2(tinggi(q + vec2(e, 0.)) - h, tinggi(q + vec2(0., e)) - h) / e;
            vec2 uv = v + vec2(g.x * .022 / rasio, h * .42 + g.y * .02);
            vec3 warna = texture2D(kain, clamp(uv, 0., 1.)).rgb;
            vec3 n = normalize(vec3(-g * 1.9, 1.));
            float terang = dot(n, normalize(vec3(-.45, .5, .85)));
            float kilap = pow(max(dot(n, normalize(vec3(-.35, .4, 1.1))), 0.), 22.);
            float serat = .985 + .015 * sin(v.x * rasio * 900.) * sin(v.y * 900.);
            gl_FragColor = vec4(warna * (.34 + .84 * terang) * serat + kilap * .055, 1.);
        }`;

    function pasang(wadah) {
        const kanvas = document.createElement('canvas');
        const gl = kanvas.getContext('webgl', { antialias: false, powerPreference: 'low-power' });
        if (!gl) return;

        const program = gl.createProgram();
        for (const [jenis, kode] of [[gl.VERTEX_SHADER, VERTEKS], [gl.FRAGMENT_SHADER, FRAGMEN]]) {
            const s = gl.createShader(jenis);
            gl.shaderSource(s, kode);
            gl.compileShader(s);
            gl.attachShader(program, s);
        }
        gl.linkProgram(program);
        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) return;
        gl.useProgram(program);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
        const p = gl.getAttribLocation(program, 'p');
        gl.enableVertexAttribArray(p);
        gl.vertexAttribPointer(p, 2, gl.FLOAT, false, 0, 0);
        gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
        gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
        for (const [k, n] of [[gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE], [gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR]]) gl.texParameteri(gl.TEXTURE_2D, k, n);
        const uT = gl.getUniformLocation(program, 't');
        const uRasio = gl.getUniformLocation(program, 'rasio');

        const lambang = new Image();
        const diam = matchMedia('(prefers-reduced-motion: reduce)');
        let terlihat = true, bingkai = 0, terakhir = 0;

        // Gambar pola bendera seukuran wadah: empat bidang hijau hitam dengan lambang di pertemuannya
        function susun() {
            const l = wadah.clientWidth, t = wadah.clientHeight;
            if (!l || !t) return;
            const skala = Math.min(window.devicePixelRatio || 1, 1.5);
            const w = kanvas.width = Math.round(l * skala), h = kanvas.height = Math.round(t * skala);
            const pola = document.createElement('canvas');
            pola.width = w; pola.height = h;
            const c = pola.getContext('2d');
            // Di layar lebar lambang digeser ke kanan agar berada di antara teks dan kartu
            const geser = l >= 1100 ? Number(wadah.dataset.geser || 0) : 0;
            const x = (l / 2 + geser) * skala, y = h / 2;
            const hijau = '#0B9A4E', hitam = '#121614';
            c.fillStyle = hitam; c.fillRect(0, 0, w, h);
            c.fillStyle = hijau; c.fillRect(0, 0, x, y); c.fillRect(x, y, w - x, h - y);
            const tl = h * Number((l >= 1100 ? wadah.dataset.tinggi : wadah.dataset.tinggiHp) || .78), ll = tl * lambang.naturalWidth / lambang.naturalHeight;
            c.imageSmoothingQuality = 'high';
            c.drawImage(lambang, x - ll / 2, y - tl / 2, ll, tl);
            gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, pola);
            gl.viewport(0, 0, w, h);
            gl.uniform1f(uRasio, w / h);
            lukis(terakhir);
        }
        function lukis(ms) {
            gl.uniform1f(uT, ms / 1000 + 2);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        }
        function putar(ms) {
            bingkai = 0;
            if (!terlihat || document.hidden || diam.matches) return;
            if (ms - terakhir > 30) { terakhir = ms; lukis(ms); }
            bingkai = requestAnimationFrame(putar);
        }
        const mulai = () => { if (!bingkai) bingkai = requestAnimationFrame(putar); };

        lambang.onload = () => {
            wadah.appendChild(kanvas);
            new ResizeObserver(susun).observe(wadah);
            susun();
            new IntersectionObserver(([e]) => { terlihat = e.isIntersecting; if (terlihat) mulai(); }).observe(wadah);
            document.addEventListener('visibilitychange', mulai);
            diam.addEventListener('change', mulai);
            mulai();
        };
        kanvas.addEventListener('webglcontextlost', () => kanvas.remove()); // kembali ke foto bendera
        lambang.src = wadah.dataset.lambang;
    }

    document.querySelectorAll('[data-bendera]').forEach(pasang);
})();
