<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanKeDinas extends Model
{
    protected $table = 'pengajuan_ke_dinas';
    protected $primaryKey = 'id_pengajuan';
    public $timestamps = false;

    protected $fillable = [
        'id_siswa', 'id_guru', 'keterangan', 'status', 'catatan_dinas',
        'id_reviewer', 'tanggal_pengajuan', 'tanggal_review',
    ];
}
