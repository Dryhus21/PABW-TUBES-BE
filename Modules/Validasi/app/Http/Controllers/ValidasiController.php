<?php

namespace Modules\Validasi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\LogSistemService;
use Modules\Core\Services\NotifikasiService;
use Modules\Core\Services\SiswaService;
use Modules\Core\Support\ApiResponse;

class ValidasiController extends Controller
{
    use ApiResponse;

    /* ============================================================
     * Dinas: UC-03 Validasi Profil Kompetensi ABK
     * ============================================================ */
    public function profilIndex(Request $request)
    {
        $q = DB::table('siswa_abk as s')
            ->select(
                's.*', 'sk.nama_sekolah', 'sk.kota_kabupaten',
                DB::raw('(SELECT COUNT(*) FROM log_aktivitas l WHERE l.id_siswa = s.id_siswa) as jumlah_log'),
                DB::raw('(SELECT COUNT(*) FROM media_log ml JOIN log_aktivitas l ON l.id_log = ml.id_log WHERE l.id_siswa = s.id_siswa) as jumlah_bukti'),
                DB::raw("(SELECT COUNT(*) FROM validasi_kompetensi v JOIN log_aktivitas l ON l.id_log = v.id_log WHERE l.id_siswa = s.id_siswa AND v.keputusan = 'disetujui') as jumlah_kompetensi")
            )
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah');

        if ($status = $request->query('status')) {
            $q->where('s.status_verifikasi_kompetensi', $status);
        }

        return $this->ok($q->orderBy('s.nama_lengkap')->get());
    }

    public function profilShow(int $id)
    {
        $siswa = DB::table('siswa_abk as s')
            ->select('s.*', 'sk.nama_sekolah', 'sk.kota_kabupaten')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->where('s.id_siswa', $id)
            ->first();

        if (! $siswa) {
            return $this->fail('Profil siswa tidak ditemukan', 404);
        }

        $logs = DB::table('log_aktivitas as l')
            ->select('l.*', 'k.nama_keterampilan', 'k.kategori', 'u.nama_lengkap as nama_guru')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->join('users as u', 'u.id_user', '=', 'l.id_guru')
            ->where('l.id_siswa', $id)
            ->orderByDesc('l.tanggal_sesi')
            ->get();

        $bukti = DB::table('media_log as ml')
            ->select('ml.*', 'l.tanggal_sesi', 'l.id_log', 'k.nama_keterampilan')
            ->join('log_aktivitas as l', 'l.id_log', '=', 'ml.id_log')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->where('l.id_siswa', $id)
            ->orderByDesc('ml.uploaded_at')
            ->get();

        return $this->ok([
            'profil'        => $siswa,
            'log_aktivitas' => $logs,
            'bukti'         => $bukti,
            'validasi'      => SiswaService::tervalidasiBySiswa($id),
        ]);
    }

    public function profilVerifikasi(Request $request, int $id)
    {
        $d = $request->validate([
            'status'  => ['required', 'in:tervalidasi,perlu_revisi'],
            'catatan' => ['nullable', 'string'],
        ]);

        $siswa = DB::table('siswa_abk')->where('id_siswa', $id)->first();
        if (! $siswa) {
            return $this->fail('Profil siswa tidak ditemukan', 404);
        }

        $user = $request->user();

        DB::transaction(function () use ($id, $d, $user, $siswa) {
            DB::table('siswa_abk')->where('id_siswa', $id)->update([
                'status_verifikasi_kompetensi' => $d['status'],
                'catatan_verifikasi_kompetensi' => $d['catatan'] ?? null,
            ]);

            LogSistemService::create(
                'validasi_profil',
                'Profil kompetensi ' . $siswa->nama_lengkap . ' diverifikasi: ' . $d['status'],
                'info',
                (int) $user->id_user
            );

            $label = $d['status'] === 'tervalidasi' ? 'tervalidasi' : 'perlu revisi';
            $pesan = 'Profil kompetensi ' . $siswa->nama_lengkap . ' telah ' . $label . ' oleh dinas.';

            $guruIds = DB::table('guru_siswa')->where('id_siswa', $id)->where('is_aktif', 1)->pluck('id_guru');
            foreach ($guruIds as $gid) {
                NotifikasiService::create((int) $gid, 'validasi_profil', 'Hasil Validasi Profil', $pesan, '/guru/siswa/' . $id);
            }

            $ortuIds = DB::table('siswa_orang_tua')->where('id_siswa', $id)->pluck('id_user');
            foreach ($ortuIds as $oid) {
                NotifikasiService::create((int) $oid, 'validasi_profil', 'Hasil Validasi Profil', $pesan, '/orangtua/anak');
            }
        });

        return $this->ok([
            'id_siswa' => $id,
            'status_verifikasi_kompetensi' => $d['status'],
        ], 'Status validasi profil diperbarui');
    }
}
