<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@jadwal.com'],
            [
                'name' => 'Admin',
                'password' => 'admin123',
            ],
        );

        $admin->forceFill(['role' => 'admin'])->save();
    }
}
