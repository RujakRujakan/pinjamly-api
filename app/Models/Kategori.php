<?php

namespace App\Models;

use Database\Factories\KategoriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_kategori', 'deskripsi'])]
class Kategori extends Model
{
    /** @use HasFactory<KategoriFactory> */
    use HasFactory, HasUlids;

    public function alats(): HasMany
    {
        return $this->hasMany(Alat::class);
    }
}
