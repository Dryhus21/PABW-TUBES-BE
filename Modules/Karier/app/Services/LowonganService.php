<?php

namespace Modules\Karier\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Abk;
use Modules\Core\Models\Lowongan;
use Modules\Core\Models\MitraIndustri;
use Modules\Core\Models\User;
use Modules\Karier\Exceptions\KarierException;

/**
 * UC-17: pengelolaan lowongan kerja dan UC-18: matching kandidat ABK.
 */
class LowonganService
{
    public function __construct(private Pencatat $pencatat, private MatchingService $matching) {}

    public function daftar(array $filter, ?string $q, int $perPage)
    {
        return Lowongan::query()
            ->with('mitra:id_mitra,nama_perusahaan,status_kerja_sama')
            ->when($filter['id_mitra'] ?? null, fn ($query, $id) => $query->where('id_mitra', $id))
            ->when($filter['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filter['lokasi'] ?? null, fn ($query, $lokasi) => $query->where('lokasi', 'like', "%{$lokasi}%"))
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('posisi', 'like', "%{$q}%")
                ->orWhere('lokasi', 'like', "%{$q}%")))
            ->latest('id_lowongan')
            ->paginate($perPage);
    }

    public function cari(int $id): Lowongan
    {
        $lowongan = Lowongan::with(['mitra', 'kriteria', 'disnaker:id_pengguna,nama,role'])->find($id);
        if (! $lowongan) {
            throw KarierException::tidakDitemukan('Lowongan tidak ditemukan');
        }

        return $lowongan;
    }

    public function simpan(array $data, User $user): Lowongan
    {
        $sumber = null;
        if (! empty($data['id_sumber'])) {
            $sumber = Lowongan::find($data['id_sumber']);
            if (! $sumber) {
                throw KarierException::tidakDitemukan('Lowongan sumber tidak ditemukan');
            }
        }

        $idMitra = $data['id_mitra'] ?? $sumber?->id_mitra;
        if (! $idMitra) {
            throw KarierException::tidakValid('Mitra industri wajib dipilih.');
        }

        $mitra = MitraIndustri::find($idMitra);
        if (! $mitra) {
            throw KarierException::tidakValid('Mitra industri tidak ditemukan.');
        }
        if ($mitra->status_kerja_sama !== 'aktif') {
            throw KarierException::tidakValid('Mitra industri tidak aktif sehingga tidak dapat dibuatkan lowongan.');
        }

        $isi = $sumber
            ? $sumber->only(['id_mitra', 'posisi', 'tugas', 'kualifikasi', 'lokasi', 'kuota', 'akomodasi', 'batas_waktu'])
            : [];

        if ($sumber && ! empty($isi['batas_waktu'])) {
            $isi['batas_waktu'] = $sumber->batas_waktu?->toDateString();
        }

        $isi = array_merge($isi, array_filter(
            collect($data)->only(['posisi', 'tugas', 'kualifikasi', 'lokasi', 'kuota', 'akomodasi', 'batas_waktu'])->all(),
            fn ($nilai) => $nilai !== null,
        ));

        $kuota = (int) ($isi['kuota'] ?? 1);
        $isi['id_mitra'] = $idMitra;
        $lowongan = Lowongan::create($isi + [
            'id_disnaker' => $user->id_pengguna,
            'kuota' => $kuota,
            'sisa_kuota' => $kuota,
            'status' => 'draft',
        ]);

        $this->pencatat->log($user->id_pengguna, "Membuat lowongan #{$lowongan->id_lowongan} {$lowongan->posisi}");

        return $lowongan->load('mitra');
    }

    public function ubah(int $id, array $data, User $user): Lowongan
    {
        $lowongan = $this->cari($id);

        if ($lowongan->status !== 'draft') {
            throw KarierException::bentrok('Lowongan hanya dapat diubah saat berstatus draft.');
        }

        $isi = collect($data)->only(['id_mitra', 'posisi', 'tugas', 'kualifikasi', 'lokasi', 'kuota', 'akomodasi', 'batas_waktu'])->all();

        if (array_key_exists('id_mitra', $isi)) {
            $mitra = MitraIndustri::find($isi['id_mitra']);
            if (! $mitra) {
                throw KarierException::tidakValid('Mitra industri tidak ditemukan.');
            }
            if ($mitra->status_kerja_sama !== 'aktif') {
                throw KarierException::tidakValid('Mitra industri tidak aktif.');
            }
        }

        if (array_key_exists('kuota', $isi)) {
            $isi['kuota'] = (int) $isi['kuota'];
            $isi['sisa_kuota'] = $isi['kuota'];
        }

        $lowongan->update($isi);
        $this->pencatat->log($user->id_pengguna, "Mengubah lowongan #{$lowongan->id_lowongan} {$lowongan->posisi}");

        return $lowongan->fresh()->load('mitra');
    }

    public function hapus(int $id, User $user): void
    {
        $lowongan = $this->cari($id);

        if ($lowongan->status !== 'draft') {
            throw KarierException::bentrok('Hanya lowongan berstatus draft yang dapat dihapus.');
        }
        if ($lowongan->shortlist()->exists()) {
            throw KarierException::bentrok('Lowongan tidak dapat dihapus karena sudah memiliki shortlist.');
        }

        $posisi = $lowongan->posisi;
        $lowongan->delete();
        $this->pencatat->log($user->id_pengguna, "Menghapus lowongan draft #{$id} {$posisi}");
    }

    public function terbitkan(int $id, User $user): Lowongan
    {
        $lowongan = $this->cari($id);

        if ($lowongan->status !== 'draft') {
            throw KarierException::bentrok('Hanya lowongan berstatus draft yang dapat diterbitkan.');
        }
        if (! $lowongan->mitra || $lowongan->mitra->status_kerja_sama !== 'aktif') {
            throw KarierException::bentrok('Lowongan tidak dapat diterbitkan karena mitra industri nonaktif.');
        }
        if (blank($lowongan->mitra->email_kontak)) {
            throw KarierException::bentrok('Lowongan tidak dapat diterbitkan karena email kontak mitra belum diisi.');
        }

        $kosong = [];
        if (blank($lowongan->posisi)) {
            $kosong['posisi'] = ['Posisi wajib diisi sebelum lowongan diterbitkan.'];
        }
        if (blank($lowongan->kualifikasi)) {
            $kosong['kualifikasi'] = ['Kualifikasi wajib diisi sebelum lowongan diterbitkan.'];
        }
        if (blank($lowongan->kuota) || (int) $lowongan->kuota < 1) {
            $kosong['kuota'] = ['Kuota minimal 1 sebelum lowongan diterbitkan.'];
        }
        if ($kosong) {
            throw KarierException::tidakValid('Lowongan belum lengkap untuk diterbitkan.', $kosong);
        }

        $lowongan->update(['status' => 'diterbitkan']);
        $this->pencatat->log($user->id_pengguna, "Menerbitkan lowongan #{$lowongan->id_lowongan} {$lowongan->posisi}");

        return $lowongan->fresh()->load('mitra');
    }

    public function tutup(int $id, User $user): Lowongan
    {
        $lowongan = $this->cari($id);

        if ($lowongan->status !== 'diterbitkan') {
            throw KarierException::bentrok('Hanya lowongan berstatus diterbitkan yang dapat ditutup.');
        }

        $lowongan->update(['status' => 'ditutup']);
        $this->pencatat->log($user->id_pengguna, "Menutup lowongan #{$lowongan->id_lowongan} {$lowongan->posisi}");

        return $lowongan->fresh()->load('mitra');
    }

    public function simpanKriteria(int $id, array $kriteria, User $user): Lowongan
    {
        $lowongan = $this->cari($id);
        $total = array_sum(array_map(fn ($item) => (float) $item['bobot'], $kriteria));

        if (abs($total - 1.0) > 0.0001) {
            throw KarierException::tidakValid('Total bobot kriteria harus 1.0.', [
                'kriteria' => ['Total bobot kriteria harus 1.0.'],
            ]);
        }

        DB::transaction(function () use ($lowongan, $kriteria) {
            $lowongan->kriteria()->delete();
            foreach ($kriteria as $item) {
                $lowongan->kriteria()->create([
                    'nama_kriteria' => $item['nama_kriteria'],
                    'bobot' => $item['bobot'],
                ]);
            }
        });

        $this->pencatat->log($user->id_pengguna, "Menyimpan kriteria matching lowongan #{$lowongan->id_lowongan} {$lowongan->posisi}");

        return $lowongan->fresh()->load('kriteria', 'mitra');
    }

    /**
     * Daftar kandidat ABK yang memenuhi syarat, dihitung ulang dan disimpan ke hasil_matching.
     */
    public function kandidat(int $id, int $perPage, int $page): LengthAwarePaginator
    {
        $lowongan = $this->cari($id);

        $abkList = Abk::query()
            ->where('status_profil', 'aktif')
            ->whereHas('persetujuan', function ($query) {
                $query->where('status', 'disetujui')
                    ->where(function ($q) {
                        $q->whereNull('periode_selesai')
                            ->orWhereDate('periode_selesai', '>=', today());
                    });
            })
            ->with(['sekolah', 'portofolio.buktiKompetensi.keterampilan', 'minatPekerjaan'])
            ->get();

        $hasil = [];
        foreach ($abkList as $abk) {
            $skills = $this->matching->keterampilanTerverifikasi($abk);

            try {
                $perhitungan = $this->matching->hitung($lowongan, $abk);
                $this->matching->simpanHasil($lowongan, $abk, $perhitungan);

                $hasil[] = [
                    'id_abk' => $abk->id_abk,
                    'nama' => $abk->nama,
                    'nisn' => $abk->nisn,
                    'skor' => $perhitungan['skor'],
                    'alasan' => $perhitungan['alasan'],
                    'data_lengkap' => $perhitungan['data_lengkap'],
                    'sekolah' => $abk->sekolah?->nama_sekolah,
                    'keterampilan_terverifikasi' => $skills->all(),
                ];
            } catch (\Throwable $e) {
                $hasil[] = [
                    'id_abk' => $abk->id_abk,
                    'nama' => $abk->nama,
                    'nisn' => $abk->nisn,
                    'skor' => null,
                    'alasan' => 'Perhitungan matching gagal: '.$e->getMessage(),
                    'data_lengkap' => false,
                    'sekolah' => $abk->sekolah?->nama_sekolah,
                    'keterampilan_terverifikasi' => $skills->all(),
                ];
            }
        }

        usort($hasil, fn ($a, $b) => ($b['skor'] ?? -1) <=> ($a['skor'] ?? -1));

        return $this->paginateArray($hasil, $perPage, $page);
    }

    private function paginateArray(array $items, int $perPage, int $page): LengthAwarePaginator
    {
        $total = count($items);
        $data = array_slice($items, max(0, ($page - 1) * $perPage), $perPage);

        return new LengthAwarePaginator($data, $total, $perPage, $page, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);
    }
}
