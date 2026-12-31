<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Penyaluran extends Model
{
    protected $table = 'penyaluran';
    protected $primaryKey = 'id_penyaluran';

    protected $fillable = [
        'id_shortlist',
        'id_mitra',
        'status',
        'keputusan',
        'catatan_mitra',
        'tgl_kirim',
    ];

    protected $casts = [
        'tgl_kirim' => 'date',
    ];

    public function shortlist()
    {
        return $this->belongsTo(Shortlist::class, 'id_shortlist', 'id_shortlist');
    }

    public function mitra()
    {
        return $this->belongsTo(MitraIndustri::class, 'id_mitra', 'id_mitra');
    }

    public function penempatan()
    {
        return $this->hasOne(Penempatan::class, 'id_penyaluran', 'id_penyaluran');
    }

    public function riwayatStatus()
    {
        return $this->hasMany(RiwayatStatus::class, 'id_penyaluran', 'id_penyaluran');
    }
}
