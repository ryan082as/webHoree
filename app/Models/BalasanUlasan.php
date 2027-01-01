<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalasanUlasan extends Model
{
    protected $table = 'balasan_ulasan';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ulasan_id',
        'user_id',
        'teks_pesan',
    ];

    public function ulasan(): BelongsTo
    {
        return $this->belongsTo(UlasanKuliner::class, 'ulasan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
