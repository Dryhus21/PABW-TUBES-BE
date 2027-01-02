<?php

namespace Modules\Karier\Http\Requests;

class KriteriaRequest extends KarierRequest
{
    public function rules(): array
    {
        return [
            'kriteria' => ['required', 'array', 'min:1'],
            'kriteria.*.nama_kriteria' => ['required', 'string', 'max:100'],
            'kriteria.*.bobot' => ['required', 'numeric', 'min:0', 'max:1'],
        ];
    }
}
