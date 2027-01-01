<?php

namespace Modules\Akun\Http\Requests;

class ResetPasswordRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'email'    => ['required', 'email', 'max:150'],
            'token'    => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak benar.',
            'email.max'          => 'Email terlalu panjang.',
            'token.required'     => 'Token reset wajib diisi.',
            'password.required'  => 'Kata sandi wajib diisi.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }
}
