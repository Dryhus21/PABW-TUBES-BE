<?php

namespace Modules\Administrasi\Services;

use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\Notifikasi;

class AdministrasiAuditService
{
    public function catatLog(?int $idPengguna, string $aktivitas, string $hasil = 'berhasil'): LogAktivitas
    {
        return LogAktivitas::create([
            'id_pengguna' => $idPengguna,
            'jenis'       => 'administrasi',
            'aktivitas'   => mb_substr($aktivitas, 0, 255),
            'hasil'       => $hasil,
            'waktu'       => now(),
        ]);
    }

    public function kirimNotifikasi(
        int $idPengguna,
        string $judul,
        string $pesan,
        string $jenis = 'administrasi',
        string $kanal = 'aplikasi',
        ?string $urlTujuan = null
    ): Notifikasi {
        return Notifikasi::create([
            'id_pengguna' => $idPengguna,
            'judul'       => mb_substr($judul, 0, 150),
            'pesan'       => $pesan,
            'jenis'       => $jenis,
            'kanal'       => $kanal,
            'status_baca' => false,
            'url_tujuan'  => $urlTujuan,
            'waktu_kirim' => now(),
        ]);
    }
}
