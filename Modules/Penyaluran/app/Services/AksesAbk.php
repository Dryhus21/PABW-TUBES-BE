<?php

namespace Modules\Penyaluran\Services;

use Modules\Core\Models\Abk;
use Modules\Core\Models\User;
use Modules\Penyaluran\Exceptions\PenyaluranException;

/**
 * Aturan akses data ABK untuk modul Penyaluran.
 * - guru: ABK di sekolahnya
 * - orang_tua: anaknya sendiri
 * Data milik pengguna lain dikembalikan 404.
 */
class AksesAbk
{
    public function lihat(int $idAbk, User $user): Abk
    {
        $query = Abk::query();

        if ($user->role === 'guru') {
            $query->where('id_sekolah', $user->id_sekolah);
        } elseif ($user->role === 'orang_tua') {
            $query->where('id_orang_tua', $user->id_pengguna);
        } else {
            $query->whereRaw('1 = 0');
        }

        $abk = $query->find($idAbk);
        if (! $abk) {
            throw PenyaluranException::tidakDitemukan('Data ABK tidak ditemukan');
        }

        return $abk;
    }
}
