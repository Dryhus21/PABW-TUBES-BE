<?php

namespace Modules\Auth\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Auth\Http\Requests\LoginRequest;
use Modules\Auth\Http\Requests\RegisterRequest;
use Modules\Core\Models\Sekolah;
use Modules\Core\Models\User;
use Modules\Core\Support\ApiResponse;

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
        if ($user->status !== 'aktif') {
            return $this->fail('Akun belum aktif atau disuspend', 403);
        }
        if (! Hash::check($data['password'], $user->password_hash)) {
            return $this->fail('Password salah', 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        $payload = [
            'sub'        => (int) $user->id_user,
            'name'       => $user->nama_lengkap,
            'email'      => $user->email,
            'role'       => $user->role,
            'id_sekolah' => $user->id_sekolah ? (int) $user->id_sekolah : null,
            'unit_kerja' => $user->unit_kerja,
            'kelas_ajar' => $user->kelas_ajar,
        ];

        return $this->ok(['token' => $token, 'user' => $payload], 'Login berhasil');
    }

    public function register(RegisterRequest $request)
    {
        $d = $request->validated();

        if (User::where('email', $d['email'])->exists()) {
            return $this->fail('Email sudah terdaftar', 409);
        }

        $idSekolah = null;
        if ($d['role'] === 'guru') {
            $idSekolah = $d['id_sekolah'] ?? null;
            if (! $idSekolah) {
                if (empty($d['nama_sekolah'])) {
                    return $this->fail('id_sekolah atau nama_sekolah wajib untuk guru', 422);
                }
                $sekolah = Sekolah::where('nama_sekolah', trim($d['nama_sekolah']))->first();
                if (! $sekolah) {
                    return $this->fail('Sekolah "' . $d['nama_sekolah'] . '" tidak ditemukan', 422);
                }
                $idSekolah = $sekolah->id_sekolah;
            }
        }

        $base = [
            'nama_lengkap'  => $d['nama_lengkap'],
            'email'         => $d['email'],
            'password_hash' => Hash::make($d['password']),
            'role'          => $d['role'],
            'status'        => 'aktif',
            'nomor_hp'      => $d['nomor_hp'] ?? null,
        ];

        $result = DB::transaction(function () use ($d, $base, $idSekolah) {
            switch ($d['role']) {
                case 'guru':
                    $user = User::create(array_merge($base, [
                        'id_sekolah' => $idSekolah,
                        'kelas_ajar' => $d['kelas_ajar'] ?? null,
                    ]));
                    return ['user' => $user, 'message' => 'Registrasi guru berhasil'];

                case 'orang_tua':
                    $user = User::create(array_merge($base, [
                        'hubungan_abk'     => $d['hubungan_abk'] ?? 'orang_tua',
                        'preferensi_notif' => $d['preferensi_notif'] ?? 'mingguan',
                        'mode_tampilan'    => $d['mode_tampilan'] ?? 'detail',
                    ]));

                    if (! empty($d['id_siswa'])) {
                        DB::table('siswa_orang_tua')->insert([
                            'id_siswa'   => (int) $d['id_siswa'],
                            'id_user'    => $user->id_user,
                            'is_primary' => 1,
                        ]);
                    }
                    return ['user' => $user, 'message' => 'Registrasi orang tua berhasil'];

                default:
                    $user = User::create(array_merge($base, [
                        'nip'        => $d['nip'] ?? null,
                        'unit_kerja' => $d['unit_kerja'] ?? null,
                    ]));
                    return ['user' => $user, 'message' => 'Registrasi dinas berhasil'];
            }
        });

        return $this->ok(['id_user' => $result['user']->id_user], $result['message']);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return $this->fail('User tidak ditemukan', 404);
        }

        return $this->ok([
            'sub'        => (int) $user->id_user,
            'id_user'    => (int) $user->id_user,
            'name'       => $user->nama_lengkap,
            'nama_lengkap' => $user->nama_lengkap,
            'email'      => $user->email,
            'role'       => $user->role,
            'status'     => $user->status,
            'nomor_hp'   => $user->nomor_hp,
            'id_sekolah' => $user->id_sekolah ? (int) $user->id_sekolah : null,
            'kelas_ajar' => $user->kelas_ajar,
            'unit_kerja' => $user->unit_kerja,
            'nip'        => $user->nip,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->ok([], 'Logout berhasil');
    }
}
