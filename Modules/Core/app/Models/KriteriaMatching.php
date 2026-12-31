<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class KriteriaMatching extends Model
{
    protected $table = 'kriteria_matching';
    protected $primaryKey = 'id_kriteria';

    protected $fillable = [
        'id_lowongan',
        'nama_kriteria',
        'bobot',
    ];

    protected $casts = [
        'bobot' => 'float',
    ];

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class, 'id_lowongan', 'id_lowongan');
    }
}
