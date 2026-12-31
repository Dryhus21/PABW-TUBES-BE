<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    protected $table = 'laporan';
    protected $primaryKey = 'id_laporan';
    public $timestamps = false;

    protected $fillable = [
        'id_pengguna',
        'id_abk',
        'jenis',
        'parameter',
        'periode',
        'catatan_data',
        'status',
        'file_path',
        'tgl_dibuat',
    ];

    protected $casts = [
        'tgl_dibuat' => 'datetime',
    ];

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function jadwal()
    {
        return $this->hasMany(JadwalLaporan::class, 'id_laporan', 'id_laporan');
    }
}
