<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class MediaLog extends Model
{
    protected $table = 'media_log';
    protected $primaryKey = 'id_media';
    public $timestamps = false;

    protected $fillable = ['id_log', 'path_file', 'tipe_file', 'caption', 'uploaded_at'];
}
