<?php

namespace Modules\Karier\Http\Requests;

class SimpanLowonganRequest extends KarierRequest
{
    public function rules(): array
    {
        return [
            'id_sumber' => ['nullable', 'integer', 'exists:lowongan,id_lowongan'],
            'id_mitra' => ['required_without:id_sumber', 'nullable', 'integer', 'exists:mitra_industri,id_mitra'],
            'posisi' => ['required_without:id_sumber', 'nullable', 'string', 'max:150'],
            'tugas' => ['nullable', 'string'],
            'kualifikasi' => ['nullable', 'string'],
            'lokasi' => ['required_without:id_sumber', 'nullable', 'string', 'max:150'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'akomodasi' => ['nullable', 'string'],
            'batas_waktu' => ['nullable', 'date'],
        ];
    }
}
