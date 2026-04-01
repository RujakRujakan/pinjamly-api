<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PengembalianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tanggal_kembali' => $this->tanggal_kembali?->toDateString(),
            'kondisi_alat' => $this->kondisi_alat,
            'denda' => $this->denda,
            'keterangan' => $this->keterangan,
            'peminjaman' => new PeminjamanResource($this->whenLoaded('peminjaman')),
            'petugas' => new UserResource($this->whenLoaded('petugas')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
