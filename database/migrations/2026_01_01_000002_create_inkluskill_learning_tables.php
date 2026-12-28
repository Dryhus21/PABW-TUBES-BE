<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->increments('id_log');
            $table->unsignedInteger('id_siswa');
            $table->unsignedInteger('id_guru');
            $table->unsignedInteger('id_keterampilan');
            $table->enum('level_tercapai', ['belum', 'dasar', 'mahir', 'ahli']);
            $table->text('catatan_guru')->nullable();
            $table->date('tanggal_sesi');
            $table->enum('status_validasi', ['menunggu', 'tervalidasi', 'perlu_revisi'])->default('menunggu');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_siswa')->references('id_siswa')->on('siswa_abk')->cascadeOnDelete();
            $table->foreign('id_guru')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('id_keterampilan')->references('id_keterampilan')->on('keterampilan')->restrictOnDelete();
        });

        Schema::create('media_log', function (Blueprint $table) {
            $table->increments('id_media');
            $table->unsignedInteger('id_log');
            $table->string('path_file', 255);
            $table->enum('tipe_file', ['foto', 'video']);
            $table->text('caption')->nullable();
            $table->dateTime('uploaded_at')->useCurrent();

            $table->foreign('id_log')->references('id_log')->on('log_aktivitas')->cascadeOnDelete();
        });

        Schema::create('validasi_kompetensi', function (Blueprint $table) {
            $table->increments('id_validasi');
            $table->unsignedInteger('id_log')->unique('uq_validasi_log');
            $table->unsignedInteger('id_validator');
            $table->enum('keputusan', ['disetujui', 'perlu_revisi']);
            $table->text('catatan_validasi')->nullable();
            $table->json('nilai_rubrik')->nullable();
            $table->dateTime('tanggal_validasi')->useCurrent();

            $table->foreign('id_log')->references('id_log')->on('log_aktivitas')->cascadeOnDelete();
            $table->foreign('id_validator')->references('id_user')->on('users')->restrictOnDelete();
        });

        Schema::create('modul_ajar', function (Blueprint $table) {
            $table->increments('id_modul');
            $table->unsignedInteger('id_keterampilan');
            $table->string('judul_modul', 200);
            $table->enum('tingkat_kesulitan', ['dasar', 'menengah', 'lanjut']);
            $table->text('deskripsi')->nullable();
            $table->string('relevansi_industri', 255)->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_keterampilan')->references('id_keterampilan')->on('keterampilan')->restrictOnDelete();
        });

        Schema::create('langkah_modul', function (Blueprint $table) {
            $table->increments('id_langkah');
            $table->unsignedInteger('id_modul');
            $table->tinyInteger('urutan');
            $table->string('judul_langkah', 200);
            $table->text('deskripsi')->nullable();
            $table->string('video_url', 255)->nullable();
            $table->text('tip_guru')->nullable();

            $table->foreign('id_modul')->references('id_modul')->on('modul_ajar')->cascadeOnDelete();
        });

        Schema::create('log_latihan_rumah', function (Blueprint $table) {
            $table->increments('id_latihan');
            $table->unsignedInteger('id_siswa');
            $table->unsignedInteger('id_user');
            $table->unsignedInteger('id_langkah');
            $table->string('path_file', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('id_siswa')->references('id_siswa')->on('siswa_abk')->cascadeOnDelete();
            $table->foreign('id_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('id_langkah')->references('id_langkah')->on('langkah_modul')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_latihan_rumah');
        Schema::dropIfExists('langkah_modul');
        Schema::dropIfExists('modul_ajar');
        Schema::dropIfExists('validasi_kompetensi');
        Schema::dropIfExists('media_log');
        Schema::dropIfExists('log_aktivitas');
    }
};
