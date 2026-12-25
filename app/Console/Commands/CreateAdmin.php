<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Membuat akun Admin pertama di server produksi, tempat akun contoh (admin@aryarental.test)
 * sengaja tidak dibuat. Bisa juga dipakai untuk mereset password Admin yang lupa.
 */
class CreateAdmin extends Command
{
    protected $signature = 'arya:buat-admin {email : Alamat email Admin} {--name=Administrator : Nama tampilan} {--password= : Password (jika kosong akan ditanyakan)}';

    protected $description = 'Buat akun Admin, atau atur ulang password Admin yang sudah ada';

    public function handle(): int
    {
        // Role dan izin dibuat bila belum ada, jadi perintah ini aman dijalankan pada database baru.
        $this->callSilent('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);

        $email = strtolower(trim((string) $this->argument('email')));
        $password = (string) ($this->option('password') ?: $this->secret('Password baru (minimal 10 karakter)'));

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'min:10', 'max:100']],
            ['password.min' => 'Password minimal 10 karakter.', 'email.email' => 'Format email tidak valid.'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $existing = $user->exists;

        if ($existing && ! $this->confirm("Akun {$email} sudah ada. Atur ulang password dan jadikan Admin?")) {
            return self::SUCCESS;
        }

        $user->name = $existing ? $user->name : (string) $this->option('name');
        $user->password = $password;
        $user->is_active = true;
        $user->save();
        $user->syncRoles(Role::Admin->value);

        $this->info($existing ? "Password {$email} diperbarui." : "Admin {$email} dibuat.");

        return self::SUCCESS;
    }
}
