<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class SiswaAbk extends Model
{
    protected $table = 'siswa_abk';
    protected $primaryKey = 'id_siswa';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'nama_lengkap', 'tanggal_lahir', 'jenis_kelamin', 'id_sekolah', 'kelas',
        'kategori_disabilitas', 'tahun_masuk', 'foto', 'status',
        'status_verifikasi_kompetensi', 'catatan_verifikasi_kompetensi',
    ];

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class, 'id_sekolah', 'id_sekolah');
    }
}
