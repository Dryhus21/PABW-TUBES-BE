<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class LogLatihanRumah extends Model
{
    protected $table = 'log_latihan_rumah';
    protected $primaryKey = 'id_latihan';

    protected $fillable = [
        'id_modul_ortu',
        'id_abk',
        'id_orang_tua',
        'path_file',
        'catatan',
    ];

    public function modulOrtu()
    {
        return $this->belongsTo(ModulOrtu::class, 'id_modul_ortu', 'id_modul_ortu');
    }

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function orangTua()
    {
        return $this->belongsTo(User::class, 'id_orang_tua', 'id_pengguna');
    }
}
