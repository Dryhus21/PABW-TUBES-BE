<?php

namespace Modules\Pelaporan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis'   => ['required', 'in:perkembangan'],
            'periode' => ['required', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required'   => 'Jenis laporan wajib dipilih.',
            'jenis.in'         => 'Jenis laporan harus bernilai perkembangan.',
            'periode.required' => 'Periode laporan wajib diisi.',
            'periode.max'      => 'Periode laporan maksimal 20 karakter.',
        ];
    }
}
