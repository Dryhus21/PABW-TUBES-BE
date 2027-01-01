<?php

namespace Modules\ProfilAsesmen\Http\Requests;

class UploadDokumenRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'dokumen.required' => 'Dokumen wajib dipilih.',
            'dokumen.uploaded' => 'Dokumen gagal diunggah. Ukuran maksimal 10 MB.',
            'dokumen.file'     => 'Berkas tidak valid.',
            'dokumen.mimes'    => 'Dokumen harus berformat pdf, jpg, atau png.',
            'dokumen.max'      => 'Ukuran dokumen maksimal 10 MB.',
        ];
    }
}
