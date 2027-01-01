<?php

namespace Modules\Pelatihan\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\Pelatihan\Http\Requests\SimpanHasilRequest;
use Modules\Pelatihan\Http\Requests\SimpanJadwalRequest;
use Modules\Pelatihan\Http\Requests\UbahJadwalRequest;
use Modules\Pelatihan\Http\Requests\UnggahDokumentasiRequest;
use Modules\Pelatihan\Services\JadwalPelatihanService;
use Modules\Pelatihan\Services\Paginasi;

class JadwalPelatihanController extends Controller
{
    use ApiResponse;

    public function __construct(private JadwalPelatihanService $service) {}

    public function index(Request $request)
    {
        $data = $this->service->daftar($request->user(), $request->only(['dari', 'sampai', 'status']), Paginasi::perPage($request));

        return $this->ok($data, 'Daftar jadwal pelatihan');
    }

    public function store(SimpanJadwalRequest $request)
    {
        $data = collect($request->validated())->except('role_pengguna')->all();

        return $this->ok($this->service->simpan($data, $request->user()), 'Jadwal pelatihan dibuat', 201);
    }

    public function update(UbahJadwalRequest $request, int $id)
    {
        return $this->ok($this->service->ubah($id, $request->validated(), $request->user()), 'Jadwal pelatihan diperbarui');
    }

    public function peserta(Request $request, int $id)
    {
        return $this->ok($this->service->peserta($id, $request->user()), 'Peserta dan hasil pelatihan');
    }

    public function simpanHasil(SimpanHasilRequest $request, int $id)
    {
        $final = ! $request->boolean('simpan_sebagai_draft');
        $data = $this->service->simpanHasil($id, $request->validated(), $request->user());

        return $this->ok($data, $final ? 'Hasil pelatihan difinalkan dan orang tua diberi tahu' : 'Hasil pelatihan disimpan sebagai draf');
    }

    public function unggahDokumentasi(UnggahDokumentasiRequest $request, int $id)
    {
        return $this->ok($this->service->unggahDokumentasi($id, $request->file('berkas'), $request->user()), 'Dokumentasi diunggah');
    }
}
