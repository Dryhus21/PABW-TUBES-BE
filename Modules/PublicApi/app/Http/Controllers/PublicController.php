<?php

namespace Modules\PublicApi\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Support\ApiResponse;

class PublicController extends Controller
{
    use ApiResponse;

    public function stats()
    {
        return $this->ok([
            'total_sekolah'   => (int) DB::table('sekolah')->count(),
            'total_peserta'   => (int) DB::table('siswa_abk')->where('status', 'aktif')->count(),
            'total_pelatihan' => (int) DB::table('program_pelatihan')->where('status', 'aktif')->count(),
            'total_lowongan'  => (int) DB::table('lowongan_mitra')->where('status', 'buka')->count(),
        ]);
    }

    public function sekolah()
    {
        $rows = DB::table('sekolah')
            ->select('id_sekolah', 'nama_sekolah', 'kota_kabupaten')
            ->orderBy('nama_sekolah')
            ->get();

        return $this->ok($rows);
    }

    public function siswa()
    {
        $rows = DB::table('siswa_abk as s')
            ->select('s.id_siswa', 's.nama_lengkap', 's.kategori_disabilitas', 's.kelas', 'sk.nama_sekolah')
            ->leftJoin('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->where('s.status', 'aktif')
            ->orderBy('s.nama_lengkap')
            ->get();

        return $this->ok($rows);
    }

    public function kategoriDisabilitas()
    {
        $rows = DB::table('kategori_disabilitas')
            ->select('id_kategori', 'nama', 'deskripsi')
            ->where('status', 'aktif')
            ->orderBy('id_kategori')
            ->get();

        return $this->ok($rows);
    }

    public function pelatihan()
    {
        $rows = DB::table('program_pelatihan as p')
            ->leftJoin('keterampilan as k', 'k.id_keterampilan', '=', 'p.id_keterampilan')
            ->leftJoin('users as u', 'u.id_user', '=', 'p.id_pengelola')
            ->where('p.status', 'aktif')
            ->orderByDesc('p.tanggal_mulai')
            ->select(
                'p.id_program as id_pelatihan',
                'p.nama_program as nama_pelatihan',
                'k.nama_keterampilan as program_vokasional',
                'u.nama_lengkap as nama_lembaga',
                'p.deskripsi',
                'p.tanggal_mulai',
                'p.tanggal_selesai',
                'p.target_peserta as kapasitas_peserta'
            )
            ->get();

        return $this->ok($rows);
    }

    public function lowongan()
    {
        $rows = DB::table('lowongan_mitra as l')
            ->join('mitra_industri as m', 'm.id_mitra', '=', 'l.id_mitra')
            ->leftJoin('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->where('l.status', 'buka')
            ->orderByDesc('l.created_at')
            ->select(
                'l.id_lowongan',
                'l.judul_posisi as nama_posisi',
                'm.nama_perusahaan',
                'l.deskripsi as deskripsi_pekerjaan',
                'm.kota_kabupaten as lokasi_kota',
                'l.jumlah_posisi as kuota',
                DB::raw("'Penuh waktu' as jenis_pekerjaan"),
                DB::raw('NULL as lokasi_provinsi'),
                'l.deadline',
                'l.status',
                'k.nama_keterampilan'
            )
            ->get();

        return $this->ok($rows);
    }
}
