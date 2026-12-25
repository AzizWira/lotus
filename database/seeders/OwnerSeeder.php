<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $ownerEmail = env('OWNER_EMAIL');
        $ownerPassword = env('OWNER_LOGIN_PASSWORD', env('OWNER_PASSWORD'));

        if (!$ownerEmail || !$ownerPassword || strlen($ownerPassword) < 12) {
            throw new \RuntimeException('Isi OWNER_EMAIL dan kata sandi Owner minimal 12 karakter sebelum seed.');
        }

        User::updateOrCreate(
            ['email' => strtolower($ownerEmail)],
            [
                'name' => env('OWNER_NAME', 'Owner Jajanan Lotus'),
                'password' => $ownerPassword,
                'role' => 'owner',
                'admin_enabled' => false,
                'active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
