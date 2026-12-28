<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->enum('kesiapan_kerja', ['belum_siap', 'cukup_siap', 'siap'])
                ->default('belum_siap')->after('level_tercapai');
        });

        Schema::table('siswa_abk', function (Blueprint $table) {
            $table->enum('status_verifikasi_kompetensi', ['menunggu', 'tervalidasi', 'perlu_revisi'])
                ->default('menunggu')->after('status');
            $table->text('catatan_verifikasi_kompetensi')->nullable()->after('status_verifikasi_kompetensi');
        });

        Schema::create('persetujuan_data', function (Blueprint $table) {
            $table->increments('id_persetujuan');
            $table->unsignedInteger('id_siswa');
            $table->unsignedInteger('id_mitra');
            $table->unsignedInteger('id_lowongan')->nullable();
            $table->unsignedInteger('id_pengajuan')->nullable();
            $table->unsignedInteger('id_pengaju');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->dateTime('tanggal_pengajuan')->useCurrent();
            $table->dateTime('tanggal_keputusan')->nullable();
            $table->timestamps();

            $table->foreign('id_siswa')->references('id_siswa')->on('siswa_abk')->restrictOnDelete();
            $table->foreign('id_mitra')->references('id_mitra')->on('mitra_industri')->cascadeOnDelete();
            $table->foreign('id_lowongan')->references('id_lowongan')->on('lowongan_mitra')->nullOnDelete();
            $table->foreign('id_pengajuan')->references('id_pengajuan')->on('pengajuan_ke_dinas')->nullOnDelete();
            $table->foreign('id_pengaju')->references('id_user')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan_data');
        Schema::table('siswa_abk', function (Blueprint $table) {
            $table->dropColumn(['status_verifikasi_kompetensi', 'catatan_verifikasi_kompetensi']);
        });
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->dropColumn('kesiapan_kerja');
        });
    }
};
