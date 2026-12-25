# Panduan Tahap 4: Landing Page (desain oranye)

Panduan ini menggantikan tahap 4 versi navy. Syarat: tahap 2 (database) dan tahap 3 (login) sudah dipasang.

## 1. Salin file

Ekstrak `arya-rental-tahap-4-oranye.zip`, lalu salin isi folder `tahap-4` ke `D:\rental mobil\arya-rental` dan pilih timpa (replace).

File yang tertimpa: `routes/web.php`, `database/seeders/DatabaseSeeder.php`, `tests/Feature/ExampleTest.php`.

Kalau tahap 4 versi navy sempat disalin, hapus: `app/Http/Controllers/HomeController.php`, folder `resources/views/landing`, dan `tests/Feature/LandingTest.php`. Hapus juga `resources/js/landing.js`, hapus baris `import './landing';` di `resources/js/app.js`, lalu jalankan `npm run build` sekali.

## 2. Salin gambar

Salin isi folder `docs/images` dari prototype ke `public/images`. Hasilnya:

```text
public/images/
  logo-arya-rental.svg          (sudah ada di ZIP)
  hero-innova.webp
  reborn-ireng-std.webp
  toyota-fortuner-ireng.webp
  blog/dieng.jpg
  blog/toyota-avanza-2026.webp
  blog/sewa-bisnis.jpg
  armada/honda-brio-satya.webp
  armada/toyota-avanza-g.webp
  armada/toyota-innova-reborn.webp
  armada/honda-hr-v.webp
  armada/toyota-fortuner.webp
  armada/mitsubishi-pajero-sport.webp
```

Ubah nama `toyota-Innova-reborn.webp` menjadi `toyota-innova-reborn.webp` (huruf kecil). Nama foto armada harus sama dengan slug mobil. Jika foto tidak ada, tampil gambar pengganti.

## 3. Isi data contoh

```bash
php artisan db:seed --class=PublicSeeder
```

Seeder ini menambah Honda HR-V dan Toyota Fortuner, deskripsi mobil, dan tarif sopir contoh Rp150.000 per hari.

## 4. Jalankan

Pastikan `timezone` di `config/app.php` adalah `Asia/Jakarta` (tahap 1), lalu:

```bash
php artisan serve
```

Buka http://127.0.0.1:8000. Halaman publik tidak butuh `npm run dev` karena CSS dan JS ada di folder `public`.

```bash
php artisan test
```

## 5. Ganti data usaha

Ubah nomor WhatsApp (tombol "Tanya lewat WhatsApp" muncul setelah diisi):

```bash
php artisan tinker --execute="App\Models\Setting::updateOrCreate(['key'=>'whatsapp'],['value'=>'081234567890']);"
```

Kunci lain dengan cara yang sama: `driver_fee_per_day`, `emergency_phone`, `email`, `short_address`, `address`, `map_embed_url`, `owner_name`, `owner_quote`.

## Penjelasan kode

| File | Fungsi |
|---|---|
| `routes/web.php` | `/`, `/armada`, `/armada/{slug}`, `/cek-pemesanan`, ditambah route login tahap 3 |
| `app/Http/Controllers/PublicController.php` | Mengambil mobil aktif, memeriksa jadwal pencarian, dan data usaha |
| `app/Support/CarPhoto.php` | Memilih foto mobil: unggahan Admin, file di `public/images/armada`, atau gambar pengganti |
| `resources/views/components/layouts/site.blade.php` | Topbar, navbar, footer |
| `resources/views/site/*.blade.php` | Beranda, armada, detail, cek pemesanan |
| `public/css/arya.css` | CSS dari prototype Anda, ditambah beberapa baris di bagian bawah |
| `public/js/arya.js` | Menu ponsel, animasi, testimoni, validasi jadwal, estimasi biaya |

## Perbedaan dari prototype

- Empat halaman prototype menjadi URL asli (`/armada`, bukan `#armada`).
- Data mobil diambil dari database, bukan dari JavaScript.
- Tanggal masa lalu ditolak (di browser dan di server).
- Estimasi "Dengan sopir" menampilkan biaya sopir terpisah.
- Testimoni hanya tampil jika ada data dengan `is_published = 1`.
- Foto testimoni dari tautan Google diganti ikon, karena itu gambar milik situs lain.
- Alamat disamakan menjadi Panjang, Bae (prototype memakai dua alamat berbeda).
- Tautan footer "Detail & Pesan" dihapus karena halaman itu butuh mobil yang dipilih.

## Belum aktif (tahap 6)

- Tombol "Kirim Pemesanan" dan "Cek Status" masih nonaktif.
- Kode booking acak, validasi WhatsApp di server, dan cek status dengan kode + WhatsApp dibuat di tahap 6.
- Pencarian belum menyaring mobil yang sudah dipesan.
- Halaman blog dan tautan "Selengkapnya" masih statis.
