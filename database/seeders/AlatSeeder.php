<?php

namespace Database\Seeders;

use App\Models\Alat;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class AlatSeeder extends Seeder
{
    public function run(): void
    {
        $elektronik = Kategori::where('nama_kategori', 'Elektronik')->first();
        $pertukangan = Kategori::where('nama_kategori', 'Pertukangan')->first();
        $olahraga = Kategori::where('nama_kategori', 'Olahraga')->first();

        if ($elektronik) {
            $alats = [
                ['nama_alat' => 'Proyektor', 'deskripsi' => 'Proyektor untuk presentasi', 'stok' => 3],
                ['nama_alat' => 'Kamera DSLR', 'deskripsi' => 'Kamera profesional untuk dokumentasi', 'stok' => 2],
                ['nama_alat' => 'Laptop', 'deskripsi' => 'Laptop untuk pengerjaan tugas', 'stok' => 5],
            ];

            foreach ($alats as $alat) {
                Alat::firstOrCreate(
                    ['nama_alat' => $alat['nama_alat'], 'kategori_id' => $elektronik->id],
                    [
                        'deskripsi' => $alat['deskripsi'],
                        'stok' => $alat['stok'],
                        'stok_tersedia' => $alat['stok'],
                        'kondisi' => 'baik',
                    ]
                );
            }
        }

        if ($pertukangan) {
            $alats = [
                ['nama_alat' => 'Bor Listrik', 'deskripsi' => 'Bor listrik untuk melubangi dinding', 'stok' => 4],
                ['nama_alat' => 'Gerinda', 'deskripsi' => 'Gerinda untuk memotong besi', 'stok' => 2],
            ];

            foreach ($alats as $alat) {
                Alat::firstOrCreate(
                    ['nama_alat' => $alat['nama_alat'], 'kategori_id' => $pertukangan->id],
                    [
                        'deskripsi' => $alat['deskripsi'],
                        'stok' => $alat['stok'],
                        'stok_tersedia' => $alat['stok'],
                        'kondisi' => 'baik',
                    ]
                );
            }
        }

        if ($olahraga) {
            $alats = [
                ['nama_alat' => 'Tenda Kemping', 'deskripsi' => 'Tenda untuk kegiatan outdoor', 'stok' => 5],
                ['nama_alat' => 'Matras Yoga', 'deskripsi' => 'Matras untuk yoga dan senam', 'stok' => 10],
            ];

            foreach ($alats as $alat) {
                Alat::firstOrCreate(
                    ['nama_alat' => $alat['nama_alat'], 'kategori_id' => $olahraga->id],
                    [
                        'deskripsi' => $alat['deskripsi'],
                        'stok' => $alat['stok'],
                        'stok_tersedia' => $alat['stok'],
                        'kondisi' => 'baik',
                    ]
                );
            }
        }
    }
}
