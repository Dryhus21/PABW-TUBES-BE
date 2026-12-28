<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Keterampilan extends Model
{
    protected $table = 'keterampilan';
    protected $primaryKey = 'id_keterampilan';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = ['nama_keterampilan', 'kategori', 'deskripsi', 'status'];
}
