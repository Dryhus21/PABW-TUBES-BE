<?php

namespace Modules\Karier\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\Karier\Http\Requests\MinatPekerjaanRequest;
use Modules\Karier\Services\Paginasi;
use Modules\Karier\Services\RekomendasiService;

class RekomendasiController extends Controller
{
    use ApiResponse;

    public function __construct(private RekomendasiService $service) {}

    public function rekomendasi(Request $request, int $id)
    {
        $data = $this->service->rekomendasi($id, $request->user(), Paginasi::perPage($request), Paginasi::page($request));

        return $this->ok($data, 'Rekomendasi pekerjaan ABK');
    }

    public function minatIndex(Request $request, int $id)
    {
        return $this->ok(
            $this->service->daftarMinat($id, $request->user(), Paginasi::perPage($request)),
            'Daftar minat pekerjaan ABK',
        );
    }

    public function minatStore(MinatPekerjaanRequest $request, int $id)
    {
        return $this->ok(
            $this->service->simpanMinat($id, $request->validated(), $request->user()),
            'Minat pekerjaan ABK dicatat',
            201,
        );
    }
}
