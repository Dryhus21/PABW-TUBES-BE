<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->unsignedInteger('id_modul')->nullable()->after('id_keterampilan');
            $table->foreign('id_modul')->references('id_modul')->on('modul_ajar')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->dropForeign(['id_modul']);
            $table->dropColumn('id_modul');
        });
    }
};
