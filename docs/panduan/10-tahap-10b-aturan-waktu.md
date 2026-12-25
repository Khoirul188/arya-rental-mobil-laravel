# Arya Rental — Tahap 10b: Aturan Waktu dan Revisi

Berisi hasil pembahasan alur bisnis. Tidak ada migrasi dan tidak ada paket baru.

## 1. Pasang

Tahap 10 harus sudah terpasang.

1. Cadangkan folder proyek.
2. Ekstrak `tahap-10b.zip`, salin isi folder `tahap-10b` (app, public, resources, tests) ke proyek, pilih **Replace**.
3. Di terminal Laragon:

```
cd "D:\rental mobil\arya-rental"
php artisan optimize:clear
php artisan test
```

4. Browser: **Ctrl+F5**.
5. Buka **Pengaturan**, cek bagian baru **Aturan waktu sewa**, lalu klik Simpan sekali. Jika tidak disimpan, sistem memakai nilai awal di bawah.

## 2. Aturan baru

| Aturan | Nilai awal | Diubah di |
|---|---|---|
| Pesan paling cepat sebelum jadwal mulai | 120 menit | Pengaturan |
| Durasi minimal lepas kunci | 24 jam | Pengaturan |
| Durasi minimal dengan sopir | 12 jam | Pengaturan |
| Toleransi bayar dan persetujuan setelah jadwal mulai | 60 menit | Pengaturan |
| Mobil boleh diambil lebih awal | 120 menit (dulu 24 jam) | Pengaturan |
| Jeda cuci dan cek antar sewa satu mobil | 60 menit | Pengaturan |

Akibatnya:
- Sewa 2 menit atau 1 jam ditolak dengan pesan yang jelas. Tarif tetap per hari, dibulatkan ke atas.
- Admin yang telat menyetujui tidak membuat pelanggan harus memesan ulang, asalkan belum lewat toleransi.
- Batas bayar tidak lagi mepet: paling cepat 30 menit setelah disetujui, dan boleh sampai 60 menit setelah jadwal mulai, supaya pelanggan bisa bayar tunai di tempat.
- Mobil tidak bisa dipesan tepat saat sewa sebelumnya selesai; ada jeda 60 menit. Jeda ini tidak berlaku untuk jadwal perawatan.
- Pencarian armada memakai aturan "2 jam" yang sama, jadi hasilnya cocok dengan form pemesanan.

## 3. Lokasi untuk layanan dengan sopir

Saat jenis layanan "Dengan sopir" dipilih, label berubah menjadi **Lokasi Penjemputan** dan **Lokasi Tujuan** (lengkap dengan contoh isian). Pesan error, detail pemesanan Admin, dan layar tugas sopir ikut berubah. Nama kolom di database tidak berubah.

Form juga memberi tahu durasi minimal sebelum dikirim.

## 4. Catat pembayaran oleh Admin

Pilihan **Nominal yang diterima**:
- **DP Rp...** (hanya sebelum ada uang masuk), jumlah dihitung server.
- **Bayar penuh Rp...** (setelah DP menjadi **Pelunasan Rp...**), jumlah dihitung server.
- **Nominal lain**, untuk DP hasil negosiasi. Kolom nominal baru muncul, dan **catatan wajib** diisi kecuali nominalnya kebetulan sama dengan DP atau pelunasan.

Aturan lain tidak berubah: transfer bank wajib bukti, nominal tidak boleh melebihi sisa tagihan.

## 5. Kebijakan yang disepakati dan belum otomatis

- DP **hangus** jika pelanggan tidak datang, dan **dikembalikan** jika rental yang membatalkan. Pengembalian dicatat manual lewat tombol refund, dengan nominal yang Admin tentukan. Belum ada tombol khusus "tidak datang".
- Luar kota, BBM, tol, parkir, dan makan sopir belum ada di sistem. Untuk saat ini tulis di kolom catatan atau di biaya tambahan saat pengembalian.

## 6. File yang berubah

| File | Isi |
|---|---|
| `app/Support/RentalPolicy.php` | Baru. Semua aturan waktu dan nilai awalnya. |
| `app/Http/Requests/StoreBookingRequest.php` | Validasi jarak ke jadwal mulai dan durasi minimal. |
| `app/Models/Car.php` | Jeda antar sewa pada cek ketersediaan. |
| `app/Services/BookingService.php`, `PaymentService.php`, `RentalService.php` | Toleransi persetujuan, batas bayar (`dueAt`), batas ambil lebih awal. |
| `app/Http/Controllers/Admin/PaymentController.php` | Pilihan DP, bayar penuh, nominal lain. |
| `app/Http/Controllers/Admin/SettingController.php` dan `settings/edit.blade.php` | Pengaturan aturan waktu. |
| `resources/views/site/car.blade.php`, `public/js/arya.js` | Label lokasi dan peringatan durasi. |
| `resources/views/admin/bookings/payments.blade.php`, `public/js/panel.js`, `panel.css` | Form pembayaran. |
| `tests/Feature/TimeRulesTest.php` | Baru, 7 tes. Beberapa tes lama disesuaikan dengan aturan baru. |

## 7. Berikutnya (tahap 10c)

Pemesanan oleh Admin (untuk pelanggan yang datang langsung atau lewat WhatsApp), perpanjangan sewa, dan jaminan lepas kunci.
