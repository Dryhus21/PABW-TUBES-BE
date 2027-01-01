<?php

namespace Modules\Administrasi\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Administrasi\Http\Requests\ImporMasterDataRequest;
use Modules\Administrasi\Http\Requests\StoreMasterDataRequest;
use Modules\Administrasi\Http\Requests\UpdateMasterDataRequest;
use Modules\Administrasi\Services\MasterDataService;
use Modules\Administrasi\Support\Paginasi;
use Modules\Core\Support\ApiResponse;

class MasterDataController extends Controller
{
    use ApiResponse, Paginasi;

    public function __construct(private readonly MasterDataService $service) {}

    public function index(Request $request, string $kategori): JsonResponse
    {
        $data = $this->service->daftar(
            $kategori,
            $request->query('q'),
            $this->perPage($request)
        );

        return $this->ok($data, 'Daftar master data berhasil diambil.');
    }

    public function store(StoreMasterDataRequest $request, string $kategori): JsonResponse
    {
        $master = $this->service->buat($kategori, $request->validated(), $request->user());

        return $this->ok($master, 'Master data berhasil ditambahkan.', 201);
    }

    public function update(UpdateMasterDataRequest $request, string $kategori, int $id): JsonResponse
    {
        $master = $this->service->cariDalamKategori($kategori, $id);
        if (! $master) {
            return $this->fail('Master data tidak ditemukan.', 404);
        }

        $terbaru = $this->service->ubah($master, $request->validated(), $request->user());

        return $this->ok($terbaru, 'Master data berhasil diperbarui.');
    }

    public function destroy(Request $request, string $kategori, int $id): JsonResponse
    {
        $master = $this->service->cariDalamKategori($kategori, $id);
        if (! $master) {
            return $this->fail('Master data tidak ditemukan.', 404);
        }

        $hasil = $this->service->hapus($master, $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok([], $hasil['message']);
    }

    public function impor(ImporMasterDataRequest $request, string $kategori): JsonResponse
    {
        $ringkasan = $this->service->imporCsv(
            $kategori,
            $request->file('file'),
            $request->user()
        );

        return $this->ok($ringkasan, 'Proses impor CSV master data selesai.');
    }
}
