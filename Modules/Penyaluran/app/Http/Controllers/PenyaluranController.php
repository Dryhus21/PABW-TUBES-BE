<?php

namespace Modules\Penyaluran\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\Penyaluran\Http\Requests\KeputusanPenyaluranRequest;
use Modules\Penyaluran\Http\Requests\KirimPenyaluranRequest;
use Modules\Penyaluran\Services\Paginasi;
use Modules\Penyaluran\Services\PenyaluranService;

class PenyaluranController extends Controller
{
    use ApiResponse;

    public function __construct(private PenyaluranService $service) {}

    public function index(Request $request)
    {
        $filter = array_merge(
            (array) $request->query('filter', []),
            $request->only(['status', 'id_lowongan', 'id_mitra']),
        );

        return $this->ok(
            $this->service->daftar($filter, Paginasi::perPage($request)),
            'Daftar penyaluran',
        );
    }

    public function store(KirimPenyaluranRequest $request)
    {
        $data = $this->service->kirim($request->validated('id_shortlist'), $request->user());

        return $this->ok($data, 'Kandidat berhasil dikirim ke mitra', 201);
    }

    public function show(int $id)
    {
        return $this->ok($this->service->detail($id), 'Detail penyaluran');
    }

    public function ubahStatus(KeputusanPenyaluranRequest $request, int $id)
    {
        return $this->ok(
            $this->service->catatKeputusan($id, $request->validated(), $request->user()),
            'Keputusan mitra dicatat',
        );
    }

    public function riwayatAbk(Request $request, int $id)
    {
        return $this->ok(
            $this->service->riwayatAbk($id, $request->user(), Paginasi::perPage($request)),
            'Riwayat penyaluran ABK',
        );
    }
}
