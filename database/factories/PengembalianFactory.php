<?php

namespace Database\Factories;

use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengembalian>
 */
class PengembalianFactory extends Factory
{
    public function definition(): array
    {
        return [
            'peminjaman_id' => Peminjaman::factory(),
            'petugas_id' => User::factory()->state(['role' => 'petugas']),
            'tanggal_kembali' => fake()->dateTimeBetween('-7 days', 'now'),
            'kondisi_alat' => fake()->randomElement(['baik', 'rusak']),
            'denda' => 0,
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}
