<?php

namespace Modules\Akun\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Akun\Http\Requests\LoginRequest;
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

    public function logout(Request $request)
    {
        $this->authService->logout($request->user());

        return $this->ok([], 'Logout berhasil');
    }
}
