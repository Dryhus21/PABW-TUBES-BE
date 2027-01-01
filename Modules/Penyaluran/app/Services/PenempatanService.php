<?php

namespace Modules\Penyaluran\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Lowongan;
use Modules\Core\Models\Penempatan;
use Modules\Core\Models\Penyaluran;
use Modules\Core\Models\RiwayatStatus;
use Modules\Core\Models\User;
use Modules\Penyaluran\Exceptions\PenyaluranException;

/**
 * UC-19: pencatatan dan pembatalan penempatan kerja ABK.
 */
class PenempatanService
{
    public function __construct(private Pencatat $pencatat) {}

    public function tempatkan(int $idPenyaluran, array $data, User $user): Penempatan
    {
        $penyaluran = Penyaluran::with(['shortlist.lowongan', 'shortlist.abk', 'mitra'])->find($idPenyaluran);
        if (! $penyaluran) {
            throw PenyaluranException::tidakDitemukan('Data penyaluran tidak ditemukan');
        }
        if ($penyaluran->status !== 'diterima') {
            throw PenyaluranException::bentrok('Penempatan hanya dapat dicatat untuk penyaluran berstatus diterima.');
        }
        if ($penyaluran->penempatan()->exists()) {
            throw PenyaluranException::bentrok('Penempatan untuk penyaluran ini sudah ada.');
        }

        $shortlist = $penyaluran->shortlist;
        $lowongan = $shortlist?->lowongan;
        $abk = $shortlist?->abk;
        if (! $shortlist || ! $lowongan || ! $abk) {
            throw PenyaluranException::tidakDitemukan('Data pendukung penyaluran tidak ditemukan.');
        }

        $penempatan = DB::transaction(function () use ($penyaluran, $lowongan, $abk, $data, $user) {
            $lowonganTerkunci = Lowongan::whereKey($lowongan->id_lowongan)->lockForUpdate()->first();
            if (! $lowonganTerkunci) {
                throw PenyaluranException::tidakDitemukan('Lowongan tidak ditemukan.');
            }
            if ((int) $lowonganTerkunci->sisa_kuota <= 0) {
                throw PenyaluranException::bentrok('Sisa kuota lowongan sudah habis.');
            }

            $penempatan = Penempatan::create([
                'id_penyaluran' => $penyaluran->id_penyaluran,
                'posisi' => $data['posisi'],
                'tgl_mulai' => $data['tgl_mulai'],
                'akomodasi' => $data['akomodasi'] ?? null,
                'status' => 'aktif',
            ]);

            $penyaluran->update(['status' => 'ditempatkan']);

            $sisaKuota = max(0, (int) $lowonganTerkunci->sisa_kuota - 1);
            $perubahanLowongan = ['sisa_kuota' => $sisaKuota];
            if ($sisaKuota === 0) {
                $perubahanLowongan['status'] = 'ditutup';
            }
            $lowonganTerkunci->update($perubahanLowongan);

            RiwayatStatus::create([
                'id_penyaluran' => $penyaluran->id_penyaluran,
                'status' => 'ditempatkan',
                'alasan' => "Ditempatkan sebagai {$data['posisi']} mulai {$data['tgl_mulai']}",
                'waktu' => now(),
            ]);

            $mitraNama = $penyaluran->mitra?->nama_perusahaan ?? 'mitra industri';
            $pesan = "{$abk->nama} ditempatkan sebagai {$data['posisi']} di {$mitraNama} mulai {$data['tgl_mulai']}.";

            $this->pencatat->notifikasi($abk->id_guru, 'Penempatan ABK', $pesan, '/guru/penyaluran');
            $this->pencatat->notifikasi($abk->id_orang_tua, 'Penempatan ABK', $pesan, '/orangtua/penyaluran');

            $this->pencatat->log(
                $user->id_pengguna,
                "Mencatat penempatan ABK #{$abk->id_abk} {$abk->nama} pada penyaluran #{$penyaluran->id_penyaluran}",
            );

            return $penempatan;
        });

        return $penempatan->fresh()->load('penyaluran');
    }

    public function batal(int $idPenempatan, string $alasan, User $user): Penempatan
    {
        $penempatan = Penempatan::with(['penyaluran.shortlist.lowongan', 'penyaluran.shortlist.abk'])->find($idPenempatan);
        if (! $penempatan) {
            throw PenyaluranException::tidakDitemukan('Data penempatan tidak ditemukan');
        }
        if ($penempatan->status !== 'aktif') {
            throw PenyaluranException::bentrok('Hanya penempatan berstatus aktif yang dapat dibatalkan.');
        }

        $penyaluran = $penempatan->penyaluran;
        $lowongan = $penyaluran?->shortlist?->lowongan;

        DB::transaction(function () use ($penempatan, $penyaluran, $lowongan, $alasan, $user) {
            $penempatan->update(['status' => 'dibatalkan']);

            if ($lowongan) {
                $lowonganTerkunci = Lowongan::whereKey($lowongan->id_lowongan)->lockForUpdate()->first();
                if ($lowonganTerkunci) {
                    $sisaKuota = min(
                        (int) $lowonganTerkunci->kuota,
                        (int) $lowonganTerkunci->sisa_kuota + 1,
                    );
                    $lowonganTerkunci->update(['sisa_kuota' => $sisaKuota]);
                }
            }

            if ($penyaluran) {
                RiwayatStatus::create([
                    'id_penyaluran' => $penyaluran->id_penyaluran,
                    'status' => 'dibatalkan',
                    'alasan' => $alasan,
                    'waktu' => now(),
                ]);
            }

            $this->pencatat->log(
                $user->id_pengguna,
                "Membatalkan penempatan #{$penempatan->id_penempatan} dengan alasan: {$alasan}",
            );
        });

        return $penempatan->fresh()->load('penyaluran');
    }
}
