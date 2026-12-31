<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class MinatPekerjaan extends Model
{
    protected $table = 'minat_pekerjaan';
    protected $primaryKey = 'id_minat';

    protected $fillable = [
        'id_abk',
        'id_lowongan',
        'pilihan',
        'dicatat_oleh',
        'tanggal',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class, 'id_lowongan', 'id_lowongan');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh', 'id_pengguna');
    }
}
