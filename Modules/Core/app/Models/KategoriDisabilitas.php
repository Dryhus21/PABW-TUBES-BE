<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriDisabilitas extends Model
{
    protected $table = 'kategori_disabilitas';
    protected $primaryKey = 'id_kategori';
    public $timestamps = false;

    protected $fillable = ['nama', 'deskripsi', 'status'];
}
