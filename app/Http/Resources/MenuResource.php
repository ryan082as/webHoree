<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'gerai_id' => $this->gerai_id,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'harga' => (int) $this->harga,
            'is_favorit' => (bool) $this->is_favorit,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
