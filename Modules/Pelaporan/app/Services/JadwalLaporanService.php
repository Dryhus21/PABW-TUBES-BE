<?php

namespace Modules\Pelaporan\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Models\JadwalLaporan;
use Modules\Core\Models\Laporan;
use Modules\Core\Models\Notifikasi;
use Modules\Core\Models\User;

class JadwalLaporanService
{
    public function __construct(private readonly PelaporanService $pelaporan) {}

    /**
     * @return array{ok: bool, status: int, message: string, data?: JadwalLaporan}
     */
    public function tambah(int $idLaporan, array $data, User $aktor): array
    {
        $laporan = $this->pelaporan->ambilLaporanBerhak($idLaporan, $aktor);
        if (! $laporan) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Laporan tidak ditemukan.',
            ];
        }

        $emailTujuan = mb_strtolower(trim($data['email_tujuan']));
        $sudahAda = JadwalLaporan::where('id_laporan', $laporan->id_laporan)
            ->where('frekuensi', $data['frekuensi'])
            ->whereRaw('LOWER(email_tujuan) = ?', [$emailTujuan])
            ->exists();

        if ($sudahAda) {
            return [
                'ok'      => false,
                'status'  => 409,
                'message' => 'Jadwal pengiriman dengan frekuensi dan email tujuan yang sama sudah terdaftar.',
            ];
        }

        $jadwal = DB::transaction(function () use ($laporan, $data, $emailTujuan, $aktor) {
            $jadwal = JadwalLaporan::create([
                'id_laporan'   => $laporan->id_laporan,
                'frekuensi'    => $data['frekuensi'],
                'email_tujuan' => $emailTujuan,
            ]);

            $this->pelaporan->catatLog(
                $aktor->id_pengguna,
                "Menambahkan jadwal pengiriman laporan #{$laporan->id_laporan} ({$jadwal->frekuensi}) ke {$jadwal->email_tujuan}"
            );

            return $jadwal;
        });

        return [
            'ok'      => true,
            'status'  => 201,
            'message' => 'Jadwal pengiriman laporan berhasil ditambahkan.',
            'data'    => $jadwal,
        ];
    }

    /**
     * @return array{ok: bool, status: int, message: string}
     */
    public function hapus(int $idLaporan, int $idJadwal, User $aktor): array
    {
        $laporan = $this->pelaporan->ambilLaporanBerhak($idLaporan, $aktor);
        if (! $laporan) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Laporan tidak ditemukan.',
            ];
        }

        $jadwal = JadwalLaporan::where('id_laporan', $laporan->id_laporan)
            ->where('id_jadwal', $idJadwal)
            ->first();

        if (! $jadwal) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Jadwal laporan tidak ditemukan.',
            ];
        }

        DB::transaction(function () use ($jadwal, $laporan, $aktor) {
            $email = $jadwal->email_tujuan;
            $jadwal->delete();

            $this->pelaporan->catatLog(
                $aktor->id_pengguna,
                "Menghapus jadwal laporan #{$laporan->id_laporan} tujuan {$email}"
            );
        });

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'Jadwal laporan berhasil dihapus.',
        ];
    }

    public function kirimSemuaJatuhTempo(bool $paksa = false): int
    {
        $daftarJadwal = JadwalLaporan::with(['laporan.abk', 'laporan.pengguna'])->get();
        $terkirim = 0;

        foreach ($daftarJadwal as $jadwal) {
            $laporanInduk = $jadwal->laporan;
            if (! $laporanInduk || ! $this->sudahJatuhTempo($jadwal, $paksa)) {
                continue;
            }

            $periode = now()->format('Y-m');
            $ringkasan = $laporanInduk->abk
                ? $this->pelaporan->bangunRingkasanAbk($laporanInduk->abk)
                : null;

            $laporanBaru = DB::transaction(function () use ($laporanInduk, $jadwal, $periode, $ringkasan) {
                $baru = Laporan::create([
                    'id_pengguna'  => $laporanInduk->id_pengguna,
                    'id_abk'       => $laporanInduk->id_abk,
                    'jenis'        => $laporanInduk->jenis,
                    'parameter'    => json_encode([
                        'sumber_jadwal' => $jadwal->id_jadwal,
                        'frekuensi'     => $jadwal->frekuensi,
                        'periode'       => $periode,
                    ], JSON_UNESCAPED_UNICODE),
                    'periode'      => $periode,
                    'catatan_data' => $ringkasan
                        ? "Laporan terjadwal ({$jadwal->frekuensi}) dikirim ke {$jadwal->email_tujuan}."
                        : "Pengiriman terjadwal ({$jadwal->frekuensi}).",
                    'status'       => 'selesai',
                    'tgl_dibuat'   => now(),
                ]);

                Notifikasi::create([
                    'id_pengguna' => $laporanInduk->id_pengguna,
                    'judul'       => 'Laporan Terjadwal Dikirim',
                    'pesan'       => "Laporan perkembangan periode {$periode} telah dikirim ke {$jadwal->email_tujuan}.",
                    'jenis'       => 'pelaporan',
                    'kanal'       => 'email',
                    'status_baca' => false,
                    'url_tujuan'  => "/laporan/{$baru->id_laporan}",
                    'waktu_kirim' => now(),
                ]);

                $this->pelaporan->catatLog(
                    $laporanInduk->id_pengguna,
                    "Mengirim laporan terjadwal #{$baru->id_laporan} ({$jadwal->frekuensi}) ke {$jadwal->email_tujuan}"
                );

                return $baru;
            });

            $namaAbk = $laporanInduk->abk?->nama ?? 'ABK';
            $isiEmail = "Laporan Perkembangan {$namaAbk} (Periode {$periode})\n"
                . "Frekuensi: {$jadwal->frekuensi}\n"
                . "ID Laporan: #{$laporanBaru->id_laporan}\n"
                . ($ringkasan
                    ? "Rata-rata asesmen terakhir: " . ($ringkasan['asesmen']['rata_rata_terakhir'] ?? '-') . "\n"
                      . "Pelatihan hadir: {$ringkasan['pelatihan']['hadir']} sesi\n"
                      . "Bukti terverifikasi: {$ringkasan['portofolio']['total_terverifikasi']}\n"
                    : '');

            Mail::raw($isiEmail, function ($message) use ($jadwal, $namaAbk, $periode) {
                $message->to($jadwal->email_tujuan)
                    ->subject("Laporan Terjadwal InkluSkill - {$namaAbk} ({$periode})");
            });

            $jadwal->touch();
            $terkirim++;
        }

        return $terkirim;
    }

    private function sudahJatuhTempo(JadwalLaporan $jadwal, bool $paksa): bool
    {
        if ($paksa) {
            return true;
        }

        $acuan = $jadwal->updated_at ?? $jadwal->created_at;
        if (! $acuan) {
            return true;
        }

        $hariMinimal = match ($jadwal->frekuensi) {
            'mingguan'   => 7,
            'bulanan'    => 30,
            'semesteran' => 180,
            default      => 30,
        };

        return $acuan->diffInDays(now()) >= $hariMinimal;
    }
}
