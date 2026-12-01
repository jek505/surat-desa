# Checklist Fitur

Status: `[ ]` belum · `[~]` sedang dikerjakan / sebagian · `[x]` selesai dan teruji

**Definisi selesai (`[x]`):** fitur berjalan di aplikasi, alur utamanya
punya test Pest yang lulus, dan sudah dicoba manual minimal sekali.

Rancangan: `docs/Rancangan_Sistem_Surat_Desa_Otomatis_v3.2.docx`asdghkadwkj.

---

## Tahap 0 · Persiapan project

- [x] Konfigurasi dasar: timezone `Asia/Jakarta`, locale `id`, nama aplikasi
- [x] Paket tambahan: tidak dipakai (lihat KEPUTUSAN 2026-11-28); hanya Alpine.js via npm
- [ ] Cek LibreOffice headless di komputer development
    - Catatan 2026-11-29: konversi PDF/pratinjau belum pernah dicoba di laptop; item terkait LibreOffice di bawah belum teruji manual
- [x] Aktifkan ekstensi PHP `gd` (wajib) dan `exif` (dianjurkan) di laptop
    - 2026-11-29: `php.exe -m` di laptop (PHP 8.4.25, `D:\php84`) sudah memuat `gd` dan `exif`; `composer install` berhasil. Hasil `php artisan test` setelahnya belum dikirim
- [x] Layout dasar portal warga (Blade + Alpine + Tailwind, mobile-first)
- [x] Desain sesuai mockup kanvas, dicek berdampingan (render artboard vs tangkapan layar aplikasi)
    - Publik, Warga (HP), dan Petugas: semua artboard sudah dibandingkan berdampingan. Perbedaan yang disengaja dicatat di KEPUTUSAN 2026-11-29 "Alur pengajuan warga mengikuti mockup" dan "Panel petugas mengikuti mockup"
    - Belum dicek di laptop dengan data nyata desa

## Tahap 1 · MVP

### Database dan model

- [x] Migration + model semua tabel inti (Bagian 10 rancangan)
- [x] Enum status akun, status pengajuan, hubungan pemohon
- [x] Seeder: akun admin awal, penandatangan, 6 jenis surat + template contoh (pengaturan desa memakai nilai bawaan)

### Akun warga

- [x] Form daftar: nama, NIK, nomor WA, kata sandi, persetujuan privasi
- [x] Validasi NIK 16 digit, satu NIK satu akun (nik_hash), normalisasi nomor WA
- [x] Login dengan nomor WA + kata sandi, rate limit login
- [x] Akun baru berstatus Menunggu Aktivasi, belum bisa mengajukan
- [x] Panel staf: daftar akun baru, Aktifkan / Tolak (dengan alasan), tombol Hubungi via WA
- [x] Reset kata sandi oleh operator + wajib ganti saat login berikutnya
- [x] Data orang tersimpan (nama, NIK, hubungan, data diri): tambah, ubah, hapus

### Jenis surat dan template

- [x] Template contoh untuk 3–5 jenis surat MVP (sementara buatan developer)
- [x] Pengisian kode isian `{{...}}` (DocxTemplate buatan sendiri, menyatukan kode terpecah)
- [x] Konversi .docx ke PDF dengan LibreOffice (langsung, tanpa queue)
- [x] Admin mengganti file template (versi baru, cek kode isian, pratinjau data contoh)
- [x] Pengaturan per jenis surat: perlu berkas pendukung atau tidak, daftar berkas, wajib/opsional
- [x] Kolom isian tambahan per jenis surat
- [x] Penandatangan per jenis surat

### Pengajuan (warga)

- [x] Pilih jenis surat, surat untuk siapa + hubungan pemohon
- [x] Form dinamis sesuai jenis surat, data diri terisi otomatis
- [x] Unggah berkas pendukung (hanya jenis surat yang memerlukan)
- [x] Pratinjau berwatermark "DRAFT – BELUM SAH", tanpa unduh
- [x] Langkah pratinjau sebelum kirim (ringkasan surat dari isian, tanpa LibreOffice) + layar Terkirim
- [x] Draf isian surat tersimpan di HP (tanpa data diri), terhapus saat dikirim
- [x] Kode pengajuan otomatis
- [x] Batas pengajuan per hari (bisa diatur, bawaan tanpa batas)
- [x] Batalkan pengajuan sebelum disetujui

### Pemeriksaan dan persetujuan (operator)

- [x] Daftar pengajuan dengan filter status/jenis dan pencarian
- [x] NIK tersamar, tombol Lihat tercatat di log
- [x] Kembalikan untuk perbaikan (catatan), tolak (alasan), setujui
- [x] Koreksi data selama Disetujui / Menunggu TTD (tercatat)
- [x] Riwayat status di setiap pengajuan
- [x] Dasbor operator "Pekerjaan hari ini": tab Perlu diperiksa / Akun baru / Menunggu tanda tangan / Siap diambil, diurutkan dari yang paling lama menunggu

### Penomoran

- [x] Pola nomor dari pengaturan (dummy DESA-DEMO)
- [x] Mode counter: satu untuk semua / per jenis surat
- [x] Pengambilan nomor dengan transaksi + lockForUpdate (test nomor ganda)
- [x] Reset counter 1 Januari
- [x] Input surat manual (tolak nomor ganda, counter naik bila lebih besar)
    - Nomor lengkap disusun otomatis dari pola + nomor urut + tanggal (boleh diketik sendiri); alasan dicatat di log
- [x] Counter awal dari buku agenda lama

### Cetak, tanda tangan, penyerahan

- [x] Unduh/cetak PDF final dan Word untuk staf (tercatat di log)
- [x] Tandai sudah ditandatangani → Siap Diambil (hanya setelah dicetak / Menunggu TTD)
- [x] Cetak ulang surat Siap diambil/Selesai (admin/operator, selama data belum dihapus retensi, tercatat di log)
- [x] Penyerahan: catat nama penerima (boleh diwakilkan dengan kode pengajuan) → Selesai
    - Kolom hubungan penerima opsional, digabung ke nama: "Ani (istri pemohon)"

### Dashboard warga

- [x] Daftar pengajuan dan progres per tahap
- [x] Catatan perbaikan + kirim ulang
- [x] Halaman syarat surat publik (tanpa login)

### Jalur offline

- [x] Operator membuat pengajuan untuk warga tanpa akun
    - Tombol "Simpan dan setujui"; nomor WhatsApp kontak (opsional, terenkripsi, ikut terhapus sesuai masa simpan) untuk tombol Kabari

### Arsip dan otomatisasi

- [x] Buku agenda surat keluar (termasuk surat dibatalkan)
- [x] Job terjadwal: kedaluwarsa Perlu Perbaikan setelah 7 hari kalender
- [x] Job terjadwal: hapus berkas pendukung saat pengajuan selesai/ditolak/kedaluwarsa/dibatalkan
- [x] Job terjadwal: hapus data isian surat 7 hari setelah Selesai
- [x] Pengaturan desa: profil, jam layanan, pola nomor, mode counter, batas kedaluwarsa, batas pengajuan
    - Tambahan: logo desa (web), nomor WhatsApp desa, warna utama dengan cek kontras
- [ ] Logo desa otomatis di kop surat Word (ditunda, lihat KEPUTUSAN 2026-11-29 "Logo di kop surat")
    - Sementara: lambang ditempel langsung di template Word oleh admin; gambar di template ikut tersalin ke surat. Template bawaan belum memuat lambang

### Keamanan

- [x] Activity log untuk aksi penting
    - Saringan per petugas, jenis aksi, dan tanggal
- [x] Rate limit: login, daftar, pengajuan
- [x] Halaman kebijakan privasi
- [x] Kunci hash NIK terpisah (`NIK_HASH_KEY`) + perintah hash ulang & enkripsi ulang, prosedur di `docs/KEAMANAN.md`
- [x] Halaman Status sistem untuk admin
- [x] Reset kata sandi dengan verifikasi 6 digit NIK + kata sandi sementara 24 jam
- [x] Ganti nomor WhatsApp (oleh warga dengan kata sandi, oleh petugas dengan verifikasi)
- [x] Foto profil warga (disimpan ulang, storage privat) + tampil di aktivasi akun
- [x] Data saya + Hapus akun (UU PDP) + pernyataan izin saat menyimpan data keluarga

## Tahap 2

- [x] Antrean tanda tangan Kepala Desa/Sekretaris
- [x] Cetak massal surat berstatus Disetujui + tandai TTD sekaligus (hanya surat yang sudah dicetak)
    - Hasil: satu ZIP berisi PDF (bila LibreOffice ada) atau Word per surat. Belum: digabung menjadi satu PDF siap cetak
- [x] Pengingat surat Siap Diambil lebih dari 30 hari
- [x] Tombol Ajukan Lagi
- [x] Pengumuman layanan di dashboard warga (sakelar tampil/sembunyi, batas tanggal)
- [x] Unggah template mandiri dengan cek otomatis (hijau/kuning/merah), Duplikat, Kembalikan Versi, Daftar Kode
- [x] Halaman cek keaslian surat (nomor + tanggal, rate limit)
    - 2026-11-29: nama tersamar; "sah" hanya setelah ditandatangani (atau surat manual)

## Tahap 3

- [~] Rekap bulanan/tahunan, ekspor Excel/PDF
    - Sudah: buku agenda dengan filter tanggal + ekspor CSV (dibuka di Excel). Belum: ekspor PDF
- [x] Dashboard statistik (per jenis, per bulan, rata-rata lama proses): grafik batang surat terbit 12 bulan, batang per jenis bulan ini, kartu pekerjaan
    - 2026-11-29: Chart.js dan tabel alternatif dihapus mengikuti mockup; pembaca layar hanya mendapat ringkasan di `aria-label`. Belum: grafik pengajuan masuk vs terbit
- [x] Survei kepuasan masyarakat (IKM)
- [ ] Backup otomatis (spatie/laravel-backup)
- [ ] Verifikasi dua langkah (TOTP) untuk akun staf
    - Masih rencana, dibahas tim dulu: `docs/RENCANA-TOTP.md`

## Menunggu dari pihak desa

- [ ] Contoh surat asli untuk jenis surat MVP
- [ ] Format nomor resmi, kode klasifikasi, mode counter
- [ ] Nomor urut terakhir di buku agenda lama
- [x] Penandatangan per jenis surat
- [ ] Hosting (VPS), domain, anggaran, pemeliharaan
- [ ] Dasar hukum (Peraturan Kepala Desa)

---

## Log perubahan

- 2026-12-01 · Pembaruan 5 bagian: (1) tombol hapus jenis surat & versi template nonaktif; (2) pratinjau surat warga (`x-surat-draf`) membaca struktur paragraf & tabel dari template `.docx` aktif via `DocxTemplate::previewBlocks()`; (3) foto profil akun saya ikut tampil di halaman Keluarga; (4) dukungan penandatangan ke-2 (`second_signatory_id` + kode `{{nama_penandatangan_2}}` & `{{jabatan_penandatangan_2}}`); (5) pagination di Jenis surat & template, Riwayat versi, Antrean TTD & Siap diambil, Penandatangan, Akun staf, Pilih jenis surat, dan Keluarga. 130 test.
- 2026-11-30 · Survei kepuasan masyarakat (IKM): warga memberi 1–5 bintang + saran (opsional) sekali per surat Selesai, di halaman detail pengajuan. Halaman petugas "Survei kepuasan" (admin, operator, Kepala Desa) menampilkan nilai IKM, mutu A–D, sebaran bintang, per jenis surat, dan saran warga, per bulan/tahun. Fallback LibreOffice Windows (profil terpisah → profil bawaan → soffice.exe) yang hilang saat merge dipasang lagi. 126 test.
- 2026-11-29 · Tanda tangan hanya setelah surat dicetak: penandaan TTD untuk surat Disetujui ditolak (tanpa lagi mengisi waktu cetak palsu), antrean TTD menandai "Belum dicetak" dan melewatinya. Tombol "Cetak ulang" untuk surat Siap diambil/Selesai, tercatat di log. 121 test.
- 2026-11-29 · Checklist dirapikan: gd/exif laptop dan cetak massal dicentang, pengaturan desa dicentang (logo di kop surat dipisah jadi item tertunda), fitur hasil desain ulang yang belum tercatat ditambahkan, keterangan dashboard statistik dibetulkan.
- 2026-11-29 · Panel petugas dibangun ulang dari mockup: sidebar, dasbor admin (grafik batang CSS) dan dasbor operator "Pekerjaan hari ini" (tab kerja, belum diambil, peringatan sistem), daftar & detail pengajuan (panel Keputusan), antrean TTD (cetak sekaligus ZIP, serah terima dengan hubungan penerima) + versi HP Kepala Desa, akun warga (kartu) & detail (reset sandi di kartu), buku agenda, catat manual (nomor otomatis dari pola), warga datang langsung (Simpan dan setujui, nomor WA kontak), pengumuman (sakelar), jenis surat (kartu) + ubah (tab), tinjau template, kode isian, penandatangan, akun staf, log aktivitas (saringan petugas/aksi/tanggal), status sistem, pengaturan desa. Chart.js dihapus. 119 test.
- 2026-11-29 · Halaman Warga dibangun ulang dari mockup (dibandingkan berdampingan per artboard): kerangka HP (kepala putih + menu bawah, kepala alur dengan tautan kembali, bilah tombol bawah), beranda + kartu siap diambil bercap, akun menunggu aktivasi, pilih surat (pilihan radio + Lanjut), isi data (Saya sendiri/Orang lain, ringkasan data diri + Periksa, kolom unggah berkas, draf tersimpan di HP), **langkah pratinjau sebelum kirim** (pratinjau ringkas berwatermark DRAFT), layar Terkirim beranimasi, detail dengan pratinjau ringkas + riwayat langkah, Keluarga, Tambah/ubah orang, Akun (foto + panel atur letak), Ganti kata sandi dengan daftar syarat. Nomor WA tampil 0812-3456-7890. 116 test.
- 2026-11-29 · Halaman Publik disamakan dengan mockup setelah dibandingkan berdampingan: lebar konten 1.200 px (mockup memakai content-box), syarat surat dengan daftar isi + kolom data/berkas + tombol ajukan, kebijakan privasi baru (isi lama keliru soal hapus akun), contoh hasil cek keaslian, masuk/daftar berpita hijau dengan kolom +62, halaman galat bergambar Pati. 116 test.
- 2026-11-29 · Unggah foto profil & logo desa: kotak pilih/seret yang jelas, editor geser + perbesar dalam bingkai lingkaran, pratinjau beberapa ukuran, tombol Simpan/Batal, hapus dengan konfirmasi. Gambar diperkecil di browser (≤1600 px) sebelum diunggah; server memotong ulang lewat GD. Logo kini persegi transparan; URL logo bervariasi agar tidak tertahan cache. 112 test.
- 2026-11-29 · Hasil test di laptop (14 gagal) ditindaklanjuti: GD diwajibkan di composer.json + dicek di Status sistem; tanpa GD muncul pesan jelas, bukan error 500; pratinjau tidak pernah tersaji tanpa watermark; test pratinjau/PDF dilewati bila LibreOffice belum ada, alur lengkap memakai unduhan Word. 107 test (3 butuh LibreOffice).
- 2026-11-29 · Rancangan v3.2: diselaraskan dengan aplikasi (stack, pemulihan akun, foto profil, hak data, cek keaslian tersamar, pengaturan, Status sistem, desain, tabel data, status tiap tahap). v3.1 disimpan sebagai riwayat.
- 2026-11-29 · Desain ulang halaman warga dan petugas selesai (beranda "siap diambil", antrean TTD versi HP, pagination sendiri, tombol WA kontras 5:1, input sandi bisa dilihat). 104 test lulus.
- 2026-11-29 · Perbaikan: foto HP diputar sesuai EXIF, PNG transparan jadi putih, urutan hapus akun (tidak menghidupkan ulang akun), peringatan driver sesi di Status sistem.
- 2026-11-29 · Tahap B: pemulihan akun berverifikasi 6 digit NIK (kunci 30 menit, sandi sementara 24 jam), ganti nomor WA, foto profil, Data saya + unduh JSON, hapus akun, pernyataan izin data keluarga.
- 2026-11-29 · Desain ulang tahap A: font dibundel (tanpa Bunny Fonts), token warna baru, komponen ikon/lencana status/maskot Pati/logo, layout publik/warga/petugas tanpa gradien, sidebar lengkap per peran, landing & cek keaslian baru (nama tersamar, sah hanya setelah TTD), pengaturan WA desa/warna/logo, Status sistem, `NIK_HASH_KEY`, `docs/KEAMANAN.md`. 82 test lulus.
- 2026-11-29 · Rencana verifikasi dua langkah (TOTP) untuk staf ditulis di `docs/RENCANA-TOTP.md` (belum diputuskan).
- 2026-11-29 · Revisi: portal warga mobile-first (menu bawah, kartu pilihan, tombol kirim tetap di bawah, halaman Akun), pratinjau lebih tahan error + perintah `suratdesa:cek-libreoffice`, baris daftar pengajuan bisa diklik, tombol WA "siap diambil"/"sudah diserahkan", pesan validasi bahasa Indonesia (server + browser), grafik dasbor Chart.js. 70 test lulus.
- 2026-11-28 · MVP + sebagian besar Tahap 2 selesai: akun warga, pengajuan, verifikasi, penomoran, cetak PDF/Word, antrean TTD, penyerahan, buku agenda, template & kode isian, pengaturan, tugas terjadwal, cek keaslian. 63 test Pest lulus. Belum dicoba di laptop (perlu LibreOffice + MySQL).
- 2026-11-25 · Checklist dibuat dari rancangan v3.1. Project masih instalasi baru Laravel 13.
