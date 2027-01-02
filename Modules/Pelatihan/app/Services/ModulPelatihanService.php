<?php

namespace Modules\Pelatihan\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\HasilPelatihan;
use Modules\Core\Models\KebutuhanTna;
use Modules\Core\Models\ModulOrtu;
use Modules\Core\Models\ModulPelatihan;
use Modules\Core\Models\User;
use Modules\Pelatihan\Exceptions\PelatihanException;

/**
 * UC-14: modul pelatihan dan kebutuhan TNA.
 * Status modul: draft -> diterbitkan -> diarsipkan.
 */
class ModulPelatihanService
{
    /** Kolom yang wajib terisi sebelum modul diterbitkan. */
    private const WAJIB_TERBIT = ['judul' => 'judul', 'kompetensi' => 'kompetensi', 'langkah' => 'langkah', 'alat_bahan' => 'alat dan bahan'];

    public function __construct(private Pencatat $pencatat, private AksesAbk $akses) {}

    /**
     * Modul yang boleh dilihat guru dan Disnaker: semua yang diterbitkan atau diarsipkan,
     * ditambah draf milik sendiri.
     */
    private function terlihat(User $user): Builder
    {
        return ModulPelatihan::query()->where(function ($q) use ($user) {
            $q->whereIn('status', ['diterbitkan', 'diarsipkan'])
                ->orWhere('id_penyusun', $user->id_pengguna);
        });
    }

    public function daftar(User $user, array $filter, ?string $q, int $perPage)
    {
        return $this->terlihat($user)
            ->with('penyusun:id_pengguna,nama,role')
            ->when($filter['status'] ?? null, fn ($query, $s) => $query->where('status', $s))
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('judul', 'like', "%{$q}%")->orWhere('kompetensi', 'like', "%{$q}%")))
            ->latest('updated_at')
            ->paginate($perPage);
    }

    public function detail(int $id, User $user): ModulPelatihan
    {
        if ($user->role === 'orang_tua') {
            $idAnak = $this->akses->idAnak($user);
            $boleh = HasilPelatihan::whereIn('id_abk', $idAnak)
                ->whereHas('jadwal', fn ($j) => $j->where('id_modul', $id))->exists()
                || ModulOrtu::whereIn('id_abk', $idAnak)->where('id_modul', $id)->exists();
            $modul = $boleh ? ModulPelatihan::whereIn('status', ['diterbitkan', 'diarsipkan'])->find($id) : null;
        } else {
            $modul = $this->terlihat($user)->find($id);
        }

        if (! $modul) {
            throw PelatihanException::tidakDitemukan('Modul pelatihan tidak ditemukan');
        }

        return $modul->load('penyusun:id_pengguna,nama,role', 'kebutuhanTna');
    }

    public function simpan(array $data, User $user): ModulPelatihan
    {
        $isi = [];
        if (! empty($data['id_sumber'])) {
            $sumber = $this->detail((int) $data['id_sumber'], $user);
            $isi = $sumber->only(['judul', 'kompetensi', 'level', 'langkah', 'alat_bahan', 'materi_pendukung', 'rubrik']);
            $isi['judul'] = 'Salinan '.$sumber->judul;
        }

        $isi = array_merge($isi, array_filter(
            collect($data)->only(['judul', 'kompetensi', 'level', 'langkah', 'alat_bahan', 'rubrik'])->all(),
            fn ($v) => $v !== null,
        ));

        $modul = ModulPelatihan::create($isi + [
            'id_penyusun' => $user->id_pengguna,
            'level' => $isi['level'] ?? 1,
            'status' => 'draft',
        ]);

        $this->pencatat->log($user->id_pengguna, "Membuat modul pelatihan #{$modul->id_modul} {$modul->judul}");

        return $modul;
    }

    /** Modul milik penyusun ini, atau 404. */
    private function milik(int $id, User $user): ModulPelatihan
    {
        $modul = ModulPelatihan::where('id_modul', $id)->where('id_penyusun', $user->id_pengguna)->first();
        if (! $modul) {
            throw PelatihanException::tidakDitemukan('Modul pelatihan tidak ditemukan');
        }

        return $modul;
    }

    private function harusDraft(ModulPelatihan $modul): void
    {
        if ($modul->status !== 'draft') {
            throw PelatihanException::bentrok('Modul hanya bisa diubah selama masih draf.');
        }
    }

    public function ubah(int $id, array $data, User $user): ModulPelatihan
    {
        $modul = $this->milik($id, $user);
        $this->harusDraft($modul);
        $modul->update(collect($data)->only(['judul', 'kompetensi', 'level', 'langkah', 'alat_bahan', 'rubrik'])->all());

        return $modul->fresh();
    }

    public function unggahMateri(int $id, UploadedFile $berkas, User $user): ModulPelatihan
    {
        $modul = $this->milik($id, $user);
        $this->harusDraft($modul);

        $lama = $modul->materi_pendukung;
        $modul->update(['materi_pendukung' => $berkas->store('pelatihan/materi', 'public')]);
        if ($lama && ! str_starts_with($lama, 'http')) {
            Storage::disk('public')->delete($lama);
        }

        return $modul->fresh();
    }

    public function terbitkan(int $id, User $user): ModulPelatihan
    {
        $modul = $this->milik($id, $user);
        $this->harusDraft($modul);

        $kosong = [];
        foreach (self::WAJIB_TERBIT as $kolom => $nama) {
            if (blank($modul->{$kolom})) {
                $kosong[$kolom] = ["Kolom {$nama} wajib diisi sebelum modul diterbitkan."];
            }
        }
        if ($kosong) {
            throw PelatihanException::tidakValid('Modul belum lengkap: '.implode(', ', array_map(fn ($k) => self::WAJIB_TERBIT[$k], array_keys($kosong))).'.', $kosong);
        }

        $modul->update(['status' => 'diterbitkan']);
        $this->pencatat->log($user->id_pengguna, "Menerbitkan modul pelatihan #{$modul->id_modul} {$modul->judul}");

        return $modul->fresh();
    }

    public function arsipkan(int $id, User $user): ModulPelatihan
    {
        $modul = ModulPelatihan::find($id);
        if (! $modul || ($modul->status === 'draft' && $modul->id_penyusun !== $user->id_pengguna)) {
            throw PelatihanException::tidakDitemukan('Modul pelatihan tidak ditemukan');
        }
        if ($modul->status !== 'diterbitkan') {
            throw PelatihanException::bentrok('Hanya modul yang sudah diterbitkan yang bisa diarsipkan.');
        }

        $modul->update(['status' => 'diarsipkan']);
        $this->pencatat->log($user->id_pengguna, "Mengarsipkan modul pelatihan #{$modul->id_modul} {$modul->judul}");

        return $modul->fresh();
    }

    public function daftarTna(array $filter, int $perPage)
    {
        return KebutuhanTna::with('modul:id_modul,judul,status', 'disnaker:id_pengguna,nama')
            ->when($filter['wilayah'] ?? null, fn ($q, $w) => $q->where('wilayah', $w))
            ->when($filter['periode'] ?? null, fn ($q, $p) => $q->where('periode', $p))
            ->latest()
            ->paginate($perPage);
    }

    public function simpanTna(array $data, User $user): KebutuhanTna
    {
        return DB::transaction(function () use ($data, $user) {
            $tna = KebutuhanTna::create([
                'id_disnaker' => $user->id_pengguna,
                'wilayah' => $data['wilayah'],
                'kompetensi' => $data['kompetensi'],
                'periode' => $data['periode'],
            ]);
            $tna->modul()->sync($data['id_modul'] ?? []);
            $this->pencatat->log($user->id_pengguna, "Mencatat kebutuhan TNA #{$tna->id_tna} {$tna->kompetensi} ({$tna->wilayah})");

            return $tna->load('modul:id_modul,judul,status');
        });
    }
}
