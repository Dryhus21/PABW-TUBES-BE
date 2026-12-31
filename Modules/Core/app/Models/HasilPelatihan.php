<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class HasilPelatihan extends Model
{
    protected $table = 'hasil_pelatihan';
    protected $primaryKey = 'id_hasil';

    protected $fillable = [
        'id_jadwal',
        'id_abk',
        'kehadiran',
        'nilai_praktik',
        'catatan',
        'file_dokumentasi',
        'status',
    ];

    public function jadwal()
    {
        return $this->belongsTo(JadwalPelatihan::class, 'id_jadwal', 'id_jadwal');
    }

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function buktiKompetensi()
    {
        return $this->hasMany(BuktiKompetensi::class, 'id_hasil_pelatihan', 'id_hasil');
    }
}
