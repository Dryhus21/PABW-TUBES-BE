<?php

namespace Modules\Penyaluran\Http\Requests;

class KeputusanPenyaluranRequest extends PenyaluranRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required_without:keputusan', 'nullable', 'in:diterima,ditolak'],
            'keputusan' => ['required_without:status', 'nullable', 'in:diterima,ditolak'],
            'catatan_mitra' => ['nullable', 'string'],
        ];
    }
}
