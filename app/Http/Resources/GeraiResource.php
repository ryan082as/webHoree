<?php

namespace App\Http\Resources;

use App\Services\AssessmentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GeraiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $attrs = $this->resource->getAttributes();
        $avgRaw = $attrs['ulasan_avg_rating_bintang'] ?? null;
        $jumlahUlasan = isset($attrs['ulasan_count']) ? (int) $attrs['ulasan_count'] : 0;
        $jumlahMenu = isset($attrs['menus_count']) ? (int) $attrs['menus_count'] : 0;
        $ratingAvg = $avgRaw !== null ? round((float) $avgRaw, 1) : 0.0;
        $skorDariUlasan = $jumlahUlasan > 0 ? (int) round($ratingAvg * 20) : 0;
        $statusKelayakan = $jumlahUlasan > 0
            ? app(AssessmentService::class)->tentukanStatusKelayakan($skorDariUlasan)
            : 'Belum Dinilai';

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'nama_usaha' => $this->nama_usaha,
            'nama_pemilik' => $this->nama_pemilik,
            'email_pemilik' => $this->whenLoaded('pemilik', fn () => $this->pemilik?->email),
            'kategori' => $this->kategori,
            'lokasi_kota' => $this->lokasi_kota,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'tahun_berdiri' => $this->tahun_berdiri,
            'foto_path' => $this->foto_path,
            'foto_url' => $this->foto_url,
            'is_buka' => (bool) $this->is_buka,
            'jam_buka' => $this->jam_buka,
            'jam_tutup' => $this->jam_tutup,
            'sertifikat_halal' => (bool) $this->sertifikat_halal,
            'izin_pirt_bpom' => (bool) $this->izin_pirt_bpom,
            'terdaftar_online_food' => (bool) $this->terdaftar_online_food,
            'adopsi_qris' => (bool) $this->adopsi_qris,
            'skor_total' => $skorDariUlasan,
            'skor_audit' => (int) $this->skor_total,
            'status_kelayakan' => $statusKelayakan,
            'skor_aspek' => [
                'higiene_sanitasi' => (int) $this->skor_higiene,
                'keuangan_hpp' => (int) $this->skor_keuangan,
                'pemasaran_digital' => (int) $this->skor_pemasaran,
                'operasional_dapur' => (int) $this->skor_operasional,
            ],
            'rekomendasi_asesor' => $this->rekomendasi_asesor,
            'rating_rata_rata' => $ratingAvg,
            'jumlah_ulasan' => $jumlahUlasan,
            'jumlah_menu' => $jumlahMenu,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
