<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminName = trim((string) config('app.admin_name', 'Administrator'));
        $adminEmail = trim((string) config('app.admin_email', ''));
        $adminPassword = config('app.admin_password');

        if ($adminEmail === '') {
            if (! User::query()->where('is_admin', true)->exists()) {
                throw new RuntimeException('Isi ADMIN_EMAIL dan ADMIN_PASSWORD sebelum membuat akun admin pertama.');
            }

            return;
        }

        if (! is_string($adminPassword) || $adminPassword === '') {
            throw new RuntimeException('Isi ADMIN_PASSWORD untuk akun admin yang dikonfigurasi.');
        }

        $admin = User::query()->firstOrNew(['email' => $adminEmail]);
        $admin->forceFill([
            'name' => $adminName !== '' ? $adminName : 'Administrator',
            'password' => Hash::make($adminPassword),
            'is_admin' => true,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }
}
