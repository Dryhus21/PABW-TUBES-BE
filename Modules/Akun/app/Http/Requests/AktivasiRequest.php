<?php

namespace Modules\Akun\Http\Requests;

class AktivasiRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'token_aktivasi' => ['required', 'string', 'max:100'],
            'password'       => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'token_aktivasi.required' => 'Token aktivasi wajib diisi.',
            'token_aktivasi.max'      => 'Token aktivasi terlalu panjang.',
            'password.required'       => 'Kata sandi wajib diisi.',
            'password.min'            => 'Kata sandi minimal 8 karakter.',
            'password.confirmed'      => 'Konfirmasi kata sandi tidak sama.',
        ];
    }
}
