<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';
    protected $primaryKey = 'id_riwayat';
    public $timestamps = false;

    protected $fillable = [
        'id_penyaluran',
        'status',
        'alasan',
        'waktu',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    public function penyaluran()
    {
        return $this->belongsTo(Penyaluran::class, 'id_penyaluran', 'id_penyaluran');
    }
}
