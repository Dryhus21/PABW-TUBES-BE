<?php

namespace Modules\Akun\Http\Requests;

class UbahPasswordRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'password_lama' => ['required', 'string'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'password_lama.required' => 'Kata sandi lama wajib diisi.',
            'password.required'      => 'Kata sandi baru wajib diisi.',
            'password.min'           => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi kata sandi tidak sama.',
        ];
    }
}
