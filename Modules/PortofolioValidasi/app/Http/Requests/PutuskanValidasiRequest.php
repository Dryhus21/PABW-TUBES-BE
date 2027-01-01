<?php

namespace Modules\PortofolioValidasi\Http\Requests;

class PutuskanValidasiRequest extends PortofolioRequest
{
    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'in:terverifikasi,perlu_perbaikan,perlu_unggah_ulang,ditolak'],
            'catatan' => ['required_unless:keputusan,terverifikasi', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['catatan.required_unless' => 'Catatan wajib diisi bila keputusan bukan terverifikasi.'];
    }
}
