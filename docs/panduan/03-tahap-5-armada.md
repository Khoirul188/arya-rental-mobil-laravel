# Panduan Tahap 5: Dashboard Admin dan Manajemen Armada

Syarat: tahap 1 sampai 4 (desain oranye) sudah terpasang dan `php artisan test` hijau.

## 1. Salin file

Commit dulu (`git add . && git commit -m "tahap 4"`), lalu ekstrak `arya-rental-tahap-5.zip` dan salin isi folder `tahap-5` ke `D:\rental mobil\arya-rental` (pilih timpa).

File lama yang tertimpa: `routes/web.php`, `app/Support/CarPhoto.php`, `resources/views/dashboard.blade.php`, `resources/views/auth/login.blade.php`.

Tidak ada migrasi baru. Tabelnya sudah dibuat di tahap 2.

## 2. Jalankan (Terminal Laragon)

```bash
php artisan storage:link
php artisan optimize:clear
php artisan test
php artisan serve
```

`storage:link` wajib agar foto unggahan bisa tampil. Dashboard tidak butuh `npm run dev`.

Buka http://127.0.0.1:8000/login, lalu masuk dengan `admin@aryarental.test` / `password` (hanya untuk lokal).

## 3. Menu

| Menu | Fungsi |
|---|---|
| Dashboard | Ringkasan armada, pemesanan, harga, dan tabel status mobil dengan pencarian |
| Mobil | Tambah, ubah, hapus, pulihkan, dan galeri foto (maks. 8 foto, 2 MB per foto) |
| Kategori | Tambah, ubah, hapus (ditolak jika masih dipakai mobil) |
| Harga Sewa | Ubah harga semua mobil dan tarif sopir dalam satu halaman |

Pemesanan, Pembayaran, Sopir & Staf, dan Laporan tampil abu-abu karena dibuat di tahap berikutnya.

## 4. Penjelasan kode

| File | Fungsi |
|---|---|
| `routes/web.php` | Route `/admin/...` dijaga `role:admin` dan `permission:cars.manage` |
| `Admin/CarController.php` | CRUD mobil. Hapus memakai soft delete |
| `Admin/CarImageController.php` | Unggah, pilih foto utama, hapus foto |
| `Admin/CategoryController.php` | CRUD kategori |
| `Admin/PriceController.php` | Harga per hari dan tarif sopir |
| `Admin/DashboardController.php` | Angka ringkasan dari database |
| `Requests/Admin/CarRequest.php` | Validasi data mobil di server |
| `Support/CarGallery.php` | Menyimpan dan menghapus file foto |
| `Support/Slug.php` | Membuat alamat (slug) unik |
| `components/layouts/panel.blade.php` | Sidebar dan kerangka dashboard |
| `public/css/panel.css` | Tampilan dashboard, warna dan font sama dengan website |
| `tests/Feature/AdminFleetTest.php` | 10 tes CRUD, hak akses, dan foto |

## 5. Aturan yang diterapkan

- Mobil berstatus Perawatan atau Nonaktif tidak tampil di website.
- Mobil dengan pemesanan menunggu atau disetujui tidak bisa dihapus.
- Harga baru tidak mengubah pemesanan lama.
- Alamat halaman mobil (slug) tetap walaupun nama diubah.
- Plat nomor diubah ke huruf besar dan tidak boleh kembar.

## 6. Kalau ada masalah

- **Foto tidak tampil:** jalankan `php artisan storage:link`.
- **Muncul "413 / Post Too Large" atau foto gagal diunggah:** unggah lebih sedikit foto sekaligus, atau naikkan `post_max_size` dan `upload_max_filesize` di PHP Laragon.
- **403 di halaman admin:** jalankan `php artisan db:seed --class=RolePermissionSeeder`.

## Belum dibuat

Riwayat pemeliharaan (CAR-06), kalender kendaraan (CAR-07), kelola pengguna (AUTH-03), dan edit konten landing page.
