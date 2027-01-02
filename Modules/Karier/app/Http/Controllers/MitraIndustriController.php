<?php

namespace Modules\Karier\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\Karier\Http\Requests\SimpanMitraRequest;
use Modules\Karier\Http\Requests\UbahMitraRequest;
use Modules\Karier\Http\Requests\UbahStatusMitraRequest;
use Modules\Karier\Services\MitraIndustriService;
use Modules\Karier\Services\Paginasi;

class MitraIndustriController extends Controller
{
    use ApiResponse;

    public function __construct(private MitraIndustriService $service) {}

    public function index(Request $request)
    {
        $filter = (array) $request->query('filter', []);
        if ($request->filled('status_kerja_sama')) {
            $filter['status_kerja_sama'] = $request->query('status_kerja_sama');
        }

        $data = $this->service->daftar($filter, $request->query('q'), Paginasi::perPage($request));

        return $this->ok($data, 'Daftar mitra industri');
    }

    public function store(SimpanMitraRequest $request)
    {
        return $this->ok($this->service->simpan($request->validated(), $request->user()), 'Mitra industri ditambahkan', 201);
    }

    public function show(int $id)
    {
        return $this->ok($this->service->detail($id), 'Detail mitra industri');
    }

    public function update(UbahMitraRequest $request, int $id)
    {
        return $this->ok($this->service->ubah($id, $request->validated(), $request->user()), 'Mitra industri diperbarui');
    }

    public function ubahStatus(UbahStatusMitraRequest $request, int $id)
    {
        $data = $this->service->ubahStatus($id, $request->validated('status_kerja_sama'), $request->user());

        return $this->ok($data, 'Status kerja sama mitra diperbarui');
    }
}
