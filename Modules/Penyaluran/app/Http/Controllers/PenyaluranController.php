<?php

namespace Modules\Penyaluran\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\User;
use Modules\Core\Services\LogSistemService;
use Modules\Core\Services\NotifikasiService;
use Modules\Core\Services\SiswaService;
use Modules\Core\Support\ApiResponse;

class PenyaluranController extends Controller
{
    use ApiResponse;

    /* ============================================================
     * Guru: pengajuan siswa ke dinas
     * ============================================================ */
    private function pengajuanQuery()
    {
        return DB::table('pengajuan_ke_dinas as p')
            ->select(
                'p.*', 's.nama_lengkap as nama_siswa', 's.kategori_disabilitas',
                'sk.nama_sekolah', 'u.nama_lengkap as nama_guru'
            )
            ->join('siswa_abk as s', 's.id_siswa', '=', 'p.id_siswa')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->join('users as u', 'u.id_user', '=', 'p.id_guru');
    }

    public function pengajuanGuruIndex(Request $request)
    {
        $idGuru = (int) $request->user()->id_user;
        $rows = DB::table('pengajuan_ke_dinas as p')
            ->select('p.*', 's.nama_lengkap as nama_siswa', 's.kategori_disabilitas', 'sk.nama_sekolah')
            ->join('siswa_abk as s', 's.id_siswa', '=', 'p.id_siswa')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->where('p.id_guru', $idGuru)
            ->orderByDesc('p.tanggal_pengajuan')
            ->get();

        return $this->ok($rows);
    }

    public function pengajuanGuruShow(Request $request, int $id)
    {
        $idGuru = (int) $request->user()->id_user;
        $row = DB::table('pengajuan_ke_dinas as p')
            ->select('p.*', 's.nama_lengkap as nama_siswa', 's.kategori_disabilitas', 'sk.nama_sekolah')
            ->join('siswa_abk as s', 's.id_siswa', '=', 'p.id_siswa')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->where('p.id_pengajuan', $id)
            ->where('p.id_guru', $idGuru)
            ->first();

        if (! $row) {
            return $this->fail('Pengajuan tidak ditemukan', 404);
        }

        return $this->ok($row);
    }

    public function pengajuanGuruStore(Request $request)
    {
        $d = $request->validate([
            'id_siswa'   => ['required', 'integer'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $siswa = DB::table('siswa_abk as s')
            ->select('s.*')
            ->join('guru_siswa as gs', 'gs.id_siswa', '=', 's.id_siswa')
            ->where('s.id_siswa', (int) $d['id_siswa'])
            ->where('gs.id_guru', $user->id_user)
            ->where('gs.is_aktif', 1)
            ->first();

        if (! $siswa) {
            return $this->fail('Siswa tidak ditemukan atau bukan siswa Anda', 403);
        }

        $idPengajuan = DB::transaction(function () use ($d, $user, $siswa) {
            $id = DB::table('pengajuan_ke_dinas')->insertGetId([
                'id_siswa'          => (int) $d['id_siswa'],
                'id_guru'           => $user->id_user,
                'keterangan'        => $d['keterangan'] ?? null,
                'status'            => 'diajukan',
                'tanggal_pengajuan' => now(),
            ], 'id_pengajuan');

            $dinasUsers = User::where('role', 'dinas')->where('status', 'aktif')->get();
            foreach ($dinasUsers as $dinas) {
                NotifikasiService::create(
                    (int) $dinas->id_user,
                    'pengajuan_baru',
                    'Pengajuan Siswa Baru',
                    $user->nama_lengkap . ' mengajukan ' . $siswa->nama_lengkap . ' untuk penyaluran',
                    '/dinas/pengajuan'
                );
            }

            return $id;
        });

        return $this->ok(['id_pengajuan' => $idPengajuan], 'Pengajuan berhasil dikirim ke dinas');
    }

    /* ============================================================
     * Dinas: pengajuan review
     * ============================================================ */
    public function pengajuanDinasIndex(Request $request)
    {
        $q = $this->pengajuanQuery();
        if ($status = $request->query('status')) {
            $q->where('p.status', $status);
        }

        return $this->ok($q->orderByDesc('p.tanggal_pengajuan')->get());
    }

    public function pengajuanDinasShow(int $id)
    {
        $row = $this->pengajuanQuery()->where('p.id_pengajuan', $id)->first();
        if (! $row) {
            return $this->fail('Pengajuan tidak ditemukan', 404);
        }

        return $this->ok($row);
    }

    public function pengajuanReview(Request $request, int $id)
    {
        $d = $request->validate([
            'status'  => ['required', 'in:diterima,dikembalikan'],
            'catatan' => ['nullable', 'string'],
        ]);

        $p = $this->pengajuanQuery()->where('p.id_pengajuan', $id)->first();
        if (! $p) {
            return $this->fail('Pengajuan tidak ditemukan', 404);
        }

        $user = $request->user();

        DB::transaction(function () use ($id, $d, $user, $p) {
            DB::table('pengajuan_ke_dinas')->where('id_pengajuan', $id)->update([
                'status'         => $d['status'],
                'catatan_dinas'  => $d['catatan'] ?? null,
                'id_reviewer'    => $user->id_user,
                'tanggal_review' => now(),
            ]);

            LogSistemService::create(
                'pengajuan_review',
                'Pengajuan #' . $id . ' (' . ($p->nama_siswa ?? 'siswa') . ') direview: ' . $d['status'],
                'info',
                (int) $user->id_user
            );

            $label = $d['status'] === 'diterima' ? 'diterima' : 'dikembalikan';
            NotifikasiService::create(
                (int) $p->id_guru,
                'pengajuan_review',
                'Pengajuan ' . ucfirst($label),
                'Pengajuan ' . $p->nama_siswa . ' telah ' . $label . ' oleh dinas',
                '/guru/pengajuan'
            );
        });

        return $this->ok([], 'Pengajuan berhasil di-review');
    }

    /* ============================================================
     * Dinas: pipeline penyaluran
     * ============================================================ */
    public function pipelineIndex(Request $request)
    {
        $q = DB::table('pipeline_penyaluran as pp')
            ->select(
                'pp.*', 's.nama_lengkap as nama_siswa', 's.kategori_disabilitas',
                'lm.judul_posisi', 'mi.nama_perusahaan', 'pk.keterangan as keterangan_pengajuan'
            )
            ->join('siswa_abk as s', 's.id_siswa', '=', 'pp.id_siswa')
            ->leftJoin('lowongan_mitra as lm', 'lm.id_lowongan', '=', 'pp.id_lowongan')
            ->leftJoin('mitra_industri as mi', 'mi.id_mitra', '=', 'lm.id_mitra')
            ->join('pengajuan_ke_dinas as pk', 'pk.id_pengajuan', '=', 'pp.id_pengajuan');

        if ($tahap = $request->query('status_tahap')) {
            $q->where('pp.status_tahap', $tahap);
        }
        if ($idSiswa = $request->query('id_siswa')) {
            $q->where('pp.id_siswa', $idSiswa);
        }

        return $this->ok($q->orderByDesc('pp.updated_at')->get());
    }

    public function pipelineShow(int $id)
    {
        $row = DB::table('pipeline_penyaluran as pp')
            ->select('pp.*', 's.nama_lengkap as nama_siswa', 'lm.judul_posisi', 'mi.nama_perusahaan', 'mi.kontak_pic')
            ->join('siswa_abk as s', 's.id_siswa', '=', 'pp.id_siswa')
            ->leftJoin('lowongan_mitra as lm', 'lm.id_lowongan', '=', 'pp.id_lowongan')
            ->leftJoin('mitra_industri as mi', 'mi.id_mitra', '=', 'lm.id_mitra')
            ->where('pp.id_pipeline', $id)
            ->first();

        if (! $row) {
            return $this->fail('Pipeline tidak ditemukan', 404);
        }

        return $this->ok($row);
    }

    private function hitungMatch(int $idSiswa, int $idLowongan): int
    {
        $skillIds = DB::table('log_aktivitas as l')
            ->join('validasi_kompetensi as v', 'v.id_log', '=', 'l.id_log')
            ->where('l.id_siswa', $idSiswa)
            ->where('v.keputusan', 'disetujui')
            ->distinct()
            ->pluck('l.id_keterampilan')
            ->map(fn ($v) => (int) $v)
            ->all();

        $lowongan = DB::table('lowongan_mitra')->where('id_lowongan', $idLowongan)->first();
        if (! $lowongan || ! $lowongan->id_keterampilan) {
            return 50;
        }

        return in_array((int) $lowongan->id_keterampilan, $skillIds, true) ? 100 : 0;
    }

    public function pipelineStore(Request $request)
    {
        $d = $request->validate([
            'id_pengajuan' => ['required', 'integer', 'exists:pengajuan_ke_dinas,id_pengajuan'],
            'id_siswa'     => ['required', 'integer', 'exists:siswa_abk,id_siswa'],
            'id_lowongan'  => ['required', 'integer', 'exists:lowongan_mitra,id_lowongan'],
        ]);

        $exists = DB::table('pipeline_penyaluran')
            ->where('id_siswa', $d['id_siswa'])
            ->where('id_lowongan', $d['id_lowongan'])
            ->exists();
        if ($exists) {
            return $this->fail('Siswa sudah ada di pipeline untuk lowongan ini', 409);
        }

        $match = $this->hitungMatch((int) $d['id_siswa'], (int) $d['id_lowongan']);
        $user = $request->user();

        $idPipeline = DB::transaction(function () use ($d, $match, $user) {
            $id = DB::table('pipeline_penyaluran')->insertGetId([
                'id_pengajuan'     => (int) $d['id_pengajuan'],
                'id_siswa'         => (int) $d['id_siswa'],
                'id_lowongan'      => (int) $d['id_lowongan'],
                'persentase_match' => $match,
                'status_tahap'     => 'direkomendasikan',
                'id_update_oleh'   => $user->id_user,
                'updated_at'       => now(),
            ], 'id_pipeline');

            $siswa = DB::table('siswa_abk')->where('id_siswa', $d['id_siswa'])->first();
            $ortu = DB::table('siswa_orang_tua')->where('id_siswa', $d['id_siswa'])->get();
            foreach ($ortu as $ot) {
                NotifikasiService::create(
                    (int) $ot->id_user,
                    'pipeline_baru',
                    'Siswa Direkomendasikan',
                    ($siswa->nama_lengkap ?? 'Siswa') . ' telah direkomendasikan ke mitra industri',
                    '/orangtua/feed'
                );
            }

            return $id;
        });

        return $this->ok(['id_pipeline' => $idPipeline], 'Pipeline berhasil dibuat');
    }

    public function pipelineUpdate(Request $request, int $id)
    {
        $d = $request->validate([
            'status_tahap' => ['required', 'in:direkomendasikan,wawancara,penawaran,diterima,ditolak'],
            'catatan'      => ['nullable', 'string'],
        ]);

        if (! DB::table('pipeline_penyaluran')->where('id_pipeline', $id)->exists()) {
            return $this->fail('Pipeline tidak ditemukan', 404);
        }

        DB::table('pipeline_penyaluran')->where('id_pipeline', $id)->update([
            'status_tahap'   => $d['status_tahap'],
            'catatan'        => $d['catatan'] ?? null,
            'id_update_oleh' => $request->user()->id_user,
            'updated_at'     => now(),
        ]);

        return $this->ok([], 'Status pipeline diperbarui');
    }

    /* ============================================================
     * UC-05: Persetujuan Data (Consent) & Penyaluran Kerja ABK
     * ============================================================ */
    private function persetujuanQuery()
    {
        return DB::table('persetujuan_data as pd')
            ->select(
                'pd.*', 's.nama_lengkap as nama_siswa', 's.kategori_disabilitas', 's.kelas',
                'sk.nama_sekolah', 'm.nama_perusahaan', 'l.judul_posisi',
                'u.nama_lengkap as nama_pengaju'
            )
            ->join('siswa_abk as s', 's.id_siswa', '=', 'pd.id_siswa')
            ->leftJoin('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->join('mitra_industri as m', 'm.id_mitra', '=', 'pd.id_mitra')
            ->leftJoin('lowongan_mitra as l', 'l.id_lowongan', '=', 'pd.id_lowongan')
            ->join('users as u', 'u.id_user', '=', 'pd.id_pengaju');
    }

    public function penyaluranIndex(Request $request)
    {
        $q = $this->persetujuanQuery();
        if ($status = $request->query('status')) {
            $q->where('pd.status', $status);
        }
        if ($idMitra = $request->query('id_mitra')) {
            $q->where('pd.id_mitra', $idMitra);
        }

        return $this->ok($q->orderByDesc('pd.tanggal_pengajuan')->get());
    }

    public function penyaluranShow(int $id)
    {
        $row = $this->persetujuanQuery()->where('pd.id_persetujuan', $id)->first();
        if (! $row) {
            return $this->fail('Data penyaluran tidak ditemukan', 404);
        }

        $arr = (array) $row;
        $arr['kompetensi_tervalidasi'] = SiswaService::tervalidasiBySiswa((int) $row->id_siswa);

        return $this->ok($arr);
    }

    public function ajukanPenyaluran(Request $request)
    {
        $d = $request->validate([
            'id_siswa'    => ['required', 'integer', 'exists:siswa_abk,id_siswa'],
            'id_mitra'    => ['required', 'integer', 'exists:mitra_industri,id_mitra'],
            'id_lowongan' => ['nullable', 'integer', 'exists:lowongan_mitra,id_lowongan'],
            'id_pengajuan'=> ['nullable', 'integer', 'exists:pengajuan_ke_dinas,id_pengajuan'],
            'catatan'     => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $siswa = DB::table('siswa_abk')->where('id_siswa', $d['id_siswa'])->first();
        $mitra = DB::table('mitra_industri')->where('id_mitra', $d['id_mitra'])->first();
        $lowongan = ! empty($d['id_lowongan'])
            ? DB::table('lowongan_mitra')->where('id_lowongan', (int) $d['id_lowongan'])->first()
            : null;

        $idPengajuan = isset($d['id_pengajuan']) ? (int) $d['id_pengajuan'] : null;
        if (! $idPengajuan) {
            $idPengajuan = DB::table('pengajuan_ke_dinas')
                ->where('id_siswa', (int) $d['id_siswa'])
                ->orderByRaw("CASE status WHEN 'diterima' THEN 1 WHEN 'diajukan' THEN 2 WHEN 'dikembalikan' THEN 3 ELSE 4 END")
                ->orderByDesc('id_pengajuan')
                ->value('id_pengajuan');
        }
        $idPengajuan = $idPengajuan ? (int) $idPengajuan : null;
        $idLowongan = $lowongan ? (int) $lowongan->id_lowongan : null;

        $idPersetujuan = DB::transaction(function () use ($d, $user, $siswa, $mitra, $lowongan, $idPengajuan, $idLowongan) {
            // Tanpa menunggu consent: penyaluran langsung diterapkan.
            $id = DB::table('persetujuan_data')->insertGetId([
                'id_siswa'          => (int) $d['id_siswa'],
                'id_mitra'          => (int) $d['id_mitra'],
                'id_lowongan'       => $idLowongan,
                'id_pengajuan'      => $idPengajuan,
                'id_pengaju'        => $user->id_user,
                'status'            => 'disetujui',
                'catatan'           => $d['catatan'] ?? null,
                'tanggal_pengajuan' => now(),
                'tanggal_keputusan' => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ], 'id_persetujuan');

            if ($idLowongan && $idPengajuan) {
                $exists = DB::table('pipeline_penyaluran')
                    ->where('id_siswa', (int) $d['id_siswa'])
                    ->where('id_lowongan', $idLowongan)
                    ->exists();
                if (! $exists) {
                    DB::table('pipeline_penyaluran')->insert([
                        'id_pengajuan'     => $idPengajuan,
                        'id_siswa'         => (int) $d['id_siswa'],
                        'id_lowongan'      => $idLowongan,
                        'persentase_match' => $this->hitungMatch((int) $d['id_siswa'], $idLowongan),
                        'status_tahap'     => 'direkomendasikan',
                        'catatan'          => $d['catatan'] ?? null,
                        'id_update_oleh'   => $user->id_user,
                        'updated_at'       => now(),
                    ]);
                }
            }

            $posisi = $lowongan->judul_posisi ?? null;
            $pesan = 'Anak Anda ' . ($siswa->nama_lengkap ?? 'siswa') . ' sedang diajukan kerja ke ' . ($mitra->nama_perusahaan ?? 'mitra industri')
                . ($posisi ? ' sebagai ' . $posisi : '') . '.';

            $ortuIds = DB::table('siswa_orang_tua')->where('id_siswa', $d['id_siswa'])->pluck('id_user');
            foreach ($ortuIds as $oid) {
                NotifikasiService::create(
                    (int) $oid,
                    'penyaluran_kerja',
                    'Pengajuan Kerja ABK',
                    $pesan,
                    '/orangtua/dashboard'
                );
            }

            LogSistemService::create(
                'penyaluran_ajukan',
                'Penyaluran ' . ($siswa->nama_lengkap ?? 'siswa') . ' ke ' . ($mitra->nama_perusahaan ?? 'mitra') . ' langsung diterapkan',
                'info',
                (int) $user->id_user
            );

            return $id;
        });

        return $this->ok(['id_persetujuan' => $idPersetujuan, 'status' => 'disetujui'], 'Penyaluran berhasil diajukan dan diterapkan ke lowongan');
    }

    public function kandidatByMitra(int $idMitra)
    {
        $rows = $this->persetujuanQuery()
            ->where('pd.id_mitra', $idMitra)
            ->where('pd.status', 'disetujui')
            ->orderByDesc('pd.tanggal_keputusan')
            ->get();

        $rows = $rows->unique('id_siswa')->values()->map(function ($row) {
            $arr = (array) $row;
            $arr['kompetensi_tervalidasi'] = SiswaService::tervalidasiBySiswa((int) $row->id_siswa);
            return $arr;
        });

        return $this->ok($rows);
    }
}
