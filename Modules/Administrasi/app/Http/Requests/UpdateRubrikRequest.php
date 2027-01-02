<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRubrikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'aspek'     => ['sometimes', 'required', 'string', 'max:100'],
            'indikator' => ['sometimes', 'required', 'string', 'max:255'],
            'wajib'     => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'aspek.required'     => 'Aspek rubrik wajib diisi.',
            'aspek.max'          => 'Aspek rubrik maksimal 100 karakter.',
            'indikator.required' => 'Indikator rubrik wajib diisi.',
            'indikator.max'      => 'Indikator rubrik maksimal 255 karakter.',
            'wajib.boolean'      => 'Nilai wajib harus berupa boolean.',
        ];
    }
}
