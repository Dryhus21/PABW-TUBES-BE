<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class DetailAsesmen extends Model
{
    protected $table = 'detail_asesmen';
    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'id_asesmen',
        'id_rubrik',
        'nilai',
        'catatan_observasi',
        'file_bukti',
    ];

    public function asesmen()
    {
        return $this->belongsTo(Asesmen::class, 'id_asesmen', 'id_asesmen');
    }

    public function rubrik()
    {
        return $this->belongsTo(Rubrik::class, 'id_rubrik', 'id_rubrik');
    }
}
