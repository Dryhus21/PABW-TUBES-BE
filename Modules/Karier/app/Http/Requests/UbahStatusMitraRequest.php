<?php

namespace Modules\Karier\Http\Requests;

class UbahStatusMitraRequest extends KarierRequest
{
    public function rules(): array
    {
        return [
            'status_kerja_sama' => ['required', 'in:aktif,nonaktif'],
        ];
    }
}
