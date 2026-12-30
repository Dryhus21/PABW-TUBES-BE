<?php

namespace Modules\Perkembangan\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Core\Services\ModulService;
use Modules\Core\Services\NotifikasiService;
use Modules\Core\Services\SiswaService;
use Modules\Core\Support\ApiResponse;

class PerkembanganController extends Controller
{
    use ApiResponse;

    private function siswaQuery(int $idGuru)
    {
        return DB::table('siswa_abk as s')
            ->join('guru_siswa as gs', 'gs.id_siswa', '=', 's.id_siswa')
            ->join('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->leftJoin('siswa_orang_tua as sot', function ($join) {
                $join->on('sot.id_siswa', '=', 's.id_siswa')->where('sot.is_primary', 1);
            })
            ->leftJoin('users as o', 'o.id_user', '=', 'sot.id_user')
            ->select(
                's.*', 'sk.nama_sekolah', 'gs.tahun_ajaran', 'gs.is_aktif',
                'o.nama_lengkap as nama_orangtua', 'o.nomor_hp as kontak_orangtua'
            )
            ->where('gs.id_guru', $idGuru)
            ->where('gs.is_aktif', 1);
    }

    private function findForGuru(int $idSiswa, int $idGuru): ?object
    {
        return $this->siswaQuery($idGuru)->where('s.id_siswa', $idSiswa)->first();
    }

    private function logQuery(int $idGuru, ?int $idSiswa = null)
    {
        $q = DB::table('log_aktivitas as l')
            ->select('l.*', 's.nama_lengkap as nama_siswa', 'k.nama_keterampilan', 'k.kategori', 'm.judul_modul as judul_modul')
            ->join('siswa_abk as s', 's.id_siswa', '=', 'l.id_siswa')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->leftJoin('modul_ajar as m', 'm.id_modul', '=', 'l.id_modul')
            ->where('l.id_guru', $idGuru);

        if ($idSiswa) {
            $q->where('l.id_siswa', $idSiswa);
        }

        return $q->orderByDesc('l.tanggal_sesi')->orderByDesc('l.id_log');
    }

    public function dashboard(Request $request)
    {
        $idGuru = (int) $request->user()->id_user;
        $totalSiswa = $this->siswaQuery($idGuru)->count();
        $totalSesi = DB::table('log_aktivitas')->where('id_guru', $idGuru)->count();
        $tervalidasi = DB::table('log_aktivitas')->where('id_guru', $idGuru)->where('status_validasi', 'tervalidasi')->count();
        $menunggu = DB::table('log_aktivitas as l')
            ->where('l.id_guru', $idGuru)
            ->where('l.status_validasi', 'menunggu')
            ->count();
        $pengajuan = DB::table('pengajuan_ke_dinas')->where('id_guru', $idGuru)->count();

        return $this->ok([
            'total_siswa'       => $totalSiswa,
            'total_sesi'        => $totalSesi,
            'menunggu_validasi' => $menunggu,
            'total_pengajuan'   => $pengajuan,
            'sesi_tervalidasi'  => $tervalidasi,
            'notif_unread'      => NotifikasiService::unreadCount($idGuru),
        ]);
    }

    public function siswaIndex(Request $request)
    {
        return $this->ok($this->siswaQuery((int) $request->user()->id_user)->orderBy('s.nama_lengkap')->get());
    }

    public function siswaStore(Request $request)
    {
        $d = $request->validate([
            'nama_lengkap'         => ['required', 'string', 'max:100'],
            'tanggal_lahir'        => ['nullable', 'date'],
            'jenis_kelamin'        => ['nullable', 'in:L,P'],
            'kelas'                => ['nullable', 'string', 'max:50'],
            'kategori_disabilitas' => ['required', 'string', 'max:100'],
            'status'               => ['nullable', 'in:aktif,lulus,nonaktif'],
        ]);

        $user = $request->user();
        $idSekolah = $user->id_sekolah ? (int) $user->id_sekolah : null;
        if (! $idSekolah) {
            return $this->fail('id_sekolah tidak ditemukan di token, silakan login ulang', 403);
        }

        $tahunAjaran = date('Y') . '/' . (date('Y') + 1);

        $idSiswa = DB::transaction(function () use ($d, $user, $idSekolah, $tahunAjaran) {
            $idSiswa = DB::table('siswa_abk')->insertGetId([
                'nama_lengkap'         => trim($d['nama_lengkap']),
                'tanggal_lahir'        => $d['tanggal_lahir'] ?? null,
                'jenis_kelamin'        => $d['jenis_kelamin'] ?? 'L',
                'id_sekolah'           => $idSekolah,
                'kelas'                => $d['kelas'] ?? null,
                'kategori_disabilitas' => $d['kategori_disabilitas'],
                'tahun_masuk'          => (int) date('Y'),
                'status'               => $d['status'] ?? 'aktif',
                'status_verifikasi_kompetensi' => 'menunggu',
                'created_at'           => now(),
            ], 'id_siswa');

            DB::table('guru_siswa')->insert([
                'id_guru'      => $user->id_user,
                'id_siswa'     => $idSiswa,
                'tahun_ajaran' => $tahunAjaran,
                'is_aktif'     => 1,
            ]);

            return $idSiswa;
        });

        return $this->ok(['id_siswa' => $idSiswa], 'Siswa berhasil ditambahkan', 201);
    }

    public function siswaShow(Request $request, int $id)
    {
        $idGuru = (int) $request->user()->id_user;
        $siswa = $this->findForGuru($id, $idGuru);
        if (! $siswa) {
            return $this->fail('Siswa tidak ditemukan atau bukan siswa Anda', 404);
        }

        $logs = $this->logQuery($idGuru, $id)->get();
        $pipeline = DB::table('pipeline_penyaluran as pp')
            ->select('pp.status_tahap', 'lm.judul_posisi', 'mi.nama_perusahaan')
            ->leftJoin('lowongan_mitra as lm', 'lm.id_lowongan', '=', 'pp.id_lowongan')
            ->leftJoin('mitra_industri as mi', 'mi.id_mitra', '=', 'lm.id_mitra')
            ->where('pp.id_siswa', $id)
            ->get();

        return $this->ok(array_merge((array) $siswa, [
            'log_aktivitas'        => $logs,
            'kompetensi_validated' => SiswaService::tervalidasiBySiswa($id),
            'pipeline'             => $pipeline,
        ]));
    }

    public function siswaUpdate(Request $request, int $id)
    {
        $idGuru = (int) $request->user()->id_user;
        if (! $this->findForGuru($id, $idGuru)) {
            return $this->fail('Siswa tidak ditemukan atau bukan siswa Anda', 404);
        }

        $d = $request->validate([
            'nama_lengkap'         => ['sometimes', 'required', 'string', 'max:100'],
            'tanggal_lahir'        => ['nullable', 'date'],
            'jenis_kelamin'        => ['nullable', 'in:L,P'],
            'kelas'                => ['nullable', 'string', 'max:50'],
            'kategori_disabilitas' => ['sometimes', 'required', 'string', 'max:100'],
            'status'               => ['sometimes', 'in:aktif,lulus,nonaktif'],
        ]);

        if (empty($d)) {
            return $this->fail('Tidak ada data yang diperbarui', 422);
        }

        DB::table('siswa_abk')->where('id_siswa', $id)->update($d);

        return $this->ok([], 'Data siswa berhasil diperbarui');
    }

    public function siswaDestroy(Request $request, int $id)
    {
        $idGuru = (int) $request->user()->id_user;
        if (! $this->findForGuru($id, $idGuru)) {
            return $this->fail('Siswa tidak ditemukan atau bukan siswa Anda', 404);
        }

        try {
            DB::transaction(function () use ($id) {
                DB::table('guru_siswa')->where('id_siswa', $id)->delete();
                DB::table('siswa_abk')->where('id_siswa', $id)->delete();
            });
        } catch (QueryException $e) {
            return $this->fail('Siswa tidak dapat dihapus karena masih memiliki data terkait', 409);
        }

        return $this->ok([], 'Data siswa berhasil dihapus');
    }

    public function logIndex(Request $request)
    {
        $idGuru = (int) $request->user()->id_user;
        $idSiswa = $request->query('id_siswa');

        return $this->ok($this->logQuery($idGuru, $idSiswa ? (int) $idSiswa : null)->get());
    }

    public function logStore(Request $request)
    {
        $d = $request->validate([
            'id_siswa'        => ['required', 'integer'],
            'id_modul'        => ['nullable', 'integer', 'exists:modul_ajar,id_modul'],
            'id_keterampilan' => ['nullable', 'integer', 'exists:keterampilan,id_keterampilan'],
            'level_tercapai'  => ['required', 'in:belum,dasar,mahir,ahli'],
            'kesiapan_kerja'  => ['nullable', 'in:belum_siap,cukup_siap,siap'],
            'tanggal_sesi'    => ['required', 'date'],
            'catatan_guru'    => ['nullable', 'string'],
        ]);

        $idGuru = (int) $request->user()->id_user;
        if (! $this->findForGuru((int) $d['id_siswa'], $idGuru)) {
            return $this->fail('Siswa tidak ditemukan atau bukan siswa Anda', 403);
        }

        $idModul = isset($d['id_modul']) ? (int) $d['id_modul'] : null;
        $idKeterampilan = isset($d['id_keterampilan']) ? (int) $d['id_keterampilan'] : null;
        $namaAktivitas = null;

        if ($idModul) {
            $modul = DB::table('modul_ajar as m')
                ->leftJoin('keterampilan as k', 'k.id_keterampilan', '=', 'm.id_keterampilan')
                ->where('m.id_modul', $idModul)
                ->select('m.id_modul', 'm.id_keterampilan', 'm.judul_modul', 'k.nama_keterampilan')
                ->first();
            if (! $modul) {
                return $this->fail('Modul ajar tidak ditemukan', 422);
            }
            $idKeterampilan = (int) $modul->id_keterampilan;
            $namaAktivitas = $modul->judul_modul;
        }

        if (! $idKeterampilan) {
            return $this->fail("Field 'id_modul' atau 'id_keterampilan' wajib diisi", 422);
        }
        if (! $namaAktivitas) {
            $namaAktivitas = DB::table('keterampilan')->where('id_keterampilan', $idKeterampilan)->value('nama_keterampilan');
        }

        $duplicate = DB::table('log_aktivitas')
            ->where('id_siswa', (int) $d['id_siswa'])
            ->where('id_keterampilan', $idKeterampilan)
            ->exists();
        if ($duplicate) {
            return $this->fail('Aktivitas "' . ($namaAktivitas ?? 'ini') . '" sudah pernah diinput untuk siswa ini. Silakan edit log yang sudah ada.', 409);
        }

        $id = DB::transaction(function () use ($d, $idGuru, $idKeterampilan, $idModul) {
            $id = DB::table('log_aktivitas')->insertGetId([
                'id_siswa'        => (int) $d['id_siswa'],
                'id_guru'         => $idGuru,
                'id_keterampilan' => $idKeterampilan,
                'id_modul'        => $idModul,
                'level_tercapai'  => $d['level_tercapai'],
                'kesiapan_kerja'  => $d['kesiapan_kerja'] ?? 'belum_siap',
                'catatan_guru'    => $d['catatan_guru'] ?? null,
                'tanggal_sesi'    => $d['tanggal_sesi'],
                'status_validasi' => 'tervalidasi',
                'created_at'      => now(),
            ], 'id_log');

            DB::table('validasi_kompetensi')->insert([
                'id_log'           => $id,
                'id_validator'     => $idGuru,
                'keputusan'        => 'disetujui',
                'catatan_validasi' => 'Tervalidasi otomatis saat input log aktivitas',
                'nilai_rubrik'     => null,
                'tanggal_validasi' => now(),
            ]);

            return $id;
        });

        return $this->ok(['id_log' => $id], 'Log aktivitas berhasil disimpan');
    }

    public function logUpdate(Request $request, int $id)
    {
        $d = $request->validate([
            'level_tercapai' => ['sometimes', 'required', 'in:belum,dasar,mahir,ahli'],
            'kesiapan_kerja' => ['nullable', 'in:belum_siap,cukup_siap,siap'],
            'tanggal_sesi'   => ['sometimes', 'required', 'date'],
            'catatan_guru'   => ['nullable', 'string'],
        ]);

        $idGuru = (int) $request->user()->id_user;
        $log = DB::table('log_aktivitas')->where('id_log', $id)->first();
        if (! $log || (int) $log->id_guru !== $idGuru) {
            return $this->fail('Log aktivitas tidak ditemukan', 404);
        }

        $update = [];
        foreach (['level_tercapai', 'kesiapan_kerja', 'tanggal_sesi', 'catatan_guru'] as $f) {
            if ($request->exists($f)) {
                $update[$f] = $d[$f] ?? null;
            }
        }
        if (empty($update)) {
            return $this->fail('Tidak ada data yang diperbarui', 422);
        }

        $update['status_validasi'] = 'tervalidasi';

        DB::transaction(function () use ($id, $update, $idGuru) {
            DB::table('log_aktivitas')->where('id_log', $id)->update($update);

            $existing = DB::table('validasi_kompetensi')->where('id_log', $id)->first();
            if ($existing) {
                if ($existing->keputusan !== 'disetujui') {
                    DB::table('validasi_kompetensi')->where('id_validasi', $existing->id_validasi)
                        ->update(['keputusan' => 'disetujui']);
                }
            } else {
                DB::table('validasi_kompetensi')->insert([
                    'id_log'           => $id,
                    'id_validator'     => $idGuru,
                    'keputusan'        => 'disetujui',
                    'catatan_validasi' => 'Tervalidasi otomatis saat edit log aktivitas',
                    'nilai_rubrik'     => null,
                    'tanggal_validasi' => now(),
                ]);
            }
        });

        return $this->ok(['id_log' => $id], 'Log aktivitas berhasil diperbarui');
    }

    public function mediaStore(Request $request)
    {
        $d = $request->validate([
            'id_log'    => ['required', 'integer'],
            'tipe_file' => ['required', 'in:foto,video'],
            'caption'   => ['nullable', 'string'],
        ]);

        $idGuru = (int) $request->user()->id_user;
        $log = DB::table('log_aktivitas')->where('id_log', (int) $d['id_log'])->first();
        if (! $log || (int) $log->id_guru !== $idGuru) {
            return $this->fail('Log tidak ditemukan', 404);
        }

        $pathFile = null;

        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm', 'max:10240'],
            ]);
            $stored = $request->file('file')->store('media', 'public');
            $pathFile = Storage::disk('public')->url($stored);
        } else {
            $pathInput = $request->input('path_file');
            if (! $pathInput) {
                return $this->fail("Field 'path_file' wajib", 422);
            }

            if (str_starts_with($pathInput, 'data:')) {
                if (! preg_match('~^data:(image|video)/([a-zA-Z0-9.+-]+);base64,(.+)$~s', $pathInput, $m)) {
                    return $this->fail('Format data base64 tidak valid', 422);
                }
                $binary = base64_decode($m[3], true);
                if ($binary === false) {
                    return $this->fail('Data base64 tidak valid', 422);
                }
                if (strlen($binary) > 10 * 1024 * 1024) {
                    return $this->fail('Ukuran file maksimal 10MB', 422);
                }
                $mime = strtolower($m[2]);
                $ext = match ($mime) {
                    'jpeg', 'jpg' => 'jpg',
                    'png' => 'png',
                    'webp' => 'webp',
                    'gif' => 'gif',
                    'mp4' => 'mp4',
                    'webm' => 'webm',
                    'quicktime' => 'mov',
                    default => $mime,
                };
                $stored = 'media/' . Str::uuid() . '.' . $ext;
                Storage::disk('public')->put($stored, $binary);
                $pathFile = Storage::disk('public')->url($stored);
            } else {
                $pathFile = $pathInput;
            }
        }

        $idMedia = DB::table('media_log')->insertGetId([
            'id_log'      => (int) $d['id_log'],
            'tipe_file'   => $d['tipe_file'],
            'path_file'   => $pathFile,
            'caption'     => $d['caption'] ?? null,
            'uploaded_at' => now(),
        ], 'id_media');

        return $this->ok(['id_media' => $idMedia], 'Media tersimpan');
    }

    public function heatmap(Request $request)
    {
        $idGuru = (int) $request->user()->id_user;
        $rows = DB::table('log_aktivitas as l')
            ->join('siswa_abk as s', 's.id_siswa', '=', 'l.id_siswa')
            ->join('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->join('guru_siswa as gs', 'gs.id_siswa', '=', 'l.id_siswa')
            ->where('gs.id_guru', $idGuru)
            ->where('gs.is_aktif', 1)
            ->groupBy('l.id_siswa', 'l.id_keterampilan')
            ->select(
                'l.id_siswa',
                DB::raw('MAX(s.nama_lengkap) as nama_siswa'),
                'l.id_keterampilan',
                DB::raw('MAX(k.nama_keterampilan) as nama_keterampilan'),
                DB::raw("(CASE
                    WHEN MAX(CASE l.level_tercapai WHEN 'ahli' THEN 4 WHEN 'mahir' THEN 3 WHEN 'dasar' THEN 2 WHEN 'belum' THEN 1 ELSE 0 END) = 4 THEN 'ahli'
                    WHEN MAX(CASE l.level_tercapai WHEN 'ahli' THEN 4 WHEN 'mahir' THEN 3 WHEN 'dasar' THEN 2 WHEN 'belum' THEN 1 ELSE 0 END) = 3 THEN 'mahir'
                    WHEN MAX(CASE l.level_tercapai WHEN 'ahli' THEN 4 WHEN 'mahir' THEN 3 WHEN 'dasar' THEN 2 WHEN 'belum' THEN 1 ELSE 0 END) = 2 THEN 'dasar'
                    ELSE 'belum'
                END) as level_max"),
                DB::raw('COUNT(l.id_log) as jumlah_sesi')
            )
            ->get();

        return $this->ok($rows);
    }

    public function modulIndex(Request $request)
    {
        $filter = array_filter([
            'id_keterampilan' => $request->query('id_keterampilan'),
            'tingkat'         => $request->query('tingkat'),
        ]);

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

    private function syncLangkah(int $idModul, array $langkah): void
    {
        $oldIds = DB::table('langkah_modul')->where('id_modul', $idModul)->pluck('id_langkah')->all();
        if ($oldIds) {
            DB::table('log_latihan_rumah')->whereIn('id_langkah', $oldIds)->delete();
        }
        DB::table('langkah_modul')->where('id_modul', $idModul)->delete();

        foreach (array_values($langkah) as $i => $step) {
            DB::table('langkah_modul')->insert([
                'id_modul'      => $idModul,
                'urutan'        => $i + 1,
                'judul_langkah' => $step['judul_langkah'],
                'deskripsi'     => $step['deskripsi'] ?? null,
                'video_url'     => $step['video_url'] ?? null,
                'tip_guru'      => $step['tip_guru'] ?? null,
            ]);
        }
    }

    public function modulStore(Request $request)
    {
        $d = $request->validate([
            'id_keterampilan'    => ['required', 'integer', 'exists:keterampilan,id_keterampilan'],
            'judul_modul'        => ['required', 'string', 'max:200'],
            'tingkat_kesulitan'  => ['required', 'in:dasar,menengah,lanjut'],
            'deskripsi'          => ['nullable', 'string'],
            'relevansi_industri' => ['nullable', 'string', 'max:255'],
            'status'             => ['nullable', 'in:aktif,nonaktif'],
            'langkah'            => ['nullable', 'array'],
            'langkah.*.judul_langkah' => ['required_with:langkah', 'string', 'max:200'],
            'langkah.*.deskripsi'     => ['nullable', 'string'],
            'langkah.*.video_url'     => ['nullable', 'string', 'max:255'],
            'langkah.*.tip_guru'      => ['nullable', 'string'],
        ]);

        $idModul = DB::transaction(function () use ($d, $request) {
            $id = DB::table('modul_ajar')->insertGetId([
                'id_keterampilan'    => (int) $d['id_keterampilan'],
                'judul_modul'        => $d['judul_modul'],
                'tingkat_kesulitan'  => $d['tingkat_kesulitan'],
                'deskripsi'          => $d['deskripsi'] ?? null,
                'relevansi_industri' => $d['relevansi_industri'] ?? null,
                'status'             => $d['status'] ?? 'aktif',
                'created_at'         => now(),
            ], 'id_modul');

            if ($request->has('langkah') && is_array($d['langkah'] ?? null)) {
                $this->syncLangkah($id, $d['langkah']);
            }

            return $id;
        });

        return $this->ok(['id_modul' => $idModul], 'Modul ajar berhasil ditambahkan');
    }

    public function modulUpdate(Request $request, int $id)
    {
        if (! DB::table('modul_ajar')->where('id_modul', $id)->exists()) {
            return $this->fail('Modul tidak ditemukan', 404);
        }

        $d = $request->validate([
            'id_keterampilan'    => ['sometimes', 'required', 'integer', 'exists:keterampilan,id_keterampilan'],
            'judul_modul'        => ['sometimes', 'required', 'string', 'max:200'],
            'tingkat_kesulitan'  => ['sometimes', 'required', 'in:dasar,menengah,lanjut'],
            'deskripsi'          => ['nullable', 'string'],
            'relevansi_industri' => ['nullable', 'string', 'max:255'],
            'status'             => ['nullable', 'in:aktif,nonaktif'],
            'langkah'            => ['nullable', 'array'],
            'langkah.*.judul_langkah' => ['required_with:langkah', 'string', 'max:200'],
            'langkah.*.deskripsi'     => ['nullable', 'string'],
            'langkah.*.video_url'     => ['nullable', 'string', 'max:255'],
            'langkah.*.tip_guru'      => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $d, $id) {
            $update = [];
            foreach (['id_keterampilan', 'judul_modul', 'tingkat_kesulitan', 'deskripsi', 'relevansi_industri', 'status'] as $f) {
                if ($request->exists($f)) {
                    $update[$f] = $d[$f] ?? null;
                }
            }
            if ($update) {
                DB::table('modul_ajar')->where('id_modul', $id)->update($update);
            }
            if ($request->has('langkah') && is_array($d['langkah'] ?? null)) {
                $this->syncLangkah($id, $d['langkah']);
            }
        });

        return $this->ok([], 'Modul ajar berhasil diperbarui');
    }

    public function modulDestroy(int $id)
    {
        $modul = DB::table('modul_ajar')->where('id_modul', $id)->first();
        if (! $modul) {
            return $this->fail('Modul tidak ditemukan', 404);
        }

        DB::transaction(function () use ($id) {
            $langkahIds = DB::table('langkah_modul')->where('id_modul', $id)->pluck('id_langkah')->all();
            if ($langkahIds) {
                DB::table('log_latihan_rumah')->whereIn('id_langkah', $langkahIds)->delete();
            }
            DB::table('modul_ajar')->where('id_modul', $id)->delete();
        });

        return $this->ok([], 'Modul ajar berhasil dihapus');
    }

    public function modulOrtuIndex(Request $request)
    {
        $idGuru = (int) $request->user()->id_user;
        $q = DB::table('modul_ortu as mo')
            ->select(
                'mo.*', 's.nama_lengkap as nama_siswa', 'sk.nama_sekolah',
                'm.judul_modul as modul_referensi', 'u.nama_lengkap as nama_guru'
            )
            ->join('siswa_abk as s', 's.id_siswa', '=', 'mo.id_siswa')
            ->leftJoin('sekolah as sk', 'sk.id_sekolah', '=', 's.id_sekolah')
            ->leftJoin('modul_ajar as m', 'm.id_modul', '=', 'mo.id_modul')
            ->join('users as u', 'u.id_user', '=', 'mo.id_guru')
            ->whereExists(function ($sub) use ($idGuru) {
                $sub->select(DB::raw(1))
                    ->from('guru_siswa as gs')
                    ->whereColumn('gs.id_siswa', 'mo.id_siswa')
                    ->where('gs.id_guru', $idGuru);
            });

        if ($idSiswa = $request->query('id_siswa')) {
            if (! $this->findForGuru((int) $idSiswa, $idGuru)) {
                return $this->fail('Siswa tidak ditemukan atau bukan siswa Anda', 403);
            }
            $q->where('mo.id_siswa', (int) $idSiswa);
        }

        return $this->ok($q->orderByDesc('mo.created_at')->get());
    }

    public function modulOrtuStore(Request $request)
    {
        $d = $request->validate([
            'id_siswa'  => ['required', 'integer', 'exists:siswa_abk,id_siswa'],
            'id_modul'  => ['nullable', 'integer', 'exists:modul_ajar,id_modul'],
            'judul'     => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'tugas'     => ['nullable', 'string'],
            'deadline'  => ['nullable', 'date'],
            'status'    => ['nullable', 'in:aktif,selesai,dibatalkan'],
        ]);

        $idGuru = (int) $request->user()->id_user;
        if (! $this->findForGuru((int) $d['id_siswa'], $idGuru)) {
            return $this->fail('Siswa tidak ditemukan atau bukan siswa Anda', 403);
        }

        $id = DB::table('modul_ortu')->insertGetId([
            'id_siswa'  => (int) $d['id_siswa'],
            'id_guru'   => $idGuru,
            'id_modul'  => isset($d['id_modul']) ? (int) $d['id_modul'] : null,
            'judul'     => $d['judul'],
            'deskripsi' => $d['deskripsi'] ?? null,
            'tugas'     => $d['tugas'] ?? null,
            'deadline'  => $d['deadline'] ?? null,
            'status'    => $d['status'] ?? 'aktif',
            'created_at'=> now(),
            'updated_at'=> now(),
        ], 'id_modul_ortu');

        return $this->ok(['id_modul_ortu' => $id], 'Modul ajar orang tua berhasil ditambahkan');
    }

    public function modulOrtuUpdate(Request $request, int $id)
    {
        $idGuru = (int) $request->user()->id_user;
        $row = DB::table('modul_ortu')->where('id_modul_ortu', $id)->where('id_guru', $idGuru)->first();
        if (! $row) {
            return $this->fail('Modul ajar orang tua tidak ditemukan', 404);
        }

        $d = $request->validate([
            'id_siswa'  => ['sometimes', 'required', 'integer', 'exists:siswa_abk,id_siswa'],
            'id_modul'  => ['nullable', 'integer', 'exists:modul_ajar,id_modul'],
            'judul'     => ['sometimes', 'required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'tugas'     => ['nullable', 'string'],
            'deadline'  => ['nullable', 'date'],
            'status'    => ['nullable', 'in:aktif,selesai,dibatalkan'],
        ]);

        if (isset($d['id_siswa']) && ! $this->findForGuru((int) $d['id_siswa'], $idGuru)) {
            return $this->fail('Siswa tidak ditemukan atau bukan siswa Anda', 403);
        }

        $update = [];
        foreach (['id_siswa', 'id_modul', 'judul', 'deskripsi', 'tugas', 'deadline', 'status'] as $f) {
            if ($request->exists($f)) {
                $update[$f] = $d[$f] ?? null;
            }
        }
        $update['updated_at'] = now();

        DB::table('modul_ortu')->where('id_modul_ortu', $id)->update($update);

        return $this->ok([], 'Modul ajar orang tua berhasil diperbarui');
    }

    public function modulOrtuDestroy(Request $request, int $id)
    {
        $idGuru = (int) $request->user()->id_user;
        $row = DB::table('modul_ortu')->where('id_modul_ortu', $id)->where('id_guru', $idGuru)->first();
        if (! $row) {
            return $this->fail('Modul ajar orang tua tidak ditemukan', 404);
        }

        DB::table('modul_ortu')->where('id_modul_ortu', $id)->delete();

        return $this->ok([], 'Modul ajar orang tua berhasil dihapus');
    }

    public function keterampilan()
    {
        return $this->ok(
            DB::table('keterampilan')->where('status', 'aktif')->orderBy('kategori')->orderBy('nama_keterampilan')->get()
        );
    }
}
