<?php

namespace Modules\Pelatihan\Http\Requests;

class SimpanLogLatihanRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'catatan' => ['required_without:berkas', 'nullable', 'string', 'max:2000'],
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,mp4', 'max:51200'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['catatan.required_without' => 'Isi catatan latihan atau unggah foto/video.'];
    }
}
