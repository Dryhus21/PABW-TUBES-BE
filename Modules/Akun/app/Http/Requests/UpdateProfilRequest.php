<?php

namespace Modules\Akun\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateProfilRequest extends BaseRequest
{
    public function rules(): array
    {
        // Email dan username harus unik, kecuali milik akun sendiri.
        $id = $this->user()->id_pengguna;

        return [
            'nama'      => ['sometimes', 'required', 'string', 'max:100'],
            'username'  => ['sometimes', 'required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($id, 'id_pengguna')],
            'email'     => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id, 'id_pengguna')],
            'no_kontak' => ['sometimes', 'nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'     => 'Nama wajib diisi.',
            'nama.max'          => 'Nama maksimal 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.max'      => 'Username maksimal 50 karakter.',
            'username.unique'   => 'Username sudah dipakai.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak benar.',
            'email.max'         => 'Email maksimal 150 karakter.',
            'email.unique'      => 'Email sudah dipakai.',
            'no_kontak.max'     => 'Nomor kontak maksimal 20 karakter.',
        ];
    }
}
