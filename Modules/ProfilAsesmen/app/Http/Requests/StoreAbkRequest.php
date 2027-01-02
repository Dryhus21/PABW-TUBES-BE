<?php

namespace Modules\ProfilAsesmen\Http\Requests;

class StoreAbkRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'nisn'                => ['required', 'string', 'max:20', 'unique:abk,nisn'],
            'nama'                => ['required', 'string', 'max:100'],
            'tgl_lahir'           => ['required', 'date', 'before:today'],
            'kategori_kebutuhan'  => ['required', 'string', 'max:100'],
            'minat'               => ['nullable', 'string'],
            'kemampuan_awal'      => ['nullable', 'string'],
            'kebutuhan_akomodasi' => ['nullable', 'string'],
            'email_orang_tua'     => ['required', 'email', 'max:150'],
            'nama_orang_tua'      => ['required', 'string', 'max:100'],
        ];
    }
}
