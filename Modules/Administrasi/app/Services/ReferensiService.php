<?php

namespace Modules\Administrasi\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Keterampilan;
use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\Rubrik;
use Modules\Core\Models\User;

class ReferensiService
{
    public function __construct(private readonly AdministrasiAuditService $audit) {}

    public function daftarKeterampilan(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Keterampilan::query();

        if (! empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }

        if (! empty($filters['q'])) {
            $kataKunci = '%' . $filters['q'] . '%';
            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('nama_keterampilan', 'like', $kataKunci)
                    ->orWhere('kategori', 'like', $kataKunci);
            });
        }

        return $query->orderBy('nama_keterampilan')->paginate($perPage);
    }

    public function buatKeterampilan(array $data, User $aktor): Keterampilan
    {
        return DB::transaction(function () use ($data, $aktor) {
            $keterampilan = Keterampilan::create([
                'nama_keterampilan' => $data['nama_keterampilan'],
                'kategori'          => $data['kategori'],
            ]);

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Menambahkan keterampilan {$keterampilan->nama_keterampilan} ({$keterampilan->kategori})"
            );

            return $keterampilan;
        });
    }

    public function ubahKeterampilan(Keterampilan $keterampilan, array $data, User $aktor): Keterampilan
    {
        return DB::transaction(function () use ($keterampilan, $data, $aktor) {
            $sebelum = $keterampilan->only(['nama_keterampilan', 'kategori']);
            $keterampilan->fill($data);
            $keterampilan->save();

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Memperbarui keterampilan #{$keterampilan->id_keterampilan}: {$sebelum['nama_keterampilan']} -> {$keterampilan->nama_keterampilan}"
            );

            return $keterampilan;
        });
    }

    public function daftarRubrik(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Rubrik::query();

        if (array_key_exists('wajib', $filters) && $filters['wajib'] !== null && $filters['wajib'] !== '') {
            $query->where('wajib', filter_var($filters['wajib'], FILTER_VALIDATE_BOOLEAN));
        }

        if (! empty($filters['q'])) {
            $kataKunci = '%' . $filters['q'] . '%';
            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('aspek', 'like', $kataKunci)
                    ->orWhere('indikator', 'like', $kataKunci);
            });
        }

        return $query->orderBy('id_rubrik')->paginate($perPage);
    }

    public function buatRubrik(array $data, User $aktor): Rubrik
    {
        return DB::transaction(function () use ($data, $aktor) {
            $rubrik = Rubrik::create([
                'aspek'     => $data['aspek'],
                'indikator' => $data['indikator'],
                'wajib'     => (bool) ($data['wajib'] ?? true),
            ]);

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Menambahkan rubrik asesmen '{$rubrik->aspek}'"
            );

            return $rubrik;
        });
    }

    public function ubahRubrik(Rubrik $rubrik, array $data, User $aktor): Rubrik
    {
        return DB::transaction(function () use ($rubrik, $data, $aktor) {
            $rubrik->fill($data);
            $rubrik->save();

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Memperbarui rubrik asesmen #{$rubrik->id_rubrik} ({$rubrik->aspek})"
            );

            return $rubrik;
        });
    }

    public function daftarLogAktivitas(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = LogAktivitas::query()->with('pengguna:id_pengguna,nama,username,email,role');

        if (! empty($filters['jenis'])) {
            $query->where('jenis', $filters['jenis']);
        }

        if (! empty($filters['id_pengguna'])) {
            $query->where('id_pengguna', (int) $filters['id_pengguna']);
        }

        if (! empty($filters['dari'])) {
            $query->whereDate('waktu', '>=', $filters['dari']);
        }

        if (! empty($filters['sampai'])) {
            $query->whereDate('waktu', '<=', $filters['sampai']);
        }

        return $query->orderByDesc('waktu')->orderByDesc('id_log')->paginate($perPage);
    }
}
