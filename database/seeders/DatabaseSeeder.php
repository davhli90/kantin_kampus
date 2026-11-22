<?php

namespace Database\Seeders;

use App\Enums\UserRole;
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
        $users = [
            [
                'name' => 'Mahasiswa Demo',
                'email' => 'mahasiswa@kantinkampus.test',
                'role' => UserRole::Mahasiswa,
            ],
            [
                'name' => 'Vendor Demo',
                'email' => 'vendor@kantinkampus.test',
                'role' => UserRole::Vendor,
            ],
            [
                'name' => 'Admin Demo',
                'email' => 'admin@kantinkampus.test',
                'role' => UserRole::Admin,
            ],
        ];

        foreach ($users as $attributes) {
            $user = User::firstOrNew(['email' => $attributes['email']]);

            $user->forceFill([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'password' => 'password',
                'role' => $attributes['role'],
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
