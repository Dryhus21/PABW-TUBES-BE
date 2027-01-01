<?php

namespace Modules\Akun\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\User;

class AuthService
{
    public function login(array $data): array
    {
        // Boleh masuk memakai email atau username.
        $kolom = ! empty($data['email']) ? 'email' : 'username';
        $identitas = $data[$kolom];
        $user = User::where($kolom, $identitas)->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->gagal($user, $identitas, 'Email/username atau kata sandi salah.', 401);
        }

        if ($user->role !== $data['role']) {
            return $this->gagal($user, $identitas, 'Akun tidak terdaftar untuk peran ini.', 401);
        }

        if ($user->status_akun !== 'aktif') {
            return $this->gagal($user, $identitas, "Login ditolak. Status akun: {$user->status_akun}.", 403);
        }

        $token = $user->createToken('api-token')->plainTextToken;
        $this->catat($user->id_pengguna, 'Login', 'berhasil');

        return ['berhasil' => true, 'token' => $token, 'user' => $this->payload($user)];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
        $this->catat($user->id_pengguna, 'Logout', 'berhasil');
    }

    public function payload(User $user): array
    {
        return [
            'sub'           => (int) $user->id_pengguna,
            'id_pengguna'   => (int) $user->id_pengguna,
            'name'          => $user->nama,
            'nama'          => $user->nama,
            'username'      => $user->username,
            'email'         => $user->email,
            'role'          => $user->role,
            'status_akun'   => $user->status_akun,
            'id_sekolah'    => $user->id_sekolah ? (int) $user->id_sekolah : null,
            'wilayah_kerja' => $user->wilayah_kerja,
        ];
    }

    private function gagal(?User $user, string $identitas, string $pesan, int $kode): array
    {
        $this->catat($user?->id_pengguna, 'Login: ' . Str::limit($identitas, 150), 'gagal');

        return ['berhasil' => false, 'pesan' => $pesan, 'kode' => $kode];
    }

    private function catat(?int $idPengguna, string $aktivitas, string $hasil): void
    {
        LogAktivitas::create([
            'id_pengguna' => $idPengguna,
            'jenis'       => 'auth',
            'aktivitas'   => $aktivitas,
            'hasil'       => $hasil,
            'waktu'       => now(),
        ]);
    }
}
