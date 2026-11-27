<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('OWNER_EMAIL');
        $password = env('OWNER_PASSWORD');
        if (! $email) {
            throw new RuntimeException('Configurez OWNER_EMAIL dans .env avant le premier seed.');
        }

        Setting::current();
        if (! User::where('email', $email)->exists()) {
            if (! $password) {
                throw new RuntimeException('Configurez OWNER_PASSWORD dans .env avant le premier seed.');
            }

            User::create([
                'name' => env('OWNER_NAME', 'Jonathan'),
                'email' => $email,
                'role' => 'admin',
                'password' => Hash::make($password),
            ]);
        }
    }
}
