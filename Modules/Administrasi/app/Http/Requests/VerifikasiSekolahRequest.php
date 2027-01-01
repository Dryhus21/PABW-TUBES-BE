<?php

namespace Modules\Administrasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifikasiSekolahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status_verifikasi' => ['required', 'in:terverifikasi,ditolak'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_verifikasi.required' => 'Status verifikasi wajib diisi.',
            'status_verifikasi.in'       => 'Status verifikasi harus bernilai terverifikasi atau ditolak.',
        ];
    }
}
