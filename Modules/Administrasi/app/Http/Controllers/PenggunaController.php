<?php

namespace Modules\Administrasi\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Administrasi\Http\Requests\StorePenggunaRequest;
use Modules\Administrasi\Http\Requests\UbahStatusPenggunaRequest;
use Modules\Administrasi\Http\Requests\UpdatePenggunaRequest;
use Modules\Administrasi\Services\PenggunaService;
use Modules\Administrasi\Support\Paginasi;
use Modules\Core\Support\ApiResponse;

class PenggunaController extends Controller
{
    use ApiResponse, Paginasi;

    public function __construct(private readonly PenggunaService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filter = (array) $request->query('filter', []);
        $data = $this->service->daftar([
            'role'        => $filter['role'] ?? null,
            'status_akun' => $filter['status_akun'] ?? null,
            'q'           => $request->query('q'),
        ], $this->perPage($request));

        return $this->ok($data, 'Daftar pengguna berhasil diambil.');
    }

    public function store(StorePenggunaRequest $request): JsonResponse
    {
        $pengguna = $this->service->buat($request->validated(), $request->user());

        return $this->ok($pengguna, 'Akun pengguna berhasil dibuat.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $pengguna = $this->service->detail($id);
        if (! $pengguna) {
            return $this->fail('Pengguna tidak ditemukan.', 404);
        }

        return $this->ok($pengguna, 'Detail pengguna berhasil diambil.');
    }

    public function update(UpdatePenggunaRequest $request, int $id): JsonResponse
    {
        $pengguna = $this->service->detail($id);
        if (! $pengguna) {
            return $this->fail('Pengguna tidak ditemukan.', 404);
        }

        $terbaru = $this->service->ubah($pengguna, $request->validated(), $request->user());

        return $this->ok($terbaru, 'Data pengguna berhasil diperbarui.');
    }

    public function ubahStatus(UbahStatusPenggunaRequest $request, int $id): JsonResponse
    {
        $pengguna = $this->service->detail($id);
        if (! $pengguna) {
            return $this->fail('Pengguna tidak ditemukan.', 404);
        }

        $hasil = $this->service->ubahStatus(
            $pengguna,
            $request->validated('status_akun'),
            $request->validated('alasan'),
            $request->user()
        );

        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok($hasil['data'], $hasil['message']);
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $pengguna = $this->service->detail($id);
        if (! $pengguna) {
            return $this->fail('Pengguna tidak ditemukan.', 404);
        }

        $hasil = $this->service->resetPassword($pengguna, $request->user());

        return $this->ok($hasil, 'Token atur ulang kata sandi berhasil dibuat.');
    }
}
