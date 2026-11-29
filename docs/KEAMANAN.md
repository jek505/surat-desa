# Keamanan: Kunci Enkripsi dan Data Pribadi

Dokumen ini wajib dibaca sebelum aplikasi dipasang di server desa.

## 1. Dua kunci yang menjaga data warga

| Kunci (di `.env`) | Melindungi | Bila hilang |
|---|---|---|
| `APP_KEY` | Enkripsi NIK (`users`, `saved_persons`) dan data isian surat (`letter_requests.data`), sesi, cookie | **Semua NIK dan data surat tidak bisa dibuka lagi.** Backup database tidak menolong tanpa kunci ini. |
| `NIK_HASH_KEY` | Hash NIK untuk aturan *satu NIK satu akun* | Cek keunikan NIK tidak cocok lagi; hitung ulang dengan `suratdesa:hash-ulang-nik` |

`NIK_HASH_KEY` sengaja dipisah dari `APP_KEY`. Sebelumnya hash NIK memakai
`APP_KEY`, sehingga mengganti `APP_KEY` diam-diam merusak aturan satu NIK satu
akun. Bila `NIK_HASH_KEY` kosong, aplikasi masih memakai `APP_KEY` (perilaku
lama) dan halaman **Status sistem** menampilkan peringatan.

### Membuat kunci

```
php artisan key:generate                                     # APP_KEY
php -r "echo 'base64:'.base64_encode(random_bytes(32));"      # NIK_HASH_KEY
```

### Menyimpan salinan kunci

- Simpan `APP_KEY` dan `NIK_HASH_KEY` di **luar server**: pengelola kata sandi
  milik desa, atau dicetak dan disimpan di lemari terkunci kantor desa.
- Jangan simpan di grup WhatsApp, email biasa, atau repositori Git.
- Catat siapa yang memegang salinan.

## 2. Prosedur

### Mengisi NIK_HASH_KEY pada aplikasi yang sudah berisi data

1. Isi `NIK_HASH_KEY` di `.env`.
2. `php artisan config:clear`
3. `php artisan suratdesa:hash-ulang-nik`
4. Buka **Status sistem**: kartu *Kunci enkripsi* harus hijau.

### Mengganti APP_KEY (misalnya karena diduga bocor)

1. Backup database.
2. Pindahkan `APP_KEY` lama ke `APP_PREVIOUS_KEYS=` di `.env`.
3. Isi `APP_KEY` dengan kunci baru.
4. `php artisan config:clear`
5. `php artisan suratdesa:enkripsi-ulang` (membuka data dengan kunci lama, mengunci ulang dengan kunci baru).
6. Periksa beberapa pengajuan dan akun warga: NIK harus tampil normal.
7. Hapus `APP_PREVIOUS_KEYS` dari `.env`, lalu `php artisan config:clear`.
8. Semua orang akan keluar dari sesinya dan perlu masuk ulang.

### Mengganti NIK_HASH_KEY

1. Ganti nilai di `.env`, `php artisan config:clear`.
2. `php artisan suratdesa:hash-ulang-nik`.

## 3. Bila terjadi kebocoran data

UU Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi mewajibkan
pemberitahuan tertulis kepada warga yang terdampak **paling lambat 3 × 24 jam**
setelah kebocoran diketahui.

1. Catat waktu kebocoran diketahui dan siapa yang menemukan.
2. Hentikan sumbernya (ganti kata sandi akun yang bocor, matikan akses yang tidak sah).
3. Bila `APP_KEY` mungkin ikut bocor: jalankan prosedur *Mengganti APP_KEY*.
4. Periksa **Log aktivitas** untuk melihat data apa yang dibuka.
5. Beri tahu warga terdampak (data apa yang bocor, kapan, apa yang perlu mereka lakukan).
6. Laporkan kepada pimpinan desa dan catat kejadiannya.

## 4. Hal yang sudah dijaga aplikasi

- NIK terenkripsi dan tampil tersamar; melihat NIK penuh tercatat di log.
- Cek keaslian surat hanya menampilkan nama tersamar (`A**** S********`).
- Berkas pendukung dan data isian surat dihapus otomatis sesuai masa simpan.
- Logo desa yang diunggah disimpan ulang lewat GD sehingga metadata dan isi tersembunyi terbuang.
- Reset kata sandi dan ganti nomor WA oleh petugas mensyaratkan 6 digit terakhir NIK dari warga, dikunci 30 menit setelah 3 kali salah.
- Kata sandi sementara kedaluwarsa 24 jam; mengganti sandi/nomor WA memutus sesi lain.
- Foto profil disimpan ulang (tanpa EXIF/GPS), di storage privat, hanya untuk pemilik, admin, operator.
- Warga dapat mengunduh dan menghapus datanya sendiri (UU 27/2022).
- Rencana verifikasi dua langkah untuk staf: `docs/RENCANA-TOTP.md`.

### SOP petugas: warga lupa kata sandi / ganti nomor

1. Pastikan yang menghubungi memakai nomor WA yang terdaftar, atau datang ke kantor membawa KTP.
2. Minta warga **menyebutkan** 6 digit terakhir NIK. Jangan membacakan atau memberi petunjuk.
3. Bila 3 kali salah, akun terkunci 30 menit: jangan dicoba ulang, minta warga datang ke kantor.
4. Kirim kata sandi sementara hanya ke nomor WA yang terdaftar (tombol di layar), bukan ke nomor lain.
5. Ganti nomor WA sebaiknya hanya bila warga datang langsung dengan KTP.
