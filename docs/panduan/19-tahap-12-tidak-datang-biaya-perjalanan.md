# Tahap 12: Tombol "Tidak Datang" dan Biaya Luar Kota, BBM, Tol

Patch ini dipasang di atas tahap 11c dan patch menu Konten.

## 1. Tombol "Tidak Datang"
Di halaman detail pemesanan, bagian **Serah Terima & Pengembalian**, muncul kotak "Pelanggan tidak datang" dengan tombol **Tandai Tidak Datang**. Tombol hanya muncul jika:
- pemesanan sudah **Disetujui**,
- **jadwal mulai sudah lewat**, dan
- mobil **belum diserahkan**.

Yang terjadi setelah ditekan (Admin dan Staf boleh):
- Status menjadi **Tidak datang** (merah). Jadwal mobil langsung bebas, jadi bisa dipesan orang lain.
- Penugasan sopir yang masih aktif dibatalkan.
- **DP tidak dikembalikan**, sesuai aturan yang sudah kita sepakati. Jumlah DP yang ditahan ditulis di riwayat status.
- Kalau pelanggan sudah membayar lebih dari DP (misalnya lunas), **kelebihan di atas DP** bisa dikembalikan lewat menu Pembayaran. Nominal DP tidak bisa direfund (sistem menolak).
- Tercatat di Log Aktivitas, dan Admin dapat notifikasi.
- Pelanggan melihat status "Tidak datang" di halaman Cek Pemesanan, dan aturan ini muncul otomatis di bagian Ketentuan landing page.
- Ditolak jika masih ada bukti pembayaran yang menunggu diperiksa. Periksa dulu buktinya.

Tindakan ini tidak bisa dibatalkan. Kalau salah tekan, buat pemesanan baru.

## 2. Biaya Luar Kota, BBM, Tol dan Parkir
Form **Catat Pengembalian** sekarang punya kolom: Biaya luar kota, Biaya BBM, Biaya tol dan parkir (selain Kerusakan dan Biaya lain yang sudah ada). Di bawahnya ada pengingat BBM awal mobil.
- Semua biaya otomatis masuk **total tagihan** dan harus lunas sebelum pemesanan bisa diselesaikan (atau dipotong dari jaminan tunai, seperti biasa).
- Muncul terinci di detail pemesanan, **kuitansi**, dan **invoice PDF**. Hanya baris yang nilainya di atas nol yang ditampilkan.
- Jika ada biaya, **catatan wajib diisi** (seperti aturan kerusakan).
- Nilai negatif atau bukan angka ditolak.

Catatan: biaya diisi manual oleh staf saat mobil kembali. Tarif otomatis per km atau per hari belum dibuat, karena tarif luar kota rental Anda belum ditentukan. Kalau mau, cukup beri tahu aturannya.

## Cara pasang
1. Ekstrak ZIP ke `D:\rental mobil\arya-rental` dan timpa file yang sama.
2. Jalankan:
```
php artisan migrate
php artisan view:clear
php artisan route:clear
```
Migrasi menambah 3 kolom ke tabel `rental_returns`. Data lama tidak berubah.

## Pengujian
161 tes lulus (SQLite dan MariaDB), 11 tes baru: 7 untuk tidak datang (sebelum jadwal ditolak, DP ditahan, jadwal bebas, refund kelebihan, sudah diserahkan ditolak, hak akses, tampilan status) dan 4 untuk biaya perjalanan. Tampilan dicek di browser. Belum diuji di MySQL 8.4 Anda.
