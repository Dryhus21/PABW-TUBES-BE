<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\DB;

class SiswaService
{
    public static function tervalidasiBySiswa(int $idSiswa)
    {
        return DB::table('validasi_kompetensi as v')
            ->select(
                'v.*', 'l.tanggal_sesi', 'l.level_tercapai',
                'k.id_keterampilan', 'k.nama_keterampilan', 'k.kategori', 'u.nama_lengkap as nama_validator'
            )
            ->join('log_aktivitas as l', 'l.id_log', '=', 'v.id_log')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->join('users as u', 'u.id_user', '=', 'v.id_validator')
            ->where('l.id_siswa', $idSiswa)
            ->where('v.keputusan', 'disetujui')
            ->orderByDesc('v.tanggal_validasi')
            ->get();
    }

    public static function pipelineBySiswa(int $idSiswa)
    {
        return DB::table('pipeline_penyaluran as pp')
            ->select('pp.status_tahap', 'lm.judul_posisi', 'mi.nama_perusahaan')
            ->leftJoin('lowongan_mitra as lm', 'lm.id_lowongan', '=', 'pp.id_lowongan')
            ->leftJoin('mitra_industri as mi', 'mi.id_mitra', '=', 'lm.id_mitra')
            ->where('pp.id_siswa', $idSiswa)
            ->get();
    }

    public static function logsBySiswaForDinas(int $idSiswa)
    {
        return DB::table('log_aktivitas as l')
            ->select('l.*', 'k.nama_keterampilan', 'k.kategori', 'u.nama_lengkap as nama_guru')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->join('users as u', 'u.id_user', '=', 'l.id_guru')
            ->where('l.id_siswa', $idSiswa)
            ->orderByDesc('l.tanggal_sesi')
            ->get();
    }
}
