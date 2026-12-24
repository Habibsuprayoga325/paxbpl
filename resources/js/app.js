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
            HTMLFormElement.prototype.submit.call(form);
        },
    });
});

Alpine.start();
