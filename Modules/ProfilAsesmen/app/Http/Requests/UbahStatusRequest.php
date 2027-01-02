<?php

namespace Modules\ProfilAsesmen\Http\Requests;

class UbahStatusRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'status_profil' => ['required', 'in:draft,aktif,nonaktif'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_profil.required' => 'Status wajib diisi.',
            'status_profil.in'       => 'Status harus draft, aktif, atau nonaktif.',
        ];
    }
}
