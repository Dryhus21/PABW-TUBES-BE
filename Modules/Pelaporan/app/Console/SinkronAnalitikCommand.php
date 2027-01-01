<?php

namespace Modules\Pelaporan\Console;

use Illuminate\Console\Command;
use Modules\Pelaporan\Services\AnalitikService;

class SinkronAnalitikCommand extends Command
{
    protected $signature = 'analitik:sinkron {--periode= : Periode YYYY-MM yang disinkronkan}';

    protected $description = 'Menghitung ulang data agregat per wilayah dan periode untuk kebutuhan analitik Disnaker';

    public function handle(AnalitikService $service): int
    {
        $periode = $this->option('periode') ?: null;
        $jumlah = $service->sinkronAgregat($periode);

        $this->info("Sinkronisasi data agregat selesai untuk {$jumlah} wilayah.");

        return self::SUCCESS;
    }
}
