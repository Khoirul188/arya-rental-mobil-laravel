# Logo di Invoice PDF, Laporan PDF, dan Kuitansi

Logo Arya Rental (file yang Anda kirim sama persis dengan `public/images/logo-arya-rental.svg` yang sudah dipakai di website dan dashboard) sekarang tampil di:
- **Invoice PDF** (pojok kiri atas, di samping nama usaha)
- **Laporan PDF**
- **Kuitansi cetak** (halaman cetak/simpan PDF)

## Cara pasang
1. Salin folder `app`, `resources`, dan `public` dari ZIP ke proyek, timpa file yang sama. Tidak ada migration dan tidak ada paket baru.
2. `php artisan optimize:clear`, lalu unduh ulang invoice untuk melihat hasilnya.

## Kenapa ada file logo kedua
`public/images/logo-arya-rental-pdf.svg` adalah **salinan logo khusus PDF**. Logo asli dari CorelDRAW memakai CSS di dalam SVG dan ukuran 184 mm, dan pembuat PDF (dompdf) menggambarnya raksasa menutupi seluruh halaman. Salinan ini bentuknya sama (warna #171817 dan #FE4700), tetapi berukuran tetap 48x42 dengan warna langsung di setiap bentuk. Kalau suatu saat Anda mengganti logo:
1. Ganti `logo-arya-rental.svg` (untuk website, dashboard, dan kuitansi).
2. Buat ulang `logo-arya-rental-pdf.svg` dari logo baru, dengan ukuran tetap dan tanpa `<style>`. Atau minta saya yang membuatkan.

## Perubahan kecil lain
- Kuitansi sebelumnya membaca nama usaha dari kunci yang salah, sehingga selalu tampil "Arya Rental" walaupun nama usaha diubah. Sekarang mengikuti nama usaha di Pengaturan.
- Ukuran logo bisa diubah di `resources/views/pdf/invoice.blade.php` dan `resources/views/pdf/report.blade.php` (kolom pertama tabel kepala), dan di `resources/views/receipt.blade.php`.
