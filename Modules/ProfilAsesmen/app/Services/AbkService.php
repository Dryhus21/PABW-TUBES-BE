<?php

namespace Modules\ProfilAsesmen\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Core\Models\Abk;
use Modules\Core\Models\AntrianNotifikasi;
use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\Notifikasi;
use Modules\Core\Models\Portofolio;
use Modules\Core\Models\User;

class AbkService
{
    public function daftar(User $user, ?string $cari, ?string $status, int $perPage): LengthAwarePaginator
    {
        $query = Abk::query()->with(['sekolah', 'guru', 'orangTua']);

        match ($user->role) {
            'guru'      => $query->where('id_sekolah', $user->id_sekolah),
            'orang_tua' => $query->where('id_orang_tua', $user->id_pengguna),
            'dinas'     => $query->whereHas('persetujuan', fn ($q) => $q->where('status', 'disetujui')),
        };

        if ($cari) {
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$cari}%")->orWhere('nisn', 'like', "%{$cari}%"));
        }

        if ($status) {
            $query->where('status_profil', $status);
        }

        // Batas per halaman: 1 sampai 100.
        $perPage = min(max($perPage, 1), 100);

        return $query->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Abk $abk) => $this->data($abk));
    }

    // Mengembalikan null bila ABK tidak ada atau tidak boleh dilihat (controller menjawab 404).
    public function detail(User $user, int $id): ?array
    {
        $abk = Abk::with(['sekolah', 'guru', 'orangTua'])->find($id);

        if (! $abk || Gate::forUser($user)->denies('view', $abk)) {
            return null;
        }

        return $this->data($abk);
    }

    public function simpan(User $guru, array $input): array
    {
        [$abk, $orangTua, $baru] = DB::transaction(function () use ($guru, $input) {
            $orangTua = User::where('email', $input['email_orang_tua'])->first();
            $baru = ! $orangTua;

            if ($baru) {
                // Akun belum aktif sampai orang tua memakai token undangan.
                $orangTua = User::create([
                    'username'          => $this->usernameUnik($input['email_orang_tua']),
                    'email'             => $input['email_orang_tua'],
                    'password'          => Str::random(32),
                    'nama'              => $input['nama_orang_tua'],
                    'role'              => 'orang_tua',
                    'status_akun'       => 'terdaftar',
                    'status_verifikasi' => 'belum',
                    'token_aktivasi'    => Str::random(40),
                ]);
            }

            $abk = Abk::create(array_merge(
                collect($input)->except(['email_orang_tua', 'nama_orang_tua'])->all(),
                [
                    'status_profil' => 'draft',
                    'id_sekolah'    => $guru->id_sekolah,
                    'id_guru'       => $guru->id_pengguna,
                    'id_orang_tua'  => $orangTua->id_pengguna,
                ]
            ));

            Portofolio::create(['id_abk' => $abk->id_abk]);
            $this->catat($guru, "Tambah ABK #{$abk->id_abk}");

            return [$abk, $orangTua, $baru];
        });

        $this->beriTahuOrangTua($orangTua, $abk, $baru);

        return $this->data($abk->load(['sekolah', 'guru', 'orangTua']));
    }

    // Mengembalikan null bila bukan guru pendampingnya (controller menjawab 404).
    public function ubah(User $user, int $id, array $input): ?array
    {
        $abk = Abk::find($id);

        if (! $abk || Gate::forUser($user)->denies('update', $abk)) {
            return null;
        }

        $abk->update($input);
        $this->catat($user, "Ubah ABK #{$abk->id_abk}");

        return $this->data($abk->load(['sekolah', 'guru', 'orangTua']));
    }

    // Mengembalikan null (bukan pendamping), false (urutan status salah), atau data ABK.
    public function ubahStatus(User $user, int $id, string $status): array|false|null
    {
        $abk = Abk::find($id);

        if (! $abk || Gate::forUser($user)->denies('update', $abk)) {
            return null;
        }

        // Urutan yang diizinkan: draft -> aktif -> nonaktif.
        $lanjutan = ['draft' => 'aktif', 'aktif' => 'nonaktif'];

        if (($lanjutan[$abk->status_profil] ?? null) !== $status) {
            return false;
        }

        $abk->update(['status_profil' => $status]);
        $this->catat($user, "Ubah status ABK #{$abk->id_abk} menjadi {$status}");

        if ($abk->id_orang_tua) {
            Notifikasi::create([
                'id_pengguna' => $abk->id_orang_tua,
                'judul'       => 'Status profil berubah',
                'pesan'       => "Status profil {$abk->nama} sekarang {$status}.",
                'jenis'       => 'profil',
            ]);
        }

        return $this->data($abk->load(['sekolah', 'guru', 'orangTua']));
    }

    public function simpanDokumen(User $user, int $id, UploadedFile $dokumen): ?array
    {
        $abk = Abk::find($id);

        if (! $abk || Gate::forUser($user)->denies('update', $abk)) {
            return null;
        }

        // Disimpan di penyimpanan privat karena berisi data siswa.
        $abk->update(['dokumen_pendukung' => $dokumen->store('dokumen-abk', 'local')]);
        $this->catat($user, "Unggah dokumen ABK #{$abk->id_abk}");

        return $this->data($abk->load(['sekolah', 'guru', 'orangTua']));
    }

    public function emailSudahDipakaiPeranLain(string $email): bool
    {
        return User::where('email', $email)->where('role', '!=', 'orang_tua')->exists();
    }

    private function beriTahuOrangTua(User $orangTua, Abk $abk, bool $baru): void
    {
        $judul = $baru ? 'Undangan akun InkluSkill' : 'Data anak ditambahkan';
        $pesan = "{$abk->nama} sudah didaftarkan oleh sekolah.";

        $notifikasi = Notifikasi::create([
            'id_pengguna' => $orangTua->id_pengguna,
            'judul'       => $judul,
            'pesan'       => $pesan,
            'jenis'       => $baru ? 'undangan' : 'profil',
            'kanal'       => $baru ? 'email' : 'aplikasi',
        ]);

        if (! $baru) {
            return;
        }

        $frontend = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/');
        $tautan = $frontend . '/aktivasi?token=' . $orangTua->token_aktivasi;

        try {
            Mail::raw("{$pesan} Aktifkan akunmu di: {$tautan}", function ($m) use ($orangTua, $judul) {
                $m->to($orangTua->email)->subject($judul);
            });
        } catch (\Throwable $e) {
            report($e);
            AntrianNotifikasi::create([
                'id_notifikasi'    => $notifikasi->id_notifikasi,
                'jumlah_percobaan' => 1,
                'status'           => 'gagal',
            ]);
        }
    }

    private function usernameUnik(string $email): string
    {
        $dasar = Str::limit(Str::before($email, '@'), 40, '');
        $username = $dasar;

        while (User::where('username', $username)->exists()) {
            $username = $dasar . random_int(100, 99999);
        }

        return $username;
    }

    private function catat(User $user, string $aktivitas): void
    {
        LogAktivitas::create([
            'id_pengguna' => $user->id_pengguna,
            'jenis'       => 'profil_abk',
            'aktivitas'   => $aktivitas,
            'hasil'       => 'berhasil',
            'waktu'       => now(),
        ]);
    }

    private function data(Abk $abk): array
    {
        return [
            'id_abk'              => (int) $abk->id_abk,
            'nisn'                => $abk->nisn,
            'nama'                => $abk->nama,
            'tgl_lahir'           => $abk->tgl_lahir?->format('Y-m-d'),
            'kategori_kebutuhan'  => $abk->kategori_kebutuhan,
            'minat'               => $abk->minat,
            'kemampuan_awal'      => $abk->kemampuan_awal,
            'kebutuhan_akomodasi' => $abk->kebutuhan_akomodasi,
            'dokumen_pendukung'   => $abk->dokumen_pendukung,
            'status_profil'       => $abk->status_profil,
            'id_sekolah'          => (int) $abk->id_sekolah,
            'nama_sekolah'        => $abk->sekolah?->nama_sekolah,
            'id_guru'             => (int) $abk->id_guru,
            'nama_guru'           => $abk->guru?->nama,
            'id_orang_tua'        => $abk->id_orang_tua ? (int) $abk->id_orang_tua : null,
            'nama_orang_tua'      => $abk->orangTua?->nama,
        ];
    }
}
