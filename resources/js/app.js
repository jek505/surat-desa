import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Tampilkan NIK penuh lewat permintaan terpisah (setiap klik tercatat di log).
Alpine.data('revealNik', (url) => ({
    nik: null,
    loading: false,
    async show() {
        this.loading = true;
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        this.nik = (await res.json()).nik;
        this.loading = false;
    },
}));

/*
 * Pesan validasi browser dalam bahasa Indonesia.
 * Nama kolom diambil dari data-label, <label for=...>, atau placeholder.
 */
function fieldName(el) {
    if (el.dataset.label) return el.dataset.label;
    const label = el.id ? document.querySelector(`label[for="${CSS.escape(el.id)}"]`) : null;
    const text = (label?.textContent || el.placeholder || el.name || 'Kolom ini')
        .replace('*', '')
        .replace(/\s*\(.*?\)\s*/g, ' ')
        .trim();
    return text.charAt(0).toUpperCase() + text.slice(1);
}

function messageFor(el) {
    const v = el.validity;
    const name = fieldName(el);
    if (el.dataset.requiredMessage && v.valueMissing) return el.dataset.requiredMessage;
    if (v.valueMissing) {
        if (el.type === 'checkbox') return 'Centang kotak ini untuk melanjutkan.';
        if (el.type === 'file') return `${name} wajib diunggah.`;
        if (el.tagName === 'SELECT') return `${name} wajib dipilih.`;
        return `${name} wajib diisi.`;
    }
    if (v.patternMismatch) return el.dataset.patternMessage || `Format ${name.toLowerCase()} tidak sesuai.`;
    if (v.tooShort) return `${name} minimal ${el.minLength} karakter.`;
    if (v.tooLong) return `${name} maksimal ${el.maxLength} karakter.`;
    if (v.typeMismatch) return `Format ${name.toLowerCase()} tidak valid.`;
    if (v.rangeUnderflow) return `${name} minimal ${el.min}.`;
    if (v.rangeOverflow) return el.type === 'date' ? `${name} tidak boleh melewati hari ini.` : `${name} maksimal ${el.max}.`;
    if (v.badInput) return `Isi ${name.toLowerCase()} dengan benar.`;
    return '';
}

document.addEventListener('invalid', (e) => {
    const el = e.target;
    el.setCustomValidity('');
    if (!el.validity.valid) el.setCustomValidity(messageFor(el));
}, true);

['input', 'change'].forEach((type) => document.addEventListener(type, (e) => {
    if (e.target.setCustomValidity) e.target.setCustomValidity('');
}, true));

// Grafik dasbor petugas dimuat hanya di halaman yang membutuhkannya.
if (document.querySelector('[data-chart]')) {
    import('./charts').then((m) => m.renderCharts());
}

Alpine.start();
