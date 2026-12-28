<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class DokumenSlb extends Model
{
    protected $table = 'dokumen_slb';
    protected $primaryKey = 'id_dokumen';
    public $timestamps = false;

    protected $fillable = ['id_sekolah', 'jenis_dokumen', 'path_file', 'status', 'catatan', 'uploaded_at'];
}
