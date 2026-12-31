<?php

namespace Modules\Auth\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Modules\Auth\Http\Requests\LoginRequest;
use Modules\Core\Models\User;
use Modules\Core\Support\ApiResponse;

// Sementara: login lama disesuaikan ke tabel users yang baru supaya semua anggota bisa login
// selama Fase 1-2. Modul Akun (Sarah) akan menggantikan controller ini, lalu modul Auth dimatikan.
class AuthController extends Controller
{
    use ApiResponse;

    public function login(LoginRequest $request)
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return $this->fail('Email tidak terdaftar', 401);
        }
        if ($user->role !== $data['role']) {
            return $this->fail('Email tidak terdaftar untuk role ini', 401);
        }
        if ($user->status_akun !== 'aktif') {
            return $this->fail('Akun belum aktif atau sudah dinonaktifkan', 403);
        }
        if (! Hash::check($data['password'], $user->password)) {
            return $this->fail('Password salah', 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return $this->ok(['token' => $token, 'user' => $this->payload($user)], 'Login berhasil');
    }

    public function register()
    {
        // Register bebas dihapus. Akun dibuat Disnaker (UC-10) atau lewat undangan sekolah (UC-01).
        return $this->fail('Pendaftaran mandiri tidak tersedia. Hubungi sekolah atau Disnaker.', 410);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return $this->fail('User tidak ditemukan', 404);
        }

        return $this->ok($this->payload($user));
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->ok([], 'Logout berhasil');
    }

    private function payload(User $user): array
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
}
