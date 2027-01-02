<?php

namespace Modules\PortofolioValidasi\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Abk;
use Modules\Core\Models\BuktiKompetensi;
use Modules\Core\Models\HasilPelatihan;
use Modules\Core\Models\PermintaanValidasi;
use Modules\Core\Models\Portofolio;
use Modules\Core\Models\User;
use Modules\PortofolioValidasi\Exceptions\PortofolioException;

/**
 * UC-06 dan UC-08: portofolio digital, unggah bukti, ajukan dan tarik validasi.
 * Status bukti: belum_diajukan -> menunggu_validasi -> terverifikasi / perlu_perbaikan /
 * perlu_unggah_ulang / ditolak. Bukti yang perlu perbaikan bisa diganti lalu diajukan ulang.
 */
class BuktiService
{
    /** Status bukti yang masih boleh diganti isinya atau diajukan. */
    private const BOLEH_DIUBAH = ['belum_diajukan', 'perlu_perbaikan', 'perlu_unggah_ulang'];

    public function __construct(private AksesPortofolio $akses, private BerkasBukti $berkas, private Pencatat $pencatat) {}

    private function tampil(BuktiKompetensi $bukti, bool $lengkap = true): array
    {
        $data = $bukti->toArray();
        $data['url_berkas'] = $lengkap ? $this->berkas->url($bukti) : null;
        if (! $lengkap) {
            unset($data['nama_file']);
        }

        return $data;
    }

    public function portofolio(int $idAbk, User $user): array
    {
        [$abk, $lengkap] = $this->akses->lihat($idAbk, $user);
        $portofolio = Portofolio::firstOrCreate(['id_abk' => $abk->id_abk]);

        $terverifikasi = BuktiKompetensi::with('keterampilan')
            ->where('id_portofolio', $portofolio->id_portofolio)->where('status_validasi', 'terverifikasi')
            ->latest('tgl_unggah')->get()
            ->groupBy('id_keterampilan')
            ->map(fn ($grup) => [
                'keterampilan' => $grup->first()->keterampilan?->only(['id_keterampilan', 'nama_keterampilan', 'kategori']),
                'jumlah_bukti' => $grup->count(),
                'bukti' => $lengkap ? $grup->map(fn ($b) => $this->tampil($b))->values() : [],
            ])->values();

        $riwayat = HasilPelatihan::with('jadwal.modul:id_modul,judul,kompetensi')
            ->where('id_abk', $abk->id_abk)->where('status', 'final')
            ->get()->sortByDesc(fn ($h) => $h->jadwal?->tanggal)->values()
            ->map(fn ($h) => [
                'id_hasil' => $h->id_hasil,
                'modul' => $h->jadwal?->modul?->judul,
                'kompetensi' => $h->jadwal?->modul?->kompetensi,
                'tanggal' => $h->jadwal?->tanggal?->toDateString(),
                'kehadiran' => $h->kehadiran,
                'nilai_praktik' => $lengkap ? $h->nilai_praktik : null,
            ]);

        return [
            'versi' => $lengkap ? 'lengkap' : 'ringkas',
            'abk' => $abk->only(['id_abk', 'nama', 'kategori_kebutuhan', 'minat', 'kemampuan_awal', 'kebutuhan_akomodasi']),
            'portofolio' => $portofolio->only(['id_portofolio', 'minat', 'kemampuan', 'lencana', 'riwayat_pelatihan']),
            'keterampilan_terverifikasi' => $terverifikasi,
            'riwayat_pelatihan' => $riwayat,
        ];
    }

    public function daftar(int $idAbk, array $filter, User $user)
    {
        [$abk, $lengkap] = $this->akses->lihat($idAbk, $user);

        return BuktiKompetensi::with('keterampilan:id_keterampilan,nama_keterampilan,kategori', 'permintaanValidasi')
            ->whereHas('portofolio', fn ($q) => $q->where('id_abk', $abk->id_abk))
            ->when($user->role === 'dinas', fn ($q) => $q->where('status_validasi', 'terverifikasi'))
            ->when($filter['id_keterampilan'] ?? null, fn ($q, $v) => $q->where('id_keterampilan', $v))
            ->when($filter['status_validasi'] ?? null, fn ($q, $v) => $q->where('status_validasi', $v))
            ->latest('tgl_unggah')->latest('id_bukti')
            ->get()
            ->map(fn ($b) => $this->tampil($b, $lengkap));
    }

    public function simpan(int $idAbk, array $data, ?UploadedFile $file, User $user): array
    {
        $abk = $this->akses->dampingan($idAbk, $user);

        $kolomBerkas = null;
        if (! empty($data['id_hasil_pelatihan'])) {
            $hasil = HasilPelatihan::where('id_hasil', $data['id_hasil_pelatihan'])->where('id_abk', $abk->id_abk)->first();
            if (! $hasil) {
                throw PortofolioException::tidakValid('Hasil pelatihan bukan milik ABK ini.', ['id_hasil_pelatihan' => ['Hasil pelatihan tidak ditemukan untuk ABK ini.']]);
            }
            if (! $file && $hasil->file_dokumentasi) {
                $kolomBerkas = $this->berkas->dariHasilPelatihan($hasil->file_dokumentasi);
            }
        }
        if ($file) {
            $kolomBerkas = $this->berkas->simpan($file);
        }
        if (! $kolomBerkas) {
            throw PortofolioException::tidakValid('Unggah berkas bukti, atau pilih hasil pelatihan yang sudah punya dokumentasi.', ['berkas' => ['Berkas bukti wajib diisi.']]);
        }

        $portofolio = Portofolio::firstOrCreate(['id_abk' => $abk->id_abk]);
        $bukti = BuktiKompetensi::create($kolomBerkas + [
            'id_portofolio' => $portofolio->id_portofolio,
            'id_keterampilan' => $data['id_keterampilan'],
            'id_guru' => $user->id_pengguna,
            'id_hasil_pelatihan' => $data['id_hasil_pelatihan'] ?? null,
            'keterangan' => $data['keterangan'],
            'status_validasi' => 'belum_diajukan',
            'tgl_unggah' => today(),
        ]);

        $this->pencatat->log($user->id_pengguna, 'portofolio', "Mengunggah bukti kompetensi #{$bukti->id_bukti} untuk ABK #{$abk->id_abk}");

        return $this->tampil($bukti->load('keterampilan'));
    }

    /** Bukti yang boleh dilihat pengguna, atau 404. */
    private function lihatBukti(int $id, User $user): array
    {
        $bukti = BuktiKompetensi::with('portofolio', 'keterampilan', 'permintaanValidasi', 'hasilPelatihan')->find($id);
        if (! $bukti) {
            throw PortofolioException::tidakDitemukan('Bukti kompetensi tidak ditemukan');
        }

        // Disnaker juga boleh melihat bukti yang sedang diajukan untuk divalidasi
        if ($user->role === 'dinas' && $bukti->permintaanValidasi) {
            return [$bukti, true];
        }
        [, $lengkap] = $this->akses->lihat($bukti->portofolio->id_abk, $user);

        return [$bukti, $lengkap];
    }

    public function detail(int $id, User $user): array
    {
        [$bukti, $lengkap] = $this->lihatBukti($id, $user);

        return $this->tampil($bukti, $lengkap);
    }

    /** Bukti milik ABK dampingan guru ini, atau 404. */
    private function milik(int $id, User $user): BuktiKompetensi
    {
        $bukti = BuktiKompetensi::with('portofolio')->find($id);
        if (! $bukti || Abk::where('id_abk', $bukti->portofolio?->id_abk)->value('id_guru') !== $user->id_pengguna) {
            throw PortofolioException::tidakDitemukan('Bukti kompetensi tidak ditemukan');
        }

        return $bukti;
    }

    public function ubah(int $id, array $data, ?UploadedFile $file, User $user): array
    {
        $bukti = $this->milik($id, $user);
        if (! in_array($bukti->status_validasi, self::BOLEH_DIUBAH, true)) {
            throw PortofolioException::bentrok('Bukti tidak bisa diubah saat sedang menunggu validasi atau sudah diputuskan.');
        }
        if ($bukti->status_validasi === 'perlu_unggah_ulang' && ! $file) {
            throw PortofolioException::tidakValid('Disnaker meminta berkas diunggah ulang.', ['berkas' => ['Berkas baru wajib diunggah.']]);
        }

        $isi = collect($data)->only(['id_keterampilan', 'keterangan'])->all();
        if ($file) {
            $lama = $bukti->nama_file;
            $isi += $this->berkas->simpan($file);
            $this->berkas->hapus($lama, $bukti->hasilPelatihan?->file_dokumentasi);
        }
        $bukti->update($isi);
        $this->pencatat->log($user->id_pengguna, 'portofolio', "Mengubah bukti kompetensi #{$bukti->id_bukti}");

        return $this->tampil($bukti->fresh()->load('keterampilan'));
    }

    public function hapus(int $id, User $user): void
    {
        $bukti = $this->milik($id, $user);
        if ($bukti->status_validasi !== 'belum_diajukan' || PermintaanValidasi::where('id_bukti', $bukti->id_bukti)->exists()) {
            throw PortofolioException::bentrok('Bukti yang sudah pernah diajukan tidak bisa dihapus.');
        }

        $this->berkas->hapus($bukti->nama_file, $bukti->hasilPelatihan?->file_dokumentasi);
        $bukti->delete();
        $this->pencatat->log($user->id_pengguna, 'portofolio', "Menghapus bukti kompetensi #{$id} yang belum diajukan");
    }

    public function ajukan(int $id, User $user): PermintaanValidasi
    {
        $bukti = $this->milik($id, $user);
        if (! in_array($bukti->status_validasi, self::BOLEH_DIUBAH, true)) {
            throw PortofolioException::bentrok('Bukti ini sedang menunggu validasi atau sudah diputuskan.');
        }

        return DB::transaction(function () use ($bukti, $user) {
            $permintaan = PermintaanValidasi::updateOrCreate(
                ['id_bukti' => $bukti->id_bukti],
                ['status' => 'menunggu_validasi', 'tgl_pengajuan' => today(), 'tgl_keputusan' => null, 'id_disnaker' => null],
            );
            $bukti->update(['status_validasi' => 'menunggu_validasi']);

            $nama = $bukti->portofolio?->abk?->nama ?? 'siswa';
            $this->pencatat->log($user->id_pengguna, 'validasi', "Mengajukan validasi bukti #{$bukti->id_bukti} (permintaan #{$permintaan->id_permintaan})");
            $this->pencatat->notifikasiDisnaker('Pengajuan validasi baru', "Ada bukti kompetensi {$nama} yang menunggu validasi.", '/dinas/portofolio-validasi');

            return $permintaan->fresh();
        });
    }

    public function tarik(int $idPermintaan, User $user): PermintaanValidasi
    {
        $permintaan = PermintaanValidasi::find($idPermintaan);
        $bukti = $permintaan ? $this->milik($permintaan->id_bukti, $user) : null;
        if (! $bukti) {
            throw PortofolioException::tidakDitemukan('Pengajuan validasi tidak ditemukan');
        }
        if ($permintaan->status !== 'menunggu_validasi') {
            throw PortofolioException::bentrok('Pengajuan yang sudah diputuskan tidak bisa ditarik.');
        }

        DB::transaction(function () use ($permintaan, $bukti, $user) {
            $permintaan->update(['status' => 'ditarik']);
            $bukti->update(['status_validasi' => 'belum_diajukan']);
            $this->pencatat->log($user->id_pengguna, 'validasi', "Menarik pengajuan validasi #{$permintaan->id_permintaan}");
        });

        return $permintaan->fresh();
    }
}
