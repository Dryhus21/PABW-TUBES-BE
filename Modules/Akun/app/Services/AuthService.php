<?php

namespace Modules\Akun\Services;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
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

    public function aktivasi(array $data): bool
    {
        // Hanya akun berstatus terdaftar yang bisa diaktifkan.
        $user = User::where('token_aktivasi', $data['token_aktivasi'])
            ->where('status_akun', 'terdaftar')
            ->first();

        if (! $user) {
            return false;
        }

        // Kata sandi di-hash otomatis oleh model User.
        $user->update([
            'password'       => $data['password'],
            'status_akun'    => 'aktif',
            'token_aktivasi' => null,
        ]);
        $this->catat($user->id_pengguna, 'Aktivasi akun', 'berhasil');

        return true;
    }

    public function kirimTautanReset(string $email): void
    {
        // Tautan di email mengarah ke halaman frontend.
        ResetPassword::toMailUsing(function (User $user, string $token) {
            $frontend = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/');
            $tautan = $frontend . '/reset-password?token=' . $token . '&email=' . urlencode($user->email);

            return (new MailMessage)
                ->subject('Atur Ulang Kata Sandi InkluSkill')
                ->line('Kamu menerima email ini karena ada permintaan atur ulang kata sandi.')
                ->action('Atur Ulang Kata Sandi', $tautan)
                ->line('Tautan ini berlaku 60 menit. Abaikan email ini jika kamu tidak memintanya.');
        });

        Password::sendResetLink(['email' => $email]);
    }

    public function resetPassword(array $data): bool
    {
        $status = Password::reset($data, function (User $user, string $password) {
            $user->update(['password' => $password]);
            // Semua sesi lama dicabut setelah kata sandi diganti.
            $user->tokens()->delete();
            $this->catat($user->id_pengguna, 'Reset kata sandi', 'berhasil');
        });

        return $status === Password::PASSWORD_RESET;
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
