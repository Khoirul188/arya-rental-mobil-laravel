# Arya Rental — Tahap 9: Sopir dan Staf

Tahap ini menambah: menu Pengguna, penugasan sopir, halaman Jadwal, dashboard Sopir, dan dashboard Staf.
Tidak ada migrasi baru dan tidak ada paket baru.

## 1. Pasang

1. Cadangkan folder `D:\rental mobil\arya-rental`.
2. Ekstrak `tahap-9.zip`, lalu salin isi folder `tahap-9` (app, public, resources, routes, tests) ke folder proyek. Pilih **Replace** jika ditanya.
3. Di terminal Laragon:

```
cd "D:\rental mobil\arya-rental"
php artisan optimize:clear
php artisan test
```

4. Di browser tekan **Ctrl+F5** agar CSS dan JS terbaru dimuat.

Tahap 8 harus sudah terpasang.

## 2. Siapkan akun (lakukan dulu)

Akun contoh `driver@aryarental.test` belum punya data SIM, jadi belum bisa ditugaskan.
Masuk sebagai Admin, buka **Pengguna**:

- Ubah akun Sopir: isi nomor WhatsApp, nomor SIM, dan masa berlaku SIM. Atau buat akun sopir baru.
- Untuk Staf, centang **Boleh mencatat pembayaran** hanya pada orang yang memang dipercaya menerima uang.
- Akun tidak bisa dihapus, hanya dinonaktifkan, supaya riwayat tetap utuh.
- Mengganti password orang lain: isi kolom Password. Kosongkan jika tidak diganti.

## 3. Alur sewa dengan sopir

1. Admin menyetujui pemesanan.
2. Admin membuka detail pemesanan, bagian **Sopir**, pilih sopir, simpan.
3. Admin memberi tahu sopir lewat tautan WhatsApp di bagian itu (pesan tidak terkirim otomatis).
4. Sopir masuk dari HP, membuka **Tugas Saya**, lalu **Terima** atau **Tolak** dengan alasan.
5. Admin atau Staf mencatat serah terima mobil.
6. Sopir menekan **Mulai Perjalanan**, lalu **Selesaikan Perjalanan**.
7. Admin atau Staf mencatat pengembalian mobil.

Pemesanan yang belum punya sopir muncul di **Serah Terima → Butuh sopir**. Jika sopir menolak, pemesanan masuk lagi ke daftar itu.

## 4. Aturan yang dipakai

- Sopir tidak bisa dipilih jika jadwalnya bentrok, akunnya nonaktif, statusnya "Tidak bisa ditugaskan", atau SIM-nya habis sebelum sewa selesai.
- Sewa yang selesai jam 09.00 tidak bentrok dengan sewa yang mulai jam 09.00.
- Sopir yang perjalanannya lewat jadwal dan mobilnya belum kembali tidak bisa diberi tugas baru.
- Serah terima sewa dengan sopir ditolak jika belum ada sopir.
- Pemesanan batal atau kedaluwarsa membatalkan tugas sopir. Pengembalian mobil menutup tugasnya.
- Sopir hanya melihat tugasnya sendiri, tanpa data uang. Nomor pelanggan disembunyikan di Riwayat.
- Sopir dengan tugas aktif tidak bisa dinonaktifkan sebelum diganti.

## 5. Yang bisa dilakukan Staf

Bisa: melihat pemesanan dan jadwal, mencatat serah terima dan pengembalian, menyelesaikan pemesanan, dan mencatat pembayaran jika diberi izin.

Tidak bisa: menyetujui, menolak, atau membatalkan pemesanan; melihat KTP dan SIM; memverifikasi atau melihat bukti pembayaran; refund; mengelola mobil, pengguna, sopir, atau pengaturan.

Karena Staf tidak bisa melihat KTP/SIM, pemeriksaan dokumen asli saat serah terima dilakukan dengan mencocokkan orangnya di tempat.

## 6. Penjelasan kode

| File | Isi |
|---|---|
| `app/Services/DriverService.php` | Inti tahap ini: daftar sopir tersedia, penugasan, terima/tolak/mulai/selesai. Baris sopir dikunci (`lockForUpdate`) agar dua Admin tidak bisa memberi sopir yang sama dua tugas bentrok. |
| `app/Http/Controllers/Admin/UserController.php` | Membuat dan mengubah akun, profil sopir, dan izin Staf. |
| `app/Http/Controllers/Admin/AssignmentController.php` | Menerima form penugasan. |
| `app/Http/Controllers/Admin/ScheduleController.php` | Jadwal 14 hari untuk mobil dan sopir. |
| `app/Http/Controllers/Driver/TaskController.php` | Dashboard sopir. `own()` mengembalikan 404 untuk tugas milik sopir lain. |
| `app/Http/Controllers/Staff/DashboardController.php` | Daftar terlambat, kembali hari ini, diambil hari ini dan besok. |
| `routes/web.php` | URL `/admin/...` untuk operasional kini dipakai Admin dan Staf, dibatasi per permission. |
| `RentalService`, `BookingService`, `PaymentService` | Tambahan kecil: syarat sopir saat serah terima, dan penutupan tugas saat kembali, batal, atau kedaluwarsa. |
| `tests/Feature/DriverStaffTest.php` | 9 tes untuk tahap ini. |

## 7. Perbedaan dan perubahan yang perlu diketahui

- PRD menulis Staf memakai URL `/staff/*`. Di sini hanya dashboard yang di `/staff/dashboard`; halaman operasional dipakai bersama di `/admin/...` agar tidak ada kode ganda. Pembatasan aksesnya tetap per permission.
- Tombol **refund** kini hanya untuk yang boleh memverifikasi pembayaran (Admin), walaupun Staf diberi izin mencatat pembayaran.
- Satu tes tahap 8 di `RentalTest.php` diubah, karena Staf sekarang memang boleh mencatat serah terima.
- Tarif sopir yang dibayar pelanggan tetap diambil dari Pengaturan, bukan per sopir.

## 8. Coba manual

1. Buat akun sopir, buat pemesanan "Dengan sopir", setujui, tugaskan.
2. Buat pemesanan kedua di jam yang sama: sopir tadi tidak boleh muncul di pilihan.
3. Masuk sebagai sopir di HP, terima tugas.
4. Masuk sebagai Staf, pastikan menu Mobil, Pengguna, dan Pengaturan tidak ada.
