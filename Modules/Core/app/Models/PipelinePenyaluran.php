<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class PipelinePenyaluran extends Model
{
    protected $table = 'pipeline_penyaluran';
    protected $primaryKey = 'id_pipeline';
    const CREATED_AT = null;
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'id_pengajuan', 'id_siswa', 'id_lowongan', 'persentase_match',
        'status_tahap', 'catatan', 'id_update_oleh',
    ];
}
