<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class LogLatihanRumah extends Model
{
    protected $table = 'log_latihan_rumah';
    protected $primaryKey = 'id_latihan';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = ['id_siswa', 'id_user', 'id_langkah', 'path_file', 'catatan'];
}
