<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('balasan_ulasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ulasan_id')->constrained('ulasan_kuliner')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('teks_pesan');
            $table->timestamps();

            $table->index(['ulasan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balasan_ulasan');
    }
};
