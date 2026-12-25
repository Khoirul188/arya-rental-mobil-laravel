# Tahap 10d: Pemesanan dan Perpanjangan di Sisi Staf, Potong Jaminan Otomatis

Ada **1 migration baru** dan **2 izin baru** yang harus dimuat ke database.

## Cara pasang
1. Salin semua folder di ZIP (`app`, `database`, `resources`, `routes`, `tests`) ke `D:\rental mobil\arya-rental`, timpa file yang sama.
2. Jalankan berurutan:
   ```
   php artisan migrate
   php artisan db:seed --class=RolePermissionSeeder
   php artisan optimize:clear
   php artisan test
   ```
   Perintah `db:seed` ini **wajib**: ia membuat izin `bookings.create` dan `bookings.extend` lalu memberikannya ke Admin dan Staf. Aman dijalankan ulang. Izin per orang (mis. catat pembayaran) tidak terhapus.
   Harapan: **101 tes lulus**.

## 1. Staf bisa membuat pemesanan dan memperpanjang sewa
- Izin baru: `bookings.create` (tombol **+ Pemesanan Baru**) dan `bookings.extend` (bagian **Perpanjang Sewa**). Admin dan Staf punya keduanya. Pemilik dan Sopir tidak.
- Aturan form dan pengecekan sama persis dengan Admin (durasi minimal, bentrok jadwal, sopir, toleransi terlambat).
- Staf boleh mencentang **"Langsung setujui"**, karena pelanggannya ada di tempat dan KTP/SIM bisa dicocokkan langsung. Riwayat status mencatat nama Staf yang membuatnya. Tombol Setujui/Tolak/Batalkan untuk pesanan dari website tetap hanya Admin.
- Staf tetap tidak bisa mencatat pembayaran kecuali diberi izin per orang di menu Pengguna (aturan lama).
- Mau mencabut dari Staf? Ubah daftar izin Staf di `database/seeders/RolePermissionSeeder.php`, lalu jalankan `db:seed` lagi.

## 2. Potong jaminan tunai otomatis
Berlaku untuk jaminan **uang tunai**. Setelah mobil dikembalikan, bagian Serah Terima & Pengembalian menampilkan hitungan otomatis, misalnya jaminan Rp500.000 dan kerusakan Rp150.000:

> Tagihan tambahan Rp150.000: dipotong dari jaminan **Rp150.000**, uang tunai yang dikembalikan **Rp350.000**.

Klik **Potong dan Kembalikan Jaminan** (Admin atau Staf pemegang izin pengembalian), lalu serahkan uang tunai sisanya ke pelanggan.

- Yang dipotong: denda terlambat, biaya kerusakan, dan biaya lain, sebatas nilai jaminan. Satu klik, tidak perlu mencatat pembayaran manual.
- Sistem membuat catatan pembayaran terverifikasi dengan metode **"Potong jaminan"** (otomatis, tidak ada di pilihan manual). Jadi tagihan berkurang, muncul di kuitansi dan laporan pendapatan.
- Kalau biaya **melebihi** jaminan, seluruh jaminan dipotong dan sisa tagihan dibayar pelanggan lewat menu Pembayaran. Pemesanan baru bisa diselesaikan setelah lunas.
- Kalau **tidak ada biaya tambahan**, jaminan dikembalikan penuh dan tidak ada catatan pembayaran.
- Pemotongan hanya sekali. Detailnya tersimpan: "Dipotong Rp150.000, dikembalikan tunai Rp350.000", juga di Riwayat Status.
- Ada bukti transfer yang menunggu verifikasi: pemotongan ditolak dulu supaya tidak tercatat ganda.
- Jaminan **bukan tunai** (motor, kartu) tidak bisa dipotong. Tombol kembali baru muncul setelah tagihan lunas, seperti sebelumnya.

## Pengujian
- 101 tes lulus di SQLite dan MariaDB 10.11 (belum dicoba di MySQL 8.4 Anda). Tes baru: Staf membuat dan memperpanjang, potong sebagian, biaya melebihi jaminan, tanpa biaya, jaminan non-tunai, metode "Potong jaminan" tidak bisa dipilih manual.
- Dicek di browser dengan akun Staf: buat pesanan, perpanjang, lalu dengan akun Admin: serah terima jaminan tunai, pengembalian dengan kerusakan, potong jaminan, selesai.

## Berikutnya
Tahap 11a/11b: ekspor PDF/Excel, invoice PDF, notifikasi, promo, testimoni, log aktivitas, riwayat perawatan mobil, riwayat pelanggan.
