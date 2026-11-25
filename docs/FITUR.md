# Checklist Fitur

Status: `[ ]` belum · `[~]` sedang dikerjakan / sebagian · `[x]` selesai dan teruji

**Definisi selesai (`[x]`):** fitur berjalan di aplikasi, alur utamanya
punya test Pest yang lulus, dan sudah dicoba manual minimal sekali.

Rancangan: `docs/Rancangan_Sistem_Surat_Desa_Otomatis_v3.1.docx`

---

## Tahap 0 · Persiapan project

- [ ] Konfigurasi dasar: timezone `Asia/Jakarta`, locale `id`, nama aplikasi
- [ ] Pasang paket: Filament, spatie/laravel-permission, spatie/laravel-activitylog, phpoffice/phpword
- [ ] Cek LibreOffice headless di komputer development
- [ ] Layout dasar portal warga (Blade + Livewire + Tailwind, mobile-first)

## Tahap 1 · MVP

### Database dan model
- [ ] Migration + model semua tabel inti (Bagian 10 rancangan)
- [ ] Enum status akun, status pengajuan, hubungan pemohon
- [ ] Seeder: role & permission, akun admin awal, pengaturan desa dummy

### Akun warga
- [ ] Form daftar: nama, NIK, nomor WA, kata sandi, persetujuan privasi
- [ ] Validasi NIK 16 digit, satu NIK satu akun (nik_hash), normalisasi nomor WA
- [ ] Login dengan nomor WA + kata sandi, rate limit login
- [ ] Akun baru berstatus Menunggu Aktivasi, belum bisa mengajukan
- [ ] Panel staf: daftar akun baru, Aktifkan / Tolak (dengan alasan), tombol Hubungi via WA
- [ ] Reset kata sandi oleh operator + wajib ganti saat login berikutnya
- [ ] Data orang tersimpan (nama, NIK, hubungan, data diri): tambah, ubah, hapus

### Jenis surat dan template
- [ ] Template contoh untuk 3–5 jenis surat MVP (sementara buatan developer)
- [ ] Pengisian kode isian `{{...}}` dengan PhpWord
- [ ] Konversi .docx ke PDF dengan LibreOffice lewat queue
- [ ] Admin mengganti file template (versi baru, cek kode isian, pratinjau data contoh)
- [ ] Pengaturan per jenis surat: perlu berkas pendukung atau tidak, daftar berkas, wajib/opsional
- [ ] Kolom isian tambahan per jenis surat
- [ ] Penandatangan per jenis surat

### Pengajuan (warga)
- [ ] Pilih jenis surat, surat untuk siapa + hubungan pemohon
- [ ] Form dinamis sesuai jenis surat, data diri terisi otomatis
- [ ] Unggah berkas pendukung (hanya jenis surat yang memerlukan)
- [ ] Pratinjau berwatermark "DRAFT – BELUM SAH", tanpa unduh
- [ ] Kode pengajuan otomatis
- [ ] Batas pengajuan per hari (bisa diatur, bawaan tanpa batas)
- [ ] Batalkan pengajuan sebelum disetujui

### Pemeriksaan dan persetujuan (operator)
- [ ] Daftar pengajuan dengan filter status/jenis dan pencarian
- [ ] NIK tersamar, tombol Lihat tercatat di log
- [ ] Kembalikan untuk perbaikan (catatan), tolak (alasan), setujui
- [ ] Koreksi data selama Disetujui / Menunggu TTD (tercatat)
- [ ] Riwayat status di setiap pengajuan

### Penomoran
- [ ] Pola nomor dari pengaturan (dummy DESA-DEMO)
- [ ] Mode counter: satu untuk semua / per jenis surat
- [ ] Pengambilan nomor dengan transaksi + lockForUpdate (test nomor ganda)
- [ ] Reset counter 1 Januari
- [ ] Input surat manual (tolak nomor ganda, counter naik bila lebih besar)
- [ ] Counter awal dari buku agenda lama

### Cetak, tanda tangan, penyerahan
- [ ] Unduh/cetak PDF final dan Word untuk staf (tercatat di log)
- [ ] Tandai sudah ditandatangani → Siap Diambil
- [ ] Penyerahan: catat nama penerima (boleh diwakilkan dengan kode pengajuan) → Selesai

### Dashboard warga
- [ ] Daftar pengajuan dan progres per tahap
- [ ] Catatan perbaikan + kirim ulang
- [ ] Halaman syarat surat publik (tanpa login)

### Jalur offline
- [ ] Operator membuat pengajuan untuk warga tanpa akun

### Arsip dan otomatisasi
- [ ] Buku agenda surat keluar (termasuk surat dibatalkan)
- [ ] Job terjadwal: kedaluwarsa Perlu Perbaikan setelah 7 hari kalender
- [ ] Job terjadwal: hapus berkas pendukung saat pengajuan selesai/ditolak/kedaluwarsa/dibatalkan
- [ ] Job terjadwal: hapus data isian surat 7 hari setelah Selesai
- [ ] Pengaturan desa: profil, kop, logo, jam layanan, pola nomor, mode counter, batas kedaluwarsa, batas pengajuan

### Keamanan
- [ ] Activity log untuk aksi penting
- [ ] Rate limit: login, daftar, pengajuan
- [ ] Halaman kebijakan privasi

## Tahap 2

- [ ] Antrean tanda tangan Kepala Desa/Sekretaris
- [ ] Cetak massal surat berstatus Disetujui
- [ ] Pengingat surat Siap Diambil lebih dari 30 hari
- [ ] Tombol Ajukan Lagi
- [ ] Pengumuman layanan di dashboard warga
- [ ] Unggah template mandiri dengan cek otomatis (hijau/kuning/merah), Duplikat, Kembalikan Versi, Daftar Kode
- [ ] Halaman cek keaslian surat (nomor + tanggal, rate limit)

## Tahap 3

- [ ] Rekap bulanan/tahunan, ekspor Excel/PDF
- [ ] Dashboard statistik (per jenis, per bulan, rata-rata lama proses)
- [ ] Survei kepuasan masyarakat (IKM)
- [ ] Backup otomatis (spatie/laravel-backup)

## Menunggu dari pihak desa

- [ ] Contoh surat asli untuk jenis surat MVP
- [ ] Format nomor resmi, kode klasifikasi, mode counter
- [ ] Nomor urut terakhir di buku agenda lama
- [ ] Penandatangan per jenis surat
- [ ] Hosting (VPS), domain, anggaran, pemeliharaan
- [ ] Dasar hukum (Peraturan Kepala Desa)

---

## Log perubahan

- 2026-11-25 · Checklist dibuat dari rancangan v3.1. Project masih instalasi baru Laravel 13.
