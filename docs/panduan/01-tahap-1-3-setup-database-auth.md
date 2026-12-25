# Panduan Pembuatan Arya Rental: Tahap 1 sampai 3

Acuan: PRD v1.1. Semua perintah dijalankan di **Terminal Laragon** (cmd).
Lokasi proyek: `D:\rental mobil\arya-rental`. Klik **Start All** di Laragon
sebelum mulai.

> Status pengujian: semua file PHP sudah lolos cek sintaksis, dan urutan
> migration serta kolom model sudah diperiksa dengan simulasi. Kode ini
> **belum dijalankan di Laravel asli**, jadi jalankan `php artisan test`
> di akhir tahap 2 dan 3, lalu kirim hasilnya jika ada yang gagal.

---

## Tahap 1. Setup proyek (instalasi Laravel sudah selesai)

**Target:** proyek berjalan, terhubung ke database, tercatat di Git.

### 1.1 Cek versi

```bash
cd /d "D:\rental mobil\arya-rental"
php -v
php artisan --version
php -m | findstr sqlite
```

Harus tampil PHP 8.3, Laravel 13, serta `pdo_sqlite` (dipakai saat testing).
Kalau `pdo_sqlite` tidak muncul, aktifkan lewat menu Laragon:
PHP > Extensions.

### 1.2 Atur `.env`

```env
APP_NAME="Arya Rental"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_arya_rental
DB_USERNAME=root
DB_PASSWORD=
```

### 1.3 Atur zona waktu

Buka `config/app.php`, ubah baris `timezone` menjadi:

```php
'timezone' => 'Asia/Jakarta',
```

Tanpa ini jam sewa dan batas bayar akan selisih 7 jam.

### 1.4 Migrasi awal dan jalankan

```bash
php artisan config:clear
php artisan migrate
npm install
npm run build
php artisan serve
```

Kalau ditanya membuat database `db_arya_rental`, pilih **Yes**.
Buka `http://127.0.0.1:8000`. Hentikan server dengan `Ctrl + C`.

### 1.5 Git

```bash
git init
git add .
git commit -m "Tahap 1: setup Laravel 13"
```

Kalau Git meminta identitas:

```bash
git config --global user.name "Nama Anda"
git config --global user.email "email@anda.com"
```

File `.env` sudah diabaikan Git, jadi password tidak ikut tersimpan.

**Selesai jika:** halaman Laravel terbuka dan `git log` menampilkan commit.

---

## Tahap 2. Fondasi database

**Target:** 24 tabel PRD, model dan relasi, seeder, constraint.

### 2.1 Salin file

Ekstrak ZIP, lalu salin **isi** folder `tahap-2` ke
`D:\rental mobil\arya-rental`. Pilih **Replace** untuk `User.php` dan
`DatabaseSeeder.php`.

| Folder | Isi | Penjelasan |
|---|---|---|
| `app/Enums` | 7 enum | Daftar status yang sah, dengan label Indonesia |
| `app/Models` | 22 model | Kolom yang boleh diisi, tipe data, dan relasi |
| `database/migrations` | 5 file | Struktur tabel |
| `database/seeders` | 2 file | Data contoh |
| `tests/Feature` | `DatabaseTest.php` | Uji seeder, relasi, dan unique |

Tabel `users` dan `password_reset_tokens` sudah dibawa Laravel, jadi hanya
ditambah kolom.

### 2.2 Constraint yang dipakai

- **Foreign key** `restrictOnDelete`: mobil atau booking yang punya
  transaksi tidak bisa dihapus permanen.
- **cascadeOnDelete**: data turunan seperti foto mobil ikut terhapus.
- **unique**: plat nomor, slug, kode booking, serta satu serah terima dan
  satu pengembalian per booking.
- **CHECK** (MySQL): `end_at` harus setelah `start_at`, durasi minimal
  1 hari.
- **Soft delete**: `cars`, `customers`, `bookings`.
- **Uang** disimpan sebagai bilangan bulat rupiah, tanpa desimal.

Cek benturan jadwal tidak bisa dibuat sebagai constraint database. Itu
dikerjakan di tahap booking memakai transaksi dan `lockForUpdate`.

### 2.3 Jalankan

```bash
php artisan migrate:fresh --seed
php artisan test
```

**Peringatan:** `migrate:fresh` menghapus semua tabel dan isinya. Pakai hanya
selama database masih berisi data contoh.

Cek di HeidiSQL: tabel `cars` berisi 4 mobil, `categories` berisi 3 baris.

### 2.4 Commit

```bash
git add .
git commit -m "Tahap 2: migration, model, seeder"
```

---

## Tahap 3. Autentikasi dan hak akses

**Target:** login, logout, 4 role, permission, dan middleware.

### 3.1 Pasang paket

```bash
composer require laravel/fortify spatie/laravel-permission
php artisan fortify:install
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

Jika Packagist timeout: `set COMPOSER_IPRESOLVE=4`, lalu ulangi.

### 3.2 Salin file

Salin **isi** folder `tahap-3` ke proyek **setelah** langkah 3.1, lalu pilih
**Replace**.

| File | Fungsi |
|---|---|
| `app/Providers/FortifyServiceProvider.php` | Halaman login, tolak akun nonaktif, batas 5 percobaan per menit, matikan registrasi |
| `app/Http/Middleware/EnsureUserIsActive.php` | Memutus sesi akun yang dinonaktifkan |
| `bootstrap/app.php` | Mendaftarkan middleware `active`, `role`, `permission` |
| `app/Enums/Role.php` | 4 role dan nama route dashboard |
| `app/Models/User.php` | Menambah trait `HasRoles` |
| `app/Http/Controllers/DashboardController.php` | Mengarahkan sesuai role |
| `routes/web.php` | Grup route per role |
| `resources/views/...` | Layout, login, dashboard |
| `database/seeders/...` | Role, permission, akun contoh |
| `tests/Feature/AuthTest.php` | 7 skenario login dan hak akses |

### 3.3 Jalankan

```bash
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan test
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000/login`.

| Role | Email | Password |
|---|---|---|
| Admin | admin@aryarental.test | password |
| Staf | staff@aryarental.test | password |
| Sopir | driver@aryarental.test | password |
| Pemilik | owner@aryarental.test | password |

Akun ini hanya dibuat saat `APP_ENV=local` atau testing. Ganti password-nya
sebelum dipakai sungguhan.

### 3.4 Cara melindungi fitur baru

```php
// Berdasarkan permission (lebih luwes daripada role)
Route::middleware(['auth', 'active', 'permission:cars.manage'])->group(function () {
    // route CRUD mobil
});
```

```blade
@can('bookings.approve')
    <button type="submit">Setujui</button>
@endcan
```

Menyembunyikan tombol tidak cukup. Route-nya tetap harus diberi middleware.

### 3.5 Uji manual

1. Login sebagai sopir, lalu buka `/admin/dashboard`: harus **403**.
2. Keluar, lalu buka `/admin/dashboard`: diarahkan ke login.
3. Buka `/register`: harus **404**.

### 3.6 Commit

```bash
git add .
git commit -m "Tahap 3: login, role, permission"
```

---

## Belum termasuk

- **AUTH-03** (Admin mengelola pengguna, P0): perlu dibuat sebelum rilis.
- **AUTH-04** (reset password, P1).

Berikutnya menurut PRD: tahap 4 (landing page) dan tahap 5 (CRUD armada).
AUTH-03 bisa digabung dengan tahap 5.
