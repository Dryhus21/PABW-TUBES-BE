<?php

namespace Modules\PortofolioValidasi\Services;

use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\Notifikasi;
use Modules\Core\Models\User;

/**
 * Pencatatan log aktivitas dan notifikasi untuk modul PortofolioValidasi.
 * Jenis log: "portofolio" untuk unggah bukti, "validasi" untuk pengajuan dan keputusan.
 */
class Pencatat
{
    public function log(?int $idPengguna, string $jenis, string $aktivitas, string $hasil = 'berhasil'): void
    {
        LogAktivitas::create([
            'id_pengguna' => $idPengguna,
            'jenis' => $jenis,
            'aktivitas' => mb_substr($aktivitas, 0, 255),
            'hasil' => $hasil,
            'waktu' => now(),
        ]);
    }

    public function notifikasi(?int $idPengguna, string $judul, string $pesan, ?string $urlTujuan = null): void
    {
        if (! $idPengguna) {
            return;
        }

        Notifikasi::create([
            'id_pengguna' => $idPengguna,
            'judul' => $judul,
            'pesan' => $pesan,
            'jenis' => 'validasi',
            'kanal' => 'aplikasi',
            'status_baca' => false,
            'url_tujuan' => $urlTujuan,
            'waktu_kirim' => now(),
        ]);
    }

    /** Kirim notifikasi ke semua akun Disnaker yang aktif. */
    public function notifikasiDisnaker(string $judul, string $pesan, ?string $urlTujuan = null): void
    {
        User::where('role', 'dinas')->where('status_akun', 'aktif')->pluck('id_pengguna')
            ->each(fn ($id) => $this->notifikasi($id, $judul, $pesan, $urlTujuan));
    }
}
