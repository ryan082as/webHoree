<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UlasanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->relationLoaded('user') ? $this->user : null;
        $isEdited = $this->updated_at !== null
            && $this->created_at !== null
            && $this->updated_at->gt($this->created_at->copy()->addSeconds(2));

        return [
            'id' => $this->id,
            'gerai_id' => $this->gerai_id,
            'user_id' => $this->user_id,
            'nama_pengulas' => $user?->name ?? 'Pengguna petaRasa',
            'email_pengulas' => $user?->email ?? '-',
            'rating_bintang' => (int) $this->rating_bintang,
            'isi_ulasan' => $this->isi_ulasan,
            'tanggal_ulasan' => $this->created_at?->format('d M Y'),
            'is_edited' => $isEdited,
            'balasan' => BalasanResource::collection($this->whenLoaded('balasan')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
