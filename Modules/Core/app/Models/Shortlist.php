<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Shortlist extends Model
{
    protected $table = 'shortlist';
    protected $primaryKey = 'id_shortlist';

    protected $fillable = [
        'id_lowongan',
        'id_abk',
        'id_disnaker',
        'status',
        'tgl_dibuat',
    ];

    protected $casts = [
        'tgl_dibuat' => 'date',
    ];

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class, 'id_lowongan', 'id_lowongan');
    }

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function disnaker()
    {
        return $this->belongsTo(User::class, 'id_disnaker', 'id_pengguna');
    }

    public function penyaluran()
    {
        return $this->hasMany(Penyaluran::class, 'id_shortlist', 'id_shortlist');
    }
}
