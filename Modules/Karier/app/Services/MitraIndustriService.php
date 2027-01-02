<?php

namespace Modules\Karier\Services;

use Modules\Core\Models\MitraIndustri;
use Modules\Core\Models\User;
use Modules\Karier\Exceptions\KarierException;

/**
 * UC-16: pengelolaan data mitra industri.
 * Mitra tidak dihapus permanen, melainkan dinonaktifkan.
 */
class MitraIndustriService
{
    public function __construct(private Pencatat $pencatat) {}

    public function daftar(array $filter, ?string $q, int $perPage)
    {
        return MitraIndustri::query()
            ->withCount('lowongan')
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('nama_perusahaan', 'like', "%{$q}%")
                ->orWhere('bidang', 'like', "%{$q}%")))
            ->when($filter['status_kerja_sama'] ?? null, fn ($query, $status) => $query->where('status_kerja_sama', $status))
            ->latest('id_mitra')
            ->paginate($perPage);
    }

    public function detail(int $id): MitraIndustri
    {
        $mitra = MitraIndustri::with('lowongan')->find($id);
        if (! $mitra) {
            throw KarierException::tidakDitemukan('Mitra industri tidak ditemukan');
        }

        return $mitra;
    }

    public function simpan(array $data, User $user): MitraIndustri
    {
        $mitra = MitraIndustri::create([
            'id_disnaker' => $user->id_pengguna,
            'nama_perusahaan' => $data['nama_perusahaan'],
            'bidang' => $data['bidang'],
            'alamat' => $data['alamat'],
            'email_kontak' => $data['email_kontak'],
            'status_kerja_sama' => 'aktif',
        ]);

        $this->pencatat->log($user->id_pengguna, "Menambahkan mitra industri #{$mitra->id_mitra} {$mitra->nama_perusahaan}");

        return $mitra;
    }

    public function ubah(int $id, array $data, User $user): MitraIndustri
    {
        $mitra = $this->detail($id);
        $isi = collect($data)->only(['nama_perusahaan', 'bidang', 'alamat', 'email_kontak'])->all();
        $mitra->update($isi);

        $this->pencatat->log($user->id_pengguna, "Mengubah data mitra industri #{$mitra->id_mitra} {$mitra->nama_perusahaan}");

        return $mitra->fresh();
    }

    public function ubahStatus(int $id, string $status, User $user): MitraIndustri
    {
        $mitra = $this->detail($id);

        if ($status === 'nonaktif') {
            if ($mitra->lowongan()->where('status', 'diterbitkan')->exists()) {
                throw KarierException::bentrok('Mitra tidak dapat dinonaktifkan karena masih memiliki lowongan berstatus diterbitkan.');
            }
            if ($mitra->penyaluran()->where('status', 'menunggu_keputusan')->exists()) {
                throw KarierException::bentrok('Mitra tidak dapat dinonaktifkan karena masih memiliki penyaluran yang menunggu keputusan.');
            }
        }

        $mitra->update(['status_kerja_sama' => $status]);

        $this->pencatat->log(
            $user->id_pengguna,
            "Mengubah status mitra industri #{$mitra->id_mitra} {$mitra->nama_perusahaan} menjadi {$status}",
        );

        return $mitra->fresh();
    }
}
