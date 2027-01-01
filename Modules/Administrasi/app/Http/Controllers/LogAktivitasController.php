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
        $tervalidasi = $request->validate([
            'filter.jenis'       => ['nullable', 'string', 'max:50'],
            'filter.id_pengguna' => ['nullable', 'integer', 'min:1'],
            'dari'               => ['nullable', 'date'],
            'sampai'             => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'filter.id_pengguna.integer' => 'ID pengguna pada filter harus berupa angka.',
            'dari.date'                  => 'Format tanggal awal tidak valid.',
            'sampai.date'                => 'Format tanggal akhir tidak valid.',
            'sampai.after_or_equal'      => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);

        $filter = (array) ($tervalidasi['filter'] ?? []);
        $data = $this->service->daftarLogAktivitas([
            'jenis'       => $filter['jenis'] ?? null,
            'id_pengguna' => $filter['id_pengguna'] ?? null,
            'dari'        => $tervalidasi['dari'] ?? null,
            'sampai'      => $tervalidasi['sampai'] ?? null,
        ], $this->perPage($request));

        return $this->ok($data, 'Daftar log aktivitas berhasil diambil.');
    }
}
