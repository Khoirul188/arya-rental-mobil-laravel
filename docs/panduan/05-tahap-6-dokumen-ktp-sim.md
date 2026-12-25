# Tambahan Tahap 6: Unggah KTP dan SIM

Syarat: tahap 6 sudah terpasang.

## 1. Pasang

Commit dulu, lalu ekstrak `arya-rental-tahap-6-dokumen.zip` dan salin isi folder `tahap-6-dokumen` ke proyek (pilih timpa). Tidak ada migrasi baru, tabel `booking_documents` sudah ada.

```bash
php artisan optimize:clear
php artisan test
php artisan serve
```

Tekan Ctrl+F5 di browser.

## 2. Cara kerjanya

1. Pelanggan yang memilih **Lepas kunci** wajib mengunggah foto KTP dan SIM. Pilihan **Dengan sopir** tidak meminta dokumen.
2. Foto besar dikecilkan otomatis di browser (sisi terpanjang 1600 px) sebelum dikirim.
3. Admin membuka **Pemesanan**, lalu **Detail**, dan memeriksa foto di bagian **Dokumen Pelanggan**.
4. **Setujui** ditolak sistem jika KTP atau SIM belum ada. Setelah disetujui, dokumen ditandai sudah diperiksa.

Sistem hanya memastikan fotonya ada. Keaslian, kecocokan nama, dan masa berlaku SIM tetap diperiksa Admin, dan KTP/SIM asli sebaiknya dicek lagi saat serah terima.

## 3. Keamanan

- Foto disimpan di `storage/app/private/booking-documents`, bukan folder publik, dan tidak ikut ke Git.
- Hanya pengguna dengan izin `bookings.approve` yang bisa melihatnya.
- Yang diterima hanya JPG, PNG, dan WEBP, maksimal 4 MB.
- Folder itu perlu ikut dicadangkan bersama database.
- Saat online nanti, wajib memakai HTTPS.

## 4. Jika foto gagal terunggah

Biasanya batas PHP terlalu kecil. Di Laragon: **Menu > PHP > php.ini**, ubah lalu restart:

```ini
upload_max_filesize = 8M
post_max_size = 16M
```

## 5. Hal yang perlu diketahui

- Pengajuan lepas kunci lama yang masih menunggu tidak punya dokumen, jadi tidak bisa disetujui. Tolak, lalu pesan ulang. Yang sudah disetujui tidak berubah.
- Pelanggan belum bisa mengganti foto setelah mengirim. Kalau fotonya buram, tolak dengan alasan dan minta pesan ulang.
- Dokumen dari pemesanan yang ditolak masih tersimpan. Berapa lama disimpan adalah keputusan usaha (PRD bagian 20).

## 6. File yang berubah

| File | Perubahan |
|---|---|
| `StoreBookingRequest.php` | Validasi foto KTP dan SIM |
| `BookingService.php` | Simpan dokumen, syarat persetujuan |
| `Admin/BookingController.php`, `routes/web.php` | Rute privat untuk melihat foto |
| `BookingDocument.php` | Daftar dokumen wajib |
| `site/car.blade.php`, `arya.js`, `arya.css` | Kolom unggah dan pengecil foto |
| `admin/bookings/show.blade.php`, `panel.css` | Bagian Dokumen Pelanggan |
| `BookingTest.php` | 4 tes baru |
