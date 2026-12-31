<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class HasilMatching extends Model
{
    protected $table = 'hasil_matching';
    protected $primaryKey = 'id_matching';

    protected $fillable = [
        'id_lowongan',
        'id_abk',
        'skor',
        'alasan',
        'data_lengkap',
    ];

    protected $casts = [
        'skor' => 'float',
        'data_lengkap' => 'boolean',
    ];

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class, 'id_lowongan', 'id_lowongan');
    }

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }
}
