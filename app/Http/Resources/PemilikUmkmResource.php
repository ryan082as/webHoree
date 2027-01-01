<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PemilikUmkmResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $gerai = $this->relationLoaded('gerai') ? $this->gerai : null;
        $geraiAttrs = $gerai ? $gerai->getAttributes() : [];

        return [
            'id' => $this->id,
            'nama_umkm' => $gerai?->nama_usaha ?? $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'gerai_id' => $gerai?->id,
            'kategori' => $gerai?->kategori ?? 'Makanan Berat',
            'is_buka' => $gerai ? (bool) $gerai->is_buka : false,
            'jumlah_menu' => isset($geraiAttrs['menus_count']) ? (int) $geraiAttrs['menus_count'] : 0,
            'jumlah_ulasan' => isset($geraiAttrs['ulasan_count']) ? (int) $geraiAttrs['ulasan_count'] : 0,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
