<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Lowongan extends Model
{
    protected $table = 'lowongan';
    protected $primaryKey = 'id_lowongan';

    protected $fillable = [
        'id_mitra',
        'id_disnaker',
        'posisi',
        'tugas',
        'kualifikasi',
        'lokasi',
        'kuota',
        'sisa_kuota',
        'akomodasi',
        'batas_waktu',
        'status',
    ];

    protected $casts = [
        'batas_waktu' => 'date',
    ];

    public function mitra()
    {
        return $this->belongsTo(MitraIndustri::class, 'id_mitra', 'id_mitra');
    }

    public function disnaker()
    {
        return $this->belongsTo(User::class, 'id_disnaker', 'id_pengguna');
    }

    public function kriteria()
    {
        return $this->hasMany(KriteriaMatching::class, 'id_lowongan', 'id_lowongan');
    }

    public function hasilMatching()
    {
        return $this->hasMany(HasilMatching::class, 'id_lowongan', 'id_lowongan');
    }

    public function shortlist()
    {
        return $this->hasMany(Shortlist::class, 'id_lowongan', 'id_lowongan');
    }

    public function minatPekerjaan()
    {
        return $this->hasMany(MinatPekerjaan::class, 'id_lowongan', 'id_lowongan');
    }
}
