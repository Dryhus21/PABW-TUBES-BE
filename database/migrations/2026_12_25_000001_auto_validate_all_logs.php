<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Semua log aktivitas guru otomatis dianggap tervalidasi.
        DB::table('log_aktivitas')
            ->where('status_validasi', '!=', 'tervalidasi')
            ->update(['status_validasi' => 'tervalidasi']);

        DB::table('validasi_kompetensi')
            ->where('keputusan', '!=', 'disetujui')
            ->update(['keputusan' => 'disetujui']);

        $missing = DB::table('log_aktivitas as l')
            ->leftJoin('validasi_kompetensi as v', 'v.id_log', '=', 'l.id_log')
            ->whereNull('v.id_validasi')
            ->select('l.id_log', 'l.id_guru', 'l.created_at')
            ->get();

        foreach ($missing as $row) {
            DB::table('validasi_kompetensi')->insert([
                'id_log'           => $row->id_log,
                'id_validator'     => $row->id_guru,
                'keputusan'        => 'disetujui',
                'catatan_validasi' => 'Tervalidasi otomatis saat input log aktivitas',
                'nilai_rubrik'     => null,
                'tanggal_validasi' => $row->created_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        // Perubahan data tidak dibalik.
    }
};
