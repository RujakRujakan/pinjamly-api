<?php

namespace App\Http\Requests\Pengembalian;

use Illuminate\Foundation\Http\FormRequest;

class StorePengembalianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'peminjaman_id' => ['required', 'string', 'exists:peminjamans,id'],
            'tanggal_kembali' => ['required', 'date'],
            'kondisi_alat' => ['required', 'string', 'in:baik,rusak'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }
}
