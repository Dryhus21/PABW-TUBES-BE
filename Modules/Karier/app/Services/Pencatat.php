<?php

namespace Modules\Karier\Services;

use Modules\Core\Models\LogAktivitas;

/**
 * Pencatatan log aktivitas untuk modul Karier.
 */
class Pencatat
{
    public function log(?int $idPengguna, string $aktivitas, string $hasil = 'berhasil'): void
    {
        LogAktivitas::create([
            'id_pengguna' => $idPengguna,
            'jenis' => 'karier',
            'aktivitas' => mb_substr($aktivitas, 0, 255),
            'hasil' => $hasil,
            'waktu' => now(),
        ]);
    }
}
