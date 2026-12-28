<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\DB;

class NotifikasiService
{
    public static function create(int $idUser, string $tipe, string $judul, string $pesan, ?string $url = null): int
    {
        return DB::table('notifikasi')->insertGetId([
            'id_user'    => $idUser,
            'tipe'       => $tipe,
            'judul'      => $judul,
            'pesan'      => $pesan,
            'url_target' => $url,
            'created_at' => now(),
        ], 'id_notif');
    }

    public static function unreadCount(int $idUser): int
    {
        return DB::table('notifikasi')
            ->where('id_user', $idUser)
            ->where('is_read', 0)
            ->count();
    }

    public static function byUser(int $idUser, int $limit = 20)
    {
        return DB::table('notifikasi')
            ->where('id_user', $idUser)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public static function markRead(int|string $idNotif, int $idUser): void
    {
        if ($idNotif === 'all') {
            DB::table('notifikasi')->where('id_user', $idUser)->update(['is_read' => 1]);
            return;
        }

        DB::table('notifikasi')
            ->where('id_notif', (int) $idNotif)
            ->where('id_user', $idUser)
            ->update(['is_read' => 1]);
    }
}
