<?php

namespace Modules\Pemantauan\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\ModulService;
use Modules\Core\Services\NotifikasiService;
use Modules\Core\Services\SiswaService;
use Modules\Core\Support\ApiResponse;

class PemantauanController extends Controller
{
    use ApiResponse;

    private function anakQuery(int $idUser)
    {
        return DB::table('siswa_abk as s')
            ->select('s.*', 'sk.nama_sekolah', 'sot.is_primary')
            ->join('siswa_orang_tua as sot', 'sot.id_siswa', '=', 's.id_siswa')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->where('sot.id_user', $idUser);
    }

    private function findForOrtu(int $idSiswa, int $idUser): ?object
    {
        return DB::table('siswa_abk as s')
            ->select('s.*', 'sk.nama_sekolah')
            ->join('siswa_orang_tua as sot', 'sot.id_siswa', '=', 's.id_siswa')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->where('s.id_siswa', $idSiswa)
            ->where('sot.id_user', $idUser)
            ->first();
    }

    private function logQueryByOrtu(int $idUser, ?int $idSiswa = null, int $limit = 20)
    {
        $q = DB::table('log_aktivitas as l')
            ->select(
                'l.*', 's.nama_lengkap as nama_siswa',
                'k.nama_keterampilan', 'k.kategori', 'u.nama_lengkap as nama_guru'
            )
            ->join('siswa_abk as s', 's.id_siswa', '=', 'l.id_siswa')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->join('users as u', 'u.id_user', '=', 'l.id_guru')
            ->join('siswa_orang_tua as sot', 'sot.id_siswa', '=', 'l.id_siswa')
            ->where('sot.id_user', $idUser);

        if ($idSiswa) {
            $q->where('l.id_siswa', $idSiswa);
        }

        return $q->orderByDesc('l.tanggal_sesi')->orderByDesc('l.id_log')->limit($limit);
    }

    public function dashboard(Request $request)
    {
        $idUser = (int) $request->user()->id_user;
        $anak = $this->anakQuery($idUser)->get();

        $totalLog = 0;
        $totalValidasi = 0;
        foreach ($anak as $a) {
            $logs = $this->logQueryByOrtu($idUser, (int) $a->id_siswa, 1000)->get();
            $totalLog += $logs->count();
            $totalValidasi += $logs->where('status_validasi', 'tervalidasi')->count();
        }

        return $this->ok([
            'total_anak'             => $anak->count(),
            'total_aktivitas'        => $totalLog,
            'kompetensi_tervalidasi' => $totalValidasi,
            'notif_unread'           => NotifikasiService::unreadCount($idUser),
            'anak'                   => $anak,
        ]);
    }

    public function anakIndex(Request $request)
    {
        return $this->ok($this->anakQuery((int) $request->user()->id_user)->get());
    }

    public function anakShow(Request $request, int $id)
    {
        $idUser = (int) $request->user()->id_user;
        $siswa = $this->findForOrtu($id, $idUser);
        if (! $siswa) {
            return $this->fail('Siswa tidak ditemukan', 404);
        }

        return $this->ok(array_merge((array) $siswa, [
            'kompetensi_tervalidasi' => SiswaService::tervalidasiBySiswa($id),
            'pipeline'               => SiswaService::pipelineBySiswa($id),
        ]));
    }

    public function feed(Request $request)
    {
        $idUser = (int) $request->user()->id_user;
        $idSiswa = $request->query('id_siswa');
        $logs = $this->logQueryByOrtu($idUser, $idSiswa ? (int) $idSiswa : null, 30)->get();

        $logs = $logs->map(function ($log) {
            $arr = (array) $log;
            $arr['media'] = DB::table('media_log')->where('id_log', $log->id_log)->get();
            return $arr;
        });

        return $this->ok($logs);
    }

    public function galeri(Request $request)
    {
        $idUser = (int) $request->user()->id_user;
        $idSiswa = $request->query('id_siswa');
        if (! $idSiswa) {
            return $this->fail('id_siswa wajib', 422);
        }
        if (! $this->findForOrtu((int) $idSiswa, $idUser)) {
            return $this->fail('Akses ditolak', 403);
        }

        $media = DB::table('media_log as ml')
            ->select(
                'ml.*', 'l.tanggal_sesi', 'k.nama_keterampilan',
                'v.keputusan', 'uv.nama_lengkap as nama_validator'
            )
            ->join('log_aktivitas as l', 'l.id_log', '=', 'ml.id_log')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->leftJoin('validasi_kompetensi as v', 'v.id_log', '=', 'ml.id_log')
            ->leftJoin('users as uv', 'uv.id_user', '=', 'v.id_validator')
            ->where('l.id_siswa', (int) $idSiswa)
            ->orderByDesc('ml.uploaded_at')
            ->get();

        return $this->ok($media);
    }

    public function jalur(Request $request)
    {
        $idUser = (int) $request->user()->id_user;
        $idSiswa = $request->query('id_siswa');
        if (! $idSiswa) {
            return $this->fail('id_siswa wajib', 422);
        }
        $siswa = $this->findForOrtu((int) $idSiswa, $idUser);
        if (! $siswa) {
            return $this->fail('Akses ditolak', 403);
        }

        $jalur = DB::table('log_aktivitas as l')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->where('l.id_siswa', (int) $idSiswa)
            ->groupBy('k.id_keterampilan')
            ->select(
                'k.id_keterampilan',
                DB::raw('MAX(k.nama_keterampilan) as nama_keterampilan'),
                DB::raw('MAX(k.kategori) as kategori'),
                DB::raw('COUNT(l.id_log) as jumlah_sesi'),
                DB::raw("(CASE
                    WHEN MAX(CASE l.level_tercapai WHEN 'ahli' THEN 4 WHEN 'mahir' THEN 3 WHEN 'dasar' THEN 2 WHEN 'belum' THEN 1 ELSE 0 END) = 4 THEN 'ahli'
                    WHEN MAX(CASE l.level_tercapai WHEN 'ahli' THEN 4 WHEN 'mahir' THEN 3 WHEN 'dasar' THEN 2 WHEN 'belum' THEN 1 ELSE 0 END) = 3 THEN 'mahir'
                    WHEN MAX(CASE l.level_tercapai WHEN 'ahli' THEN 4 WHEN 'mahir' THEN 3 WHEN 'dasar' THEN 2 WHEN 'belum' THEN 1 ELSE 0 END) = 2 THEN 'dasar'
                    ELSE 'belum'
                END) as level_max")
            )
            ->get();

        return $this->ok(['siswa' => $siswa, 'jalur' => $jalur]);
    }

    public function laporan(Request $request)
    {
        $idUser = (int) $request->user()->id_user;
        $idSiswa = $request->query('id_siswa');
        if (! $idSiswa) {
            return $this->fail('id_siswa wajib', 422);
        }
        $siswa = $this->findForOrtu((int) $idSiswa, $idUser);
        if (! $siswa) {
            return $this->fail('Akses ditolak', 403);
        }

        $tujuhHari = now()->subDays(7)->toDateString();
        $logs = DB::table('log_aktivitas as l')
            ->select('l.*', 'k.nama_keterampilan', 'k.kategori')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->join('siswa_orang_tua as sot', 'sot.id_siswa', '=', 'l.id_siswa')
            ->where('sot.id_user', $idUser)
            ->where('l.id_siswa', (int) $idSiswa)
            ->where('l.tanggal_sesi', '>=', $tujuhHari)
            ->orderByDesc('l.tanggal_sesi')
            ->get();

        $levels = ['belum' => 0, 'dasar' => 1, 'mahir' => 2, 'ahli' => 3];
        $summary = [];
        foreach ($logs as $l) {
            $k = $l->nama_keterampilan;
            if (! isset($summary[$k])) {
                $summary[$k] = ['nama' => $k, 'sesi' => 0, 'level_max' => 'belum'];
            }
            $summary[$k]['sesi']++;
            if (($levels[$l->level_tercapai] ?? 0) > ($levels[$summary[$k]['level_max']] ?? 0)) {
                $summary[$k]['level_max'] = $l->level_tercapai;
            }
        }

        return $this->ok([
            'siswa'         => $siswa,
            'total_sesi'    => $logs->count(),
            'tervalidasi'   => $logs->where('status_validasi', 'tervalidasi')->count(),
            'skill_summary' => array_values($summary),
            'log_detail'    => $logs,
        ]);
    }

    public function laporanDetail(Request $request, int $idLog)
    {
        $idUser = (int) $request->user()->id_user;
        $log = DB::table('log_aktivitas as l')
            ->select('l.*', 's.nama_lengkap as nama_siswa', 'k.nama_keterampilan', 'k.kategori', 'u.nama_lengkap as nama_guru')
            ->join('siswa_abk as s', 's.id_siswa', '=', 'l.id_siswa')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->join('users as u', 'u.id_user', '=', 'l.id_guru')
            ->where('l.id_log', $idLog)
            ->first();

        if (! $log || ! $this->findForOrtu((int) $log->id_siswa, $idUser)) {
            return $this->fail('Laporan tidak ditemukan', 404);
        }

        $logArr = (array) $log;
        $logArr['media'] = DB::table('media_log')->where('id_log', $idLog)->get();
        $logArr['validasi'] = DB::table('validasi_kompetensi as v')
            ->select('v.*', 'u.nama_lengkap as nama_validator')
            ->leftJoin('users as u', 'u.id_user', '=', 'v.id_validator')
            ->where('v.id_log', $idLog)
            ->first();

        return $this->ok($logArr);
    }

    public function modulIndex(Request $request)
    {
        $filter = array_filter(['id_keterampilan' => $request->query('id_keterampilan')]);

        return $this->ok(ModulService::all($filter));
    }

    public function modulShow(int $id)
    {
        $modul = ModulService::find($id);
        if (! $modul) {
            return $this->fail('Modul tidak ditemukan', 404);
        }

        return $this->ok(array_merge((array) $modul, ['langkah' => ModulService::langkah($id)]));
    }

    public function modulOrtuIndex(Request $request)
    {
        $idUser = (int) $request->user()->id_user;
        $idSiswa = $request->query('id_siswa');

        if ($idSiswa && ! $this->findForOrtu((int) $idSiswa, $idUser)) {
            return $this->fail('Akses ditolak', 403);
        }

        $q = DB::table('modul_ortu as mo')
            ->select(
                'mo.*', 's.nama_lengkap as nama_siswa', 'sk.nama_sekolah',
                'm.judul_modul as modul_referensi', 'u.nama_lengkap as nama_guru'
            )
            ->join('siswa_abk as s', 's.id_siswa', '=', 'mo.id_siswa')
            ->leftJoin('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->leftJoin('modul_ajar as m', 'm.id_modul', '=', 'mo.id_modul')
            ->join('users as u', 'u.id_user', '=', 'mo.id_guru')
            ->whereExists(function ($sub) use ($idUser) {
                $sub->select(DB::raw(1))
                    ->from('siswa_orang_tua as sot')
                    ->whereColumn('sot.id_siswa', 'mo.id_siswa')
                    ->where('sot.id_user', $idUser);
            });

        if ($idSiswa) {
            $q->where('mo.id_siswa', (int) $idSiswa);
        }

        return $this->ok($q->orderByDesc('mo.created_at')->get());
    }

    public function modulOrtuShow(Request $request, int $id)
    {
        $idUser = (int) $request->user()->id_user;
        $row = DB::table('modul_ortu as mo')
            ->select(
                'mo.*', 's.nama_lengkap as nama_siswa', 'sk.nama_sekolah',
                'm.judul_modul as modul_referensi', 'u.nama_lengkap as nama_guru'
            )
            ->join('siswa_abk as s', 's.id_siswa', '=', 'mo.id_siswa')
            ->leftJoin('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->leftJoin('modul_ajar as m', 'm.id_modul', '=', 'mo.id_modul')
            ->join('users as u', 'u.id_user', '=', 'mo.id_guru')
            ->where('mo.id_modul_ortu', $id)
            ->first();

        if (! $row) {
            return $this->fail('Modul ajar orang tua tidak ditemukan', 404);
        }
        if (! $this->findForOrtu((int) $row->id_siswa, $idUser)) {
            return $this->fail('Akses ditolak', 403);
        }

        $arr = (array) $row;
        $arr['langkah'] = $row->id_modul
            ? DB::table('langkah_modul')->where('id_modul', $row->id_modul)->orderBy('urutan')->get()
            : [];

        return $this->ok($arr);
    }

    public function latihanIndex(Request $request)
    {
        $idUser = (int) $request->user()->id_user;
        $idSiswa = $request->query('id_siswa');
        if (! $idSiswa) {
            return $this->fail('id_siswa wajib', 422);
        }
        if (! $this->findForOrtu((int) $idSiswa, $idUser)) {
            return $this->fail('Akses ditolak', 403);
        }

        $rows = DB::table('log_latihan_rumah as llr')
            ->select('llr.*', 'lm.judul_langkah', 'lm.urutan', 'm.judul_modul')
            ->join('langkah_modul as lm', 'lm.id_langkah', '=', 'llr.id_langkah')
            ->join('modul_ajar as m', 'm.id_modul', '=', 'lm.id_modul')
            ->where('llr.id_user', $idUser)
            ->where('llr.id_siswa', (int) $idSiswa)
            ->orderByDesc('llr.created_at')
            ->get();

        return $this->ok($rows);
    }

    public function latihanStore(Request $request)
    {
        $d = $request->validate([
            'id_siswa'   => ['required', 'integer'],
            'id_langkah' => ['required', 'integer', 'exists:langkah_modul,id_langkah'],
            'path_file'  => ['nullable', 'string'],
            'catatan'    => ['nullable', 'string'],
        ]);

        $idUser = (int) $request->user()->id_user;
        if (! $this->findForOrtu((int) $d['id_siswa'], $idUser)) {
            return $this->fail('Akses ditolak', 403);
        }

        $id = DB::table('log_latihan_rumah')->insertGetId([
            'id_siswa'   => (int) $d['id_siswa'],
            'id_user'    => $idUser,
            'id_langkah' => (int) $d['id_langkah'],
            'path_file'  => $d['path_file'] ?? null,
            'catatan'    => $d['catatan'] ?? null,
            'created_at' => now(),
        ], 'id_latihan');

        return $this->ok(['id_latihan' => $id], 'Log latihan berhasil disimpan');
    }
}
