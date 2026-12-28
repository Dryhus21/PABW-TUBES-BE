<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class LowonganMitra extends Model
{
    protected $table = 'lowongan_mitra';
    protected $primaryKey = 'id_lowongan';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'id_mitra', 'id_keterampilan', 'judul_posisi', 'jumlah_posisi',
        'deskripsi', 'deadline', 'status',
    ];
}
