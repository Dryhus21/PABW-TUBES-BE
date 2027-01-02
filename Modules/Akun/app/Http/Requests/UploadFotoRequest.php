<?php

namespace Modules\Akun\Http\Requests;

class UploadFotoRequest extends BaseRequest
{
    public function rules(): array
    {
        // max dalam kilobyte: 2048 = 2 MB.
        return [
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.required' => 'Foto wajib diunggah.',
            'foto.file'     => 'Foto harus berupa file.',
            'foto.mimes'    => 'Foto harus berformat jpg atau png.',
            'foto.max'      => 'Ukuran foto maksimal 2 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
        ];
    }
}
