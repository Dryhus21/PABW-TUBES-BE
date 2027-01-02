<?php

namespace Modules\Akun\Http\Requests;

class LoginRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'email'    => ['required_without:username', 'nullable', 'string', 'max:150'],
            'username' => ['required_without:email', 'nullable', 'string', 'max:50'],
            'password' => ['required', 'string'],
            'role'     => ['required', 'in:guru,orang_tua,dinas'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without'    => 'Email atau username wajib diisi.',
            'username.required_without' => 'Email atau username wajib diisi.',
            'email.max'                 => 'Email terlalu panjang.',
            'username.max'              => 'Username terlalu panjang.',
            'password.required'         => 'Kata sandi wajib diisi.',
            'role.required'             => 'Peran wajib diisi.',
            'role.in'                   => 'Peran harus guru, orang_tua, atau dinas.',
        ];
    }
}
