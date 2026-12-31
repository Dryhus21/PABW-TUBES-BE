<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class ModulOrtu extends Model
{
    protected $table = 'modul_ortu';
    protected $primaryKey = 'id_modul_ortu';

    protected $fillable = [
        'id_abk',
        'id_guru',
        'id_modul',
        'judul',
        'deskripsi',
        'tugas',
        'deadline',
        'status',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'id_guru', 'id_pengguna');
    }

    public function modul()
    {
        return $this->belongsTo(ModulPelatihan::class, 'id_modul', 'id_modul');
    }

    public function logLatihan()
    {
        return $this->hasMany(LogLatihanRumah::class, 'id_modul_ortu', 'id_modul_ortu');
    }
}
