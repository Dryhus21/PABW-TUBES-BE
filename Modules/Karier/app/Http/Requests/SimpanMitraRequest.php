<?php

namespace Modules\Karier\Http\Requests;

class SimpanMitraRequest extends KarierRequest
{
    public function rules(): array
    {
        return [
            'nama_perusahaan' => ['required', 'string', 'max:150'],
            'bidang' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'email_kontak' => ['required', 'email', 'max:150'],
        ];
    }
}
