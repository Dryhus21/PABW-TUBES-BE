<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class AntrianNotifikasi extends Model
{
    protected $table = 'antrian_notifikasi';
    protected $primaryKey = 'id_antrian';

    protected $fillable = [
        'id_notifikasi',
        'jumlah_percobaan',
        'status',
    ];

    public function notifikasi()
    {
        return $this->belongsTo(Notifikasi::class, 'id_notifikasi', 'id_notifikasi');
    }
}
