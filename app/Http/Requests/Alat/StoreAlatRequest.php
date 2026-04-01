<?php

namespace App\Http\Requests\Alat;

use Illuminate\Foundation\Http\FormRequest;

class StoreAlatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kategori_id' => ['required', 'string', 'exists:kategoris,id'],
            'nama_alat' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'stok' => ['required', 'integer', 'min:1'],
            'kondisi' => ['required', 'string', 'in:baik,rusak,maintenance'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
