<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (app()->isProduction() && (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 16)) {
            throw new RuntimeException('Set a real ADMIN_EMAIL and a unique ADMIN_PASSWORD (16+ characters) before seeding an administrator in production.');
        }

        if (blank($password)) {
            $this->command?->warn('ADMIN_PASSWORD is empty: skipping administrator creation.');

            return;
        }

        $user = User::query()->withTrashed()->firstOrNew(['email' => $email ?: 'admin@marketplace.test']);
        $user->fill([
            'name' => config('admin.name', 'Marketplace Admin'),
            'password' => $password,
            'role' => 'seller',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $user->is_admin = true;
        $user->deleted_at = null;
        $user->save();
    }
}
