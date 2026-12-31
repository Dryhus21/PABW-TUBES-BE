<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class KebutuhanTna extends Model
{
    protected $table = 'kebutuhan_tna';
    protected $primaryKey = 'id_tna';

    protected $fillable = [
        'id_disnaker',
        'wilayah',
        'kompetensi',
        'periode',
    ];

    public function disnaker()
    {
        return $this->belongsTo(User::class, 'id_disnaker', 'id_pengguna');
    }

    public function modul()
    {
        return $this->belongsToMany(ModulPelatihan::class, 'kebutuhan_tna_modul', 'id_tna', 'id_modul');
    }
}
