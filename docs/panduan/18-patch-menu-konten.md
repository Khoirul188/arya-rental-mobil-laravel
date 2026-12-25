# Patch: Menu "Konten"

Menu Promo, Testimoni, Ketentuan, dan FAQ di sidebar dijadikan **satu menu bernama Konten**. Di dalam halaman Konten ada tab pindah cepat: **Promo | Testimoni | Ketentuan | FAQ**. Tab tetap muncul di halaman Ubah, jadi Anda tidak perlu kembali ke sidebar.

Hanya tampilan yang berubah. Alamat halaman, izin (hanya Admin), dan isi fitur tetap sama.

## Cara pasang
1. Ekstrak ZIP ke `D:\rental mobil\arya-rental` dan timpa file yang sama.
2. Jalankan `php artisan view:clear` lalu muat ulang halaman (Ctrl+F5).

Tidak ada migrasi. Patch ini berlaku di atas tahap 11c. 150 tes lulus; tampilan dicek di desktop dan ponsel (390 px).
