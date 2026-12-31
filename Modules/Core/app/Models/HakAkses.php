<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class HakAkses extends Model
{
    protected $table = 'hak_akses';
    protected $primaryKey = 'id_hak_akses';

    protected $fillable = [
        'id_persetujuan',
        'role_pihak',
        'jenis_data',
        'izin',
    ];

    protected $casts = [
        'izin' => 'boolean',
    ];

    public function persetujuan()
    {
        return $this->belongsTo(Persetujuan::class, 'id_persetujuan', 'id_persetujuan');
    }
}
