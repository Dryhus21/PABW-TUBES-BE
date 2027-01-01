<?php

namespace Modules\Penyaluran\Http\Requests;

class KirimPenyaluranRequest extends PenyaluranRequest
{
    public function rules(): array
    {
        return [
            'id_shortlist' => ['required', 'array', 'min:1'],
            'id_shortlist.*' => ['required', 'integer', 'exists:shortlist,id_shortlist'],
        ];
    }
}
