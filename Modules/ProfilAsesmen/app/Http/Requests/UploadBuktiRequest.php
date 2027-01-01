<?php

namespace Modules\ProfilAsesmen\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UploadBuktiRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'file_bukti' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,mp4', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file_bukti.required' => 'File bukti wajib dipilih.',
            'file_bukti.uploaded' => 'File bukti gagal diunggah. Ukuran maksimal 10 MB.',
            'file_bukti.file'     => 'Berkas tidak valid.',
            'file_bukti.mimes'    => 'File bukti harus berformat pdf, jpg, png, atau mp4.',
            'file_bukti.max'      => 'Ukuran file bukti maksimal 10 MB.',
        ];
    }

    // File yang terlalu besar dijawab 413, kesalahan lain 422.
    protected function failedValidation(Validator $validator): void
    {
        $gagal = $validator->failed()['file_bukti'] ?? [];
        $kode = isset($gagal['Max']) || isset($gagal['Uploaded']) ? 413 : 422;

        throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => $validator->errors()->first(),
            'data'    => $validator->errors(),
        ], $kode));
    }
}
