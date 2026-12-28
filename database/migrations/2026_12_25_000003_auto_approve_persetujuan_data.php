<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('persetujuan_data')
            ->where('status', 'menunggu')
            ->update([
                'status' => 'disetujui',
                'tanggal_keputusan' => now(),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Perubahan data tidak dibalik.
    }
};
