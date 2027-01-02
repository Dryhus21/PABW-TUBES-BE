<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKeterampilanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_keterampilan' => ['sometimes', 'required', 'string', 'max:100'],
            'kategori'          => ['sometimes', 'required', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_keterampilan.required' => 'Nama keterampilan wajib diisi.',
            'nama_keterampilan.max'      => 'Nama keterampilan maksimal 100 karakter.',
            'kategori.required'          => 'Kategori keterampilan wajib diisi.',
            'kategori.max'               => 'Kategori keterampilan maksimal 50 karakter.',
        ];
    }
}
