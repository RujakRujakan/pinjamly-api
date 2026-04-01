<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@pinjamly.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('Password123'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'petugas@pinjamly.test'],
            [
                'name' => 'Petugas Satu',
                'password' => Hash::make('Password123'),
                'role' => 'petugas',
            ]
        );

        User::firstOrCreate(
            ['email' => 'peminjam@pinjamly.test'],
            [
                'name' => 'Peminjam Satu',
                'password' => Hash::make('Password123'),
                'role' => 'peminjam',
            ]
        );
    }
}
