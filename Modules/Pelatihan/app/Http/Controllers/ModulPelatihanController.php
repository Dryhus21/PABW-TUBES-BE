<?php

namespace Modules\Pelatihan\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\Pelatihan\Http\Requests\SimpanModulRequest;
use Modules\Pelatihan\Http\Requests\SimpanTnaRequest;
use Modules\Pelatihan\Http\Requests\UbahModulRequest;
use Modules\Pelatihan\Http\Requests\UnggahMateriRequest;
use Modules\Pelatihan\Services\ModulPelatihanService;
use Modules\Pelatihan\Services\Paginasi;

class ModulPelatihanController extends Controller
{
    use ApiResponse;

    public function __construct(private ModulPelatihanService $service) {}

    public function index(Request $request)
    {
        $data = $this->service->daftar($request->user(), (array) $request->query('filter', []), $request->query('q'), Paginasi::perPage($request));

        return $this->ok($data, 'Daftar modul pelatihan');
    }

    public function store(SimpanModulRequest $request)
    {
        return $this->ok($this->service->simpan($request->validated(), $request->user()), 'Modul pelatihan disimpan sebagai draf', 201);
    }

    public function show(Request $request, int $id)
    {
        return $this->ok($this->service->detail($id, $request->user()), 'Detail modul pelatihan');
    }

    public function update(UbahModulRequest $request, int $id)
    {
        return $this->ok($this->service->ubah($id, $request->validated(), $request->user()), 'Modul pelatihan diperbarui');
    }

    public function unggahMateri(UnggahMateriRequest $request, int $id)
    {
        return $this->ok($this->service->unggahMateri($id, $request->file('berkas'), $request->user()), 'Materi pendukung diunggah');
    }

    public function terbitkan(Request $request, int $id)
    {
        return $this->ok($this->service->terbitkan($id, $request->user()), 'Modul pelatihan diterbitkan');
    }

    public function arsipkan(Request $request, int $id)
    {
        return $this->ok($this->service->arsipkan($id, $request->user()), 'Modul pelatihan diarsipkan');
    }

    public function indexTna(Request $request)
    {
        return $this->ok($this->service->daftarTna((array) $request->query('filter', []), Paginasi::perPage($request)), 'Daftar kebutuhan TNA');
    }

    public function storeTna(SimpanTnaRequest $request)
    {
        return $this->ok($this->service->simpanTna($request->validated(), $request->user()), 'Kebutuhan TNA dicatat', 201);
    }
}
