import Alpine from 'alpinejs';
import pemotongGambar from './pemotong-gambar';
import formSurat, { berkas } from './form-surat';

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

// Pratinjau warna utama desa + cek kontras WCAG terhadap teks putih (aturan sama dengan server).
Alpine.data('brandColor', (initial) => ({
    color: initial || '#1E4D3A',
    lum(hex) {
        return [1, 3, 5]
            .map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
            .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4))
            .reduce((sum, c, i) => sum + c * [0.2126, 0.7152, 0.0722][i], 0);
    },
    ratio() {
        return /^#[0-9a-f]{6}$/i.test(this.color) ? 1.05 / (this.lum(this.color) + 0.05) : 0;
    },
    ok() {
        return this.ratio() >= 4.5;
    },
}));

// Formulir pengajuan surat warga (isi → pratinjau → kirim).
Alpine.store('form', { tahap: 'isi' });
Alpine.data('formSurat', formSurat);
Alpine.data('berkas', berkas);

// Unggah foto profil / logo dengan pengaturan letak.
Alpine.data('pemotongGambar', pemotongGambar);

// Salin teks (kode pengajuan) dengan umpan balik "Tersalin".
Alpine.data('salin', (text) => ({
    done: false,
    async copy() {
        try { await navigator.clipboard.writeText(text); } catch (e) { /* browser lama: biarkan */ }
        this.done = true;
        setTimeout(() => (this.done = false), 1800);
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

Alpine.start();
