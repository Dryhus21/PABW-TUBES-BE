<?php

namespace Modules\Pelatihan\Http\Requests;

class SimpanJadwalRequest extends PelatihanRequest
{
    public function rules(): array
    {
        return [
            'id_modul' => ['required', 'integer', 'exists:modul_pelatihan,id_modul'],
            'id_guru' => ['required_if:role_pengguna,dinas', 'nullable', 'integer'],
            'tanggal' => ['required', 'date'],
            'lokasi' => ['required', 'string', 'max:150'],
            'id_abk' => ['required', 'array', 'min:1'],
            'id_abk.*' => ['integer', 'distinct'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Disnaker wajib memilih guru pelaksana, guru otomatis dirinya sendiri
        $this->merge(['role_pengguna' => $this->user()?->role]);
    }

    public function messages(): array
    {
        return parent::messages() + ['id_guru.required_if' => 'Guru pelaksana wajib dipilih.'];
    }
}
