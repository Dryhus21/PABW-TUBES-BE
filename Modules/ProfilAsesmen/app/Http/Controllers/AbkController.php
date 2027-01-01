<?php

namespace Modules\ProfilAsesmen\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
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

    public function show(Request $request, int $id)
    {
        $data = $this->abkService->detail($request->user(), $id);

        if (! $data) {
            return $this->fail('Data ABK tidak ditemukan.', 404, ['data' => null]);
        }

        return $this->ok($data, 'Detail ABK berhasil diambil.');
    }
}
