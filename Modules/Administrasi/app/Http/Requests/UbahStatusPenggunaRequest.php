<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UbahStatusPenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status_akun' => ['required', 'in:aktif,ditolak,nonaktif'],
            'alasan'      => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_akun.required' => 'Status akun tujuan wajib diisi.',
            'status_akun.in'       => 'Status akun harus bernilai aktif, ditolak, atau nonaktif.',
            'alasan.max'           => 'Alasan maksimal 255 karakter.',
        ];
    }
}
