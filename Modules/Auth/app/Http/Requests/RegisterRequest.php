<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role'          => ['required', 'in:guru,orang_tua,dinas'],
            'nama_lengkap'  => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'max:150'],
            'password'      => ['required', 'string', 'min:6'],
            'nomor_hp'      => ['nullable', 'string', 'max:20'],
            'id_sekolah'    => ['nullable', 'integer', 'exists:sekolah,id_sekolah'],
            'nama_sekolah'  => ['nullable', 'string', 'max:150'],
            'kelas_ajar'    => ['nullable', 'string', 'max:50'],
            'id_siswa'      => ['nullable', 'integer', 'exists:siswa_abk,id_siswa'],
            'hubungan_abk'  => ['nullable', 'in:orang_tua,wali,saudara'],
            'preferensi_notif' => ['nullable', 'in:harian,mingguan,bulanan'],
            'mode_tampilan' => ['nullable', 'in:detail,sederhana'],
            'nip'           => ['nullable', 'string', 'max:20'],
            'unit_kerja'    => ['nullable', 'string', 'max:100'],
        ];
    }
}
