<?php

namespace App\Http\Requests\Alat;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAlatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kategori_id' => ['sometimes', 'string', 'exists:kategoris,id'],
            'nama_alat' => ['sometimes', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'stok' => ['sometimes', 'integer', 'min:1'],
            'kondisi' => ['sometimes', 'string', 'in:baik,rusak,maintenance'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
