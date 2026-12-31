<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Portofolio extends Model
{
    protected $table = 'portofolio';
    protected $primaryKey = 'id_portofolio';

    protected $fillable = [
        'id_abk',
        'minat',
        'kemampuan',
        'lencana',
        'riwayat_pelatihan',
    ];

    public function abk()
    {
        return $this->belongsTo(Abk::class, 'id_abk', 'id_abk');
    }

    public function buktiKompetensi()
    {
        return $this->hasMany(BuktiKompetensi::class, 'id_portofolio', 'id_portofolio');
    }
}
