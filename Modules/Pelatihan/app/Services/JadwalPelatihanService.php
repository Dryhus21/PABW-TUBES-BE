<?php

namespace Modules\Pelatihan\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Abk;
use Modules\Core\Models\HasilPelatihan;
use Modules\Core\Models\JadwalPelatihan;
use Modules\Core\Models\ModulPelatihan;
use Modules\Core\Models\User;
use Modules\Pelatihan\Exceptions\PelatihanException;

/**
 * UC-13: jadwal pelatihan tatap muka dan hasilnya.
 * Status jadwal: dijadwalkan -> terlaksana (hasil pertama disimpan) -> selesai (hasil final).
 * Status hasil: draft -> final. Hasil final tidak bisa diubah lagi.
 */
class JadwalPelatihanService
{
    public function __construct(private Pencatat $pencatat, private AksesAbk $akses) {}

    private function terlihat(User $user): Builder
    {
        return match ($user->role) {
            'guru' => JadwalPelatihan::where('id_guru', $user->id_pengguna),
            'dinas' => JadwalPelatihan::query(),
            'orang_tua' => JadwalPelatihan::whereHas('hasil', fn ($h) => $h->whereIn('id_abk', $this->akses->idAnak($user))),
            default => JadwalPelatihan::whereRaw('1 = 0'),
        };
    }

    public function daftar(User $user, array $q, int $perPage)
    {
        $query = $this->terlihat($user)
            ->with('modul:id_modul,judul,kompetensi,level', 'guru:id_pengguna,nama')
            ->withCount('hasil as jumlah_peserta')
            ->when($q['dari'] ?? null, fn ($w, $d) => $w->whereDate('tanggal', '>=', $d))
            ->when($q['sampai'] ?? null, fn ($w, $s) => $w->whereDate('tanggal', '<=', $s))
            ->when($q['status'] ?? null, fn ($w, $s) => $w->where('status', $s))
            ->orderByDesc('tanggal');

        if ($user->role === 'orang_tua') {
            // Orang tua hanya melihat hasil anaknya sendiri
            $query->with(['hasil' => fn ($h) => $h->whereIn('id_abk', $this->akses->idAnak($user))->with('abk:id_abk,nama')]);
        }

        return $query->paginate($perPage);
    }

    /** Jadwal yang boleh dikelola pengguna (guru pemilik atau Disnaker), atau 404. */
    private function kelola(int $id, User $user): JadwalPelatihan
    {
        $jadwal = JadwalPelatihan::where('id_jadwal', $id)
            ->when($user->role === 'guru', fn ($q) => $q->where('id_guru', $user->id_pengguna))
            ->first();
        if (! $jadwal) {
            throw PelatihanException::tidakDitemukan('Jadwal pelatihan tidak ditemukan');
        }

        return $jadwal;
    }

    /** Pastikan semua peserta boleh diikutkan oleh pengguna ini. */
    private function cekPeserta(array $idAbk, User $user): void
    {
        $valid = $this->akses->batasi(Abk::query(), $user)
            ->whereIn('id_abk', $idAbk)->where('status_profil', '!=', 'nonaktif')->pluck('id_abk')->all();
        $salah = array_values(array_diff($idAbk, $valid));
        if ($salah) {
            throw PelatihanException::tidakValid('Sebagian peserta tidak ditemukan atau tidak aktif.', ['id_abk' => ['ABK tidak valid: '.implode(', ', $salah)]]);
        }
    }

    public function simpan(array $data, User $user): JadwalPelatihan
    {
        $modul = ModulPelatihan::find($data['id_modul']);
        if (! $modul || $modul->status !== 'diterbitkan') {
            throw PelatihanException::tidakValid('Modul harus sudah diterbitkan sebelum dijadwalkan.', ['id_modul' => ['Modul belum diterbitkan.']]);
        }

        $idGuru = $user->role === 'guru' ? $user->id_pengguna : (int) $data['id_guru'];
        if ($user->role === 'dinas' && ! User::where('id_pengguna', $idGuru)->where('role', 'guru')->where('status_akun', 'aktif')->exists()) {
            throw PelatihanException::tidakValid('Guru pelaksana tidak valid.', ['id_guru' => ['Guru tidak ditemukan atau tidak aktif.']]);
        }

        $peserta = array_values(array_unique(array_map('intval', $data['id_abk'])));
        $this->cekPeserta($peserta, $user);

        return DB::transaction(function () use ($data, $user, $modul, $idGuru, $peserta) {
            $jadwal = JadwalPelatihan::create([
                'id_modul' => $modul->id_modul,
                'id_guru' => $idGuru,
                'tanggal' => $data['tanggal'],
                'lokasi' => $data['lokasi'],
                'status' => 'dijadwalkan',
            ]);
            foreach ($peserta as $idAbk) {
                HasilPelatihan::create(['id_jadwal' => $jadwal->id_jadwal, 'id_abk' => $idAbk, 'status' => 'draft']);
            }
            $this->pencatat->log($user->id_pengguna, "Menjadwalkan modul #{$modul->id_modul} pada {$data['tanggal']} (jadwal #{$jadwal->id_jadwal}, ".count($peserta).' peserta)');

            return $jadwal->load('modul:id_modul,judul', 'hasil.abk:id_abk,nama');
        });
    }

    public function ubah(int $id, array $data, User $user): JadwalPelatihan
    {
        $jadwal = $this->kelola($id, $user);
        if ($jadwal->status !== 'dijadwalkan') {
            throw PelatihanException::bentrok('Jadwal hanya bisa diubah selama berstatus dijadwalkan.');
        }

        return DB::transaction(function () use ($jadwal, $data, $user) {
            $jadwal->update(collect($data)->only(['tanggal', 'lokasi'])->all());

            if (isset($data['id_abk'])) {
                $baru = array_values(array_unique(array_map('intval', $data['id_abk'])));
                $this->cekPeserta($baru, $user);
                $lama = $jadwal->hasil()->pluck('id_abk')->all();
                // Selama dijadwalkan, semua hasil masih kosong, jadi aman dihapus
                $jadwal->hasil()->whereIn('id_abk', array_diff($lama, $baru))->delete();
                foreach (array_diff($baru, $lama) as $idAbk) {
                    HasilPelatihan::create(['id_jadwal' => $jadwal->id_jadwal, 'id_abk' => $idAbk, 'status' => 'draft']);
                }
            }

            $this->pencatat->log($user->id_pengguna, "Mengubah jadwal pelatihan #{$jadwal->id_jadwal}");

            return $jadwal->fresh()->load('modul:id_modul,judul', 'hasil.abk:id_abk,nama');
        });
    }

    public function peserta(int $id, User $user): JadwalPelatihan
    {
        return $this->kelola($id, $user)->load(
            'modul:id_modul,judul,kompetensi,rubrik',
            'hasil.abk:id_abk,nama,nisn,kategori_kebutuhan,kebutuhan_akomodasi',
        );
    }

    public function simpanHasil(int $id, array $data, User $user): JadwalPelatihan
    {
        $jadwal = $this->kelola($id, $user);
        if ($jadwal->status === 'selesai') {
            throw PelatihanException::bentrok('Hasil pelatihan ini sudah final dan tidak bisa diubah.');
        }

        $hasilPeserta = $jadwal->hasil()->get()->keyBy('id_abk');
        $bukanPeserta = collect($data['hasil'])->pluck('id_abk')->map(fn ($v) => (int) $v)->diff($hasilPeserta->keys())->values();
        if ($bukanPeserta->isNotEmpty()) {
            throw PelatihanException::tidakValid('Sebagian ABK bukan peserta jadwal ini.', ['hasil' => ['Bukan peserta: '.$bukanPeserta->implode(', ')]]);
        }

        $final = ! filter_var($data['simpan_sebagai_draft'] ?? true, FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($jadwal, $data, $hasilPeserta, $final, $user) {
            foreach ($data['hasil'] as $baris) {
                $hasil = $hasilPeserta[(int) $baris['id_abk']];
                if ($hasil->status === 'final') {
                    throw PelatihanException::bentrok('Hasil yang sudah final tidak bisa diubah lagi.');
                }
                $hasil->update(collect($baris)->only(['kehadiran', 'nilai_praktik', 'catatan'])->all());
            }

            if ($jadwal->status === 'dijadwalkan') {
                $jadwal->update(['status' => 'terlaksana']);
                $this->pencatat->log($user->id_pengguna, "Jadwal pelatihan #{$jadwal->id_jadwal} terlaksana");
            }

            if ($final) {
                $jadwal->hasil()->update(['status' => 'final']);
                $jadwal->update(['status' => 'selesai']);
                $this->pencatat->log($user->id_pengguna, "Memfinalkan hasil jadwal pelatihan #{$jadwal->id_jadwal}");

                $judul = $jadwal->modul?->judul ?? 'pelatihan';
                foreach ($jadwal->hasil()->with('abk:id_abk,nama,id_orang_tua')->get() as $hasil) {
                    $this->pencatat->notifikasi(
                        $hasil->abk?->id_orang_tua,
                        'Hasil pelatihan tersedia',
                        "Hasil pelatihan {$judul} untuk {$hasil->abk?->nama} sudah bisa dilihat.",
                        '/orangtua/pelatihan',
                    );
                }
            }
        });

        return $this->peserta($id, $user);
    }

    public function unggahDokumentasi(int $idHasil, UploadedFile $berkas, User $user): HasilPelatihan
    {
        $hasil = HasilPelatihan::with('jadwal')->find($idHasil);
        if (! $hasil || ($user->role === 'guru' && $hasil->jadwal?->id_guru !== $user->id_pengguna)) {
            throw PelatihanException::tidakDitemukan('Hasil pelatihan tidak ditemukan');
        }
        if ($hasil->status === 'final') {
            throw PelatihanException::bentrok('Hasil yang sudah final tidak bisa diubah lagi.');
        }

        $hasil->update(['file_dokumentasi' => $berkas->store('pelatihan/dokumentasi', 'public')]);

        return $hasil->fresh();
    }
}
