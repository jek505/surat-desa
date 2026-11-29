# Rencana: Verifikasi Dua Langkah (TOTP) untuk Akun Staf

Status: **RENCANA — belum diputuskan, belum dikerjakan.**
Dibuat 2026-11-29 untuk bahan diskusi tim. Setelah diputuskan, catat
hasilnya di `docs/KEPUTUSAN.md` dan ubah item di `docs/FITUR.md`.

---

## 1. Masalah yang diselesaikan

Akun staf, terutama **admin**, bisa:

- mengganti template surat dan pejabat penandatangan,
- mengubah pola nomor dan penghitung surat,
- mereset kata sandi warga dan melihat NIK penuh.

Kalau kata sandi admin bocor (ditebak, dicatat di kertas, phishing,
dipakai juga di situs lain), penyerang bisa menerbitkan surat yang
tampak resmi atau membuka data pribadi warga. Rate limit login tidak
menolong bila kata sandinya memang sudah diketahui.

TOTP (Time-based One-Time Password, RFC 6238) menambah langkah kedua:
kode 6 angka dari aplikasi autentikator di HP yang berganti tiap 30 detik.

**Kenapa ini tidak bertentangan dengan keputusan "tanpa OTP"
(KEPUTUSAN 2026-11-25):** keputusan itu untuk **warga**, dengan alasan
biaya SMS/WhatsApp. TOTP tidak mengirim apa pun — kode dibuat di HP
staf sendiri, gratis, tanpa gateway, dan tetap jalan tanpa sinyal.

## 2. Ruang lingkup

| Peran | Usulan | Alasan |
|---|---|---|
| Admin | **Wajib** | Hak paling besar |
| Operator | Opsional, didorong | Melihat NIK penuh dan memproses surat |
| Kepala Desa / Sekretaris | Opsional | Hak terbatas (tandai TTD) |
| Warga | **Tidak** | Tetap sesuai keputusan tanpa OTP |

> Dibahas: apakah operator juga wajib?

## 3. Alur pengguna

### 3.1 Mengaktifkan (sekali)

1. Staf membuka **Akun saya › Verifikasi dua langkah**.
2. Sistem membuat rahasia acak dan menampilkan **kode QR** + rahasia
   dalam teks (untuk diketik manual bila kamera bermasalah).
3. Staf memindai dengan aplikasi autentikator (Google Authenticator,
   Microsoft Authenticator, Aegis, 2FAS — apa pun yang mendukung TOTP).
4. Staf mengetik kode 6 angka untuk **konfirmasi**. Rahasia baru aktif
   setelah kode pertama benar (mencegah aktivasi setengah jadi).
5. Sistem menampilkan **8 kode cadangan** sekali pakai. Staf diminta
   mencetak atau menyalinnya. Kode ini tidak ditampilkan lagi.

### 3.2 Masuk

1. Nomor WA + kata sandi seperti biasa.
2. Bila TOTP aktif → halaman **"Masukkan kode dari aplikasi"**.
3. Kode benar → masuk. Session diberi tanda `2fa_passed`.
4. Pilihan "Gunakan kode cadangan" untuk HP hilang/rusak.

Admin yang **belum** mengaktifkan TOTP diarahkan ke halaman aktivasi
setiap kali masuk dan tidak bisa membuka panel sebelum selesai
(mirip `password.changed` yang sudah ada).

### 3.3 HP hilang atau ganti HP

| Situasi | Jalan keluar |
|---|---|
| Masih punya kode cadangan | Masuk dengan kode cadangan, lalu atur ulang TOTP |
| Operator/Kades kehilangan akses | **Admin** menonaktifkan TOTP akun itu (dicatat di log) |
| Satu-satunya admin kehilangan akses | Perintah server: `php artisan suratdesa:reset-2fa {nomor_wa}` (butuh akses SSH ke server, dicatat di log) |

> Dibahas: minimal berapa admin aktif? Disarankan **2 admin** supaya
> tidak bergantung pada perintah server.

## 4. Rancangan teknis

### 4.1 Kolom baru di `users`

| Kolom | Tipe | Catatan |
|---|---|---|
| `two_factor_secret` | text, null | Cast `encrypted` (seperti NIK) |
| `two_factor_recovery_codes` | text, null | Cast `encrypted:array`, isinya **hash** kode, bukan kode asli |
| `two_factor_confirmed_at` | timestamp, null | Null = belum aktif |
| `two_factor_last_step` | unsignedBigInteger, null | Mencegah kode yang sama dipakai dua kali |

### 4.2 Komponen

- `App\Services\TwoFactorService` — buat rahasia, URI `otpauth://`,
  verifikasi kode, buat dan pakai kode cadangan.
- Middleware `two-factor` — menahan staf yang belum lolos langkah kedua.
- Controller: aktivasi, konfirmasi, tantangan saat masuk, nonaktifkan
  (oleh admin), buat ulang kode cadangan.
- Perintah artisan `suratdesa:reset-2fa`.
- Halaman: aktivasi (QR + kode), tantangan masuk, daftar kode cadangan.
  Ikuti desain mockup (tema hijau, kode dalam Courier Prime).

### 4.3 Aturan keamanan

- **Jendela waktu:** terima kode langkah sekarang ±1 (±30 detik)
  untuk toleransi jam HP yang sedikit meleset. Jangan lebih lebar.
- **Anti pakai ulang:** simpan langkah waktu terakhir yang dipakai;
  tolak kode dari langkah yang sama atau lebih lama.
- **Rate limit:** 5 percobaan per menit per akun pada halaman kode.
- **Kode cadangan:** 8 buah, acak (mis. `XXXX-XXXX`), disimpan sebagai
  hash, dihapus setelah dipakai. Peringatan bila tersisa ≤ 2.
- **Log:** aktifkan, nonaktifkan, gagal kode, pakai kode cadangan,
  reset oleh admin / perintah server — semua ke `activity_logs`.
- **Jam server:** wajib sinkron NTP. Jam server meleset = semua kode ditolak.
- **Rahasia ikut `APP_KEY`:** sama seperti NIK. `APP_KEY` hilang =
  semua staf harus mengaktifkan ulang. Masuk prosedur di `docs/KEAMANAN.md`.

### 4.4 Pilihan implementasi

| Opsi | Kelebihan | Kekurangan |
|---|---|---|
| **A. Paket `pragmarx/google2fa`** + pembuat QR (mis. `bacon/bacon-qr-code`) | Matang, banyak dipakai, sedikit kode | Menambah 2 paket; menyimpang dari keputusan "tanpa paket tambahan" sehingga perlu dicatat |
| **B. Tulis sendiri** (HMAC-SHA1 RFC 6238 ±60 baris) + QR dari paket kecil | Tanpa paket untuk logika inti, sesuai gaya project | Kode kriptografi sendiri berisiko salah; wajib diuji dengan vektor uji RFC 6238 |
| **C. Laravel Fortify** | 2FA lengkap bawaan | Membawa seluruh alur login sendiri; bentrok dengan login nomor WA buatan sendiri. **Tidak disarankan** |

**Usulan awal: Opsi A**, karena kesalahan kecil di kode kriptografi
buatan sendiri sulit terdeteksi. Cek kompatibilitas versi paket dengan
Laravel 13 / PHP 8.3 sebelum dipasang.

> Dibahas: A atau B? QR dibuat di server (paket) atau di browser (JS)?

## 5. Pengujian (Pest)

- Aktivasi: rahasia baru tidak aktif sebelum dikonfirmasi.
- Kode benar diterima; kode dari langkah ±2 ditolak (pakai waktu tiruan).
- Kode yang sama ditolak bila dipakai dua kali.
- Kode cadangan hanya bisa dipakai sekali.
- Admin tanpa TOTP tidak bisa membuka route `/admin`.
- Rate limit setelah 5 percobaan gagal.
- Warga tidak pernah diminta kode.
- Opsi B: lolos vektor uji resmi RFC 6238 (lampiran B RFC).

## 6. Perkiraan pekerjaan

| Bagian | Perkiraan |
|---|---|
| Migrasi + service + middleware | 0,5 hari |
| Halaman aktivasi, tantangan, kode cadangan | 1 hari |
| Reset oleh admin + perintah artisan + log | 0,5 hari |
| Test Pest + uji manual dengan 2 aplikasi autentikator | 0,5–1 hari |
| **Total** | **± 2,5–3 hari kerja** |

## 7. Pertanyaan untuk diskusi

1. Operator wajib TOTP atau opsional?
2. Opsi implementasi A (paket) atau B (tulis sendiri)?
3. Berapa admin minimal? Siapa saja?
4. Di mana kode cadangan disimpan oleh desa (dicetak dan disimpan di lemari kantor?)
5. Dikerjakan sebelum aplikasi dipakai desa, atau setelah peluncuran?
