<?php

namespace Modules\Pelatihan\Http\Requests;

class SimpanModulRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'id_sumber' => ['nullable', 'integer', 'exists:modul_pelatihan,id_modul'],
            'judul' => ['required_without:id_sumber', 'nullable', 'string', 'max:150'],
            'kompetensi' => ['required_without:id_sumber', 'nullable', 'string', 'max:150'],
            'level' => ['nullable', 'integer', 'min:1', 'max:10'],
            'langkah' => ['nullable', 'string'],
            'alat_bahan' => ['nullable', 'string'],
            'rubrik' => ['nullable', 'string'],
        ];
    }
}
