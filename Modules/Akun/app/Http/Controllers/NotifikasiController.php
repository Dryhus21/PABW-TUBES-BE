<?php

namespace Modules\Akun\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Akun\Services\NotifikasiService;
use Modules\Core\Support\ApiResponse;

class NotifikasiController extends Controller
{
    use ApiResponse;

    public function __construct(private NotifikasiService $notifikasiService)
    {
    }

    public function index(Request $request)
    {
        // ?filter[dibaca]=false hanya menampilkan yang belum dibaca.
        $dibaca = filter_var($request->input('filter.dibaca'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if (! $request->filled('filter.dibaca')) {
            $dibaca = null;
        }

        $perHalaman = min(max((int) $request->input('per_page', 15), 1), 100);

        $data = $this->notifikasiService->daftar($request->user(), $dibaca, $perHalaman);

        return $this->ok($data, 'Daftar notifikasi berhasil diambil');
    }

    public function jumlah(Request $request)
    {
        $jumlah = $this->notifikasiService->jumlahBelumDibaca($request->user());

        return $this->ok(['jumlah' => $jumlah], 'Jumlah notifikasi belum dibaca');
    }

    public function dibaca(Request $request, int $id)
    {
        $notifikasi = $this->notifikasiService->tandaiDibaca($request->user(), $id);

        if (! $notifikasi) {
            return $this->fail('Notifikasi tidak ditemukan.', 404, ['data' => null]);
        }

        return $this->ok($notifikasi, 'Notifikasi ditandai sudah dibaca');
    }

    public function dibacaSemua(Request $request)
    {
        $jumlah = $this->notifikasiService->tandaiSemuaDibaca($request->user());

        return $this->ok(['jumlah' => $jumlah], 'Semua notifikasi ditandai sudah dibaca');
    }
}
