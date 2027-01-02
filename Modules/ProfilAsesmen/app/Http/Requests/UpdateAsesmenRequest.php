<?php

namespace Modules\ProfilAsesmen\Http\Requests;

class UpdateAsesmenRequest extends StoreAsesmenRequest
{
    public function rules(): array
    {
        $aturan = parent::rules();

        // Saat mengubah, kolom utama boleh tidak dikirim.
        foreach (['periode', 'tgl_asesmen', 'detail'] as $kolom) {
            array_unshift($aturan[$kolom], 'sometimes');
        }

        return $aturan;
    }
}
