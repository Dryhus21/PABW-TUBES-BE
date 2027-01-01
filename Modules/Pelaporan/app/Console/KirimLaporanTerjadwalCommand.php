<?php

namespace Modules\Pelaporan\Console;

use Illuminate\Console\Command;
use Modules\Pelaporan\Services\JadwalLaporanService;

class KirimLaporanTerjadwalCommand extends Command
{
    protected $signature = 'laporan:kirim-terjadwal {--paksa : Kirim seluruh jadwal tanpa menunggu interval frekuensi}';

    protected $description = 'Membuat dan mengirim laporan perkembangan sesuai jadwal_laporan ke email tujuan';

    public function handle(JadwalLaporanService $service): int
    {
        $jumlah = $service->kirimSemuaJatuhTempo((bool) $this->option('paksa'));

        $this->info("{$jumlah} laporan terjadwal berhasil diproses dan dikirim.");

        return self::SUCCESS;
    }
}
