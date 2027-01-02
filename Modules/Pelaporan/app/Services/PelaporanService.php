<?php

namespace Modules\Pelaporan\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Core\Models\Abk;
use Modules\Core\Models\Asesmen;
use Modules\Core\Models\BuktiKompetensi;
use Modules\Core\Models\HasilPelatihan;
use Modules\Core\Models\Laporan;
use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\Penyaluran;
use Modules\Core\Models\Persetujuan;
use Modules\Core\Models\User;

class PelaporanService
{
    public function ambilAbkBerhak(int $idAbk, User $aktor, bool $wajibSetujuUntukDinas = true): ?Abk
    {
        $abk = Abk::with([
            'sekolah:id_sekolah,nama_sekolah,wilayah',
            'guru:id_pengguna,nama,email',
            'orangTua:id_pengguna,nama,email',
        ])->find($idAbk);

        if (! $abk) {
            return null;
        }

        if ($aktor->isGuru()) {
            return (int) $abk->id_guru === (int) $aktor->id_pengguna ? $abk : null;
        }

        if ($aktor->isOrangTua()) {
            return (int) $abk->id_orang_tua === (int) $aktor->id_pengguna ? $abk : null;
        }

        if ($aktor->isDisnaker()) {
            if (! $wajibSetujuUntukDinas) {
                return $abk;
            }

            return $this->punyaPersetujuanAktif($abk->id_abk) ? $abk : null;
        }

        return null;
    }

    public function punyaPersetujuanAktif(int $idAbk): bool
    {
        $hariIni = now()->toDateString();

        return Persetujuan::query()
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
            ->exists();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function progresAbk(int $idAbk, User $aktor): ?array
    {
        $abk = $this->ambilAbkBerhak($idAbk, $aktor);
        if (! $abk) {
            return null;
        }

        return $this->bangunRingkasanAbk($abk);
    }

    /**
     * @return array{ok: bool, status: int, message: string, data?: Laporan}
     */
    public function buatLaporan(int $idAbk, array $data, User $aktor): array
    {
        $abk = $this->ambilAbkBerhak($idAbk, $aktor, true);
        if (! $abk) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Data ABK tidak ditemukan atau belum memiliki persetujuan aktif.',
            ];
        }

        $ringkasan = $this->bangunRingkasanAbk($abk);
        $catatan = $this->susunCatatanData($ringkasan);

        $parameter = json_encode([
            'id_abk'          => (int) $abk->id_abk,
            'jenis'           => $data['jenis'],
            'periode'         => $data['periode'],
            'dibuat_oleh'     => $aktor->role,
            'ringkasan_awal'  => [
                'asesmen_rata_rata'        => $ringkasan['asesmen']['rata_rata_terakhir'],
                'pelatihan_hadir'          => $ringkasan['pelatihan']['hadir'],
                'pelatihan_nilai_rata'     => $ringkasan['pelatihan']['nilai_praktik_rata_rata'],
                'bukti_terverifikasi'      => $ringkasan['portofolio']['total_terverifikasi'],
                'status_persetujuan'       => $ringkasan['status_persetujuan']['status'] ?? null,
                'status_penyaluran'        => $ringkasan['penyaluran_terakhir']['status'] ?? null,
            ],
        ], JSON_UNESCAPED_UNICODE);

        $laporan = DB::transaction(function () use ($aktor, $abk, $data, $parameter, $catatan) {
            $laporan = Laporan::create([
                'id_pengguna'  => $aktor->id_pengguna,
                'id_abk'       => $abk->id_abk,
                'jenis'        => $data['jenis'],
                'parameter'    => $parameter,
                'periode'      => $data['periode'],
                'catatan_data' => $catatan,
                'status'       => 'selesai',
                'tgl_dibuat'   => now(),
            ]);

            $this->catatLog(
                $aktor->id_pengguna,
                "Membuat laporan {$laporan->jenis} periode {$laporan->periode} untuk {$abk->nama}"
            );

            return $laporan->load(['abk:id_abk,nisn,nama', 'pengguna:id_pengguna,nama,role']);
        });

        return [
            'ok'      => true,
            'status'  => 201,
            'message' => 'Laporan perkembangan berhasil dibuat.',
            'data'    => $laporan,
        ];
    }

    public function daftarLaporanAbk(int $idAbk, User $aktor, int $perPage): ?LengthAwarePaginator
    {
        $abk = $this->ambilAbkBerhak($idAbk, $aktor, true);
        if (! $abk) {
            return null;
        }

        return Laporan::query()
            ->where('id_abk', $abk->id_abk)
            ->with(['pengguna:id_pengguna,nama,role', 'jadwal'])
            ->orderByDesc('tgl_dibuat')
            ->orderByDesc('id_laporan')
            ->paginate($perPage);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detailLaporan(int $idLaporan, User $aktor): ?array
    {
        $laporan = $this->ambilLaporanBerhak($idLaporan, $aktor);
        if (! $laporan) {
            return null;
        }

        return [
            'laporan'    => $laporan,
            'isi'        => $laporan->abk ? $this->bangunRingkasanAbk($laporan->abk) : null,
        ];
    }

    /**
     * @return array{ok: bool, status: int, message: string, content?: string, filename?: string}
     */
    public function siapkanPdf(int $idLaporan, User $aktor): array
    {
        $laporan = $this->ambilLaporanBerhak($idLaporan, $aktor);
        if (! $laporan || ! $laporan->abk) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'Laporan tidak ditemukan.',
            ];
        }

        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return [
                'ok'      => false,
                'status'  => 501,
                'message' => 'Paket barryvdh/laravel-dompdf belum terpasang. Jalankan perintah: composer require barryvdh/laravel-dompdf',
            ];
        }

        $isi = $this->bangunRingkasanAbk($laporan->abk);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pelaporan::pdf.laporan_perkembangan', [
            'laporan' => $laporan,
            'isi'     => $isi,
            'dicetak' => now(),
        ])->setPaper('a4', 'portrait');

        $binary = $pdf->output();
        $namaFile = "laporan-perkembangan-{$laporan->id_laporan}-" . Str::slug($laporan->periode) . '.pdf';
        $relativePath = "laporan/{$namaFile}";

        DB::transaction(function () use ($laporan, $relativePath, $binary, $aktor) {
            Storage::disk('local')->put($relativePath, $binary);

            $laporan->file_path = $relativePath;
            $laporan->save();

            $this->catatLog(
                $aktor->id_pengguna,
                "Mengunduh PDF laporan #{$laporan->id_laporan} ({$laporan->abk->nama})"
            );
        });

        return [
            'ok'       => true,
            'status'   => 200,
            'message'  => 'PDF laporan berhasil dibuat.',
            'content'  => $binary,
            'filename' => $namaFile,
        ];
    }

    public function ambilLaporanBerhak(int $idLaporan, User $aktor): ?Laporan
    {
        $laporan = Laporan::with([
            'pengguna:id_pengguna,nama,role',
            'jadwal',
            'abk.sekolah:id_sekolah,nama_sekolah,wilayah',
            'abk.guru:id_pengguna,nama,email',
            'abk.orangTua:id_pengguna,nama,email',
        ])->find($idLaporan);

        if (! $laporan) {
            return null;
        }

        if ($laporan->id_abk) {
            $abk = $this->ambilAbkBerhak((int) $laporan->id_abk, $aktor, true);

            return $abk ? $laporan : null;
        }

        return (int) $laporan->id_pengguna === (int) $aktor->id_pengguna ? $laporan : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function bangunRingkasanAbk(Abk $abk): array
    {
        $abk->loadMissing([
            'sekolah:id_sekolah,nama_sekolah,wilayah',
            'guru:id_pengguna,nama,email',
            'orangTua:id_pengguna,nama,email',
        ]);

        // 1. Asesmen final terakhir + perbandingan dengan asesmen final sebelumnya.
        $asesmenFinal = Asesmen::query()
            ->where('id_abk', $abk->id_abk)
            ->where('status', 'final')
            ->with(['detail.rubrik:id_rubrik,aspek,indikator,wajib'])
            ->orderByDesc('tgl_asesmen')
            ->orderByDesc('id_asesmen')
            ->limit(2)
            ->get();

        $asesmenTerakhir = $asesmenFinal->first();
        $asesmenSebelumnya = $asesmenFinal->skip(1)->first();

        $rataTerakhir = $this->hitungRataAsesmen($asesmenTerakhir);
        $rataSebelumnya = $this->hitungRataAsesmen($asesmenSebelumnya);
        $perubahan = ($rataTerakhir !== null && $rataSebelumnya !== null)
            ? round($rataTerakhir - $rataSebelumnya, 2)
            : null;

        // 2. Pelatihan: jumlah hadir, izin, tidak_hadir, dan rata-rata nilai praktik.
        $hasilPelatihan = HasilPelatihan::query()
            ->where('id_abk', $abk->id_abk)
            ->with(['jadwal.modul:id_modul,judul,kompetensi,level'])
            ->orderByDesc('id_hasil')
            ->get();

        $hadir = $hasilPelatihan->where('kehadiran', 'hadir')->count();
        $izin = $hasilPelatihan->where('kehadiran', 'izin')->count();
        $tidakHadir = $hasilPelatihan->where('kehadiran', 'tidak_hadir')->count();
        $nilaiPraktikList = $hasilPelatihan->pluck('nilai_praktik')->filter(fn ($v) => $v !== null);
        $nilaiPraktikRata = $nilaiPraktikList->isNotEmpty()
            ? round((float) $nilaiPraktikList->avg(), 2)
            : null;

        // 3. Bukti kompetensi terverifikasi per keterampilan.
        $buktiTerverifikasi = BuktiKompetensi::query()
            ->whereHas('portofolio', fn ($q) => $q->where('id_abk', $abk->id_abk))
            ->where('status_validasi', 'terverifikasi')
            ->with('keterampilan:id_keterampilan,nama_keterampilan,kategori')
            ->get();

        $perKeterampilan = $buktiTerverifikasi
            ->groupBy('id_keterampilan')
            ->map(function ($items) {
                $keterampilan = $items->first()->keterampilan;

                return [
                    'id_keterampilan'      => (int) $items->first()->id_keterampilan,
                    'nama_keterampilan'    => $keterampilan?->nama_keterampilan ?? '-',
                    'kategori'             => $keterampilan?->kategori ?? '-',
                    'jumlah_terverifikasi' => $items->count(),
                ];
            })
            ->values()
            ->all();

        // 4. Status persetujuan terakhir.
        $persetujuanTerakhir = Persetujuan::query()
            ->where('id_abk', $abk->id_abk)
            ->with('hakAkses')
            ->orderByDesc('id_persetujuan')
            ->first();

        $jenisDiizinkan = [];
        if ($persetujuanTerakhir && $persetujuanTerakhir->status === 'disetujui') {
            $jenisDiizinkan = $persetujuanTerakhir->hakAkses
                ->where('izin', true)
                ->pluck('jenis_data')
                ->unique()
                ->values()
                ->all();
        }

        // 5. Status penyaluran terakhir.
        $penyaluranTerakhir = Penyaluran::query()
            ->whereHas('shortlist', fn ($q) => $q->where('id_abk', $abk->id_abk))
            ->with([
                'mitra:id_mitra,nama_perusahaan,bidang',
                'shortlist.lowongan:id_lowongan,posisi,lokasi',
                'penempatan:id_penempatan,id_penyaluran,posisi,tgl_mulai,status',
            ])
            ->orderByDesc('tgl_kirim')
            ->orderByDesc('id_penyaluran')
            ->first();

        return [
            'abk' => [
                'id_abk'             => (int) $abk->id_abk,
                'nisn'               => $abk->nisn,
                'nama'               => $abk->nama,
                'tgl_lahir'          => $abk->tgl_lahir?->toDateString(),
                'kategori_kebutuhan' => $abk->kategori_kebutuhan,
                'status_profil'      => $abk->status_profil,
                'sekolah'            => $abk->sekolah?->nama_sekolah,
                'wilayah'            => $abk->sekolah?->wilayah,
                'guru_pendamping'    => $abk->guru?->nama,
                'orang_tua'          => $abk->orangTua?->nama,
            ],
            'asesmen' => [
                'terakhir' => $asesmenTerakhir ? [
                    'id_asesmen'        => (int) $asesmenTerakhir->id_asesmen,
                    'periode'           => $asesmenTerakhir->periode,
                    'tgl_asesmen'       => $asesmenTerakhir->tgl_asesmen?->toDateString(),
                    'ringkasan_capaian' => $asesmenTerakhir->ringkasan_capaian,
                    'detail'            => $asesmenTerakhir->detail->map(fn ($d) => [
                        'aspek'             => $d->rubrik?->aspek,
                        'indikator'         => $d->rubrik?->indikator,
                        'wajib'             => (bool) $d->rubrik?->wajib,
                        'nilai'             => $d->nilai,
                        'catatan_observasi' => $d->catatan_observasi,
                    ])->values()->all(),
                ] : null,
                'rata_rata_terakhir'              => $rataTerakhir,
                'periode_sebelumnya'              => $asesmenSebelumnya?->periode,
                'rata_rata_sebelumnya'            => $rataSebelumnya,
                'perubahan_dari_periode_sebelumnya' => $perubahan,
            ],
            'pelatihan' => [
                'total_sesi'              => $hasilPelatihan->count(),
                'hadir'                   => $hadir,
                'izin'                    => $izin,
                'tidak_hadir'             => $tidakHadir,
                'nilai_praktik_rata_rata' => $nilaiPraktikRata,
                'riwayat'                 => $hasilPelatihan->map(fn ($h) => [
                    'judul_modul'   => $h->jadwal?->modul?->judul,
                    'kompetensi'    => $h->jadwal?->modul?->kompetensi,
                    'tanggal'       => $h->jadwal?->tanggal?->toDateString(),
                    'kehadiran'     => $h->kehadiran,
                    'nilai_praktik' => $h->nilai_praktik,
                    'catatan'       => $h->catatan,
                ])->values()->all(),
            ],
            'portofolio' => [
                'total_terverifikasi' => $buktiTerverifikasi->count(),
                'per_keterampilan'    => $perKeterampilan,
            ],
            'status_persetujuan' => $persetujuanTerakhir ? [
                'id_persetujuan'       => (int) $persetujuanTerakhir->id_persetujuan,
                'status'               => $persetujuanTerakhir->status,
                'keputusan'            => $persetujuanTerakhir->keputusan,
                'periode_mulai'        => $persetujuanTerakhir->periode_mulai?->toDateString(),
                'periode_selesai'      => $persetujuanTerakhir->periode_selesai?->toDateString(),
                'jenis_data_diizinkan' => $jenisDiizinkan,
            ] : null,
            'penyaluran_terakhir' => $penyaluranTerakhir ? [
                'id_penyaluran' => (int) $penyaluranTerakhir->id_penyaluran,
                'status'        => $penyaluranTerakhir->status,
                'keputusan'     => $penyaluranTerakhir->keputusan,
                'tgl_kirim'     => $penyaluranTerakhir->tgl_kirim?->toDateString(),
                'perusahaan'    => $penyaluranTerakhir->mitra?->nama_perusahaan,
                'posisi'        => $penyaluranTerakhir->shortlist?->lowongan?->posisi,
                'penempatan'    => $penyaluranTerakhir->penempatan,
            ] : null,
        ];
    }

    private function hitungRataAsesmen(?Asesmen $asesmen): ?float
    {
        if (! $asesmen) {
            return null;
        }

        $nilai = $asesmen->detail->pluck('nilai')->filter(fn ($v) => $v !== null);
        if ($nilai->isEmpty()) {
            return null;
        }

        return round((float) $nilai->avg(), 2);
    }

    private function susunCatatanData(array $ringkasan): string
    {
        $bagian = [];
        $bagian[] = $ringkasan['asesmen']['terakhir']
            ? 'Asesmen final tersedia (' . $ringkasan['asesmen']['terakhir']['periode'] . ')'
            : 'Belum ada asesmen berstatus final';
        $bagian[] = 'Pelatihan hadir: ' . $ringkasan['pelatihan']['hadir'] . ' dari ' . $ringkasan['pelatihan']['total_sesi'] . ' sesi';
        $bagian[] = 'Bukti kompetensi terverifikasi: ' . $ringkasan['portofolio']['total_terverifikasi'];
        $bagian[] = 'Status persetujuan: ' . ($ringkasan['status_persetujuan']['status'] ?? 'belum ada');
        $bagian[] = 'Status penyaluran: ' . ($ringkasan['penyaluran_terakhir']['status'] ?? 'belum ada');

        return implode('; ', $bagian) . '.';
    }

    public function catatLog(?int $idPengguna, string $aktivitas): void
    {
        LogAktivitas::create([
            'id_pengguna' => $idPengguna,
            'jenis'       => 'pelaporan',
            'aktivitas'   => mb_substr($aktivitas, 0, 255),
            'hasil'       => 'berhasil',
            'waktu'       => now(),
        ]);
    }
}
