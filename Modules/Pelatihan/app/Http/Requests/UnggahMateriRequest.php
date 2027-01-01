<?php

namespace Modules\Pelatihan\Http\Requests;

class UnggahMateriRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'berkas' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,mp4', 'max:51200'],
        ];
    }
}
