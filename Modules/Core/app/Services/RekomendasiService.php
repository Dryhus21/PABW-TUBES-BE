<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\DB;

class RekomendasiService
{
    /**
     * UC-04: kirim notifikasi rekomendasi ke orang tua siswa yang memiliki
     * kompetensi tervalidasi sesuai keterampilan lowongan/pelatihan.
     */
    public static function notifyByKeterampilan(?int $idKeterampilan, string $tipe, string $judul, string $pesanPrefix, string $url): int
    {
        if (! $idKeterampilan) {
            return 0;
        }

        $siswaIds = DB::table('log_aktivitas as l')
            ->join('validasi_kompetensi as v', 'v.id_log', '=', 'l.id_log')
            ->where('l.id_keterampilan', $idKeterampilan)
            ->where('v.keputusan', 'disetujui')
            ->distinct()
            ->pluck('l.id_siswa');

        if ($siswaIds->isEmpty()) {
            return 0;
        }

        $ortuIds = DB::table('siswa_orang_tua')
            ->whereIn('id_siswa', $siswaIds)
            ->distinct()
            ->pluck('id_user');

        $count = 0;
        foreach ($ortuIds as $idUser) {
            NotifikasiService::create((int) $idUser, $tipe, $judul, $pesanPrefix, $url);
            $count++;
        }

        return $count;
    }
}
