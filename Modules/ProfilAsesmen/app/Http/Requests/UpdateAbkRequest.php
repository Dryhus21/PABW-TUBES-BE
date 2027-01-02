<?php

namespace Modules\ProfilAsesmen\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateAbkRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'nisn'                => ['sometimes', 'required', 'string', 'max:20', Rule::unique('abk', 'nisn')->ignore($this->route('id'), 'id_abk')],
            'nama'                => ['sometimes', 'required', 'string', 'max:100'],
            'tgl_lahir'           => ['sometimes', 'required', 'date', 'before:today'],
            'kategori_kebutuhan'  => ['sometimes', 'required', 'string', 'max:100'],
            'minat'               => ['sometimes', 'nullable', 'string'],
            'kemampuan_awal'      => ['sometimes', 'nullable', 'string'],
            'kebutuhan_akomodasi' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
