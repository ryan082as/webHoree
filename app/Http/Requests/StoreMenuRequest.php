<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');
        $req = $isPatch ? 'sometimes' : 'required';

        return [
            'nama' => [$req, 'required', 'string', 'min:2', 'max:150'],
            'deskripsi' => [$req, 'required', 'string', 'min:3', 'max:500'],
            'harga' => [$req, 'required', 'integer', 'min:500', 'max:10000000'],
            'is_favorit' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama menu wajib diisi.',
            'nama.min' => 'Nama menu minimal 2 karakter.',
            'deskripsi.required' => 'Deskripsi menu wajib diisi.',
            'deskripsi.min' => 'Deskripsi menu minimal 3 karakter.',
            'harga.required' => 'Harga menu wajib diisi.',
            'harga.integer' => 'Harga menu harus berupa angka bulat (Rupiah).',
            'harga.min' => 'Harga menu minimal Rp 500.',
        ];
    }
}
