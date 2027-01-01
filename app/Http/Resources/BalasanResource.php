<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BalasanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->relationLoaded('user') ? $this->user : null;

        return [
            'id' => $this->id,
            'ulasan_id' => $this->ulasan_id,
            'user_id' => $this->user_id,
            'pengirim_nama' => $user?->name ?? 'Pemilik Gerai',
            'pengirim_role' => $user?->role ?? 'pemilik_umkm',
            'teks_pesan' => $this->teks_pesan,
            'waktu_kirim' => $this->created_at?->format('d M Y, H:i'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
