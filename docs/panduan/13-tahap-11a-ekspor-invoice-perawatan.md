# Tahap 11a: Invoice PDF, Ekspor Laporan, Riwayat Pelanggan, Riwayat Perawatan Mobil

Ada **1 migration baru** (kolom `maintenance_id` di tabel `expenses`) dan **1 paket baru** (dompdf).

## Cara pasang
1. Ekstrak ZIP, salin semua folder (`app`, `database`, `resources`, `routes`, `tests`) ke `D:\rental mobil\arya-rental`, timpa file yang sama.
2. Di folder proyek, jalankan berurutan:
   ```
   composer require dompdf/dompdf
   php artisan migrate
   php artisan optimize:clear
   php artisan test
   ```
   - `composer require dompdf/dompdf` memasang pembuat PDF yang disebut di PRD. Perlu internet, dan ekstensi PHP `mbstring` dan `dom` (sudah aktif di Laragon). Paket ini mengubah `composer.json` dan `composer.lock`, jadi ikut di-commit ke Git.
   - Ekspor Excel **tidak butuh paket**, cukup ekstensi PHP `zip` (aktif bawaan Laragon).
   - Harapan: **113 tes lulus**. Tanpa dompdf, 3 tes PDF dilewati (skipped), bukan gagal.

## 1. Invoice PDF
- **Admin dan Staf**: tombol **Invoice PDF** di bagian Pembayaran pada detail pemesanan yang sudah disetujui, selesai, atau dibatalkan. Bisa diunduh sebelum ada pembayaran, berguna untuk dikirim sebagai tagihan lewat WhatsApp.
- **Pelanggan**: tombol **Invoice PDF** di halaman pembayaran mereka (lewat tautan token), hanya setelah pemesanan disetujui.
- Isi: identitas usaha (dari Pengaturan), data pelanggan dan sewa, rincian biaya (hari x tarif, sopir, diskon, denda terlambat, kerusakan, biaya lain), pembayaran terverifikasi termasuk potongan jaminan, sisa tagihan, label LUNAS/BELUM LUNAS, dan rekening tujuan transfer kalau masih ada tagihan.
- Kuitansi cetak yang lama tetap ada.

## 2. Ekspor laporan
Di menu **Laporan** (Pemilik dan Admin) ada tombol **Unduh PDF** dan **Unduh Excel** sesuai periode yang sedang dipilih.
- **PDF**: ringkasan, pengeluaran per kategori, performa mobil dan sopir, daftar pembayaran, daftar pengeluaran.
- **Excel (.xlsx)**: 6 sheet: Ringkasan, Pembayaran, Pengeluaran, Per kategori, Mobil, Sopir. Angka tersimpan sebagai angka (bisa dijumlahkan), bukan teks.
- Definisi angkanya sama dengan layar Laporan.

## 3. Pelanggan dan riwayat (CUST-02)
- Menu baru **Pelanggan** (Admin dan Staf): daftar, pencarian nama atau nomor WhatsApp, jumlah pemesanan.
- Pelanggan **dikenali dari nomor WhatsApp**. Pemesanan dengan nomor sama dianggap satu orang walau ejaan nama atau alamatnya beda (nama lain ditampilkan).
- Halaman riwayat: kontak, ringkasan per status, total uang yang benar-benar dibayar (terverifikasi dikurangi refund), dan daftar semua pemesanan dengan tautan ke detailnya.
- Di detail pemesanan ada tautan **(riwayat)** di samping nama pelanggan.
- Foto KTP/SIM tidak ditampilkan di halaman ini.

## 4. Riwayat perawatan mobil (CAR-06)
Di halaman **edit mobil** (Admin) ada bagian **Riwayat Perawatan**.
- **Catat perawatan**: jenis (servis rutin, ganti oli, dll., boleh ketik sendiri), keterangan, waktu mulai, perkiraan selesai (boleh kosong), status Dijadwalkan atau Sedang dikerjakan.
- Perawatan yang masih terbuka **memblokir mobil** pada rentang waktunya: tidak muncul di pencarian dan tidak bisa disetujui atau dibuatkan pemesanan baru.
- Ditolak kalau **bentrok dengan pemesanan disetujui** yang belum dikembalikan (kode pemesanannya disebutkan), atau mobil sedang dibawa penyewa.
- **Selesaikan** (klik "Selesaikan" di baris): isi waktu selesai, biaya, dan kategori (servis atau perbaikan). Biaya > 0 **otomatis tercatat di Pengeluaran** dan masuk laporan, tepat satu kali (tidak perlu mengetik ulang).
- **Batalkan** membuka kembali jadwal mobil. Perawatan yang selesai atau dibatalkan tidak bisa diubah lagi.
- Total biaya perawatan selesai ditampilkan di atas tabel.

## Yang perlu Anda ketahui
- Status mobil (kolom Status di form mobil, Aktif/Perawatan) **tidak berubah otomatis** karena catatan perawatan. Pemblokiran jadwal memakai catatan perawatan itu sendiri. Untuk perbaikan mendadak, tetap bisa ubah status mobil manual.
- Kalau biaya perawatan dihapus dari menu Pengeluaran, catatan perawatannya tetap punya angka biaya. Hindari menghapusnya.
- PDF memakai font bawaan Helvetica. Logo belum ada di invoice. Kalau mau ditambah, kirim logonya.
- Staf bisa melihat Pelanggan dan mengunduh invoice. Perawatan dan ekspor laporan tetap tidak untuk Staf.

## Pengujian
- 113 tes lulus di SQLite dan MariaDB 10.11 (belum dicoba di MySQL 8.4 Anda). 12 tes baru: invoice (admin, pelanggan, token salah, akses), ekspor Excel (isi sheet, escape karakter khusus, XML valid), PDF, hak akses, riwayat pelanggan gabungan, perawatan (bentrok, validasi, biaya jadi pengeluaran sekali, batal, hak akses).
- Dicek di browser: unduh invoice PDF, laporan PDF, laporan Excel (dibuka ulang dengan pustaka lain), halaman Pelanggan, catat perawatan, tampilan HP tanpa geser horizontal.
- PDF dilihat sebagai gambar: tata letak rapi satu halaman.

## Berikutnya
Tahap 11b: notifikasi internal, promo, testimoni, log aktivitas. Setelah itu reset password email, tombol "tidak datang", biaya luar kota/BBM/tol, lalu tahap 12 (pengujian menyeluruh).
