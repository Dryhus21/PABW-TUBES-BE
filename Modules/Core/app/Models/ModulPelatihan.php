<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class ModulPelatihan extends Model
{
    protected $table = 'modul_pelatihan';
    protected $primaryKey = 'id_modul';

    protected $fillable = [
        'id_penyusun',
        'judul',
        'kompetensi',
        'level',
        'langkah',
        'alat_bahan',
        'materi_pendukung',
        'rubrik',
        'status',
    ];

    public function penyusun()
    {
        return $this->belongsTo(User::class, 'id_penyusun', 'id_pengguna');
    }

    public function jadwal()
    {
        return $this->hasMany(JadwalPelatihan::class, 'id_modul', 'id_modul');
    }

    public function kebutuhanTna()
    {
        return $this->belongsToMany(KebutuhanTna::class, 'kebutuhan_tna_modul', 'id_modul', 'id_tna');
    }
}
