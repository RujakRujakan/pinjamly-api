<?php

namespace Database\Factories;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Peminjaman>
 */
class PeminjamanFactory extends Factory
{
    public function definition(): array
    {
        $tanggalPinjam = fake()->dateTimeBetween('-30 days', 'now');
        $tanggalRencana = fake()->dateTimeBetween($tanggalPinjam, '+14 days');

        return [
            'kode_peminjaman' => 'PJM-'.date('Ymd', $tanggalPinjam->getTimestamp()).'-'.strtoupper(Str::random(4)),
            'peminjam_id' => User::factory()->state(['role' => 'peminjam']),
            'petugas_id' => null,
            'alat_id' => Alat::factory(),
            'jumlah' => fake()->numberBetween(1, 3),
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_kembali_rencana' => $tanggalRencana,
            'tanggal_kembali_aktual' => null,
            'status' => 'menunggu',
            'tujuan' => fake()->sentence(),
            'catatan_petugas' => null,
        ];
    }
}
