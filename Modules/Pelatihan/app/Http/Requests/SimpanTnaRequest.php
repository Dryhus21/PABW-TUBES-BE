<?php

namespace Modules\Pelatihan\Http\Requests;

class SimpanTnaRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'wilayah' => ['required', 'string', 'max:100'],
            'kompetensi' => ['required', 'string', 'max:150'],
            'periode' => ['required', 'string', 'max:20'],
            'id_modul' => ['nullable', 'array'],
            'id_modul.*' => ['integer', 'distinct', 'exists:modul_pelatihan,id_modul'],
        ];
    }
}
