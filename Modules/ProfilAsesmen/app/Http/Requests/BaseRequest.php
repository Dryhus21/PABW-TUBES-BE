<?php

namespace Modules\ProfilAsesmen\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

// Induk Form Request, supaya error validasi berformat {status, message, data}.
abstract class BaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'unique'   => ':attribute sudah terdaftar.',
            'email'    => 'Format email tidak benar.',
            'max'      => 'Kolom :attribute terlalu panjang.',
            'date'     => 'Format tanggal tidak benar.',
            'before'   => 'Tanggal lahir harus sebelum hari ini.',
            'string'   => 'Kolom :attribute harus berupa teks.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => $validator->errors()->first(),
            'data'    => $validator->errors(),
        ], 422));
    }
}
