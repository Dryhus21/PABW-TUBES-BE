<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Abk extends Model
{
    protected $table = 'abk';
    protected $primaryKey = 'id_abk';

    protected $fillable = [
        'nisn',
        'nama',
        'tgl_lahir',
        'kategori_kebutuhan',
        'minat',
        'kemampuan_awal',
        'kebutuhan_akomodasi',
        'dokumen_pendukung',
        'status_profil',
        'id_sekolah',
        'id_guru',
        'id_orang_tua',
    ];

    protected $casts = [
        'tgl_lahir' => 'date',
    ];

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class, 'id_sekolah', 'id_sekolah');
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'id_guru', 'id_pengguna');
    }

    public function orangTua()
    {
        return $this->belongsTo(User::class, 'id_orang_tua', 'id_pengguna');
    }

    public function portofolio()
    {
        return $this->hasOne(Portofolio::class, 'id_abk', 'id_abk');
    }

    public function asesmen()
    {
        return $this->hasMany(Asesmen::class, 'id_abk', 'id_abk');
    }

    public function persetujuan()
    {
        return $this->hasMany(Persetujuan::class, 'id_abk', 'id_abk');
    }

    public function hasilPelatihan()
    {
        return $this->hasMany(HasilPelatihan::class, 'id_abk', 'id_abk');
    }

    public function minatPekerjaan()
    {
        return $this->hasMany(MinatPekerjaan::class, 'id_abk', 'id_abk');
    }
}
