<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UlasanKuliner extends Model
{
    protected $table = 'ulasan_kuliner';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'gerai_id',
        'user_id',
        'rating_bintang',
        'isi_ulasan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating_bintang' => 'integer',
        ];
    }

    public function gerai(): BelongsTo
    {
        return $this->belongsTo(UmkmGerai::class, 'gerai_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function balasan(): HasMany
    {
        return $this->hasMany(BalasanUlasan::class, 'ulasan_id')->orderBy('created_at', 'asc');
    }
}
