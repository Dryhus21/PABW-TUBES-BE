<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class PersetujuanData extends Model
{
    protected $table = 'persetujuan_data';
    protected $primaryKey = 'id_persetujuan';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'id_siswa', 'id_mitra', 'id_lowongan', 'id_pengajuan', 'id_pengaju',
        'status', 'catatan', 'tanggal_pengajuan', 'tanggal_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'tanggal_keputusan' => 'datetime',
        ];
    }
}
