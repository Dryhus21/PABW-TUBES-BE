<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Akun dan Jejak: LogAktivitas, Notifikasi, AntrianNotifikasi.
// Sesi memakai tabel personal_access_tokens dari Sanctum.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->increments('id_log');
            $table->unsignedInteger('id_pengguna')->nullable();
            $table->string('jenis', 50);
            $table->string('aktivitas', 255);
            $table->string('hasil', 50)->nullable();
            $table->dateTime('waktu')->useCurrent();

            $table->foreign('id_pengguna')->references('id_pengguna')->on('users')->nullOnDelete();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->increments('id_notifikasi');
            $table->unsignedInteger('id_pengguna');
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('jenis', 50);
            $table->enum('kanal', ['aplikasi', 'email'])->default('aplikasi');
            $table->boolean('status_baca')->default(false);
            $table->string('url_tujuan')->nullable();
            $table->dateTime('waktu_kirim')->useCurrent();

            $table->foreign('id_pengguna')->references('id_pengguna')->on('users')->cascadeOnDelete();
        });

        Schema::create('antrian_notifikasi', function (Blueprint $table) {
            $table->increments('id_antrian');
            $table->unsignedInteger('id_notifikasi')->unique();
            $table->unsignedTinyInteger('jumlah_percobaan')->default(0);
            $table->enum('status', ['menunggu', 'terkirim', 'gagal'])->default('menunggu');
            $table->timestamps();

            $table->foreign('id_notifikasi')->references('id_notifikasi')->on('notifikasi')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antrian_notifikasi');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('log_aktivitas');
    }
};
