<?php

namespace App\Http\Requests;

use App\Services\AssessmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGeraiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $boolFields = [
            'sertifikat_halal',
            'izin_pirt_bpom',
            'terdaftar_online_food',
            'adopsi_qris',
            'is_buka',
        ];

        $merged = [];
        foreach ($boolFields as $field) {
            if ($this->has($field)) {
                $val = $this->input($field);
                $merged[$field] = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
        }

        foreach (['latitude', 'longitude'] as $coord) {
            if ($this->has($coord) && trim((string) $this->input($coord)) === '') {
                $merged[$coord] = null;
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        $maxYear = (int) date('Y');

        return [
            'nama_pemilik' => ['sometimes', 'required', 'string', 'min:2', 'max:150'],
            'kategori' => ['sometimes', 'required', 'string', Rule::in(AssessmentService::KATEGORI_LIST)],
            'lokasi_kota' => ['sometimes', 'required', 'string', 'min:5', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'tahun_berdiri' => ['sometimes', 'required', 'integer', 'min:1950', "max:{$maxYear}"],
            'jam_buka' => ['sometimes', 'required', 'regex:/^\d{2}:\d{2}$/'],
            'jam_tutup' => ['sometimes', 'required', 'regex:/^\d{2}:\d{2}$/'],
            'sertifikat_halal' => ['sometimes', 'boolean'],
            'izin_pirt_bpom' => ['sometimes', 'boolean'],
            'terdaftar_online_food' => ['sometimes', 'boolean'],
            'adopsi_qris' => ['sometimes', 'boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_pemilik.required' => 'Nama pemilik usaha wajib diisi.',
            'kategori.in' => 'Kategori kuliner tidak tersedia.',
            'lokasi_kota.required' => 'Alamat lokasi gerai wajib diisi.',
            'lokasi_kota.min' => 'Alamat lokasi gerai minimal 5 karakter.',
            'latitude.between' => 'Nilai latitude harus berada antara -90 hingga 90.',
            'longitude.between' => 'Nilai longitude harus berada antara -180 hingga 180.',
            'tahun_berdiri.integer' => 'Tahun berdiri harus berupa angka.',
            'tahun_berdiri.min' => 'Tahun berdiri minimal 1950.',
            'jam_buka.regex' => 'Format jam buka harus HH:MM (contoh: 08:00).',
            'jam_tutup.regex' => 'Format jam tutup harus HH:MM (contoh: 21:00).',
            'foto.image' => 'Berkas yang diunggah harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
