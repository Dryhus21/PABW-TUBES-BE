<?php

namespace Modules\Pelatihan\Services;

use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\Notifikasi;

/**
 * Pencatatan log aktivitas dan pengiriman notifikasi untuk modul Pelatihan.
 */
class Pencatat
{
    public function log(?int $idPengguna, string $aktivitas, string $hasil = 'berhasil'): void
    {
        LogAktivitas::create([
            'id_pengguna' => $idPengguna,
            'jenis' => 'pelatihan',
            'aktivitas' => mb_substr($aktivitas, 0, 255),
            'hasil' => $hasil,
            'waktu' => now(),
        ]);
    }

    public function notifikasi(?int $idPengguna, string $judul, string $pesan, ?string $urlTujuan = null): void
    {
        if (! $idPengguna) {
            return; // contoh: ABK yang orang tuanya belum terhubung
        }

        Notifikasi::create([
            'id_pengguna' => $idPengguna,
            'judul' => $judul,
            'pesan' => $pesan,
            'jenis' => 'pelatihan',
            'kanal' => 'aplikasi',
            'status_baca' => false,
            'url_tujuan' => $urlTujuan,
            'waktu_kirim' => now(),
        ]);
    }
}
