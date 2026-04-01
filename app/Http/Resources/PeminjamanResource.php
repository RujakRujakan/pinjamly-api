<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeminjamanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_peminjaman' => $this->kode_peminjaman,
            'jumlah' => $this->jumlah,
            'tanggal_pinjam' => $this->tanggal_pinjam?->toDateString(),
            'tanggal_kembali_rencana' => $this->tanggal_kembali_rencana?->toDateString(),
            'tanggal_kembali_aktual' => $this->tanggal_kembali_aktual?->toDateString(),
            'status' => $this->status,
            'tujuan' => $this->tujuan,
            'catatan_petugas' => $this->catatan_petugas,
            'peminjam' => new UserResource($this->whenLoaded('peminjam')),
            'petugas' => new UserResource($this->whenLoaded('petugas')),
            'alat' => new AlatResource($this->whenLoaded('alat')),
            'pengembalian' => new PengembalianResource($this->whenLoaded('pengembalian')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
