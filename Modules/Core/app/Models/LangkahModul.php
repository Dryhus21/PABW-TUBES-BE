<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class LangkahModul extends Model
{
    protected $table = 'langkah_modul';
    protected $primaryKey = 'id_langkah';
    public $timestamps = false;

    protected $fillable = ['id_modul', 'urutan', 'judul_langkah', 'deskripsi', 'video_url', 'tip_guru'];
}
