<?php

namespace Modules\ProfilAsesmen\Http\Requests;

class StoreAsesmenRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'periode'                    => ['required', 'string', 'max:20'],
            'tgl_asesmen'                => ['required', 'date'],
            'detail'                     => ['required', 'array', 'min:1'],
            'detail.*.id_rubrik'         => ['required', 'integer', 'distinct', 'exists:rubrik,id_rubrik'],
            'detail.*.nilai'             => ['required', 'integer', 'between:1,4'],
            'detail.*.catatan_observasi' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'detail.*.id_rubrik.distinct' => 'Rubrik tidak boleh diisi dua kali.',
            'detail.*.id_rubrik.exists'   => 'Rubrik tidak ditemukan.',
            'detail.*.nilai.between'      => 'Nilai harus antara 1 sampai 4.',
            'detail.*.nilai.integer'      => 'Nilai harus berupa angka bulat.',
            'detail.array'                => 'Detail asesmen tidak valid.',
        ]);
    }
}
