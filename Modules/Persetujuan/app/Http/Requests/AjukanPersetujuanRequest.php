<?php

namespace Modules\Persetujuan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AjukanPersetujuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tujuan_pemrosesan' => ['required', 'string', 'max:1000'],
            'jenis_data'        => ['required'],
            'periode_mulai'     => ['required', 'date'],
            'periode_selesai'   => ['required', 'date', 'after_or_equal:periode_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'tujuan_pemrosesan.required'     => 'Tujuan pemrosesan data wajib diisi.',
            'jenis_data.required'            => 'Jenis data yang dimintakan persetujuan wajib diisi.',
            'periode_mulai.required'         => 'Tanggal mulai periode penggunaan wajib diisi.',
            'periode_mulai.date'             => 'Format tanggal mulai tidak valid.',
            'periode_selesai.required'       => 'Tanggal selesai periode penggunaan wajib diisi.',
            'periode_selesai.date'           => 'Format tanggal selesai tidak valid.',
            'periode_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}
