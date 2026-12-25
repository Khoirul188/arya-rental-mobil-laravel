# Arya Rental

Aplikasi web manajemen rental mobil: situs publik untuk pelanggan (katalog armada, pemesanan, cek status) dan dashboard internal untuk Admin, Staf, Sopir, dan Pemilik. Dibangun dari PRD v1.1 sebagai proyek belajar Laravel.

- **Stack:** Laravel 13 · PHP 8.3 · MySQL 8 · Laravel Fortify (login) · spatie/laravel-permission (peran & izin) · Dompdf (PDF) · CSS/JS tulisan tangan (tanpa build step, tema oranye `#FF4E01`)
- **Lingkungan pengembangan:** Laragon (Windows)

## Tampilan Aplikasi

> Tangkapan layar dari data demo fiktif; foto mobil dan hero memakai gambar pengganti.

### Landing page (publik)

![Beranda](docs/screenshots/landing-beranda.png)

| Armada | Detail & form pemesanan |
|---|---|
| ![Armada](docs/screenshots/publik-armada.png) | ![Detail mobil dan form pemesanan](docs/screenshots/publik-detail-pesan.png) |

| Cek pemesanan | Login | Tampilan ponsel |
|---|---|---|
| ![Cek pemesanan](docs/screenshots/publik-cek-pemesanan.png) | ![Login](docs/screenshots/login.png) | ![Landing di ponsel](docs/screenshots/landing-ponsel.png) |

### Dashboard Admin

![Dashboard Admin](docs/screenshots/admin-dashboard.png)

| Pemesanan | Detail pemesanan |
|---|---|
| ![Daftar pemesanan](docs/screenshots/admin-pemesanan.png) | ![Detail pemesanan](docs/screenshots/admin-pemesanan-detail.png) |

| Jadwal | Mobil |
|---|---|
| ![Jadwal](docs/screenshots/admin-jadwal.png) | ![Daftar mobil](docs/screenshots/admin-mobil.png) |

| Laporan | Konten (Promo, Testimoni, Ketentuan, FAQ) | Log aktivitas |
|---|---|---|
| ![Laporan](docs/screenshots/admin-laporan.png) | ![Konten](docs/screenshots/admin-konten.png) | ![Log aktivitas](docs/screenshots/admin-log.png) |

### Dashboard Staf, Pemilik, dan Sopir

| Staf | Pemilik | Sopir (ponsel) |
|---|---|---|
| ![Dashboard Staf](docs/screenshots/staf-dashboard.png) | ![Dashboard Pemilik](docs/screenshots/pemilik-dashboard.png) | ![Dashboard Sopir](docs/screenshots/sopir-dashboard.png) |

## Fitur

**Publik** — katalog armada & filter, harga per kategori, pemesanan (lepas kunci / dengan sopir) dengan unggah KTP/SIM, kode booking acak, cek status via kode + WhatsApp, unggah bukti pembayaran, blog, promo, testimoni, ketentuan rental, FAQ.

**Admin** — CRUD kategori/mobil/foto/harga/odometer, pemesanan (setuju/tolak/batal/perpanjang/tidak datang), pemesanan manual untuk pelanggan walk-in/WhatsApp, pembayaran (DP, pelunasan, bebas, refund, verifikasi bukti), serah terima & pengembalian (denda terlambat, kerusakan, biaya luar kota/BBM/tol, potong jaminan), penugasan sopir, perawatan mobil, pengeluaran, laporan PDF/Excel, invoice & kuitansi PDF, pelanggan & riwayat, konten (Promo/Testimoni/Ketentuan/FAQ), pengaturan, pengguna, notifikasi, log aktivitas.

**Staf** — pemesanan, perpanjangan, serah terima, pengembalian, inspeksi (tanpa persetujuan/pembayaran kecuali diberi izin). **Sopir** — tugas & jadwal miliknya, mulai/selesai tugas. **Pemilik** — dashboard & laporan (hanya baca).

## Instalasi (Laragon)

Prasyarat: Laragon dengan PHP ≥ 8.3, MySQL/MariaDB, Composer; ekstensi `gd`, `mbstring`, `zip`, `fileinfo`, `pdo_mysql` aktif.

```bash
cd D:\rental mobil\arya-rental
composer install
copy .env.example .env
php artisan key:generate
```
Buat database `arya_rental` (HeidiSQL/phpMyAdmin), lalu di `.env`:
```
APP_URL=http://arya-rental.test
DB_DATABASE=arya_rental
DB_USERNAME=root
DB_PASSWORD=
```
```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve        # atau buka http://arya-rental.test lewat Laragon
```

### Akun contoh (hanya env `local`/`testing`)
| Peran | Email | Password |
|---|---|---|
| Admin | admin@aryarental.test | password |
| Staf | staff@aryarental.test | password |
| Sopir | driver@aryarental.test | password |
| Pemilik | owner@aryarental.test | password |

Login di `/login` (atau tombol **Login** di pojok kanan atas landing page); `/dashboard` mengarahkan sesuai peran. **Ganti/hapus akun ini sebelum produksi** — di produksi akun contoh tidak dibuat.

### Lupa password (reset lewat email)
Tautan **Lupa password?** di halaman login **hanya tampil bila email sungguhan sudah diatur** (`MAIL_MAILER` bukan `log`); selama masih `log` fitur ini tersembunyi dan alamatnya 404. Bisa dipaksa dengan `PASSWORD_RESET_ENABLED=true/false` di `.env`. Cara pakai: klik **Lupa password?** → masukkan email → tautan reset (berlaku 60 menit, sekali pakai) dikirim ke email itu.

Secara bawaan `.env` memakai `MAIL_MAILER=log`, jadi email **tidak benar-benar terkirim**, hanya ditulis ke `storage/logs/laravel.log` (cari baris `reset-password/...`). Untuk mengirim email sungguhan isi SMTP di `.env`, misalnya:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailanda@gmail.com
MAIL_PASSWORD=sandi-aplikasi-16-karakter
MAIL_FROM_ADDRESS=emailanda@gmail.com
MAIL_FROM_NAME="Arya Rental"
APP_NAME="Arya Rental"
```
(Gmail butuh verifikasi 2 langkah + *App Password*; untuk uji coba bisa memakai Mailtrap.) Setelah mengubah `.env` jalankan `php artisan config:clear`. Jika akun lupa password dan email belum diatur, Admin tetap bisa memulihkan lewat `php artisan arya:buat-admin`.

### Data demo
```bash
php artisan db:seed --class=DemoSeeder
```
Membuat 14 pemesanan fiktif dengan segala status, perawatan, pengeluaran. Hanya jalan di local/testing dan berhenti bila sudah ada pemesanan.

### Penjadwal (wajib untuk kedaluwarsa otomatis)
Pemesanan yang belum bayar DP lewat batas waktu akan kedaluwarsa lewat `bookings:expire` (tiap 5 menit). Selama pengembangan jalankan di terminal terpisah:
```bash
php artisan schedule:work
```
Di server: cron `* * * * * cd /path/arya-rental && php artisan schedule:run >> /dev/null 2>&1`.

## Produksi — daftar periksa

1. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` memakai **HTTPS**, password database kuat.
2. `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan storage:link`, `php artisan config:cache route:cache view:cache`.
3. Buat Admin pertama: `php artisan arya:buat-admin email@domain.com --name="Nama Anda"` (password min. 10 karakter; juga dipakai untuk reset password Admin yang lupa).
4. Pasang cron penjadwal (di atas). Document root server = folder `public/`.
5. Dokumen KTP/SIM dan bukti bayar disimpan di disk **privat** dan hanya bisa dibuka lewat route berotorisasi; jangan arahkan web server ke `storage/app`.

## Pengujian

```bash
php artisan test
```
204 tes (SQLite in-memory): hak akses semua peran, alur sewa penuh, keamanan (upload berbahaya, IDOR, XSS, mass-assignment, throttling), pertumbuhan query, reset password. Detail dan temuan: [`docs/panduan/21-tahap-13-pengujian-menyeluruh.md`](docs/panduan/21-tahap-13-pengujian-menyeluruh.md).

## Backup & restore database

```bash
mysqldump -u root arya_rental > backup-2026-12-25.sql
mysql -u root arya_rental_restore < backup-2026-12-25.sql
```
Cadangkan juga `storage/app/private` (dokumen & bukti bayar) dan `storage/app/public` (foto mobil, logo). Prosedur dump→restore sudah diuji (jumlah baris cocok).

## Struktur singkat

```
app/Console/Commands   bookings:expire, arya:buat-admin
app/Http/Controllers   Public/, Admin/, Driver/, Owner/ ...
app/Services           BookingService, PaymentService, RentalService, DriverService,
                       MaintenanceService, ReportService  (logika bisnis)
app/Support            RentalPolicy, Pdf, Xlsx
app/Models             Booking, Car, Payment, RentalHandover, RentalReturn, ...
database/seeders       RolePermissionSeeder, UserSeeder, DemoSeeder
resources/views        public/ , panel/ , pdf/
public/css             arya.css (publik), panel.css (dashboard)
tests/Feature          AccessMatrix, FullFlow, Security, QueryScaling, ...
```

## Aturan bisnis penting

- Pemesanan bentrok jadwal pada satu mobil: hanya satu yang bisa disetujui (dijaga transaksi + kunci baris, diuji paralel).
- DP default dan batas waktu bayar diatur di Pengaturan (`dp_percent`, `due_hours`).
- **Tidak datang:** DP hangus; kelebihan bayar di atas DP bisa direfund.
- Odometer mobil terisi otomatis di serah terima/pengembalian; edit manual hanya Admin, dicatat di Log Aktivitas, dan terkunci saat mobil disewa.
- Biaya tambahan: denda terlambat, kerusakan, luar kota, BBM, tol; kerusakan/denda dapat dipotong dari jaminan.

## Selisih dari PRD & hal yang belum ada

Landing satu halaman (bukan `/layanan`, `/tentang-kami`, `/kontak` terpisah); Staf berbagi `/admin/*`; tabel `contacts` belum dipakai (tanpa form kontak); tanpa Tailwind/Alpine/Chart.js; anti-spam hanya throttling; reset password lewat email (AUTH-04) kini **sudah ada**; kirim email sungguhan perlu SMTP diatur di `.env`.

## Dokumentasi pengerjaan

Semua dokumen ada di folder [`docs/`](docs/README.md): [PRD v1.1](docs/PRD_v1.1.md) dan 23 panduan per tahap di [`docs/panduan/`](docs/panduan/) (setup, database, landing page, pemesanan, pembayaran, serah terima, sopir, laporan, pengujian, reset password), lengkap dengan daftar isinya.
