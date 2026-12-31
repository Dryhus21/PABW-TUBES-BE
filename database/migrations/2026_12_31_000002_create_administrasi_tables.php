<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Administrasi (MasterData) dan data referensi yang dikelola Disnaker:
// Keterampilan (paket Portofolio) dan Rubrik (paket Asesmen).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_data', function (Blueprint $table) {
            $table->increments('id_master');
            $table->string('kategori', 50);  // contoh: wilayah, kategori_kebutuhan
            $table->string('kode', 50);
            $table->string('nilai', 150);
            $table->timestamps();

            $table->unique(['kategori', 'kode']);
        });

        Schema::create('keterampilan', function (Blueprint $table) {
            $table->increments('id_keterampilan');
            $table->string('nama_keterampilan', 100);
            $table->string('kategori', 50);
            $table->timestamps();
        });

        Schema::create('rubrik', function (Blueprint $table) {
            $table->increments('id_rubrik');
            $table->string('aspek', 100);
            $table->string('indikator', 255);
            $table->boolean('wajib')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rubrik');
        Schema::dropIfExists('keterampilan');
        Schema::dropIfExists('master_data');
    }
};
