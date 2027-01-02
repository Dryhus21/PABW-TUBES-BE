<?php

namespace Modules\Pelatihan\Http\Requests;

class UnggahDokumentasiRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,mp4', 'max:51200'],
        ];
    }
}
