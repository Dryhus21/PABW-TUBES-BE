<?php

namespace Modules\Akun\Services;

use Illuminate\Support\Facades\Mail;
use Modules\Core\Models\AntrianNotifikasi;
use Modules\Core\Models\Notifikasi;
use Modules\Core\Models\User;

class NotifikasiService
{
    // Dipakai modul lain untuk mengirim pemberitahuan ke pengguna.
    public function kirim(int $idPengguna, string $judul, string $pesan, string $jenis, ?string $urlTujuan = null, string $kanal = 'aplikasi'): Notifikasi
    {
        $notifikasi = Notifikasi::create([
            'id_pengguna' => $idPengguna,
            'judul'       => $judul,
            'pesan'       => $pesan,
            'jenis'       => $jenis,
            'kanal'       => $kanal,
            'status_baca' => false,
            'url_tujuan'  => $urlTujuan,
            'waktu_kirim' => now(),
        ]);

        if ($kanal === 'email') {
            $this->kirimEmail($notifikasi);
        }

        return $notifikasi;
    }

    public function daftar(User $user, ?bool $dibaca, int $perHalaman)
    {
        $query = $user->notifikasi();

        if ($dibaca !== null) {
            $query->where('status_baca', $dibaca);
        }

        // Terbaru di atas.
        return $query->orderByDesc('waktu_kirim')
            ->orderByDesc('id_notifikasi')
            ->paginate($perHalaman)
            ->withQueryString();
    }

    public function jumlahBelumDibaca(User $user): int
    {
        return $user->notifikasi()->where('status_baca', false)->count();
    }

    // Mengembalikan null kalau tidak ada atau milik pengguna lain.
    public function tandaiDibaca(User $user, int $id): ?Notifikasi
    {
        $notifikasi = $user->notifikasi()->where('id_notifikasi', $id)->first();
        $notifikasi?->update(['status_baca' => true]);

        return $notifikasi;
    }

    public function tandaiSemuaDibaca(User $user): int
    {
        return $user->notifikasi()->where('status_baca', false)->update(['status_baca' => true]);
    }

    private function kirimEmail(Notifikasi $notifikasi): void
    {
        try {
            $email = $notifikasi->pengguna->email;

            Mail::raw($notifikasi->pesan, function ($surat) use ($email, $notifikasi) {
                $surat->to($email)->subject($notifikasi->judul);
            });
        } catch (\Throwable $e) {
            report($e);

            AntrianNotifikasi::create([
                'id_notifikasi'    => $notifikasi->id_notifikasi,
                'jumlah_percobaan' => 1,
                'status'           => 'gagal',
            ]);
        }
    }
}
