<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'          => ['required', 'string', 'max:100'],
            'username'      => ['required', 'string', 'max:50', 'unique:users,username'],
            'email'         => ['required', 'email', 'max:150', 'unique:users,email'],
            'role'          => ['required', 'in:guru,orang_tua,dinas'],
            'no_kontak'     => ['nullable', 'string', 'max:20'],
            'password'      => ['nullable', 'string', 'min:8', 'max:100'],
            'nip'           => ['nullable', 'string', 'max:30'],
            'id_sekolah'    => ['required_if:role,guru', 'nullable', 'integer', 'exists:sekolah,id_sekolah'],
            'wilayah_kerja' => ['nullable', 'string', 'max:100'],
            'level_akses'   => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'          => 'Nama lengkap wajib diisi.',
            'nama.max'               => 'Nama lengkap maksimal 100 karakter.',
            'username.required'      => 'Username wajib diisi.',
            'username.unique'        => 'Username sudah digunakan.',
            'email.required'         => 'Alamat email wajib diisi.',
            'email.email'            => 'Format alamat email tidak valid.',
            'email.unique'           => 'Alamat email sudah terdaftar.',
            'role.required'          => 'Peran pengguna wajib dipilih.',
            'role.in'                => 'Peran pengguna harus bernilai guru, orang_tua, atau dinas.',
            'password.min'           => 'Kata sandi minimal 8 karakter.',
            'id_sekolah.required_if' => 'Sekolah wajib dipilih untuk pengguna dengan peran guru.',
            'id_sekolah.exists'      => 'Sekolah yang dipilih tidak ditemukan.',
        ];
    }
}
