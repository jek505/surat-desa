/*
 * Pemotong gambar persegi untuk foto profil warga dan logo desa.
 *
 * Alur: pilih/seret berkas -> gambar diperkecil di browser (hemat kuota, lolos batas unggah PHP)
 * -> pengguna menggeser & memperbesar di bingkai lingkaran -> yang dikirim: berkas kecil + posisi
 * potongan (crop[x], crop[y], crop[size] dalam piksel berkas yang dikirim). Server memotong ulang
 * dengan GD, jadi keamanan tidak bergantung pada browser.
 *
 * mode 'cover'   : gambar selalu memenuhi bingkai (foto profil).
 * mode 'contain' : boleh diperkecil sampai seluruh gambar masuk; sisa ruang transparan (logo).
 */
const TIPE = ['image/jpeg', 'image/png', 'image/webp'];
const MAKS_ASLI_MB = 20;

export default (opsi = {}) => ({
    mode: opsi.mode ?? 'cover',
    sisiMaks: opsi.sisiMaks ?? 1600,
    keluaran: opsi.keluaran ?? 'image/jpeg',
    tahap: 'awal', // awal | edit | kirim
    galat: '',
    seretMasuk: false,
    konfirmasiHapus: false,
    src: null,
    nw: 0,
    nh: 0,
    V: 288,
    s: 1,
    minS: 1,
    ox: 0,
    oy: 0,
    zoom: 1,
    tarik: null,
    pengamat: null,

    init() {
        // Ukur ulang bingkai saat tampil / layar berubah ukuran, dengan zoom dan titik tengah tetap.
        this.pengamat = new ResizeObserver(() => this.ukurUlang());
        this.pengamat.observe(this.$refs.bingkai);
    },

    destroy() {
        this.pengamat?.disconnect();
    },

    ukurUlang() {
        const baru = this.$refs.bingkai?.clientWidth || 0;
        if (!baru || !this.nw || baru === this.V) return;
        const k = baru / this.V;
        this.V = baru;
        this.minS = this.hitungMinS();
        this.s = this.minS * this.zoom;
        this.ox *= k;
        this.oy *= k;
        this.batasi();
    },

    hitungMinS() {
        return this.mode === 'cover'
            ? this.V / Math.min(this.nw, this.nh)
            : this.V / Math.max(this.nw, this.nh);
    },

    async pilih(berkas) {
        this.galat = '';
        if (!berkas) return;
        if (!TIPE.includes(berkas.type)) {
            this.galat = 'Pilih gambar berformat JPG, PNG, atau WebP.';
            return;
        }
        if (berkas.size > MAKS_ASLI_MB * 1024 * 1024) {
            this.galat = `Gambar terlalu besar (lebih dari ${MAKS_ASLI_MB} MB).`;
            return;
        }

        let gambar;
        try {
            gambar = await this.muat(berkas);
        } catch (e) {
            this.galat = 'Gambar tidak dapat dibuka. Coba gambar lain.';
            return;
        }
        if (gambar.naturalWidth < 64 || gambar.naturalHeight < 64) {
            this.galat = 'Gambar terlalu kecil (minimal 64 × 64 piksel).';
            return;
        }

        // Perkecil di browser. drawImage memakai orientasi EXIF, jadi hasilnya sudah tegak.
        const k = Math.min(1, this.sisiMaks / Math.max(gambar.naturalWidth, gambar.naturalHeight));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.round(gambar.naturalWidth * k);
        kanvas.height = Math.round(gambar.naturalHeight * k);
        const ctx = kanvas.getContext('2d');
        if (this.keluaran === 'image/jpeg') {
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, kanvas.width, kanvas.height);
        }
        ctx.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        URL.revokeObjectURL(gambar.src);

        const blob = await new Promise((r) => kanvas.toBlob(r, this.keluaran, 0.9));
        if (!blob) {
            this.galat = 'Gambar gagal diproses. Coba gambar lain.';
            return;
        }
        const ext = this.keluaran === 'image/png' ? 'png' : 'jpg';
        const dt = new DataTransfer();
        dt.items.add(new File([blob], `gambar.${ext}`, { type: this.keluaran }));
        this.$refs.input.files = dt.files;

        if (this.src) URL.revokeObjectURL(this.src);
        this.src = URL.createObjectURL(blob);
        this.nw = kanvas.width;
        this.nh = kanvas.height;
        this.tahap = 'edit';
        this.konfirmasiHapus = false;
        this.$nextTick(() => this.siapkan());
    },

    muat(berkas) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = reject;
            img.src = URL.createObjectURL(berkas);
        });
    },

    siapkan() {
        // Bingkai baru tampil setelah x-show diproses; tunggu sampai lebarnya terukur.
        const lebar = this.$refs.bingkai?.clientWidth || 0;
        if (!lebar) {
            requestAnimationFrame(() => this.siapkan());
            return;
        }
        this.V = lebar;
        this.minS = this.hitungMinS();
        this.aturUlang();
    },

    aturUlang() {
        this.zoom = 1;
        this.s = this.minS;
        this.ox = (this.V - this.nw * this.s) / 2;
        this.oy = (this.V - this.nh * this.s) / 2;
    },

    setZoom(z) {
        z = Math.min(4, Math.max(1, Number(z)));
        // Pertahankan titik tengah bingkai saat memperbesar.
        const cx = (this.V / 2 - this.ox) / this.s;
        const cy = (this.V / 2 - this.oy) / this.s;
        this.zoom = z;
        this.s = this.minS * z;
        this.ox = this.V / 2 - cx * this.s;
        this.oy = this.V / 2 - cy * this.s;
        this.batasi();
    },

    batasi() {
        const W = this.nw * this.s;
        const H = this.nh * this.s;
        this.ox = Math.min(Math.max(0, this.V - W), Math.max(Math.min(0, this.V - W), this.ox));
        this.oy = Math.min(Math.max(0, this.V - H), Math.max(Math.min(0, this.V - H), this.oy));
    },

    mulaiTarik(e) {
        this.tarik = { x: e.clientX, y: e.clientY, ox: this.ox, oy: this.oy };
        e.currentTarget.setPointerCapture?.(e.pointerId);
    },

    geser(e) {
        if (!this.tarik) return;
        this.ox = this.tarik.ox + (e.clientX - this.tarik.x);
        this.oy = this.tarik.oy + (e.clientY - this.tarik.y);
        this.batasi();
    },

    selesaiTarik() {
        this.tarik = null;
    },

    roda(e) {
        this.setZoom(this.zoom + (e.deltaY < 0 ? 0.15 : -0.15));
    },

    tombol(e) {
        const langkah = e.shiftKey ? 30 : 10;
        const peta = { ArrowLeft: [langkah, 0], ArrowRight: [-langkah, 0], ArrowUp: [0, langkah], ArrowDown: [0, -langkah] };
        if (peta[e.key]) {
            e.preventDefault();
            this.ox += peta[e.key][0];
            this.oy += peta[e.key][1];
            this.batasi();
        } else if (e.key === '+' || e.key === '=') {
            this.setZoom(this.zoom + 0.2);
        } else if (e.key === '-') {
            this.setZoom(this.zoom - 0.2);
        }
    },

    /** Gaya gambar di bingkai berukuran `ukuran` px (bingkai utama = V). */
    gaya(ukuran = null) {
        const k = ukuran ? ukuran / this.V : 1;
        return `width:${this.nw * this.s * k}px;height:${this.nh * this.s * k}px;transform:translate(${this.ox * k}px,${this.oy * k}px)`;
    },

    get potongan() {
        const r = (v) => Math.round(v * 100) / 100;
        return { x: r(-this.ox / this.s), y: r(-this.oy / this.s), size: r(this.V / this.s) };
    },

    batal() {
        if (this.src) URL.revokeObjectURL(this.src);
        this.src = null;
        this.$refs.input.value = '';
        this.tahap = 'awal';
        this.galat = '';
    },

    kirim() {
        this.tahap = 'kirim';
    },
});
