<?php

namespace Modules\ProfilAsesmen\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Core\Models\Abk;
use Modules\Core\Models\Asesmen;
use Modules\Core\Models\DetailAsesmen;
use Modules\Core\Models\LogAktivitas;
use Modules\Core\Models\Notifikasi;
use Modules\Core\Models\Rubrik;
use Modules\Core\Models\User;

class AsesmenService
{
    public function rubrik(int $perPage): LengthAwarePaginator
    {
        return Rubrik::orderBy('id_rubrik')->paginate($this->batas($perPage))->withQueryString();
    }

    // Mengembalikan ABK bila boleh diakses, null bila tidak (controller menjawab 404).
    public function abk(User $user, int $id, string $aksi = 'view'): ?Abk
    {
        $abk = Abk::find($id);

        return $abk && Gate::forUser($user)->allows($aksi, $abk) ? $abk : null;
    }

    public function asesmen(User $user, int $id, string $aksi = 'view'): ?Asesmen
    {
        $asesmen = Asesmen::with(['abk', 'detail.rubrik'])->find($id);

        return $asesmen && Gate::forUser($user)->allows($aksi, $asesmen->abk) ? $asesmen : null;
    }

    public function riwayat(Abk $abk, int $perPage): LengthAwarePaginator
    {
        return $abk->asesmen()
            ->orderByDesc('tgl_asesmen')
            ->orderByDesc('id_asesmen')
            ->paginate($this->batas($perPage))
            ->withQueryString()
            ->through(fn (Asesmen $a) => $this->ringkas($a));
    }

    public function buat(User $guru, Abk $abk, array $input): array
    {
        $asesmen = DB::transaction(function () use ($guru, $abk, $input) {
            $asesmen = Asesmen::create([
                'id_abk'      => $abk->id_abk,
                'id_guru'     => $guru->id_pengguna,
                'periode'     => $input['periode'],
                'tgl_asesmen' => $input['tgl_asesmen'],
                'status'      => 'draft',
            ]);
            $this->simpanDetail($asesmen, $input['detail']);
            $this->catat($guru, "Buat asesmen #{$asesmen->id_asesmen}");

            return $asesmen;
        });

        return $this->detail($asesmen);
    }

    public function ubah(User $guru, Asesmen $asesmen, array $input): array
    {
        DB::transaction(function () use ($guru, $asesmen, $input) {
            $asesmen->update(collect($input)->only(['periode', 'tgl_asesmen'])->all());
            $this->simpanDetail($asesmen, $input['detail'] ?? []);
            $this->catat($guru, "Ubah asesmen #{$asesmen->id_asesmen}");
        });

        return $this->detail($asesmen);
    }

    public function simpanBukti(User $guru, DetailAsesmen $detail, UploadedFile $file): void
    {
        // Disimpan di penyimpanan privat karena berisi data siswa.
        $detail->update(['file_bukti' => $file->store('bukti-asesmen', 'local')]);
        $this->catat($guru, "Unggah bukti detail asesmen #{$detail->id_detail}");
    }

    // Rubrik wajib yang belum punya nilai.
    public function rubrikBelumDinilai(Asesmen $asesmen): array
    {
        $sudah = $asesmen->detail()->whereNotNull('nilai')->pluck('id_rubrik');

        return Rubrik::where('wajib', true)
            ->whereNotIn('id_rubrik', $sudah)
            ->orderBy('id_rubrik')
            ->get()
            ->map(fn (Rubrik $r) => "{$r->aspek} ({$r->indikator})")
            ->all();
    }

    public function kirim(User $guru, Asesmen $asesmen): array
    {
        DB::transaction(function () use ($guru, $asesmen) {
            $asesmen->load('detail.rubrik');

            // Ringkasan: rata-rata nilai per aspek.
            $ringkasan = $asesmen->detail
                ->whereNotNull('nilai')
                ->groupBy(fn (DetailAsesmen $d) => $d->rubrik->aspek)
                ->map(fn ($kelompok, $aspek) => $aspek . ': ' . number_format($kelompok->avg('nilai'), 1))
                ->implode('; ');

            $asesmen->update(['status' => 'final', 'ringkasan_capaian' => $ringkasan]);
            $this->catat($guru, "Kirim asesmen #{$asesmen->id_asesmen}");

            if ($asesmen->abk->id_orang_tua) {
                Notifikasi::create([
                    'id_pengguna' => $asesmen->abk->id_orang_tua,
                    'judul'       => 'Hasil asesmen tersedia',
                    'pesan'       => "Asesmen {$asesmen->abk->nama} periode {$asesmen->periode} sudah selesai.",
                    'jenis'       => 'asesmen',
                ]);
            }
        });

        return $this->detail($asesmen);
    }

    public function detail(Asesmen $asesmen): array
    {
        $asesmen->load('detail.rubrik');

        // Pembanding: asesmen final terakhir sebelum tanggal asesmen ini.
        $sebelumnya = Asesmen::with('detail')
            ->where('id_abk', $asesmen->id_abk)
            ->where('status', 'final')
            ->where('id_asesmen', '!=', $asesmen->id_asesmen)
            ->whereDate('tgl_asesmen', '<', $asesmen->tgl_asesmen)
            ->orderByDesc('tgl_asesmen')
            ->first();

        $nilaiLama = $sebelumnya ? $sebelumnya->detail->pluck('nilai', 'id_rubrik') : collect();

        return array_merge($this->ringkas($asesmen), [
            'periode_pembanding' => $sebelumnya?->periode,
            'detail'             => $asesmen->detail->map(fn (DetailAsesmen $d) => [
                'id_detail'         => (int) $d->id_detail,
                'id_rubrik'         => (int) $d->id_rubrik,
                'aspek'             => $d->rubrik?->aspek,
                'indikator'         => $d->rubrik?->indikator,
                'nilai'             => $d->nilai,
                'nilai_sebelumnya'  => $nilaiLama->get($d->id_rubrik),
                'catatan_observasi' => $d->catatan_observasi,
                'file_bukti'        => $d->file_bukti,
            ])->values()->all(),
        ]);
    }

    private function ringkas(Asesmen $a): array
    {
        return [
            'id_asesmen'        => (int) $a->id_asesmen,
            'id_abk'            => (int) $a->id_abk,
            'id_guru'           => (int) $a->id_guru,
            'periode'           => $a->periode,
            'tgl_asesmen'       => $a->tgl_asesmen?->format('Y-m-d'),
            'status'            => $a->status,
            'ringkasan_capaian' => $a->ringkasan_capaian,
        ];
    }

    // Rubrik yang sudah ada diperbarui (file bukti tetap), yang belum ada ditambahkan.
    private function simpanDetail(Asesmen $asesmen, array $daftar): void
    {
        foreach ($daftar as $item) {
            $nilai = ['nilai' => $item['nilai']];

            if (array_key_exists('catatan_observasi', $item)) {
                $nilai['catatan_observasi'] = $item['catatan_observasi'];
            }

            DetailAsesmen::updateOrCreate(
                ['id_asesmen' => $asesmen->id_asesmen, 'id_rubrik' => $item['id_rubrik']],
                $nilai
            );
        }
    }

    private function batas(int $perPage): int
    {
        return min(max($perPage, 1), 100);
    }

    private function catat(User $user, string $aktivitas): void
    {
        LogAktivitas::create([
            'id_pengguna' => $user->id_pengguna,
            'jenis'       => 'asesmen',
            'aktivitas'   => $aktivitas,
            'hasil'       => 'berhasil',
            'waktu'       => now(),
        ]);
    }
}
