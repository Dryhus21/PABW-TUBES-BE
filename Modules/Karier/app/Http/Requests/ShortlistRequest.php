<?php

namespace Modules\Karier\Http\Requests;

class ShortlistRequest extends KarierRequest
{
    public function rules(): array
    {
        return [
            'id_abk' => ['required', 'integer', 'exists:abk,id_abk'],
        ];
    }
}
