# Tahap 11b: Notifikasi, Promo, Testimoni, dan Log Aktivitas

Memenuhi SYS-01, SYS-02, WEB-01, dan WEB-02 pada PRD. Ada 1 migration baru, tidak ada paket baru, dan tidak perlu menjalankan seeder lagi (izin `activity-logs.view` sudah ada sejak tahap 3).

## Cara pasang
1. Salin folder `app`, `database`, `public`, `resources`, `routes`, dan `tests` dari ZIP ke proyek (timpa).
2. Jalankan:
   ```
   php artisan migrate
   php artisan optimize:clear
   ```
3. Login sebagai Admin. Menu baru: **Promo**, **Testimoni**, **Log Aktivitas**, dan tombol **Pemberitahuan** (lonceng) di kanan atas semua dashboard.
4. Jalankan tes: `php vendor/bin/phpunit` (137 tes).

## 1. Log aktivitas (SYS-02)
Menu **Log Aktivitas** (hanya Admin) menampilkan waktu, pengguna, keterangan, dan IP. Bisa disaring dengan kata kunci, jenis, pengguna, dan tanggal. Log hanya bisa dibaca.

Yang dicatat:
- Login berhasil, logout, dan login gagal (hanya email yang dicoba, kata sandi tidak pernah ditulis).
- Pemesanan: diajukan, disetujui, ditolak, dibatalkan, diperpanjang, selesai, kedaluwarsa, dan penyelesaian jaminan.
- Pembayaran: dicatat, diverifikasi, ditolak, dan dipotong dari jaminan.
- Serah terima, pengembalian, penugasan sopir beserta perubahan statusnya, dan perawatan mobil.
- Tambah, ubah, dan hapus: Mobil (termasuk perubahan harga dengan nilai lama dan baru), Kategori, Pengguna, Pengeluaran, Pengaturan, Promo, dan Testimoni.

Perubahan kata sandi hanya ditulis "password diubah", tanpa nilainya.

Cara kerjanya: pencatatan dipasang sebagai event model (`app/Support/ActivityHooks.php` dan trait `LogsActivity`), jadi tidak ada jalur yang terlewat dan service tidak perlu diubah satu per satu. Tambah, ubah, dan hapus hanya dicatat jika ada pengguna yang login, sehingga seeder dan factory tidak memenuhi log. Jika pencatatan gagal, pekerjaan utamanya tetap berjalan.

## 2. Pemberitahuan internal (SYS-01)
Tombol lonceng di kanan atas menampilkan jumlah yang belum dibaca. Halaman **Pemberitahuan** berisi daftar. Mengklik satu pemberitahuan menandainya dibaca lalu membuka halaman tujuannya. Setiap akun hanya bisa membuka miliknya sendiri.

| Kejadian | Penerima |
|---|---|
| Pesanan baru dari website | Akun yang boleh menyetujui pemesanan (Admin) |
| Bukti pembayaran baru dari pelanggan | Akun yang boleh memverifikasi pembayaran (Admin) |
| Pemesanan kedaluwarsa karena belum dibayar | Akun yang boleh menyetujui pemesanan |
| Sopir ditugaskan | Sopir yang bersangkutan |
| Sopir menerima atau menolak tugas | Akun yang boleh mengelola sopir |

Pesanan yang dibuat Admin sendiri tidak memicu pemberitahuan. Pemberitahuan muncul saat halaman dimuat. Belum ada pembaruan otomatis tanpa memuat ulang halaman, dan belum ada kiriman ke WhatsApp atau email.

## 3. Promo (WEB-01)
Menu **Promo** (Admin): kode, judul, deskripsi, jenis potongan (persen 1-100, atau rupiah tetap), tanggal mulai, tanggal selesai (termasuk hari itu), dan status aktif.

- Promo yang aktif dan periodenya mencakup hari ini tampil di landing page (maksimal 3, bagian "Penawaran yang sedang berlaku", sebelum Testimoni).
- Pelanggan memasukkan kode di kolom **Kode Promo (opsional)** pada form pemesanan. Admin juga punya kolom yang sama di form Pemesanan Baru. Kode tidak peka huruf besar/kecil.
- Kode yang tidak ada, nonaktif, belum mulai, atau sudah lewat menolak pemesanan dengan pesan di kolom kode (tidak ada pemesanan yang tersimpan).

Aturan yang saya pilih (ini asumsi, bisa diubah di `Promo::discountFor()` dan `Promo::findUsable()`):
- Potongan hanya untuk tarif mobil, tidak untuk biaya sopir.
- Potongan tetap tidak melebihi tarif mobil, jadi total tidak pernah negatif.
- Periode promo dicek berdasarkan tanggal pengajuan, bukan tanggal sewa.
- Potongan dihitung sekali saat pengajuan dan disalin ke pemesanan (`discount_amount`, `promo_code`). Mengubah atau menghapus promo tidak mengubah pemesanan lama.
- Saat sewa diperpanjang, potongan tetap sama dan tidak dihitung ulang.
- Tidak ada batas jumlah pemakaian per kode. Kalau perlu kuota, beri tahu saya.

Potongan tampil di rincian Admin, ringkasan publik, dan invoice PDF (baris "Diskon" sudah ada sebelumnya). Estimasi harga di form publik belum memasukkan promo; potongan dihitung saat pengajuan dikirim.

Migration `2026_12_21_000001_add_promo_to_bookings` menambah kolom `promo_id` dan `promo_code` pada `bookings`.

## 4. Testimoni (WEB-02)
Menu **Testimoni** (Admin): nama pelanggan, isi (maksimal 400 karakter), bintang 1-5, dan status tayang. Tombol Tayangkan atau Sembunyikan mengubah status dengan satu klik. Landing page menampilkan maksimal 4 testimoni tayang terbaru, sekarang dengan bintang. Isi testimoni di-escape, jadi tidak bisa menyisipkan HTML atau skrip.

Saya sengaja tidak membuat testimoni dan promo contoh di seeder, supaya website tidak berisi ulasan palsu. Isi lewat menu setelah Anda punya testimoni asli.

## Hak akses
- Promo, Testimoni: Admin (izin `settings.manage`).
- Log Aktivitas: Admin (izin `activity-logs.view`). Staf, Sopir, dan Pemilik mendapat 403.
- Pemberitahuan: semua akun internal yang aktif, hanya miliknya sendiri.

## Hasil uji
- SQLite: 137 tes lulus (24 baru), MariaDB: 137 tes lulus.
- Browser: alur Admin membuat promo dan testimoni, pelanggan memesan dengan kode salah lalu benar, lonceng dan halaman pemberitahuan, log dan filternya, dan tampilan ponsel 390 px tanpa gulir samping.
- Belum diuji di MySQL 8.4 dan versi paket di komputer Anda.

## File di ZIP
Model: `Concerns/LogsActivity`, `Promo`, `Testimonial`, `Booking`, `User`, `Car`, `Category`, `Expense`, `Setting`. Support: `Activity`, `ActivityHooks`, `Notice`. Notifikasi: `InternalNotice`. Controller: `Admin/PromoController`, `Admin/TestimonialController`, `Admin/ActivityLogController`, `NotificationController`, serta perubahan kecil di `BookingController`, `PaymentController`, `PublicController`. Service: `BookingService`, `PaymentService`, `DriverService`. Request: `StoreBookingRequest`, `AdminBookingRequest`. Route, view, CSS, migration, dan `tests/Feature/ActivityNoticePromoTest.php`.
