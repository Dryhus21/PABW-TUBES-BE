<?php

namespace Modules\Akun\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Akun\Http\Requests\UbahPasswordRequest;
use Modules\Akun\Http\Requests\UpdateProfilRequest;
use Modules\Akun\Http\Requests\UploadFotoRequest;
use Modules\Akun\Services\ProfilService;
use Modules\Core\Support\ApiResponse;

class ProfilController extends Controller
{
    use ApiResponse;

    public function __construct(private ProfilService $profilService)
    {
    }

    public function show(Request $request)
    {
        return $this->ok($this->profilService->data($request->user()), 'Data profil berhasil diambil');
    }

    public function update(UpdateProfilRequest $request)
    {
        $data = $this->profilService->ubah($request->user(), $request->validated());

        return $this->ok($data, 'Profil berhasil diperbarui');
    }

    public function foto(UploadFotoRequest $request)
    {
        $data = $this->profilService->gantiFoto($request->user(), $request->file('foto'));

        return $this->ok($data, 'Foto profil berhasil diunggah');
    }

    public function password(UbahPasswordRequest $request)
    {
        $berhasil = $this->profilService->ubahPassword(
            $request->user(),
            $request->validated()['password_lama'],
            $request->validated()['password'],
        );

        if (! $berhasil) {
            return $this->fail('Kata sandi lama salah.', 422, ['data' => null]);
        }

        return $this->ok([], 'Kata sandi berhasil diubah');
    }
}
