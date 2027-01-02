<?php

namespace Modules\Pelaporan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Core\Support\ApiResponse;
use Modules\Pelaporan\Http\Requests\StoreJadwalLaporanRequest;
use Modules\Pelaporan\Http\Requests\StoreLaporanRequest;
use Modules\Pelaporan\Services\JadwalLaporanService;
use Modules\Pelaporan\Services\PelaporanService;

class PelaporanController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PelaporanService $pelaporan,
        private readonly JadwalLaporanService $jadwal
    ) {}

    public function progres(Request $request, int $id): JsonResponse
    {
        $data = $this->pelaporan->progresAbk($id, $request->user());
        if (! $data) {
            return $this->fail('Data ABK tidak ditemukan.', 404);
        }

        return $this->ok($data, 'Ringkasan progres perkembangan ABK berhasil diambil.');
    }

    public function store(StoreLaporanRequest $request, int $id): JsonResponse
    {
        $hasil = $this->pelaporan->buatLaporan($id, $request->validated(), $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok($hasil['data'], $hasil['message'], $hasil['status']);
    }

    public function index(Request $request, int $id): JsonResponse
    {
        $rawPerPage = $request->query('per_page');
        $perPage = is_numeric($rawPerPage) && (int) $rawPerPage > 0
            ? min((int) $rawPerPage, 100)
            : 15;

        $data = $this->pelaporan->daftarLaporanAbk($id, $request->user(), $perPage);
        if (! $data) {
            return $this->fail('Data ABK tidak ditemukan.', 404);
        }

        return $this->ok($data, 'Daftar laporan perkembangan ABK berhasil diambil.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $detail = $this->pelaporan->detailLaporan($id, $request->user());
        if (! $detail) {
            return $this->fail('Laporan tidak ditemukan.', 404);
        }

        return $this->ok($detail, 'Detail laporan perkembangan berhasil diambil.');
    }

    public function unduh(Request $request, int $id): Response|JsonResponse
    {
        $hasil = $this->pelaporan->siapkanPdf($id, $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return response($hasil['content'], 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $hasil['filename'] . '"',
        ]);
    }

    public function tambahJadwal(StoreJadwalLaporanRequest $request, int $id): JsonResponse
    {
        $hasil = $this->jadwal->tambah($id, $request->validated(), $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok($hasil['data'], $hasil['message'], $hasil['status']);
    }

    public function hapusJadwal(Request $request, int $id, int $idJadwal): JsonResponse
    {
        $hasil = $this->jadwal->hapus($id, $idJadwal, $request->user());
        if (! $hasil['ok']) {
            return $this->fail($hasil['message'], $hasil['status']);
        }

        return $this->ok([], $hasil['message']);
    }
}
