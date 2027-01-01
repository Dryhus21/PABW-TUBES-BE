<?php

namespace Modules\Persetujuan\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Persetujuan\Console\KedaluwarsaPersetujuanCommand;
use Nwidart\Modules\Support\ModuleServiceProvider;

class PersetujuanServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Persetujuan';

    protected string $nameLower = 'persetujuan';

    protected array $commands = [
        KedaluwarsaPersetujuanCommand::class,
    ];

    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('persetujuan:kedaluwarsa')->daily();
    }
}
