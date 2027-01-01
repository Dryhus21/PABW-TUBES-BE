<?php

namespace Modules\Pelaporan\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Abk;
use Modules\Core\Models\BuktiKompetensi;
use Modules\Core\Models\DataAgregat;
use Modules\Core\Models\Lowongan;
use Modules\Core\Models\Penyaluran;
use Modules\Core\Models\Sekolah;

class AnalitikService
{
    /**
     * Ringkasan metrik agregat tanpa menyertakan identitas atau nama ABK.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(?string $wilayah = null, ?string $periode = null): array
    {
        $tanggalReferensi = $this->tanggalReferensiPeriode($periode);
        $batasLahirProduktif = $tanggalReferensi->copy()->subYears(15)->toDateString();

        $abkQuery = Abk::query()->whereDate('tgl_lahir', '<=', $batasLahirProduktif);
        if ($wilayah) {
            $abkQuery->whereHas('sekolah', fn ($q) => $q->where('wilayah', $wilayah));
        }
        $jumlahAbkProduktif = $abkQuery->count();

        $buktiQuery = BuktiKompetensi::query()->where('status_validasi', 'terverifikasi');
        if ($wilayah) {
            $buktiQuery->whereHas('portofolio.abk.sekolah', fn ($q) => $q->where('wilayah', $wilayah));
        }
        if ($periode) {
            $buktiQuery->whereDate('tgl_unggah', '<=', $tanggalReferensi->toDateString());
        }
        $jumlahAbkTerverifikasi = $buktiQuery
            ->join('portofolio', 'bukti_kompetensi.id_portofolio', '=', 'portofolio.id_portofolio')
            ->distinct('portofolio.id_abk')
            ->count('portofolio.id_abk');

        $lowonganQuery = Lowongan::query()->where('status', 'diterbitkan');
        if ($wilayah) {
            $lowonganQuery->where('lokasi', $wilayah);
        }
        if ($periode) {
            $lowonganQuery->whereDate('created_at', '<=', $tanggalReferensi->toDateString());
        }
        $jumlahLowonganDiterbitkan = $lowonganQuery->count();

        $penyaluranQuery = Penyaluran::query()->where('status', 'ditempatkan');
        if ($wilayah) {
            $penyaluranQuery->whereHas('shortlist.abk.sekolah', fn ($q) => $q->where('wilayah', $wilayah));
        }
        if ($periode) {
            $penyaluranQuery->whereDate('tgl_kirim', '<=', $tanggalReferensi->toDateString());
        }
        $jumlahPenyaluranDitempatkan = $penyaluranQuery->count();

        return [
            'filter' => [
                'wilayah' => $wilayah,
                'periode' => $periode,
            ],
            'jumlah_abk_produktif'         => $jumlahAbkProduktif,
            'jumlah_abk_terverifikasi'     => $jumlahAbkTerverifikasi,
            'jumlah_lowongan_diterbitkan'  => $jumlahLowonganDiterbitkan,
            'jumlah_penyaluran_ditempatkan' => $jumlahPenyaluranDitempatkan,
        ];
    }

    /**
     * Sebaran agregat per wilayah, per sekolah, dan per keterampilan (tanpa nama ABK).
     *
     * @return array<string, mixed>
     */
    public function sebaran(): array
    {
        $perWilayah = DB::table('abk')
            ->join('sekolah', 'abk.id_sekolah', '=', 'sekolah.id_sekolah')
            ->select('sekolah.wilayah', DB::raw('COUNT(abk.id_abk) as jumlah_abk'))
            ->groupBy('sekolah.wilayah')
            ->orderBy('sekolah.wilayah')
            ->get()
            ->map(fn ($row) => [
                'wilayah'    => $row->wilayah,
                'jumlah_abk' => (int) $row->jumlah_abk,
            ])
            ->all();

        $perSekolah = DB::table('sekolah')
            ->leftJoin('abk', 'sekolah.id_sekolah', '=', 'abk.id_sekolah')
            ->select(
                'sekolah.id_sekolah',
                'sekolah.nama_sekolah',
                'sekolah.wilayah',
                DB::raw('COUNT(abk.id_abk) as jumlah_abk')
            )
            ->groupBy('sekolah.id_sekolah', 'sekolah.nama_sekolah', 'sekolah.wilayah')
            ->orderBy('sekolah.nama_sekolah')
            ->get()
            ->map(fn ($row) => [
                'id_sekolah'   => (int) $row->id_sekolah,
                'nama_sekolah' => $row->nama_sekolah,
                'wilayah'      => $row->wilayah,
                'jumlah_abk'   => (int) $row->jumlah_abk,
            ])
            ->all();

        $perKeterampilan = DB::table('keterampilan')
            ->leftJoin('bukti_kompetensi', function ($join) {
                $join->on('keterampilan.id_keterampilan', '=', 'bukti_kompetensi.id_keterampilan')
                    ->where('bukti_kompetensi.status_validasi', '=', 'terverifikasi');
            })
            ->leftJoin('portofolio', 'bukti_kompetensi.id_portofolio', '=', 'portofolio.id_portofolio')
            ->select(
                'keterampilan.id_keterampilan',
                'keterampilan.nama_keterampilan',
                'keterampilan.kategori',
                DB::raw('COUNT(bukti_kompetensi.id_bukti) as jumlah_bukti_terverifikasi'),
                DB::raw('COUNT(DISTINCT portofolio.id_abk) as jumlah_abk')
            )
            ->groupBy('keterampilan.id_keterampilan', 'keterampilan.nama_keterampilan', 'keterampilan.kategori')
            ->orderBy('keterampilan.nama_keterampilan')
            ->get()
            ->map(fn ($row) => [
                'id_keterampilan'            => (int) $row->id_keterampilan,
                'nama_keterampilan'          => $row->nama_keterampilan,
                'kategori'                   => $row->kategori,
                'jumlah_bukti_terverifikasi' => (int) $row->jumlah_bukti_terverifikasi,
                'jumlah_abk'                 => (int) $row->jumlah_abk,
            ])
            ->all();

        return [
            'per_wilayah'      => $perWilayah,
            'per_sekolah'      => $perSekolah,
            'per_keterampilan' => $perKeterampilan,
        ];
    }

    public function sinkronAgregat(?string $periode = null): int
    {
        $periodeTarget = $periode ?: now()->format('Y-m');
        $tanggalReferensi = $this->tanggalReferensiPeriode($periodeTarget);
        $batasLahirProduktif = $tanggalReferensi->copy()->subYears(15)->toDateString();
        $waktuSinkron = now();

        $daftarWilayah = Sekolah::query()->distinct()->pluck('wilayah')
            ->merge(Lowongan::query()->distinct()->pluck('lokasi'))
            ->filter(fn ($w) => is_string($w) && trim($w) !== '')
            ->unique()
            ->values();

        if ($daftarWilayah->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($daftarWilayah, $periodeTarget, $batasLahirProduktif, $tanggalReferensi, $waktuSinkron) {
            foreach ($daftarWilayah as $wilayah) {
                $abkProduktif = Abk::query()
                    ->whereDate('tgl_lahir', '<=', $batasLahirProduktif)
                    ->whereHas('sekolah', fn ($q) => $q->where('wilayah', $wilayah))
                    ->count();

                $jumlahLowongan = Lowongan::query()
                    ->where('lokasi', $wilayah)
                    ->where('status', 'diterbitkan')
                    ->whereDate('created_at', '<=', $tanggalReferensi->toDateString())
                    ->count();

                $jumlahTersalurkan = Penyaluran::query()
                    ->where('status', 'ditempatkan')
                    ->whereDate('tgl_kirim', '<=', $tanggalReferensi->toDateString())
                    ->whereHas('shortlist.abk.sekolah', fn ($q) => $q->where('wilayah', $wilayah))
                    ->count();

                DataAgregat::updateOrCreate(
                    [
                        'wilayah' => $wilayah,
                        'periode' => $periodeTarget,
                    ],
                    [
                        'jumlah_abk_produktif' => $abkProduktif,
                        'jumlah_lowongan'      => $jumlahLowongan,
                        'jumlah_tersalurkan'   => $jumlahTersalurkan,
                        'waktu_sinkron'        => $waktuSinkron,
                    ]
                );
            }
        });

        return $daftarWilayah->count();
    }

    /**
     * @return \Illuminate\Support\Collection<int, DataAgregat>
     */
    public function dataAgregatUntukEkspor(?string $wilayah = null, ?string $periode = null)
    {
        $query = DataAgregat::query();

        if ($wilayah) {
            $query->where('wilayah', $wilayah);
        }

        if ($periode) {
            $query->where('periode', $periode);
        }

        return $query->orderByDesc('periode')->orderBy('wilayah')->get();
    }

    private function tanggalReferensiPeriode(?string $periode): Carbon
    {
        if ($periode && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1) {
            // Prefix '!' memastikan tanggal disetel ke awal bulan agar tidak meluber di tanggal 29-31.
            return Carbon::createFromFormat('!Y-m', $periode)->endOfMonth();
        }

        return now();
    }
}
