# Panduan Tahap 7: Pembayaran

Syarat: tahap 6 sudah terpasang. ZIP ini sudah termasuk unggah KTP/SIM.

## 1. Pasang

Commit dulu, lalu ekstrak `arya-rental-tahap-7.zip` dan salin isi folder `tahap-7` ke proyek (pilih timpa). Tidak ada migrasi baru. Jangan jalankan seeder lagi, karena data mobil contoh bisa menimpa perubahanmu.

```bash
php artisan optimize:clear
php artisan test
php artisan serve
```

Buka terminal kedua untuk penjadwal (menandai pemesanan yang lewat batas bayar):

```bash
php artisan schedule:work
```

Tekan Ctrl+F5 di browser.

## 2. Atur dulu

Masuk sebagai Admin, buka **Pengaturan**: isi nomor WhatsApp, rekening tujuan, persen DP, dan batas bayar. Selama rekening kosong, pelanggan tidak melihat form unggah bukti.

Nilai awal DP **30%** dan batas bayar **24 jam** adalah asumsi saya. Sesuaikan dengan aturan usahamu.

## 3. Alurnya

1. Admin menyetujui pemesanan. Batas bayar terisi otomatis dan tidak melewati jadwal mulai.
2. Admin menekan **Hubungi via WhatsApp**. Pesannya sudah berisi sisa tagihan, DP, batas bayar, dan tautan bayar.
3. Pelanggan membuka tautan itu (atau lewat **Cek Pemesanan**), memilih DP atau bayar penuh, lalu mengunggah bukti.
4. Admin membuka **Pembayaran**, mencocokkan bukti dengan mutasi rekening, lalu **Verifikasi** atau **Tolak** dengan alasan.
5. Pelunasan tunai, atau transfer yang dikirim pelanggan lewat WhatsApp, dicatat Admin di halaman detail pemesanan. **Transfer bank wajib disertai bukti**, tunai tidak.
6. Kuitansi bisa dicetak atau disimpan sebagai PDF dari browser.

Saat masih di laptop, tautan bayar beralamat 127.0.0.1 sehingga hanya bisa dibuka di laptop itu.

## 4. Aturan yang diterapkan

| Aturan | Keterangan |
|---|---|
| Sisa tagihan | Total sewa dikurangi uang terverifikasi, ditambah pengembalian dana |
| Nominal pelanggan | Ditentukan sistem: DP, bayar penuh, atau pelunasan |
| Satu bukti | Selama ada bukti menunggu, tidak bisa kirim atau catat pembayaran lain |
| Catat manual | Tidak boleh melebihi sisa tagihan. Nama pencatat ditampilkan |
| Transfer bank | Wajib bukti, termasuk untuk pengembalian dana |
| Kedaluwarsa | Hanya jika lewat batas, belum ada uang masuk, dan tidak ada bukti menunggu |
| Bukti ditolak | Jika belum ada uang masuk, batas bayar diperpanjang |
| Pengembalian dana | Untuk pemesanan batal, ditolak, atau kedaluwarsa. Transfernya tetap dilakukan sendiri |
| Bukti transfer | Disimpan privat di `storage/app/private/payment-proofs` |

Catatan pembayaran sengaja tidak bisa diubah atau dihapus. Kalau salah catat, perbaikannya perlu lewat database, jadi periksa nominalnya sebelum menyimpan.

## Perbaikan: bukti wajib untuk transfer

Jika tahap 7 sudah terpasang, ekstrak `arya-rental-tahap-7-bukti.zip`, salin isi folder `tahap-7-bukti` ke proyek (pilih timpa), lalu jalankan `php artisan optimize:clear` dan `php artisan test`. Tekan Ctrl+F5.

Pembayaran transfer yang sudah terlanjur dicatat tanpa bukti tetap tersimpan.

## 5. Penjelasan kode

| File | Fungsi |
|---|---|
| `app/Services/PaymentService.php` | Inti: tagihan, unggah, verifikasi, catat, refund, kedaluwarsa |
| `app/Http/Controllers/PaymentController.php` | Halaman bayar pelanggan (akses dengan token rahasia) |
| `app/Http/Controllers/Admin/PaymentController.php` | Verifikasi, catat, refund, kuitansi |
| `app/Http/Controllers/Admin/SettingController.php` | Pengaturan WhatsApp dan pembayaran |
| `routes/console.php` | Perintah `bookings:expire` dan jadwalnya |
| `tests/Feature/PaymentTest.php` | 9 tes pembayaran |

## 6. Belum dibuat

- Biaya tambahan (denda, kerusakan) menunggu tahap 8.
- Kuitansi berupa halaman cetak, belum file PDF otomatis.
- Staf belum punya halaman pembayaran (tahap 9).
- Pemesanan yang disetujui sebelum tahap ini tidak punya batas bayar, jadi tidak kedaluwarsa.
