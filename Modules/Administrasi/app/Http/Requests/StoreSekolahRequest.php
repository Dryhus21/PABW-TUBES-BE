<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSekolahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'wilayah'      => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'nama_sekolah.max'      => 'Nama sekolah maksimal 150 karakter.',
            'wilayah.required'      => 'Wilayah sekolah wajib diisi.',
            'wilayah.max'           => 'Wilayah sekolah maksimal 100 karakter.',
        ];
    }
}
