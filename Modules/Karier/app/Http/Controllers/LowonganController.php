<?php

namespace Modules\Karier\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\Karier\Http\Requests\KriteriaRequest;
use Modules\Karier\Http\Requests\ShortlistRequest;
use Modules\Karier\Http\Requests\SimpanLowonganRequest;
use Modules\Karier\Http\Requests\UbahLowonganRequest;
use Modules\Karier\Services\LowonganService;
use Modules\Karier\Services\Paginasi;
use Modules\Karier\Services\ShortlistService;

class LowonganController extends Controller
{
    use ApiResponse;

    public function __construct(
        private LowonganService $service,
        private ShortlistService $shortlist,
    ) {}

    public function index(Request $request)
    {
        $filter = array_merge(
            (array) $request->query('filter', []),
            $request->only(['id_mitra', 'status', 'lokasi']),
        );

        $data = $this->service->daftar($filter, $request->query('q'), Paginasi::perPage($request));

        return $this->ok($data, 'Daftar lowongan');
    }

    public function store(SimpanLowonganRequest $request)
    {
        return $this->ok($this->service->simpan($request->validated(), $request->user()), 'Lowongan disimpan sebagai draft', 201);
    }

    public function show(int $id)
    {
        return $this->ok($this->service->cari($id), 'Detail lowongan');
    }

    public function update(UbahLowonganRequest $request, int $id)
    {
        return $this->ok($this->service->ubah($id, $request->validated(), $request->user()), 'Lowongan diperbarui');
    }

    public function destroy(Request $request, int $id)
    {
        $this->service->hapus($id, $request->user());

        return $this->ok([], 'Lowongan draft dihapus');
    }

    public function terbitkan(Request $request, int $id)
    {
        return $this->ok($this->service->terbitkan($id, $request->user()), 'Lowongan diterbitkan');
    }

    public function tutup(Request $request, int $id)
    {
        return $this->ok($this->service->tutup($id, $request->user()), 'Lowongan ditutup');
    }

    public function simpanKriteria(KriteriaRequest $request, int $id)
    {
        return $this->ok(
            $this->service->simpanKriteria($id, $request->validated('kriteria'), $request->user()),
            'Kriteria matching lowongan disimpan',
        );
    }

    public function kandidat(Request $request, int $id)
    {
        $data = $this->service->kandidat($id, Paginasi::perPage($request), Paginasi::page($request));

        return $this->ok($data, 'Daftar kandidat ABK');
    }

    public function shortlistIndex(Request $request, int $id)
    {
        return $this->ok($this->shortlist->daftar($id, Paginasi::perPage($request)), 'Daftar shortlist lowongan');
    }

    public function shortlistStore(ShortlistRequest $request, int $id)
    {
        return $this->ok(
            $this->shortlist->tambah($id, (int) $request->validated('id_abk'), $request->user()),
            'ABK ditambahkan ke shortlist',
            201,
        );
    }

    public function shortlistDestroy(Request $request, int $id, int $idAbk)
    {
        return $this->ok(
            $this->shortlist->batalkan($id, $idAbk, $request->user()),
            'Shortlist dibatalkan',
        );
    }
}
