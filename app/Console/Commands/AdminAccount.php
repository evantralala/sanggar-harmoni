<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class AdminAccount extends Command
{
    protected $signature = 'admin:akun';

    protected $description = 'Buat atau reset akun admin (username, email, password)';

    public function handle(): int
    {
        $user = User::query()->orderBy('id')->first();

        $username = strtolower(trim((string) $this->ask('Username', $user->username ?? 'adminutama')));
        if (!preg_match('/^[a-z0-9_.]{3,50}$/', $username)) {
            $this->error('Username 3-50 karakter: huruf kecil, angka, titik, garis bawah.');
            return self::FAILURE;
        }

        $current = $user && !str_ends_with((string) $user->email, '@admin.local') ? $user->email : null;
        $email = strtolower(trim((string) $this->ask('Email (untuk lupa password)', $current)));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');
            return self::FAILURE;
        }
        if (User::query()->where('email', $email)->when($user, fn ($q) => $q->whereKeyNot($user->id))->exists()) {
            $this->error('Email sudah dipakai akun lain.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Password baru (min. 8 karakter)');
        if (mb_strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');
            return self::FAILURE;
        }

        $user ??= new User(['name' => 'Admin', 'email' => $username . '@admin.local']);
        $user->forceFill([
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
        ])->save();

        $this->info("Akun admin siap. Login dengan username: {$username}");
        return self::SUCCESS;
    }
}
