<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Pelaporan: Laporan, JadwalLaporan, DataAgregat.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->increments('id_laporan');
            $table->unsignedInteger('id_pengguna');
            $table->unsignedInteger('id_abk')->nullable();
            $table->string('jenis', 50);
            $table->text('parameter')->nullable();
            $table->string('periode', 20);
            $table->text('catatan_data')->nullable();
            $table->enum('status', ['diproses', 'selesai', 'gagal'])->default('diproses');
            $table->string('file_path')->nullable();
            $table->dateTime('tgl_dibuat')->useCurrent();

            $table->foreign('id_pengguna')->references('id_pengguna')->on('users')->cascadeOnDelete();
            $table->foreign('id_abk')->references('id_abk')->on('abk')->nullOnDelete();
        });

        Schema::create('jadwal_laporan', function (Blueprint $table) {
            $table->increments('id_jadwal');
            $table->unsignedInteger('id_laporan');
            $table->enum('frekuensi', ['mingguan', 'bulanan', 'semesteran']);
            $table->string('email_tujuan', 150);
            $table->timestamps();

            $table->foreign('id_laporan')->references('id_laporan')->on('laporan')->cascadeOnDelete();
        });

        Schema::create('data_agregat', function (Blueprint $table) {
            $table->increments('id_agregat');
            $table->string('wilayah', 100);
            $table->string('periode', 20);
            $table->unsignedInteger('jumlah_abk_produktif')->default(0);
            $table->unsignedInteger('jumlah_lowongan')->default(0);
            $table->unsignedInteger('jumlah_tersalurkan')->default(0);
            $table->dateTime('waktu_sinkron')->useCurrent();

            $table->unique(['wilayah', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_agregat');
        Schema::dropIfExists('jadwal_laporan');
        Schema::dropIfExists('laporan');
    }
};
