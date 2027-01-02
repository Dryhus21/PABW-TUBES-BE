<?php

namespace Modules\Pelaporan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Support\ApiResponse;
use Modules\Pelaporan\Services\AnalitikService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalitikController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly AnalitikService $service) {}

    public function ringkasan(Request $request): JsonResponse
    {
        $periode = $request->query('periode');
        if ($periode !== null && $periode !== '' && ! $this->periodeValid($periode)) {
            return $this->fail('Format periode harus YYYY-MM dengan bulan 01 sampai 12.', 422);
        }

        $data = $this->service->ringkasan(
            $request->query('wilayah'),
            $periode ?: null
        );

        return $this->ok($data, 'Ringkasan analitik berhasil diambil.');
    }

    public function sebaran(): JsonResponse
    {
        return $this->ok($this->service->sebaran(), 'Sebaran data analitik berhasil diambil.');
    }

    public function ekspor(Request $request): StreamedResponse|JsonResponse
    {
        $periode = $request->query('periode');
        if ($periode !== null && $periode !== '' && ! $this->periodeValid($periode)) {
            return $this->fail('Format periode harus YYYY-MM dengan bulan 01 sampai 12.', 422);
        }

        $baris = $this->service->dataAgregatUntukEkspor(
            $request->query('wilayah'),
            $periode ?: null
        );

        $namaFile = 'analitik-inkluskill-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($baris) {
            $output = fopen('php://output', 'wb');
            // Sisipkan UTF-8 BOM agar karakter terbaca rapi saat dibuka di Microsoft Excel.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Wilayah',
                'Periode',
                'Jumlah ABK Produktif',
                'Jumlah Lowongan',
                'Jumlah Tersalurkan',
                'Waktu Sinkron',
            ]);

            foreach ($baris as $item) {
                fputcsv($output, [
                    $this->bersihkanSelCsv($item->wilayah),
                    $this->bersihkanSelCsv($item->periode),
                    $item->jumlah_abk_produktif,
                    $item->jumlah_lowongan,
                    $item->jumlah_tersalurkan,
                    $item->waktu_sinkron?->format('Y-m-d H:i:s') ?? '-',
                ]);
            }

            fclose($output);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function periodeValid(mixed $periode): bool
    {
        return is_string($periode) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1;
    }

    private function bersihkanSelCsv(?string $nilai): string
    {
        $teks = (string) ($nilai ?? '');
        if ($teks !== '' && preg_match('/^[=+\-@\t\r]/', $teks) === 1) {
            return "'" . $teks;
        }

        return $teks;
    }
}
