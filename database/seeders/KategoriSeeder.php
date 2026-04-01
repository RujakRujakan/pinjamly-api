<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $kategoris = [
            ['nama_kategori' => 'Elektronik', 'deskripsi' => 'Peralatan elektronik dan gadget'],
            ['nama_kategori' => 'Pertukangan', 'deskripsi' => 'Alat-alat pertukangan dan bangunan'],
            ['nama_kategori' => 'Olahraga', 'deskripsi' => 'Peralatan olahraga dan kebugaran'],
            ['nama_kategori' => 'Memasak', 'deskripsi' => 'Peralatan masak dan dapur'],
            ['nama_kategori' => 'Kantor', 'deskripsi' => 'Peralatan dan perlengkapan kantor'],
        ];

        foreach ($kategoris as $kategori) {
            Kategori::firstOrCreate(
                ['nama_kategori' => $kategori['nama_kategori']],
                ['deskripsi' => $kategori['deskripsi']]
            );
        }
    }
}
