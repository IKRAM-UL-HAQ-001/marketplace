<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        $emailDomain = strtolower((string) substr(strrchr((string) $email, '@') ?: '', 1));
        if (app()->isProduction() &&
            (! filter_var($email, FILTER_VALIDATE_EMAIL) ||
                blank($password) ||
                strlen((string) $password) < 16 ||
                in_array($emailDomain, ['example.com', 'example.org', 'example.net', 'localhost', 'test', 'invalid'], true) ||
                str_ends_with($emailDomain, '.test') ||
                str_ends_with($emailDomain, '.localhost'))) {
            throw new RuntimeException('Set a real ADMIN_EMAIL and a unique ADMIN_PASSWORD with at least 16 characters before seeding an administrator in production.');
        }

        User::query()->updateOrCreate(
            ['email' => $email ?: 'admin@gmail.com'],
            [
                'name' => config('admin.name', 'ReMarket Admin'),
                'email_verified_at' => now(),
                'password' => Hash::make($password ?: 'password'),
                'role' => 'both',
                'is_admin' => true,
            ],
        );
    }
}
