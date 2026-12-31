<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Penyaluran: Penyaluran, Penempatan, RiwayatStatus.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyaluran', function (Blueprint $table) {
            $table->increments('id_penyaluran');
            $table->unsignedInteger('id_shortlist');
            $table->unsignedInteger('id_mitra');
            $table->enum('status', ['menunggu_keputusan', 'diterima', 'ditolak', 'ditempatkan'])->default('menunggu_keputusan');
            $table->string('keputusan', 50)->nullable();
            $table->text('catatan_mitra')->nullable();
            $table->date('tgl_kirim');
            $table->timestamps();

            $table->foreign('id_shortlist')->references('id_shortlist')->on('shortlist')->restrictOnDelete();
            $table->foreign('id_mitra')->references('id_mitra')->on('mitra_industri')->restrictOnDelete();
        });

        // Penyaluran - Penempatan 1 : 0..1
        Schema::create('penempatan', function (Blueprint $table) {
            $table->increments('id_penempatan');
            $table->unsignedInteger('id_penyaluran')->unique();
            $table->string('posisi', 150);
            $table->date('tgl_mulai');
            $table->text('akomodasi')->nullable();
            $table->enum('status', ['aktif', 'selesai', 'dibatalkan'])->default('aktif');
            $table->timestamps();

            $table->foreign('id_penyaluran')->references('id_penyaluran')->on('penyaluran')->cascadeOnDelete();
        });

        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->increments('id_riwayat');
            $table->unsignedInteger('id_penyaluran');
            $table->string('status', 50);
            $table->text('alasan')->nullable();
            $table->dateTime('waktu')->useCurrent();

            $table->foreign('id_penyaluran')->references('id_penyaluran')->on('penyaluran')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status');
        Schema::dropIfExists('penempatan');
        Schema::dropIfExists('penyaluran');
    }
};
