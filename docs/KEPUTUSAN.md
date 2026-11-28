# Catatan Keputusan

Setiap keputusan penting dicatat di sini beserta tanggal dan alasannya.
Keputusan terbaru di paling atas.

## 2026-11-29 · Revisi tampilan & dasbor

| Topik | Keputusan | Alasan |
|---|---|---|
| Portal warga | Mobile-first: menu bawah 4 tab, kolom isian 16px, kartu pilihan | Warga desa mayoritas memakai HP |
| Grafik dasbor | Chart.js: garis (tren 12 bulan, 2 seri biru/oranye putus-putus), batang horizontal (per jenis, satu warna) + tabel | Tren waktu = garis; perbandingan kategori = batang terurut; tabel untuk aksesibilitas |
| Bahasa | Aplikasi dipaksa locale `id` di AppServiceProvider, terjemahan di `lang/id` | Pesan validasi selalu bahasa Indonesia apa pun isi `.env` |
| Kabar ke warga | Tombol WA dengan pesan terisi sesuai status (siap diambil, diserahkan, perbaikan, ditolak) | Tanpa biaya gateway; petugas tetap bisa mengubah pesan |

## 2026-11-28 · Implementasi MVP

| Topik | Keputusan | Alasan |
|---|---|---|
| Panel admin | Blade + Tailwind + Alpine buatan sendiri, bukan Filament | Tanpa ketergantungan paket besar; tampilan seragam dengan portal warga |
| Peran & log | Kolom `role` + middleware, tabel `activity_logs` sendiri | Kebutuhan sederhana, 4 peran tetap |
| Template Word | `DocxTemplate` buatan sendiri, bukan PhpWord | Bisa menyatukan kode isian yang terpecah format Word; tanpa paket tambahan |
| Konversi PDF | LibreOffice dipanggil langsung, tanpa queue | Lebih sederhana untuk desa; tiap konversi memakai profil terpisah agar aman dijalankan bersamaan |
| Pratinjau warga | Gambar PNG halaman 1 + watermark | Tidak bisa diunduh sebagai PDF; surat desa umumnya 1 halaman |
| Ekspor agenda | CSV (dibuka di Excel) | Tanpa paket maatwebsite/excel |
| Data surat setelah selesai | Penolakan/kedaluwarsa/pembatalan juga dihapus 7 hari kemudian | Privasi; buku agenda tetap |

## 2026-11-25 · Rancangan v3.1

| Topik | Keputusan | Alasan |
|---|---|---|
| Verifikasi warga | Online oleh operator, tanpa datang ke kantor | Verifikasi sosial: perangkat desa mengenal warganya |
| Pendaftaran | Nama, NIK, nomor WA, kata sandi; diaktifkan admin | Tanpa biaya OTP; NIK memudahkan pencocokan dengan buku induk |
| OTP dan notifikasi | Tidak ada | Progres cukup dilihat di dashboard; hemat biaya |
| Tanda tangan | Tetap basah, bukan TTE | Mengikuti praktik desa |
| Pengambilan surat | Warga datang sendiri, boleh diwakilkan dengan kode pengajuan | Konsekuensi tanda tangan basah |
| Pemohon | Satu akun per orang, bisa mengajukan untuk orang lain + kolom hubungan | Satu HP sering dipakai satu keluarga |
| Berkas pendukung | Admin memilih per jenis surat; tidak disimpan; tanpa foto KTP/KK | Mengurangi data sensitif |
| Kedaluwarsa | 7 hari kalender, hanya untuk status Perlu Perbaikan | Tanpa notifikasi, warga perlu waktu untuk melihat dashboard |
| Retensi data surat | Data isian dihapus 7 hari setelah Selesai; buku agenda permanen | Privasi; konsekuensinya surat tidak bisa dicetak ulang setelah 7 hari |
| Nomor surat | Dummy sambil menunggu desa; pola dan mode counter di pengaturan | Coding tidak perlu menunggu konfirmasi desa |
| Batas pengajuan | Bawaan tanpa batas, bisa diatur admin | Fleksibel untuk desa |
| Surat tidak diambil | Tidak kedaluwarsa; pengingat setelah 30 hari | Surat sudah bernomor dan ditandatangani |
| Template MVP | Disiapkan developer; unggah mandiri di Tahap 2 | Fitur unggah dengan cek otomatis paling rumit |
| Survei kepuasan (IKM) | Ditunda ke Tahap 3 | Bukan prioritas MVP |
