<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_PENGGUNA = 'pengguna';
    public const ROLE_PEMILIK_UMKM = 'pemilik_umkm';
    public const ROLE_ADMIN = 'admin';

    /**
     * Kolom role sengaja tidak dimasukkan ke $fillable untuk mencegah mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPemilikUmkm(): bool
    {
        return $this->role === self::ROLE_PEMILIK_UMKM;
    }

    public function isPengguna(): bool
    {
        return $this->role === self::ROLE_PENGGUNA;
    }

    public function gerai(): HasOne
    {
        return $this->hasOne(UmkmGerai::class, 'user_id');
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(UlasanKuliner::class, 'user_id');
    }

    public function balasan(): HasMany
    {
        return $this->hasMany(BalasanUlasan::class, 'user_id');
    }
}
