<?php

namespace Modules\Akun\Http\Requests;

class LupaPasswordRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak benar.',
            'email.max'      => 'Email terlalu panjang.',
        ];
    }
}
