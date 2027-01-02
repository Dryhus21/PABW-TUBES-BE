<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImporMasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File CSV wajib diunggah.',
            'file.file'     => 'Unggahan harus berupa file yang valid.',
            'file.mimes'    => 'Format file harus berupa CSV (.csv atau .txt).',
            'file.max'      => 'Ukuran file CSV maksimal 2 MB.',
        ];
    }
}
