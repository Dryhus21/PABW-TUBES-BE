<?php

namespace Modules\Administrasi\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Administrasi\Http\Requests\StoreSekolahRequest;
use Modules\Administrasi\Http\Requests\UpdateSekolahRequest;
use Modules\Administrasi\Http\Requests\VerifikasiSekolahRequest;
use Modules\Administrasi\Services\SekolahService;
use Modules\Administrasi\Support\Paginasi;
use Modules\Core\Models\Sekolah;
use Modules\Core\Support\ApiResponse;

class SekolahController extends Controller
{
    use ApiResponse, Paginasi;

    public function __construct(private readonly SekolahService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filter = (array) $request->query('filter', []);
        $data = $this->service->daftar([
            'status_verifikasi' => $filter['status_verifikasi'] ?? null,
            'q'                 => $request->query('q'),
        ], $this->perPage($request));

        return $this->ok($data, 'Daftar sekolah berhasil diambil.');
    }

    public function store(StoreSekolahRequest $request): JsonResponse
    {
        $sekolah = $this->service->buat($request->validated(), $request->user());

        return $this->ok($sekolah, 'Sekolah berhasil ditambahkan.', 201);
    }

    public function update(UpdateSekolahRequest $request, int $id): JsonResponse
    {
        $sekolah = Sekolah::find($id);
        if (! $sekolah) {
            return $this->fail('Sekolah tidak ditemukan.', 404);
        }

        $terbaru = $this->service->ubah($sekolah, $request->validated(), $request->user());

        return $this->ok($terbaru, 'Data sekolah berhasil diperbarui.');
    }

    public function verifikasi(VerifikasiSekolahRequest $request, int $id): JsonResponse
    {
        $sekolah = Sekolah::find($id);
        if (! $sekolah) {
            return $this->fail('Sekolah tidak ditemukan.', 404);
        }

        $terbaru = $this->service->verifikasi(
            $sekolah,
            $request->validated('status_verifikasi'),
            $request->user()
        );

        return $this->ok($terbaru, 'Status verifikasi sekolah berhasil diperbarui.');
    }
}
