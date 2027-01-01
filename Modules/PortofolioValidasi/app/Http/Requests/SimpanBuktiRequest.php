<?php

namespace Modules\PortofolioValidasi\Http\Requests;

class SimpanBuktiRequest extends PortofolioRequest
{
    public function rules(): array
    {
        return [
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,mp4', 'max:51200'],
            'id_keterampilan' => ['required', 'integer', 'exists:keterampilan,id_keterampilan'],
            'keterangan' => ['required', 'string', 'max:2000'],
            'id_hasil_pelatihan' => ['nullable', 'integer'],
        ];
    }
}
