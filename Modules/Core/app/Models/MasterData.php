<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class MasterData extends Model
{
    protected $table = 'master_data';
    protected $primaryKey = 'id_master';

    protected $fillable = [
        'kategori',
        'kode',
        'nilai',
    ];
}
