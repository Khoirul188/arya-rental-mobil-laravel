# Reset Password lewat Email, Tombol Login di Landing, dan Tombol Lihat Password

## Yang berubah

1. **Reset password lewat email (AUTH-04)**
   - Halaman login punya tautan **Lupa password?** → `/forgot-password` → email berisi tautan → `/reset-password/{token}` → password baru → kembali ke login.
   - Memakai fitur reset bawaan Laravel Fortify (token disimpan hash di tabel `password_reset_tokens`, sudah ada dari migrasi bawaan — **tanpa migrasi baru**).
   - Tautan berlaku **60 menit** dan **sekali pakai**.
   - Aturan password baru: minimal 8 karakter + konfirmasi (sama dengan form pengguna Admin).
2. **Tombol Login kecil** di pojok kanan atas landing page menggantikan 3 ikon (chat, surat, cari). Tulisannya **Login** untuk tamu dan **Dashboard** bila sudah masuk; tujuannya `/dashboard`, yang mengarahkan sesuai peran (tamu → halaman login). Di ponsel top bar memang disembunyikan, jadi tombolnya muncul sebagai item terakhir di menu burger.
3. **Tombol mata (lihat/sembunyikan password)** otomatis dipasang oleh satu skrip (`public/js/password-toggle.js`) pada **setiap** kolom password: halaman login, reset password, dan form tambah/ubah pengguna Admin. Form baru di masa depan ikut otomatis selama memuat skrip itu (layout panel sudah memuatnya); sebuah tes gagal bila ada view dengan input password yang tidak punya tombolnya.

## Keputusan keamanan (dan alasannya)

| Keputusan | Alasan |
|---|---|
| Jawaban "tautan dikirim" **sama** untuk email terdaftar atau tidak | Mencegah orang menebak email mana yang punya akun |
| Akun **nonaktif** tidak dikirimi tautan, dan reset-nya ditolak | Admin menonaktifkan akun karena alasan tertentu; reset tidak boleh jadi jalan masuk |
| Maksimal **1 email per akun per 60 detik** dan **5 permintaan/menit per IP** (form lupa & reset) | Mencegah pengiriman email beruntun (email bombing) dan tebakan token |
| Setelah reset, **semua sesi lama akun itu dihapus** (bila `SESSION_DRIVER=database`, seperti `.env.example`) | Jika password dicuri, pencuri ikut dikeluarkan |
| Reset dicatat di Log Aktivitas (`auth.password_reset`) tanpa menyimpan password | Jejak audit |
| Email berbahasa Indonesia, termasuk teks bawaan framework (`lang/id.json`) | Konsisten |

## Penting: pengiriman email

Secara bawaan `MAIL_MAILER=log`: email **tidak terkirim**, hanya ditulis di `storage/logs/laravel.log` (cari `reset-password/`). Cocok untuk pengembangan: salin tautannya ke peramban. Untuk email sungguhan, atur SMTP di `.env` (contoh ada di README bagian "Lupa password"), lalu `php artisan config:clear`. Isi `APP_NAME="Arya Rental"` agar judul email benar (judul memakai `APP_NAME`).

## Cara pasang

1. Ekstrak ZIP ke root proyek (timpa file yang sama; ada folder baru `lang/`, `app/Actions/`, `app/Http/Responses/`).
2. `php artisan optimize:clear` lalu `php artisan test`.
3. Coba: `/login` → Lupa password? → isi `staff@aryarental.test` → buka `storage/logs/laravel.log`, salin tautan `reset-password/...` → buat password baru → login.

## File dalam ZIP

```
app/Actions/Fortify/ResetUserPassword.php        (baru: validasi, tolak akun nonaktif, hapus sesi lama)
app/Http/Responses/ResetLinkSent.php, ResetLinkNotSent.php,
                    PasswordResetDone.php, PasswordResetFailed.php   (baru: jawaban Indonesia, tanpa bocor email)
app/Providers/FortifyServiceProvider.php         (aktifkan reset, tampilan, email Indonesia, pembatas)
app/Models/User.php                              (tidak kirim ke akun nonaktif, locale id)
app/Support/ActivityHooks.php                    (log reset password)
resources/views/auth/forgot-password.blade.php, reset-password.blade.php   (baru)
resources/views/auth/login.blade.php             (tautan Lupa password, pesan status, skrip mata)
resources/views/components/layouts/site.blade.php  (tombol Login, 3 ikon dihapus)
resources/views/components/layouts/panel.blade.php (memuat skrip mata)
public/js/password-toggle.js                     (baru)
public/css/arya.css, panel.css                   (gaya tombol Login & tombol mata)
lang/id.json                                     (baru: terjemahan teks email bawaan)
tests/Feature/PasswordResetTest.php              (baru, 14 tes) + AccessMatrixTest.php (rute baru = publik)
README.md, PANDUAN.md
```

## Hasil uji

- PHPUnit: **203 tes lulus di SQLite dan di MariaDB** (14 tes baru).
- Browser: reset lewat email dari awal sampai login berhasil; tombol mata mengganti `password` ↔ `text`; tombol Login tampil di 1400 px, 820 px, dan di menu ponsel (390 px); tanpa error JS.
- Tidak diuji: pengiriman SMTP sungguhan (butuh akun email Anda) dan Windows/MySQL 8.4 Anda.

## Catatan

- Tautan reset berisi email di query string (bawaan Laravel). Lindungi file `laravel.log` seperti file rahasia di produksi dan pakai `MAIL_MAILER=smtp` di sana.
- `PANDUAN_tahap_13.md` dan README sudah diperbarui (AUTH-04 tidak lagi "belum dibuat").
