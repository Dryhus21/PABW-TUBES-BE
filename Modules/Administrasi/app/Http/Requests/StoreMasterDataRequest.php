<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode'  => is_string($this->kode) ? trim($this->kode) : $this->kode,
            'nilai' => is_string($this->nilai) ? trim($this->nilai) : $this->nilai,
        ]);
    }

    public function rules(): array
    {
        $kategori = (string) $this->route('kategori');

        return [
            'kode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('master_data', 'kode')->where('kategori', $kategori),
            ],
            'nilai' => ['required', 'string', 'max:150'],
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
