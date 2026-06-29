<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('seeding.admin.email');
        $password = config('seeding.admin.password');
        $name = config('seeding.admin.name');

        if (empty($email) || empty($password) || empty($name)) {
            throw new RuntimeException(
                'Admin seed requires ADMIN_SEED_NAME, ADMIN_SEED_EMAIL, and ADMIN_SEED_PASSWORD to be set in .env.',
            );
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => UserRole::Admin,
                'is_verified' => true,
                'is_registered' => true,
            ],
        );
    }
}
