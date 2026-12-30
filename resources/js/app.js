import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.__pabplDialogAksi = null;

window.tampilKonfirmasi = (opsi = {}) => {
    const fn = typeof opsi.aksi === 'function'
        ? opsi.aksi
        : (typeof opsi.onConfirm === 'function' ? opsi.onConfirm : null);
    window.__pabplDialogAksi = fn;
    window.dispatchEvent(new CustomEvent('pabpl:dialog', {
        detail: {
            mode: 'konfirmasi',
            judul: opsi.judul || 'Konfirmasi Tindakan',
            pesan: opsi.pesan || 'Lanjutkan tindakan ini?',
            tombol: opsi.tombol || 'Ya, Lanjutkan',
            jenis: opsi.jenis || 'utama',
            aksi: fn,
        },
    }));
};

window.tampilPesan = (opsi = {}) => {
    window.__pabplDialogAksi = null;
    window.dispatchEvent(new CustomEvent('pabpl:dialog', {
        detail: {
            mode: 'info',
            judul: opsi.judul || 'Informasi Sistem',
            pesan: opsi.pesan || '',
            tombol: opsi.tombol || 'Tutup',
            jenis: opsi.jenis || 'utama',
            aksi: null,
        },
    }));
};

window.salinTeks = async (teks, el) => {
    const tandai = () => {
        if (!el) return;
        const lama = el.textContent;
        el.textContent = 'Tersalin!';
        setTimeout(() => { el.textContent = lama; }, 1800);
    };

    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(teks);
            tandai();
            return;
        }
    } catch {
        // Lanjut ke fallback textarea
    }

    try {
        const ta = document.createElement('textarea');
        ta.value = teks;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        const ok = document.execCommand('copy');
        document.body.removeChild(ta);
        if (ok) {
            tandai();
            return;
        }
    } catch {
        // Lanjut ke dialog sistem
    }

    window.tampilPesan({
        judul: 'Salin Teks Secara Manual',
        pesan: teks,
        tombol: 'Mengerti',
    });
};

// =========================================================================
// OVERLAY PEMBLOKIR LAYAR GLOBAL (LOADING SAAT SIMPAN / UPLOAD / CRUD)
// =========================================================================
(() => {
    let aktifCount = 0;
    let autoTutupTimer = null;

    const ambilOverlay = () => document.getElementById('pabplLoadingOverlay');

    const blokirKeyboard = (ev) => {
        if (aktifCount <= 0) return;
        ev.preventDefault();
        ev.stopPropagation();
    };

    window.tampilMemuat = (pesan, sub, opsi = {}) => {
        const el = ambilOverlay();
        if (!el) return;
        aktifCount += 1;
        clearTimeout(autoTutupTimer);

        const judulEl = document.getElementById('pabplLoadingJudul');
        const subEl = document.getElementById('pabplLoadingSub');
        if (judulEl) judulEl.textContent = String(pesan || 'Memproses permintaan…');
        if (subEl) subEl.textContent = String(sub || 'Mohon tunggu sebentar, jangan menutup halaman atau mengklik tombol lain.');

        el.hidden = false;
        el.classList.remove('hidden');
        el.classList.add('flex');
        document.documentElement.classList.add('overflow-hidden');
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
        el.focus({ preventScroll: true });

        if (opsi && Number(opsi.autoTutupMs) > 0) {
            autoTutupTimer = setTimeout(() => window.tutupMemuat(true), Number(opsi.autoTutupMs));
        }
    };

    window.tutupMemuat = (paksa = false) => {
        clearTimeout(autoTutupTimer);
        autoTutupTimer = null;
        aktifCount = paksa ? 0 : Math.max(0, aktifCount - 1);
        if (aktifCount > 0) return;

        const el = ambilOverlay();
        if (!el) return;
        el.hidden = true;
        el.classList.add('hidden');
        el.classList.remove('flex');
        document.documentElement.classList.remove('overflow-hidden');
    };

    const deteksiPesanForm = (form, submitter) => {
        if (form.dataset.loadingPesan) return form.dataset.loadingPesan;
        const btnTeks = String(submitter?.textContent || submitter?.value || '').trim().toLowerCase();
        const methodInput = form.querySelector('input[name="_method"]');
        const httpMethod = String(methodInput?.value || form.getAttribute('method') || 'get').toUpperCase();
        const adaFileTerpilih = Array.from(form.querySelectorAll('input[type="file"]'))
            .some((inp) => inp.files && inp.files.length > 0);

        if (adaFileTerpilih) {
            if (/impor|import/.test(btnTeks) || /impor|import/i.test(form.action || '')) {
                return 'Mengimpor & memproses berkas…';
            }
            return 'Mengunggah berkas & menyimpan…';
        }
        if (httpMethod === 'DELETE' || /hapus|delete/.test(btnTeks)) {
            return 'Menghapus data…';
        }
        if (/ekspor|export|unduh|download|backup|cetak/.test(btnTeks)) {
            return 'Menyiapkan berkas unduhan…';
        }
        if (/masuk|login/.test(btnTeks)) {
            return 'Memverifikasi akun…';
        }
        if (/keluar|logout/.test(btnTeks)) {
            return 'Mengakhiri sesi…';
        }
        if (/terbit|kirim|ajukan/.test(btnTeks)) {
            return 'Mengirim & memproses data…';
        }
        if (/verifikasi|setuju|terima|tolak/.test(btnTeks)) {
            return 'Memproses verifikasi…';
        }
        return 'Menyimpan data…';
    };

    const adalahFormUnduhan = (form, submitter) => {
        if (form.hasAttribute('data-loading-download')) return true;
        const action = String(form.getAttribute('action') || '');
        const btnTeks = String(submitter?.textContent || submitter?.value || '').toLowerCase();
        return /\/(ekspor|export|unduh|download|backup)(\b|\/|\?|-)/i.test(action)
            || /\/(pdf|docx|csv|txt)(\b|\?)/i.test(action)
            || /\b(ekspor|unduh|export|download)\b/.test(btnTeks);
    };

    const tampilkanMemuatUntukForm = (form, submitter = null) => {
        if (!(form instanceof HTMLFormElement)) return;
        if (form.hasAttribute('data-no-loading')) return;
        if ((form.getAttribute('target') || '').toLowerCase() === '_blank') return;

        const method = String(form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get' && !form.hasAttribute('data-loading')) return;

        const pesan = deteksiPesanForm(form, submitter);
        const sub = form.dataset.loadingSub || '';
        const isUnduhan = adalahFormUnduhan(form, submitter);
        window.tampilMemuat(pesan, sub, isUnduhan ? { autoTutupMs: 2800 } : {});
    };

    document.addEventListener('keydown', blokirKeyboard, true);
    window.addEventListener('pageshow', () => window.tutupMemuat(true));

    // Tangkap seluruh form bertanda data-konfirmasi agar memakai modal resmi sistem (bukan confirm() browser)
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const pesan = form.dataset.konfirmasi;
        if (!pesan || form.dataset.konfirmasiLolos === '1') return;

        event.preventDefault();
        window.tampilKonfirmasi({
            judul: form.dataset.konfirmasiJudul || 'Konfirmasi Tindakan',
            pesan,
            tombol: form.dataset.konfirmasiTombol || 'Ya, Lanjutkan',
            jenis: form.dataset.konfirmasiJenis || 'utama',
            aksi: () => {
                form.dataset.konfirmasiLolos = '1';
                tampilkanMemuatUntukForm(form, event.submitter || null);
                nativeFormSubmit.call(form);
            },
        });
    });

    // Tangkap seluruh submit form non-GET yang lolos validasi & tidak dibatalkan untuk menampilkan pemblokir layar
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        tampilkanMemuatUntukForm(form, event.submitter || null);
    });

    // Tangkap juga form.submit() programatik (Rakor 2, Tahap 4, Admin Surat, dll.)
    const nativeFormSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        tampilkanMemuatUntukForm(this, null);
        return nativeFormSubmit.call(this);
    };
})();

Alpine.start();
