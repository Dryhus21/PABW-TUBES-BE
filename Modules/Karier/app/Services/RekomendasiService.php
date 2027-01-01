<?php

namespace Modules\Karier\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Models\Lowongan;
use Modules\Core\Models\MinatPekerjaan;
use Modules\Core\Models\User;

/**
 * UC-15: rekomendasi pekerjaan dan minat pekerjaan ABK.
 */
class RekomendasiService
{
    public function __construct(
        private AksesAbk $akses,
        private MatchingService $matching,
        private Pencatat $pencatat,
    ) {}

    public function rekomendasi(int $idAbk, User $user, int $perPage, int $page): LengthAwarePaginator
    {
        $abk = $this->akses->lihat($idAbk, $user);

        $lowonganList = Lowongan::query()
            ->where('status', 'diterbitkan')
            ->whereHas('mitra', fn ($query) => $query->where('status_kerja_sama', 'aktif'))
            ->with(['mitra', 'kriteria'])
            ->get();

        $hasil = [];
        foreach ($lowonganList as $lowongan) {
            try {
                $perhitungan = $this->matching->hitung($lowongan, $abk);
                $hasil[] = $this->bentukRekomendasi($lowongan, $perhitungan);
            } catch (\Throwable $e) {
                $hasil[] = $this->bentukRekomendasi($lowongan, [
                    'skor' => null,
                    'alasan' => 'Perhitungan matching gagal: '.$e->getMessage(),
                    'data_lengkap' => false,
                ]);
            }
        }

        usort($hasil, fn ($a, $b) => ($b['skor'] ?? -1) <=> ($a['skor'] ?? -1));

        $total = count($hasil);
        $data = array_slice($hasil, max(0, ($page - 1) * $perPage), $perPage);

        return new LengthAwarePaginator($data, $total, $perPage, $page, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);
    }

    public function daftarMinat(int $idAbk, User $user, int $perPage)
    {
        $abk = $this->akses->lihat($idAbk, $user);

        return MinatPekerjaan::query()
            ->with('lowongan:id_lowongan,posisi,status', 'pencatat:id_pengguna,nama,role')
            ->where('id_abk', $abk->id_abk)
            ->latest('id_minat')
            ->paginate($perPage);
    }

    public function simpanMinat(int $idAbk, array $data, User $user): MinatPekerjaan
    {
        $abk = $this->akses->lihat($idAbk, $user);

        $minat = MinatPekerjaan::create([
            'id_abk' => $abk->id_abk,
            'id_lowongan' => $data['id_lowongan'] ?? null,
            'pilihan' => $data['pilihan'],
            'dicatat_oleh' => $user->id_pengguna,
            'tanggal' => today(),
        ]);

        $this->pencatat->log(
            $user->id_pengguna,
            "Mencatat minat pekerjaan ABK #{$abk->id_abk}: {$minat->pilihan}",
        );

        return $minat->load('lowongan:id_lowongan,posisi,status');
    }

    private function bentukRekomendasi(Lowongan $lowongan, array $perhitungan): array
    {
        return [
            'id_lowongan' => $lowongan->id_lowongan,
            'posisi' => $lowongan->posisi,
            'mitra' => $lowongan->mitra?->nama_perusahaan,
            'bidang' => $lowongan->mitra?->bidang,
            'lokasi' => $lowongan->lokasi,
            'akomodasi' => $lowongan->akomodasi,
            'batas_waktu' => $lowongan->batas_waktu?->toDateString(),
            'skor' => $perhitungan['skor'],
            'alasan' => $perhitungan['alasan'],
            'data_lengkap' => $perhitungan['data_lengkap'],
        ];
    }
}
