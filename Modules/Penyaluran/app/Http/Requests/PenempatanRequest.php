<?php

namespace Modules\Penyaluran\Http\Requests;

class PenempatanRequest extends PenyaluranRequest
{
    public function rules(): array
    {
        return [
            'posisi' => ['required', 'string', 'max:150'],
            'tgl_mulai' => ['required', 'date'],
            'akomodasi' => ['nullable', 'string'],
        ];
    }
}
