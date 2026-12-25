# Arya Rental — Tahap 10: Pemilik, Laporan, dan Pengeluaran

Tahap ini menambah dashboard Pemilik, halaman Laporan, dan menu Pengeluaran.
Ada **satu migrasi baru**. Tidak ada paket baru.

## 1. Pasang

Tahap 9 harus sudah terpasang.

1. Cadangkan folder `D:\rental mobil\arya-rental` dan databasenya (di Laragon: tombol **Database**, lalu ekspor).
2. Ekstrak `tahap-10.zip`, lalu salin isi folder `tahap-10` (app, database, public, resources, routes, tests) ke folder proyek. Pilih **Replace** jika ditanya.
3. Di terminal Laragon:

```
cd "D:\rental mobil\arya-rental"
php artisan migrate
php artisan optimize:clear
php artisan test
```

4. Di browser tekan **Ctrl+F5**.

`php artisan migrate` hanya menambah dua kolom di tabel `expenses`. Data lama tidak diubah. Jangan pakai `migrate:fresh`, karena itu menghapus semua data.

## 2. Arti angka di laporan

| Angka | Cara hitung |
|---|---|
| Pendapatan | Pembayaran **terverifikasi** pada periode (menurut tanggal verifikasi) dikurangi refund |
| Pengeluaran | Catatan di menu Pengeluaran menurut tanggalnya |
| Estimasi keuntungan | Pendapatan dikurangi pengeluaran |
| Nilai kontrak | Total sewa (plus denda) dari pemesanan disetujui atau selesai yang **mulai** pada periode, sudah dibayar ataupun belum |
| Disewa / Hari sewa | Sewa yang mobilnya benar-benar diserahkan pada periode |
| Tagihan belum lunas | Sisa tagihan pemesanan disetujui, kondisi saat ini |

Karena dasarnya berbeda, satu mobil bisa punya pendapatan tetapi "0 kali disewa": pelanggan sudah membayar, mobilnya belum diambil.

Keuntungan ini perkiraan kas, bukan laporan akuntansi. Penyusutan mobil, cicilan, dan gaji hanya ikut terhitung jika Anda mencatatnya sebagai pengeluaran.

## 3. Pengeluaran

- Admin: buka **Pengeluaran**, isi tanggal, kategori, mobil (atau Umum), jumlah, keterangan, dan foto nota jika ada.
- Staf: hanya bisa jika di menu **Pengguna** dicentang **Boleh mencatat pengeluaran**. Staf hanya melihat catatannya sendiri dan tidak bisa menghapus.
- Salah input: Admin menekan **Hapus**, lalu catat ulang. Baris yang dihapus tetap ada di database beserta siapa yang menghapus, tetapi tidak ikut dihitung.
- Tanggal masa depan ditolak.

## 4. Pemilik

Masuk dengan akun role Pemilik (contoh lokal: `owner@aryarental.test`).

- **Dashboard**: uang bulan ini, kondisi operasional sekarang, grafik 6 bulan.
- **Laporan**: pilih periode, lalu lihat ringkasan, pengeluaran per kategori, performa mobil dan sopir, serta riwayat pembayaran dan pengeluaran.

Pemilik hanya membaca. Admin juga bisa membuka Laporan.

## 5. Penjelasan kode

| File | Isi |
|---|---|
| `app/Services/ReportService.php` | Semua rumus laporan ada di satu tempat ini. |
| `app/Support/Period.php` | Membaca rentang tanggal dari URL; tanggal tidak valid diabaikan, tanggal terbalik ditukar. |
| `app/Http/Controllers/ReportController.php` | Halaman Laporan. |
| `app/Http/Controllers/Owner/DashboardController.php` | Ringkasan Pemilik. |
| `app/Http/Controllers/Admin/ExpenseController.php` | Catat, lihat nota, hapus pengeluaran. Nota disimpan privat. |
| `app/Enums/ExpenseCategory.php` | Daftar kategori. Ubah di sini jika perlu kategori lain. |
| `database/migrations/2026_12_14_000001_...` | Kolom `deleted_at` dan `deleted_by`. |
| `resources/views/reports/*`, `owner/dashboard`, `expenses/index` | Tampilan. Grafik dibuat dengan HTML dan CSS biasa, tanpa library. |
| `tests/Feature/ReportTest.php` | 5 tes: angka laporan, refund, hak akses, izin Staf, validasi. |

## 6. Coba manual

1. Sebagai Admin, catat dua pengeluaran (satu untuk mobil tertentu, satu umum).
2. Buka Laporan, cocokkan pendapatan dengan menu Pembayaran pada periode yang sama.
3. Hapus satu pengeluaran, pastikan totalnya berkurang.
4. Masuk sebagai Pemilik, pastikan hanya ada menu Dashboard dan Laporan.

## 7. Belum dikerjakan

- Unduh laporan PDF/Excel dan invoice PDF (tahap 11). Sementara ini bisa memakai Ctrl+P lalu "Save as PDF"; riwayat yang tercetak hanya 10 baris yang sedang tampil, sedangkan angka ringkasannya lengkap.
- Riwayat pemeliharaan mobil (CAR-06) dan halaman riwayat pelanggan (CUST-02). Keduanya ada di PRD tetapi belum dibuat dan tidak tercantum di daftar tahap.
- Notifikasi, promo, testimoni, log aktivitas (tahap 11), dan reset password lewat email (AUTH-04).
