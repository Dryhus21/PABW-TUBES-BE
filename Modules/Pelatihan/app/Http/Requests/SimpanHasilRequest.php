<?php

namespace Modules\Pelatihan\Http\Requests;

class SimpanHasilRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'simpan_sebagai_draft' => ['required', 'boolean'],
            'hasil' => ['required', 'array', 'min:1'],
            'hasil.*.id_abk' => ['required', 'integer', 'distinct'],
            'hasil.*.kehadiran' => ['required', 'in:hadir,izin,tidak_hadir'],
            'hasil.*.nilai_praktik' => ['nullable', 'integer', 'min:0', 'max:100'],
            'hasil.*.catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
