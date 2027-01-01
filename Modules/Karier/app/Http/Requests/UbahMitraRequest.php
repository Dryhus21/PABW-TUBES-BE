<?php

namespace Modules\Karier\Http\Requests;

class UbahMitraRequest extends KarierRequest
{
    public function rules(): array
    {
        return [
            'nama_perusahaan' => ['sometimes', 'required', 'string', 'max:150'],
            'bidang' => ['sometimes', 'required', 'string', 'max:100'],
            'alamat' => ['sometimes', 'required', 'string', 'max:255'],
            'email_kontak' => ['sometimes', 'required', 'email', 'max:150'],
        ];
    }
}
