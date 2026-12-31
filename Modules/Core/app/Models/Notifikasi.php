<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $timestamps = false;

    protected $fillable = [
        'id_pengguna',
        'judul',
        'pesan',
        'jenis',
        'kanal',
        'status_baca',
        'url_tujuan',
        'waktu_kirim',
    ];

    protected $casts = [
        'status_baca' => 'boolean',
        'waktu_kirim' => 'datetime',
    ];

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function antrian()
    {
        return $this->hasOne(AntrianNotifikasi::class, 'id_notifikasi', 'id_notifikasi');
    }
}
