<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Persetujuan extends Model
{
    protected $table = 'persetujuan';
    protected $primaryKey = 'id_persetujuan';

    protected $fillable = [
        'id_abk',
        'id_orang_tua',
        'tujuan_pemrosesan',
        'jenis_data',
        'status',
        'keputusan',
        'periode_mulai',
        'periode_selesai',
        'waktu_persetujuan',
    ];

    protected $casts = [
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'waktu_persetujuan' => 'datetime',
    ];

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function orangTua()
    {
        return $this->belongsTo(User::class, 'id_orang_tua', 'id_pengguna');
    }

    public function hakAkses()
    {
        return $this->hasMany(HakAkses::class, 'id_persetujuan', 'id_persetujuan');
    }
}
