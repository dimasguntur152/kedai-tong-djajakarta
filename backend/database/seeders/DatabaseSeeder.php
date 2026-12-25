<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'kedaitong.admin@gmail.com'],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'password' => 'KdT#2026!Djaja9xQ7m',
                'role' => User::ROLE_ADMIN,
            ]
        );
    }
}
