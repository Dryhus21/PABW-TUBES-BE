<?php

namespace Modules\Karier\Http\Requests;

class MinatPekerjaanRequest extends KarierRequest
{
    public function rules(): array
    {
        return [
            'pilihan' => ['required', 'string', 'max:150'],
            'id_lowongan' => ['nullable', 'integer', 'exists:lowongan,id_lowongan'],
        ];
    }
}
