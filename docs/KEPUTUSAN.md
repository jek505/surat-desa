# Catatan Keputusan

Setiap keputusan penting dicatat di sini beserta tanggal dan alasannya.
Keputusan terbaru di paling atas.

## 2026-12-01 · Penandatangan ke-2, pratinjau sesuai template, hapus jenis/versi surat, dan pagination

| Topik | Keputusan | Alasan |
|---|---|---|
| Dua penandatangan | `letter_types` menambah `second_signatory_id` (opsional, harus berbeda dari `signatory_id`), `letters` menyimpan `second_signatory_name` & `second_signatory_title`, dan template mendukung kode `{{nama_penandatangan_2}}` serta `{{jabatan_penandatangan_2}}` | Sebagian surat desa memerlukan tanda tangan 2 pejabat (misalnya Kepala Desa dan Sekretaris Desa / Camat) tanpa memaksa penandatangan kedua untuk semua jenis surat |
| Pratinjau sesuai template | `DocxTemplate::previewBlocks()` membaca struktur paragraf dan tabel dari file `.docx` aktif lalu merendernya langsung di `x-surat-draf` (baik di langkah pratinjau formulir via Alpine maupun di detail pengajuan warga via server), tetap berwatermark "DRAFT – BELUM SAH" | Pratinjau ringkas sebelumnya memakai teks baku sehingga tidak mencerminkan isi template surat yang sebenarnya, terutama saat LibreOffice tidak terpasang |
| Hapus jenis & versi surat | Admin dapat menghapus jenis surat yang belum pernah dipakai pengajuan/agenda (`DELETE /admin/jenis-surat/{letterType}`), serta menghapus versi template nonaktif di Riwayat versi (`DELETE /admin/template/{version}`) | Jenis surat yang salah buat/duplikat atau versi template lama perlu bisa dibersihkan; jenis surat yang sudah dipakai tetap ditolak agar riwayat dan buku agenda aman |
| Pagination daftar | Ditambahkan pada Jenis surat & template (12), Riwayat versi (10), Antrean TTD & Siap diambil (20, parameter halaman terpisah), Penandatangan (20), Akun staf (20), Pilih jenis surat warga (12), dan Keluarga (15) | Daftar yang terus bertambah tetap ringan dan konsisten dengan halaman daftar lainnya |

## 2026-11-30 · Survei kepuasan masyarakat (IKM)

| Topik | Keputusan | Alasan |
|---|---|---|
| Bentuk survei | Satu pertanyaan "Bagaimana pelayanan kami?" dengan 1–5 bintang + kolom saran opsional (maks. 1.000 karakter) | Warga desa lebih mau mengisi bila singkat. Kuesioner 9 unsur Permenpan-RB bisa ditambahkan nanti bila desa diminta melapor resmi |
| Kapan bisa diisi | Hanya pemilik akun, hanya untuk surat berstatus Selesai, sekali per surat | Penilaian diberikan setelah layanan benar-benar tuntas; tidak bisa diisi berulang untuk menaikkan nilai |
| Cara hitung | Nilai IKM = rata-rata bintang × 20 (skala 0–100). Mutu mengikuti Permenpan-RB 14/2017: A ≥ 88,31; B ≥ 76,61; C ≥ 65,00; D di bawahnya | Memakai rentang mutu resmi supaya hasilnya bisa dibandingkan dengan laporan pelayanan publik lain |
| Siapa yang melihat | Admin, operator, dan Kepala Desa (menu "Survei kepuasan"); bisa per bulan atau per tahun | Hasil survei bahan evaluasi pelayanan seluruh aparat |
| Data survei | Disimpan terpisah dari data isian surat, tidak ikut dihapus retensi 7 hari (kecuali pengajuannya dihapus). Nama warga tidak ditampilkan di daftar saran | Statistik kepuasan perlu bertahan lama; saran ditampilkan tanpa nama agar warga jujur |

## 2026-11-29 · Tanda tangan setelah cetak, dan cetak ulang

| Topik | Keputusan | Alasan |
|---|---|---|
| Urutan cetak → tanda tangan | "Tandai sudah ditandatangani" hanya untuk surat berstatus Menunggu TTD (sudah dicetak). Surat Disetujui yang belum dicetak ditolak dengan pesan "belum dicetak", baik dari detail pengajuan maupun antrean TTD (Kepala Desa dan operator) | Tanda tangan basah dilakukan di kertas, jadi tidak mungkin terjadi sebelum surat dicetak. Sebelumnya sistem mengisi `printed_at` otomatis saat ditandai, sehingga log mencatat cetak yang tidak pernah terjadi dan surat bisa "siap diambil" tanpa ada kertasnya |
| Antrean TTD | Surat Disetujui tetap tampil dengan lencana "Belum dicetak" (operator) atau sebagai catatan jumlah (Kepala Desa), tetapi tidak bisa dicentang untuk ditandai. Bila pilihan campuran, yang belum dicetak dilewati dan disebut jumlahnya | Petugas tetap melihat pekerjaan yang tertunda tanpa bisa melompati tahap cetak |
| Cetak ulang | Tombol "Cetak ulang" (PDF bila LibreOffice ada, Word selalu) untuk status Siap diambil dan Selesai, hanya admin/operator, selama surat belum dibatalkan dan data isian belum dihapus retensi. Setiap unduhan tercatat di log dengan keterangan "cetak ulang" | Kertas bisa rusak atau hilang sebelum diserahkan. Status dan nomor surat tidak berubah; tanda tangan pada cetakan ulang tetap harus dibubuhkan lagi di kertas. Setelah retensi 7 hari, cetak ulang tidak mungkin (keputusan retensi tetap) |

## 2026-11-29 · Logo di kop surat

| Topik | Keputusan | Alasan |
|---|---|---|
| Logo dari Pengaturan desa | Hanya dipakai di web (kepala halaman, panel petugas, ikon tab), tidak disisipkan otomatis ke surat | (1) Format kop naskah dinas desa diatur Peraturan Bupati masing-masing kabupaten; gambar yang wajib di kop (lambang daerah atau lainnya) belum pasti sama dengan logo yang diunggah untuk web. Contoh surat asli dari desa juga belum diterima. (2) `DocxTemplate` hanya mengganti teks; menyisipkan gambar lewat kode isian butuh menambah berkas media, relasi, tipe konten, dan elemen gambar dengan ukuran di XML Word, lalu diuji ke PDF lewat LibreOffice yang belum terpasang di laptop |
| Cara sementara | Admin menempel lambang langsung di template Word lalu mengunggahnya | `DocxTemplate` menyalin seluruh isi .docx dan hanya menulis ulang teks, jadi gambar di template ikut ke surat. Kop tetap persis seperti format resmi desa |
| Kapan dikerjakan | Setelah contoh surat resmi dan aturan kop dari desa diterima, dan LibreOffice terpasang untuk pengujian | Menghindari kop yang tidak sesuai aturan tercetak di surat resmi |

## 2026-11-29 · Panel petugas mengikuti mockup

| Topik | Keputusan | Alasan |
|---|---|---|
| Dasbor per peran | Operator melihat "Pekerjaan hari ini" (tab Perlu diperiksa / Akun baru / Menunggu tanda tangan / Siap diambil); admin dan Kepala Desa melihat dasbor ringkasan | Mockup punya dua dasbor; operator butuh daftar kerja, admin butuh gambaran |
| Grafik | Batang CSS (tinggi dihitung server), Chart.js dihapus | Sesuai mockup, lebih ringan, tanpa JavaScript tambahan; tetap punya label teks untuk pembaca layar |
| Cetak sekaligus | Antrean TTD membuat satu ZIP berisi PDF (bila LibreOffice ada) atau Word per surat; status jadi Menunggu TTD | Mockup "Cetak 2 surat". Menggabung PDF butuh pustaka tambahan; ZIP cukup untuk dicetak |
| Serah terima | Kolom "Hubungan" opsional, digabung ke nama penerima: "Ani (istri pemohon)" | Tidak perlu kolom database baru; buku agenda tetap terbaca |
| Datang langsung | Halaman satu layar (daftar jenis surat di kiri). Tombol "Simpan dan setujui" langsung memberi nomor. Nomor WA kontak disimpan di data isian terenkripsi (ikut terhapus saat masa simpan habis) dan dipakai untuk tombol Kabari | Warga tanpa akun tetap bisa dikabari; tanpa migrasi; data pribadi ikut aturan retensi |
| Centang KTP (datang langsung) | Wajib dicentang di browser, tidak dicatat server | Pengingat prosedur; server tidak bisa membuktikan pengecekan fisik |
| Catat surat manual | Nomor lengkap disusun otomatis dari pola + nomor urut + tanggal; bisa diketik sendiri bila kertasnya berbeda. Alasan dicatat di log | Mockup menampilkan nomor hasil; mengurangi salah ketik |
| Reset sandi warga | Hasil (sandi sementara) tampil di kartu reset, bukan di pita atas | Sesuai mockup; tetap hanya tampil sekali |
| Status sistem untuk operator | Pita peringatan di dasbor operator tanpa tautan (halaman Status sistem khusus admin): "Beri tahu admin." | Hak akses tidak berubah |
| Ganti salah ketik di template | Tidak ada tombol "Ganti jadi ..." (mockup). Saran ditampilkan; admin memperbaiki di Word lalu unggah ulang | Mengubah isi .docx otomatis berisiko merusak format; perlu pengujian tersendiri |

## 2026-11-29 · Alur pengajuan warga mengikuti mockup

| Topik | Keputusan | Alasan |
|---|---|---|
| Langkah pratinjau | Setelah isi data, warga melihat pratinjau ringkas (kop, judul, isian, watermark "DRAFT – BELUM SAH") sebelum menekan Kirim. Dibuat di browser dari isian, tanpa LibreOffice | Mockup meminta "Lanjut: lihat pratinjau". Pratinjau gambar asli butuh LibreOffice dan pengajuan tersimpan; pratinjau ringkas selalu bisa, tetap jujur sebagai draf |
| Pratinjau di detail | Pratinjau ringkas selalu tampil; tombol pratinjau surat asli (gambar bertanda air) hanya muncul bila LibreOffice tersedia | Laptop pengembang/desa belum tentu punya LibreOffice; halaman tidak boleh kosong |
| Draf di HP | Hanya kolom surat, keperluan, dan keterangan yang disimpan di `localStorage` (kunci per akun + jenis surat), dihapus saat dikirim. Data diri (NIK dll.) tidak disimpan di browser | Mockup "Isian tersimpan otomatis di HP ini". HP warga sering dipakai bersama; NIK tidak boleh tertinggal di penyimpanan browser |
| Data diri "Saya sendiri" | Diambil dari data diri tersimpan (atau nama + NIK akun); kolom terbuka otomatis bila belum lengkap; setiap kiriman memperbarui data diri tersimpan | Warga cukup melengkapi sekali |
| Orang lain | Pilih dari Data keluarga atau "+ Orang baru" (hubungan + data + centang izin). Memakai orang tersimpan tidak memperbarui waktu izin | Izin harus berasal dari tindakan sadar, bukan efek samping |
| Unggah berkas | Teks "Siap dikirim · 412 KB", bukan "Terunggah" | Berkas baru dikirim saat formulir dikirim; label mockup akan menyesatkan |
| Hapus data keluarga | Dipindah dari daftar ke halaman ubah, dengan konfirmasi dalam halaman | Daftar mockup hanya punya tombol ubah; mencegah salah ketuk |
| Tampilan nomor WA | `0812-3456-7890` | Sesuai mockup dan mudah didiktekan |

## 2026-11-29 · Cara memastikan tampilan sesuai mockup

| Topik | Keputusan | Alasan |
|---|---|---|
| Pemeriksaan desain | Setiap halaman dibandingkan berdampingan: artboard kanvas dirender (perender kecil untuk format `.dc.html`) dan dipotret pada ukuran yang sama dengan halaman aplikasi | Sebelumnya mockup hanya dibaca sebagai teks lalu halaman lama dipoles; perbedaan besar (halaman privasi lama, syarat tanpa daftar isi, masuk/daftar tanpa pita, 404 bawaan Laravel) lolos tanpa terlihat |
| Lebar konten | `max-w-[1248px]` + padding 24 px = konten 1.200 px | Artboard memakai `max-width: 1200px` dengan box-sizing bawaan (padding di luar); Tailwind memasukkan padding ke dalam, sehingga kartu jenis surat menjadi 3 kolom, bukan 4 |
| Kolom nomor WA | Berawalan `+62` seperti mockup; server tetap menerima 08…, 8…, 62…, +62… | Sesuai rancangan dan mengurangi salah ketik |

## 2026-11-29 · Unggah foto profil dan logo dengan pengaturan letak

| Topik | Keputusan | Alasan |
|---|---|---|
| Pemotongan | Browser hanya mengirim posisi potongan (`crop[x]`, `crop[y]`, `crop[size]`); server yang memotong dan menyimpan ulang lewat GD (`App\Support\ImageCrop`) | Hasil tidak bergantung pada browser; metadata dan isi tersembunyi tetap terbuang; posisi di luar batas dibatasi server |
| Perkecil di browser | Gambar diperkecil ke sisi terpanjang 1.600 px sebelum diunggah (logo tetap PNG agar transparan) | Foto HP 3–6 MB melebihi `upload_max_filesize` bawaan PHP Windows (2 MB) dan boros kuota internet desa |
| Bentuk logo | Disimpan persegi (maks. 512 px) dan boleh diperkecil sehingga ada ruang transparan | Logo selalu tampil di dalam lingkaran; logo lebar tidak terpotong |
| Cache logo | URL logo memakai versi `?v=` dari logo, nama desa, dan warna | Sebelumnya logo baru tidak langsung terlihat karena browser menyimpan cache gambar lama |
| Hapus | Konfirmasi di dalam halaman (bukan dialog browser) dengan penjelasan akibatnya | Lebih jelas dan tidak bisa terlewat karena salah ketuk |
| Aksesibilitas | Bingkai dapat diatur dengan keyboard (panah untuk menggeser, +/− untuk memperbesar) | Tidak semua pengguna memakai layar sentuh atau mouse |

## 2026-11-29 · Ketergantungan lingkungan (GD, LibreOffice)

| Topik | Keputusan | Alasan |
|---|---|---|
| Ekstensi GD | Diwajibkan di `composer.json` (`ext-gd`); layanan gambar memanggil `Gd::ensure()` dan Status sistem memeriksanya | Tanpa GD, fitur foto/logo/pratinjau error 500 dan baru ketahuan saat dipakai. Lebih baik `composer install` langsung menolak dengan pesan jelas |
| Watermark pratinjau | Bila gagal diberi watermark, pratinjau **tidak** ditampilkan (sebelumnya dilewati diam-diam) | PNG tanpa "DRAFT – BELUM SAH" bisa di-screenshot dan dipakai sebagai surat palsu |
| Test yang butuh LibreOffice | Dilewati (skip) dengan alasan bila LibreOffice tidak ditemukan; alur lengkap diuji lewat unduhan Word | Hasil test harus mencerminkan kode, bukan apakah laptop sudah memasang program luar. Test PDF tetap berjalan di mesin yang punya LibreOffice |

## 2026-11-29 · Rancangan v3.2

| Topik | Keputusan | Alasan |
|---|---|---|
| Dokumen rancangan | `docs/Rancangan_Sistem_Surat_Desa_Otomatis_v3.2.docx` menggantikan v3.1 (v3.1 tetap disimpan) | v3.1 masih menyebut Filament, PhpWord, paket spatie, dan reset sandi tanpa verifikasi, yang tidak sesuai lagi dengan aplikasi |

## 2026-11-29 · Desain ulang halaman warga & petugas (selesai)

| Topik | Keputusan | Alasan |
|---|---|---|
| Beranda warga | Kartu "Siap diambil" paling atas dengan kode besar + tombol Salin; pengajuan perlu perbaikan berlatar kuning dan langsung membuka form perbaikan; riwayat dipisah | Warga datang ke beranda untuk satu hal: tahu apa yang harus dilakukan berikutnya |
| Antrean TTD | Kartu bercentang (bukan tabel) + tombol tetap di bawah layar yang menyebut jumlah terpilih | Kepala Desa menandai dari HP; tabel lebar tidak terbaca di layar 390 px |
| Tombol WhatsApp | Hijau `#1A7F45` (kontras 5,04:1) menggantikan `#25D366` (1,98:1) | Warna resmi WhatsApp terlalu terang untuk teks putih (WCAG AA butuh 4,5:1) |
| Kata sandi | Tombol tampilkan/sembunyikan di semua kolom sandi; daftar akun menampilkan penghitung NIK `n/16` dan indikator kekuatan sandi | Mengurangi salah ketik di HP, penyebab utama gagal daftar |
| Pagination | Tampilan sendiri (`resources/views/vendor/pagination/tailwind.blade.php`) | Bawaan Laravel memakai palet abu-abu dan mode gelap yang tidak sesuai desain |
| Detail pengajuan petugas | Foto profil pemohon tampil di samping nama | Membantu mencocokkan orang saat penyerahan surat |

## 2026-11-29 · Pemulihan akun, foto profil, hak data pribadi

| Topik | Keputusan | Alasan |
|---|---|---|
| Reset kata sandi | Petugas wajib memasukkan 6 digit terakhir NIK yang **disebutkan warga**; 3 kali salah = pemulihan akun itu dikunci 30 menit, tiap kegagalan dicatat. Kata sandi sementara berlaku 24 jam, wajib diganti, semua sesi lama diakhiri | Mencegah pengambilalihan akun lewat telepon/WA dengan mengaku sebagai warga. Kunci per akun (bukan per petugas) supaya penyerang tidak bisa mencoba lewat beberapa petugas |
| NIK di halaman petugas | Halaman detail warga tidak lagi menampilkan NIK lengkap; tombol "Tampilkan" (tercatat di log). Koreksi NIK: kolom kosong = tidak diubah | Bila NIK lengkap terpampang, petugas bisa tanpa sadar "membantu" membacakannya, dan verifikasi 6 digit jadi tidak berarti |
| Ganti nomor WA | Warga: wajib kata sandi. Petugas: verifikasi 6 digit NIK + alasan; nomor lama dicatat tersamar (`0812****1111`). Keduanya memutus sesi di perangkat lain | Nomor WA adalah nama pengguna; menggantinya setara dengan mengambil alih akun |
| Foto profil | Diunggah warga sendiri; dicek resolusi (maks. 25 MP) sebelum dibuka, lalu dipotong persegi dan disimpan ulang JPEG 256 px di storage privat. Hanya pemilik, admin, dan operator yang bisa melihat; kades tidak | Membantu aktivasi dan serah terima surat. Simpan ulang membuang EXIF (termasuk lokasi GPS) dan isi tersembunyi; cek resolusi mencegah *decompression bomb* |
| Data saya | Warga melihat semua data yang disimpan dan mengunduhnya (JSON, NIK lengkap), unduhan dicatat | Hak akses data subjek (UU 27/2022 Pasal 7) |
| Hapus akun | Kata sandi + ketik `HAPUS`; ditolak bila masih ada pengajuan berjalan. Akun, foto, data keluarga, lampiran, dan isian pengajuan dihapus; buku agenda tetap | Hak penghapusan (Pasal 8) tanpa merusak arsip surat yang sudah terbit |
| Izin data keluarga | Menyimpan data orang selain diri sendiri wajib mencentang pernyataan izin; waktunya disimpan (`consent_at`). Di form pengajuan, mencentang "simpan" untuk orang lain = pernyataan izin | Pemilik akun memproses data orang lain; perlu dasar persetujuan yang tercatat |

Bug yang ditemukan dan diperbaiki (masing-masing ada test-nya):

1. **Hapus akun menghidupkan lagi akunnya.** `Auth::logout()` memutar `remember_token` lalu memanggil `$user->save()`;
   pada model yang sudah dihapus, `save()` meng-INSERT ulang akun dengan id yang sama. Perbaikan: hapus di dalam transaksi,
   lalu `Auth::guard()->forgetUser()` + hapus cookie remember + invalidasi sesi (bila transaksi gagal, warga tetap masuk dan melihat galat).
2. **Foto potret dari HP tersimpan miring.** HP menyimpan piksel landscape + tag EXIF Orientation; EXIF dibuang demi privasi
   tanpa menerapkan rotasinya. Perbaikan: terapkan Orientation 1–8 sebelum simpan ulang (diuji terhadap acuan Pillow untuk ke-8 nilai).
3. **Bagian transparan PNG/WebP menjadi hitam.** Kanvas GD bawaan hitam dan JPEG tidak punya transparansi. Perbaikan: kanvas diisi putih.

Status sistem kini memperingatkan bila `SESSION_DRIVER` bukan `database`, karena pemutusan sesi saat reset sandi/ganti nomor
hanya bekerja dengan sesi di database.

## 2026-11-29 · Desain ulang & pengamanan data

| Topik | Keputusan | Alasan |
|---|---|---|
| Arah desain | Datar tanpa gradien; hijau dinas `#1E4D3A`, aksen kuning map, ungu tinta stempel khusus status sah/siap diambil; huruf Plus Jakarta Sans + Courier Prime (nomor dan kode) | Kesan layanan resmi desa, mudah dibaca di HP murah. Mockup: kanvas "Mockup Surat Desa — Pati" |
| Font | Paket npm `@fontsource-variable/plus-jakarta-sans` dan `@fontsource/courier-prime` (dibundel Vite), menggantikan unduhan Bunny Fonts saat build | Build tidak bergantung internet; font tidak dimuat dari pihak luar |
| Maskot | "Pati", burung punai pembawa surat, 7 pose sesuai status; hanya di halaman warga/publik dan kondisi kosong/galat | Netral (tidak mewakili suku/agama), memberi arah tindakan |
| Status | Satu peta warna + ikon + teks untuk 9 status (`x-status-badge`) | Status tidak dibedakan dengan warna saja (buta warna, layar redup) |
| Cek keaslian | Menampilkan nama tersamar (huruf pertama + panjang asli); "sah" hanya bila surat sudah ditandatangani atau dicatat manual | Mencegah surat asli dipakai untuk nama lain dan surat bernomor yang belum ditandatangani lolos cek |
| Kunci hash NIK | `NIK_HASH_KEY` terpisah dari `APP_KEY` (kosong = tetap `APP_KEY`), perintah `suratdesa:hash-ulang-nik` dan `suratdesa:enkripsi-ulang` | Rotasi `APP_KEY` tidak lagi merusak aturan satu NIK satu akun. Prosedur: `docs/KEAMANAN.md` |
| Pengaturan baru | Nomor WhatsApp desa, warna utama (ditolak bila kontras dengan putih < 4,5:1), logo desa (disimpan ulang PNG maks 512 px via GD) | Desa bisa menyesuaikan identitas tanpa mengubah kode; aman dari berkas gambar berbahaya |
| Status sistem | Halaman admin: LibreOffice, tugas terjadwal, ruang disk, kunci enkripsi, backup | Masalah yang diam-diam (scheduler mati = data pribadi tidak terhapus) terlihat |
| TOTP staf | Masih rencana, dibahas tim: `docs/RENCANA-TOTP.md` | Belum diputuskan |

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
