<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Sekolah extends Model
{
    protected $table = 'sekolah';
    protected $primaryKey = 'id_sekolah';

    protected $fillable = [
        'nama_sekolah',
        'wilayah',
        'status_verifikasi',
    ];

    public function guru()
    {
        return $this->hasMany(User::class, 'id_sekolah', 'id_sekolah');
    }

    public function abk()
    {
        return $this->hasMany(Abk::class, 'id_sekolah', 'id_sekolah');
    }
}
