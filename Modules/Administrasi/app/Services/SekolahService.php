<?php

namespace Modules\Administrasi\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Sekolah;
use Modules\Core\Models\User;

class SekolahService
{
    public function __construct(private readonly AdministrasiAuditService $audit) {}

    public function daftar(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Sekolah::query();

        if (! empty($filters['status_verifikasi'])) {
            $query->where('status_verifikasi', $filters['status_verifikasi']);
        }

        if (! empty($filters['q'])) {
            $kataKunci = '%' . $filters['q'] . '%';
            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('nama_sekolah', 'like', $kataKunci)
                    ->orWhere('wilayah', 'like', $kataKunci);
            });
        }

        return $query->orderByDesc('id_sekolah')->paginate($perPage);
    }

    public function buat(array $data, User $aktor): Sekolah
    {
        return DB::transaction(function () use ($data, $aktor) {
            $sekolah = Sekolah::create([
                'nama_sekolah'      => $data['nama_sekolah'],
                'wilayah'           => $data['wilayah'],
                'status_verifikasi' => 'menunggu',
            ]);

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Menambahkan sekolah {$sekolah->nama_sekolah} ({$sekolah->wilayah})"
            );

            return $sekolah;
        });
    }

    public function ubah(Sekolah $sekolah, array $data, User $aktor): Sekolah
    {
        return DB::transaction(function () use ($sekolah, $data, $aktor) {
            $sebelum = $sekolah->only(['nama_sekolah', 'wilayah']);
            $sekolah->fill($data);
            $perubahan = $sekolah->getDirty();
            $sekolah->save();

            $daftarUbah = collect($perubahan)
                ->map(fn ($nilaiBaru, $kolom) => "{$kolom}: " . ($sebelum[$kolom] ?? '-') . " -> {$nilaiBaru}")
                ->implode(', ');

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Memperbarui sekolah #{$sekolah->id_sekolah} ({$sekolah->nama_sekolah})"
                . ($daftarUbah !== '' ? " [{$daftarUbah}]" : '')
            );

            return $sekolah;
        });
    }

    public function verifikasi(Sekolah $sekolah, string $statusVerifikasi, User $aktor): Sekolah
    {
        return DB::transaction(function () use ($sekolah, $statusVerifikasi, $aktor) {
            $statusLama = $sekolah->status_verifikasi;
            $sekolah->status_verifikasi = $statusVerifikasi;
            $sekolah->save();

            $this->audit->catatLog(
                $aktor->id_pengguna,
                "Memverifikasi sekolah #{$sekolah->id_sekolah} ({$sekolah->nama_sekolah}) dari {$statusLama} ke {$statusVerifikasi}"
            );

            return $sekolah;
        });
    }
}
