<?php

namespace Modules\Pelaporan\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Pelaporan\Console\KirimLaporanTerjadwalCommand;
use Modules\Pelaporan\Console\SinkronAnalitikCommand;
use Nwidart\Modules\Support\ModuleServiceProvider;

class PelaporanServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Pelaporan';

    protected string $nameLower = 'pelaporan';

    protected array $commands = [
        SinkronAnalitikCommand::class,
        KirimLaporanTerjadwalCommand::class,
    ];

    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('analitik:sinkron')->daily();
        $schedule->command('laporan:kirim-terjadwal')->daily();
    }
}
