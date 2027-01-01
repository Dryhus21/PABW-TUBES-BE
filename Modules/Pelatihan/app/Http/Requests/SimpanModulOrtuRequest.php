<?php

namespace Modules\Pelatihan\Http\Requests;

class SimpanModulOrtuRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'tugas' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'id_modul' => ['nullable', 'integer', 'exists:modul_pelatihan,id_modul'],
        ];
    }
}
