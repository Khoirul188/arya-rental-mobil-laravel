# Tahap 10c: Pemesanan oleh Admin, Perpanjangan Sewa, Jaminan Lepas Kunci

Ada **1 migration baru** (kolom jaminan di tabel `rental_handover`). Data lama aman.

## Cara pasang
1. Ekstrak ZIP, salin semua folder (`app`, `database`, `resources`, `routes`, `tests`) ke `D:\rental mobil\arya-rental`, timpa file yang sama.
2. Jalankan:
   ```
   php artisan migrate
   php artisan optimize:clear
   php artisan test
   ```
   Harapan: **95 tes lulus** (81 lama + 14 baru di `tests/Feature/AdminBookingTest.php`).

## 1. Pemesanan oleh Admin
Menu **Pemesanan → tombol "+ Pemesanan Baru"** (hanya Admin, izin `bookings.approve`). Dipakai saat pelanggan datang langsung atau menghubungi lewat WhatsApp/telepon.

- Pilih **asal pesanan** (Datang langsung / WhatsApp / Telepon), mobil aktif, data pelanggan, jenis layanan, jadwal, lokasi.
- Jadwal mulai **boleh sekarang** (aturan "minimal 2 jam sebelumnya" hanya untuk form publik). Mulai yang sudah lewat lebih dari 10 menit ditolak.
- Aturan yang **tetap berlaku**: durasi minimal (24 jam lepas kunci, 12 jam dengan sopir), maksimal 90 hari, mobil tidak boleh bentrok (termasuk jeda 60 menit), mobil harus aktif.
- Lepas kunci wajib unggah foto KTP dan SIM (foto dari HP di tempat juga bisa).
- Kotak **"Langsung setujui"** (aktif bawaan): pesanan dibuat lalu langsung disetujui, batas bayar mulai berjalan. Kalau tidak dicentang, status menunggu dan Admin menyetujui nanti. Kalau persetujuan gagal (misal mobil bentrok), pemesanan tetap tersimpan sebagai menunggu dan alasannya ditampilkan.
- Riwayat status mencatat siapa yang membuat dan dari mana, misal "Dibuat oleh Admin: WhatsApp".
- Selanjutnya alurnya sama: catat pembayaran, tugaskan sopir, serah terima.

## 2. Perpanjangan sewa
Di halaman detail pemesanan yang disetujui dan **belum dikembalikan**, ada bagian **Perpanjang Sewa** (hanya Admin). Isi jadwal selesai baru, klik Perpanjang.

Sistem memeriksa:
- jadwal baru harus lebih akhir, dan total lama sewa maksimal 90 hari;
- mobil tidak bentrok dengan pemesanan lain atau jadwal perawatan sesudahnya (termasuk jeda 60 menit);
- sopir yang ditugaskan masih kosong dan SIM-nya masih berlaku sampai jadwal baru;
- kalau mobil sudah diambil dan **sudah lewat toleransi terlambat**, perpanjangan ditolak. Catat pengembalian saja, denda terlambat dihitung otomatis.

Harga dihitung ulang memakai **tarif yang tersimpan di pemesanan** (bukan tarif mobil hari ini): `hari x (tarif mobil + tarif sopir) - diskon`. Selisihnya menjadi tambahan sisa tagihan, dibayar lewat menu Pembayaran seperti biasa. Riwayat status mencatat "Diperpanjang dari ... ke ... (tambah Rp...)". Pemesanan tidak bisa diselesaikan sebelum tambahannya lunas.

## 3. Jaminan lepas kunci
- **Pengaturan → Jaminan lepas kunci**: *Tidak wajib* (bawaan) atau *Wajib saat serah terima*.
- Di form **serah terima** lepas kunci ada isian jaminan: uang tunai, sepeda motor, kartu identitas tambahan, atau lainnya. Uang tunai wajib diisi nominalnya. Selain tunai wajib ada keterangan (misal plat motor, "KK asli"). Layanan dengan sopir tidak memakai jaminan.
- Jaminan tampil di detail pemesanan: jenis, nominal, dan status **Ditahan** atau **Dikembalikan**.
- Setelah mobil kembali dan tagihan lunas muncul tombol **"Jaminan Sudah Dikembalikan"** (Admin dan Staf pemegang izin pengembalian).
- **Pemesanan tidak bisa diselesaikan selama jaminan masih ditahan.**
- Uang jaminan **tidak dicatat sebagai pembayaran**, jadi tidak masuk laporan pendapatan.

## Yang perlu Anda ketahui
- Pengurangan jaminan untuk kerusakan belum otomatis. Kalau ada biaya kerusakan, catat di form pengembalian, minta pelanggan membayar di menu Pembayaran, lalu kembalikan jaminan penuh. Kalau mau memotong dari uang jaminan, catat keterangannya manual. Ini bisa dibuat otomatis kalau Anda mau.
- Perpanjangan dan pemesanan oleh Admin hanya untuk Admin. Staf tidak punya tombolnya. Kalau mau Staf bisa, beri tahu saya.
- Pemesanan oleh Admin tidak mengirim notifikasi otomatis. Gunakan tombol "Hubungi via WhatsApp" di detail.

## Pengujian yang sudah dijalankan
- 95 tes lulus di SQLite dan MariaDB 10.11 (belum dicoba di MySQL 8.4 Anda).
- Uji balapan di MariaDB: perpanjangan sewa dan persetujuan pesanan lain di mobil yang sama dijalankan bersamaan 5 kali, hasilnya selalu hanya satu yang berhasil.
- Dicek di browser: form pemesanan baru, setujui langsung, bayar, serah terima dengan jaminan tunai (validasi nominal muncul), perpanjangan, dan tampilan HP tanpa geser horizontal.

## Berikutnya
Tahap 11 (disarankan dibagi 11a dan 11b): ekspor PDF/Excel, invoice PDF, notifikasi, promo, testimoni, log aktivitas, riwayat perawatan mobil, riwayat pelanggan. Belum dibuat: reset password lewat email, tombol "tidak datang", biaya luar kota/BBM/tol.
