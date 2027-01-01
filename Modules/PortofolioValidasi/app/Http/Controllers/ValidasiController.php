<?php

namespace Modules\PortofolioValidasi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\PortofolioValidasi\Http\Requests\PutuskanValidasiRequest;
use Modules\PortofolioValidasi\Services\Paginasi;
use Modules\PortofolioValidasi\Services\ValidasiService;

class ValidasiController extends Controller
{
    use ApiResponse;

    public function __construct(private ValidasiService $service) {}

    public function index(Request $request)
    {
        return $this->ok($this->service->antrean((array) $request->query('filter', []), Paginasi::perPage($request)), 'Antrean validasi kompetensi');
    }

    public function show(int $id)
    {
        return $this->ok($this->service->detail($id), 'Detail pengajuan validasi');
    }

    public function putuskan(PutuskanValidasiRequest $request, int $id)
    {
        return $this->ok($this->service->putuskan($id, $request->validated(), $request->user()), 'Keputusan validasi disimpan');
    }
}
