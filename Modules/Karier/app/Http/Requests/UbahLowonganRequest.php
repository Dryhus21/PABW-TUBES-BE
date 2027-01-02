<?php

namespace Modules\Karier\Http\Requests;

class UbahLowonganRequest extends KarierRequest
{
    public function rules(): array
    {
        return [
            'id_mitra' => ['sometimes', 'required', 'integer', 'exists:mitra_industri,id_mitra'],
            'posisi' => ['sometimes', 'required', 'string', 'max:150'],
            'tugas' => ['sometimes', 'nullable', 'string'],
            'kualifikasi' => ['sometimes', 'nullable', 'string'],
            'lokasi' => ['sometimes', 'required', 'string', 'max:150'],
            'kuota' => ['sometimes', 'required', 'integer', 'min:1', 'max:65535'],
            'akomodasi' => ['sometimes', 'nullable', 'string'],
            'batas_waktu' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
