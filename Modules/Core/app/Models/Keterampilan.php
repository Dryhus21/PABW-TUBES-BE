<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Keterampilan extends Model
{
    protected $table = 'keterampilan';
    protected $primaryKey = 'id_keterampilan';

    protected $fillable = [
        'nama_keterampilan',
        'kategori',
    ];

    public function buktiKompetensi()
    {
        return $this->hasMany(BuktiKompetensi::class, 'id_keterampilan', 'id_keterampilan');
    }
}
