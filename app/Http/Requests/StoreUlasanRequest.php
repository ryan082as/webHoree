<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUlasanRequest extends FormRequest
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
            'rating_bintang' => [$req, 'required', 'integer', 'between:1,5'],
            'isi_ulasan' => [$req, 'required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating_bintang.required' => 'Rating bintang wajib dipilih.',
            'rating_bintang.between' => 'Rating bintang harus bernilai 1 sampai 5.',
            'isi_ulasan.required' => 'Komentar ulasan wajib diisi.',
            'isi_ulasan.min' => 'Komentar ulasan minimal 5 karakter.',
            'isi_ulasan.max' => 'Komentar ulasan maksimal 1000 karakter.',
        ];
    }
}
