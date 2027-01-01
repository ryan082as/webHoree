<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class UmkmGerai extends Model
{
    protected $table = 'umkm_gerai';

    /**
     * Hanya atribut operasional/profil milik pemilik UMKM yang diizinkan mass assignment.
     * Kolom user_id, nama_usaha, dan skor audit diatur eksplisit oleh Admin / Seeder.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_pemilik',
        'kategori',
        'lokasi_kota',
        'latitude',
        'longitude',
        'tahun_berdiri',
        'foto_path',
        'is_buka',
        'jam_buka',
        'jam_tutup',
        'sertifikat_halal',
        'izin_pirt_bpom',
        'terdaftar_online_food',
        'adopsi_qris',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'tahun_berdiri' => 'integer',
            'is_buka' => 'boolean',
            'sertifikat_halal' => 'boolean',
            'izin_pirt_bpom' => 'boolean',
            'terdaftar_online_food' => 'boolean',
            'adopsi_qris' => 'boolean',
            'skor_higiene' => 'integer',
            'skor_keuangan' => 'integer',
            'skor_pemasaran' => 'integer',
            'skor_operasional' => 'integer',
            'skor_total' => 'integer',
        ];
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function menus(): HasMany
    {
        return $this->hasMany(MenuPopuler::class, 'gerai_id');
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(UlasanKuliner::class, 'gerai_id');
    }

    public function getFotoUrlAttribute(): string
    {
        if (! $this->foto_path) {
            return asset('images/petarasa-logo.png');
        }

        if (str_starts_with($this->foto_path, 'http://') || str_starts_with($this->foto_path, 'https://')) {
            return $this->foto_path;
        }

        return Storage::disk('public')->url($this->foto_path);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $clean = trim((string) $term);
        if ($clean === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($clean) {
            $q->where('nama_usaha', 'like', "%{$clean}%")
                ->orWhere('nama_pemilik', 'like', "%{$clean}%")
                ->orWhere('lokasi_kota', 'like', "%{$clean}%")
                ->orWhere('kategori', 'like', "%{$clean}%");
        });
    }

    public function scopeKategori(Builder $query, ?string $kategori): Builder
    {
        $clean = trim((string) $kategori);
        if ($clean === '' || strtolower($clean) === 'semua') {
            return $query;
        }

        return $query->where('kategori', $clean);
    }
}
