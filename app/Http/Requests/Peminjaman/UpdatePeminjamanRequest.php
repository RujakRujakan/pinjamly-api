<?php

namespace App\Http\Requests\Peminjaman;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePeminjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'alat_id' => ['sometimes', 'string', 'exists:alats,id'],
            'jumlah' => ['sometimes', 'integer', 'min:1'],
            'tanggal_pinjam' => ['sometimes', 'date'],
            'tanggal_kembali_rencana' => ['sometimes', 'date', 'after:tanggal_pinjam'],
            'tujuan' => ['sometimes', 'string', 'max:500'],
            'catatan_petugas' => ['nullable', 'string', 'max:500'],
            'status' => ['sometimes', 'string', 'in:menunggu,disetujui,ditolak,dipinjam,dikembalikan'],
        ];
    }
}
