<?php

namespace Modules\Administrasi\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Administrasi\Http\Requests\StoreRubrikRequest;
use Modules\Administrasi\Http\Requests\UpdateRubrikRequest;
use Modules\Administrasi\Services\ReferensiService;
use Modules\Administrasi\Support\Paginasi;
use Modules\Core\Models\Rubrik;
use Modules\Core\Support\ApiResponse;

class RubrikController extends Controller
{
    use ApiResponse, Paginasi;

    public function __construct(private readonly ReferensiService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filter = (array) $request->query('filter', []);
        $data = $this->service->daftarRubrik([
            'wajib' => $filter['wajib'] ?? $request->query('wajib'),
            'q'     => $request->query('q'),
        ], $this->perPage($request));

        return $this->ok($data, 'Daftar rubrik asesmen berhasil diambil.');
    }

    public function store(StoreRubrikRequest $request): JsonResponse
    {
        $rubrik = $this->service->buatRubrik($request->validated(), $request->user());

        return $this->ok($rubrik, 'Rubrik asesmen berhasil ditambahkan.', 201);
    }

    public function update(UpdateRubrikRequest $request, int $id): JsonResponse
    {
        $rubrik = Rubrik::find($id);
        if (! $rubrik) {
            return $this->fail('Rubrik asesmen tidak ditemukan.', 404);
        }

        $terbaru = $this->service->ubahRubrik($rubrik, $request->validated(), $request->user());

        return $this->ok($terbaru, 'Rubrik asesmen berhasil diperbarui.');
    }
}
