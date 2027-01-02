<?php

namespace Modules\PortofolioValidasi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\PortofolioValidasi\Http\Requests\SimpanBuktiRequest;
use Modules\PortofolioValidasi\Http\Requests\UbahBuktiRequest;
use Modules\PortofolioValidasi\Services\BuktiService;

class PortofolioController extends Controller
{
    use ApiResponse;

    public function __construct(private BuktiService $service) {}

    public function portofolio(Request $request, int $idAbk)
    {
        return $this->ok($this->service->portofolio($idAbk, $request->user()), 'Portofolio digital ABK');
    }

    public function indexBukti(Request $request, int $idAbk)
    {
        return $this->ok($this->service->daftar($idAbk, (array) $request->query('filter', []), $request->user()), 'Daftar bukti kompetensi');
    }

    public function storeBukti(SimpanBuktiRequest $request, int $idAbk)
    {
        return $this->ok($this->service->simpan($idAbk, $request->validated(), $request->file('berkas'), $request->user()), 'Bukti kompetensi diunggah', 201);
    }

    public function showBukti(Request $request, int $id)
    {
        return $this->ok($this->service->detail($id, $request->user()), 'Detail bukti kompetensi');
    }

    public function updateBukti(UbahBuktiRequest $request, int $id)
    {
        return $this->ok($this->service->ubah($id, $request->validated(), $request->file('berkas'), $request->user()), 'Bukti kompetensi diperbarui');
    }

    public function destroyBukti(Request $request, int $id)
    {
        $this->service->hapus($id, $request->user());

        return $this->ok([], 'Bukti kompetensi dihapus');
    }

    public function ajukan(Request $request, int $id)
    {
        return $this->ok($this->service->ajukan($id, $request->user()), 'Bukti diajukan untuk divalidasi');
    }

    public function tarik(Request $request, int $id)
    {
        return $this->ok($this->service->tarik($id, $request->user()), 'Pengajuan validasi ditarik');
    }
}
