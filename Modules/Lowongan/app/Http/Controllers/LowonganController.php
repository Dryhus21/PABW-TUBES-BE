<?php

namespace Modules\Lowongan\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\RekomendasiService;
use Modules\Core\Support\ApiResponse;

class LowonganController extends Controller
{
    use ApiResponse;

    private function lowonganQuery()
    {
        return DB::table('lowongan_mitra as l')
            ->select('l.*', 'm.nama_perusahaan', 'm.kota_kabupaten', 'k.nama_keterampilan')
            ->join('mitra_industri as m', 'm.id_mitra', '=', 'l.id_mitra')
            ->leftJoin('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan');
    }

    public function index(Request $request)
    {
        $q = $this->lowonganQuery();
        if ($status = $request->query('status')) {
            $q->where('l.status', $status);
        }
        if ($idKet = $request->query('id_keterampilan')) {
            $q->where('l.id_keterampilan', $idKet);
        }
        if ($idMitra = $request->query('id_mitra')) {
            $q->where('l.id_mitra', $idMitra);
        }

        return $this->ok($q->orderByDesc('l.created_at')->get());
    }

    public function show(int $id)
    {
        $row = $this->lowonganQuery()->where('l.id_lowongan', $id)->first();
        if (! $row) {
            return $this->fail('Lowongan tidak ditemukan', 404);
        }

        return $this->ok($row);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'id_mitra'        => ['required', 'integer', 'exists:mitra_industri,id_mitra'],
            'id_keterampilan' => ['nullable', 'integer', 'exists:keterampilan,id_keterampilan'],
            'judul_posisi'    => ['required', 'string', 'max:150'],
            'jumlah_posisi'   => ['required', 'integer', 'min:1'],
            'deskripsi'       => ['nullable', 'string'],
            'deadline'        => ['nullable', 'date'],
            'status'          => ['nullable', 'in:buka,tutup,selesai'],
        ]);

        $id = DB::table('lowongan_mitra')->insertGetId(array_merge([
            'status'     => 'buka',
            'created_at' => now(),
        ], $d), 'id_lowongan');

        if (($d['status'] ?? 'buka') === 'buka') {
            $mitra = DB::table('mitra_industri')->where('id_mitra', $d['id_mitra'])->value('nama_perusahaan');
            RekomendasiService::notifyByKeterampilan(
                isset($d['id_keterampilan']) ? (int) $d['id_keterampilan'] : null,
                'rekomendasi_lowongan',
                'Rekomendasi Lowongan Kerja',
                'Lowongan "' . $d['judul_posisi'] . '" di ' . ($mitra ?? 'mitra industri') . ' sesuai dengan kompetensi tervalidasi anak Anda.',
                '/orangtua/feed'
            );
        }

        return $this->ok(['id_lowongan' => $id], 'Lowongan berhasil ditambahkan');
    }

    public function update(Request $request, int $id)
    {
        $d = $request->validate([
            'id_mitra'        => ['sometimes', 'required', 'integer', 'exists:mitra_industri,id_mitra'],
            'id_keterampilan' => ['nullable', 'integer', 'exists:keterampilan,id_keterampilan'],
            'judul_posisi'    => ['sometimes', 'required', 'string', 'max:150'],
            'jumlah_posisi'   => ['sometimes', 'required', 'integer', 'min:1'],
            'deskripsi'       => ['nullable', 'string'],
            'deadline'        => ['nullable', 'date'],
            'status'          => ['nullable', 'in:buka,tutup,selesai'],
        ]);

        $lowongan = DB::table('lowongan_mitra')->where('id_lowongan', $id)->first();
        if (! $lowongan) {
            return $this->fail('Lowongan tidak ditemukan', 404);
        }

        DB::table('lowongan_mitra')->where('id_lowongan', $id)->update($d);

        $newStatus = $d['status'] ?? $lowongan->status;
        if ($newStatus === 'buka' && $lowongan->status !== 'buka') {
            $idKet = $d['id_keterampilan'] ?? $lowongan->id_keterampilan;
            $judul = $d['judul_posisi'] ?? $lowongan->judul_posisi;
            $mitra = DB::table('mitra_industri')->where('id_mitra', $d['id_mitra'] ?? $lowongan->id_mitra)->value('nama_perusahaan');
            RekomendasiService::notifyByKeterampilan(
                $idKet ? (int) $idKet : null,
                'rekomendasi_lowongan',
                'Rekomendasi Lowongan Kerja',
                'Lowongan "' . $judul . '" di ' . ($mitra ?? 'mitra industri') . ' sesuai dengan kompetensi tervalidasi anak Anda.',
                '/orangtua/feed'
            );
        }

        return $this->ok([], 'Lowongan diperbarui');
    }
}
