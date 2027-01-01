<?php

namespace Modules\Akun\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\User;

class ProfilService
{
    public function data(User $user): array
    {
        return [
            'id_pengguna'  => (int) $user->id_pengguna,
            'nama'         => $user->nama,
            'username'     => $user->username,
            'email'        => $user->email,
            'no_kontak'    => $user->no_kontak,
            'role'         => $user->role,
            'status_akun'  => $user->status_akun,
            'foto'         => $user->foto,
            'foto_url'     => $user->foto ? asset('storage/' . $user->foto) : null,
            // Nama sekolah hanya untuk guru.
            'nama_sekolah' => $user->isGuru() ? $user->sekolah?->nama_sekolah : null,
        ];
    }

    public function ubah(User $user, array $data): array
    {
        $user->update($data);
        $this->catat($user, 'Ubah profil');

        return $this->data($user);
    }

    public function gantiFoto(User $user, UploadedFile $foto): array
    {
        $lama = $user->foto;
        $user->update(['foto' => $foto->store('foto-profil', 'public')]);

        // Foto lama dihapus supaya penyimpanan tidak menumpuk.
        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        $this->catat($user, 'Ganti foto profil');

        return $this->data($user);
    }

    public function ubahPassword(User $user, string $lama, string $baru): bool
    {
        if (! Hash::check($lama, $user->password)) {
            return false;
        }

        // Kata sandi di-hash otomatis oleh model User.
        $user->update(['password' => $baru]);

        // Sesi di perangkat lain dicabut, sesi yang sedang dipakai tetap aktif.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();
        $this->catat($user, 'Ubah kata sandi');

        return true;
    }

    private function catat(User $user, string $aktivitas): void
    {
        LogAktivitas::create([
            'id_pengguna' => $user->id_pengguna,
            'jenis'       => 'akun',
            'aktivitas'   => $aktivitas,
            'hasil'       => 'berhasil',
            'waktu'       => now(),
        ]);
    }
}
