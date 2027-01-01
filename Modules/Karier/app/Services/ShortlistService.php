<?php

namespace Modules\Karier\Services;

use Modules\Core\Models\HasilMatching;
use Modules\Core\Models\Lowongan;
use Modules\Core\Models\Shortlist;
use Modules\Core\Models\User;
use Modules\Karier\Exceptions\KarierException;

/**
 * Pengelolaan shortlist kandidat untuk satu lowongan.
 */
class ShortlistService
{
    public function __construct(private Pencatat $pencatat) {}

    public function daftar(int $idLowongan, int $perPage)
    {
        $lowongan = Lowongan::find($idLowongan);
        if (! $lowongan) {
            throw KarierException::tidakDitemukan('Lowongan tidak ditemukan');
        }

        return Shortlist::query()
            ->with('abk:id_abk,nama,nisn,status_profil,id_sekolah')
            ->where('id_lowongan', $idLowongan)
            ->latest('id_shortlist')
            ->paginate($perPage);
    }

    public function tambah(int $idLowongan, int $idAbk, User $user): Shortlist
    {
        $lowongan = Lowongan::find($idLowongan);
        if (! $lowongan) {
            throw KarierException::tidakDitemukan('Lowongan tidak ditemukan');
        }

        $matching = HasilMatching::where('id_lowongan', $idLowongan)
            ->where('id_abk', $idAbk)
            ->first();
        if (! $matching) {
            throw KarierException::tidakValid('ABK harus ada di hasil matching lowongan ini sebelum masuk shortlist.');
        }

        $shortlist = Shortlist::where('id_lowongan', $idLowongan)
            ->where('id_abk', $idAbk)
            ->first();

        if ($shortlist && $shortlist->status === 'disalurkan') {
            throw KarierException::bentrok('ABK sudah disalurkan dari shortlist ini.');
        }

        if ($shortlist) {
            $shortlist->update([
                'id_disnaker' => $user->id_pengguna,
                'status' => 'dipilih',
                'tgl_dibuat' => today(),
            ]);
        } else {
            $shortlist = Shortlist::create([
                'id_lowongan' => $idLowongan,
                'id_abk' => $idAbk,
                'id_disnaker' => $user->id_pengguna,
                'status' => 'dipilih',
                'tgl_dibuat' => today(),
            ]);
        }

        $this->pencatat->log(
            $user->id_pengguna,
            "Menambahkan ABK #{$idAbk} ke shortlist lowongan #{$idLowongan}",
        );

        return $shortlist->fresh()->load('abk:id_abk,nama,nisn,status_profil,id_sekolah');
    }

    public function batalkan(int $idLowongan, int $idAbk, User $user): Shortlist
    {
        $lowongan = Lowongan::find($idLowongan);
        if (! $lowongan) {
            throw KarierException::tidakDitemukan('Lowongan tidak ditemukan');
        }

        $shortlist = Shortlist::where('id_lowongan', $idLowongan)
            ->where('id_abk', $idAbk)
            ->first();
        if (! $shortlist) {
            throw KarierException::tidakDitemukan('Data shortlist tidak ditemukan');
        }
        if ($shortlist->status === 'disalurkan') {
            throw KarierException::bentrok('Shortlist yang sudah disalurkan tidak dapat dibatalkan.');
        }

        $shortlist->update(['status' => 'dibatalkan']);
        $this->pencatat->log(
            $user->id_pengguna,
            "Membatalkan shortlist ABK #{$idAbk} pada lowongan #{$idLowongan}",
        );

        return $shortlist->fresh();
    }
}
