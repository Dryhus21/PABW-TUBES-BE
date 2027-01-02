<?php

namespace Modules\Pelatihan\Http\Requests;

class UbahStatusModulOrtuRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:selesai,dibatalkan'],
        ];
    }
}
