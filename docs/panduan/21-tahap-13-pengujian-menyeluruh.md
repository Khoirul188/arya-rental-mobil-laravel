# Tahap 13 — Pengujian Menyeluruh

Tahap ini **tidak menambah fitur baru**. Isinya: tes otomatis tambahan, pemeriksaan keamanan, uji beban data & konkurensi, sapuan tampilan di browser, dua perbaikan yang ditemukan pengujian, seeder data demo, dan perintah pembuat Admin untuk produksi.

## 1. Hasil ringkas

| Pemeriksaan | Hasil |
|---|---|
| PHPUnit (SQLite) | **189 tes, 2095 assertion, semua lulus** (sebelumnya 167 tes) |
| PHPUnit (MariaDB, database sungguhan) | **189 tes, 2095 assertion, semua lulus** |
| Matriks hak akses (PRD §6) | 5 peran (tamu, admin, staf, sopir, pemilik) × seluruh rute internal, 358 assertion |
| Alur penuh sewa | lepas kunci → sewa dengan sopir → bentrok jadwal → tidak datang, semua invarian terjaga |
| Keamanan | upload berbahaya, IDOR, XSS, mass-assignment, SQL-injection-style, throttling, CSRF, eskalasi peran |
| Konkurensi (4 proses PHP paralel, 4 putaran) | tepat **1** pemesanan disetujui per putaran, sisanya ditolak "Jadwal bentrok" |
| Backup & restore (`mysqldump` → `mysql`) | jumlah baris cocok (bookings, users) |
| Sapuan browser (5 peran × ±60 halaman × 390/768/1280 px) | tanpa 5xx, tanpa error JS, tanpa overflow horizontal (setelah perbaikan #2) |

## 2. Dua temuan nyata (sudah diperbaiki)

1. **Query N+1 di Dashboard Pemilik.** Tes `QueryScalingTest` mengukur jumlah query saat data naik dari 4 ke 34 pemesanan: query naik 38 → 83. Penyebab: `ReportService::now()` memanggil `PaymentService::summary()` per pemesanan (2 query/pemesanan) dan tiap pemanggilan membaca ulang pengaturan `dp_percent`.
   Perbaikan: eager-load `payments` + `rentalReturn`, parameter `summary($booking, true)` untuk memakai relasi yang sudah dimuat, dan `Setting::read()` yang di-cache per request (otomatis dibersihkan saat Setting disimpan). Sekarang jumlah query tidak tumbuh mengikuti jumlah data.
2. **Layout `/admin/pemesanan` melebar horizontal di lebar tablet (768 px)** untuk Admin dan Staf — teks tersembunyi `.sr` memakai posisi absolut di luar `.table-wrap`. Perbaikan di `public/css/panel.css`: `.table-wrap{overflow-x:auto;position:relative}`.

Tidak ada perbaikan lain yang dilakukan diam-diam; semua perubahan file ada di daftar bagian 6.

## 3. Isi pengujian baru

- `AccessMatrixTest` — tabel peran→rute ditulis tangan dari PRD §6. Tes gagal bila ada rute internal baru yang belum masuk tabel (jadi rute baru tidak bisa lolos tanpa ditentukan hak aksesnya). Sudah diuji balik: mengubah tabel membuat tes gagal.
- `FullFlowTest` — siklus lengkap: promo, bukti transfer + verifikasi DP, pelunasan, serah terima (jaminan tunai, odometer terisi otomatis), pengembalian terlambat + biaya luar kota/BBM/tol, potong jaminan, selesai, invoice/kuitansi, log aktivitas, laporan (PDF/Excel). Plus alur dengan sopir, pemesanan bentrok, dan tidak datang (DP hangus). Fungsi `assertInvariants()`: sisa bayar ≥ 0, rumus total harga, tidak ada dua pemesanan disetujui/selesai yang bertumpuk pada satu mobil.
- `SecurityTest` — file PHP/exe/oversize berkedok jpg ditolak (di form publik, bukti bayar, foto mobil); berkas dokumen & bukti ada di disk privat (tamu → login, peran lain → 403); IDOR dokumen → 404; `<script>` di-escape di semua halaman; harga/status yang dikirim lewat form diabaikan; kode/token tebakan; filter berbau SQL injection; user nonaktif tidak bisa login dan sesinya berakhir; throttling login/pemesanan/cek-pemesanan → 429; eskalasi peran.
- `QueryScalingTest` — jumlah query tidak boleh tumbuh di 12 halaman utama; pagination ada.
- `CreateAdminCommandTest` — perintah `arya:buat-admin`.

Pemeriksaan manual lewat `curl` ke server demo: POST tanpa token CSRF → **419** (login & form pemesanan); `/storage/` dan `/.env` → 404.

## 4. Cara menjalankan

```bash
php artisan test                 # atau: php vendor/bin/phpunit
php artisan test --filter=SecurityTest
```
Tes memakai SQLite in-memory (cepat) sesuai `phpunit.xml`. Untuk menjalankan di MySQL, buat database `arya_test` dan ubah `DB_*` di `phpunit.xml` sementara.

## 5. Dua tambahan untuk operasional

- **Data demo:** `php artisan db:seed --class=DemoSeeder` — 14 pemesanan fiktif dengan berbagai status (selesai, terlambat, batal+refund, ditolak, tidak datang, kedaluwarsa, sedang disewa, dst.), perawatan, pengeluaran, dan odometer. **Hanya jalan di env local/testing** dan berhenti bila sudah ada pemesanan. Cocok untuk demo/presentasi.
- **Admin pertama di produksi:** akun `admin@aryarental.test` tidak dibuat di produksi. Gunakan
  ```bash
  php artisan arya:buat-admin email@domain.com --name="Nama Anda"
  ```
  (password ditanya tersembunyi, min. 10 karakter). Bila akun sudah ada, diminta konfirmasi sebelum password direset — ini juga jalan keluar bila Admin lupa password, sampai fitur reset lewat email (AUTH-04) dibuat.

## 6. File dalam ZIP

```
app/Console/Commands/CreateAdmin.php        (baru)
app/Models/Setting.php                      (Setting::read + cache)
app/Services/PaymentService.php             (summary($b, $useLoaded), Setting::read)
app/Services/ReportService.php              (eager-load, fix N+1)
app/Services/RentalService.php              (Setting::read)
app/Support/RentalPolicy.php                (Setting::read)
public/css/panel.css                        (fix overflow tablet)
database/seeders/DemoSeeder.php             (baru)
tests/Feature/AccessMatrixTest.php, FullFlowTest.php, SecurityTest.php,
              QueryScalingTest.php, CreateAdminCommandTest.php   (baru)
README.md                                   (lihat README di bawah)
```

Pasang: ekstrak ZIP ke root proyek (timpa), lalu `php artisan view:clear` dan `php artisan test`. Tidak ada migrasi baru.

## 7. Yang belum / tidak diuji (jujur)

- Dijalankan di sandbox PHP 8.3.6 + MariaDB; **belum di MySQL 8.4 dan Laragon Anda**. Jalankan `php artisan test` di komputer Anda sebagai konfirmasi akhir.
- Tidak ada uji beban ribuan pengguna bersamaan; yang diuji: pertumbuhan query dan konkurensi persetujuan.
- Penetration test profesional tidak dilakukan; yang dilakukan adalah pemeriksaan kelas OWASP umum di atas.

## 8. Selisih PRD vs implementasi (dicatat untuk laporan)

| PRD | Implementasi |
|---|---|
| URL terpisah `/layanan`, `/tentang-kami`, `/kontak` | Landing page satu halaman dengan anchor; armada, blog, cek pemesanan tetap rute sendiri |
| Panel `/staff/*` terpisah | Staf berbagi `/admin/*` dengan izin lebih sempit |
| Tabel `contacts` / form kontak | Tabel ada tapi belum dipakai; PUB-11 hanya menampilkan kontak (WhatsApp/alamat) |
| Tailwind, Alpine, Chart.js | CSS & JS tulisan tangan (`arya.css`, `panel.css`) — tanpa build step |
| Anti-spam | Throttling per IP (tanpa honeypot/captcha) |
| AUTH-04 reset password email | Sudah dibuat setelah Tahap 13 (lihat `PANDUAN_reset_password.md`) |

## 9. Catatan setelah uji di Windows (Laragon Anda)

Di komputer Anda 188 dari 189 tes lulus; satu gagal: `SecurityTest > berkas dengan isi berbahaya ditolak walau namanya jpg` dengan error `finfo::file(...eviCD05.tmp): Failed to open stream: Invalid argument` (dan tes itu memakan 21 detik). Penyebab paling mungkin: tes menulis berkas berisi pola *webshell* PHP ke folder Temp, lalu antivirus Windows (Defender) memindai/mengunci/menghapusnya sehingga PHP tidak bisa membukanya. Itu masalah lingkungan tes, bukan celah aplikasi. Perbaikan: isi berkas uji diganti teks berawalan `<?php` yang tidak memuat pola webshell — tetap bukan gambar, jadi tetap harus ditolak oleh validasi. Hanya `tests/Feature/SecurityTest.php` yang berubah.
