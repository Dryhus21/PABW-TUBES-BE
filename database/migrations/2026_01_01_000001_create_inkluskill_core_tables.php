<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sekolah', function (Blueprint $table) {
            $table->increments('id_sekolah');
            $table->string('nama_sekolah', 150);
            $table->text('alamat')->nullable();
            $table->string('kota_kabupaten', 100);
            $table->string('provinsi', 100)->nullable();
            $table->string('nomor_telepon', 20)->nullable();
            $table->string('email_sekolah', 150)->nullable();
            $table->enum('status_verifikasi', ['pending', 'terverifikasi', 'ditolak'])->default('pending');
            $table->unsignedInteger('id_verifikator')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_verifikator', 'fk_sekolah_verifikator')
                ->references('id_user')->on('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('id_sekolah', 'fk_users_sekolah')
                ->references('id_sekolah')->on('sekolah')->nullOnDelete();
        });

        Schema::create('dokumen_slb', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->unsignedInteger('id_sekolah');
            $table->string('jenis_dokumen', 100);
            $table->string('path_file', 255)->nullable();
            $table->enum('status', ['belum', 'uploaded', 'disetujui', 'ditolak'])->default('belum');
            $table->text('catatan')->nullable();
            $table->dateTime('uploaded_at')->nullable();

            $table->foreign('id_sekolah')->references('id_sekolah')->on('sekolah')->cascadeOnDelete();
        });

        Schema::create('siswa_abk', function (Blueprint $table) {
            $table->increments('id_siswa');
            $table->string('nama_lengkap', 100);
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->unsignedInteger('id_sekolah');
            $table->string('kelas', 50)->nullable();
            $table->string('kategori_disabilitas', 100)->nullable();
            $table->year('tahun_masuk')->nullable();
            $table->string('foto', 255)->nullable();
            $table->enum('status', ['aktif', 'lulus', 'nonaktif'])->default('aktif');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_sekolah')->references('id_sekolah')->on('sekolah')->restrictOnDelete();
        });

        Schema::create('siswa_orang_tua', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_siswa');
            $table->unsignedInteger('id_user');
            $table->boolean('is_primary')->default(true);
            $table->unique(['id_siswa', 'id_user'], 'uq_siswa_user');

            $table->foreign('id_siswa')->references('id_siswa')->on('siswa_abk')->cascadeOnDelete();
            $table->foreign('id_user')->references('id_user')->on('users')->cascadeOnDelete();
        });

        Schema::create('guru_siswa', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_guru');
            $table->unsignedInteger('id_siswa');
            $table->string('tahun_ajaran', 10);
            $table->boolean('is_aktif')->default(true);
            $table->unique(['id_guru', 'id_siswa', 'tahun_ajaran'], 'uq_guru_siswa');

            $table->foreign('id_guru')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa_abk')->cascadeOnDelete();
        });

        Schema::create('keterampilan', function (Blueprint $table) {
            $table->increments('id_keterampilan');
            $table->string('nama_keterampilan', 100)->unique('uq_nama_keterampilan');
            $table->string('kategori', 100);
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('kategori_disabilitas', function (Blueprint $table) {
            $table->increments('id_kategori');
            $table->string('nama', 50)->unique('uq_kategori_nama');
            $table->string('deskripsi', 255)->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_disabilitas');
        Schema::dropIfExists('keterampilan');
        Schema::dropIfExists('guru_siswa');
        Schema::dropIfExists('siswa_orang_tua');
        Schema::dropIfExists('siswa_abk');
        Schema::dropIfExists('dokumen_slb');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('fk_users_sekolah');
        });
        Schema::dropIfExists('sekolah');
    }
};
