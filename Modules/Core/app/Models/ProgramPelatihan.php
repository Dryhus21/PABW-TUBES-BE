<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramPelatihan extends Model
{
    protected $table = 'program_pelatihan';
    protected $primaryKey = 'id_program';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'nama_program', 'id_keterampilan', 'deskripsi', 'target_peserta',
        'tanggal_mulai', 'tanggal_selesai', 'status', 'id_pengelola',
    ];
}
