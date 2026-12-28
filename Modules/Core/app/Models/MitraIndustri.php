<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class MitraIndustri extends Model
{
    protected $table = 'mitra_industri';
    protected $primaryKey = 'id_mitra';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'nama_perusahaan', 'bidang_usaha', 'alamat', 'kota_kabupaten', 'kontak_pic',
        'nomor_telepon', 'email', 'status', 'id_pengelola',
    ];
}
