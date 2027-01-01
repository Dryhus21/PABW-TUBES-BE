<?php

namespace Modules\Administrasi\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\MasterData;
use Modules\Core\Models\User;

class MasterDataService
{
    public function __construct(private readonly AdministrasiAuditService $audit) {}

    public function daftar(string $kategori, ?string $q, int $perPage): LengthAwarePaginator
    {
        $query = MasterData::query()->where('kategori', $kategori);

        if ($q !== null && $q !== '') {
            $kataKunci = '%' . $q . '%';
            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('kode', 'like', $kataKunci)
                    ->orWhere('nilai', 'like', $kataKunci);
            });
        }

        return $query->orderBy('kode')->paginate($perPage);
    }

    public function cariDalamKategori(string $kategori, int $idMaster): ?MasterData
    {
        return MasterData::where('kategori', $kategori)
            ->where('id_master', $idMaster)
            ->first();
    }

    public function buat(string $kategori, array $data, User $aktor): MasterData
    {
        return DB::transaction(function () use ($kategori, $data, $aktor) {
            $master = MasterData::create([
                'kategori' => $kategori,
                'kode'     => trim($data['kode']),
                'nilai'    => trim($data['nilai']),
            ]);

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Menambahkan master data [{$kategori}] {$master->kode}: {$master->nilai}"
            );

            return $master;
        });
    }

    public function ubah(MasterData $master, array $data, User $aktor): MasterData
    {
        return DB::transaction(function () use ($master, $data, $aktor) {
            $sebelum = $master->only(['kode', 'nilai']);
            $master->fill([
                'kode'  => isset($data['kode']) ? trim($data['kode']) : $master->kode,
                'nilai' => isset($data['nilai']) ? trim($data['nilai']) : $master->nilai,
            ]);
            $master->save();

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Memperbarui master data [{$master->kategori}] #{$master->id_master}: {$sebelum['kode']} ({$sebelum['nilai']}) -> {$master->kode} ({$master->nilai})"
            );

            return $master;
        });
    }

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    public function hapus(MasterData $master, User $aktor): array
    {
        if ($this->sedangDipakai($master)) {
            return [
                'ok'      => false,
                'status'  => 409,
                'message' => "Master data '{$master->nilai}' tidak dapat dihapus karena sedang digunakan di tabel lain.",
            ];
        }

        DB::transaction(function () use ($master, $aktor) {
            $kategori = $master->kategori;
            $kode = $master->kode;
            $nilai = $master->nilai;
            $master->delete();

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Menghapus master data [{$kategori}] {$kode}: {$nilai}"
            );
        });

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'Master data berhasil dihapus.',
        ];
    }

    /**
     * @return array{total_baris: int, berhasil: int, gagal: int, baris_gagal: array<int, array<string, mixed>>}
     */
    public function imporCsv(string $kategori, UploadedFile $file, User $aktor): array
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            return ['total_baris' => 0, 'berhasil' => 0, 'gagal' => 0, 'baris_gagal' => []];
        }

        $kodeSudahAda = MasterData::where('kategori', $kategori)
            ->pluck('kode')
            ->map(fn ($kode) => mb_strtolower($kode))
            ->flip()
            ->all();

        $barisValid = [];
        $barisGagal = [];
        $nomorBaris = 0;

        try {
            while (($kolom = fgetcsv($handle, 0, ',')) !== false) {
                $nomorBaris++;

                if ($nomorBaris === 1 && isset($kolom[0])) {
                    // Hapus UTF-8 BOM jika file CSV diekspor dari Excel.
                    $kolom[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $kolom[0]);
                }

                if ($kolom === [null] || (count($kolom) === 1 && trim((string) $kolom[0]) === '')) {
                    continue;
                }

                $kode = trim((string) ($kolom[0] ?? ''));
                $nilai = trim((string) ($kolom[1] ?? ''));

                if ($nomorBaris === 1 && mb_strtolower($kode) === 'kode' && mb_strtolower($nilai) === 'nilai') {
                    continue;
                }

                $alasan = $this->validasiBarisCsv($kode, $nilai, $kolom, $kodeSudahAda);
                if ($alasan !== null) {
                    $barisGagal[] = [
                        'baris'  => $nomorBaris,
                        'kode'   => $kode,
                        'nilai'  => $nilai,
                        'alasan' => $alasan,
                    ];
                    continue;
                }

                $kodeSudahAda[mb_strtolower($kode)] = true;
                $barisValid[] = [
                    'kategori'   => $kategori,
                    'kode'       => $kode,
                    'nilai'      => $nilai,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        } finally {
            fclose($handle);
        }

        DB::transaction(function () use ($kategori, $barisValid, $barisGagal, $aktor) {
            if ($barisValid !== []) {
                MasterData::insert($barisValid);
            }

            $jumlahBerhasil = count($barisValid);
            $jumlahGagal = count($barisGagal);
            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Impor CSV master data [{$kategori}]: {$jumlahBerhasil} berhasil, {$jumlahGagal} gagal"
            );
        });

        return [
            'total_baris' => count($barisValid) + count($barisGagal),
            'berhasil'    => count($barisValid),
            'gagal'       => count($barisGagal),
            'baris_gagal' => $barisGagal,
        ];
    }

    private function validasiBarisCsv(string $kode, string $nilai, array $kolom, array $kodeSudahAda): ?string
    {
        if (count($kolom) < 2 || $kode === '' || $nilai === '') {
            return 'Kolom kode dan nilai wajib diisi.';
        }

        if (mb_strlen($kode) > 50) {
            return 'Panjang kode maksimal 50 karakter.';
        }

        if (mb_strlen($nilai) > 150) {
            return 'Panjang nilai maksimal 150 karakter.';
        }

        if (isset($kodeSudahAda[mb_strtolower($kode)])) {
            return "Kode '{$kode}' sudah terdaftar pada kategori ini.";
        }

        return null;
    }

    private function sedangDipakai(MasterData $master): bool
    {
        $kandidat = array_values(array_unique([$master->nilai, $master->kode]));

        return match ($master->kategori) {
            'wilayah' => DB::table('sekolah')->whereIn('wilayah', $kandidat)->exists()
                || DB::table('users')->whereIn('wilayah_kerja', $kandidat)->exists()
                || DB::table('kebutuhan_tna')->whereIn('wilayah', $kandidat)->exists()
                || DB::table('lowongan')->whereIn('lokasi', $kandidat)->exists()
                || DB::table('data_agregat')->whereIn('wilayah', $kandidat)->exists(),
            'kategori_kebutuhan' => DB::table('abk')->whereIn('kategori_kebutuhan', $kandidat)->exists(),
            'kategori_keterampilan' => DB::table('keterampilan')->whereIn('kategori', $kandidat)->exists(),
            'bidang' => DB::table('mitra_industri')->whereIn('bidang', $kandidat)->exists(),
            default => false,
        };
    }
}
