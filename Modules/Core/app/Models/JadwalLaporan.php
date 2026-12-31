<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalLaporan extends Model
{
    protected $table = 'jadwal_laporan';
    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'id_laporan',
        'frekuensi',
        'email_tujuan',
    ];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }
}
