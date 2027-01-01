<?php

namespace Modules\ProfilAsesmen\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Modules\Core\Models\Abk;
use Modules\Core\Models\User;

class AbkService
{
    public function daftar(User $user, ?string $cari, ?string $status, int $perPage): LengthAwarePaginator
    {
        $query = Abk::query()->with(['sekolah', 'guru', 'orangTua']);

        match ($user->role) {
            'guru'      => $query->where('id_sekolah', $user->id_sekolah),
            'orang_tua' => $query->where('id_orang_tua', $user->id_pengguna),
            'dinas'     => $query->whereHas('persetujuan', fn ($q) => $q->where('status', 'disetujui')),
        };

        if ($cari) {
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$cari}%")->orWhere('nisn', 'like', "%{$cari}%"));
        }

        if ($status) {
            $query->where('status_profil', $status);
        }

        // Batas per halaman: 1 sampai 100.
        $perPage = min(max($perPage, 1), 100);

        return $query->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Abk $abk) => $this->data($abk));
    }

    // Mengembalikan null bila ABK tidak ada atau tidak boleh dilihat (controller menjawab 404).
    public function detail(User $user, int $id): ?array
    {
        $abk = Abk::with(['sekolah', 'guru', 'orangTua'])->find($id);

        if (! $abk || Gate::forUser($user)->denies('view', $abk)) {
            return null;
        }

        return $this->data($abk);
    }

    private function data(Abk $abk): array
    {
        return [
            'id_abk'              => (int) $abk->id_abk,
            'nisn'                => $abk->nisn,
            'nama'                => $abk->nama,
            'tgl_lahir'           => $abk->tgl_lahir?->format('Y-m-d'),
            'kategori_kebutuhan'  => $abk->kategori_kebutuhan,
            'minat'               => $abk->minat,
            'kemampuan_awal'      => $abk->kemampuan_awal,
            'kebutuhan_akomodasi' => $abk->kebutuhan_akomodasi,
            'dokumen_pendukung'   => $abk->dokumen_pendukung,
            'status_profil'       => $abk->status_profil,
            'id_sekolah'          => (int) $abk->id_sekolah,
            'nama_sekolah'        => $abk->sekolah?->nama_sekolah,
            'id_guru'             => (int) $abk->id_guru,
            'nama_guru'           => $abk->guru?->nama,
            'id_orang_tua'        => $abk->id_orang_tua ? (int) $abk->id_orang_tua : null,
            'nama_orang_tua'      => $abk->orangTua?->nama,
        ];
    }
}
