<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\DB;

class LogSistemService
{
    public static function create(string $tipeAksi, string $deskripsi, string $level = 'info', ?int $idUser = null): int
    {
        return DB::table('log_sistem')->insertGetId([
            'id_user'   => $idUser,
            'tipe_aksi' => $tipeAksi,
            'level'     => $level,
            'deskripsi' => $deskripsi,
            'created_at' => now(),
        ], 'id_log_sistem');
    }
}
