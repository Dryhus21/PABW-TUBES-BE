<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Sekolah extends Model
{
    protected $table = 'sekolah';
    protected $primaryKey = 'id_sekolah';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'nama_sekolah', 'alamat', 'kota_kabupaten', 'provinsi', 'nomor_telepon',
        'email_sekolah', 'status_verifikasi', 'id_verifikator', 'catatan_verifikasi',
    ];
}
