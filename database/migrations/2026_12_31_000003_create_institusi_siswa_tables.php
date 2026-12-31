<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Institusi dan Siswa: ABK. Sekolah dibuat di migration users.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abk', function (Blueprint $table) {
            $table->increments('id_abk');
            $table->string('nisn', 20)->unique();
            $table->string('nama', 100);
            $table->date('tgl_lahir');
            $table->string('kategori_kebutuhan', 100);
            $table->text('minat')->nullable();
            $table->text('kemampuan_awal')->nullable();
            $table->text('kebutuhan_akomodasi')->nullable();
            $table->string('dokumen_pendukung')->nullable();
            $table->enum('status_profil', ['draft', 'aktif', 'nonaktif'])->default('draft');
            $table->unsignedInteger('id_sekolah');
            $table->unsignedInteger('id_guru');          // GuruTerapis mendampingi 1 : 0..*
            $table->unsignedInteger('id_orang_tua')->nullable(); // OrangTua mewalikan 1 : 1..* (null sampai undangan diterima)
            $table->timestamps();

            $table->foreign('id_sekolah')->references('id_sekolah')->on('sekolah')->restrictOnDelete();
            $table->foreign('id_guru')->references('id_pengguna')->on('users')->restrictOnDelete();
            $table->foreign('id_orang_tua')->references('id_pengguna')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abk');
    }
};
