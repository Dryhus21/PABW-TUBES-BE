<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';
    protected $primaryKey = 'id_log';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'id_siswa', 'id_guru', 'id_keterampilan', 'id_modul', 'level_tercapai', 'kesiapan_kerja',
        'catatan_guru', 'tanggal_sesi', 'status_validasi',
    ];
}
