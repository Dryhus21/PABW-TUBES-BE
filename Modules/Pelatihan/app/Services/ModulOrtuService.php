<?php

namespace Modules\Pelatihan\Services;

use Illuminate\Http\UploadedFile;
use Modules\Core\Models\LogLatihanRumah;
use Modules\Core\Models\ModulOrtu;
use Modules\Core\Models\ModulPelatihan;
use Modules\Core\Models\User;
use Modules\Pelatihan\Exceptions\PelatihanException;

/**
 * UC-14: panduan latihan di rumah (jalur kemandirian) dari guru untuk orang tua.
 * Status: aktif -> selesai / dibatalkan.
 */
class ModulOrtuService
{
    public function __construct(private Pencatat $pencatat, private AksesAbk $akses) {}

    public function simpan(int $idAbk, array $data, User $user): ModulOrtu
    {
        $abk = $this->akses->dampingan($idAbk, $user);

        if (! empty($data['id_modul']) && ! ModulPelatihan::where('id_modul', $data['id_modul'])->where('status', 'diterbitkan')->exists()) {
            throw PelatihanException::tidakValid('Modul acuan harus sudah diterbitkan.', ['id_modul' => ['Modul belum diterbitkan.']]);
        }

        $modulOrtu = ModulOrtu::create([
            'id_abk' => $abk->id_abk,
            'id_guru' => $user->id_pengguna,
            'id_modul' => $data['id_modul'] ?? null,
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'tugas' => $data['tugas'] ?? null,
            'deadline' => $data['deadline'] ?? null,
            'status' => 'aktif',
        ]);

        $this->pencatat->log($user->id_pengguna, "Memberi panduan latihan di rumah #{$modulOrtu->id_modul_ortu} untuk ABK #{$abk->id_abk}");
        $this->pencatat->notifikasi($abk->id_orang_tua, 'Panduan latihan di rumah', "{$user->nama} mengirim panduan latihan \"{$modulOrtu->judul}\" untuk {$abk->nama}.", '/orangtua/pelatihan');

        return $modulOrtu;
    }

    public function daftar(int $idAbk, User $user)
    {
        $abk = $this->akses->lihat($idAbk, $user);

        return ModulOrtu::where('id_abk', $abk->id_abk)
            ->with('guru:id_pengguna,nama', 'modul:id_modul,judul')
            ->withCount('logLatihan as jumlah_log')
            ->latest()
            ->get();
    }

    /** Panduan yang boleh dilihat pengguna, atau 404. */
    private function lihat(int $id, User $user): ModulOrtu
    {
        $modulOrtu = ModulOrtu::with('abk')->find($id);
        if (! $modulOrtu) {
            throw PelatihanException::tidakDitemukan('Panduan latihan tidak ditemukan');
        }
        $this->akses->lihat($modulOrtu->id_abk, $user); // 404 bila bukan siswanya / anaknya

        return $modulOrtu;
    }

    public function ubahStatus(int $id, string $status, User $user): ModulOrtu
    {
        $modulOrtu = ModulOrtu::where('id_modul_ortu', $id)->where('id_guru', $user->id_pengguna)->first();
        if (! $modulOrtu) {
            throw PelatihanException::tidakDitemukan('Panduan latihan tidak ditemukan');
        }
        if ($modulOrtu->status !== 'aktif') {
            throw PelatihanException::bentrok('Status panduan hanya bisa diubah selama masih aktif.');
        }

        $modulOrtu->update(['status' => $status]);
        $this->pencatat->log($user->id_pengguna, "Mengubah status panduan latihan #{$modulOrtu->id_modul_ortu} menjadi {$status}");

        return $modulOrtu->fresh();
    }

    public function simpanLog(int $id, array $data, ?UploadedFile $berkas, User $user): LogLatihanRumah
    {
        $modulOrtu = $this->lihat($id, $user);
        if ($modulOrtu->status !== 'aktif') {
            throw PelatihanException::bentrok('Panduan latihan ini sudah tidak aktif.');
        }

        $log = LogLatihanRumah::create([
            'id_modul_ortu' => $modulOrtu->id_modul_ortu,
            'id_abk' => $modulOrtu->id_abk,
            'id_orang_tua' => $user->id_pengguna,
            'path_file' => $berkas?->store('pelatihan/latihan-rumah', 'public'),
            'catatan' => $data['catatan'] ?? null,
        ]);

        $this->pencatat->notifikasi($modulOrtu->id_guru, 'Catatan latihan di rumah', "Orang tua {$modulOrtu->abk?->nama} menambahkan catatan untuk \"{$modulOrtu->judul}\".", '/guru/pelatihan');

        return $log;
    }

    public function daftarLog(int $id, User $user)
    {
        return $this->lihat($id, $user)->logLatihan()->with('orangTua:id_pengguna,nama')->latest()->get();
    }
}
