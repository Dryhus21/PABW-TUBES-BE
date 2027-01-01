<?php

namespace Modules\PortofolioValidasi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar semua Form Request modul PortofolioValidasi: pesan validasi dalam bahasa Indonesia.
 */
abstract class PortofolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_without' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus berupa angka bulat.',
            'boolean' => ':attribute harus bernilai true atau false.',
            'array' => ':attribute harus berupa daftar.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'after_or_equal' => ':attribute tidak boleh sebelum hari ini.',
            'exists' => ':attribute tidak ditemukan.',
            'in' => ':attribute tidak valid.',
            'distinct' => ':attribute tidak boleh berulang.',
            'file' => ':attribute harus berupa berkas.',
            'mimes' => ':attribute harus berformat :values.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.numeric' => ':attribute maksimal :max.',
            'max.file' => ':attribute maksimal :max KB.',
            'min.numeric' => ':attribute minimal :min.',
            'min.array' => ':attribute minimal berisi :min data.',
        ];
    }

    public function attributes(): array
    {
        return [
            'berkas' => 'Berkas', 'id_keterampilan' => 'Keterampilan', 'keterangan' => 'Keterangan',
            'id_hasil_pelatihan' => 'Hasil pelatihan', 'keputusan' => 'Keputusan', 'catatan' => 'Catatan',
        ];
    }
}
