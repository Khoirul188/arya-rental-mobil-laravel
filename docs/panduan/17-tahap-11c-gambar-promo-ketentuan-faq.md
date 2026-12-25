# Tahap 11c: Gambar Promo, Foto Testimoni, Ketentuan, dan FAQ

## Yang baru
1. **Gambar promo** (opsional). Di menu Promo ada kolom "Gambar promo". Jika diisi, gambar tampil di sisi kiri kartu promo di landing page. Jika kosong, sisi kiri berisi panel oranye dengan label diskon, jadi tidak kosong lagi.
2. **Foto pelanggan di testimoni** (opsional). Di menu Testimoni ada kolom "Foto pelanggan". Jika kosong, lingkaran oranye menampilkan avatar orang. Foto ikut berganti saat titik testimoni diklik.
3. **Ketentuan Umum Rental Mobil** di landing page, dua kartu: Syarat Sewa Lepas Kunci dan Syarat Sewa Dengan Sopir (Termasuk, Tidak Termasuk, Lokasi Jemput, Dokumen). Ada juga kartu "Aturan Waktu dan Pembayaran" yang **otomatis** mengikuti Pengaturan (min. jam sewa, DP, batas bayar, toleransi dan denda telat, dst).
4. **FAQ** (accordion buka-tutup) di landing page, plus link "FAQ" di menu atas.
5. Menu baru di dashboard Admin: **Ketentuan** (edit teks 8 kelompok) dan **FAQ** (tambah, ubah, urutkan, sembunyikan, hapus).

## Cara pasang
1. Ekstrak ZIP ke `D:\rental mobil\arya-rental` dan timpa file yang sama.
2. Jalankan:
```
php artisan migrate
php artisan storage:link
php artisan view:clear
```
`storage:link` cukup sekali; kalau foto mobil sudah tampil, biasanya sudah ada.
3. Login Admin, buka menu **Promo**, **Testimoni**, **Ketentuan**, **FAQ**.

## Catatan penting
- Migrasi menambah kolom `promos.image_path` dan `testimonials.photo_path`, dan mengisi **8 FAQ contoh** jika tabel FAQ kosong atau hanya berisi 1 FAQ contoh dari seeder lama (diganti). FAQ yang sudah Anda buat sendiri tidak disentuh.
- Seeder tidak lagi membuat FAQ contoh itu, supaya tidak dobel.
- **Teks Ketentuan dan FAQ bawaan hanya draf.** Sesuaikan dengan kebijakan rental Anda yang sebenarnya (misalnya pembatalan, bensin, jam kerja sopir). Kosongkan satu kelompok di menu Ketentuan jika tidak ingin menampilkannya.
- Ukuran gambar yang disarankan: promo sekitar 600x600 px (persegi atau 4:3), foto pelanggan persegi (wajah di tengah). Format JPG/PNG/WebP, maksimal 2 MB.
- Pakai foto pelanggan hanya dengan izin mereka.
- Perubahan pada Promo, Testimoni, FAQ, dan Ketentuan tercatat di Log Aktivitas. Hanya Admin yang bisa mengubahnya (izin `settings.manage`, tidak perlu seed ulang).

## Pengujian
150 tes lulus (SQLite dan MariaDB), termasuk 13 tes baru: unggah/ganti/hapus gambar, file tidak valid ditolak, avatar cadangan, ketentuan dinamis, FAQ CRUD, dan pembatasan peran. Tampilan sudah dicek di browser desktop dan ponsel (390 px, tanpa scroll horizontal). Belum diuji di MySQL 8.4 Anda sendiri.

## Isi ZIP
Controller Promo/Testimoni/FAQ/Ketentuan, `Media.php` dan `Terms.php`, model, view admin dan landing, CSS/JS, migrasi, seeder, rute, dan tes.
