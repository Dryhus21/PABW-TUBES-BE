<?php

namespace Modules\Mitra\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\LogSistemService;
use Modules\Core\Support\ApiResponse;

class MitraController extends Controller
{
    use ApiResponse;

    private function mitraQuery()
    {
        return DB::table('mitra_industri as m')
            ->select('m.*', 'u.nama_lengkap as nama_pengelola')
            ->leftJoin('users as u', 'u.id_user', '=', 'm.id_pengelola');
    }

    public function index(Request $request)
    {
        $q = $this->mitraQuery();
        $q->where('m.status', $request->query('status') ?: 'aktif');
        if ($kota = $request->query('kota')) {
            $q->where('m.kota_kabupaten', 'like', '%' . $kota . '%');
        }

        return $this->ok($q->orderBy('m.nama_perusahaan')->get());
    }

    public function show(int $id)
    {
        $m = $this->mitraQuery()->where('m.id_mitra', $id)->first();
        if (! $m) {
            return $this->fail('Mitra tidak ditemukan', 404);
        }

        $arr = (array) $m;
        $arr['jumlah_lowongan'] = DB::table('lowongan_mitra')->where('id_mitra', $id)->count();
        $arr['lowongan'] = DB::table('lowongan_mitra as l')
            ->select('l.*', 'k.nama_keterampilan')
            ->leftJoin('keterampilan as k', 'k.id_keterampilan', '=', 'l.id_keterampilan')
            ->where('l.id_mitra', $id)
            ->orderByDesc('l.created_at')
            ->get();

        return $this->ok($arr);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'nama_perusahaan' => ['required', 'string', 'max:150'],
            'bidang_usaha'    => ['nullable', 'string', 'max:100'],
            'alamat'          => ['nullable', 'string'],
            'kota_kabupaten'  => ['nullable', 'string', 'max:100'],
            'kontak_pic'      => ['nullable', 'string', 'max:100'],
            'nomor_telepon'   => ['nullable', 'string', 'max:20'],
            'email'           => ['nullable', 'email', 'max:150'],
            'status'          => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $user = $request->user();
        $id = DB::table('mitra_industri')->insertGetId(array_merge([
            'status'       => 'aktif',
            'id_pengelola' => $user->id_user,
            'created_at'   => now(),
        ], $d), 'id_mitra');

        LogSistemService::create(
            'mitra_create',
            'Mitra baru "' . $d['nama_perusahaan'] . '" ditambahkan oleh ' . $user->nama_lengkap,
            'info',
            (int) $user->id_user
        );

        return $this->ok(['id_mitra' => $id], 'Mitra berhasil ditambahkan');
    }

    public function update(Request $request, int $id)
    {
        $d = $request->validate([
            'nama_perusahaan' => ['sometimes', 'required', 'string', 'max:150'],
            'bidang_usaha'    => ['nullable', 'string', 'max:100'],
            'alamat'          => ['nullable', 'string'],
            'kota_kabupaten'  => ['nullable', 'string', 'max:100'],
            'kontak_pic'      => ['nullable', 'string', 'max:100'],
            'nomor_telepon'   => ['nullable', 'string', 'max:20'],
            'email'           => ['nullable', 'email', 'max:150'],
            'status'          => ['nullable', 'in:aktif,nonaktif'],
        ]);

        if (! DB::table('mitra_industri')->where('id_mitra', $id)->exists()) {
            return $this->fail('Mitra tidak ditemukan', 404);
        }

        DB::table('mitra_industri')->where('id_mitra', $id)->update($d);

        return $this->ok([], 'Mitra diperbarui');
    }

    public function destroy(int $id)
    {
        if (! DB::table('mitra_industri')->where('id_mitra', $id)->exists()) {
            return $this->fail('Mitra tidak ditemukan', 404);
        }

        DB::table('mitra_industri')->where('id_mitra', $id)->update(['status' => 'nonaktif']);

        return $this->ok([], 'Mitra dinonaktifkan');
    }
}
