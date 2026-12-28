<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class ModulAjar extends Model
{
    protected $table = 'modul_ajar';
    protected $primaryKey = 'id_modul';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'id_keterampilan', 'judul_modul', 'tingkat_kesulitan', 'deskripsi',
        'relevansi_industri', 'status',
    ];

    public function langkah()
    {
        return $this->hasMany(LangkahModul::class, 'id_modul', 'id_modul')->orderBy('urutan');
    }
}
