/**
 * Pratinjau PDF lintas perangkat (iOS Safari, WhatsApp WebView, Android, & Desktop)
 * berbasis PDF.js Legacy Build lokal + polyfill ES2025/2026 + fallback native otomatis.
 */
(function () {
    // Polyfill defensif untuk Safari iOS lama / WebView (WhatsApp, Instagram, Android lama)
    if (typeof Map !== 'undefined' && typeof Map.prototype.getOrInsert !== 'function') {
        Object.defineProperty(Map.prototype, 'getOrInsert', {
            configurable: true,
            writable: true,
            value: function (key, defaultValue) {
                if (this.has(key)) return this.get(key);
                this.set(key, defaultValue);
                return defaultValue;
            },
        });
    }
    if (typeof Map !== 'undefined' && typeof Map.prototype.getOrInsertComputed !== 'function') {
        Object.defineProperty(Map.prototype, 'getOrInsertComputed', {
            configurable: true,
            writable: true,
            value: function (key, callback) {
                if (this.has(key)) return this.get(key);
                const val = callback(key);
                this.set(key, val);
                return val;
            },
        });
    }
    if (typeof WeakMap !== 'undefined' && typeof WeakMap.prototype.getOrInsert !== 'function') {
        Object.defineProperty(WeakMap.prototype, 'getOrInsert', {
            configurable: true,
            writable: true,
            value: function (key, defaultValue) {
                if (this.has(key)) return this.get(key);
                this.set(key, defaultValue);
                return defaultValue;
            },
        });
    }
    if (typeof WeakMap !== 'undefined' && typeof WeakMap.prototype.getOrInsertComputed !== 'function') {
        Object.defineProperty(WeakMap.prototype, 'getOrInsertComputed', {
            configurable: true,
            writable: true,
            value: function (key, callback) {
                if (this.has(key)) return this.get(key);
                const val = callback(key);
                this.set(key, val);
                return val;
            },
        });
    }
    if (typeof Promise !== 'undefined' && typeof Promise.withResolvers !== 'function') {
        Promise.withResolvers = function () {
            let resolve, reject;
            const promise = new Promise(function (res, rej) {
                resolve = res;
                reject = rej;
            });
            return { promise: promise, resolve: resolve, reject: reject };
        };
    }
    if (typeof URL !== 'undefined' && typeof URL.parse !== 'function') {
        URL.parse = function (input, base) {
            try {
                return base !== undefined ? new URL(input, base) : new URL(input);
            } catch (_) {
                return null;
            }
        };
    }

    const PDFJS_VER = 'legacy65';
    let pdfjsPromise = null;
    let aktifBlobUrl = null;

    function bersihkanBlob() {
        if (aktifBlobUrl) {
            try { URL.revokeObjectURL(aktifBlobUrl); } catch (_) {}
            aktifBlobUrl = null;
        }
    }

    async function muatPdfJs() {
        if (!pdfjsPromise) {
            pdfjsPromise = import('/js/pdfjs/pdf.min.js?v=' + PDFJS_VER).then((mod) => {
                mod.GlobalWorkerOptions.workerSrc = '/js/pdfjs/pdf.worker.min.js?v=' + PDFJS_VER;
                return mod;
            }).catch((err) => {
                pdfjsPromise = null;
                throw err;
            });
        }
        return pdfjsPromise;
    }

    function tampilkanFallbackNative(container, url, buffer, onStatus) {
        container.innerHTML = '';
        bersihkanBlob();

        let srcUrl = url;
        try {
            if (buffer && buffer.byteLength > 0) {
                const blob = new Blob([buffer], { type: 'application/pdf' });
                aktifBlobUrl = URL.createObjectURL(blob);
                srcUrl = aktifBlobUrl;
            }
        } catch (_) {
            srcUrl = url;
        }

        const wrap = document.createElement('div');
        wrap.className = 'w-full h-full flex flex-col gap-2';

        const frame = document.createElement('iframe');
        frame.src = srcUrl + (srcUrl.includes('#') ? '' : '#toolbar=1&view=FitH');
        frame.title = 'Pratinjau Dokumen PDF';
        frame.className = 'w-full rounded-xl border border-line-200 bg-white';
        frame.style.height = 'calc(90vh - 120px)';
        frame.style.minHeight = '420px';

        const note = document.createElement('p');
        note.className = 'text-xs text-ink-600 text-center px-2';
        note.textContent = 'Pratinjau mode kompatibilitas perangkat. Bila tampilan belum penuh, tekan tombol Unduh PDF di kanan atas.';

        wrap.appendChild(frame);
        wrap.appendChild(note);
        container.appendChild(wrap);
        onStatus({ memuat: false, galat: '', totalHalaman: 0 });
    }

    let sesiAktif = 0;

    window.renderPratinjauPdf = async function (opsi) {
        const sesi = ++sesiAktif;
        const container = opsi.container;
        const url = opsi.url;
        const skala = Number(opsi.skala || 1);
        const onStatus = typeof opsi.onStatus === 'function' ? opsi.onStatus : function () {};

        if (!container || !url) return;
        container.innerHTML = '';
        bersihkanBlob();
        onStatus({ memuat: true, galat: '', totalHalaman: 0 });

        let buffer = null;
        try {
            const res = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (sesi !== sesiAktif) return;

            if (!res.ok) {
                const errHttp = new Error('Dokumen tidak dapat dimuat (HTTP ' + res.status + ').');
                errHttp.fatal = true;
                throw errHttp;
            }
            const ct = (res.headers.get('Content-Type') || '').toLowerCase();
            if (ct.includes('text/html')) {
                const errAuth = new Error('Sesi berakhir atau akses dokumen ditolak. Muat ulang halaman lalu coba lagi.');
                errAuth.fatal = true;
                throw errAuth;
            }

            buffer = await res.arrayBuffer();
            if (sesi !== sesiAktif) return;
            if (!buffer || buffer.byteLength < 16) {
                const errEmpty = new Error('Berkas PDF kosong atau rusak. Silakan unduh langsung atau buat ulang dokumen.');
                errEmpty.fatal = true;
                throw errEmpty;
            }

            const pdfjs = await muatPdfJs();
            if (sesi !== sesiAktif) return;

            const bytes = new Uint8Array(buffer.slice(0));
            const loadingTask = pdfjs.getDocument({
                data: bytes,
                isEvalSupported: false,
                useSystemFonts: true,
            });
            const pdf = await loadingTask.promise;
            if (sesi !== sesiAktif) {
                pdf.destroy();
                return;
            }

            onStatus({ memuat: false, galat: '', totalHalaman: pdf.numPages });

            const lebarTersedia = Math.max(260, (container.clientWidth || 360) - 24);
            const dpr = Math.min(window.devicePixelRatio || 1, 2);

            for (let hal = 1; hal <= pdf.numPages; hal++) {
                if (sesi !== sesiAktif) break;
                const page = await pdf.getPage(hal);
                const vpDasar = page.getViewport({ scale: 1 });
                const fitScale = Math.min(1.6, lebarTersedia / vpDasar.width) * skala;
                const vpCss = page.getViewport({ scale: fitScale });
                const vpRender = page.getViewport({ scale: fitScale * dpr });

                const kartu = document.createElement('div');
                kartu.className = 'mx-auto mb-3 bg-white rounded-lg shadow-sm border border-line-200 overflow-hidden';
                kartu.style.width = Math.round(vpCss.width) + 'px';
                kartu.style.maxWidth = '100%';

                const canvas = document.createElement('canvas');
                canvas.width = Math.ceil(vpRender.width);
                canvas.height = Math.ceil(vpRender.height);
                canvas.style.width = '100%';
                canvas.style.height = 'auto';
                canvas.style.display = 'block';

                const ctx = canvas.getContext('2d');
                kartu.appendChild(canvas);
                container.appendChild(kartu);

                await page.render({ canvasContext: ctx, viewport: vpRender }).promise;
            }
        } catch (err) {
            if (sesi !== sesiAktif) return;
            // Bila gagal karena kompatibilitas browser/WebView (bukan error HTTP/izin), langsung alihkan ke penampil native
            if (!err || !err.fatal) {
                try {
                    tampilkanFallbackNative(container, url, buffer, onStatus);
                    return;
                } catch (_) {
                    // lanjut ke pesan ramah pengguna
                }
            }
            const pesanRamah = (err && err.fatal && err.message)
                ? err.message
                : 'Pratinjau PDF belum didukung penuh di browser perangkat ini. Gunakan tombol Unduh PDF untuk membuka dokumen.';
            onStatus({
                memuat: false,
                galat: pesanRamah,
                totalHalaman: 0,
            });
        }
    };

    window.batalPratinjauPdf = function () {
        sesiAktif++;
        bersihkanBlob();
    };
})();
