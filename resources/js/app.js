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

Alpine.start();
