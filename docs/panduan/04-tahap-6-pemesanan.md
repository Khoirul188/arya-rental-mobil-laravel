# Panduan Tahap 6: Pemesanan

Syarat: tahap 1 sampai 5 sudah terpasang dan `php artisan test` hijau.

## 1. Salin file

Commit dulu (`git add . && git commit -m "tahap 5"`), lalu ekstrak `arya-rental-tahap-6.zip` dan salin isi folder `tahap-6` ke `D:\rental mobil\arya-rental` (pilih timpa).

Tidak ada migrasi atau seeder baru. Tabelnya sudah dibuat di tahap 2.

## 2. Jalankan (Terminal Laragon)

```bash
php artisan optimize:clear
php artisan test
php artisan serve
```

Setelah memperbarui halaman, tekan Ctrl+F5 agar CSS dan JS lama di browser ikut diganti.

## 3. Coba alurnya

1. Buka http://127.0.0.1:8000/armada, pilih jadwal, lalu tekan **Pesan**.
2. Isi form dan kirim. Catat kode booking (contoh `AR-7KQ2M9XD`).
3. Buka **Cek Pemesanan**, masukkan kode dan nomor WhatsApp.
4. Masuk sebagai Admin, buka menu **Pemesanan**, lalu **Detail**.
5. Tekan **Setujui**, lalu **Hubungi via WhatsApp** untuk memberi tahu pelanggan.

## 4. Aturan yang diterapkan

| Aturan | Keterangan |
|---|---|
| Lama sewa | Per 24 jam, sisanya dibulatkan ke atas. Maksimal 90 hari (asumsi) |
| Kode booking | `AR-` ditambah 8 karakter acak, tanpa 0, O, 1, dan I |
| Harga | Disalin ke pemesanan, tidak berubah walau harga mobil diubah |
| Jadwal | Hanya pemesanan **disetujui** dan jadwal perawatan yang memblokir mobil |
| Persetujuan | Jadwal diperiksa ulang dengan baris mobil dikunci, jadi tidak bisa dobel |
| Cek status | Wajib kode dan nomor WhatsApp. Nama dan alamat tidak ditampilkan |
| Tolak / batalkan | Wajib alasan, dan alasan terlihat oleh pelanggan |
| Anti-spam | Kirim form 5 kali per menit, cek status 10 kali per menit, maksimal 3 pengajuan menunggu per nomor |

## 5. Penjelasan kode

| File | Fungsi |
|---|---|
| `app/Services/BookingService.php` | Inti: simpan pengajuan, setujui, tolak, batalkan, riwayat status |
| `app/Models/Car.php` | Tambahan `availableBetween`: mencari mobil yang tidak bentrok |
| `app/Http/Requests/StoreBookingRequest.php` | Validasi form publik di server |
| `app/Http/Controllers/BookingController.php` | Kirim pemesanan, halaman berhasil, cek status |
| `app/Http/Controllers/Admin/BookingController.php` | Daftar, detail, dan keputusan Admin |
| `app/Support/Phone.php` | Menyamakan format nomor (`+62` menjadi `0`) |
| `resources/views/admin/bookings/*` | Halaman pemesanan di dashboard |
| `tests/Feature/BookingTest.php` | 11 tes alur pemesanan |

## 6. Belum dibuat

- Pembayaran, DP, dan status kedaluwarsa otomatis (tahap 7). Batas bayar belum diisi supaya pemesanan yang disetujui sekarang tidak kedaluwarsa sebelum ada cara membayar.
- Serah terima, pengembalian, dan status Selesai (tahap 8).
- Penugasan sopir (tahap 9). Untuk sementara Admin memastikan sendiri sopirnya tersedia.
- Unggah KTP/SIM: diperiksa lewat WhatsApp atau saat serah terima.
- Pesan WhatsApp belum terkirim otomatis. Tombolnya hanya membuka WhatsApp dengan pesan siap kirim.
