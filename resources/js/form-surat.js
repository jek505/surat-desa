/*
 * Formulir pengajuan surat warga (mockup "2 · Isi data" + langkah pratinjau).
 * Langkah: 'isi' → 'pratinjau' → kirim. Langkah aktif disimpan di Alpine.store('form')
 * agar kepala halaman dan bilah tombol bawah (di luar <form>) ikut berganti.
 */
const KOSONG = { name: '', nik: '', birth_place: '', birth_date: '', gender: '', religion: '', occupation: '', marital_status: '', nationality: 'WNI', address: '' };

export default (cfg) => ({
    editing: cfg.editing,
    untuk: cfg.untuk,            // 'self' | 'other'
    self: cfg.self,              // { data, complete }
    saved: cfg.saved,            // orang lain di Data keluarga
    pilih: cfg.pilih,            // id orang tersimpan | 'baru'
    relationship: cfg.relationship,
    person: { ...KOSONG, ...cfg.person },
    periksa: cfg.periksa,        // kolom data diri dibuka
    draftKey: cfg.draftKey,

    init() {
        Alpine.store('form').tahap = 'isi';
        if (!this.editing && !cfg.hasInput) {
            if (this.untuk === 'self') this.pakaiDiri();
            this.pulihkanDraf();
        }
        this.$watch('$store.form.tahap', () => window.scrollTo({ top: 0, behavior: 'instant' }));
    },

    pakaiDiri() {
        this.untuk = 'self';
        this.relationship = 'self';
        this.person = { ...KOSONG, ...this.self.data };
        this.periksa = !this.self.complete;
    },

    pakaiLain() {
        this.untuk = 'other';
        if (this.saved.length) this.pilihOrang(this.saved[0].id);
        else this.pilihOrang('baru');
    },

    pilihOrang(id) {
        this.pilih = id;
        if (id === 'baru') {
            this.person = { ...KOSONG };
            this.relationship = '';
            this.periksa = true;
            return;
        }
        const p = this.saved.find((s) => s.id === id);
        this.person = { ...KOSONG, ...Object.fromEntries(Object.entries(p.data).map(([k, v]) => [k, v ?? ''])) };
        this.relationship = p.relationship;
        this.periksa = !p.complete;
    },

    nikSamar() {
        const n = String(this.person.nik || '');
        return n.length === 16 ? n.slice(0, 4) + 'xxxxxxxx' + n.slice(12) : n;
    },

    // ---- Draf isian surat di HP ini (tanpa data diri: data diri sudah tersimpan di akun) ----
    kolomDraf() {
        return [...this.$root.querySelectorAll('[data-draf]')];
    },
    simpanDraf() {
        if (this.editing || !this.draftKey) return;
        const isi = Object.fromEntries(this.kolomDraf().map((el) => [el.name, el.value]));
        try { localStorage.setItem(this.draftKey, JSON.stringify(isi)); } catch (e) { /* penyimpanan penuh/diblokir */ }
    },
    pulihkanDraf() {
        let isi = null;
        try { isi = JSON.parse(localStorage.getItem(this.draftKey) || 'null'); } catch (e) { isi = null; }
        if (!isi) return;
        this.kolomDraf().forEach((el) => { if (!el.value && isi[el.name]) el.value = isi[el.name]; });
    },
    hapusDraf() {
        try { localStorage.removeItem(this.draftKey); } catch (e) { /* abaikan */ }
    },

    // ---- Pindah langkah ----
    lanjut() {
        const form = this.$root;
        const invalid = form.querySelector(':invalid:not(fieldset)');
        if (invalid) {
            if (invalid.closest('[data-data-diri]')) this.periksa = true;
            this.$nextTick(() => form.reportValidity());
            return;
        }
        Alpine.store('form').tahap = 'pratinjau';
    },
    ubah() {
        Alpine.store('form').tahap = 'isi';
    },

    nilai(name) {
        const el = this.$root.querySelector(`[name="${name}"]`);
        if (!el) return '';
        if (el.tagName === 'SELECT') return el.value ? el.options[el.selectedIndex].text : '';
        return el.value;
    },
    tanggal(v) {
        if (!v) return '';
        const d = new Date(v + 'T00:00:00');
        return isNaN(d) ? v : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    },
    draf() {
        if (Alpine.store('form').tahap !== 'pratinjau') return [];
        const p = this.person;
        const rows = [
            ['Nama', p.name],
            ['NIK', this.nikSamar()],
            ['Tempat, tgl lahir', [p.birth_place, this.tanggal(p.birth_date)].filter(Boolean).join(', ')],
            ['Alamat', p.address],
        ];
        cfg.fields.forEach((f) => rows.push([f.label, this.nilai(`fields[${f.key}]`)]));
        rows.push(['Keperluan', this.nilai('purpose')]);
        return rows;
    },
    kodeNilai(kode) {
        const p = this.person;
        const map = {
            nama: p.name,
            nik: this.nikSamar(),
            tempat_lahir: p.birth_place,
            tanggal_lahir: this.tanggal(p.birth_date),
            ttl: [p.birth_place, this.tanggal(p.birth_date)].filter(Boolean).join(', '),
            jenis_kelamin: p.gender,
            agama: p.religion,
            pekerjaan: p.occupation,
            status_perkawinan: p.marital_status,
            kewarganegaraan: p.nationality || 'WNI',
            alamat: p.address,
            keperluan: this.nilai('purpose'),
        };
        if (kode in map) return map[kode] || '…';
        if (cfg.fields.some((f) => f.key === kode)) return this.nilai(`fields[${kode}]`) || '…';
        if (cfg.staticValues && kode in cfg.staticValues) return cfg.staticValues[kode] || '…';
        return '…';
    },
    renderTeks(teks) {
        if (Alpine.store('form').tahap !== 'pratinjau') return teks;
        return teks.replace(/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/g, (_, k) => this.kodeNilai(k));
    },
    berkasDipilih() {
        return [...this.$root.querySelectorAll('input[type=file]')]
            .filter((el) => el.files.length)
            .map((el) => el.files[0].name);
    },
});

// Satu kolom unggah berkas: nama, ukuran, hapus. Berkas baru terkirim saat formulir dikirim.
export const berkas = (maks) => ({
    nama: '',
    ukuran: '',
    galat: '',
    pilih(e) {
        const f = e.target.files[0];
        this.galat = '';
        if (!f) return this.kosongkan();
        if (f.size > maks) {
            this.galat = 'Berkas terlalu besar. Paling besar 2 MB.';
            e.target.value = '';
            return this.kosongkan();
        }
        this.nama = f.name;
        this.ukuran = f.size >= 1048576 ? (f.size / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB';
    },
    kosongkan() {
        this.nama = '';
        this.ukuran = '';
        if (this.$refs.input) this.$refs.input.value = '';
    },
});
