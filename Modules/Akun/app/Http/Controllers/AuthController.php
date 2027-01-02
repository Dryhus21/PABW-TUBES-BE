<?php

namespace Modules\Akun\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Akun\Http\Requests\AktivasiRequest;
use Modules\Akun\Http\Requests\LoginRequest;
use Modules\Akun\Http\Requests\LupaPasswordRequest;
use Modules\Akun\Http\Requests\ResetPasswordRequest;
use Modules\Akun\Services\AuthService;
use Modules\Core\Support\ApiResponse;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(private AuthService $authService)
    {
    }

    public function login(LoginRequest $request)
    {
        $hasil = $this->authService->login($request->validated());

        if (! $hasil['berhasil']) {
            return $this->fail($hasil['pesan'], $hasil['kode'], ['data' => null]);
        }

        return $this->ok(['token' => $hasil['token'], 'user' => $hasil['user']], 'Login berhasil');
    }

    public function aktivasi(AktivasiRequest $request)
    {
        if (! $this->authService->aktivasi($request->validated())) {
            return $this->fail('Token aktivasi tidak valid atau sudah dipakai.', 422, ['data' => null]);
        }

        return $this->ok([], 'Akun berhasil diaktifkan. Silakan login.');
    }

    public function lupaPassword(LupaPasswordRequest $request)
    {
        $this->authService->kirimTautanReset($request->validated()['email']);

        // Pesan dibuat sama agar orang lain tidak bisa menebak email yang terdaftar.
        return $this->ok([], 'Jika email terdaftar, tautan atur ulang kata sandi sudah dikirim.');
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        // Konfirmasi kata sandi sudah dicek di Form Request.
        if (! $this->authService->resetPassword($request->validated())) {
            return $this->fail('Token reset tidak valid atau sudah kedaluwarsa.', 422, ['data' => null]);
        }

        return $this->ok([], 'Kata sandi berhasil diganti. Silakan login.');
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request->user());

        return $this->ok([], 'Logout berhasil');
    }
}
