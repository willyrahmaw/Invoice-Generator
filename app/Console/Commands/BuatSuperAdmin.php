<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class BuatSuperAdmin extends Command
{
    protected $signature = 'admin:buat
                            {--nama= : Nama Super Admin}
                            {--email= : Email Super Admin}
                            {--password= : Kata sandi Super Admin}';

    protected $description = 'Membuat akun Super Admin baru';

    public function handle(): int
    {
        $nama = $this->option('nama') ?: $this->ask('Nama lengkap Super Admin');
        $email = $this->option('email') ?: $this->ask('Email Super Admin');
        $password = $this->option('password') ?: $this->secret('Kata sandi (minimal 8 karakter)');

        if (! $nama || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 8) {
            $this->error('Input tidak valid. Pastikan nama terisi, email valid, dan kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("Email {$email} sudah terdaftar.");

            return self::FAILURE;
        }

        User::create([
            'name' => $nama,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => Role::SuperAdmin,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->info("Super Admin berhasil dibuat untuk {$email}.");

        return self::SUCCESS;
    }
}
