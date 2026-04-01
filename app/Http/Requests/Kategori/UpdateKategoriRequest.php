<?php

namespace App\Http\Requests\Kategori;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'nama_kategori' => ['sometimes', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
