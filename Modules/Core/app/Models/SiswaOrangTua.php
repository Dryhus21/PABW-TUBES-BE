<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class SiswaOrangTua extends Model
{
    protected $table = 'siswa_orang_tua';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = ['id_siswa', 'id_user', 'is_primary'];
}
