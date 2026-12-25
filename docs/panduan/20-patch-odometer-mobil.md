# Patch: Odometer Mobil

Patch ini dipasang di atas tahap 12.

## Yang berubah
1. **Odometer jadi data mobil.** Di Tambah Mobil dan Ubah Mobil ada kolom **Odometer saat ini (km)**, wajib diisi saat menambah mobil.
2. **Form serah terima terisi otomatis** dari odometer mobil. Staf tinggal memeriksa dan mengubahnya jika angka di dasbor berbeda. Angka yang lebih kecil dari odometer mobil ditolak.
3. **Form pengembalian terisi otomatis** dari odometer awal. Staf cukup mengganti dengan angka akhir. Angka yang lebih kecil dari odometer awal tetap ditolak (aturan lama).
4. **Odometer mobil diperbarui otomatis** setelah pengembalian disimpan. Pemakaian km tetap dihitung dari selisih awal dan akhir.

## Aturan pengubahan manual (sesuai persetujuan Anda)
- Hanya **Admin** yang bisa mengubah odometer lewat Ubah Mobil. Staf tidak punya akses halaman itu.
- Perubahan manual **tercatat di Log Aktivitas** (angka lama dan baru).
- Saat mobil **sedang disewa** (sudah diserahkan, belum kembali), odometernya tidak bisa diubah. Pembaruan otomatis setelah pengembalian tidak dicatat sebagai "ubah manual" karena sudah bagian dari catatan pengembalian.

## Cara pasang
1. Ekstrak ZIP ke `D:\rental mobil\arya-rental` dan timpa file yang sama.
2. Jalankan:
```
php artisan migrate
php artisan view:clear
```
3. Migrasi mengisi odometer mobil yang sudah ada dari angka tertinggi di catatan serah terima dan pengembalian. Mobil yang belum pernah disewa bernilai 0, jadi **buka Ubah Mobil dan isi odometer aslinya** satu per satu.

## Pengujian
167 tes lulus (SQLite dan MariaDB), 6 tes baru: wajib dan tidak boleh negatif, form terisi otomatis, serah terima di bawah angka mobil ditolak, pembaruan otomatis setelah pengembalian, hak akses dan log, serta larangan ubah saat disewa. Pengisian awal dari data lama sudah dicoba. Belum diuji di MySQL 8.4 Anda.
