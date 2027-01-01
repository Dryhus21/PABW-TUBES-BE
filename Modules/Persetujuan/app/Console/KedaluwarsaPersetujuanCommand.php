<?php

namespace Modules\Persetujuan\Console;

use Illuminate\Console\Command;
use Modules\Persetujuan\Services\PersetujuanService;

class KedaluwarsaPersetujuanCommand extends Command
{
    protected $signature = 'persetujuan:kedaluwarsa';

    protected $description = 'Menandai persetujuan disetujui yang telah melewati periode_selesai menjadi kedaluwarsa';

    public function handle(PersetujuanService $service): int
    {
        $jumlah = $service->kedaluwarsakanYangLewatBatas();

        $this->info("{$jumlah} persetujuan ditandai kedaluwarsa.");

        return self::SUCCESS;
    }
}
