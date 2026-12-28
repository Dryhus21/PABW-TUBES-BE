<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modul_ortu', function (Blueprint $table) {
            $table->increments('id_modul_ortu');
            $table->unsignedInteger('id_siswa');
            $table->unsignedInteger('id_guru');
            $table->unsignedInteger('id_modul')->nullable();
            $table->string('judul', 200);
            $table->text('deskripsi')->nullable();
            $table->text('tugas')->nullable();
            $table->date('deadline')->nullable();
            $table->enum('status', ['aktif', 'selesai', 'dibatalkan'])->default('aktif');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('id_siswa')->references('id_siswa')->on('siswa_abk')->cascadeOnDelete();
            $table->foreign('id_guru')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('id_modul')->references('id_modul')->on('modul_ajar')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modul_ortu');
    }
};
