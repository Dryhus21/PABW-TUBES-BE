<?php

namespace Modules\Karier\Services;

use Modules\Core\Models\Abk;
use Modules\Core\Models\HasilMatching;
use Modules\Core\Models\Lowongan;

/**
 * Perhitungan skor matching kandidat ABK dengan lowongan.
 *
 * Rumus:
 * skor = Σ (bobot_kriteria / total_bobot) × nilai_aspek
 * nilai_aspek berada pada rentang 0-100:
 * - keterampilan: 100 bila keterampilan terverifikasi cocok dengan kualifikasi/posisi/tugas,
 *   50 bila kualifikasi belum diisi tetapi ABK punya keterampilan terverifikasi, 0 bila tidak cocok.
 * - minat: 100 bila minat ABK/portofolio/minat pekerjaan cocok dengan posisi/tugas/bidang, 0 bila tidak.
 * - lokasi: 100 bila wilayah sekolah sama dengan lokasi lowongan, 50 bila hanya mirip, 0 bila tidak.
 * - akomodasi: 100 bila kebutuhan akomodasi cocok/tidak dibutuhkan, 0 bila tidak tercantum/tidak cocok.
 * Kriteria tanpa nama yang dikenali diberi nilai netral 50.
 */
class MatchingService
{
    private const DEFAULT_KRITERIA = [
        ['nama_kriteria' => 'Kesesuaian keterampilan', 'bobot' => 0.4],
        ['nama_kriteria' => 'Kesesuaian minat', 'bobot' => 0.2],
        ['nama_kriteria' => 'Kesesuaian wilayah', 'bobot' => 0.2],
        ['nama_kriteria' => 'Kesesuaian akomodasi', 'bobot' => 0.2],
    ];

    /**
     * Hitung skor matching satu ABK terhadap satu lowongan.
     *
     * @return array{skor: float, alasan: string, data_lengkap: bool, rincian: array<string, int>}
     */
    public function hitung(Lowongan $lowongan, Abk $abk): array
    {
        $lowongan->loadMissing(['mitra', 'kriteria']);
        $abk->loadMissing(['sekolah', 'portofolio.buktiKompetensi.keterampilan', 'minatPekerjaan']);

        $kriteria = $this->kriteria($lowongan);
        $aspek = $this->nilaiAspek($lowongan, $abk);
        $totalBobot = array_sum(array_column($kriteria, 'bobot'));

        if ($totalBobot <= 0) {
            throw new \RuntimeException('Total bobot kriteria tidak valid.');
        }

        $skor = 0.0;
        $alasan = [];
        foreach ($kriteria as $item) {
            $kode = $this->petakanAspek($item['nama_kriteria']);
            $nilai = $aspek['nilai'][$kode] ?? 50;
            $skor += ((float) $item['bobot'] / $totalBobot) * $nilai;
            $keterangan = $aspek['keterangan'][$kode] ?? '';
            $alasan[] = $item['nama_kriteria'].': '.round($nilai).($keterangan !== '' ? " ({$keterangan})" : '');
        }

        return [
            'skor' => round($skor, 2),
            'alasan' => implode('; ', $alasan),
            'data_lengkap' => $aspek['data_lengkap'],
            'rincian' => $aspek['nilai'],
        ];
    }

    public function simpanHasil(Lowongan $lowongan, Abk $abk, array $hasil): HasilMatching
    {
        return HasilMatching::updateOrCreate(
            [
                'id_lowongan' => $lowongan->id_lowongan,
                'id_abk' => $abk->id_abk,
            ],
            [
                'skor' => $hasil['skor'],
                'alasan' => $hasil['alasan'],
                'data_lengkap' => $hasil['data_lengkap'],
            ],
        );
    }

    /**
     * Daftar nama keterampilan ABK yang sudah terverifikasi.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function keterampilanTerverifikasi(Abk $abk)
    {
        $abk->loadMissing('portofolio.buktiKompetensi.keterampilan');

        $bukti = $abk->portofolio?->buktiKompetensi ?? collect();

        return $bukti
            ->where('status_validasi', 'terverifikasi')
            ->map(fn ($item) => $item->keterampilan?->nama_keterampilan)
            ->filter()
            ->unique()
            ->values();
    }

    private function kriteria(Lowongan $lowongan): array
    {
        $items = $lowongan->relationLoaded('kriteria')
            ? $lowongan->kriteria
            : $lowongan->kriteria()->get();

        if ($items->isEmpty()) {
            return self::DEFAULT_KRITERIA;
        }

        return $items
            ->map(fn ($item) => [
                'nama_kriteria' => $item->nama_kriteria,
                'bobot' => (float) $item->bobot,
            ])
            ->all();
    }

    private function nilaiAspek(Lowongan $lowongan, Abk $abk): array
    {
        $nilai = [];
        $keterangan = [];

        // 1. Kesesuaian keterampilan terverifikasi dengan kualifikasi.
        $skills = $this->keterampilanTerverifikasi($abk);
        $targetKeterampilan = trim(implode(' ', array_filter([
            $lowongan->posisi,
            $lowongan->kualifikasi,
            $lowongan->tugas,
        ])));

        if ($skills->isEmpty()) {
            $nilai['keterampilan'] = 0;
            $keterangan['keterampilan'] = 'belum ada keterampilan terverifikasi';
        } elseif (blank($lowongan->kualifikasi)) {
            $nilai['keterampilan'] = 50;
            $keterangan['keterampilan'] = 'kualifikasi lowongan belum diisi';
        } else {
            $cocok = $skills->filter(fn ($nama) => $this->cocokTeks($nama, $targetKeterampilan));
            if ($cocok->isNotEmpty()) {
                $nilai['keterampilan'] = 100;
                $keterangan['keterampilan'] = 'terverifikasi: '.$cocok->implode(', ');
            } else {
                $nilai['keterampilan'] = 0;
                $keterangan['keterampilan'] = 'belum ada keterampilan yang cocok';
            }
        }

        // 2. Kesesuaian minat ABK dengan lowongan.
        $minatParts = array_filter([
            $abk->minat,
            $abk->portofolio?->minat,
            $abk->minatPekerjaan->pluck('pilihan')->implode(', '),
        ]);
        $minatTeks = trim(implode(' ', $minatParts));
        $targetMinat = trim(implode(' ', array_filter([
            $lowongan->posisi,
            $lowongan->tugas,
            $lowongan->kualifikasi,
            $lowongan->mitra?->bidang,
        ])));

        if (blank($minatTeks)) {
            $nilai['minat'] = 0;
            $keterangan['minat'] = 'minat ABK belum diisi';
        } elseif ($this->cocokTeks($minatTeks, $targetMinat)) {
            $nilai['minat'] = 100;
            $keterangan['minat'] = 'minat sesuai dengan lowongan';
        } else {
            $nilai['minat'] = 0;
            $keterangan['minat'] = 'minat belum sesuai';
        }

        // 3. Kesesuaian wilayah sekolah dengan lokasi lowongan.
        $wilayah = trim((string) ($abk->sekolah?->wilayah ?? ''));
        $lokasi = trim((string) $lowongan->lokasi);

        if (blank($wilayah) || blank($lokasi)) {
            $nilai['lokasi'] = 0;
            $keterangan['lokasi'] = 'wilayah sekolah atau lokasi lowongan belum diisi';
        } elseif ($this->normal($wilayah) === $this->normal($lokasi)
            || str_contains($this->normal($wilayah), $this->normal($lokasi))
            || str_contains($this->normal($lokasi), $this->normal($wilayah))) {
            $nilai['lokasi'] = 100;
            $keterangan['lokasi'] = $wilayah;
        } elseif ($this->cocokToken($wilayah, $lokasi)) {
            $nilai['lokasi'] = 50;
            $keterangan['lokasi'] = $wilayah.' mirip dengan '.$lokasi;
        } else {
            $nilai['lokasi'] = 0;
            $keterangan['lokasi'] = $wilayah.' berbeda dengan '.$lokasi;
        }

        // 4. Kesesuaian akomodasi.
        $kebutuhan = trim((string) ($abk->kebutuhan_akomodasi ?? ''));
        $tersedia = trim((string) ($lowongan->akomodasi ?? ''));

        if (blank($kebutuhan)) {
            $nilai['akomodasi'] = 100;
            $keterangan['akomodasi'] = 'tidak membutuhkan akomodasi khusus';
        } elseif (blank($tersedia)) {
            $nilai['akomodasi'] = 0;
            $keterangan['akomodasi'] = 'lowongan belum mencantumkan akomodasi';
        } elseif ($this->cocokTeks($kebutuhan, $tersedia)) {
            $nilai['akomodasi'] = 100;
            $keterangan['akomodasi'] = 'akomodasi sesuai';
        } else {
            $nilai['akomodasi'] = 0;
            $keterangan['akomodasi'] = 'akomodasi belum sesuai';
        }

        $nilai['umum'] = 50;
        $keterangan['umum'] = 'kriteria umum';

        $dataLengkap = $skills->isNotEmpty()
            && filled($minatTeks)
            && filled($wilayah)
            && filled($kebutuhan);

        return [
            'nilai' => $nilai,
            'keterangan' => $keterangan,
            'data_lengkap' => $dataLengkap,
        ];
    }

    private function petakanAspek(string $nama): string
    {
        $nama = $this->normal($nama);

        if (str_contains($nama, 'keterampilan') || str_contains($nama, 'kompetensi')
            || str_contains($nama, 'skill') || str_contains($nama, 'keahlian')) {
            return 'keterampilan';
        }
        if (str_contains($nama, 'minat') || str_contains($nama, 'interest')) {
            return 'minat';
        }
        if (str_contains($nama, 'lokasi') || str_contains($nama, 'wilayah')
            || str_contains($nama, 'jarak') || str_contains($nama, 'sekolah')
            || str_contains($nama, 'tempat')) {
            return 'lokasi';
        }
        if (str_contains($nama, 'akomodasi') || str_contains($nama, 'aksesibilitas')
            || str_contains($nama, 'fasilitas')) {
            return 'akomodasi';
        }

        return 'umum';
    }

    private function normal(string $teks): string
    {
        $teks = mb_strtolower(trim($teks));

        return preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s]+/u', ' ', $teks));
    }

    /**
     * Cocok bila salah satu teks memuat teks lain atau memiliki kata yang sama/mirip.
     */
    private function cocokTeks(string $a, string $b): bool
    {
        $a = $this->normal($a);
        $b = $this->normal($b);

        if ($a === '' || $b === '') {
            return false;
        }
        if (str_contains($a, $b) || str_contains($b, $a)) {
            return true;
        }

        return $this->cocokToken($a, $b);
    }

    /**
     * Cocok bila ada token yang sama atau beririsan minimal 4 karakter.
     */
    private function cocokToken(string $a, string $b): bool
    {
        $tokenA = array_filter(preg_split('/\s+/', $this->normal($a)) ?: [], fn ($t) => mb_strlen($t) >= 3);
        $tokenB = array_filter(preg_split('/\s+/', $this->normal($b)) ?: [], fn ($t) => mb_strlen($t) >= 3);

        foreach ($tokenA as $ta) {
            foreach ($tokenB as $tb) {
                if ($ta === $tb || str_contains($ta, $tb) || str_contains($tb, $ta)) {
                    return true;
                }
                if ($this->commonSubstringLength($ta, $tb) >= 4) {
                    return true;
                }
            }
        }

        return false;
    }

    private function commonSubstringLength(string $a, string $b): int
    {
        $max = 0;
        $lenA = strlen($a);
        $lenB = strlen($b);
        $prev = array_fill(0, $lenB + 1, 0);

        for ($i = 1; $i <= $lenA; $i++) {
            $curr = array_fill(0, $lenB + 1, 0);
            for ($j = 1; $j <= $lenB; $j++) {
                if ($a[$i - 1] === $b[$j - 1]) {
                    $curr[$j] = $prev[$j - 1] + 1;
                    $max = max($max, $curr[$j]);
                }
            }
            $prev = $curr;
        }

        return $max;
    }
}
