<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $idPengguna = (int) $this->route('id');

        return [
            'nama'              => ['sometimes', 'required', 'string', 'max:100'],
            'username'          => ['sometimes', 'required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($idPengguna, 'id_pengguna')],
            'email'             => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($idPengguna, 'id_pengguna')],
            'role'              => ['sometimes', 'required', 'in:guru,orang_tua,dinas'],
            'no_kontak'         => ['nullable', 'string', 'max:20'],
            'nip'               => ['nullable', 'string', 'max:30'],
            'id_sekolah'        => ['nullable', 'integer', 'exists:sekolah,id_sekolah'],
            'status_verifikasi' => ['nullable', 'in:belum,terverifikasi'],
            'wilayah_kerja'     => ['nullable', 'string', 'max:100'],
            'level_akses'       => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'        => 'Nama lengkap wajib diisi.',
            'username.required'    => 'Username wajib diisi.',
            'username.unique'      => 'Username sudah digunakan.',
            'email.required'       => 'Alamat email wajib diisi.',
            'email.email'          => 'Format alamat email tidak valid.',
            'email.unique'         => 'Alamat email sudah terdaftar.',
            'role.in'              => 'Peran pengguna harus bernilai guru, orang_tua, atau dinas.',
            'id_sekolah.exists'    => 'Sekolah yang dipilih tidak ditemukan.',
            'status_verifikasi.in' => 'Status verifikasi harus bernilai belum atau terverifikasi.',
        ];
    }
}
