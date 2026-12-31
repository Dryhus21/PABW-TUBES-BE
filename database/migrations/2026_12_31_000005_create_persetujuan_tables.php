<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Persetujuan Data: Persetujuan dan HakAkses.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuan', function (Blueprint $table) {
            $table->increments('id_persetujuan');
            $table->unsignedInteger('id_abk');
            $table->unsignedInteger('id_orang_tua');
            $table->text('tujuan_pemrosesan');
            $table->string('jenis_data', 255);
            $table->enum('status', ['menunggu_persetujuan', 'perlu_verifikasi_akun', 'disetujui', 'kedaluwarsa'])
                ->default('menunggu_persetujuan');
            $table->string('keputusan', 50)->nullable();
            $table->date('periode_mulai')->nullable();
            $table->date('periode_selesai')->nullable(); // periodePenggunaan
            $table->dateTime('waktu_persetujuan')->nullable();
            $table->timestamps();

            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
            $table->foreign('id_orang_tua')->references('id_pengguna')->on('users')->restrictOnDelete();
        });

        Schema::create('hak_akses', function (Blueprint $table) {
            $table->increments('id_hak_akses');
            $table->unsignedInteger('id_persetujuan');
            $table->enum('role_pihak', ['guru', 'dinas']);
            $table->string('jenis_data', 100);
            $table->boolean('izin')->default(false);
            $table->timestamps();

            $table->foreign('id_persetujuan')->references('id_persetujuan')->on('persetujuan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hak_akses');
        Schema::dropIfExists('persetujuan');
    }
};
