<?php

namespace Modules\Pelatihan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar semua Form Request modul Pelatihan: pesan validasi dalam bahasa Indonesia.
 */
abstract class PelatihanRequest extends FormRequest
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
            'id_sumber' => 'Modul sumber', 'judul' => 'Judul', 'kompetensi' => 'Kompetensi', 'level' => 'Level',
            'langkah' => 'Langkah', 'alat_bahan' => 'Alat dan bahan', 'rubrik' => 'Rubrik', 'berkas' => 'Berkas',
            'wilayah' => 'Wilayah', 'periode' => 'Periode', 'id_modul' => 'Modul', 'id_modul.*' => 'Modul',
            'id_guru' => 'Guru pelaksana', 'tanggal' => 'Tanggal', 'lokasi' => 'Lokasi',
            'id_abk' => 'Peserta', 'id_abk.*' => 'Peserta', 'simpan_sebagai_draft' => 'Simpan sebagai draf',
            'hasil' => 'Hasil', 'hasil.*.id_abk' => 'ABK', 'hasil.*.kehadiran' => 'Kehadiran',
            'hasil.*.nilai_praktik' => 'Nilai praktik', 'hasil.*.catatan' => 'Catatan',
            'deskripsi' => 'Deskripsi', 'tugas' => 'Tugas', 'deadline' => 'Batas waktu', 'status' => 'Status',
            'catatan' => 'Catatan',
        ];
    }
}
