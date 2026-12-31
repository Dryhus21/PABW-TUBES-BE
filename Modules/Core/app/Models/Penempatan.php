<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Penempatan extends Model
{
    protected $table = 'penempatan';
    protected $primaryKey = 'id_penempatan';

    protected $fillable = [
        'id_penyaluran',
        'posisi',
        'tgl_mulai',
        'akomodasi',
        'status',
    ];

    protected $casts = [
        'tgl_mulai' => 'date',
    ];

    public function penyaluran()
    {
        return $this->belongsTo(Penyaluran::class, 'id_penyaluran', 'id_penyaluran');
    }
}
