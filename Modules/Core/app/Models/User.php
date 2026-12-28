<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'id_user';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'nama_lengkap', 'email', 'password_hash', 'role', 'status', 'nomor_hp',
        'foto_profil', 'id_sekolah', 'kelas_ajar', 'hubungan_abk',
        'preferensi_notif', 'channel_notif', 'mode_tampilan', 'nip', 'unit_kerja',
    ];

    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class, 'id_sekolah', 'id_sekolah');
    }

    public function siswaOrangTua()
    {
        return $this->hasMany(SiswaOrangTua::class, 'id_user', 'id_user');
    }

    public function guruSiswa()
    {
        return $this->hasMany(GuruSiswa::class, 'id_guru', 'id_user');
    }
}
