<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// Pengguna beserta turunannya: GuruTerapis (role guru), OrangTua (role orang_tua), Disnaker (role dinas).
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'id_pengguna';

    protected $fillable = [
        'username', 'email', 'password', 'nama', 'no_kontak', 'foto', 'role', 'status_akun', 'token_aktivasi',
        'nip', 'id_sekolah',               // GuruTerapis
        'status_verifikasi',               // OrangTua
        'wilayah_kerja', 'level_akses',    // Disnaker
    ];

    protected $hidden = ['password', 'remember_token', 'token_aktivasi'];

    protected $casts = [
        'password' => 'hashed',
    ];

    public function isGuru(): bool { return $this->role === 'guru'; }
    public function isOrangTua(): bool { return $this->role === 'orang_tua'; }
    public function isDisnaker(): bool { return $this->role === 'dinas'; }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class, 'id_sekolah', 'id_sekolah');
    }

    // GuruTerapis mendampingi ABK
    public function abkDampingan()
    {
        return $this->hasMany(Abk::class, 'id_guru', 'id_pengguna');
    }

    // OrangTua mewalikan ABK
    public function anak()
    {
        return $this->hasMany(Abk::class, 'id_orang_tua', 'id_pengguna');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'id_pengguna', 'id_pengguna');
    }

    public function logAktivitas()
    {
        return $this->hasMany(LogAktivitas::class, 'id_pengguna', 'id_pengguna');
    }
}
