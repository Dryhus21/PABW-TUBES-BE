<?php

namespace Modules\Persetujuan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetujuiPersetujuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis_data' => ['required'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_data.required' => 'Jenis data yang disetujui wajib diisi.',
        ];
    }
}
