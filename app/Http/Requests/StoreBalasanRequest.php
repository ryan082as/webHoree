<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBalasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'teks_pesan' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'teks_pesan.required' => 'Isi balasan wajib ditulis.',
            'teks_pesan.min' => 'Isi balasan minimal 2 karakter.',
            'teks_pesan.max' => 'Isi balasan maksimal 1000 karakter.',
        ];
    }
}
