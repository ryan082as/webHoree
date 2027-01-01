<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuPopuler extends Model
{
    protected $table = 'menu_populer';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'gerai_id',
        'nama',
        'deskripsi',
        'harga',
        'is_favorit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'is_favorit' => 'boolean',
        ];
    }

    public function gerai(): BelongsTo
    {
        return $this->belongsTo(UmkmGerai::class, 'gerai_id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $clean = trim((string) $term);
        if ($clean === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($clean) {
            $q->where('nama', 'like', "%{$clean}%")
                ->orWhere('deskripsi', 'like', "%{$clean}%");
        });
    }
}
