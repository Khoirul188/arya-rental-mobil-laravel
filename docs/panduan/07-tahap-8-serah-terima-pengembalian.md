# Panduan Tahap 8: Serah Terima dan Pengembalian

Syarat: tahap 7 sudah terpasang. ZIP ini sudah termasuk perbaikan bukti transfer.

## 1. Pasang

Commit dulu, lalu ekstrak `arya-rental-tahap-8.zip` dan salin isi folder `tahap-8` ke proyek (pilih timpa). Tidak ada migrasi baru, dan seeder tidak perlu dijalankan.

```bash
php artisan optimize:clear
php artisan test
php artisan serve
```

Tekan Ctrl+F5 di browser.

## 2. Atur dulu

Menu **Pengaturan** punya tiga isian baru. Nilai awalnya asumsi saya, sesuaikan dengan aturan usahamu:

| Isian | Nilai awal |
|---|---|
| Syarat mobil boleh diambil | Harus lunas |
| Toleransi terlambat | 60 menit |
| Denda per jam | 10% tarif harian |

## 3. Alurnya

1. Buka detail pemesanan yang disetujui, atau menu **Serah Terima**.
2. **Serah terima:** isi waktu, odometer, bahan bakar, kondisi, dan foto. Untuk lepas kunci, centang bahwa KTP dan SIM asli sudah dicocokkan.
3. **Pengembalian:** isi data yang sama, biaya kerusakan atau biaya lain, dan kondisi mobil.
4. Jika ada denda atau biaya, sisa tagihan bertambah. Catat pembayarannya, atau pelanggan mengunggah bukti lewat tautan bayar.
5. Tekan **Selesaikan Pemesanan** setelah lunas.

## 4. Cara denda dihitung

Selama masih dalam toleransi, denda Rp0. Lewat dari itu, **seluruh** keterlambatan dihitung per jam (dibulatkan ke atas). Tiap 24 jam, dan sisa jamnya, paling mahal sebesar tarif satu hari.

Contoh Avanza Rp350.000 per hari (denda Rp35.000 per jam):

| Terlambat | Denda |
|---|---|
| 45 menit | Rp0 |
| 1 jam 1 menit | Rp70.000 |
| 14 jam | Rp350.000 |
| 26 jam | Rp420.000 |

Untuk layanan dengan sopir, tarif harian sudah ditambah biaya sopir. Admin bisa membebaskan denda dengan menulis alasannya.

## 5. Aturan lain

- Serah terima paling cepat 24 jam sebelum jadwal mulai.
- Odometer kembali tidak boleh lebih kecil dari odometer awal.
- Setelah mobil diserahkan, pemesanan tidak bisa dibatalkan.
- Kondisi **Perlu perbaikan** mengubah mobil menjadi Perawatan. Aktifkan lagi lewat menu **Mobil** setelah selesai diperbaiki.
- Data serah terima dan pengembalian **tidak bisa diubah**, jadi periksa sebelum menyimpan.
- Foto disimpan privat di `storage/app/private/rental-photos`.

## 6. Perbaikan jadwal

Sebelumnya, mobil yang sedang disewa dianggap tidak tersedia untuk **semua** tanggal. Sekarang hanya jadwal yang bentrok yang tertutup. Semua tanggal baru tertutup jika mobil terlambat dikembalikan, dan mobil yang kembali lebih awal langsung tersedia lagi.

## 7. Penjelasan kode

| File | Fungsi |
|---|---|
| `app/Services/RentalService.php` | Inti: syarat serah terima, denda, pengembalian, penyelesaian |
| `app/Http/Controllers/Admin/RentalController.php` | Validasi form, daftar Serah Terima, foto |
| `app/Services/PaymentService.php` | Tagihan sekarang termasuk denda dan biaya |
| `app/Models/Car.php` | Perbaikan cek ketersediaan |
| `resources/views/admin/bookings/rental.blade.php` | Form dan ringkasan di detail pemesanan |
| `tests/Feature/RentalTest.php` | 8 tes tahap 8 |

## 8. Belum dibuat

- Staf belum punya halaman sendiri, jadi serah terima masih dicatat Admin (tahap 9).
- Satu foto per serah terima dan per pengembalian.
- Tanda tangan digital pelanggan.
