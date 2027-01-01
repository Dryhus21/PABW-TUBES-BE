<?php

namespace Modules\Karier\Services;

use Modules\Core\Models\Abk;
use Modules\Core\Models\User;
use Modules\Karier\Exceptions\KarierException;

/**
 * Aturan akses data ABK untuk modul Karier.
 * - guru: ABK di sekolahnya
 * - orang_tua: anaknya sendiri
 * - dinas: semua ABK
 * Data milik pengguna lain dikembalikan 404.
 */
class AksesAbk
{
    public function lihat(int $idAbk, User $user): Abk
    {
        $query = Abk::query()->with([
            'sekolah',
            'portofolio.buktiKompetensi.keterampilan',
            'minatPekerjaan',
        ]);

        if ($user->role === 'guru') {
            $query->where('id_sekolah', $user->id_sekolah);
        } elseif ($user->role === 'orang_tua') {
            $query->where('id_orang_tua', $user->id_pengguna);
        } elseif ($user->role !== 'dinas') {
            $query->whereRaw('1 = 0');
        }

        $abk = $query->find($idAbk);
        if (! $abk) {
            throw KarierException::tidakDitemukan('Data ABK tidak ditemukan');
        }

        return $abk;
    }
}
