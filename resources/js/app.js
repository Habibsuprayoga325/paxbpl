import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.salinTeks = async (teks, el) => {
    try {
        await navigator.clipboard.writeText(teks);
        if (el) {
            const lama = el.textContent;
            el.textContent = 'Tersalin!';
            setTimeout(() => { el.textContent = lama; }, 1800);
        }
    } catch {
        alert('Silakan salin manual: ' + teks);
    }
};

Alpine.start();
