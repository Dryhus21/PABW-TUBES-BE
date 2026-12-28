<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
            'role'     => ['required', 'in:guru,orang_tua,dinas'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => 'Email, password, dan role wajib diisi',
            'password.required' => 'Email, password, dan role wajib diisi',
            'role.required'     => 'Email, password, dan role wajib diisi',
            'role.in'           => 'Role tidak dikenali',
        ];
    }
}
