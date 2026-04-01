<?php

namespace Database\Factories;

use App\Models\Alat;
use App\Models\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alat>
 */
class AlatFactory extends Factory
{
    public function definition(): array
    {
        $stok = fake()->numberBetween(1, 10);

        return [
            'kategori_id' => Kategori::factory(),
            'nama_alat' => fake()->words(3, true),
            'deskripsi' => fake()->sentence(),
            'stok' => $stok,
            'stok_tersedia' => $stok,
            'kondisi' => fake()->randomElement(['baik', 'rusak', 'maintenance']),
            'foto' => null,
        ];
    }
}
