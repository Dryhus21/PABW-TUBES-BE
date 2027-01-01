<?php

namespace Modules\PortofolioValidasi\Services;

use Modules\Core\Models\Abk;
use Modules\Core\Models\HakAkses;
use Modules\Core\Models\Persetujuan;
use Modules\Core\Models\User;
use Modules\PortofolioValidasi\Exceptions\PortofolioException;

/**
 * Aturan akses data portofolio ABK.
 * - guru: ABK di sekolahnya boleh dilihat, ABK dampingannya boleh diubah
 * - orang_tua: anaknya sendiri
 * - dinas: hanya bila persetujuan orang tua berstatus disetujui dan masih berlaku
 */
class AksesPortofolio
{
    /** Persetujuan yang masih berlaku untuk ABK ini, atau null. */
    public function persetujuanBerlaku(int $idAbk): ?Persetujuan
    {
        return Persetujuan::where('id_abk', $idAbk)
            ->where('status', 'disetujui')
            ->where(fn ($q) => $q->whereNull('periode_selesai')->orWhereDate('periode_selesai', '>=', today()))
            ->latest('waktu_persetujuan')
            ->first();
    }

    /** Apakah Disnaker diizinkan melihat jenis data ini untuk ABK tersebut. */
    public function izinDisnaker(int $idAbk, string $jenisData): bool
    {
        $persetujuan = $this->persetujuanBerlaku($idAbk);
        if (! $persetujuan) {
            return false;
        }

        $hak = HakAkses::where('id_persetujuan', $persetujuan->id_persetujuan)
            ->where('role_pihak', 'dinas')->where('jenis_data', $jenisData)->first();

        // Kalau hak akses per jenis data belum dicatat, anggap mengikuti daftar jenis_data di persetujuan
        return $hak ? (bool) $hak->izin : str_contains((string) $persetujuan->jenis_data, $jenisData);
    }

    /**
     * Ambil ABK yang boleh dilihat, atau 404.
     * Mengembalikan [abk, lengkap] — lengkap=false berarti tampilkan versi ringkas tanpa berkas.
     */
    public function lihat(int $idAbk, User $user): array
    {
        $abk = Abk::find($idAbk);
        $lengkap = true;

        $boleh = match ($user->role) {
            'guru' => $abk && $abk->id_sekolah === $user->id_sekolah,
            'orang_tua' => $abk && $abk->id_orang_tua === $user->id_pengguna,
            'dinas' => $abk && $this->persetujuanBerlaku($abk->id_abk) !== null,
            default => false,
        };
        if (! $boleh) {
            throw PortofolioException::tidakDitemukan('Data ABK tidak ditemukan');
        }
        if ($user->role === 'dinas') {
            $lengkap = $this->izinDisnaker($abk->id_abk, 'portofolio');
        }

        return [$abk, $lengkap];
    }

    /** ABK yang didampingi guru ini, atau 404. */
    public function dampingan(int $idAbk, User $user): Abk
    {
        $abk = Abk::where('id_abk', $idAbk)->where('id_guru', $user->id_pengguna)->first();
        if (! $abk) {
            throw PortofolioException::tidakDitemukan('Data ABK tidak ditemukan');
        }

        return $abk;
    }
}
