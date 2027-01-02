<?php

namespace Modules\ProfilAsesmen\Policies;

use Modules\Core\Models\Abk;
use Modules\Core\Models\User;

class AbkPolicy
{
    // Guru: satu sekolah. Orang tua: anaknya. Dinas: hanya yang sudah disetujui.
    public function view(User $user, Abk $abk): bool
    {
        return match ($user->role) {
            'guru'      => (int) $abk->id_sekolah === (int) $user->id_sekolah,
            'orang_tua' => (int) $abk->id_orang_tua === (int) $user->id_pengguna,
            'dinas'     => $abk->persetujuan()->where('status', 'disetujui')->exists(),
            default     => false,
        };
    }

    // Hanya guru pendamping yang boleh mengubah.
    public function update(User $user, Abk $abk): bool
    {
        return $user->isGuru() && (int) $abk->id_guru === (int) $user->id_pengguna;
    }
}
