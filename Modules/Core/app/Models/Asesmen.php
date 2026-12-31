<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Asesmen extends Model
{
    protected $table = 'asesmen';
    protected $primaryKey = 'id_asesmen';

    protected $fillable = [
        'id_abk',
        'id_guru',
        'periode',
        'ringkasan_capaian',
        'status',
        'tgl_asesmen',
    ];

    protected $casts = [
        'tgl_asesmen' => 'date',
    ];

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'id_guru', 'id_pengguna');
    }

    public function detail()
    {
        return $this->hasMany(DetailAsesmen::class, 'id_asesmen', 'id_asesmen');
    }
}
