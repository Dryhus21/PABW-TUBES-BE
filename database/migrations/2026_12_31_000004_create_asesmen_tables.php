<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Asesmen: Asesmen dan DetailAsesmen. Rubrik dibuat di migration administrasi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asesmen', function (Blueprint $table) {
            $table->increments('id_asesmen');
            $table->unsignedInteger('id_abk');
            $table->unsignedInteger('id_guru');
            $table->string('periode', 20);
            $table->text('ringkasan_capaian')->nullable();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->date('tgl_asesmen');
            $table->timestamps();

            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
            $table->foreign('id_guru')->references('id_pengguna')->on('users')->restrictOnDelete();
        });

        Schema::create('detail_asesmen', function (Blueprint $table) {
            $table->increments('id_detail');
            $table->unsignedInteger('id_asesmen');
            $table->unsignedInteger('id_rubrik');
            $table->unsignedTinyInteger('nilai')->nullable();
            $table->text('catatan_observasi')->nullable();
            $table->string('file_bukti')->nullable();
            $table->timestamps();

            $table->foreign('id_asesmen')->references('id_asesmen')->on('asesmen')->cascadeOnDelete();
            $table->foreign('id_rubrik')->references('id_rubrik')->on('rubrik')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_asesmen');
        Schema::dropIfExists('asesmen');
    }
};
