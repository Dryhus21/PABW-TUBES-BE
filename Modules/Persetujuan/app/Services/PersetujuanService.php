<?php

namespace Modules\Persetujuan\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Abk;
use Modules\Core\Models\HakAkses;
use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\Notifikasi;
use Modules\Core\Models\Persetujuan;
use Modules\Core\Models\User;

class PersetujuanService
{
    private const PIHAK_MELIHAT = ['guru', 'dinas'];

    /**
     * Cek apakah ABK memiliki persetujuan aktif (dan izin jenis data tertentu jika diminta).
     */
    public function sudahDisetujui(int $idAbk, ?string $jenisData = null): bool
    {
        $hariIni = now()->toDateString();

        $persetujuan = Persetujuan::query()
            ->where('id_abk', $idAbk)
            ->where('status', 'disetujui')
            ->where(function ($query) use ($hariIni) {
                $query->whereNull('periode_mulai')
                    ->orWhereDate('periode_mulai', '<=', $hariIni);
            })
            ->where(function ($query) use ($hariIni) {
                $query->whereNull('periode_selesai')
                    ->orWhereDate('periode_selesai', '>=', $hariIni);
            })
            ->orderByDesc('id_persetujuan')
            ->first();

        if (! $persetujuan) {
            return false;
        }

        if ($jenisData === null) {
            return true;
        }

        return $persetujuan->hakAkses()
            ->where('jenis_data', $jenisData)
            ->where('izin', true)
            ->exists();
    }

    /**
     * @return array{ok: bool, status: int, message: string, data?: Persetujuan}
     */
    public function ajukan(int $idAbk, array $data, User $guru): array
    {
        $abk = Abk::with('orangTua:id_pengguna,nama,status_akun,status_verifikasi')->find($idAbk);

        if (! $abk || (int) $abk->id_guru !== (int) $guru->id_pengguna) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Data ABK tidak ditemukan.',
            ];
        }

        if (! $abk->id_orang_tua || ! $abk->orangTua) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'ABK belum memiliki akun orang tua yang terhubung.',
            ];
        }

        $daftarJenis = $this->parseJenisData($data['jenis_data']);
        if ($daftarJenis === []) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Minimal satu jenis data wajib dipilih.',
            ];
        }

        $ortu = $abk->orangTua;
        // Jika akun orang tua belum aktif atau belum terverifikasi, permintaan ditahan di status perlu_verifikasi_akun.
        $ortuSiap = $ortu->status_akun === 'aktif' && $ortu->status_verifikasi === 'terverifikasi';
        $statusAwal = $ortuSiap ? 'menunggu_persetujuan' : 'perlu_verifikasi_akun';

        $persetujuan = DB::transaction(function () use ($abk, $ortu, $data, $daftarJenis, $statusAwal, $ortuSiap, $guru) {
            $persetujuan = Persetujuan::create([
                'id_abk'            => $abk->id_abk,
                'id_orang_tua'      => $ortu->id_pengguna,
                'tujuan_pemrosesan' => $data['tujuan_pemrosesan'],
                'jenis_data'        => implode(',', $daftarJenis),
                'status'            => $statusAwal,
                'periode_mulai'     => $data['periode_mulai'],
                'periode_selesai'   => $data['periode_selesai'],
            ]);

            $pesanNotif = $ortuSiap
                ? "Guru {$guru->nama} mengajukan permintaan persetujuan pemrosesan data untuk {$abk->nama}."
                : "Ada permintaan persetujuan data untuk {$abk->nama}. Aktifkan dan verifikasi akun Anda untuk memberikan keputusan.";

            $this->kirimNotifikasi(
                $ortu->id_pengguna,
                'Permintaan Persetujuan Data',
                $pesanNotif,
                '/orangtua/persetujuan'
            );

            $this->catatLog(
                $guru->id_pengguna,
                "Mengajukan persetujuan data #{$persetujuan->id_persetujuan} untuk ABK {$abk->nama} dengan status {$statusAwal}"
            );

            return $persetujuan->load([
                'abk:id_abk,nisn,nama,id_sekolah,id_guru',
                'abk.sekolah:id_sekolah,nama_sekolah,wilayah',
                'orangTua:id_pengguna,nama,email,status_akun,status_verifikasi',
            ]);
        });

        return [
            'ok'      => true,
            'status'  => 201,
            'message' => 'Permintaan persetujuan berhasil diajukan.',
            'data'    => $persetujuan,
        ];
    }

    public function daftarUntukOrangTua(User $orangTua, ?string $status, int $perPage): LengthAwarePaginator
    {
        $query = Persetujuan::query()
            ->where('id_orang_tua', $orangTua->id_pengguna)
            ->with([
                'abk:id_abk,nisn,nama,id_sekolah,id_guru',
                'abk.sekolah:id_sekolah,nama_sekolah,wilayah',
                'abk.guru:id_pengguna,nama,email',
                'hakAkses',
            ]);

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        return $query->orderByDesc('id_persetujuan')->paginate($perPage);
    }

    public function detailUntukOrangTua(int $idPersetujuan, User $orangTua): ?array
    {
        $persetujuan = Persetujuan::query()
            ->where('id_persetujuan', $idPersetujuan)
            ->where('id_orang_tua', $orangTua->id_pengguna)
            ->with([
                'abk:id_abk,nisn,nama,id_sekolah,id_guru',
                'abk.sekolah:id_sekolah,nama_sekolah,wilayah',
                'abk.guru:id_pengguna,nama,email',
                'hakAkses',
            ])
            ->first();

        if (! $persetujuan) {
            return null;
        }

        return $this->formatDetail($persetujuan);
    }

    /**
     * @return array{ok: bool, status: int, message: string, data?: array<string, mixed>}
     */
    public function setujui(int $idPersetujuan, array|string $jenisDataDisetujui, User $orangTua): array
    {
        $persetujuan = Persetujuan::with('abk')->find($idPersetujuan);

        if (! $persetujuan || (int) $persetujuan->id_orang_tua !== (int) $orangTua->id_pengguna) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Permintaan persetujuan tidak ditemukan.',
            ];
        }

        if ($persetujuan->status !== 'menunggu_persetujuan') {
            return [
                'ok'      => false,
                'status'  => 409,
                'message' => "Persetujuan tidak dapat diputuskan karena berstatus '{$persetujuan->status}'.",
            ];
        }

        $jenisDiminta = $this->parseJenisData($persetujuan->jenis_data);
        $jenisDipilih = $this->parseJenisData($jenisDataDisetujui);

        if ($jenisDipilih === []) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Minimal satu jenis data harus disetujui.',
            ];
        }

        $tidakValid = array_diff($jenisDipilih, $jenisDiminta);
        if ($tidakValid !== []) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Jenis data yang disetujui mengandung data di luar permintaan: ' . implode(', ', $tidakValid) . '.',
            ];
        }

        $hasil = DB::transaction(function () use ($persetujuan, $jenisDiminta, $jenisDipilih, $orangTua) {
            $persetujuan->status = 'disetujui';
            $persetujuan->keputusan = 'setuju';
            $persetujuan->waktu_persetujuan = now();
            $persetujuan->save();

            $this->sinkronHakAkses($persetujuan, $jenisDiminta, $jenisDipilih);

            $namaAbk = $persetujuan->abk->nama ?? 'ABK';
            $daftarDisetujui = implode(', ', $jenisDipilih);

            $this->catatLog(
                $orangTua->id_pengguna,
                "Menyetujui persetujuan #{$persetujuan->id_persetujuan} untuk {$namaAbk} (jenis data: {$daftarDisetujui})"
            );

            if ($persetujuan->abk?->id_guru) {
                $this->kirimNotifikasi(
                    (int) $persetujuan->abk->id_guru,
                    'Persetujuan Data Disetujui',
                    "Orang tua {$orangTua->nama} menyetujui pemrosesan data {$namaAbk} ({$daftarDisetujui}).",
                    '/guru/persetujuan'
                );
            }

            return $persetujuan->fresh([
                'abk:id_abk,nisn,nama,id_sekolah,id_guru',
                'abk.sekolah:id_sekolah,nama_sekolah,wilayah',
                'abk.guru:id_pengguna,nama,email',
                'hakAkses',
            ]);
        });

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'Permintaan persetujuan berhasil disetujui.',
            'data'    => $this->formatDetail($hasil),
        ];
    }

    /**
     * @return array{ok: bool, status: int, message: string, data?: array<string, mixed>}
     */
    public function tolak(int $idPersetujuan, User $orangTua): array
    {
        $persetujuan = Persetujuan::with('abk')->find($idPersetujuan);

        if (! $persetujuan || (int) $persetujuan->id_orang_tua !== (int) $orangTua->id_pengguna) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Permintaan persetujuan tidak ditemukan.',
            ];
        }

        if ($persetujuan->status !== 'menunggu_persetujuan') {
            return [
                'ok'      => false,
                'status'  => 409,
                'message' => "Persetujuan tidak dapat ditolak karena berstatus '{$persetujuan->status}'.",
            ];
        }

        $jenisDiminta = $this->parseJenisData($persetujuan->jenis_data);

        $hasil = DB::transaction(function () use ($persetujuan, $jenisDiminta, $orangTua) {
            $persetujuan->status = 'kedaluwarsa';
            $persetujuan->keputusan = 'tolak';
            $persetujuan->waktu_persetujuan = now();
            $persetujuan->save();

            $this->sinkronHakAkses($persetujuan, $jenisDiminta, []);

            $namaAbk = $persetujuan->abk->nama ?? 'ABK';
            $this->catatLog(
                $orangTua->id_pengguna,
                "Menolak persetujuan #{$persetujuan->id_persetujuan} untuk {$namaAbk}"
            );

            if ($persetujuan->abk?->id_guru) {
                $this->kirimNotifikasi(
                    (int) $persetujuan->abk->id_guru,
                    'Persetujuan Data Ditolak',
                    "Orang tua {$orangTua->nama} menolak permintaan persetujuan data untuk {$namaAbk}.",
                    '/guru/persetujuan'
                );
            }

            return $persetujuan->fresh([
                'abk:id_abk,nisn,nama,id_sekolah,id_guru',
                'abk.sekolah:id_sekolah,nama_sekolah,wilayah',
                'abk.guru:id_pengguna,nama,email',
                'hakAkses',
            ]);
        });

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'Permintaan persetujuan ditolak.',
            'data'    => $this->formatDetail($hasil),
        ];
    }

    /**
     * @return array{ok: bool, status: int, message: string, data?: array<string, mixed>}
     */
    public function cabut(int $idPersetujuan, User $orangTua): array
    {
        $persetujuan = Persetujuan::with('abk')->find($idPersetujuan);

        if (! $persetujuan || (int) $persetujuan->id_orang_tua !== (int) $orangTua->id_pengguna) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Persetujuan tidak ditemukan.',
            ];
        }

        if ($persetujuan->status !== 'disetujui') {
            return [
                'ok'      => false,
                'status'  => 409,
                'message' => 'Persetujuan hanya dapat dicabut saat berstatus disetujui.',
            ];
        }

        $hasil = DB::transaction(function () use ($persetujuan, $orangTua) {
            $persetujuan->status = 'kedaluwarsa';
            $persetujuan->keputusan = 'cabut';
            $persetujuan->save();

            $persetujuan->hakAkses()->update(['izin' => false]);

            $namaAbk = $persetujuan->abk->nama ?? 'ABK';
            $this->catatLog(
                $orangTua->id_pengguna,
                "Mencabut persetujuan #{$persetujuan->id_persetujuan} untuk {$namaAbk}"
            );

            if ($persetujuan->abk?->id_guru) {
                $this->kirimNotifikasi(
                    (int) $persetujuan->abk->id_guru,
                    'Persetujuan Data Dicabut',
                    "Orang tua {$orangTua->nama} mencabut persetujuan pemrosesan data untuk {$namaAbk}.",
                    '/guru/persetujuan'
                );
            }

            return $persetujuan->fresh([
                'abk:id_abk,nisn,nama,id_sekolah,id_guru',
                'abk.sekolah:id_sekolah,nama_sekolah,wilayah',
                'abk.guru:id_pengguna,nama,email',
                'hakAkses',
            ]);
        });

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'Persetujuan data berhasil dicabut.',
            'data'    => $this->formatDetail($hasil),
        ];
    }

    /**
     * @return array{ok: bool, status: int, message: string, data?: array<string, mixed>}
     */
    public function statusTerakhirAbk(int $idAbk, User $aktor): array
    {
        $abk = Abk::with('sekolah:id_sekolah,nama_sekolah,wilayah')->find($idAbk);

        if (! $abk) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Data ABK tidak ditemukan.',
            ];
        }

        if ($aktor->isGuru() && (int) $abk->id_guru !== (int) $aktor->id_pengguna) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Data ABK tidak ditemukan.',
            ];
        }

        $terakhir = Persetujuan::query()
            ->where('id_abk', $idAbk)
            ->with('hakAkses')
            ->orderByDesc('id_persetujuan')
            ->first();

        $hariIni = now()->toDateString();
        $dalamPeriode = $terakhir
            && ($terakhir->periode_mulai === null || $terakhir->periode_mulai->toDateString() <= $hariIni)
            && ($terakhir->periode_selesai === null || $terakhir->periode_selesai->toDateString() >= $hariIni);

        $jenisDiizinkan = [];
        if ($terakhir && $terakhir->status === 'disetujui' && $dalamPeriode) {
            $jenisDiizinkan = $terakhir->hakAkses
                ->where('izin', true)
                ->pluck('jenis_data')
                ->unique()
                ->values()
                ->all();
        }

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'Status persetujuan ABK berhasil diambil.',
            'data'    => [
                'id_abk'             => (int) $abk->id_abk,
                'nama_abk'           => $abk->nama,
                'status_persetujuan' => $terakhir?->status,
                'keputusan'          => $terakhir?->keputusan,
                'periode_mulai'      => $terakhir?->periode_mulai?->toDateString(),
                'periode_selesai'    => $terakhir?->periode_selesai?->toDateString(),
                'waktu_persetujuan'  => $terakhir?->waktu_persetujuan?->toIso8601String(),
                'jenis_data_diizinkan' => $jenisDiizinkan,
                'persetujuan'        => $terakhir,
            ],
        ];
    }

    public function kedaluwarsakanYangLewatBatas(): int
    {
        $hariIni = now()->toDateString();

        $daftarLewat = Persetujuan::query()
            ->where('status', 'disetujui')
            ->whereNotNull('periode_selesai')
            ->whereDate('periode_selesai', '<', $hariIni)
            ->get();

        if ($daftarLewat->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($daftarLewat) {
            $idPersetujuan = $daftarLewat->pluck('id_persetujuan')->all();

            Persetujuan::whereIn('id_persetujuan', $idPersetujuan)
                ->update(['status' => 'kedaluwarsa']);

            HakAkses::whereIn('id_persetujuan', $idPersetujuan)
                ->update(['izin' => false]);

            $this->catatLog(
                null,
                'Menandai ' . count($idPersetujuan) . ' persetujuan sebagai kedaluwarsa karena melewati periode selesai'
            );
        });

        return $daftarLewat->count();
    }

    /**
     * @return string[]
     */
    private function parseJenisData(array|string $nilai): array
    {
        $daftar = is_array($nilai) ? $nilai : explode(',', $nilai);

        return collect($daftar)
            ->map(fn ($item) => trim((string) $item))
            ->filter(fn ($item) => $item !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function sinkronHakAkses(Persetujuan $persetujuan, array $jenisDiminta, array $jenisDisetujui): void
    {
        foreach (self::PIHAK_MELIHAT as $rolePihak) {
            foreach ($jenisDiminta as $jenis) {
                HakAkses::updateOrCreate(
                    [
                        'id_persetujuan' => $persetujuan->id_persetujuan,
                        'role_pihak'     => $rolePihak,
                        'jenis_data'     => $jenis,
                    ],
                    [
                        'izin' => in_array($jenis, $jenisDisetujui, true),
                    ]
                );
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDetail(Persetujuan $persetujuan): array
    {
        $jenisDiizinkan = $persetujuan->hakAkses
            ->where('izin', true)
            ->pluck('jenis_data')
            ->unique()
            ->values()
            ->all();

        return [
            'id_persetujuan'       => (int) $persetujuan->id_persetujuan,
            'id_abk'               => (int) $persetujuan->id_abk,
            'id_orang_tua'         => (int) $persetujuan->id_orang_tua,
            'tujuan_pemrosesan'    => $persetujuan->tujuan_pemrosesan,
            'jenis_data'           => $persetujuan->jenis_data,
            'daftar_jenis_data'    => $this->parseJenisData($persetujuan->jenis_data),
            'jenis_data_diizinkan' => $jenisDiizinkan,
            'pihak_yang_melihat'   => self::PIHAK_MELIHAT,
            'status'               => $persetujuan->status,
            'keputusan'            => $persetujuan->keputusan,
            'periode_mulai'        => $persetujuan->periode_mulai?->toDateString(),
            'periode_selesai'      => $persetujuan->periode_selesai?->toDateString(),
            'waktu_persetujuan'    => $persetujuan->waktu_persetujuan?->toIso8601String(),
            'abk'                  => $persetujuan->abk,
            'hak_akses'            => $persetujuan->hakAkses,
        ];
    }

    private function catatLog(?int $idPengguna, string $aktivitas): void
    {
        LogAktivitas::create([
            'id_pengguna' => $idPengguna,
            'jenis'       => 'persetujuan',
            'aktivitas'   => mb_substr($aktivitas, 0, 255),
            'hasil'       => 'berhasil',
            'waktu'       => now(),
        ]);
    }

    private function kirimNotifikasi(int $idPengguna, string $judul, string $pesan, string $urlTujuan): void
    {
        Notifikasi::create([
            'id_pengguna' => $idPengguna,
            'judul'       => mb_substr($judul, 0, 150),
            'pesan'       => $pesan,
            'jenis'       => 'persetujuan',
            'kanal'       => 'aplikasi',
            'status_baca' => false,
            'url_tujuan'  => $urlTujuan,
            'waktu_kirim' => now(),
        ]);
    }
}
