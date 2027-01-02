<?php

namespace Modules\Pelatihan\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\Pelatihan\Http\Requests\SimpanLogLatihanRequest;
use Modules\Pelatihan\Http\Requests\SimpanModulOrtuRequest;
use Modules\Pelatihan\Http\Requests\UbahStatusModulOrtuRequest;
use Modules\Pelatihan\Services\ModulOrtuService;

class ModulOrtuController extends Controller
{
    use ApiResponse;

    public function __construct(private ModulOrtuService $service) {}

    public function index(Request $request, int $idAbk)
    {
        return $this->ok($this->service->daftar($idAbk, $request->user()), 'Daftar panduan latihan di rumah');
    }

    public function store(SimpanModulOrtuRequest $request, int $idAbk)
    {
        return $this->ok($this->service->simpan($idAbk, $request->validated(), $request->user()), 'Panduan latihan dikirim ke orang tua', 201);
    }

    public function ubahStatus(UbahStatusModulOrtuRequest $request, int $id)
    {
        return $this->ok($this->service->ubahStatus($id, $request->validated('status'), $request->user()), 'Status panduan latihan diperbarui');
    }

    public function indexLog(Request $request, int $id)
    {
        return $this->ok($this->service->daftarLog($id, $request->user()), 'Catatan latihan di rumah');
    }

    public function storeLog(SimpanLogLatihanRequest $request, int $id)
    {
        return $this->ok($this->service->simpanLog($id, $request->validated(), $request->file('berkas'), $request->user()), 'Catatan latihan disimpan', 201);
    }
}
