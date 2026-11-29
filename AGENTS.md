# Sistem Surat Desa Otomatis

Aplikasi web untuk desa: warga mengajukan surat keterangan secara online,
operator memeriksa dan menyetujui, sistem membuat surat dari template Word
dengan nomor otomatis. Tanda tangan dan stempel tetap basah; warga datang
ke kantor desa hanya untuk mengambil surat.

Rancangan lengkap: `docs/Rancangan_Sistem_Surat_Desa_Otomatis_v3.2.docx`
(v3.1 disimpan sebagai riwayat)

## Wajib di setiap sesi

1. Baca `docs/FITUR.md` sebelum mulai bekerja untuk tahu apa yang sudah
   dan belum dikerjakan.
2. Setelah sebuah fitur selesai, perbarui `docs/FITUR.md`:
   - ubah `[ ]` menjadi `[~]` saat mulai dikerjakan,
   - ubah menjadi `[x]` hanya jika fitur sudah berjalan dan teruji
     (lihat "Definisi selesai" di FITUR.md),
   - tambahkan satu baris di bagian "Log perubahan" (tanggal + ringkasan).
3. Jika ada keputusan baru atau perubahan rancangan, catat di
   `docs/KEPUTUSAN.md`, lalu sesuaikan FITUR.md bila perlu.
4. Jangan mencentang fitur yang belum diuji. Jika hanya sebagian jalan,
   biarkan `[~]` dan tulis catatan singkat di bawah item tersebut.

## Stack

- Laravel 13, PHP 8.3+, MySQL/MariaDB (SQLite untuk test)
- Ekstensi PHP: **gd wajib** (foto profil, logo, watermark pratinjau; diwajibkan di composer.json),
  **exif dianjurkan** (memutar foto HP). Di Windows aktifkan `extension=gd` dan `extension=exif`
  di php.ini (`php --ini` menunjukkan lokasinya). Dicek juga di halaman Status sistem
- Panel petugas dan portal warga: Blade + Tailwind CSS 4 + Alpine.js (tanpa Filament)
- Template surat: `App\Services\DocxTemplate` (pengisi kode isian `{{nama}}` buatan
  sendiri berbasis ZipArchive + DOM, menyatukan kode yang terpecah oleh format Word)
- PDF & pratinjau: LibreOffice headless dipanggil langsung (`App\Services\DocumentRenderer`),
  lokasi diatur `LIBREOFFICE_PATH` di `.env`. Pratinjau warga = PNG halaman 1 + watermark
- Peran: kolom `role` + middleware `role:` (tanpa spatie/permission)
- Log aktivitas: tabel `activity_logs` + `App\Services\ActivityLogger`
- Ekspor buku agenda: CSV (bisa dibuka Excel)
- Grafik dasbor: batang CSS biasa (tanpa pustaka grafik), mengikuti mockup
- Tampilan: setiap halaman mengikuti artboard mockup kanvas Design; layout warga `x-layouts.warga` (HP), petugas `x-layouts.staff` (sidebar). Animasi memakai kelas dari mockup di `resources/css/app.css`
- Bahasa: `lang/id` + locale dipaksa `id`; pesan validasi browser diterjemahkan di `resources/js/app.js`
- Cek LibreOffice: `php artisan suratdesa:cek-libreoffice`
- Tugas terjadwal: `php artisan suratdesa:perawatan` (dijadwalkan tiap jam)
- Testing: Pest 4 (`tests/Feature`, `tests/Unit`). Test pratinjau/PDF dilewati (skip) bila LibreOffice tidak ditemukan; test lain tidak boleh bergantung pada LibreOffice

## Struktur penting

- `app/Services/RequestWorkflow.php` — semua perpindahan status pengajuan
- `app/Services/LetterNumberService.php` — penomoran (pola & mode counter dari pengaturan)
- `app/Services/RetentionService.php` — kedaluwarsa, hapus berkas, hapus data
- `app/Services/TemplateService.php` + `PlaceholderCatalog.php` — unggah & cek template
- `app/Models/Setting.php` — pengaturan desa (nilai bawaan di `Setting::DEFAULTS`)
- `database/seeders/templates/*.docx` — 6 template contoh
- `routes/web.php` — publik, warga (`/beranda`, `/ajukan`), petugas (`/admin`)

## Aturan bisnis penting (jangan dilanggar)

- **Peran:** Admin, Operator, Kepala Desa/Sekretaris, Warga.
- **Akun warga:** daftar dengan nama, NIK, nomor WhatsApp, kata sandi,
  centang persetujuan privasi. Status awal `Menunggu Aktivasi`; diaktifkan
  admin/operator. Tanpa OTP, tanpa email. Login = nomor WA + kata sandi.
- **Satu NIK satu akun.** NIK dienkripsi (cast `encrypted`) + kolom
  `nik_hash` untuk cek keunikan. Nama disimpan biasa (bisa dicari).
  NIK tampil tersamar di panel staf; lihat penuh tercatat di log.
- **Nomor WA** disimpan format seragam `628…`.
- **Pengajuan** bisa untuk diri sendiri atau orang lain, wajib kolom
  hubungan dengan pemohon.
- **Status:** Diajukan → Disetujui → Menunggu TTD → Siap Diambil → Selesai.
  Cabang: Perlu Perbaikan, Ditolak, Kedaluwarsa, Dibatalkan.
  Setiap perpindahan status dicatat di `request_status_histories`.
- **Kedaluwarsa** hanya untuk status Perlu Perbaikan: 7 hari kalender
  (bisa diatur 3–7 di pengaturan).
- **Nomor surat** diberikan saat disetujui, diambil dalam transaksi dengan
  `lockForUpdate`. Pola nomor dan mode counter (satu/per jenis) diatur di
  pengaturan. Sementara pakai dummy `{kode}/{urut}/DESA-DEMO/{bulan_romawi}/{tahun}`.
  Nomor yang dibatalkan tidak dipakai ulang.
- **Berkas pendukung** hanya untuk jenis surat yang diset "perlu berkas".
  Tidak disimpan untuk dipakai ulang; dihapus otomatis saat pengajuan
  Selesai/Ditolak/Kedaluwarsa/Dibatalkan. Tidak meminta foto KTP/KK.
- **Data isian surat final** dihapus 7 hari setelah Selesai; buku agenda
  (nomor, jenis, tanggal, nama) permanen.
- **Warga** hanya melihat pratinjau berwatermark "DRAFT – BELUM SAH";
  tidak bisa mengunduh PDF. PDF final tidak disimpan permanen.
- **Tidak ada notifikasi otomatis.** Progres dilihat di dashboard warga.
  Tombol "Hubungi via WA" memakai tautan `wa.me` (bukan gateway).
- Batas pengajuan per akun per hari: bawaan tanpa batas, bisa diatur admin.

## Konvensi kode

- Nama class, tabel, kolom, dan variabel dalam bahasa Inggris
  (`letter_requests`, `LetterRequest`). Teks antarmuka dalam bahasa
  Indonesia yang sederhana.
- Status memakai PHP enum (`app/Enums`), bukan string lepas.
- Logika bisnis di Service/Action class (`app/Services`), bukan di
  controller.
- Setiap fitur disertai test Pest (Feature test minimal untuk alur utama).
- Timezone `Asia/Jakarta`, locale `id`.
- Jalankan `vendor/bin/pint` sebelum menyelesaikan pekerjaan.
- Portal warga mobile-first: uji di lebar 390px; kolom isian minimal 16px agar HP tidak zoom.
- Jangan pakai atribut Alpine `@error=` di Blade (bentrok dengan direktif `@error`); pakai `x-on:error`.

## Perintah umum

```
composer dev          # server + queue + vite
php artisan migrate --seed            # buat tabel + data awal
php artisan suratdesa:perawatan       # jalankan tugas terjadwal manual
php artisan schedule:work             # jalankan penjadwal saat development
php artisan test      # jalankan test
vendor/bin/pint       # rapikan kode
```
