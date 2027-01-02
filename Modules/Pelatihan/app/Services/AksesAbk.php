<?php

namespace Modules\Pelatihan\Services;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Models\Abk;
use Modules\Core\Models\User;
use Modules\Pelatihan\Exceptions\PelatihanException;

/**
 * Aturan siapa boleh melihat data seorang ABK.
 * - guru: ABK di sekolahnya (boleh melihat), dan ABK dampingannya (boleh mengubah)
 * - orang_tua: anaknya sendiri
 * - dinas: semua ABK (untuk keperluan pelatihan)
 */
class AksesAbk
{
    /** Batasi query ABK sesuai peran pengguna. */
    public function batasi(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            'guru' => $query->where('id_sekolah', $user->id_sekolah),
            'orang_tua' => $query->where('id_orang_tua', $user->id_pengguna),
            'dinas' => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** Ambil ABK yang boleh dilihat pengguna, atau 404. */
    public function lihat(int $idAbk, User $user): Abk
    {
        $abk = $this->batasi(Abk::query(), $user)->find($idAbk);
        if (! $abk) {
            throw PelatihanException::tidakDitemukan('Data ABK tidak ditemukan');
        }

        return $abk;
    }

    /** Ambil ABK yang didampingi guru ini, atau 404. */
    public function dampingan(int $idAbk, User $user): Abk
    {
        $abk = Abk::where('id_abk', $idAbk)->where('id_guru', $user->id_pengguna)->first();
        if (! $abk) {
            throw PelatihanException::tidakDitemukan('Data ABK tidak ditemukan');
        }

        return $abk;
    }

    /** Daftar id ABK milik orang tua ini. */
    public function idAnak(User $user): array
    {
        return Abk::where('id_orang_tua', $user->id_pengguna)->pluck('id_abk')->all();
    }
}
