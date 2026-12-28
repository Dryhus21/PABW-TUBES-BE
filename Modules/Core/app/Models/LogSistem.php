<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class LogSistem extends Model
{
    protected $table = 'log_sistem';
    protected $primaryKey = 'id_log_sistem';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = ['id_user', 'tipe_aksi', 'level', 'deskripsi'];
}
