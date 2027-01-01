<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];
        if ($this->has('kode') && is_string($this->kode)) {
            $data['kode'] = trim($this->kode);
        }
        if ($this->has('nilai') && is_string($this->nilai)) {
            $data['nilai'] = trim($this->nilai);
        }
        if ($data !== []) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        $kategori = (string) $this->route('kategori');
        $idMaster = (int) $this->route('id');

        return [
            'kode' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('master_data', 'kode')
                    ->where('kategori', $kategori)
                    ->ignore($idMaster, 'id_master'),
            ],
            'nilai' => ['sometimes', 'required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required'  => 'Kode master data wajib diisi.',
            'kode.max'       => 'Kode master data maksimal 50 karakter.',
            'kode.unique'    => 'Kode sudah terdaftar pada kategori ini.',
            'nilai.required' => 'Nilai master data wajib diisi.',
            'nilai.max'      => 'Nilai master data maksimal 150 karakter.',
        ];
    }
}
