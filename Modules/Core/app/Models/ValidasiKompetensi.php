<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class ValidasiKompetensi extends Model
{
    protected $table = 'validasi_kompetensi';
    protected $primaryKey = 'id_validasi';
    public $timestamps = false;

    protected $fillable = [
        'id_log', 'id_validator', 'keputusan', 'catatan_validasi', 'nilai_rubrik', 'tanggal_validasi',
    ];

    protected function casts(): array
    {
        return ['nilai_rubrik' => 'array', 'tanggal_validasi' => 'datetime'];
    }
}
