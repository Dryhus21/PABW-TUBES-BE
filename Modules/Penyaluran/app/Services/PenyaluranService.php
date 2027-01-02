<?php

namespace Modules\Penyaluran\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Models\Abk;
use Modules\Core\Models\Penyaluran;
use Modules\Core\Models\Persetujuan;
use Modules\Core\Models\RiwayatStatus;
use Modules\Core\Models\Shortlist;
use Modules\Core\Models\User;
use Modules\Penyaluran\Exceptions\PenyaluranException;
use Modules\Penyaluran\Mail\RingkasanKandidatMail;

/**
 * UC-19: mengirim kandidat dari shortlist ke mitra dan mencatat keputusan mitra.
 */
class PenyaluranService
{
    public function __construct(private Pencatat $pencatat, private AksesAbk $akses) {}

    public function daftar(array $filter, int $perPage)
    {
        return Penyaluran::query()
            ->with(['shortlist.lowongan', 'shortlist.abk', 'mitra', 'penempatan'])
            ->when($filter['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filter['id_mitra'] ?? null, fn ($query, $id) => $query->where('id_mitra', $id))
            ->when($filter['id_lowongan'] ?? null, fn ($query, $id) => $query->whereHas(
                'shortlist',
                fn ($shortlist) => $shortlist->where('id_lowongan', $id),
            ))
            ->latest('id_penyaluran')
            ->paginate($perPage);
    }

    public function detail(int $id): Penyaluran
    {
        $penyaluran = Penyaluran::with([
            'shortlist.abk',
            'shortlist.lowongan.mitra',
            'mitra',
            'riwayatStatus' => fn ($query) => $query->orderBy('waktu')->orderBy('id_riwayat'),
            'penempatan',
        ])->find($id);

        if (! $penyaluran) {
            throw PenyaluranException::tidakDitemukan('Data penyaluran tidak ditemukan');
        }

        return $penyaluran;
    }

    /**
     * Kirim satu atau beberapa shortlist dari lowongan yang sama ke mitra.
     *
     * @param  array<int, int|string>  $idShortlist
     * @return array<int, Penyaluran>
     */
    public function kirim(array $idShortlist, User $user): array
    {
        $ids = array_values(array_unique(array_map('intval', $idShortlist)));
        if (count($ids) !== count($idShortlist)) {
            throw PenyaluranException::tidakValid('Terdapat shortlist duplikat pada permintaan.');
        }

        $shortlists = Shortlist::query()
            ->with(['lowongan.mitra', 'abk.portofolio.buktiKompetensi.keterampilan'])
            ->whereIn('id_shortlist', $ids)
            ->get();

        if ($shortlists->count() !== count($ids)) {
            throw PenyaluranException::tidakValid('Sebagian shortlist tidak ditemukan.');
        }

        $lowonganIds = $shortlists
            ->map(fn ($shortlist) => $shortlist->lowongan?->id_lowongan)
            ->filter()
            ->unique()
            ->values();

        if ($lowonganIds->count() !== 1) {
            throw PenyaluranException::tidakValid('Semua shortlist harus berasal dari satu lowongan.');
        }

        $lowongan = $shortlists->first()->lowongan;
        if ($lowongan->status !== 'diterbitkan') {
            throw PenyaluranException::bentrok('Lowongan tidak berstatus diterbitkan.');
        }
        if ((int) $lowongan->sisa_kuota <= 0) {
            throw PenyaluranException::bentrok('Sisa kuota lowongan sudah habis.');
        }

        $mitra = $lowongan->mitra;
        if (! $mitra) {
            throw PenyaluranException::tidakDitemukan('Mitra industri lowongan tidak ditemukan.');
        }

        $dibuat = [];
        $emailKandidat = [];

        DB::transaction(function () use ($shortlists, $lowongan, $mitra, $user, &$dibuat, &$emailKandidat) {
            foreach ($shortlists as $shortlist) {
                $abk = $shortlist->abk;
                if (! $abk) {
                    throw PenyaluranException::tidakDitemukan('Data ABK shortlist tidak ditemukan.');
                }
                if (! $this->persetujuanAktif($abk->id_abk)) {
                    throw PenyaluranException::bentrok("Persetujuan data ABK {$abk->nama} tidak lagi disetujui atau sudah kedaluwarsa.");
                }

                $penyaluran = Penyaluran::create([
                    'id_shortlist' => $shortlist->id_shortlist,
                    'id_mitra' => $lowongan->id_mitra,
                    'status' => 'menunggu_keputusan',
                    'tgl_kirim' => today(),
                ]);

                $shortlist->update(['status' => 'disalurkan']);

                RiwayatStatus::create([
                    'id_penyaluran' => $penyaluran->id_penyaluran,
                    'status' => 'menunggu_keputusan',
                    'alasan' => 'Kandidat dikirim ke mitra industri',
                    'waktu' => now(),
                ]);

                $this->pencatat->log(
                    $user->id_pengguna,
                    "Mengirim kandidat ABK #{$abk->id_abk} {$abk->nama} ke mitra #{$mitra->id_mitra} {$mitra->nama_perusahaan} untuk lowongan #{$lowongan->id_lowongan} {$lowongan->posisi}",
                );

                $dibuat[] = $penyaluran;
                $emailKandidat[] = [
                    'nama' => $abk->nama,
                    'keterampilan' => $this->keterampilanTerverifikasi($abk),
                    'link_portofolio' => $this->linkPortofolio($abk->id_abk),
                ];
            }
        });

        if (filled($mitra->email_kontak)) {
            Mail::to($mitra->email_kontak)->send(new RingkasanKandidatMail([
                'mitra' => $mitra->nama_perusahaan,
                'posisi' => $lowongan->posisi,
                'kandidat' => $emailKandidat,
            ]));
        }

        return collect($dibuat)
            ->map(fn (Penyaluran $penyaluran) => $this->detail($penyaluran->id_penyaluran))
            ->all();
    }

    /**
     * Catat keputusan mitra: diterima atau ditolak.
     */
    public function catatKeputusan(int $id, array $data, User $user): Penyaluran
    {
        $penyaluran = $this->detail($id);

        if ($penyaluran->status !== 'menunggu_keputusan') {
            throw PenyaluranException::bentrok('Keputusan mitra hanya dapat dicatat saat status menunggu keputusan.');
        }

        $status = $data['status'] ?? $data['keputusan'];
        $catatan = $data['catatan_mitra'] ?? null;

        $penyaluran->update([
            'status' => $status,
            'keputusan' => $status,
            'catatan_mitra' => $catatan,
        ]);

        RiwayatStatus::create([
            'id_penyaluran' => $penyaluran->id_penyaluran,
            'status' => $status,
            'alasan' => $catatan ?: "Keputusan mitra: {$status}",
            'waktu' => now(),
        ]);

        $this->pencatat->log(
            $user->id_pengguna,
            "Mencatat keputusan mitra {$status} untuk penyaluran #{$penyaluran->id_penyaluran}",
        );

        if ($status === 'ditolak') {
            $abk = $penyaluran->shortlist?->abk;
            if ($abk) {
                $mitraNama = $penyaluran->mitra?->nama_perusahaan ?? 'mitra industri';
                $pesan = "Kandidat {$abk->nama} ditolak oleh {$mitraNama}. Catatan mitra: ".($catatan ?: '-');

                $this->pencatat->notifikasi(
                    $abk->id_guru,
                    'Kandidat ditolak mitra',
                    $pesan,
                    '/guru/penyaluran',
                );
            }
        }

        return $this->detail($id);
    }

    /**
     * Riwayat penyaluran untuk satu ABK sesuai hak akses guru/orang tua.
     */
    public function riwayatAbk(int $idAbk, User $user, int $perPage)
    {
        $abk = $this->akses->lihat($idAbk, $user);

        return Penyaluran::query()
            ->whereHas('shortlist', fn ($query) => $query->where('id_abk', $abk->id_abk))
            ->with([
                'shortlist.lowongan.mitra',
                'shortlist.abk',
                'mitra',
                'riwayatStatus' => fn ($query) => $query->orderBy('waktu')->orderBy('id_riwayat'),
                'penempatan',
            ])
            ->latest('id_penyaluran')
            ->paginate($perPage);
    }

    private function persetujuanAktif(int $idAbk): bool
    {
        return Persetujuan::query()
            ->where('id_abk', $idAbk)
            ->where('status', 'disetujui')
            ->where(function ($query) {
                $query->whereNull('periode_selesai')
                    ->orWhereDate('periode_selesai', '>=', today());
            })
            ->exists();
    }

    /**
     * @return array<int, string>
     */
    private function keterampilanTerverifikasi(Abk $abk): array
    {
        $bukti = $abk->portofolio?->buktiKompetensi ?? collect();

        return $bukti
            ->where('status_validasi', 'terverifikasi')
            ->map(fn ($item) => $item->keterampilan?->nama_keterampilan)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function linkPortofolio(int $idAbk): string
    {
        $frontend = rtrim((string) env('FRONTEND_URL', config('app.url')), '/');

        return "{$frontend}/portofolio/{$idAbk}";
    }
}
