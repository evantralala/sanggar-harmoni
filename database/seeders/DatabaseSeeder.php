<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $username = strtolower(trim((string) config('app.admin.username', 'adminutama')));
        $password = config('app.admin.password');
        $email = strtolower(trim((string) config('app.admin.email')));

        if (!$password) {
            $this->command->warn('ADMIN_PASSWORD belum diisi di .env, akun admin tidak dibuat.');
        } else {
            $user = User::query()->where('username', $username)->first()
                ?? User::query()->orderBy('id')->first()
                ?? new User(['name' => config('app.admin.name', 'Admin'), 'email' => $username . '@admin.local']);
            $user->forceFill(['username' => $username, 'password' => Hash::make($password)]);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $user->forceFill(['email' => $email]);
            }
            $user->save();
            $this->command->info("Akun admin siap. Username: {$username}");
        }

        Artisan::call('event:template');
        $this->command->info('Template event sudah ditambahkan sebagai draft.');
    }
}
