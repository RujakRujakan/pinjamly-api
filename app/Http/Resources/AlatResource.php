<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_alat' => $this->nama_alat,
            'deskripsi' => $this->deskripsi,
            'stok' => $this->stok,
            'stok_tersedia' => $this->stok_tersedia,
            'kondisi' => $this->kondisi,
            'foto' => $this->foto ? asset('storage/'.$this->foto) : null,
            'tersedia' => $this->isTersedia(),
            'kategori' => new KategoriResource($this->whenLoaded('kategori')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
