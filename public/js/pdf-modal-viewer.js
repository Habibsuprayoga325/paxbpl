/**
 * Pratinjau PDF lintas perangkat (HP Android, iOS, & Desktop) berbasis PDF.js lokal.
 * Menghindari keterbatasan <iframe src="...pdf"> yang tampil ikon rusak di browser seluler.
 */
(function () {
    let pdfjsPromise = null;

    async function muatPdfJs() {
        if (!pdfjsPromise) {
            pdfjsPromise = import('/vendor/pdfjs/pdf.min.js').then((mod) => {
                mod.GlobalWorkerOptions.workerSrc = '/vendor/pdfjs/pdf.worker.min.js';
                return mod;
            });
        }
        return pdfjsPromise;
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
        onStatus({ memuat: true, galat: '', totalHalaman: 0 });

        try {
            const res = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (sesi !== sesiAktif) return;

            if (!res.ok) {
                throw new Error('Dokumen tidak dapat dimuat (HTTP ' + res.status + ').');
            }
            const ct = (res.headers.get('Content-Type') || '').toLowerCase();
            if (ct.includes('text/html')) {
                throw new Error('Sesi berakhir atau akses dokumen ditolak. Muat ulang halaman lalu coba lagi.');
            }

            const buffer = await res.arrayBuffer();
            if (sesi !== sesiAktif) return;

            const pdfjs = await muatPdfJs();
            if (sesi !== sesiAktif) return;

            const loadingTask = pdfjs.getDocument({ data: new Uint8Array(buffer) });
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
            onStatus({
                memuat: false,
                galat: (err && err.message) ? err.message : 'Gagal menampilkan pratinjau PDF di perangkat ini.',
                totalHalaman: 0,
            });
        }
    };

    window.batalPratinjauPdf = function () {
        sesiAktif++;
    };
})();
