<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket Portofolio dan Validasi: Portofolio, BuktiKompetensi, PermintaanValidasi.
// Keterampilan dibuat di migration administrasi.
return new class extends Migration
{
    public function up(): void
    {
        // ABK - Portofolio 1 : 1
        Schema::create('portofolio', function (Blueprint $table) {
            $table->increments('id_portofolio');
            $table->unsignedInteger('id_abk')->unique();
            $table->text('minat')->nullable();
            $table->text('kemampuan')->nullable();
            $table->text('lencana')->nullable();
            $table->text('riwayat_pelatihan')->nullable();
            $table->timestamps();

            $table->foreign('id_abk')->references('id_abk')->on('abk')->cascadeOnDelete();
        });

        Schema::create('bukti_kompetensi', function (Blueprint $table) {
            $table->increments('id_bukti');
            $table->unsignedInteger('id_portofolio');
            $table->unsignedInteger('id_keterampilan');
            $table->unsignedInteger('id_guru');
            $table->unsignedInteger('id_hasil_pelatihan')->nullable(); // HasilPelatihan menghasilkan BuktiKompetensi
            $table->string('nama_file');
            $table->string('tipe_file', 50);
            $table->unsignedInteger('ukuran_file')->default(0); // byte
            $table->text('keterangan')->nullable();
            $table->enum('status_validasi', ['belum_diajukan', 'menunggu_validasi', 'perlu_perbaikan', 'perlu_unggah_ulang', 'terverifikasi', 'ditolak'])
                ->default('belum_diajukan');
            $table->date('tgl_unggah');
            $table->timestamps();

            $table->foreign('id_portofolio')->references('id_portofolio')->on('portofolio')->cascadeOnDelete();
            $table->foreign('id_keterampilan')->references('id_keterampilan')->on('keterampilan')->restrictOnDelete();
            $table->foreign('id_guru')->references('id_pengguna')->on('users')->restrictOnDelete();
            $table->foreign('id_hasil_pelatihan')->references('id_hasil')->on('hasil_pelatihan')->nullOnDelete();
        });

        // BuktiKompetensi - PermintaanValidasi 1 : 0..1
        Schema::create('permintaan_validasi', function (Blueprint $table) {
            $table->increments('id_permintaan');
            $table->unsignedInteger('id_bukti')->unique();
            $table->unsignedInteger('id_disnaker')->nullable();
            $table->enum('status', ['menunggu_validasi', 'perlu_perbaikan', 'perlu_unggah_ulang', 'terverifikasi', 'ditolak', 'ditarik'])
                ->default('menunggu_validasi');
            $table->text('catatan')->nullable();
            $table->date('tgl_pengajuan');
            $table->date('tgl_keputusan')->nullable();
            $table->timestamps();

            $table->foreign('id_bukti')->references('id_bukti')->on('bukti_kompetensi')->cascadeOnDelete();
            $table->foreign('id_disnaker')->references('id_pengguna')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_validasi');
        Schema::dropIfExists('bukti_kompetensi');
        Schema::dropIfExists('portofolio');
    }
};
