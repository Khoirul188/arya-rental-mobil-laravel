# Dokumentasi Arya Rental

Folder ini berisi seluruh panduan pengerjaan per tahap, PRD, dan tangkapan layar aplikasi.

- **PRD:** [`PRD_v1.1.md`](PRD_v1.1.md)
- **Tangkapan layar:** folder [`screenshots/`](screenshots/) (dipakai di README utama)
- **Panduan per tahap:** folder [`panduan/`](panduan/), diurutkan sesuai urutan pengerjaan

> Panduan ditulis bertahap, jadi tiap berkas menggambarkan keadaan saat tahap itu dikerjakan. Bila ada perbedaan dengan tahap yang lebih baru (mis. "reset password belum ada" di tahap awal), **ikuti berkas yang bernomor lebih besar dan README utama**.

## Daftar panduan

| No | Berkas | Isi |
|---|---|---|
| 01 | [tahap 1-3](panduan/01-tahap-1-3-setup-database-auth.md) | Setup Laravel di Laragon, 24 tabel database, login, peran, dan izin |
| 02 | [tahap 4](panduan/02-tahap-4-landing-page.md) | Landing page desain oranye, katalog armada, cek pemesanan |
| 03 | [tahap 5](panduan/03-tahap-5-armada.md) | Dashboard Admin: CRUD kategori, mobil, foto, harga |
| 04 | [tahap 6](panduan/04-tahap-6-pemesanan.md) | Form pemesanan, kode booking, cek status, persetujuan Admin |
| 05 | [tahap 6 dokumen](panduan/05-tahap-6-dokumen-ktp-sim.md) | Unggah KTP/SIM saat memesan (disimpan privat) |
| 06 | [tahap 7](panduan/06-tahap-7-pembayaran.md) | Pembayaran DP/pelunasan, bukti transfer, batas bayar |
| 07 | [tahap 8](panduan/07-tahap-8-serah-terima-pengembalian.md) | Serah terima, pengembalian, denda |
| 08 | [tahap 9](panduan/08-tahap-9-sopir-dan-staf.md) | Penugasan sopir, jadwal, dashboard Sopir dan Staf |
| 09 | [tahap 10](panduan/09-tahap-10-aturan-bisnis.md) | Rancangan aturan bisnis |
| 10 | [tahap 10b](panduan/10-tahap-10b-aturan-waktu.md) | Aturan waktu pemesanan dan pembayaran |
| 11 | [tahap 10c](panduan/11-tahap-10c-pesan-admin-perpanjang-jaminan.md) | Pemesanan oleh Admin, perpanjangan sewa, jaminan |
| 12 | [tahap 10d](panduan/12-tahap-10d-staf-dan-potong-jaminan.md) | Tombol Staf dan potong jaminan otomatis |
| 13 | [tahap 11a](panduan/13-tahap-11a-ekspor-invoice-perawatan.md) | Ekspor PDF/Excel, invoice, riwayat pelanggan, perawatan mobil |
| 14 | [patch logo](panduan/14-patch-logo-invoice.md) | Logo di invoice dan kuitansi |
| 15 | [patch kop](panduan/15-patch-kop-dokumen.md) | Tata letak kop invoice, laporan, kuitansi |
| 16 | [tahap 11b](panduan/16-tahap-11b-notifikasi-promo-testimoni-log.md) | Notifikasi, promo, testimoni, log aktivitas |
| 17 | [tahap 11c](panduan/17-tahap-11c-gambar-promo-ketentuan-faq.md) | Gambar promo, foto testimoni, Ketentuan dan FAQ |
| 18 | [patch menu Konten](panduan/18-patch-menu-konten.md) | Promo/Testimoni/Ketentuan/FAQ digabung jadi menu Konten |
| 19 | [tahap 12](panduan/19-tahap-12-tidak-datang-biaya-perjalanan.md) | Tombol "Tidak datang", biaya luar kota/BBM/tol |
| 20 | [patch odometer](panduan/20-patch-odometer-mobil.md) | Odometer mobil terisi otomatis |
| 21 | [tahap 13](panduan/21-tahap-13-pengujian-menyeluruh.md) | Pengujian menyeluruh, temuan, selisih PRD |
| 22 | [reset password](panduan/22-reset-password-login-lihat-password.md) | Reset password lewat email, tombol Login, lihat password |
| 23 | [patch lupa password](panduan/23-patch-lupa-password-email.md) | Fitur lupa password aktif otomatis bila email diatur; setup Gmail |

## Tentang tangkapan layar

Diambil dari data demo fiktif (`php artisan db:seed --class=DemoSeeder`). Foto mobil dan foto hero pada tangkapan layar adalah **gambar pengganti** (siluet abu-abu), bukan foto asli Anda. Untuk mengganti dengan tampilan sebenarnya, ambil ulang tangkapan layar di komputer Anda dan timpa berkas dengan nama yang sama di `docs/screenshots/`.
