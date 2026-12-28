<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notif';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = ['id_user', 'tipe', 'judul', 'pesan', 'is_read', 'url_target'];
}
