<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\DB;

class ModulService
{
    public static function all(array $filter = [])
    {
        $q = DB::table('modul_ajar as m')
            ->select('m.*', 'k.nama_keterampilan', 'k.kategori')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'm.id_keterampilan')
            ->where('m.status', 'aktif');

        if (! empty($filter['id_keterampilan'])) {
            $q->where('m.id_keterampilan', $filter['id_keterampilan']);
        }
        if (! empty($filter['tingkat'])) {
            $q->where('m.tingkat_kesulitan', $filter['tingkat']);
        }

        return $q->orderBy('m.id_keterampilan')->orderBy('m.tingkat_kesulitan')->get();
    }

    public static function find(int $id): ?object
    {
        return DB::table('modul_ajar as m')
            ->select('m.*', 'k.nama_keterampilan', 'k.kategori')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'm.id_keterampilan')
            ->where('m.id_modul', $id)
            ->first();
    }

    public static function langkah(int $idModul)
    {
        return DB::table('langkah_modul')
            ->where('id_modul', $idModul)
            ->orderBy('urutan')
            ->get();
    }
}
