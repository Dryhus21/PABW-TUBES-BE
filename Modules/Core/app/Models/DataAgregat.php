<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class DataAgregat extends Model
{
    protected $table = 'data_agregat';
    protected $primaryKey = 'id_agregat';
    public $timestamps = false;

    protected $fillable = [
        'wilayah',
        'periode',
        'jumlah_abk_produktif',
        'jumlah_lowongan',
        'jumlah_tersalurkan',
        'waktu_sinkron',
    ];

    protected $casts = [
        'waktu_sinkron' => 'datetime',
    ];
}
