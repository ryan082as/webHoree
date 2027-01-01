<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $hasGerai = $this->relationLoaded('gerai') && $this->gerai !== null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'gerai_id' => $hasGerai ? $this->gerai->id : null,
            'nama_umkm' => $hasGerai ? $this->gerai->nama_usaha : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
