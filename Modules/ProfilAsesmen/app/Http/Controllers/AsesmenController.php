<?php

namespace Modules\ProfilAsesmen\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\ProfilAsesmen\Http\Requests\StoreAsesmenRequest;
use Modules\ProfilAsesmen\Http\Requests\UpdateAsesmenRequest;
use Modules\ProfilAsesmen\Http\Requests\UploadBuktiRequest;
use Modules\ProfilAsesmen\Services\AsesmenService;

class AsesmenController extends Controller
{
    use ApiResponse;

    public function __construct(private AsesmenService $service)
    {
    }

    public function rubrik(Request $request)
    {
        return $this->ok($this->service->rubrik($request->integer('per_page', 15)), 'Daftar rubrik berhasil diambil.');
    }

    public function index(Request $request, int $id)
    {
        $abk = $this->service->abk($request->user(), $id);

        if (! $abk) {
            return $this->tidakAda('Data ABK tidak ditemukan.');
        }

        return $this->ok($this->service->riwayat($abk, $request->integer('per_page', 15)), 'Riwayat asesmen berhasil diambil.');
    }

    public function store(StoreAsesmenRequest $request, int $id)
    {
        $abk = $this->service->abk($request->user(), $id, 'update');

        if (! $abk) {
            return $this->tidakAda('Data ABK tidak ditemukan.');
        }

        return $this->ok($this->service->buat($request->user(), $abk, $request->validated()), 'Asesmen draft berhasil dibuat.', 201);
    }

    public function show(Request $request, int $id)
    {
        $asesmen = $this->service->asesmen($request->user(), $id);

        if (! $asesmen) {
            return $this->tidakAda('Data asesmen tidak ditemukan.');
        }

        return $this->ok($this->service->detail($asesmen), 'Detail asesmen berhasil diambil.');
    }

    public function update(UpdateAsesmenRequest $request, int $id)
    {
        $asesmen = $this->service->asesmen($request->user(), $id, 'update');

        if (! $asesmen) {
            return $this->tidakAda('Data asesmen tidak ditemukan.');
        }

        if ($asesmen->status !== 'draft') {
            return $this->sudahFinal();
        }

        return $this->ok($this->service->ubah($request->user(), $asesmen, $request->validated()), 'Asesmen berhasil diubah.');
    }

    public function bukti(UploadBuktiRequest $request, int $id, int $idDetail)
    {
        $asesmen = $this->service->asesmen($request->user(), $id, 'update');
        $detail = $asesmen?->detail->firstWhere('id_detail', $idDetail);

        if (! $detail) {
            return $this->tidakAda('Data detail asesmen tidak ditemukan.');
        }

        if ($asesmen->status !== 'draft') {
            return $this->sudahFinal();
        }

        $this->service->simpanBukti($request->user(), $detail, $request->file('file_bukti'));

        return $this->ok($this->service->detail($asesmen), 'File bukti berhasil diunggah.');
    }

    public function kirim(Request $request, int $id)
    {
        $asesmen = $this->service->asesmen($request->user(), $id, 'update');

        if (! $asesmen) {
            return $this->tidakAda('Data asesmen tidak ditemukan.');
        }

        if ($asesmen->status !== 'draft') {
            return $this->sudahFinal();
        }

        $kurang = $this->service->rubrikBelumDinilai($asesmen);

        if ($kurang) {
            return $this->fail('Rubrik wajib belum dinilai: ' . implode(', ', $kurang) . '.', 422, ['data' => null]);
        }

        return $this->ok($this->service->kirim($request->user(), $asesmen), 'Asesmen berhasil dikirim.');
    }

    private function tidakAda(string $pesan)
    {
        return $this->fail($pesan, 404, ['data' => null]);
    }

    private function sudahFinal()
    {
        return $this->fail('Asesmen sudah final dan tidak bisa diubah.', 409, ['data' => null]);
    }
}
