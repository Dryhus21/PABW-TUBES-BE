<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalPelatihan extends Model
{
    protected $table = 'jadwal_pelatihan';
    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'id_modul',
        'id_guru',
        'tanggal',
        'lokasi',
        'status',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function modul()
    {
        return $this->belongsTo(ModulPelatihan::class, 'id_modul', 'id_modul');
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'id_guru', 'id_pengguna');
    }

    public function hasil()
    {
        return $this->hasMany(HasilPelatihan::class, 'id_jadwal', 'id_jadwal');
    }
}
