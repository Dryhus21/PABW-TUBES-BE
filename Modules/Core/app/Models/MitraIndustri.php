<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class MitraIndustri extends Model
{
    protected $table = 'mitra_industri';
    protected $primaryKey = 'id_mitra';

    protected $fillable = [
        'id_disnaker',
        'nama_perusahaan',
        'bidang',
        'alamat',
        'email_kontak',
        'status_kerja_sama',
    ];

    public function disnaker()
    {
        return $this->belongsTo(User::class, 'id_disnaker', 'id_pengguna');
    }

    public function lowongan()
    {
        return $this->hasMany(Lowongan::class, 'id_mitra', 'id_mitra');
    }

    public function penyaluran()
    {
        return $this->hasMany(Penyaluran::class, 'id_mitra', 'id_mitra');
    }
}
