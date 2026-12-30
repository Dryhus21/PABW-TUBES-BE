<?php

namespace Modules\Dinas\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\LogSistemService;
use Modules\Core\Services\NotifikasiService;
use Modules\Core\Services\SiswaService;
use Modules\Core\Support\ApiResponse;

class DinasController extends Controller
{
    use ApiResponse;

    public function dashboard(Request $request)
    {
        $idUser = (int) $request->user()->id_user;
        $proses = DB::table('pipeline_penyaluran')
            ->whereIn('status_tahap', ['direkomendasikan', 'wawancara', 'penawaran'])->count();
        $diterima = DB::table('pipeline_penyaluran')->where('status_tahap', 'diterima')->count();

        return $this->ok([
            'total_siswa'           => (int) DB::table('siswa_abk')->count(),
            'total_sekolah'         => (int) DB::table('sekolah')->where('status_verifikasi', 'terverifikasi')->count(),
            'total_mitra'           => (int) DB::table('mitra_industri')->where('status', 'aktif')->count(),
            'total_lowongan'        => (int) DB::table('lowongan_mitra')->where('status', 'buka')->count(),
            'total_pengajuan'       => (int) DB::table('pengajuan_ke_dinas')->count(),
            'pengajuan_baru'        => (int) DB::table('pengajuan_ke_dinas')->where('status', 'diajukan')->count(),
            'pipeline_proses'       => $proses,
            'pipeline_diterima'     => $diterima,
            'persetujuan_menunggu'  => (int) DB::table('persetujuan_data')->where('status', 'menunggu')->count(),
            'validasi_menunggu'     => (int) DB::table('siswa_abk')->where('status_verifikasi_kompetensi', 'menunggu')->count(),
            'notif_unread'          => NotifikasiService::unreadCount($idUser),
        ]);
    }

    public function petaSebaran()
    {
        $sebaran = DB::table('siswa_abk as s')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->groupBy('sk.kota_kabupaten')
            ->select('sk.kota_kabupaten', DB::raw('COUNT(s.id_siswa) as jumlah'))
            ->get();

        $sekolah = DB::table('sekolah as s')
            ->leftJoin('siswa_abk as sa', 'sa.id_sekolah', '=', 's.id_sekolah')
            ->groupBy('s.id_sekolah', 's.nama_sekolah', 's.kota_kabupaten', 's.status_verifikasi')
            ->select(
                's.id_sekolah', 's.nama_sekolah', 's.kota_kabupaten', 's.status_verifikasi',
                DB::raw('COUNT(sa.id_siswa) as jumlah_siswa')
            )
            ->get();

        return $this->ok(['sebaran_kota' => $sebaran, 'sekolah' => $sekolah]);
    }

    public function siswaIndex(Request $request)
    {
        $q = DB::table('siswa_abk as s')
            ->select('s.*', 'sk.nama_sekolah', 'sk.kota_kabupaten')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah');

        if ($idSekolah = $request->query('id_sekolah')) {
            $q->where('s.id_sekolah', (int) $idSekolah);
        }
        if ($kota = $request->query('kota')) {
            $q->where('sk.kota_kabupaten', 'like', '%' . $kota . '%');
        }
        if ($disabilitas = $request->query('disabilitas')) {
            $q->where('s.kategori_disabilitas', 'like', '%' . $disabilitas . '%');
        }
        if ($status = $request->query('status')) {
            $q->where('s.status', $status);
        }

        return $this->ok($this->attachGuruNames($q->get()));
    }

    private function attachGuruNames($rows)
    {
        $rows = collect($rows);
        $ids = $rows->pluck('id_siswa')->filter()->unique()->values()->all();
        if (empty($ids)) {
            return $rows;
        }

        $guruRows = DB::table('guru_siswa as gs')
            ->join('users as u', 'u.id_user', '=', 'gs.id_guru')
            ->whereIn('gs.id_siswa', $ids)
            ->where('gs.is_aktif', 1)
            ->where('u.role', 'guru')
            ->select('gs.id_siswa', 'u.nama_lengkap')
            ->get();

        $map = [];
        foreach ($guruRows as $g) {
            $map[(int) $g->id_siswa][] = $g->nama_lengkap;
        }

        return $rows->map(function ($row) use ($map) {
            $arr = (array) $row;
            $names = $map[(int) $row->id_siswa] ?? [];
            $arr['nama_guru'] = $names ? implode(', ', array_unique($names)) : null;
            return $arr;
        });
    }

    public function siswaShow(int $id)
    {
        $siswa = DB::table('siswa_abk as s')
            ->select('s.*', 'sk.nama_sekolah', 'sk.kota_kabupaten')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->where('s.id_siswa', $id)
            ->first();
        if (! $siswa) {
            return $this->fail('Siswa tidak ditemukan', 404);
        }
        $siswa = $this->attachGuruNames([$siswa])->first();

        $pengajuan = DB::table('pengajuan_ke_dinas as p')
            ->select('p.*', 's.nama_lengkap as nama_siswa', 's.kategori_disabilitas', 'sk.nama_sekolah', 'u.nama_lengkap as nama_guru')
            ->join('siswa_abk as s', 's.id_siswa', '=', 'p.id_siswa')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->join('users as u', 'u.id_user', '=', 'p.id_guru')
            ->where('p.id_siswa', $id)
            ->orderByDesc('p.tanggal_pengajuan')
            ->get();

        return $this->ok(array_merge((array) $siswa, [
            'log_aktivitas'          => SiswaService::logsBySiswaForDinas($id),
            'kompetensi_tervalidasi' => SiswaService::tervalidasiBySiswa($id),
            'pipeline'               => DB::table('pipeline_penyaluran as pp')
                ->select('pp.*', 'lm.judul_posisi', 'mi.nama_perusahaan')
                ->leftJoin('lowongan_mitra as lm', 'lm.id_lowongan', '=', 'pp.id_lowongan')
                ->leftJoin('mitra_industri as mi', 'mi.id_mitra', '=', 'lm.id_mitra')
                ->where('pp.id_siswa', $id)
                ->orderByDesc('pp.updated_at')
                ->get(),
            'pengajuan'              => $pengajuan,
        ]));
    }

    public function sekolahIndex()
    {
        $rows = DB::table('sekolah as s')
            ->leftJoin('siswa_abk as sa', 'sa.id_sekolah', '=', 's.id_sekolah')
            ->leftJoin('users as u', function ($join) {
                $join->on('u.id_sekolah', '=', 's.id_sekolah')->where('u.role', 'guru');
            })
            ->groupBy(
                's.id_sekolah', 's.nama_sekolah', 's.alamat', 's.kota_kabupaten', 's.provinsi',
                's.nomor_telepon', 's.email_sekolah', 's.status_verifikasi', 's.id_verifikator',
                's.catatan_verifikasi', 's.created_at'
            )
            ->select(
                's.*',
                DB::raw('COUNT(DISTINCT sa.id_siswa) as jumlah_siswa'),
                DB::raw('COUNT(DISTINCT u.id_user) as jumlah_guru')
            )
            ->get();

        return $this->ok($rows);
    }

    public function sekolahShow(int $id)
    {
        $row = DB::table('sekolah as s')
            ->leftJoin('siswa_abk as sa', 'sa.id_sekolah', '=', 's.id_sekolah')
            ->leftJoin('users as u', function ($join) {
                $join->on('u.id_sekolah', '=', 's.id_sekolah')->where('u.role', 'guru');
            })
            ->where('s.id_sekolah', $id)
            ->groupBy(
                's.id_sekolah', 's.nama_sekolah', 's.alamat', 's.kota_kabupaten', 's.provinsi',
                's.nomor_telepon', 's.email_sekolah', 's.status_verifikasi', 's.id_verifikator',
                's.catatan_verifikasi', 's.created_at'
            )
            ->select(
                's.*',
                DB::raw('COUNT(DISTINCT sa.id_siswa) as jumlah_siswa'),
                DB::raw('COUNT(DISTINCT u.id_user) as jumlah_guru')
            )
            ->first();

        if (! $row) {
            return $this->fail('Sekolah tidak ditemukan', 404);
        }

        $arr = (array) $row;
        $arr['siswa'] = DB::table('siswa_abk')
            ->where('id_sekolah', $id)
            ->orderBy('nama_lengkap')
            ->select('id_siswa', 'nama_lengkap', 'kelas', 'kategori_disabilitas', 'status')
            ->get();
        $arr['guru'] = DB::table('users')
            ->where('id_sekolah', $id)
            ->where('role', 'guru')
            ->orderBy('nama_lengkap')
            ->select('id_user', 'nama_lengkap', 'email', 'kelas_ajar', 'nip', 'status')
            ->get();

        return $this->ok($arr);
    }

    public function sekolahStore(Request $request)
    {
        $d = $request->validate([
            'nama_sekolah'       => ['required', 'string', 'max:150'],
            'alamat'             => ['nullable', 'string'],
            'kota_kabupaten'     => ['required', 'string', 'max:100'],
            'provinsi'           => ['nullable', 'string', 'max:100'],
            'nomor_telepon'      => ['nullable', 'string', 'max:20'],
            'email_sekolah'      => ['nullable', 'email', 'max:150'],
            'status_verifikasi'  => ['nullable', 'in:pending,terverifikasi,ditolak'],
            'catatan_verifikasi' => ['nullable', 'string'],
        ]);

        $id = DB::table('sekolah')->insertGetId(array_merge([
            'status_verifikasi' => 'pending',
            'created_at'        => now(),
        ], $d), 'id_sekolah');

        $user = $request->user();
        LogSistemService::create(
            'sekolah_create',
            'Sekolah baru "' . $d['nama_sekolah'] . '" ditambahkan oleh ' . $user->nama_lengkap,
            'info',
            (int) $user->id_user
        );

        return $this->ok(['id_sekolah' => $id], 'Sekolah berhasil ditambahkan');
    }

    public function sekolahUpdate(Request $request, int $id)
    {
        if (! DB::table('sekolah')->where('id_sekolah', $id)->exists()) {
            return $this->fail('Sekolah tidak ditemukan', 404);
        }

        $d = $request->validate([
            'nama_sekolah'       => ['sometimes', 'required', 'string', 'max:150'],
            'alamat'             => ['nullable', 'string'],
            'kota_kabupaten'     => ['sometimes', 'required', 'string', 'max:100'],
            'provinsi'           => ['nullable', 'string', 'max:100'],
            'nomor_telepon'      => ['nullable', 'string', 'max:20'],
            'email_sekolah'      => ['nullable', 'email', 'max:150'],
            'status_verifikasi'  => ['nullable', 'in:pending,terverifikasi,ditolak'],
            'catatan_verifikasi' => ['nullable', 'string'],
        ]);

        $update = [];
        foreach (['nama_sekolah', 'alamat', 'kota_kabupaten', 'provinsi', 'nomor_telepon', 'email_sekolah', 'status_verifikasi', 'catatan_verifikasi'] as $f) {
            if ($request->exists($f)) {
                $update[$f] = $d[$f] ?? null;
            }
        }
        if (empty($update)) {
            return $this->fail('Tidak ada data yang diperbarui', 422);
        }

        DB::table('sekolah')->where('id_sekolah', $id)->update($update);

        $user = $request->user();
        LogSistemService::create(
            'sekolah_update',
            'Sekolah #' . $id . ' diperbarui oleh ' . $user->nama_lengkap,
            'info',
            (int) $user->id_user
        );

        return $this->ok([], 'Sekolah berhasil diperbarui');
    }

    public function sekolahDestroy(Request $request, int $id)
    {
        $row = DB::table('sekolah')->where('id_sekolah', $id)->first();
        if (! $row) {
            return $this->fail('Sekolah tidak ditemukan', 404);
        }

        $jumlahSiswa = DB::table('siswa_abk')->where('id_sekolah', $id)->count();
        $jumlahGuru = DB::table('users')->where('id_sekolah', $id)->count();
        if ($jumlahSiswa > 0 || $jumlahGuru > 0) {
            return $this->fail('Sekolah tidak dapat dihapus karena masih memiliki siswa atau guru terkait', 409);
        }

        DB::table('sekolah')->where('id_sekolah', $id)->delete();

        $user = $request->user();
        LogSistemService::create(
            'sekolah_delete',
            'Sekolah "' . $row->nama_sekolah . '" dihapus oleh ' . $user->nama_lengkap,
            'warning',
            (int) $user->id_user
        );

        return $this->ok([], 'Sekolah berhasil dihapus');
    }

    public function keterampilanIndex()
    {
        return $this->ok(
            DB::table('keterampilan')->orderBy('kategori')->orderBy('nama_keterampilan')->get()
        );
    }

    public function keterampilanStore(Request $request)
    {
        $d = $request->validate([
            'nama_keterampilan' => ['required', 'string', 'max:100', 'unique:keterampilan,nama_keterampilan'],
            'kategori'          => ['required', 'string', 'max:100'],
            'deskripsi'         => ['nullable', 'string'],
            'status'            => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $id = DB::table('keterampilan')->insertGetId(array_merge([
            'status'     => 'aktif',
            'created_at' => now(),
        ], $d), 'id_keterampilan');

        $user = $request->user();
        LogSistemService::create(
            'keterampilan_create',
            'Keterampilan baru "' . $d['nama_keterampilan'] . '" ditambahkan oleh ' . $user->nama_lengkap,
            'info',
            (int) $user->id_user
        );

        return $this->ok(['id_keterampilan' => $id], 'Keterampilan berhasil ditambahkan');
    }

    public function keterampilanUpdate(Request $request, int $id)
    {
        $d = $request->validate([
            'nama_keterampilan' => ['sometimes', 'required', 'string', 'max:100', 'unique:keterampilan,nama_keterampilan,' . $id . ',id_keterampilan'],
            'kategori'          => ['sometimes', 'required', 'string', 'max:100'],
            'deskripsi'         => ['nullable', 'string'],
            'status'            => ['nullable', 'in:aktif,nonaktif'],
        ]);

        if (! DB::table('keterampilan')->where('id_keterampilan', $id)->exists()) {
            return $this->fail('Keterampilan tidak ditemukan', 404);
        }

        DB::table('keterampilan')->where('id_keterampilan', $id)->update($d);

        $user = $request->user();
        LogSistemService::create(
            'keterampilan_update',
            'Keterampilan #' . $id . ' diperbarui oleh ' . $user->nama_lengkap,
            'info',
            (int) $user->id_user
        );

        return $this->ok([], 'Keterampilan diperbarui');
    }

    public function keterampilanDestroy(Request $request, int $id)
    {
        $exists = DB::table('keterampilan')->where('id_keterampilan', $id)->first();
        if (! $exists) {
            return $this->fail('Keterampilan tidak ditemukan', 404);
        }

        DB::transaction(function () use ($id) {
            $modulIds = DB::table('modul_ajar')->where('id_keterampilan', $id)->pluck('id_modul')->all();
            if ($modulIds) {
                $langkahIds = DB::table('langkah_modul')->whereIn('id_modul', $modulIds)->pluck('id_langkah')->all();
                if ($langkahIds) {
                    DB::table('log_latihan_rumah')->whereIn('id_langkah', $langkahIds)->delete();
                }
                DB::table('modul_ajar')->whereIn('id_modul', $modulIds)->delete();
            }
            DB::table('log_aktivitas')->where('id_keterampilan', $id)->delete();
            DB::table('keterampilan')->where('id_keterampilan', $id)->delete();
        });

        $user = $request->user();
        LogSistemService::create(
            'keterampilan_delete',
            'Keterampilan "' . $exists->nama_keterampilan . '" dihapus oleh ' . $user->nama_lengkap,
            'warning',
            (int) $user->id_user
        );

        return $this->ok([], 'Keterampilan berhasil dihapus');
    }

    public function logSistemIndex(Request $request)
    {
        $q = DB::table('log_sistem as ls')
            ->select(
                'ls.id_log_sistem', 'ls.tipe_aksi', 'ls.level', 'ls.deskripsi', 'ls.created_at',
                'ls.id_user', DB::raw("COALESCE(u.nama_lengkap, 'SYSTEM') as aktor"), 'u.role as role_aktor'
            )
            ->leftJoin('users as u', 'u.id_user', '=', 'ls.id_user')
            ->orderByDesc('ls.created_at')
            ->limit(200);

        if ($level = $request->query('level')) {
            $q->where('ls.level', $level);
        }

        return $this->ok($q->get());
    }

    public function laporan()
    {
        $pipeline = DB::table('pipeline_penyaluran as pp')
            ->select(
                'pp.*', 's.nama_lengkap as nama_siswa', 's.kategori_disabilitas',
                'lm.judul_posisi', 'mi.nama_perusahaan', 'pk.keterangan as keterangan_pengajuan'
            )
            ->join('siswa_abk as s', 's.id_siswa', '=', 'pp.id_siswa')
            ->leftJoin('lowongan_mitra as lm', 'lm.id_lowongan', '=', 'pp.id_lowongan')
            ->leftJoin('mitra_industri as mi', 'mi.id_mitra', '=', 'lm.id_mitra')
            ->join('pengajuan_ke_dinas as pk', 'pk.id_pengajuan', '=', 'pp.id_pengajuan')
            ->orderByDesc('pp.updated_at')
            ->get();

        $byStatus = [];
        foreach ($pipeline as $p) {
            $byStatus[$p->status_tahap] = ($byStatus[$p->status_tahap] ?? 0) + 1;
        }

        return $this->ok([
            'pipeline_summary' => $byStatus,
            'pipeline_detail'  => $pipeline,
            'total_mitra'      => (int) DB::table('mitra_industri')->where('status', 'aktif')->count(),
            'total_lowongan'   => (int) DB::table('lowongan_mitra')->where('status', 'buka')->count(),
        ]);
    }
}
