<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_ke_dinas', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_siswa');
            $table->unsignedInteger('id_guru');
            $table->text('keterangan')->nullable();
            $table->enum('status', ['diajukan', 'diterima', 'dikembalikan'])->default('diajukan');
            $table->text('catatan_dinas')->nullable();
            $table->unsignedInteger('id_reviewer')->nullable();
            $table->dateTime('tanggal_pengajuan')->useCurrent();
            $table->dateTime('tanggal_review')->nullable();

            $table->foreign('id_siswa')->references('id_siswa')->on('siswa_abk')->restrictOnDelete();
            $table->foreign('id_guru')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('id_reviewer')->references('id_user')->on('users')->nullOnDelete();
        });

        Schema::create('mitra_industri', function (Blueprint $table) {
            $table->increments('id_mitra');
            $table->string('nama_perusahaan', 150);
            $table->string('bidang_usaha', 100)->nullable();
            $table->text('alamat')->nullable();
            $table->string('kota_kabupaten', 100)->nullable();
            $table->string('kontak_pic', 100)->nullable();
            $table->string('nomor_telepon', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->unsignedInteger('id_pengelola')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_pengelola')->references('id_user')->on('users')->nullOnDelete();
        });

        Schema::create('lowongan_mitra', function (Blueprint $table) {
            $table->increments('id_lowongan');
            $table->unsignedInteger('id_mitra');
            $table->unsignedInteger('id_keterampilan')->nullable();
            $table->string('judul_posisi', 150);
            $table->tinyInteger('jumlah_posisi')->default(1);
            $table->text('deskripsi')->nullable();
            $table->date('deadline')->nullable();
            $table->enum('status', ['buka', 'tutup', 'selesai'])->default('buka');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_mitra')->references('id_mitra')->on('mitra_industri')->cascadeOnDelete();
            $table->foreign('id_keterampilan')->references('id_keterampilan')->on('keterampilan')->nullOnDelete();
        });

        Schema::create('pipeline_penyaluran', function (Blueprint $table) {
            $table->increments('id_pipeline');
            $table->unsignedInteger('id_pengajuan');
            $table->unsignedInteger('id_siswa');
            $table->unsignedInteger('id_lowongan')->nullable();
            $table->decimal('persentase_match', 5, 2)->nullable();
            $table->enum('status_tahap', ['direkomendasikan', 'wawancara', 'penawaran', 'diterima', 'ditolak'])->default('direkomendasikan');
            $table->text('catatan')->nullable();
            $table->unsignedInteger('id_update_oleh');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['id_siswa', 'id_lowongan'], 'uq_siswa_lowongan');

            $table->foreign('id_pengajuan')->references('id_pengajuan')->on('pengajuan_ke_dinas')->restrictOnDelete();
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa_abk')->restrictOnDelete();
            $table->foreign('id_lowongan')->references('id_lowongan')->on('lowongan_mitra')->nullOnDelete();
            $table->foreign('id_update_oleh')->references('id_user')->on('users')->restrictOnDelete();
        });

        Schema::create('program_pelatihan', function (Blueprint $table) {
            $table->increments('id_program');
            $table->string('nama_program', 150);
            $table->unsignedInteger('id_keterampilan')->nullable();
            $table->text('deskripsi')->nullable();
            $table->integer('target_peserta')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->enum('status', ['aktif', 'selesai', 'dibatalkan'])->default('aktif');
            $table->unsignedInteger('id_pengelola');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_keterampilan')->references('id_keterampilan')->on('keterampilan')->nullOnDelete();
            $table->foreign('id_pengelola')->references('id_user')->on('users')->restrictOnDelete();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->increments('id_notif');
            $table->unsignedInteger('id_user');
            $table->string('tipe', 50);
            $table->string('judul', 200);
            $table->text('pesan');
            $table->boolean('is_read')->default(false);
            $table->string('url_target', 255)->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('id_user')->references('id_user')->on('users')->cascadeOnDelete();
        });

        Schema::create('log_sistem', function (Blueprint $table) {
            $table->increments('id_log_sistem');
            $table->unsignedInteger('id_user')->nullable();
            $table->string('tipe_aksi', 100);
            $table->enum('level', ['info', 'warning', 'error'])->default('info');
            $table->text('deskripsi');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('id_user')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_sistem');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('program_pelatihan');
        Schema::dropIfExists('pipeline_penyaluran');
        Schema::dropIfExists('lowongan_mitra');
        Schema::dropIfExists('mitra_industri');
        Schema::dropIfExists('pengajuan_ke_dinas');
    }
};
