<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePemilikUmkmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];
        if ($this->has('email')) {
            $merged['email'] = strtolower(trim((string) $this->input('email')));
        }
        if ($this->has('nama_umkm')) {
            $merged['nama_umkm'] = trim((string) $this->input('nama_umkm'));
        }
        if ($this->has('password') && trim((string) $this->input('password')) === '') {
            $merged['password'] = null;
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id ?? $this->route('user');

        return [
            'nama_umkm' => ['sometimes', 'required', 'string', 'min:2', 'max:150'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => ['nullable', 'string', 'min:6', 'max:72'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_umkm.required' => 'Nama UMKM tidak boleh kosong.',
            'nama_umkm.min' => 'Nama UMKM minimal 2 karakter.',
            'email.required' => 'Email tidak boleh kosong.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan akun lain.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
        ];
    }
}
