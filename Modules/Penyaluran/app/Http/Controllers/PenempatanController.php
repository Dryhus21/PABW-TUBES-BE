<?php

namespace Modules\Penyaluran\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\Core\Support\ApiResponse;
use Modules\Penyaluran\Http\Requests\BatalPenempatanRequest;
use Modules\Penyaluran\Http\Requests\PenempatanRequest;
use Modules\Penyaluran\Services\PenempatanService;

class PenempatanController extends Controller
{
    use ApiResponse;

    public function __construct(private PenempatanService $service) {}

    public function store(PenempatanRequest $request, int $id)
    {
        return $this->ok(
            $this->service->tempatkan($id, $request->validated(), $request->user()),
            'Penempatan berhasil dicatat',
            201,
        );
    }

    public function batal(BatalPenempatanRequest $request, int $id)
    {
        return $this->ok(
            $this->service->batal($id, $request->validated('alasan'), $request->user()),
            'Penempatan dibatalkan',
        );
    }
}
