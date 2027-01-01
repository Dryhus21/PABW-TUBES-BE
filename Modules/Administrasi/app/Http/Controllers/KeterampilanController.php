<?php

namespace Modules\Administrasi\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Administrasi\Http\Requests\StoreKeterampilanRequest;
use Modules\Administrasi\Http\Requests\UpdateKeterampilanRequest;
use Modules\Administrasi\Services\ReferensiService;
use Modules\Administrasi\Support\Paginasi;
use Modules\Core\Models\Keterampilan;
use Modules\Core\Support\ApiResponse;

class KeterampilanController extends Controller
{
    use ApiResponse, Paginasi;

    public function __construct(private readonly ReferensiService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filter = (array) $request->query('filter', []);
        $data = $this->service->daftarKeterampilan([
            'kategori' => $filter['kategori'] ?? $request->query('kategori'),
            'q'        => $request->query('q'),
        ], $this->perPage($request));

        return $this->ok($data, 'Daftar keterampilan berhasil diambil.');
    }

    public function store(StoreKeterampilanRequest $request): JsonResponse
    {
        $keterampilan = $this->service->buatKeterampilan($request->validated(), $request->user());

        return $this->ok($keterampilan, 'Keterampilan berhasil ditambahkan.', 201);
    }

    public function update(UpdateKeterampilanRequest $request, int $id): JsonResponse
    {
        $keterampilan = Keterampilan::find($id);
        if (! $keterampilan) {
            return $this->fail('Keterampilan tidak ditemukan.', 404);
        }

        $terbaru = $this->service->ubahKeterampilan($keterampilan, $request->validated(), $request->user());

        return $this->ok($terbaru, 'Keterampilan berhasil diperbarui.');
    }
}
