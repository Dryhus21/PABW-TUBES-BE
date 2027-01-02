<?php

namespace Modules\PortofolioValidasi\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Asesmen;
use Modules\Core\Models\BuktiKompetensi;
use Modules\Core\Models\PermintaanValidasi;
use Modules\Core\Models\User;
use Modules\PortofolioValidasi\Exceptions\PortofolioException;

/**
 * UC-09: Disnaker memeriksa dan memutuskan pengajuan validasi kompetensi.
 */
class ValidasiService
{
    public function __construct(private BerkasBukti $berkas, private Pencatat $pencatat) {}

    public function antrean(array $filter, int $perPage)
    {
        $status = $filter['status'] ?? 'menunggu_validasi';

        return PermintaanValidasi::with([
            'bukti:id_bukti,id_portofolio,id_keterampilan,id_guru,keterangan,tipe_file,tgl_unggah,status_validasi',
            'bukti.keterampilan:id_keterampilan,nama_keterampilan,kategori',
            'bukti.portofolio.abk:id_abk,nama,id_sekolah',
            'bukti.portofolio.abk.sekolah:id_sekolah,nama_sekolah,wilayah',
            'bukti.guru:id_pengguna,nama',
        ])
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($filter['id_keterampilan'] ?? null, fn ($q, $v) => $q->whereHas('bukti', fn ($b) => $b->where('id_keterampilan', $v)))
            ->when($filter['id_sekolah'] ?? null, fn ($q, $v) => $q->whereHas('bukti.portofolio.abk', fn ($a) => $a->where('id_sekolah', $v)))
            ->orderBy('tgl_pengajuan')->orderBy('id_permintaan')
            ->paginate($perPage);
    }

    public function detail(int $id): array
    {
        $permintaan = PermintaanValidasi::with([
            'bukti.keterampilan', 'bukti.guru:id_pengguna,nama,nip',
            'bukti.portofolio.abk.sekolah', 'bukti.hasilPelatihan.jadwal.modul:id_modul,judul,kompetensi',
            'disnaker:id_pengguna,nama',
        ])->find($id);
        if (! $permintaan) {
            throw PortofolioException::tidakDitemukan('Pengajuan validasi tidak ditemukan');
        }

        $bukti = $permintaan->bukti;
        $abk = $bukti?->portofolio?->abk;
        $asesmen = $abk ? Asesmen::with('detail.rubrik')->where('id_abk', $abk->id_abk)->where('status', 'final')->latest('tgl_asesmen')->first() : null;

        return [
            'permintaan' => $permintaan->only(['id_permintaan', 'status', 'catatan', 'tgl_pengajuan', 'tgl_keputusan']) + ['disnaker' => $permintaan->disnaker],
            'bukti' => $bukti ? array_merge($bukti->only(['id_bukti', 'keterangan', 'tipe_file', 'ukuran_file', 'tgl_unggah', 'status_validasi']), [
                'url_berkas' => $this->berkas->url($bukti),
                'keterampilan' => $bukti->keterampilan,
                'guru' => $bukti->guru,
            ]) : null,
            'abk' => $abk ? $abk->only(['id_abk', 'nisn', 'nama', 'tgl_lahir', 'kategori_kebutuhan', 'minat', 'kemampuan_awal', 'kebutuhan_akomodasi']) + ['sekolah' => $abk->sekolah?->only(['id_sekolah', 'nama_sekolah', 'wilayah'])] : null,
            'asesmen_terakhir' => $asesmen,
            'hasil_pelatihan' => $bukti?->hasilPelatihan,
        ];
    }

    public function putuskan(int $id, array $data, User $user): PermintaanValidasi
    {
        $permintaan = PermintaanValidasi::with('bukti.portofolio.abk', 'bukti.keterampilan')->find($id);
        if (! $permintaan) {
            throw PortofolioException::tidakDitemukan('Pengajuan validasi tidak ditemukan');
        }
        if ($permintaan->status !== 'menunggu_validasi') {
            throw PortofolioException::bentrok('Pengajuan ini sudah diputuskan atau ditarik.');
        }

        $keputusan = $data['keputusan'];

        return DB::transaction(function () use ($permintaan, $data, $keputusan, $user) {
            $permintaan->update([
                'status' => $keputusan,
                'catatan' => $data['catatan'] ?? null,
                'id_disnaker' => $user->id_pengguna,
                'tgl_keputusan' => today(),
            ]);
            $bukti = $permintaan->bukti;
            $bukti->update(['status_validasi' => $keputusan]);

            if ($keputusan === 'terverifikasi') {
                $this->perbaruiPortofolio($bukti);
            }

            $label = str_replace('_', ' ', $keputusan);
            $nama = $bukti->portofolio?->abk?->nama ?? 'siswa';
            $this->pencatat->log($user->id_pengguna, 'validasi', "Memutuskan pengajuan #{$permintaan->id_permintaan}: {$label}");
            $this->pencatat->notifikasi(
                $bukti->id_guru,
                'Hasil validasi kompetensi',
                "Bukti {$bukti->keterampilan?->nama_keterampilan} milik {$nama}: {$label}".($data['catatan'] ?? null ? ". Catatan: {$data['catatan']}" : '.'),
                '/guru/portofolio-validasi',
            );

            return $permintaan->fresh('bukti');
        });
    }

    /** Ringkas keterampilan terverifikasi ke kolom kemampuan dan lencana portofolio. */
    private function perbaruiPortofolio(BuktiKompetensi $bukti): void
    {
        $portofolio = $bukti->portofolio;
        if (! $portofolio) {
            return;
        }

        $nama = BuktiKompetensi::with('keterampilan')
            ->where('id_portofolio', $portofolio->id_portofolio)->where('status_validasi', 'terverifikasi')
            ->get()->pluck('keterampilan.nama_keterampilan')->filter()->unique()->values();

        $portofolio->update([
            'kemampuan' => $nama->implode(', '),
            'lencana' => $nama->map(fn ($n) => "Terverifikasi: {$n}")->implode('; '),
        ]);
    }
}
