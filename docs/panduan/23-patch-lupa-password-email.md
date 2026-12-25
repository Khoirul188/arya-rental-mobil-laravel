# Patch: Lupa Password Tersembunyi Sampai Email Diatur

Tautan **Lupa password?** dan halaman `/forgot-password` kini **otomatis nonaktif selama `MAIL_MAILER=log`** (email belum diatur), karena pada mode itu email tidak pernah sampai ke pengguna. Begitu `MAIL_MAILER` diganti (mis. `smtp`), fitur otomatis aktif tanpa mengubah kode.

- Paksa aktif/nonaktif: `PASSWORD_RESET_ENABLED=true` atau `false` di `.env`.
- Saat nonaktif, `/forgot-password` dan `/reset-password/...` menghasilkan 404.
- Setelah mengubah `.env`: `php artisan config:clear`.

## Mengirim email sungguhan lewat Gmail

1. Akun Google → **Keamanan** → aktifkan **Verifikasi 2 langkah**.
2. Buka halaman **Sandi aplikasi** (App Passwords) di akun Google, buat satu (nama bebas, mis. "Arya Rental"), salin 16 karakternya.
3. Isi `.env`:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailanda@gmail.com
MAIL_PASSWORD=sandiaplikasi16karakter
MAIL_FROM_ADDRESS=emailanda@gmail.com
MAIL_FROM_NAME="Arya Rental"
APP_NAME="Arya Rental"
```
4. `php artisan config:clear`, lalu coba Lupa password? dengan email salah satu akun.

Alternatif tanpa Gmail: Mailtrap (kotak surat uji coba) — isi host, port, username, password dari dashboard Mailtrap; email tidak sampai ke pengguna sungguhan, cocok untuk demo.

## File

```
config/arya.php                                   (baru)
app/Providers/FortifyServiceProvider.php          (fitur reset hanya jika diaktifkan)
resources/views/auth/login.blade.php              (tautan hanya jika rutenya ada)
tests/Feature/PasswordResetTest.php               (+1 tes: tersembunyi saat mailer log)
README.md
```
Pasang: ekstrak ke root proyek, `php artisan optimize:clear`, `php artisan test` (204 tes lulus di SQLite).
