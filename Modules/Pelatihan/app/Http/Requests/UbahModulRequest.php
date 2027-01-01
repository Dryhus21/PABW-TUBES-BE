<?php

namespace Modules\Pelatihan\Http\Requests;

class UbahModulRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'judul' => ['sometimes', 'required', 'string', 'max:150'],
            'kompetensi' => ['sometimes', 'required', 'string', 'max:150'],
            'level' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'langkah' => ['sometimes', 'nullable', 'string'],
            'alat_bahan' => ['sometimes', 'nullable', 'string'],
            'rubrik' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
