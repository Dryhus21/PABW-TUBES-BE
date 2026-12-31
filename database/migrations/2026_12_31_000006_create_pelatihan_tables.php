<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Pelatihan: ModulPelatihan, KebutuhanTNA, JadwalPelatihan, HasilPelatihan.
// modul_ortu dan log_latihan_rumah adalah fitur tambahan panduan latihan di rumah (UC-14).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modul_pelatihan', function (Blueprint $table) {
            $table->increments('id_modul');
            $table->unsignedInteger('id_penyusun'); // guru atau Disnaker
            $table->string('judul', 150);
            $table->string('kompetensi', 150);
            $table->unsignedTinyInteger('level')->default(1);
            $table->text('langkah')->nullable();
            $table->text('alat_bahan')->nullable();
            $table->string('materi_pendukung')->nullable();
            $table->text('rubrik')->nullable();
            $table->enum('status', ['draft', 'diterbitkan', 'diarsipkan'])->default('draft');
            $table->timestamps();

            $table->foreign('id_penyusun')->references('id_pengguna')->on('users')->restrictOnDelete();
        });

        Schema::create('kebutuhan_tna', function (Blueprint $table) {
            $table->increments('id_tna');
            $table->unsignedInteger('id_disnaker');
            $table->string('wilayah', 100);
            $table->string('kompetensi', 150);
            $table->string('periode', 20);
            $table->timestamps();

            $table->foreign('id_disnaker')->references('id_pengguna')->on('users')->restrictOnDelete();
        });

        // KebutuhanTNA - ModulPelatihan 0..* : 0..*
        Schema::create('kebutuhan_tna_modul', function (Blueprint $table) {
            $table->unsignedInteger('id_tna');
            $table->unsignedInteger('id_modul');
            $table->primary(['id_tna', 'id_modul']);

            $table->foreign('id_tna')->references('id_tna')->on('kebutuhan_tna')->cascadeOnDelete();
            $table->foreign('id_modul')->references('id_modul')->on('modul_pelatihan')->cascadeOnDelete();
        });

        Schema::create('jadwal_pelatihan', function (Blueprint $table) {
            $table->increments('id_jadwal');
            $table->unsignedInteger('id_modul');
            $table->unsignedInteger('id_guru');
            $table->date('tanggal');
            $table->string('lokasi', 150);
            $table->enum('status', ['dijadwalkan', 'terlaksana', 'selesai'])->default('dijadwalkan');
            $table->timestamps();

            $table->foreign('id_modul')->references('id_modul')->on('modul_pelatihan')->restrictOnDelete();
            $table->foreign('id_guru')->references('id_pengguna')->on('users')->restrictOnDelete();
        });

        Schema::create('hasil_pelatihan', function (Blueprint $table) {
            $table->increments('id_hasil');
            $table->unsignedInteger('id_jadwal');
            $table->unsignedInteger('id_abk');
            $table->enum('kehadiran', ['hadir', 'izin', 'tidak_hadir'])->default('hadir');
            $table->unsignedTinyInteger('nilai_praktik')->nullable();
            $table->text('catatan')->nullable();
            $table->string('file_dokumentasi')->nullable();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->timestamps();

            $table->unique(['id_jadwal', 'id_abk']);
            $table->foreign('id_jadwal')->references('id_jadwal')->on('jadwal_pelatihan')->cascadeOnDelete();
            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
        });

        Schema::create('modul_ortu', function (Blueprint $table) {
            $table->increments('id_modul_ortu');
            $table->unsignedInteger('id_abk');
            $table->unsignedInteger('id_guru');
            $table->unsignedInteger('id_modul')->nullable();
            $table->string('judul', 200);
            $table->text('deskripsi')->nullable();
            $table->text('tugas')->nullable();
            $table->date('deadline')->nullable();
            $table->enum('status', ['aktif', 'selesai', 'dibatalkan'])->default('aktif');
            $table->timestamps();

            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
            $table->foreign('id_guru')->references('id_pengguna')->on('users')->restrictOnDelete();
            $table->foreign('id_modul')->references('id_modul')->on('modul_pelatihan')->nullOnDelete();
        });

        Schema::create('log_latihan_rumah', function (Blueprint $table) {
            $table->increments('id_latihan');
            $table->unsignedInteger('id_modul_ortu');
            $table->unsignedInteger('id_abk');
            $table->unsignedInteger('id_orang_tua');
            $table->string('path_file')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_modul_ortu')->references('id_modul_ortu')->on('modul_ortu')->cascadeOnDelete();
            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
            $table->foreign('id_orang_tua')->references('id_pengguna')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_latihan_rumah');
        Schema::dropIfExists('modul_ortu');
        Schema::dropIfExists('hasil_pelatihan');
        Schema::dropIfExists('jadwal_pelatihan');
        Schema::dropIfExists('kebutuhan_tna_modul');
        Schema::dropIfExists('kebutuhan_tna');
        Schema::dropIfExists('modul_pelatihan');
    }
};
