<?php

namespace Modules\Pelaporan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJadwalLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'frekuensi'    => ['required', 'in:mingguan,bulanan,semesteran'],
            'email_tujuan' => ['required', 'email', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'frekuensi.required'    => 'Frekuensi pengiriman laporan wajib dipilih.',
            'frekuensi.in'          => 'Frekuensi harus bernilai mingguan, bulanan, atau semesteran.',
            'email_tujuan.required' => 'Email tujuan pengiriman laporan wajib diisi.',
            'email_tujuan.email'    => 'Format email tujuan tidak valid.',
            'email_tujuan.max'      => 'Email tujuan maksimal 150 karakter.',
        ];
    }
}
