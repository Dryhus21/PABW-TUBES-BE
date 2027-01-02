<?php

namespace Modules\PortofolioValidasi\Http\Requests;

class UbahBuktiRequest extends PortofolioRequest
{
    public function rules(): array
    {
        return [
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,mp4', 'max:51200'],
            'id_keterampilan' => ['sometimes', 'required', 'integer', 'exists:keterampilan,id_keterampilan'],
            'keterangan' => ['sometimes', 'required', 'string', 'max:2000'],
        ];
    }
}
