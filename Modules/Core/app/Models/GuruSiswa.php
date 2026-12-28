<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class GuruSiswa extends Model
{
    protected $table = 'guru_siswa';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = ['id_guru', 'id_siswa', 'tahun_ajaran', 'is_aktif'];
}
