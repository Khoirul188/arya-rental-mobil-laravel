# Patch: kop (logo + teks) invoice, laporan, dan kuitansi

Perubahan hanya tampilan. Tidak ada migration dan tidak ada paket baru.

## Yang berubah
- Logo diperbesar dari 48x42 menjadi 64x56 dan diberi jarak 14 px ke teks.
- Invoice PDF: logo di kiri, di kanannya nama usaha (oranye), alamat, lalu WhatsApp dan email. Blok INVOICE, nomor, tanggal, dan status tetap di kanan.
- Laporan PDF: logo di kiri, di kanannya nama usaha, judul laporan, lalu catatan pembuatan.
- Kuitansi cetak: logo di kiri nama usaha dan alamat (sebelumnya logo ada di atas nama).

## File di ZIP
- resources/views/pdf/invoice.blade.php
- resources/views/pdf/report.blade.php
- resources/views/receipt.blade.php
- app/Support/Pdf.php dan public/images/logo-arya-rental-pdf.svg (dari patch logo sebelumnya, ikut dimasukkan agar ZIP ini lengkap)

## Cara pasang
1. Salin folder `app`, `resources`, dan `public` dari ZIP ke proyek (timpa).
2. Jalankan `php artisan optimize:clear`.
3. Unduh ulang invoice dan laporan PDF, lalu buka kuitansi untuk melihat hasilnya.

## Mengubah ukuran logo
Ukuran ada di atribut `width="64" height="56"` pada tiga tampilan di atas. Pertahankan perbandingan 8:7 agar logo tidak gepeng.
