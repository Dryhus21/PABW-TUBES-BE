<?php

namespace Modules\Penyaluran\Http\Requests;

class BatalPenempatanRequest extends PenyaluranRequest
{
    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string'],
        ];
    }
}
