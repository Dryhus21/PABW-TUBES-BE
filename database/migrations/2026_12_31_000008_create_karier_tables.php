<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Karier: MitraIndustri, Lowongan, KriteriaMatching, HasilMatching, Shortlist, MinatPekerjaan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mitra_industri', function (Blueprint $table) {
            $table->increments('id_mitra');
            $table->unsignedInteger('id_disnaker');
            $table->string('nama_perusahaan', 150);
            $table->string('bidang', 100);
            $table->string('alamat', 255);
            $table->string('email_kontak', 150);
            $table->enum('status_kerja_sama', ['aktif', 'nonaktif'])->default('aktif'); // dinonaktifkan, tidak dihapus (UC-16, NFR-07)
            $table->timestamps();

            $table->foreign('id_disnaker')->references('id_pengguna')->on('users')->restrictOnDelete();
        });

        Schema::create('lowongan', function (Blueprint $table) {
            $table->increments('id_lowongan');
            $table->unsignedInteger('id_mitra');
            $table->unsignedInteger('id_disnaker');
            $table->string('posisi', 150);
            $table->text('tugas')->nullable();
            $table->text('kualifikasi')->nullable();
            $table->string('lokasi', 150);
            $table->unsignedSmallInteger('kuota')->default(1);
            $table->unsignedSmallInteger('sisa_kuota')->default(1);
            $table->text('akomodasi')->nullable();
            $table->date('batas_waktu')->nullable();
            $table->enum('status', ['draft', 'diterbitkan', 'ditutup'])->default('draft');
            $table->timestamps();

            $table->foreign('id_mitra')->references('id_mitra')->on('mitra_industri')->restrictOnDelete();
            $table->foreign('id_disnaker')->references('id_pengguna')->on('users')->restrictOnDelete();
        });

        Schema::create('kriteria_matching', function (Blueprint $table) {
            $table->increments('id_kriteria');
            $table->unsignedInteger('id_lowongan');
            $table->string('nama_kriteria', 100);
            $table->decimal('bobot', 5, 2)->default(1);
            $table->timestamps();

            $table->foreign('id_lowongan')->references('id_lowongan')->on('lowongan')->cascadeOnDelete();
        });

        Schema::create('hasil_matching', function (Blueprint $table) {
            $table->increments('id_matching');
            $table->unsignedInteger('id_lowongan');
            $table->unsignedInteger('id_abk');
            $table->decimal('skor', 5, 2)->default(0);
            $table->text('alasan')->nullable();
            $table->boolean('data_lengkap')->default(true);
            $table->timestamps();

            $table->unique(['id_lowongan', 'id_abk']);
            $table->foreign('id_lowongan')->references('id_lowongan')->on('lowongan')->cascadeOnDelete();
            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
        });

        Schema::create('shortlist', function (Blueprint $table) {
            $table->increments('id_shortlist');
            $table->unsignedInteger('id_lowongan');
            $table->unsignedInteger('id_abk');
            $table->unsignedInteger('id_disnaker');
            $table->enum('status', ['dipilih', 'disalurkan', 'dibatalkan'])->default('dipilih');
            $table->date('tgl_dibuat');
            $table->timestamps();

            $table->unique(['id_lowongan', 'id_abk']);
            $table->foreign('id_lowongan')->references('id_lowongan')->on('lowongan')->cascadeOnDelete();
            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
            $table->foreign('id_disnaker')->references('id_pengguna')->on('users')->restrictOnDelete();
        });

        Schema::create('minat_pekerjaan', function (Blueprint $table) {
            $table->increments('id_minat');
            $table->unsignedInteger('id_abk');
            $table->unsignedInteger('id_lowongan')->nullable();
            $table->string('pilihan', 150);
            $table->unsignedInteger('dicatat_oleh');
            $table->date('tanggal');
            $table->timestamps();

            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
            $table->foreign('id_lowongan')->references('id_lowongan')->on('lowongan')->nullOnDelete();
            $table->foreign('dicatat_oleh')->references('id_pengguna')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minat_pekerjaan');
        Schema::dropIfExists('shortlist');
        Schema::dropIfExists('hasil_matching');
        Schema::dropIfExists('kriteria_matching');
        Schema::dropIfExists('lowongan');
        Schema::dropIfExists('mitra_industri');
    }
};
