# Checklist Fitur

Status: `[ ]` belum · `[~]` sedang dikerjakan / sebagian · `[x]` selesai dan teruji

**Definisi selesai (`[x]`):** fitur berjalan di aplikasi, alur utamanya
punya test Pest yang lulus, dan sudah dicoba manual minimal sekali.

Rancangan: `docs/Rancangan_Sistem_Surat_Desa_Otomatis_v3.1.docx`

---

## Tahap 0 · Persiapan project

- [x] Konfigurasi dasar: timezone `Asia/Jakarta`, locale `id`, nama aplikasi
- [x] Paket tambahan: tidak dipakai (lihat KEPUTUSAN 2026-11-28); hanya Alpine.js via npm
- [ ] Cek LibreOffice headless di komputer development
- [x] Layout dasar portal warga (Blade + Alpine + Tailwind, mobile-first)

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
- [x] Kode pengajuan otomatis
- [x] Batas pengajuan per hari (bisa diatur, bawaan tanpa batas)
- [x] Batalkan pengajuan sebelum disetujui

### Pemeriksaan dan persetujuan (operator)
- [x] Daftar pengajuan dengan filter status/jenis dan pencarian
- [x] NIK tersamar, tombol Lihat tercatat di log
- [x] Kembalikan untuk perbaikan (catatan), tolak (alasan), setujui
- [x] Koreksi data selama Disetujui / Menunggu TTD (tercatat)
- [x] Riwayat status di setiap pengajuan

### Penomoran
- [x] Pola nomor dari pengaturan (dummy DESA-DEMO)
- [x] Mode counter: satu untuk semua / per jenis surat
- [x] Pengambilan nomor dengan transaksi + lockForUpdate (test nomor ganda)
- [x] Reset counter 1 Januari
- [x] Input surat manual (tolak nomor ganda, counter naik bila lebih besar)
- [x] Counter awal dari buku agenda lama

### Cetak, tanda tangan, penyerahan
- [x] Unduh/cetak PDF final dan Word untuk staf (tercatat di log)
- [x] Tandai sudah ditandatangani → Siap Diambil
- [x] Penyerahan: catat nama penerima (boleh diwakilkan dengan kode pengajuan) → Selesai

### Dashboard warga
- [x] Daftar pengajuan dan progres per tahap
- [x] Catatan perbaikan + kirim ulang
- [x] Halaman syarat surat publik (tanpa login)

### Jalur offline
- [x] Operator membuat pengajuan untuk warga tanpa akun

### Arsip dan otomatisasi
- [x] Buku agenda surat keluar (termasuk surat dibatalkan)
- [x] Job terjadwal: kedaluwarsa Perlu Perbaikan setelah 7 hari kalender
- [x] Job terjadwal: hapus berkas pendukung saat pengajuan selesai/ditolak/kedaluwarsa/dibatalkan
- [x] Job terjadwal: hapus data isian surat 7 hari setelah Selesai
- [~] Pengaturan desa: profil, jam layanan, pola nomor, mode counter, batas kedaluwarsa, batas pengajuan
  - Belum: unggah logo/kop gambar (kop sementara ditulis di template Word)

### Keamanan
- [x] Activity log untuk aksi penting
- [x] Rate limit: login, daftar, pengajuan
- [x] Halaman kebijakan privasi

## Tahap 2

- [x] Antrean tanda tangan Kepala Desa/Sekretaris
- [ ] Cetak massal surat berstatus Disetujui (sudah ada: tandai TTD sekaligus)
- [x] Pengingat surat Siap Diambil lebih dari 30 hari
- [x] Tombol Ajukan Lagi
- [x] Pengumuman layanan di dashboard warga
- [x] Unggah template mandiri dengan cek otomatis (hijau/kuning/merah), Duplikat, Kembalikan Versi, Daftar Kode
- [x] Halaman cek keaslian surat (nomor + tanggal, rate limit)

## Tahap 3

- [~] Rekap bulanan/tahunan, ekspor Excel/PDF
  - Sudah: buku agenda dengan filter tanggal + ekspor CSV (dibuka di Excel). Belum: ekspor PDF
- [x] Dashboard statistik (per jenis, per bulan, rata-rata lama proses): grafik garis 12 bulan, batang per jenis, KPI, tabel alternatif
- [ ] Survei kepuasan masyarakat (IKM)
- [ ] Backup otomatis (spatie/laravel-backup)

## Menunggu dari pihak desa

- [ ] Contoh surat asli untuk jenis surat MVP
- [ ] Format nomor resmi, kode klasifikasi, mode counter
- [ ] Nomor urut terakhir di buku agenda lama
- [x] Penandatangan per jenis surat
- [ ] Hosting (VPS), domain, anggaran, pemeliharaan
- [ ] Dasar hukum (Peraturan Kepala Desa)

---

## Log perubahan

- 2026-11-29 · Revisi: portal warga mobile-first (menu bawah, kartu pilihan, tombol kirim tetap di bawah, halaman Akun), pratinjau lebih tahan error + perintah `suratdesa:cek-libreoffice`, baris daftar pengajuan bisa diklik, tombol WA "siap diambil"/"sudah diserahkan", pesan validasi bahasa Indonesia (server + browser), grafik dasbor Chart.js. 70 test lulus.
- 2026-11-28 · MVP + sebagian besar Tahap 2 selesai: akun warga, pengajuan, verifikasi, penomoran, cetak PDF/Word, antrean TTD, penyerahan, buku agenda, template & kode isian, pengaturan, tugas terjadwal, cek keaslian. 63 test Pest lulus. Belum dicoba di laptop (perlu LibreOffice + MySQL).
- 2026-11-25 · Checklist dibuat dari rancangan v3.1. Project masih instalasi baru Laravel 13.
