<?php

namespace App\Models;

use Database\Factories\AlatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kategori_id', 'nama_alat', 'deskripsi', 'stok', 'stok_tersedia', 'kondisi', 'foto'])]
class Alat extends Model
{
    /** @use HasFactory<AlatFactory> */
    use HasFactory, HasUlids;

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function isTersedia(): bool
    {
        return $this->stok_tersedia > 0 && $this->kondisi === 'baik';
    }
}
