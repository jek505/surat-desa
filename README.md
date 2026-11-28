# Sistem Surat Desa Otomatis

Warga mengajukan surat keterangan secara online, petugas desa memeriksa dan
menyetujui, sistem membuat surat dari template Word dengan nomor otomatis.
Tanda tangan dan stempel tetap basah; warga datang hanya untuk mengambil surat.

Panduan untuk AI dan aturan bisnis: `CLAUDE.md`. Checklist fitur: `docs/FITUR.md`.

## Kebutuhan

- PHP 8.3+, Composer, Node.js 20+
- MySQL/MariaDB (atau SQLite)
- **LibreOffice** (untuk membuat PDF dan pratinjau surat)

## Menjalankan di komputer sendiri

```
composer install
npm install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Atur `.env`:

```
DB_DATABASE=surat_desa
APP_URL=http://localhost:8000
LIBREOFFICE_PATH='C:\Program Files\LibreOffice\program\soffice.exe'
```

Lalu:

```
php artisan migrate --seed
composer dev
```

Buka http://localhost:8000.

## Akun awal

| Peran | Nomor WA | Kata sandi |
|---|---|---|
| Admin | 081200000001 | password (wajib diganti saat masuk) |

Akun operator dan Kepala Desa dibuat dari menu **Akun staf**.

## Tugas terjadwal

Kedaluwarsa pengajuan dan penghapusan data berjalan lewat:

```
php artisan suratdesa:perawatan
```

Di server, aktifkan cron Laravel: `* * * * * php /path/artisan schedule:run`.

## Test

```
php artisan test
```
