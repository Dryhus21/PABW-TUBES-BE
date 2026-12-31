<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Rubrik extends Model
{
    protected $table = 'rubrik';
    protected $primaryKey = 'id_rubrik';

    protected $fillable = [
        'aspek',
        'indikator',
        'wajib',
    ];

    protected $casts = [
        'wajib' => 'boolean',
    ];

    public function detailAsesmen()
    {
        return $this->hasMany(DetailAsesmen::class, 'id_rubrik', 'id_rubrik');
    }
}
