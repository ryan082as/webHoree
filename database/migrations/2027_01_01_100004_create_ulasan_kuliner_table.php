<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ulasan_kuliner', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gerai_id')->constrained('umkm_gerai')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating_bintang');
            $table->text('isi_ulasan');
            $table->timestamps();

            $table->unique(['gerai_id', 'user_id']);
            $table->index(['gerai_id', 'rating_bintang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan_kuliner');
    }
};
