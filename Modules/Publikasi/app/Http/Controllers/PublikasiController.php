<?php

namespace Modules\Publikasi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\NotifikasiService;
use Modules\Core\Services\RekomendasiService;
use Modules\Core\Support\ApiResponse;

class PublikasiController extends Controller
{
    use ApiResponse;

    private function programQuery()
    {
        return DB::table('program_pelatihan as p')
            ->select('p.*', 'k.nama_keterampilan', 'u.nama_lengkap as nama_pengelola')
            ->leftJoin('keterampilan as k', 'k.id_keterampilan', '=', 'p.id_keterampilan')
            ->join('users as u', 'u.id_user', '=', 'p.id_pengelola');
    }

    public function programIndex()
    {
        return $this->ok($this->programQuery()->orderByDesc('p.created_at')->get());
    }

    public function programShow(int $id)
    {
        $row = $this->programQuery()->where('p.id_program', $id)->first();
        if (! $row) {
            return $this->fail('Program tidak ditemukan', 404);
        }

        return $this->ok($row);
    }

    public function programStore(Request $request)
    {
        $d = $request->validate([
            'nama_program'    => ['required', 'string', 'max:150'],
            'id_keterampilan' => ['nullable', 'integer', 'exists:keterampilan,id_keterampilan'],
            'deskripsi'       => ['nullable', 'string'],
            'target_peserta'  => ['nullable', 'integer', 'min:0'],
            'tanggal_mulai'   => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status'          => ['nullable', 'in:aktif,selesai,dibatalkan'],
        ]);

        $id = DB::table('program_pelatihan')->insertGetId(array_merge([
            'status'       => 'aktif',
            'id_pengelola' => $request->user()->id_user,
            'created_at'   => now(),
        ], $d), 'id_program');

        if (($d['status'] ?? 'aktif') === 'aktif') {
            RekomendasiService::notifyByKeterampilan(
                isset($d['id_keterampilan']) ? (int) $d['id_keterampilan'] : null,
                'rekomendasi_pelatihan',
                'Rekomendasi Pelatihan',
                'Program "' . $d['nama_program'] . '" sesuai dengan kompetensi tervalidasi anak Anda.',
                '/orangtua/modul'
            );
        }

        return $this->ok(['id_program' => $id], 'Program berhasil dibuat');
    }

    public function programUpdate(Request $request, int $id)
    {
        $d = $request->validate([
            'nama_program'    => ['sometimes', 'required', 'string', 'max:150'],
            'id_keterampilan' => ['nullable', 'integer', 'exists:keterampilan,id_keterampilan'],
            'deskripsi'       => ['nullable', 'string'],
            'target_peserta'  => ['nullable', 'integer', 'min:0'],
            'tanggal_mulai'   => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'status'          => ['nullable', 'in:aktif,selesai,dibatalkan'],
        ]);

        $program = DB::table('program_pelatihan')->where('id_program', $id)->first();
        if (! $program) {
            return $this->fail('Program tidak ditemukan', 404);
        }

        DB::table('program_pelatihan')->where('id_program', $id)->update($d);

        return $this->ok([], 'Program diperbarui');
    }

    public function programEvaluasi(int $id)
    {
        $program = $this->programQuery()->where('p.id_program', $id)->first();
        if (! $program) {
            return $this->fail('Program tidak ditemukan', 404);
        }

        $pesertaAktual = 0;
        $lulus = 0;
        if ($program->id_keterampilan) {
            $pesertaAktual = DB::table('log_aktivitas as l')
                ->join('validasi_kompetensi as v', 'v.id_log', '=', 'l.id_log')
                ->where('l.id_keterampilan', $program->id_keterampilan)
                ->where('v.keputusan', 'disetujui')
                ->distinct()
                ->count('l.id_siswa');

            $lulus = DB::table('log_aktivitas as l')
                ->join('validasi_kompetensi as v', 'v.id_log', '=', 'l.id_log')
                ->where('l.id_keterampilan', $program->id_keterampilan)
                ->where('v.keputusan', 'disetujui')
                ->whereIn('l.level_tercapai', ['mahir', 'ahli'])
                ->distinct()
                ->count('l.id_siswa');
        }

        $persen = $pesertaAktual > 0 ? (int) round($lulus / $pesertaAktual * 100) : 0;

        return $this->ok(array_merge((array) $program, [
            'peserta_aktual'      => (int) $pesertaAktual,
            'peserta_lulus'       => (int) $lulus,
            'persen_keberhasilan' => $persen,
        ]));
    }

    /* Alias kompatibilitas halaman DinasPelatihan lama */
    public function pelatihanIndex()
    {
        $rows = DB::table('program_pelatihan as p')
            ->leftJoin('keterampilan as k', 'k.id_keterampilan', '=', 'p.id_keterampilan')
            ->select(
                'p.id_program as id_pelatihan',
                'p.nama_program as nama_pelatihan',
                'k.nama_keterampilan as program_vokasional',
                'p.deskripsi',
                'p.tanggal_mulai',
                'p.tanggal_selesai',
                'p.target_peserta as kapasitas_peserta',
                'p.status'
            )
            ->orderByDesc('p.created_at')
            ->get();

        return $this->ok($rows);
    }

    public function pelatihanStore(Request $request)
    {
        $d = $request->validate([
            'nama_pelatihan'     => ['required', 'string', 'max:150'],
            'program_vokasional' => ['nullable', 'string', 'max:100'],
            'deskripsi'          => ['nullable', 'string'],
            'tanggal_mulai'      => ['nullable', 'date'],
            'tanggal_selesai'    => ['nullable', 'date'],
            'kapasitas_peserta'  => ['nullable', 'integer', 'min:0'],
        ]);

        $idKet = null;
        if (! empty($d['program_vokasional'])) {
            $idKet = DB::table('keterampilan')->where('nama_keterampilan', $d['program_vokasional'])->value('id_keterampilan');
        }

        $id = DB::table('program_pelatihan')->insertGetId([
            'nama_program'    => $d['nama_pelatihan'],
            'id_keterampilan' => $idKet,
            'deskripsi'       => $d['deskripsi'] ?? null,
            'target_peserta'  => $d['kapasitas_peserta'] ?? 0,
            'tanggal_mulai'   => $d['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $d['tanggal_selesai'] ?? null,
            'status'          => 'aktif',
            'id_pengelola'    => $request->user()->id_user,
            'created_at'      => now(),
        ], 'id_program');

        RekomendasiService::notifyByKeterampilan(
            $idKet ? (int) $idKet : null,
            'rekomendasi_pelatihan',
            'Rekomendasi Pelatihan',
            'Pelatihan "' . $d['nama_pelatihan'] . '" sesuai dengan kompetensi tervalidasi anak Anda.',
            '/orangtua/modul'
        );

        return $this->ok(['id_pelatihan' => $id], 'Pelatihan berhasil dibuat');
    }

    /* Notifikasi generik untuk semua role */
    public function notifikasiIndex(Request $request)
    {
        return $this->ok(NotifikasiService::byUser((int) $request->user()->id_user));
    }

    public function notifikasiStore(Request $request)
    {
        $id = $request->input('id_notif');
        if ($id === null || $id === '') {
            return $this->fail('id_notif wajib diisi', 422);
        }

        NotifikasiService::markRead($id, (int) $request->user()->id_user);

        return $this->ok([], 'Ditandai sudah dibaca');
    }
}
