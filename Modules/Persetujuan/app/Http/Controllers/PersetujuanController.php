<?php

namespace Modules\Persetujuan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Support\ApiResponse;
use Modules\Persetujuan\Http\Requests\AjukanPersetujuanRequest;
use Modules\Persetujuan\Http\Requests\SetujuiPersetujuanRequest;
use Modules\Persetujuan\Services\PersetujuanService;

class PersetujuanController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly PersetujuanService $service) {}

    public function store(AjukanPersetujuanRequest $request, int $id): JsonResponse
    {
        $hasil = $this->service->ajukan($id, $request->validated(), $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok($hasil['data'], $hasil['message'], $hasil['status']);
    }

    public function index(Request $request): JsonResponse
    {
        $filter = (array) $request->query('filter', []);
        $rawPerPage = $request->query('per_page');
        $perPage = is_numeric($rawPerPage) && (int) $rawPerPage > 0
            ? min((int) $rawPerPage, 100)
            : 15;

        $data = $this->service->daftarUntukOrangTua(
            $request->user(),
            $filter['status'] ?? null,
            $perPage
        );

        return $this->ok($data, 'Daftar permintaan persetujuan berhasil diambil.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $detail = $this->service->detailUntukOrangTua($id, $request->user());
        if (! $detail) {
            return $this->fail('Permintaan persetujuan tidak ditemukan.', 404);
        }

        return $this->ok($detail, 'Detail permintaan persetujuan berhasil diambil.');
    }

    public function setujui(SetujuiPersetujuanRequest $request, int $id): JsonResponse
    {
        $hasil = $this->service->setujui($id, $request->validated('jenis_data'), $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok($hasil['data'], $hasil['message']);
    }

    public function tolak(Request $request, int $id): JsonResponse
    {
        $hasil = $this->service->tolak($id, $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok($hasil['data'], $hasil['message']);
    }

    public function cabut(Request $request, int $id): JsonResponse
    {
        $hasil = $this->service->cabut($id, $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok($hasil['data'], $hasil['message']);
    }

    public function statusAbk(Request $request, int $id): JsonResponse
    {
        $hasil = $this->service->statusTerakhirAbk($id, $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok($hasil['data'], $hasil['message']);
    }
}
