<?php

namespace Modules\ProfilAsesmen\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\ProfilAsesmen\Http\Requests\StoreAbkRequest;
use Modules\ProfilAsesmen\Http\Requests\UbahStatusRequest;
use Modules\ProfilAsesmen\Http\Requests\UpdateAbkRequest;
use Modules\ProfilAsesmen\Http\Requests\UploadDokumenRequest;
use Modules\ProfilAsesmen\Services\AbkService;

class AbkController extends Controller
{
    use ApiResponse;

    public function __construct(private AbkService $abkService)
    {
    }

    public function index(Request $request)
    {
        $data = $this->abkService->daftar(
            $request->user(),
            $request->string('q')->trim()->value(),
            $request->input('filter.status_profil'),
            $request->integer('per_page', 15),
        );

        return $this->ok($data, 'Daftar ABK berhasil diambil.');
    }

    public function store(StoreAbkRequest $request)
    {
        $guru = $request->user();
        $input = $request->validated();

        if (! $guru->id_sekolah) {
            return $this->fail('Akun guru belum terhubung ke sekolah.', 422, ['data' => null]);
        }

        if ($this->abkService->emailSudahDipakaiPeranLain($input['email_orang_tua'])) {
            return $this->fail('Email tersebut dipakai akun yang bukan orang tua.', 422, ['data' => null]);
        }

        return $this->ok($this->abkService->simpan($guru, $input), 'ABK berhasil ditambahkan.', 201);
    }

    public function update(UpdateAbkRequest $request, int $id)
    {
        $data = $this->abkService->ubah($request->user(), $id, $request->validated());

        if (! $data) {
            return $this->fail('Data ABK tidak ditemukan.', 404, ['data' => null]);
        }

        return $this->ok($data, 'Data ABK berhasil diubah.');
    }

    public function status(UbahStatusRequest $request, int $id)
    {
        $data = $this->abkService->ubahStatus($request->user(), $id, $request->validated()['status_profil']);

        if ($data === null) {
            return $this->fail('Data ABK tidak ditemukan.', 404, ['data' => null]);
        }

        if ($data === false) {
            return $this->fail('Status hanya bisa berubah dari draft ke aktif, lalu ke nonaktif.', 422, ['data' => null]);
        }

        return $this->ok($data, 'Status profil berhasil diubah.');
    }

    public function dokumen(UploadDokumenRequest $request, int $id)
    {
        $data = $this->abkService->simpanDokumen($request->user(), $id, $request->file('dokumen'));

        if (! $data) {
            return $this->fail('Data ABK tidak ditemukan.', 404, ['data' => null]);
        }

        return $this->ok($data, 'Dokumen berhasil diunggah.');
    }

    public function show(Request $request, int $id)
    {
        $data = $this->abkService->detail($request->user(), $id);

        if (! $data) {
            return $this->fail('Data ABK tidak ditemukan.', 404, ['data' => null]);
        }

        return $this->ok($data, 'Detail ABK berhasil diambil.');
    }
}
