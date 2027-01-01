<?php

namespace Modules\Pelatihan\Http\Requests;

class UbahJadwalRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'tanggal' => ['sometimes', 'required', 'date'],
            'lokasi' => ['sometimes', 'required', 'string', 'max:150'],
            'id_abk' => ['sometimes', 'array', 'min:1'],
            'id_abk.*' => ['integer', 'distinct'],
        ];
    }
}
