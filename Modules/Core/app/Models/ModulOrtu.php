<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class ModulOrtu extends Model
{
    protected $table = 'modul_ortu';
    protected $primaryKey = 'id_modul_ortu';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'id_siswa', 'id_guru', 'id_modul', 'judul', 'deskripsi',
        'tugas', 'deadline', 'status',
    ];
}
