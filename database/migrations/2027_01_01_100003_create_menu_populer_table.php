<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_populer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gerai_id')->constrained('umkm_gerai')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->text('deskripsi');
            $table->unsignedInteger('harga');
            $table->boolean('is_favorit')->default(false);
            $table->timestamps();

            $table->index(['gerai_id', 'harga']);
            $table->index(['gerai_id', 'is_favorit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_populer');
    }
};
