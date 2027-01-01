<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('umkm_gerai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama_usaha', 150);
            $table->string('nama_pemilik', 150)->default('Pemilik UMKM');
            $table->string('kategori', 60)->default('Makanan Berat')->index();
            $table->string('lokasi_kota', 255)->default('Area Kampus UMM, Tlogomas, Malang');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('tahun_berdiri')->default(2024);
            $table->string('foto_path', 255)->nullable();
            $table->boolean('is_buka')->default(true)->index();
            $table->string('jam_buka', 10)->default('08:00');
            $table->string('jam_tutup', 10)->default('21:00');
            $table->boolean('sertifikat_halal')->default(false);
            $table->boolean('izin_pirt_bpom')->default(false);
            $table->boolean('terdaftar_online_food')->default(true);
            $table->boolean('adopsi_qris')->default(true);
            $table->unsignedTinyInteger('skor_higiene')->default(75);
            $table->unsignedTinyInteger('skor_keuangan')->default(75);
            $table->unsignedTinyInteger('skor_pemasaran')->default(75);
            $table->unsignedTinyInteger('skor_operasional')->default(75);
            $table->unsignedTinyInteger('skor_total')->default(75)->index();
            $table->string('status_kelayakan', 40)->default('Cukup Layak');
            $table->text('rekomendasi_asesor')->nullable();
            $table->timestamps();

            $table->index(['kategori', 'is_buka']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('umkm_gerai');
    }
};
