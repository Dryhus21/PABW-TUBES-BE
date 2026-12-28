<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id_user');
            $table->string('nama_lengkap', 100);
            $table->string('email', 150)->unique('uq_email');
            $table->string('password_hash', 255);
            $table->enum('role', ['guru', 'orang_tua', 'dinas']);
            $table->enum('status', ['pending', 'aktif', 'suspend'])->default('pending');
            $table->string('nomor_hp', 20)->nullable();
            $table->string('foto_profil', 255)->nullable();
            $table->unsignedInteger('id_sekolah')->nullable();
            $table->string('kelas_ajar', 50)->nullable();
            $table->enum('hubungan_abk', ['orang_tua', 'wali', 'saudara'])->nullable();
            $table->enum('preferensi_notif', ['harian', 'mingguan', 'bulanan'])->nullable()->default('mingguan');
            $table->string('channel_notif', 50)->nullable()->default('app');
            $table->enum('mode_tampilan', ['detail', 'sederhana'])->nullable()->default('detail');
            $table->string('nip', 20)->nullable();
            $table->string('unit_kerja', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
