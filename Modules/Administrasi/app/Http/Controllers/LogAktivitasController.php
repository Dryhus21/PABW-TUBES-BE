<?php

namespace Modules\Administrasi\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Administrasi\Services\ReferensiService;
use Modules\Administrasi\Support\Paginasi;
use Modules\Core\Support\ApiResponse;

class LogAktivitasController extends Controller
{
    use ApiResponse, Paginasi;

    public function __construct(private readonly ReferensiService $service) {}

    public function index(Request $request): JsonResponse
    {
        $filter = (array) $request->query('filter', []);
        $data = $this->service->daftarLogAktivitas([
            'jenis'       => $filter['jenis'] ?? null,
            'id_pengguna' => $filter['id_pengguna'] ?? null,
            'dari'        => $request->query('dari'),
            'sampai'      => $request->query('sampai'),
        ], $this->perPage($request));

        return $this->ok($data, 'Daftar log aktivitas berhasil diambil.');
    }
}
